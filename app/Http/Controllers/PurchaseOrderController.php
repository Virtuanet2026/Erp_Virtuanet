<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\ActivityLog;
use App\Models\AccountPayable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
/**
 * Controlador para la gestión del ciclo de compra y abastecimiento.
 * Se encarga de la generación de órdenes de compra, control de estados (borrador, confirmado, recibido),
 * integración con cuentas por pagar y registro de auditoría.
 */
class PurchaseOrderController extends Controller
{
    /**
     * Muestra el listado de órdenes de compra con filtros de búsqueda y KPIs financieros.
     * @param  \Illuminate\Http\Request  $request Filtros: search, status, payment_status, dates.
     * @return \Inertia\Response Renderiza la vista PurchaseOrders/Index con estadísticas de compra.
     */
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'user', 'warehouse'])
            ->where('company_id', Auth::user()->company_id);

        // Aplicar filtros de búsqueda y estado
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('purchase_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('supplier', function($q) use ($request) {
                      $q->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('purchase_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('purchase_date', '<=', $request->date_to);
        }

        $purchaseOrders = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        // KPIs
        $stats = [
            'total_purchases' => PurchaseOrder::where('company_id', Auth::user()->company_id)
                ->where('status', 'confirmed')
                ->sum('total') ?? 0,
            'pending_amount' => PurchaseOrder::where('company_id', Auth::user()->company_id)
                ->where('status', 'confirmed')
                ->sum('balance') ?? 0,
            'orders_count' => PurchaseOrder::where('company_id', Auth::user()->company_id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->count() ?? 0,
            'today_purchases' => PurchaseOrder::where('company_id', Auth::user()->company_id)
                ->where('status', 'confirmed')
                ->whereDate('purchase_date', today())
                ->sum('total') ?? 0,
        ];

        return Inertia::render('PurchaseOrders/Index', [
            'purchaseOrders' => $purchaseOrders,
            'stats' => $stats,
            'filters' => $request->only(['search', 'document_type', 'payment_status', 'status', 'date_from', 'date_to']),
        ]);
    }
    /**
     * Prepara los datos necesarios (Proveedores, Bodegas, Productos) para crear una nueva orden.
     * @return \Inertia\Response
     */
    public function create(Request $request)
    {
        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number', 'email', 'credit_days')
            ->get();

        $warehouses = Warehouse::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'code')
            ->get();

        $products = Product::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'sku', 'cost_price', 'sale_price')
            ->get();

        return Inertia::render('PurchaseOrders/Create', [
            'suppliers' => Supplier::all(),
            'warehouses' => Warehouse::all(),
            'products' => Product::all(),
            'selectedProductId' => (int) $request->query('product_id'), // Captura el ID del carrito
        ]);
        
    }
    /**
     * Almacena una nueva orden de compra en estado borrador.
     * Calcula subtotales, impuestos y costos de envío de forma atómica.
     * @param  \Illuminate\Http\Request  $request Datos validados de la orden e ítems.
     * @return \Illuminate\Http\RedirectResponse Redirección al detalle de la orden.
     * @throws \Exception Si ocurre un error durante la persistencia de los ítems.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'document_type' => 'required|in:orden_compra,factura,boleta,nota_credito',
            'purchase_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after_or_equal:purchase_date',
            'payment_terms' => 'required|in:contado,credito_7,credito_15,credito_30,credito_60,credito_90',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Obtener el siguiente número de orden de compra
            $serie = 'OC' . date('Y');
            $lastOrder = PurchaseOrder::where('company_id', Auth::user()->company_id)
                ->where('serie', $serie)
                ->orderBy('correlative', 'desc')
                ->first();
            
            $correlative = $lastOrder ? $lastOrder->correlative + 1 : 1;
            $purchaseNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

            // Calcular los totales de la orden de compra
            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $discountPercent = $item['discount_percent'] ?? 0;
                $discountAmount = $unitPrice * $quantity * ($discountPercent / 100);
                $itemSubtotal = ($unitPrice * $quantity) - $discountAmount;

                $subtotal += $itemSubtotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                ];
            }

            // Aplicar descuento general a la orden
            $discountAmount = $validated['discount_amount'] ?? 0;
            $subtotalAfterDiscount = $subtotal - $discountAmount;

            // Calcular impuestos sobre el subtotal
            $taxRate = $validated['tax_rate'];
            $taxAmount = $subtotalAfterDiscount * ($taxRate / 100);

            // Calcular el total final
            $shippingCost = $validated['shipping_cost'] ?? 0;
            $total = $subtotalAfterDiscount + $taxAmount + $shippingCost;

            // Crear el registro de la orden de compra
            $purchaseOrder = PurchaseOrder::create([
                'company_id' => Auth::user()->company_id,
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => Auth::id(),
                'purchase_number' => $purchaseNumber,
                'document_type' => $validated['document_type'],
                'serie' => $serie,
                'correlative' => $correlative,
                'purchase_date' => $validated['purchase_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'],
                'payment_terms' => $validated['payment_terms'],
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'balance' => $total,
                'notes' => $validated['notes'],
                'status' => 'draft',
            ]);

            // Crear items de la orden
            foreach ($itemsData as $itemData) {
                $taxAmount = $itemData['subtotal'] * ($taxRate / 100);
                
                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $itemData['product_id'],
                    'description' => $itemData['description'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_percent' => $itemData['discount_percent'],
                    'discount_amount' => $itemData['discount_amount'],
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'subtotal' => $itemData['subtotal'],
                    'total' => $itemData['subtotal'] + $taxAmount,
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'create',
                'module' => 'purchase_orders',
                'description' => "Orden de compra {$purchaseOrder->purchase_number} creada",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return redirect()->route('purchase-orders.show', $purchaseOrder)
                ->with('success', 'Orden de compra creada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al crear la orden de compra: ' . $e->getMessage()]);
        }
    }
    /**
     * Muestra el detalle completo de una orden de compra y sus ítems relacionados.
     * @param  \App\Models\PurchaseOrder  $purchaseOrder
     * @return \Inertia\Response
     */
    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'warehouse', 'user', 'items.product']);

        return Inertia::render('PurchaseOrders/Show', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }
    /**
     * Prepara el formulario de edición, validando que la orden no esté confirmada/recibida.
     * @param  \App\Models\PurchaseOrder  $purchaseOrder
     * @return \Inertia\Response|\Illuminate\Http\RedirectResponse
     */
    public function edit(PurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->isPending() && !$purchaseOrder->status === 'draft') {
            return back()->withErrors(['error' => 'No se puede editar una orden confirmada o recibida']);
        }

        $purchaseOrder->load(['items.product']);

        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number', 'email')
            ->get();

        $warehouses = Warehouse::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'code')
            ->get();

        $products = Product::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'sku', 'cost_price', 'sale_price')
            ->get();

        return Inertia::render('PurchaseOrders/Edit', [
            'purchaseOrder' => $purchaseOrder,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }
    /**
     * Elimina una orden de compra del sistema si su estado lo permite.
     * @param  \App\Models\PurchaseOrder  $purchaseOrder
     * @param  \Illuminate\Http\Request  $request Para registro de IP en log.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(PurchaseOrder $purchaseOrder, Request $request)
    {
        if ($purchaseOrder->status === 'confirmed' || $purchaseOrder->status === 'received') {
            return back()->withErrors(['error' => 'No se puede eliminar una orden confirmada o recibida']);
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'delete',
            'module' => 'purchase_orders',
            'description' => "Orden de compra {$purchaseOrder->purchase_number} eliminada",
            'old_values' => $purchaseOrder->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $purchaseOrder->delete();

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Orden de compra eliminada exitosamente');
    }
    /**
     * Confirma la orden de compra, afecta el saldo del proveedor y genera cuentas por pagar.
     * Cambia el estado de 'draft' a 'confirmed' y dispara la lógica de crédito si aplica.
     * @param  \App\Models\PurchaseOrder  $purchaseOrder
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception Si falla la creación de la cuenta por pagar o el incremento de saldo.
     */
    public function confirm(PurchaseOrder $purchaseOrder, Request $request)
    {
        if ($purchaseOrder->status !== 'draft' && $purchaseOrder->status !== 'pending') {
            return back()->withErrors(['error' => 'Solo se pueden confirmar órdenes en borrador o pendientes']);
        }

        try {
            DB::beginTransaction();

            $purchaseOrder->update(['status' => 'confirmed']);

            // Actualizar balance del proveedor
            $supplier = $purchaseOrder->supplier;
            $supplier->increment('current_balance', $purchaseOrder->total);

            // Crear cuenta por pagar si es a crédito
            if ($purchaseOrder->payment_terms !== 'contado') {
                $daysToAdd = match($purchaseOrder->payment_terms) {
                    'credito_7' => 7,
                    'credito_15' => 15,
                    'credito_30' => 30,
                    'credito_60' => 60,
                    'credito_90' => 90,
                    default => 30,
                };

                AccountPayable::create([
                    'company_id' => Auth::user()->company_id,
                    'supplier_id' => $purchaseOrder->supplier_id,
                    'purchase_order_id' => $purchaseOrder->id,
                    'user_id' => Auth::id(),
                    'account_number' => 'CP-' . $purchaseOrder->purchase_number,
                    'document_type' => $purchaseOrder->document_type,
                    'document_number' => $purchaseOrder->purchase_number,
                    'issue_date' => $purchaseOrder->purchase_date,
                    'due_date' => $purchaseOrder->purchase_date->addDays($daysToAdd),
                    'original_amount' => $purchaseOrder->total,
                    'balance' => $purchaseOrder->total,
                    'status' => 'active',
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'confirm',
                'module' => 'purchase_orders',
                'description' => "Orden de compra {$purchaseOrder->purchase_number} confirmada",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return back()->with('success', 'Orden de compra confirmada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al confirmar la orden: ' . $e->getMessage()]);
        }
    }
    /**
     * Cancela una orden de compra confirmada, siempre que no haya sido recibida.
     * @param  \App\Models\PurchaseOrder  $purchaseOrder
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cancel(PurchaseOrder $purchaseOrder, Request $request)
    {
        if ($purchaseOrder->status === 'received') {
            return back()->withErrors(['error' => 'No se puede cancelar una orden ya recibida']);
        }

        $purchaseOrder->update(['status' => 'cancelled']);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'cancel',
            'module' => 'purchase_orders',
            'description' => "Orden de compra {$purchaseOrder->purchase_number} cancelada",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Orden de compra cancelada exitosamente');
    }
}
