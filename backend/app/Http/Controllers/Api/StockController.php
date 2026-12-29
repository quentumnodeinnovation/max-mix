<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\OrderEditRequest;
use App\Models\PartnerOrder;
use App\Models\PartnerOrderItem;
use App\Models\StockMovement;
use App\Services\StockTransferService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

class StockController extends Controller
{
    public function __construct(private readonly StockTransferService $stockService) {}

    /**
     * List all active REDYON clothing SKUs.
     */
    public function clothing(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ClothingItem::where('is_active', true)->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    /**
     * Return distributor's own stock + each onboarded agent's stock ("kiske pass kitna mal hai").
     */
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $distributorStocksQuery = DistributorStock::with(['clothingItem', 'distributor:id,name,distributor_code']);

        $agentsQuery = Agent::with(['stocks' => function ($q) {
            $q->where('quantity', '>', 0)->with('clothingItem');
        }])->orderBy('shop_name');

        if (! $isAdmin) {
            $distributorStocksQuery->where('distributor_id', $user->id);
            $agentsQuery->where('distributor_id', $user->id);
        }

        $agentIds = (clone $agentsQuery)->pluck('id');
        $movements = StockMovement::with(['clothingItem', 'performer:id,name'])
            ->when(! $isAdmin, function ($q) use ($user, $agentIds) {
                $q->where(function ($sub) use ($user, $agentIds) {
                    $sub->where(function ($s) use ($user) {
                        $s->where('to_type', 'distributor')->where('to_id', $user->id);
                    })->orWhere(function ($s) use ($user) {
                        $s->where('from_type', 'distributor')->where('from_id', $user->id);
                    })->orWhere(function ($s) use ($agentIds) {
                        $s->where('from_type', 'agent')->whereIn('from_id', $agentIds);
                    });
                });
            })
            ->latest()
            ->take(25)
            ->get();

        $agents = $agentsQuery->get()->map(function (Agent $agent) {
            return [
                'id' => $agent->id,
                'agent_code' => $agent->agent_code,
                'shop_name' => $agent->shop_name,
                'owner_name' => $agent->owner_name,
                'city' => $agent->city,
                'approval_status' => $agent->approval_status,
                'verification_status' => $agent->verification_status,
                'total_units' => (int) $agent->stocks->sum('quantity'),
                'items' => $agent->stocks->map(fn ($s) => [
                    'clothing_item_id' => $s->clothing_item_id,
                    'sku' => $s->clothingItem->sku,
                    'name' => $s->clothingItem->name,
                    'size' => $s->clothingItem->size,
                    'color' => $s->clothingItem->color,
                    'quantity' => $s->quantity,
                ])->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'distributor_stocks' => $distributorStocksQuery->get(),
                'agent_stocks' => $agents,
                'recent_movements' => $movements,
            ],
        ]);
    }

    /**
     * Transfer clothing stock from distributor to one of their approved agents.
     */
    public function transferToAgent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:agents,id'],
            'clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $agent = Agent::findOrFail($validated['agent_id']);

        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        if (in_array(strtolower((string) $agent->status), ['disabled', 'blocked'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This partner is blocked/disabled and cannot receive new orders.',
            ], 422);
        }

        $distributor = $user->isAdmin() ? $agent->distributor : $user;
        $item = ClothingItem::findOrFail($validated['clothing_item_id']);

