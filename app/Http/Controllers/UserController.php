<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
     * @param  \Illuminate\Http\Request  $request Filtros de búsqueda (name, email).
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
            'filters' => $request->only(['search'])
        ]);
    }
    /**
     * Muestra el formulario para registrar un nuevo usuario y sus roles.
     * @return \Inertia\Response Vista Users/Create con listado de roles disponibles.
     */
    public function create()
    {
        $roles = Role::all();
        
        return Inertia::render('Users/Create', [
            'roles' => $roles
        ]);
    }
    /**
     * Almacena un nuevo usuario en la base de datos y asigna roles iniciales.
     * Cifra la contraseña mediante Bcrypt y registra la creación en el log de auditoría.
     * @param  \Illuminate\Http\Request  $request Datos del usuario (name, email, password, role).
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
     * @param  \App\Models\User  $user Instancia del usuario a consultar.
     * @return \Inertia\Response Vista Users/Show con relaciones cargadas.
     */
    public function show(User $user)
    {
        $user->load(['roles', 'company', 'activityLogs' => function ($q) {
            $q->latest()->limit(10);
        }]);

        return Inertia::render('Users/Show', [
            'user' => $user
        ]);
    }
    /**
     * Muestra el formulario de edición para un usuario específico.
     * @param  \App\Models\User  $user
     * @return \Inertia\Response Vista Users/Edit con los roles actuales del usuario.
     */
    public function edit(User $user)
    {
        $roles = Role::all();
        $user->load('roles');

        return Inertia::render('Users/Edit', [
            'user' => $user,
            'roles' => $roles
        ]);
    }
    /**
     * Actualiza la información del usuario y sincroniza sus roles.
     * Registra los valores antiguos y nuevos en el ActivityLog para fines de auditoría.
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'role' => 'required|exists:roles,name',
            'is_active' => 'boolean',
        ]);

        $oldValues = $user->toArray();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $user->syncRoles([$validated['role']]);

        // Registrar la actividad en el log
        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'action' => 'update',
            'module' => 'users',
            'description' => "Usuario {$user->name} actualizado",
            'old_values' => $oldValues,
            'new_values' => $user->toArray(),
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
     * @param  \App\Models\User  $user
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception Si ocurre un error de integridad o de base de datos.
     */
    public function destroy(User $user, Request $request)
    {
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

            Log::error("Error desactivando usuario ID {$user->id}: " . $e->getMessage());

            return redirect()->route('users.index')
                ->with('error', 'No se pudo desactivar el usuario debido a un error de integridad.');
        }
    }
}
