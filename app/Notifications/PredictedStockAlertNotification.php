<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notificación de Alerta de Stock Predicho por IA.
 * Se dispara cuando el análisis predice riesgo de quiebre de stock
 * en menos de 7 días, mediante análisis de patrones de venta con DeepSeek.
 */
class PredictedStockAlertNotification extends Notification
{
    use Queueable;
    
    protected $product;
    protected $daysUntilStockOut;
    protected $suggestedQuantity;
    protected $confidence;

    public function __construct($product, int $daysUntilStockOut, int $suggestedQuantity, float $confidence = 0.5)
    {
        $this->product = $product;
        $this->daysUntilStockOut = $daysUntilStockOut;
        $this->suggestedQuantity = $suggestedQuantity;
        $this->confidence = $confidence;
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        $daysUntilStockOut = max(0, (int) $this->daysUntilStockOut);
        $suggestedQuantity = max(0, (int) $this->suggestedQuantity);

        // Determinar urgencia basada en días disponibles
        if ($daysUntilStockOut <= 3) {
            $urgency = 'danger';
            $urgencyLabel = '🔴 CRÍTICO';
            $icon = 'pi pi-exclamation-circle';
        } elseif ($daysUntilStockOut <= 5) {
            $urgency = 'warning';
            $urgencyLabel = '🟠 URGENTE';
            $icon = 'pi pi-exclamation-triangle';
        } else {
            $urgency = 'info';
            $urgencyLabel = '🟡 ATENCIÓN';
            $icon = 'pi pi-info-circle';
        }

        $riskText = $daysUntilStockOut === 0
            ? 'ya se encuentra agotado o en quiebre inmediato'
            : "corre riesgo de quiebre en {$daysUntilStockOut} días";

        return [
            'type' => 'predicted_stock_alert',
            'title' => "Alerta de Stock Predicho - {$urgencyLabel}",
            'message' => "El producto '{$this->product->name}' {$riskText}.",
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'product_sku' => $this->product->sku,
            'current_stock' => max(0, $this->product->total_stock ?? 0),
            'days_until_stockout' => max(0, $daysUntilStockOut),
            'suggested_quantity' => $suggestedQuantity,
            'confidence_level' => round($this->confidence * 100) . '%',
            'action_url' => route('purchase-orders.create', ['product_id' => $this->product->id, 'quantity' => $suggestedQuantity]),
            'icon' => $icon,
            'color' => $urgency,
            'severity' => $urgencyLabel,
            'readable_message' => "Se recomienda generar orden de compra de {$suggestedQuantity} unidades inmediatamente.",
        ];
    }
}