        try {
            $movement = $this->stockService->transferToAgent(
                $distributor,
                $agent,
                $item,
                (int) $validated['quantity'],
                $user,
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Allocated {$validated['quantity']} pcs of {$item->name} to {$agent->shop_name}.",
            'data' => $movement,
        ], 201);
    }

    /**
     * Record units sold by an agent to update shop inventory.
     */
    public function recordAgentSale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:agents,id'],
            'clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $agent = Agent::findOrFail($validated['agent_id']);

        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        if (in_array(strtolower((string) $agent->status), ['disabled', 'blocked'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This partner is blocked/disabled and cannot receive new orders.',
            ], 422);
        }

        $item = ClothingItem::findOrFail($validated['clothing_item_id']);

        try {
            $movement = $this->stockService->recordAgentSale(
                $agent,
                $item,
                (int) $validated['quantity'],
                $user,
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Recorded sale of {$validated['quantity']} pcs at {$agent->shop_name}.",
            'data' => $movement,
        ], 201);
    }

    /**
     * List partner orders created by the distributor.
     */
    public function listOrders(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $search = trim((string) $request->query('search', ''));

        $query = PartnerOrder::with([
            'agent:id,shop_name,partner_code,agent_code,city,phone,address',
            'items.clothingItem',
            'latestEditRequest',
        ])->latest();

        if (! $user->isAdmin()) {
            $query->where('distributor_id', $user->id);
        }

        if ($status === 'pending') {
            $query->where('status', 'pending');
        } elseif ($status === 'approved' || $status === 'confirmed') {
            $query->whereIn('status', ['approved', 'confirmed']);
        } elseif ($status === 'dispatched' || $status === 'dispatch') {
            $query->whereIn('status', ['dispatched', 'dispatch']);
        } elseif ($status === 'completed' || $status === 'delivered') {
            $query->whereIn('status', ['delivered', 'completed']);
        } elseif (in_array($status, ['cancelled', 'cancel_request', 'delayed', 'hold'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('shop_name', 'like', "%{$search}%")
                            ->orWhere('partner_code', 'like', "%{$search}%")
                            ->orWhere('agent_code', 'like', "%{$search}%");
                    });
            });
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

    /**
     * Create a partner order from distributor's live inventory & deduct stock.
     */
    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:agents,id'],
            'order_type' => ['nullable', 'in:ready,forward'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['nullable', 'in:none,percent,amount'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.stock_breakdown' => ['nullable', 'array'],
        ]);

        $user = $request->user();
        $agent = Agent::findOrFail($validated['agent_id']);

        if (! $user->isAdmin() && $agent->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        if (in_array(strtolower((string) $agent->status), ['disabled', 'blocked'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This partner is blocked/disabled and cannot receive new orders.',
            ], 422);
        }

        $distributor = $user->isAdmin() ? $agent->distributor : $user;

        try {
            $order = DB::transaction(function () use ($validated, $distributor, $agent, $user) {
                $totalItems = 0;
                $totalAmount = 0.0;
                $lineItems = [];
                $requestedOrderType = $validated['order_type'] ?? null;
                $hasForward = false;
                $maxForwardDays = 0;

                foreach ($validated['items'] as $row) {
                    $item = ClothingItem::findOrFail($row['clothing_item_id']);
                    $qty = (int) $row['quantity'];
                    $itemStockType = $item->stock_type ?? 'ready';
                    if ($itemStockType === 'forward') {
                        $hasForward = true;
                        $maxForwardDays = max($maxForwardDays, (int) ($item->forward_delivery_days ?? 0));
                    }

                    if ($itemStockType !== 'forward') {
                        $distStock = DistributorStock::where('distributor_id', $distributor->id)
                            ->where('clothing_item_id', $item->id)
                            ->first();
                        $available = $distStock?->quantity ?? 0;
                        if ($available < $qty) {
                            throw new InvalidArgumentException("Insufficient distributor stock ({$available} available, {$qty} requested).");
                        }
                    }

                    $lineTotal = $qty * (float) $item->wholesale_price;
                    $totalItems += $qty;
                    $totalAmount += $lineTotal;
                    $lineItems[] = [
                        'clothing_item_id' => $item->id,
                        'quantity' => $qty,
                        'unit_price' => (float) $item->wholesale_price,
                        'line_total' => $lineTotal,
                        'stock_breakdown' => ! empty($row['stock_breakdown']) ? $row['stock_breakdown'] : null,
                    ];
                }

                $discountType = $validated['discount_type'] ?? 'none';
                $discountValue = (float) ($validated['discount_value'] ?? 0);
                $discountAmount = 0.0;
                if ($discountType === 'percent' && $discountValue > 0) {
                    $discountAmount = round($totalAmount * min($discountValue, 100) / 100, 2);
                } elseif ($discountType === 'amount' && $discountValue > 0) {
                    $discountAmount = min($discountValue, $totalAmount);
                } else {
                    $discountType = 'none';
                    $discountValue = 0;
                }
                $shippingCharge = (float) ($validated['shipping_charge'] ?? 0);
                $grandTotal = max(0, round($totalAmount - $discountAmount + $shippingCharge, 2));

                $orderType = $requestedOrderType ?? ($hasForward ? 'forward' : 'ready');
                $orderNumber = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
                $order = PartnerOrder::create([
                    'order_number' => $orderNumber,
                    'distributor_id' => $distributor->id,
                    'agent_id' => $agent->id,
                    'order_type' => $orderType,
                    'total_items' => $totalItems,
                    'subtotal_amount' => $totalAmount,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'shipping_charge' => $shippingCharge,
                    'total_amount' => $grandTotal,
                    'status' => 'pending',
                    'expected_delivery_days' => $orderType === 'forward' && $maxForwardDays > 0 ? $maxForwardDays : null,
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($lineItems as $li) {
                    $order->items()->create($li);
                }

                return $order->load(['agent:id,shop_name,partner_code,agent_code,phone', 'items.clothingItem']);
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Order {$order->order_number} placed for {$agent->shop_name} (Pending approval).",
            'data' => $order,
        ], 201);
    }

    /**
     * Update an order's status, notes, or full cart items/pricing.
     */
    public function updateOrder(Request $request, PartnerOrder $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $order->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,approved,confirmed,hold,cancel_request,cancelled,returned,invoiced,dispatch,dispatched,delivered,delayed,over_delayed'],
            'status_remark' => ['nullable', 'string', 'max:500'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'lr_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['sometimes', 'in:none,percent,amount'],
            'discount_value' => ['sometimes', 'numeric', 'min:0'],
            'shipping_charge' => ['sometimes', 'numeric', 'min:0'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.clothing_item_id' => ['required_with:items', 'integer', 'exists:clothing_items,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
        ]);

        if (isset($validated['status']) && $validated['status'] === 'dispatch') {
            $validated['status'] = 'dispatched';
        }

        $targetStatus = strtolower((string) ($validated['status'] ?? $order->status));
        $currentStatus = strtolower((string) $order->status);

        // Rule #3: Distributor cannot advance order past pending before Partner approves via link
        if (! $user->isAdmin() && isset($validated['status']) && $currentStatus === 'pending' && in_array($targetStatus, ['invoiced', 'dispatched', 'delivered'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Partner link se order approve hone ke baad hi billing/dispatch ho sakta hai.',
            ], 422);
        }

        // Rule #4: Require Courier Name & LR Number when dispatching
        if (! $user->isAdmin() && isset($validated['status']) && $targetStatus === 'dispatched') {
            $courierName = trim((string) ($validated['courier_name'] ?? $order->courier_name ?? ''));
            $lrNumber = trim((string) ($validated['lr_number'] ?? $order->lr_number ?? ''));
            if ($courierName === '' || $lrNumber === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Dispatch karne ke liye Courier Name aur LR Number dono dalna zaroori hai.',
                ], 422);
            }
            $validated['courier_name'] = $courierName;
            $validated['lr_number'] = $lrNumber;
        }

        // Rule #5: Distributor cannot directly mark Delivered — only Partner delivery link can
        if (! $user->isAdmin() && isset($validated['status']) && $targetStatus === 'delivered' && $currentStatus !== 'delivered') {
            return response()->json([
                'success' => false,
                'message' => 'Delivered sirf Partner ke delivery confirmation link se hi mark hoga. Link share karein.',
            ], 422);
        }

        // Rule #6: Non-pending/non-cancelled item edits require an approved, non-expired (24h) one-time Admin Edit Request
        $approvedEditReq = null;
        if (! $user->isAdmin() && isset($validated['items']) && ! in_array($currentStatus, ['pending', 'cancelled'], true)) {
            $approvedEditReq = $order->editRequests()->where('status', 'approved')->latest()->first();
            if (! $approvedEditReq) {
                return response()->json([
                    'success' => false,
                    'message' => 'Approved order edit karne ke liye pehle Admin ko Edit Request bhejein.',
                ], 422);
            }
            if ($approvedEditReq->expires_at && now()->gt($approvedEditReq->expires_at)) {
                $approvedEditReq->update(['status' => 'expired']);
                return response()->json([
                    'success' => false,
                    'message' => '24-hour edit window expire ho chuka hai. Dobara Admin ko Edit Request bhejein.',
                ], 422);
            }
        }

        if (isset($validated['status']) && in_array($targetStatus, ['cancelled', 'cancel_request', 'delayed', 'over_delayed', 'hold'], true)) {
            $remark = trim((string) ($validated['status_remark'] ?? ''));
            if ($remark === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Please enter a remark for ' . ucfirst($targetStatus) . ' status.',
                ], 422);
            }
            $validated['status_remark'] = $remark;
        } elseif (isset($validated['status']) && ! array_key_exists('status_remark', $validated)) {
            $validated['status_remark'] = null;
        }

        try {
            DB::transaction(function () use ($validated, $order, $user, $approvedEditReq) {
                $oldStatus = strtolower((string) $order->status);
                $newStatus = strtolower((string) ($validated['status'] ?? $oldStatus));

                if (isset($validated['items'])) {
                    $order->load(['items.clothingItem', 'distributor', 'agent']);
                    $distributor = $order->distributor;
                    $agent = $order->agent;

                    $oldTotalItems = (int) $order->total_items;
                    $oldTotalAmount = (float) $order->total_amount;
                    $oldItemMap = $order->items->mapWithKeys(fn ($oi) => [
                        ($oi->clothingItem?->name ?? ('Item #' . $oi->clothing_item_id)) => (int) $oi->quantity,
                    ])->all();

                    // Restore previous non-forward items back to distributor stock (if not already cancelled)
                    if ($oldStatus !== 'cancelled') {
                        foreach ($order->items as $oldItem) {
                            $clothing = $oldItem->clothingItem;
                            if ($clothing && ($clothing->stock_type ?? 'ready') !== 'forward' && $distributor) {
                                $stock = DistributorStock::firstOrCreate(
                                    ['distributor_id' => $distributor->id, 'clothing_item_id' => $clothing->id],
                                    ['quantity' => 0]
                                );
                                $stock->increment('quantity', $oldItem->quantity);
                            }
                        }
                    }

                    $order->items()->delete();

                    $totalItems = 0;
                    $subtotal = 0.0;
                    $lineItems = [];

                    foreach ($validated['items'] as $row) {
                        $item = ClothingItem::findOrFail($row['clothing_item_id']);
                        $qty = (int) $row['quantity'];

                        if ($newStatus !== 'cancelled' && ($item->stock_type ?? 'ready') !== 'forward' && $distributor && $agent) {
                            $this->stockService->transferToAgent(
                                $distributor,
                                $agent,
                                $item,
                                $qty,
                                $user,
                                $validated['notes'] ?? "Order {$order->order_number} updated from Cart"
                            );
                        }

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

                    foreach ($lineItems as $li) {
                        $order->items()->create($li);
                    }

                    $discountType = $validated['discount_type'] ?? ($order->discount_type ?? 'none');
                    $discountValue = (float) ($validated['discount_value'] ?? ($order->discount_value ?? 0));
                    $discountAmount = 0.0;
                    if ($discountType === 'percent' && $discountValue > 0) {
                        $discountAmount = round($subtotal * min($discountValue, 100) / 100, 2);
                    } elseif ($discountType === 'amount' && $discountValue > 0) {
                        $discountAmount = min($discountValue, $subtotal);
                    } else {
                        $discountType = 'none';
                        $discountValue = 0;
                    }
                    $shippingCharge = (float) ($validated['shipping_charge'] ?? ($order->shipping_charge ?? 0));
                    $grandTotal = max(0, round($subtotal - $discountAmount + $shippingCharge, 2));

                    $order->update([
                        'status' => $validated['status'] ?? $order->status,
                        'status_remark' => array_key_exists('status_remark', $validated) ? $validated['status_remark'] : $order->status_remark,
                        'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $order->notes,
                        'total_items' => $totalItems,
                        'subtotal_amount' => $subtotal,
                        'discount_type' => $discountType,
                        'discount_value' => $discountValue,
                        'discount_amount' => $discountAmount,
                        'shipping_charge' => $shippingCharge,
                        'total_amount' => $grandTotal,
                    ]);
                    if ($approvedEditReq) {
                        $diffParts = [];
                        $newItemMap = [];
                        foreach ($lineItems as $li) {
                            $ciName = ClothingItem::find($li['clothing_item_id'])?->name ?? ('Item #' . $li['clothing_item_id']);
                            $newItemMap[$ciName] = (int) $li['quantity'];
                        }
                        foreach (array_unique(array_merge(array_keys($oldItemMap), array_keys($newItemMap))) as $pName) {
                            $oQ = $oldItemMap[$pName] ?? 0;
                            $nQ = $newItemMap[$pName] ?? 0;
                            if ($oQ !== $nQ) {
                                $diffParts[] = "{$pName}: {$oQ} → {$nQ} pcs";
                            }
                        }
                        $diffParts[] = "Total Qty: {$oldTotalItems} → {$totalItems} pcs";
                        $diffParts[] = "Amount: ₹" . number_format($oldTotalAmount, 0) . " → ₹" . number_format($grandTotal, 0);
                        $approvedEditReq->update([
                            'status' => 'used',
                            'used_at' => now(),
                            'edit_summary' => implode(' | ', $diffParts),
                        ]);
                    }
                } else {
                    $this->stockService->syncPartnerOrderStock($order, $oldStatus, $newStatus, $user);
                    $updateData = array_intersect_key($validated, array_flip(['status', 'status_remark', 'notes', 'courier_name', 'lr_number']));
                    if (in_array($newStatus, ['approved', 'confirmed'], true) && ! $order->approved_at) {
                        $updateData['approved_at'] = now();
                    }
                    if ($newStatus === 'invoiced' && ! $order->invoiced_at) {
                        $updateData['invoiced_at'] = now();
                    }
                    if ($newStatus === 'dispatched' && ! $order->dispatched_at) {
                        $updateData['dispatched_at'] = now();
                    }
                    if ($newStatus === 'cancel_request') {
                        $updateData['cancel_request_status'] = 'pending';
                        $updateData['cancel_request_reason'] = $validated['status_remark'] ?? $order->status_remark;
                        $updateData['cancel_requested_at'] = now();
                    }
                    if ($newStatus === 'cancelled' && $order->cancel_request_status === 'pending') {
                        $updateData['cancel_request_status'] = 'approved';
                    }
                    if ($newStatus === 'delivered' && ! $order->delivered_at) {
                        $updateData['delivered_at'] = now();
                    }
                    $order->update($updateData);
                }
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Order {$order->order_number} updated.",
            'data' => $order->fresh(['agent:id,shop_name,partner_code,agent_code,city,phone', 'items.clothingItem', 'latestEditRequest']),
        ]);
    }

    /**
     * Distributor submits an edit request with reason for Admin review.
     */
    public function requestOrderEdit(Request $request, PartnerOrder $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $order->distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $editRequest = OrderEditRequest::create([
            'partner_order_id' => $order->id,
            'distributor_id' => $user->id,
            'reason' => trim($validated['reason']),
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Edit request sent to admin for {$order->order_number}.",
            'data' => $editRequest,
        ], 201);
    }

    /**
     * Generate & download professional DomPDF Sales Invoice for a distributor order.
     */
    public function downloadInvoicePdf(Request $request, PartnerOrder $order)
    {
        $user = $request->user();
        if (! $user) {
            $tokenStr = (string) $request->query('token', '');
            $pat = $tokenStr !== '' ? PersonalAccessToken::findToken($tokenStr) : null;
            $user = $pat?->tokenable;
        }

        if (! $user || (! $user->isAdmin() && $order->distributor_id !== $user->id)) {
            abort(403, 'Unauthorized');
        }

        $order->load([
            'distributor:id,name,distributor_code,territory_name,city,state,phone,email',
            'agent:id,shop_name,owner_name,partner_code,agent_code,city,state,pincode,phone,address,gst_number',
            'items.clothingItem',
        ]);

        return Pdf::loadView('pdf.sales_invoice', compact('order'))
            ->setPaper('a4', 'portrait')
            ->download("Invoice_{$order->order_number}.pdf");
    }
}
