<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Agrega y quita fotos de un producto y deja la principal en primer lugar.
 */
class SyncProductImages
{
    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, int|string>  $removeIds
     * @param  string|null  $main  id de una foto guardada, o "new-N" para la N-ésima foto nueva
     */
    public function handle(Product $product, array $files = [], array $removeIds = [], ?string $main = null): void
    {
        $disk = Storage::disk(ProductImage::DISK);
        $stored = [];

        try {
            DB::transaction(function () use ($product, $files, $removeIds, $main, $disk, &$stored) {
                $removed = $product->images()->whereKey($removeIds)->get();
                $product->images()->whereKey($removed->modelKeys())->delete();

                $images = $product->images()->get()->keyBy(fn (ProductImage $i) => (string) $i->id);

                foreach (array_values($files) as $index => $file) {
                    $stored[] = $path = $file->store("products/{$product->id}", ProductImage::DISK);
                    $images["new-{$index}"] = $product->images()->create(['path' => $path]);
                }

                $images
                    ->sortBy(fn (ProductImage $image, string|int $key) => (string) $key === $main ? 0 : 1)
                    ->values()
                    ->each(fn (ProductImage $image, int $position) => $image->update(['position' => $position]));

                // Los archivos se borran solo si todo lo demás quedó guardado.
                DB::afterCommit(fn () => $disk->delete($removed->pluck('path')->all()));
            });
        } catch (Throwable $e) {
            $disk->delete($stored);

            throw $e;
        }
    }
}
