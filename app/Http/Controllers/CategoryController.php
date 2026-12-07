<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ClassificationRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('tickets')
            ->with(['classificationRules' => fn ($q) => $q->orderBy('priority')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Category::query()->create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'color' => strtoupper($validated['color']),
            'is_default' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? 50),
            'is_active' => true,
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'color' => strtoupper($validated['color']),
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'keyword' => ['required', 'string', 'max:150'],
            'target_field' => ['required', Rule::in(['all', 'problem', 'reason', 'solution'])],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        ClassificationRule::query()->create([
            'category_id' => $validated['category_id'],
            'keyword' => strtolower(trim($validated['keyword'])),
            'target_field' => $validated['target_field'],
            'priority' => $validated['priority'],
            'is_active' => true,
        ]);

        return redirect()->route('categories.index')->with('success', 'Aturan klasifikasi keyword berhasil ditambahkan.');
    }

    public function destroyRule(ClassificationRule $rule): RedirectResponse
    {
        $rule->delete();

        return redirect()->route('categories.index')->with('success', 'Aturan klasifikasi berhasil dihapus.');
    }
}

