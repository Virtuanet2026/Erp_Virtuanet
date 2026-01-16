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

class DashboardController extends Controller
{
    public function index(Request $request)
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
            ],
            'recentActivity' => $recentActivity,
            'charts' => [
                'salesByDay' => $salesByDay,
                'activityByModule' => $activityByModule,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        ]);
    }
}
