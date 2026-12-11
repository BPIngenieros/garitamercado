<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdministrator extends Command
{
    protected $signature = 'garita:crear-admin';

    protected $description = 'Crea un administrador con una contraseña ingresada de forma oculta';

    public function handle(): int
    {
        $data = [
            'name' => trim((string) $this->ask('Nombre completo')),
            'username' => Str::lower(trim((string) $this->ask('Usuario'))),
            'email' => Str::lower(trim((string) $this->ask('Correo electrónico'))),
            'password' => $this->secret('Contraseña (mínimo 12 caracteres)', false),
            'password_confirmation' => $this->secret('Repite la contraseña', false),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'max:255'],
            'username' => ['required', 'max:64', 'regex:/\A[a-z0-9._-]+\z/'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'not_regex:/\x00/', function ($attribute, $value, $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña admite hasta 72 bytes.');
                }
            }],
        ], [
            'name.*' => 'Ingresa un nombre válido (hasta 255 caracteres).',
            'username.*' => 'Ingresa un usuario válido (hasta 64 letras sin tilde, números, puntos o guiones).',
            'email.*' => 'Ingresa un correo electrónico válido.',
            'password.*' => 'La contraseña debe tener al menos 12 caracteres y coincidir con la confirmación.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->role = UserRole::Admin;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('El usuario o correo ya está en uso.');

            return self::FAILURE;
        }

        $this->info("Administrador creado: {$user->username}.");

        return self::SUCCESS;
    }
}
