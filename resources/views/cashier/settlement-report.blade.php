<div x-data="settlementReport">
    <a href="{{ route('cashier.print', $cash) }}" x-ref="reportLink" @click="openReport($event)"
        aria-haspopup="dialog" aria-controls="settlement-report"
        class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-4 font-semibold hover:bg-slate-100">
        Imprimir cierre 80 mm
    </a>

    <dialog id="settlement-report" x-ref="reportDialog" @close="closeReport()" aria-labelledby="settlement-report-title"
        class="m-auto h-[min(42rem,calc(100dvh-2rem))] max-h-none w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl border border-slate-200 bg-white text-slate-900 shadow-xl backdrop:bg-slate-900/50">
        <div class="grid h-full grid-rows-[auto_minmax(0,1fr)_auto]">
            <header class="border-b border-slate-200 px-4 py-3 sm:px-5">
                <h2 id="settlement-report-title" tabindex="-1" autofocus class="text-balance text-lg font-bold">Cierre de caja #{{ $cash->id }}</h2>
                <p class="mt-1 text-sm text-slate-600">Vista previa · Impresión térmica de 80 mm</p>
            </header>
            <div class="min-h-0 bg-slate-100 p-3 sm:p-4" :aria-busy="previewStatus === 'loading'">
                <div class="relative mx-auto h-full w-full max-w-sm overflow-hidden rounded-md border border-slate-200 bg-white">
                    <p x-show="previewStatus !== 'ready'" role="status"
                        class="absolute inset-0 flex items-center justify-center px-4 text-center text-sm text-slate-600"
                        x-text="previewStatus === 'loading' ? 'Cargando el reporte…' : 'No se pudo cargar la vista previa. Puedes cerrar y volver a intentarlo.'"></p>
                    <template x-if="previewOpen">
                        <iframe src="{{ route('cashier.print', ['cash' => $cash, 'vista' => 1]) }}"
                            title="Reporte del cierre de caja #{{ $cash->id }}" x-ref="reportFrame" @load="previewLoaded($event.target)"
                            :class="{ invisible: previewStatus !== 'ready' }" class="relative h-full w-full border-0"></iframe>
                    </template>
                </div>
            </div>
            <footer class="border-t border-slate-200 px-4 py-3 sm:px-5">
                <p x-show="printError" x-text="printError" role="alert" class="mb-2 text-sm text-red-800"></p>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <form method="dialog"><button type="submit" class="admin-secondary">Cerrar</button></form>
                    <a href="{{ route('cashier.settlement-pdf', $cash) }}" class="admin-secondary" download>Descargar PDF</a>
                    <button type="button" class="admin-primary disabled:opacity-50" disabled
                        :disabled="previewStatus !== 'ready'" @click="printReport()">Imprimir</button>
                </div>
            </footer>
        </div>
    </dialog>
</div>
