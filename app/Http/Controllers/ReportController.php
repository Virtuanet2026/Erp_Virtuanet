<?php

namespace App\Http\Controllers;

use App\Models\AccountPayable;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Services\BrandedReportExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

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
     *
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
     * @param  \Illuminate\Http\Request  $request  Filtros de fecha (date_from, date_to).
     * @return \Illuminate\Http\Response Descarga del archivo PDF generado.
     */
    public function exportSalesPDF(Request $request)
    {
        $report = $this->salesExportData($request);
        $pdf = Pdf::loadView('reports.branded_table_pdf', $report)
            ->setPaper('a4', 'landscape');

        return $pdf->download('reporte_ventas_'.now()->format('d-m-Y').'.pdf');
    }

    public function exportSalesExcel(Request $request, BrandedReportExporter $exporter)
    {
        $report = $this->salesExportData($request);

        return $exporter->download(
            'reporte_ventas_'.now()->format('d-m-Y').'.xlsx',
            $report['title'],
            $report['subtitle'],
            $report['columns'],
            $report['rows'],
            $report['summaries'],
            $report['company'],
        );
    }

    /**
     * Exporta el listado de órdenes de compra a PDF.
     *
     * @param  \Illuminate\Http\Request  $request  Rango de fechas.
     * @return \Illuminate\Http\Response Descarga del PDF 'reporte_compras_dd-mm-yyyy.pdf'.
     */
    public function exportPurchasesPDF(Request $request)
    {
        $report = $this->purchasesExportData($request);
        $pdf = Pdf::loadView('reports.branded_table_pdf', $report)
            ->setPaper('a4', 'landscape');

        return $pdf->download('reporte_compras_'.now()->format('d-m-Y').'.pdf');
    }

    public function exportPurchasesExcel(Request $request, BrandedReportExporter $exporter)
    {
        $report = $this->purchasesExportData($request);

        return $exporter->download(
            'reporte_compras_'.now()->format('d-m-Y').'.xlsx',
            $report['title'],
            $report['subtitle'],
            $report['columns'],
            $report['rows'],
            $report['summaries'],
            $report['company'],
        );
    }

    /**
     * Genera el reporte de inventario valorizado actual en PDF.
     *
     * @return \Illuminate\Http\Response Descarga del PDF 'inventario_valorizado_dd-mm-yyyy.pdf'.
     */
    public function exportInventoryPDF(Request $request)
    {
        $report = $this->inventoryExportData($request);
        $pdf = Pdf::loadView('reports.branded_table_pdf', $report)
            ->setPaper('a4', 'landscape');

        return $pdf->download('inventario_valorizado_'.now()->format('d-m-Y').'.pdf');
    }

    public function exportInventoryExcel(Request $request, BrandedReportExporter $exporter)
    {
        $report = $this->inventoryExportData($request);

        return $exporter->download(
            'inventario_valorizado_'.now()->format('d-m-Y').'.xlsx',
            $report['title'],
            $report['subtitle'],
            $report['columns'],
            $report['rows'],
            $report['summaries'],
            $report['company'],
        );
    }

    public function exportKardexPDF(Request $request)
    {
        return $this->downloadReportPDF(
            $this->kardexExportData($request),
            'kardex_'.now()->format('d-m-Y').'.pdf',
        );
    }

    public function exportKardexExcel(Request $request, BrandedReportExporter $exporter)
    {
        return $this->downloadReportExcel(
            $exporter,
            $this->kardexExportData($request),
            'kardex_'.now()->format('d-m-Y').'.xlsx',
        );
    }

    public function exportProfitabilityPDF(Request $request)
    {
        return $this->downloadReportPDF(
            $this->profitabilityExportData($request),
            'reporte_utilidades_'.now()->format('d-m-Y').'.pdf',
        );
    }

    public function exportProfitabilityExcel(Request $request, BrandedReportExporter $exporter)
    {
        return $this->downloadReportExcel(
            $exporter,
            $this->profitabilityExportData($request),
            'reporte_utilidades_'.now()->format('d-m-Y').'.xlsx',
        );
    }

    public function exportAccountsReceivablePDF(Request $request)
    {
        return $this->downloadReportPDF(
            $this->accountsReceivableExportData($request),
            'cuentas_por_cobrar_'.now()->format('d-m-Y').'.pdf',
        );
    }

    public function exportAccountsReceivableExcel(Request $request, BrandedReportExporter $exporter)
    {
        return $this->downloadReportExcel(
            $exporter,
            $this->accountsReceivableExportData($request),
            'cuentas_por_cobrar_'.now()->format('d-m-Y').'.xlsx',
        );
    }

    public function exportAccountsPayablePDF(Request $request)
    {
        return $this->downloadReportPDF(
            $this->accountsPayableExportData($request),
            'cuentas_por_pagar_'.now()->format('d-m-Y').'.pdf',
        );
    }

    public function exportAccountsPayableExcel(Request $request, BrandedReportExporter $exporter)
    {
        return $this->downloadReportExcel(
            $exporter,
            $this->accountsPayableExportData($request),
            'cuentas_por_pagar_'.now()->format('d-m-Y').'.xlsx',
        );
    }

    /**
     * Genera el reporte de órdenes de compra con KPIs y tops de proveedores/productos.
     *
     * @param  \Illuminate\Http\Request  $request  Rango de fechas.
     * @return \Inertia\Response Vista Reports/Purchases con datos y KPIs.
     */
    public function purchases(Request $request)
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now()->endOfMonth();

        $purchases = PurchaseOrder::with(['supplier', 'user', 'warehouse'])
            ->where('company_id', Auth::user()->company_id)
            ->whereIn('status', ['confirmed', 'received'])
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
            ->whereIn('status', ['confirmed', 'received'])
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
            ->whereIn('purchase_orders.status', ['confirmed', 'received'])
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
     *
     * @param  \Illuminate\Http\Request  $request  warehouse_id (opcional).
     * @return \Inertia\Response Vista Reports/Inventory con datos y KPIs.
     */
    public function inventory(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');

        $query = ProductStock::with(['product.category', 'warehouse'])
            ->whereHas('product', function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            });

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $stocks = $query->get();

        $inventoryReport = $stocks->map(function ($stock) {
            $product = $stock->product;
            $costValue = $stock->quantity * $product->cost_price;
            $saleValue = $stock->quantity * $product->sale_price;
            $potentialProfit = $saleValue - $costValue;

            return [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'main_image_url' => $product->main_image_url,
                'category' => $product->category ? $product->category->name : 'Sin categoría',
                'warehouse' => $stock->warehouse->name,
                'quantity' => $stock->quantity,
                'min_stock' => $product->min_stock,
                'cost_price' => $product->cost_price,
                'sale_price' => $product->sale_price,
                'cost_value' => $costValue,
                'sale_value' => $saleValue,
                'potential_profit' => $potentialProfit,
                'stock_status' => $stock->quantity <= $product->min_stock ? 'low' : 'normal',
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
     *
     * @param  \Illuminate\Http\Request  $request  product_id, warehouse_id y fechas.
     * @return \Inertia\Response Detalle cronológico de entradas, salidas y saldos.
     */
    public function kardex(Request $request)
    {
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->subMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now();

        if (! $productId) {
            // Si no hay producto seleccionado, mostrar lista de productos
            $products = Product::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)
                ->select('id', 'sku', 'name', 'images')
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

        $product = Product::with('category')
            ->where('company_id', Auth::user()->company_id)
            ->findOrFail($productId);

        $query = InventoryMovement::with(['warehouse', 'user'])
            ->where('product_id', $productId)
            ->whereHas('product', function ($query) {
                $query->where('company_id', Auth::user()->company_id);
            })
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $movements = $query->orderBy('created_at', 'asc')->get();

        // Calcular saldos
        $kardexData = [];
        $balance = 0;

        foreach ($movements as $movement) {
            $isEntry = in_array($movement->type, ['entrada', 'compra'], true);

            if ($isEntry) {
                $balance += $movement->quantity;
            } else {
                $balance -= $movement->quantity;
            }

            $kardexData[] = [
                'date' => $movement->created_at,
                'type' => $movement->type,
                'reference' => $movement->reference,
                'warehouse' => $movement->warehouse->name,
                'quantity_in' => $isEntry ? $movement->quantity : 0,
                'quantity_out' => $isEntry ? 0 : $movement->quantity,
                'balance' => $balance,
                'notes' => $movement->notes,
                'user' => $movement->user->name,
            ];
        }

        $products = Product::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'sku', 'name', 'images')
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
     *
     * @param  \Illuminate\Http\Request  $request  Rango de fechas del ejercicio.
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
            ->whereIn('status', ['confirmed', 'received'])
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
     *
     * @param  \Illuminate\Http\Request  $request  Estado (all, pending, overdue).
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
     *
     * @param  \Illuminate\Http\Request  $request  Estado (all, pending, overdue).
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
     * Construye la fuente única de datos usada por los PDF y Excel de ventas.
     */
    private function salesExportData(Request $request): array
    {
        [$startDate, $endDate] = $this->exportDateRange($request);

        $sales = Sale::with([
            'customer' => fn ($query) => $query->withTrashed(),
        ])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->whereDate('sale_date', '>=', $startDate)
            ->whereDate('sale_date', '<=', $endDate)
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $rows = $sales->map(fn (Sale $sale): array => [
            'number' => $sale->sale_number ?: $sale->formatted_sale_number,
            'date' => $sale->sale_date?->format('d/m/Y') ?? '—',
            'customer' => $sale->customer?->name ?? 'Cliente general',
            'document' => $sale->document_type_name,
            'payment_status' => $sale->payment_status_name,
            'total' => (float) $sale->total,
            'paid' => (float) $sale->paid_amount,
            'balance' => (float) $sale->balance,
        ])->all();

        return [
            'title' => 'Reporte de ventas',
            'subtitle' => "Período: {$startDate->format('d/m/Y')} al {$endDate->format('d/m/Y')}",
            'company' => Auth::user()->company,
            'columns' => [
                ['key' => 'number', 'label' => 'N° venta', 'width' => 18, 'pdf_width' => '11%'],
                ['key' => 'date', 'label' => 'Fecha', 'width' => 13, 'pdf_width' => '9%'],
                ['key' => 'customer', 'label' => 'Cliente', 'width' => 28, 'pdf_width' => '21%'],
                ['key' => 'document', 'label' => 'Documento', 'width' => 18, 'pdf_width' => '13%'],
                ['key' => 'payment_status', 'label' => 'Estado de pago', 'width' => 18, 'pdf_width' => '13%'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'currency', 'width' => 16, 'pdf_width' => '11%', 'total' => true],
                ['key' => 'paid', 'label' => 'Cobrado', 'type' => 'currency', 'width' => 16, 'pdf_width' => '11%', 'total' => true],
                ['key' => 'balance', 'label' => 'Pendiente', 'type' => 'currency', 'width' => 16, 'pdf_width' => '11%', 'total' => true],
            ],
            'rows' => $rows,
            'summaries' => [
                ['label' => 'Ventas', 'value' => $sales->count(), 'type' => 'integer'],
                ['label' => 'Total vendido', 'value' => $sales->sum('total'), 'type' => 'currency'],
                ['label' => 'Total cobrado', 'value' => $sales->sum('paid_amount'), 'type' => 'currency'],
                ['label' => 'Por cobrar', 'value' => $sales->sum('balance'), 'type' => 'currency'],
            ],
        ];
    }

    /**
     * Construye la fuente única de datos usada por los PDF y Excel de compras.
     */
    private function purchasesExportData(Request $request): array
    {
        [$startDate, $endDate] = $this->exportDateRange($request);

        $purchases = PurchaseOrder::with(['supplier', 'warehouse'])
            ->where('company_id', Auth::user()->company_id)
            ->whereIn('status', ['confirmed', 'received'])
            ->whereDate('purchase_date', '>=', $startDate)
            ->whereDate('purchase_date', '<=', $endDate)
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->get();

        $statusLabels = [
            'confirmed' => 'Confirmada',
            'received' => 'Recibida',
        ];
        $paymentLabels = [
            'pending' => 'Pendiente',
            'partial' => 'Pago parcial',
            'paid' => 'Pagada',
        ];

        $rows = $purchases->map(fn (PurchaseOrder $purchase): array => [
            'number' => $purchase->purchase_number,
            'date' => $purchase->purchase_date?->format('d/m/Y') ?? '—',
            'supplier' => $purchase->supplier?->name ?? 'Proveedor no disponible',
            'warehouse' => $purchase->warehouse?->name ?? '—',
            'status' => $statusLabels[$purchase->status] ?? ucfirst((string) $purchase->status),
            'payment_status' => $paymentLabels[$purchase->payment_status] ?? ucfirst((string) $purchase->payment_status),
            'total' => (float) $purchase->total,
            'paid' => (float) $purchase->paid_amount,
            'balance' => (float) $purchase->balance,
        ])->all();

        return [
            'title' => 'Reporte de compras',
            'subtitle' => "Período: {$startDate->format('d/m/Y')} al {$endDate->format('d/m/Y')}",
            'company' => Auth::user()->company,
            'columns' => [
                ['key' => 'number', 'label' => 'N° compra', 'width' => 18, 'pdf_width' => '10%'],
                ['key' => 'date', 'label' => 'Fecha', 'width' => 13, 'pdf_width' => '8%'],
                ['key' => 'supplier', 'label' => 'Proveedor', 'width' => 26, 'pdf_width' => '18%'],
                ['key' => 'warehouse', 'label' => 'Almacén', 'width' => 24, 'pdf_width' => '16%'],
                ['key' => 'status', 'label' => 'Estado', 'width' => 15, 'pdf_width' => '10%'],
                ['key' => 'payment_status', 'label' => 'Pago', 'width' => 16, 'pdf_width' => '10%'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'currency', 'width' => 16, 'pdf_width' => '10%', 'total' => true],
                ['key' => 'paid', 'label' => 'Pagado', 'type' => 'currency', 'width' => 16, 'pdf_width' => '9%', 'total' => true],
                ['key' => 'balance', 'label' => 'Pendiente', 'type' => 'currency', 'width' => 16, 'pdf_width' => '9%', 'total' => true],
            ],
            'rows' => $rows,
            'summaries' => [
                ['label' => 'Órdenes', 'value' => $purchases->count(), 'type' => 'integer'],
                ['label' => 'Total comprado', 'value' => $purchases->sum('total'), 'type' => 'currency'],
                ['label' => 'Total pagado', 'value' => $purchases->sum('paid_amount'), 'type' => 'currency'],
                ['label' => 'Por pagar', 'value' => $purchases->sum('balance'), 'type' => 'currency'],
            ],
        ];
    }

    /**
     * Construye la fuente única de datos usada por los PDF y Excel de inventario.
     */
    private function inventoryExportData(Request $request): array
    {
        $warehouseId = $request->integer('warehouse_id') ?: null;

        $query = ProductStock::with(['product.category', 'warehouse'])
            ->whereHas('product', fn ($query) => $query->where('company_id', Auth::user()->company_id));

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $stocks = $query
            ->get()
            ->filter(fn (ProductStock $stock): bool => $stock->product !== null)
            ->sortBy(fn (ProductStock $stock): string => ($stock->warehouse?->name ?? '').$stock->product->name)
            ->values();

        $rows = $stocks->map(function (ProductStock $stock): array {
            $product = $stock->product;
            $costValue = (float) $stock->quantity * (float) $product->cost_price;
            $saleValue = (float) $stock->quantity * (float) $product->sale_price;

            return [
                'sku' => $product->sku,
                'product' => $product->name,
                'category' => $product->category?->name ?? 'Sin categoría',
                'warehouse' => $stock->warehouse?->name ?? 'Sin almacén',
                'quantity' => (int) $stock->quantity,
                'cost_price' => (float) $product->cost_price,
                'sale_price' => (float) $product->sale_price,
                'cost_value' => $costValue,
                'sale_value' => $saleValue,
                'profit' => $saleValue - $costValue,
            ];
        })->all();

        $warehouse = $warehouseId
            ? Warehouse::where('company_id', Auth::user()->company_id)->find($warehouseId)
            : null;
        $subtitle = $warehouse
            ? 'Almacén: '.$warehouse->name.' · Corte al '.now()->format('d/m/Y H:i')
            : 'Todos los almacenes · Corte al '.now()->format('d/m/Y H:i');

        return [
            'title' => 'Inventario valorizado',
            'subtitle' => $subtitle,
            'company' => Auth::user()->company,
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'width' => 17, 'pdf_width' => '9%'],
                ['key' => 'product', 'label' => 'Producto', 'width' => 27, 'pdf_width' => '17%'],
                ['key' => 'category', 'label' => 'Categoría', 'width' => 18, 'pdf_width' => '11%'],
                ['key' => 'warehouse', 'label' => 'Almacén', 'width' => 24, 'pdf_width' => '15%'],
                ['key' => 'quantity', 'label' => 'Stock', 'type' => 'integer', 'width' => 11, 'pdf_width' => '7%', 'total' => true],
                ['key' => 'cost_price', 'label' => 'Costo unit.', 'type' => 'currency', 'width' => 15, 'pdf_width' => '8%'],
                ['key' => 'sale_price', 'label' => 'Precio venta', 'type' => 'currency', 'width' => 15, 'pdf_width' => '8%'],
                ['key' => 'cost_value', 'label' => 'Valor costo', 'type' => 'currency', 'width' => 17, 'pdf_width' => '9%', 'total' => true],
                ['key' => 'sale_value', 'label' => 'Valor venta', 'type' => 'currency', 'width' => 17, 'pdf_width' => '8%', 'total' => true],
                ['key' => 'profit', 'label' => 'Utilidad pot.', 'type' => 'currency', 'width' => 17, 'pdf_width' => '8%', 'total' => true],
            ],
            'rows' => $rows,
            'summaries' => [
                ['label' => 'Registros', 'value' => $stocks->count(), 'type' => 'integer'],
                ['label' => 'Unidades en stock', 'value' => $stocks->sum('quantity'), 'type' => 'integer'],
                ['label' => 'Valor costo', 'value' => collect($rows)->sum('cost_value'), 'type' => 'currency'],
                ['label' => 'Valor venta', 'value' => collect($rows)->sum('sale_value'), 'type' => 'currency'],
                ['label' => 'Utilidad potencial', 'value' => collect($rows)->sum('profit'), 'type' => 'currency'],
            ],
        ];
    }

    private function kardexExportData(Request $request): array
    {
        $productId = $request->integer('product_id') ?: null;
        $warehouseId = $request->integer('warehouse_id') ?: null;
        [$startDate, $endDate] = $this->exportDateRange(
            $request,
            now()->subMonth(),
            now(),
        );

        $product = $productId
            ? Product::with('category')
                ->where('company_id', Auth::user()->company_id)
                ->findOrFail($productId)
            : null;

        $movements = collect();
        if ($product) {
            $query = InventoryMovement::with(['warehouse', 'user'])
                ->where('product_id', $product->id)
                ->whereBetween('created_at', [$startDate, $endDate]);

            if ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            }

            $movements = $query->orderBy('created_at')->get();
        }

        $balance = 0;
        $rows = $movements->map(function (InventoryMovement $movement) use (&$balance): array {
            $isEntry = in_array($movement->type, ['entrada', 'compra'], true);
            $balance += $isEntry ? $movement->quantity : -$movement->quantity;

            return [
                'date' => $movement->created_at?->format('d/m/Y H:i') ?? '—',
                'type' => ucfirst((string) $movement->type),
                'reference' => $movement->reference ?: '—',
                'warehouse' => $movement->warehouse?->name ?? '—',
                'quantity_in' => $isEntry ? (int) $movement->quantity : 0,
                'quantity_out' => $isEntry ? 0 : (int) $movement->quantity,
                'balance' => $balance,
                'user' => $movement->user?->name ?? '—',
                'notes' => $movement->notes ?: '',
            ];
        })->all();

        $warehouse = $warehouseId
            ? Warehouse::where('company_id', Auth::user()->company_id)->find($warehouseId)
            : null;
        $productLabel = $product ? "{$product->sku} · {$product->name}" : 'Producto no seleccionado';
        $warehouseLabel = $warehouse?->name ?? 'Todos los almacenes';

        return [
            'title' => 'Kardex de producto',
            'subtitle' => "{$productLabel} · {$warehouseLabel} · {$startDate->format('d/m/Y')} al {$endDate->format('d/m/Y')}",
            'company' => Auth::user()->company,
            'columns' => [
                ['key' => 'date', 'label' => 'Fecha', 'width' => 18, 'pdf_width' => '12%'],
                ['key' => 'type', 'label' => 'Tipo', 'width' => 14, 'pdf_width' => '8%'],
                ['key' => 'reference', 'label' => 'Referencia', 'width' => 19, 'pdf_width' => '12%'],
                ['key' => 'warehouse', 'label' => 'Almacén', 'width' => 23, 'pdf_width' => '14%'],
                ['key' => 'quantity_in', 'label' => 'Entrada', 'type' => 'integer', 'width' => 12, 'pdf_width' => '8%', 'total' => true],
                ['key' => 'quantity_out', 'label' => 'Salida', 'type' => 'integer', 'width' => 12, 'pdf_width' => '8%', 'total' => true],
                ['key' => 'balance', 'label' => 'Saldo', 'type' => 'integer', 'width' => 12, 'pdf_width' => '8%'],
                ['key' => 'user', 'label' => 'Responsable', 'width' => 20, 'pdf_width' => '13%'],
                ['key' => 'notes', 'label' => 'Observaciones', 'width' => 28, 'pdf_width' => '17%'],
            ],
            'rows' => $rows,
            'summaries' => [
                ['label' => 'Movimientos', 'value' => $movements->count(), 'type' => 'integer'],
                ['label' => 'Entradas', 'value' => collect($rows)->sum('quantity_in'), 'type' => 'integer'],
                ['label' => 'Salidas', 'value' => collect($rows)->sum('quantity_out'), 'type' => 'integer'],
                ['label' => 'Saldo del período', 'value' => $balance, 'type' => 'integer'],
            ],
        ];
    }

    private function profitabilityExportData(Request $request): array
    {
        [$startDate, $endDate] = $this->exportDateRange($request);
        $companyId = Auth::user()->company_id;

        $sales = (float) Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->sum('total');
        $salesCost = (float) DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->sum(DB::raw('sale_items.quantity * products.cost_price'));
        $expenses = (float) DB::table('expenses')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('total');

        $products = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->select(
                'products.name',
                'products.sku',
                DB::raw('SUM(sale_items.quantity) as quantity_sold'),
                DB::raw('SUM(sale_items.total) as total_sales'),
                DB::raw('SUM(sale_items.quantity * products.cost_price) as total_cost'),
                DB::raw('SUM(sale_items.total) - SUM(sale_items.quantity * products.cost_price) as profit'),
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('profit')
            ->get();

        $rows = $products->map(function ($product): array {
            $totalSales = (float) $product->total_sales;
            $profit = (float) $product->profit;

            return [
                'sku' => $product->sku,
                'product' => $product->name,
                'quantity' => (float) $product->quantity_sold,
                'sales' => $totalSales,
                'cost' => (float) $product->total_cost,
                'profit' => $profit,
                'margin' => $totalSales > 0 ? ($profit / $totalSales) * 100 : 0,
            ];
        })->all();

        $grossProfit = $sales - $salesCost;
        $netProfit = $grossProfit - $expenses;

        return [
            'title' => 'Reporte de utilidades',
            'subtitle' => "Período: {$startDate->format('d/m/Y')} al {$endDate->format('d/m/Y')}",
            'company' => Auth::user()->company,
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'width' => 18, 'pdf_width' => '12%'],
                ['key' => 'product', 'label' => 'Producto', 'width' => 30, 'pdf_width' => '25%'],
                ['key' => 'quantity', 'label' => 'Cantidad', 'type' => 'decimal', 'width' => 13, 'pdf_width' => '10%', 'total' => true],
                ['key' => 'sales', 'label' => 'Ventas', 'type' => 'currency', 'width' => 17, 'pdf_width' => '14%', 'total' => true],
                ['key' => 'cost', 'label' => 'Costo', 'type' => 'currency', 'width' => 17, 'pdf_width' => '14%', 'total' => true],
                ['key' => 'profit', 'label' => 'Utilidad', 'type' => 'currency', 'width' => 17, 'pdf_width' => '14%', 'total' => true],
                ['key' => 'margin', 'label' => 'Margen %', 'type' => 'decimal', 'width' => 13, 'pdf_width' => '11%'],
            ],
            'rows' => $rows,
            'summaries' => [
                ['label' => 'Ventas', 'value' => $sales, 'type' => 'currency'],
                ['label' => 'Costo de ventas', 'value' => $salesCost, 'type' => 'currency'],
                ['label' => 'Utilidad bruta', 'value' => $grossProfit, 'type' => 'currency'],
                ['label' => 'Gastos', 'value' => $expenses, 'type' => 'currency'],
                ['label' => 'Utilidad neta', 'value' => $netProfit, 'type' => 'currency'],
                ['label' => 'Margen', 'value' => $sales > 0 ? ($grossProfit / $sales) * 100 : 0, 'type' => 'decimal'],
            ],
        ];
    }

    private function accountsReceivableExportData(Request $request): array
    {
        $status = $request->input('status', 'all');
        $query = Sale::with([
            'customer' => fn ($query) => $query->withTrashed(),
        ])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'confirmed')
            ->where('balance', '>', 0);

        if ($status === 'overdue') {
            $query->whereDate('due_date', '<', now());
        }

        $receivables = $query->orderBy('due_date')->get();
        $rows = $receivables->map(function (Sale $sale): array {
            $overdue = $sale->due_date?->isPast() ?? false;

            return [
                'number' => $sale->sale_number,
                'customer' => $sale->customer?->name ?? 'Cliente no disponible',
                'issue_date' => $sale->sale_date?->format('d/m/Y') ?? '—',
                'due_date' => $sale->due_date?->format('d/m/Y') ?? 'Sin vencimiento',
                'days_overdue' => $overdue ? (int) $sale->due_date->diffInDays(now()) : 0,
                'total' => (float) $sale->total,
                'paid' => (float) $sale->paid_amount,
                'balance' => (float) $sale->balance,
                'status' => $overdue ? 'Vencida' : 'Vigente',
            ];
        })->all();

        return $this->debtExportDefinition(
            'Cuentas por cobrar',
            $status,
            $rows,
            'Cliente',
            'customer',
            $receivables->sum('balance'),
            $receivables->filter(fn (Sale $sale): bool => $sale->due_date?->isPast() ?? false)->sum('balance'),
        );
    }

    private function accountsPayableExportData(Request $request): array
    {
        $status = $request->input('status', 'all');
        $query = AccountPayable::with([
            'supplier' => fn ($query) => $query->withTrashed(),
        ])
            ->where('company_id', Auth::user()->company_id)
            ->where('status', 'active')
            ->where('balance', '>', 0);

        if ($status === 'overdue') {
            $query->whereDate('due_date', '<', now());
        }

        $payables = $query->orderBy('due_date')->get();
        $rows = $payables->map(function (AccountPayable $account): array {
            $overdue = $account->due_date?->isPast() ?? false;

            return [
                'number' => $account->document_number ?: $account->account_number,
                'supplier' => $account->supplier?->name ?? 'Proveedor no disponible',
                'issue_date' => $account->issue_date?->format('d/m/Y') ?? '—',
                'due_date' => $account->due_date?->format('d/m/Y') ?? 'Sin vencimiento',
                'days_overdue' => $overdue ? (int) $account->due_date->diffInDays(now()) : 0,
                'total' => (float) $account->original_amount,
                'paid' => (float) $account->paid_amount,
                'balance' => (float) $account->balance,
                'status' => $overdue ? 'Vencida' : 'Vigente',
            ];
        })->all();

        return $this->debtExportDefinition(
            'Cuentas por pagar',
            $status,
            $rows,
            'Proveedor',
            'supplier',
            $payables->sum('balance'),
            $payables->filter(fn (AccountPayable $account): bool => $account->due_date?->isPast() ?? false)->sum('balance'),
        );
    }

    private function debtExportDefinition(
        string $title,
        string $status,
        array $rows,
        string $partyLabel,
        string $partyKey,
        float|int|string $totalBalance,
        float|int|string $overdueBalance,
    ): array {
        return [
            'title' => $title,
            'subtitle' => $status === 'overdue' ? 'Solo documentos vencidos' : 'Todos los documentos pendientes',
            'company' => Auth::user()->company,
            'columns' => [
                ['key' => 'number', 'label' => 'Documento', 'width' => 18, 'pdf_width' => '11%'],
                ['key' => $partyKey, 'label' => $partyLabel, 'width' => 28, 'pdf_width' => '20%'],
                ['key' => 'issue_date', 'label' => 'Emisión', 'width' => 13, 'pdf_width' => '9%'],
                ['key' => 'due_date', 'label' => 'Vencimiento', 'width' => 15, 'pdf_width' => '10%'],
                ['key' => 'days_overdue', 'label' => 'Días venc.', 'type' => 'integer', 'width' => 12, 'pdf_width' => '8%'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'currency', 'width' => 16, 'pdf_width' => '11%', 'total' => true],
                ['key' => 'paid', 'label' => 'Pagado', 'type' => 'currency', 'width' => 16, 'pdf_width' => '11%', 'total' => true],
                ['key' => 'balance', 'label' => 'Saldo', 'type' => 'currency', 'width' => 16, 'pdf_width' => '11%', 'total' => true],
                ['key' => 'status', 'label' => 'Estado', 'width' => 13, 'pdf_width' => '9%'],
            ],
            'rows' => $rows,
            'summaries' => [
                ['label' => 'Documentos', 'value' => count($rows), 'type' => 'integer'],
                ['label' => 'Saldo pendiente', 'value' => $totalBalance, 'type' => 'currency'],
                ['label' => 'Saldo vencido', 'value' => $overdueBalance, 'type' => 'currency'],
                ['label' => 'Saldo vigente', 'value' => (float) $totalBalance - (float) $overdueBalance, 'type' => 'currency'],
            ],
        ];
    }

    private function downloadReportPDF(array $report, string $filename)
    {
        return Pdf::loadView('reports.branded_table_pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    private function downloadReportExcel(BrandedReportExporter $exporter, array $report, string $filename)
    {
        return $exporter->download(
            $filename,
            $report['title'],
            $report['subtitle'],
            $report['columns'],
            $report['rows'],
            $report['summaries'],
            $report['company'],
        );
    }

    /**
     * Acepta tanto los nombres usados por la UI como los históricos del PDF.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function exportDateRange(Request $request, ?Carbon $defaultStart = null, ?Carbon $defaultEnd = null): array
    {
        $start = $request->input('date_from', $request->input('start_date'));
        $end = $request->input('date_to', $request->input('end_date'));

        return [
            $start ? Carbon::parse($start)->startOfDay() : ($defaultStart ?? now()->startOfMonth()),
            $end ? Carbon::parse($end)->endOfDay() : ($defaultEnd ?? now()->endOfMonth()),
        ];
    }

    /**
     * Clasifica las ventas en grupos temporales para gráficas.
     *
     * @param  \Illuminate\Support\Collection  $sales  Colección de modelos Sale.
     * @param  string  $period  Tipo de agrupación (daily, monthly, yearly).
     * @return \Illuminate\Support\Collection Ventas sumadas por periodo.
     */
    private function groupSalesByPeriod($sales, $period)
    {
        switch ($period) {
            case 'daily':
                return $sales->groupBy(function ($sale) {
                    return $sale->sale_date->format('Y-m-d');
                })->map(function ($group) {
                    return [
                        'total' => $group->sum('total'),
                        'count' => $group->count(),
                    ];
                });

            case 'monthly':
                return $sales->groupBy(function ($sale) {
                    return $sale->sale_date->format('Y-m');
                })->map(function ($group) {
                    return [
                        'total' => $group->sum('total'),
                        'count' => $group->count(),
                    ];
                });

            case 'yearly':
                return $sales->groupBy(function ($sale) {
                    return $sale->sale_date->format('Y');
                })->map(function ($group) {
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
     *
     * @return \Inertia\Response Renderiza la vista Reports/Index.
     */
    public function index()
    {
        return Inertia::render('Reports/Index');
    }
}
