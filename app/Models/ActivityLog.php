<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo para el registro de auditoría y trazabilidad de acciones.
 * Almacena de forma persistente cada evento crítico realizado en el sistema,
 * capturando cambios en los datos (old/new values) e información de contexto 
 * del usuario para fines de seguridad y soporte técnico.
 */
class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'company_id',
        'action',
        'module',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];
    /**
     * Obtiene el usuario que ejecutó la acción registrada.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Obtiene la empresa dentro de la cual se realizó la actividad.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
