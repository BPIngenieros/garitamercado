<section id="sunat-turn" class="mt-6 rounded-lg border border-slate-200 bg-white p-4" aria-labelledby="sunat-turn-title">
    <h2 id="sunat-turn-title" class="text-lg font-bold">Comprobante electrónico del consolidado</h2>
    @if ($electronicDocument)
        <div class="mt-2">@include('admin.electronic-document', ['document' => $electronicDocument])</div>
    @endif
    @if (!$summary['closed'])
        <p class="mt-1 text-sm text-slate-600">La emisión está disponible después de cerrar la caja.</p>
    @elseif (!$summary['total'])
        <p class="mt-1 text-sm text-slate-600">La caja no tiene cobros válidos para facturar.</p>
    @else
        <p class="mt-1 text-sm text-slate-600">Total de cobros válidos: <strong>{{ \App\Support\Pen::format($summary['total']) }}</strong>.</p>
        <details class="mt-3" @if (session('sunat_test') || $errors->has('billing')) open @endif>
            <summary class="admin-primary w-fit cursor-pointer">{{ $electronicDocument ? 'Probar boleta o factura' : 'Emitir boleta o factura' }}</summary>
            @unless ($electronicDocument)
                <h3 class="mt-4 font-semibold">Emisión real</h3>
                @if ($billingEnabled)
                    <p class="mt-1 text-sm text-slate-600">Elige un solo comprobante para todo el consolidado.</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a class="admin-secondary" href="{{ route('admin.sunat.prepare', [$cash, '03']) }}">Emitir boleta</a>
                        <a class="admin-secondary" href="{{ route('admin.sunat.prepare', [$cash, '01']) }}">Emitir factura</a>
                    </div>
                @else
                    <p class="mt-1 text-sm text-slate-600">La emisión real está desactivada. <a class="font-semibold text-operational underline" href="{{ route('admin.settings') }}#sunat">Ir a Configuración SUNAT</a>.</p>
                @endif
            @endunless
            <div class="mt-4 border-t border-slate-200 pt-4">
                <h3 class="font-semibold">Pruebas SUNAT Beta</h3>
                <p class="mt-1 text-sm text-slate-600">Se usa el total de esta caja con un cliente de ejemplo. Las pruebas no generan un comprobante real ni consumen su correlativo.</p>
                <div class="mt-2 flex flex-wrap gap-2" x-data="{ testing: false }" @pageshow.window="testing = false">
                    @foreach (['03' => 'Probar boleta', '01' => 'Probar factura'] as $type => $label)
                        <form method="POST" action="{{ route('admin.sunat.test-turn', [$cash, $type]) }}"
                            @submit="if (testing) $event.preventDefault(); else testing = true">
                            @csrf
                            <button type="submit" class="admin-secondary disabled:opacity-60" :disabled="testing">{{ $label }}</button>
                        </form>
                    @endforeach
                    <p x-cloak x-show="testing" role="status" class="self-center text-sm text-slate-600">Enviando la prueba a SUNAT…</p>
                </div>
                @if ($testDocuments->isNotEmpty())
                    <ul class="mt-3 divide-y divide-slate-200">
                        @foreach ($testDocuments as $document)
                            <li class="py-3">@include('admin.electronic-document', ['document' => $document])</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </details>
    @endif
</section>
