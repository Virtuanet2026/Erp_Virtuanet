<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Models\Company;
use App\Services\StockPredictionService;
use Illuminate\Support\Facades\Cache;

/**
 * Comando para analizar stock con IA y enviar notificaciones de riesgo.
 * 
 * Uso:
 *  - Todos los productos: php artisan ai:analyze-stock
 *  - Producto específico: php artisan ai:analyze-stock --product=5
 *  - Empresa específica: php artisan ai:analyze-stock --company=1
 */
class AnalyzeStock extends Command
{
    protected $signature = 'ai:analyze-stock {--product= : ID del producto a analizar (opcional)} {--company= : ID de la empresa (opcional)}';
    protected $description = 'Analiza patrones de venta con IA (DeepSeek) para predecir quiebre de stock y enviar alertas';

    public function handle(StockPredictionService $service)
    {
        $this->info('🤖 Iniciando análisis de stock con IA...');
        $this->line('');

        $productId = $this->option('product');
        $companyId = $this->option('company');

        // Modo individual: solo un producto
        if ($productId) {
            $this->analyzeIndividualProduct($service, $productId);
        } 
        // Modo masivo: todos los productos de la empresa (o todas)
        else {
            $this->analyzeAllProducts($service, $companyId);
        }

        $this->line('');
        $this->info('✅ Análisis completado exitosamente');
    }

    private function analyzeIndividualProduct(StockPredictionService $service, $productId)
    {
        $product = Product::find($productId);
        
        if (!$product) {
            $this->error("❌ Producto con ID {$productId} no encontrado");
            return;
        }

        if (!$product->track_stock) {
            $this->warn("⚠️  El producto '{$product->name}' no tiene seguimiento de stock habilitado");
            return;
        }

        $this->comment("📦 Analizando producto: {$product->name} (SKU: {$product->sku})...");

        $analysis = $service->analyzeProduct($product->id);

        if (!$analysis) {
            $this->error("❌ No se pudo analizar el producto (datos insuficientes o error en IA)");
            return;
        }

        $this->displayAnalysisResults($analysis);

        if ($analysis['dias_hasta_agotamiento'] < 7) {
            $this->warn("⚠️  COMPRA RECOMENDADA: {$analysis['cantidad_sugerida']} unidades");
            $this->line("   Confianza del análisis: {$analysis['confianza']}%");
        }
    }

    private function analyzeAllProducts(StockPredictionService $service, $companyId = null)
    {
        $results = $service->analyzeAllProducts($companyId);

        $this->line('');
        $this->info("📊 RESUMEN DEL ANÁLISIS");
        $this->line(str_repeat('─', 60));
        $this->line("Productos analizados: {$results['products_analyzed']}");
        $this->line("Alertas enviadas: {$results['alerts_sent']}");
        $this->line(str_repeat('─', 60));

        if ($results['products_analyzed'] === 0) {
            $this->warn("⚠️  No hay productos con seguimiento de stock habilitado");
            return;
        }

        $this->line('');
        $this->table(
            ['Producto', 'SKU', 'Stock Actual', 'Días Riesgo', 'Comprar', 'Alerta'],
            collect($results['results'])->map(function($item) {
                $analysis = $item['analysis'];
                $daysAtRisk = max(0, $analysis['dias_hasta_agotamiento']);
                $needsAlert = $daysAtRisk < 7 ? '🔴 SÍ' : '✅ No';
                $product = Product::find($item['product_id']);
                $currentStock = max(0, $product->total_stock);
                
                return [
                    $item['product_name'],
                    $item['analysis']['product_id'] ? Product::find($item['analysis']['product_id'])->sku : '?',
                    $currentStock . ' un',
                    $daysAtRisk . ' días',
                    $analysis['cantidad_sugerida'] . ' un',
                    $needsAlert
                ];
            })->toArray()
        );
    }

    private function displayAnalysisResults($analysis)
    {
        $this->line('');
        $this->line('📈 RESULTADOS DEL ANÁLISIS');
        $this->line(str_repeat('─', 50));
        $this->line("Días hasta agotamiento: <fg=yellow>{$analysis['dias_hasta_agotamiento']} días</>");
        $this->line("Cantidad sugerida a comprar: <fg=cyan>{$analysis['cantidad_sugerida']} unidades</>");
        $this->line("Nivel de confianza: <fg=green>" . round($analysis['confianza'] * 100) . "%</>");
        
        if (isset($analysis['notas'])) {
            $this->line("Notas: {$analysis['notas']}");
        }
        
        $this->line(str_repeat('─', 50));
    }
}