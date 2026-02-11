<?php

namespace App\Http\Controllers;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $query = Promotion::query();
        
        // Filtros
        if ($request->filled('search')) {
            $query->where('nombre', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->filled('activa')) {
            $query->where('activa', $request->activa);
        }
        if ($request->filled('desde') || $request->filled('hasta')) {
            $query->entreFechas($request->desde, $request->hasta);
        }

        $promotions = $query
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Promotions/Index', [
            'promotions' => $promotions,
            'filters' => $request->only([
                'search',
                'tipo',
                'activa',
                'desde',
                'hasta',
            ]),
            'breadcrumbs' => [
                [
                    'label' => 'Inicio',
                    'href' => route('dashboard'),
                ],
                [
                    'label' => 'Promociones',
                    'href' => route('promotions.index'),
                ],
            ],
            'can' => [
                'create' => auth()->user()->can('promotions.create'),
                'edit' => auth()->user()->can('promotions.edit'),
                'delete' => auth()->user()->can('promotions.delete'),
                'toggle' => auth()->user()->can('promotions.toggle'),
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('Promotions/Create', [
            'breadcrumbs' => [
                [
                    'label' => 'Inicio',
                    'href' => route('dashboard'),
                ],
                [
                    'label' => 'Promociones',
                    'href' => route('promotions.index'),
                ],
                [
                    'label' => 'Crear',
                ],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255|unique:promotions,nombre',
            'descripcion' => 'nullable|string',
            'tipo' => 'required|in:porcentaje,monto_fijo,2x1',
            'descuento' => [
                'nullable',
                'required_if:tipo,porcentaje,monto_fijo',
                'numeric',
                Rule::when($request->tipo === 'porcentaje', ['between:0,100']),
                Rule::when($request->tipo === 'monto_fijo', ['gte:1']),
            ],
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'activa' => 'boolean',
        ]);

        if (!empty($validated['activa'])) {
            Promotion::where('activa', true)->update(['activa' => false]);
        }

        Promotion::create($validated);

        return redirect()->route('promotions.index')
            ->with('success', 'Promocion creada exitosamente.');
    }

    public function edit(Promotion $promotion)
    {
        return Inertia::render('Promotions/Edit', [
            'promotion' => $promotion,
            'breadcrumbs' => [
                [
                    'label' => 'Inicio',
                    'href' => route('dashboard'),
                ],
                [
                    'label' => 'Promociones',
                    'href' => route('promotions.index'),
                ],
                [
                    'label' => 'Editar',
                ],
            ],
        ]);
    }

    public function update(Request $request, Promotion $promotion)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255|unique:promotions,nombre,' . $promotion->id,
            'descripcion' => 'nullable|string',
            'tipo' => 'required|in:porcentaje,monto_fijo,2x1',
            'descuento' => [
                'nullable',
                'required_if:tipo,porcentaje,monto_fijo',
                'numeric',
                Rule::when($request->tipo === 'porcentaje', ['between:0,100']),
                Rule::when($request->tipo === 'monto_fijo', ['gte:1']),
            ],
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'activa' => 'boolean',
        ]);

        if (!empty($validated['activa'])) {
            Promotion::where('activa', true)
                ->where('id', '!=', $promotion->id)
                ->update(['activa' => false]);
        }

        $promotion->update($validated);

        return redirect()->route('promotions.index')
            ->with('success', 'Promocion actualizada exitosamente.');
    }

    public function destroy(Promotion $promotion)
    {
        $promotion->delete();

        return redirect()->route('promotions.index')
            ->with('success', 'Promocion eliminada exitosamente.');
    }

    public function toggle(Promotion $promotion)
    {
        $nextState = ! $promotion->activa;

        if ($nextState) {
            Promotion::where('activa', true)
                ->where('id', '!=', $promotion->id)
                ->update(['activa' => false]);
        }

        $promotion->update([
            'activa' => $nextState,
        ]);

        return back()->with('success', 'Estado de la promoción actualizado');
    }

}