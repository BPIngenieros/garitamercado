@extends('layouts.admin', ['title' => 'Comprobantes electrónicos'])

@section('admin')
<h1 class="text-2xl font-bold">Comprobantes electrónicos</h1>
<p class="mt-1 text-slate-600">Boletas y facturas de cajas cerradas, con su estado en SUNAT.</p>
@error('billing') <p role="alert" class="mt-3 rounded-md bg-red-50 p-3 text-red-900">{{ $message }}</p> @enderror
<ul class="mt-4 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
    @forelse ($documents as $document)
        <li class="p-4">@include('admin.electronic-document', ['document' => $document])</li>
    @empty
        <li class="p-4 text-slate-600">Todavía no hay comprobantes registrados.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $documents->links() }}</div>
@endsection
