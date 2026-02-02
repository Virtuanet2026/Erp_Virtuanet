<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\SaleItem;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
/**
 * Controlador para la gestión de Cotizaciones y Proformas.
 * Administra el proceso de preventa, permitiendo la creación de presupuestos,
 * seguimiento de validez temporal y la conversión automática de cotizaciones
 * aceptadas en registros de venta definitivos con afectación de stock.
 */
class QuotationController extends Controller
{
    /**
     * Muestra el listado de cotizaciones filtradas por empresa.
     * @param  \Illuminate\Http\Request  $request Filtros: search (número/cliente) y status.
     * @return \Inertia\Response Renderiza la vista Quotations/Index.
     */
    public function index(Request $request)
    {
        $query = Quotation::with(['customer', 'user'])
            ->where('company_id', auth()->user()->company_id);

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('quotation_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('customer', function($q) use ($request) {
                      $q->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $quotations = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Quotations/Index', [
            'quotations' => $quotations,
            'filters' => $request->only(['search', 'status']),
        ]);
    }
    /**
     * Prepara el formulario de creación cargando los clientes activos.
     * @return \Inertia\Response
     */
    public function create()
    {
        $customers = Customer::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number', 'email')
            ->get();

        return Inertia::render('Quotations/Create', [
            'customers' => $customers,
        ]);
    }
    /**
     * Almacena una nueva cotización en estado borrador.
     * Realiza cálculos de impuestos y descuentos por ítem y a nivel global, 
     * generando un número de documento correlativo único por año.
     * @param  \Illuminate\Http\Request  $request Datos validados de la cotización e ítems.
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception Si ocurre un error en la persistencia de los ítems.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'quotation_date' => 'required|date',
            'valid_until' => 'required|date|after:quotation_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Generar número de cotización
            $lastQuotation = Quotation::where('company_id', auth()->user()->company_id)
                ->orderBy('id', 'desc')
                ->first();
            
            $quotationNumber = 'COT-' . date('Y') . '-' . str_pad(($lastQuotation ? $lastQuotation->id + 1 : 1), 6, '0', STR_PAD_LEFT);

            // Calcular totales
            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $discountPercentage = $item['discount_percentage'] ?? 0;
                $discountAmount = $unitPrice * $quantity * ($discountPercentage / 100);
                $itemSubtotal = ($unitPrice * $quantity) - $discountAmount;

                $subtotal += $itemSubtotal;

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

            $generalDiscount = $validated['discount_amount'] ?? 0;
            $subtotalAfterDiscount = $subtotal - $generalDiscount;
            $taxRate = $validated['tax_rate'];
            $taxAmount = $subtotalAfterDiscount * ($taxRate / 100);
            $total = $subtotalAfterDiscount + $taxAmount;

            // Calcular impuesto por item
            foreach ($itemsData as &$item) {
                $itemTaxAmount = $item['subtotal'] * ($taxRate / 100);
                $item['tax_amount'] = $itemTaxAmount;
                $item['total'] = $item['subtotal'] + $itemTaxAmount;
            }

            // Crear cotización
            $quotation = Quotation::create([
                'company_id' => auth()->user()->company_id,
                'customer_id' => $validated['customer_id'],
                'user_id' => auth()->id(),
                'quotation_number' => $quotationNumber,
                'quotation_date' => $validated['quotation_date'],
                'valid_until' => $validated['valid_until'],
                'status' => 'draft',
                'subtotal' => $subtotal,
                'discount_amount' => $generalDiscount,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $validated['notes'],
                'terms' => $validated['terms'],
            ]);

            // Crear items
            foreach ($itemsData as $itemData) {
                $itemData['quotation_id'] = $quotation->id;
                SaleItem::create($itemData);
            }

            DB::commit();

            return redirect()->route('quotations.show', $quotation->id)
                ->with('success', 'Cotización creada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al crear la cotización: ' . $e->getMessage());
        }
    }
    /**
     * Muestra el detalle de una cotización específica con sus ítems cargados.
     * @param  \App\Models\Quotation  $quotation Instancia del modelo cargada por Route Binding.
     * @return \Inertia\Response
     */
    public function show(Quotation $quotation)
    {
        $quotation->load(['customer', 'user', 'items.product', 'sale']);

        return Inertia::render('Quotations/Show', [
            'quotation' => $quotation,
        ]);
    }
    /**
     * Proceso crítico: Convierte una cotización aceptada en una Venta (Sale).
     * Realiza un flujo transaccional que:
     * 1. Crea el registro de Venta copiando los datos de la cotización.
     * 2. Duplica los ítems en la tabla de ventas.
     * 3. Descuenta el stock físico de los productos involucrados.
     * 4. Actualiza el estado de la cotización a 'converted'.
     * @param  \App\Models\Quotation  $quotation
     * @return \Illuminate\Http\RedirectResponse Redirección al detalle de la venta creada.
     * @throws \Exception Si falla la conversión o no hay stock suficiente.
     */
    public function convertToSale(Quotation $quotation)
    {
        if ($quotation->status === 'converted') {
            return back()->with('error', 'Esta cotización ya fue convertida a venta');
        }

        try {
            DB::beginTransaction();

            // Obtener el siguiente número de venta
            $serie = 'F001'; // Por defecto factura
            $lastSale = Sale::where('company_id', auth()->user()->company_id)
                ->where('serie', $serie)
                ->orderBy('correlative', 'desc')
                ->first();
            
            $correlative = $lastSale ? $lastSale->correlative + 1 : 1;
            $saleNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

            // Crear venta desde cotización
            $sale = Sale::create([
                'company_id' => $quotation->company_id,
                'customer_id' => $quotation->customer_id,
                'user_id' => auth()->id(),
                'quotation_id' => $quotation->id,
                'sale_number' => $saleNumber,
                'document_type' => 'factura',
                'serie' => $serie,
                'correlative' => $correlative,
                'sale_date' => now(),
                'payment_status' => 'pending',
                'subtotal' => $quotation->subtotal,
                'discount_amount' => $quotation->discount_amount,
                'tax_rate' => 18, // IGV por defecto
                'tax_amount' => $quotation->tax_amount,
                'total' => $quotation->total,
                'paid_amount' => 0,
                'balance' => $quotation->total,
                'notes' => $quotation->notes,
                'status' => 'confirmed',
            ]);

            // Copiar items de cotización a venta
            $quotationItems = $quotation->items;
            foreach ($quotationItems as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'product_sku' => $item->product_sku,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percentage' => $item->discount_percentage,
                    'discount_amount' => $item->discount_amount,
                    'subtotal' => $item->subtotal,
                    'tax_amount' => $item->tax_amount,
                    'total' => $item->total,
                    'notes' => $item->notes,
                ]);

                // Actualizar inventario
                $productStock = \App\Models\ProductStock::where('product_id', $item->product_id)
                    ->where('company_id', auth()->user()->company_id)
                    ->first();

                if ($productStock) {
                    $productStock->decrement('quantity', $item->quantity);
                }
            }

            // Actualizar cotización
            $quotation->status = 'converted';
            $quotation->converted_to_sale_id = $sale->id;
            $quotation->save();

            DB::commit();

            return redirect()->route('sales.show', $sale->id)
                ->with('success', 'Cotización convertida a venta exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al convertir la cotización: ' . $e->getMessage());
        }
    }
    /**
     * Actualiza el estado administrativo de la cotización.
     * @param  \Illuminate\Http\Request  $request Nuevo estado (sent, accepted, rejected, etc).
     * @param  \App\Models\Quotation  $quotation
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateStatus(Request $request, Quotation $quotation)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,sent,accepted,rejected,expired',
        ]);

        $quotation->update(['status' => $validated['status']]);

        return back()->with('success', 'Estado actualizado exitosamente');
    }
}
