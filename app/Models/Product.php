<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

class Product extends Model
{
    use SoftDeletes, Searchable;

    /**
     * Campos asignables masivamente
     */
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

    /**
     * Casts de atributos
     */
    protected $casts = [
        'cost_price'      => 'decimal:2',
        'sale_price'      => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'is_active'       => 'boolean',
        'track_stock'     => 'boolean',
        'images'          => 'array',
        'variants'        => 'array',
    ];

    /**
     * Boot del modelo
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });
    }

    /* ======================================================
     | Relaciones
     |======================================================*/

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function stock(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /* ======================================================
     | Métodos de negocio
     |======================================================*/

    /**
     * Stock total del producto
     */
    public function getTotalStock(): int
    {
        return (int) $this->stock()->sum('quantity');
    }

    /**
     * Verifica si el producto está con stock bajo
     */
    public function isLowStock(): bool
    {
        return $this->getTotalStock() <= (int) ($this->min_stock ?? 0);
    }

    /**
     * Imagen principal del producto
     */
    public function getMainImage(): ?string
    {
        return is_array($this->images) ? ($this->images[0] ?? null) : null;
    }

    /* ======================================================
     | Laravel Scout (búsqueda)
     |======================================================*/

    public function toSearchableArray(): array
    {
        return [
            'name'    => $this->name,
            'sku'     => $this->sku,
            'barcode' => $this->barcode,
        ];
    }
}
