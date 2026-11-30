<?php

namespace App\Actions\Transfers;

use App\Actions\Inventory\RegisterInventoryMovement;
use App\Enums\InventoryMovementType;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Paso 2 del traspaso: el destino confirma la recepción. La mercancía se descongela
 * en el origen y entra como disponible en el destino.
 */
class ReceiveStockTransfer
{
    public function __construct(private RegisterInventoryMovement $inventory) {}

    public function handle(StockTransfer $transfer, User $user): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $user) {
            // Bloquea el traspaso para que no se confirme dos veces.
            $transfer = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($transfer->isRequested()) {
                throw ValidationException::withMessages(['transfer' => 'La sucursal de origen todavía no aprueba esta solicitud.']);
            }

            if (! $transfer->isPending()) {
                throw ValidationException::withMessages(['transfer' => 'Este traspaso ya no está pendiente.']);
            }

            $transfer->load('fromBranch', 'items.product');

            foreach ($transfer->items->sortBy('product_id') as $item) {
                $this->inventory->changeFrozen($item->product_id, $transfer->from_branch_id, '-'.$item->quantity);

                $this->inventory->handle(
                    product: $item->product,
                    branchId: $transfer->to_branch_id,
                    type: InventoryMovementType::TransferIn,
                    quantity: (string) $item->quantity,
                    user: $user,
                    reference: $transfer,
                    cost: (string) $item->cost,
                    notes: "Recibido de {$transfer->fromBranch->name}",
                );
            }

            $transfer->update([
                'status' => StockTransfer::STATUS_RECEIVED,
                'received_by' => $user->id,
                'received_at' => now(),
            ]);

            return $transfer;
        }, attempts: 3);
    }
}
