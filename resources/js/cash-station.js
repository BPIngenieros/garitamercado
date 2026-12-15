import { formatPen, parseCents } from './money';

function printTicket(html) {
    return new Promise((resolve, reject) => {
        const frame = document.createElement('iframe');
        frame.title = 'Ticket térmico';
        frame.tabIndex = -1;
        frame.setAttribute('aria-hidden', 'true');
        frame.style.cssText = 'position:fixed;width:1px;height:1px;opacity:0;pointer-events:none;border:0';

        const deadline = setTimeout(() => {
            frame.remove();
            reject(new Error('No se pudo preparar la vista de impresión.'));
        }, 5000);

        frame.addEventListener('load', () => {
            clearTimeout(deadline);

            try {
                const printer = frame.contentWindow;
                printer.addEventListener('afterprint', () => frame.remove(), { once: true });
                printer.print();
                resolve();
            } catch (error) {
                frame.remove();
                reject(error);
            } finally {
                setTimeout(() => frame.remove(), 120000);
            }
        }, { once: true });

        frame.srcdoc = html;
        document.body.append(frame);
    });
}

function ticketKey() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

export default function cashStation(station) {
    const storageKey = `garita.cobro:${station.saleUrl}:${station.userId}`;
    const pendingPrefix = `${storageKey}:intencion:`;
    const shortcutKey = `${storageKey}:atajos`;
    const modeKey = `${storageKey}:modo`;
    const cashId = station.summary?.cash_id;
    const recoveryMessage = 'Resultado por verificar. Consulta el cobro o reintenta la misma operación.';
    let version = 0;
    let polling = false;
    let interval;
    let handleStorage;
    let lastTap;

    function readPending() {
        const key = Object.keys(localStorage).find(key => key.startsWith(pendingPrefix));
        return key ? JSON.parse(localStorage.getItem(key)) : null;
    }

    function emptyDraft() {
        return {
            items: [], custom: false, amount: '', quantity: '1',
            documentType: 'ticket', fruitIds: [], fruitName: '', plate: '', notes: '',
            customer: null, customerDocument: '', customerName: '', customerMissing: false, customerNotice: '',
        };
    }

    return {
        tariffs: station.tariffs,
        summary: station.summary,
        pending: null,
        recoveryTicket: null,
        review: false,
        draft: emptyDraft(),
        details: false,
        customError: '',
        priceChanged: false,
        confirmMode: station.confirmMode,
        customAmount: station.customAmount,
        fruits: station.fruits,
        lookingUp: false,
        notice: '',
        busy: false,
        unavailable: false,
        outdated: false,
        shortcuts: true,

        get locked() {
            return this.busy || this.pending || this.unavailable || this.outdated || this.lookingUp;
        },

        get customPrice() {
            return parseCents(this.draft.amount);
        },

        get reviewItems() {
            const items = this.draft.items.map(({ tariff, quantity }) => ({
                tariff_id: tariff.id,
                unit_price_cents: tariff.price,
                quantity: Number(quantity),
            }));
            if (this.draft.custom) {
                items.push({ tariff_id: null, unit_price_cents: this.customPrice, quantity: Number(this.draft.quantity) });
            }
            return items;
        },

        get reviewTotal() {
            const items = this.reviewItems;
            if (!items.length || items.length > 25 || items.some(item =>
                !item.unit_price_cents || !this.validQuantity(item.quantity)
                || (item.tariff_id === null && item.unit_price_cents > this.customAmount.max_cents)
            )) {
                return null;
            }
            return items.reduce((total, item) => total + item.unit_price_cents * item.quantity, 0);
        },

        get customerUnresolved() {
            return Boolean(this.draft.customerDocument.trim() && !this.draft.customer);
        },

        init() {
            this.loadPending();
            try {
                this.shortcuts = localStorage.getItem(shortcutKey) !== 'off';
                const savedMode = localStorage.getItem(modeKey);
                this.confirmMode = savedMode === null ? station.confirmMode : savedMode === 'confirmar';
            } catch {
                // loadPending ya informa si el almacenamiento no está disponible.
            }

            this.$watch('shortcuts', value => {
                try {
                    localStorage.setItem(shortcutKey, value ? 'on' : 'off');
                } catch {
                    // La preferencia se mantiene en memoria durante esta visita.
                }
            });
            this.$watch('confirmMode', value => {
                try {
                    localStorage.setItem(modeKey, value ? 'confirmar' : 'directo');
                } catch {
                    // El modo sigue disponible durante esta visita.
                }
            });
            handleStorage = event => {
                if (event.key?.startsWith(pendingPrefix) && !this.busy) {
                    this.loadPending();
                    if (!this.pending && this.notice === recoveryMessage) {
                        this.notice = 'La otra pestaña resolvió el cobro. Revisa el último ticket.';
                        this.poll();
                    }
                }
            };
            window.addEventListener('storage', handleStorage);

            if (cashId) {
                interval = setInterval(() => this.poll(), 7000);
                this.$nextTick(() => {
                    if (!this.pending && document.activeElement === document.body) {
                        this.$refs.tariffZone.focus();
                    }
                });
            }
        },

        destroy() {
            window.removeEventListener('storage', handleStorage);
            clearInterval(interval);
        },

        loadPending() {
            try {
                this.pending = readPending();
                if (this.pending) {
                    this.notice = recoveryMessage;
                }
            } catch {
                this.unavailable = true;
                this.notice = 'El navegador no puede conservar una operación pendiente. Habilita el almacenamiento y recarga el puesto.';
            }
        },

        money: formatPen,

        validQuantity(quantity) {
            return Number.isInteger(Number(quantity)) && Number(quantity) >= 1 && Number(quantity) <= 999;
        },

        handleKey(event) {
            if (event.isComposing || event.keyCode === 229 || event.target.closest('dialog')) {
                return;
            }
            if (event.key === 'Escape' && this.review && !this.locked) {
                this.cancelReview();
                return;
            }
            if (event.target.closest('input, textarea, select, [contenteditable]')) {
                return;
            }
            if (event.repeat && (event.key === 'Enter' || event.key === ' ')) {
                event.preventDefault();
                return;
            }
            if (this.locked || event.repeat || !this.$refs.tariffZone.contains(event.target)
                || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }
            if (event.key === 'Enter' && event.target === this.$refs.tariffZone && this.review) {
                event.preventDefault();
                this.confirm(event);
                return;
            }
            if (!this.shortcuts || !/^[1-9]$/.test(event.key)) {
                return;
            }

            const tariff = this.tariffs.find(item => String(item.shortcut) === event.key);
            if (tariff) {
                event.preventDefault();
                this.choose(tariff);
            }
        },

        cancelReview() {
            this.resetDraft();
            this.notice = '';
            this.$nextTick(() => this.$refs.tariffZone.focus());
        },

        resetDraft() {
            this.review = false;
            this.details = false;
            this.customError = '';
            this.priceChanged = false;
            this.draft = emptyDraft();
        },

        selectFruit(id) {
            const fruitId = Number(id);
            const selected = this.draft.fruitIds;
            if (selected.includes(fruitId)) {
                this.draft.fruitIds = selected.filter(value => value !== fruitId);
            } else {
                selected.push(fruitId);
                this.draft.fruitName = '';
            }
        },

        fruitFields() {
            const fruitIds = [...this.draft.fruitIds];
            return {
                fruit_type_ids: fruitIds,
                fruit_name: fruitIds.length ? null : this.draft.fruitName.trim() || null,
            };
        },

        choose(tariff, event) {
            if (this.locked) {
                return;
            }
            if (!this.review && !this.confirmMode) {
                return this.start({
                    tariff_id: tariff.id,
                    unit_price_cents: tariff.price,
                    ...this.fruitFields(),
                }, event);
            }
            this.review = true;
            const line = this.draft.items.find(item => item.tariff.id === tariff.id);
            if (line) {
                const quantity = this.validQuantity(line.quantity) ? Number(line.quantity) : 0;
                line.quantity = Math.min(quantity + 1, 999);
            } else if (this.reviewItems.length < 25) {
                this.draft.items.push({ tariff, quantity: 1 });
            } else {
                this.notice = 'El cobro admite hasta 25 servicios distintos. Quita uno antes de agregar otro.';
            }
            if (!event || event.detail > 0) {
                this.$refs.tariffZone.focus({ preventScroll: true });
            }
        },

        selected(tariff) {
            return this.draft.items.some(item => item.tariff.id === tariff.id);
        },

        removeItem(tariffId) {
            this.draft.items = this.draft.items.filter(item => item.tariff.id !== tariffId);
            this.restoreFocus(this.$refs.tariffZone);
        },

        openCustom() {
            if (!this.draft.custom && this.reviewItems.length >= 25) {
                this.notice = 'El cobro admite hasta 25 servicios distintos. Quita uno antes de agregar otro.';
                return;
            }
            this.review = true;
            this.draft.custom = true;
            this.$nextTick(() => this.$refs.amount.focus());
        },

        removeCustom() {
            this.draft.custom = false;
            this.draft.amount = '';
            this.draft.quantity = '1';
            this.customError = '';
            this.restoreFocus(this.$refs.tariffZone);
        },

        confirmCustomAmount(event) {
            if (event.isComposing || event.keyCode === 229) {
                return;
            }
            event.preventDefault();
            if (event.repeat || this.locked) {
                return;
            }
            if (!this.customPrice || this.customPrice > this.customAmount.max_cents) {
                this.customError = `Ingresa un importe válido de hasta ${this.money(this.customAmount.max_cents)}.`;
                return;
            }

            return this.confirm(event);
        },

        toggleDetails() {
            this.review = true;
            this.details = !this.details;
            if (this.details) {
                this.$nextTick(() => (this.draft.fruitIds.length ? this.$refs.plate : this.$refs.fruitName).focus());
            }
        },

        keypad(key) {
            let amount = this.draft.amount;
            if (key === 'Borrar') {
                amount = amount.slice(0, -1);
            } else if (key === '.') {
                if (!/[.,]/.test(amount)) {
                    amount = (amount || '0') + '.';
                }
            } else {
                amount += key;
            }
            if (/^[0-9]{0,9}(?:[.,][0-9]{0,2})?$/.test(amount)) {
                this.draft.amount = amount;
                this.customError = '';
            }
        },

        async lookupCustomer(create) {
            this.lookingUp = true;
            this.draft.customerNotice = create ? 'Guardando cliente…' : 'Buscando cliente…';

            try {
                const payload = { document: this.draft.customerDocument.trim() };
                if (create) {
                    payload.name = this.draft.customerName.trim();
                }
                const response = await this.request(station.customerUrl, payload);
                const data = await response.json();
                if (!response.ok) {
                    this.draft.customerNotice = data.message || 'No se pudo consultar el cliente.';
                    return;
                }
                if (data.unavailable) {
                    this.draft.customerNotice = 'El cliente está inactivo. Pide al administrador que revise su estado.';
                    this.draft.customerMissing = false;
                    return;
                }
                this.draft.customer = data.customer;
                this.draft.customerMissing = !data.customer;
                this.draft.customerNotice = data.customer
                    ? `Cliente seleccionado: ${data.customer.name}.`
                    : 'No se encontró ese documento. Escribe el nombre si quieres crear el cliente.';
            } catch {
                this.draft.customerNotice = 'No se pudo consultar el cliente. Revisa la conexión.';
            } finally {
                this.lookingUp = false;
            }
        },

        changeCustomer() {
            this.draft.customer = null;
            this.draft.customerMissing = false;
            this.draft.customerNotice = '';
        },

        confirm(event) {
            if (this.reviewTotal === null || this.customerUnresolved) {
                return;
            }
            return this.start({
                items: this.reviewItems,
                document_type: this.draft.documentType,
                customer_id: this.draft.customer?.id ?? null,
                ...this.fruitFields(),
                plate: this.draft.plate.trim().toUpperCase() || null,
                notes: this.draft.notes.trim() || null,
            }, event);
        },

        async start(values, event) {
            if (this.locked) {
                return;
            }
            if (event?.detail > 0) {
                const time = performance.now();
                if (lastTap?.id === values.tariff_id && time - lastTap.time < 350) {
                    return;
                }
                lastTap = { id: values.tariff_id, time };
            }

            const previousFocus = document.activeElement;
            this.busy = true;
            version++;

            try {
                const reserve = () => {
                    this.loadPending();
                    if (this.pending || this.unavailable) {
                        return false;
                    }

                    const intent = {
                        cash_register_id: cashId,
                        ...values,
                        idempotency_key: ticketKey(),
                    };
                    localStorage.setItem(pendingPrefix + intent.idempotency_key, JSON.stringify(intent));
                    this.pending = intent;
                    return true;
                };

                const reserved = navigator.locks ? await navigator.locks.request(storageKey, reserve) : reserve();
                if (reserved) {
                    this.recoveryTicket = null;
                    await this.process(station.saleUrl, false);
                }
            } catch {
                this.notice = this.pending ? recoveryMessage : 'No se pudo iniciar el cobro. Recarga el puesto antes de volver a intentar.';
            } finally {
                this.busy = false;
                this.restoreFocus(previousFocus);
            }
        },

        async resolve(retry) {
            if (this.busy || !this.pending) {
                return;
            }
            this.busy = true;
            version++;

            try {
                await this.process(retry ? station.saleUrl : station.lookupUrl, true);
            } finally {
                this.busy = false;
                this.restoreFocus(this.$refs.tariffZone);
            }
        },

        async process(url, recovering) {
            const intent = this.pending;
            this.notice = recovering ? 'Verificando el cobro…' : 'Registrando cobro…';

            try {
                const response = await this.request(url, intent);
                const data = await response.json();

                if ((response.status === 409 && data.rejected === true) || response.status === 422) {
                    this.clearPending(intent);
                    this.notice = data.message;
                    if (intent.cash_register_id === cashId) {
                        this.recoverDraft(intent, data.price_change);
                    }
                    return;
                }
                if (!response.ok || !data.sale) {
                    this.notice = recoveryMessage;
                    return;
                }

                this.updateSummary(data.summary);
                this.clearPending(intent);
                this.resetDraft();
                const { folio } = data.sale;
                this.notice = data.sale.status === 'voided'
                    ? `El comprobante ${folio} fue registrado y luego anulado.`
                    : `Cobro registrado: ${folio}.`;

                if (recovering || !data.ticket_html) {
                    this.recoveryTicket = data.sale;
                    return;
                }

                try {
                    await printTicket(data.ticket_html);
                    this.notice = `Cobro registrado: ${folio}. Impresión solicitada.`;
                } catch {
                    this.recoveryTicket = data.sale;
                    this.notice = `Cobro registrado: ${folio}. Usa Reimprimir para solicitar otra copia.`;
                }
            } catch {
                this.notice = recoveryMessage;
            }
        },

        clearPending(intent) {
            localStorage.removeItem(pendingPrefix + intent.idempotency_key);
            this.pending = readPending();
        },

        recoverDraft(intent, priceChange) {
            const items = intent.items ?? [intent];
            if (!this.review && (priceChange || intent.items || intent.quantity !== undefined)) {
                this.review = true;
                this.draft.items = items.filter(item => item.tariff_id !== null).map(item => {
                    const catalogTariff = this.tariffs.find(tariff => tariff.id === item.tariff_id);
                    return {
                        tariff: {
                            id: item.tariff_id,
                            name: catalogTariff?.name ?? `Tarifa #${item.tariff_id}`,
                            price: item.unit_price_cents,
                        },
                        quantity: item.quantity ?? 1,
                    };
                });
                const custom = items.find(item => item.tariff_id === null);
                if (custom) {
                    this.draft.custom = true;
                    this.draft.amount = (custom.unit_price_cents / 100).toFixed(2);
                    this.draft.quantity = String(custom.quantity ?? 1);
                }
                this.draft.documentType = intent.document_type ?? 'ticket';
                const fruitIds = intent.fruit_type_ids ?? [intent.fruit_type_id, intent.second_fruit_type_id];
                this.draft.fruitIds = fruitIds.filter(Boolean).map(Number);
                this.draft.fruitName = intent.fruit_name ?? '';
                this.draft.plate = intent.plate ?? '';
                this.draft.notes = intent.notes ?? '';
                if (intent.customer_id) {
                    this.draft.customer = { id: intent.customer_id, name: 'Cliente de la operación recuperada' };
                }
                this.details = Boolean(this.draft.customer || this.draft.fruitName
                    || this.draft.plate || this.draft.notes || this.draft.documentType !== 'ticket');
            }
            if (priceChange) {
                const tariff = this.tariffs.find(item => item.id === priceChange.id);
                if (tariff) {
                    Object.assign(tariff, priceChange);
                }
                for (const line of this.draft.items) {
                    if (line.tariff.id === priceChange.id) {
                        line.tariff = tariff ?? priceChange;
                    }
                }
                this.priceChanged = true;
            }
        },

        restoreFocus(previous) {
            this.$nextTick(() => {
                if (document.activeElement === document.body) {
                    const confirm = this.$refs.confirm;
                    const target = (this.review && confirm && !confirm.matches(':disabled') ? confirm : null)
                        ?? (previous?.isConnected && !previous.disabled ? previous : this.$refs.tariffZone);
                    target?.focus();
                }
            });
        },

        async poll() {
            if (document.hidden || this.busy || this.pending || this.outdated || polling) {
                return;
            }

            const reading = version;
            polling = true;
            try {
                const response = await this.request(station.summaryUrl);
                if (response.ok) {
                    const data = await response.json();
                    if (reading === version) {
                        this.updateSummary(data.summary);
                    }
                }
            } catch {
                // Los cobros conservan su estado; el próximo ciclo volverá a leer el resumen.
            } finally {
                polling = false;
            }
        },

        updateSummary(summary) {
            if ((summary?.cash_id ?? undefined) !== cashId) {
                this.outdated = true;
                this.notice = 'La caja cambió. Recarga el puesto antes de volver a cobrar.';
                return;
            }
            this.summary = summary;
        },

        async reprint(ticket) {
            if (this.busy || this.pending) {
                return;
            }

            this.busy = true;
            const previousFocus = document.activeElement;
            this.notice = `Preparando reimpresión de ${ticket.folio}…`;
            try {
                const response = await this.request(ticket.reprint_url, {}, 'text/html');
                if (!response.ok || response.redirected) {
                    throw new Error('El servidor no entregó el ticket.');
                }
                await printTicket(await response.text());
                this.notice = `Reimpresión solicitada: ${ticket.folio}.`;
            } catch {
                this.notice = `No se pudo solicitar la reimpresión de ${ticket.folio}. Verifica la sesión y la impresora.`;
            } finally {
                this.busy = false;
                this.restoreFocus(previousFocus);
            }
        },

        request(url, body, accept = 'application/json') {
            return fetch(url, {
                method: body ? 'POST' : 'GET',
                headers: {
                    Accept: accept,
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.$el.dataset.csrf,
                },
                body: body ? JSON.stringify(body) : undefined,
                signal: AbortSignal.timeout(8000),
                cache: 'no-store',
            });
        },
    };
}

