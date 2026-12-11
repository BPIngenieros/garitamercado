<ul class="mt-2 divide-y divide-slate-200">
    @forelse ($cashes as $cash)
        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2">
            <a class="inline-flex min-h-11 items-center font-semibold text-operational underline" href="{{ route('admin.turn', $cash) }}">Caja #{{ $cash->id }} · {{ $cash->cashier->name }}</a>
            <div class="text-right tabular-nums">
                <p class="font-semibold">{{ \App\Support\Pen::format($cash->opening_cents + (int) $cash->valid_cents) }} en caja</p>
                <p class="text-sm text-slate-600">Abierta {{ $cash->opened_at->timezone(config('garita.timezone'))->format('d/m H:i') }}</p>
            </div>
        </li>
    @empty
        <li class="py-3 text-slate-600">No hay cajas abiertas.</li>
    @endforelse
</ul>
