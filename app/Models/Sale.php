<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/**
 * Modelo representativo de una Venta o Transacción Comercial.
 * Gestiona el ciclo de vida de los ingresos, desde la facturación y el 
 * cálculo de impuestos hasta el seguimiento de saldos pendientes y 
 * estados de pago (multi-tenant).
 */
class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'customer_id',
        'user_id',
        'quotation_id',
        'sale_number',
        'document_type',
        'serie',
        'correlative',
        'sale_date',
        'due_date',
        'payment_status',
        'subtotal',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'total',
        'paid_amount',
        'balance',
        'notes',
        'status',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    // Relationships

    /**
     * Obtiene la empresa a la que pertenece la transacción.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene el cliente asociado a la venta.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
    /**
     * Obtiene el vendedor o usuario que registró la operación.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Obtiene la cotización de origen de esta venta (si existe).
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }
    /**
     * Obtiene el desglose de productos incluidos en la venta.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function items(): HasMany 
    {
        return $this->hasMany(SaleItem::class);
    }
    /**
     * Obtiene el historial de pagos realizados a esta venta.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Accessors

    /**
     * Atributo para obtener el número de venta formateado (Serie-Correlativo).
     * @return string
     */
    public function getFormattedSaleNumberAttribute()
    {
        return $this->serie . '-' . str_pad($this->correlative, 8, '0', STR_PAD_LEFT);
    }
    /**
     * Atributo para obtener la etiqueta legible del tipo de documento.
     * @return string
     */
    public function getDocumentTypeNameAttribute()
    {
        return match($this->document_type) {
            'factura' => 'Factura',
            'boleta' => 'Boleta de Venta',
            'nota_venta' => 'Nota de Venta',
            default => $this->document_type,
        };
    }
    /**
     * Atributo para obtener la etiqueta legible del estado de pago.
     * @return string
     */
    public function getPaymentStatusNameAttribute()
    {
        return match($this->payment_status) {
            'pending' => 'Pendiente',
            'partial' => 'Pago Parcial',
            'paid' => 'Pagado',
            'overdue' => 'Vencido',
            default => $this->payment_status,
        };
    }
    /**
     * Atributo para obtener la etiqueta legible del estado administrativo.
     * @return string
     */
    public function getStatusNameAttribute()
    {
        return match($this->status) {
            'draft' => 'Borrador',
            'confirmed' => 'Confirmado',
            'cancelled' => 'Anulado',
            default => $this->status,
        };
    }
}
