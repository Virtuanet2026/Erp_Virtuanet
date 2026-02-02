<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
/**
 * Modelo para la gestión de Órdenes de Compra.
 * Administra el proceso de adquisición de bienes y servicios, realizando el 
 * seguimiento desde la solicitud al proveedor hasta la recepción en almacén 
 * y la generación de obligaciones financieras (Cuentas por Pagar).
 */
class PurchaseOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'supplier_id',
        'user_id',
        'warehouse_id',
        'purchase_number',
        'document_type',
        'serie',
        'correlative',
        'purchase_date',
        'expected_delivery_date',
        'delivery_date',
        'payment_status',
        'payment_terms',
        'subtotal',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'shipping_cost',
        'total',
        'paid_amount',
        'balance',
        'notes',
        'status',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'expected_delivery_date' => 'date',
        'delivery_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    // Relationships
    /**
     * Obtiene la empresa que emite la orden de compra.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene el proveedor al que se le solicita la mercadería.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
    /**
     * Obtiene el usuario/comprador que generó la orden.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Obtiene el almacén destino donde se espera recibir la mercadería.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
    /**
     * Obtiene el desglose de ítems solicitados en la orden.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
    /**
     * Obtiene el registro de recepción física asociado a esta orden.
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function reception(): HasOne
    {
        return $this->hasOne(Reception::class);
    }
    /**
     * Obtiene la cuenta por pagar generada a partir de esta compra.
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function accountPayable(): HasOne
    {
        return $this->hasOne(AccountPayable::class);
    }

    // Methods

    /**
     * Comprueba si la orden está en estado pendiente de aprobación.
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
    /**
     * Comprueba si la orden ha sido confirmada para su ejecución.
     * @return bool
     */
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
    /**
     * Comprueba si la mercadería ya ingresó al almacén.
     * @return bool
     */
    public function isReceived(): bool
    {
        return $this->status === 'received';
    }
    /**
     * Comprueba si la orden fue anulada.
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
    /**
     * Comprueba si la obligación financiera ha sido saldada totalmente.
     * @return bool
     */
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }
    /**
     * Determina si existe un saldo deudor pendiente de pago.
     * @return bool
     */
    public function hasBalance(): bool
    {
        return $this->balance > 0;
    }
}
