<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo para la gestión de Gastos Operativos.
 * Clase encargada de registrar y categorizar los egresos de la empresa
 * (servicios, alquileres, impuestos, etc.), permitiendo el control de
 * fechas de vencimiento y estados de pago para el flujo de caja.
 */
class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'supplier_id',
        'user_id',
        'expense_number',
        'category',
        'description',
        'expense_date',
        'due_date',
        'document_type',
        'document_number',
        'amount',
        'tax_amount',
        'total',
        'payment_status',
        'payment_method',
        'notes',
        'status',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];
    /**
     * Obtiene la empresa a la que pertenece el registro del gasto.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene el proveedor de servicios asociado al gasto (si aplica).
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
    /**
     * Obtiene el usuario que registró el gasto en el sistema.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Comprueba si el gasto ha sido marcado como pagado.
     * @return bool
     */
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }
    /**
     * Comprueba si el gasto aún tiene un pago pendiente.
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->payment_status === 'pending';
    }
    /**
     * Determina si el gasto está vencido basado en la fecha límite de pago.
     * @return bool
     */
    public function isOverdue(): bool
    {
        return $this->payment_status === 'pending' && 
               $this->due_date && 
               $this->due_date->isPast();
    }
}
