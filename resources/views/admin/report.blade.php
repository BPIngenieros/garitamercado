@extends('layouts.admin', ['title' => $title])

@section('admin')
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $table->sales ? 'Fecha de emisión del comprobante.' : 'Fecha de apertura de la caja. Los totales de arqueo incluyen solo cajas cerradas.' }}
            Hora de Lima.
        </p>
        @if ($table->sales && !empty($filters['tarifa']))
            <p class="mt-1 text-sm text-slate-600">El filtro por tarifa incluye el importe completo de cada comprobante que contiene ese servicio.</p>
        @endif
    </div>
    <div class="flex flex-wrap gap-2" aria-label="Exportar el filtro actual">
        <a class="admin-secondary" href="{{ route($route, $filters + ['formato' => 'xlsx']) }}">Exportar Excel</a>
        <a class="admin-secondary" href="{{ route($route, $filters + ['formato' => 'pdf']) }}">Exportar PDF</a>
    </div>
</div>
@if (isset($exportError))<p role="alert" class="mb-4 rounded-md bg-amber-50 p-3 text-amber-950">{{ $exportError }}</p>@endif

<section class="mb-5 rounded-lg border border-slate-200 bg-white p-4" aria-labelledby="report-filters">
    <h2 id="report-filters" class="font-bold">Filtros</h2>
    @php
        $today = today(config('garita.timezone'))->toImmutable();
        $periods = [
            'Hoy' => [$today, $today], 'Ayer' => [$today->subDay(), $today->subDay()],
            'Esta semana' => [$today->startOfWeek(), $today],
            'Este mes' => [$today->startOfMonth(), $today],
        ];
    @endphp
    <div class="my-2 flex flex-wrap gap-2">
        @foreach ($periods as $label => [$start, $end])
            <a href="{{ route($route, array_replace($filters, ['desde' => $start->toDateString(), 'hasta' => $end->toDateString(), 'hora_desde' => null, 'hora_hasta' => null])) }}"
                class="inline-flex min-h-11 items-center rounded-md px-2 text-sm font-semibold text-operational underline">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route($route) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.field name="desde" label="Desde" type="date" :value="$filters['desde'] ?? ''" />
        <x-admin.field name="hasta" label="Hasta" type="date" :value="$filters['hasta'] ?? ''" />
        @if ($table->sales)
            <x-admin.field name="hora_desde" label="Hora inicial" type="time" :value="$filters['hora_desde'] ?? ''" />
            <x-admin.field name="hora_hasta" label="Hora final" type="time" :value="$filters['hora_hasta'] ?? ''" />
        @endif
        <x-admin.field name="cajero" label="Cajero" :value="$filters['cajero'] ?? ''" :options="['' => 'Todos'] + $cashiers->all()" />
        <x-admin.field name="caja" label="Número de caja" type="number" min="1" step="1" :value="$filters['caja'] ?? ''" />
        @if ($table->sales)
            <x-admin.field name="tarifa" label="Tarifa" :value="$filters['tarifa'] ?? ''" :options="['' => 'Todas', 'libre' => 'Otro monto'] + $tariffs->all()" />
            <x-admin.field name="fruta" label="Nombre de fruta" :value="$filters['fruta'] ?? ''" list="fruit-options" maxlength="80" />
            <datalist id="fruit-options">
                @foreach ($fruits as $fruit)<option value="{{ $fruit }}"></option>@endforeach
            </datalist>
            <x-admin.field name="tipo" label="Tipo de comprobante" :value="$filters['tipo'] ?? ''" :options="['' => 'Todos', 'ticket' => 'Ticket de cobro', 'nota_venta' => 'Nota de venta']" />
            <x-admin.field name="estado" label="Estado" :value="$filters['estado'] ?? ''" :options="['' => 'Todos', 'valid' => 'Válido', 'voided' => 'Anulado']" />
            <x-admin.field name="folio" label="Folio o serie" :value="$filters['folio'] ?? ''" placeholder="T001-000001" maxlength="40" />
            <x-admin.field name="placa" label="Placa" :value="$filters['placa'] ?? ''" maxlength="16" />
            <x-admin.field name="cliente" label="Cliente o documento" :value="$filters['cliente'] ?? ''" maxlength="160" />
        @else
            <x-admin.field name="estado" label="Estado" :value="$filters['estado'] ?? ''" :options="['' => 'Todos', 'abierta' => 'Abierta', 'cerrada' => 'Cerrada']" />
            <x-admin.field name="diferencia" label="Resultado del arqueo" :value="$filters['diferencia'] ?? ''" :options="['' => 'Todos', 'faltante' => 'Faltante', 'sobrante' => 'Sobrante', 'cuadre' => 'Cuadre exacto']" />
        @endif
        <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-4">
            <button type="submit" class="admin-primary">Aplicar filtros</button>
            <a class="admin-secondary" href="{{ route($route) }}">Restablecer</a>
        </div>
    </form>
</section>

@include('admin.metrics')

<section class="mt-5" aria-labelledby="report-results">
    <h2 id="report-results" class="mb-2 text-xl font-bold">{{ $records->total() }} {{ $records->total() === 1 ? 'resultado' : 'resultados' }}</h2>
    <div tabindex="0" role="region" aria-label="Tabla del reporte" class="overflow-x-auto rounded-md border border-slate-200 bg-white">
        <table class="w-full border-collapse text-sm tabular-nums">
            <caption class="sr-only">{{ $title }} · registros del filtro</caption>
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    @foreach ($table->columns() as [$label, $type])
                        <th scope="col" class="px-3 py-3 {{ in_array($type, ['money', 'number'], true) ? 'text-right' : 'text-left' }}">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($records as $record)
                    @php($row = $table->row($record))
                    <tr>
                        @foreach ($table->columns() as $key => [, $type])
                            <td class="px-3 py-2 align-middle {{ in_array($type, ['money', 'number'], true) ? 'text-right whitespace-nowrap' : 'text-left' }}">
                                @if ($key === 'cash')
                                    <a href="{{ route('admin.turn', $row['cash']) }}" class="inline-flex min-h-11 items-center font-semibold text-operational underline">#{{ $row['cash'] }}</a>
                                @elseif ($key === 'folio')
                                    <span class="font-mono">{{ $row[$key] }}</span>
                                @elseif ($key === 'status')
                                    <span class="{{ $row[$key] === 'Anulado' ? 'text-red-800' : 'text-slate-700' }}">{{ $row[$key] }}</span>
                                @else
                                    {{ $table->display($row[$key], $type) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($table->columns()) }}" class="p-5 text-slate-600">No hay registros para estos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $records->links() }}</div>
</section>
@endsection
