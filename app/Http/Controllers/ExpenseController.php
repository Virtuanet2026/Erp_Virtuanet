<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Supplier;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with(['supplier', 'user'])
            ->where('company_id', Auth::user()->company_id);

        // Filtros
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('expense_number', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%')
                  ->orWhere('document_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('supplier', function($q) use ($request) {
                      $q->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        $expenses = $query->orderBy('expense_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        // KPIs
        $stats = [
            'total_expenses' => Expense::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->sum('total') ?? 0,
            'pending_payment' => Expense::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->where('payment_status', 'pending')
                ->sum('total') ?? 0,
            'expenses_count' => Expense::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->count() ?? 0,
            'today_expenses' => Expense::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->whereDate('expense_date', today())
                ->sum('total') ?? 0,
        ];

        // Categorías disponibles
        $categories = Expense::where('company_id', Auth::user()->company_id)
            ->distinct()
            ->pluck('category')
            ->filter();

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'stats' => $stats,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category', 'payment_status', 'status', 'date_from', 'date_to']),
        ]);
    }

    public function create()
    {
        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number')
            ->get();

        // Categorías predefinidas
        $categories = [
            'servicios' => 'Servicios',
            'mantenimiento' => 'Mantenimiento',
            'suministros' => 'Suministros',
            'publicidad' => 'Publicidad',
            'transporte' => 'Transporte',
            'alquiler' => 'Alquiler',
            'servicios_publicos' => 'Servicios Públicos',
            'honorarios' => 'Honorarios Profesionales',
            'seguros' => 'Seguros',
            'impuestos' => 'Impuestos',
            'otros' => 'Otros',
        ];

        return Inertia::render('Expenses/Create', [
            'suppliers' => $suppliers,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'category' => 'required|string|max:100',
            'description' => 'required|string',
            'expense_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:expense_date',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'amount' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:efectivo,transferencia,cheque,tarjeta,otro',
            'notes' => 'nullable|string',
        ]);

        // Generar número de gasto
        $serie = 'GS' . date('Y');
        $lastExpense = Expense::where('company_id', Auth::user()->company_id)
            ->where('expense_number', 'like', $serie . '%')
            ->orderBy('expense_number', 'desc')
            ->first();
        
        $correlative = 1;
        if ($lastExpense) {
            $lastNumber = intval(substr($lastExpense->expense_number, -8));
            $correlative = $lastNumber + 1;
        }
        $expenseNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

        // Calcular total
        $amount = $validated['amount'];
        $taxAmount = $validated['tax_amount'] ?? 0;
        $total = $amount + $taxAmount;

        // Determinar payment_status
        $paymentStatus = $validated['payment_method'] ? 'paid' : 'pending';

        $expense = Expense::create([
            'company_id' => Auth::user()->company_id,
            'supplier_id' => $validated['supplier_id'],
            'user_id' => Auth::id(),
            'expense_number' => $expenseNumber,
            'category' => $validated['category'],
            'description' => $validated['description'],
            'expense_date' => $validated['expense_date'],
            'due_date' => $validated['due_date'],
            'document_type' => $validated['document_type'],
            'document_number' => $validated['document_number'],
            'amount' => $amount,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'payment_status' => $paymentStatus,
            'payment_method' => $validated['payment_method'],
            'notes' => $validated['notes'],
            'status' => 'active',
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'create',
            'module' => 'expenses',
            'description' => "Gasto {$expense->expense_number} creado - {$expense->category}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('expenses.index')
            ->with('success', 'Gasto registrado exitosamente');
    }

    public function show(Expense $expense)
    {
        $expense->load(['supplier', 'user']);

        return Inertia::render('Expenses/Show', [
            'expense' => $expense,
        ]);
    }

    public function edit(Expense $expense)
    {
        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number')
            ->get();

        $categories = [
            'servicios' => 'Servicios',
            'mantenimiento' => 'Mantenimiento',
            'suministros' => 'Suministros',
            'publicidad' => 'Publicidad',
            'transporte' => 'Transporte',
            'alquiler' => 'Alquiler',
            'servicios_publicos' => 'Servicios Públicos',
            'honorarios' => 'Honorarios Profesionales',
            'seguros' => 'Seguros',
            'impuestos' => 'Impuestos',
            'otros' => 'Otros',
        ];

        return Inertia::render('Expenses/Edit', [
            'expense' => $expense,
            'suppliers' => $suppliers,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'category' => 'required|string|max:100',
            'description' => 'required|string',
            'expense_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:expense_date',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'amount' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:pending,paid,partial',
            'payment_method' => 'nullable|in:efectivo,transferencia,cheque,tarjeta,otro',
            'notes' => 'nullable|string',
        ]);

        // Calcular total
        $amount = $validated['amount'];
        $taxAmount = $validated['tax_amount'] ?? 0;
        $total = $amount + $taxAmount;

        $oldValues = $expense->toArray();
        
        $expense->update([
            ...$validated,
            'total' => $total,
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'expenses',
            'description' => "Gasto {$expense->expense_number} actualizado",
            'old_values' => $oldValues,
            'new_values' => $expense->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('expenses.index')
            ->with('success', 'Gasto actualizado exitosamente');
    }

    public function destroy(Expense $expense, Request $request)
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'delete',
            'module' => 'expenses',
            'description' => "Gasto {$expense->expense_number} eliminado",
            'old_values' => $expense->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $expense->delete();

        return redirect()->route('expenses.index')
            ->with('success', 'Gasto eliminado exitosamente');
    }

    public function cancel(Expense $expense, Request $request)
    {
        $expense->update(['status' => 'cancelled']);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'cancel',
            'module' => 'expenses',
            'description' => "Gasto {$expense->expense_number} cancelado",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Gasto cancelado exitosamente');
    }
}
