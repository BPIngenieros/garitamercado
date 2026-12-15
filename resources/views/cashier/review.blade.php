<section id="sale-review" x-cloak x-show="review || confirmMode" tabindex="-1" aria-labelledby="review-title"
    class="flex min-h-0 min-w-0 flex-col rounded-lg border border-slate-200 bg-white cash-desk:flex-1">
    <header class="shrink-0 border-b border-slate-200 px-4 py-3">
        <h2 id="review-title" class="text-lg font-bold">Servicios del cobro</h2>
        <p x-show="priceChanged" class="mt-1 text-sm font-semibold text-amber-950">Precio actualizado. Comprueba el total.</p>
    </header>
    <div class="min-h-0 px-4 py-3 cash-desk:grow cash-desk:overflow-y-auto cash-compact:[&_:is(input,select,button)]:scroll-mb-32"
        tabindex="0" role="region" aria-label="Detalle del cobro">
    <p x-show="!reviewItems.length" class="mb-3 text-sm text-slate-600">Selecciona una tarifa u Otro monto para empezar.</p>
    <fieldset :disabled="locked" class="grid min-w-0 gap-3">
        <legend class="sr-only">Datos del cobro</legend>
        <ul x-show="draft.items.length" class="divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
            <template x-for="line in draft.items" :key="line.tariff.id">
                <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2">
                    <div class="min-w-24 flex-1">
                        <p class="font-semibold break-words" x-text="line.tariff.name"></p>
                        <p class="text-sm text-slate-600 tabular-nums" x-text="money(line.tariff.price) + ' por ingreso'"></p>
                    </div>
                    <label class="flex items-center gap-2 text-sm font-semibold">
                        <span aria-hidden="true" class="text-slate-600">×</span>
                        <input type="number" min="1" max="999" step="1" inputmode="numeric" x-model="line.quantity"
                            :aria-label="'Cantidad de ' + line.tariff.name" :aria-invalid="!validQuantity(line.quantity)"
                            class="min-h-11 w-16 rounded-md border border-slate-400 px-2 tabular-nums">
                    </label>
                    <span class="font-bold tabular-nums" x-text="validQuantity(line.quantity) ? money(line.tariff.price * Number(line.quantity)) : '—'"></span>
                    <button type="button" @click="removeItem(line.tariff.id)" :aria-label="'Quitar ' + line.tariff.name"
                        class="min-h-11 px-1 text-sm font-semibold text-slate-600 underline">Quitar</button>
                </li>
            </template>
        </ul>
        <div id="custom-sale" x-show="draft.custom" class="rounded-md border border-slate-200 bg-white p-3">
            <label for="custom-amount" class="block font-semibold">Importe por ingreso (S/)</label>
            <p id="custom-limit" class="mt-1 text-sm text-slate-600">Máximo por ingreso: <span x-text="money(customAmount.max_cents)"></span>.</p>
            <input id="custom-amount" x-ref="amount" x-model="draft.amount" @input="customError = ''"
                @keydown.enter.stop="confirmCustomAmount($event)" autocomplete="off" inputmode="decimal" enterkeyhint="go"
                maxlength="12" :aria-invalid="Boolean(customError)" aria-describedby="custom-limit custom-enter custom-error"
                class="mt-2 min-h-12 w-full rounded-md border border-slate-500 bg-white px-3 text-xl font-semibold tabular-nums">
            <p id="custom-enter" class="mt-2 text-sm font-semibold text-slate-700">
                Pulsa <kbd class="rounded border border-slate-300 px-1 font-mono">Enter</kbd> para cobrar<span x-show="draft.items.length && reviewTotal !== null" x-text="' el total de ' + money(reviewTotal)"></span>.
            </p>
            <p id="custom-error" class="text-sm font-semibold text-red-800" role="alert" x-text="customError"></p>
            <details class="mt-1">
                <summary class="min-h-11 cursor-pointer py-2 text-sm font-semibold text-operational underline">Teclado en pantalla</summary>
                <div class="grid grid-cols-3 gap-2" aria-label="Teclado numérico">
                    <template x-for="key in ['1','2','3','4','5','6','7','8','9','.','0','Borrar']" :key="key">
                        <button type="button" @click="keypad(key)"
                            class="min-h-11 touch-manipulation rounded-md border border-slate-500 bg-white px-2 font-semibold hover:bg-emerald-50 active:bg-emerald-100"
                            :aria-label="key === '.' ? 'Punto decimal' : null" x-text="key"></button>
                    </template>
                </div>
            </details>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <label for="quantity" class="block text-sm font-semibold">Cantidad de otro monto</label>
                    <input id="quantity" type="number" x-model="draft.quantity" min="1" max="999" step="1" inputmode="numeric"
                        class="mt-1 min-h-11 w-24 rounded-md border border-slate-500 bg-white px-3 tabular-nums">
                </div>
                <button type="button" @click="removeCustom()" class="min-h-11 rounded-md border border-slate-500 px-3 font-semibold">Quitar otro monto</button>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <label for="document-type" class="text-sm font-semibold">Comprobante</label>
            <select id="document-type" x-model="draft.documentType" class="min-h-11 max-w-full rounded-md border border-slate-400 bg-white px-3 text-base">
                <option value="ticket">Ticket de cobro</option>
                <option value="nota_venta">Nota de venta</option>
            </select>
        </div>
        <div id="sale-details" x-show="details" class="grid gap-3 border-t border-slate-200 pt-3">
            <div x-show="!draft.fruitIds.length">
                <label for="fruit-name" class="block font-semibold">Otra fruta (opcional)</label>
                <input id="fruit-name" x-ref="fruitName" x-model="draft.fruitName" maxlength="80"
                    class="mt-1 min-h-11 w-full rounded-md border border-slate-500 bg-white px-3">
            </div>
            <div>
                <label for="plate" class="block font-semibold">Placa (opcional)</label>
                <input id="plate" x-ref="plate" x-model="draft.plate" maxlength="16" autocapitalize="characters"
                    class="mt-1 min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 font-mono uppercase">
            </div>
            <div>
                <label for="sale-notes" class="block font-semibold">Observación (opcional)</label>
                <input id="sale-notes" x-model="draft.notes" maxlength="240"
                    class="mt-1 min-h-11 w-full rounded-md border border-slate-500 bg-white px-3">
            </div>
            <div class="border-t border-slate-200 pt-3">
                <p class="mb-2 wrap-anywhere font-semibold" x-text="draft.customer ? draft.customer.name : 'Cliente: CLIENTE VARIOS'"></p>
                <div class="flex flex-wrap items-end gap-2">
                    <div class="min-w-0">
                        <label for="customer-document" class="block text-sm font-semibold">Documento del cliente (opcional)</label>
                        <input id="customer-document" x-model="draft.customerDocument" @input="changeCustomer()" maxlength="20" autocomplete="off"
                            class="mt-1 min-h-11 w-full rounded-md border border-slate-500 bg-white px-3">
                    </div>
                    <button type="button" @click="lookupCustomer(false)" :disabled="!draft.customerDocument.trim()"
                        class="min-h-11 rounded-md border border-slate-500 bg-white px-3 font-semibold disabled:opacity-60">Buscar cliente</button>
                    <button type="button" x-show="draft.customer" @click="draft.customerDocument = ''; draft.customerName = ''; changeCustomer()"
                        class="min-h-11 px-3 font-semibold text-operational underline">Quitar cliente</button>
                </div>
                <div x-show="draft.customerMissing" class="mt-2 flex flex-wrap items-end gap-2">
                    <div class="min-w-0">
                        <label for="customer-name" class="block text-sm font-semibold">Nombre o razón social</label>
                        <input id="customer-name" x-model="draft.customerName" maxlength="160" autocomplete="off"
                            class="mt-1 min-h-11 w-full rounded-md border border-slate-500 bg-white px-3">
                    </div>
                    <button type="button" @click="lookupCustomer(true)" :disabled="!draft.customerName.trim()"
                        class="min-h-11 rounded-md border border-slate-500 bg-white px-3 font-semibold disabled:opacity-60">Crear y seleccionar</button>
                </div>
                <p class="mt-2 text-sm text-slate-700" aria-live="polite" x-text="draft.customerNotice"></p>
            </div>
        </div>
    </fieldset>
    </div>
    <footer class="shrink-0 rounded-b-lg border-t border-slate-200 bg-slate-50 px-4 py-3 cash-compact:sticky cash-compact:bottom-0 cash-compact:z-10">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 tabular-nums">
            <p class="text-sm font-semibold">Total del comprobante</p>
            <p aria-live="polite" aria-atomic="true" class="text-3xl font-bold text-emerald-950" x-text="reviewTotal !== null ? money(reviewTotal) : '—'"></p>
        </div>
        <div class="text-sm text-slate-600">
            <p class="text-sm text-slate-600" x-show="reviewItems.length && reviewTotal === null">Revisa los importes y la cantidad de cada servicio (1 a 999).</p>
            <p class="text-sm text-slate-600" x-show="customerUnresolved">
                Busca y selecciona el cliente o borra el documento para cobrar a CLIENTE VARIOS.
            </p>
        </div>
        <div class="mt-2 flex flex-wrap gap-2">
            <button type="button" x-ref="confirm" @click="confirm($event)" :disabled="locked || reviewTotal === null || customerUnresolved"
                class="inline-flex min-h-11 flex-1 touch-manipulation items-center justify-center gap-2 rounded-md bg-operational px-4 font-semibold text-white hover:bg-emerald-800 active:bg-emerald-900 disabled:opacity-60">
                Cobrar <kbd aria-hidden="true" class="rounded border border-white/60 px-1.5 py-0.5 font-sans text-xs pointer-coarse:hidden">Enter</kbd>
            </button>
            <button type="button" @click="cancelReview()" :disabled="locked || !review"
                class="min-h-11 rounded-md border border-slate-400 px-3 font-semibold disabled:opacity-50">Cancelar</button>
        </div>
    </footer>
</section>
