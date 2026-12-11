<?php

namespace App\Http\Requests;

use App\Enums\AdminCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCatalogRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('document'))) {
            $this->merge(['document' => strtoupper($this->input('document'))]);
        }
    }

    public function rules(): array
    {
        $record = $this->route('record');
        $active = $this->boolean('is_active');

        return [
            'is_active' => ['required', 'boolean'],
        ] + match ($this->route('catalog')) {
            AdminCatalog::Tariffs => [
                'name' => ['required', 'string', 'max:160'],
                'price' => ['required', 'string', 'regex:/\A[0-9]{1,7}(?:[.,][0-9]{1,2})?\z/', 'not_regex:/\A0+(?:[.,]0+)?\z/'],
                'sort_order' => ['required', 'integer', 'between:0,9999'],
                'shortcut' => ['nullable', 'integer', 'between:1,9', Rule::when($active, Rule::unique('tariffs', 'active_shortcut')->ignore($record))],
                'color' => ['nullable', 'string', 'regex:/\A#[A-Fa-f0-9]{6}\z/'],
            ],
            AdminCatalog::Fruits => [
                'name' => ['required', 'string', 'max:80', Rule::unique('fruit_types')->ignore($record)],
                'sort_order' => ['required', 'integer', 'between:0,9999'],
                'is_quick' => ['required', 'boolean'],
            ],
            AdminCatalog::Customers => [
                'name' => ['required', 'string', 'max:160'],
                'document' => ['required', 'string', 'regex:/\A[A-Z0-9]{5,20}\z/', Rule::unique('customers')->ignore($record)],
            ],
        };
    }

    public function messages(): array
    {
        return [
            'price.*' => 'Ingresa un precio positivo con hasta siete enteros y dos decimales.',
            'shortcut.unique' => 'Ese atajo ya pertenece a otra tarifa activa.',
            'shortcut.*' => 'El atajo debe ser un número entre 1 y 9.',
            'document.unique' => 'Este documento ya pertenece a un cliente.',
            'document.*' => 'Usa de 5 a 20 letras o números sin espacios.',
            'name.unique' => 'Este nombre ya está registrado.',
            'color.*' => 'Usa un color hexadecimal de seis dígitos, por ejemplo #047857.',
            '*.*' => 'Revisa el campo :attribute.',
        ];
    }
}
