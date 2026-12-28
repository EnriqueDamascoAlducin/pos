import { ImagePlus, Star, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { resizeImage } from '@/lib/resize-image';
import type { ProductImage } from '@/types/pos';

const MAX_IMAGES = 6;

type NewImage = { key: number; file: File; url: string };

/** Fotos del producto: se guardan junto con el formulario. */
export default function ProductImagesField({
    saved,
    errors,
    onBusyChange,
}: {
    saved: ProductImage[];
    errors: Partial<Record<string, string>>;
    /** Mientras se reducen las fotos no se debe guardar. */
    onBusyChange: (busy: boolean) => void;
}) {
    const [removed, setRemoved] = useState<number[]>([]);
    const [added, setAdded] = useState<NewImage[]>([]);
    const [main, setMain] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [dragging, setDragging] = useState(false);
    const nextKey = useRef(0);
    const picker = useRef<HTMLInputElement>(null);
    const filesInput = useRef<HTMLInputElement>(null);
    const urls = useRef<string[]>([]);

    // El input con nombre es el que viaja en el formulario.
    useEffect(() => {
        if (!filesInput.current) return;

        const transfer = new DataTransfer();
        added.forEach((image) => transfer.items.add(image.file));
        filesInput.current.files = transfer.files;
    }, [added]);

    useEffect(() => {
        const created = urls.current;

        return () => created.forEach((url) => URL.revokeObjectURL(url));
    }, []);

    const items = [
        ...saved
            .filter((image) => !removed.includes(image.id))
            .map((image) => ({
                id: `saved-${image.id}`,
                url: image.url,
                value: String(image.id),
                remove: () => setRemoved((ids) => [...ids, image.id]),
            })),
        ...added.map((image, index) => ({
            id: `new-${image.key}`,
            url: image.url,
            value: `new-${index}`,
            remove: () =>
                setAdded((list) => list.filter((i) => i.key !== image.key)),
        })),
    ];
    const mainItem = items.find((item) => item.id === main) ?? items[0];
    const free = MAX_IMAGES - items.length;

    const add = async (files: File[]) => {
        if (busy || !files.length) return;

        if (files.length > free) {
            toast.error(`Puedes tener hasta ${MAX_IMAGES} fotos por producto.`);
        }

        setBusy(true);
        onBusyChange(true);

        const ready: NewImage[] = [];

        for (const file of files.slice(0, free)) {
            try {
                const resized = await resizeImage(file);
                const url = URL.createObjectURL(resized);
                urls.current.push(url);
                ready.push({ key: nextKey.current++, file: resized, url });
            } catch {
                toast.error(`No se pudo leer "${file.name}" como imagen.`);
            }
        }

        setAdded((list) => [...list, ...ready]);
        setBusy(false);
        onBusyChange(false);
    };

    const error =
        errors.images ??
        Object.entries(errors).find(([key]) => key.startsWith('images.'))?.[1];

    return (
        <section className="grid gap-3 rounded-xl border p-4">
            <div>
                <h2 className="font-medium">Fotos</h2>
                <p className="text-xs text-muted-foreground">
                    Hasta {MAX_IMAGES}. La marcada con estrella es la principal.
                </p>
            </div>

            <div className="grid grid-cols-3 gap-2">
                {items.map((item) => {
                    const isMain = item.id === mainItem?.id;

                    return (
                        <div
                            key={item.id}
                            className={`relative aspect-square overflow-hidden rounded-lg border bg-white ${isMain ? 'ring-2 ring-primary' : ''}`}
                        >
                            <img
                                src={item.url}
                                alt="Foto del producto"
                                className="size-full object-contain"
                            />
                            <button
                                type="button"
                                aria-label={
                                    isMain
                                        ? 'Foto principal'
                                        : 'Hacer principal'
                                }
                                title={
                                    isMain
                                        ? 'Foto principal'
                                        : 'Hacer principal'
                                }
                                aria-pressed={isMain}
                                onClick={() => setMain(item.id)}
                                className="absolute top-1 left-1 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                            >
                                <Star
                                    className={`size-3.5 ${isMain ? 'fill-amber-400 text-amber-400' : ''}`}
                                />
                            </button>
                            <button
                                type="button"
                                aria-label="Quitar foto"
                                title="Quitar foto"
                                onClick={item.remove}
                                className="absolute top-1 right-1 rounded-full bg-black/60 p-1 text-white hover:bg-red-600"
                            >
                                <X className="size-3.5" />
                            </button>
                        </div>
                    );
                })}

                {free > 0 && (
                    <button
                        type="button"
                        disabled={busy}
                        onClick={() => picker.current?.click()}
                        onDragOver={(e) => {
                            e.preventDefault();
                            setDragging(true);
                        }}
                        onDragLeave={() => setDragging(false)}
                        onDrop={(e) => {
                            e.preventDefault();
                            setDragging(false);
                            void add([...e.dataTransfer.files]);
                        }}
                        className={`flex aspect-square flex-col items-center justify-center gap-1 rounded-lg border border-dashed p-2 text-center text-xs text-muted-foreground hover:bg-accent ${dragging ? 'bg-accent' : ''}`}
                    >
                        <ImagePlus className="size-5" />
                        {busy ? 'Preparando…' : 'Agregar fotos'}
                    </button>
                )}
            </div>

            <input
                ref={picker}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                multiple
                hidden
                aria-label="Elegir fotos"
                onChange={(e) => {
                    const files = [...(e.target.files ?? [])];
                    e.target.value = '';
                    void add(files);
                }}
            />
            <input
                ref={filesInput}
                type="file"
                name={added.length ? 'images[]' : undefined}
                multiple
                hidden
            />
            {removed.map((id) => (
                <input
                    key={id}
                    type="hidden"
                    name="remove_images[]"
                    value={id}
                />
            ))}
            {mainItem && (
                <input type="hidden" name="main_image" value={mainItem.value} />
            )}
            <InputError message={error} />
        </section>
    );
}
