<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/**
 * Modelo para la gestión de cabeceras de Recepción de Mercadería.
 * Registra el evento de ingreso físico a bodega, vinculando la orden de compra
 * de origen con el almacén de destino y el responsable de la operación.
 */
class Reception extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'purchase_order_id',
        'warehouse_id',
        'user_id',
        'reception_number',
        'reception_date',
        'received_by',
        'notes',
        'status',
    ];

    protected $casts = [
        'reception_date' => 'date',
    ];
    /**
     * Obtiene la empresa a la que pertenece la recepción.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene la orden de compra que originó esta recepción.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
    /**
     * Obtiene el almacén donde se ingresó la mercadería.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
    /**
     * Obtiene el usuario del sistema que registró la recepción.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Obtiene el desglose de ítems recibidos en esta operación.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReceptionItem::class);
    }
    /**
     * Comprueba si la recepción ha sido finalizada correctamente.
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
    /**
     * Comprueba si la recepción aún se encuentra en proceso
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
