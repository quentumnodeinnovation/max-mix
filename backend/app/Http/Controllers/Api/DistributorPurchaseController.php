<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\DistributorPurchase;
use App\Models\PurchaseEditRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class DistributorPurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $search = trim((string) $request->query('search', ''));

        $query = DistributorPurchase::with([
            'items.clothingItem',
            'latestEditRequest',
        ])->latest();

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        if ($status !== 'all' && $status !== '') {
            if ($status === 'dispatched' || $status === 'dispatch') {
                $query->whereIn('status', ['dispatched', 'dispatch']);
            } elseif ($status === 'completed' || $status === 'delivered') {
                $query->whereIn('status', ['delivered', 'completed']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhere('bill_number', 'like', "%{$search}%")
                    ->orWhere('status_remark', 'like', "%{$search}%");
            });
        }

        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));
        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $paginated = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'has_more' => $paginated->hasMorePages(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'order_type' => ['nullable', 'in:ready,forward'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = $request->user();

        $purchase = DB::transaction(function () use ($validated, $user) {
            $totalItems = 0;
            $subtotal = 0.0;
            $lineItems = [];
            $hasForward = false;

            foreach ($validated['items'] as $row) {
                $item = ClothingItem::findOrFail($row['clothing_item_id']);
                if (($item->stock_type ?? 'ready') === 'forward') {
                    $hasForward = true;
                }
                $qty = (int) $row['quantity'];
                $lineTotal = $qty * (float) $item->wholesale_price;
                $totalItems += $qty;
                $subtotal += $lineTotal;
                $lineItems[] = [
                    'clothing_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => (float) $item->wholesale_price,
                    'line_total' => $lineTotal,
                ];
            }

            $purchaseNumber = DistributorPurchase::generateNextPurchaseNumber();
            $purchase = DistributorPurchase::create([
                'purchase_number' => $purchaseNumber,
                'distributor_id' => $user->id,
                'order_type' => $validated['order_type'] ?? ($hasForward ? 'forward' : 'ready'),
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'discount_amount' => 0,
                'shipping_charge' => 0,
                'total_amount' => $subtotal,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lineItems as $li) {
                $purchase->items()->create($li);
            }

            return $purchase->load(['items.clothingItem', 'latestEditRequest']);
        });

        return response()->json([
            'success' => true,
            'message' => "Purchase Order {$purchase->purchase_number} submitted for Admin approval.",
            'data' => $purchase,
        ], 201);
    }

    /**
     * Allow distributor to edit a pending purchase within 3 hours of creation.
     */
    public function update(Request $request, DistributorPurchase $purchase): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $purchase->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $status = strtolower((string) $purchase->status);
        if (in_array($status, ['rejected', 'cancelled', 'dispatched', 'dispatch', 'delivered', 'completed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This purchase order can no longer be edited.',
            ], 403);
        }

        if (! $user->isAdmin() && $purchase->created_at && $purchase->created_at->diffInMinutes(now()) >= 180) {
            return response()->json([
                'success' => false,
                'message' => 'Edit window expired. Purchase orders can only be edited within 3 hours.',
            ], 403);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $updated = DB::transaction(function () use ($validated, $purchase) {
            $totalItems = 0;
            $subtotal = 0.0;
            $lineItems = [];

            foreach ($validated['items'] as $row) {
                $item = ClothingItem::findOrFail($row['clothing_item_id']);
                $qty = (int) $row['quantity'];
                $lineTotal = $qty * (float) $item->wholesale_price;
                $totalItems += $qty;
                $subtotal += $lineTotal;
                $lineItems[] = [
                    'clothing_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => (float) $item->wholesale_price,
                    'line_total' => $lineTotal,
                ];
            }

            $purchase->items()->delete();
            foreach ($lineItems as $li) {
                $purchase->items()->create($li);
            }

            $purchase->update([
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'total_amount' => $subtotal - (float) $purchase->discount_amount + (float) $purchase->shipping_charge,
                'notes' => $validated['notes'] ?? $purchase->notes,
            ]);

            return $purchase->fresh(['items.clothingItem', 'latestEditRequest']);
        });

        return response()->json([
            'success' => true,
            'message' => "Purchase Order {$updated->purchase_number} updated successfully.",
            'data' => $updated,
        ]);
    }

    public function requestEdit(Request $request, DistributorPurchase $purchase): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $purchase->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $editRequest = PurchaseEditRequest::create([
            'distributor_purchase_id' => $purchase->id,
            'distributor_id' => $user->id,
            'reason' => trim($validated['reason']),
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Purchase edit request sent to Admin.',
            'data' => $editRequest,
        ], 201);
    }

    public function downloadPdf(Request $request, DistributorPurchase $purchase)
    {
        $user = $request->user();
        if (! $user) {
            $rawToken = trim((string) ($request->query('token') ?: $request->bearerToken() ?: ''));
            if ($rawToken !== '') {
                $pat = PersonalAccessToken::findToken($rawToken);
                $user = $pat?->tokenable;
            }
        }

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (! $user->isAdmin() && $purchase->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $status = strtolower((string) $purchase->status);
        $allowedForDownload = ['approved', 'dispatched', 'dispatch', 'delivered', 'completed'];
        $threeHoursElapsed = $purchase->created_at && $purchase->created_at->diffInMinutes(now()) >= 180;
        $isBlockedStatus = in_array($status, ['rejected', 'cancelled'], true);

        if ($isBlockedStatus || (! in_array($status, $allowedForDownload, true) && ! $threeHoursElapsed)) {
            return response()->json([
                'success' => false,
                'message' => 'Purchase PO PDF can be downloaded after 3 hours or Admin approval.',
            ], 403);
        }

        $purchase->load([
            'distributor:id,name,distributor_code,territory_name,city,state,phone,email',
            'items.clothingItem',
        ]);

        return Pdf::loadView('pdf.purchase_invoice', compact('purchase'))
            ->setPaper('a4', 'portrait')
            ->download("Purchase_{$purchase->purchase_number}.pdf");
    }
}
