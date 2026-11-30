const money = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
});

const quantity = new Intl.NumberFormat('es-MX', {
    maximumFractionDigits: 3,
});

export function formatMoney(value: string | number | null | undefined): string {
    return money.format(Number(value ?? 0));
}

export function formatQuantity(
    value: string | number | null | undefined,
): string {
    return quantity.format(Number(value ?? 0));
}

/** "33.33" → "33.33%"; vacío → "—". */
export function formatPercent(value: string): string {
    return value === '' ? '—' : `${value}%`;
}

export function formatDateTime(value: string): string {
    return new Date(value).toLocaleString('es-MX', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

/**
 * % de ganancia sobre el precio de compra (compra 100, venta 130 → "30").
 * Regresa '' si falta algún precio o la compra es 0.
 */
export function markupPercent(
    cost: string | number,
    price: string | number,
): string {
    const c = Number(cost);
    const p = Number(price);

    if (price === '' || !(c > 0) || Number.isNaN(p)) {
        return '';
    }

    return String(Math.round(((p - c) / c) * 10000) / 100);
}

/**
 * Precio de venta a partir de la compra y el % de ganancia (100 + 30% → "130.00").
 * Regresa null si no se puede calcular.
 */
export function priceFromMarkup(
    cost: string | number,
    percent: string,
): string | null {
    const c = Number(cost);

    if (percent === '' || !(c > 0) || Number.isNaN(Number(percent))) {
        return null;
    }

    // costo × (100 + %) ya está en centavos; se redondea ahí para no arrastrar decimales.
    return (Math.round(c * (100 + Number(percent))) / 100).toFixed(2);
}
