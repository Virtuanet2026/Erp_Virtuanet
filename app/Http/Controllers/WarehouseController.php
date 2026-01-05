<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WarehouseController extends Controller
{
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

    public function create()
    {
        return Inertia::render('Warehouses/Create');
    }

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
