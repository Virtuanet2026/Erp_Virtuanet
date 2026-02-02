<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo para el registro de abonos y pagos a proveedores.
 * Gestiona la salida de recursos financieros destinados a liquidar
 * obligaciones pendientes (Cuentas por Pagar), manteniendo la trazabilidad
 * de montos, métodos de pago y referencias bancarias.
 */
class AccountPayablePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_payable_id',
        'user_id',
        'payment_number',
        'payment_date',
        'amount',
        'payment_method',
        'reference',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];
    /**
     * Obtiene la cuenta por pagar (deuda) a la cual se aplica este pago.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function accountPayable(): BelongsTo
    {
        return $this->belongsTo(AccountPayable::class);
    }
    /**
     * Obtiene el usuario que registró la salida de dinero en el sistema.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
