<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para limitar el uso de la API de IA.
 * 
 * Implementa rate limiting por usuario (peticiones/minuto) y por empresa (peticiones/día)
 * para controlar costos y prevenir abusos.
 */
class AIRateLimiter
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'error' => 'No autenticado',
            ], 401);
        }

        // Límites desde configuración
        $limitPerMinute = config('ai.rate_limits.per_minute', 20);
        $limitPerDay = config('ai.rate_limits.per_day', 500);

        // Verificar límite por minuto (por usuario)
        $minuteKey = "ai_rate_limit:user:{$user->id}:minute";
        $minuteCount = Cache::get($minuteKey, 0);

        if ($minuteCount >= $limitPerMinute) {
            return $this->rateLimitExceeded(
                'Límite por minuto excedido',
                $limitPerMinute,
                0,
                60 - now()->second
            );
        }

        // Verificar límite por día (por empresa)
        $dayKey = "ai_rate_limit:company:{$user->company_id}:day:" . now()->format('Y-m-d');
        $dayCount = Cache::get($dayKey, 0);

        if ($dayCount >= $limitPerDay) {
            return $this->rateLimitExceeded(
                'Límite diario de tu empresa excedido',
                $limitPerDay,
                0,
                now()->endOfDay()->diffInSeconds(now())
            );
        }

        // Incrementar contadores
        Cache::put($minuteKey, $minuteCount + 1, 60); // Expira en 60 segundos
        Cache::put($dayKey, $dayCount + 1, now()->endOfDay()); // Expira al final del día

        // Ejecutar request
        $response = $next($request);

        // Agregar headers de rate limit a la respuesta
        return $this->addRateLimitHeaders(
            $response,
            $limitPerMinute,
            $limitPerMinute - $minuteCount - 1,
            $limitPerDay,
            $limitPerDay - $dayCount - 1
        );
    }

    /**
     * Retorna respuesta de rate limit excedido.
     *
     * @param string $message
     * @param int $limit
     * @param int $remaining
     * @param int $retryAfter
     * @return Response
     */
    protected function rateLimitExceeded(string $message, int $limit, int $remaining, int $retryAfter): Response
    {
        return response()->json([
            'success' => false,
            'error' => $message,
            'message' => 'Has excedido el límite de uso del asistente de IA. Por favor, espera un momento antes de intentar de nuevo.',
            'retry_after' => $retryAfter,
        ], 429)
        ->header('X-RateLimit-Limit', $limit)
        ->header('X-RateLimit-Remaining', $remaining)
        ->header('Retry-After', $retryAfter);
    }

    /**
     * Agrega headers de rate limit a la respuesta.
     *
     * @param Response $response
     * @param int $minuteLimit
     * @param int $minuteRemaining
     * @param int $dayLimit
     * @param int $dayRemaining
     * @return Response
     */
    protected function addRateLimitHeaders(
        Response $response,
        int $minuteLimit,
        int $minuteRemaining,
        int $dayLimit,
        int $dayRemaining
    ): Response {
        $response->headers->set('X-RateLimit-Limit-Minute', $minuteLimit);
        $response->headers->set('X-RateLimit-Remaining-Minute', max(0, $minuteRemaining));
        $response->headers->set('X-RateLimit-Limit-Day', $dayLimit);
        $response->headers->set('X-RateLimit-Remaining-Day', max(0, $dayRemaining));

        return $response;
    }

    /**
     * Obtiene el uso actual de rate limit para un usuario.
     *
     * @param int $userId
     * @param int $companyId
     * @return array
     */
    public static function getCurrentUsage(int $userId, int $companyId): array
    {
        $limitPerMinute = config('deepseek.rate_limits.per_minute', 20);
        $limitPerDay = config('deepseek.rate_limits.per_day', 500);

        $minuteKey = "ai_rate_limit:user:{$userId}:minute";
        $dayKey = "ai_rate_limit:company:{$companyId}:day:" . now()->format('Y-m-d');

        $minuteCount = Cache::get($minuteKey, 0);
        $dayCount = Cache::get($dayKey, 0);

        return [
            'minute' => [
                'used' => $minuteCount,
                'limit' => $limitPerMinute,
                'remaining' => max(0, $limitPerMinute - $minuteCount),
            ],
            'day' => [
                'used' => $dayCount,
                'limit' => $limitPerDay,
                'remaining' => max(0, $limitPerDay - $dayCount),
            ],
        ];
    }

    /**
     * Resetea el contador de rate limit (útil para testing o admin).
     *
     * @param int $userId
     * @param int $companyId
     */
    public static function resetLimits(int $userId, int $companyId): void
    {
        $minuteKey = "ai_rate_limit:user:{$userId}:minute";
        $dayKey = "ai_rate_limit:company:{$companyId}:day:" . now()->format('Y-m-d');

        Cache::forget($minuteKey);
        Cache::forget($dayKey);
    }
}
