@extends('layouts.garita', ['title' => 'Iniciar sesión'])

@section('content')
    <div x-data="{ submitting: false }"
        @pageshow.window="if ($event.persisted) { submitting = false; if ($refs.loginPending.open) $refs.loginPending.close() }"
        class="grid items-start gap-8 md:grid-cols-[1fr_1.1fr] md:gap-16">
        <section class="max-w-sm border-t-2 border-operational pt-5" aria-labelledby="login-title">
            <h1 id="login-title" class="text-balance text-3xl font-bold tracking-tight">Iniciar sesión</h1>
            <p class="mt-3 leading-relaxed text-slate-600">Accede al puesto de cobro de ingreso de mercadería con el usuario asignado.</p>
            <p class="mt-5 text-sm text-slate-600">Si no puedes ingresar, comunícate con el administrador del mercado.</p>
        </section>

        <form method="POST" action="{{ route('login.store') }}"
            @submit="if (submitting) { $event.preventDefault() } else { submitting = true; $refs.loginPending.showModal?.() }"
            :aria-busy="submitting" class="grid gap-5 rounded-lg border border-slate-200 bg-white p-5 sm:p-8">
            @csrf

            @if (session('status'))
                <p role="status" class="rounded-md bg-amber-50 p-3 text-sm text-amber-900">{{ session('status') }}</p>
            @endif

            <div class="grid gap-2">
                <label for="username" class="font-semibold">Usuario</label>
                <input id="username" name="username" value="{{ old('username') }}" autocomplete="username"
                    autocapitalize="none" spellcheck="false" maxlength="64" required
                    @error('username') aria-invalid="true" aria-describedby="username-error" @enderror
                    class="min-h-12 w-full rounded-md border border-slate-500 px-3">
                @error('username')
                    <p id="username-error" role="alert" class="text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2" x-data="{ visible: false }">
                <label for="password" class="font-semibold">Contraseña</label>
                <div class="flex flex-wrap items-center gap-2">
                    <input id="password" type="password" :type="visible ? 'text' : 'password'" name="password"
                        autocomplete="current-password" required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        class="min-h-12 min-w-32 flex-1 rounded-md border border-slate-500 px-3">
                    <button type="button" hidden :hidden="false" @click="visible = !visible"
                        aria-controls="password" :aria-pressed="visible"
                        class="min-h-11 cursor-pointer rounded-md px-3 font-semibold text-operational hover:bg-emerald-50">
                        Ver contraseña
                    </button>
                </div>
                @error('password')
                    <p id="password-error" role="alert" class="text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" :disabled="submitting" x-text="submitting ? 'Iniciando sesión…' : 'Ingresar'"
                class="min-h-12 cursor-pointer rounded-md bg-operational px-4 font-semibold text-white hover:bg-emerald-800 disabled:cursor-wait disabled:bg-slate-600">Ingresar</button>
        </form>

        <dialog x-ref="loginPending" @cancel.prevent aria-labelledby="login-pending-title" aria-describedby="login-pending-description"
            class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-lg border border-slate-200 bg-white p-6 text-slate-900 backdrop:bg-slate-900/45">
            <h2 id="login-pending-title" tabindex="-1" autofocus class="text-xl font-bold">Iniciando sesión…</h2>
            <p id="login-pending-description" class="mt-2 text-slate-600">Espera un momento. Estamos verificando tus datos.</p>
        </dialog>
    </div>
@endsection
