<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseCashRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('close', $this->route('cash'));
    }

    public function rules(): array
    {
        return [
            'counted_amount' => ['required', 'string', 'regex:/\A[0-9]{1,12}(?:[.,][0-9]{1,2})?\z/'],
            'version' => ['required', 'integer', 'min:0'],
            'note' => [Rule::requiredIf($this->user()->role === UserRole::Admin), 'nullable', 'string', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return [
            'counted_amount.*' => 'Ingresa el efectivo contado, con hasta dos decimales.',
            'version.*' => 'El resumen del turno no es válido. Recarga la página.',
            'note.required' => 'Indica el motivo del cierre administrativo.',
            'note.max' => 'Usa hasta 240 caracteres para la observación.',
        ];
    }
}
