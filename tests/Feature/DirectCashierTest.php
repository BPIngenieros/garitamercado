<?php

namespace Tests\Feature;

use App\Models\CashRegister;
use App\Models\FruitType;
use App\Models\Sale;
use App\Models\Tariff;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DirectCashierTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_validates_exact_money_and_does_not_replace_an_existing_register(): void
    {
        $this->withoutVite();
        $cashier = User::factory()->create();
        $this->actingAs($cashier)->get(route('cashier.home'))->assertOk()->assertSee('Abrir caja');
        $this->post(route('cashier.open'), ['opening_amount' => '0.001'])->assertSessionHasErrors('opening_amount');
        $this->post(route('cashier.open'), ['opening_amount' => '20,05'])->assertRedirectToRoute('cashier.home');
        $this->post(route('cashier.open'), ['opening_amount' => '0'])->assertRedirectToRoute('cashier.home');

        $this->assertDatabaseCount('cash_registers', 1);
        $this->assertDatabaseHas('cash_registers', ['user_id' => $cashier->id, 'opening_cents' => 2005]);
        $this->get(route('cashier.home'))->assertOk()->assertSee('Tarifas de ingreso');
    }

    public function test_retry_and_reprint_keep_the_same_sale_and_preserve_snapshot(): void
    {
        $cashier = User::factory()->create(['name' => 'Cajera anterior']);
        $intent = $this->openWithTariff($cashier);
        $this->postJson(route('cashier.lookup'), $intent)->assertOk()->assertJsonPath('sale', null);
        $response = $this->postJson(route('cashier.sale'), $intent)
            ->assertCreated()
            ->assertJsonPath('sale.folio', 'T001-000001')
            ->assertJsonPath('summary.opening', 0)
            ->assertJsonPath('summary.total', 600)
            ->assertJsonPath('summary.entries', 1)
            ->assertJsonPath('summary.tickets', 1);
        $this->assertStringContainsString('Mercadería', $response->json('ticket_html'));
        $sale = Sale::sole();
        $this->postJson(route('cashier.lookup'), $intent)->assertOk()->assertJsonPath('sale.id', $sale->id);
        $this->postJson(route('cashier.sale'), $intent)->assertOk()
            ->assertJsonPath('sale.id', $sale->id)->assertJsonPath('ticket_html', null);
        $this->postJson(route('cashier.sale'), array_replace($intent, ['unit_price_cents' => 700]))
            ->assertConflict()->assertJsonPath('rejected', true);

        Tariff::findOrFail($intent['tariff_id'])->update(['name' => 'Nombre nuevo', 'price_cents' => 700]);
        $cashier->update(['name' => 'Nombre actualizado']);
        $this->post(route('cashier.reprint', $sale))->assertOk()
            ->assertSee('REIMPRESIÓN')->assertSee('T001-000001')->assertSee('Mercadería')
            ->assertSee('Cajera anterior')->assertSee('S/ 6.00')->assertDontSee('Nombre nuevo');
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseHas('document_sequences', ['last_number' => 1]);
        $this->assertDatabaseHas('ticket_reprints', ['sale_id' => $sale->id, 'user_id' => $cashier->id]);

        $this->postJson(route('cashier.sale'), array_replace($intent, ['idempotency_key' => (string) Str::uuid()]))
            ->assertConflict()->assertJsonPath('price_change.price', 700);
        $this->postJson(route('cashier.sale'), array_replace($intent, [
            'idempotency_key' => (string) Str::uuid(), 'unit_price_cents' => 700,
        ]))->assertCreated()->assertJsonPath('sale.folio', 'T001-000002')->assertJsonPath('summary.total', 1300);
    }

    public function test_two_catalog_fruits_are_saved_on_the_ticket_and_its_reprints(): void
    {
        $intent = $this->openWithTariff(User::factory()->create());
        $apple = FruitType::create(['name' => 'Manzana']);
        $grape = FruitType::create(['name' => 'Uva']);
        $intent['fruit_type_id'] = $apple->id;

        $this->postJson(route('cashier.sale'), $intent + ['second_fruit_type_id' => (string) $apple->id])
            ->assertUnprocessable()->assertJsonValidationErrors('second_fruit_type_id');
        $grape->update(['is_active' => false]);
        $intent['second_fruit_type_id'] = $grape->id;
        $this->postJson(route('cashier.sale'), $intent)->assertConflict();
        $grape->update(['is_active' => true]);

        $response = $this->postJson(route('cashier.sale'), $intent)->assertCreated();
        $this->assertStringContainsString('Frutas: Manzana, Uva', $response->json('ticket_html'));
        $sale = Sale::sole();
        $this->postJson(route('cashier.sale'), $intent)->assertOk()->assertJsonPath('sale.id', $sale->id);
        $this->postJson(route('cashier.lookup'), array_diff_key($intent, array_flip(['fruit_type_id', 'second_fruit_type_id'])) + [
            'fruit_type_ids' => [$apple->id, $grape->id],
        ])->assertOk()->assertJsonPath('sale.id', $sale->id);
        $this->assertSame($sale->id, app(ReportService::class)->sales(['fruta' => 'Uva'])->sole()->id);

        $grape->update(['name' => 'Uva nueva']);
        $this->post(route('cashier.reprint', $sale))->assertOk()->assertSee('Frutas: Manzana, Uva');
    }

    public function test_custom_amount_ticket_keeps_every_selected_fruit(): void
    {
        $intent = $this->openWithTariff(User::factory()->create());
        $names = ['Manzana', 'Uva', 'Mango', 'Piña'];
        $ids = array_map(fn (string $name) => FruitType::create(['name' => $name])->id, $names);
        $intent['tariff_id'] = null;
        $intent['fruit_type_ids'] = $ids;

        $response = $this->postJson(route('cashier.sale'), $intent)->assertCreated();
        $this->assertStringContainsString('Frutas: Manzana, Uva, Mango, Piña', $response->json('ticket_html'));
        $sale = Sale::sole();
        $this->postJson(route('cashier.sale'), $intent)->assertOk()->assertJsonPath('sale.id', $sale->id);
        $this->postJson(route('cashier.sale'), array_replace($intent, ['fruit_type_ids' => array_slice($ids, 0, 3)]))
            ->assertConflict();
        $this->assertSame($sale->id, app(ReportService::class)->sales(['fruta' => 'Piña'])->sole()->id);
        $this->post(route('cashier.reprint', $sale))->assertOk()->assertSee('Frutas: Manzana, Uva, Mango, Piña');
    }

    public function test_closed_or_foreign_registers_reject_new_sales_and_recovery_is_owner_only(): void
    {
        $cashier = User::factory()->create();
        $other = User::factory()->create();
        $intent = $this->openWithTariff($cashier);
        $this->postJson(route('cashier.sale'), $intent)->assertCreated();
        $sale = Sale::sole();

        $this->actingAs($other)->postJson(route('cashier.sale'), $intent)->assertConflict();
        $this->postJson(route('cashier.lookup'), $intent)->assertConflict()->assertJsonMissingPath('sale');
        $this->post(route('cashier.reprint', $sale))->assertForbidden();
        $this->assertDatabaseCount('ticket_reprints', 0);

        CashRegister::whereKey($intent['cash_register_id'])->update(['closed_at' => now()]);
        $this->actingAs($cashier)->postJson(route('cashier.sale'), $intent)
            ->assertOk()->assertJsonPath('sale.id', $sale->id)->assertJsonPath('summary', null);
        $this->postJson(route('cashier.sale'), array_replace($intent, ['idempotency_key' => (string) Str::uuid()]))
            ->assertConflict();
        $this->assertDatabaseCount('sales', 1);

        $this->post(route('cashier.open'), ['opening_amount' => '0'])->assertRedirectToRoute('cashier.home');
        $this->assertDatabaseCount('cash_registers', 2);
    }

    private function openWithTariff(User $cashier): array
    {
        $this->actingAs($cashier)->post(route('cashier.open'), ['opening_amount' => '0.00'])
            ->assertRedirectToRoute('cashier.home');
        $tariff = Tariff::create(['name' => 'Mercadería', 'price_cents' => 600, 'shortcut' => 2]);

        return [
            'cash_register_id' => CashRegister::openFor($cashier->id)->id,
            'tariff_id' => $tariff->id,
            'unit_price_cents' => 600,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
