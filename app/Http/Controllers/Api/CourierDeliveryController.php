<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourierDeliveryResource;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourierDeliveryController extends Controller
{
    public function index(Request $request)
    {
        $user = $this->courier($request);
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'assigned', 'out_for_delivery', 'delivered', 'failed'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $deliveries = Sale::query()
            ->where('company_id', $user->company_id)
            ->where('requires_delivery', true)
            ->where('status', 'confirmed')
            ->where(function ($query) use ($user) {
                $query->whereNull('assigned_courier_id')
                    ->orWhere('assigned_courier_id', $user->id);
            })
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('delivery_status', $status))
            ->with(['customer', 'assignedCourier'])
            ->orderByRaw("CASE WHEN delivery_status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate($validated['per_page'] ?? 20);

        return CourierDeliveryResource::collection($deliveries);
    }

    public function show(Request $request, Sale $sale): CourierDeliveryResource
    {
        $user = $this->courier($request);
        $this->ensureVisible($sale, $user->id, $user->company_id);

        return new CourierDeliveryResource(
            $sale->load(['customer', 'assignedCourier', 'items.product'])
        );
    }

    public function claim(Request $request, Sale $sale): JsonResponse|CourierDeliveryResource
    {
        $user = $this->courier($request);

        $delivery = DB::transaction(function () use ($sale, $user) {
            $lockedSale = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            abort_unless(
                $lockedSale->company_id === $user->company_id
                && $lockedSale->requires_delivery
                && $lockedSale->status === 'confirmed',
                404
            );

            if ($lockedSale->assigned_courier_id && $lockedSale->assigned_courier_id !== $user->id) {
                return null;
            }

            $lockedSale->update([
                'assigned_courier_id' => $user->id,
                'delivery_status' => 'assigned',
            ]);

            return $lockedSale;
        });

        if (! $delivery) {
            return response()->json([
                'message' => 'El despacho ya fue tomado por otro repartidor.',
            ], 409);
        }

        return new CourierDeliveryResource(
            $delivery->load(['customer', 'assignedCourier', 'items.product'])
        );
    }

    public function updateStatus(Request $request, Sale $sale): CourierDeliveryResource
    {
        $user = $this->courier($request);

        abort_unless(
            $sale->company_id === $user->company_id
            && $sale->requires_delivery
            && $sale->assigned_courier_id === $user->id,
            403
        );

        $validated = $request->validate([
            'status' => ['required', Rule::in(['out_for_delivery', 'delivered', 'failed'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $transitions = [
            'assigned' => ['out_for_delivery', 'failed'],
            'out_for_delivery' => ['delivered', 'failed'],
        ];

        abort_unless(
            in_array($validated['status'], $transitions[$sale->delivery_status] ?? [], true),
            422,
            'Cambio de estado no permitido.'
        );

        $sale->update([
            'delivery_status' => $validated['status'],
            'delivery_notes' => $validated['notes'] ?? $sale->delivery_notes,
            'delivered_at' => $validated['status'] === 'delivered' ? now() : null,
        ]);

        return new CourierDeliveryResource(
            $sale->fresh()->load(['customer', 'assignedCourier', 'items.product'])
        );
    }

    private function courier(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->is_active && $user->hasRole('Repartidor'), 403);

        return $user;
    }

    private function ensureVisible(Sale $sale, int $userId, int $companyId): void
    {
        abort_unless(
            $sale->company_id === $companyId
            && $sale->requires_delivery
            && $sale->status === 'confirmed'
            && (! $sale->assigned_courier_id || $sale->assigned_courier_id === $userId),
            404
        );
    }
}
