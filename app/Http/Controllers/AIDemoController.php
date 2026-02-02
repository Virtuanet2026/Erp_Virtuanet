<?php

namespace App\Http\Controllers;

use App\Services\AIService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Controlador para la demo de IA
 * 
 * Este controlador maneja la vista de demo y el endpoint de chat
 * para pruebas independientes del ERP.
 */
class AIDemoController extends Controller
{
    protected AIService $aiService;

    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Muestra la página de demo del chat
     */
    public function index()
    {
        return view('ai-demo.chat');
    }

    /**
     * Procesa un mensaje del chat
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'history' => 'array|max:20',
        ]);

        $messages = [];
        
        // Agregar historial si existe
        if ($request->has('history')) {
            foreach ($request->history as $msg) {
                if (isset($msg['role'], $msg['content'])) {
                    $messages[] = [
                        'role' => $msg['role'],
                        'content' => $msg['content'],
                    ];
                }
            }
        }

        // Agregar el nuevo mensaje
        $messages[] = [
            'role' => 'user',
            'content' => $request->message,
        ];

        $response = $this->aiService->chat($messages, [], 'demo_chat');

        if ($response['success']) {
            return response()->json([
                'success' => true,
                'message' => $response['message'],
                'usage' => $response['usage'],
                'response_time_ms' => $response['response_time_ms'],
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => $response['error'] ?? 'Error desconocido',
        ], 500);
    }

    /**
     * Verifica el estado de la conexión con la API
     */
    public function healthCheck(): JsonResponse
    {
        $result = $this->aiService->healthCheck();
        
        return response()->json($result, $result['status'] === 'healthy' ? 200 : 503);
    }
}
