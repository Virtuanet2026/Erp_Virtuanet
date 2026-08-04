<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class CourierProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $this->courier($request);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['prohibited'],
        ]);

        $user->update($validated);

        return $this->profileResponse($user->fresh(), 'Perfil actualizado correctamente.');
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $user = $this->courier($request);
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $previousAvatar = $user->avatar;
        $user->avatar = $request->file('avatar')->store('avatars', 'public');
        $user->save();

        if ($previousAvatar) {
            Storage::disk('public')->delete($previousAvatar);
        }

        return $this->profileResponse($user->fresh(), 'Foto de perfil actualizada correctamente.');
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $this->courier($request);
        $avatar = $user->avatar;

        $user->update(['avatar' => null]);

        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }

        return $this->profileResponse($user->fresh(), 'Foto de perfil eliminada correctamente.');
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $this->courier($request);
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->update(['password' => $validated['password']]);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }

    private function courier(Request $request): User
    {
        $user = $request->user();

        abort_unless($user?->is_active && $user->hasRole('Repartidor'), 403);

        return $user;
    }

    private function profileResponse(User $user, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->avatar_url,
                'company_id' => $user->company_id,
            ],
        ]);
    }
}
