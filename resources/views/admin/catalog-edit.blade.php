@extends('layouts.admin', ['title' => $catalog->label()])

@section('admin')
<div class="mb-4">
    <a href="{{ route('admin.catalog', $catalog) }}" class="inline-flex min-h-11 items-center font-semibold text-operational underline">Volver a {{ $catalog->label() }}</a>
    <h1 class="text-2xl font-bold">{{ $item->exists ? 'Editar registro' : 'Agregar registro' }} · {{ $catalog->label() }}</h1>
</div>
<form method="POST" action="{{ $item->exists ? route('admin.catalog.update', [$catalog, $item->id]) : route('admin.catalog.store', $catalog) }}"
    class="grid max-w-xl gap-4 rounded-lg border border-slate-200 bg-white p-5">
    @csrf
    @if($item->exists) @method('PUT') @endif
    <x-admin.field name="name" label="Nombre" :value="$item->name" maxlength="160" required />
    @if ($catalog === \App\Enums\AdminCatalog::Tariffs)
        <x-admin.field name="price" label="Precio por ingreso (S/)" :value="$item->exists ? substr(\App\Support\Pen::format($item->price_cents), 3) : ''" inputmode="decimal" maxlength="10" required />
        <x-admin.field name="sort_order" label="Orden en el puesto" type="number" :value="$item->sort_order ?? 0" min="0" max="9999" required />
        <x-admin.field name="shortcut" label="Atajo de teclado" type="number" :value="$item->shortcut" min="1" max="9" help="Opcional. No se repite entre tarifas activas." />
        <x-admin.field name="color" label="Color identificador" :value="$item->color" maxlength="7" placeholder="#047857" help="Opcional, en formato hexadecimal." />
    @elseif ($catalog === \App\Enums\AdminCatalog::Fruits)
        <x-admin.field name="sort_order" label="Orden" type="number" :value="$item->sort_order ?? 0" min="0" max="9999" required />
        <x-admin.toggle name="is_quick" label="Mostrar como acceso rápido" :checked="$item->is_quick ?? false" />
    @else
        <x-admin.field name="document" label="Documento" :value="$item->document" maxlength="20" required />
    @endif
    <x-admin.toggle name="is_active" label="Registro activo" :checked="$item->is_active ?? true" />
    <div><button class="admin-primary" type="submit">Guardar cambios</button></div>
</form>
@endsection
