<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/**
 * Modelo para la gestión de Proveedores.
 * * Clase encargada de centralizar la información de contacto, términos de crédito
 * y saldos pendientes de las entidades que suministran bienes o servicios a la empresa.
 */
class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'type',
        'document_type',
        'document_number',
        'email',
        'phone',
        'mobile',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'website',
        'credit_days',
        'current_balance',
        'is_active',
    ];

    protected $casts = [
        'credit_days' => 'integer',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];
    /**
     * Obtiene la empresa a la que pertenece el proveedor.
     * * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene todas las órdenes de compra vinculadas al proveedor.
     * * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
    /**
     * Obtiene los gastos operativos registrados a nombre de este proveedor.
     * * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
    /**
     * Obtiene las cuentas por pagar pendientes con el proveedor.
     * * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function accountsPayable(): HasMany
    {
        return $this->hasMany(AccountPayable::class);
    }
    /**
     * Determina si el proveedor posee un saldo deudor pendiente.
     * * @return bool True si el balance actual es mayor a cero.
     */
    public function hasDebt(): bool
    {
        return $this->current_balance > 0;
    }
    /**
     * Atributo virtual para calcular el total histórico de compras confirmadas.
     * * @return float Sumatoria de los totales de órdenes de compra confirmadas.
     */
    public function getTotalPurchasesAttribute(): float
    {
        return $this->purchaseOrders()
            ->where('status', 'confirmed')
            ->sum('total');
    }
}
