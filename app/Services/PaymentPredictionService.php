<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaymentPredictionService
{
    /**
     * Analiza el historial de pagos de un cliente y genera un score de riesgo.
     *
     * @param int $customerId
     * @return array ['score_riesgo' => int, 'categoria' => string, 'recomendacion' => string]
     */
    public function analyzeCustomer(int $customerId): array
    {
        $customer = Customer::with(['sales' => function ($query) {
            $query->with('payments')
                  ->where('created_at', '>=', Carbon::now()->subMonths(12))
                  ->orderBy('created_at', 'desc');
        }])->findOrFail($customerId);

        $sales = $customer->sales;

        if ($sales->isEmpty()) {
            return [
                'score_riesgo'  => 0,
                'categoria'     => 'sin_historial',
                'recomendacion' => 'El cliente no tiene ventas en los últimos 12 meses.',
            ];
        }

        // --- Calcular métricas ---
        $totalSales       = $sales->count();
        $paidSales        = $sales->where('payment_status', 'paid')->count();
        $overdueSales     = $sales->where('payment_status', 'overdue')->count();
        $pendingSales     = $sales->where('payment_status', 'pending')->count();
        $totalMonto       = $sales->sum('total');
        $balancePendiente = $sales->sum('balance');

        $porcentajePagados   = $totalSales > 0 ? ($paidSales / $totalSales) * 100 : 0;
        $porcentajeAtrasados = $totalSales > 0 ? ($overdueSales / $totalSales) * 100 : 0;

        // Calcular días promedio de pago (vs fecha vencimiento)
        $diasPago = [];
        foreach ($sales as $sale) {
            foreach ($sale->payments as $payment) {
                if ($sale->due_date) {
                    $dias = Carbon::parse($sale->due_date)
                        ->diffInDays(Carbon::parse($payment->payment_date), false);
                    $diasPago[] = $dias; // Negativo = pagó antes, Positivo = pagó tarde
                }
            }
        }
        $diasPromedioPago = count($diasPago) > 0
            ? round(array_sum($diasPago) / count($diasPago), 1)
            : 0;

        // --- Enviar a DeepSeek para scoring ---
        $prompt = $this->buildAnalysisPrompt([
            'nombre'               => $customer->name,
            'total_ventas'         => $totalSales,
            'ventas_pagadas'       => $paidSales,
            'ventas_vencidas'      => $overdueSales,
            'ventas_pendientes'    => $pendingSales,
            'porcentaje_pagados'   => round($porcentajePagados, 1),
            'porcentaje_atrasados' => round($porcentajeAtrasados, 1),
            'dias_promedio_pago'   => $diasPromedioPago,
            'monto_total'          => $totalMonto,
            'balance_pendiente'    => $balancePendiente,
            'limite_credito'       => $customer->credit_limit,
        ]);

        $resultado = $this->callDeepSeekForScore($prompt);

        // --- Guardar score en BD ---
        $customer->update([
            'payment_risk_score'    => $resultado['score_riesgo'],
            'payment_risk_category' => $resultado['categoria'],
            'risk_analyzed_at'      => Carbon::now(),
        ]);

        return $resultado;
    }

    /**
     * Lista las facturas pendientes con el score de riesgo de cada cliente.
     *
     * @param int $companyId
     * @return \Illuminate\Support\Collection
     */
    public function getPendingInvoicesRisk(int $companyId)
    {
        $categoryOrder = [
            'critico' => 1,
            'alto'    => 2,
            'medio'   => 3,
            'bajo'    => 4,
        ];

        return \App\Models\Sale::where('sales.company_id', $companyId)
            ->where('sales.balance', '>', 0)
            ->whereIn('sales.payment_status', ['pending', 'partial', 'overdue'])
            ->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->select('sales.*', 'customers.name as customer_name',
                     'customers.payment_risk_score', 'customers.payment_risk_category')
            ->get()
            ->sortBy(function ($sale) use ($categoryOrder) {
                return $categoryOrder[$sale->payment_risk_category] ?? 5;
            })
            ->values()
            ->map(function ($sale) {
                return [
                    'sale_id'        => $sale->id,
                    'sale_number'    => $sale->formatted_sale_number,
                    'customer_name'  => $sale->customer_name,
                    'balance'        => $sale->balance,
                    'due_date'       => $sale->due_date
                        ? \Carbon\Carbon::parse($sale->due_date)->format('d/m/Y')
                        : null,
                    'payment_status' => $sale->payment_status,
                    'risk_score'     => $sale->payment_risk_score,
                    'risk_category'  => $sale->payment_risk_category,
                ];
            });
    }

    /**
     * Construye el prompt para que DeepSeek calcule el score.
     */
    private function buildAnalysisPrompt(array $data): string
    {
        return "Analiza el siguiente historial de pagos de un cliente y devuelve un score de riesgo.

CLIENTE: {$data['nombre']}
HISTORIAL (últimos 12 meses):
- Total ventas: {$data['total_ventas']}
- Ventas pagadas: {$data['ventas_pagadas']} ({$data['porcentaje_pagados']}%)
- Ventas vencidas: {$data['ventas_vencidas']} ({$data['porcentaje_atrasados']}%)
- Ventas pendientes: {$data['ventas_pendientes']}
- Días promedio de pago (vs fecha vencimiento): {$data['dias_promedio_pago']} días
- Monto total facturado: {$data['monto_total']}
- Balance pendiente actual: {$data['balance_pendiente']}
- Límite de crédito: {$data['limite_credito']}

Devuelve SOLO un JSON sin texto adicional con este formato exacto:
{
  \"score_riesgo\": <número entre 1 y 100, donde 100 es máximo riesgo>,
  \"categoria\": <\"bajo\" | \"medio\" | \"alto\" | \"critico\">,
  \"recomendacion\": <string conciso de máximo 150 caracteres>
}

Criterios:
- bajo (1-25): Paga puntualmente, sin atrasos significativos
- medio (26-50): Algún atraso ocasional, pagos mayormente al día
- alto (51-75): Atrasos frecuentes, balance pendiente considerable
- critico (76-100): Múltiples vencidos, no paga o paga muy tarde";
    }

    /**
     * Llama a DeepSeek API y parsea el JSON de respuesta.
     */
    private function callDeepSeekForScore(string $prompt): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.deepseek.api_key'),
                'Content-Type'  => 'application/json',
            ])->post('https://api.deepseek.com/v1/chat/completions', [
                'model'    => 'deepseek-chat',
                'messages' => [
                    [
                        'role'    => 'system',
                        'content' => 'Eres un analista de riesgo crediticio. Responde SOLO con JSON válido, sin bloques de código ni texto adicional.',
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
                'temperature' => 0.2,
                'max_tokens'  => 300,
            ]);

            if ($response->failed()) {
                Log::error('DeepSeek PaymentRisk Error', ['body' => $response->body()]);
                throw new \Exception('Error llamando a DeepSeek para scoring');
            }

            $content = $response->json()['choices'][0]['message']['content'] ?? '{}';

            // Limpiar posibles bloques de código markdown
            $content = preg_replace('/```json\s*|\s*```/', '', trim($content));

            $result = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE || !isset($result['score_riesgo'])) {
                throw new \Exception('Respuesta de DeepSeek no es JSON válido: ' . $content);
            }

            return [
                'score_riesgo'  => (int) $result['score_riesgo'],
                'categoria'     => $result['categoria'] ?? 'medio',
                'recomendacion' => $result['recomendacion'] ?? '',
            ];

        } catch (\Exception $e) {
            Log::error('PaymentPredictionService Exception', ['error' => $e->getMessage()]);

            // Fallback: score por defecto si DeepSeek falla
            return [
                'score_riesgo'  => 50,
                'categoria'     => 'medio',
                'recomendacion' => 'No se pudo analizar con IA. Score calculado por defecto.',
            ];
        }
    }
}
