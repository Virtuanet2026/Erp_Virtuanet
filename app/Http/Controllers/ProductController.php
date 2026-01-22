<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductStock;
use App\Models\Warehouse;
use App\Models\InventoryMovement;
use App\Models\CompanySetting;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class ProductController extends Controller
{
    public function index(Request $request)
{
    $query = Product::query()
        ->with('category')
            ->with('stock')
        ->where('company_id', Auth::user()->company_id);

    // -------------------------
    // BÚSQUEDA TEXTO
    // -------------------------
    if ($request->filled('search')) {
        $search = $request->search;

        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('sku', 'like', "%{$search}%")
              ->orWhere('barcode', 'like', "%{$search}%");
        });
    }

    // -------------------------
    // FILTRO CATEGORÍA
    // -------------------------
    if ($request->filled('category_id')) {
        $query->where('category_id', (int) $request->category_id);
    }

    // -------------------------
    // FILTRO PRECIO
    // -------------------------
    if ($request->filled('min_price')) {
        $query->where('sale_price', '>=', (float) $request->min_price);
    }

    if ($request->filled('max_price')) {
        $query->where('sale_price', '<=', (float) $request->max_price);
    }

    // -------------------------
    // FILTRO ESTADO (FIX)
    // -------------------------
    if ($request->filled('is_active')) {
        $query->where('is_active', $request->boolean('is_active'));
    }

    // -------------------------
    // FILTRO STOCK BAJO (SIN withSum)
    // -------------------------
    if ($request->boolean('low_stock')) {
        $settings = CompanySetting::where('company_id', Auth::user()->company_id)->first();
        $threshold = $settings ? $settings->low_stock_threshold : 0;
        $productTable = (new Product)->getTable();
        $stockTable = (new ProductStock)->getTable();

        $query->where('track_stock', true)->whereRaw(
            "(SELECT COALESCE(SUM(quantity),0) 
              FROM {$stockTable} 
              WHERE {$stockTable}.product_id = {$productTable}.id
            ) <= (CASE WHEN COALESCE({$productTable}.min_stock, 0) > 0 THEN {$productTable}.min_stock ELSE ? END)",
            [$threshold]
        );
    }

    // -------------------------
    // PAGINACIÓN
    // -------------------------
    $products = $query
        ->orderByDesc('created_at')
        ->paginate(15)
        ->withQueryString();

    // -------------------------
    // NORMALIZACIÓN PARA VUE
    // -------------------------
    $products->getCollection()->transform(function ($product) {
    return [
        'id' => $product->id,
        'name' => $product->name,
        'price' => (float) ($product->sale_price ?? 0),
        'stock' => (int) $product->getTotalStock(),
        'min_stock' => (int) ($product->min_stock ?? 0),
        'active' => (bool) $product->is_active,
        'category' => $product->category
            ? ['name' => $product->category->name]
            : null,
        ];
    });

    return Inertia::render('Products/Index', [
        'products' => $products,
        'categories' => Category::where('company_id', Auth::user()->company_id)->get(),
        'filters' => $request->only([
            'search',
            'category_id',
            'min_price',
            'max_price',
            'is_active',
            'low_stock',
        ]),
    ]);
}


    public function create()
    {
        return Inertia::render('Products/Create', [
            'categories' => Category::where('company_id', Auth::user()->company_id)->get(),
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)->get(),
        ]);
    }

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

        // Stock inicial
        if ($request->has('initial_stock')) {
            foreach ($request->initial_stock as $warehouse_id => $quantity) {
                if ($quantity > 0) {
                    ProductStock::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouse_id,
                        'quantity' => $quantity,
                    ]);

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

    public function edit(Product $product)
    {
        $product->load('stock');

        return Inertia::render('Products/Edit', [
            'product' => $product,
            'categories' => Category::where('company_id', Auth::user()->company_id)->get(),
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)->get(),
        ]);
    }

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

        return redirect()->route('products.index')
            ->with('success', 'Producto actualizado exitosamente');
    }

    public function destroy(Product $product, Request $request)
{
    if ($product->company_id !== auth()->user()->company_id) {
        abort(403);
    }

    if ($product->getTotalStock() > 0) {
        return back()->with('error', 'No se puede eliminar el producto porque tiene stock disponible.');
    }

    DB::transaction(function () use ($product, $request) {

        ActivityLog::create([
            'user_id'    => auth()->id(),
            'company_id' => auth()->user()->company_id,
            'action'     => 'delete',
            'module'     => 'products',
            'description'=> "Producto {$product->name} eliminado",
            'old_values' => $product->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $product->delete();
    });

    return redirect()
        ->route('products.index')
        ->with('success', 'Producto eliminado exitosamente');
}
}
