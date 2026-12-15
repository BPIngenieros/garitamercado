<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1@yield('viewport-options')">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased @yield('body-layout')">
    <header class="shrink-0 border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-8">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-md bg-emerald-50 text-operational">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-6" aria-hidden="true">
                        <path d="M3 20V8l9-4 9 4v12M2 20h20M7 20V10h10v10M7 14h10"/>
                    </svg>
                </span>
                <span class="font-bold">{{ config('app.name') }}</span>
            </div>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 cursor-pointer rounded-md border border-slate-500 px-4 font-semibold hover:bg-slate-100">
                        Cerrar sesión
                    </button>
                </form>
            @endauth
        </div>
    </header>
    <main class="mx-auto px-5 sm:px-8 @yield('main-spacing', 'max-w-5xl py-10 sm:py-16')">
        @yield('content')
    </main>
</body>
</html>
