<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
/**
 * Modelo para el registro de Pagos y Cobranzas.
 * Gestiona la entrada de dinero vinculada a las ventas, permitiendo 
 * el seguimiento de métodos de pago, referencias de transacción y 
 * la conciliación de saldos por empresa.
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'sale_id',
        'user_id',
        'payment_number',
        'payment_date',
        'payment_method',
        'amount',
        'reference',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    // Relationships
    /**
     * Obtiene la empresa que percibe el pago.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene la venta a la cual se aplica este abono o pago total.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
    /**
     * Obtiene el usuario que registró la transacción de pago.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Accessors
    /**
     * Atributo para obtener la etiqueta legible del método de pago.
     * @return string
     */
    public function getPaymentMethodNameAttribute()
    {
        return match($this->payment_method) {
            'efectivo' => 'Efectivo',
            'tarjeta' => 'Tarjeta',
            'transferencia' => 'Transferencia',
            'cheque' => 'Cheque',
            'otro' => 'Otro',
            default => $this->payment_method,
        };
    }
}
