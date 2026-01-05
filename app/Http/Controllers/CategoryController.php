<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $categories = Category::where('company_id', $companyId)
            ->with('parent')
            ->withCount('products')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->when($request->parent_id, function ($query, $parentId) {
                $query->where('parent_id', $parentId);
            })
            ->orderBy('name')
            ->paginate(20);

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
            'filters' => $request->only(['search', 'parent_id']),
        ]);
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $parentCategories = Category::where('company_id', $companyId)
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Categories/Create', [
            'parentCategories' => $parentCategories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['slug'] = $validated['slug'] ?? \Illuminate\Support\Str::slug($validated['name']);

        $category = Category::create($validated);

        // Registrar actividad
        ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'action' => 'created',
            'model_type' => Category::class,
            'model_id' => $category->id,
            'description' => "Categoría '{$category->name}' creada",
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Categoría creada exitosamente.');
    }

    public function edit(Category $category)
    {
        // Verificar que pertenece a la empresa
        if ($category->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $companyId = auth()->user()->company_id;

        $parentCategories = Category::where('company_id', $companyId)
            ->whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Categories/Edit', [
            'category' => $category,
            'parentCategories' => $parentCategories,
        ]);
    }

    public function update(Request $request, Category $category)
    {
        // Verificar que pertenece a la empresa
        if ($category->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['slug'] = $validated['slug'] ?? \Illuminate\Support\Str::slug($validated['name']);

        $category->update($validated);

        // Registrar actividad
        ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'action' => 'updated',
            'model_type' => Category::class,
            'model_id' => $category->id,
            'description' => "Categoría '{$category->name}' actualizada",
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Categoría actualizada exitosamente.');
    }

    public function destroy(Category $category)
    {
        // Verificar que pertenece a la empresa
        if ($category->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        // Verificar que no tenga productos asociados
        if ($category->products()->count() > 0) {
            return back()->with('error', 'No se puede eliminar una categoría con productos asociados.');
        }

        // Verificar que no tenga subcategorías
        if ($category->children()->count() > 0) {
            return back()->with('error', 'No se puede eliminar una categoría con subcategorías.');
        }

        $categoryName = $category->name;
        $category->delete();

        // Registrar actividad
        ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'action' => 'deleted',
            'model_type' => Category::class,
            'model_id' => $category->id,
            'description' => "Categoría '{$categoryName}' eliminada",
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Categoría eliminada exitosamente.');
    }
}
