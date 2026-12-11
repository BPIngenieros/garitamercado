<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => Str::lower($this->input('username'))]);
        }
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9._-]+\z/'],
            'password' => ['required', 'string', 'not_regex:/\x00/', function ($attribute, $value, $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Ingresa una contraseña válida.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Ingresa tu usuario.',
            'username.string' => 'Ingresa un usuario válido.',
            'username.max' => 'El usuario admite hasta 64 caracteres.',
            'username.regex' => 'Usa letras sin tilde, números, puntos, guiones o guiones bajos.',
            'password.required' => 'Ingresa tu contraseña.',
            'password.*' => 'Ingresa una contraseña válida.',
        ];
    }
}
