@extends('layouts.garita', ['title' => 'Acceso restringido'])

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Acceso restringido</h1>
    <p class="mt-3 text-slate-600">Tu cuenta no tiene permiso para entrar a esta sección.</p>
    <a href="{{ route('home') }}" class="mt-5 inline-flex min-h-11 items-center rounded-md px-2 font-semibold text-operational underline">
        Volver a mi sección
    </a>
@endsection
