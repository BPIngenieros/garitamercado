<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenCashRequest extends FormRequest
{
    public function rules(): array
    {
        return ['opening_amount' => ['required', 'string', 'regex:/\A[0-9]{1,7}(?:[.,][0-9]{1,2})?\z/']];
    }

    public function messages(): array
    {
        return ['opening_amount.*' => 'Ingresa un monto de 0 a 9999999.99, con hasta dos decimales.'];
    }
}
