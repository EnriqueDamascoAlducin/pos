import type { Option } from '@/types/pos';

/** Selector de sucursal. Con una sola sucursal no hay nada que elegir y no se muestra. */
export default function BranchSelect({
    branches,
    value,
    onChange,
    allLabel,
}: {
    branches: Option[];
    value: number | string | undefined;
    onChange: (value: string | undefined) => void;
    /** Si se indica, agrega la opción de ver todas. */
    allLabel?: string;
}) {
    if (branches.length <= 1) {
        return null;
    }

    return (
        <select
            aria-label="Sucursal"
            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30"
            value={value ?? ''}
            onChange={(e) => onChange(e.target.value || undefined)}
        >
            {allLabel && <option value="">{allLabel}</option>}
            {branches.map((b) => (
                <option key={b.id} value={b.id}>
                    {b.name}
                </option>
            ))}
        </select>
    );
}
