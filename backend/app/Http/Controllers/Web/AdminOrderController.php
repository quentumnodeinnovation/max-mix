<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\OrderEditRequest;
use App\Models\PartnerOrder;
use App\Models\PartnerOrderItem;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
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

        if ($request->boolean('po_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = PartnerOrder::with(['distributor:id,name', 'agent:id,shop_name'])
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('order_number', 'like', "%{$qTerm}%")
                            ->orWhereHas('agent', fn ($aq) => $aq->where('shop_name', 'like', "%{$qTerm}%"))
                            ->orWhereHas('distributor', fn ($dq) => $dq->where('name', 'like', "%{$qTerm}%"));
                    });
                })
                ->latest()
                ->limit(10)
                ->get(['id', 'order_number', 'distributor_id', 'agent_id', 'status', 'total_amount'])
                ->map(fn (PartnerOrder $o) => [
                    'order_number' => $o->order_number,
                    'shop' => $o->agent?->shop_name ?? '',
                    'distributor' => $o->distributor?->name ?? '',
                    'status' => ucfirst(strtolower((string) $o->status)),
                ]);

            return response()->json(['items' => $items]);
        }

        $search = trim((string) $request->query('search', ''));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $distributorId = (int) $request->query('distributor_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $ordersQuery = PartnerOrder::with([
            'distributor:id,name,distributor_code',
            'agent:id,shop_name,partner_code,agent_code,city',
            'items.clothingItem',
            'latestEditRequest',
        ])->latest();

        if ($distributorId > 0) {
            $ordersQuery->where('distributor_id', $distributorId);
        }

        if ($fromDate !== '') {
            $ordersQuery->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $ordersQuery->whereDate('created_at', '<=', $toDate);
        }

        if ($status !== 'all' && $status !== '') {
            if ($status === 'not_approved') {
                $ordersQuery->whereIn('status', ['pending', 'hold', 'cancel_request']);
            } elseif ($status === 'approved' || $status === 'approval') {
                $ordersQuery->whereIn('status', ['approved', 'confirmed']);
            } elseif ($status === 'dispatched') {
                $ordersQuery->whereIn('status', ['dispatched', 'dispatch']);
            } elseif ($status === 'delayed' || $status === 'over_delayed') {
                $delayIds = PartnerOrder::whereIn('status', ['approved', 'confirmed', 'invoiced', 'delayed', 'over_delayed'])
                    ->get()
                    ->filter(fn (PartnerOrder $o) => $o->computedDelayLevel() === $status)
                    ->pluck('id');
                $ordersQuery->whereIn('id', $delayIds);
            } else {
                $ordersQuery->where('status', $status);
            }
        }

        if ($search !== '') {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('shop_name', 'like', "%{$search}%")
                            ->orWhere('partner_code', 'like', "%{$search}%")
                            ->orWhere('agent_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('distributor', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%")
                            ->orWhere('distributor_code', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $ordersQuery->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('orders._rows', compact('orders'))->render(),
                'current_page' => $orders->currentPage(),
                'has_more' => $orders->hasMorePages(),
                'total' => $orders->total(),
            ]);
        }

        $editRequests = OrderEditRequest::with([
            'order:id,order_number,total_amount,status,agent_id',
            'order.agent:id,shop_name,partner_code',
            'distributor:id,name,distributor_code',
            'reviewer:id,name',
        ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(30)
            ->get();

        $distributors = User::where('role', 'distributor')->orderBy('name')->get(['id', 'name', 'distributor_code']);

        $stats = [
            'total_orders' => PartnerOrder::count(),
            'pending_requests' => OrderEditRequest::where('status', 'pending')->count(),
            'confirmed_orders' => PartnerOrder::whereIn('status', ['pending', 'approved', 'confirmed', 'invoiced'])->count(),
            'delivered_orders' => PartnerOrder::where('status', 'delivered')->count(),
        ];

        return view('orders.index', compact(
            'orders',
            'editRequests',
            'distributors',
            'stats',
            'search',
            'status',
            'distributorId',
            'fromDate',
            'toDate'
        ));
    }

    public function searchPoNumbers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = PartnerOrder::with(['distributor:id,name', 'agent:id,shop_name'])
            ->latest()
            ->select(['id', 'order_number', 'distributor_id', 'agent_id', 'status', 'total_amount', 'created_at']);

        if ($q !== '') {
            $query->where('order_number', 'like', "%{$q}%");
        }

        $items = $query->limit(10)->get()->map(fn (PartnerOrder $o) => [
            'id' => $o->id,
            'order_number' => $o->order_number,
            'distributor' => $o->distributor?->name ?? '',
            'shop' => $o->agent?->shop_name ?? '',
            'status' => ucfirst(strtolower((string) $o->status)),
            'amount' => (float) $o->total_amount,
            'date' => $o->created_at?->format('d M Y') ?? '',
        ])->values();

        return response()->json(['items' => $items]);
    }

    public function salesList(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $poNumber = trim((string) $request->query('po_number', ''));
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));
        $distributorId = (int) $request->query('distributor_id', 0);

        // Distributor Sale List shows ONLY Delivered (partner-confirmed) orders
        $salesQuery = PartnerOrder::with([
            'distributor:id,name,distributor_code',
            'agent:id,shop_name,partner_code,agent_code,city,phone',
            'items.clothingItem',
        ])
            ->where('status', 'delivered')
            ->latest();

        if ($distributorId > 0) {
            $salesQuery->where('distributor_id', $distributorId);
        }

        if ($poNumber !== '') {
            $salesQuery->where('order_number', 'like', "%{$poNumber}%");
        }

        if ($fromDate !== '') {
            $salesQuery->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $salesQuery->whereDate('created_at', '<=', $toDate);
        }

        if ($search !== '') {
            $salesQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('status_remark', 'like', "%{$search}%")
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('shop_name', 'like', "%{$search}%")
                            ->orWhere('partner_code', 'like', "%{$search}%")
                            ->orWhere('agent_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('distributor', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%")
                            ->orWhere('distributor_code', 'like', "%{$search}%");
                    });
            });
        }

        // Dynamic dashboard KPIs reflecting active filters
        $filteredOrders = (clone $salesQuery)->get();
        $stats = [
            'total_sales' => $filteredOrders->count(),
            'total_revenue' => (float) $filteredOrders->sum('total_amount'),
            'total_pieces' => (int) $filteredOrders->sum('total_items'),
            'total_profit' => (float) $filteredOrders->sum(fn (PartnerOrder $o) => $o->computedProfit()),
        ];

        $orders = $salesQuery->paginate(20)->withQueryString();
        $showProfit = true;

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('orders._rows', ['orders' => $orders, 'showProfit' => true])->render(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'has_more' => $orders->hasMorePages(),
                'total' => $orders->total(),
            ]);
        }

        $distributors = User::where('role', 'distributor')->orderBy('name')->get(['id', 'name', 'distributor_code']);

        return view('orders.sales_list', compact(
            'orders',
            'distributors',
            'stats',
            'search',
            'poNumber',
            'fromDate',
            'toDate',
            'distributorId',
            'showProfit'
        ));
    }

    public function editRequests(Request $request): View|JsonResponse
    {
        $reqStatus = strtolower(trim((string) $request->query('status', 'all')));
        $search = trim((string) $request->query('search', ''));
        $distributorId = (int) $request->query('distributor_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = OrderEditRequest::with([
            'order:id,order_number,total_amount,status,agent_id',
            'order.agent:id,shop_name,partner_code',
            'order.editRequests.reviewer:id,name',
            'distributor:id,name,distributor_code',
            'reviewer:id,name',
        ])
            ->orderByRaw("CASE LOWER(status) WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'used' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->latest();

        if (in_array($reqStatus, ['pending', 'approved', 'rejected', 'used'], true)) {
            $query->where('status', $reqStatus);
        }

        if ($distributorId > 0) {
            $query->where('distributor_id', $distributorId);
        }

        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"))
                    ->orWhereHas('distributor', fn ($dq) => $dq->where('name', 'like', "%{$search}%")->orWhere('distributor_code', 'like', "%{$search}%"));
            });
        }

        $editRequests = $query->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('orders._edit_request_rows', compact('editRequests'))->render(),
                'current_page' => $editRequests->currentPage(),
                'has_more' => $editRequests->hasMorePages(),
                'total' => $editRequests->total(),
            ]);
        }

        $distributors = User::where('role', 'distributor')->orderBy('name')->get(['id', 'name', 'distributor_code']);

        $stats = [
            'pending_requests' => OrderEditRequest::where('status', 'pending')->count(),
            'approved_requests' => OrderEditRequest::where('status', 'approved')->count(),
            'rejected_requests' => OrderEditRequest::where('status', 'rejected')->count(),
        ];

        return view('orders.edit_requests', compact(
            'editRequests',
            'distributors',
            'stats',
            'reqStatus',
            'search',
            'distributorId',
            'fromDate',
            'toDate'
        ));
    }

    public function show(PartnerOrder $order): View
    {
        $order->load([
            'distributor:id,name,distributor_code,phone',
            'agent:id,shop_name,partner_code,agent_code,city,phone,address',
            'items.clothingItem',
            'editRequests.distributor:id,name,distributor_code',
            'editRequests.reviewer:id,name',
        ]);

        return view('orders.show', compact('order'));
    }

    public function edit(PartnerOrder $order): View
    {
        $order->load([
            'distributor:id,name,distributor_code,phone',
            'agent:id,shop_name,partner_code,agent_code,city,phone,address',
            'items.clothingItem',
            'editRequests.distributor:id,name,distributor_code',
            'editRequests.reviewer:id,name',
        ]);

        return view('orders.edit', compact('order'));
    }

    public function addItem(Request $request, PartnerOrder $order): JsonResponse
    {
        $validated = $request->validate([
            'clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $clothingItem = ClothingItem::findOrFail((int) $validated['clothing_item_id']);
        $addQty = (int) $validated['quantity'];
        $existing = $order->items()->where('clothing_item_id', $clothingItem->id)->first();
        $alreadyInOrder = (int) ($existing?->quantity ?? 0);
        $available = (int) ($clothingItem->factory_stock ?? 0);

        if (($alreadyInOrder + $addQty) > $available) {
            $remaining = max(0, $available - $alreadyInOrder);
            return response()->json([
                'success' => false,
                'message' => "Only {$remaining} more pcs available in stock for {$clothingItem->name} ({$clothingItem->sku}) (Total: {$available}, in order: {$alreadyInOrder}).",
            ], 422);
        }

        $result = DB::transaction(function () use ($order, $clothingItem, $existing, $addQty) {
            $isNew = ! $existing;
            if ($existing) {
                $newQty = $existing->quantity + $addQty;
                $existing->update([
                    'quantity' => $newQty,
                    'line_total' => round($newQty * (float) $existing->unit_price, 2),
                ]);
                $itemRow = $existing->fresh('clothingItem');
            } else {
                $itemRow = PartnerOrderItem::create([
                    'partner_order_id' => $order->id,
                    'clothing_item_id' => $clothingItem->id,
                    'quantity' => $addQty,
                    'unit_price' => (float) $clothingItem->wholesale_price,
                    'line_total' => round($addQty * (float) $clothingItem->wholesale_price, 2),
                ]);
                $itemRow->load('clothingItem');
            }

            $freshItems = $order->items()->get();
            $totalItems = (int) $freshItems->sum('quantity');
            $subtotal = (float) $freshItems->sum('line_total');
            $discountAmount = (float) $order->discount_amount;
            if ($order->discount_type === 'percent' && $order->discount_value > 0) {
                $discountAmount = round($subtotal * min((float) $order->discount_value, 100) / 100, 2);
            } elseif ($order->discount_type === 'amount' && $order->discount_value > 0) {
                $discountAmount = min((float) $order->discount_value, $subtotal);
            }
            $grandTotal = max(0, round($subtotal - $discountAmount + (float) $order->shipping_charge, 2));

            $order->update([
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $grandTotal,
            ]);

            return [
                'is_new' => $isNew,
                'item' => [
                    'id' => $itemRow->id,
                    'clothing_item_id' => $itemRow->clothing_item_id,
                    'name' => $itemRow->clothingItem?->name ?? 'Product',
                    'sku' => $itemRow->clothingItem?->sku ?? '',
                    'size' => $itemRow->clothingItem?->size ?? '',
                    'image_url' => $itemRow->clothingItem?->image_url ?? '',
                    'stock' => (int) ($itemRow->clothingItem?->factory_stock ?? 0),
                    'unit_price' => (float) $itemRow->unit_price,
                    'quantity' => (int) $itemRow->quantity,
                    'line_total' => (float) $itemRow->line_total,
                ],
                'totals' => [
                    'sku_count' => $freshItems->count(),
                    'total_items' => $totalItems,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'total_amount' => $grandTotal,
                ],
            ];
        });

        return response()->json([
            'success' => true,
            'message' => $result['is_new']
                ? "Added {$clothingItem->name} ({$addQty} pcs) to {$order->order_number}."
                : "Updated {$clothingItem->name} quantity (+{$addQty} pcs).",
            ...$result,
        ]);
    }

    public function update(Request $request, PartnerOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,confirmed,hold,cancel_request,cancelled,returned,invoiced,dispatch,dispatched,delivered,delayed,over_delayed'],
            'status_remark' => ['nullable', 'string', 'max:500', 'required_if:status,cancelled,cancel_request,delayed,over_delayed,hold'],
            'discount_type' => ['required', 'in:none,percent,amount'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'min:0'],
            'item_prices' => ['nullable', 'array'],
            'item_prices.*' => ['numeric', 'min:0'],
            'new_item_id' => ['nullable', 'integer', 'exists:clothing_items,id'],
            'new_item_qty' => ['nullable', 'integer', 'min:1'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
            'gallery_images' => ['nullable', 'array'],
            'gallery_images.*' => ['image', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($validated, $request, $order) {
            $itemQuantities = $validated['items'] ?? [];
            $itemPrices = $validated['item_prices'] ?? [];
            foreach ($order->items as $orderItem) {
                $qty = array_key_exists($orderItem->id, $itemQuantities)
                    ? (int) $itemQuantities[$orderItem->id]
                    : (int) $orderItem->quantity;
                $unitPrice = array_key_exists($orderItem->id, $itemPrices)
                    ? round((float) $itemPrices[$orderItem->id], 2)
                    : (float) $orderItem->unit_price;

                if ($qty <= 0) {
                    $orderItem->delete();
                } else {
                    $orderItem->update([
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => round($qty * $unitPrice, 2),
                    ]);
                }
            }

            if (! empty($validated['new_item_id']) && ! empty($validated['new_item_qty'])) {
                $clothingItem = ClothingItem::findOrFail((int) $validated['new_item_id']);
                $addQty = (int) $validated['new_item_qty'];
                $existing = $order->items()->where('clothing_item_id', $clothingItem->id)->first();
                if ($existing) {
                    $newQty = $existing->quantity + $addQty;
                    $existing->update([
                        'quantity' => $newQty,
                        'line_total' => round($newQty * (float) $existing->unit_price, 2),
                    ]);
                } else {
                    PartnerOrderItem::create([
                        'partner_order_id' => $order->id,
                        'clothing_item_id' => $clothingItem->id,
                        'quantity' => $addQty,
                        'unit_price' => (float) $clothingItem->wholesale_price,
                        'line_total' => round($addQty * (float) $clothingItem->wholesale_price, 2),
                    ]);
                }
            }

            $freshItems = $order->items()->get();
            $totalItems = (int) $freshItems->sum('quantity');
            $subtotal = (float) $freshItems->sum('line_total');

            $discountType = $validated['discount_type'];
            $discountValue = (float) ($validated['discount_value'] ?? 0);
            $discountAmount = 0.0;
            if ($discountType === 'percent' && $discountValue > 0) {
                $discountAmount = round($subtotal * min($discountValue, 100) / 100, 2);
            } elseif ($discountType === 'amount' && $discountValue > 0) {
                $discountAmount = min($discountValue, $subtotal);
            } else {
                $discountType = 'none';
                $discountValue = 0;
            }

            $shippingCharge = (float) ($validated['shipping_charge'] ?? 0);
            $grandTotal = max(0, round($subtotal - $discountAmount + $shippingCharge, 2));

            $thumbnailPath = $order->thumbnail_path;
            if ($request->boolean('remove_thumbnail') && $thumbnailPath) {
                if (Storage::disk('public')->exists($thumbnailPath)) {
                    Storage::disk('public')->delete($thumbnailPath);
                }
                $thumbnailPath = null;
            }
            if ($request->hasFile('thumbnail')) {
                if ($thumbnailPath && Storage::disk('public')->exists($thumbnailPath)) {
                    Storage::disk('public')->delete($thumbnailPath);
                }
                $thumbnailPath = $request->file('thumbnail')->store('orders/thumbnails', 'public');
            }

            $galleryPaths = is_array($order->gallery_images) ? $order->gallery_images : [];
            $toRemove = $validated['remove_gallery'] ?? [];
            if (! empty($toRemove)) {
                $galleryPaths = array_values(array_filter($galleryPaths, function ($path) use ($toRemove) {
                    if (in_array($path, $toRemove, true)) {
                        if (Storage::disk('public')->exists($path)) {
                            Storage::disk('public')->delete($path);
                        }
                        return false;
                    }
                    return true;
                }));
            }
            if ($request->hasFile('gallery_images')) {
                foreach ($request->file('gallery_images') as $file) {
                    $galleryPaths[] = $file->store('orders/gallery', 'public');
                }
            }

            $oldStatus = strtolower((string) $order->status);
            $normalizedStatus = $validated['status'] === 'dispatch' ? 'dispatched' : $validated['status'];
            $statusRemark = in_array($normalizedStatus, ['cancelled', 'returned', 'cancel_request', 'delayed', 'hold'], true)
                ? trim((string) ($validated['status_remark'] ?? ''))
                : ($validated['status_remark'] ?? null);

            app(\App\Services\StockTransferService::class)->syncPartnerOrderStock(
                $order,
                $oldStatus,
                $normalizedStatus,
                Auth::user()
            );

            $order->update([
                'status' => $normalizedStatus,
                'status_remark' => $statusRemark ?: null,
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'shipping_charge' => $shippingCharge,
                'total_amount' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
                'thumbnail_path' => $thumbnailPath,
                'gallery_images' => $galleryPaths,
            ]);

            if ($request->boolean('approve_pending_requests', true)) {
                $order->editRequests()
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'approved',
                        'admin_notes' => $validated['admin_notes'] ?? 'Order updated by admin.',
                        'reviewed_by' => Auth::id(),
                        'reviewed_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('orders.edit', $order)
            ->with('success', "Order {$order->order_number} updated successfully.");
    }

    public function reviewEditRequest(Request $request, OrderEditRequest $editRequest): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $isApprove = $validated['action'] === 'approve';
        $editRequest->update([
            'status' => $isApprove ? 'approved' : 'rejected',
            'admin_notes' => $validated['admin_notes'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'expires_at' => $isApprove ? now()->addHours(24) : null,
        ]);

        $label = $validated['action'] === 'approve' ? 'approved' : 'rejected';

        return back()->with('success', "Edit request #{$editRequest->id} {$label}.");
    }

    public function reviewCancelRequest(Request $request, PartnerOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldStatus = strtolower((string) $order->status);
        if ($oldStatus !== 'cancel_request') {
            return back()->with('error', "Order {$order->order_number} does not have a pending cancel request.");
        }

        $isApprove = $validated['action'] === 'approve';
        $note = trim((string) ($validated['admin_notes'] ?? ''));

        DB::transaction(function () use ($order, $oldStatus, $isApprove, $note) {
            $newStatus = $isApprove ? 'cancelled' : ($order->approved_at ? 'approved' : 'pending');

            app(\App\Services\StockTransferService::class)->syncPartnerOrderStock(
                $order,
                $oldStatus,
                $newStatus,
                Auth::user()
            );

            $remark = $note !== ''
                ? $note
                : ($isApprove
                    ? ($order->status_remark ?: 'Cancel request approved by Admin.')
                    : 'Cancel request rejected by Admin.');

            $order->update([
                'status' => $newStatus,
                'status_remark' => $remark,
            ]);
        });

        $label = $isApprove ? 'approved (Order Cancelled)' : 'rejected';

        return back()->with('success', "Cancel request for {$order->order_number} {$label}.");
    }

    public function downloadInvoicePdf(PartnerOrder $order)
    {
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
