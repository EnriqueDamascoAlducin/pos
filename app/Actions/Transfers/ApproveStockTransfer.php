<?php

namespace App\Actions\Transfers;

use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * El origen aprueba una solicitud. La mercancía ya estaba congelada desde que se solicitó;
 * a partir de aquí el destino puede confirmar la recepción.
 */
class ApproveStockTransfer
{
    public function handle(StockTransfer $transfer, User $user): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $user) {
            $transfer = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if (! $transfer->isRequested()) {
                throw ValidationException::withMessages(['transfer' => 'Este traspaso no está por aprobar.']);
            }

            $transfer->update([
                'status' => StockTransfer::STATUS_PENDING,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);

            return $transfer;
        }, attempts: 3);
    }
}
