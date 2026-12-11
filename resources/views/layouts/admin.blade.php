@extends('layouts.garita', ['title' => $title])
@section('main-spacing', 'max-w-7xl py-6 sm:py-8')

@section('content')
    <nav class="mb-6 flex flex-wrap gap-x-3 gap-y-1 border-b border-slate-200 pb-3" aria-label="Administración">
        @php
            $sections = [
                ['admin.home', 'Resumen', request()->routeIs('admin.home')],
                ['admin.sales', 'Ventas', request()->routeIs('admin.sales')],
                ['admin.cash', 'Cajas', request()->routeIs('admin.cash', 'admin.turn*', 'admin.settlement')],
                ['admin.documents', 'Comprobantes', request()->routeIs('admin.documents*')],
                ['admin.users', 'Usuarios', request()->routeIs('admin.users', 'admin.user.*')],
                ['admin.settings', 'Configuración', request()->routeIs('admin.settings')],
            ];
        @endphp
        @foreach ($sections as [$routeName, $name, $active])
            <a href="{{ route($routeName) }}" @if($active) aria-current="page" @endif
                class="inline-flex min-h-11 items-center rounded-md px-3 font-semibold {{ $active ? 'bg-emerald-100 text-emerald-950' : 'text-slate-700 hover:bg-slate-100' }}">{{ $name }}</a>
        @endforeach
        @foreach (\App\Enums\AdminCatalog::cases() as $section)
            @php($active = request()->route('catalog') === $section)
            <a href="{{ route('admin.catalog', $section) }}" @if($active) aria-current="page" @endif
                class="inline-flex min-h-11 items-center rounded-md px-3 font-semibold {{ $active ? 'bg-emerald-100 text-emerald-950' : 'text-slate-700 hover:bg-slate-100' }}">{{ $section->label() }}</a>
        @endforeach
    </nav>

    @if(session('status'))
        <p role="status" class="mb-4 rounded-md bg-emerald-50 px-4 py-3 font-semibold text-emerald-950">{{ session('status') }}</p>
    @endif
    @yield('admin')
@endsection
