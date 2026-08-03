<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/**
 * Modelo representativo de un Almacén o Bodega.
 */
class Warehouse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'address',
        'phone',
        'manager_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
    /**
     * Obtiene la empresa a la que pertenece el almacén.
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene al usuario encargado de la gestión de este almacén.
     * @return BelongsTo
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
    /**
     * Relación con las existencias físicas de productos en este almacén.
     * @return HasMany
     */
    public function stock(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }
    /**
     * Relación con todos los movimientos de inventario que han afectado a este almacén.
     * @return HasMany
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    protected static function booted(): void
    {
        $forgetWarehouses = function (Warehouse $warehouse): void {
            Cache::forget('company:'.($warehouse->company_id ?? 'global').':warehouses');
        };

        static::saved($forgetWarehouses);
        static::deleted($forgetWarehouses);
    }
}
