<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

/**
 * Controlador para la gestión de usuarios y seguridad.
 * Se encarga de la administración de cuentas de usuario, asignación de roles mediante
 * el paquete Spatie Permissions, control de acceso por empresa (multi-tenancy)
 * y trazabilidad de acciones mediante logs de actividad.
 */
class UserController extends Controller
{
    /**
     * Muestra el listado de usuarios de la empresa actual.
     *
     * @param  \Illuminate\Http\Request  $request  Filtros de búsqueda (name, email).
     * @return \Inertia\Response Renderiza la vista Users/Index con paginación.
     */
    public function index(Request $request)
    {
        $query = User::with(['roles', 'company'])
            ->when(Auth::user()->company_id, function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            });

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $users = $query->latest()->paginate(10);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Muestra el formulario para registrar un nuevo usuario y sus roles.
     *
     * @return \Inertia\Response Vista Users/Create con listado de roles disponibles.
     */
    public function create()
    {
        $roles = Role::all();

        return Inertia::render('Users/Create', [
            'roles' => $roles,
        ]);
    }

    /**
     * Almacena un nuevo usuario en la base de datos y asigna roles iniciales.
     * Cifra la contraseña mediante Bcrypt y registra la creación en el log de auditoría.
     *
     * @param  \Illuminate\Http\Request  $request  Datos del usuario (name, email, password, role).
     * @return \Illuminate\Http\RedirectResponse Redirección con mensaje de éxito.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        $user->assignRole($validated['role']);

        // Registrar la actividad en el log
        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'create',
            'module' => 'users',
            'description' => "Usuario {$user->name} creado",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Usuario creado exitosamente');
    }

    /**
     * Muestra los detalles de un usuario, incluyendo su historial de actividad reciente.
     *
     * @param  \App\Models\User  $user  Instancia del usuario a consultar.
     * @return \Inertia\Response Vista Users/Show con relaciones cargadas.
     */
    public function show(Request $request, User $user)
    {
        $this->ensureSameCompany($request, $user);
        $user->load(['roles', 'company', 'activityLogs' => function ($q) {
            $q->latest()->limit(10);
        }]);
        $session = DB::table('sessions')
            ->where('user_id', $user->id)
            ->latest('last_activity')
            ->first();

        return Inertia::render('Users/Show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->avatar_url,
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('name')->values(),
                'company' => $user->company?->name,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
                'session' => $session ? [
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity_at' => date(DATE_ATOM, $session->last_activity),
                ] : null,
                'activity_logs' => $user->activityLogs->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'module' => $log->module,
                    'description' => $log->description,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    /**
     * Muestra el formulario de edición para un usuario específico.
     *
     * @return \Inertia\Response Vista Users/Edit con los roles actuales del usuario.
     */
    public function edit(Request $request, User $user)
    {
        $this->ensureSameCompany($request, $user);
        $roles = Role::all();
        $user->load('roles');

        return Inertia::render('Users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'role' => $user->roles->first()?->name,
            ],
            'roles' => $roles->map(fn (Role $role) => [
                'name' => $role->name,
            ])->values(),
        ]);
    }

    /**
     * Actualiza la información del usuario y sincroniza sus roles.
     * Registra los valores antiguos y nuevos en el ActivityLog para fines de auditoría.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        $this->ensureSameCompany($request, $user);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:20',
            'role' => 'required|exists:roles,name',
            'is_active' => 'boolean',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if ($user->is($request->user()) && ! ($validated['is_active'] ?? true)) {
            return back()->withErrors([
                'is_active' => 'No puedes desactivar tu propia cuenta.',
            ]);
        }

        $oldValues = [
            ...$user->only(['name', 'email', 'phone', 'is_active']),
            'role' => $user->roles()->first()?->name,
        ];
        $passwordChanged = filled($validated['password'] ?? null);
        $values = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ];

        if ($passwordChanged) {
            $values['password'] = Hash::make($validated['password']);
        }

        $user->update($values);

        $user->syncRoles([$validated['role']]);

        // Registrar la actividad en el log
        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'users',
            'description' => "Usuario {$user->name} actualizado"
                .($passwordChanged ? ' y contraseña restablecida' : ''),
            'old_values' => $oldValues,
            'new_values' => [
                ...$user->only(['name', 'email', 'phone', 'is_active']),
                'role' => $validated['role'],
                'password_changed' => $passwordChanged,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Usuario actualizado exitosamente');
    }

    /**
     * Realiza la desactivación lógica (Soft Delete) de un usuario.
     * Protege la operación mediante una transacción de base de datos para asegurar
     * que el registro en el ActivityLog sea exitoso antes de eliminar al usuario.
     *
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Exception Si ocurre un error de integridad o de base de datos.
     */
    public function destroy(User $user, Request $request)
    {
        $this->ensureSameCompany($request, $user);

        if ($user->is($request->user())) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        // Iniciamos la transacción: Todo o nada
        DB::beginTransaction();

        try {
            // 1. Registro de Actividad
            ActivityLog::create([
                'user_id' => Auth::id(),
                'company_id' => Auth::user()->company_id,
                'action' => 'delete',
                'module' => 'users',
                'description' => "Usuario {$user->name} desactivado (Soft Delete)",
                'old_values' => $user->toArray(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            // 2. Eliminación lógica (Soft Delete)
            // Gracias al trait SoftDeletes en el modelo, esto solo llenará deleted_at
            $user->delete();

            // Si ambas operaciones son exitosas, confirmamos en la DB
            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'Usuario desactivado exitosamente.');

        } catch (\Exception $e) {
            // Si algo falla, el log no se crea y el usuario no se toca
            DB::rollBack();

            Log::error("Error desactivando usuario ID {$user->id}: ".$e->getMessage());

            return redirect()->route('users.index')
                ->with('error', 'No se pudo desactivar el usuario debido a un error de integridad.');
        }
    }

    private function ensureSameCompany(Request $request, User $user): void
    {
        abort_unless(
            (int) $user->company_id === (int) $request->user()->company_id,
            404
        );
    }
}
