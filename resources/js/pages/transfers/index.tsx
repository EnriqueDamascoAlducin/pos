import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, Check, PackageCheck, Plus } from 'lucide-react';
import StockTransferController from '@/actions/App/Http/Controllers/StockTransferController';
import TransferStatusBadge from '@/components/inventory/transfer-status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import type { Paginated, TransferSummary } from '@/types/pos';

type Props = {
    transfers: Paginated<TransferSummary>;
    filters: { status?: string };
};

export default function TransfersIndex({ transfers, filters }: Props) {
    return (
        <>
            <Head title="Traspasos" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h1 className="text-xl font-semibold">
                        Traspasos entre sucursales
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        <select
                            aria-label="Estado"
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30"
                            value={filters.status ?? ''}
                            onChange={(e) =>
                                router.get(
                                    StockTransferController.index.url(),
                                    { status: e.target.value || undefined },
                                    { preserveState: true, replace: true },
                                )
                            }
                        >
                            <option value="">Todos los estados</option>
                            <option value="requested">Por aprobar</option>
                            <option value="pending">Por recibir</option>
                            <option value="received">Recibidos</option>
                            <option value="cancelled">Cancelados</option>
                        </select>
                        <Button asChild>
                            <Link href={StockTransferController.create()}>
                                <Plus /> Nuevo traspaso
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-3 py-2">#</th>
                                <th className="px-3 py-2">Fecha</th>
                                <th className="px-3 py-2">Origen → destino</th>
                                <th className="px-3 py-2">Tipo</th>
                                <th className="px-3 py-2 text-right">
                                    Productos
                                </th>
                                <th className="px-3 py-2">Registró</th>
                                <th className="px-3 py-2">Estado</th>
                                <th className="px-3 py-2" />
                            </tr>
                        </thead>
                        <tbody>
                            {transfers.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-3 py-8 text-center text-muted-foreground"
                                    >
                                        No hay traspasos.
                                    </td>
                                </tr>
                            )}
                            {transfers.data.map((t) => (
                                <tr key={t.id} className="border-t">
                                    <td className="px-3 py-2 tabular-nums">
                                        <Link
                                            href={StockTransferController.show(
                                                t.id,
                                            )}
                                            className="underline"
                                        >
                                            {t.id}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        {formatDateTime(t.created_at)}
                                    </td>
                                    <td className="px-3 py-2">
                                        <span className="inline-flex items-center gap-1 font-medium">
                                            {t.from}
                                            <ArrowRight className="size-4 text-muted-foreground" />
                                            {t.to}
                                        </span>
                                    </td>
                                    <td className="px-3 py-2">
                                        {t.type === 'request'
                                            ? 'Solicitud'
                                            : 'Envío'}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {t.items_count}
                                    </td>
                                    <td className="px-3 py-2">{t.user}</td>
                                    <td className="px-3 py-2">
                                        <TransferStatusBadge
                                            status={t.status}
                                        />
                                    </td>
                                    <td className="px-3 py-2 text-right">
                                        <Button
                                            variant={
                                                t.can_approve || t.can_receive
                                                    ? 'default'
                                                    : 'ghost'
                                            }
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={StockTransferController.show(
                                                    t.id,
                                                )}
                                            >
                                                {t.can_approve ? (
                                                    <>
                                                        <Check /> Aprobar
                                                    </>
                                                ) : t.can_receive ? (
                                                    <>
                                                        <PackageCheck /> Recibir
                                                    </>
                                                ) : (
                                                    'Ver'
                                                )}
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {transfers.last_page > 1 && (
                    <div className="flex justify-end gap-2">
                        {transfers.prev_page_url && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={transfers.prev_page_url}>
                                    Anterior
                                </Link>
                            </Button>
                        )}
                        {transfers.next_page_url && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={transfers.next_page_url}>
                                    Siguiente
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

TransfersIndex.layout = {
    breadcrumbs: [
        { title: 'Traspasos', href: StockTransferController.index() },
    ],
};
