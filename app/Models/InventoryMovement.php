<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo representativo del historial de movimientos de inventario (Kardex).
 * Registra de forma inmutable cada entrada, salida, ajuste o transferencia de productos,
 * manteniendo la trazabilidad de saldos (anterior y nuevo) y los costos asociados
 * a cada operación de almacén.
 */
class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id',
        'warehouse_id',
        'user_id',
        'type',
        'quantity',
        'previous_stock',
        'new_stock',
        'cost',
        'reference',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'previous_stock' => 'integer',
        'new_stock' => 'integer',
        'cost' => 'decimal:2',
    ];
    /**
     * Obtiene el producto afectado por el movimiento.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    /**
     * Obtiene el almacén donde se originó el movimiento.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
    /**
     * Obtiene el usuario responsable de registrar el movimiento.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
