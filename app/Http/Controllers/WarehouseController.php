<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
/**
 * Controlador para la gestión de Almacenes y Bodegas.
 * Administra las ubicaciones físicas de inventario, controlando la disponibilidad
 * de stock por sede, la designación de almacenes predeterminados para transacciones
 * automáticas y la integridad de datos mediante logs de actividad.
 */
class WarehouseController extends Controller
{
    /**
     * Muestra el listado de almacenes asociados a la empresa del usuario.
     * @param  \Illuminate\Http\Request  $request Filtros opcionales (search, is_active).
     * @return \Inertia\Response Renderiza la vista de índice con paginación.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $warehouses = Warehouse::where('company_id', $companyId)
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->is_active);
            })
            ->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->paginate(20);

        return Inertia::render('Warehouses/Index', [
            'warehouses' => $warehouses,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }
    /**
     * Muestra el formulario para registrar un nuevo almacén.
     * @return \Inertia\Response
     */
    public function create()
    {
        return Inertia::render('Warehouses/Create');
    }
    /**
     * Almacena una nueva bodega y gestiona la exclusividad del almacén predeterminado.
     * @param  \Illuminate\Http\Request  $request Datos validados del almacén.
     * @return \Illuminate\Http\RedirectResponse Redirección al listado con mensaje de éxito.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'manager' => 'nullable|string|max:255',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        // Si se marca como predeterminado, desmarcar los otros almacenes
        if ($validated['is_default'] ?? false) {
            Warehouse::where('company_id', auth()->user()->company_id)
                ->update(['is_default' => false]);
        }

        $warehouse = Warehouse::create($validated);

        // Registrar la actividad en el log
        ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'action' => 'created',
            'model_type' => Warehouse::class,
            'model_id' => $warehouse->id,
            'description' => "Almacén '{$warehouse->name}' creado",
        ]);

        return redirect()->route('warehouses.index')
            ->with('success', 'Almacén creado exitosamente.');
    }
    /**
     * Muestra el formulario de edición para una bodega específica.
     * @param  \App\Models\Warehouse  $warehouse Instancia de la bodega a editar.
     * @return \Inertia\Response
     */
    public function edit(Warehouse $warehouse)
    {
        // Verificar que el almacén pertenece a la empresa del usuario
        if ($warehouse->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        return Inertia::render('Warehouses/Edit', [
            'warehouse' => $warehouse,
        ]);
    }
    /**
     * Actualiza la información técnica y de contacto de la bodega.
     * Asegura que solo un almacén por empresa mantenga el estado 'is_default'.
     * @param  \Illuminate\Http\Request  $request Datos actualizados.
     * @param  \App\Models\Warehouse  $warehouse
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Warehouse $warehouse)
    {
        // Verificar que el almacén pertenece a la empresa del usuario
        if ($warehouse->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'manager' => 'nullable|string|max:255',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        // Si se marca como predeterminado, desmarcar los otros almacenes
        if ($validated['is_default'] ?? false) {
            Warehouse::where('company_id', auth()->user()->company_id)
                ->where('id', '!=', $warehouse->id)
                ->update(['is_default' => false]);
        }

        $warehouse->update($validated);

        // Registrar la actividad en el log
        ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'action' => 'updated',
            'model_type' => Warehouse::class,
            'model_id' => $warehouse->id,
            'description' => "Almacén '{$warehouse->name}' actualizado",
        ]);

        return redirect()->route('warehouses.index')
            ->with('success', 'Almacén actualizado exitosamente.');
    }
    /**
     * Realiza la eliminación física de la bodega previo cumplimiento de reglas de negocio.
     * Verifica que la bodega no sea la predeterminada y que no posea existencias
     * físicas de productos para evitar inconsistencias en el inventario.
     * @param  \App\Models\Warehouse  $warehouse
     * @return \Illuminate\Http\RedirectResponse Redirección con estado de la operación.
     */
    public function destroy(Warehouse $warehouse)
    {
        // Verificar que el almacén pertenece a la empresa del usuario
        if ($warehouse->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        // Verificar que no sea el almacén predeterminado antes de eliminar
        if ($warehouse->is_default) {
            return back()->with('error', 'No se puede eliminar el almacén predeterminado.');
        }

        // Verificar que no tenga productos con stock
        if ($warehouse->stock()->where('quantity', '>', 0)->count() > 0) {
            return back()->with('error', 'No se puede eliminar un almacén con stock.');
        }

        $warehouseName = $warehouse->name;
        $warehouse->delete();

        // Registrar la actividad en el log
        ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'action' => 'deleted',
            'model_type' => Warehouse::class,
            'model_id' => $warehouse->id,
            'description' => "Almacén '{$warehouseName}' eliminado",
        ]);

        return redirect()->route('warehouses.index')
            ->with('success', 'Almacén eliminado exitosamente.');
    }
}
