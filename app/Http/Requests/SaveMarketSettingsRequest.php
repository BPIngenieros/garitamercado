<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveMarketSettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['ticket_series', 'note_series'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => strtoupper($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:160'],
            'ruc' => ['nullable', 'string', 'digits:11'],
            'address' => ['nullable', 'string', 'max:200'],
            'footer' => ['nullable', 'string', 'max:160'],
            'logo' => ['nullable', 'file', 'mimes:png', 'max:64', 'dimensions:max_width=600,max_height=300'],
            'remove_logo' => ['required', 'boolean'],
            'ticket_series' => ['required', 'string', 'regex:/\A[A-Z0-9]{2,12}\z/'],
            'note_series' => ['required', 'string', 'regex:/\A[A-Z0-9]{2,12}\z/', 'different:ticket_series'],
            'confirm_mode' => ['required', 'boolean'],
            'custom_enabled' => ['required', 'boolean'],
            'custom_max' => ['required', 'string', 'regex:/\A[0-9]{1,7}(?:[.,][0-9]{1,2})?\z/', 'not_regex:/\A0+(?:[.,]0+)?\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.*' => 'Sube un PNG de hasta 64 KB y 600 × 300 píxeles.',
            'ticket_series.regex' => 'La serie debe tener de 2 a 12 letras o números.',
            'note_series.regex' => 'La serie debe tener de 2 a 12 letras o números.',
            'note_series.different' => 'Usa una serie distinta para cada tipo de comprobante.',
            'custom_max.*' => 'Ingresa un máximo positivo con hasta siete enteros y dos decimales.',
            '*.*' => 'Revisa el campo :attribute.',
        ];
    }
}
