<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['employee_number', 'branch_id', 'name', 'email', 'password', 'pin', 'active'])]
#[Hidden(['password', 'pin', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $attributes = [
        'active' => true,
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function cashSessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    /**
     * Sucursal con la que trabaja el usuario (la primera si no tiene asignada).
     */
    public function currentBranchId(): int
    {
        return $this->branch_id ?? (int) Branch::query()->orderBy('id')->value('id');
    }

    /**
     * Sucursales cuyo inventario puede mover: todas las activas si configura el negocio;
     * si no, solo la suya.
     *
     * @return Collection<int, Branch>
     */
    public function operableBranches(): Collection
    {
        $current = $this->currentBranchId();

        return Branch::query()
            ->where(fn ($q) => $q->whereKey($current)
                ->when($this->can('settings.manage'), fn ($q) => $q->orWhere('active', true)))
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    /**
     * ¿Puede mover mercancía de esta sucursal? La suya, o cualquiera si configura el negocio.
     */
    public function canOperateBranch(int $branchId): bool
    {
        return $branchId === $this->currentBranchId() || $this->can('settings.manage');
    }

    /**
     * Turno de caja abierto del usuario, si tiene uno.
     */
    public function openCashSession(): ?CashSession
    {
        return $this->cashSessions()->whereNull('closed_at')->with('cashRegister')->latest('id')->first();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
