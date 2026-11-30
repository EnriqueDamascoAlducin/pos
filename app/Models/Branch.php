<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'address', 'phone', 'active'])]
class Branch extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function cashRegisters(): HasMany
    {
        return $this->hasMany(CashRegister::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Sucursales que se muestran al desglosar existencias: las activas y las inactivas
     * que todavía tienen mercancía (para que el desglose cuadre con el total).
     */
    public function scopeForInventory(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('active', true)
            ->orWhereHas('stocks', fn (Builder $s) => $s->whereAny(['quantity', 'frozen'], '<>', 0)))
            ->orderBy('id');
    }
}
