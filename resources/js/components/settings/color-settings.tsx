import { RotateCcw } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { themeColorStyle } from '@/components/theme-colors';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { ThemeColors } from '@/types';

type ColorKey = keyof ThemeColors;

const FIELDS: { key: ColorKey; label: string; hint: string }[] = [
    {
        key: 'color_grid_header_bg',
        label: 'Encabezado de tablas',
        hint: 'Fondo de la fila de títulos.',
    },
    {
        key: 'color_grid_header_text',
        label: 'Texto del encabezado',
        hint: 'Que contraste con el fondo.',
    },
    {
        key: 'color_grid_stripe',
        label: 'Filas alternas',
        hint: 'Se aplica muy suave, una fila sí y una no.',
    },
    {
        key: 'color_grid_hover',
        label: 'Fila bajo el cursor',
        hint: 'Resalta la fila que apuntas con el mouse.',
    },
    {
        key: 'color_sales_primary',
        label: 'Cobro (Vender)',
        hint: 'Botón Cobrar y recuadro del total.',
    },
    {
        key: 'color_sales_cancelled',
        label: 'Ventas canceladas',
        hint: 'Tono de las filas canceladas en Ventas.',
    },
];

const PRESETS: { name: string; colors: ThemeColors }[] = [
    {
        name: 'Verde',
        colors: {
            color_grid_header_bg: '#14532d',
            color_grid_header_text: '#ffffff',
            color_grid_stripe: '#22c55e',
            color_grid_hover: '#84cc16',
            color_sales_primary: '#15803d',
            color_sales_cancelled: '#ef4444',
        },
    },
    {
        name: 'Gris',
        colors: {
            color_grid_header_bg: '#374151',
            color_grid_header_text: '#ffffff',
            color_grid_stripe: '#6b7280',
            color_grid_hover: '#3b82f6',
            color_sales_primary: '#2563eb',
            color_sales_cancelled: '#ef4444',
        },
    },
    {
        name: 'Morado',
        colors: {
            color_grid_header_bg: '#4c1d95',
            color_grid_header_text: '#ffffff',
            color_grid_stripe: '#8b5cf6',
            color_grid_hover: '#ec4899',
            color_sales_primary: '#7c3aed',
            color_sales_cancelled: '#ef4444',
        },
    },
    {
        name: 'Naranja',
        colors: {
            color_grid_header_bg: '#9a3412',
            color_grid_header_text: '#ffffff',
            color_grid_stripe: '#f97316',
            color_grid_hover: '#facc15',
            color_sales_primary: '#ea580c',
            color_sales_cancelled: '#dc2626',
        },
    },
];

export function ColorSettings({
    initial,
    defaults,
    errors,
}: {
    initial: ThemeColors;
    defaults: ThemeColors;
    errors: Partial<Record<string, string>>;
}) {
    const [colors, setColors] = useState<ThemeColors>(initial);

    const set = (key: ColorKey, value: string) =>
        setColors((c) => ({ ...c, [key]: value }));

    return (
        <section className="grid gap-4 rounded-xl border p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 className="font-medium">Colores</h2>
                    <p className="text-sm text-muted-foreground">
                        Tablas de todo el sistema y pantalla de venta.
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setColors(defaults)}
                    >
                        <RotateCcw /> Azul (predeterminado)
                    </Button>
                    {PRESETS.map((preset) => (
                        <Button
                            key={preset.name}
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setColors(preset.colors)}
                        >
                            <span
                                className="size-3 rounded-full border"
                                style={{
                                    backgroundColor:
                                        preset.colors.color_grid_header_bg,
                                }}
                            />
                            {preset.name}
                        </Button>
                    ))}
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {FIELDS.map((field) => (
                    <div key={field.key} className="grid gap-1.5">
                        <Label htmlFor={field.key}>{field.label}</Label>
                        <div className="flex items-center gap-2">
                            <input
                                id={field.key}
                                name={field.key}
                                type="color"
                                value={colors[field.key]}
                                onChange={(e) => set(field.key, e.target.value)}
                                className="h-9 w-14 cursor-pointer rounded-md border border-input bg-transparent p-1"
                            />
                            <span className="font-mono text-xs text-muted-foreground uppercase">
                                {colors[field.key]}
                            </span>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {field.hint}
                        </p>
                        <InputError message={errors[field.key]} />
                    </div>
                ))}
            </div>

            <div
                className="grid gap-3 lg:grid-cols-[1fr_16rem]"
                style={themeColorStyle(colors)}
            >
                <div className="overflow-hidden rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-3 py-2">Folio</th>
                                <th className="px-3 py-2">Cliente</th>
                                <th className="px-3 py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            {[
                                ['A-101', 'Público en general', '$350.00'],
                                ['A-102', 'Juan Pérez', '$1,280.50'],
                                ['A-103', 'Público en general', '$89.90'],
                            ].map(([folio, customer, total]) => (
                                <tr key={folio} className="border-t">
                                    <td className="px-3 py-2 font-mono">
                                        {folio}
                                    </td>
                                    <td className="px-3 py-2">{customer}</td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {total}
                                    </td>
                                </tr>
                            ))}
                            <tr className="sale-cancelled border-t text-muted-foreground">
                                <td className="px-3 py-2 font-mono">
                                    A-104
                                    <Badge
                                        variant="destructive"
                                        className="ml-2"
                                    >
                                        Cancelada
                                    </Badge>
                                </td>
                                <td className="px-3 py-2">
                                    Público en general
                                </td>
                                <td className="px-3 py-2 text-right tabular-nums">
                                    $45.00
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div className="grid content-start gap-2">
                    <div className="sales-total-box rounded-xl border p-3">
                        <div className="text-xs text-muted-foreground">
                            Total
                        </div>
                        <div className="text-2xl font-bold tabular-nums">
                            $1,720.40
                        </div>
                    </div>
                    <Button type="button" className="sales-primary-btn">
                        Cobrar (F12)
                    </Button>
                    <p className="text-xs text-muted-foreground">
                        Vista previa. Pasa el mouse sobre las filas.
                    </p>
                </div>
            </div>
        </section>
    );
}
