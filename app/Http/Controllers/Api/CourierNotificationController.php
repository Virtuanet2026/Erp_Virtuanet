<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourierNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->courier($request);
        $validated = $request->validate([
            'after' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $notifications = $user->notifications()
            ->when(
                $validated['after'] ?? null,
                fn ($query, $after) => $query->where(
                    'created_at',
                    '>=',
                    Carbon::parse($after)->subSeconds(2)
                )
            )
            ->latest()
            ->limit($validated['limit'] ?? 50)
            ->get()
            ->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => $notification->data['type'] ?? 'notification',
                'title' => $notification->data['title'] ?? 'Aviso',
                'message' => $notification->data['message'] ?? '',
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        $user = $this->courier($request);
        $item = $user->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return response()->json(['message' => 'Notificación marcada como leída.']);
    }

    private function courier(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->is_active && $user->hasRole('Repartidor'), 403);

        return $user;
    }
}
