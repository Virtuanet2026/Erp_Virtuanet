<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Services\StockPredictionService;
use Illuminate\Support\Facades\Cache;

class AnalyzeStock extends Command
{
    // Signature: permite usar --product=ID para pruebas rápidas
    protected $signature = 'ai:analyze-stock {--product= : ID del producto a probar}';
    protected $description = 'Analiza patrones de venta con DeepSeek para predecir stock';

    public function handle(StockPredictionService $service)
    {
        $productId = $this->option('product');
        
        // Si pasas un ID, solo analiza ese. Si no, analiza todos con track_stock.
        $query = Product::where('track_stock', true);
        if ($productId) $query->where('id', $productId);
        
        $products = $query->get();

        $this->info("Iniciando análisis de IA para " . $products->count() . " productos...");

        foreach ($products as $product) {
            $this->comment("Analizando: {$product->name}...");

            // Cumplimos la HU: Cachear por 24 horas (86400 seg)
            $result = Cache::remember("ai_stock_analysis_{$product->id}", 86400, function() use ($service, $product) {
                return $service->analyzeProduct($product->id);
            });

            $this->line("Resultado IA: " . $result);
        }

        $this->info("¡Análisis completado!");
    }
}