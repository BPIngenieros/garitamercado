<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('void', $this->route('sale'));
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:240'], 'refunded' => ['accepted']];
    }

    public function messages(): array
    {
        return [
            'reason.*' => 'Indica el motivo de la anulación en hasta 240 caracteres.',
            'refunded.accepted' => 'Confirma que devolviste todo el efectivo de este comprobante.',
        ];
    }
}
