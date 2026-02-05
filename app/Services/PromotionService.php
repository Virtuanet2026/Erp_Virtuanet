<?php

namespace App\Services;

use App\Models\Promotion;

class PromotionService
{
    // Obtiene la mejor promoción aplicable para una venta
    public function obtenerPromocionActiva(): ?Promotion
    {
        return Promotion::vigentes()
            ->orderByRaw("
                CASE tipo
                    WHEN '2x1' THEN 3
                    WHEN 'porcentaje' THEN 2
                    WHEN 'monto_fijo' THEN 1
                END DESC
            ")
            ->first();
    }

    // Calcula el monto del descuento total para una venta
    public function calcularDescuentoVenta(int $precioUnitario, int $cantidad): int
    {
        $promocion = $this->obtenerPromocionActiva();

        if (!$promocion) {
            return 0;
        }

        return $promocion->calcularDescuento($precioUnitario, $cantidad);
    }

    // Indica si existe una promoción vigente
    public function hayPromocionVigente(): bool
    {
        return Promotion::vigentes()->exists();
    }
}
