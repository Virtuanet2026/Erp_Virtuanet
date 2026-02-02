<?php

namespace App\Services;

use App\Models\AIRequestLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Exception;

/**
 * Servicio principal de Inteligencia Artificial
 * 
 * Esta clase maneja todas las interacciones con el proveedor de IA,
 * incluyendo chat, completions, logging y manejo de errores.
 * 
 * @example
 * $ai = app(AIService::class);
 * $response = $ai->chat([
 *     ['role' => 'user', 'content' => '¿Cuáles son mis ventas de hoy?']
 * ]);
 */
class AIService
{
    protected string $apiKey;
    protected string $apiUrl;
    protected string $model;
    protected int $maxTokens;
    protected float $temperature;
    protected int $timeout;
    protected bool $loggingEnabled;

    public function __construct()
    {
        $this->apiKey = config('ai.api_key');
        $this->apiUrl = config('ai.api_url');
        $this->model = config('ai.model');
        $this->maxTokens = config('ai.max_tokens');
        $this->temperature = config('ai.temperature');
        $this->timeout = config('ai.timeout');
        $this->loggingEnabled = config('ai.logging.enabled', true);
    }

    /**
     * Envía un mensaje al chat de IA
     *
     * @param array $messages Array de mensajes con 'role' y 'content'
     * @param array $options Opciones adicionales (model, max_tokens, temperature)
     * @param string|null $feature Nombre del feature para logging
     * @return array Respuesta con 'success', 'message', 'usage', etc.
     */
    public function chat(array $messages, array $options = [], ?string $feature = 'chat'): array
    {
        $startTime = microtime(true);
        
        try {
            $this->validateApiKey();
            
            // Agregar system prompt si no existe
            if (!$this->hasSystemMessage($messages)) {
                array_unshift($messages, [
                    'role' => 'system',
                    'content' => config('ai.system_prompt')
                ]);
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->timeout($options['timeout'] ?? $this->timeout)
            ->post($this->apiUrl . '/chat/completions', [
                'model' => $options['model'] ?? $this->model,
                'messages' => $messages,
                'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
                'temperature' => $options['temperature'] ?? $this->temperature,
                'stream' => false,
            ]);

            $responseTime = (microtime(true) - $startTime) * 1000;

            if ($response->successful()) {
                $data = $response->json();
                $result = $this->parseSuccessResponse($data, $responseTime);
                
                // Log the request
                $this->logRequest($feature, $result, 'success');
                
                return $result;
            }

            return $this->handleError($response, $responseTime, $feature);

        } catch (Exception $e) {
            $responseTime = (microtime(true) - $startTime) * 1000;
            return $this->handleException($e, $responseTime, $feature);
        }
    }

    /**
     * Genera una completion simple (sin historial de chat)
     *
     * @param string $prompt El prompt a completar
     * @param array $options Opciones adicionales
     * @param string|null $feature Nombre del feature para logging
     * @return array
     */
    public function complete(string $prompt, array $options = [], ?string $feature = 'completion'): array
    {
        return $this->chat([
            ['role' => 'user', 'content' => $prompt]
        ], $options, $feature);
    }

    /**
     * Chat con contexto de negocio adicional
     *
     * @param array $messages Mensajes del chat
     * @param array $businessContext Contexto del negocio (ventas, stock, etc.)
     * @param array $options Opciones adicionales
     * @return array
     */
    public function chatWithContext(array $messages, array $businessContext, array $options = []): array
    {
        $contextPrompt = $this->buildContextPrompt($businessContext);
        
        // Insertar contexto después del system prompt
        $messagesWithContext = [];
        $systemAdded = false;
        
        foreach ($messages as $message) {
            $messagesWithContext[] = $message;
            
            if ($message['role'] === 'system' && !$systemAdded) {
                $messagesWithContext[] = [
                    'role' => 'system',
                    'content' => $contextPrompt
                ];
                $systemAdded = true;
            }
        }
        
        // Si no había system message, agregar contexto al inicio
        if (!$systemAdded) {
            array_unshift($messagesWithContext, [
                'role' => 'system',
                'content' => config('ai.system_prompt')
            ]);
            array_splice($messagesWithContext, 1, 0, [[
                'role' => 'system',
                'content' => $contextPrompt
            ]]);
        }

        return $this->chat($messagesWithContext, $options, 'chat_with_context');
    }

    /**
     * Verifica si la API está configurada y funcionando
     *
     * @return array
     */
    public function healthCheck(): array
    {
        try {
            $this->validateApiKey();
            
            $response = $this->chat([
                ['role' => 'user', 'content' => 'Responde solo con: OK']
            ], ['max_tokens' => 10], 'health_check');

            return [
                'status' => $response['success'] ? 'healthy' : 'unhealthy',
                'provider' => config('ai.provider'),
                'model' => $this->model,
                'response_time_ms' => $response['response_time_ms'] ?? null,
                'message' => $response['success'] ? 'Conexión exitosa' : $response['error'],
            ];
        } catch (Exception $e) {
            return [
                'status' => 'unhealthy',
                'provider' => config('ai.provider'),
                'model' => $this->model,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Obtiene estadísticas de uso
     *
     * @param int|null $companyId
     * @param string $period 'today', 'week', 'month'
     * @return array
     */
    public function getUsageStats(?int $companyId = null, string $period = 'month'): array
    {
        return AIRequestLog::getUsageStats($companyId, $period);
    }

    // =========================================================================
    // MÉTODOS PRIVADOS
    // =========================================================================

    /**
     * Valida que la API key esté configurada
     */
    protected function validateApiKey(): void
    {
        if (empty($this->apiKey)) {
            throw new Exception('La API key de IA no está configurada. Revisa AI_API_KEY en .env');
        }
    }

    /**
     * Verifica si ya existe un mensaje de sistema
     */
    protected function hasSystemMessage(array $messages): bool
    {
        foreach ($messages as $message) {
            if (($message['role'] ?? '') === 'system') {
                return true;
            }
        }
        return false;
    }

    /**
     * Parsea una respuesta exitosa de la API
     */
    protected function parseSuccessResponse(array $data, float $responseTime): array
    {
        $choice = $data['choices'][0] ?? null;
        $usage = $data['usage'] ?? [];

        $promptTokens = $usage['prompt_tokens'] ?? 0;
        $completionTokens = $usage['completion_tokens'] ?? 0;
        $totalTokens = $usage['total_tokens'] ?? 0;

        // Calcular costo estimado
        $cost = ($promptTokens * config('ai.costs.prompt_token', 0)) +
                ($completionTokens * config('ai.costs.completion_token', 0));

        return [
            'success' => true,
            'message' => $choice['message']['content'] ?? '',
            'finish_reason' => $choice['finish_reason'] ?? null,
            'usage' => [
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens' => $totalTokens,
            ],
            'cost_usd' => round($cost, 6),
            'response_time_ms' => round($responseTime, 2),
            'model' => $data['model'] ?? $this->model,
        ];
    }

    /**
     * Maneja errores de la API
     */
    protected function handleError($response, float $responseTime, ?string $feature): array
    {
        $status = $response->status();
        $body = $response->json();

        $errorMessage = match ($status) {
            401 => 'API key inválida o expirada',
            402 => 'Créditos insuficientes en la cuenta de IA',
            429 => 'Demasiadas peticiones. Intenta en unos segundos',
            500, 502, 503 => 'El servicio de IA no está disponible temporalmente',
            default => $body['error']['message'] ?? 'Error desconocido en la API'
        };

        Log::error('AI API Error', [
            'status' => $status,
            'error' => $errorMessage,
            'body' => $body,
        ]);

        $this->logRequest($feature, [
            'usage' => ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0],
            'cost_usd' => 0,
            'response_time_ms' => $responseTime,
        ], 'error', $errorMessage);

        return [
            'success' => false,
            'error' => $errorMessage,
            'error_code' => $status,
            'response_time_ms' => round($responseTime, 2),
        ];
    }

    /**
     * Maneja excepciones
     */
    protected function handleException(Exception $e, float $responseTime, ?string $feature): array
    {
        Log::error('AI Service Exception', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        $this->logRequest($feature, [
            'usage' => ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0],
            'cost_usd' => 0,
            'response_time_ms' => $responseTime,
        ], 'exception', $e->getMessage());

        return [
            'success' => false,
            'error' => 'Error de conexión: ' . $e->getMessage(),
            'response_time_ms' => round($responseTime, 2),
        ];
    }

    /**
     * Construye el prompt de contexto de negocio
     */
    protected function buildContextPrompt(array $context): string
    {
        $parts = ["Contexto actual del negocio:"];

        if (isset($context['company'])) {
            $parts[] = "- Empresa: {$context['company']}";
        }

        if (isset($context['sales_today'])) {
            $parts[] = "- Ventas de hoy: \${$context['sales_today']}";
        }

        if (isset($context['low_stock_products'])) {
            $count = count($context['low_stock_products']);
            $parts[] = "- Productos con stock bajo: {$count}";
        }

        if (isset($context['pending_payments'])) {
            $parts[] = "- Pagos pendientes: \${$context['pending_payments']}";
        }

        if (isset($context['top_products'])) {
            $parts[] = "- Productos más vendidos: " . implode(', ', $context['top_products']);
        }

        return implode("\n", $parts);
    }

    /**
     * Registra la petición en el log
     */
    protected function logRequest(?string $feature, array $result, string $status, ?string $errorMessage = null): void
    {
        if (!$this->loggingEnabled) {
            return;
        }

        try {
            $user = Auth::user();
            
            AIRequestLog::create([
                'user_id' => $user?->id,
                'company_id' => $user?->company_id,
                'feature' => $feature ?? 'unknown',
                'prompt_tokens' => $result['usage']['prompt_tokens'] ?? 0,
                'completion_tokens' => $result['usage']['completion_tokens'] ?? 0,
                'total_tokens' => $result['usage']['total_tokens'] ?? 0,
                'cost_usd' => $result['cost_usd'] ?? 0,
                'response_time_ms' => $result['response_time_ms'] ?? 0,
                'status' => $status,
                'error_message' => $errorMessage,
            ]);
        } catch (Exception $e) {
            Log::warning('Failed to log AI request', ['error' => $e->getMessage()]);
        }
    }
}
