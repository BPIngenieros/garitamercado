@extends('layouts.admin', ['title' => 'Usuarios'])

@section('admin')
<div class="mb-4">
    <a href="{{ route('admin.users') }}" class="inline-flex min-h-11 items-center font-semibold text-operational underline">Volver a usuarios</a>
    <h1 class="text-2xl font-bold">{{ $account->exists ? 'Editar usuario' : 'Crear usuario' }}</h1>
</div>
@php($selectedRole = old('role', $account->role->value))
<form method="POST" action="{{ $account->exists ? route('admin.user.update', $account) : route('admin.user.store') }}"
    x-data="{ role: @js($selectedRole), existing: @js($account->exists), originalRole: @js($account->role->value) }"
    class="grid max-w-xl gap-4 rounded-lg border border-slate-200 bg-white p-5">
    @csrf
    @if($account->exists) @method('PUT') @endif
    <x-admin.field name="name" label="Nombre completo" :value="$account->name" maxlength="160" required />
    <x-admin.field name="username" label="Usuario" :value="$account->username" maxlength="64" autocapitalize="none" required />
    <x-admin.field name="email" label="Correo" type="email" :value="$account->email" maxlength="254" required />
    <x-admin.field name="role" label="Rol" :value="$account->role->value" :options="['cajero' => 'Cajero', 'admin' => 'Administrador']" x-model="role" required />
    <x-admin.toggle name="is_active" label="Cuenta activa" :checked="$account->is_active" />
    <x-admin.field name="password" label="Contraseña nueva" type="password" autocomplete="new-password" maxlength="72"
        :minlength="($selectedRole === 'cajero' || $account->role->value === 'admin') ? 4 : 12"
        x-bind:minlength="role === 'cajero' || originalRole === 'admin' ? 4 : 12"
        :required="!$account->exists" x-bind:required="!existing || (role === 'admin' && originalRole !== 'admin')"
        :help="($account->exists ? 'Déjala vacía para conservar la contraseña actual. ' : '').'Cajero: PIN de al menos 4 dígitos o contraseña de 12 caracteres como mínimo. '.($account->role->value === 'admin' ? 'Administrador: al menos 4 letras o números.' : 'Para asignar el rol de administrador, usa al menos 12 caracteres.')" />
    <x-admin.field name="password_confirmation" label="Confirma la contraseña" type="password" autocomplete="new-password" maxlength="72"
        :required="!$account->exists" x-bind:required="!existing || (role === 'admin' && originalRole !== 'admin')" />
    <div><button type="submit" class="admin-primary">Guardar usuario</button></div>
</form>
@endsection
