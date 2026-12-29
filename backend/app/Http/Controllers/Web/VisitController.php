<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentDiscussion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitController extends Controller
{
    /**
     * Display a listing of distributor market visits with Pending / Approved tabs.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('distributor_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = User::where('role', 'distributor')
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('name', 'like', "%{$qTerm}%")
                            ->orWhere('distributor_code', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('name')
                ->limit(10)
                ->get(['id', 'name', 'distributor_code', 'city']);

            return response()->json(['items' => $items]);
        }

        if ($request->boolean('autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = Agent::with('distributor:id,name,distributor_code')
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('shop_name', 'like', "%{$qTerm}%")
                            ->orWhere('owner_name', 'like', "%{$qTerm}%")
                            ->orWhere('phone', 'like', "%{$qTerm}%")
                            ->orWhere('agent_code', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%")
                            ->orWhereHas('distributor', function ($d) use ($qTerm) {
                                $d->where('name', 'like', "%{$qTerm}%")
                                    ->orWhere('distributor_code', 'like', "%{$qTerm}%");
                            });
                    });
                })
                ->latest()
                ->limit(10)
                ->get(['id', 'distributor_id', 'shop_name', 'owner_name', 'agent_code', 'phone', 'city'])
                ->map(fn (Agent $a) => [
                    'id' => $a->id,
                    'shop_name' => $a->shop_name,
                    'owner_name' => $a->owner_name,
                    'agent_code' => $a->agent_code,
                    'phone' => $a->phone,
                    'city' => $a->city,
                    'distributor_name' => $a->distributor?->name,
                ]);

            return response()->json(['items' => $items]);
        }

        $tab = $request->get('tab', 'pending');
        $search = trim($request->get('search', ''));
        $distributorId = $request->get('distributor_id');
        $geofenceFilter = $request->get('geofence');
        $fromDate = trim((string) $request->get('from_date', ''));
        $toDate = trim((string) $request->get('to_date', ''));

        // Query base
        $baseQuery = Agent::with(['distributor', 'nearestConflictAgent']);

        // Search filter
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('agent_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('distributor', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('distributor_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($distributorId) {
            $baseQuery->where('distributor_id', $distributorId);
        }

        if ($fromDate !== '') {
            $baseQuery->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $baseQuery->whereDate('created_at', '<=', $toDate);
        }

        if ($geofenceFilter === 'green') {
            $baseQuery->where('is_within_geofence', true)
                ->where('verification_status', '!=', 'conflict');
        } elseif ($geofenceFilter === 'yellow') {
            $baseQuery->where(function ($q) {
                $q->where('is_within_geofence', false)
                    ->orWhere('verification_status', 'conflict');
            });
        }

        // Tab counts (reflecting search filters if any)
        $countQuery = clone $baseQuery;
        $pendingCount = (clone $countQuery)->where('status', 'pending')->count();
        $approvedCount = (clone $countQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $countQuery)->where('status', 'rejected')->count();
        $cancelledCount = (clone $countQuery)->where('status', 'cancelled')->count();
        $totalCount = (clone $countQuery)->count();

        // Apply Tab Filter to main query
        $visitsQuery = clone $baseQuery;
        if ($tab === 'pending') {
            $visitsQuery->where('status', 'pending');
        } elseif ($tab === 'approved') {
            $visitsQuery->where('status', 'approved');
        } elseif ($tab === 'rejected') {
            $visitsQuery->where('status', 'rejected');
        } elseif ($tab === 'cancelled') {
            $visitsQuery->where('status', 'cancelled');
        } // 'all' displays everything

        $visits = $visitsQuery->latest()->paginate(20)->withQueryString();

        $distributors = User::where('role', 'distributor')
            ->orderBy('name')
            ->get(['id', 'name', 'distributor_code', 'latitude', 'longitude', 'radius_km', 'territory_name']);

        $visitsJson = $visits->map(function ($v) {
            $distLat = $v->distributor?->latitude ?? 26.9124;
            $distLng = $v->distributor?->longitude ?? 75.7873;
            $distRadiusKm = (float) ($v->distributor?->radius_km ?: 50.0);
            $distKm = $v->distance_from_distributor_km !== null ? (float) $v->distance_from_distributor_km : $v->calculated_distance_km;
            $isWithinGeofence = ($distKm <= $distRadiusKm);
            $hasConflict = ($v->verification_status === 'conflict');
            $isGreen = $isWithinGeofence && ! $hasConflict;

            return [
                'id' => $v->id,
                'shop_name' => $v->shop_name,
                'agent_code' => $v->agent_code,
                'owner_name' => $v->owner_name,
                'phone' => $v->phone,
                'email' => $v->email,
                'address' => $v->address,
                'city' => $v->city,
                'pincode' => $v->pincode,
                'district' => $v->district,
                'latitude' => (float) $v->latitude,
                'longitude' => (float) $v->longitude,
                'is_green' => $isGreen,
                'is_within_geofence' => (bool) $isWithinGeofence,
                'has_conflict' => $hasConflict,
                'conflict_shop_name' => $v->nearestConflictAgent?->shop_name,
                'conflict_distance_m' => $v->nearest_conflict_distance_m ? round($v->nearest_conflict_distance_m) : null,
                'distance_from_distributor_km' => $distKm,
                'status' => $v->status,
                'admin_remark' => $v->admin_remark,
                'shop_photo_url' => $v->shop_photo_url,
                'selfie_photo_url' => $v->selfie_photo_url,
                'created_at_formatted' => $v->created_at->format('d M Y, h:i A'),
                'edit_url' => route('visits.edit', $v),
                'status_url' => route('visits.status', $v),
                'distributor' => [
                    'id' => $v->distributor?->id,
                    'name' => $v->distributor?->name ?? 'Distributor',
                    'distributor_code' => $v->distributor?->distributor_code ?? 'RD-DIST',
                    'territory_name' => $v->distributor?->territory_name ?? 'Designated Territory',
                    'latitude' => (float) $distLat,
                    'longitude' => (float) $distLng,
                    'radius_km' => (float) $distRadiusKm,
                    'coverage_polygon' => is_string($v->distributor?->coverage_polygon) ? json_decode($v->distributor->coverage_polygon, true) : $v->distributor?->coverage_polygon,
                ],
            ];
        });

        if ($request->boolean('load_more') || $request->ajax() || $request->wantsJson()) {
            $html = view('visits._rows', compact('visits', 'tab'))->render();
            return response()->json([
                'html' => $html,
                'visits_json' => $visitsJson->values(),
                'has_more' => $visits->hasMorePages(),
                'next_page' => $visits->currentPage() + 1,
                'total' => $visits->total(),
                'count' => $visits->count(),
            ]);
        }

        return view('visits.index', [
            'visits' => $visits,
            'visitsJson' => $visitsJson,
            'tab' => $tab,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'cancelledCount' => $cancelledCount,
            'totalCount' => $totalCount,
            'distributors' => $distributors,
        ]);
    }

    /**
     * Show edit form or modal data for a visit / agent.
     */
    public function edit(Agent $visit): View
    {
        $visit->load(['distributor', 'discussions.user']);
        $distributors = User::where('role', 'distributor')->orderBy('name')->get();

        return view('visits.edit', [
            'visit' => $visit,
            'distributors' => $distributors,
        ]);
    }

    /**
     * Update visit / agent details.
     */
    public function update(Request $request, Agent $visit): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:pending,approved,rejected,cancelled'],
            'admin_remark' => ['nullable', 'string', 'max:1000'],
        ]);

        if (in_array($validated['status'], ['rejected', 'cancelled'], true) && empty($validated['admin_remark'])) {
            return back()->withErrors(['admin_remark' => 'A remark is mandatory when setting status to Rejected or Cancelled.'])->withInput();
        }

        $oldStatus = $visit->status;
        $visit->fill($validated);

        if ($validated['status'] === 'approved') {
            $visit->approval_status = 'approved';
            $visit->approved_by = auth()->id();
            $visit->approved_at = now();
        } elseif ($validated['status'] === 'pending') {
            $visit->approval_status = 'pending_discussion';
            $visit->approved_by = null;
            $visit->approved_at = null;
        } else {
            $visit->approval_status = 'rejected';
        }

        $visit->save();

        if ($oldStatus !== $visit->status || ! empty($validated['admin_remark'])) {
            AgentDiscussion::create([
                'agent_id' => $visit->id,
                'user_id' => auth()->id(),
                'is_system' => true,
                'message' => 'Admin updated visit details. Status: ' . ucfirst($visit->status) . ($visit->admin_remark ? ' | Remark: ' . $visit->admin_remark : ''),
            ]);
        }

        return redirect()->route('visits.index', ['tab' => $visit->status])
            ->with('success', 'Visit details updated successfully.');
    }

    /**
     * Change status with mandatory remark check for rejected / cancelled.
     */
    public function updateStatus(Request $request, Agent $visit): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected,cancelled'],
            'admin_remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $validated['status'];
        $remark = trim($validated['admin_remark'] ?? '');
        $currentStatus = strtolower((string) $visit->status);

        // Enforce strict transition rules:
        // - Approved visits can ONLY be cancelled
        // - Rejected or Cancelled visits cannot be changed
        if ($currentStatus === 'approved' && ! in_array($status, ['approved', 'cancelled'], true)) {
            $errMsg = 'Approved visits can only be cancelled.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->with('error', $errMsg);
        }
        if (in_array($currentStatus, ['rejected', 'cancelled'], true) && $status !== $currentStatus) {
            $errMsg = ucfirst($currentStatus) . ' visits cannot be changed.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->with('error', $errMsg);
        }

        // Mandatory remark validation for Cancelled or Rejected
        if (in_array($status, ['rejected', 'cancelled'], true) && empty($remark)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mandatory Remark Required: Please enter a reason when rejecting or cancelling a visit.',
                ], 422);
            }
            return back()->with('error', 'Mandatory Remark Required: Please enter a reason when rejecting or cancelling a visit.');
        }

        $visit->status = $status;
        if (! empty($remark)) {
            $visit->admin_remark = $remark;
        }

        if ($status === 'approved') {
            $visit->approval_status = 'approved';
            $visit->approved_by = auth()->id();
            $visit->approved_at = now();
        } elseif ($status === 'pending') {
            $visit->approval_status = 'pending_discussion';
            $visit->approved_by = null;
            $visit->approved_at = null;
        } else {
            $visit->approval_status = 'rejected';
        }

        $visit->save();

        AgentDiscussion::create([
            'agent_id' => $visit->id,
            'user_id' => auth()->id(),
            'is_system' => true,
            'message' => 'Admin updated status to ' . strtoupper($status) . ($remark ? ' | Reason: ' . $remark : ''),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Visit status updated to " . ucfirst($status) . " successfully.",
                'data' => [
                    'id' => $visit->id,
                    'status' => $visit->status,
                    'admin_remark' => $visit->admin_remark,
                ],
            ]);
        }

        return back()->with('success', "Visit status updated to " . ucfirst($status) . " successfully.");
    }

    /**
     * Delete a visit record.
     */
    public function destroy(Agent $visit): RedirectResponse
    {
        $visit->delete();

        return back()->with('success', 'Market visit record deleted.');
    }
}
