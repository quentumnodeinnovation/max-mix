<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ProductStyle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductStyleController extends Controller
{
    public function index(Request $request): View
    {
        $styles = ProductStyle::orderBy('name')->get();

        return view('master.styles', [
            'styles' => $styles,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:product_styles,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $style = ProductStyle::create([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Style "' . $style->name . '" added successfully.',
                'data' => $style,
            ]);
        }

        return redirect()
            ->route('master.styles.index')
            ->with('success', 'Style "' . $style->name . '" added successfully.');
    }

    public function update(Request $request, ProductStyle $style): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_styles', 'name')->ignore($style->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $style->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', $style->is_active),
        ]);

        return redirect()
            ->route('master.styles.index')
            ->with('success', 'Style "' . $style->name . '" updated.');
    }

    public function toggle(ProductStyle $style): RedirectResponse
    {
        $style->update([
            'is_active' => ! $style->is_active,
        ]);

        return redirect()
            ->route('master.styles.index')
            ->with('success', 'Style "' . $style->name . '" marked as ' . ($style->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(ProductStyle $style): RedirectResponse
    {
        $name = $style->name;
        $style->delete();

        return redirect()
            ->route('master.styles.index')
            ->with('success', 'Style "' . $name . '" deleted.');
    }
}
