<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ProductCategory::orderBy('name')->get();

        return view('master.categories', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:product_categories,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = ProductCategory::create([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Category "' . $category->name . '" added successfully.',
                'data' => $category,
            ]);
        }

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Category "' . $category->name . '" added successfully.');
    }

    public function update(Request $request, ProductCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_categories', 'name')->ignore($category->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', $category->is_active),
        ]);

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Category "' . $category->name . '" updated.');
    }

    public function toggle(ProductCategory $category): RedirectResponse
    {
        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Category "' . $category->name . '" marked as ' . ($category->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('master.categories.index')
            ->with('success', 'Category "' . $name . '" deleted.');
    }
}
