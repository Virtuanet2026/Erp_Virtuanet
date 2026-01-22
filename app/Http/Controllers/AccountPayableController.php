<?php

namespace App\Http\Controllers;

use App\Models\AccountPayable;
use App\Models\AccountPayablePayment;
use App\Models\Supplier;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AccountPayableController extends Controller
{
    public function index(Request $request)
    {
        $query = AccountPayable::with(['supplier', 'purchaseOrder', 'user'])
            ->where('company_id', Auth::user()->company_id);

        // Filtros
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('account_number', 'like', '%' . $request->search . '%')
                  ->orWhere('document_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('supplier', function($q) use ($request) {
                      $q->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('due_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('due_date', '<=', $request->date_to);
        }

        if ($request->boolean('overdue')) {
            $query->where('payment_status', '!=', 'paid')
                  ->whereDate('due_date', '<', now());
        }

        $accountsPayable = $query->orderBy('due_date', 'asc')
            ->paginate(15)
            ->withQueryString();

        // Indicadores clave de rendimiento (KPIs)
        $stats = [
            'total_payable' => AccountPayable::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->sum('balance') ?? 0,
            'overdue_amount' => AccountPayable::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->where('payment_status', '!=', 'paid')
                ->whereDate('due_date', '<', now())
                ->sum('balance') ?? 0,
            'pending_count' => AccountPayable::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->where('payment_status', 'pending')
                ->count() ?? 0,
            'due_this_week' => AccountPayable::where('company_id', Auth::user()->company_id)
                ->where('status', 'active')
                ->where('payment_status', '!=', 'paid')
                ->whereBetween('due_date', [now(), now()->addWeek()])
                ->sum('balance') ?? 0,
        ];

        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name')
            ->get();

        return Inertia::render('AccountsPayable/Index', [
            'accountsPayable' => $accountsPayable,
            'stats' => $stats,
            'suppliers' => $suppliers,
            'filters' => $request->only(['search', 'supplier_id', 'payment_status', 'status', 'date_from', 'date_to', 'overdue']),
        ]);
    }

    public function create()
    {
        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number')
            ->get();

        return Inertia::render('AccountsPayable/Create', [
            'suppliers' => $suppliers,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'document_type' => 'required|string|max:50',
            'document_number' => 'required|string|max:50',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'original_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Generar el número de cuenta por pagar automáticamente
        $serie = 'CP' . date('Y');
        $lastAccount = AccountPayable::where('company_id', Auth::user()->company_id)
            ->where('account_number', 'like', $serie . '%')
            ->orderBy('account_number', 'desc')
            ->first();
        
        $correlative = 1;
        if ($lastAccount) {
            $lastNumber = intval(substr($lastAccount->account_number, -8));
            $correlative = $lastNumber + 1;
        }
        $accountNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

        $accountPayable = AccountPayable::create([
            'company_id' => Auth::user()->company_id,
            'supplier_id' => $validated['supplier_id'],
            'user_id' => Auth::id(),
            'account_number' => $accountNumber,
            'document_type' => $validated['document_type'],
            'document_number' => $validated['document_number'],
            'issue_date' => $validated['issue_date'],
            'due_date' => $validated['due_date'],
            'original_amount' => $validated['original_amount'],
            'balance' => $validated['original_amount'],
            'notes' => $validated['notes'],
            'payment_status' => 'pending',
            'status' => 'active',
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'create',
            'module' => 'accounts_payable',
            'description' => "Cuenta por pagar {$accountPayable->account_number} creada",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('accounts-payable.index')
            ->with('success', 'Cuenta por pagar creada exitosamente');
    }

    public function show(AccountPayable $accountPayable)
    {
        $accountPayable->load([
            'supplier',
            'purchaseOrder',
            'user',
            'payments' => function($query) {
                $query->with('user')->orderBy('payment_date', 'desc');
            }
        ]);

        return Inertia::render('AccountsPayable/Show', [
            'accountPayable' => $accountPayable,
        ]);
    }

    public function edit(AccountPayable $accountPayable)
    {
        if ($accountPayable->payment_status === 'paid') {
            return back()->withErrors(['error' => 'No se puede editar una cuenta completamente pagada']);
        }

        $suppliers = Supplier::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->select('id', 'name', 'document_type', 'document_number')
            ->get();

        return Inertia::render('AccountsPayable/Edit', [
            'accountPayable' => $accountPayable,
            'suppliers' => $suppliers,
        ]);
    }

    public function update(Request $request, AccountPayable $accountPayable)
    {
        if ($accountPayable->payment_status === 'paid') {
            return back()->withErrors(['error' => 'No se puede editar una cuenta completamente pagada']);
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'document_type' => 'required|string|max:50',
            'document_number' => 'required|string|max:50',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'original_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $oldValues = $accountPayable->toArray();
        
        // Ajustar el saldo si cambió el monto original de la cuenta
        $originalAmountDiff = $validated['original_amount'] - $accountPayable->original_amount;
        $newBalance = $accountPayable->balance + $originalAmountDiff;

        $accountPayable->update([
            ...$validated,
            'balance' => max(0, $newBalance),
        ]);

        // Actualizar el estado de pago según el saldo
        if ($accountPayable->balance <= 0) {
            $accountPayable->update(['payment_status' => 'paid']);
        } elseif ($accountPayable->balance >= $accountPayable->original_amount) {
            $accountPayable->update(['payment_status' => 'pending']);
        } else {
            $accountPayable->update(['payment_status' => 'partial']);
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'accounts_payable',
            'description' => "Cuenta por pagar {$accountPayable->account_number} actualizada",
            'old_values' => $oldValues,
            'new_values' => $accountPayable->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('accounts-payable.index')
            ->with('success', 'Cuenta por pagar actualizada exitosamente');
    }

    public function destroy(AccountPayable $accountPayable, Request $request)
    {
        if ($accountPayable->paid_amount > 0) {
            return back()->withErrors(['error' => 'No se puede eliminar una cuenta con pagos registrados']);
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'delete',
            'module' => 'accounts_payable',
            'description' => "Cuenta por pagar {$accountPayable->account_number} eliminada",
            'old_values' => $accountPayable->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $accountPayable->delete();

        return redirect()->route('accounts-payable.index')
            ->with('success', 'Cuenta por pagar eliminada exitosamente');
    }

    public function addPayment(Request $request, AccountPayable $accountPayable)
    {
        $validated = $request->validate([
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:efectivo,transferencia,cheque,tarjeta,otro',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validated['amount'] > $accountPayable->balance) {
            return back()->withErrors(['amount' => 'El monto del pago no puede ser mayor al saldo pendiente']);
        }

        try {
            DB::beginTransaction();

            // Generar el número de pago automáticamente
            $serie = 'PG' . date('Y');
            $lastPayment = AccountPayablePayment::whereHas('accountPayable', function($q) {
                $q->where('company_id', Auth::user()->company_id);
            })
            ->where('payment_number', 'like', $serie . '%')
            ->orderBy('payment_number', 'desc')
            ->first();
            
            $correlative = 1;
            if ($lastPayment) {
                $lastNumber = intval(substr($lastPayment->payment_number, -8));
                $correlative = $lastNumber + 1;
            }
            $paymentNumber = $serie . '-' . str_pad($correlative, 8, '0', STR_PAD_LEFT);

            // Crear el registro del pago
            AccountPayablePayment::create([
                'account_payable_id' => $accountPayable->id,
                'user_id' => Auth::id(),
                'payment_number' => $paymentNumber,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'],
                'notes' => $validated['notes'],
            ]);

            // Actualizar los montos de la cuenta por pagar
            $newBalance = $accountPayable->balance - $validated['amount'];
            $newPaidAmount = $accountPayable->paid_amount + $validated['amount'];
            
            $paymentStatus = 'partial';
            if ($newBalance <= 0) {
                $paymentStatus = 'paid';
                $newBalance = 0;
            } elseif ($newPaidAmount <= 0) {
                $paymentStatus = 'pending';
            }

            $accountPayable->update([
                'paid_amount' => $newPaidAmount,
                'balance' => $newBalance,
                'payment_status' => $paymentStatus,
            ]);

            // Actualizar el saldo pendiente del proveedor
            $accountPayable->supplier->decrement('current_balance', $validated['amount']);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'payment',
                'module' => 'accounts_payable',
                'description' => "Pago de {$validated['amount']} registrado para cuenta {$accountPayable->account_number}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return back()->with('success', 'Pago registrado exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al registrar el pago: ' . $e->getMessage()]);
        }
    }

    public function cancel(AccountPayable $accountPayable, Request $request)
    {
        if ($accountPayable->paid_amount > 0) {
            return back()->withErrors(['error' => 'No se puede cancelar una cuenta con pagos registrados']);
        }

        $accountPayable->update(['status' => 'cancelled']);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'cancel',
            'module' => 'accounts_payable',
            'description' => "Cuenta por pagar {$accountPayable->account_number} cancelada",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Cuenta por pagar cancelada exitosamente');
    }
}
