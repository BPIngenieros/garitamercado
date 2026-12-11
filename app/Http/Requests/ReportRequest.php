<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'cajero' => ['nullable', 'integer', 'min:1'],
            'caja' => ['nullable', 'integer', 'min:1'],
            'formato' => ['nullable', 'in:xlsx,pdf'],
        ] + ($this->routeIs('admin.sales') ? [
            'hora_desde' => ['nullable', 'date_format:H:i'],
            'hora_hasta' => ['nullable', 'date_format:H:i'],
            'tarifa' => ['nullable', 'regex:/\A(?:libre|[1-9][0-9]{0,17})\z/'],
            'fruta' => ['nullable', 'string', 'max:80'],
            'tipo' => ['nullable', 'in:ticket,nota_venta'],
            'estado' => ['nullable', 'in:valid,voided'],
            'folio' => ['nullable', 'string', 'max:40', 'regex:/\A(?:[A-Za-z0-9]{1,12}(?:-[0-9]{1,18})?|[0-9]{1,18})\z/'],
            'cliente' => ['nullable', 'string', 'max:160'],
            'placa' => ['nullable', 'string', 'max:16'],
        ] : [
            'estado' => ['nullable', 'in:abierta,cerrada'],
            'diferencia' => ['nullable', 'in:faltante,sobrante,cuadre'],
        ]);
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->validated();
            if (($data['hora_desde'] ?? null) && empty($data['desde'])) {
                $validator->errors()->add('desde', 'Selecciona la fecha inicial para filtrar por hora.');
            }
            if (($data['hora_hasta'] ?? null) && empty($data['hasta'])) {
                $validator->errors()->add('hasta', 'Selecciona la fecha final para filtrar por hora.');
            }
            if (! empty($data['desde']) && ! empty($data['hasta'])
                && ($data['desde'].' '.($data['hora_desde'] ?? '00:00')) > ($data['hasta'].' '.($data['hora_hasta'] ?? '23:59'))) {
                $validator->errors()->add('hasta', 'La fecha y hora final no pueden ser anteriores a la inicial.');
            }
        }];
    }

    public function messages(): array
    {
        return ['*.*' => 'Revisa el filtro :attribute.'];
    }

    public function filters(): array
    {
        $filters = $this->safe()->except('formato');
        if (! array_key_exists('desde', $filters) && ! array_key_exists('hasta', $filters) && empty($filters['caja'])) {
            $filters['desde'] = $filters['hasta'] = today(config('garita.timezone'))->toDateString();
        } else {
            $filters['desde'] ??= '';
            $filters['hasta'] ??= '';
        }

        return $filters;
    }
}
