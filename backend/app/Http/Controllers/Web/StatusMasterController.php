<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\StatusMaster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StatusMasterController extends Controller
{
    public function index(Request $request): View
    {
        $module = strtolower(trim((string) $request->query('module', 'all')));

        $query = StatusMaster::orderBy('module')
            ->orderBy('sort_order')
            ->orderBy('id');

        if (in_array($module, ['order', 'purchase', 'exchange'], true)) {
            $query->where('module', $module);
        }

        $statuses = $query->get();

        $counts = [
            'all' => StatusMaster::count(),
            'order' => StatusMaster::where('module', 'order')->count(),
            'purchase' => StatusMaster::where('module', 'purchase')->count(),
            'exchange' => StatusMaster::where('module', 'exchange')->count(),
        ];

        return view('master.statuses', compact('statuses', 'module', 'counts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $module = strtolower(trim((string) $request->input('module', 'order')));
        $code = strtolower(trim((string) preg_replace('/\s+/', '_', (string) $request->input('code', ''))));
        $request->merge(['module' => $module, 'code' => $code]);

        $validated = $request->validate([
            'module' => ['required', 'in:order,purchase,exchange'],
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('status_masters')->where(fn ($q) => $q->where('module', $module)),
            ],
            'label' => ['required', 'string', 'max:80'],
            'color' => ['required', 'string', 'max:16'],
            'bg_color' => ['required', 'string', 'max:16'],
            'icon' => ['required', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        StatusMaster::create([
            'module' => $validated['module'],
            'code' => $validated['code'],
            'label' => trim($validated['label']),
            'color' => $validated['color'],
            'bg_color' => $validated['bg_color'],
            'icon' => $validated['icon'],
            'requires_remark' => $request->boolean('requires_remark'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('success', "Status '{$validated['label']}' added to {$validated['module']} master.");
    }

    public function update(Request $request, StatusMaster $statusMaster): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'color' => ['required', 'string', 'max:16'],
            'bg_color' => ['required', 'string', 'max:16'],
            'icon' => ['required', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $statusMaster->update([
            'label' => trim($validated['label']),
            'color' => $validated['color'],
            'bg_color' => $validated['bg_color'],
            'icon' => $validated['icon'],
            'requires_remark' => $request->boolean('requires_remark'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('success', "Status '{$statusMaster->label}' updated.");
    }

    public function toggle(StatusMaster $statusMaster): RedirectResponse
    {
        $statusMaster->update(['is_active' => ! $statusMaster->is_active]);

        return back()->with('success', "Status '{$statusMaster->label}' " . ($statusMaster->is_active ? 'activated' : 'disabled') . '.');
    }

    public function destroy(StatusMaster $statusMaster): RedirectResponse
    {
        $label = $statusMaster->label;
        $statusMaster->delete();

        return back()->with('success', "Status '{$label}' removed.");
    }
}
