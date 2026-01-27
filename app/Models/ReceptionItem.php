<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo representativo de un ítem recibido en almacén.
 * Gestiona el detalle físico de la mercadería que ingresa al inventario, 
 * permitiendo auditar las diferencias entre las cantidades solicitadas en 
 * la orden de compra y las cantidades efectivamente recibidas.
 */
class ReceptionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'reception_id',
        'purchase_order_item_id',
        'product_id',
        'quantity_ordered',
        'quantity_received',
        'notes',
    ];

    protected $casts = [
        'quantity_ordered' => 'decimal:2',
        'quantity_received' => 'decimal:2',
    ];
    /**
     * Obtiene la recepción de mercadería (cabecera) a la que pertenece este ítem.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function reception(): BelongsTo
    {
        return $this->belongsTo(Reception::class);
    }
    /**
     * Obtiene el ítem original de la orden de compra vinculado.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }
    /**
     * Obtiene el producto asociado a este ítem de recepción.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
