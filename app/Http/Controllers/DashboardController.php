<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\User;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Services\StockPredictionService;

/**
 * Controlador principal del Panel de Control (Dashboard).
 * Recopila y centraliza los Indicadores Clave de Desempeño (KPIs) de todos los módulos:
 * Usuarios, Clientes, Productos, Ventas y Auditoría. Proporciona datos estructurados
 * para la renderización de gráficos y resúmenes de actividad reciente.
 */
class DashboardController extends Controller
{
    /**
     * Genera la vista principal del Dashboard con estadísticas globales y métricas temporales.
     * Realiza cálculos de ventas (diarias, mensuales, saldos pendientes), conteo de activos 
     * por módulo y recupera logs de actividad reciente filtrados por la empresa del usuario.
     * @param  \Illuminate\Http\Request  $request Filtros opcionales de fecha (start_date, end_date).
     * @return \Inertia\Response Renderiza la vista 'Dashboard' con KPIs y colecciones para gráficos.
     */
    public function index(Request $request, StockPredictionService $aiService)
    {
        $companyId = Auth::user()->company_id;
        
        // Filtros de fecha
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // KPIs básicos
        $totalUsers = User::when($companyId, function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->count();

        $activeUsers = User::when($companyId, function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->where('is_active', true)->count();

        // KPIs de CRM
        $totalCustomers = Customer::where('company_id', $companyId)->count();
        $activeCustomers = Customer::where('company_id', $companyId)
            ->where('is_active', true)
            ->count();

        // KPIs de Productos
        $totalProducts = Product::where('company_id', $companyId)->count();
        $activeProducts = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->count();

        // KPIs de Ventas
        $totalSales = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->sum('total');

        $monthlySales = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            //->whereMonth('sale_date', Carbon::now()->month) se reemplaza por whereBetween
            //porque solo mira el mes actual ignorando los filtros del usuario
            ->sum('total');

        $pendingBalance = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->sum('balance');

        $periodSales = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            //->whereDate('sale_date', today())
            ->sum('total');
        // KPIs de Rentabilidad
        $totalRevenue = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->sum('total');

        $totalCost = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->selectRaw('SUM(sale_items.quantity * products.cost_price) as total_cost')
            ->value('total_cost') ?? 0;

        $grossProfit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? ($grossProfit / $totalRevenue) * 100 : 0;
        // Comparación mes a mes (mes actual vs mes anterior)
        $currentMonthStart = Carbon::now()->startOfMonth();
        $currentMonthEnd = Carbon::now()->endOfMonth();
        $previousMonthStart = Carbon::now()->subMonth()->startOfMonth();
        $previousMonthEnd = Carbon::now()->subMonth()->endOfMonth();
        $currentMonthSales = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$currentMonthStart, $currentMonthEnd])
            ->sum('total');

        $previousMonthSales = Sale::where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [$previousMonthStart, $previousMonthEnd])
            ->sum('total');

        // Calcular porcentaje de cambio
        $monthlyGrowth = 0;
        if ($previousMonthSales > 0) {
            $monthlyGrowth = (($currentMonthSales - $previousMonthSales) / $previousMonthSales) * 100;
        }
        // Top 5 clientes por ventas
        $topCustomers = Sale::select('customers.name', DB::raw('SUM(sales.total) as total_sales'))
            ->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->groupBy('customers.id', 'customers.name')
            ->orderBy('total_sales', 'desc')
            ->limit(5)
            ->get();

        // Top 5 productos más vendidos
        $topProducts = DB::table('sale_items')
            ->select('products.name', DB::raw('SUM(sale_items.quantity) as total_quantity'), DB::raw('SUM(sale_items.total) as total_sales'))
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'confirmed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_sales', 'desc')
            ->limit(5)
            ->get();
        // Ventas por día (últimos 30 días)
        $salesByDay = Sale::select(
                DB::raw('DATE(sale_date) as date'),
                DB::raw('SUM(total) as total'),
                DB::raw('COUNT(*) as count')
            )
            ->where('company_id', $companyId)
            ->where('status', 'confirmed')
            ->whereBetween('sale_date', [Carbon::now()->subDays(30), Carbon::now()])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        // Actividad reciente
        $recentActivity = ActivityLog::with('user')
            ->when($companyId, function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->latest()
            ->limit(10)
            ->get();

        // Actividad por módulo
        $activityByModule = ActivityLog::select('module', DB::raw('COUNT(*) as count'))
            ->when($companyId, function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('module')
            ->groupBy('module')
            ->get();
        // Obtener predicciones de la IA (leemos de la caché)
        $aiStockPredictionsData = $aiService->analyzeAllProducts($companyId);
        
        return Inertia::render('Dashboard', [
            'kpis' => [
                'totalUsers' => $totalUsers,
                'activeUsers' => $activeUsers,
                'totalCustomers' => $totalCustomers,
                'activeCustomers' => $activeCustomers,
                'totalProducts' => $totalProducts,
                'activeProducts' => $activeProducts,
                'periodSales' => $periodSales,
                //'totalSales' => $totalSales,
                'monthlySales' => $monthlySales,
                'pendingBalance' => $pendingBalance,
                'totalRevenue' => $totalRevenue,
                'totalCost' => $totalCost,
                'grossProfit' => $grossProfit,
                'profitMargin' => $profitMargin,
            ],
            'recentActivity' => $recentActivity,
            'charts' => [
                'salesByDay' => $salesByDay,
                'activityByModule' => $activityByModule,
                'monthComparison' => [
                'current' => [
                    'month' => $currentMonthStart->format('F Y'),
                    'sales' => $currentMonthSales,
                ],
                'previous' => [
                    'month' => $previousMonthStart->format('F Y'),
                    'sales' => $previousMonthSales,
                ],
                'growth' => $monthlyGrowth,
                ],
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'rankings' => [
                'topCustomers' => $topCustomers,
                'topProducts' => $topProducts,
            ],
            'aiStockPredictions' => $aiStockPredictionsData['results'] ?? []
        ]);    
    }
    
}
