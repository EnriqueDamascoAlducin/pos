import { Snowflake } from 'lucide-react';
import { formatQuantity } from '@/lib/format';

/** "❄ 10 congeladas": mercancía en traspasos por aprobar o recibir. No muestra nada si no hay. */
export default function FrozenNote({
    quantity,
}: {
    quantity: string | number | undefined;
}) {
    if (!(Number(quantity) > 0)) {
        return null;
    }

    return (
        <span
            className="inline-flex items-center gap-1 text-xs font-normal whitespace-nowrap text-sky-700 dark:text-sky-400"
            title="En traspaso sin recibir: no se puede vender"
        >
            <Snowflake className="size-3" />
            {formatQuantity(quantity)} congeladas
        </span>
    );
}
