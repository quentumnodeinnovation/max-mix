<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentDiscussion;
use App\Models\AgentStock;
use App\Models\AppSetting;
use App\Models\DistributorStock;
use App\Models\Order;
use App\Models\PartnerFeedback;
use App\Models\StockMovement;
use App\Models\TrackingPoint;
use App\Models\TrackingSession;
use App\Services\GeoDistanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class DistributorFieldController extends Controller
{
    public function __construct(private readonly GeoDistanceService $geo) {}

    /**
     * Summary stats for the logged-in distributor (or admin).
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $agentsQuery = Agent::query();
        $sessionsQuery = TrackingSession::query();

        if (! $isAdmin) {
            $agentsQuery->where('distributor_id', $user->id);
            $sessionsQuery->where('distributor_id', $user->id);
        }

        $activeSession = (clone $sessionsQuery)
            ->with('points')
            ->where('status', 'active')
            ->latest('started_at')
            ->first();

        $distributorStockTotal = $isAdmin
            ? (int) DistributorStock::sum('quantity')
            : (int) DistributorStock::where('distributor_id', $user->id)->sum('quantity');

        $agentIds = (clone $agentsQuery)->pluck('id');
        $agentStockTotal = (int) AgentStock::whereIn('agent_id', $agentIds)->sum('quantity');

        $stockValueWholesale = (float) DistributorStock::with('clothingItem')
            ->when(! $isAdmin, fn ($q) => $q->where('distributor_id', $user->id))
            ->get()
            ->sum(fn ($s) => $s->quantity * ($s->clothingItem->wholesale_price ?? 0));

        $ordersQuery = Order::query();
        if (! $isAdmin) {
            $ordersQuery->where('user_id', $user->id);
        }

        $ordersTotal = (clone $ordersQuery)->count();
        $ordersPaid = (clone $ordersQuery)->where('status', 'delivered')->count();
        $ordersPending = (clone $ordersQuery)->where('status', '!=', 'delivered')->count();
        $ordersTotalValue = round((float) (clone $ordersQuery)->where('status', '!=', 'cancelled')->sum('total_amount'), 2);
        $ordersPaidValue = round((float) (clone $ordersQuery)->where('status', 'delivered')->sum('total_amount'), 2);
        $ordersPendingValue = round((float) (clone $ordersQuery)->where('status', '!=', 'delivered')->sum('total_amount'), 2);
        $salesTarget = round((float) ($user->sales_target ?? 0), 2);
        $salesAchieved = $ordersTotalValue;

        $recentOrders = (clone $ordersQuery)
            ->latest()
            ->take(6)
            ->get(['id', 'order_number', 'customer_name', 'total_amount', 'status', 'payment_method', 'created_at']);

        $stockMovementsCount = StockMovement::query()
            ->when(! $isAdmin, function ($q) use ($user, $agentIds) {
                $q->where(function ($sub) use ($user, $agentIds) {
                    $sub->where(fn ($s) => $s->where('to_type', 'distributor')->where('to_id', $user->id))
                        ->orWhere(fn ($s) => $s->where('from_type', 'distributor')->where('from_id', $user->id))
                        ->orWhere(fn ($s) => $s->where('from_type', 'agent')->whereIn('from_id', $agentIds));
                });
            })
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'min_distance_m' => $user->effectiveRadiusMeters(),
                'global_min_distance_m' => AppSetting::getInt('agent_min_distance_m', 500),
                'total_distance_km' => round((float) (clone $sessionsQuery)->sum('total_distance_km'), 2),
                'total_sessions' => (clone $sessionsQuery)->count(),
                'active_session' => $activeSession,
                'agents_total' => (clone $agentsQuery)->count(),
                'agents_green' => (clone $agentsQuery)->where('verification_status', 'verified')->where('approval_status', 'approved')->count(),
                'agents_yellow' => (clone $agentsQuery)->where('approval_status', 'pending_discussion')->count(),
                'agents_rejected' => (clone $agentsQuery)->where('approval_status', 'rejected')->count(),
                'distributor_stock_units' => $distributorStockTotal,
                'agent_stock_units' => $agentStockTotal,
                'stock_value_wholesale' => round($stockValueWholesale, 2),
                'stock_movements_count' => $stockMovementsCount,
                'orders_total' => $ordersTotal,
                'orders_paid' => $ordersPaid,
                'orders_pending' => $ordersPending,
                'orders_total_value' => $ordersTotalValue,
                'orders_paid_value' => $ordersPaidValue,
                'orders_pending_value' => $ordersPendingValue,
                'sales_target' => $salesTarget,
                'sales_achieved' => $salesAchieved,
                'recent_orders' => $recentOrders,
            ],
        ]);
    }

    /**
     * List distributor tracking sessions with breadcrumb points.
     */
    public function trackingSessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = TrackingSession::with(['points', 'distributor:id,name,distributor_code'])
            ->withCount('agents')
            ->latest('started_at');

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->take(20)->get(),
        ]);
    }

    /**
     * Start a new live field visit / tracking session.
     */
    public function startTracking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        $session = DB::transaction(function () use ($user, $validated) {
            // Auto-complete any dangling active session first
            TrackingSession::where('distributor_id', $user->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'completed',
                    'ended_at' => now(),
                ]);

            $session = TrackingSession::create([
                'distributor_id' => $user->id,
                'status' => 'active',
                'started_at' => now(),
                'start_lat' => $validated['latitude'],
                'start_lng' => $validated['longitude'],
                'total_distance_km' => 0,
                'notes' => $validated['notes'] ?? 'Field Agent Onboarding Route',
            ]);

            TrackingPoint::create([
                'tracking_session_id' => $session->id,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'accuracy_m' => 10,
                'recorded_at' => now(),
            ]);

            return $session->load('points');
        });

        return response()->json([
            'success' => true,
            'message' => 'Field route tracking started.',
            'data' => $session,
        ], 201);
    }

    /**
     * Append a GPS breadcrumb to an active tracking session and recalculate km.
     */
    public function addTrackingPoint(Request $request, TrackingSession $session): JsonResponse
    {
        if (! $request->user()->isAdmin() && $session->distributor_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0'],
        ]);

        $session = DB::transaction(function () use ($session, $validated) {
            TrackingPoint::create([
                'tracking_session_id' => $session->id,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'accuracy_m' => $validated['accuracy_m'] ?? null,
                'recorded_at' => now(),
            ]);

            $distanceKm = $this->geo->calculatePathDistanceKm($session->points()->get());
            $session->update(['total_distance_km' => $distanceKm]);

            return $session->fresh('points');
        });

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }

    /**
     * Stop an active tracking session.
     */
    public function stopTracking(Request $request, TrackingSession $session): JsonResponse
    {
        if (! $request->user()->isAdmin() && $session->distributor_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $session = DB::transaction(function () use ($session, $validated) {
            if (isset($validated['latitude'], $validated['longitude'])) {
                TrackingPoint::create([
                    'tracking_session_id' => $session->id,
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'recorded_at' => now(),
                ]);
            }

            $points = $session->points()->get();
            $lastPoint = $points->last();

            $session->update([
                'status' => 'completed',
                'ended_at' => now(),
                'end_lat' => $validated['latitude'] ?? $lastPoint?->latitude,
                'end_lng' => $validated['longitude'] ?? $lastPoint?->longitude,
                'total_distance_km' => $this->geo->calculatePathDistanceKm($points),
            ]);

            return $session->fresh('points');
        });

        return response()->json([
            'success' => true,
            'message' => 'Tracking completed. Distance: ' . $session->total_distance_km . ' km.',
            'data' => $session,
        ]);
    }

    /**
     * List onboarded agents/shops (scoped to distributor unless admin).
     */
    public function agents(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Agent::with([
            'distributor:id,name,distributor_code',
            'nearestConflictAgent:id,agent_code,shop_name,latitude,longitude',
            'stocks.clothingItem',
            'discussions.user:id,name,role',
        ])->latest();

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        if ($request->boolean('visit_only')) {
            $query->where('is_partner', false);
        }

        $status = strtolower(trim((string) $request->input('status', '')));
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $area = strtolower(trim((string) $request->input('area', '')));
        if ($area === 'green') {
            $query->where('is_yellow_conflict', false)->where('status', '!=', 'rejected');
        } elseif ($area === 'yellow') {
            $query->where('is_yellow_conflict', true);
        }

        $fromDate = trim((string) $request->input('from_date', ''));
        $toDate = trim((string) $request->input('to_date', ''));
        if ($fromDate !== '' && $toDate !== '') {
            $query->whereBetween('created_at', [
                \Carbon\Carbon::parse($fromDate)->startOfDay(),
                \Carbon\Carbon::parse($toDate)->endOfDay(),
            ]);
        } elseif ($fromDate !== '' || $toDate !== '') {
            $singleDate = $fromDate !== '' ? $fromDate : $toDate;
            $query->whereDate('created_at', \Carbon\Carbon::parse($singleDate)->toDateString());
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('agent_code', 'like', "%{$search}%")
                    ->orWhere('serial_number_1', 'like', "%{$search}%");
            });
        }

        if ($request->has('page') || $request->has('per_page')) {
            $perPage = max(1, min((int) $request->input('per_page', 20), 100));
            $page = max(1, (int) $request->input('page', 1));
            $paginator = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'min_distance_m' => $user->effectiveRadiusMeters(),
                'data' => $paginator->items(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'has_more' => $paginator->hasMorePages(),
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'min_distance_m' => $user->effectiveRadiusMeters(),
            'data' => $query->get(),
        ]);
    }

    /**
     * Alias for visits list for mobile app "See Your Visit".
     */
    public function visits(Request $request): JsonResponse
    {
        return $this->agents($request);
    }

    /**
     * Pre-check geofence radius conflict before submitting a shop photo.
     */
    public function checkDistance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();
        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];

        // Retailer exclusivity radius is standard 500m (or custom assigned if <= 2000m)
        $minDistanceM = \App\Models\AppSetting::getInt('agent_min_distance_m', 500);
        if ($user->assigned_radius_m && $user->assigned_radius_m >= 50 && $user->assigned_radius_m <= 2000) {
            $minDistanceM = (int) $user->assigned_radius_m;
        }

        // 1. Territory Check (Custom Polygon or Circle Hub)
        $territory = $this->geo->isWithinDistributorTerritory($lat, $lng, $user);
        $isWithinTerritory = $territory['is_inside'];

        // 2. Retailer conflict check within min distance (e.g. 500m)
        $conflict = $this->geo->findNearestConflict($lat, $lng, $minDistanceM);

        // 3. Three-tier Status Evaluation:
        // - 'red': outside territory (Next button disabled, alert only)
        // - 'yellow': inside territory BUT nearby retailer exists within 500m (Next button enabled)
        // - 'green': inside territory AND clear (Next button enabled)
        $status = 'green';
        $message = 'Location Access Okay. You are in the correct visit radius.';
        $canContinue = true;

        if (! $isWithinTerritory) {
            $status = 'red';
            $message = 'This retailer is not in your area.';
            $canContinue = false;
        } elseif ($conflict !== null) {
            $status = 'yellow';
            $message = 'Nearby retailer within ' . round($conflict['distance_m']) . 'm (' . ($conflict['agent']->shop_name ?? 'Shop') . ').';
            $canContinue = true;
        }

        $geoDetails = $this->geo->reverseGeocodeDetails($lat, $lng);
        $currentLocationName = !empty($geoDetails['formatted_address'])
            ? $geoDetails['formatted_address']
            : $this->geo->reverseGeocodeName($lat, $lng);
        $polygon = $user->coverage_polygon;
        if (is_string($polygon)) {
            $polygon = json_decode($polygon, true);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $status,
                'can_continue' => $canContinue,
                'message' => $message,
                'min_distance_m' => $minDistanceM,
                'is_clear' => $conflict === null,
                'verification_badge' => $status,
                'is_within_territory' => $isWithinTerritory,
                'territory_type' => $territory['type'],
                'territory_name' => $user->territory_name ?? 'Assigned Zone',
                'coverage_polygon' => $polygon,
                'hub_latitude' => $user->latitude !== null ? (float) $user->latitude : null,
                'hub_longitude' => $user->longitude !== null ? (float) $user->longitude : null,
                'hub_radius_km' => $user->radius_km !== null ? (float) $user->radius_km : 50.0,
                'current_location_name' => $currentLocationName,
                'city' => $geoDetails['city'] ?? '',
                'district' => $geoDetails['district'] ?? '',
                'state' => $geoDetails['state'] ?? '',
                'pincode' => $geoDetails['pincode'] ?? '',
                'current_coordinates' => [
                    'latitude' => $lat,
                    'longitude' => $lng,
                ],
                'distance_from_hub_km' => $territory['distance_km'],
                'nearest_conflict' => $conflict ? [
                    'agent_id' => $conflict['agent']->id,
                    'agent_code' => $conflict['agent']->agent_code,
                    'shop_name' => $conflict['agent']->shop_name,
                    'distance_m' => $conflict['distance_m'],
                ] : null,
            ],
        ]);
    }

    /**
     * Reverse-geocode coordinates to structured address details (city, district, state, pincode).
     */
    public function reverseGeocode(Request $request): JsonResponse
    {
        $lat = (float) $request->query('latitude', $request->query('lat', 0));
        $lng = (float) $request->query('longitude', $request->query('lng', 0));

        $details = $this->geo->reverseGeocodeDetails($lat, $lng);

        return response()->json([
            'success' => true,
            'data' => $details,
        ]);
    }

    /**
     * Onboard a new retail shop/agent with locked GPS coordinates & uploaded shop photo.
     */
    public function storeAgent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'aadhaar_number' => ['nullable', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
            'address' => ['required', 'string', 'max:500'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'gst_number' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'pan_number' => ['nullable', 'string', 'max:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'tracking_session_id' => ['nullable', 'integer', 'exists:tracking_sessions,id'],
            'shop_photo' => ['nullable', 'image', 'max:10240'],
            'shop_inside_photo' => ['nullable', 'image', 'max:10240'],
            'selfie_photo' => ['nullable', 'image', 'max:10240'],
            'initial_note' => ['nullable', 'string', 'max:500'],
        ]);

        // Enforce unique primary mobile number across visits
        $digits = preg_replace('/\D+/', '', $validated['phone']);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
        $duplicatePhone = Agent::where(function ($q) use ($validated, $last10) {
            $q->where('phone', $validated['phone']);
            if ($last10 !== '') {
                $q->orWhere('phone', 'like', '%' . $last10);
            }
        })->exists();

        if ($duplicatePhone) {
            return response()->json([
                'message' => 'Already visit in this number is done.',
                'errors' => [
                    'phone' => ['Already visit in this number is done.'],
                ],
            ], 422);
        }

        $user = $request->user();
        $minDistanceM = (int) \App\Models\AppSetting::getInt('agent_min_distance_m', 500);
        $minDistanceM = max(50, min($minDistanceM, 2000));

        // Auto-fill address components from reverse geocode if empty
        $geoDetails = $this->geo->reverseGeocodeDetails((float) $validated['latitude'], (float) $validated['longitude']);
        $city = !empty($validated['city']) ? $validated['city'] : ($geoDetails['city'] ?? null);
        $district = !empty($validated['district']) ? $validated['district'] : ($geoDetails['district'] ?? null);
        $state = !empty($validated['state']) ? $validated['state'] : ($geoDetails['state'] ?? null);
        $pincode = !empty($validated['pincode']) ? $validated['pincode'] : ($geoDetails['pincode'] ?? null);

        $photoPath = null;
        if ($request->hasFile('shop_photo')) {
            $photoPath = $request->file('shop_photo')->store('shop_photos', 'public');
        }

        $insidePhotoPath = null;
        if ($request->hasFile('shop_inside_photo')) {
            $insidePhotoPath = $request->file('shop_inside_photo')->store('shop_photos', 'public');
        } elseif ($request->hasFile('selfie_photo')) {
            $insidePhotoPath = $request->file('selfie_photo')->store('shop_photos', 'public');
        }
        $selfiePath = $insidePhotoPath;

        // Calculate Geofence relative to Distributor Territory
        $territory = $this->geo->isWithinDistributorTerritory(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $user
        );
        $isWithinGeofence = $territory['is_inside'];
        $distKm = $territory['distance_km'];

        $conflict = $this->geo->findNearestConflict(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $minDistanceM
        );

        $isGreen = ($isWithinGeofence && $conflict === null);
        $geofenceStatus = $isGreen ? 'green' : 'yellow';

        if ($isGreen) {
            $status = 'approved';
            $approvalStatus = 'approved';
            $verificationStatus = 'verified';
            $approvedBy = $user->id;
            $approvedAt = now();
            $adminRemark = 'Auto-Verified: Location is within territory with no conflict within ' . $minDistanceM . 'm.';
        } else {
            $status = 'pending';
            $approvalStatus = 'pending_discussion';
            $verificationStatus = 'conflict';
            $approvedBy = null;
            $approvedAt = null;
            $conflictShop = $conflict['agent']->shop_name ?? 'nearby retailer';
            $conflictDist = isset($conflict['distance_m']) ? round($conflict['distance_m']) . 'm' : '< ' . $minDistanceM . 'm';
            $adminRemark = $conflict !== null
                ? "Pending Admin Approval: Exclusivity conflict with '{$conflictShop}' at {$conflictDist} (Exclusivity limit: {$minDistanceM}m)."
                : "Pending Admin Approval: Location outside designated territory.";
        }

        $agent = DB::transaction(function () use (
            $validated,
            $user,
            $minDistanceM,
            $photoPath,
            $insidePhotoPath,
            $selfiePath,
            $conflict,
            $isWithinGeofence,
            $distKm,
            $isGreen,
            $status,
            $approvalStatus,
            $verificationStatus,
            $approvedBy,
            $approvedAt,
            $adminRemark,
            $city,
            $pincode,
            $district,
            $state
        ) {
            // Generate unique sequential Visit ID starting strictly from VST001
            $maxNum = 0;
            $existingCodes = Agent::where('agent_code', 'LIKE', 'VST%')
                ->lockForUpdate()
                ->pluck('agent_code');
            foreach ($existingCodes as $c) {
                if (preg_match('/^VST(\d+)$/i', $c, $m)) {
                    $num = (int) $m[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
            $nextNum = $maxNum + 1;
            $agentCode = 'VST' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            while (Agent::where('agent_code', $agentCode)->exists()) {
                $nextNum++;
                $agentCode = 'VST' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            }

            $serial1 = $agentCode;
            $serial2 = 'VST' . str_pad((string) ($nextNum + 1), 3, '0', STR_PAD_LEFT);

            $agent = Agent::create([
                'agent_code' => $agentCode,
                'serial_number_1' => $serial1,
                'serial_number_2' => $serial2,
                'distributor_id' => $user->id,
                'tracking_session_id' => $validated['tracking_session_id'] ?? null,
                'shop_name' => $validated['shop_name'],
                'owner_name' => $validated['owner_name'],
                'aadhaar_number' => $validated['aadhaar_number'] ?? null,
                'phone' => $validated['phone'],
                'secondary_phone' => $validated['secondary_phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'address_line_2' => $validated['address_line_2'] ?? null,
                'city' => $city,
                'pincode' => $pincode,
                'district' => $district,
                'state' => $state,
                'gst_number' => $validated['gst_number'] ?? null,
                'pan_number' => $validated['pan_number'] ?? null,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'shop_photo' => $photoPath,
                'shop_inside_photo' => $insidePhotoPath,
                'selfie_photo' => $selfiePath,
                'distance_radius_checked_m' => $minDistanceM,
                'is_within_geofence' => $isWithinGeofence,
                'distance_from_distributor_km' => $distKm,
                'nearest_conflict_agent_id' => $conflict['agent']->id ?? null,
                'nearest_conflict_distance_m' => $conflict['distance_m'] ?? null,
                'verification_status' => $verificationStatus,
                'approval_status' => $approvalStatus,
                'status' => $status,
                'is_partner' => false,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt,
                'admin_remark' => $adminRemark,
            ]);

            if ($isGreen) {
                AgentDiscussion::create([
                    'agent_id' => $agent->id,
                    'user_id' => $user->id,
                    'is_system' => true,
                    'message' => '🟢 Auto-Verified: Location is clear with no retailer within ' . $minDistanceM . 'm exclusivity zone. Retailer directly approved.',
                ]);
            } elseif ($conflict !== null) {
                AgentDiscussion::create([
                    'agent_id' => $agent->id,
                    'user_id' => $user->id,
                    'is_system' => true,
                    'message' => '🟡 Yellow Flag (Requires Admin Approval): Existing shop "' . $conflict['agent']->shop_name . '" is ' . round($conflict['distance_m']) . 'm away (Exclusivity limit: ' . $minDistanceM . 'm). Submitted for Admin review.',
                ]);
            } elseif (! $isWithinGeofence && $distKm !== null) {
                AgentDiscussion::create([
                    'agent_id' => $agent->id,
                    'user_id' => $user->id,
                    'is_system' => true,
                    'message' => 'Yellow Flag: Location is ' . $distKm . 'km away from assigned territory center (Allowed: ' . ($user->radius_km ?? 50) . 'km).',
                ]);
            }

            if (! empty($validated['initial_note'])) {
                AgentDiscussion::create([
                    'agent_id' => $agent->id,
                    'user_id' => $user->id,
                    'is_system' => false,
                    'message' => $validated['initial_note'],
                ]);
            }

            return $agent->load(['nearestConflictAgent', 'discussions.user:id,name,role', 'stocks.clothingItem']);
        });

        $message = $isGreen
            ? 'Partner visit recorded and location verified!'
            : 'Partner visit submitted! Pending admin approval due to nearby shop within 500m.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'geofence_status' => $geofenceStatus,
            'is_within_geofence' => $isWithinGeofence,
            'status' => $status,
            'is_verified' => $isGreen,
            'requires_admin_approval' => ! $isGreen,
            'data' => $agent,
        ], 201);
    }

    /**
     * Get full details, conflict, stock & discussion thread for one agent.
     */
    public function showAgent(Request $request, Agent $agent): JsonResponse
    {
        if (! $request->user()->isAdmin() && $agent->distributor_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $agent->load([
            'distributor:id,name,distributor_code',
            'nearestConflictAgent:id,agent_code,shop_name,latitude,longitude',
            'discussions.user:id,name,role',
            'stocks.clothingItem',
        ]);

        return response()->json([
            'success' => true,
            'data' => $agent,
        ]);
    }

    /**
     * Post a message in the agent discussion thread (for Yellow conflict resolution).
     */
    public function addDiscussion(Request $request, Agent $agent): JsonResponse
    {
        if (! $request->user()->isAdmin() && $agent->distributor_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $note = AgentDiscussion::create([
            'agent_id' => $agent->id,
            'user_id' => $request->user()->id,
            'is_system' => false,
            'message' => $validated['message'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $note->load('user:id,name,role'),
        ], 201);
    }

    /**
     * Convert a recorded Market Visit into an official Redyon Partner.
     */
    public function convertPartner(Request $request, Agent $agent): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'partner_type' => ['nullable', 'string', 'max:50'],
        ]);

        if (! $agent->is_partner) {
            DB::transaction(function () use ($agent, $user, $validated) {
                $nextNum = Agent::whereNotNull('partner_code')->count() + 1;
                $partnerCode = 'RPF' . str_pad((string) $nextNum, 5, '0', STR_PAD_LEFT);
                while (Agent::where('partner_code', $partnerCode)->exists()) {
                    $nextNum++;
                    $partnerCode = 'RPF' . str_pad((string) $nextNum, 5, '0', STR_PAD_LEFT);
                }

                $agent->update([
                    'is_partner' => true,
                    'partner_code' => $partnerCode,
                    'partner_type' => $validated['partner_type'] ?? 'Partner',
                    'partner_added_at' => now(),
                ]);

                AgentDiscussion::create([
                    'agent_id' => $agent->id,
                    'user_id' => $user->id,
                    'is_system' => true,
                    'message' => '🤝 Added as Redyon Partner (Partner ID: ' . $partnerCode . ').',
                ]);
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Partner added successfully',
            'data' => $agent->fresh()->load(['nearestConflictAgent', 'discussions.user:id,name,role', 'stocks.clothingItem']),
        ]);
    }

    /**
     * List partner feedbacks submitted by the distributor (or all for admin).
     */
    public function listPartnerFeedbacks(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = PartnerFeedback::with(['agent:id,shop_name,owner_name,partner_code,agent_code'])
            ->latest();

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * Store a new partner feedback & review with optional attachment.
     */
    public function storePartnerFeedback(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:agents,id'],
            'subject' => ['required', 'string', 'max:255'],
            'review' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ]);

        $agent = Agent::findOrFail($validated['agent_id']);
        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentSize = 0;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentSize = (int) $file->getSize();
            $attachmentPath = $file->store('partner-feedbacks', 'public');
        }

        $feedback = PartnerFeedback::create([
            'agent_id' => $agent->id,
            'distributor_id' => $user->id,
            'partner_code' => $agent->partner_code ?? $agent->agent_code,
            'subject' => $validated['subject'],
            'review' => $validated['review'],
            'status' => 'New',
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_size' => $attachmentSize,
        ]);

        AgentDiscussion::create([
            'agent_id' => $agent->id,
            'user_id' => $user->id,
            'is_system' => false,
            'message' => '📝 Feedback [' . $validated['subject'] . ']: ' . $validated['review'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feedback submitted successfully',
            'data' => $feedback->load(['agent:id,shop_name,owner_name,partner_code,agent_code']),
        ], 201);
    }

    /**
     * Update a partner's details.
     */
    public function updateAgent(Request $request, Agent $agent): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'shop_name' => ['sometimes', 'string', 'max:255'],
            'owner_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'address' => ['sometimes', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'gst_number' => ['nullable', 'string', 'max:50'],
            'partner_type' => ['nullable', 'string', 'max:50'],
        ]);

        $agent->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Partner updated successfully',
            'data' => $agent->fresh()->load(['distributor:id,name,distributor_code', 'nearestConflictAgent', 'discussions.user:id,name,role', 'stocks.clothingItem']),
        ]);
    }

    /**
     * Toggle a partner's Active / Disabled (Blocked) status.
     */
    public function toggleAgentBlock(Request $request, Agent $agent): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $newStatus = $agent->status === 'disabled' ? 'approved' : 'disabled';
        $agent->update(['status' => $newStatus]);

        AgentDiscussion::create([
            'agent_id' => $agent->id,
            'user_id' => $user->id,
            'is_system' => true,
            'message' => $newStatus === 'disabled'
                ? '⛔ Partner disabled / blocked by ' . $user->name . '.'
                : '✅ Partner re-activated by ' . $user->name . '.',
        ]);

        return response()->json([
            'success' => true,
            'message' => $newStatus === 'disabled' ? 'Partner disabled' : 'Partner activated',
            'data' => $agent->fresh()->load(['distributor:id,name,distributor_code', 'nearestConflictAgent', 'discussions.user:id,name,role', 'stocks.clothingItem']),
        ]);
    }

    /**
     * Paginated Green Visits eligible for Become Family (10 per page + search & date filters).
     */
    public function becomeFamilyVisits(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->get('per_page', 10), 1), 50);
        $search = trim((string) $request->get('search', ''));
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');

        $query = Agent::with([
            'distributor:id,name,distributor_code',
            'nearestConflictAgent:id,agent_code,shop_name,latitude,longitude',
            'discussions.user:id,name,role',
        ])
            ->where('is_partner', false)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->where(function ($q) {
                $q->where('status', 'approved')
                    ->orWhere('approval_status', 'approved')
                    ->orWhere(function ($q2) {
                        $q2->where('is_within_geofence', true)
                            ->where('verification_status', '!=', 'conflict');
                    });
            });

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('agent_code', 'like', "%{$search}%");
            });
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $paginator = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'has_more' => $paginator->hasMorePages(),
            ],
        ]);
    }

    /**
     * Paginated Partners list for "See Your Family" (10 per page + search & status filter).
     */
    public function seeYourFamilyPartners(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->get('per_page', 10), 1), 50);
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status', 'all');

        $query = Agent::with([
            'distributor:id,name,distributor_code',
            'discussions.user:id,name,role',
        ])->where('is_partner', true);

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        if ($status === 'active') {
            $query->whereNotIn('status', ['disabled', 'blocked']);
        } elseif ($status === 'disabled') {
            $query->whereIn('status', ['disabled', 'blocked']);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('partner_code', 'like', "%{$search}%")
                    ->orWhere('agent_code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $paginator = $query->latest('partner_added_at')->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'has_more' => $paginator->hasMorePages(),
            ],
        ]);
    }

    /**
     * Generate & download official Redyon Partner Certificate PDF.
     */
    public function downloadPartnerCertificatePdf(Request $request, Agent $agent)
    {
        $user = $request->user();
        if (! $user) {
            $tokenStr = (string) $request->query('token', '');
            $pat = $tokenStr !== '' ? PersonalAccessToken::findToken($tokenStr) : null;
            $user = $pat?->tokenable;
        }

        if (! $user || (! $user->isAdmin() && $agent->distributor_id !== $user->id)) {
            abort(403, 'Unauthorized');
        }

        $agent->load('distributor:id,name,distributor_code,city,state');
        $partnerCode = $agent->partner_code ?? $agent->agent_code;

        return Pdf::loadView('pdf.partner_certificate', compact('agent', 'partnerCode'))
            ->setPaper('a4', 'landscape')
            ->download("Partner_Certificate_{$partnerCode}.pdf");
    }
}
