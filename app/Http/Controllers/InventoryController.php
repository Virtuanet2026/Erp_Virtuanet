<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Warehouse;
use App\Models\InventoryMovement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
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
            'filters' => $request->only(['warehouse_id', 'type', 'date_from', 'date_to']),
        ]);
    }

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

            // --- EL CORAZÓN DE LA SOLUCIÓN: Sincronizar con la tabla Products ---
            $product = Product::find($validated['product_id']);
            if ($product) {
                // Sumamos (o restamos si es negativo) al total general que ve el front
                $product->increment('total_stock', $adjustmentQuantity);
            }
            // ------------------------------------------------------------------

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

        DB::transaction(function () use ($validated, $request) {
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
                'reference' => $validated['reference'] ?? "Transferencia a almacén " . $validated['to_warehouse_id'],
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
                'reference' => $validated['reference'] ?? "Transferencia desde almacén " . $validated['from_warehouse_id'],
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('inventory.movements')->with('success', 'Transferencia realizada exitosamente');
    }
}
