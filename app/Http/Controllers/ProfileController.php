<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
/**
 * Controlador para la gestión del perfil del usuario autenticado.
 * Permite a los usuarios actualizar su información personal, gestionar la
 * verificación de correo electrónico y realizar la eliminación de su cuenta
 * de forma segura dentro del sistema.
 */
class ProfileController extends Controller
{
    /**
     * Muestra el formulario de edición del perfil del usuario.
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response Renderiza la vista Profile/Edit mediante Inertia.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Actualiza la información básica del perfil del usuario.
     * Valida los datos recibidos y gestiona el estado de verificación si el
     * correo electrónico ha sido modificado.
     * @param  \App\Http\Requests\ProfileUpdateRequest  $request Objeto de petición validado.
     * @return \Illuminate\Http\RedirectResponse Redirección a la vista de edición.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->safe()->except(['avatar', 'remove_avatar']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->boolean('remove_avatar') && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Elimina permanentemente la cuenta del usuario autenticado.
     * Requiere la confirmación de la contraseña actual, cierra la sesión del usuario
     * y limpia los datos de sesión remanentes antes de la redirección.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse Redirección a la página de inicio.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->forceDelete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
