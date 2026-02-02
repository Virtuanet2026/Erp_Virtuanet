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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
        $query = Product::with(['category', 'stocks.warehouse'])
            ->when(Auth::user()->company_id, function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            });

        // Filtros
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $search = $request->search;
                // Usamos ilike para ignorar mayúsculas/minúsculas en PostgreSQL
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('sku', 'ilike', "%{$search}%")
                    ->orWhere('barcode', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('is_active') && $request->is_active !== null) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }
        // Solo filtrar por stock bajo si el usuario activó explícitamente el filtro
        if ($request->boolean('low_stock')) {
            $query->whereHas('stocks', function ($q) {
                $q->select('product_id')
                ->groupBy('product_id')
                ->havingRaw('SUM(quantity) <= products.min_stock');
            });
        }

        $products = $query->latest()->paginate(15);

        // Calcular y agregar el stock total de todos los almacenes
        //$products->getCollection()->transform(function ($product) {
            //$product->total_stock = $product->stocks->sum('quantity');
            //return $product;
        //});

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => Category::where('company_id', Auth::user()->company_id)->get(),
            'filters' => $request->only(['search', 'category_id', 'is_active', 'low_stock']),
            'stats' => [
                'total' => Product::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->count(),
                'active' => Product::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->where('is_active', true)->count(),
                'low_stock' => Product::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))
                    ->whereHas('stocks', function ($q) {
                        $q->select('product_id')
                          ->groupBy('product_id')
                          ->havingRaw('SUM(quantity) <= products.min_stock');
                    })->count(),
            ]
        ]);
    }
    /**
     * Prepara el formulario de creación cargando categorías y bodegas activas.
     * @return \Inertia\Response
     */
    public function create()
    {
        return Inertia::render('Products/Create', [
            'categories' => Category::where('company_id', Auth::user()->company_id)->get(),
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)->where('is_active', true)->get(),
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
            'images' => 'nullable|array',
            'variants' => 'nullable|array',
        ]);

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
            'total_stocks' => $product->total_stock,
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

        return Inertia::render('Products/Edit', [
            'product' => $product,
            'categories' => Category::where('company_id', Auth::user()->company_id)->get(),
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)->where('is_active', true)->get(),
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
            'images' => 'nullable|array',
            'variants' => 'nullable|array',
        ]);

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
}