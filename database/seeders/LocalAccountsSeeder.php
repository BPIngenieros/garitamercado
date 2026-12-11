<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LocalAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Las cuentas de prueba solo se crean con APP_ENV=local.');

            return;
        }

        foreach (['admin' => UserRole::Admin, 'cajero' => UserRole::Cashier] as $username => $role) {
            $password = Str::random(24);
            $user = User::firstOrCreate(['username' => $username], [
                'name' => ucfirst($username).' de prueba',
                'email' => "{$username}@garita.test",
                'password' => $password,
                'role' => $role,
            ]);

            if ($user->wasRecentlyCreated) {
                $this->command?->line("Usuario: {$username} | Contraseña: {$password}");
            } else {
                $this->command?->line("Usuario {$username} existente; se conserva su contraseña.");
            }
        }
    }
}
