<?php

/**
 * Representa a un cliente dentro del sistema ERP.
 * Gestiona la información de contacto, límites de crédito y 
 * la relación con la empresa y sus notas asociadas.
 * @property int $id
 * @property string $name
 * @property float $credit_limit
 * @property float $current_balance
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use SoftDeletes;
    
    /** @var array Lista de atributos que se pueden asignar masivamente. */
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
        'credit_limit',
        'current_balance',
        'is_active',
        'payment_risk_score',
        'payment_risk_category',
        'risk_analyzed_at',
    ];
    
    /** @var array Definición de conversión de tipos de atributos. */
    protected $casts = [
        'credit_limit' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
        'payment_risk_score' => 'integer',
        'risk_analyzed_at' => 'datetime',
    ];
    
    /**
     * Obtiene la empresa a la que pertenece el cliente.
     * * @return BelongsTo Relación con el modelo Company.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Obtiene todas las notas registradas para este cliente.
     * * @return HasMany Relación de uno a muchos con CustomerNote.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }

    /**
     * Determina si el cliente tiene una deuda pendiente.
     * * @return bool True si el balance actual es mayor a cero.
     */
    public function hasDebt(): bool
    {
        return $this->current_balance > 0;
    }

    /**
     * Calcula el monto de crédito disponible restando la deuda al límite.
     * * @return float Saldo disponible para compras a crédito.
     */
    public function availableCredit(): float
    {
        return $this->credit_limit - $this->current_balance;
    }

    /**
     * Obtiene todas las ventas del cliente.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
