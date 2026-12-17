<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CashRegister;
use App\Models\MarketSettings;
use App\Models\Sale;
use App\Models\Tariff;
use App\Models\User;
use App\Services\SystemUpdate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_administrator_can_request_an_enabled_system_update(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $url = route('admin.settings.update-system');
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        config(['system-update.enabled' => false]);
        $this->actingAs($admin)->post($url)->assertForbidden();

        $update = $this->mock(SystemUpdate::class);
        $update->shouldReceive('enabled')->twice()->andReturn(true);
        $update->shouldReceive('status')->once()->andReturn([]);
        $update->shouldReceive('request')->once()->andReturn(true);

        $this->get(route('admin.settings'))->assertOk()->assertSee('Actualizar sistema');
        $this->post($url)->assertRedirect(route('admin.settings').'#actualizar-sistema');
    }

    public function test_mysql_updater_requires_explicit_cloudpanel_backup_support(): void
    {
        $update = app(SystemUpdate::class);
        $originalDriver = config('database.default');
        try {
            config(['database.default' => 'mysql', 'system-update.enabled' => true, 'system-update.cloudpanel' => false]);
            $this->assertFalse($update->enabled());

            config(['system-update.cloudpanel' => true]);
            $this->assertTrue($update->enabled());

            config(['database.default' => 'mariadb']);
            $this->assertTrue($update->enabled());

            config(['database.default' => 'pgsql']);
            $this->assertFalse($update->enabled());
        } finally {
            config(['database.default' => $originalDriver]);
        }
    }

    public function test_only_an_administrator_can_follow_update_progress(): void
    {
        $requestUrl = route('admin.settings.update-system');
        $statusUrl = route('admin.settings.update-system-status');
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs(User::factory()->create())->getJson($statusUrl)->assertForbidden();
        config(['system-update.enabled' => false]);
        $this->actingAs($admin)->getJson($statusUrl)->assertForbidden();

        $update = $this->mock(SystemUpdate::class);
        $update->shouldReceive('enabled')->twice()->andReturn(true);
        $update->shouldReceive('request')->once()->andReturn(true);
        $update->shouldReceive('status')->twice()->andReturn(
            ['status' => 'pending', 'message' => 'Solicitud en cola.'],
            ['status' => 'complete', 'message' => 'Actualización instalada.', 'version' => '2a2aebbc6445', 'target' => 'interno'],
        );

        $this->postJson($requestUrl)->assertOk()->assertExactJson(['status' => 'pending', 'message' => 'Solicitud en cola.']);
        $this->getJson($statusUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertExactJson([
            'status' => 'complete',
            'message' => 'Actualización instalada.',
            'version' => '2a2aebbc6445',
        ]);
    }

    public function test_admin_can_compare_versions_with_automatic_updates_disabled(): void
    {
        $this->withoutVite();
        $url = route('admin.settings.verify-repository');
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();

        $update = $this->mock(SystemUpdate::class);
        $update->shouldReceive('enabled')->once()->andReturn(false);
        $update->shouldReceive('compareVersions')->once()->andReturn([
            'installed' => str_repeat('a', 40),
            'github' => str_repeat('b', 40),
        ]);

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->followingRedirects()->post($url)
            ->assertOk()
            ->assertSee('Verificar repositorio')
            ->assertSee('La versión instalada es distinta de la publicada en GitHub.')
            ->assertSee(str_repeat('a', 12))
            ->assertSee(str_repeat('b', 12))
            ->assertSee('La actualización automática no está habilitada');
    }

    public function test_admin_manages_catalogs_and_employee_accounts(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get(route('admin.catalog.create', 'tarifas'))->assertOk();
        $tariff = ['name' => 'Camión', 'price' => '6,50', 'sort_order' => 1, 'shortcut' => 1, 'color' => '#047857', 'is_active' => 1];
        $this->post(route('admin.catalog.store', 'tarifas'), $tariff)->assertRedirectToRoute('admin.catalog', 'tarifas');
        $this->assertDatabaseHas('tariffs', ['price_cents' => 650, 'color' => '#047857']);
        $this->postJson(route('admin.catalog.store', 'tarifas'), $tariff)
            ->assertUnprocessable()->assertJsonValidationErrors('shortcut');
        $this->put(route('admin.catalog.update', ['tarifas', Tariff::sole()->id]), array_replace($tariff, ['is_active' => 0]))
            ->assertRedirectToRoute('admin.catalog', 'tarifas');
        $this->post(route('admin.catalog.store', 'tarifas'), array_replace($tariff, ['name' => 'Furgón']))
            ->assertRedirectToRoute('admin.catalog', 'tarifas');
        $this->post(route('admin.catalog.store', 'frutas'), ['name' => 'Papaya', 'sort_order' => 1, 'is_quick' => 1, 'is_active' => 1])
            ->assertRedirectToRoute('admin.catalog', 'frutas');
        $this->post(route('admin.catalog.store', 'clientes'), ['name' => 'Comerciante', 'document' => 'AB12345', 'is_active' => 0])
            ->assertRedirectToRoute('admin.catalog', 'clientes');
        $this->assertDatabaseHas('customers', ['document' => 'AB12345', 'is_active' => 0]);

        $attributes = ['name' => 'Turno mañana', 'username' => 'MANA', 'email' => 'mana@example.test', 'role' => 'cajero', 'is_active' => 1];
        $this->get(route('admin.user.create'))->assertOk();
        $this->post(route('admin.user.store'), $attributes + ['password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123'])
            ->assertRedirectToRoute('admin.users');
        $employee = User::where('username', 'mana')->firstOrFail();
        $this->put(route('admin.user.update', $employee), array_replace($attributes, ['is_active' => 0]))
            ->assertRedirectToRoute('admin.users');
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'is_active' => 0, 'password' => $employee->password]);
        $this->putJson(route('admin.user.update', $admin), array_replace($attributes, ['username' => $admin->username, 'email' => $admin->email]))
            ->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    public function test_cashier_can_sign_in_with_a_four_digit_pin_and_promotion_requires_a_long_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $cashier = User::factory()->create();
        $attributes = $cashier->only(['name', 'username', 'email']) + ['role' => 'cajero', 'is_active' => true];

        $this->actingAs($admin)->putJson(route('admin.user.update', $cashier), $attributes + [
            'password' => '123', 'password_confirmation' => '123',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->put(route('admin.user.update', $cashier), $attributes + [
            'password' => '0042', 'password_confirmation' => '0042',
        ])->assertRedirectToRoute('admin.users');

        $promotion = array_replace($attributes, ['role' => 'admin']);
        $this->putJson(route('admin.user.update', $cashier), $promotion)
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson(route('admin.user.update', $cashier), $promotion + [
            'password' => '0042', 'password_confirmation' => '0042',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->post(route('login.store'), ['username' => $cashier->username, 'password' => '0042'])
            ->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($cashier);
    }

    public function test_existing_administrator_can_change_password_to_four_letters_or_numbers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $attributes = $admin->only(['name', 'username', 'email']) + ['role' => 'admin', 'is_active' => true];

        $this->actingAs($admin)->putJson(route('admin.user.update', $admin), $attributes + [
            'password' => 'A12', 'password_confirmation' => 'A12',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->put(route('admin.user.update', $admin), $attributes + [
            'password' => 'A123', 'password_confirmation' => 'A123',
        ])->assertRedirectToRoute('admin.users');

        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->post(route('login.store'), ['username' => $admin->username, 'password' => 'A123'])
            ->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_new_settings_apply_without_reusing_series_numbers_or_rewriting_old_tickets(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $cashier = User::factory()->create();
        $cash = $this->createCash($cashier);
        $intent = ['cash_register_id' => $cash->id, 'unit_price_cents' => 500];
        $this->actingAs($cashier)->postJson(route('cashier.sale'), $intent + ['idempotency_key' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('sale.folio', 'T001-000001');
        $original = Sale::sole();

        $config = [
            'company_name' => 'Mercado del Valle', 'ruc' => '12345678901', 'address' => 'Av. Feria 10',
            'footer' => 'Controle su comprobante', 'ticket_series' => 'T900', 'note_series' => 'NV900',
            'remove_logo' => 0, 'confirm_mode' => 1, 'custom_enabled' => 1, 'custom_max' => '20.00',
        ];
        $this->switchTo($admin);
        $this->get(route('admin.settings'))->assertOk();
        $this->put(route('admin.settings.save'), $config + ['logo' => UploadedFile::fake()->image('logo.png', 32, 16)])
            ->assertRedirectToRoute('admin.settings');
        $this->putJson(route('admin.settings.save'), array_replace($config, ['ticket_series' => 'NV01']))
            ->assertUnprocessable()->assertJsonValidationErrors('ticket_series');
        $this->assertTrue(MarketSettings::current()->confirm_mode);
        Storage::disk('local')->assertExists(MarketSettings::current()->logo_path);

        $this->switchTo($cashier);
        $newTicket = $this->postJson(route('cashier.sale'), $intent + ['idempotency_key' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('sale.folio', 'T900-000001');
        $this->assertStringContainsString('data:image/png;base64,', $newTicket->json('ticket_html'));
        $this->post(route('cashier.reprint', $original))->assertOk()->assertDontSee('Mercado del Valle');

        $this->switchTo($admin);
        $this->put(route('admin.settings.save'), array_replace($config, ['ticket_series' => 'T001']))
            ->assertRedirectToRoute('admin.settings');
        $this->switchTo($cashier);
        $this->postJson(route('cashier.sale'), $intent + ['idempotency_key' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('sale.folio', 'T001-000002');
    }

    public function test_reports_filter_lima_dates_and_generate_readable_excel_and_pdf(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $cashier = User::factory()->create();
        $cash = $this->createCash($cashier);
        $this->addSale($cash, 1, '2026-03-11 04:59:59', 900);
        $this->addSale($cash, 2, '2026-03-11 05:00:00', 600);
        $this->addSale($cash, 3, '2026-03-11 05:59:59', 400, 'voided');
        $this->addSale($cash, 4, '2026-03-11 06:00:00', 200);
        $filters = ['desde' => '2026-03-11', 'hasta' => '2026-03-11', 'hora_hasta' => '00:59', 'cliente' => 'FERIA'];
        $this->actingAs($cashier)->get(route('admin.sales', $filters + ['formato' => 'xlsx']))->assertForbidden();
        $this->switchTo($admin);
        $screen = $this->get(route('admin.sales', $filters))->assertOk()
            ->assertSeeText('T001-000002')->assertSeeText('T001-000003')->assertDontSeeText('T001-000001')->assertDontSeeText('T001-000004');
        $this->assertSame('S/ 6.00', $screen->viewData('metrics')['Total válido']);
        $this->assertSame('S/ 4.00', $screen->viewData('metrics')['Total anulado']);
        $this->get(route('admin.sales', ['desde' => '', 'hasta' => '', 'estado' => 'voided']))
            ->assertOk()->assertSee('T001-000003')->assertDontSee('T001-000002');
        $this->travelTo(CarbonImmutable::parse('2026-03-11 13:00:00', 'UTC'));
        $dashboard = $this->get(route('admin.home'))->assertOk();
        $this->assertEquals(600, $dashboard->viewData('hours')[0]);
        $this->assertEquals(200, $dashboard->viewData('hours')[1]);

        $export = $this->get(route('admin.sales', $filters + ['formato' => 'xlsx']))->assertOk()->assertDownload('garita-ventas.xlsx');
        $file = $export->baseResponse->getFile()->getPathname();
        try {
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame('T001-000003', $sheet->getCell('A5')->getValue());
            $this->assertSame('T001-000002', $sheet->getCell('A6')->getValue());
            $this->assertSame('=FERIA', $sheet->getCell('I6')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('I6')->getDataType());
            $this->assertEquals(6, $sheet->getCell('K6')->getValue());
            $this->assertSame('S/ 6.00', $sheet->getCell('B8')->getValue());
        } finally {
            unlink($file);
        }

        $pdf = $this->get(route('admin.sales', $filters + ['formato' => 'pdf']))->assertOk()->assertDownload('garita-ventas.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get(route('admin.cash', ['desde' => '', 'hasta' => '', 'estado' => 'abierta']))
            ->assertOk()->assertSee('#'.$cash->id)->assertSee('S/ 37.00');
        $cash->forceFill(['closed_at' => now(), 'expected_cents' => 3700, 'counted_cents' => 3600, 'difference_cents' => -100])->save();
        $this->get(route('admin.cash', ['desde' => '', 'hasta' => '', 'diferencia' => 'faltante']))
            ->assertOk()->assertSee('−S/ 1.00');
        $cashPdf = $this->get(route('admin.cash', ['caja' => $cash->id, 'formato' => 'pdf']))->assertOk()->assertDownload('garita-cajas.pdf');
        $this->assertStringStartsWith('%PDF-', $cashPdf->getContent());
        $cashExport = $this->get(route('admin.cash', ['caja' => $cash->id, 'formato' => 'xlsx']))->assertOk()->assertDownload('garita-cajas.xlsx');
        $cashFile = $cashExport->baseResponse->getFile()->getPathname();
        try {
            $sheet = IOFactory::load($cashFile)->getActiveSheet();
            $this->assertEquals(-1, $sheet->getCell('L5')->getValue());
        } finally {
            unlink($cashFile);
        }
    }

    private function switchTo(User $user): void
    {
        $this->flushSession();
        $this->actingAs($user);
    }

    private function createCash(User $cashier): CashRegister
    {
        return CashRegister::create(['user_id' => $cashier->id, 'opening_cents' => 2000, 'opened_at' => now()]);
    }

    private function addSale(CashRegister $cash, int $number, string $instant, int $amount, string $status = 'valid'): void
    {
        $sale = new Sale([
            'cash_register_id' => $cash->id, 'document_type' => 'ticket', 'series' => 'T001', 'number' => $number,
            'concept' => 'Otro monto', 'quantity' => 1, 'unit_price_cents' => $amount, 'total_cents' => $amount,
            'idempotency_key' => (string) Str::uuid(),
            'ticket_snapshot' => ['cashier' => 'Cajero de prueba', 'customer' => '=FERIA'],
        ]);
        $sale->forceFill(['created_at' => $instant, 'status' => $status])->save();
    }
}
