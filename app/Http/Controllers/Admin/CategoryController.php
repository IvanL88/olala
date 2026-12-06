<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validateCategory($request);
        Category::query()->create($data + [
            'slug' => $this->uniqueSlug($data['name']),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Categoría creada.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validateCategory($request, $category);
        if (in_array($category->slug, ['ellas', 'ellos', 'ofertas'], true)) {
            unset($data['kind']);
        }
        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Categoría actualizada.');
    }

    public function toggle(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active ? 'Categoría visible en la tienda.' : 'Categoría oculta.');
    }

    /** @return array<string, mixed> */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $locked = $category && in_array($category->slug, ['ellas', 'ellos', 'ofertas'], true);
        $data = $request->validate([
            'name' => 'required|string|max:125',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'kind' => [$locked ? 'nullable' : 'required', Rule::in(['primary', 'extra', 'featured'])],
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'kind.required' => 'Elegí el tipo de categoría.',
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        if ($locked) {
            unset($data['kind']);
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'categoria';
        $slug = $base;
        $suffix = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
