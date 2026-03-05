<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo para el registro de alertas de stock predicho por IA.
 * Mantiene un historial de todas las alertas disparadas,
 * permitiendo análisis de patrones y control de duplicados.
 */
class StockAlertLog extends Model
{
    protected $table = 'stock_alert_logs';

    protected $fillable = [
        'product_id',
        'company_id',
        'days_until_stockout',
        'suggested_quantity',
        'confidence_level',
        'status',
        'acknowledged_at',
        'notes',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Obtiene el producto al que hace referencia la alerta.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Obtiene la empresa propietaria de la alerta.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Verifica si la alerta ya fue reconocida/actuada.
     */
    public function isAcknowledged(): bool
    {
        return !is_null($this->acknowledged_at);
    }

    /**
     * Verifica si esta alerta es reciente (menos de X horas).
     */
    public function isRecent($hours = 48): bool
    {
        return $this->sent_at->diffInHours(now()) < $hours;
    }

    /**
     * Obtiene la última alerta para un producto específico.
     */
    public static function lastAlertForProduct($productId, $companyId = null)
    {
        $query = self::where('product_id', $productId)
            ->where('status', 'sent');
        
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        return $query->latest('sent_at')->first();
    }

    /**
     * Registra una nueva alerta en el log.
     */
    public static function logAlert(
        $productId,
        $daysUntilStockout,
        $suggestedQuantity,
        $confidenceLevel,
        $companyId = null,
        $notes = null
    ) {
        return self::create([
            'product_id' => $productId,
            'company_id' => $companyId,
            'days_until_stockout' => $daysUntilStockout,
            'suggested_quantity' => $suggestedQuantity,
            'confidence_level' => $confidenceLevel,
            'notes' => $notes,
        ]);
    }
}
