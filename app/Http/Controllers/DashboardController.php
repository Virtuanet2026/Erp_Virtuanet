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
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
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
    

    public function index(Request $request)
    {
        $companyId = Auth::user()->company_id;
    
        // Filtros de fecha (estos no los cacheamos porque dependen del request del usuario)
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Definimos una clave única que incluya el ID de la empresa
        $cacheKey = "dashboard_data_company_{$companyId}";

        // Intentamos obtener los datos de la caché, si no existen, ejecutamos las consultas
        $dashboardData = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($companyId, $startDate, $endDate) {
        
            return [
                'kpis' => [
                    'totalUsers' => User::where('company_id', $companyId)->count(),
                    'activeUsers' => User::where('company_id', $companyId)->where('is_active', true)->count(),
                    'totalCustomers' => Customer::where('company_id', $companyId)->count(),
                    'activeCustomers' => Customer::where('company_id', $companyId)->where('is_active', true)->count(),
                    'totalProducts' => Product::where('company_id', $companyId)->count(),
                    'activeProducts' => Product::where('company_id', $companyId)->where('is_active', true)->count(),
                    'totalSales' => Sale::where('company_id', $companyId)->where('status', 'confirmed')->sum('total'),
                    'monthlySales' => Sale::where('company_id', $companyId)->where('status', 'confirmed')->whereMonth('sale_date', Carbon::now()->month)->sum('total'),
                    'pendingBalance' => Sale::where('company_id', $companyId)->where('status', 'confirmed')->sum('balance'),
                    'todaySales' => Sale::where('company_id', $companyId)->where('status', 'confirmed')->whereDate('sale_date', today())->sum('total'),
                ],
                'charts' => [
                    'salesByDay' => Sale::select(
                        DB::raw('DATE(sale_date) as date'),
                        DB::raw('SUM(total) as total'),
                        DB::raw('COUNT(*) as count')
                    )
                    ->where('company_id', $companyId)
                    ->where('status', 'confirmed')
                    ->whereBetween('sale_date', [Carbon::now()->subDays(30), Carbon::now()])
                    ->groupBy('date')
                    ->orderBy('date', 'asc')
                    ->get(),
                'activityByModule' => ActivityLog::select('module', DB::raw('COUNT(*) as count'))
                    ->where('company_id', $companyId)
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->whereNotNull('module')
                    ->groupBy('module')
                    ->get(),
                ]
            ];
        });

        // La actividad reciente la dejamos fuera del remember si queremos que sea 100% "al instante"
        // o podemos cachearla por solo 1 minuto.
        $recentActivity = ActivityLog::with('user')
            ->where('company_id', $companyId)
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('Dashboard', [
            'kpis' => $dashboardData['kpis'],
            'recentActivity' => $recentActivity,
            'charts' => $dashboardData['charts'],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        ]);
    }
}
