<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\ProductStock;
use App\Models\InventoryMovement;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\AccountPayable;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
/**
 * Controlador de Inteligencia de Negocios y Reportes.
 * Gestiona la generación de estadísticas en tiempo real, reportes de inventario 
 * valorizado, análisis de rentabilidad, cuentas por cobrar/pagar y exportaciones 
 * legales en formato PDF.
 */
class ReportController extends Controller
{
    /**
     * Genera el análisis de ventas con KPIs y tops de productos/clientes.
     * * @param  \Illuminate\Http\Request  $request Periodo y rango de fechas.
     * @return \Inertia\Response Vista Reports/Sales con datos agrupados.
     */
    public function sales(Request $request)
    {
        $period = $request->get('period', 'monthly'); // daily, monthly, yearly
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now()->endOfMonth();

        $query = Sale::with(['customer', 'user'])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate]);

        $sales = $query->orderBy('sale_date', 'desc')->get();

        // Agrupar por período
        $groupedSales = $this->groupSalesByPeriod($sales, $period);

        // KPIs
        $stats = [
            'total_sales' => $sales->sum('total'),
            'total_transactions' => $sales->count(),
            'average_ticket' => $sales->count() > 0 ? $sales->sum('total') / $sales->count() : 0,
            'total_paid' => $sales->sum('paid_amount'),
            'total_pending' => $sales->sum('balance'),
        ];

        // Top productos
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', Auth::user()->company_id)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->select(
                'products.name',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total) as total_amount')
            )
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        // Top clientes
        $topCustomers = Sale::with('customer')
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->select('customer_id', DB::raw('SUM(total) as total_amount'), DB::raw('COUNT(*) as total_sales'))
            ->groupBy('customer_id')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        return Inertia::render('Reports/Sales', [
            'sales' => $sales,
            'groupedSales' => $groupedSales,
            'stats' => $stats,
            'topProducts' => $topProducts,
            'topCustomers' => $topCustomers,
            'filters' => [
                'period' => $period,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ]);
    }
    /**
     * Genera y exporta un reporte de ventas en formato PDF.
     * * Recupera las ventas filtradas por rango de fechas e incluye la información
     * de clientes, incluso si han sido eliminados del sistema (Soft Deleted),
     * para garantizar la integridad histórica del reporte.
     *
     * @param  \Illuminate\Http\Request  $request Filtros de fecha (date_from, date_to).
     * @return \Illuminate\Http\Response Descarga del archivo PDF generado.
     */
    public function exportSalesPDF(Request $request)
    {
        // Cargamos la relación customer incluyendo los registros con SoftDelete
        $query = Sale::with(['customer' => function($query) {
                $query->withTrashed();
            }])
            ->where('company_id', auth()->user()->company_id);

        // Filtros por fecha
        if ($request->filled('date_from')) {
            $query->whereDate('sale_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('sale_date', '<=', $request->date_to);
        }

        $sales = $query->orderBy('sale_date', 'desc')->get();
        
        // Cálculo del total general para el pie de página del reporte
        $total_amount = $sales->sum('total');
        
        // Carga de vista y generación del PDF
        $pdf = Pdf::loadView('reports.sales_pdf', compact('sales', 'total_amount'));
    
        return $pdf->download('reporte_ventas_' . now()->format('d-m-Y') . '.pdf');
    }
    /**
     * Exporta el listado de órdenes de compra a PDF.
     * @param  \Illuminate\Http\Request  $request Rango de fechas.
     * @return \Illuminate\Http\Response Descarga del PDF 'reporte_compras_dd-mm-yyyy.pdf'.
     */
    public function exportPurchasesPDF(Request $request)
    {
        // Cambiamos Purchase por PurchaseOrder que es el que reconoce tu sistema
        $query = \App\Models\PurchaseOrder::with('supplier')
            ->where('company_id', auth()->user()->company_id);

        if ($request->filled('date_from')) {
            $query->whereDate('purchase_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('purchase_date', '<=', $request->date_to);
        }
        $purchases = $query->latest()->get();
        $total_amount = $purchases->sum('total');

        $pdf = Pdf::loadView('reports.purchase_pdf', compact('purchases', 'total_amount'));
        return $pdf->download('reporte_compras_' . now()->format('d-m-Y') . '.pdf');
    }
    /**
     * Genera el reporte de inventario valorizado actual en PDF.
     * @return \Illuminate\Http\Response Descarga del PDF 'inventario_valorizado_dd-mm-yyyy.pdf'.
     */
    public function exportInventoryPDF() 
    {
        // Obtenemos los productos con su stock actual
        $products = \App\Models\Product::with('stocks')
            ->where('company_id', auth()->user()->company_id)
            ->get();

        // Calculamos el valor total del inventario (Stock * Costo)
        $inventory_value = $products->sum(fn($p) => $p->stocks->sum('quantity') * $p->cost_price);

        $pdf = Pdf::loadView('reports.inventory_pdf', compact('products', 'inventory_value'));
        return $pdf->download('inventario_valorizado_' . now()->format('d-m-Y') . '.pdf');
    }
    /**
     * Genera el reporte de órdenes de compra con KPIs y tops de proveedores/productos.
     * @param  \Illuminate\Http\Request  $request Rango de fechas.
     * @return \Inertia\Response Vista Reports/Purchases con datos y KPIs.
     */  
    public function purchases(Request $request)
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now()->endOfMonth();

        $purchases = PurchaseOrder::with(['supplier', 'user', 'warehouse'])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->orderBy('purchase_date', 'desc')
            ->get();

        // KPIs
        $stats = [
            'total_purchases' => $purchases->sum('total'),
            'total_orders' => $purchases->count(),
            'total_paid' => $purchases->sum('paid_amount'),
            'total_pending' => $purchases->sum('balance'),
            'average_order' => $purchases->count() > 0 ? $purchases->sum('total') / $purchases->count() : 0,
        ];

        // Top proveedores
        $topSuppliers = PurchaseOrder::with('supplier')
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->select('supplier_id', DB::raw('SUM(total) as total_amount'), DB::raw('COUNT(*) as total_orders'))
            ->groupBy('supplier_id')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        // Top productos comprados
        $topProducts = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->where('purchase_orders.company_id', Auth::user()->company_id)
            ->where('purchase_orders.status', 'confirmed')
            ->whereBetween('purchase_orders.purchase_date', [$startDate, $endDate])
            ->select(
                'products.name',
                DB::raw('SUM(purchase_order_items.quantity) as total_quantity'),
                DB::raw('SUM(purchase_order_items.total) as total_amount')
            )
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        return Inertia::render('Reports/Purchases', [
            'purchases' => $purchases,
            'stats' => $stats,
            'topSuppliers' => $topSuppliers,
            'topProducts' => $topProducts,
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ]);
    }
    /**
     * Genera el reporte de inventario valorizado actual.
     * @param  \Illuminate\Http\Request  $request warehouse_id (opcional).
     * @return \Inertia\Response Vista Reports/Inventory con datos y KPIs.
     */
    public function inventory(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');

        $query = ProductStock::with(['product', 'warehouse'])
            ->whereHas('product', function($q) {
                $q->where('company_id', Auth::user()->company_id);
            });

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $stocks = $query->get();

        $inventoryReport = $stocks->map(function($stock) {
            $product = $stock->product;
            $costValue = $stock->quantity * $product->cost_price;
            $saleValue = $stock->quantity * $product->sale_price;
            $potentialProfit = $saleValue - $costValue;

            return [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category ? $product->category->name : 'Sin categoría',
                'warehouse' => $stock->warehouse->name,
                'quantity' => $stock->quantity,
                'min_stock' => $stock->min_stock,
                'cost_price' => $product->cost_price,
                'sale_price' => $product->sale_price,
                'cost_value' => $costValue,
                'sale_value' => $saleValue,
                'potential_profit' => $potentialProfit,
                'stock_status' => $stock->quantity <= $stock->min_stock ? 'low' : 'normal',
            ];
        });

        // KPIs
        $stats = [
            'total_products' => $inventoryReport->count(),
            'total_cost_value' => $inventoryReport->sum('cost_value'),
            'total_sale_value' => $inventoryReport->sum('sale_value'),
            'total_potential_profit' => $inventoryReport->sum('potential_profit'),
            'low_stock_products' => $inventoryReport->where('stock_status', 'low')->count(),
        ];

        $warehouses = Warehouse::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name')
            ->get();

        return Inertia::render('Reports/Inventory', [
            'inventory' => $inventoryReport,
            'stats' => $stats,
            'warehouses' => $warehouses,
            'filters' => [
                'warehouse_id' => $warehouseId,
            ],
        ]);
    }

    /**
     * Genera el Kardex (historial de movimientos) de un producto específico.
     * @param  \Illuminate\Http\Request  $request product_id, warehouse_id y fechas.
     * @return \Inertia\Response Detalle cronológico de entradas, salidas y saldos.
     */
    public function kardex(Request $request)
    {
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->subMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now();

        if (!$productId) {
            // Si no hay producto seleccionado, mostrar lista de productos
            $products = Product::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)
                ->select('id', 'sku', 'name')
                ->get();

            $warehouses = Warehouse::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)
                ->select('id', 'name')
                ->get();

            return Inertia::render('Reports/Kardex', [
                'products' => $products,
                'warehouses' => $warehouses,
                'movements' => [],
                'product' => null,
                'filters' => [
                    'product_id' => null,
                    'warehouse_id' => null,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                ],
            ]);
        }

        $product = Product::with('category')->findOrFail($productId);

        $query = InventoryMovement::with(['warehouse', 'user'])
            ->where('company_id', Auth::user()->company_id)
            ->where('product_id', $productId)
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $movements = $query->orderBy('created_at', 'asc')->get();

        // Calcular saldos
        $kardexData = [];
        $balance = 0;

        foreach ($movements as $movement) {
            if ($movement->type === 'entrada') {
                $balance += $movement->quantity;
            } else {
                $balance -= $movement->quantity;
            }

            $kardexData[] = [
                'date' => $movement->created_at,
                'type' => $movement->type,
                'reference' => $movement->reference_type . ' #' . $movement->reference_id,
                'warehouse' => $movement->warehouse->name,
                'quantity_in' => $movement->type === 'entrada' ? $movement->quantity : 0,
                'quantity_out' => $movement->type === 'salida' ? $movement->quantity : 0,
                'balance' => $balance,
                'notes' => $movement->notes,
                'user' => $movement->user->name,
            ];
        }

        $products = Product::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'sku', 'name')
            ->get();

        $warehouses = Warehouse::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name')
            ->get();

        return Inertia::render('Reports/Kardex', [
            'product' => $product,
            'products' => $products,
            'warehouses' => $warehouses,
            'movements' => $kardexData,
            'filters' => [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Calcula la rentabilidad del negocio (Ventas vs Costos vs Gastos).
     * @param  \Illuminate\Http\Request  $request Rango de fechas del ejercicio.
     * @return \Inertia\Response Estadísticas de Margen Bruto y Utilidad Neta.
     */
    public function profitability(Request $request)
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now()->endOfMonth();

        // Ventas
        $sales = Sale::where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->sum('total');

        $salesCost = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', Auth::user()->company_id)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->sum(DB::raw('sale_items.quantity * products.cost_price'));

        // Compras
        $purchases = PurchaseOrder::where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('total');

        // Gastos
        $expenses = DB::table('expenses')
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'active')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('total');

        // Cálculos
        $grossProfit = $sales - $salesCost;
        $netProfit = $grossProfit - $expenses;
        $profitMargin = ($sales > 0 && $grossProfit > 0) ? ($grossProfit / $sales) * 100 : 0;

        // Utilidad por producto
        $productProfitability = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', Auth::user()->company_id)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->select(
                'products.name',
                'products.sku',
                DB::raw('SUM(sale_items.quantity) as quantity_sold'),
                DB::raw('SUM(sale_items.total) as total_sales'),
                DB::raw('SUM(sale_items.quantity * products.cost_price) as total_cost'),
                DB::raw('SUM(sale_items.total) - SUM(sale_items.quantity * products.cost_price) as profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('profit', 'desc')
            ->get();

        return Inertia::render('Reports/Profitability', [
            'stats' => [
                'sales' => (float) $sales,
                'sales_cost' => (float) $salesCost,
                'gross_profit' => (float) $grossProfit,
                'purchases' => (float) $purchases,
                'expenses' => (float) $expenses,
                'net_profit' => (float) $netProfit,
                'profit_margin' => (float) $profitMargin,
            ],
            'productProfitability' => $productProfitability,
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Análisis de Cuentas por Cobrar con reporte de antigüedad de deuda (Aging).
     * @param  \Illuminate\Http\Request  $request Estado (all, pending, overdue).
     * @return \Inertia\Response Listado de facturas pendientes con clasificación por días.
     */
    public function accountsReceivable(Request $request)
    {
        $status = $request->get('status', 'all'); // all, pending, overdue

        $query = Sale::with(['customer', 'user'])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->where('balance', '>', 0);

        if ($status === 'overdue') {
            $query->where('due_date', '<', now());
        }

        $receivables = $query->orderBy('due_date', 'asc')->get();

        // KPIs
        $stats = [
            'total_receivable' => $receivables->sum('balance'),
            'overdue_amount' => $receivables->where('due_date', '<', now())->sum('balance'),
            'current_amount' => $receivables->where('due_date', '>=', now())->sum('balance'),
            'total_invoices' => $receivables->count(),
        ];

        // Aging (antigüedad de deuda)
        $aging = [
            'current' => $receivables->where('due_date', '>=', now())->sum('balance'),
            '1_30_days' => $receivables->whereBetween('due_date', [now()->subDays(30), now()->subDays(1)])->sum('balance'),
            '31_60_days' => $receivables->whereBetween('due_date', [now()->subDays(60), now()->subDays(31)])->sum('balance'),
            '61_90_days' => $receivables->whereBetween('due_date', [now()->subDays(90), now()->subDays(61)])->sum('balance'),
            'over_90_days' => $receivables->where('due_date', '<', now()->subDays(90))->sum('balance'),
        ];

        return Inertia::render('Reports/AccountsReceivable', [
            'receivables' => $receivables,
            'stats' => $stats,
            'aging' => $aging,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }
    /**
     * Análisis de Cuentas por Pagar con reporte de antigüedad de deuda (Aging).
     * @param  \Illuminate\Http\Request  $request Estado (all, pending, overdue).
     * @return \Inertia\Response Listado de cuentas por pagar con clasificación por días.
     */
    public function accountsPayable(Request $request)
    {
        $status = $request->get('status', 'all'); // all, pending, overdue

        $query = AccountPayable::with(['supplier', 'user'])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'active')
            ->where('balance', '>', 0);

        if ($status === 'overdue') {
            $query->where('due_date', '<', now());
        }

        $payables = $query->orderBy('due_date', 'asc')->get();

        // KPIs
        $stats = [
            'total_payable' => $payables->sum('balance'),
            'overdue_amount' => $payables->where('due_date', '<', now())->sum('balance'),
            'current_amount' => $payables->where('due_date', '>=', now())->sum('balance'),
            'total_accounts' => $payables->count(),
        ];

        // Aging (antigüedad de deuda)
        $aging = [
            'current' => $payables->where('due_date', '>=', now())->sum('balance'),
            '1_30_days' => $payables->whereBetween('due_date', [now()->subDays(30), now()->subDays(1)])->sum('balance'),
            '31_60_days' => $payables->whereBetween('due_date', [now()->subDays(60), now()->subDays(31)])->sum('balance'),
            '61_90_days' => $payables->whereBetween('due_date', [now()->subDays(90), now()->subDays(61)])->sum('balance'),
            'over_90_days' => $payables->where('due_date', '<', now()->subDays(90))->sum('balance'),
        ];

        return Inertia::render('Reports/AccountsPayable', [
            'payables' => $payables,
            'stats' => $stats,
            'aging' => $aging,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }
    /**
     * Clasifica las ventas en grupos temporales para gráficas.
     * @param  \Illuminate\Support\Collection $sales Colección de modelos Sale.
     * @param  string $period Tipo de agrupación (daily, monthly, yearly).
     * @return \Illuminate\Support\Collection Ventas sumadas por periodo.
     */
    private function groupSalesByPeriod($sales, $period)
    {
        switch ($period) {
            case 'daily':
                return $sales->groupBy(function($sale) {
                    return $sale->sale_date->format('Y-m-d');
                })->map(function($group) {
                    return [
                        'total' => $group->sum('total'),
                        'count' => $group->count(),
                    ];
                });
            
            case 'monthly':
                return $sales->groupBy(function($sale) {
                    return $sale->sale_date->format('Y-m');
                })->map(function($group) {
                    return [
                        'total' => $group->sum('total'),
                        'count' => $group->count(),
                    ];
                });
            
            case 'yearly':
                return $sales->groupBy(function($sale) {
                    return $sale->sale_date->format('Y');
                })->map(function($group) {
                    return [
                        'total' => $group->sum('total'),
                        'count' => $group->count(),
                    ];
                });
            
            default:
                return collect();
        }
    }
    /**
     * Muestra el dashboard principal de reportes.
     * Sirve como punto de entrada para que el usuario seleccione entre los 
     * diferentes módulos de análisis (Ventas, Compras, Inventario, etc.).
     * @return \Inertia\Response Renderiza la vista Reports/Index.
     */
    public function index()
    {
        return Inertia::render('Reports/Index');
    }
}
