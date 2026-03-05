<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SaleItem;
use App\Models\StockAlertLog;
use App\Notifications\PredictedStockAlertNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Servicio de Predicción de Stock con IA.
 * Analiza patrones de venta de los últimos 90 días usando DeepSeek
 * para predecir riesgo de quiebre de stock y sugerir compras.
 */
class StockPredictionService
{
    protected $apiKey;
    protected $baseUrl;
    const ALERT_THRESHOLD_DAYS = 7; // Alertar si hay riesgo en menos de 7 días
    const DUPLICATE_CHECK_HOURS = 48; // No repetir alerta en menos de 48 horas

    public function __construct()
    {
        $this->apiKey = config('services.deepseek.key');
        $this->baseUrl = config('services.deepseek.url');
    }

    /**
     * Analiza un producto específico y predice riesgo de quiebre de stock.
     */
    public function analyzeProduct($productId)
    {
        try {
            $startDate = Carbon::now()->subDays(90);
            $product = Product::with('stocks')->findOrFail($productId);
            
            $sales = SaleItem::where('product_id', $productId)
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->where('sales.sale_date', '>=', $startDate)
                ->where('sales.status', 'confirmed')
                ->selectRaw('DATE(sales.sale_date) as sale_date, SUM(sale_items.quantity) as daily_qty')
                ->groupBy('sale_date')
                ->get();

            if ($sales->isEmpty()) {
                Log::info("Producto {$product->name} sin ventas en 90 días");
                return null;
            }

            $currentStock = $product->total_stock;
            $maxStock = $product->max_stock;
            $minStock = $product->min_stock;
            $salesData = $sales->map(fn($s) => "{$s->sale_date}:{$s->daily_qty}")->join(", ");
            $prompt = "Actúa como experto en logística y análisis predictivo de inventarios.\n\n" .
                "Analiza estos datos de ventas de los últimos 90 días para el producto '{$product->name}':\n" .
                "- Stock actual: {$currentStock} unidades\n" .
                "- Stock mínimo: {$minStock} unidades\n" .
                "- Stock máximo: {$maxStock} unidades\n" .
                "- SKU: {$product->sku}\n" .
                "- Historial de ventas (fecha:cantidad): {$salesData}\n\n" .
                "INSTRUCCIONES CRÍTICAS para la cantidad sugerida:\n" .
                "1. Calcula el ritmo promedio de venta diario (total vendido / días con venta).\n" .
                "2. Estima DÍAS HASTA AGOTAMIENTO = stock_actual / ritmo_diario.\n" .
                "3. CANTIDAD SUGERIDA SEGÚN RIESGO - Aplica EXACTAMENTE estas reglas:\n" .
                "   - SI DÍAS > 7: cantidad_sugerida = 0 (NO comprar, hay suficiente stock)\n" .
                "   - SI DÍAS <= 7: cantidad_sugerida = max_stock - stock_actual (URGENTE: llenar al máximo)\n" .
                "4. Redondea la cantidad sugerida al múltiplo de 5 más cercano (nunca negativo).\n\n" .
                "NOTA: Si la cantidad calculada es negativa, usa 0.\n\n" .
                "Responde ÚNICAMENTE en formato JSON válido, sin explicaciones adicionales:\n" .
                "{\n" .
                '  "dias_hasta_agotamiento": <número entero>,\n' .
                '  "cantidad_sugerida": <número entero, nunca negativo>,\n' .
                '  "confianza": <número entre 0 y 1>,\n' .
                '  "notas": "<breve análisis del riesgo>"\n' .
                "}";

            $response = Http::timeout(30)
                ->withToken($this->apiKey)
                ->withoutVerifying()
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => 'deepseek-chat',
                    'messages' => [
                        ['role' => 'system', 'content' => 'Eres un asistente analítico especializado en inventarios. Respondes ÚNICAMENTE en JSON válido.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.3,
                ]);

            if (!$response->successful()) {
                Log::error("Error en API DeepSeek para producto {$productId}: " . $response->body());
                return null;
            }

            $content = $response->json('choices.0.message.content');
            $prediction = json_decode($content, true);
            
            if (!$prediction || !isset($prediction['dias_hasta_agotamiento'])) {
                Log::warning("Respuesta inválida de IA para producto {$productId}: {$content}");
                return null;
            }

            $prediction['product_id'] = $productId;
            $prediction['product_name'] = $product->name;

            $prediction = $this->normalizePrediction($prediction, $product);
            
            return $prediction;
        } catch (\Exception $e) {
            Log::error("Excepción en analyzeProduct para {$productId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Normaliza datos de predicción para evitar valores operativamente inválidos.
     * - días hasta agotamiento: mínimo 0
     * - cantidad sugerida: mínimo 0
     * - confianza: acotada entre 0 y 1
     */
    private function normalizePrediction(array $prediction, Product $product): array
    {
        $prediction['dias_hasta_agotamiento'] = max(0, (int) ($prediction['dias_hasta_agotamiento'] ?? 0));
        $prediction['cantidad_sugerida'] = max(0, (int) ($prediction['cantidad_sugerida'] ?? 0));

        $confidence = (float) ($prediction['confianza'] ?? 0.5);
        $prediction['confianza'] = max(0, min(1, $confidence));

        if ($prediction['dias_hasta_agotamiento'] === 0 && empty($prediction['notas'])) {
            $prediction['notas'] = "Producto '{$product->name}' en quiebre o con agotamiento inmediato.";
        }

        return $prediction;
    }

    /**
     * Analiza todos los productos que requieren seguimiento de stock.
     */
    public function analyzeAllProducts($companyId = null)
    {
        $query = Product::where('track_stock', true);
        
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $products = $query->get();
        $results = [];
        $alertsSent = 0;

        foreach ($products as $product) {
            $cacheKey = "ai_stock_analysis_{$product->id}";
            $cachedAnalysis = Cache::get($cacheKey);

            $analysis = null;
            
            if ($cachedAnalysis) {
                $analysis = is_string($cachedAnalysis) ? json_decode($cachedAnalysis, true) : $cachedAnalysis;
                Log::info("Análisis de IA en caché para producto: {$product->name}");
            } else {
                $analysis = $this->analyzeProduct($product->id);
                
                if ($analysis) {
                    Cache::put($cacheKey, json_encode($analysis), 86400);
                }
            }

            if (!$analysis) {
                continue;
            }

            $results[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'analysis' => $analysis
            ];

            if ($analysis['dias_hasta_agotamiento'] < self::ALERT_THRESHOLD_DAYS) {
                $lastAlert = StockAlertLog::lastAlertForProduct($product->id, $companyId);
                
                if (!$lastAlert || !$lastAlert->isRecent(self::DUPLICATE_CHECK_HOURS)) {
                    $this->sendStockAlertNotification(
                        $product,
                        $analysis['dias_hasta_agotamiento'],
                        $analysis['cantidad_sugerida'],
                        $analysis['confianza'] ?? 0.5,
                        $companyId
                    );

                    StockAlertLog::logAlert(
                        $product->id,
                        $analysis['dias_hasta_agotamiento'],
                        $analysis['cantidad_sugerida'],
                        $analysis['confianza'] ?? 0.5,
                        $companyId,
                        $analysis['notas'] ?? null
                    );

                    $alertsSent++;
                    Log::info("Alerta de stock enviada para producto: {$product->name}");
                } else {
                    Log::info("Alerta de stock ya fue enviada recientemente para: {$product->name}");
                }
            }
        }

        Log::info("Análisis completado. {$alertsSent} alertas enviadas de " . count($results) . " productos evaluados.");

        return [
            'products_analyzed' => count($results),
            'alerts_sent' => $alertsSent,
            'results' => $results
        ];
    }

    private function sendStockAlertNotification(
        $product, 
        $daysUntilStockOut, 
        $suggestedQuantity, 
        $confidence,
        $companyId = null
    ) {
        try {
            $users = \App\Models\User::query()
                ->when($companyId, function($q) use ($companyId) {
                    return $q->where('company_id', $companyId);
                })
                ->where(function($q) use ($companyId) {
                    $q->role(['Super Admin', 'Gerente'])
                      ->orWhereHas('permissions', function($q) {
                          $q->where('name', 'purchases.create');
                      });
                })
                ->get();

            if ($users->isNotEmpty()) {
                Notification::send(
                    $users,
                    new PredictedStockAlertNotification(
                        $product,
                        $daysUntilStockOut,
                        $suggestedQuantity,
                        $confidence
                    )
                );
            }
        } catch (\Exception $e) {
            Log::error("Error enviando notificación de alerta para producto {$product->id}: " . $e->getMessage());
        }
    }
}