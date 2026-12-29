<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ProductFit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductFitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = ProductFit::orderBy('name');
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $fits = $query->get();

        return view('master.fits', compact('fits', 'search', 'fromDate', 'toDate'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:product_fits,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $fit = ProductFit::create([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Fit "' . $fit->name . '" added successfully.',
                'data' => [
                    'id' => $fit->id,
                    'name' => $fit->name,
                    'is_active' => (bool) $fit->is_active,
                    'update_url' => route('master.fits.update', $fit),
                    'toggle_url' => route('master.fits.toggle', $fit),
                    'destroy_url' => route('master.fits.destroy', $fit),
                ],
            ]);
        }

        return redirect()
            ->route('master.fits.index')
            ->with('success', 'Fit "' . $fit->name . '" added successfully.');
    }

    public function update(Request $request, ProductFit $fit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_fits', 'name')->ignore($fit->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $fit->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', $fit->is_active),
        ]);

        return redirect()
            ->route('master.fits.index')
            ->with('success', 'Fit "' . $fit->name . '" updated.');
    }

    public function toggle(ProductFit $fit): RedirectResponse
    {
        $fit->update([
            'is_active' => ! $fit->is_active,
        ]);

        return redirect()
            ->route('master.fits.index')
            ->with('success', 'Fit "' . $fit->name . '" marked as ' . ($fit->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(ProductFit $fit): RedirectResponse
    {
        $name = $fit->name;
        $fit->delete();

        return redirect()
            ->route('master.fits.index')
            ->with('success', 'Fit "' . $name . '" deleted.');
    }
}
