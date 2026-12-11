<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CombinedServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_share_one_receipt_and_remain_separate_in_tariff_totals(): void
    {
        $this->withoutVite();
        $cashier = User::factory()->create();
        $cash = CashRegister::create(['user_id' => $cashier->id, 'opening_cents' => 2000, 'opened_at' => now()]);
        $a = Tariff::create(['name' => 'Servicio A', 'price_cents' => 400]);
        $b = Tariff::create(['name' => 'Servicio B', 'price_cents' => 600]);
        $intent = [
            'cash_register_id' => $cash->id,
            'idempotency_key' => (string) Str::uuid(),
            'items' => [
                ['tariff_id' => $a->id, 'unit_price_cents' => 400, 'quantity' => 2],
                ['tariff_id' => $b->id, 'unit_price_cents' => 600, 'quantity' => 1],
            ],
        ];

        $this->actingAs($cashier);
        $response = $this->postJson(route('cashier.sale'), $intent)->assertCreated()
            ->assertJsonPath('sale.folio', 'T001-000001')
            ->assertJsonPath('summary.tickets', 1)
            ->assertJsonPath('summary.entries', 3)
            ->assertJsonPath('summary.total', 1400)
            ->assertJsonPath('summary.groups.0.cents', 800)
            ->assertJsonPath('summary.groups.1.cents', 600);
        $this->assertStringContainsString('2 × S/ 4.00 = S/ 8.00', $response->json('ticket_html'));
        $this->assertStringContainsString('Servicio B', $response->json('ticket_html'));
        $this->assertDatabaseCount('sale_items', 2);
        $this->postJson(route('cashier.sale'), $intent)->assertOk()->assertJsonPath('sale.folio', 'T001-000001');
        $this->assertDatabaseCount('sales', 1);

        $sale = Sale::sole();
        $a->update(['name' => 'Tarifa nueva']);
        $this->post(route('cashier.reprint', $sale))->assertOk()->assertSee('Servicio A')->assertDontSee('Tarifa nueva');
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get(route('admin.sales', ['caja' => $cash->id, 'tarifa' => $b->id]))
            ->assertOk()->assertSeeText('T001-000001')->assertSeeText('S/ 14.00');
        $this->get(route('admin.sales', ['caja' => $cash->id, 'tarifa' => 'libre']))
            ->assertOk()->assertDontSeeText('T001-000001');
        $this->post(route('admin.void', $sale), ['reason' => 'Devolución completa', 'refunded' => '1'])->assertRedirect();
        $this->flushSession();
        $this->actingAs($cashier)->getJson(route('cashier.summary'))
            ->assertJsonPath('summary.tickets', 0)->assertJsonPath('summary.total', 0);
    }

    public function test_stale_price_rejects_the_entire_combined_charge_without_a_folio(): void
    {
        $cashier = User::factory()->create();
        $cash = CashRegister::create(['user_id' => $cashier->id, 'opening_cents' => 0, 'opened_at' => now()]);
        $tariff = Tariff::create(['name' => 'Ingreso con espera', 'price_cents' => 700]);
        $intent = [
            'cash_register_id' => $cash->id,
            'idempotency_key' => (string) Str::uuid(),
            'items' => [
                ['tariff_id' => null, 'unit_price_cents' => 500, 'quantity' => 1],
                ['tariff_id' => $tariff->id, 'unit_price_cents' => 600, 'quantity' => 1],
            ],
        ];

        $this->actingAs($cashier)->postJson(route('cashier.sale'), $intent)
            ->assertConflict()->assertJsonPath('price_change.price', 700);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseHas('document_sequences', ['series' => 'T001', 'last_number' => 0]);
        $this->postJson(route('cashier.sale'), $intent + ['unit_price_cents' => 100])->assertUnprocessable();
    }
}
