<?php

namespace App\Http\Controllers;

use App\Models\Reception;
use App\Models\ReceptionItem;
use App\Models\PurchaseOrder;
use App\Models\ProductStock;
use App\Models\InventoryMovement;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
/**
 * Controlador para la gestión de Recepciones de Mercadería.
 * Administra la entrada física de productos a los almacenes, vinculándolos con 
 * Órdenes de Compra confirmadas. Actualiza los niveles de stock de forma 
 * atómica y genera los movimientos de inventario correspondientes.
 */
class ReceptionController extends Controller
{
    /**
     * Muestra el listado de recepciones registradas para la empresa.
     * @param  \Illuminate\Http\Request  $request Filtros: search, status, date_from, date_to.
     * @return \Inertia\Response Vista Receptions/Index con KPIs de recepción.
     */
    public function index(Request $request)
    {
        $query = Reception::with(['purchaseOrder.supplier', 'warehouse', 'user'])
            ->where('company_id', Auth::user()->company_id);

        // Aplicar filtros de búsqueda
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('reception_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('purchaseOrder', function($q) use ($request) {
                      $q->where('purchase_number', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('reception_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('reception_date', '<=', $request->date_to);
        }

        $receptions = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total_receptions' => Reception::where('company_id', Auth::user()->company_id)
                ->where('status', 'completed')
                ->count() ?? 0,
            'pending_receptions' => Reception::where('company_id', Auth::user()->company_id)
                ->where('status', 'pending')
                ->count() ?? 0,
            'today_receptions' => Reception::where('company_id', Auth::user()->company_id)
                ->whereDate('reception_date', today())
                ->count() ?? 0,
        ];

        return Inertia::render('Receptions/Index', [
            'receptions' => $receptions,
            'stats' => $stats,
            'filters' => $request->only(['search', 'status', 'date_from', 'date_to']),
        ]);
    }
    /**
     * Prepara el formulario de nueva recepción cargando órdenes de compra pendientes.
     * @param  \Illuminate\Http\Request  $request Puede incluir purchase_order_id para pre-selección.
     * @return \Inertia\Response
     */
    public function create(Request $request)
    {
        $purchaseOrderId = $request->query('purchase_order_id');
        
        $purchaseOrders = PurchaseOrder::with(['supplier', 'items.product'])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->when($purchaseOrderId, function($q) use ($purchaseOrderId) {
                $q->where('id', $purchaseOrderId);
            })
            ->get();

        return Inertia::render('Receptions/Create', [
            'purchaseOrders' => $purchaseOrders,
            'selectedPurchaseOrderId' => $purchaseOrderId,
        ]);
    }
    /**
     * Procesa y almacena una nueva recepción de mercadería.
     * Ejecuta un flujo transaccional que:
     * 1. Genera el correlativo de recepción.
     * 2. Incrementa las cantidades recibidas en la Orden de Compra.
     * 3. Actualiza el stock físico en el almacén destino.
     * 4. Registra el movimiento en el historial de inventario (Kardex).
     * 5. Actualiza el estado de la Orden de Compra si se recibió el 100%.
     * @param  \Illuminate\Http\Request  $request Datos de la recepción e ítems recibidos.
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception Si ocurre un error en la actualización de inventario o integridad de datos.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'reception_date' => 'required|date',
            'received_by' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity_ordered' => 'required|numeric|min:0',
            'items.*.quantity_received' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $purchaseOrder = PurchaseOrder::find($validated['purchase_order_id']);

            // Generar el número de recepción automáticamente
            $serie = 'RC' . date('Y');
            $lastReception = Reception::where('company_id', Auth::user()->company_id)
                ->where('reception_number', 'like', $serie . '%')
                ->orderBy('reception_number', 'desc')
                ->first();
            
            $correlative = 1;
            if ($lastReception) {
                $lastNumber = intval(substr($lastReception->reception_number, -8));
                $correlative = $lastNumber + 1;
            }
            $receptionNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

            // Crear el registro de recepción
            $reception = Reception::create([
                'company_id' => Auth::user()->company_id,
                'purchase_order_id' => $purchaseOrder->id,
                'warehouse_id' => $purchaseOrder->warehouse_id,
                'user_id' => Auth::id(),
                'reception_number' => $receptionNumber,
                'reception_date' => $validated['reception_date'],
                'received_by' => $validated['received_by'],
                'notes' => $validated['notes'],
                'status' => 'pending',
            ]);

            // Crear items de recepción y actualizar el stock
            foreach ($validated['items'] as $itemData) {
                ReceptionItem::create([
                    'reception_id' => $reception->id,
                    'purchase_order_item_id' => $itemData['purchase_order_item_id'],
                    'product_id' => $itemData['product_id'],
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'quantity_received' => $itemData['quantity_received'],
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // Actualizar la cantidad recibida en el item de la orden de compra
                $purchaseOrderItem = $purchaseOrder->items()->find($itemData['purchase_order_item_id']);
                $purchaseOrderItem->increment('received_quantity', $itemData['quantity_received']);

                // Actualizar el stock del producto en el almacén
                $stock = ProductStock::firstOrCreate([
                    'product_id' => $itemData['product_id'],
                    'warehouse_id' => $purchaseOrder->warehouse_id,
                ], [
                    'quantity' => 0,
                    'min_stock' => 0,
                    'max_stock' => 0,
                ]);

                $stock->increment('quantity', $itemData['quantity_received']);

                // Registrar el movimiento en el historial de inventario
                InventoryMovement::create([
                    'company_id' => Auth::user()->company_id,
                    'product_id' => $itemData['product_id'],
                    'warehouse_id' => $purchaseOrder->warehouse_id,
                    'user_id' => Auth::id(),
                    'type' => 'entrada',
                    'quantity' => $itemData['quantity_received'],
                    'reference_type' => 'reception',
                    'reference_id' => $reception->id,
                    'notes' => "Recepción de compra {$purchaseOrder->purchase_number}",
                ]);
            }

            // Actualizar el estado de la recepción a completado
            $reception->update(['status' => 'completed']);

            // Verificar si todos los items de la orden fueron recibidos completamente
            $allReceived = $purchaseOrder->items()->get()->every(function($item) {
                return $item->isFullyReceived();
            });

            if ($allReceived) {
                $purchaseOrder->update([
                    'status' => 'received',
                    'delivery_date' => $validated['reception_date'],
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'create',
                'module' => 'receptions',
                'description' => "Recepción {$reception->reception_number} creada para orden {$purchaseOrder->purchase_number}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return redirect()->route('receptions.show', $reception)
                ->with('success', 'Recepción creada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al crear la recepción: ' . $e->getMessage()]);
        }
    }
    /**
     * Muestra el detalle técnico de una recepción específica.
     * @param  \App\Models\Reception  $reception
     * @return \Inertia\Response
     */
    public function show(Reception $reception)
    {
        $reception->load([
            'purchaseOrder.supplier',
            'warehouse',
            'user',
            'items.product',
            'items.purchaseOrderItem'
        ]);

        return Inertia::render('Receptions/Show', [
            'reception' => $reception,
        ]);
    }
    /**
     * Elimina una recepción si su estado lo permite (borrador/pendiente).
     * @param  \App\Models\Reception  $reception
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Reception $reception, Request $request)
    {
        if ($reception->status === 'completed') {
            return back()->withErrors(['error' => 'No se puede eliminar una recepción completada']);
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'delete',
            'module' => 'receptions',
            'description' => "Recepción {$reception->reception_number} eliminada",
            'old_values' => $reception->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $reception->delete();

        return redirect()->route('receptions.index')
            ->with('success', 'Recepción eliminada exitosamente');
    }
}
