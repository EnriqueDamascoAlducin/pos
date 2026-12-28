import { ImageIcon } from 'lucide-react';
import { useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { ProductImage } from '@/types/pos';

/** Miniatura del producto; al hacer clic se ven todas sus fotos en grande. */
export default function ProductThumb({
    name,
    images,
}: {
    name: string;
    images: ProductImage[];
}) {
    const [open, setOpen] = useState(false);
    const [current, setCurrent] = useState(0);
    const image = images[current] ?? images[0];

    if (!image) {
        return (
            <div className="flex size-12 shrink-0 items-center justify-center rounded-md border bg-muted/40 text-muted-foreground">
                <ImageIcon className="size-4" aria-hidden />
            </div>
        );
    }

    return (
        <>
            <button
                type="button"
                aria-label={`Ver fotos de ${name}`}
                onClick={() => {
                    setCurrent(0);
                    setOpen(true);
                }}
                className="size-12 shrink-0 cursor-zoom-in overflow-hidden rounded-md border bg-white"
            >
                <img
                    src={images[0].url}
                    alt=""
                    loading="lazy"
                    className="size-full object-contain"
                />
            </button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent aria-describedby={undefined}>
                    <DialogHeader>
                        <DialogTitle className="pr-6 text-base">
                            {name}
                        </DialogTitle>
                    </DialogHeader>
                    <img
                        src={image.url}
                        alt={name}
                        className="max-h-[60vh] w-full rounded-lg bg-white object-contain"
                    />
                    {images.length > 1 && (
                        <div className="flex flex-wrap gap-2">
                            {images.map((item, index) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    aria-label={`Foto ${index + 1}`}
                                    onClick={() => setCurrent(index)}
                                    className={`size-14 overflow-hidden rounded-md border bg-white ${item.id === image.id ? 'ring-2 ring-primary' : ''}`}
                                >
                                    <img
                                        src={item.url}
                                        alt=""
                                        className="size-full object-contain"
                                    />
                                </button>
                            ))}
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
