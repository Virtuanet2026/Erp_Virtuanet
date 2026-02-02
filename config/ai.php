<?php

/**
 * Configuración del servicio de Inteligencia Artificial
 * 
 * Este archivo centraliza toda la configuración relacionada con
 * la integración de IA en el ERP VirtuaNet.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Proveedor de IA
    |--------------------------------------------------------------------------
    |
    | El proveedor de IA a utilizar. Actualmente soportado: 'deepseek'
    | Esto permite cambiar de proveedor en el futuro sin modificar código.
    |
    */
    'provider' => env('AI_PROVIDER', 'deepseek'),

    /*
    |--------------------------------------------------------------------------
    | Configuración de API
    |--------------------------------------------------------------------------
    */
    'api_key' => env('AI_API_KEY'),
    'api_url' => env('AI_API_URL', 'https://api.deepseek.com/v1'),

    /*
    |--------------------------------------------------------------------------
    | Modelo y Parámetros
    |--------------------------------------------------------------------------
    */
    'model' => env('AI_MODEL', 'deepseek-chat'),
    'max_tokens' => env('AI_MAX_TOKENS', 2000),
    'temperature' => env('AI_TEMPERATURE', 0.7),

    /*
    |--------------------------------------------------------------------------
    | Timeouts
    |--------------------------------------------------------------------------
    */
    'timeout' => env('AI_TIMEOUT', 30),
    'connect_timeout' => env('AI_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Límites de uso para proteger contra abusos y controlar costos.
    |
    */
    'rate_limits' => [
        'per_minute' => env('AI_RATE_LIMIT_PER_MINUTE', 20),
        'per_day' => env('AI_RATE_LIMIT_PER_DAY', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    */
    'logging' => [
        'enabled' => env('AI_LOGGING_ENABLED', true),
        'channel' => env('AI_LOG_CHANNEL', 'daily'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Costos por Token (para tracking)
    |--------------------------------------------------------------------------
    |
    | Precios aproximados para calcular costos de uso.
    | Actualizar según pricing del proveedor.
    |
    */
    'costs' => [
        'prompt_token' => 0.00014 / 1000,      // $0.14 por 1M tokens
        'completion_token' => 0.00028 / 1000,  // $0.28 por 1M tokens
    ],

    /*
    |--------------------------------------------------------------------------
    | System Prompt Base
    |--------------------------------------------------------------------------
    |
    | Instrucciones base que se incluyen en cada conversación.
    |
    */
    'system_prompt' => 'Eres un asistente de IA especializado en ERP y gestión empresarial para VirtuaNet. 
Ayudas a los usuarios con consultas sobre inventario, ventas, clientes, proveedores y reportes.
Responde siempre en español de manera clara y concisa.
Si no tienes información suficiente, indica qué datos necesitas.
Nunca inventes datos - si no sabes algo, dilo claramente.',
];
