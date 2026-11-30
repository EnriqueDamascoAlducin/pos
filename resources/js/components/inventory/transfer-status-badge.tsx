import { Badge } from '@/components/ui/badge';
import type { TransferSummary } from '@/types/pos';

const STATUS = {
    requested: { label: 'Congelado · por aprobar', variant: 'secondary' },
    pending: { label: 'Congelado · por recibir', variant: 'secondary' },
    received: { label: 'Recibido', variant: 'default' },
    cancelled: { label: 'Cancelado', variant: 'outline' },
} as const;

export default function TransferStatusBadge({
    status,
}: {
    status: TransferSummary['status'];
}) {
    return (
        <Badge variant={STATUS[status].variant}>{STATUS[status].label}</Badge>
    );
}
