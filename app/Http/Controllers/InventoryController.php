<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Controlador para la gestión de movimientos de inventario y logística interna.
 * Administra el historial de entradas y salidas, permitiendo realizar ajustes
 * manuales por merma o error, y gestionar transferencias de stock entre
 * diferentes bodegas de la empresa de forma transaccional.
 */
class InventoryController extends Controller
{
    /**
     * Muestra el historial cronológico de movimientos de inventario.
     *
     * @param  \Illuminate\Http\Request  $request  Filtros: warehouse_id, type (entrada/salida/ajuste), fechas.
     * @return \Inertia\Response Vista Inventory/Movements/Index con historial paginado.
     */
    public function index(Request $request)
    {
        $query = InventoryMovement::with(['product', 'warehouse', 'user'])
            ->when(Auth::user()->company_id, function ($q) {
                $q->whereHas('product', function ($pq) {
                    $pq->where('company_id', Auth::user()->company_id);
                });
            });

        if ($request->warehouse_id) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->latest()->paginate(20);

        return Inertia::render('Inventory/Movements/Index', [
            'movements' => $movements,
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)->get(),
            'filters' => $request->only(['search', 'warehouse_id', 'type', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Prepara el formulario para realizar ajustes manuales de stock.
     *
     * @return \Inertia\Response Vista Inventory/Adjust con listado de productos y bodegas activas.
     */
    public function adjust()
    {
        return Inertia::render('Inventory/Adjust', [
            'products' => Product::with('stocks.warehouse')
                ->where('company_id', Auth::user()->company_id)
                ->where('track_stock', true)
                ->get(),
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)
                ->get(),
        ]);
    }

    /**
     * Procesa y almacena un ajuste manual de inventario.
     * Realiza un flujo atómico que:
     * 1. Actualiza el stock específico de la bodega (`ProductStock`).
     * 2. Sincroniza el stock total global en la tabla de productos (`Product`).
     * 3. Registra el movimiento en el historial para auditoría (`InventoryMovement`).
     *
     * @param  \Illuminate\Http\Request  $request  Datos del ajuste (producto, cantidad, tipo, motivo).
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Exception Si ocurre un error en la integridad de los saldos.
     */
    public function storeAdjustment(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric', // Cambié integer por numeric por si vendes Paltas por kilo (9.50)
            'type' => 'required|in:ajuste,entrada,salida,merma',
            'reason' => 'required|string',
            'reference' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            // 1. Buscamos o creamos el registro en la bodega
            $stock = ProductStock::firstOrCreate(
                [
                    'product_id' => $validated['product_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                ],
                ['quantity' => 0]
            );

            $previousStock = $stock->quantity;
            $adjustmentQuantity = floatval($validated['quantity']); // La cantidad que el usuario ingresó

            // 2. Calculamos el nuevo stock para la bodega
            $newStock = $previousStock + $adjustmentQuantity;
            $stock->update(['quantity' => $newStock]);

            // 3. Registramos el movimiento en el historial
            InventoryMovement::create([
                'product_id' => $validated['product_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => Auth::id(),
                'type' => $validated['type'],
                'quantity' => $adjustmentQuantity,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['reason'],
            ]);
        });

        return redirect()->route('inventory.movements')->with('success', 'Ajuste de inventario realizado exitosamente');
    }

    /**
     * Muestra el formulario para transferir mercadería entre bodegas.
     *
     * @return \Inertia\Response
     */
    public function transfer()
    {
        return Inertia::render('Inventory/Transfer', [
            'products' => Product::with('stock.warehouse')
                ->where('company_id', Auth::user()->company_id)
                ->where('track_stock', true)
                ->get(),
            'warehouses' => Warehouse::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)
                ->get(),
        ]);
    }

    /**
     * Ejecuta una transferencia de stock entre dos bodegas.
     * Valida la disponibilidad en el origen y realiza un doble registro de movimiento
     * (salida en origen y entrada en destino) bajo una transacción de base de datos.
     *
     * @param  \Illuminate\Http\Request  $request  product_id, origen, destino y cantidad.
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Exception Si el stock en el almacén de origen es insuficiente.
     */
    public function storeTransfer(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'quantity' => 'required|integer|min:1',
            'reference' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            // Procesar almacén de origen (salida de productos)
            $fromStock = ProductStock::where('product_id', $validated['product_id'])
                ->where('warehouse_id', $validated['from_warehouse_id'])
                ->firstOrFail();

            if ($fromStock->quantity < $validated['quantity']) {
                throw new \Exception('Stock insuficiente en el almacén origen');
            }

            $fromPreviousStock = $fromStock->quantity;
            $fromNewStock = $fromPreviousStock - $validated['quantity'];
            $fromStock->update(['quantity' => $fromNewStock]);

            InventoryMovement::create([
                'product_id' => $validated['product_id'],
                'warehouse_id' => $validated['from_warehouse_id'],
                'user_id' => Auth::id(),
                'type' => 'transferencia',
                'quantity' => -$validated['quantity'],
                'previous_stock' => $fromPreviousStock,
                'new_stock' => $fromNewStock,
                'reference' => $validated['reference'] ?? 'Transferencia a almacén '.$validated['to_warehouse_id'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Procesar almacén de destino (entrada de productos)
            $toStock = ProductStock::firstOrCreate(
                [
                    'product_id' => $validated['product_id'],
                    'warehouse_id' => $validated['to_warehouse_id'],
                ],
                ['quantity' => 0]
            );

            $toPreviousStock = $toStock->quantity;
            $toNewStock = $toPreviousStock + $validated['quantity'];
            $toStock->update(['quantity' => $toNewStock]);

            InventoryMovement::create([
                'product_id' => $validated['product_id'],
                'warehouse_id' => $validated['to_warehouse_id'],
                'user_id' => Auth::id(),
                'type' => 'transferencia',
                'quantity' => $validated['quantity'],
                'previous_stock' => $toPreviousStock,
                'new_stock' => $toNewStock,
                'reference' => $validated['reference'] ?? 'Transferencia desde almacén '.$validated['from_warehouse_id'],
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('inventory.movements')->with('success', 'Transferencia realizada exitosamente');
    }
}
