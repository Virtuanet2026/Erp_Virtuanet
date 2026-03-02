<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PredictedStockAlertNotification extends Notification
{
    use Queueable;
    
    protected $product;
    protected $predictedStock;
    protected $daysUntilStockOut;

    /**
     * Create a new notification instance.
     * 
     * @param $product Producto a monitorear
     * @param int $predictedStock Stock predicho por el sistema IA
     * @param int $daysUntilStockOut Días estimados hasta que se agote el stock
     */
    public function __construct($product, int $predictedStock, int $daysUntilStockOut)
    {
        $this->product = $product;
        $this->predictedStock = $predictedStock;
        $this->daysUntilStockOut = $daysUntilStockOut;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $urgency = $this->daysUntilStockOut <= 3 ? 'danger' : ($this->daysUntilStockOut <= 7 ? 'warning' : 'info');
        $urgencyLabel = $this->daysUntilStockOut <= 3 ? 'URGENTE' : ($this->daysUntilStockOut <= 7 ? 'Atención' : 'Información');

        return [
            'type' => 'predicted_stock_alert',
            'title' => "📊 Alerta de Stock Predicho: {$urgencyLabel}",
            'message' => "Se predice que '{$this->product->name}' tendrá stock de {$this->predictedStock} unidades en {$this->daysUntilStockOut} días.",
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'predicted_stock' => $this->predictedStock,
            'days_until_stockout' => $this->daysUntilStockOut,
            'current_stock' => $this->product->stock ?? 0,
            'icon' => 'pi pi-exclamation-triangle',
            'color' => $urgency,
            'severity' => $urgencyLabel
        ];
    }
}
