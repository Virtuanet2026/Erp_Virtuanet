<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewSaleNotification extends Notification
{
    use Queueable;
    
    protected $sale;

    /**
     * Create a new notification instance.
     */
    public function __construct($sale)
    {
        $this->sale = $sale;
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
        return [
            'type' => 'sale',
            'title' => '💰 Nueva Venta',
            'message' => "Se registró una nueva venta por $" . number_format($this->sale->total, 2),
            'sale_id' => $this->sale->id,
            'total' => $this->sale->total,
            'customer_name' => $this->sale->customer->name ?? 'Cliente General',
            'icon' => 'pi pi-shopping-cart',
            'color' => 'success'
        ];
    }
}
