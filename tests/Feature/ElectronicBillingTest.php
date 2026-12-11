<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CashRegister;
use App\Models\ElectronicBillingSetting;
use App\Models\ElectronicDocument;
use App\Models\Sale;
use App\Models\User;
use App\Services\SunatGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class ElectronicBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_and_issue_one_signed_consolidated_receipt_for_a_closed_register(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $cashier = User::factory()->create();
        $cash = CashRegister::create(['user_id' => $cashier->id, 'opening_cents' => 5000, 'opened_at' => now()]);
        $this->actingAs($cashier)->post(route('admin.sunat.issue', [$cash, '03']), ['confirmed' => '1'])->assertForbidden();
        $this->get(route('admin.sunat.prepare', [$cash, '03']))->assertForbidden();
        $this->get(route('admin.documents'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk()->assertSee('Probar factura');
        $this->post(route('admin.sunat.issue', [$cash, '03']), ['confirmed' => '1'])->assertSessionHasErrors('billing');

        $this->configure();
        $this->post(route('admin.sunat.toggle'), ['enabled' => 1, 'production_confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(ElectronicBillingSetting::findOrFail(1)->enabled);
        $this->assertNotSame('secreto-prueba', DB::table('electronic_billing_settings')->value('sol_password'));

        $this->recordSale($cash, 1180, 'valid');
        $this->recordSale($cash, 2000, 'voided');
        $cash->forceFill(['closed_at' => now()])->save();

        $gateway = Mockery::mock(SunatGateway::class)->makePartial();
        $gateway->shouldReceive('transmit')->once()->andReturn(['status' => 'pending', 'sunat_ticket' => '123456', 'sunat_message' => 'Recibido']);
        $gateway->shouldReceive('consult')->once()->andReturn(['status' => 'accepted', 'cdr' => base64_encode('CDR de prueba')]);
        $this->instance(SunatGateway::class, $gateway);

        $this->get(route('admin.turn', $cash))->assertOk()->assertSee('Emitir boleta');
        $this->get(route('admin.sunat.prepare', [$cash, '03']))->assertOk()->assertSee('S/ 11.80');
        $this->post(route('admin.sunat.issue', [$cash, '03']), ['confirmed' => '1'])->assertSessionHasNoErrors();
        $document = ElectronicDocument::sole();
        $this->assertSame(1180, $document->total_cents);
        $this->assertSame('B001-5', $document->folio());
        $this->assertSame('CLIENTE VARIOS', $document->customer_name);
        $this->assertStringContainsString('SignatureValue', $document->xml);
        $this->assertStringContainsString('B001-5', $document->summary_xml);
        $this->assertStringContainsString('<cbc:Percent>18.00</cbc:Percent>', $document->summary_xml);
        $this->post(route('admin.documents.refresh', $document))->assertSessionHasNoErrors();
        $this->get(route('admin.documents'))->assertOk()->assertSee('Aceptado')->assertSee('B001-5');
        $this->get(route('admin.documents.download', [$document, 'cdr']))->assertOk()->assertSee('CDR de prueba');
        $this->post(route('admin.sunat.issue', [$cash, '01']), [
            'confirmed' => '1', 'customer_number' => '20131312955', 'customer_name' => 'CLIENTE DE PRUEBA',
        ])->assertSessionHasErrors('billing');
        $this->assertDatabaseCount('electronic_documents', 1);
    }

    public function test_beta_invoice_is_signed_without_activating_or_using_production_numbering(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->configure();
        $gateway = Mockery::mock(SunatGateway::class)->makePartial();
        $gateway->shouldReceive('transmit')->once()
            ->withArgs(fn (ElectronicDocument $document) => $document->test && $document->type === ElectronicDocument::INVOICE)
            ->andReturn(['status' => 'accepted']);
        $this->instance(SunatGateway::class, $gateway);

        $this->post(route('admin.sunat.test', '01'))->assertSessionHasNoErrors();
        $document = ElectronicDocument::sole();
        $this->assertSame('F001-1', $document->folio());
        $this->assertNull($document->cash_register_id);
        $this->assertStringContainsString('SignatureValue', $document->xml);
        $this->assertFalse(ElectronicBillingSetting::findOrFail(1)->enabled);
        $this->get(route('admin.documents'))->assertOk()->assertSee('Todavía no hay comprobantes registrados.');
        $this->get(route('admin.settings'))->assertOk()->assertSee('F001-1');
    }

    public function test_admin_can_test_both_document_types_from_a_closed_register_without_activating_billing(): void
    {
        $this->withoutVite();
        $cashier = User::factory()->create();
        $cash = CashRegister::create(['user_id' => $cashier->id, 'opening_cents' => 5000, 'opened_at' => now()]);
        $this->actingAs($cashier)->post(route('admin.sunat.test-turn', [$cash, '03']))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->post(route('admin.sunat.test-turn', [$cash, '03']))->assertSessionHasErrors('billing');
        $this->configure();
        $this->recordSale($cash, 70001, 'valid');
        $this->recordSale($cash, 2000, 'voided');
        $cash->forceFill(['closed_at' => now()])->save();

        $gateway = Mockery::mock(SunatGateway::class)->makePartial();
        $gateway->shouldReceive('transmit')->twice()->withArgs(
            fn (ElectronicDocument $document) => $document->test && $document->total_cents === 70001,
        )->andReturn(['status' => 'accepted']);
        $this->instance(SunatGateway::class, $gateway);

        $this->get(route('admin.turn', $cash))->assertOk()
            ->assertSee('Emitir boleta o factura')->assertSee('Probar boleta')->assertSee('Probar factura');
        foreach (['03', '01'] as $type) {
            $this->post(route('admin.sunat.test-turn', [$cash, $type]))
                ->assertRedirect(route('admin.turn', $cash).'#sunat-turn')->assertSessionHasNoErrors();
        }
        $this->assertSame(2, ElectronicDocument::where('test_cash_register_id', $cash->id)->whereNull('cash_register_id')->count());
        $this->get(route('admin.turn', $cash))->assertOk()->assertSee('Boleta B001-1')->assertSee('Factura F001-1');
        $this->get(route('admin.documents'))->assertOk()->assertSee('Todavía no hay comprobantes registrados.');
        $this->assertFalse(ElectronicBillingSetting::findOrFail(1)->enabled);
    }

    private function configure(): void
    {
        $config = tmpfile();
        fwrite($config, "[req]\ndistinguished_name = dn\n[dn]\ncommonName = Common Name\n");
        $options = ['config' => stream_get_meta_data($config)['uri'], 'private_key_bits' => 2048];
        $key = openssl_pkey_new($options);
        $csr = openssl_csr_new(['commonName' => 'Prueba local'], $key, $options);
        $certificate = openssl_csr_sign($csr, null, $key, 3, $options);
        fclose($config);
        $this->assertTrue(openssl_pkcs12_export($certificate, $pfx, $key, 'para-prueba'));

        $this->put(route('admin.sunat.save'), [
            'issuer_ruc' => '20131312955', 'legal_name' => 'Emisor de prueba', 'issuer_address' => 'Lima',
            'ubigeo' => '150101', 'establishment' => '0000', 'tax' => '10',
            'receipt_series' => 'B001', 'invoice_series' => 'F001', 'receipt_start' => 5, 'invoice_start' => 8,
            'sol_user' => 'secundario', 'sol_password' => 'secreto-prueba',
            'certificate' => UploadedFile::fake()->createWithContent('prueba.pfx', $pfx),
            'certificate_password' => 'para-prueba',
        ])->assertRedirect(route('admin.settings').'#sunat')->assertSessionHasNoErrors();
    }

    private function recordSale(CashRegister $cash, int $total, string $status): void
    {
        $sale = Sale::create([
            'cash_register_id' => $cash->id, 'idempotency_key' => (string) Str::uuid(), 'document_type' => 'ticket',
            'series' => 'T001', 'number' => Sale::count() + 1, 'concept' => 'Carga',
            'unit_price_cents' => $total, 'quantity' => 1, 'total_cents' => $total, 'ticket_snapshot' => [],
        ]);
        $sale->forceFill(['status' => $status])->save();
    }
}
