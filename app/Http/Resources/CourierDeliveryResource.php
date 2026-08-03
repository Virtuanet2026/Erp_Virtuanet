<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourierDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sale_number' => $this->sale_number,
            'sale_date' => $this->sale_date?->format('Y-m-d'),
            'delivery_status' => $this->delivery_status,
            'delivery_address' => $this->delivery_address,
            'delivery_latitude' => $this->delivery_latitude !== null
                ? (float) $this->delivery_latitude
                : null,
            'delivery_longitude' => $this->delivery_longitude !== null
                ? (float) $this->delivery_longitude
                : null,
            'delivery_time' => $this->delivery_time ? substr($this->delivery_time, 0, 5) : null,
            'delivery_notes' => $this->delivery_notes,
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'total' => (float) $this->total,
            'payment_status' => $this->payment_status,
            'customer' => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
                'phone' => $this->customer?->phone,
            ],
            'assigned_courier' => $this->assignedCourier ? [
                'id' => $this->assignedCourier->id,
                'name' => $this->assignedCourier->name,
                'phone' => $this->assignedCourier->phone,
            ] : null,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'quantity' => (float) $item->quantity,
                'unit' => $item->product?->unit ?? 'unidad',
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
