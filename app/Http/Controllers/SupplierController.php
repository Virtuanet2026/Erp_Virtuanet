<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::with('company')
            ->when(Auth::user()->company_id, function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            });

        // Aplicar filtros de búsqueda
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('document_number', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        if ($request->with_debt) {
            $query->where('current_balance', '>', 0);
        }

        $suppliers = $query->latest()->paginate(15);

        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
            'filters' => $request->only(['search', 'type', 'is_active', 'with_debt']),
            'breadcrumbs' => [
                ['label' => 'Inicio', 'href' => route('dashboard')],
                ['label' => 'Compras'],
            ],
            'stats' => [
                'total' => Supplier::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->count(),
                'active' => Supplier::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->where('is_active', true)->count(),
                'with_debt' => Supplier::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->where('current_balance', '>', 0)->count(),
                'total_debt' => Supplier::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->sum('current_balance'),
            ]
        ]);
    }

    public function create()
    {
        return Inertia::render('Suppliers/Create', [
            'breadcrumbs' => [
                ['label' => 'Inicio', 'href' => route('dashboard')],
                ['label' => 'Compras', 'href' => route('suppliers.index')],
                ['label' => 'Nuevo Proveedor'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:persona,empresa',
            'document_type' => 'required|string',
            'document_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'website' => 'nullable|string|max:255',
            'credit_days' => 'nullable|integer|min:0',
        ]);

        $supplier = Supplier::create([
            'company_id' => Auth::user()->company_id,
            ...$validated,
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'create',
            'module' => 'suppliers',
            'description' => "Proveedor {$supplier->name} creado",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Proveedor creado exitosamente');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['company', 'purchaseOrders' => function ($query) {
            $query->latest()->take(10);
        }]);

        return Inertia::render('Suppliers/Show', [
            'supplier' => $supplier,
            'breadcrumbs' => [
                ['label' => 'Inicio', 'href' => route('dashboard')],
                ['label' => 'Compras', 'href' => route('suppliers.index')],
                ['label' => 'Detalle'],
            ],
            'stats' => [
                'total_purchases' => $supplier->purchaseOrders()->where('status', 'confirmed')->sum('total'),
                'pending_orders' => $supplier->purchaseOrders()->where('status', 'pending')->count(),
                'current_debt' => $supplier->current_balance,
            ]
        ]);
    }

    public function edit(Supplier $supplier)
    {
        return Inertia::render('Suppliers/Edit', [
            'supplier' => $supplier,
            'breadcrumbs' => [
                ['label' => 'Inicio', 'href' => route('dashboard')],
                ['label' => 'Compras', 'href' => route('suppliers.index')],
                ['label' => 'Editar'],
            ],
        ]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:persona,empresa',
            'document_type' => 'required|string',
            'document_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'website' => 'nullable|string|max:255',
            'credit_days' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $oldValues = $supplier->toArray();
        $supplier->update($validated);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'suppliers',
            'description' => "Proveedor {$supplier->name} actualizado",
            'old_values' => $oldValues,
            'new_values' => $supplier->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Proveedor actualizado exitosamente');
    }

    public function destroy(Supplier $supplier, Request $request)
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'delete',
            'module' => 'suppliers',
            'description' => "Proveedor {$supplier->name} eliminado",
            'old_values' => $supplier->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Proveedor eliminado exitosamente');
    }

    public function history(Supplier $supplier)
    {
        $purchaseOrders = $supplier->purchaseOrders()
            ->with(['items.product', 'warehouse', 'user'])
            ->latest()
            ->paginate(20);

        return Inertia::render('Suppliers/History', [
            'supplier' => $supplier,
            'purchaseOrders' => $purchaseOrders,
        ]);
    }
}
