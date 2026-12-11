@extends($admin ? 'layouts.admin' : 'layouts.garita', ['title' => 'Caja #'.$cash->id])
@section('main-spacing', 'max-w-7xl py-6 sm:py-8')

@section($admin ? 'admin' : 'content')
@php($prefix = $admin ? 'admin.' : 'cashier.')
<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-5">
    <div>
        <a href="{{ route($admin ? 'admin.cash' : 'cashier.turns') }}" class="inline-flex min-h-11 items-center font-semibold text-operational underline">Volver a {{ $admin ? 'cajas' : 'mis turnos' }}</a>
        <h1 class="text-2xl font-bold">Caja #{{ $cash->id }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $summary['cashier'] }} · {{ $summary['closed'] ? 'Cerrada' : 'Abierta' }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if($admin)<a href="{{ route('admin.sales', ['caja' => $cash->id]) }}" class="admin-secondary">Reporte de ventas del turno</a>@endif
        <a href="{{ route($prefix.'settlement', $cash) }}" class="admin-secondary">{{ $summary['closed'] ? 'Ver cierre' : 'Ir al arqueo' }}</a>
    </div>
</div>

@if (!$admin && session('status')) <p role="status" class="mt-4 rounded-md bg-emerald-50 p-3 text-emerald-900">{{ session('status') }}</p> @endif
@if ($errors->any())
    <ul role="alert" class="mt-4 list-disc rounded-md bg-red-50 py-3 pr-3 pl-8 text-red-900">
        @foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach
    </ul>
@endif

@if ($admin)
    @include('admin.sunat-turn')
@endif

<h2 class="mt-6 text-xl font-bold">Comprobantes del turno</h2>
<p class="mt-2 text-sm text-slate-600 tabular-nums">
    {{ $summary['tickets'] }} válidos · {{ $summary['voided_documents'] }} anulados · {{ \App\Support\Pen::format($summary['total']) }} cobrados
</p>
<ul class="mt-4 divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
    @forelse ($sales as $sale)
        <li class="grid gap-3 px-4 py-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-semibold"><span class="font-mono">{{ $sale->folio() }}</span> · {{ $sale->concept }}</p>
                    <p class="mt-1 text-sm text-slate-600 tabular-nums">
                        {{ $sale->created_at->timezone(config('garita.timezone'))->format('d/m H:i:s') }} · {{ $sale->quantity }} ingreso(s) ·
                        {{ \App\Support\Pen::format($sale->total_cents) }} · {{ $sale->status === 'voided' ? 'Anulado' : 'Válido' }}
                    </p>
                    @if ($sale->status === 'voided')
                        <p class="mt-1 text-sm text-red-800">Anulación: {{ $sale->void_reason }}</p>
                    @endif
                    @if ($sale->hasMultipleItems())
                        <ul class="mt-1 text-sm tabular-nums" aria-label="Servicios cobrados">
                            @foreach ($sale->items as $item)
                                <li>{{ $item->concept }} × {{ $item->quantity }} · {{ \App\Support\Pen::format($item->total_cents) }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <form method="POST" target="_blank" action="{{ route($prefix.'reprint', $sale) }}">
                    @csrf
                    <input type="hidden" name="preview" value="1">
                    <button type="submit" class="min-h-11 rounded-md border border-slate-500 px-3 font-semibold">Reimprimir <span class="sr-only">{{ $sale->folio() }} en otra pestaña</span></button>
                </form>
            </div>
            @if ($admin && !$summary['closed'] && $sale->status === 'valid')
                <details>
                    <summary class="flex min-h-11 cursor-pointer items-center font-semibold text-red-800">Anular {{ $sale->folio() }}</summary>
                    <form method="POST" action="{{ route('admin.void', $sale) }}" class="grid max-w-md gap-2 rounded-md border border-red-200 bg-red-50 p-4">
                        @csrf
                        <label for="reason-{{ $sale->id }}" class="font-semibold">Motivo de anulación</label>
                        <textarea id="reason-{{ $sale->id }}" name="reason" required maxlength="240" rows="2" class="rounded-md border border-slate-500 bg-white p-2"></textarea>
                        <label class="flex min-h-11 items-center gap-2">
                            <input type="checkbox" name="refunded" value="1" required class="size-5">
                            Confirmo que devolví {{ \App\Support\Pen::format($sale->total_cents) }} en efectivo.
                        </label>
                        <button type="submit" class="min-h-11 rounded-md bg-red-800 px-4 font-semibold text-white">Registrar anulación</button>
                    </form>
                </details>
            @endif
        </li>
    @empty
        <li class="p-4 text-slate-600">Aún no hay comprobantes en este turno.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $sales->links() }}</div>
@endsection
