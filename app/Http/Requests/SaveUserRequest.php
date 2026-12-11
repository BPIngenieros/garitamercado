<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['username', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => strtolower($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        $user = $this->route('account');
        $cashier = $this->input('role') === UserRole::Cashier->value;
        [$shortPattern, $shortError] = match (true) {
            $cashier => ['/\A[0-9]{4,}\z/', 'Usa al menos 4 dígitos o una contraseña de 12 caracteres como mínimo.'],
            $user?->role === UserRole::Admin => ['/\A[\p{L}\p{Nd}]{4,}\z/u', 'Usa al menos 4 letras o números. Si deseas usar símbolos, usa al menos 12 caracteres.'],
            default => [null, 'La contraseña de un nuevo administrador debe tener al menos 12 caracteres.'],
        };

        return [
            'name' => ['required', 'string', 'max:160'],
            'username' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9._-]+\z/', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
            'password' => ['bail', $user ? 'nullable' : 'required', 'string', 'confirmed', 'not_regex:/\x00/', function ($attribute, string $value, $fail) use ($shortPattern, $shortError): void {
                if (strlen($value) > 72) {
                    $fail('La contraseña admite hasta 72 bytes.');
                } elseif (mb_strlen($value) < 12 && ($shortPattern === null || ! preg_match($shortPattern, $value))) {
                    $fail($shortError);
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'El usuario ya está en uso.',
            'username.regex' => 'Usa letras sin tilde, números, puntos, guiones o guiones bajos.',
            'email.unique' => 'El correo ya está en uso.',
            'password.required' => 'Ingresa una contraseña.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña.',
            'password.*' => 'Ingresa una contraseña válida.',
            '*.*' => 'Revisa el campo :attribute.',
        ];
    }
}
