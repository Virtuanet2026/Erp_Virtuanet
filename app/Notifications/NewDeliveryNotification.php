<?php

namespace App\Notifications;

use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewDeliveryNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Sale $sale)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_delivery',
            'title' => 'Nuevo despacho disponible',
            'message' => "Pedido {$this->sale->sale_number} para {$this->sale->customer?->name}",
            'sale_id' => $this->sale->id,
            'sale_number' => $this->sale->sale_number,
            'customer_name' => $this->sale->customer?->name ?? 'Cliente',
            'delivery_address' => $this->sale->delivery_address,
            'delivery_latitude' => $this->sale->delivery_latitude !== null
                ? (float) $this->sale->delivery_latitude
                : null,
            'delivery_longitude' => $this->sale->delivery_longitude !== null
                ? (float) $this->sale->delivery_longitude
                : null,
            'delivery_time' => $this->sale->delivery_time,
            'total' => (float) $this->sale->total,
        ];
    }
}
