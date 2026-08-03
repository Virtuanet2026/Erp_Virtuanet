<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
/**
 * Modelo para la clasificación jerárquica de productos.
 * Gestiona la estructura de categorías y subcategorías del catálogo, 
 * permitiendo la organización lógica de los artículos y facilitando 
 * la navegación y filtrado en el inventario y ventas.
 */
class Category extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'parent_id',
        'name',
        'slug',
        'description',
        'image',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
    /**
     * Boot del modelo para la generación automática de slugs de categoría.
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }
    /**
     * Obtiene la empresa a la que pertenece la categoría.
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    /**
     * Obtiene la categoría de nivel superior (padre).
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }
    /**
     * Obtiene el listado de subcategorías dependientes.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
    /**
     * Obtiene todos los productos asociados a esta categoría.
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
    /**
     * Determina si la categoría es una categoría raíz (sin padre).
     * @return bool
     */
    public function isParent(): bool
    {
        return $this->parent_id === null;
    }

    protected static function booted(): void
    {
        $forgetCategories = function (Category $category): void {
            Cache::forget('company:'.($category->company_id ?? 'global').':categories');
        };

        static::saved($forgetCategories);
        static::deleted($forgetCategories);
    }
}
