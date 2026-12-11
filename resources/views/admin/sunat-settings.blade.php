<section id="sunat" class="mt-8 border-t border-slate-200 pt-6" aria-labelledby="sunat-title">
    <h2 id="sunat-title" class="text-xl font-bold">Facturación electrónica SUNAT</h2>
    <p class="mt-1 text-sm text-slate-600">Emisión real: <strong>{{ $billing->enabled ? 'Activada' : 'Desactivada' }}</strong>.</p>
    @error('billing') <p role="alert" class="mt-2 rounded-md bg-red-50 p-3 text-red-900">{{ $message }}</p> @enderror

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.sunat.save') }}" class="mt-4 grid items-start gap-5 lg:grid-cols-2">
        @csrf
        @method('PUT')
        <fieldset class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5">
            <legend class="px-2 text-lg font-bold">Emisor y series SUNAT</legend>
            <x-admin.field name="issuer_ruc" label="RUC del emisor" :value="$billing->ruc" maxlength="11" inputmode="numeric" required />
            <x-admin.field name="legal_name" label="Razón social del emisor" :value="$billing->legal_name" maxlength="160" required />
            <x-admin.field name="issuer_address" label="Dirección fiscal" :value="$billing->address" maxlength="200" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="ubigeo" label="Ubigeo (6 dígitos)" :value="$billing->ubigeo" maxlength="6" inputmode="numeric" required />
                <x-admin.field name="establishment" label="Código de establecimiento" :value="$billing->establishment" maxlength="4" inputmode="numeric" required />
                <x-admin.field name="receipt_series" label="Serie de boleta" :value="$billing->receipt_series" maxlength="4" pattern="B[A-Za-z0-9]{3}" required />
                <x-admin.field name="receipt_start" label="Correlativo inicial boleta" :value="$billing->receipt_start" type="number" min="1" max="99999999" required />
                <x-admin.field name="invoice_series" label="Serie de factura" :value="$billing->invoice_series" maxlength="4" pattern="F[A-Za-z0-9]{3}" required />
                <x-admin.field name="invoice_start" label="Correlativo inicial factura" :value="$billing->invoice_start" type="number" min="1" max="99999999" required />
            </div>
            <p class="text-sm text-slate-600">Usa series reservadas para este sistema. Si ya emitiste en una serie, indica el siguiente correlativo disponible.</p>
            <x-admin.field name="tax" label="Afectación del servicio al IGV" :value="$billing->tax"
                :options="['' => 'Selecciona la afectación aplicable', '10' => 'Gravado al 18 % (importe incluye IGV)', '20' => 'Exonerado', '30' => 'Inafecto']" required />
        </fieldset>
        <fieldset class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5">
            <legend class="px-2 text-lg font-bold">Certificado digital y Clave SOL</legend>
            <p class="text-sm text-slate-700">
                @if ($billing->certificate_expires_at)
                    Certificado {{ $billing->certificateReady() ? 'vigente' : 'vencido' }}. Vence el {{ $billing->certificate_expires_at->timezone('America/Lima')->format('d/m/Y') }}.
                @else
                    No hay un certificado registrado.
                @endif
            </p>
            <x-admin.field name="certificate" label="Certificado tributario (.p12 o .pfx)" type="file" accept=".p12,.pfx" class="py-2"
                help="Déjalo vacío para conservar el certificado guardado." />
            <x-admin.field name="certificate_password" label="Contraseña del certificado" type="password" autocomplete="new-password" />
            <x-admin.field name="sol_user" label="Usuario secundario SOL (sin el RUC)" type="password" autocomplete="off"
                :help="$billing->sol_user ? 'Ya hay un usuario guardado. Déjalo vacío para conservarlo.' : null" />
            <x-admin.field name="sol_password" label="Contraseña SOL" type="password" autocomplete="new-password"
                :help="$billing->sol_password ? 'Ya hay una contraseña guardada. Déjala vacía para conservarla.' : null" />
            <p class="text-sm text-slate-600">Cualquier cambio en esta configuración desactiva la emisión real hasta que la actives de nuevo.</p>
        </fieldset>
        <div><button type="submit" class="admin-primary">Guardar configuración SUNAT</button></div>
    </form>

    <div class="mt-5 rounded-lg border border-slate-200 bg-white p-5">
        <h3 class="text-lg font-bold">Pruebas SUNAT Beta</h3>
        <p class="mt-1 text-sm text-slate-600">Las pruebas usan datos de ejemplo y credenciales Beta. No afectan a las cajas ni a la numeración real.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach (['03' => 'Probar boleta', '01' => 'Probar factura'] as $type => $label)
                <form method="POST" action="{{ route('admin.sunat.test', $type) }}">
                    @csrf
                    <button type="submit" class="admin-secondary">{{ $label }}</button>
                </form>
            @endforeach
        </div>
        @if ($testDocuments->isNotEmpty())
            <ul class="mt-4 divide-y divide-slate-200">
                @foreach ($testDocuments as $document)
                    <li class="py-3">@include('admin.electronic-document', ['document' => $document])</li>
                @endforeach
            </ul>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.sunat.toggle') }}" class="mt-5 grid max-w-xl gap-3">
        @csrf
        <input type="hidden" name="enabled" value="{{ $billing->enabled ? 0 : 1 }}">
        @unless ($billing->enabled)
            <label class="flex items-start gap-2">
                <input type="checkbox" name="production_confirmed" value="1" class="mt-1 size-5 shrink-0" required>
                Confirmo que el RUC está habilitado como emisor, el certificado está registrado en SUNAT y las series y el IGV son los aplicables.
            </label>
        @endunless
        @error('production_confirmed') <p role="alert" class="text-sm text-red-800">{{ $message }}</p> @enderror
        <div><button type="submit" class="admin-primary">{{ $billing->enabled ? 'Desactivar emisión real' : 'Activar facturación electrónica' }}</button></div>
    </form>
</section>
