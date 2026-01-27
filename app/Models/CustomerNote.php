<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo para la gestión de notas y seguimientos de clientes.
 * Permite registrar observaciones, bitácoras de comunicación y recordatorios
 * específicos vinculados a un cliente, facilitando la gestión de la relación
 * comercial (CRM) y el seguimiento de tareas pendientes.
 */
class CustomerNote extends Model
{
    protected $fillable = [
        'customer_id',
        'user_id',
        'note',
        'type',
        'reminder_date',
    ];

    protected $casts = [
        'reminder_date' => 'date',
    ];
    /**
     * Obtiene el cliente asociado a la nota.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
    /**
     * Obtiene el usuario que redactó la nota o el recordatorio.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
