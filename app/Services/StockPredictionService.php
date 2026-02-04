<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SaleItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
class StockPredictionService
{
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.deepseek.key');
        $this->baseUrl = config('services.deepseek.url');
    }

    public function analyzeProduct($productId)
    {
        // 1. Obtener datos de los últimos 90 días
        $startDate = Carbon::now()->subDays(90);
        $product = Product::with('stocks')->findOrFail($productId);
        
        $sales = SaleItem::where('product_id', $productId)
            ->whereHas('sale', function($q) use ($startDate) {
                $q->where('sale_date', '>=', $startDate)->where('status', 'confirmed');
            })
            ->selectRaw('sale_date, SUM(quantity) as daily_qty')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->groupBy('sale_date')
            ->get();

        $currentStock = $product->total_stock;
        
        // 2. Prompt para DeepSeek
        $prompt = "Actúa como experto en logística. Analiza estos datos de ventas de los últimos 90 días para el producto '{$product->name}':
        - Stock actual: {$currentStock}
        - Historial de ventas (fecha:cantidad): {$sales->pluck('daily_qty', 'sale_date')}
        
        Calcula: 
        1. Días estimados hasta agotamiento.
        2. Cantidad sugerida de compra.
        3. Nivel de confianza (0-1).
        
        Responde estrictamente en formato JSON: 
        {\"dias_hasta_agotamiento\": int, \"cantidad_sugerida\": int, \"confianza\": float}";

        // 3. Llamada a la IA
        $response = Http::withToken($this->apiKey)
            ->withoutVerifying()
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => 'deepseek-chat',
                'messages' => [
                    ['role' => 'system', 'content' => 'Eres un asistente analítico de inventarios.'],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'response_format' => ['type' => 'json_object']
            ]);

        return $response->json('choices.0.message.content');
    }
    
    public function analyzeAllProducts($companyId)
    {
        $products = \App\Models\Product::where('track_stock', true)->get();

        $results = [];
        foreach ($products as $product) {
            // Buscamos la caché
            $cachedAnalysis = cache::get("ai_stock_analysis_{$product->id}");

            if ($cachedAnalysis) {
                // Logueamos en el log de Laravel para ver si encuentra algo (storage/logs/laravel.log)
                info("Encontrada caché para producto: " . $product->name);

                $results[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'analysis' => is_string($cachedAnalysis) ? json_decode($cachedAnalysis, true) : $cachedAnalysis
                ];
            }
        }

        return $results;
    }
}