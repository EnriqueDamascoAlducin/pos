<?php

namespace App\Actions\Transfers;

use App\Actions\Inventory\RegisterInventoryMovement;
use App\Enums\InventoryMovementType;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancela un traspaso que no se ha recibido (o rechaza una solicitud): la mercancía congelada vuelve a estar disponible en el origen.
 */
class CancelStockTransfer
{
    public function __construct(private RegisterInventoryMovement $inventory) {}

    public function handle(StockTransfer $transfer, User $user, string $reason): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $user, $reason) {
            $transfer = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if (! $transfer->isOpen()) {
                throw ValidationException::withMessages(['transfer' => 'Este traspaso ya no está pendiente.']);
            }

            $transfer->load('items.product');

            foreach ($transfer->items->sortBy('product_id') as $item) {
                $this->inventory->changeFrozen($item->product_id, $transfer->from_branch_id, '-'.$item->quantity);

                $this->inventory->handle(
                    product: $item->product,
                    branchId: $transfer->from_branch_id,
                    type: InventoryMovementType::TransferIn,
                    quantity: (string) $item->quantity,
                    user: $user,
                    reference: $transfer,
                    cost: (string) $item->cost,
                    notes: 'Traspaso cancelado; regresa a disponible',
                );
            }

            $transfer->update([
                'status' => StockTransfer::STATUS_CANCELLED,
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            return $transfer;
        }, attempts: 3);
    }
}
