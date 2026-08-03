<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Modelo para la gestión de existencias por almacén.
 * Controla los niveles de inventario físico y reservado de un producto 
 * en una ubicación específica (Warehouse), permitiendo el cálculo de 
 * disponibilidad neta para ventas.
 */
class ProductStock extends Model
{
    protected $table = 'product_stock';

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'quantity',
        'reserved',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'reserved' => 'integer',
    ];
    /**
     * Obtiene el producto al que pertenece este registro de stock.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    /**
     * Obtiene el almacén donde se encuentra físicamente la mercadería.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
    /**
     * Atributo virtual que calcula el stock real disponible para la venta.
     * Resta las unidades comprometidas (reservadas) de la cantidad física total.
     * @return int
     */
    public function getAvailableAttribute(): int
    {
        return $this->quantity - $this->reserved;
    }

    protected static function booted(): void
    {
        $forgetStats = function (ProductStock $stock): void {
            $companyId = $stock->product()->value('company_id');
            Cache::forget('company:'.($companyId ?? 'global').':product-stats');
        };

        static::saved($forgetStats);
        static::deleted($forgetStats);
    }
}
