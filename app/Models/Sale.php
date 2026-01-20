<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany 
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Accessors
    public function getFormattedSaleNumberAttribute()
    {
        return $this->serie . '-' . str_pad($this->correlative, 8, '0', STR_PAD_LEFT);
    }

    public function getDocumentTypeNameAttribute()
    {
        return match($this->document_type) {
            'factura' => 'Factura',
            'boleta' => 'Boleta de Venta',
            'nota_venta' => 'Nota de Venta',
            default => $this->document_type,
        };
    }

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
