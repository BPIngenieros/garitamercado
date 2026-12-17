@extends($admin ? 'layouts.admin' : 'layouts.garita', ['title' => $summary['closed'] ? 'Cierre de caja' : 'Arqueo de caja'])
@section('main-spacing', 'max-w-5xl py-6 sm:py-10')

@section($admin ? 'admin' : 'content')
@php($prefix = $admin ? 'admin.' : 'cashier.')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
    <div>
        <a href="{{ route($prefix.'turn', $cash) }}" class="inline-flex min-h-11 items-center font-semibold text-operational underline">Volver al turno</a>
        <h1 class="text-2xl font-bold">{{ $summary['closed'] ? 'Cierre de caja' : 'Arqueo de caja' }} #{{ $cash->id }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $summary['cashier'] }} · {{ $summary['closed'] ? 'Cerrada' : 'Abierta' }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @unless ($admin)
            <a href="{{ route('cashier.home') }}"
                class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-4 font-semibold hover:bg-slate-100">Caja</a>
        @endunless
        @if (! $admin && $summary['closed'])
            @include('cashier.settlement-report')
        @else
            <a href="{{ route($prefix.'print', $cash) }}" target="_blank" rel="noopener"
                class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-4 font-semibold">
                {{ $summary['closed'] ? 'Imprimir cierre 80 mm' : 'Imprimir pre-cierre 80 mm' }} <span class="sr-only">(otra pestaña)</span>
            </a>
        @endif
    </div>
</div>
@if (!$admin && session('status')) <p class="mt-4 rounded-md bg-emerald-50 p-3 text-emerald-900" role="status">{{ session('status') }}</p> @endif
@error('version') <p class="mt-4 rounded-md bg-amber-50 p-3 text-amber-950" role="alert">{{ $message }}</p> @enderror

<div class="mt-5 grid items-start gap-5 md:grid-cols-2">
    <section class="rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="summary">
        <h2 id="summary" class="text-xl font-bold">Resumen del turno</h2>
        <dl class="mt-4 grid grid-cols-[1fr_auto] gap-x-3 gap-y-2 tabular-nums">
            <dt>Efectivo inicial</dt><dd class="text-right">{{ \App\Support\Pen::format($summary['opening']) }}</dd>
            <dt>Cobros válidos</dt><dd class="text-right">{{ \App\Support\Pen::format($summary['total']) }}</dd>
            <dt class="border-t border-slate-200 pt-2 font-bold">Efectivo esperado</dt>
            <dd class="border-t border-slate-200 pt-2 text-right font-bold">{{ \App\Support\Pen::format($summary['expected']) }}</dd>
            <dt>Comprobantes válidos</dt><dd class="text-right">{{ $summary['tickets'] }}</dd>
            <dt>Ingresos válidos</dt><dd class="text-right">{{ $summary['entries'] }}</dd>
            <dt>Anulados y devueltos</dt>
            <dd class="text-right">{{ $summary['voided_documents'] }} · {{ \App\Support\Pen::format($summary['voided_cents']) }}</dd>
        </dl>
        @if ($summary['groups'])
            <ul class="mt-3 divide-y divide-slate-200 border-t border-slate-200 text-sm tabular-nums" aria-label="Desglose por tarifa">
                @foreach ($summary['groups'] as $group)
                    <li class="flex justify-between gap-2 py-2">
                        <span>{{ $group['concept'] }} × {{ $group['entries'] }}</span>
                        <span class="shrink-0 font-semibold">{{ \App\Support\Pen::format($group['cents']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="rounded-lg border border-slate-200 bg-white p-5">
        @if ($summary['closed'])
            <h2 class="text-xl font-bold">Efectivo contado</h2>
            @if ($cash->counted_cents !== null)
                <p class="mt-2 text-[2rem] font-bold tabular-nums">{{ \App\Support\Pen::format($cash->counted_cents) }}</p>
                <p class="font-semibold tabular-nums {{ $cash->difference_cents < 0 ? 'text-red-800' : 'text-emerald-800' }}">
                    {{ $cash->difference_cents < 0 ? 'Faltante' : ($cash->difference_cents > 0 ? 'Sobrante' : 'Cuadre exacto') }} ·
                    {{ $cash->difference_cents > 0 ? '+' : '' }}{{ \App\Support\Pen::format($cash->difference_cents) }}
                </p>
                <p class="mt-3 text-sm text-slate-600">
                    {{ $cash->closed_at->timezone(config('garita.timezone'))->format('d/m/Y H:i:s') }} · {{ $summary['closed_by_name'] }}
                </p>
                @if ($cash->closing_note) <p class="mt-2 text-sm">Observación: {{ $cash->closing_note }}</p> @endif
            @else
                <p class="mt-2 text-slate-600">Este turno no tiene un arqueo guardado.</p>
            @endif
        @else
            <h2 class="text-xl font-bold">Contar efectivo</h2>
            <p class="mt-2 text-sm text-slate-600">Incluye el efectivo inicial. Al cerrar ya no se podrán registrar cobros en esta caja.</p>
            <form method="POST" action="{{ route($prefix.'close', $cash) }}" class="mt-4 grid gap-3"
                x-data="cashCount(@js($summary['expected']), @js(old('counted_amount', '')))">
                @csrf
                <input type="hidden" name="version" value="{{ $summary['version'] }}">
                <label for="counted" class="font-semibold">Efectivo contado (S/)</label>
                <input id="counted" name="counted_amount" value="{{ old('counted_amount') }}" x-model="counted"
                    required inputmode="decimal" maxlength="15" pattern="[0-9]{1,12}([.,][0-9]{1,2})?"
                    @error('counted_amount') aria-invalid="true" aria-describedby="counted-error" @enderror
                    class="min-h-12 w-full rounded-md border border-slate-500 px-3 text-xl font-semibold tabular-nums">
                @error('counted_amount') <p id="counted-error" role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
                <p role="status" aria-atomic="true" class="min-h-6 font-semibold tabular-nums"
                    :class="difference < 0 ? 'text-red-800' : 'text-emerald-800'" x-text="differenceLabel"></p>
                <label for="close-note" class="font-semibold">{{ $admin ? 'Motivo del cierre administrativo' : 'Observación (opcional)' }}</label>
                <textarea id="close-note" name="note" rows="2" maxlength="240" @required($admin)
                    @error('note') aria-invalid="true" aria-describedby="note-error" @enderror
                    class="rounded-md border border-slate-500 p-2">{{ old('note') }}</textarea>
                @error('note') <p id="note-error" role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
                <button type="submit" class="min-h-12 rounded-md bg-operational px-4 font-semibold text-white hover:bg-emerald-800">Confirmar cierre de caja</button>
            </form>
        @endif
    </section>
</div>
@endsection
