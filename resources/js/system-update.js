export default function systemUpdate(status, statusUrl) {
    return {
        status,
        submitting: false,
        polling: false,
        timer: null,
        feedback: '',

        get waiting() {
            return this.submitting || ['pending', 'checking', 'updating'].includes(this.status.status);
        },

        get blocked() {
            return this.waiting || this.status.status === 'interrupted';
        },

        async submit(event) {
            if (!this.$refs.dialog.showModal) return;

            event.preventDefault();
            if (this.blocked) return;

            const form = event.currentTarget;
            this.submitting = true;
            this.feedback = '';
            this.$refs.dialog.showModal();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    signal: AbortSignal.timeout(15000),
                });
                if (response.ok) {
                    this.status = await response.json();
                } else if (response.status === 503) {
                    this.status = { status: 'checking', message: 'Consultando el estado de la actualización…' };
                } else {
                    this.status = { message: 'No se pudo enviar la solicitud. Recarga Configuración antes de volver a intentarlo.' };
                }
            } catch {
                this.status = { status: 'checking', message: 'No se confirmó el envío. Consultando si la solicitud se registró…' };
            } finally {
                this.submitting = false;
            }

            if (this.waiting) this.poll();
        },

        showStatus(event) {
            if (!this.$refs.dialog.showModal) return;

            event.preventDefault();
            this.$refs.dialog.showModal();
            if (!this.submitting) this.poll();
        },

        async poll() {
            if (this.polling || !this.$refs.dialog?.open) return;

            clearTimeout(this.timer);
            this.polling = true;

            try {
                const response = await fetch(statusUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: AbortSignal.timeout(10000),
                });
                if ([401, 403, 419].includes(response.status)) {
                    this.status = { message: 'No puedes consultar el estado en esta sesión. Recarga la página.' };
                    this.feedback = '';
                } else if (response.status === 503) {
                    this.feedback = 'El sistema está en mantenimiento. La consulta se reanudará automáticamente.';
                } else if (response.ok) {
                    this.status = await response.json();
                    this.feedback = '';
                } else {
                    throw new Error();
                }
            } catch {
                this.feedback = 'No se pudo leer el estado. Se volverá a consultar en unos segundos.';
            } finally {
                this.polling = false;
            }

            if (this.waiting && this.$refs.dialog?.open) {
                this.timer = setTimeout(() => this.poll(), 5000);
            }
        },

        restoreFocus() {
            clearTimeout(this.timer);
            this.$nextTick(() => (this.blocked ? this.$refs.statusLink : this.$refs.updateButton)?.focus());
        },

        destroy() {
            clearTimeout(this.timer);
        },
    };
}
