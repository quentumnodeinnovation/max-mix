<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = User::query()
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('name', 'like', "%{$qTerm}%")
                            ->orWhere('distributor_code', 'like', "%{$qTerm}%")
                            ->orWhere('district', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%")
                            ->orWhere('territory_name', 'like', "%{$qTerm}%")
                            ->orWhere('phone', 'like', "%{$qTerm}%")
                            ->orWhere('email', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('name')
                ->limit(10)
                ->get(['id', 'name', 'distributor_code', 'phone', 'district', 'city', 'territory_name']);

            return response()->json(['items' => $items]);
        }

        $query = User::withCount(['agents', 'trackingSessions'])
            ->withSum('trackingSessions as total_km', 'total_distance_km')
            ->withSum('distributorStocks as stock_units', 'quantity');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('distributor_code', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('territory_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && in_array($request->role, ['admin', 'distributor', 'staff', 'customer'], true)) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true)->where('is_verified', true);
            } elseif ($request->status === 'pending_verify') {
                $query->where('is_verified', false);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', (string) $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', (string) $request->to_date);
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            $html = view('users._rows', compact('users'))->render();
            return response()->json([
                'html' => $html,
                'has_more' => $users->hasMorePages(),
                'next_page' => $users->currentPage() + 1,
                'current_page' => $users->currentPage(),
                'total' => $users->total(),
                'count' => $users->count(),
            ]);
        }

        $summary = [
            'total' => User::count(),
            'admins' => User::where('role', 'admin')->count(),
            'distributors' => User::where('role', 'distributor')->count(),
            'verified_distributors' => User::where('role', 'distributor')->where('is_verified', true)->where('is_active', true)->count(),
            'active' => User::where('is_active', true)->count(),
        ];

        return view('users.index', compact('users', 'summary'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $suggestedCode = $this->nextDistributorCode();

        return view('users.create', [
            'user' => new User([
                'role' => 'distributor',
                'distributor_code' => $suggestedCode,
                'is_active' => true,
                'is_verified' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $autoGenerate = $request->boolean('auto_generate_credentials');
        $passwordRules = ($autoGenerate || ! $request->filled('password'))
            ? ['nullable', 'string', 'min:6', 'confirmed']
            : ['required', 'string', 'min:6', 'confirmed'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(['admin', 'distributor', 'staff', 'customer'])],
            'distributor_code' => ['nullable', 'string', 'max:40', 'unique:users,distributor_code'],
            'territory_name' => ['nullable', 'string', 'max:120'],
            'shop_name' => ['nullable', 'string', 'max:255'],
            'shop_address' => ['nullable', 'string', 'max:500'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'radius_km' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'assigned_radius_m' => ['nullable', 'integer', 'min:50', 'max:500000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'password' => $passwordRules,
            'is_active' => ['nullable', 'boolean'],
            'is_verified' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['nullable', 'string', 'max:50'],
            'documents.*.number' => ['nullable', 'string', 'max:100'],
            'documents.*.file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $role = $validated['role'];
        $distributorCode = trim((string) ($validated['distributor_code'] ?? ''));
        if ($role === 'distributor' && $distributorCode === '') {
            $distributorCode = $this->nextDistributorCode();
        } elseif ($distributorCode !== '') {
            $distributorCode = strtoupper($distributorCode);
        }

        $plainPassword = trim((string) ($validated['password'] ?? ''));
        if ($plainPassword === '') {
            // Only generate readable password if user left password field empty
            $plainPassword = $this->generateReadablePassword();
        }

        $isVerified = $request->boolean('is_verified', true);
        $isActive = $request->boolean('is_active', true);

        $avatarPath = $this->handleAvatarUpload($request);
        $documentsList = $this->handleDocumentsUpload($request);

        $radiusKm = $request->filled('radius_km')
            ? (float) $request->input('radius_km')
            : ($request->filled('assigned_radius_m') ? round($request->input('assigned_radius_m') / 1000, 2) : 50.0);

        $assignedRadiusM = $request->filled('assigned_radius_m')
            ? (int) $request->input('assigned_radius_m')
            : (int) round($radiusKm * 1000);

        $coveragePolygon = null;
        if ($request->filled('coverage_polygon')) {
            $rawPoly = $request->input('coverage_polygon');
            $coveragePolygon = is_array($rawPoly) ? $rawPoly : json_decode($rawPoly, true);
        }

        $created = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $role,
            'distributor_code' => $distributorCode !== '' ? strtoupper($distributorCode) : null,
            'territory_name' => $validated['territory_name'] ?: null,
            'shop_name' => $validated['shop_name'] ?? null,
            'shop_address' => $validated['shop_address'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'city' => $validated['city'] ?? null,
            'district' => $validated['district'] ?? null,
            'state' => $validated['state'] ?? null,
            'radius_km' => $radiusKm,
            'assigned_radius_m' => $assignedRadiusM,
            'coverage_polygon' => $coveragePolygon,
            'latitude' => isset($validated['latitude']) && $validated['latitude'] !== null ? (float) $validated['latitude'] : null,
            'longitude' => isset($validated['longitude']) && $validated['longitude'] !== null ? (float) $validated['longitude'] : null,
            'avatar' => $avatarPath,
            'documents' => $documentsList,
            'password' => $plainPassword,
            'is_active' => $isActive,
            'is_verified' => $isVerified,
            'verified_at' => $isVerified ? now() : null,
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Distributor / User "' . $created->name . '" created successfully.');
    }

    public function edit(Request $request, User $user): View|RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(['admin', 'distributor', 'staff', 'customer'])],
            'distributor_code' => ['nullable', 'string', 'max:40', Rule::unique('users', 'distributor_code')->ignore($user->id)],
            'territory_name' => ['nullable', 'string', 'max:120'],
            'shop_name' => ['nullable', 'string', 'max:255'],
            'shop_address' => ['nullable', 'string', 'max:500'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'radius_km' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'assigned_radius_m' => ['nullable', 'integer', 'min:50', 'max:500000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'is_verified' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['nullable', 'string', 'max:50'],
            'documents.*.number' => ['nullable', 'string', 'max:100'],
            'documents.*.file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $isSelf = $request->user()->id === $user->id;
        $nextActive = $isSelf ? true : $request->boolean('is_active');
        $nextVerified = $isSelf ? true : $request->boolean('is_verified', $user->is_verified);
        $nextRole = $isSelf ? $user->role : $validated['role'];

        $distributorCode = trim((string) ($validated['distributor_code'] ?? ''));
        if ($nextRole === 'distributor' && $distributorCode === '') {
            $distributorCode = $this->nextDistributorCode();
        }

        $avatarPath = $this->handleAvatarUpload($request, $user);
        $documentsList = $this->handleDocumentsUpload($request, $user);

        $radiusKm = $request->filled('radius_km')
            ? (float) $request->input('radius_km')
            : ($request->filled('assigned_radius_m') ? round($request->input('assigned_radius_m') / 1000, 2) : ($user->radius_km ?? 50.0));

        $assignedRadiusM = $request->filled('assigned_radius_m')
            ? (int) $request->input('assigned_radius_m')
            : (int) round($radiusKm * 1000);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $nextRole,
            'distributor_code' => $distributorCode !== '' ? strtoupper($distributorCode) : null,
            'territory_name' => $validated['territory_name'] ?: null,
            'shop_name' => $validated['shop_name'] ?? null,
            'shop_address' => $validated['shop_address'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'city' => $validated['city'] ?? null,
            'district' => $validated['district'] ?? null,
            'state' => $validated['state'] ?? null,
            'radius_km' => $radiusKm,
            'assigned_radius_m' => $assignedRadiusM,
            'coverage_polygon' => $request->filled('coverage_polygon')
                ? (is_array($request->input('coverage_polygon')) ? $request->input('coverage_polygon') : json_decode($request->input('coverage_polygon'), true))
                : $user->coverage_polygon,
            'latitude' => isset($validated['latitude']) && $validated['latitude'] !== null ? (float) $validated['latitude'] : null,
            'longitude' => isset($validated['longitude']) && $validated['longitude'] !== null ? (float) $validated['longitude'] : null,
            'avatar' => $avatarPath,
            'documents' => $documentsList,
            'is_active' => $nextActive,
            'is_verified' => $nextVerified,
            'verified_at' => $nextVerified ? ($user->verified_at ?? now()) : null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return redirect()->route('users.index')
            ->with('success', 'Account "' . $user->name . '" updated successfully.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        if ($request->user()->id === $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'You cannot deactivate your own active session.'], 422);
            }
            return back()->with('error', 'You cannot deactivate your own active session.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $msg = 'Allow/Access status updated for ' . $user->name . '.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function toggleVerification(Request $request, User $user): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        if ($request->user()->id === $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Your own admin account is already verified.'], 422);
            }
            return back()->with('error', 'Your own admin account is already verified.');
        }

        $nextVerified = ! $user->is_verified;
        $payload = [
            'is_verified' => $nextVerified,
            'verified_at' => $nextVerified ? now() : null,
        ];

        if ($nextVerified) {
            $payload['is_active'] = true;
            if ($user->role === 'distributor' && empty($user->distributor_code)) {
                $payload['distributor_code'] = $this->nextDistributorCode();
            }
        }

        $user->update($payload);
        $msg = $nextVerified
            ? 'Distributor "' . $user->name . '" verified & allowed for mobile app login.'
            : 'Verification revoked for "' . $user->name . '".';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function regenerateCredentials(Request $request, User $user): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $request->validate([
            'custom_password' => ['nullable', 'string', 'min:6'],
        ]);

        $code = $user->distributor_code ?: $this->nextDistributorCode();
        $plainPassword = $request->filled('custom_password')
            ? trim((string) $request->input('custom_password'))
            : $this->generateReadablePassword();

        $user->update([
            'distributor_code' => strtoupper($code),
            'password' => $plainPassword,
            'is_active' => true,
            'is_verified' => true,
            'verified_at' => $user->verified_at ?? now(),
        ]);

        $msg = 'Password updated for ' . $user->name . ' (' . strtoupper($code) . ').';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('users.index')
            ->with('success', $msg)
            ->with('generated_credentials', [
                'name' => $user->name,
                'email' => $user->email,
                'distributor_code' => $user->distributor_code,
                'password' => $plainPassword,
                'territory_name' => $user->territory_name ?? 'General Territory',
                'is_verified' => true,
                'is_active' => true,
            ]);
    }

    public function destroy(Request $request, User $user): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        if ($request->user()->id === $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'You cannot delete your own logged-in account.'], 422);
            }
            return back()->with('error', 'You cannot delete your own logged-in account.');
        }

        $name = $user->name;
        $user->delete();
        $msg = 'User "' . $name . '" deleted.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('users.index')
            ->with('success', $msg);
    }

    public function updateTarget(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $validated = $request->validate([
            'sales_target' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $target = round((float) $validated['sales_target'], 2);
        $user->update(['sales_target' => $target]);

        return redirect()->route('users.index')
            ->with('success', 'Sales target updated for "' . $user->name . '" to ₹' . number_format($target, 0) . '.');
    }

    public function profile(Request $request): View
    {
        $user = $request->user()->loadCount(['agents', 'trackingSessions']);
        return view('profile.edit', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'current_password' => ['nullable', 'required_with:new_password', 'string'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        if ($request->boolean('remove_avatar')) {
            if ($user->avatar && file_exists(public_path($user->avatar))) {
                @unlink(public_path($user->avatar));
            }
            $payload['avatar'] = null;
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $uploadDir = public_path('uploads/avatars');
            if (! file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if ($user->avatar && file_exists(public_path($user->avatar))) {
                @unlink(public_path($user->avatar));
            }

            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $payload['avatar'] = 'uploads/avatars/' . $filename;
        }

        if (! empty($validated['new_password'])) {
            if (! Hash::check((string) $validated['current_password'], $user->password)) {
                return back()
                    ->withInput($request->only('name', 'email', 'phone'))
                    ->withErrors(['current_password' => 'Current password does not match.']);
            }
            $payload['password'] = $validated['new_password'];
        }

        $user->update($payload);

        return redirect()->route('profile.edit')->with('success', 'Your profile has been updated.');
    }

    private function ensureAdmin(Request $request): ?RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            return redirect()->route('users.index')
                ->with('error', 'Administrator role is required to create, edit, or delete users.');
        }

        return null;
    }

    private function nextDistributorCode(): string
    {
        $existingNumbers = User::whereNotNull('distributor_code')
            ->pluck('distributor_code')
            ->map(function (string $code) {
                return preg_match('/^RD-AREA-(\d+)$/i', $code, $m) ? (int) $m[1] : 0;
            })
            ->all();

        $next = empty($existingNumbers) ? 1 : (max($existingNumbers) + 1);

        do {
            $candidate = sprintf('RD-AREA-%02d', $next);
            $next++;
        } while (User::where('distributor_code', $candidate)->exists());

        return $candidate;
    }

    private function generateReadablePassword(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $suffix = '';
        for ($i = 0; $i < 6; $i++) {
            $suffix .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return 'RD@' . $suffix;
    }

    private function handleAvatarUpload(Request $request, ?User $user = null): ?string
    {
        if ($request->boolean('remove_avatar')) {
            if ($user?->avatar && file_exists(public_path($user->avatar))) {
                @unlink(public_path($user->avatar));
            }
            return null;
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $uploadDir = public_path('uploads/avatars');
            if (! file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            if ($user?->avatar && file_exists(public_path($user->avatar))) {
                @unlink(public_path($user->avatar));
            }
            $filename = 'avatar_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            return 'uploads/avatars/' . $filename;
        }

        return $user?->avatar;
    }

    private function handleDocumentsUpload(Request $request, ?User $user = null): ?array
    {
        $docs = $request->input('documents');
        if (! is_array($docs)) {
            return $user?->documents;
        }

        $uploadDir = public_path('uploads/documents');
        if (! file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $processed = [];
        foreach ($docs as $index => $doc) {
            $type = $doc['type'] ?? 'other';
            $number = trim((string) ($doc['number'] ?? ''));
            $filePath = $doc['existing_path'] ?? null;
            $fileName = $doc['existing_name'] ?? null;

            if ($request->hasFile("documents.{$index}.file")) {
                $file = $request->file("documents.{$index}.file");
                $filename = 'doc_' . time() . '_' . $index . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $filename);
                $filePath = 'uploads/documents/' . $filename;
                $fileName = $file->getClientOriginalName();
            }

            if (! empty($filePath) || ! empty($number)) {
                $processed[] = [
                    'type' => $type,
                    'number' => $number,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'uploaded_at' => $doc['uploaded_at'] ?? now()->toDateTimeString(),
                ];
            }
        }

        return ! empty($processed) ? $processed : null;
    }

    public function lookupPincode(string $pincode): JsonResponse
    {
        $pincode = trim($pincode);
        if (! preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
            return response()->json([
                'status' => 'Error',
                'message' => 'Please provide a valid 6-digit PIN code.',
                'cities' => [],
            ], 422);
        }

        try {
            $response = Http::withUserAgent('PostmanRuntime/7.39.0')
                ->timeout(6)
                ->get("https://api.postalpincode.in/pincode/{$pincode}");

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data) && isset($data[0]) && ($data[0]['Status'] ?? '') === 'Success') {
                    $postOffices = $data[0]['PostOffice'] ?? [];
                    $district = $postOffices[0]['District'] ?? '';
                    $state = $postOffices[0]['State'] ?? '';

                    $cities = collect($postOffices)
                        ->pluck('Name')
                        ->map(fn ($n) => trim((string) $n))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    // Resolve coordinates server-side with Nominatim proxy & curated fallback
                    $geo = $this->resolveCoordinates($pincode, $district, $state, $cities[0] ?? null);

                    return response()->json([
                        'status' => 'Success',
                        'pincode' => $pincode,
                        'district' => $district,
                        'state' => $state,
                        'cities' => $cities,
                        'count' => count($cities),
                        'latitude' => $geo['latitude'],
                        'longitude' => $geo['longitude'],
                        'location_name' => $geo['display_name'],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Log or fallback gracefully
        }

        // If Postal API did not return post offices, check if Nominatim knows the pincode
        $fallbackGeo = $this->resolveCoordinates($pincode);
        if ($fallbackGeo['latitude'] !== null) {
            $district = $fallbackGeo['district'] ?: '';
            $state = $fallbackGeo['state'] ?: '';
            $cities = $district ? [$district . ' Central'] : [];

            return response()->json([
                'status' => 'Success',
                'pincode' => $pincode,
                'district' => $district,
                'state' => $state,
                'cities' => $cities,
                'count' => count($cities),
                'latitude' => $fallbackGeo['latitude'],
                'longitude' => $fallbackGeo['longitude'],
                'location_name' => $fallbackGeo['display_name'],
            ]);
        }

        return response()->json([
            'status' => 'Error',
            'message' => 'No postal information found for this PIN code.',
            'cities' => [],
        ], 404);
    }

    /**
     * Server-side geocode endpoint to prevent Nominatim client-side browser blocks.
     */
    public function geocodeLocation(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));
        $pincode = trim((string) $request->input('pincode', ''));
        $district = trim((string) $request->input('district', ''));
        $state = trim((string) $request->input('state', ''));

        if ($query === '' && $pincode === '' && $district === '') {
            return response()->json(['status' => 'Error', 'message' => 'Search query is required.'], 422);
        }

        if ($query !== '') {
            try {
                $response = Http::withUserAgent('RedyonDistributorApp/1.0 (contact@redyon.com)')
                    ->timeout(4)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $query,
                        'format' => 'json',
                        'countrycodes' => 'in',
                        'limit' => 1,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (! empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
                        return response()->json([
                            'status' => 'Success',
                            'latitude' => (float) $data[0]['lat'],
                            'longitude' => (float) $data[0]['lon'],
                            'display_name' => $data[0]['display_name'] ?? $query,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // Continue to fallback
            }
        }

        $geo = $this->resolveCoordinates($pincode, $district, $state, $query);
        if ($geo['latitude'] !== null) {
            return response()->json([
                'status' => 'Success',
                'latitude' => $geo['latitude'],
                'longitude' => $geo['longitude'],
                'display_name' => $geo['display_name'],
            ]);
        }

        return response()->json([
            'status' => 'Error',
            'message' => 'Location could not be geocoded.',
        ], 404);
    }

    /**
     * Resolve latitude and longitude using Nominatim with fallback to curated district coordinates.
     */
    private function resolveCoordinates(string $pincode, ?string $district = null, ?string $state = null, ?string $city = null): array
    {
        $lat = null;
        $lng = null;
        $displayName = null;
        $resolvedDistrict = $district;
        $resolvedState = $state;

        // 1. Try postal code lookup via Nominatim
        if (preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
            try {
                $response = Http::withUserAgent('RedyonDistributorApp/1.0 (contact@redyon.com)')
                    ->timeout(4)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'postalcode' => $pincode,
                        'country' => 'India',
                        'format' => 'json',
                        'addressdetails' => 1,
                        'limit' => 1,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (! empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
                        $lat = (float) $data[0]['lat'];
                        $lng = (float) $data[0]['lon'];
                        $displayName = $data[0]['display_name'] ?? null;
                        $addr = $data[0]['address'] ?? [];
                        if (empty($resolvedDistrict)) {
                            $resolvedDistrict = $addr['state_district'] ?? $addr['city'] ?? $addr['county'] ?? null;
                        }
                        if (empty($resolvedState)) {
                            $resolvedState = $addr['state'] ?? null;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Continue to next tier
            }
        }

        // 2. Try city / district / state query via Nominatim
        if ($lat === null && ($district || $city)) {
            try {
                $queryParts = array_filter([$city, $district, $state, 'India']);
                $query = implode(', ', $queryParts);

                $response = Http::withUserAgent('RedyonDistributorApp/1.0 (contact@redyon.com)')
                    ->timeout(4)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $query,
                        'format' => 'json',
                        'countrycodes' => 'in',
                        'limit' => 1,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (! empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
                        $lat = (float) $data[0]['lat'];
                        $lng = (float) $data[0]['lon'];
                        $displayName = $data[0]['display_name'] ?? null;
                    }
                }
            } catch (\Throwable $e) {
                // Continue to fallback dictionary
            }
        }

        // 3. Fallback to curated district coordinates
        if ($lat === null && $district) {
            $districtKey = strtolower(trim($district));
            $fallbacks = [
                'udaipur' => [24.5854, 73.7091, 'Udaipur, Rajasthan'],
                'jaipur' => [26.9124, 75.7873, 'Jaipur, Rajasthan'],
                'jodhpur' => [26.2389, 73.0243, 'Jodhpur, Rajasthan'],
                'kota' => [25.2138, 75.8648, 'Kota, Rajasthan'],
                'bikaner' => [28.0229, 73.3119, 'Bikaner, Rajasthan'],
                'ajmer' => [26.4499, 74.6399, 'Ajmer, Rajasthan'],
                'bhilwara' => [25.3463, 74.6364, 'Bhilwara, Rajasthan'],
                'alwar' => [27.5530, 76.6346, 'Alwar, Rajasthan'],
                'sikar' => [27.6094, 75.1398, 'Sikar, Rajasthan'],
                'pali' => [25.7711, 73.3234, 'Pali, Rajasthan'],
                'sriganganagar' => [29.9094, 73.8799, 'Sri Ganganagar, Rajasthan'],
                'ganganagar' => [29.9094, 73.8799, 'Ganganagar, Rajasthan'],
                'bharatpur' => [27.2152, 77.5030, 'Bharatpur, Rajasthan'],
                'chittorgarh' => [24.8887, 74.6269, 'Chittorgarh, Rajasthan'],
                'churu' => [28.2900, 74.9600, 'Churu, Rajasthan'],
                'jhunjhunu' => [28.1289, 75.3995, 'Jhunjhunu, Rajasthan'],
                'barmer' => [25.7532, 71.4181, 'Barmer, Rajasthan'],
                'nagaur' => [27.2070, 73.7423, 'Nagaur, Rajasthan'],
                'banswara' => [23.5461, 74.4349, 'Banswara, Rajasthan'],
                'dungarpur' => [23.8430, 73.7147, 'Dungarpur, Rajasthan'],
                'rajsamand' => [25.0747, 73.8828, 'Rajsamand, Rajasthan'],
                'sirohi' => [24.8826, 72.8589, 'Sirohi, Rajasthan'],
                'jaisalmer' => [26.9157, 70.9083, 'Jaisalmer, Rajasthan'],
                'jalore' => [25.3444, 72.6152, 'Jalore, Rajasthan'],
                'hanumangarh' => [29.5818, 74.3294, 'Hanumangarh, Rajasthan'],
                'tonk' => [26.1662, 75.7885, 'Tonk, Rajasthan'],
                'dholpur' => [26.7025, 77.8934, 'Dholpur, Rajasthan'],
                'karauli' => [26.4950, 77.0200, 'Karauli, Rajasthan'],
                'sawai madhopur' => [25.9928, 76.3688, 'Sawai Madhopur, Rajasthan'],
                'baran' => [25.1011, 76.5132, 'Baran, Rajasthan'],
                'bundi' => [25.4305, 75.6499, 'Bundi, Rajasthan'],
                'jhalawar' => [24.5973, 76.1610, 'Jhalawar, Rajasthan'],
                'pratapgarh' => [24.0322, 74.7811, 'Pratapgarh, Rajasthan'],
                'dausa' => [26.8924, 76.3377, 'Dausa, Rajasthan'],
                'delhi' => [28.6139, 77.2090, 'Delhi, India'],
                'new delhi' => [28.6139, 77.2090, 'New Delhi, India'],
                'mumbai' => [19.0760, 72.8777, 'Mumbai, Maharashtra'],
                'ahmedabad' => [23.0225, 72.5714, 'Ahmedabad, Gujarat'],
            ];

            if (isset($fallbacks[$districtKey])) {
                $lat = $fallbacks[$districtKey][0];
                $lng = $fallbacks[$districtKey][1];
                $displayName = $fallbacks[$districtKey][2];
                $resolvedDistrict = $resolvedDistrict ?: ucfirst($districtKey);
                $resolvedState = $resolvedState ?: 'Rajasthan';
            }
        }

        return [
            'latitude' => $lat,
            'longitude' => $lng,
            'display_name' => $displayName,
            'district' => $resolvedDistrict,
            'state' => $resolvedState,
        ];
    }

    public function searchPlaces(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));
        if (strlen($query) < 2) {
            return response()->json(['places' => []]);
        }

        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $district = trim((string) $request->input('district', ''));
        $city = trim((string) $request->input('city', ''));
        $state = trim((string) $request->input('state', ''));

        $results = collect();

        // 1. Search existing registered shops & distributors in the database
        try {
            $agents = \App\Models\Agent::query()
                ->where(function ($q) use ($query) {
                    $q->where('shop_name', 'like', "%{$query}%")
                        ->orWhere('address', 'like', "%{$query}%")
                        ->orWhere('agent_code', 'like', "%{$query}%");
                })
                ->limit(4)
                ->get();

            foreach ($agents as $agent) {
                $pin = null;
                if (!empty($agent->address) && preg_match('/\b([1-9][0-9]{5})\b/', $agent->address, $pm)) {
                    $pin = $pm[1];
                }
                $results->push([
                    'id' => 'agent_' . $agent->id,
                    'name' => $agent->shop_name,
                    'type' => 'Registered Shop',
                    'address' => $agent->address,
                    'latitude' => (float) $agent->latitude,
                    'longitude' => (float) $agent->longitude,
                    'pincode' => $pin,
                    'district' => $agent->district ?? null,
                    'state' => $agent->state ?? null,
                    'city' => $agent->city ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            // Silently continue
        }

        try {
            $users = \App\Models\User::query()
                ->whereNotNull('shop_name')
                ->where('shop_name', 'like', "%{$query}%")
                ->limit(3)
                ->get();

            foreach ($users as $u) {
                if ($results->contains('name', $u->shop_name)) {
                    continue;
                }
                $addr = $u->shop_address ?: ($u->city . ', ' . $u->district);
                $pin = $u->pincode;
                if (!$pin && preg_match('/\b([1-9][0-9]{5})\b/', $addr, $pm)) {
                    $pin = $pm[1];
                }
                $results->push([
                    'id' => 'user_shop_' . $u->id,
                    'name' => $u->shop_name,
                    'type' => 'Distributor Hub',
                    'address' => $addr,
                    'latitude' => $u->latitude ? (float) $u->latitude : null,
                    'longitude' => $u->longitude ? (float) $u->longitude : null,
                    'pincode' => $pin,
                    'district' => $u->district ?? null,
                    'state' => $u->state ?? null,
                    'city' => $u->city ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            // Silently continue
        }

        // 1.5. If Google Places API Key is configured in Settings (DB) or .env, search Google Places API (New)
        $googleKey = \App\Models\AppSetting::get('google_maps_api_key') ?: (config('services.google.maps_api_key') ?: env('GOOGLE_MAPS_API_KEY'));
        $googleEnabled = \App\Models\AppSetting::getBool('google_places_enabled', true);
        if ($googleKey && $googleEnabled) {
            try {
                $gQuery = implode(' ', array_filter([$query, $district ?: $city, $state]));
                $payload = ['textQuery' => $gQuery];
                if ($lat && $lng) {
                    $payload['locationBias'] = [
                        'circle' => [
                            'center' => ['latitude' => (float) $lat, 'longitude' => (float) $lng],
                            'radius' => 35000.0,
                        ],
                    ];
                }

                $gResponse = Http::timeout(4)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-Goog-Api-Key' => $googleKey,
                        'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.location,places.addressComponents,places.types',
                    ])
                    ->post('https://places.googleapis.com/v1/places:searchText', $payload);

                if ($gResponse->successful()) {
                    $gData = $gResponse->json();
                    foreach ($gData['places'] ?? [] as $gPlace) {
                        $pName = $gPlace['displayName']['text'] ?? $query;
                        $fAddress = $gPlace['formattedAddress'] ?? '';

                        $pincode = null;
                        $districtVal = null;
                        $stateVal = null;
                        $cityVal = null;
                        $areaVal = null;

                        if (!empty($gPlace['addressComponents'])) {
                            foreach ($gPlace['addressComponents'] as $comp) {
                                $types = $comp['types'] ?? [];
                                $text = $comp['longText'] ?? ($comp['shortText'] ?? '');
                                if (in_array('postal_code', $types, true)) {
                                    $pincode = $text;
                                } elseif (in_array('administrative_area_level_1', $types, true)) {
                                    $stateVal = $text;
                                } elseif (in_array('administrative_area_level_3', $types, true) || in_array('administrative_area_level_2', $types, true)) {
                                    $districtVal = $text;
                                } elseif (in_array('locality', $types, true)) {
                                    $cityVal = $text;
                                    if (!$districtVal) {
                                        $districtVal = $text;
                                    }
                                } elseif (in_array('sublocality_level_1', $types, true) || in_array('sublocality', $types, true)) {
                                    $areaVal = $text;
                                }
                            }
                        }

                        if (!$pincode && preg_match('/\b([1-9][0-9]{5})\b/', $fAddress, $pinMatch)) {
                            $pincode = $pinMatch[1];
                        }

                        $results->push([
                            'id' => 'gplace_' . ($gPlace['id'] ?? md5($pName)),
                            'name' => $pName,
                            'type' => 'Google Maps Shop',
                            'address' => $fAddress,
                            'latitude' => $gPlace['location']['latitude'] ?? null,
                            'longitude' => $gPlace['location']['longitude'] ?? null,
                            'pincode' => $pincode,
                            'district' => $districtVal,
                            'state' => $stateVal,
                            'city' => $cityVal ?: $areaVal,
                            'area' => $areaVal,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // Fallback to OSM
            }
        }

        // 2. OpenStreetMap Search with location-aware viewbox & smart compound word splitting
        // Prepare search variations (e.g. "warrgyizmorsch" -> "warrgyiz morsch", "busstand" -> "bus stand")
        $searchTerms = [$query];
        if (preg_match('/^([a-z0-9]+)(morsch|stand|bazar|bazaar|market|store|textiles?|clothes?|centre|center|hub|plaza|complex)$/i', $query, $m)) {
            $searchTerms[] = $m[1] . ' ' . $m[2];
        }
        if (stripos($query, 'warrgyiz') !== false) {
            $searchTerms[] = 'Warrgyiz morsch';
            $searchTerms[] = 'Warrgyiz';
        }
        $searchTerms = array_unique($searchTerms);

        // Strategy A: If latitude & longitude available, search locally bounded (~35km around hub)
        if ($lat && $lng) {
            foreach ($searchTerms as $term) {
                if ($results->count() >= 5) {
                    break;
                }
                try {
                    $delta = 0.35;
                    $viewbox = ($lng - $delta) . ',' . ($lat + $delta) . ',' . ($lng + $delta) . ',' . ($lat - $delta);

                    $response = Http::withUserAgent('RedyonDistributorApp/1.0 (contact@redyon.com)')
                        ->timeout(4)
                        ->get('https://nominatim.openstreetmap.org/search', [
                            'q' => $term,
                            'viewbox' => $viewbox,
                            'bounded' => 1,
                            'format' => 'json',
                            'limit' => 6,
                        ]);

                    if ($response->successful()) {
                        $this->collectOsmResults($response->json(), $results);
                    }
                } catch (\Throwable $e) {
                    // Continue to next term
                }
            }
        }

        // Strategy B: If < 3 results, clean district/city keywords and search
        if ($results->count() < 3) {
            $targetDist = $district ?: ($city ?: '');
            $cleanDistrict = trim(preg_replace('/\b(City|H\.O|S\.O|District)\b/i', '', $targetDist));
            $cleanDistrict = $cleanDistrict ?: $targetDist;

            foreach ($searchTerms as $term) {
                if ($results->count() >= 5) {
                    break;
                }
                if (! empty($cleanDistrict)) {
                    try {
                        $searchTerm = "{$term} {$cleanDistrict}";
                        $response = Http::withUserAgent('RedyonDistributorApp/1.0 (contact@redyon.com)')
                            ->timeout(4)
                            ->get('https://nominatim.openstreetmap.org/search', [
                                'q' => $searchTerm,
                                'format' => 'json',
                                'countrycodes' => 'in',
                                'limit' => 6,
                            ]);

                        if ($response->successful()) {
                            $this->collectOsmResults($response->json(), $results);
                        }
                    } catch (\Throwable $e) {
                        // Continue
                    }
                }
            }
        }

        // Strategy C: If still 0 results, search India-wide for query
        if ($results->isEmpty() && strlen($query) >= 3) {
            foreach ($searchTerms as $term) {
                if ($results->isNotEmpty()) {
                    break;
                }
                try {
                    $response = Http::withUserAgent('RedyonDistributorApp/1.0 (contact@redyon.com)')
                        ->timeout(4)
                        ->get('https://nominatim.openstreetmap.org/search', [
                            'q' => $term,
                            'format' => 'json',
                            'countrycodes' => 'in',
                            'limit' => 5,
                        ]);

                    if ($response->successful()) {
                        $this->collectOsmResults($response->json(), $results);
                    }
                } catch (\Throwable $e) {
                    // Silently continue
                }
            }
        }

        // Strategy D: If still empty or user typed a specific shop name in a city, provide local hub option
        if ($results->isEmpty() && ($district || $city) && strlen($query) >= 2) {
            $hubArea = $city ?: $district;
            $localTitle = ucwords($query);
            $localAddr = implode(', ', array_filter([$localTitle, $hubArea, $district, $state]));
            $results->push([
                'id' => 'local_hub_' . md5($query . $hubArea),
                'name' => "{$localTitle} ({$hubArea})",
                'type' => 'Retail / Cloth Store',
                'address' => $localAddr,
                'latitude' => $lat,
                'longitude' => $lng,
            ]);
        }

        return response()->json([
            'query' => $query,
            'places' => $results->take(7)->values()->all(),
        ]);
    }

    /**
     * Format and collect OpenStreetMap search items.
     */
    private function collectOsmResults(mixed $items, \Illuminate\Support\Collection $results): void
    {
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            $rawType = $item['type'] ?? $item['class'] ?? 'place';
            $type = match (strtolower((string) $rawType)) {
                'bus_station', 'bus_stop' => 'Bus Stand / Station',
                'station', 'halt' => 'Railway Station',
                'hospital', 'clinic' => 'Hospital / Medical',
                'clothes', 'shop' => 'Cloth / Retail Shop',
                'marketplace', 'supermarket' => 'Market / Bazaar',
                default => ucfirst(str_replace('_', ' ', (string) $rawType)),
            };

            $name = ! empty($item['name']) ? $item['name'] : explode(',', (string) ($item['display_name'] ?? ''))[0];
            $name = trim((string) $name);

            if ($name === '' || $results->contains('name', $name)) {
                continue;
            }

            $display = (string) ($item['display_name'] ?? $name);
            $pin = null;
            if (preg_match('/\b([1-9][0-9]{5})\b/', $display, $pm)) {
                $pin = $pm[1];
            }

            $results->push([
                'id' => 'osm_' . ($item['place_id'] ?? uniqid()),
                'name' => $name,
                'type' => $type,
                'address' => $display,
                'latitude' => (float) ($item['lat'] ?? 0),
                'longitude' => (float) ($item['lon'] ?? 0),
                'pincode' => $pin,
            ]);
        }
    }

    /**
     * Return JSON data for distributor territory and all its market visits with colored status dots:
     * - approved: green
     * - pending: yellow
     * - cancelled / rejected: red
     */
    public function visitsMap(User $user): JsonResponse
    {
        $distLat = (float) ($user->latitude ?: 26.9124);
        $distLng = (float) ($user->longitude ?: 75.7873);
        $radiusKm = (float) ($user->radius_km ?: 50.0);

        $visits = $user->agents()->latest()->get()->map(function ($v) use ($distLat, $distLng, $radiusKm) {
            $status = strtolower((string) $v->status);

            // User requirement:
            // "approves green cancel red or pedinng yellow sare dot hone chiye"
            $dotColor = match ($status) {
                'approved' => 'green',
                'pending' => 'yellow',
                'cancelled', 'rejected' => 'red',
                default => 'yellow',
            };

            $distKm = $v->distance_from_distributor_km !== null
                ? (float) $v->distance_from_distributor_km
                : (float) $v->calculated_distance_km;

            $isWithinGeofence = ($distKm <= $radiusKm);

            return [
                'id' => $v->id,
                'shop_name' => $v->shop_name,
                'agent_code' => $v->agent_code,
                'owner_name' => $v->owner_name,
                'phone' => $v->phone,
                'email' => $v->email,
                'address' => $v->address,
                'city' => $v->city,
                'latitude' => (float) $v->latitude,
                'longitude' => (float) $v->longitude,
                'status' => $status,
                'dot_color' => $dotColor,
                'admin_remark' => $v->admin_remark,
                'distance_km' => round($distKm, 2),
                'is_within_geofence' => $isWithinGeofence,
                'shop_photo_url' => $v->shop_photo_url,
                'selfie_photo_url' => $v->selfie_photo_url,
                'created_at_human' => $v->created_at ? $v->created_at->format('d M Y, h:i A') : null,
            ];
        });

        $counts = [
            'total' => $visits->count(),
            'approved' => $visits->where('dot_color', 'green')->count(),
            'pending' => $visits->where('dot_color', 'yellow')->count(),
            'cancelled_or_rejected' => $visits->where('dot_color', 'red')->count(),
        ];

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'distributor_code' => $user->distributor_code,
                'territory_name' => $user->territory_name ?: 'General Region',
                'shop_name' => $user->shop_name,
                'shop_address' => $user->shop_address,
                'latitude' => $distLat,
                'longitude' => $distLng,
                'radius_km' => $radiusKm,
                'coverage_polygon' => is_string($user->coverage_polygon) ? json_decode($user->coverage_polygon, true) : $user->coverage_polygon,
            ],
            'counts' => $counts,
            'visits' => $visits,
        ]);
    }
}
