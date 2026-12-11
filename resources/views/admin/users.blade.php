@extends('layouts.admin', ['title' => 'Usuarios'])

@section('admin')
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Usuarios</h1>
        <p class="mt-1 text-sm text-slate-600">Gestiona el acceso al puesto de cobro y a administración.</p>
    </div>
    <a href="{{ route('admin.user.create') }}" class="admin-primary">Nuevo usuario</a>
</div>
<ul class="divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
    @forelse ($accounts as $account)
        <li class="flex flex-wrap items-center justify-between gap-3 p-4">
            <div class="min-w-0">
                <p class="font-semibold break-words">{{ $account->name }}</p>
                <p class="break-words text-sm text-slate-600">{{ $account->username }} · {{ $account->role === \App\Enums\UserRole::Admin ? 'Administrador' : 'Cajero' }} · {{ $account->is_active ? 'Activo' : 'Inactivo' }}</p>
            </div>
            <a href="{{ route('admin.user.edit', $account) }}" class="admin-secondary">Editar <span class="sr-only">{{ $account->name }}</span></a>
        </li>
    @empty
        <li class="p-4 text-slate-600">No hay usuarios registrados.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $accounts->links() }}</div>
@endsection
