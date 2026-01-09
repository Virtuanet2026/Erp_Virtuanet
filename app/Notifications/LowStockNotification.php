<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;
    protected $product;

    /**
     * Create a new notification instance.
     */
    public function __construct($product)
    {
        //
        $this->product = $product;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database','broadcast'];
    }

    

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'title' => '⚠️ Stock Bajo',
            'message' => "El producto '{$this->product->name}' tiene stock crítico ({$this->product->stock} unidades)",
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'current_stock' => $this->product->stock,
            'min_stock' => $this->product->min_stock,
            'icon' => 'pi pi-exclamation-triangle',
            'color' => 'danger'
        ];
    }
}
