<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
/**
 * Modelo para la gestión de Cotizaciones y Proformas.
 * Administra los presupuestos emitidos a clientes, controlando su periodo de validez,
 * estados comerciales y la trazabilidad de conversión hacia el módulo de Ventas.
 */
class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'customer_id',
        'user_id',
        'quotation_number',
        'quotation_date',
        'valid_until',
        'status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'notes',
        'terms',
        'converted_to_sale_id',
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    // Relationships

    /**
     * Obtiene la empresa propietaria de la cotización.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene el cliente al cual se le emitió la cotización.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    /**
     * Obtiene el usuario/vendedor que generó la cotización.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Obtiene el desglose de productos y servicios cotizados.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }
    /**
     * Obtiene la venta definitiva generada a partir de esta cotización.
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function sale()
    {
        return $this->hasOne(Sale::class, 'quotation_id');
    }

    // Accessors

    /**
     * Atributo para obtener la etiqueta legible del estado actual.
     * @return string
     */
    public function getStatusNameAttribute()
    {
        return match($this->status) {
            'draft' => 'Borrador',
            'sent' => 'Enviado',
            'accepted' => 'Aceptado',
            'rejected' => 'Rechazado',
            'expired' => 'Vencido',
            'converted' => 'Convertido',
            default => $this->status,
        };
    }
    /**
     * Determina si la cotización ha superado su fecha de validez sin ser convertida.
     * @return bool
     */
    public function getIsExpiredAttribute()
    {
        return $this->valid_until < now() && $this->status !== 'converted';
    }
    /**
     * Determina si la cotización ya fue transformada en una venta efectiva.
     * @return bool
     */
    public function getIsConvertedAttribute()
    {
        return $this->status === 'converted' || $this->converted_to_sale_id !== null;
    }
}
