export default function adminMonitor(url) {
    let interval;
    let loading = false;
    let stopped = false;

    return {
        init() {
            interval = setInterval(() => this.refreshRegisters(), 10000);
        },

        destroy() {
            stopped = true;
            clearInterval(interval);
        },

        async refreshRegisters() {
            const target = this.$refs.registers;
            if (document.hidden || loading || target.contains(document.activeElement)) {
                return;
            }

            loading = true;
            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: AbortSignal.timeout(8000),
                });
                if (!response.ok || response.redirected) {
                    return;
                }
                const data = await response.json();
                if (!stopped && !target.contains(document.activeElement)) {
                    target.innerHTML = data.html;
                    this.$root.querySelector('[data-open-count]').textContent = data.count;
                }
            } catch {
                // Mantiene los últimos datos visibles si una actualización no llega.
            } finally {
                loading = false;
            }
        },
    };
}
