<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Traspaso de mercancía entre sucursales. La mercancía queda congelada en el origen
 * desde que se registra; al confirmar la recepción entra al destino.
 *
 *   Envío:     pending → received
 *   Solicitud: requested → (aprueba el origen) pending → received
 *
 * Mientras no se reciba, se puede cancelar.
 */
#[Fillable([
    'type', 'from_branch_id', 'to_branch_id', 'status', 'user_id', 'notes',
    'approved_by', 'approved_at',
    'received_by', 'received_at', 'cancelled_by', 'cancelled_at', 'cancel_reason',
])]
class StockTransfer extends Model
{
    public const TYPE_SEND = 'send';

    public const TYPE_REQUEST = 'request';

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRequested(): bool
    {
        return $this->status === self::STATUS_REQUESTED;
    }

    /**
     * Todavía tiene mercancía congelada.
     */
    public function isOpen(): bool
    {
        return $this->isRequested() || $this->isPending();
    }

    /**
     * Solo el origen aprueba que salga su mercancía.
     */
    public function canBeApprovedBy(User $user): bool
    {
        return $this->isRequested() && $user->canOperateBranch($this->from_branch_id);
    }

    /**
     * Solo el destino confirma que la mercancía llegó.
     */
    public function canBeReceivedBy(User $user): bool
    {
        return $this->isPending() && $user->canOperateBranch($this->to_branch_id);
    }

    /**
     * Cualquiera de las dos sucursales puede cancelarlo mientras no se haya recibido.
     */
    public function canBeCancelledBy(User $user): bool
    {
        return $this->isOpen() && $this->isVisibleTo($user);
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->canOperateBranch($this->from_branch_id) || $user->canOperateBranch($this->to_branch_id);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can('settings.manage')) {
            return;
        }

        $branchId = $user->currentBranchId();

        $query->where(fn (Builder $q) => $q->where('from_branch_id', $branchId)->orWhere('to_branch_id', $branchId));
    }
}
