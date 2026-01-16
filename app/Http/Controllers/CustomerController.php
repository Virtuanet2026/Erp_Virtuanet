<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerNote;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with('company')
            ->when(Auth::user()->company_id, function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            });

        // Filtros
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

        $customers = $query->latest()->paginate(15);

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only(['search', 'type', 'is_active', 'with_debt']),
            'stats' => [
                'total' => Customer::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->count(),
                'active' => Customer::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->where('is_active', true)->count(),
                'with_debt' => Customer::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->where('current_balance', '>', 0)->count(),
                'total_debt' => Customer::when(Auth::user()->company_id, fn($q) => $q->where('company_id', Auth::user()->company_id))->sum('current_balance'),
            ]
        ]);
    }

    public function create()
    {
        return Inertia::render('Customers/Create');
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
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $customer = Customer::create([
            'company_id' => Auth::user()->company_id,
            ...$validated,
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'create',
            'module' => 'customers',
            'description' => "Cliente {$customer->name} creado",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Cliente creado exitosamente');
    }

    public function show(Customer $customer)
    {
        $customer->load(['notes.user', 'company']);

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
        ]);
    }

    public function edit(Customer $customer)
    {
        return Inertia::render('Customers/Edit', [
            'customer' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer)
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
            'credit_limit' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $oldValues = $customer->toArray();
        $customer->update($validated);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'customers',
            'description' => "Cliente {$customer->name} actualizado",
            'old_values' => $oldValues,
            'new_values' => $customer->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Cliente actualizado exitosamente');
    }

    public function destroy(Customer $customer, Request $request)
    {
        // Iniciamos la transacción para vincular el Log con la Eliminación
        DB::beginTransaction();

        try {
            // 1. Registro de Actividad (Auditoría)
            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'delete',
                'module' => 'customers',
                'description' => "Cliente {$customer->name} eliminado",
                'old_values' => $customer->toArray(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // 2. Eliminación lógica (Soft Delete)
            $customer->delete();

            // Si ambas operaciones fueron exitosas, confirmamos los cambios
            DB::commit();

            return redirect()->route('customers.index')
                ->with('success', 'Cliente eliminado exitosamente');

        } catch (\Exception $e) {
            // Si falla el log o el borrado, se deshace cualquier cambio previo en esta petición
            DB::rollBack();

            // Reporte del error en el log del servidor para depuración
            Log::error("Error eliminando cliente ID {$customer->id}: " . $e->getMessage());

            return redirect()->route('customers.index')
                ->with('error', 'Ocurrió un error al intentar eliminar el cliente.');
        }
    }

    public function addNote(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'note' => 'required|string',
            'type' => 'required|in:general,seguimiento,queja,recordatorio',
            'reminder_date' => 'nullable|date',
        ]);

        CustomerNote::create([
            'customer_id' => $customer->id,
            'user_id' => Auth::id(),
            ...$validated,
        ]);

        return back()->with('success', 'Nota agregada exitosamente');
    }
}
