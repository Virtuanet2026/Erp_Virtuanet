<?php

namespace App\Services;

use App\Models\Sale;
use Carbon\CarbonInterface;

class CashClosureService
{
    /**
     * Calcula el cierre desde las ventas confirmadas del cajero y devuelve
     * tanto los totales como una fotografía detallada e inmutable.
     */
    public function summarize(int $companyId, int $userId, CarbonInterface $date, float $commissionRate): array
    {
        $sales = Sale::query()
            ->with([
                'customer:id,name',
                'items:id,sale_id,product_name,product_sku,quantity,unit_price,total',
                'payments:id,sale_id,payment_method,amount,reference',
            ])
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->where('status', 'confirmed')
            ->whereDate('sale_date', $date->toDateString())
            ->orderBy('created_at')
            ->get();

        $paymentBreakdown = [
            'efectivo' => 0,
            'tarjeta' => 0,
            'transferencia' => 0,
            'cheque' => 0,
            'otro' => 0,
        ];

        foreach ($sales->flatMap->payments as $payment) {
            $method = array_key_exists($payment->payment_method, $paymentBreakdown)
                ? $payment->payment_method
                : 'otro';
            $paymentBreakdown[$method] += (float) $payment->amount;
        }

        $collectedAmount = (float) $sales->sum('paid_amount');
        $registeredPayments = array_sum($paymentBreakdown);

        if ($collectedAmount > $registeredPayments) {
            $paymentBreakdown['otro'] += $collectedAmount - $registeredPayments;
        }

        $snapshot = $sales->map(function (Sale $sale): array {
            return [
                'id' => $sale->id,
                'sale_number' => $sale->sale_number,
                'created_at' => $sale->created_at?->toISOString(),
                'customer' => $sale->customer?->name ?? 'Cliente general',
                'document_type' => $sale->document_type,
                'payment_status' => $sale->payment_status,
                'subtotal' => (float) $sale->subtotal,
                'discount_amount' => (float) $sale->discount_amount,
                'tax_amount' => (float) $sale->tax_amount,
                'total' => (float) $sale->total,
                'paid_amount' => (float) $sale->paid_amount,
                'balance' => (float) $sale->balance,
                'payments' => $sale->payments->map(fn ($payment): array => [
                    'method' => $payment->payment_method,
                    'amount' => (float) $payment->amount,
                    'reference' => $payment->reference,
                ])->values()->all(),
                'items' => $sale->items->map(fn ($item): array => [
                    'name' => $item->product_name,
                    'sku' => $item->product_sku,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'total' => (float) $item->total,
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'sales_count' => $sales->count(),
            'subtotal' => (float) $sales->sum('subtotal'),
            'discount_amount' => (float) $sales->sum('discount_amount'),
            'tax_amount' => (float) $sales->sum('tax_amount'),
            'total_sales' => (float) $sales->sum('total'),
            'collected_amount' => $collectedAmount,
            'pending_amount' => (float) $sales->sum('balance'),
            'payment_breakdown' => $paymentBreakdown,
            'expected_cash' => $paymentBreakdown['efectivo'],
            'commission_rate' => $commissionRate,
            'commission_amount' => round($collectedAmount * $commissionRate / 100, 2),
            'sales_snapshot' => $snapshot,
        ];
    }
}
