<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo para el registro de peticiones a la API de IA.
 * 
 * Permite auditar el uso, calcular costos y generar reportes de consumo
 * por usuario, empresa y funcionalidad.
 */
class AIRequestLog extends Model
{
    protected $table = 'ai_request_logs';

    protected $fillable = [
        'user_id',
        'company_id',
        'feature',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'cost_usd',
        'response_time_ms',
        'status',
        'error_message',
    ];

    protected $casts = [
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens' => 'integer',
        'cost_usd' => 'decimal:6',
        'response_time_ms' => 'integer',
    ];

    /**
     * Usuario que realizó la petición.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Empresa asociada a la petición.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope para filtrar por empresa.
     */
    public function scopeForCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope para filtrar por feature.
     */
    public function scopeForFeature($query, string $feature)
    {
        return $query->where('feature', $feature);
    }

    /**
     * Scope para filtrar por rango de fechas.
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Obtiene estadísticas de uso para una empresa en un período.
     *
     * @param int $companyId
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public static function getUsageStats(int $companyId, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = self::forCompany($companyId);

        if ($startDate && $endDate) {
            $query->betweenDates($startDate, $endDate);
        }

        $stats = $query->selectRaw('
            COUNT(*) as total_requests,
            SUM(prompt_tokens) as total_prompt_tokens,
            SUM(completion_tokens) as total_completion_tokens,
            SUM(total_tokens) as total_tokens,
            SUM(cost_usd) as total_cost,
            AVG(response_time_ms) as avg_response_time,
            COUNT(CASE WHEN status = "success" THEN 1 END) as successful_requests,
            COUNT(CASE WHEN status = "error" THEN 1 END) as failed_requests
        ')->first();

        $byFeature = $query->clone()
            ->selectRaw('feature, COUNT(*) as count, SUM(cost_usd) as cost')
            ->groupBy('feature')
            ->get()
            ->keyBy('feature')
            ->toArray();

        return [
            'totals' => [
                'requests' => $stats->total_requests ?? 0,
                'tokens' => $stats->total_tokens ?? 0,
                'cost_usd' => round($stats->total_cost ?? 0, 4),
                'avg_response_ms' => round($stats->avg_response_time ?? 0),
                'success_rate' => $stats->total_requests > 0 
                    ? round(($stats->successful_requests / $stats->total_requests) * 100, 1) 
                    : 0,
            ],
            'by_feature' => $byFeature,
        ];
    }

    /**
     * Obtiene el uso diario de los últimos N días.
     *
     * @param int $companyId
     * @param int $days
     * @return \Illuminate\Support\Collection
     */
    public static function getDailyUsage(int $companyId, int $days = 30)
    {
        return self::forCompany($companyId)
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as requests, SUM(cost_usd) as cost')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }
}
