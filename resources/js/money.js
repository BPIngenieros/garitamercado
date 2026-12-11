export function parseCents(value) {
    if (!/^[0-9]{1,12}(?:[.,][0-9]{1,2})?$/.test(value)) {
        return null;
    }

    const [whole, fraction = ''] = value.replace(',', '.').split('.');
    return Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
}

export function formatPen(cents) {
    return `${cents < 0 ? '−' : ''}S/ ${(Math.abs(cents) / 100).toFixed(2)}`;
}
