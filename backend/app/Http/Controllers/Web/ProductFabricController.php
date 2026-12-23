<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ProductFabric;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductFabricController extends Controller
{
    public function index(Request $request): View
    {
        $fabrics = ProductFabric::orderBy('name')->get();

        return view('master.fabrics', [
            'fabrics' => $fabrics,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:product_fabrics,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $fabric = ProductFabric::create([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Fabric "' . $fabric->name . '" added successfully.',
                'data' => $fabric,
            ]);
        }

        return redirect()
            ->route('master.fabrics.index')
            ->with('success', 'Fabric "' . $fabric->name . '" added successfully.');
    }

    public function update(Request $request, ProductFabric $fabric): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_fabrics', 'name')->ignore($fabric->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $fabric->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', $fabric->is_active),
        ]);

        return redirect()
            ->route('master.fabrics.index')
            ->with('success', 'Fabric "' . $fabric->name . '" updated.');
    }

    public function toggle(ProductFabric $fabric): RedirectResponse
    {
        $fabric->update([
            'is_active' => ! $fabric->is_active,
        ]);

        return redirect()
            ->route('master.fabrics.index')
            ->with('success', 'Fabric "' . $fabric->name . '" marked as ' . ($fabric->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(ProductFabric $fabric): RedirectResponse
    {
        $name = $fabric->name;
        $fabric->delete();

        return redirect()
            ->route('master.fabrics.index')
            ->with('success', 'Fabric "' . $name . '" deleted.');
    }
}
