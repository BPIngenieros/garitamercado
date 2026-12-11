@extends('layouts.admin', ['title' => 'Resumen de administración'])

@section('admin')
@php($pen = \App\Support\Pen::class)
@php($documents = (int) $totals['valid_documents'])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Resumen del mercado</h1>
        <p class="mt-1 text-sm text-slate-600"><time datetime="{{ $date }}">{{ implode('/', array_reverse(explode('-', $date))) }}</time> · Hora de Lima</p>
    </div>
    <a class="admin-secondary" href="{{ route('admin.home') }}">Actualizar resumen</a>
</div>
<div x-data="adminMonitor(@js(route('admin.open-registers')))">
@include('admin.metrics', ['liveLabel' => 'Cajas abiertas ahora', 'metrics' => [
    'Cobrado hoy' => $pen::format((int) $totals['valid_cents']),
    'Ingresos válidos hoy' => $totals['entries'],
    'Comprobantes válidos hoy' => $totals['valid_documents'],
    'Comprobante promedio' => $pen::format($documents ? intdiv((int) $totals['valid_cents'] + intdiv($documents, 2), $documents) : 0),
    'Cajas abiertas ahora' => $openCount,
]])

<div class="mt-5 grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <section class="rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="daily-activity">
        <h2 id="daily-activity" class="text-xl font-bold">Ingresos por hora</h2>
        <p class="mt-1 text-sm text-slate-600">Cobros válidos de hoy en soles.</p>
        @if (max($hours))
            <div aria-hidden="true" class="mt-5 flex h-28 items-end gap-1 border-b border-slate-300">
                @foreach ($hours as $hour => $amount)
                    <span title="{{ sprintf('%02d:00', $hour) }} · {{ $pen::format($amount) }}" class="grow rounded-t-sm bg-operational" style="height: {{ $amount * 100 / max($hours) }}%"></span>
                @endforeach
            </div>
            <div aria-hidden="true" class="mt-1 flex justify-between text-sm text-slate-600 tabular-nums"><span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span></div>
            <details class="mt-3">
                <summary class="inline-flex min-h-11 cursor-pointer items-center font-semibold text-operational underline">Ver montos por hora</summary>
                <dl class="mt-2 grid grid-cols-2 gap-2 text-sm tabular-nums">
                    @foreach ($hours as $hour => $amount)
                        <dt>{{ sprintf('%02d:00', $hour) }}</dt><dd class="text-right">{{ $pen::format($amount) }}</dd>
                    @endforeach
                </dl>
            </details>
        @else
            <p class="mt-5 border-t border-slate-200 pt-4 text-slate-600">Todavía no hay cobros válidos hoy.</p>
        @endif
    </section>
    <section class="rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="tariff-breakdown">
        <h2 id="tariff-breakdown" class="text-xl font-bold">Desglose por tarifa</h2>
        <dl class="mt-2 divide-y divide-slate-200 tabular-nums">
            @forelse ($tariffs as $tariff)
                <div class="flex items-baseline justify-between gap-3 py-2">
                    <dt>{{ $tariff->concept }}</dt><dd class="shrink-0 font-semibold">{{ $pen::format((int) $tariff->cents) }}</dd>
                </div>
            @empty
                <div class="py-2"><dt class="sr-only">Sin datos</dt><dd class="text-sm text-slate-600">Sin ingresos por tarifa.</dd></div>
            @endforelse
        </dl>
    </section>
</div>
<section class="mt-5 rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="open-registers">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="open-registers" class="text-xl font-bold">Cajas abiertas</h2>
        <a class="admin-secondary" href="{{ route('admin.cash', ['estado' => 'abierta', 'desde' => '', 'hasta' => '']) }}">Ver todas las cajas abiertas</a>
    </div>
    <div x-ref="registers">@include('admin.open-registers')</div>
</section>
</div>
@endsection
