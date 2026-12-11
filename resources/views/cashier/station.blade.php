@extends('layouts.garita', ['title' => $cash ? 'Puesto de cobro' : 'Caja'])
@section('main-spacing', 'max-w-7xl py-6 sm:py-8')

@section('content')
    <div x-data="cashStation(@js($station))" data-csrf="{{ csrf_token() }}">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ $cash ? 'Puesto de cobro' : 'Caja' }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ auth()->user()->name }}</p>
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

        <div class="mb-5 rounded-md border border-slate-300 bg-white px-4 py-3" x-cloak x-show="notice || pending || outdated">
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
            <section class="max-w-md rounded-lg border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-xl font-bold">Abrir caja</h2>
                <p id="opening-help" class="mt-2 text-slate-600">Ingresa el efectivo con el que empiezas el turno. Puedes abrir con S/ 0.00.</p>
                <form method="POST" action="{{ route('cashier.open') }}" class="mt-5">
                    @csrf
                    <label for="opening-amount" class="mb-2 block font-semibold">Efectivo inicial (S/)</label>
                    <input id="opening-amount" name="opening_amount" value="{{ old('opening_amount', '0.00') }}"
                        required inputmode="decimal" maxlength="10" autocomplete="off"
                        @error('opening_amount') aria-invalid="true" aria-describedby="opening-error opening-help" @else aria-describedby="opening-help" @enderror
                        class="min-h-12 w-full rounded-md border border-slate-500 px-3 text-xl font-semibold tabular-nums">
                    @error('opening_amount')
                        <p id="opening-error" class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>
                    @enderror
                        <button type="submit" disabled :disabled="locked"
                        class="mt-4 min-h-12 w-full rounded-md bg-operational px-4 font-semibold text-white hover:bg-emerald-800 disabled:opacity-60">
                        Abrir caja
                    </button>
                </form>
            </section>
        @else
            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <section aria-labelledby="tariff-title" aria-describedby="tariff-help" tabindex="0" x-ref="tariffZone"
                    @keydown="handleKey($event)" class="rounded-lg border border-slate-200 bg-white p-4 sm:p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 id="tariff-title" class="text-xl font-bold">Tarifas de ingreso</h2>
                        <div class="flex flex-wrap gap-x-4">
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm font-semibold">
                                <input type="checkbox" x-model="confirmMode" class="size-5 accent-emerald-700"> Confirmar antes de cobrar
                            </label>
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm font-semibold">
                                <input type="checkbox" x-model="shortcuts" class="size-5 accent-emerald-700"> Atajos de teclado
                            </label>
                        </div>
                    </div>
                    <p id="tariff-help" class="mb-4 text-sm text-slate-600">
                        <strong class="text-slate-800" x-text="review || confirmMode ? 'Modo confirmar:' : 'Cobro directo:'"></strong>
                        <span x-text="review || confirmMode ? 'Agrega los servicios que necesites y confirma un único cobro.' : 'Recibe el efectivo y elige la tarifa. Cada cobro directo registra un ingreso.'"></span>
                    </p>
                    <p x-cloak x-show="!tariffs.length" class="rounded-md bg-slate-100 p-4 text-slate-700">
                        No hay tarifas activas. Pide al administrador que habilite una tarifa antes de cobrar.
                    </p>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" x-cloak>
                        <template x-for="tariff in tariffs" :key="tariff.id">
                            <button type="button" @click="choose(tariff, $event)" :disabled="locked"
                                :class="selected(tariff) ? 'bg-emerald-50 ring-2 ring-operational' : ''"
                                :style="tariff.color ? { borderTopColor: tariff.color } : null"
                                :aria-keyshortcuts="shortcuts && tariff.shortcut ? String(tariff.shortcut) : null"
                                class="flex min-h-28 flex-col justify-between gap-1 rounded-md border border-slate-500 border-t-operational bg-white p-3 text-left hover:border-operational hover:bg-emerald-50 disabled:opacity-55">
                                <span class="flex w-full items-start justify-between gap-2">
                                    <span class="min-w-0 font-semibold break-words" x-text="tariff.name"></span>
                                    <kbd x-show="shortcuts && tariff.shortcut" aria-hidden="true" x-text="tariff.shortcut"
                                        class="shrink-0 rounded bg-slate-100 px-2 py-1 text-sm text-slate-700"></kbd>
                                </span>
                                <span class="text-[1.75rem] leading-tight font-bold tabular-nums" x-text="money(tariff.price)"></span>
                                <span x-show="review || confirmMode" class="text-sm font-semibold text-operational">Agregar</span>
                            </button>
                        </template>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2" x-cloak>
                        @if ($station['customAmount']['enabled'])
                            <button type="button" @click="openCustom()" :disabled="locked"
                                :aria-expanded="review && draft.custom" aria-controls="custom-sale"
                                class="min-h-11 rounded-md border border-slate-500 px-4 font-semibold disabled:opacity-60">Otro monto</button>
                        @endif
                        <button type="button" @click="toggleDetails()" :disabled="locked"
                            :aria-expanded="review && details" aria-controls="sale-details"
                            class="min-h-11 rounded-md border border-slate-500 px-4 font-semibold disabled:opacity-60">Más datos</button>
                    </div>
                    <section x-cloak x-show="fruits.length" aria-labelledby="quick-fruit-title" class="mt-4 border-t border-slate-200 pt-3">
                        <h3 id="quick-fruit-title" class="text-sm font-semibold">Fruta <span class="font-normal text-slate-600">(opcional)</span></h3>
                        <p class="mt-1 text-sm text-slate-600">Puedes seleccionar todas las frutas que necesites. Pulsa una fruta marcada para quitarla.</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="fruit in fruits" :key="fruit.id">
                                <button type="button" @click="selectFruit(fruit.id)" :aria-pressed="draft.fruitIds.includes(Number(fruit.id))"
                                    :disabled="locked"
                                    class="min-h-11 max-w-full touch-manipulation break-words rounded-md border border-slate-500 px-3 py-1 text-sm font-semibold select-none hover:bg-slate-50 active:bg-emerald-100 aria-pressed:border-operational aria-pressed:bg-emerald-100 aria-pressed:text-emerald-950 disabled:opacity-60"
                                    x-text="fruit.name"></button>
                            </template>
                        </div>
                    </section>
                    @include('cashier.review')
                </section>

                <aside aria-label="Resumen del puesto" class="grid gap-4" x-cloak>
                    <section class="rounded-lg border border-slate-200 bg-white p-4 sm:p-5" aria-labelledby="ticket-title">
                        <h2 id="ticket-title" class="text-xl font-bold">Último comprobante válido</h2>
                        <p x-show="!summary?.last" class="mt-2 text-sm text-slate-600">El primer comprobante aparecerá aquí al cobrar.</p>
                        <template x-if="summary?.last">
                            <div>
                                <div class="mt-3 flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="font-mono font-semibold" x-text="summary.last.folio"></span>
                                    <span class="font-bold tabular-nums" x-text="money(summary.last.total)"></span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600 tabular-nums" x-text="'Emitido a las ' + summary.last.time"></p>
                                <button type="button" @click="reprint(summary.last)" :disabled="busy || pending"
                                    class="mt-3 min-h-11 w-full rounded-md border border-slate-500 px-3 font-semibold hover:bg-slate-50 disabled:opacity-60">Reimprimir</button>
                            </div>
                        </template>
                    </section>
                    <section class="rounded-lg border border-slate-200 bg-slate-100 p-4 sm:p-5" aria-labelledby="summary-title">
                        <h2 id="summary-title" class="text-xl font-bold">Turno actual</h2>
                        <dl class="mt-3 grid grid-cols-[1fr_auto] gap-x-3 gap-y-2 text-sm tabular-nums">
                            <dt>Efectivo inicial</dt><dd class="text-right" x-text="money(summary?.opening ?? 0)"></dd>
                            <dt class="font-semibold">Total cobrado</dt><dd class="text-right font-bold" x-text="money(summary?.total ?? 0)"></dd>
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
                    </section>
                </aside>
            </div>
        @endif
    </div>
@endsection
