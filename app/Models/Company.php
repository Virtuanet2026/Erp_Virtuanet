<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo raíz para la arquitectura Multi-tenant.
 * Define la entidad legal o comercial que agrupa a usuarios, registros
 * financieros y existencias de inventario. Gestiona además el estado de la
 * suscripción y la identidad corporativa de cada inquilino (tenant).
 */
class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'ruc',
        'business_name',
        'address',
        'phone',
        'email',
        'website',
        'logo',
        'is_active',
        'subscription_start',
        'subscription_end',
        'plan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'subscription_start' => 'date',
        'subscription_end' => 'date',
    ];

    /**
     * Obtiene el listado de usuarios que pertenecen a esta empresa.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Obtiene todos los registros de auditoría generados por la empresa.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function cashClosures(): HasMany
    {
        return $this->hasMany(DailyCashClosure::class);
    }
}
