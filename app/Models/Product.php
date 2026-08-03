<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
/**
 * Modelo central para la gestión del Catálogo de Productos.
 * Administra la información técnica, comercial y de inventario de los artículos.
 * Incluye lógica para la gestión de precios, control de stock crítico y 
 * almacenamiento de atributos variables (imágenes y variantes).
 */
class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'barcode',
        'description',
        'cost_price',
        'sale_price',
        'wholesale_price',
        'min_stock',
        'max_stock',
        'unit',
        'is_active',
        'track_stock',
        'images',
        'variants',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
        'images' => 'array',
        'variants' => 'array',
    ];

    protected $appends = [
        'main_image_url',
    ];
    /**
     * Boot del modelo para la generación automática de slugs.
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });
    }

    protected static function booted(): void
    {
        $forgetStats = function (Product $product): void {
            Cache::forget('company:'.($product->company_id ?? 'global').':product-stats');
        };

        static::saved($forgetStats);
        static::deleted($forgetStats);
        static::restored($forgetStats);
    }
    /**
     * Obtiene la empresa propietaria del producto.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene la categoría de clasificación del producto.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    /**
     * Obtiene el desglose de existencias por almacén.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }
    /**
     * Alias de stocks() para compatibilidad.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function stock(): HasMany
    {
        return $this->stocks();
    }
    /**
     * Obtiene el historial de movimientos de inventario asociados.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
    /**
     * Calcula la sumatoria total de existencias físicas en todas las bodegas.
     * @return int
     */
    public function getTotalStock(): int
    {
        return $this->stocks()->sum('quantity');
    }
    /**
     * Determina si el producto ha alcanzado el nivel de stock crítico definido.
     * @return bool
     */
    public function isLowStock(): bool
    {
        return $this->getTotalStock() <= $this->min_stock;
    }
    /**
     * Obtiene la URL o ruta de la imagen principal del producto.
     * @return string|null
     */
    public function getMainImage(): ?string
    {
        return $this->images[0] ?? null;
    }

    public function getMainImageUrlAttribute(): ?string
    {
        $image = $this->getMainImage();

        return $image ? '/storage/'.$image : null;
    }
}
