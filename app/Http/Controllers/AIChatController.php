<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use Carbon\Carbon;

class AIChatController extends Controller
{
    public function sendMessage(Request $request)
    {
        $userMessage = $request->input('message');
        $context = $this->getBusinessContext();

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('DEEPSEEK_API_KEY'),
                'Content-Type' => 'application/json',
            ])
            ->withoutVerifying()
            ->post('https://api.deepseek.com/v1/chat/completions', [
                'model' => 'deepseek-chat',
                'messages' => [
                    [
                        'role' => 'system', 
                        'content' => "Eres el asistente experto del ERP. Tienes acceso a estos datos actuales: " . json_encode($context) . ". 
                                  Responde de forma breve, profesional y basada exclusivamente en estos datos."
                    ],
                    ['role' => 'user', 'content' => $userMessage],
                ],
                'temperature' => 0.3,
            ]);

            if ($response->successful()) {
                return response()->json([
                    'reply' => $response->json()['choices'][0]['message']['content']
                ]);
            }

            return response()->json([
                'reply' => 'Error de la API: ' . ($response->json()['error']['message'] ?? 'Error desconocido')
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json(['reply' => 'Error real: ' . $e->getMessage()], 500);
        }
    }

    private function getBusinessContext()
    {
        return [
            'ventas_hoy' => Sale::whereDate('created_at', Carbon::today())->sum('total'),
            'productos_stock_bajo' => Product::whereColumn('total_stock', '<=', 'min_stock')
                                            ->limit(10)
                                            ->get(['name', 'total_stock', 'min_stock']),
            'mejor_cliente_mes' => Customer::withCount(['sales' => function($q) {
                                                $q->whereMonth('created_at', Carbon::now()->month);
                                            }])->orderBy('sales_count', 'desc')->first()?->name,
        
            'fecha_actual' => Carbon::now()->toDateTimeString(),
            'total_clientes' => Customer::count(),
            'ventas_mes_actual' => Sale::whereMonth('created_at', Carbon::now()->month)->sum('total'),
        ];
    }
}