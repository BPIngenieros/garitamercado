<?php

namespace App\Http\Requests;

use App\Models\CashRegister;
use Illuminate\Foundation\Http\FormRequest;

class CustomerLookupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return CashRegister::openFor($this->user()->id) !== null;
    }

    public function rules(): array
    {
        return [
            'document' => ['required', 'string', 'regex:/\A[A-Za-z0-9]{5,20}\z/'],
            'name' => ['sometimes', 'required', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'document.*' => 'Ingresa un documento de 5 a 20 letras o números, sin espacios.',
            'name.*' => 'Ingresa un nombre de hasta 160 caracteres.',
        ];
    }
}
