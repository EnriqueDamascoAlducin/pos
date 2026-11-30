<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cambia en bloque el precio de venta a partir del % de ganancia sobre el precio de compra:
 *   venta = compra × (1 + % / 100)
 *
 * Los productos sin precio de compra se omiten (no hay sobre qué calcular).
 * El precio de mayoreo no se modifica.
 */
class UpdateProfitMargin
{
    private const CHUNK = 500;

    private const SAMPLE = 5;

    /**
     * Qué pasaría, sin guardar nada.
     *
     * @param  Builder<Product>  $query
     * @return array{updates: int, unchanged: int, without_cost: int, below_wholesale: int, sample: list<array<string, mixed>>}
     */
    public function preview(Builder $query, string $percent): array
    {
        $result = ['updates' => 0, 'unchanged' => 0, 'without_cost' => 0, 'below_wholesale' => 0, 'sample' => []];

        $query->chunkById(self::CHUNK, function (Collection $products) use (&$result, $percent) {
            foreach ($products as $product) {
                $price = self::priceFor($product, $percent);

                if ($price === null) {
                    $result['without_cost']++;

                    continue;
                }

                // Al menudeo quedaría más barato que al mayoreo.
                if ($product->wholesale_price !== null && Decimal::lt($price, (string) $product->wholesale_price)) {
                    $result['below_wholesale']++;
                }

                if (bccomp($price, (string) $product->price, 2) === 0) {
                    $result['unchanged']++;

                    continue;
                }

                $result['updates']++;

                if (count($result['sample']) < self::SAMPLE) {
                    $result['sample'][] = [
                        'id' => $product->id,
                        'name' => $product->name,
                        'cost' => (string) $product->cost,
                        'price' => (string) $product->price,
                        'new_price' => $price,
                    ];
                }
            }
        });

        return $result;
    }

    /**
     * @param  Builder<Product>  $query
     * @return int productos actualizados
     */
    public function handle(Builder $query, string $percent): int
    {
        return DB::transaction(function () use ($query, $percent) {
            $updated = 0;

            $query->lockForUpdate()->chunkById(self::CHUNK, function (Collection $products) use (&$updated, $percent) {
                foreach ($products as $product) {
                    $price = self::priceFor($product, $percent);

                    if ($price === null || bccomp($price, (string) $product->price, 2) === 0) {
                        continue;
                    }

                    $product->update(['price' => $price]);
                    $updated++;
                }
            });

            return $updated;
        });
    }

    private static function priceFor(Product $product, string $percent): ?string
    {
        $cost = (string) $product->cost;

        if (! Decimal::gt($cost, '0')) {
            return null;
        }

        return Decimal::mul($cost, bcadd('1', bcdiv($percent, '100', 4), 4));
    }
}
