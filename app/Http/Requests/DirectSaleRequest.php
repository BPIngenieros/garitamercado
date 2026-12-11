<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DirectSaleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cash_register_id' => ['required', 'integer', 'min:1'],
            'tariff_id' => ['nullable', 'integer', 'min:1'],
            'unit_price_cents' => ['required_without:items', 'integer', 'between:1,999999999'],
            'idempotency_key' => ['required', 'uuid:4'],
            'quantity' => ['sometimes', 'required', 'integer', 'between:1,999'],
            'items' => ['sometimes', 'required', 'array', 'list', 'between:1,25', 'prohibits:tariff_id,unit_price_cents,quantity'],
            'items.*' => ['required', 'array:tariff_id,unit_price_cents,quantity'],
            'items.*.tariff_id' => ['nullable', 'integer', 'min:1'],
            'items.*.unit_price_cents' => ['required', 'integer', 'between:1,999999999'],
            'items.*.quantity' => ['required', 'integer', 'between:1,999'],
            'document_type' => ['sometimes', 'required', 'in:ticket,nota_venta'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'fruit_type_id' => ['nullable', 'required_with:second_fruit_type_id', 'integer', 'min:1', 'prohibits:fruit_name'],
            'second_fruit_type_id' => ['bail', 'nullable', 'integer', 'min:1', function ($attribute, $value, $fail): void {
                if ((int) $value === filter_var($this->input('fruit_type_id'), FILTER_VALIDATE_INT)) {
                    $fail('Selecciona dos frutas distintas.');
                }
            }],
            'fruit_type_ids' => ['sometimes', 'array', 'list', 'prohibits:fruit_type_id,second_fruit_type_id,fruit_name'],
            'fruit_type_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'fruit_name' => ['nullable', 'string', 'max:80'],
            'plate' => ['nullable', 'string', 'max:16', 'regex:/\A[A-Za-z0-9 -]+\z/'],
            'notes' => ['nullable', 'string', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.*' => 'La cantidad debe ser un número entero entre 1 y 999.',
            'items.between' => 'Agrega entre 1 y 25 servicios al cobro.',
            'items.*.quantity.*' => 'La cantidad de cada servicio debe ser un número entero entre 1 y 999.',
            'plate.*' => 'Ingresa una placa de hasta 16 caracteres, con letras, números, espacios o guiones.',
            'fruit_type_id.prohibits' => 'Selecciona frutas del catálogo o escribe otra.',
            'fruit_type_ids.prohibits' => 'Selecciona frutas del catálogo o escribe otra.',
            'fruit_type_ids.*.distinct' => 'Selecciona frutas distintas.',
            'fruit_name.max' => 'El nombre de la fruta admite hasta 80 caracteres.',
            'notes.max' => 'La observación admite hasta 240 caracteres.',
            '*.*' => 'Revisa los datos del cobro.',
        ];
    }

    public function intent(): array
    {
        $data = $this->validated();

        $items = array_map($this->item(...), $data['items'] ?? [$data]);
        $fruitIds = array_map(intval(...), $data['fruit_type_ids'] ?? []);
        $intent = [
            'cash_register_id' => (int) $data['cash_register_id'],
            'idempotency_key' => strtolower($data['idempotency_key']),
            'document_type' => $data['document_type'] ?? 'ticket',
            'customer_id' => isset($data['customer_id']) ? (int) $data['customer_id'] : null,
            'fruit_type_id' => $fruitIds[0] ?? (isset($data['fruit_type_id']) ? (int) $data['fruit_type_id'] : null),
            'fruit_name' => $data['fruit_name'] ?? null,
            'plate' => isset($data['plate']) ? strtoupper($data['plate']) : null,
            'notes' => $data['notes'] ?? null,
        ];

        // Conserva la firma de los cobros ya emitidos con hasta dos frutas.
        $secondFruitId = $fruitIds[1] ?? ($data['second_fruit_type_id'] ?? null);
        if ($secondFruitId !== null) {
            $intent['second_fruit_type_id'] = (int) $secondFruitId;
        }
        if (count($fruitIds) > 2) {
            $intent['additional_fruit_type_ids'] = array_slice($fruitIds, 2);
        }

        if (count($items) === 1) {
            return $intent + $items[0];
        }

        return $intent + ['items' => $items];
    }

    private function item(array $data): array
    {
        return [
            'tariff_id' => isset($data['tariff_id']) ? (int) $data['tariff_id'] : null,
            'unit_price_cents' => (int) $data['unit_price_cents'],
            'quantity' => (int) ($data['quantity'] ?? 1),
        ];
    }
}
