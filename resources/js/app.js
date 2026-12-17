import Alpine from 'alpinejs';
import adminMonitor from './admin-monitor';
import cashStation from './cash-station';
import { formatPen, parseCents } from './money';
import settlementReport from './settlement-report';
import systemUpdate from './system-update';

Alpine.data('cashStation', cashStation);
Alpine.data('adminMonitor', adminMonitor);
Alpine.data('settlementReport', settlementReport);
Alpine.data('systemUpdate', systemUpdate);
Alpine.data('cashCount', (expected, counted) => ({
    counted,
    get difference() {
        const cents = parseCents(this.counted);
        return cents === null ? null : cents - expected;
    },
    get differenceLabel() {
        const amount = this.difference;
        if (amount === null) {
            return '';
        }
        const label = amount === 0 ? 'Cuadre exacto' : amount < 0 ? 'Faltante' : 'Sobrante';
        return `${label} · ${amount > 0 ? '+' : ''}${formatPen(amount)}`;
    },
}));
Alpine.start();
