<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentPendingNotification extends Notification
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
            'type' => 'payment_pending',
            'title' => '💳 Pago Pendiente',
            'message' => "Cliente '{$this->sale->customer->name}' tiene un saldo pendiente de $" . number_format($this->sale->balance, 2),
            'sale_id' => $this->sale->id,
            'customer_name' => $this->sale->customer->name ?? 'Cliente General',
            'balance' => $this->sale->balance,
            'total' => $this->sale->total,
            'icon' => 'pi pi-money-bill',
            'color' => 'warning'
        ];
    }
}
