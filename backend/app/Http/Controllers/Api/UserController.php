<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * List all users / distributors with counts and search filters.
     */
    public function index(Request $request): JsonResponse
    {
        $role = $request->query('role');
        $search = trim((string) $request->query('q', ''));

        $query = User::query()
            ->withCount(['agents', 'orders']);

        if ($role && in_array($role, ['distributor', 'admin', 'staff', 'customer'], true)) {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('distributor_code', 'like', "%{$search}%")
                    ->orWhere('territory_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->orderByRaw("CASE WHEN role = 'distributor' THEN 1 WHEN role = 'admin' THEN 2 ELSE 3 END")
            ->orderBy('id', 'desc')
            ->get();

        $stats = [
            'total' => User::count(),
            'distributors' => User::where('role', 'distributor')->count(),
            'admins' => User::where('role', 'admin')->count(),
            'active' => User::where('is_active', true)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
                'stats' => $stats,
            ],
        ]);
    }

    /**
     * Create and onboard a new distributor (or staff/admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'distributor_code' => 'nullable|string|max:50|unique:users,distributor_code',
            'phone' => 'nullable|string|max:25',
            'territory_name' => 'nullable|string|max:255',
            'assigned_radius_m' => 'nullable|integer|min:100|max:10000',
            'password' => 'nullable|string|min:6',
            'role' => 'nullable|string|in:distributor,admin,staff',
        ]);

        $role = $validated['role'] ?? 'distributor';
        $distCode = trim((string) ($validated['distributor_code'] ?? ''));

        if ($role === 'distributor' && $distCode === '') {
            $existingNumbers = User::whereNotNull('distributor_code')
                ->pluck('distributor_code')
                ->map(fn (string $code) => preg_match('/^RD-AREA-(\d+)$/i', $code, $m) ? (int) $m[1] : 0)
                ->all();
            $next = empty($existingNumbers) ? 1 : (max($existingNumbers) + 1);
            do {
                $distCode = sprintf('RD-AREA-%02d', $next);
                $next++;
            } while (User::where('distributor_code', $distCode)->exists());
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password'] ?? 'password123'),
            'role' => $role,
            'distributor_code' => $role === 'distributor' ? $distCode : null,
            'territory_name' => $validated['territory_name'] ?? null,
            'assigned_radius_m' => $validated['assigned_radius_m'] ?? 500,
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'email_verified_at' => now(),
        ]);

        $user->loadCount(['agents', 'orders']);

        return response()->json([
            'success' => true,
            'message' => 'New Distributor created successfully',
            'data' => $user,
        ], 201);
    }

    /**
     * Toggle active/inactive status of a user.
     */
    public function toggleStatus(User $user): JsonResponse
    {
        $user->is_active = ! $user->is_active;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => "User is now " . ($user->is_active ? 'active' : 'deactivated'),
            'data' => $user,
        ]);
    }
}
