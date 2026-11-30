import { Head, router } from '@inertiajs/react';
import { ArrowRight, Check, PackageCheck, Snowflake, X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import StockTransferController from '@/actions/App/Http/Controllers/StockTransferController';
import { confirmDialog, promptDialog } from '@/components/confirm-dialog';
import TransferStatusBadge from '@/components/inventory/transfer-status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatQuantity } from '@/lib/format';
import type { TransferSummary } from '@/types/pos';

type Transfer = TransferSummary & {
    notes: string | null;
    approved_by: string | null;
    approved_at: string | null;
    received_by: string | null;
    received_at: string | null;
    cancelled_by: string | null;
    cancelled_at: string | null;
    cancel_reason: string | null;
    items: {
        id: number;
        name: string;
        code: string | null;
        unit: string | null;
        quantity: string;
    }[];
};

export default function TransfersShow({ transfer }: { transfer: Transfer }) {
    const [processing, setProcessing] = useState(false);

    const options = {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
        onError: (errors: Record<string, string>) => {
            toast.error(Object.values(errors)[0]);
        },
    };

    // El origen rechaza una solicitud; en cualquier otro caso es una cancelación.
    const rejecting = transfer.can_approve;

    const approve = async () => {
        const ok = await confirmDialog({
            title: '¿Aprobar solicitud?',
            description: `${transfer.to} podrá confirmar que recibió la mercancía de ${transfer.from}.`,
            confirmText: 'Aprobar',
        });

        if (ok) {
            router.post(
                StockTransferController.approve.url(transfer.id),
                {},
                options,
            );
        }
    };

    const receive = async () => {
        const ok = await confirmDialog({
            title: '¿Confirmar recepción?',
            description: `La mercancía se descongela y entra como disponible en ${transfer.to}.`,
            confirmText: 'Confirmar recepción',
        });

        if (ok) {
            router.post(
                StockTransferController.receive.url(transfer.id),
                {},
                options,
            );
        }
    };

    const cancel = async () => {
        const reason = await promptDialog({
            title: rejecting ? '¿Rechazar solicitud?' : '¿Cancelar traspaso?',
            description: `La mercancía se descongela y vuelve a estar disponible en ${transfer.from}.`,
            label: 'Motivo',
            confirmText: rejecting ? 'Rechazar' : 'Cancelar traspaso',
            cancelText: 'Volver',
            destructive: true,
        });

        if (reason) {
            router.post(
                StockTransferController.cancel.url(transfer.id),
                { reason },
                options,
            );
        }
    };

    return (
        <>
            <Head title={`Traspaso #${transfer.id}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div className="grid gap-1">
                        <h1 className="flex flex-wrap items-center gap-2 text-xl font-semibold">
                            Traspaso #{transfer.id}
                            <TransferStatusBadge status={transfer.status} />
                        </h1>
                        <p className="flex items-center gap-1 font-medium">
                            {transfer.from}
                            <ArrowRight className="size-4 text-muted-foreground" />
                            {transfer.to}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {transfer.can_cancel && (
                            <Button
                                variant="outline"
                                disabled={processing}
                                onClick={cancel}
                            >
                                <X />{' '}
                                {rejecting ? 'Rechazar' : 'Cancelar traspaso'}
                            </Button>
                        )}
                        {transfer.can_approve && (
                            <Button disabled={processing} onClick={approve}>
                                <Check /> Aprobar solicitud
                            </Button>
                        )}
                        {transfer.can_receive && (
                            <Button disabled={processing} onClick={receive}>
                                <PackageCheck /> Confirmar recepción
                            </Button>
                        )}
                    </div>
                </div>

                {(transfer.status === 'requested' ||
                    transfer.status === 'pending') && (
                    <p className="flex items-center gap-2 rounded-xl border border-sky-300 bg-sky-50 p-3 text-sm text-sky-900 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-200">
                        <Snowflake className="size-4 shrink-0" />
                        Mercancía congelada en {transfer.from}: no se puede
                        vender.{' '}
                        {transfer.status === 'requested'
                            ? `Falta que ${transfer.from} apruebe la solicitud.`
                            : `Falta que ${transfer.to} confirme la recepción.`}
                    </p>
                )}

                <dl className="grid gap-2 rounded-xl border p-4 text-sm">
                    <div>
                        <dt className="inline text-muted-foreground">
                            {transfer.type === 'request'
                                ? 'Solicitó: '
                                : 'Envió: '}
                        </dt>
                        <dd className="inline">
                            {transfer.user} ·{' '}
                            {formatDateTime(transfer.created_at)}
                        </dd>
                    </div>
                    {transfer.approved_at && (
                        <div>
                            <dt className="inline text-muted-foreground">
                                Aprobó:{' '}
                            </dt>
                            <dd className="inline">
                                {transfer.approved_by} ·{' '}
                                {formatDateTime(transfer.approved_at)}
                            </dd>
                        </div>
                    )}
                    {transfer.received_at && (
                        <div>
                            <dt className="inline text-muted-foreground">
                                Recibió:{' '}
                            </dt>
                            <dd className="inline">
                                {transfer.received_by} ·{' '}
                                {formatDateTime(transfer.received_at)}
                            </dd>
                        </div>
                    )}
                    {transfer.cancelled_at && (
                        <div>
                            <dt className="inline text-muted-foreground">
                                Canceló:{' '}
                            </dt>
                            <dd className="inline">
                                {transfer.cancelled_by} ·{' '}
                                {formatDateTime(transfer.cancelled_at)} —{' '}
                                {transfer.cancel_reason}
                            </dd>
                        </div>
                    )}
                    {transfer.notes && (
                        <div>
                            <dt className="inline text-muted-foreground">
                                Notas:{' '}
                            </dt>
                            <dd className="inline">{transfer.notes}</dd>
                        </div>
                    )}
                </dl>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-3 py-2">SKU / Código</th>
                                <th className="px-3 py-2">Producto</th>
                                <th className="px-3 py-2 text-right">
                                    Cantidad
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {transfer.items.map((item) => (
                                <tr key={item.id} className="border-t">
                                    <td className="px-3 py-2 font-mono text-xs">
                                        {item.code ?? '—'}
                                    </td>
                                    <td className="px-3 py-2 font-medium">
                                        {item.name}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {formatQuantity(item.quantity)}{' '}
                                        {item.unit ?? ''}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

TransfersShow.layout = {
    breadcrumbs: [
        { title: 'Traspasos', href: StockTransferController.index() },
        { title: 'Detalle', href: '#' },
    ],
};
