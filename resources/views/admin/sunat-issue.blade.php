@extends('layouts.admin', ['title' => $invoice ? 'Emitir factura' : 'Emitir boleta'])

@section('admin')
<a href="{{ route('admin.turn', $cash) }}" class="inline-flex min-h-11 items-center font-semibold text-operational underline">Volver a caja #{{ $cash->id }}</a>
<h1 class="text-2xl font-bold">Emitir {{ $invoice ? 'factura' : 'boleta' }} · Caja #{{ $cash->id }}</h1>
<p class="mt-2 text-slate-700">Total a emitir: <strong>{{ \App\Support\Pen::format($total) }}</strong> en cobros válidos. El fondo de apertura y los anulados no se incluyen.</p>
@error('billing') <p role="alert" class="mt-3 rounded-md bg-red-50 p-3 text-red-900">{{ $message }}</p> @enderror

@php($identityRequired = $invoice || $total > 70000)
<form method="POST" action="{{ route('admin.sunat.issue', [$cash, $type]) }}" class="mt-4 grid max-w-xl gap-4 rounded-lg border border-slate-200 bg-white p-5"
    x-data="{ submitting: false }" @submit="if (submitting) $event.preventDefault(); else submitting = true" @pageshow.window="submitting = false">
    @csrf
    <x-admin.field name="customer_number" :label="$invoice ? 'RUC del cliente' : 'DNI del cliente'"
        inputmode="numeric" :maxlength="$invoice ? 11 : 8" :required="$identityRequired"
        :help="$identityRequired ? null : 'Deja ambos campos vacíos para emitir a CLIENTE VARIOS.'" />
    <x-admin.field name="customer_name" :label="$invoice ? 'Razón social del cliente' : 'Nombres y apellidos del cliente'"
        maxlength="160" :required="$identityRequired" />
    <label class="flex items-start gap-2">
        <input type="checkbox" name="confirmed" value="1" class="mt-1 size-5 shrink-0" required>
        Confirmo que los cobros corresponden al cliente indicado o a un consolidado permitido por SUNAT.
    </label>
    @error('confirmed') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
    <div><button type="submit" class="admin-primary disabled:opacity-60" :disabled="submitting" x-text="submitting ? 'Enviando a SUNAT…' : 'Confirmar emisión'">Confirmar emisión</button></div>
</form>
@endsection
