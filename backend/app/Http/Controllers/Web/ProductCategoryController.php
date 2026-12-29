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
        $search = trim((string) $request->query('search', ''));
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = ProductCategory::orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $categories = $query->get();

        return view('master.categories', compact('categories', 'search', 'fromDate', 'toDate'));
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
                'data' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'is_active' => (bool) $category->is_active,
                    'update_url' => route('master.categories.update', $category),
                    'toggle_url' => route('master.categories.toggle', $category),
                    'destroy_url' => route('master.categories.destroy', $category),
                ],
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
