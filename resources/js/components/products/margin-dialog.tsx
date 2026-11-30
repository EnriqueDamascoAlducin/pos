import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import ProductMarginController from '@/actions/App/Http/Controllers/ProductMarginController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney, formatPercent, markupPercent } from '@/lib/format';
import { xsrfToken } from '@/lib/xsrf';

type Scope = 'selected' | 'filtered';

type Preview = {
    updates: number;
    unchanged: number;
    without_cost: number;
    below_wholesale: number;
    sample: {
        id: number;
        name: string;
        cost: string;
        price: string;
        new_price: string;
    }[];
};

type Props = {
    /** Productos marcados en el listado. */
    selectedIds: number[];
    /** Cuántos productos cumplen el filtro actual. */
    filteredTotal: number;
    filters: { search?: string; category_id?: string };
    onClose: () => void;
    onUpdated: () => void;
};

/** Cambia el % de ganancia de varios productos, con vista previa antes de guardar. */
export default function MarginDialog({
    selectedIds,
    filteredTotal,
    filters,
    onClose,
    onUpdated,
}: Props) {
    const [scope, setScope] = useState<Scope>(
        selectedIds.length > 0 ? 'selected' : 'filtered',
    );
    const [percent, setPercent] = useState('');
    const [preview, setPreview] = useState<Preview | null>(null);
    const [error, setError] = useState('');
    const [processing, setProcessing] = useState(false);

    const hasFilter = !!filters.search || !!filters.category_id;

    const payload = () => ({
        percent,
        scope,
        ...(scope === 'selected'
            ? { ids: selectedIds }
            : {
                  search: filters.search ?? null,
                  category_id: filters.category_id ?? null,
              }),
    });

    useEffect(() => {
        setPreview(null);
        setError('');

        if (percent === '') {
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const res = await fetch(ProductMarginController.preview.url(), {
                    method: 'POST',
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                    body: JSON.stringify(payload()),
                });
                const data = await res.json();

                if (res.ok) {
                    setPreview(data);
                } else {
                    setError(data.message ?? 'No se pudo calcular.');
                }
            } catch (e) {
                if (!(e instanceof DOMException && e.name === 'AbortError')) {
                    setError('No se pudo calcular. Intenta de nuevo.');
                }
            }
        }, 350);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
        // La selección y los filtros no cambian mientras el diálogo está abierto.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [percent, scope]);

    const submit = () =>
        router.post(ProductMarginController.update.url(), payload(), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onError: (errors) => {
                toast.error(Object.values(errors)[0]);
            },
            onSuccess: onUpdated,
        });

    const scopes: { value: Scope; label: string }[] = [
        {
            value: 'selected',
            label: `Seleccionados (${selectedIds.length})`,
        },
        {
            value: 'filtered',
            label: hasFilter
                ? `Todos los del filtro actual (${filteredTotal})`
                : `Todos los productos (${filteredTotal})`,
        },
    ];

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Actualizar % de ganancia</DialogTitle>
                    <DialogDescription>
                        Recalcula el precio de venta a partir del precio de
                        compra. El precio de mayoreo no cambia.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2 sm:grid-cols-2">
                    {scopes.map((s) => {
                        const disabled =
                            s.value === 'selected' && selectedIds.length === 0;

                        return (
                            <label
                                key={s.value}
                                className={`flex gap-2 rounded-lg border p-3 text-sm ${disabled ? 'opacity-50' : 'cursor-pointer'} ${scope === s.value ? 'border-primary bg-muted/50' : ''}`}
                            >
                                <input
                                    type="radio"
                                    name="scope"
                                    checked={scope === s.value}
                                    disabled={disabled}
                                    onChange={() => setScope(s.value)}
                                />
                                {s.label}
                            </label>
                        );
                    })}
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="margin-percent">
                        % de ganancia sobre el precio de compra
                    </Label>
                    <Input
                        id="margin-percent"
                        type="number"
                        min="0"
                        max="1000"
                        step="0.01"
                        inputMode="decimal"
                        value={percent}
                        onChange={(e) => setPercent(e.target.value)}
                        placeholder="Ej. 30"
                        autoFocus
                    />
                    {error && <p className="text-sm text-red-600">{error}</p>}
                </div>

                {preview && (
                    <div className="grid gap-3 text-sm">
                        <p>
                            Cambiará el precio de venta de{' '}
                            <strong>{preview.updates}</strong>{' '}
                            {preview.updates === 1 ? 'producto' : 'productos'}.
                        </p>
                        {(preview.unchanged > 0 ||
                            preview.without_cost > 0) && (
                            <ul className="text-muted-foreground">
                                {preview.unchanged > 0 && (
                                    <li>
                                        {preview.unchanged} ya tienen ese
                                        precio.
                                    </li>
                                )}
                                {preview.without_cost > 0 && (
                                    <li>
                                        {preview.without_cost} se omiten por no
                                        tener precio de compra.
                                    </li>
                                )}
                            </ul>
                        )}
                        {preview.below_wholesale > 0 && (
                            <p className="text-amber-700 dark:text-amber-400">
                                {preview.below_wholesale} quedarán con precio de
                                venta menor que su precio de mayoreo.
                            </p>
                        )}
                        {preview.sample.length > 0 && (
                            <div className="overflow-x-auto rounded-lg border">
                                <table className="w-full text-xs">
                                    <thead className="bg-muted/50 text-left text-muted-foreground">
                                        <tr>
                                            <th className="px-2 py-1.5">
                                                Ejemplos
                                            </th>
                                            <th className="px-2 py-1.5 text-right">
                                                Compra
                                            </th>
                                            <th className="px-2 py-1.5 text-right">
                                                Venta actual
                                            </th>
                                            <th className="px-2 py-1.5 text-right">
                                                Venta nueva
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {preview.sample.map((p) => (
                                            <tr
                                                key={p.id}
                                                className="border-t align-top"
                                            >
                                                <td className="px-2 py-1.5">
                                                    <span className="line-clamp-2">
                                                        {p.name}
                                                    </span>
                                                </td>
                                                <td className="px-2 py-1.5 text-right tabular-nums">
                                                    {formatMoney(p.cost)}
                                                </td>
                                                <td className="px-2 py-1.5 text-right tabular-nums">
                                                    {formatMoney(p.price)}
                                                    <span className="block text-muted-foreground">
                                                        {formatPercent(
                                                            markupPercent(
                                                                p.cost,
                                                                p.price,
                                                            ),
                                                        )}
                                                    </span>
                                                </td>
                                                <td className="px-2 py-1.5 text-right font-medium tabular-nums">
                                                    {formatMoney(p.new_price)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                )}

                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        Cancelar
                    </Button>
                    <Button
                        disabled={
                            !preview || preview.updates === 0 || processing
                        }
                        onClick={submit}
                    >
                        {preview && preview.updates > 0
                            ? `Actualizar ${preview.updates}`
                            : 'Actualizar'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
