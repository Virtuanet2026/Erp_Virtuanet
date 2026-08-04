<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\DailyCashClosure;
use App\Models\User;
use App\Services\CashClosureService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashClosureController extends Controller
{
    public function __construct(private readonly CashClosureService $service) {}

    public function index(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $canManage = $this->canManage();
        $date = Carbon::parse($request->input('date', now()->toDateString()))->startOfDay();
        $cashiers = User::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->role('Cajera')
            ->select('id', 'name', 'email', 'avatar')
            ->orderBy('name')
            ->get();

        if (! $canManage) {
            abort_unless(Auth::user()->hasRole('Cajera'), 403);
        }

        $requestedUserId = $request->integer('user_id');
        $targetUserId = $canManage
            ? $cashiers->firstWhere('id', $requestedUserId)?->id ?? $cashiers->first()?->id
            : Auth::id();
        $cashier = $targetUserId
            ? User::query()
                ->where('company_id', $companyId)
                ->role('Cajera')
                ->find($targetUserId)
            : null;

        $commissionRate = $this->commissionRate($companyId);
        $closure = $targetUserId
            ? DailyCashClosure::query()
                ->with(['cashier:id,name,email', 'closedBy:id,name'])
                ->where('company_id', $companyId)
                ->where('user_id', $targetUserId)
                ->whereDate('closure_date', $date)
                ->first()
            : null;

        $summary = $targetUserId
            ? ($closure
                ? $this->summaryFromClosure($closure)
                : $this->service->summarize($companyId, $targetUserId, $date, $commissionRate))
            : $this->emptySummary($commissionRate);

        $history = DailyCashClosure::query()
            ->with('cashier:id,name,email')
            ->where('company_id', $companyId)
            ->when(! $canManage, fn ($query) => $query->where('user_id', Auth::id()))
            ->latest('closure_date')
            ->latest('closed_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('CashClosures/Index', [
            'summary' => $summary,
            'closure' => $closure,
            'history' => $history,
            'cashier' => $cashier ? [
                ...$cashier->only(['id', 'name', 'email', 'avatar_url']),
                'role_label' => 'Cajera',
            ] : null,
            'cashiers' => $canManage
                ? $cashiers->map(fn (User $user) => [
                    ...$user->only(['id', 'name', 'email', 'avatar_url']),
                    'role_label' => 'Cajera',
                ])->values()
                : [],
            'filters' => [
                'date' => $date->toDateString(),
                'user_id' => $targetUserId,
            ],
            'canManage' => $canManage,
            'canClose' => $cashier
                && Auth::user()->hasRole('Cajera')
                && $targetUserId === Auth::id()
                && ! $closure
                && $date->lte(today())
                && $summary['sales_count'] > 0
                && Auth::user()->can('cash_closures.create'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->can('cash_closures.create'), 403);
        abort_unless(Auth::user()->hasRole('Cajera'), 403);

        $validated = $request->validate([
            'closure_date' => ['required', 'date', 'before_or_equal:today'],
            'counted_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $companyId = Auth::user()->company_id;
        $userId = Auth::id();
        $date = Carbon::parse($validated['closure_date'])->startOfDay();

        $closure = DB::transaction(function () use ($companyId, $userId, $date, $validated) {
            $existing = DailyCashClosure::query()
                ->where('company_id', $companyId)
                ->where('user_id', $userId)
                ->whereDate('closure_date', $date)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                abort(422, 'La caja de esta fecha ya fue cerrada.');
            }

            $summary = $this->service->summarize(
                $companyId,
                $userId,
                $date,
                $this->commissionRate($companyId),
            );

            abort_if($summary['sales_count'] === 0, 422, 'No existen ventas confirmadas para cerrar en esta fecha.');

            $countedCash = (float) $validated['counted_cash'];

            $closure = DailyCashClosure::query()->create([
                'company_id' => $companyId,
                'user_id' => $userId,
                'closed_by' => $userId,
                'closure_number' => sprintf('CC-%s-%04d', $date->format('Ymd'), $userId),
                'closure_date' => $date,
                'closed_at' => now(),
                ...$summary,
                'counted_cash' => $countedCash,
                'cash_difference' => $countedCash - $summary['expected_cash'],
                'notes' => $validated['notes'] ?? null,
            ]);

            ActivityLog::query()->create([
                'user_id' => $userId,
                'company_id' => $companyId,
                'action' => 'create',
                'module' => 'cash_closures',
                'description' => "Cierre de caja {$closure->closure_number} registrado.",
                'new_values' => [
                    'total_sales' => $closure->total_sales,
                    'collected_amount' => $closure->collected_amount,
                    'commission_amount' => $closure->commission_amount,
                    'cash_difference' => $closure->cash_difference,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $closure;
        });

        return redirect()
            ->route('cash-closures.index', [
                'date' => $closure->closure_date->toDateString(),
                'user_id' => $closure->user_id,
            ])
            ->with('success', "Cierre {$closure->closure_number} registrado correctamente.");
    }

    public function pdf(Request $request, DailyCashClosure $cashClosure)
    {
        $this->authorizeClosure($cashClosure);
        $cashClosure->load(['cashier', 'closedBy', 'company']);

        $pdf = Pdf::loadView('prints.cash_closure_pdf', [
            'closure' => $cashClosure,
            'company' => $cashClosure->company,
        ]);
        $filename = "cierre_{$cashClosure->closure_number}.pdf";

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    public function ticket(Request $request, DailyCashClosure $cashClosure)
    {
        $this->authorizeClosure($cashClosure);
        $cashClosure->load(['cashier', 'closedBy', 'company']);
        $width = in_array((int) $request->query('width', 80), [58, 80], true)
            ? (int) $request->query('width', 80)
            : 80;

        return view('prints.cash_closure_ticket', [
            'closure' => $cashClosure,
            'company' => $cashClosure->company,
            'width' => $width,
        ]);
    }

    public function excel(DailyCashClosure $cashClosure): StreamedResponse
    {
        $this->authorizeClosure($cashClosure);
        $cashClosure->load('cashier');

        return response()->streamDownload(function () use ($cashClosure): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['CIERRE DE CAJA', $cashClosure->closure_number], ';');
            fputcsv($output, ['Fecha', $cashClosure->closure_date->format('d/m/Y')], ';');
            fputcsv($output, ['Cajera/o', $cashClosure->cashier->name], ';');
            fputcsv($output, ['Ventas', $cashClosure->sales_count], ';');
            fputcsv($output, ['Total vendido', $cashClosure->total_sales], ';');
            fputcsv($output, ['Total cobrado', $cashClosure->collected_amount], ';');
            fputcsv($output, ['Pendiente', $cashClosure->pending_amount], ';');
            fputcsv($output, ['Efectivo esperado', $cashClosure->expected_cash], ';');
            fputcsv($output, ['Efectivo declarado', $cashClosure->counted_cash], ';');
            fputcsv($output, ['Diferencia', $cashClosure->cash_difference], ';');
            fputcsv($output, ['Comisión %', $cashClosure->commission_rate], ';');
            fputcsv($output, ['Comisión', $cashClosure->commission_amount], ';');
            fputcsv($output, [], ';');
            fputcsv($output, ['Número', 'Hora', 'Cliente', 'Documento', 'Total', 'Cobrado', 'Pendiente', 'Estado'], ';');

            foreach ($cashClosure->sales_snapshot as $sale) {
                fputcsv($output, [
                    $sale['sale_number'],
                    isset($sale['created_at']) ? Carbon::parse($sale['created_at'])->format('H:i') : '',
                    $sale['customer'],
                    $sale['document_type'],
                    $sale['total'],
                    $sale['paid_amount'],
                    $sale['balance'],
                    $sale['payment_status'],
                ], ';');

                foreach ($sale['items'] as $item) {
                    fputcsv($output, [
                        '',
                        '',
                        "  {$item['name']} ({$item['sku']})",
                        '',
                        $item['total'],
                        "Cantidad: {$item['quantity']}",
                        "P.Unit: {$item['unit_price']}",
                        '',
                    ], ';');
                }
            }

            fclose($output);
        }, "cierre_{$cashClosure->closure_number}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizeClosure(DailyCashClosure $closure): void
    {
        abort_unless($closure->company_id === Auth::user()->company_id, 403);
        abort_unless(
            $closure->user_id === Auth::id() || $this->canManage(),
            403,
        );
    }

    private function canManage(): bool
    {
        return Auth::user()->can('reports.view') || Auth::user()->can('users.view');
    }

    private function commissionRate(int $companyId): float
    {
        return (float) (CompanySetting::query()
            ->where('company_id', $companyId)
            ->value('cashier_commission_rate') ?? 1);
    }

    private function summaryFromClosure(DailyCashClosure $closure): array
    {
        return [
            'sales_count' => $closure->sales_count,
            'subtotal' => (float) $closure->subtotal,
            'discount_amount' => (float) $closure->discount_amount,
            'tax_amount' => (float) $closure->tax_amount,
            'total_sales' => (float) $closure->total_sales,
            'collected_amount' => (float) $closure->collected_amount,
            'pending_amount' => (float) $closure->pending_amount,
            'payment_breakdown' => $closure->payment_breakdown,
            'expected_cash' => (float) $closure->expected_cash,
            'commission_rate' => (float) $closure->commission_rate,
            'commission_amount' => (float) $closure->commission_amount,
            'sales_snapshot' => $closure->sales_snapshot,
        ];
    }

    private function emptySummary(float $commissionRate): array
    {
        return [
            'sales_count' => 0,
            'subtotal' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_sales' => 0,
            'collected_amount' => 0,
            'pending_amount' => 0,
            'payment_breakdown' => [],
            'expected_cash' => 0,
            'commission_rate' => $commissionRate,
            'commission_amount' => 0,
            'sales_snapshot' => [],
        ];
    }
}
