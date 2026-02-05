<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStock;
use App\Services\PromotionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class SaleController extends Controller
{   
    protected PromotionService $promotionService;

    public function __construct(PromotionService $promotionService)
    {
        $this->promotionService = $promotionService;
    }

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

    public function create()
    {
        $customers = Customer::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number', 'email')
            ->get();

        $promotion = $this->promotionService->obtenerPromocionActiva();

        return Inertia::render('Sales/Create', [
            'customers' => $customers,
            'promotion' => $promotion ? [
                'id' => $promotion->id,
                'nombre' => $promotion->nombre,
                'tipo' => $promotion->tipo,
                'descuento' => $promotion->descuento,
                'fecha_fin' => $promotion->fecha_fin->format('Y-m-d'),
            ] : null,
        ]);
    }

   public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'document_type' => 'required|in:factura,boleta,nota_venta',
            'sale_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:sale_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.promotion_discount' => 'nullable|integer|min:0',
            'discount_amount' => 'nullable|integer|min:0',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'payment_method' => 'nullable|in:efectivo,tarjeta,transferencia,cheque,otro',
            'payment_amount' => 'nullable|integer|min:0',
            'payment_reference' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Obtener el siguiente número de venta
            $serie = $validated['document_type'] === 'factura' ? 'F001' : 'B001';
            $lastSale = Sale::where('company_id', auth()->user()->company_id)
                ->where('serie', $serie)
                ->orderBy('correlative', 'desc')
                ->first();

            $correlative = $lastSale ? $lastSale->correlative + 1 : 1;
            $saleNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

            // Calcular los totales de la venta
            $subtotal = 0;
            $itemsData = [];
            $promotionDiscountTotal = 0;

            foreach ($validated['items'] as $item) {
                $product = Product::where('id', $item['product_id'])
                    ->where('company_id', auth()->user()->company_id)
                    ->firstOrFail();

                // Validar stock disponible solo si el producto controla stock
                if ($product->track_stock) {
                    $stockTable = (new ProductStock())->getTable();
                    $stockQuery = ProductStock::where('product_id', $product->id);
                    if (Schema::hasColumn($stockTable, 'reserved')) {
                        $availableStock = (int) $stockQuery
                            ->selectRaw('COALESCE(SUM(quantity - reserved), 0) AS available')
                            ->value('available');
                    } else {
                        $availableStock = (int) $stockQuery->sum('quantity');
                    }

                    if ($availableStock < $item['quantity']) {
                        throw new \Exception("Stock insuficiente para {$product->name}");
                    }
                }

                $quantity = (int) round($item['quantity']);
                $unitPrice = (int) round($item['unit_price']);
                // Calcular descuento manual por ítem
                $discountPercentage = $item['discount_percentage'] ?? 0;
                $manualDiscount = (int) round(($unitPrice * $quantity) * ($discountPercentage / 100));
                // Descuento de promoción calculado en backend (por ítem)
                $promotionDiscount = $this->promotionService->calcularDescuentoVenta($unitPrice, $quantity);
                // Calcular descuento total por ítem
                $itemTotal = $unitPrice * $quantity;
                $totalItemDiscount = $manualDiscount + $promotionDiscount;
                $totalItemDiscount = min($totalItemDiscount, $itemTotal);
                $itemSubtotal = $itemTotal - $totalItemDiscount;
                $subtotal += $itemSubtotal;

                $promotionDiscountTotal += $promotionDiscount;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_percentage' => $discountPercentage,
                    'discount_amount' => $totalItemDiscount,
                    'subtotal' => $itemSubtotal,
                ];
            }

            // Aplicar descuento general a la venta
            $generalDiscount = (int) round($validated['discount_amount'] ?? 0);
            $generalDiscount = min($generalDiscount, $subtotal);
            $subtotalAfterDiscount = $subtotal - $generalDiscount;

            // Calcular impuestos sobre el subtotal
            $taxRate = $validated['tax_rate'];
            $taxAmount = (int) round($subtotalAfterDiscount * ($taxRate / 100));
            $total = $subtotalAfterDiscount + $taxAmount;

            // Calcular el impuesto por cada item
            foreach ($itemsData as &$item) {
                $itemTaxAmount = (int) round($item['subtotal'] * ($taxRate / 100));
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
                'discount_amount' => $generalDiscount + $promotionDiscountTotal,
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

                // Actualizar el stock del producto en inventario (descontar por filas)
                if ($product->track_stock) {
                    $remaining = (int) $itemData['quantity'];
                    $stocks = ProductStock::where('product_id', $itemData['product_id'])
                        ->orderBy('quantity', 'desc')
                        ->get();

                    foreach ($stocks as $stock) {
                        if ($remaining <= 0) {
                            break;
                        }

                        $deduct = min($stock->quantity, $remaining);
                        if ($deduct > 0) {
                            $stock->decrement('quantity', $deduct);
                            $remaining -= $deduct;
                        }
                    }
                }
            }

            // Registrar el pago inicial si fue proporcionado
            if ($request->filled('payment_amount') && $validated['payment_amount'] > 0) {
                $this->registerPayment($sale, $validated);
            }

            DB::commit();

            return redirect()->route('sales.show', $sale->id)
                ->with('success', 'Venta creada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al crear la venta: ' . $e->getMessage());
        }
    }


    public function show(Sale $sale)
    {
        $sale->load(['customer', 'user', 'items.product', 'payments.user']);

        return Inertia::render('Sales/Show', [
            'sale' => $sale,
        ]);
    }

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

    public function searchProducts(Request $request)
    {
        $search = $request->get('query', '');
        $companyId = auth()->user()->company_id;

        $products = Product::where(function ($q) use ($companyId) {
                if ($companyId) {
                    $q->where('company_id', $companyId)
                      ->orWhereNull('company_id');
                } else {
                    $q->whereNull('company_id');
                }
            })
            ->where('is_active', true)
            ->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('sku', 'like', '%' . $search . '%')
                  ->orWhere('barcode', 'like', '%' . $search . '%');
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
                    'stock' => $product->stock->sum('quantity') ?? 0,
                ];
            });

        return response()->json($products);
    }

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
}
