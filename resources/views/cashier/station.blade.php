@extends('layouts.garita', ['title' => $cash ? 'Puesto de cobro' : 'Caja'])
@section('main-spacing', $cash ? 'w-full max-w-7xl py-4 cash-desk:min-h-0 cash-desk:flex-1 cash-desk:py-2' : 'max-w-7xl py-6 sm:py-8')
@if ($cash)
    @section('body-layout', 'cash-desk:flex cash-desk:h-dvh cash-desk:min-h-0 cash-desk:flex-col')
    @section('viewport-options', ', interactive-widget=resizes-content')
@endif

@section('content')
    <div x-data="cashStation(@js($station))" data-csrf="{{ csrf_token() }}" class="cash-desk:flex cash-desk:h-full cash-desk:flex-col">
        <div class="mb-4 flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 cash-desk:mb-3 cash-desk:pb-2">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight">{{ $cash ? 'Puesto de cobro' : 'Caja' }}</h1>
                <p class="mt-1 wrap-anywhere text-sm text-slate-600">{{ auth()->user()->name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($cash)
                    <p class="rounded-md bg-emerald-100 px-3 py-2 text-sm font-semibold text-emerald-900 tabular-nums">
                        Caja #{{ $cash->id }} · Abierta desde {{ $cash->opened_at->timezone(config('garita.timezone'))->format('H:i') }}
                    </p>
                    <a href="{{ route('cashier.settlement', $cash) }}" x-cloak x-show="!busy && !pending"
                        class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-3 text-sm font-semibold">Cerrar caja</a>
                @else
                    <p class="rounded-md bg-slate-200 px-3 py-2 text-sm font-semibold">Sin caja abierta</p>
                @endif
                <a href="{{ route('cashier.turns') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-operational underline">Mis turnos</a>
            </div>
        </div>

        <noscript><p class="mb-4 rounded-md bg-amber-50 p-3 text-amber-900">Activa JavaScript para usar el puesto de cobro.</p></noscript>

        <div class="mb-3 shrink-0 rounded-md border border-slate-300 bg-white px-4 py-2" x-cloak x-show="notice || pending || outdated">
            <p role="status" aria-atomic="true" class="font-semibold"
                :class="pending && !busy ? 'text-amber-900' : 'text-slate-900'" x-text="notice"></p>
            <div class="mt-2 flex flex-wrap gap-2" x-show="pending || recoveryTicket">
                <button type="button" x-show="pending" @click="resolve(false)" :disabled="busy"
                    class="min-h-11 rounded-md border border-slate-500 px-3 font-semibold disabled:opacity-50">Verificar cobro</button>
                <button type="button" x-show="pending" @click="resolve(true)" :disabled="busy"
                    class="min-h-11 rounded-md border border-slate-500 px-3 font-semibold disabled:opacity-50">Reintentar mismo cobro</button>
                <button type="button" x-show="recoveryTicket && !pending" @click="reprint(recoveryTicket)" :disabled="busy"
                    class="min-h-11 rounded-md border border-slate-500 px-3 font-semibold disabled:opacity-50">Reimprimir ticket recuperado</button>
            </div>
            <a x-show="outdated" href="{{ route('cashier.home') }}"
                class="inline-flex min-h-11 items-center font-semibold text-operational underline">Recargar puesto</a>
        </div>

        @if (! $cash)
            <section class="max-w-md rounded-lg border border-slate-200 bg-white p-5 sm:p-6"
                x-data="{ opening: false }"
                @pageshow.window="if ($event.persisted) { opening = false; if ($refs.openingDialog.open) $refs.openingDialog.close() }">
                <h2 class="text-xl font-bold">Abrir caja</h2>
                <p id="opening-help" class="mt-2 text-slate-600">Ingresa el efectivo con el que empiezas el turno. Puedes abrir con S/ 0.00.</p>
                <form method="POST" action="{{ route('cashier.open') }}" class="mt-5" :aria-busy="opening"
                    @submit="if (opening || locked) { $event.preventDefault() } else { opening = true; $refs.openingDialog.showModal?.() }">
                    @csrf
                    <label for="opening-amount" class="mb-2 block font-semibold">Efectivo inicial (S/)</label>
                    <input id="opening-amount" name="opening_amount" value="{{ old('opening_amount', '0.00') }}"
                        required inputmode="decimal" maxlength="10" autocomplete="off"
                        @error('opening_amount') aria-invalid="true" aria-describedby="opening-error opening-help" @else aria-describedby="opening-help" @enderror
                        class="min-h-12 w-full rounded-md border border-slate-500 px-3 text-xl font-semibold tabular-nums">
                    @error('opening_amount')
                        <p id="opening-error" class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>
                    @enderror
                    <button type="submit" disabled :disabled="locked || opening"
                        class="mt-4 min-h-12 w-full rounded-md bg-operational px-4 font-semibold text-white hover:bg-emerald-800 disabled:opacity-60">
                        Abrir caja
                    </button>
                </form>
                <dialog x-ref="openingDialog" @cancel.prevent aria-labelledby="opening-dialog-title" aria-describedby="opening-dialog-help"
                    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-lg border border-slate-200 bg-white p-6 text-slate-900 backdrop:bg-slate-900/45">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="size-5 shrink-0 rounded-full border-2 border-emerald-200 border-t-operational motion-safe:animate-spin"></span>
                        <h2 id="opening-dialog-title" tabindex="-1" autofocus class="text-xl font-bold">Abriendo caja…</h2>
                    </div>
                    <p id="opening-dialog-help" class="mt-2 text-slate-600">Espera un momento mientras se registra la apertura del turno.</p>
                </dialog>
            </section>
        @else
            <div @keydown="handleKey($event)" class="grid min-h-0 flex-1 grid-cols-[minmax(0,1fr)] gap-3 cash-desk:grid-cols-[minmax(0,3fr)_minmax(18rem,2fr)] cash-desk:grid-rows-[minmax(0,1fr)] cash-desk:lg:grid-cols-[minmax(0,1fr)_clamp(18rem,32%,26rem)]">
                <section aria-labelledby="tariff-title" aria-describedby="tariff-help" tabindex="0" x-ref="tariffZone"
                    class="@container/tariffs rounded-lg border border-slate-200 bg-white p-3 cash-desk:max-h-full cash-desk:min-h-0 cash-desk:self-start cash-desk:overflow-y-auto cash-roomy:self-stretch cash-roomy:p-3.5">
                    <div class="mb-1 flex flex-wrap items-center justify-between gap-x-3">
                        <h2 id="tariff-title" class="text-balance text-lg font-bold">Tarifas de ingreso</h2>
                        <div class="flex flex-wrap gap-x-4">
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm font-semibold cash-desk:pointer-fine:min-h-9">
                                <input type="checkbox" x-model="confirmMode" class="size-5 accent-emerald-700"> Confirmar antes de cobrar
                            </label>
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm font-semibold cash-desk:pointer-fine:min-h-9">
                                <input type="checkbox" x-model="shortcuts" class="size-5 accent-emerald-700"> Atajos de teclado
                            </label>
                        </div>
                    </div>
                    <p id="tariff-help" class="mb-2 text-sm text-pretty text-slate-600">
                        <strong class="text-slate-800" x-text="review || confirmMode ? 'Modo confirmar:' : 'Cobro directo:'"></strong>
                        <span x-text="review || confirmMode ? 'Agrega las tarifas y revisa el total antes de cobrar.' : 'Recibe el efectivo y elige la tarifa. Cada cobro directo registra un ingreso.'"></span>
                    </p>
                    <p x-cloak x-show="!tariffs.length" class="rounded-md bg-slate-100 p-4 text-slate-700">
                        No hay tarifas activas. Pide al administrador que habilite una tarifa antes de cobrar.
                    </p>
                    <a href="#sale-review" x-cloak x-show="review || confirmMode"
                        class="sticky top-0 z-10 mb-3 flex min-h-11 touch-manipulation flex-wrap items-center justify-between gap-x-2 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-950 cash-desk:hidden">
                        Ver cobro <span class="tabular-nums" x-show="reviewTotal !== null" x-text="money(reviewTotal)"></span>
                    </a>
                    <div class="grid grid-cols-2 gap-1.5 cash-roomy:gap-2 @[23rem]/tariffs:grid-cols-3 @[36rem]/tariffs:grid-cols-4 @[47rem]/tariffs:grid-cols-5" x-cloak>
                        <template x-for="tariff in tariffs" :key="tariff.id">
                            <button type="button" @click="choose(tariff, $event)" :disabled="locked"
                                :class="selected(tariff) ? 'bg-emerald-50 ring-2 ring-operational' : ''"
                                :style="tariff.color ? { borderTopColor: tariff.color } : null"
                                :aria-keyshortcuts="shortcuts && tariff.shortcut ? String(tariff.shortcut) : null"
                                class="flex min-h-14 min-w-0 cursor-pointer touch-manipulation flex-col justify-between gap-0.5 rounded-md border border-slate-400 border-t-operational bg-white px-2.5 py-1.5 text-left hover:border-operational hover:bg-emerald-50 active:bg-emerald-100 disabled:cursor-default disabled:opacity-55 cash-roomy:min-h-25 cash-roomy:py-2">
                                <span class="flex w-full items-start justify-between gap-1">
                                    <span class="min-w-0 wrap-anywhere text-sm/4 font-semibold cash-roomy:text-base/5" x-text="tariff.name"></span>
                                    <kbd x-show="shortcuts && tariff.shortcut" aria-hidden="true" x-text="tariff.shortcut"
                                        class="shrink-0 rounded bg-slate-100 px-1 font-sans text-xs/4 tabular-nums text-slate-700"></kbd>
                                </span>
                                <span class="max-w-full wrap-anywhere text-lg/5 font-bold tabular-nums cash-roomy:text-[1.625rem]/[1.12]" x-text="money(tariff.price)"></span>
                            </button>
                        </template>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2" x-cloak>
                        @if ($station['customAmount']['enabled'])
                            <button type="button" @click="openCustom()" :disabled="locked"
                                :aria-expanded="review && draft.custom" aria-controls="custom-sale"
                                class="min-h-11 rounded-md border border-slate-500 px-3 text-sm font-semibold disabled:opacity-60 cash-desk:pointer-fine:min-h-9">Otro monto</button>
                        @endif
                        <button type="button" @click="toggleDetails()" :disabled="locked"
                            :aria-expanded="review && details" aria-controls="sale-details"
                            class="min-h-11 rounded-md border border-slate-500 px-3 text-sm font-semibold disabled:opacity-60 cash-desk:pointer-fine:min-h-9">Más datos</button>
                    </div>
                    <section x-cloak x-show="fruits.length" aria-labelledby="quick-fruit-title" class="mt-3 border-t border-slate-200 pt-2 cash-roomy:pt-2.5">
                        <h3 id="quick-fruit-title" class="text-sm font-semibold cash-roomy:text-base">Fruta <span class="font-normal text-slate-600">(opcional)</span></h3>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <template x-for="fruit in fruits" :key="fruit.id">
                                <button type="button" @click="selectFruit(fruit.id)" :aria-pressed="draft.fruitIds.includes(Number(fruit.id))"
                                    :disabled="locked"
                                    class="min-h-11 max-w-full touch-manipulation break-words rounded-md border border-slate-500 px-2.5 py-1 text-sm font-semibold select-none hover:bg-slate-50 active:bg-emerald-100 aria-pressed:border-operational aria-pressed:bg-emerald-100 aria-pressed:text-emerald-950 disabled:opacity-60 cash-desk:pointer-fine:min-h-9 cash-roomy:px-3 cash-roomy:text-base cash-roomy:pointer-fine:min-h-11"
                                    x-text="fruit.name"></button>
                            </template>
                        </div>
                    </section>
                </section>

                <div class="flex min-h-0 min-w-0 flex-col gap-3" x-cloak>
                    <section class="shrink-0 rounded-lg border border-slate-200 bg-white px-4 py-2.5" aria-labelledby="ticket-title">
                        <h2 id="ticket-title" class="text-sm font-semibold">Último comprobante válido</h2>
                        <p x-show="!summary?.last" class="mt-1 text-sm text-slate-600">Aún no hay cobros en este turno.</p>
                        <template x-if="summary?.last">
                            <div class="flex flex-wrap items-center justify-between gap-x-3">
                                <div class="flex flex-wrap items-baseline gap-x-2 tabular-nums">
                                    <span class="font-semibold" x-text="summary.last.folio"></span>
                                    <span class="font-bold" x-text="money(summary.last.total)"></span>
                                    <span class="text-xs text-slate-600" x-text="summary.last.time"></span>
                                </div>
                                <button type="button" @click="reprint(summary.last)" :disabled="busy || pending"
                                    class="min-h-11 px-2 text-sm font-semibold text-operational underline disabled:opacity-60">Reimprimir</button>
                            </div>
                        </template>
                    </section>
                    @include('cashier.review')
                    <details class="shrink-0 rounded-lg border border-slate-200 bg-slate-100 px-4">
                        <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold">
                            Turno actual <span class="ml-2 font-normal text-slate-700 tabular-nums" x-text="money(summary?.total ?? 0) + ' cobrados'"></span>
                        </summary>
                        <div class="pb-3 cash-desk:max-h-28 cash-desk:overflow-y-auto" tabindex="0" role="region" aria-label="Detalle del turno">
                            <dl class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-2 text-sm tabular-nums">
                                <dt>Efectivo inicial</dt><dd class="text-right" x-text="money(summary?.opening ?? 0)"></dd>
                                <dt>Ingresos</dt><dd class="text-right" x-text="summary?.entries ?? 0"></dd>
                                <dt>Comprobantes</dt><dd class="text-right" x-text="summary?.tickets ?? 0"></dd>
                            </dl>
                            <ul class="mt-3 divide-y divide-slate-300 text-sm tabular-nums" aria-label="Cobrado por tarifa">
                                <template x-for="group in summary?.groups ?? []" :key="group.key">
                                    <li class="flex justify-between gap-2 py-2">
                                        <span x-text="group.concept + ' × ' + group.entries"></span>
                                        <span class="shrink-0 font-semibold" x-text="money(group.cents)"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </details>
                </div>
            </div>
        @endif
    </div>
@endsection
