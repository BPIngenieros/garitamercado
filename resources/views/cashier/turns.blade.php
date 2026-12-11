@extends('layouts.garita', ['title' => $admin ? 'Administración' : 'Mis turnos'])
@section('main-spacing', 'max-w-7xl py-6 sm:py-8')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-5">
    <div>
        <h1 class="text-2xl font-bold">{{ $admin ? 'Administración' : 'Mis turnos' }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $admin ? 'Cajas, comprobantes y anulaciones.' : 'Historial de tus cajas y comprobantes.' }}</p>
    </div>
    @unless ($admin)
        <a href="{{ route('cashier.home') }}" class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-4 font-semibold">Volver al puesto</a>
    @endunless
</div>

<ul class="mt-5 divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
    @forelse ($registers as $cash)
        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div>
                <p class="font-semibold">Caja #{{ $cash->id }}{{ $admin ? ' · '.$cash->cashier->name : '' }}</p>
                <p class="text-sm text-slate-600 tabular-nums">{{ $cash->opened_at->timezone(config('garita.timezone'))->format('d/m/Y H:i') }} · {{ $cash->closed_at ? 'Cerrada' : 'Abierta' }}</p>
            </div>
            <a href="{{ route($admin ? 'admin.turn' : 'cashier.turn', $cash) }}"
                class="inline-flex min-h-11 items-center px-3 font-semibold text-operational underline">Ver turno <span class="sr-only">de la caja {{ $cash->id }}</span></a>
        </li>
    @empty
        <li class="p-4 text-slate-600">Todavía no hay cajas registradas.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $registers->links() }}</div>
@endsection
