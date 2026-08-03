<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductStock;
use App\Models\Warehouse;
use App\Models\InventoryMovement;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
/**
 * Controlador para la gestión del catálogo de productos e inventario.
 * Se encarga de la administración de SKUs, precios (costo, venta, mayorista),
 * categorización y el control de existencias físicas distribuidas en múltiples bodegas.
 * Incluye lógica para el seguimiento de movimientos históricos de stock.
 */
class ProductController extends Controller
{
    /**
     * Muestra el catálogo de productos con filtros avanzados de búsqueda y alertas de stock.
     * @param  \Illuminate\Http\Request  $request Filtros: search (nombre/SKU), category_id, is_active, low_stock.
     * @return \Inertia\Response Renderiza la vista Products/Index con KPIs de inventario.
     */
    public function index(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $query = Product::with(['category', 'stocks.warehouse'])
            ->when($companyId, function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });

        // Filtros
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $search = $request->search;
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('is_active') && $request->is_active !== null) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('min_price')) {
            $query->where('sale_price', '>=', $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('sale_price', '<=', $request->input('max_price'));
        }

        // Solo filtrar por stock bajo si el usuario activó explícitamente el filtro
        if ($request->boolean('low_stock')) {
            $query->where(function ($productQuery) {
                $productQuery->whereDoesntHave('stocks')
                    ->orWhereHas('stocks', function ($stockQuery) {
                        $stockQuery->select('product_id')
                            ->groupBy('product_id')
                            ->havingRaw('SUM(quantity) <= products.min_stock');
                    });
            });
        }

        $products = $query->latest()->paginate(15);

        $products->getCollection()->transform(function (Product $product) {
            $product->setAttribute('stock', $product->stocks->sum('quantity'));
            $product->setAttribute('price', (float) $product->sale_price);
            $product->setAttribute('active', $product->is_active);

            return $product;
        });

        $stats = Cache::remember(
            $this->cacheKey($companyId, 'product-stats'),
            now()->addMinutes(2),
            function () use ($companyId) {
                $items = Product::when($companyId, fn ($q) => $q->where('company_id', $companyId))
                    ->withSum('stocks', 'quantity')
                    ->get(['id', 'is_active', 'min_stock']);

                return [
                    'total' => $items->count(),
                    'active' => $items->where('is_active', true)->count(),
                    'low_stock' => $items->filter(
                        fn ($item) => (int) ($item->stocks_sum_quantity ?? 0) <= $item->min_stock
                    )->count(),
                    'out_of_stock' => $items->filter(
                        fn ($item) => (int) ($item->stocks_sum_quantity ?? 0) <= 0
                    )->count(),
                ];
            }
        );

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => $this->categories($companyId),
            'filters' => $request->only(['search', 'category_id', 'is_active', 'low_stock', 'min_price', 'max_price']),
            'stats' => $stats,
        ]);
    }
    /**
     * Prepara el formulario de creación cargando categorías y bodegas activas.
     * @return \Inertia\Response
     */
    public function create()
    {
        $companyId = Auth::user()->company_id;

        return Inertia::render('Products/Create', [
            'categories' => $this->categories($companyId),
            'warehouses' => $this->warehouses($companyId),
        ]);
    }
    /**
     * Registra un nuevo producto y establece su stock inicial si se solicita.
     * Realiza la creación atómica del producto, sus registros de stock por bodega
     * y el primer movimiento de entrada en el historial de inventario.
     * @param  \Illuminate\Http\Request  $request Datos del producto y arreglo initial_stock.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'sku' => 'required|string|unique:products,sku',
            'barcode' => 'nullable|string|unique:products,barcode',
            'description' => 'nullable|string',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_stock' => 'required|integer|min:0',
            'max_stock' => 'nullable|integer|min:0',
            'unit' => 'required|in:unidad,kg,litro,metro,caja,paquete',
            'track_stock' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'variants' => 'nullable|array',
        ]);

        $image = $validated['image'] ?? null;
        unset($validated['image']);

        if ($image) {
            $validated['images'] = [$image->store('products', 'public')];
        }

        $product = Product::create([
            'company_id' => Auth::user()->company_id,
            ...$validated,
        ]);

        // Crear el stock inicial en todos los almacenes seleccionados
        if ($request->has('initial_stock')) {
            foreach ($request->initial_stock as $warehouse_id => $quantity) {
                if ($quantity > 0) {
                    ProductStock::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouse_id,
                        'quantity' => $quantity,
                    ]);

                    // Registrar el movimiento inicial en el inventario
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouse_id,
                        'user_id' => Auth::id(),
                        'type' => 'entrada',
                        'quantity' => $quantity,
                        'previous_stock' => 0,
                        'new_stock' => $quantity,
                        'notes' => 'Stock inicial',
                    ]);
                }
            }
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'create',
            'module' => 'products',
            'description' => "Producto {$product->name} creado",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $this->forgetProductCache($product->company_id);

        return redirect()->route('products.index')
            ->with('success', 'Producto creado exitosamente');
    }
    /**
     * Muestra la ficha técnica del producto, stock por bodega y últimos movimientos.
     * @param  \App\Models\Product  $product
     * @return \Inertia\Response
     */
    public function show(Product $product)
    {
        $product->load(['category', 'stocks.warehouse', 'movements' => function ($q) {
            $q->with(['user', 'warehouse'])->latest()->limit(20);
        }]);

        return Inertia::render('Products/Show', [
            'product' => $product,
            'total_stocks' => $product->stocks->sum('quantity'),
        ]);
    }
    /**
     * Muestra el formulario de edición con los datos actuales del producto.
     * @param  \App\Models\Product  $product
     * @return \Inertia\Response
     */
    public function edit(Product $product)
    {
        $product->load('stocks');

        $companyId = Auth::user()->company_id;

        return Inertia::render('Products/Edit', [
            'product' => $product,
            'categories' => $this->categories($companyId),
            'warehouses' => $this->warehouses($companyId),
        ]);
    }
    /**
     * Actualiza la información comercial y técnica del producto.
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Product  $product
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'sku' => 'required|string|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|unique:products,barcode,' . $product->id,
            'description' => 'nullable|string',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_stock' => 'required|integer|min:0',
            'max_stock' => 'nullable|integer|min:0',
            'unit' => 'required|in:unidad,kg,litro,metro,caja,paquete',
            'is_active' => 'boolean',
            'track_stock' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_image' => 'nullable|boolean',
            'variants' => 'nullable|array',
        ]);

        $image = $validated['image'] ?? null;
        $removeImage = (bool) ($validated['remove_image'] ?? false);
        unset($validated['image'], $validated['remove_image']);

        if (($removeImage || $image) && $product->getMainImage()) {
            Storage::disk('public')->delete($product->getMainImage());
            $validated['images'] = null;
        }

        if ($image) {
            $validated['images'] = [$image->store('products', 'public')];
        }

        $oldValues = $product->toArray();
        $product->update($validated);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'products',
            'description' => "Producto {$product->name} actualizado",
            'old_values' => $oldValues,
            'new_values' => $product->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Verificar stock bajo y enviar notificación
        $totalStock = $product->stock()->sum('quantity');
        if ($totalStock <= $product->min_stock && $totalStock > 0) {
            $managers = User::role(['Super Admin', 'Gerente'])
                ->where('company_id', $product->company_id)
                ->get();
                
            if ($managers->count() > 0) {
                // Agregar temporalmente la propiedad stock al producto
                $product->stock = $totalStock;
                Notification::send($managers, new LowStockNotification($product));
            }
        }

        $this->forgetProductCache($product->company_id);

        return redirect()->route('products.index')
            ->with('success', 'Producto actualizado exitosamente');
    }
    /**
     * Ejecuta la eliminación lógica (Soft Delete) del producto.
     * Utiliza una transacción para asegurar que la auditoría en ActivityLog
     * sea persistida correctamente antes de marcar el producto como eliminado.
     * @param  \App\Models\Product  $product
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception Si ocurre un error en la transacción de base de datos.
     */
    public function destroy(Product $product, Request $request)
    {
        // Iniciamos la transacción para asegurar que el Log y el Delete ocurran juntos o no ocurra ninguno
        DB::beginTransaction();

        try {
            // 1. Registro de Actividad
            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'delete',
                'module' => 'products',
                'description' => "Producto {$product->name} eliminado",
                'old_values' => $product->toArray(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // 2. Eliminación (Ahora será Soft Delete gracias al trait)
            $product->delete();

            // Si llegamos aquí sin errores, confirmamos en la DB
            DB::commit();
            $this->forgetProductCache($product->company_id);

            return redirect()->route('products.index')
                ->with('success', 'Producto eliminado exitosamente');

        } catch (\Exception $e) {
            // Si algo falla (Log o Delete), deshacemos todo
            DB::rollBack();

            // Registramos el error técnico en los logs de Laravel para auditoría
            Log::error("Error eliminando producto ID {$product->id}: " . $e->getMessage());

            return redirect()->route('products.index')
                ->with('error', 'No se pudo eliminar el producto debido a un error interno.');
        }
    }

    private function categories(?int $companyId)
    {
        return Cache::remember(
            $this->cacheKey($companyId, 'categories'),
            now()->addMinutes(10),
            fn () => Category::where('company_id', $companyId)
                ->orderBy('name')
                ->get(['id', 'name'])
        );
    }

    private function warehouses(?int $companyId)
    {
        return Cache::remember(
            $this->cacheKey($companyId, 'warehouses'),
            now()->addMinutes(10),
            fn () => Warehouse::where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
        );
    }

    private function forgetProductCache(?int $companyId): void
    {
        Cache::forget($this->cacheKey($companyId, 'product-stats'));
    }

    private function cacheKey(?int $companyId, string $resource): string
    {
        return 'company:'.($companyId ?? 'global').':'.$resource;
    }
}
