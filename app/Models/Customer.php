<?php

/**
 * Representa a un cliente dentro del sistema ERP.
 * Gestiona la información de contacto, límites de crédito y
 * la relación con la empresa y sus notas asociadas.
 *
 * @property int $id
 * @property string $name
 * @property float $credit_limit
 * @property float $current_balance
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        'credit_days',
        'credit_adjustment_balance',
        'credit_due_date',
        'current_balance',
        'is_active',
    ];

    /** @var array Definición de conversión de tipos de atributos. */
    protected $casts = [
        'credit_limit' => 'decimal:2',
        'credit_days' => 'integer',
        'credit_adjustment_balance' => 'decimal:2',
        'credit_due_date' => 'date',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Obtiene la empresa a la que pertenece el cliente.
     *
     * * @return BelongsTo Relación con el modelo Company.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Obtiene todas las notas registradas para este cliente.
     *
     * * @return HasMany Relación de uno a muchos con CustomerNote.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }

    /**
     * Ventas asociadas al cliente, utilizadas para calcular su crédito ocupado.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Historial auditable de cambios realizados sobre la línea de crédito.
     */
    public function creditLineChanges(): HasMany
    {
        return $this->hasMany(CreditLineChange::class);
    }

    /**
     * Determina si el cliente tiene una deuda pendiente.
     *
     * * @return bool True si el balance actual es mayor a cero.
     */
    public function hasDebt(): bool
    {
        return $this->current_balance > 0;
    }

    /**
     * Calcula el monto de crédito disponible restando la deuda al límite.
     *
     * * @return float Saldo disponible para compras a crédito.
     */
    public function availableCredit(): float
    {
        return $this->credit_limit - $this->current_balance;
    }
}
