<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\DistributorPurchase;
use App\Models\DistributorPurchaseItem;
use App\Models\DistributorStock;
use App\Models\PurchaseEditRequest;
use App\Models\StockMovement;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPurchaseController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('distributor_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $page = max(1, (int) $request->query('page', 1));
            $perPage = 10;
            $paginated = User::where('role', 'distributor')
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('name', 'like', "%{$qTerm}%")
                            ->orWhere('distributor_code', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('name')
                ->paginate($perPage, ['id', 'name', 'distributor_code', 'city'], 'page', $page);

            return response()->json([
                'items' => $paginated->items(),
                'current_page' => $paginated->currentPage(),
                'has_more' => $paginated->hasMorePages(),
            ]);
        }

        if ($request->boolean('partner_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $distFilter = (int) $request->query('distributor_id', 0);
            $page = max(1, (int) $request->query('page', 1));
            $perPage = 20;

            $agentModel = \App\Models\PartnerOrder::with('agent')->getModel()->agent()->getRelated();
            $paginated = $agentModel->newQuery()
                ->where('is_partner', true)
                ->when($distFilter > 0, fn ($q) => $q->where('distributor_id', $distFilter))
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('shop_name', 'like', "%{$qTerm}%")
                            ->orWhere('agent_code', 'like', "%{$qTerm}%")
                            ->orWhere('phone', 'like', "%{$qTerm}%")
                            ->orWhere('owner_name', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('shop_name')
                ->paginate($perPage, ['id', 'shop_name', 'agent_code', 'phone', 'distributor_id'], 'page', $page);

            return response()->json([
                'items' => collect($paginated->items())->map(fn ($p) => [
                    'id' => $p->id,
                    'shop_name' => $p->shop_name,
                    'agent_code' => $p->agent_code ?? '',
                    'phone' => $p->phone ?? '',
                ])->values(),
                'current_page' => $paginated->currentPage(),
                'has_more' => $paginated->hasMorePages(),
            ]);
        }

        if ($request->boolean('po_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = DistributorPurchase::with(['distributor:id,name'])
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('purchase_number', 'like', "%{$qTerm}%")
                            ->orWhere('bill_number', 'like', "%{$qTerm}%")
                            ->orWhere('lr_number', 'like', "%{$qTerm}%")
                            ->orWhere('courier_name', 'like', "%{$qTerm}%")
                            ->orWhereHas('distributor', fn ($dq) => $dq->where('name', 'like', "%{$qTerm}%"));
                    });
                })
                ->latest()
                ->limit(10)
                ->get(['id', 'purchase_number', 'bill_number', 'lr_number', 'courier_name', 'distributor_id', 'status'])
                ->map(fn (DistributorPurchase $p) => [
                    'purchase_number' => $p->purchase_number,
                    'bill_number' => $p->bill_number ?? '',
                    'lr_number' => $p->lr_number ?? '',
                    'courier_name' => $p->courier_name ?? '',
                    'distributor' => $p->distributor?->name ?? '',
                    'status' => ucfirst(strtolower((string) $p->status)),
                ]);

            return response()->json(['items' => $items]);
        }

        $search = trim((string) $request->query('search', ''));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $orderType = strtolower(trim((string) $request->query('order_type', 'ready')));
        $distributorId = (int) $request->query('distributor_id', 0);
        $partnerId = (int) $request->query('partner_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = DistributorPurchase::with([
            'distributor:id,name,distributor_code,phone,shop_address,city,district,state,pincode',
            'items.clothingItem',
            'latestEditRequest',
        ])->latest();

        if ($orderType === 'forward') {
            $query->where('order_type', 'forward');
        } elseif ($orderType === 'ready') {
            $query->where(function ($q) {
                $q->whereNull('order_type')->orWhere('order_type', '!=', 'forward');
            });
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

        if ($status !== 'all' && $status !== '') {
            if ($status === 'dispatched') {
                $query->whereIn('status', ['dispatched', 'dispatch']);
            } elseif ($status === 'delivered') {
                $query->whereIn('status', ['delivered', 'completed']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search !== '') {
            $hasDirectOrderMatch = (clone $query)->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhere('bill_number', 'like', "%{$search}%")
                    ->orWhere('lr_number', 'like', "%{$search}%")
                    ->orWhere('courier_name', 'like', "%{$search}%");
            })->exists();

            if ($hasDirectOrderMatch) {
                $query->where(function ($q) use ($search) {
                    $q->where('purchase_number', 'like', "%{$search}%")
                        ->orWhere('bill_number', 'like', "%{$search}%")
                        ->orWhere('lr_number', 'like', "%{$search}%")
                        ->orWhere('courier_name', 'like', "%{$search}%");
                });
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('status_remark', 'like', "%{$search}%")
                        ->orWhereHas('distributor', function ($dq) use ($search) {
                            $dq->where('name', 'like', "%{$search}%")
                                ->orWhere('distributor_code', 'like', "%{$search}%")
                                ->orWhere('city', 'like', "%{$search}%");
                        });
                });
            }
        }

        $purchases = $query->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('purchases._rows', ['purchases' => $purchases])->render(),
                'current_page' => $purchases->currentPage(),
                'last_page' => $purchases->lastPage(),
                'has_more' => $purchases->hasMorePages(),
                'total' => $purchases->total(),
            ]);
        }

        $distributors = User::where('role', 'distributor')->orderBy('name')->get(['id', 'name', 'distributor_code']);

        $stats = [
            'total' => DistributorPurchase::count(),
            'pending' => DistributorPurchase::where('status', 'pending')->count(),
            'approved' => DistributorPurchase::whereIn('status', ['approved', 'dispatched', 'delivered'])->count(),
            'edit_requests' => PurchaseEditRequest::where('status', 'pending')->count(),
        ];

        $partnerForwardOrders = collect();
        if ($orderType === 'forward') {
            $pfQuery = \App\Models\PartnerOrder::with([
                'distributor:id,name,distributor_code',
                'agent:id,shop_name,agent_code,phone,owner_name',
                'items',
            ])->where('order_type', 'forward')->latest();

            if ($distributorId > 0) {
                $pfQuery->where('distributor_id', $distributorId);
            }
            if ($partnerId > 0) {
                $pfQuery->where('agent_id', $partnerId);
            }
            if ($status !== 'all' && $status !== '') {
                $pfQuery->where('status', $status);
            }
            if ($fromDate !== '') {
                $pfQuery->whereDate('created_at', '>=', $fromDate);
            }
            if ($toDate !== '') {
                $pfQuery->whereDate('created_at', '<=', $toDate);
            }
            if ($search !== '') {
                $pfQuery->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('agent', fn ($aq) => $aq->where('shop_name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->orWhere('agent_code', 'like', "%{$search}%"))
                        ->orWhereHas('distributor', fn ($dq) => $dq->where('name', 'like', "%{$search}%")->orWhere('distributor_code', 'like', "%{$search}%"));
                });
            }
            $partnerForwardOrders = $pfQuery->limit(50)->get();
        }

        $selectedPartnerLabel = '';
        if ($partnerId > 0) {
            $agentRel = \App\Models\PartnerOrder::make()->agent()->getRelated();
            $pObj = $agentRel->newQuery()->find($partnerId, ['id', 'shop_name', 'agent_code']);
            if ($pObj) {
                $selectedPartnerLabel = $pObj->shop_name . ($pObj->agent_code ? ' (' . $pObj->agent_code . ')' : '');
            }
        }

        return view('purchases.index', compact(
            'purchases',
            'partnerForwardOrders',
            'distributors',
            'stats',
            'search',
            'status',
            'orderType',
            'distributorId',
            'partnerId',
            'selectedPartnerLabel',
            'fromDate',
            'toDate'
        ));
    }

    public function details(DistributorPurchase $purchase): JsonResponse
    {
        $purchase->load([
            'distributor:id,name,distributor_code,phone,email,shop_address,city,district,state,pincode',
            'items.clothingItem',
            'editRequests.reviewer:id,name',
        ]);

        $st = strtolower((string) $purchase->status);
        $stBg = match ($st) {
            'delivered', 'approved' => '#ECFDF5',
            'packing' => '#EEF2FF',
            'dispatched' => '#F0F9FF',
            'cancelled', 'delayed' => '#FEF2F2',
            'hold' => '#FFFBEB',
            default => '#FEF3C7',
        };
        $stColor = match ($st) {
            'delivered', 'approved' => '#16A34A',
            'packing' => '#4F46E5',
            'dispatched' => '#0284C7',
            'cancelled', 'delayed' => '#DC2626',
            'hold' => '#D97706',
            default => '#B45309',
        };

        $dist = $purchase->distributor;
        $distAddrParts = array_filter([
            $dist?->shop_address,
            $dist?->city,
            $dist?->district,
            $dist?->state,
            $dist?->pincode,
        ]);
        $distFullAddress = implode(', ', $distAddrParts);
        $shippingAddress = $purchase->shipping_address ?: $distFullAddress;
        $orderType = strtolower((string) ($purchase->order_type ?? 'ready'));

        return response()->json([
            'id' => $purchase->id,
            'purchase_number' => $purchase->purchase_number,
            'bill_number' => $purchase->bill_number ?? '',
            'order_type' => $orderType,
            'order_type_label' => $orderType === 'forward' ? 'Forward Order' : 'Ready Stock',
            'status' => strtoupper($st),
            'status_key' => $st,
            'status_bg' => $stBg,
            'status_color' => $stColor,
            'stock_credited' => (bool) $purchase->stock_credited,
            'date' => $purchase->created_at?->format('d M Y, h:i A') ?? '—',
            'updated_at' => $purchase->updated_at?->format('d M Y, h:i A') ?? '—',
            'distributor' => [
                'name' => $dist?->name ?? '—',
                'code' => $dist?->distributor_code ?? '—',
                'phone' => $dist?->phone ?? '—',
                'email' => $dist?->email ?? '—',
                'city_state' => implode(', ', array_filter([$dist?->city, $dist?->state])) ?: '—',
                'address' => $distFullAddress ?: '—',
            ],
            'shipping' => [
                'courier_name' => $purchase->courier_name ?? '',
                'lr_number' => $purchase->lr_number ?? '',
                'expected_delivery_date' => $purchase->expected_delivery_date?->format('d M Y') ?? '',
                'address' => $shippingAddress ?: '—',
            ],
            'status_remark' => $purchase->status_remark ?? '',
            'notes' => $purchase->notes ?? '',
            'total_items' => (int) $purchase->total_items,
            'subtotal' => (float) $purchase->subtotal_amount,
            'discount' => (float) $purchase->discount_amount,
            'shipping_charge' => (float) $purchase->shipping_charge,
            'total_amount' => (float) $purchase->total_amount,
            'edit_url' => route('purchases.edit', $purchase),
            'clone_url' => route('purchases.clone', $purchase),
            'pdf_url' => route('purchases.pdf', $purchase),
            'items' => $purchase->items->sortByDesc('id')->map(fn ($li) => [
                'id' => $li->id,
                'clothing_item_id' => $li->clothing_item_id,
                'name' => $li->clothingItem?->name ?? 'Item',
                'sku' => $li->clothingItem?->sku ?? '',
                'size' => $li->clothingItem?->size ?? '',
                'color' => $li->clothingItem?->color ?? '',
                'image_url' => $li->clothingItem?->image_url ?? '',
                'stock' => (int) ($li->clothingItem?->factory_stock ?? 0),
                'stock_type' => strtolower((string) ($li->clothingItem?->stock_type ?? 'ready')),
                'forward_delivery_days' => $li->clothingItem?->forward_delivery_days,
                'forward_status' => $li->clothingItem?->forward_status ?? '',
                'pieces_per_set' => max(1, (int) ($li->clothingItem?->pieces_per_set ?? 1)),
                'min_qty' => max(1, (int) ($li->clothingItem?->min_qty ?? 1)),
                'qty' => (int) $li->quantity,
                'quantity' => (int) $li->quantity,
                'unit_price' => (float) $li->unit_price,
                'line_total' => (float) $li->line_total,
            ])->values()->all(),
            'edit_requests' => $purchase->editRequests->sortByDesc('id')->map(fn ($er) => [
                'id' => $er->id,
                'status' => strtoupper((string) $er->status),
                'reason' => $er->reason ?? '—',
                'reviewer' => $er->reviewer?->name ?? '—',
                'date' => $er->created_at?->format('d M Y, h:i A') ?? '—',
            ])->values()->all(),
        ]);
    }

    public function edit(DistributorPurchase $purchase): View
    {
        $purchase->load([
            'distributor:id,name,distributor_code,phone,shop_address,city,district,state,pincode',
            'editRequests.reviewer:id,name',
        ]);

        return view('purchases.edit', compact('purchase'));
    }

    public function searchCatalog(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));
        $orderType = strtolower(trim((string) $request->query('order_type', '')));

        $query = ClothingItem::where('is_active', true)
            ->when($orderType === 'forward', fn ($wq) => $wq->where('stock_type', 'forward'))
            ->when($orderType === 'ready', fn ($wq) => $wq->where('stock_type', 'ready'))
            ->orderBy('name')
            ->select([
                'id', 'sku', 'name', 'size', 'size_ratios', 'size_ratio_details',
                'color', 'colors', 'color_variants', 'color_mode', 'min_colors',
                'wholesale_price', 'factory_stock', 'stock_type', 'forward_delivery_days', 'forward_status',
                'pieces_per_set', 'min_qty', 'image_path',
            ]);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('size', 'like', "%{$q}%")
                    ->orWhere('color', 'like', "%{$q}%");
            });
        }

        $paginated = $query->paginate($perPage);

        $items = collect($paginated->items())->map(fn (ClothingItem $cat) => [
            'id' => $cat->id,
            'name' => $cat->name,
            'sku' => $cat->sku ?? '',
            'size' => $cat->size ?? '',
            'size_ratios' => $cat->size_ratios ?? [],
            'size_ratio_details' => $cat->size_ratio_details ?? [],
            'color' => $cat->color ?? '',
            'colors' => $cat->colors ?? [],
            'color_variants' => $cat->color_variant_items,
            'color_mode' => $cat->color_mode ?? 'optional',
            'min_colors' => (int) ($cat->min_colors ?? 0),
            'pieces_per_set' => max(1, (int) ($cat->pieces_per_set ?? 1)),
            'min_qty' => max(1, (int) ($cat->min_qty ?? 1)),
            'stock_type' => strtolower((string) ($cat->stock_type ?? 'ready')),
            'forward_delivery_days' => $cat->forward_delivery_days,
            'forward_status' => $cat->forward_status ?? '',
            'price' => (float) $cat->wholesale_price,
            'stock' => (int) ($cat->factory_stock ?? 0),
            'image_url' => $cat->image_url ?? '',
        ])->values();

        return response()->json([
            'items' => $items,
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'has_more' => $paginated->hasMorePages(),
        ]);
    }

    public function addItem(Request $request, DistributorPurchase $purchase): JsonResponse
    {
        $validated = $request->validate([
            'clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'selected_color' => ['nullable', 'string', 'max:80'],
            'selected_size' => ['nullable', 'string', 'max:40'],
        ]);

        $clothingItem = ClothingItem::findOrFail((int) $validated['clothing_item_id']);
        $addQty = (int) $validated['quantity'];
        $selectedColor = trim((string) ($validated['selected_color'] ?? ''));
        $selectedSize = trim((string) ($validated['selected_size'] ?? ''));
        $existing = $purchase->items()->where('clothing_item_id', $clothingItem->id)->first();
        $alreadyInPo = (int) ($existing?->quantity ?? 0);
        $available = (int) ($clothingItem->factory_stock ?? 0);

        if (! $purchase->stock_credited && ($alreadyInPo + $addQty) > $available) {
            $remaining = max(0, $available - $alreadyInPo);
            return response()->json([
                'success' => false,
                'message' => "Only {$remaining} more pcs available in stock for {$clothingItem->name} ({$clothingItem->sku}) (Total: {$available}, in PO: {$alreadyInPo}).",
            ], 422);
        }

        $result = DB::transaction(function () use ($purchase, $clothingItem, $existing, $addQty, $selectedColor, $selectedSize) {
            $isNew = ! $existing;
            if ($existing) {
                $newQty = $existing->quantity + $addQty;
                $existing->update([
                    'quantity' => $newQty,
                    'line_total' => round($newQty * (float) $existing->unit_price, 2),
                ]);
                $itemRow = $existing->fresh('clothingItem');
            } else {
                $itemRow = DistributorPurchaseItem::create([
                    'distributor_purchase_id' => $purchase->id,
                    'clothing_item_id' => $clothingItem->id,
                    'quantity' => $addQty,
                    'unit_price' => (float) $clothingItem->wholesale_price,
                    'line_total' => round($addQty * (float) $clothingItem->wholesale_price, 2),
                ]);
                $itemRow->load('clothingItem');
            }

            $freshItems = $purchase->items()->get();
            $totalItems = (int) $freshItems->sum('quantity');
            $subtotal = (float) $freshItems->sum('line_total');
            $grandTotal = max(0, round($subtotal - (float) $purchase->discount_amount + (float) $purchase->shipping_charge, 2));

            $updateData = [
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'total_amount' => $grandTotal,
            ];

            if ($selectedColor !== '' || $selectedSize !== '') {
                $labelParts = [$clothingItem->name];
                $labelParts[] = $selectedColor !== '' ? ('Color: ' . $selectedColor) : 'Default';
                if ($selectedSize !== '') {
                    $labelParts[] = "{$selectedSize}: {$addQty}";
                }
                $labelParts[] = "{$addQty} pcs";
                $newLine = '• ' . implode(' | ', $labelParts);

                $rawNotes = (string) ($purchase->notes ?? '');
                if ($rawNotes !== '' && str_contains($rawNotes, '[Combo & Size Breakdown]')) {
                    $updateData['notes'] = rtrim($rawNotes) . "\n" . $newLine;
                } else {
                    $prefix = trim($rawNotes);
                    $updateData['notes'] = ($prefix !== '' ? ($prefix . "\n\n") : '') . "[Combo & Size Breakdown]\n" . $newLine;
                }
            }

            $purchase->update($updateData);

            return [
                'is_new' => $isNew,
                'selected_color' => $selectedColor,
                'selected_size' => $selectedSize,
                'item' => [
                    'id' => $itemRow->id,
                    'clothing_item_id' => $itemRow->clothing_item_id,
                    'name' => $itemRow->clothingItem?->name ?? 'Item',
                    'sku' => $itemRow->clothingItem?->sku ?? '',
                    'size' => $itemRow->clothingItem?->size ?? '',
                    'color' => $itemRow->clothingItem?->color ?? '',
                    'selected_color' => $selectedColor,
                    'selected_size' => $selectedSize,
                    'image_url' => $itemRow->clothingItem?->image_url ?? '',
                    'stock' => (int) ($itemRow->clothingItem?->factory_stock ?? 0),
                    'stock_type' => strtolower((string) ($itemRow->clothingItem?->stock_type ?? 'ready')),
                    'forward_delivery_days' => $itemRow->clothingItem?->forward_delivery_days,
                    'forward_status' => $itemRow->clothingItem?->forward_status ?? '',
                    'pieces_per_set' => max(1, (int) ($itemRow->clothingItem?->pieces_per_set ?? 1)),
                    'min_qty' => max(1, (int) ($itemRow->clothingItem?->min_qty ?? 1)),
                    'unit_price' => (float) $itemRow->unit_price,
                    'quantity' => (int) $itemRow->quantity,
                    'line_total' => (float) $itemRow->line_total,
                ],
                'totals' => [
                    'sku_count' => $freshItems->count(),
                    'total_items' => $totalItems,
                    'subtotal' => $subtotal,
                    'total_amount' => $grandTotal,
                ],
            ];
        });

        return response()->json([
            'success' => true,
            'message' => $result['is_new']
                ? "Added {$clothingItem->name} ({$addQty} pcs) to {$purchase->purchase_number}."
                : "Updated {$clothingItem->name} quantity (+{$addQty} pcs).",
            ...$result,
        ]);
    }

    public function update(Request $request, DistributorPurchase $purchase): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,packing,dispatch,dispatched,delivered,cancelled,delayed,hold'],
            'status_remark' => ['nullable', 'string', 'max:500', 'required_if:status,cancelled,delayed,hold'],
            'bill_number' => ['nullable', 'string', 'max:80'],
            'bill_photo' => ['nullable', 'image', 'max:4096'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'lr_number' => ['nullable', 'string', 'max:120'],
            'expected_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'combo_breakdown_notes' => ['nullable', 'string', 'max:8000'],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'min:0'],
            'item_prices' => ['nullable', 'array'],
            'item_prices.*' => ['numeric', 'min:0'],
            'new_item_id' => ['nullable', 'integer', 'exists:clothing_items,id'],
            'new_item_qty' => ['nullable', 'integer', 'min:1'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request, $purchase) {
            $purchase->load('items.clothingItem');
            $stockErrors = [];
            $itemQuantities = $validated['items'] ?? [];
            $pendingQtyByClothingId = [];

            foreach ($purchase->items as $pItem) {
                $qty = array_key_exists($pItem->id, $itemQuantities)
                    ? (int) $itemQuantities[$pItem->id]
                    : (int) $pItem->quantity;

                if ($qty <= 0) {
                    continue;
                }

                $pendingQtyByClothingId[$pItem->clothing_item_id] = ($pendingQtyByClothingId[$pItem->clothing_item_id] ?? 0) + $qty;

                $clothing = $pItem->clothingItem;
                if ($clothing) {
                    $available = (int) $clothing->factory_stock;
                    if (! $purchase->stock_credited && $qty > $available) {
                        $stockErrors["items.{$pItem->id}"] = "Only {$available} pcs available in stock for {$clothing->name} ({$clothing->sku}).";
                    }
                }
            }

            if (! empty($validated['new_item_id']) && ! empty($validated['new_item_qty'])) {
                $newClothing = ClothingItem::findOrFail((int) $validated['new_item_id']);
                $addQty = (int) $validated['new_item_qty'];
                $alreadyInPo = (int) ($pendingQtyByClothingId[$newClothing->id] ?? 0);
                $available = (int) $newClothing->factory_stock;
                if (! $purchase->stock_credited && ($alreadyInPo + $addQty) > $available) {
                    $remaining = max(0, $available - $alreadyInPo);
                    $stockErrors['new_item_qty'] = "Only {$remaining} more pcs available in stock for {$newClothing->name} ({$newClothing->sku}) (Total stock: {$available}, already in PO: {$alreadyInPo}).";
                }
            }

            if (! empty($stockErrors)) {
                throw ValidationException::withMessages($stockErrors);
            }

            $itemPrices = $validated['item_prices'] ?? [];
            foreach ($purchase->items as $pItem) {
                $qty = array_key_exists($pItem->id, $itemQuantities)
                    ? (int) $itemQuantities[$pItem->id]
                    : (int) $pItem->quantity;
                $unitPrice = array_key_exists($pItem->id, $itemPrices)
                    ? round((float) $itemPrices[$pItem->id], 2)
                    : (float) $pItem->unit_price;

                if ($qty <= 0) {
                    $pItem->delete();
                } else {
                    $pItem->update([
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => round($qty * $unitPrice, 2),
                    ]);
                }
            }

            if (! empty($validated['new_item_id']) && ! empty($validated['new_item_qty'])) {
                $clothingItem = ClothingItem::findOrFail((int) $validated['new_item_id']);
                $addQty = (int) $validated['new_item_qty'];
                $existing = $purchase->items()->where('clothing_item_id', $clothingItem->id)->first();
                if ($existing) {
                    $newQty = $existing->quantity + $addQty;
                    $existing->update([
                        'quantity' => $newQty,
                        'line_total' => round($newQty * (float) $existing->unit_price, 2),
                    ]);
                } else {
                    DistributorPurchaseItem::create([
                        'distributor_purchase_id' => $purchase->id,
                        'clothing_item_id' => $clothingItem->id,
                        'quantity' => $addQty,
                        'unit_price' => (float) $clothingItem->wholesale_price,
                        'line_total' => round($addQty * (float) $clothingItem->wholesale_price, 2),
                    ]);
                }
            }

            $freshItems = $purchase->items()->with('clothingItem')->get();
            $totalItems = (int) $freshItems->sum('quantity');
            $subtotal = (float) $freshItems->sum('line_total');
            $discountAmount = (float) ($validated['discount_amount'] ?? 0);
            $shippingCharge = (float) ($validated['shipping_charge'] ?? 0);
            $grandTotal = max(0, round($subtotal - $discountAmount + $shippingCharge, 2));

            $normalizedStatus = $validated['status'] === 'dispatch' ? 'dispatched' : $validated['status'];
            $statusRemark = in_array($normalizedStatus, ['cancelled', 'delayed', 'hold'], true)
                ? trim((string) ($validated['status_remark'] ?? ''))
                : ($validated['status_remark'] ?? null);

            $billPhotoPath = $purchase->bill_photo_path;
            if ($request->hasFile('bill_photo')) {
                $billPhotoPath = $request->file('bill_photo')->store('purchases/bills', 'public');
            }

            $isApprovedFlow = in_array($normalizedStatus, ['approved', 'packing', 'dispatched', 'delivered'], true);
            $stockCredited = (bool) $purchase->stock_credited;

            // Credit stock to distributor only when purchase order is Delivered
            if ($normalizedStatus === 'delivered' && ! $stockCredited) {
                $this->creditDeliveredPurchaseStock($purchase, $freshItems);
                $stockCredited = true;
            }

            $billNumber = $purchase->bill_number;
            if ($isApprovedFlow && empty($billNumber)) {
                $billNumber = DistributorPurchase::generateNextBillNumber();
            }

            $mergedNotes = $purchase->notes;
            if (array_key_exists('notes', $validated) || array_key_exists('combo_breakdown_notes', $validated)) {
                $userNote = array_key_exists('notes', $validated)
                    ? trim((string) ($validated['notes'] ?? ''))
                    : (str_contains((string) ($purchase->notes ?? ''), '[Combo & Size Breakdown]')
                        ? trim(explode('[Combo & Size Breakdown]', (string) $purchase->notes, 2)[0] ?? '')
                        : trim((string) ($purchase->notes ?? '')));

                $existingBreakdown = '';
                if (array_key_exists('combo_breakdown_notes', $validated)) {
                    $submittedBd = trim((string) ($validated['combo_breakdown_notes'] ?? ''));
                    if ($submittedBd !== '') {
                        $existingBreakdown = str_starts_with($submittedBd, '[Combo & Size Breakdown]')
                            ? $submittedBd
                            : ("[Combo & Size Breakdown]\n" . $submittedBd);
                    }
                } else {
                    $existingRaw = (string) ($purchase->notes ?? '');
                    if ($existingRaw !== '' && str_contains($existingRaw, '[Combo & Size Breakdown]')) {
                        $bdParts = explode('[Combo & Size Breakdown]', $existingRaw, 2);
                        $existingBreakdown = '[Combo & Size Breakdown]' . ($bdParts[1] ?? '');
                    }
                }

                if ($existingBreakdown !== '' && ! str_contains($userNote, '[Combo & Size Breakdown]')) {
                    $mergedNotes = $userNote !== '' ? ($userNote . "\n\n" . $existingBreakdown) : $existingBreakdown;
                } else {
                    $mergedNotes = $userNote !== '' ? $userNote : null;
                }
            }

            $purchase->update([
                'status' => $normalizedStatus,
                'status_remark' => $statusRemark ?: null,
                'bill_number' => $billNumber,
                'bill_photo_path' => $billPhotoPath,
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_charge' => $shippingCharge,
                'total_amount' => $grandTotal,
                'notes' => $mergedNotes,
                'shipping_address' => array_key_exists('shipping_address', $validated)
                    ? (trim((string) $validated['shipping_address']) ?: null)
                    : $purchase->shipping_address,
                'courier_name' => array_key_exists('courier_name', $validated)
                    ? (trim((string) $validated['courier_name']) ?: null)
                    : $purchase->courier_name,
                'lr_number' => array_key_exists('lr_number', $validated)
                    ? (trim((string) $validated['lr_number']) ?: null)
                    : $purchase->lr_number,
                'expected_delivery_date' => array_key_exists('expected_delivery_date', $validated)
                    ? ($validated['expected_delivery_date'] ?: null)
                    : $purchase->expected_delivery_date,
                'stock_credited' => $stockCredited,
                'approved_at' => $isApprovedFlow && ! $purchase->approved_at ? now() : $purchase->approved_at,
                'shipped_at' => in_array($normalizedStatus, ['dispatched', 'delivered'], true) && ! $purchase->shipped_at ? now() : $purchase->shipped_at,
                'delivered_at' => $normalizedStatus === 'delivered' && ! $purchase->delivered_at ? now() : $purchase->delivered_at,
            ]);

            $this->syncFactoryStockForStatus($purchase->fresh(['items.clothingItem']), $normalizedStatus);

            $purchase->editRequests()
                ->where('status', 'pending')
                ->update([
                    'status' => 'approved',
                    'admin_notes' => $validated['admin_notes'] ?? 'Purchase order updated by admin.',
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);
        });

        return redirect()
            ->route('purchases.edit', $purchase)
            ->with('success', "Purchase {$purchase->purchase_number} updated successfully.");
    }

    public function ship(Request $request, DistributorPurchase $purchase): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,packing,dispatched,delivered,hold,cancelled,delayed'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'lr_number' => ['nullable', 'string', 'max:120'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'expected_delivery_date' => ['nullable', 'date'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'status_remark' => ['nullable', 'string', 'max:500', 'required_if:status,cancelled,delayed,hold'],
        ]);

        DB::transaction(function () use ($validated, $purchase) {
            $normalizedStatus = $validated['status'];
            $shippingCharge = isset($validated['shipping_charge'])
                ? (float) $validated['shipping_charge']
                : (float) $purchase->shipping_charge;
            $grandTotal = max(0, round((float) $purchase->subtotal_amount - (float) $purchase->discount_amount + $shippingCharge, 2));

            $isApprovedFlow = in_array($normalizedStatus, ['approved', 'packing', 'dispatched', 'delivered'], true);
            $stockCredited = (bool) $purchase->stock_credited;

            if ($normalizedStatus === 'delivered' && ! $stockCredited) {
                $freshItems = $purchase->items()->with('clothingItem')->get();
                $this->creditDeliveredPurchaseStock($purchase, $freshItems);
                $stockCredited = true;
            }

            $billNumber = $purchase->bill_number;
            if ($isApprovedFlow && empty($billNumber)) {
                $billNumber = DistributorPurchase::generateNextBillNumber();
            }

            $purchase->update([
                'status' => $normalizedStatus,
                'bill_number' => $billNumber,
                'courier_name' => array_key_exists('courier_name', $validated)
                    ? (trim((string) ($validated['courier_name'] ?? '')) ?: $purchase->courier_name)
                    : $purchase->courier_name,
                'lr_number' => array_key_exists('lr_number', $validated)
                    ? (trim((string) ($validated['lr_number'] ?? '')) ?: $purchase->lr_number)
                    : $purchase->lr_number,
                'shipping_address' => array_key_exists('shipping_address', $validated)
                    ? (trim((string) ($validated['shipping_address'] ?? '')) ?: $purchase->shipping_address)
                    : $purchase->shipping_address,
                'expected_delivery_date' => array_key_exists('expected_delivery_date', $validated)
                    ? ($validated['expected_delivery_date'] ?: $purchase->expected_delivery_date)
                    : $purchase->expected_delivery_date,
                'shipping_charge' => $shippingCharge,
                'total_amount' => $grandTotal,
                'status_remark' => trim((string) ($validated['status_remark'] ?? '')) ?: $purchase->status_remark,
                'stock_credited' => $stockCredited,
                'approved_at' => $isApprovedFlow && ! $purchase->approved_at ? now() : $purchase->approved_at,
                'shipped_at' => in_array($normalizedStatus, ['dispatched', 'delivered'], true) && ! $purchase->shipped_at ? now() : $purchase->shipped_at,
                'delivered_at' => $normalizedStatus === 'delivered' && ! $purchase->delivered_at ? now() : $purchase->delivered_at,
            ]);

            $this->syncFactoryStockForStatus($purchase->fresh(['items.clothingItem']), $normalizedStatus);
        });

        $purchase->refresh();
        $msg = "Status updated to " . ucfirst($purchase->status) . " for {$purchase->purchase_number}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'status' => $purchase->status,
                'bill_number' => $purchase->bill_number,
                'status_remark' => $purchase->status_remark,
                'courier_name' => $purchase->courier_name,
                'lr_number' => $purchase->lr_number,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function clone(DistributorPurchase $purchase): RedirectResponse
    {
        $purchase->load('items');

        $cloned = DB::transaction(function () use ($purchase) {
            $newNumber = DistributorPurchase::generateNextPurchaseNumber();
            $subtotal = (float) $purchase->items->sum('line_total');
            $totalItems = (int) $purchase->items->sum('quantity');

            $newPurchase = DistributorPurchase::create([
                'purchase_number' => $newNumber,
                'distributor_id' => $purchase->distributor_id,
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'discount_amount' => 0,
                'shipping_charge' => 0,
                'total_amount' => $subtotal,
                'status' => 'pending',
                'notes' => trim(($purchase->notes ? $purchase->notes . ' ' : '') . "(Cloned from {$purchase->purchase_number})"),
                'shipping_address' => $purchase->shipping_address,
                'stock_credited' => false,
            ]);

            foreach ($purchase->items as $item) {
                $newPurchase->items()->create([
                    'clothing_item_id' => $item->clothing_item_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ]);
            }

            return $newPurchase;
        });

        return redirect()
            ->route('purchases.edit', $cloned)
            ->with('success', "Cloned {$purchase->purchase_number} into new draft {$cloned->purchase_number}.");
    }

    public function reviewEditRequest(Request $request, PurchaseEditRequest $editRequest): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $editRequest->update([
            'status' => $validated['action'] === 'approve' ? 'approved' : 'rejected',
            'admin_notes' => $validated['admin_notes'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Edit request #{$editRequest->id} updated.");
    }

    public function downloadPdf(DistributorPurchase $purchase)
    {
        $purchase->load([
            'distributor:id,name,distributor_code,territory_name,shop_address,city,district,state,pincode,phone,email',
            'items.clothingItem',
        ]);

        return Pdf::loadView('pdf.purchase_invoice', compact('purchase'))
            ->setPaper('a4', 'portrait')
            ->download("Purchase_{$purchase->purchase_number}.pdf");
    }

    /**
     * Deduct factory_stock on Approve (OUT) and restore it on Cancel/Hold/Pending (IN),
     * logging proper StockMovement ledger entries with double-deduct/restore guard.
     */
    private function syncFactoryStockForStatus(DistributorPurchase $purchase, string $newStatus): void
    {
        $st = strtolower(trim($newStatus));
        $isDeductState = in_array($st, ['approved', 'packing', 'dispatched', 'dispatch', 'delivered', 'completed'], true);
        $isRestoreState = in_array($st, ['cancelled', 'hold', 'pending'], true);
        $alreadyDeducted = (bool) $purchase->factory_stock_deducted;
        $performedBy = Auth::id() ?? \App\Models\User::value('id');
        $isReadyStock = strtolower((string) ($purchase->order_type ?? 'ready')) !== 'forward';

        if ($isDeductState && ! $alreadyDeducted) {
            foreach ($purchase->items as $li) {
                $ci = $li->clothingItem;
                if (! $ci) {
                    continue;
                }
                $qty = (int) $li->quantity;
                if ($qty <= 0) {
                    continue;
                }
                if ($isReadyStock && (int) $ci->factory_stock < $qty) {
                    throw ValidationException::withMessages([
                        'status' => "Insufficient factory stock for {$ci->name} ({$ci->sku}). Available: {$ci->factory_stock} pcs, Required: {$qty} pcs.",
                    ]);
                }
                $newStock = max(0, (int) $ci->factory_stock - $qty);
                $ci->update(['factory_stock' => $newStock]);

                $typeTag = $isReadyStock ? 'Ready' : 'Forward';
                StockMovement::create([
                    'clothing_item_id' => $ci->id,
                    'from_type' => 'warehouse',
                    'from_id' => $performedBy,
                    'to_type' => 'distributor',
                    'to_id' => $purchase->distributor_id,
                    'quantity' => $qty,
                    'notes' => "OUT ({$typeTag}) — Purchase {$purchase->purchase_number} (" . ucfirst($st) . ')',
                    'performed_by' => $performedBy,
                ]);
            }
            $purchase->update(['factory_stock_deducted' => true]);
        } elseif ($isRestoreState && $alreadyDeducted) {
            foreach ($purchase->items as $li) {
                $ci = $li->clothingItem;
                if (! $ci) {
                    continue;
                }
                $qty = (int) $li->quantity;
                if ($qty <= 0) {
                    continue;
                }
                $ci->increment('factory_stock', $qty);

                StockMovement::create([
                    'clothing_item_id' => $ci->id,
                    'from_type' => 'distributor',
                    'from_id' => $purchase->distributor_id,
                    'to_type' => 'distributor',
                    'to_id' => $performedBy,
                    'quantity' => $qty,
                    'notes' => "IN — Restored ({$st}) to Factory Stock | Purchase {$purchase->purchase_number}",
                    'performed_by' => $performedBy,
                ]);
            }
            $purchase->update(['factory_stock_deducted' => false]);
        }
    }

    /**
     * Credit delivered purchase quantities and combo/size breakdown into distributor stock.
     */
    private function creditDeliveredPurchaseStock(DistributorPurchase $purchase, $freshItems): void
    {
        $breakdownLines = [];
        $rawNotes = (string) ($purchase->notes ?? '');
        if ($rawNotes !== '' && str_contains($rawNotes, '[Combo & Size Breakdown]')) {
            $parts = explode('[Combo & Size Breakdown]', $rawNotes, 2);
            foreach (preg_split('/\r\n|\r|\n/', trim($parts[1] ?? '')) as $rl) {
                $rl = trim($rl);
                if ($rl !== '' && str_starts_with($rl, '•')) {
                    $breakdownLines[] = trim(ltrim(substr($rl, strlen('•'))));
                }
            }
        }

        foreach ($freshItems as $li) {
            $stock = DistributorStock::firstOrCreate(
                ['distributor_id' => $purchase->distributor_id, 'clothing_item_id' => $li->clothing_item_id],
                ['quantity' => 0]
            );
            $stock->increment('quantity', $li->quantity);

            $itemName = trim((string) ($li->clothingItem?->name ?? ''));
            $pps = max(1, (int) ($li->clothingItem?->pieces_per_set ?? 1));
            $existing = is_array($stock->stock_breakdown) ? $stock->stock_breakdown : [];

            $matched = array_values(array_filter($breakdownLines, function ($line) use ($itemName) {
                return $itemName !== '' && str_starts_with(strtolower($line), strtolower($itemName . ' |'));
            }));

            if (! empty($matched)) {
                foreach ($matched as $bd) {
                    $segs = array_values(array_filter(array_map('trim', explode('|', $bd)), fn ($s) => $s !== ''));
                    if (count($segs) < 2) {
                        continue;
                    }
                    $comboSeg = $segs[1] ?? 'Default';
                    $sizeSeg = count($segs) > 3 ? implode(', ', array_slice($segs, 2, count($segs) - 3)) : '';

                    $parsedSizes = [];
                    $ratioDetails = is_array($li->clothingItem?->size_ratio_details)
                        ? $li->clothingItem->size_ratio_details
                        : [];
                    if ($sizeSeg !== '') {
                        foreach (explode(',', $sizeSeg) as $chunk) {
                            if (preg_match('/^(.+?):\s*(\d+)\s*sets(?:\s*\((\d+)\s*pcs\))?/i', trim($chunk), $m)) {
                                $szKey = trim($m[1]);
                                $setsCount = (int) $m[2];
                                $ratioPps = $pps;
                                foreach ($ratioDetails as $rd) {
                                    if (strtolower(trim((string) ($rd['size'] ?? ''))) === strtolower($szKey)) {
                                        $ratioPps = max(1, (int) ($rd['pieces_per_set'] ?? $pps));
                                        break;
                                    }
                                }
                                $pcsCount = isset($m[3]) ? (int) $m[3] : ($setsCount * $ratioPps);
                                if ($pcsCount > 0) {
                                    $tokens = preg_split('/[\s,|\/]+/', $szKey, -1, PREG_SPLIT_NO_EMPTY) ?: [$szKey];
                                    $tokCount = max(1, count($tokens));
                                    foreach ($tokens as $tIdx => $tok) {
                                        $normTok = strtoupper(trim($tok));
                                        $share = intdiv($pcsCount, $tokCount) + ($tIdx < ($pcsCount % $tokCount) ? 1 : 0);
                                        if ($share > 0) {
                                            $parsedSizes[$normTok] = ($parsedSizes[$normTok] ?? 0) + $share;
                                        }
                                    }
                                }
                            }
                        }
                    }

                    $comboGroupName = trim((string) preg_replace('/\s*\(\d+\)\s*$/', '', $comboSeg));
                    $variants = is_array($li->clothingItem?->color_variant_items)
                        ? $li->clothingItem->color_variant_items
                        : [];
                    $comboColors = array_values(array_filter($variants, function ($v) use ($comboGroupName) {
                        return $comboGroupName !== '' && strtolower((string) ($v['group'] ?? '')) === strtolower($comboGroupName);
                    }));

                    $targets = ! empty($comboColors)
                        ? $comboColors
                        : [['name' => $comboSeg, 'code' => '', 'image_url' => null]];
                    $colorCount = max(1, count($targets));

                    foreach ($targets as $cIdx => $cInfo) {
                        $cName = (string) ($cInfo['name'] ?? $comboSeg);
                        $cCode = (string) ($cInfo['code'] ?? '');
                        $cImg = $cInfo['image_url'] ?? null;

                        $colorSizes = [];
                        foreach ($parsedSizes as $sz => $totalPcs) {
                            $normSz = strtoupper(trim((string) $sz));
                            $base = intdiv($totalPcs, $colorCount);
                            $rem = $totalPcs % $colorCount;
                            $share = $base + ($cIdx < $rem ? 1 : 0);
                            if ($share > 0) {
                                $colorSizes[$normSz] = ($colorSizes[$normSz] ?? 0) + $share;
                            }
                        }

                        $foundIdx = null;
                        foreach ($existing as $idx => $ex) {
                            if (strtolower((string) ($ex['color'] ?? $ex['combo'] ?? '')) === strtolower($cName)) {
                                $foundIdx = $idx;
                                break;
                            }
                        }
                        if ($foundIdx !== null) {
                            $prevSizes = [];
                            foreach ((is_array($existing[$foundIdx]['sizes'] ?? null) ? $existing[$foundIdx]['sizes'] : []) as $pk => $pv) {
                                $nk = strtoupper(trim((string) $pk));
                                if ($nk !== '' && (int) $pv > 0) {
                                    $prevSizes[$nk] = ($prevSizes[$nk] ?? 0) + (int) $pv;
                                }
                            }
                            foreach ($colorSizes as $sz => $pcs) {
                                $prevSizes[$sz] = (int) ($prevSizes[$sz] ?? 0) + $pcs;
                            }
                            $existing[$foundIdx]['sizes'] = $prevSizes;
                            if ($cCode !== '') $existing[$foundIdx]['code'] = $cCode;
                            if (! empty($cImg)) $existing[$foundIdx]['image_url'] = $cImg;
                        } else {
                            $existing[] = [
                                'color' => $cName,
                                'code' => $cCode,
                                'image_url' => $cImg,
                                'sizes' => $colorSizes,
                            ];
                        }
                    }
                }
                $stock->update(['stock_breakdown' => $existing]);
            } elseif ($li->quantity > 0) {
                $clothing = $li->clothingItem;
                $variants = is_array($clothing?->color_variant_items) ? $clothing->color_variant_items : [];
                if (empty($variants) && is_array($clothing?->colors)) {
                    foreach ($clothing->colors as $cName) {
                        $variants[] = ['name' => (string) $cName, 'code' => '', 'image_url' => null];
                    }
                }
                if (empty($variants)) {
                    $variants = [['name' => 'Default', 'code' => '', 'image_url' => null]];
                }

                $sizeTokens = [];
                $ratioDetails = is_array($clothing?->size_ratio_details) ? $clothing->size_ratio_details : [];
                if (! empty($ratioDetails)) {
                    foreach ($ratioDetails as $rd) {
                        $parts = preg_split('/[\s,|]+/', trim((string) ($rd['size'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($parts as $tok) {
                            if (! in_array($tok, $sizeTokens, true)) {
                                $sizeTokens[] = $tok;
                            }
                        }
                    }
                } elseif (is_array($clothing?->size_ratios) && ! empty($clothing->size_ratios)) {
                    foreach ($clothing->size_ratios as $sr) {
                        $parts = preg_split('/[\s,|]+/', trim((string) $sr), -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($parts as $tok) {
                            if (! in_array($tok, $sizeTokens, true)) {
                                $sizeTokens[] = $tok;
                            }
                        }
                    }
                } elseif (! empty($clothing?->size)) {
                    $sizeTokens = preg_split('/[\s,|]+/', trim((string) $clothing->size), -1, PREG_SPLIT_NO_EMPTY) ?: ['Free Size'];
                }
                if (empty($sizeTokens)) {
                    $sizeTokens = ['Free Size'];
                }

                $colorCount = max(1, count($variants));
                $sizeCount = max(1, count($sizeTokens));
                $totalPcs = (int) $li->quantity;

                foreach ($variants as $cIdx => $cInfo) {
                    $cName = (string) ($cInfo['name'] ?? 'Default');
                    $cCode = (string) ($cInfo['code'] ?? '');
                    $cImg = $cInfo['image_url'] ?? null;

                    $colorShare = intdiv($totalPcs, $colorCount) + ($cIdx < ($totalPcs % $colorCount) ? 1 : 0);
                    if ($colorShare <= 0) {
                        continue;
                    }

                    $colorSizes = [];
                    foreach ($sizeTokens as $sIdx => $sz) {
                        $szShare = intdiv($colorShare, $sizeCount) + ($sIdx < ($colorShare % $sizeCount) ? 1 : 0);
                        if ($szShare > 0) {
                            $colorSizes[$sz] = $szShare;
                        }
                    }

                    $foundIdx = null;
                    foreach ($existing as $idx => $ex) {
                        if (strtolower((string) ($ex['color'] ?? $ex['combo'] ?? '')) === strtolower($cName)) {
                            $foundIdx = $idx;
                            break;
                        }
                    }
                    if ($foundIdx !== null) {
                        $prevSizes = is_array($existing[$foundIdx]['sizes'] ?? null) ? $existing[$foundIdx]['sizes'] : [];
                        foreach ($colorSizes as $sz => $pcs) {
                            $prevSizes[$sz] = (int) ($prevSizes[$sz] ?? 0) + $pcs;
                        }
                        $existing[$foundIdx]['sizes'] = $prevSizes;
                        if ($cCode !== '') $existing[$foundIdx]['code'] = $cCode;
                        if (! empty($cImg)) $existing[$foundIdx]['image_url'] = $cImg;
                    } else {
                        $existing[] = [
                            'color' => $cName,
                            'code' => $cCode,
                            'image_url' => $cImg,
                            'sizes' => $colorSizes,
                        ];
                    }
                }
                if (! empty($existing)) {
                    $stock->update(['stock_breakdown' => $existing]);
                }
            }

            StockMovement::create([
                'clothing_item_id' => $li->clothing_item_id,
                'from_type' => 'warehouse',
                'from_id' => Auth::id(),
                'to_type' => 'distributor',
                'to_id' => $purchase->distributor_id,
                'quantity' => $li->quantity,
                'notes' => "Delivered Purchase {$purchase->purchase_number}",
                'performed_by' => Auth::id() ?? \App\Models\User::value('id'),
            ]);
        }
    }
}
