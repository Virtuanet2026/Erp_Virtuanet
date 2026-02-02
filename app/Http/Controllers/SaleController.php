<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\User;
use App\Notifications\NewSaleNotification;
use App\Notifications\PaymentPendingNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use App\Models\ActivityLog; 
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

/**
 * Controlador para la gestión del ciclo de vida de las ventas.
 * Se encarga del listado, creación, validación de stock, registro de movimientos 
 * de inventario y anulación lógica de comprobantes.
 */
class SaleController extends Controller
{
    /**
     * Muestra el listado de ventas con filtros avanzados y KPIs.
     * @param  \Illuminate\Http\Request  $request Filtros: search, status, dates, etc.
     * @return \Inertia\Response Renderiza la vista Sales/Index con estadísticas.
     */
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'user'])
            ->where('company_id', auth()->user()->company_id);

        // Aplicar filtros de búsqueda y estado
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('sale_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('customer', function($q) use ($request) {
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
            $query->whereDate('sale_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sale_date', '<=', $request->date_to);
        }

        $sales = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        // KPIs
        $stats = [
            'total_sales' => Sale::where('company_id', auth()->user()->company_id)
                ->where('status', 'confirmed')
                ->sum('total') ?? 0,
            'pending_amount' => Sale::where('company_id', auth()->user()->company_id)
                ->where('status', 'confirmed')
                ->sum('balance') ?? 0,
            'sales_count' => Sale::where('company_id', auth()->user()->company_id)
                ->where('status', 'confirmed')
                ->count() ?? 0,
            'today_sales' => Sale::where('company_id', auth()->user()->company_id)
                ->where('status', 'confirmed')
                ->whereDate('sale_date', today())
                ->sum('total') ?? 0,
        ];

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'stats' => $stats,
            'filters' => $request->only(['search', 'document_type', 'payment_status', 'status', 'date_from', 'date_to']),
        ]);
    }
    /**
     * Procesa y almacena una nueva venta, descontando stock en múltiples capas.
     * Realiza validación de disponibilidad física, registra movimientos de inventario 
     * y genera el correlativo correspondiente según el tipo de documento.
     * @param  \Illuminate\Http\Request  $request Datos validados de la venta e ítems.
     * @return \Illuminate\Http\RedirectResponse Redirección a la vista de la venta.
     * @throws \Exception Si el stock es insuficiente o falla la integridad de datos.
     */
    public function create()
    {
        return Inertia::render('Sales/Create', [
            // Usamos el modelo Customer
            'customers' => \App\Models\Customer::where('company_id', auth()->user()->company_id)->get(),
        
            // Usamos el modelo Product y enviamos la variable 'products' que faltaba
            'products' => \App\Models\Product::where('company_id', auth()->user()->company_id)
                ->where('track_stock', true)
                ->get(),
            
            // Asegúrate de que estas variables tengan datos reales o arreglos simples
            'documentTypes' => [
                ['label' => 'Boleta', 'value' => 'boleta'],
                ['label' => 'Factura', 'value' => 'factura']
            ],
            'paymentMethods' => [
                ['label' => 'Efectivo', 'value' => 'cash'],
                ['label' => 'Transferencia', 'value' => 'transfer']
            ]
        ]);
    }
    /**
     * Registra un pago adicional para una venta existente.
     * Actualiza el saldo (balance) y el estado de pago (payment_status) de la venta.
     * @param  \Illuminate\Http\Request  $request Monto, fecha y método de pago.
     * @param  \App\Models\Sale  $sale Instancia de la venta a pagar.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'document_type' => 'required|in:factura,boleta,nota_venta',
            'sale_date' => 'required|date',
            'due_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'payment_method' => 'nullable|in:efectivo,tarjeta,transferencia,cheque,otro',
            'payment_amount' => 'nullable|numeric|min:0',
            'payment_reference' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            /// Obtener el siguiente número de venta
            $serie = $validated['document_type'] === 'factura' ? 'F001' : 'B001';

            // AGREGAMOS withTrashed() para que considere las ventas anuladas en el conteo
            $lastSale = Sale::withTrashed() 
                ->where('company_id', auth()->user()->company_id)
                ->where('serie', $serie)
                ->orderBy(\Illuminate\Support\Facades\DB::raw('correlative::INTEGER'), 'DESC')
                ->first();

            $correlative = $lastSale ? $lastSale->correlative + 1 : 1;
            $saleNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

            // Calcular los totales de la venta
            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                // 1. Buscamos el producto y validamos stock (Lo que ya tenías)
                $product = Product::find($item['product_id']);
                $stockActual = ProductStock::where('product_id', $item['product_id'])->sum('quantity');
    
                $cantidadPedida = floatval($item['quantity']);
                $stockActual = floatval($stockActual);

                \Log::info("Validando Stock: {$product->name} - Disponible: {$stockActual} - Pedido: {$cantidadPedida}");

                if ($stockActual < $cantidadPedida) {
                    throw new \Exception("¡STOCK INSUFICIENTE! El producto {$product->name} solo tiene {$stockActual} unidades disponibles.");
                }

                // 2. Cálculos de precios (Lo que ya tenías)
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $discountPercentage = $item['discount_percentage'] ?? 0;
                $discountAmount = $unitPrice * $quantity * ($discountPercentage / 100);
                $itemSubtotal = ($unitPrice * $quantity) - $discountAmount;

                $subtotal += $itemSubtotal;

                // --- EL CORAZÓN DE LA SOLUCIÓN (Lo que faltaba) ---
    
                // A. Restamos del total general en la tabla 'products'
                $product->decrement('total_stock', $quantity);

                // B. Restamos de la bodega específica (Asegúrate de tener warehouse_id en el request)
                $warehouseId = $validated['warehouse_id'] ?? 1; // Usamos 1 por defecto si no viene
                $warehouseStock = ProductStock::where('product_id', $product->id)
                    ->where('warehouse_id', $warehouseId)
                    ->first();

                if ($warehouseStock) {
                    $warehouseStock->decrement('quantity', $quantity);
                    \Log::info("Stock restado en bodega {$warehouseId} para {$product->name}: -{$quantity}");
                }
                // --------------------------------------------------   
                $itemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_percentage' => $discountPercentage,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                ];
            }
            // Aplicar descuento general a la venta
            $generalDiscount = $validated['discount_amount'] ?? 0;
            $subtotalAfterDiscount = $subtotal - $generalDiscount;

            // Calcular impuestos sobre el subtotal
            $taxRate = $validated['tax_rate'];
            $taxAmount = $subtotalAfterDiscount * ($taxRate / 100);
            $total = $subtotalAfterDiscount + $taxAmount;

            // Calcular el impuesto por cada item
            foreach ($itemsData as &$item) {
                $itemTaxAmount = $item['subtotal'] * ($taxRate / 100);
                $item['tax_amount'] = $itemTaxAmount;
                $item['total'] = $item['subtotal'] + $itemTaxAmount;
            }

            // Crear el registro de la venta
            $sale = Sale::create([
                'company_id' => auth()->user()->company_id,
                'customer_id' => $validated['customer_id'],
                'user_id' => auth()->id(),
                'sale_number' => $saleNumber,
                'document_type' => $validated['document_type'],
                'serie' => $serie,
                'correlative' => $correlative,
                'sale_date' => $validated['sale_date'],
                'due_date' => $validated['due_date'],
                'payment_status' => 'pending',
                'subtotal' => $subtotal,
                'discount_amount' => $generalDiscount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'paid_amount' => 0,
                'balance' => $total,
                'notes' => $validated['notes'],
                'status' => 'confirmed',
            ]);

            // Crear los items (líneas) de la venta
            foreach ($itemsData as $itemData) {
                $itemData['sale_id'] = $sale->id;
                SaleItem::create($itemData);

                // ACTUALIZACIÓN DE INGENIERÍA:
                // Buscamos el stock solo por product_id (que es como lo tienes en la DB)
                $productStock = ProductStock::where('product_id', $itemData['product_id'])->first();

                if ($productStock) {
                    // 1. Guardamos el stock que había ANTES de la venta
                    $stockAnterior = $productStock->quantity;
    
                    // 2. Realizamos el descuento físico
                    $productStock->decrement('quantity', $itemData['quantity']);
    
                    // 3. Calculamos el stock que queda DESPUÉS
                    $stockNuevo = $productStock->quantity;

                    // 4. Registramos el movimiento con TODOS los campos obligatorios
                    \App\Models\InventoryMovement::create([
                    'company_id' => auth()->user()->company_id,
                    'product_id' => $itemData['product_id'],
                    'warehouse_id' => $productStock->warehouse_id,
                    'type' => 'salida',
                    'quantity' => $itemData['quantity'],
                    'previous_stock' => $stockAnterior, // ¡Campo vital!
                    'new_stock' => $stockNuevo,      // ¡Campo vital!
                    'reference' => 'Venta ' . $sale->sale_number,
                    'user_id' => auth()->id(),
                    ]);
                }
        }

            // Registrar el pago inicial si fue proporcionado
            if ($request->filled('payment_amount') && $validated['payment_amount'] > 0) {
                $this->registerPayment($sale, $validated);
            }

            // Enviar notificación de nueva venta
            $usersToNotify = User::permission('sales.view')
                ->where('company_id', $sale->company_id)
                ->get();
                
            Notification::send($usersToNotify, new NewSaleNotification($sale));

            // Si hay saldo pendiente, notificar también
            if ($sale->balance > 0) {
                $accountants = User::role(['Contador', 'Gerente'])
                    ->where('company_id', $sale->company_id)
                    ->get();
                    
                if ($accountants->count() > 0) {
                    Notification::send($accountants, new PaymentPendingNotification($sale));
                }
            }

            DB::commit();

            return redirect()->route('sales.show', $sale->id)
                ->with('success', 'Venta creada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
    
            // Usamos redirect()->back() asegurando que la sesión guarde el error
            // Añadimos 'withErrors' para que Inertia sepa que la petición NO fue exitosa
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
        
    }
    /**
     * Muestra el detalle completo de una venta específica.
     * @param  \App\Models\Sale  $sale Instancia de la venta inyectada por Route Model Binding.
     * @return \Inertia\Response Renderiza la vista Sales/Show con relaciones cargadas.
     */
    public function show(Sale $sale)
    {
            $sale->load(['customer', 'user', 'items.product', 'payments.user']);

            return Inertia::render('Sales/Show', [
            'sale' => $sale,
            ]);
    }
   /**
     * Registra un pago adicional para una venta existente.
     * @param  \Illuminate\Http\Request  $request Datos del pago (monto, fecha, método).
     * @param  \App\Models\Sale  $sale Instancia de la venta a la cual se le abona.
     * @return \Illuminate\Http\RedirectResponse Retorno con mensaje de éxito o error.
     */
    public function addPayment(Request $request, Sale $sale)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:efectivo,tarjeta,transferencia,cheque,otro',
            'amount' => 'required|numeric|min:0.01|max:' . $sale->balance,
            'payment_date' => 'required|date',
            'reference' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Obtener el siguiente número de pago
            $lastPayment = Payment::where('company_id', auth()->user()->company_id)
                ->orderBy('id', 'desc')
                ->first();
            
            $paymentNumber = 'PAY-' . str_pad(($lastPayment ? $lastPayment->id + 1 : 1), 8, '0', STR_PAD_LEFT);

            // Crear pago
            $payment = Payment::create([
                'company_id' => auth()->user()->company_id,
                'sale_id' => $sale->id,
                'user_id' => auth()->id(),
                'payment_number' => $paymentNumber,
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'amount' => $validated['amount'],
                'reference' => $validated['reference'],
                'notes' => $validated['notes'],
            ]);

            // Actualizar venta
            $sale->paid_amount += $validated['amount'];
            $sale->balance = $sale->total - $sale->paid_amount;

            // Actualizar estado de pago
            if ($sale->balance <= 0) {
                $sale->payment_status = 'paid';
            } elseif ($sale->paid_amount > 0) {
                $sale->payment_status = 'partial';
            }

            $sale->save();

            DB::commit();

            return back()->with('success', 'Pago registrado exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al registrar el pago: ' . $e->getMessage());
        }
    }
    /**
     * Realiza una búsqueda filtrada de productos activos para el módulo de ventas.
     * @param  \Illuminate\Http\Request  $request Query de búsqueda (nombre, SKU o código de barras).
     * @return \Illuminate\Http\JsonResponse Lista de productos con sus precios y stock actual sumado.
     */
    public function searchProducts(Request $request)
    {
        $search = $request->get('query', '');

        $products = Product::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->where(function($q) use ($search) {
                // Cambiamos 'like' por 'ilike' para que PostgreSQL encuentre todo
                $q->where('name', 'ilike', '%' . $search . '%')
                ->orWhere('sku', 'ilike', '%' . $search . '%')
                ->orWhere('barcode', 'ilike', '%' . $search . '%');
            })
            ->with('stock')
            ->limit(10)
            ->get()
            ->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'sale_price' => $product->sale_price,
                    // Calculamos el stock actual para que el frontend lo sepa
                    'stock' => $product->stock->sum('quantity') ?? 0,
                ];
            });

        return response()->json($products);
    }
    /**
     * Método interno para registrar un pago y actualizar el balance de la venta.
     * @param  \App\Models\Sale  $sale Instancia de la venta vinculada.
     * @param  array  $paymentData Datos procesados del pago.
     * @return \App\Models\Payment Instancia del pago creado.
     */
    private function registerPayment($sale, $paymentData)
    {
        $lastPayment = Payment::where('company_id', auth()->user()->company_id)
            ->orderBy('id', 'desc')
            ->first();
        
        $paymentNumber = 'PAY-' . str_pad(($lastPayment ? $lastPayment->id + 1 : 1), 8, '0', STR_PAD_LEFT);

        $payment = Payment::create([
            'company_id' => auth()->user()->company_id,
            'sale_id' => $sale->id,
            'user_id' => auth()->id(),
            'payment_number' => $paymentNumber,
            'payment_date' => $paymentData['sale_date'],
            'payment_method' => $paymentData['payment_method'],
            'amount' => $paymentData['payment_amount'],
            'reference' => $paymentData['payment_reference'] ?? null,
        ]);

        // Actualizar venta
        $sale->paid_amount = $paymentData['payment_amount'];
        $sale->balance = $sale->total - $sale->paid_amount;

        if ($sale->balance <= 0) {
            $sale->payment_status = 'paid';
        } elseif ($sale->paid_amount > 0) {
            $sale->payment_status = 'partial';
        }

        $sale->save();

        return $payment;
    }
    /**
     * Realiza la anulación lógica de una venta (Soft Delete).
     * Restaura el stock en las tablas 'products' y 'product_stocks', registra 
     * el movimiento en el log de actividad y marca la venta como eliminada.
     * @param  \App\Models\Sale  $sale Instancia de la venta a anular.
     * @param  \Illuminate\Http\Request  $request Datos para el log (IP, User Agent).
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception Si ocurre un error en la restauración de stock.
     */
    public function destroy(Sale $sale, Request $request)
    {
        // Iniciamos la transacción: Todo o nada.
        DB::beginTransaction();

        try {
            // 1. Registro de Actividad antes de alterar los datos
            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'delete',
                'module' => 'sales',
                'description' => "Venta #{$sale->id} anulada. Cliente: {$sale->customer->name}",
                'old_values' => $sale->load('items.product')->toArray(), // Guardamos el detalle de lo que se anuló
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // 2. Lógica de Negocio: Devolver el stock a los productos
            // Asumiendo que tienes una relación 'details' o 'items' en tu modelo Sale
            // Usamos 'items' porque así se llama en tu modelo Sale.php
            // Dentro del foreach en SaleController@destroy
            foreach ($sale->items as $item) { 
                $product = $item->product;

                if ($product) {
                    // 1. Actualizamos la tabla 'products' (lo que ya tenías)
                    $product->increment('total_stock', $item->quantity);

                    // 2. NUEVO: Actualizamos la tabla de 'bodegas' (stocks)
                    // Buscamos el registro de stock para este producto y la bodega de la venta
                    $warehouseStock = $product->stocks()->where('warehouse_id', $sale->warehouse_id ?? 1)->first();

                    if ($warehouseStock) {
                        $warehouseStock->increment('quantity', $item->quantity);
                    }
                    Log::info("Stock restaurado en bodega para {$product->name}: +{$item->quantity}");
                }
            }
            // 3. Eliminación lógica (Soft Delete)
            $sale->delete();

            // Si todo el ciclo (Log -> Stock -> Delete) salió bien, guardamos cambios
            DB::commit();

            return redirect()->route('sales.index')
                ->with('success', 'Venta anulada correctamente. El stock ha sido restaurado.');

        } catch (\Exception $e) {
            // Si algo falla, el stock no se toca y el log no se crea
            DB::rollBack();

            Log::error("Error crítico al anular venta ID {$sale->id}: " . $e->getMessage());

            return redirect()->route('sales.index')
                ->with('error', 'No se pudo anular la venta. Error técnico: ' . $e->getMessage());
        }
    }
}
