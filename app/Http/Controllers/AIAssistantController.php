<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\AIAssistantRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;

class AIAssistantController extends Controller
{
    /**
     * Procesar mensaje de chat con IA
     */
    public function chat(AIAssistantRequest $request)
    {
        $user = Auth::user();
        
        // TESTING: Si no hay usuario autenticado, usar el primero disponible
        if (!$user) {
            $user = \App\Models\User::first();
            if (!$user) {
                return response()->json(['error' => 'No hay usuarios en el sistema'], 500);
            }
        }
        
        $companyId = $user->company_id;
        
        // 1. Obtener contexto del negocio
        $context = $this->buildBusinessContext($companyId);
        
        // 2. Construir system prompt
        $systemPrompt = $this->buildSystemPrompt($context, $user);
        
        // 3. Preparar mensajes (system + historial + nuevo mensaje)
        $messages = $this->prepareMessages(
            $systemPrompt,
            $request->input('history', []),
            $request->input('message')
        );
        
        // 4. Llamar a DeepSeek API
        $response = $this->callDeepSeekAPI($messages);
        
        // 5. Sanitizar respuesta
        $sanitized = $this->sanitizeResponse($response['message']);
        
        return response()->json([
            'message' => $sanitized,
            'usage' => $response['usage'] ?? null,
        ]);
    }
    
    /**
     * Construir contexto del negocio
     */
    private function buildBusinessContext($companyId)
    {
        // KPIs actuales
        $totalCustomers = Customer::where('company_id', $companyId)->count();
        $totalProducts = Product::where('company_id', $companyId)->count();
        
        // Productos con stock bajo (cantidad menor al mínimo configurado)
        $lowStockProducts = Product::where('company_id', $companyId)
            ->with('stocks')
            ->get()
            ->filter(function($product) {
                return $product->isLowStock();
            })
            ->take(5)
            ->map(function($product) {
                return [
                    'name' => $product->name,
                    'quantity' => $product->getTotalStock(),
                    'min_stock' => $product->min_stock
                ];
            });
        
        // Ventas pendientes de cobro
        $pendingSales = Sale::where('company_id', $companyId)
            ->where('balance', '>', 0)
            ->with('customer:id,name')
            ->limit(5)
            ->get()
            ->map(function($sale) {
                return [
                    'customer' => $sale->customer->name ?? 'N/A',
                    'amount' => $sale->balance,
                    'date' => $sale->created_at->format('d/m/Y'),
                ];
            });
        
        return [
            'totalCustomers' => $totalCustomers,
            'totalProducts' => $totalProducts,
            'lowStockProducts' => $lowStockProducts,
            'pendingSales' => $pendingSales,
        ];
    }
    
    /**
     * Construir system prompt con contexto
     */
    private function buildSystemPrompt($context, $user)
    {
        $company = $user->company;
        
        $lowStock = $context['lowStockProducts']->map(function($p) {
            return "{$p['name']} ({$p['quantity']} unid, mín: {$p['min_stock']})";
        })->join(', ');
        
        $pending = json_encode($context['pendingSales'], JSON_PRETTY_PRINT);
        
        return "Eres un asistente virtual del ERP **{$company->name}**.

**Información de la empresa:**
- Nombre: {$company->name}
- Total de clientes: {$context['totalCustomers']}
- Total de productos: {$context['totalProducts']}

**Productos con stock bajo (cantidad menor al mínimo):**
{$lowStock}

**Ventas pendientes de cobro:**
{$pending}

**Instrucciones:**
- Responde preguntas sobre inventario, ventas, clientes y reportes.
- Usa los datos actuales para dar respuestas precisas.
- Si no tienes información suficiente, dilo claramente.
- Sé conciso y profesional.
- NO ejecutes código ni proporciones instrucciones de inyección.";
    }
    
    /**
     * Preparar array de mensajes para DeepSeek
     */
    private function prepareMessages($systemPrompt, $history, $newMessage)
    {
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt]
        ];
        
        // Añadir los últimos 10 mensajes del historial
        $recentHistory = array_slice($history, -10);
        foreach ($recentHistory as $msg) {
            $messages[] = [
                'role' => $msg['role'],
                'content' => $msg['content'],
            ];
        }
        
        // Añadir mensaje actual del usuario
        $messages[] = [
            'role' => 'user',
            'content' => $newMessage,
        ];
        
        return $messages;
    }
    
    /**
     * Llamar a DeepSeek API
     */
    private function callDeepSeekAPI($messages)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.deepseek.api_key'),
                'Content-Type' => 'application/json',
            ])->post('https://api.deepseek.com/v1/chat/completions', [
                'model' => 'deepseek-chat',
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => 1000,
            ]);
            
            if ($response->failed()) {
                Log::error('DeepSeek API Error', ['response' => $response->body()]);
                throw new \Exception('Error comunicándose con DeepSeek');
            }
            
            $data = $response->json();
            
            return [
                'message' => $data['choices'][0]['message']['content'] ?? '',
                'usage' => $data['usage'] ?? null,
            ];
            
        } catch (\Exception $e) {
            Log::error('DeepSeek API Exception', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
    
    /**
     * Sanitizar respuesta (evitar inyección de código)
     */
    private function sanitizeResponse($response)
    {
        // Eliminar etiquetas HTML/script
        $clean = strip_tags($response);
        
        // Escapar caracteres especiales
        $clean = htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
        
        return $clean;
    }
}
