import { Head, Link, router } from '@inertiajs/react';
import { Snowflake, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import StockTransferController from '@/actions/App/Http/Controllers/StockTransferController';
import InputError from '@/components/input-error';
import ProductSearch from '@/components/inventory/product-search';
import type { StockProduct } from '@/components/inventory/product-search';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatQuantity } from '@/lib/format';
import type { Option } from '@/types/pos';

type Mode = 'send' | 'request';
type Line = { product: StockProduct; quantity: string };

const MODES: { value: Mode; label: string; help: string }[] = [
    {
        value: 'send',
        label: 'Enviar',
        help: 'Mando mercancía de mi sucursal a otra.',
    },
    {
        value: 'request',
        label: 'Solicitar',
        help: 'Pido mercancía de otra sucursal para la mía.',
    },
];

function BranchField({
    label,
    branches,
    value,
    exclude,
    disabled,
    error,
    onChange,
}: {
    label: string;
    branches: Option[];
    value: number | null;
    exclude: number | null;
    disabled: boolean;
    error?: string;
    onChange: (id: number | null) => void;
}) {
    return (
        <div className="grid gap-1.5">
            <Label>{label}</Label>
            <select
                aria-label={label}
                className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm disabled:opacity-60 dark:bg-input/30"
                value={value ?? ''}
                disabled={disabled}
                onChange={(e) =>
                    onChange(e.target.value ? Number(e.target.value) : null)
                }
            >
                <option value="">Elige la sucursal</option>
                {branches
                    .filter((b) => b.id !== exclude)
                    .map((b) => (
                        <option key={b.id} value={b.id}>
                            {b.name}
                        </option>
                    ))}
            </select>
            <InputError message={error} />
        </div>
    );
}

