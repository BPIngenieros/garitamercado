@extends('layouts.admin', ['title' => 'Configuración'])

@section('admin')
@php($ticket = $settings->ticketData())
@php($custom = $settings->customAmount())
<h1 class="text-2xl font-bold tracking-tight">Configuración del mercado</h1>
<p class="mt-1 text-sm text-slate-600">Datos del emisor, series internas y valores por defecto del puesto.</p>

<section id="actualizar-sistema" class="mt-5 rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="system-update-title">
    <h2 id="system-update-title" class="text-xl font-bold">Actualizaciones del sistema</h2>
    <p class="mt-1 text-sm text-slate-600">
        Origen: <a href="{{ \App\Services\SystemUpdate::REPOSITORY }}/tree/main" class="font-semibold text-operational underline">BPIngenieros/garitamercado · main</a>.
    </p>
    <form method="POST" action="{{ route('admin.settings.verify-repository') }}" class="mt-3">
        @csrf
        <button type="submit" class="admin-secondary">Verificar repositorio</button>
    </form>
    @if ($versions = session('repositoryVersions'))
        <div class="mt-2 text-sm text-slate-600" role="status">
            <p class="font-semibold">{{ $versions['installed'] === $versions['github'] ? 'La versión instalada coincide con GitHub.' : 'La versión instalada es distinta de la publicada en GitHub.' }}</p>
            <dl>
                <div><dt class="inline">Instalada:</dt> <dd class="inline font-mono">{{ substr($versions['installed'], 0, 12) }}</dd></div>
                <div><dt class="inline">GitHub (main):</dt> <dd class="inline font-mono">{{ substr($versions['github'], 0, 12) }}</dd></div>
            </dl>
        </div>
    @elseif ($error = session('repositoryError'))
        <p class="mt-2 text-sm font-semibold" role="status">{{ $error }}</p>
    @endif
    @if ($updateEnabled)
        <p class="mt-2 text-sm text-slate-600">Si hay una nueva versión, el sistema entrará brevemente en mantenimiento. Inicia la actualización cuando no haya cobros en curso.</p>
        @php($updateBlocked = in_array($updateStatus['status'] ?? null, ['pending', 'checking', 'updating', 'interrupted'], true))
        <div x-data="systemUpdate(@js($updateStatus), @js(route('admin.settings.update-system-status')))" class="mt-2">
            <p x-show="status.message" @if (empty($updateStatus['message'])) x-cloak @endif class="text-sm font-semibold" role="status">
                <span x-text="status.message">{{ $updateStatus['message'] ?? '' }}</span>
                <span x-text="status.version ?? ''" class="font-mono">{{ $updateStatus['version'] ?? '' }}</span>
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('admin.settings') }}#actualizar-sistema" class="admin-secondary" x-ref="statusLink"
                    x-show="blocked" @if (! $updateBlocked) x-cloak @endif @click="showStatus($event)">Consultar estado</a>
                <form method="POST" action="{{ route('admin.settings.update-system') }}" x-show="!blocked"
                    @if ($updateBlocked) x-cloak @endif @submit="submit($event)">
                    @csrf
                    <button type="submit" class="admin-primary" x-ref="updateButton">Actualizar sistema</button>
                </form>
            </div>
            <dialog x-ref="dialog" @close="restoreFocus()" aria-labelledby="update-dialog-title"
                class="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-lg border border-slate-200 bg-white p-6 text-slate-900 backdrop:bg-slate-900/45">
                <h2 id="update-dialog-title" class="text-lg font-bold">Actualización del sistema</h2>
                <div class="mt-3 flex items-start gap-3">
                    <span x-show="waiting" aria-hidden="true"
                        class="mt-0.5 size-5 shrink-0 rounded-full border-2 border-emerald-200 border-t-operational motion-safe:animate-spin"></span>
                    <div role="status" aria-atomic="true" class="min-w-0">
                        <p class="font-semibold" x-text="submitting ? 'Enviando solicitud…' : status.message || 'No hay una solicitud de actualización registrada.'"></p>
                        <p x-show="feedback" x-text="feedback" class="mt-1 text-sm text-slate-600"></p>
                        <p x-show="status.version && !submitting" x-text="status.version" class="mt-1 font-mono text-sm text-slate-600"></p>
                    </div>
                </div>
                <p x-show="waiting" class="mt-3 text-sm text-slate-600">Puedes cerrar esta ventana. La solicitud seguirá ejecutándose en el servidor.</p>
                <form method="dialog" class="mt-5 flex justify-end">
                    <button type="submit" class="admin-secondary" autofocus>Cerrar</button>
                </form>
            </dialog>
        </div>
    @else
        <p class="mt-2 text-sm text-slate-600">La actualización automática no está habilitada en esta instalación.</p>
    @endif
</section>

<form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.save') }}" class="mt-5 grid items-start gap-5 lg:grid-cols-2">
    @csrf
    @method('PUT')
    <fieldset class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5">
        <legend class="px-2 text-lg font-bold">Datos del ticket</legend>
        <x-admin.field name="company_name" label="Nombre del mercado" :value="$ticket['company']" maxlength="160" required />
        <x-admin.field name="ruc" label="RUC" :value="$ticket['ruc']" inputmode="numeric" maxlength="11" />
        <x-admin.field name="address" label="Dirección" :value="$ticket['address']" maxlength="200" />
        <x-admin.field name="footer" label="Pie del ticket" :value="$ticket['footer']" maxlength="160" />
        <x-admin.field name="logo" label="Logotipo opcional" type="file" accept="image/png" help="PNG monocromo, máximo 64 KB, 600 × 300 píxeles." class="py-2" />
        @if($logo = \App\Models\MarketSettings::logoDataUri($ticket['logo_path']))
            <img src="{{ $logo }}" alt="Logotipo guardado" class="max-h-16 max-w-40 object-contain grayscale">
            <x-admin.toggle name="remove_logo" label="Quitar logotipo de los próximos comprobantes" />
        @else
            <input type="hidden" name="remove_logo" value="0">
        @endif
    </fieldset>
    <fieldset class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5">
        <legend class="px-2 text-lg font-bold">Series y operación</legend>
        <x-admin.field name="ticket_series" label="Serie de ticket" :value="$settings->ticket_series" maxlength="12" required />
        <x-admin.field name="note_series" label="Serie de nota de venta" :value="$settings->note_series" maxlength="12" required />
        <p class="text-sm text-slate-600">Cada serie mantiene su correlativo. Volver a una serie anterior continúa desde el último folio emitido.</p>
        <x-admin.toggle name="confirm_mode" label="Pedir confirmación por defecto" :checked="$settings->confirm_mode" />
        <x-admin.toggle name="custom_enabled" label="Permitir otro monto" :checked="$custom['enabled']" />
        <x-admin.field name="custom_max" label="Límite por ingreso para otro monto (S/)" :value="substr(\App\Support\Pen::format($custom['max_cents']), 3)" inputmode="decimal" maxlength="10" required />
    </fieldset>
    <div><button type="submit" class="admin-primary">Guardar configuración</button></div>
</form>

@include('admin.sunat-settings')
@endsection
