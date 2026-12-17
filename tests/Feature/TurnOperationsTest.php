<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CashRegister;
use App\Models\FruitType;
use App\Models\Sale;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TurnOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_review_creates_an_independently_numbered_document_and_persists_optional_data(): void
    {
        $cash = $this->open();
        $this->postJson(route('cashier.customer'), ['document' => 'AB12345'])
            ->assertOk()->assertJsonPath('customer', null);
        $customer = $this->postJson(route('cashier.customer'), ['document' => 'ab12345', 'name' => 'Cliente Garita'])
            ->assertOk()->assertJsonPath('customer.document', 'AB12345')->json('customer.id');
        $this->postJson(route('cashier.customer'), ['document' => 'AB12345', 'name' => 'Otro nombre'])
            ->assertOk()->assertJsonPath('customer.name', 'Cliente Garita');
        $fruit = FruitType::create(['name' => 'Plátano']);
        $intent = $this->intent($cash, 505) + [
            'quantity' => 3, 'document_type' => 'nota_venta', 'customer_id' => $customer,
            'fruit_type_id' => $fruit->id, 'plate' => 'ac-123', 'notes' => 'Tres sacos',
        ];

        $response = $this->postJson(route('cashier.sale'), $intent)->assertCreated()
            ->assertJsonPath('sale.folio', 'NV01-000001')->assertJsonPath('sale.total', 1515)
            ->assertJsonPath('summary.entries', 3)->assertJsonPath('summary.groups.0.concept', 'Otro monto');
        foreach (['Nota de venta', 'Cliente Garita', 'Plátano', 'AC-123', 'Tres sacos', 'S/ 15.15'] as $text) {
            $this->assertStringContainsString($text, $response->json('ticket_html'));
        }
        $fruit->update(['name' => 'Otro nombre']);
        $this->postJson(route('cashier.sale'), $intent)->assertOk()->assertJsonPath('sale.folio', 'NV01-000001');
        $this->postJson(route('cashier.sale'), array_replace($intent, ['notes' => 'Datos distintos']))->assertConflict();
        $this->postJson(route('cashier.sale'), $this->intent($cash, 400))
            ->assertCreated()->assertJsonPath('sale.folio', 'T001-000001');

        config(['garita.custom_amount.enabled' => false]);
        $this->postJson(route('cashier.sale'), $this->intent($cash, 400))->assertConflict();
        $this->assertDatabaseCount('sales', 2);
    }

    public function test_void_refund_and_close_use_the_same_cash_balance_and_freeze_the_result(): void
    {
        $this->withoutVite();
        $cash = $this->open();
        $cashier = $cash->cashier;
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $validId = $this->postJson(route('cashier.sale'), $this->intent($cash, 600))
            ->assertCreated()->json('sale.id');
        $this->postJson(route('cashier.sale'), $this->intent($cash, 400))->assertCreated();
        $refunded = Sale::latest('id')->first();
        $oldVersion = $cash->fresh()->movement_version;
        $this->post(route('admin.void', $refunded), ['reason' => 'Error', 'refunded' => '1'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.void', $refunded), ['reason' => 'Error'])
            ->assertSessionHasErrors('refunded');
        $turnUrl = route('admin.turn', $cash);
        $this->from($turnUrl)->post(route('admin.void', $refunded), ['reason' => 'Tarifa equivocada', 'refunded' => '1'])
            ->assertRedirect($turnUrl);
        $this->from($turnUrl)->post(route('admin.void', $refunded), ['reason' => 'Reintento', 'refunded' => '1'])
            ->assertRedirect($turnUrl);
        $this->assertDatabaseHas('sales', [
            'id' => $refunded->id, 'status' => 'voided', 'voided_by' => $admin->id, 'void_reason' => 'Tarifa equivocada',
        ]);
        $this->assertSame($oldVersion + 1, $cash->fresh()->movement_version);

        $settlement = route('cashier.settlement', $cash);
        $download = route('cashier.settlement-pdf', $cash);
        $this->actingAs($cashier)->get(route('cashier.print', $cash))->assertOk()->assertSee('PRELIMINAR')->assertSee('S/ 26.00');
        $this->get($download)->assertNotFound();
        $this->from($settlement)->post(route('cashier.close', $cash), ['version' => $oldVersion, 'counted_amount' => '25.00'])
            ->assertRedirect($settlement)->assertSessionHasErrors('version');
        $payload = ['version' => $oldVersion + 1, 'counted_amount' => '25.00'];
        $this->post(route('cashier.close', $cash), $payload)->assertRedirect($settlement);
        $this->post(route('cashier.close', $cash), array_replace($payload, ['counted_amount' => '30']))
            ->assertRedirect($settlement);
        $this->assertDatabaseHas('cash_registers', [
            'id' => $cash->id, 'counted_cents' => 2500, 'expected_cents' => 2600,
            'difference_cents' => -100, 'closed_by' => $cashier->id,
        ]);
        $this->get(route('cashier.print', $cash))->assertOk()->assertSee('−S/ 1.00')->assertDontSee('PRELIMINAR');
        $this->get($settlement)->assertOk()->assertSee('Descargar PDF')->assertSee($download);
        $this->get(route('cashier.print', ['cash' => $cash, 'vista' => 1]))
            ->assertOk()->assertSee('−S/ 1.00')->assertDontSee('Imprimir resumen');
        $pdf = $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("cierre-caja-{$cash->id}.pdf");
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->postJson(route('cashier.sale'), $this->intent($cash, 600))->assertConflict();
        $this->actingAs($admin)->post(route('admin.void', $validId), ['reason' => 'Extemporánea', 'refunded' => '1'])
            ->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('sales', ['id' => $validId, 'status' => 'valid']);
    }

    public function test_only_owner_or_admin_can_view_turn_and_admin_close_requires_reason(): void
    {
        $this->withoutVite();
        $cash = $this->open();
        $this->get(route('cashier.turn', $cash))->assertOk();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('cashier.turn', $cash))->assertForbidden();
        $this->get(route('cashier.print', $cash))->assertForbidden();
        $this->get(route('cashier.settlement-pdf', $cash))->assertForbidden();
        $this->post(route('cashier.close', $cash), ['version' => 0, 'counted_amount' => '20'])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.settlement', $cash))->assertOk();
        $this->post(route('admin.close', $cash), ['version' => 0, 'counted_amount' => '20'])->assertSessionHasErrors('note');
        $this->post(route('admin.close', $cash), ['version' => 0, 'counted_amount' => '20', 'note' => 'Cierre por relevo'])
            ->assertRedirectToRoute('admin.settlement', $cash);
        $this->assertDatabaseHas('cash_registers', [
            'id' => $cash->id, 'closed_by' => $admin->id, 'closing_note' => 'Cierre por relevo', 'difference_cents' => 0,
        ]);
    }

    public function test_phase_two_ticket_without_an_intent_hash_still_supports_retry(): void
    {
        $cash = $this->open();
        $tariff = Tariff::create(['name' => 'Tarifa anterior', 'price_cents' => 600]);
        $intent = array_replace($this->intent($cash, 600), ['tariff_id' => $tariff->id]);
        $this->postJson(route('cashier.sale'), $intent)->assertCreated();
        $sale = Sale::sole();
        $sale->forceFill(['intent_hash' => null])->save();

        $this->postJson(route('cashier.sale'), $intent)->assertOk()->assertJsonPath('sale.id', $sale->id);
        $this->postJson(route('cashier.sale'), $intent + ['quantity' => 2])->assertConflict();
    }

    private function open(): CashRegister
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('cashier.open'), ['opening_amount' => '20'])->assertRedirectToRoute('cashier.home');

        return CashRegister::openFor($user->id);
    }

    private function intent(CashRegister $cash, int $price): array
    {
        return [
            'cash_register_id' => $cash->id, 'tariff_id' => null, 'unit_price_cents' => $price,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