export default function TransfersCreate({
    branches,
    ownBranchId,
    anyBranch,
}: {
    branches: Option[];
    ownBranchId: number;
    /** Puede mover mercancía entre cualquier par de sucursales. */
    anyBranch: boolean;
}) {
    // Con dos sucursales, la otra es la única opción posible.
    const others = branches.filter((b) => b.id !== ownBranchId);
    const other = others.length === 1 ? others[0].id : null;

    const [mode, setMode] = useState<Mode>('send');
    const [fromId, setFromId] = useState<number | null>(ownBranchId);
    const [toId, setToId] = useState<number | null>(other);
    const [lines, setLines] = useState<Line[]>([]);
    const [notes, setNotes] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const searchRef = useRef<HTMLInputElement>(null);

    // Si elige la misma sucursal de los dos lados, se intercambian.
    const changeFrom = (id: number | null) => {
        if (id !== null && id === toId) {
            setToId(fromId);
        }
        setFromId(id);
        // Lo disponible depende del origen: hay que volver a elegir.
        setLines([]);
    };

    const changeTo = (id: number | null) => {
        if (id !== null && id === fromId) {
            changeFrom(toId);
        }
        setToId(id);
    };

    const changeMode = (value: Mode) => {
        setMode(value);
        changeFrom(value === 'send' ? ownBranchId : other);
        setToId(value === 'send' ? other : ownBranchId);
        setErrors({});
    };

    const addProduct = (product: StockProduct) =>
        setLines((prev) =>
            prev.some((l) => l.product.id === product.id)
                ? prev.map((l) =>
                      l.product.id === product.id
                          ? {
                                ...l,
                                quantity: String((Number(l.quantity) || 0) + 1),
                            }
                          : l,
                  )
                : [...prev, { product, quantity: '1' }],
        );

    const invalid = lines.some(
        (l) =>
            !(Number(l.quantity) > 0) ||
            Number(l.quantity) > Number(l.product.stock),
    );

    const submit = () =>
        router.post(
            StockTransferController.store.url(),
            {
                type: mode,
                from_branch_id: fromId,
                to_branch_id: toId,
                notes: notes || null,
                items: lines.map((l) => ({
                    product_id: l.product.id,
                    quantity: l.quantity,
                })),
            },
            {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errs) => {
                    setErrors(errs);
                    toast.error(Object.values(errs)[0]);
                },
            },
        );

    if (others.length === 0) {
        return (
            <>
                <Head title="Nuevo traspaso" />
                <p className="p-4 text-muted-foreground">
                    Necesitas al menos dos sucursales activas para hacer un
                    traspaso.
                </p>
            </>
        );
    }

    return (
        <>
            <Head title="Nuevo traspaso" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <h1 className="text-xl font-semibold">Nuevo traspaso</h1>

                <div className="grid gap-2 sm:grid-cols-2">
                    {MODES.map((m) => (
                        <label
                            key={m.value}
                            className={`flex cursor-pointer gap-3 rounded-lg border p-3 text-sm ${mode === m.value ? 'border-primary bg-muted/50' : ''}`}
                        >
                            <input
                                type="radio"
                                name="mode"
                                checked={mode === m.value}
                                onChange={() => changeMode(m.value)}
                            />
                            <span>
                                <span className="font-medium">{m.label}</span>
                                <span className="block text-xs text-muted-foreground">
                                    {m.help}
                                </span>
                            </span>
                        </label>
                    ))}
                </div>

                <div className="grid gap-4 rounded-xl border p-4 sm:grid-cols-3">
                    <BranchField
                        label="Origen (sale de)"
                        branches={branches}
                        value={fromId}
                        exclude={anyBranch ? null : toId}
                        disabled={mode === 'send' && !anyBranch}
                        error={errors.from_branch_id}
                        onChange={changeFrom}
                    />
                    <BranchField
                        label="Destino (llega a)"
                        branches={branches}
                        value={toId}
                        exclude={anyBranch ? null : fromId}
                        disabled={mode === 'request' && !anyBranch}
                        error={errors.to_branch_id}
                        onChange={changeTo}
                    />
                    <div className="grid content-start gap-1.5">
                        <Label htmlFor="notes">Notas</Label>
                        <Input
                            id="notes"
                            value={notes}
                            maxLength={1000}
                            onChange={(e) => setNotes(e.target.value)}
                        />
                    </div>
                </div>

                {fromId ? (
                    <ProductSearch
                        key={fromId}
                        ref={searchRef}
                        branchId={fromId}
                        onSelect={addProduct}
                        placeholder="Escanea o busca el producto a traspasar"
                    />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Elige la sucursal de origen para buscar productos.
                    </p>
                )}

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-3 py-2">Producto</th>
                                <th className="px-3 py-2 text-right">
                                    Disponible en origen
                                </th>
                                <th className="w-40 px-3 py-2 text-right">
                                    Cantidad
                                </th>
                                <th className="w-10" />
                            </tr>
                        </thead>
                        <tbody>
                            {lines.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-3 py-12 text-center text-muted-foreground"
                                    >
                                        Agrega los productos a traspasar.
                                    </td>
                                </tr>
                            )}
                            {lines.map((l, i) => {
                                const error =
                                    errors[`items.${i}.quantity`] ??
                                    errors[`items.${i}.product_id`];
                                const tooMany =
                                    Number(l.quantity) >
                                    Number(l.product.stock);

                                return (
                                    <tr
                                        key={l.product.id}
                                        className="border-t align-top"
                                    >
                                        <td className="px-3 py-2">
                                            <div className="font-medium">
                                                {l.product.name}
                                            </div>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {l.product.sku ??
                                                    l.product.barcode ??
                                                    ''}
                                            </div>
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {formatQuantity(l.product.stock)}{' '}
                                            {l.product.unit}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Input
                                                aria-label={`Cantidad de ${l.product.name}`}
                                                type="number"
                                                min="0"
                                                step={
                                                    l.product.allows_decimals
                                                        ? '0.001'
                                                        : '1'
                                                }
                                                value={l.quantity}
                                                onChange={(e) =>
                                                    setLines((prev) =>
                                                        prev.map((x) =>
                                                            x.product.id ===
                                                            l.product.id
                                                                ? {
                                                                      ...x,
                                                                      quantity:
                                                                          e
                                                                              .target
                                                                              .value,
                                                                  }
                                                                : x,
                                                        ),
                                                    )
                                                }
                                                onKeyDown={(e) =>
                                                    e.key === 'Enter' &&
                                                    searchRef.current?.focus()
                                                }
                                                className="h-8 text-right tabular-nums"
                                            />
                                            {(tooMany || error) && (
                                                <p className="mt-1 text-right text-xs text-red-600">
                                                    {tooMany
                                                        ? 'No hay tanto disponible'
                                                        : error}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-1 py-2">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Quitar"
                                                onClick={() => {
                                                    setLines((prev) =>
                                                        prev.filter(
                                                            (x) =>
                                                                x.product.id !==
                                                                l.product.id,
                                                        ),
                                                    );
                                                    setErrors({});
                                                }}
                                            >
                                                <Trash2 />
                                            </Button>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Snowflake className="size-4" /> La mercancía queda
                        congelada en el origen{' '}
                        {mode === 'send'
                            ? 'hasta que el destino confirme la recepción.'
                            : 'mientras esa sucursal aprueba y tú confirmas la recepción.'}
                    </p>
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={StockTransferController.index()}>
                                Cancelar
                            </Link>
                        </Button>
                        <Button
                            disabled={
                                processing ||
                                !fromId ||
                                !toId ||
                                lines.length === 0 ||
                                invalid
                            }
                            onClick={submit}
                        >
                            {mode === 'send'
                                ? 'Enviar mercancía'
                                : 'Solicitar mercancía'}
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}

TransfersCreate.layout = {
    breadcrumbs: [
        { title: 'Traspasos', href: StockTransferController.index() },
        { title: 'Nuevo', href: StockTransferController.create() },
    ],
};
