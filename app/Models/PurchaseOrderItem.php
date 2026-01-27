<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo representativo de un ítem o línea de detalle en una Orden de Compra.
 * Gestiona las cantidades solicitadas versus las recibidas, permitiendo
 * el seguimiento del cumplimiento de entrega por parte del proveedor y
 * los cálculos financieros asociados a cada producto.
 */
class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'description',
        'quantity',
        'received_quantity',
        'unit_price',
        'discount_percent',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'total',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'received_quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
    ];
    /**
     * Obtiene la orden de compra (cabecera) a la que pertenece este ítem.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
    /**
     * Obtiene el producto vinculado a esta línea de compra.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    /**
     * Comprueba si la cantidad recibida iguala o supera la cantidad solicitada.
     * @return bool
     */
    public function isFullyReceived(): bool
    {
        return $this->received_quantity >= $this->quantity;
    }
    /**
     * Calcula la cantidad que aún falta por recibir del proveedor.
     * @return float
     */
    public function getPendingQuantityAttribute(): float
    {
        return max(0, $this->quantity - $this->received_quantity);
    }
}
