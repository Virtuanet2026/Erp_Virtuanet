<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/**
 * Modelo para la gestión de Cuentas por Pagar (Pasivos).
 * Centraliza las obligaciones financieras adquiridas con proveedores, 
 * permitiendo el control de vencimientos, estados de pago y la vinculación 
 * directa con las órdenes de compra y sus respectivos abonos.
 */
class AccountPayable extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'supplier_id',
        'purchase_order_id',
        'user_id',
        'account_number',
        'document_type',
        'document_number',
        'issue_date',
        'due_date',
        'original_amount',
        'paid_amount',
        'balance',
        'payment_status',
        'notes',
        'status',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'original_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];
    /**
     * Obtiene la empresa que posee la deuda.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene el proveedor al que se le adeuda el monto.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
    /**
     * Obtiene la orden de compra que originó esta cuenta por pagar.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
    /**
     * Obtiene el usuario responsable de gestionar la cuenta.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Obtiene el historial de abonos realizados a esta cuenta específica.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function payments(): HasMany
    {
        return $this->hasMany(AccountPayablePayment::class);
    }
    /**
     * Comprueba si la deuda ha sido liquidada en su totalidad.
     * @return bool
     */
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }
    /**
     * Comprueba si no se ha realizado ningún abono a la cuenta.
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->payment_status === 'pending';
    }
    /**
     * Comprueba si la cuenta posee abonos parciales pero no ha sido liquidada.
     * @return bool
     */
    public function isPartial(): bool
    {
        return $this->payment_status === 'partial';
    }
    /**
     * Determina si la obligación financiera ha superado su fecha límite de pago.
     * @return bool
     */
    public function isOverdue(): bool
    {
        return $this->payment_status !== 'paid' && 
               $this->due_date && 
               $this->due_date->isPast();
    }
    /**
     * Determina si aún existe un monto pendiente por pagar.
     * @return bool
     */
    public function hasBalance(): bool
    {
        return $this->balance > 0;
    }
}
