@extends('layouts.admin', ['title' => $catalog->label()])

@section('admin')
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">{{ $catalog->label() }}</h1>
        <p class="mt-1 text-sm text-slate-600">Los cambios del catálogo no alteran los comprobantes ya emitidos.</p>
    </div>
    <a href="{{ route('admin.catalog.create', $catalog) }}" class="admin-primary">Agregar registro</a>
</div>
<ul class="divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
    @forelse ($items as $item)
        <li class="flex flex-wrap items-center justify-between gap-3 p-4">
            <div class="min-w-0">
                <p class="font-semibold break-words">{{ $item->name }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-1 text-sm text-slate-600 tabular-nums">
                    @if ($catalog === \App\Enums\AdminCatalog::Tariffs)
                        @if($item->color)<span aria-hidden="true" class="inline-block size-3 rounded-sm border border-slate-500" style="background-color:{{ $item->color }}"></span>@endif
                        {{ \App\Support\Pen::format($item->price_cents) }} · Orden {{ $item->sort_order }}
                        @if($item->shortcut) · Tecla {{ $item->shortcut }} @endif ·
                    @elseif ($catalog === \App\Enums\AdminCatalog::Fruits)
                        Orden {{ $item->sort_order }}{{ $item->is_quick ? ' · Acceso rápido' : '' }} ·
                    @else
                        Documento {{ $item->document }} ·
                    @endif
                    {{ $item->is_active ? 'Activo' : 'Inactivo' }}
                </p>
            </div>
            <a href="{{ route('admin.catalog.edit', ['catalog' => $catalog, 'record' => $item->id]) }}"
                class="admin-secondary">Editar <span class="sr-only">{{ $item->name }}</span></a>
        </li>
    @empty
        <li class="p-4 text-slate-600">Todavía no hay registros en este catálogo.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
