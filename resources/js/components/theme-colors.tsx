import { usePage } from '@inertiajs/react';
import type { CSSProperties } from 'react';
import type { ThemeColors } from '@/types';

const HEX = /^#[0-9a-f]{6}$/i;

/** Blanco o casi negro, lo que se lea mejor sobre el color dado. */
export function readableText(hex: string): string {
    if (!HEX.test(hex)) return '#ffffff';

    const [r, g, b] = [1, 3, 5].map((i) => {
        const c = parseInt(hex.slice(i, i + 2), 16) / 255;

        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;

    return luminance > 0.4 ? '#111827' : '#ffffff';
}

/** Variables CSS que usan las reglas de app.css (tablas y pantalla de venta). */
export function themeColorVars(colors: ThemeColors): Record<string, string> {
    const vars: Record<string, string> = {
        '--grid-head-bg': colors.color_grid_header_bg,
        '--grid-head-fg': colors.color_grid_header_text,
        '--grid-stripe': colors.color_grid_stripe,
        '--grid-hover': colors.color_grid_hover,
        '--sales-primary': colors.color_sales_primary,
        '--sales-primary-fg': readableText(colors.color_sales_primary),
        '--sales-cancelled': colors.color_sales_cancelled,
    };

    return Object.fromEntries(
        Object.entries(vars).filter(([, value]) => HEX.test(value)),
    );
}

export function themeColorStyle(colors: ThemeColors): CSSProperties {
    return themeColorVars(colors) as CSSProperties;
}

/** Aplica los colores configurados por el negocio a toda la app. */
export function ThemeColorsStyle() {
    const { colors } = usePage().props;

    if (!colors) return null;

    const css = Object.entries(themeColorVars(colors))
        .map(([name, value]) => `${name}:${value};`)
        .join('');

    return <style>{`:root{${css}}`}</style>;
}
