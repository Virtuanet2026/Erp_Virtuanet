<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CreditLineChange;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CreditLineController extends Controller
{
    public function index(Request $request)
    {
        $companyId = $request->user()->company_id;

        $creditLines = Customer::query()
            ->where('company_id', $companyId)
            ->where('credit_limit', '>', 0)
            ->with(['sales' => fn ($query) => $query
                ->where('status', 'confirmed')
                ->where('balance', '>', 0)
                ->select(['id', 'customer_id', 'sale_date', 'due_date', 'balance'])])
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $customer) => $this->toCreditLine($customer));

        $stats = $this->stats($creditLines);
        $filtered = $this->filter($creditLines, $request);
        $filtered = $this->sort($filtered, $request);
        $creditLines = $this->paginate($filtered, $request);

        return Inertia::render('Collections/Index', [
            'creditLines' => $creditLines,
            'stats' => $stats,
            'filters' => $request->only(['search', 'status', 'sort_by', 'direction']),
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Collections/Form', [
            'customers' => $this->activeCustomers($request),
            'customer' => null,
        ]);
    }

    public function edit(Request $request, Customer $customer)
    {
        $this->ensureSameCompany($request, $customer);
        abort_unless((float) $customer->credit_limit > 0, 404);
        $customer->load(['sales' => fn ($query) => $query
            ->where('status', 'confirmed')
            ->where('balance', '>', 0)
            ->select(['id', 'customer_id', 'sale_date', 'due_date', 'balance'])]);
        $line = $this->toCreditLine($customer);
        $history = $customer->creditLineChanges()
            ->with('user:id,name')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (CreditLineChange $change) => [
                'id' => $change->id,
                'date' => $change->created_at->toDateString(),
                'event' => $change->description,
                'credit_limit' => (float) $change->credit_limit,
                'used_amount' => (float) $change->new_used_amount,
                'responsible' => $change->user?->name ?? 'Sistema',
            ]);

        if ($history->isEmpty()) {
            $history->push([
                'id' => 'initial',
                'date' => $customer->created_at->toDateString(),
                'event' => 'Creación de línea',
                'credit_limit' => (float) $customer->credit_limit,
                'used_amount' => $line['used_amount'],
                'responsible' => 'Sistema',
            ]);
        }

        return Inertia::render('Collections/Form', [
            'customers' => [],
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'document_type' => $customer->document_type,
                'document_number' => $customer->document_number,
                'credit_limit' => (float) $customer->credit_limit,
                'credit_days' => $customer->credit_days,
                'used_amount' => $line['used_amount'],
                'available_amount' => $line['available_amount'],
                'credit_due_date' => $line['due_date'],
            ],
            'history' => $history,
        ]);
    }

    public function show(Request $request, Customer $customer)
    {
        $this->ensureSameCompany($request, $customer);
        abort_unless((float) $customer->credit_limit > 0, 404);

        $salesUsedAmount = (float) $customer->sales()
            ->where('status', 'confirmed')
            ->where('balance', '>', 0)
            ->sum('balance');
        $usedAmount = max($salesUsedAmount + (float) $customer->credit_adjustment_balance, 0);
        $creditLimit = (float) $customer->credit_limit;

        $purchases = $customer->sales()
            ->where('status', 'confirmed')
            ->with(['items:id,sale_id,product_name'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(function ($sale): array {
                $productNames = $sale->items
                    ->pluck('product_name')
                    ->filter()
                    ->unique()
                    ->values();
                $detail = $productNames->take(3)->implode(', ');

                if ($productNames->count() > 3) {
                    $detail .= ' y '.($productNames->count() - 3).' más';
                }

                return [
                    'id' => $sale->id,
                    'sale_number' => $sale->sale_number,
                    'sale_date' => $sale->sale_date?->toDateString(),
                    'detail' => $detail ?: 'Compra '.$sale->sale_number,
                    'total' => (float) $sale->total,
                    'paid_amount' => (float) $sale->paid_amount,
                    'balance' => (float) $sale->balance,
                    'payment_status' => (float) $sale->balance > 0
                        && $sale->due_date?->isBefore(today())
                            ? 'overdue'
                            : $sale->payment_status,
                ];
            });

        return Inertia::render('Collections/Show', [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'document_type' => $customer->document_type,
                'document_number' => $customer->document_number,
                'credit_limit' => $creditLimit,
                'used_amount' => $usedAmount,
                'available_amount' => max($creditLimit - $usedAmount, 0),
                'credit_days' => $customer->credit_days,
            ],
            'purchases' => $purchases,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateCreditLine($request);
        $customer = $this->customerForCompany($request, (int) $validated['customer_id']);
        $oldValues = $customer->only([
            'credit_limit',
            'credit_days',
            'credit_adjustment_balance',
            'credit_due_date',
        ]);

        DB::transaction(function () use ($customer, $validated, $oldValues, $request): void {
            $customer->update([
                'credit_limit' => $validated['credit_limit'],
                'credit_days' => $validated['credit_days'],
            ]);

            $usedAmount = $this->salesUsedAmount($customer)
                + (float) $customer->credit_adjustment_balance;

            CreditLineChange::create([
                'company_id' => $request->user()->company_id,
                'customer_id' => $customer->id,
                'user_id' => $request->user()->id,
                'action' => 'created',
                'previous_used_amount' => max($usedAmount, 0),
                'new_used_amount' => max($usedAmount, 0),
                'credit_limit' => $validated['credit_limit'],
                'due_date' => $customer->credit_due_date,
                'description' => 'Creación de línea',
            ]);

            $this->logChange($request, $customer, 'create', $oldValues);
        });

        return redirect()
            ->route('collections.index')
            ->with('success', 'Línea de crédito registrada correctamente.');
    }

    public function update(Request $request, Customer $customer)
    {
        $this->ensureSameCompany($request, $customer);
        $validated = $this->validateCreditLine($request, false);
        $oldValues = $customer->only([
            'credit_limit',
            'credit_days',
            'credit_adjustment_balance',
            'credit_due_date',
        ]);

        DB::transaction(function () use ($customer, $validated, $oldValues, $request): void {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $salesUsedAmount = $this->salesUsedAmount($lockedCustomer);
            $previousUsedAmount = max(
                $salesUsedAmount + (float) $lockedCustomer->credit_adjustment_balance,
                0
            );
            $adjustmentAmount = (float) ($validated['adjustment_amount'] ?? 0);
            $adjustmentType = $validated['adjustment_type'] ?? null;

            if ($adjustmentAmount > 0 && ! $adjustmentType) {
                throw ValidationException::withMessages([
                    'adjustment_type' => 'Selecciona si deseas agregar o disminuir el monto.',
                ]);
            }

            $signedAdjustment = match ($adjustmentType) {
                'increase' => $adjustmentAmount,
                'decrease' => -$adjustmentAmount,
                default => 0,
            };
            $newAdjustmentBalance = (float) $lockedCustomer->credit_adjustment_balance
                + $signedAdjustment;
            $newUsedAmount = $salesUsedAmount + $newAdjustmentBalance;

            if ($newUsedAmount < 0) {
                throw ValidationException::withMessages([
                    'adjustment_amount' => 'No puedes disminuir más que el monto actualmente utilizado.',
                ]);
            }

            if ($newUsedAmount > (float) $validated['credit_limit']) {
                throw ValidationException::withMessages([
                    'credit_limit' => 'La línea de crédito no puede ser menor que el monto utilizado.',
                ]);
            }

            $lockedCustomer->update([
                'credit_limit' => $validated['credit_limit'],
                'credit_days' => $validated['credit_days'],
                'credit_adjustment_balance' => $newAdjustmentBalance,
                'credit_due_date' => $validated['credit_due_date'] ?? null,
            ]);

            $action = $adjustmentAmount > 0
                ? match ($adjustmentType) {
                    'increase' => 'increase',
                    'decrease' => 'decrease',
                    default => 'updated',
                }
            : 'updated';
            $description = match ($action) {
                'increase' => 'Aumento de monto usado',
                'decrease' => 'Disminución de monto usado',
                default => 'Actualización de línea',
            };

            CreditLineChange::create([
                'company_id' => $request->user()->company_id,
                'customer_id' => $lockedCustomer->id,
                'user_id' => $request->user()->id,
                'action' => $action,
                'adjustment_amount' => $signedAdjustment,
                'previous_used_amount' => $previousUsedAmount,
                'new_used_amount' => $newUsedAmount,
                'credit_limit' => $validated['credit_limit'],
                'due_date' => $validated['credit_due_date'] ?? null,
                'description' => $description,
            ]);

            $this->logChange($request, $lockedCustomer, 'update', $oldValues);
        });

        return redirect()
            ->route('collections.index')
            ->with('success', 'Línea de crédito actualizada correctamente.');
    }

    public function destroy(Request $request, Customer $customer)
    {
        $this->ensureSameCompany($request, $customer);

        $usedAmount = $this->salesUsedAmount($customer)
            + (float) $customer->credit_adjustment_balance;

        if ($usedAmount > 0) {
            return back()->with('error', 'No puedes eliminar una línea con saldo pendiente.');
        }

        $oldValues = $customer->only(['credit_limit', 'credit_days']);

        DB::transaction(function () use ($customer, $oldValues, $request): void {
            $customer->update([
                'credit_limit' => 0,
                'credit_days' => 30,
                'credit_adjustment_balance' => 0,
                'credit_due_date' => null,
            ]);

            $this->logChange($request, $customer, 'delete', $oldValues);
        });

        return back()->with('success', 'Línea de crédito eliminada correctamente.');
    }

    private function validateCreditLine(Request $request, bool $includeCustomer = true): array
    {
        $rules = [
            'credit_limit' => ['required', 'numeric', 'min:1', 'max:9999999999.99'],
            'credit_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'credit_due_date' => ['nullable', 'date'],
            'adjustment_type' => ['nullable', Rule::in(['increase', 'decrease'])],
            'adjustment_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ];

        if ($includeCustomer) {
            $rules['customer_id'] = [
                'required',
                Rule::exists('customers', 'id')
                    ->where('company_id', $request->user()->company_id)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ];
        }

        return $request->validate($rules, [
            'customer_id.required' => 'Selecciona un cliente.',
            'customer_id.exists' => 'El cliente seleccionado no está disponible.',
            'credit_limit.min' => 'La línea de crédito debe ser mayor a cero.',
            'credit_days.min' => 'Los días para el cobro deben ser al menos 1.',
        ]);
    }

    private function customerForCompany(Request $request, int $customerId): Customer
    {
        return Customer::query()
            ->where('company_id', $request->user()->company_id)
            ->findOrFail($customerId);
    }

    private function activeCustomers(Request $request): Collection
    {
        return Customer::query()
            ->where('company_id', $request->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'document_type', 'document_number', 'credit_limit', 'credit_days'])
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'document_type' => $customer->document_type,
                'document_number' => $customer->document_number,
                'credit_limit' => (float) $customer->credit_limit,
                'credit_days' => $customer->credit_days,
            ]);
    }

    private function ensureSameCompany(Request $request, Customer $customer): void
    {
        abort_unless((int) $customer->company_id === (int) $request->user()->company_id, 404);
    }

    private function toCreditLine(Customer $customer): array
    {
        $usedAmount = max(
            (float) $customer->sales->sum('balance')
                + (float) $customer->credit_adjustment_balance,
            0
        );
        $creditLimit = (float) $customer->credit_limit;
        $dueDate = $customer->credit_due_date
            ? Carbon::parse($customer->credit_due_date)->startOfDay()
            : $customer->sales
                ->map(function ($sale) use ($customer) {
                    return $sale->due_date
                        ? Carbon::parse($sale->due_date)->startOfDay()
                        : Carbon::parse($sale->sale_date)->addDays($customer->credit_days)->startOfDay();
                })
                ->sort()
                ->first();

        $status = 'available';

        if ($usedAmount > 0 && $dueDate?->isBefore(today())) {
            $status = 'overdue';
        } elseif ($usedAmount > 0) {
            $status = 'pending';
        }

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'document_type' => $customer->document_type,
            'document_number' => $customer->document_number,
            'credit_limit' => $creditLimit,
            'used_amount' => $usedAmount,
            'available_amount' => max($creditLimit - $usedAmount, 0),
            'credit_days' => $customer->credit_days,
            'due_date' => $dueDate?->toDateString(),
            'days_remaining' => $dueDate ? (int) today()->diffInDays($dueDate, false) : null,
            'status' => $status,
        ];
    }

    private function salesUsedAmount(Customer $customer): float
    {
        return (float) $customer->sales()
            ->where('status', 'confirmed')
            ->where('balance', '>', 0)
            ->sum('balance');
    }

    private function stats(Collection $creditLines): array
    {
        return [
            'total_credit' => $creditLines->sum('credit_limit'),
            'used_amount' => $creditLines->sum('used_amount'),
            'available_amount' => $creditLines->sum('available_amount'),
            'overdue_count' => $creditLines->where('status', 'overdue')->count(),
        ];
    }

    private function filter(Collection $creditLines, Request $request): Collection
    {
        $search = mb_strtolower(trim((string) $request->input('search')));

        return $creditLines
            ->when($search !== '', fn (Collection $lines) => $lines->filter(
                fn (array $line) => str_contains(mb_strtolower(
                    $line['name'].' '.$line['document_type'].' '.$line['document_number']
                ), $search)
            ))
            ->when($request->filled('status'), fn (Collection $lines) => $lines->where(
                'status',
                $request->string('status')->toString()
            ))
            ->values();
    }

    private function paginate(Collection $items, Request $request): LengthAwarePaginator
    {
        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    private function sort(Collection $creditLines, Request $request): Collection
    {
        $allowedColumns = [
            'name',
            'credit_limit',
            'used_amount',
            'available_amount',
            'days_remaining',
            'due_date',
            'status',
        ];
        $sortBy = in_array($request->input('sort_by'), $allowedColumns, true)
            ? $request->input('sort_by')
            : 'name';
        $descending = $request->input('direction') === 'desc';

        return ($descending
            ? $creditLines->sortByDesc($sortBy, SORT_NATURAL | SORT_FLAG_CASE)
            : $creditLines->sortBy($sortBy, SORT_NATURAL | SORT_FLAG_CASE))
            ->values();
    }

    private function logChange(
        Request $request,
        Customer $customer,
        string $action,
        array $oldValues
    ): void {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'company_id' => $request->user()->company_id,
            'action' => $action,
            'module' => 'collections',
            'description' => "Línea de crédito de {$customer->name} ".match ($action) {
                'create' => 'registrada',
                'update' => 'actualizada',
                default => 'eliminada',
            },
            'old_values' => $oldValues,
            'new_values' => $customer->only([
                'credit_limit',
                'credit_days',
                'credit_adjustment_balance',
                'credit_due_date',
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
