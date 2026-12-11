<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\LocalAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_login_but_cannot_access_private_areas(): void
    {
        $this->withoutVite();

        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');
        $this->get(route('cashier.home'))->assertRedirectToRoute('login');
        $this->get(route('admin.home'))->assertRedirectToRoute('login');
        $this->get('/register')->assertNotFound();
    }

    public function test_cashier_can_sign_in_and_is_blocked_from_administration(): void
    {
        $this->withoutVite();
        $cashier = User::factory()->create(['username' => 'cajero.prueba']);

        $this->post(route('login.store'), ['username' => 'CAJERO.PRUEBA', 'password' => 'password'])
            ->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($cashier);
        $this->get(route('home'))->assertRedirectToRoute('cashier.home');
        $this->get(route('cashier.home'))->assertOk();
        $this->get(route('admin.home'))->assertForbidden();
        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_admin_arrives_at_the_administration_area(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->post(route('login.store'), ['username' => $admin->username, 'password' => 'password'])
            ->assertRedirectToRoute('home');
        $this->get(route('home'))->assertRedirectToRoute('admin.home');
        $this->get(route('admin.home'))->assertOk();
        $this->get(route('cashier.home'))->assertForbidden();
    }

    public function test_inactive_accounts_cannot_sign_in_or_continue_existing_sessions(): void
    {
        $cashier = User::factory()->create(['is_active' => false]);

        $this->post(route('login.store'), ['username' => $cashier->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->actingAs($cashier)->get(route('cashier.home'))
            ->assertRedirectToRoute('login')->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_failed_attempts_temporarily_limit_login(): void
    {
        $cashier = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), ['username' => $cashier->username, 'password' => 'incorrecta'])
                ->assertSessionHasErrors('username');
        }

        $this->withoutVite();
        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), ['username' => $cashier->username, 'password' => 'password'])
            ->assertOk()
            ->assertSee('Demasiados intentos.');
        $this->assertGuest();
    }

    public function test_demo_seeder_only_creates_local_accounts_and_preserves_passwords(): void
    {
        $this->seed(LocalAccountsSeeder::class);
        $this->assertDatabaseCount('users', 0);

        $this->app->detectEnvironment(fn () => 'local');
        try {
            $this->seed(LocalAccountsSeeder::class);
            $admin = User::where('username', 'admin')->firstOrFail();
            $cashier = User::where('username', 'cajero')->firstOrFail();
            $this->assertSame(UserRole::Admin, $admin->role);
            $this->assertSame(UserRole::Cashier, $cashier->role);

            $this->seed(LocalAccountsSeeder::class);
            $this->assertDatabaseCount('users', 2);
            $this->assertSame($admin->password, $admin->fresh()->password);
            $this->assertSame($cashier->password, $cashier->fresh()->password);
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_admin_can_be_provisioned_without_demo_accounts(): void
    {
        $password = 'clave-larga-de-prueba';

        $this->artisan('garita:crear-admin')
            ->expectsQuestion('Nombre completo', 'Administrador inicial')
            ->expectsQuestion('Usuario', 'Inicial')
            ->expectsQuestion('Correo electrónico', 'inicial@example.test')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', $password)
            ->expectsQuestion('Repite la contraseña', $password)
            ->assertSuccessful();

        $admin = User::where('username', 'inicial')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check($password, $admin->password));
    }
}
