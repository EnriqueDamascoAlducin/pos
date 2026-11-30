<?php

namespace App\Actions\Transfers;

use App\Actions\Inventory\RegisterInventoryMovement;
use App\Enums\InventoryMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Paso 1 del traspaso: la mercancía sale de lo disponible en el origen y queda congelada.
 */
class CreateStockTransfer
{
    public function __construct(private RegisterInventoryMovement $inventory) {}

    /**
     * @param  list<array{product_id: int, quantity: string|float|int}>  $items
     */
    public function handle(User $user, string $type, Branch $from, Branch $to, array $items, ?string $notes = null): StockTransfer
    {
        return DB::transaction(function () use ($user, $type, $from, $to, $items, $notes) {
            $transfer = StockTransfer::create([
                'type' => $type,
                // Una solicitud necesita que el origen la apruebe.
                'status' => $type === StockTransfer::TYPE_REQUEST
                    ? StockTransfer::STATUS_REQUESTED
                    : StockTransfer::STATUS_PENDING,
                'from_branch_id' => $from->id,
                'to_branch_id' => $to->id,
                'user_id' => $user->id,
                'notes' => $notes,
            ]);

            $products = Product::query()->with('unit')->findMany(array_column($items, 'product_id'))->keyBy('id');

            // Siempre en el mismo orden, para que dos traspasos no se bloqueen entre sí.
            foreach (collect($items)->sortBy('product_id') as $index => $item) {
                /** @var Product $product */
                $product = $products[$item['product_id']];
                $quantity = Decimal::round((string) $item['quantity'], 3);

                $this->ensureTransferable($product, $from, $quantity, "items.{$index}.quantity");

                $transfer->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'cost' => $product->cost,
                ]);

                $this->inventory->handle(
                    product: $product,
                    branchId: $from->id,
                    type: InventoryMovementType::TransferOut,
                    quantity: '-'.$quantity,
                    user: $user,
                    reference: $transfer,
                    notes: "Congelado para {$to->name}",
                );
                $this->inventory->changeFrozen($product->id, $from->id, $quantity);
            }

            return $transfer;
        }, attempts: 3);
    }

    /**
     * Nunca se traspasa más de lo disponible, aunque el negocio permita vender sin existencia.
     */
    private function ensureTransferable(Product $product, Branch $from, string $quantity, string $field): void
    {
        if (! $product->tracks_inventory) {
            throw ValidationException::withMessages([$field => "\"{$product->name}\" no controla inventario."]);
        }

        if (! $product->allowsDecimals() && bccomp(bcmod($quantity, '1', 3), '0', 3) !== 0) {
            throw ValidationException::withMessages([$field => "\"{$product->name}\" se maneja por pieza completa; no acepta fracciones."]);
        }

        $available = (string) (Stock::query()
            ->where('product_id', $product->id)
            ->where('branch_id', $from->id)
            ->lockForUpdate()
            ->value('quantity') ?? '0');

        if (Decimal::gt($quantity, $available)) {
            throw ValidationException::withMessages([
                $field => "{$from->name} solo tiene ".(float) $available." disponibles de \"{$product->name}\".",
            ]);
        }
    }
}
