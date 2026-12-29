<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\StockExchange;
use App\Models\StockExchangeOffer;
use App\Models\StockExchangeOfferMessage;
use App\Services\StockExchangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class AdminExchangeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $tab = strtolower(trim((string) $request->query('tab', 'all')));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $search = trim((string) $request->query('search', ''));
        $distributorId = (int) $request->query('distributor_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = StockExchange::with([
            'owner:id,name,distributor_code,city,phone',
            'requester:id,name,distributor_code,city,phone',
            'clothingItem',
            'offeredClothingItem',
            'offers.buyer:id,name,distributor_code',
            'offers.owner:id,name,distributor_code',
            'offers.clothingItem:id,name',
            'offers.messages.sender:id,name',
        ])->latest();

        $activeFilter = ($status !== 'all' && $status !== '') ? $status : $tab;
        if ($activeFilter === 'pending') {
            $query->where('status', 'pending');
        } elseif ($activeFilter === 'available' || $activeFilter === 'approved') {
            $query->whereIn('status', ['approved', 'available']);
        } elseif ($activeFilter === 'sales') {
            $query->whereIn('status', ['deal_done', 'final', 'packing', 'dispatched', 'delivered', 'requested', 'completed', 'sold']);
        } elseif ($activeFilter !== 'all' && $activeFilter !== '') {
            $query->where('status', $activeFilter);
        }

        if ($distributorId > 0) {
            $query->where(function ($sub) use ($distributorId) {
                $sub->where('owner_distributor_id', $distributorId)
                    ->orWhere('requester_distributor_id', $distributorId);
            });
        }

        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('exchange_code', 'like', "%{$search}%")
                    ->orWhere('wanted_item_note', 'like', "%{$search}%")
                    ->orWhere('admin_remark', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%")->orWhere('distributor_code', 'like', "%{$search}%"))
                    ->orWhereHas('requester', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
            });
        }

        $exchanges = $query->paginate(20)->withQueryString();

        // Enrich each exchange's items with product photo, size, and color/stock breakdown
        $itemIds = [];
        $ownerIds = [];
        foreach ($exchanges->getCollection() as $ex) {
            $ownerIds[] = (int) $ex->owner_distributor_id;
            $rawItems = is_array($ex->items) && ! empty($ex->items)
                ? $ex->items
                : [['clothing_item_id' => $ex->clothing_item_id, 'quantity' => $ex->quantity]];
            foreach ($rawItems as $ri) {
                if (! empty($ri['clothing_item_id'])) {
                    $itemIds[] = (int) $ri['clothing_item_id'];
                }
            }
        }
        $clothingMap = ! empty($itemIds)
            ? \App\Models\ClothingItem::whereIn('id', array_unique($itemIds))->get()->keyBy('id')
            : collect();
        $distStockMap = (! empty($itemIds) && ! empty($ownerIds))
            ? \App\Models\DistributorStock::whereIn('distributor_id', array_unique($ownerIds))
                ->whereIn('clothing_item_id', array_unique($itemIds))
                ->get()
                ->keyBy(fn ($s) => $s->distributor_id . ':' . $s->clothing_item_id)
            : collect();

        foreach ($exchanges->getCollection() as $ex) {
            $rawItems = is_array($ex->items) && ! empty($ex->items)
                ? $ex->items
                : [[
                    'clothing_item_id' => $ex->clothing_item_id,
                    'name' => $ex->clothingItem?->name ?? 'Item',
                    'sku' => $ex->clothingItem?->sku ?? '',
                    'quantity' => (int) $ex->quantity,
                    'exchange_price' => (float) ($ex->clothingItem?->wholesale_price ?? 0),
                ]];
            $enriched = [];
            foreach ($rawItems as $ri) {
                $cid = (int) ($ri['clothing_item_id'] ?? $ex->clothing_item_id);
                $ci = $clothingMap->get($cid) ?? $ex->clothingItem;
                $ds = $distStockMap->get(((int) $ex->owner_distributor_id) . ':' . $cid);
                $variants = is_array($ci?->color_variant_items) ? $ci->color_variant_items : [];
                $colors = [];
                if (! empty($variants)) {
                    foreach ($variants as $v) {
                        $colors[] = [
                            'name' => (string) ($v['name'] ?? ''),
                            'code' => (string) ($v['code'] ?? ''),
                            'image_url' => $v['image_url'] ?? null,
                        ];
                    }
                } elseif (is_array($ci?->colors)) {
                    foreach ($ci->colors as $cn) {
                        $cStr = is_array($cn) ? (string) ($cn['name'] ?? '') : (string) $cn;
                        if ($cStr !== '') {
                            $colors[] = ['name' => $cStr, 'code' => preg_match('/^#[0-9A-Fa-f]{3,8}$/', $cStr) ? $cStr : '', 'image_url' => null];
                        }
                    }
                }
                $ri['name'] = $ri['name'] ?? ($ci?->name ?? 'Item');
                $ri['sku'] = $ri['sku'] ?? ($ci?->sku ?? '');
                $ri['image_url'] = $ri['image_url'] ?? ($ci?->image_url ?? ($colors[0]['image_url'] ?? null));
                $ri['size'] = $ri['size'] ?? ($ci?->size ?? '');
                $ri['exchange_price'] = (float) ($ri['exchange_price'] ?? ($ci?->wholesale_price ?? 0));
                $ri['colors'] = $colors;
                $ri['owner_live_qty'] = (int) ($ds?->quantity ?? 0);
                $enriched[] = $ri;
            }
            $ex->setAttribute('enriched_items', $enriched);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('exchanges._rows', ['exchanges' => $exchanges])->render(),
                'current_page' => $exchanges->currentPage(),
                'last_page' => $exchanges->lastPage(),
                'has_more' => $exchanges->hasMorePages(),
                'total' => $exchanges->total(),
            ]);
        }

        $stats = [
            'total' => StockExchange::count(),
            'pending' => StockExchange::where('status', 'pending')->count(),
            'available' => StockExchange::whereIn('status', ['approved', 'available'])->count(),
            'deal_done' => StockExchange::whereIn('status', ['deal_done', 'requested'])->count(),
            'final' => StockExchange::where('status', 'final')->count(),
            'dispatched' => StockExchange::where('status', 'dispatched')->count(),
            'delivered' => StockExchange::whereIn('status', ['delivered', 'completed', 'sold'])->count(),
        ];

        $selectedDistributor = $distributorId > 0
            ? \App\Models\User::select(['id', 'name', 'distributor_code'])->find($distributorId)
            : null;

        return view('exchanges.index', compact(
            'exchanges',
            'stats',
            'status',
            'tab',
            'search',
            'distributorId',
            'selectedDistributor',
            'fromDate',
            'toDate'
        ));
    }

    public function review(Request $request, StockExchange $exchange): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,deal_done,final,packing,dispatched,delivered,hold,delayed,cancelled,rejected,requested,completed'],
            'admin_remark' => ['nullable', 'string', 'max:500', 'required_if:status,hold,delayed,cancelled,rejected'],
            'payment_details' => ['nullable', 'string', 'max:500'],
            'transport_details' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];
        $remarkText = trim((string) ($validated['admin_remark'] ?? ''));
        $history = is_array($exchange->review_history) ? $exchange->review_history : [];
        $history[] = [
            'role' => 'admin',
            'name' => Auth::user()?->name ?? 'Admin',
            'action' => $newStatus,
            'status' => $newStatus,
            'message' => $remarkText !== ''
                ? $remarkText
                : ('Status updated to ' . strtoupper(str_replace('_', ' ', $newStatus)) . '.'),
            'time' => now()->format('d M Y, h:i A'),
        ];

        try {
            if (in_array($newStatus, ['delivered', 'completed'], true)) {
                app(StockExchangeService::class)->transferInventoryOnDelivery($exchange, Auth::user());
                $exchange->update([
                    'admin_remark' => $remarkText !== '' ? $remarkText : $exchange->admin_remark,
                    'review_history' => $history,
                ]);
            } else {
                $update = [
                    'status' => $newStatus,
                    'admin_remark' => $remarkText !== '' ? $remarkText : $exchange->admin_remark,
                    'review_history' => $history,
                ];
                if (! empty($validated['payment_details'])) {
                    $update['payment_details'] = trim((string) $validated['payment_details']);
                }
                if (! empty($validated['transport_details'])) {
                    $update['transport_details'] = trim((string) $validated['transport_details']);
                }
                if ($newStatus === 'dispatched' && ! $exchange->dispatched_at) {
                    $update['dispatched_at'] = now();
                }
                $exchange->update($update);
            }
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['exchange' => $e->getMessage()]);
        }

        return back()->with('success', "Exchange {$exchange->exchange_code} updated to " . strtoupper(str_replace('_', ' ', $newStatus)) . '.');
    }

    public function edit(StockExchange $exchange): View
    {
        $exchange->load(['owner:id,name,distributor_code,city,phone', 'requester:id,name,distributor_code,city,phone', 'clothingItem']);

        $items = is_array($exchange->items) && ! empty($exchange->items)
            ? $exchange->items
            : [[
                'clothing_item_id' => $exchange->clothing_item_id,
                'name' => $exchange->clothingItem?->name ?? 'Item',
                'sku' => $exchange->clothingItem?->sku ?? '',
                'quantity' => (int) $exchange->quantity,
                'exchange_price' => (float) ($exchange->clothingItem?->wholesale_price ?? 0),
                'description' => '',
            ]];

        return view('exchanges.edit', compact('exchange', 'items'));
    }

    public function update(Request $request, StockExchange $exchange): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,deal_done,final,dispatched,delivered,hold,delayed,cancelled,rejected,requested,completed'],
            'admin_remark' => ['nullable', 'string', 'max:500', 'required_if:status,hold,delayed,cancelled,rejected'],
            'wanted_item_note' => ['nullable', 'string', 'max:500'],
            'item_qty' => ['required', 'array', 'min:1'],
            'item_qty.*' => ['integer', 'min:0'],
            'item_price' => ['nullable', 'array'],
            'item_price.*' => ['numeric', 'min:0'],
        ]);

        $existingItems = is_array($exchange->items) && ! empty($exchange->items)
            ? $exchange->items
            : [[
                'clothing_item_id' => $exchange->clothing_item_id,
                'name' => $exchange->clothingItem?->name ?? 'Item',
                'sku' => $exchange->clothingItem?->sku ?? '',
                'quantity' => (int) $exchange->quantity,
                'exchange_price' => (float) ($exchange->clothingItem?->wholesale_price ?? 0),
                'description' => '',
            ]];

        $updatedItems = [];
        $totalQty = 0;
        foreach ($existingItems as $idx => $row) {
            $qty = (int) ($validated['item_qty'][$idx] ?? ($row['quantity'] ?? 0));
            if ($qty <= 0) {
                continue;
            }
            $price = isset($validated['item_price'][$idx])
                ? (float) $validated['item_price'][$idx]
                : (float) ($row['exchange_price'] ?? 0);
            $row['quantity'] = $qty;
            $row['exchange_price'] = $price;
            $updatedItems[] = $row;
            $totalQty += $qty;
        }

        if (empty($updatedItems)) {
            return back()->withInput()->withErrors(['items' => 'At least one stock item with quantity > 0 is required (or reject/cancel the exchange).']);
        }

        $newStatus = $validated['status'];
        $remark = trim((string) ($validated['admin_remark'] ?? ''));
        $history = is_array($exchange->review_history) ? $exchange->review_history : [];
        $history[] = [
            'role' => 'admin',
            'name' => Auth::user()?->name ?? 'Admin',
            'action' => $newStatus,
            'status' => $newStatus,
            'message' => $remark !== ''
                ? $remark
                : ('Exchange updated by Admin to ' . strtoupper(str_replace('_', ' ', $newStatus)) . '.'),
            'time' => now()->format('d M Y, h:i A'),
        ];

        $exchange->update([
            'items' => $updatedItems,
            'clothing_item_id' => (int) ($updatedItems[0]['clothing_item_id'] ?? $exchange->clothing_item_id),
            'quantity' => $totalQty,
            'wanted_item_note' => trim((string) ($validated['wanted_item_note'] ?? '')) ?: null,
            'status' => $newStatus,
            'admin_remark' => $remark !== '' ? $remark : (in_array($newStatus, ['approved', 'pending'], true) ? null : $exchange->admin_remark),
            'review_history' => $history,
        ]);

        if (in_array($newStatus, ['delivered', 'completed'], true)) {
            try {
                app(StockExchangeService::class)->transferInventoryOnDelivery($exchange->fresh(), Auth::user());
            } catch (InvalidArgumentException $e) {
                return back()->withErrors(['exchange' => $e->getMessage()]);
            }
        }

        return redirect()->route('exchanges.index', ['tab' => 'all'])
            ->with('success', "Exchange {$exchange->exchange_code} updated successfully.");
    }

    public function offers(Request $request): View
    {
        $type = strtolower(trim((string) $request->query('type', 'pricing')));
        if (! in_array($type, ['pricing', 'deal_pending'], true)) {
            $type = 'pricing';
        }
        $search = trim((string) $request->query('search', ''));
        $stockName = trim((string) $request->query('stock_name', ''));
        $distributorId = (int) $request->query('distributor_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = StockExchangeOffer::with([
            'exchange:id,exchange_code,status,wanted_item_note',
            'clothingItem:id,name,sku,category,image_path',
            'owner:id,name,distributor_code,city,phone',
            'buyer:id,name,distributor_code,city,phone',
            'messages.sender:id,name',
        ])->latest('updated_at');

        if ($type === 'deal_pending') {
            $query->where('status', 'accepted')
                ->where(function ($q) {
                    $q->whereNull('order_status')
                        ->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
                });
        } else {
            $query->where('status', 'pending');
        }

        if ($distributorId > 0) {
            $query->where(function ($q) use ($distributorId) {
                $q->where('owner_distributor_id', $distributorId)
                    ->orWhere('buyer_distributor_id', $distributorId);
            });
        }

        if ($stockName !== '') {
            $sLike = '%' . $stockName . '%';
            $query->whereHas('clothingItem', fn ($cq) => $cq->where('name', 'like', $sLike)->orWhere('sku', 'like', $sLike));
        }

        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->whereHas('exchange', fn ($eq) => $eq->where('exchange_code', 'like', $like))
                    ->orWhereHas('clothingItem', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('sku', 'like', $like))
                    ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', $like)->orWhere('distributor_code', 'like', $like)->orWhere('city', 'like', $like))
                    ->orWhereHas('buyer', fn ($bq) => $bq->where('name', 'like', $like)->orWhere('distributor_code', 'like', $like)->orWhere('city', 'like', $like));
            });
        }

        $offers = $query->paginate(20)->withQueryString();

        $distributors = \App\Models\User::where('role', 'distributor')
            ->select(['id', 'name', 'distributor_code', 'city'])
            ->orderBy('name')
            ->get();

        $counts = [
            'pricing' => (int) StockExchangeOffer::where('status', 'pending')->count(),
            'deal_pending' => (int) StockExchangeOffer::where('status', 'accepted')
                ->where(function ($q) {
                    $q->whereNull('order_status')
                        ->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
                })->count(),
        ];

        return view('exchanges.offers', compact(
            'offers',
            'type',
            'search',
            'stockName',
            'distributorId',
            'fromDate',
            'toDate',
            'distributors',
            'counts'
        ));
    }

    public function reviewOffer(Request $request, StockExchangeOffer $offer): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_remark' => ['nullable', 'string', 'max:500'],
        ]);

        $isApprove = $validated['action'] === 'approve';
        $remark = trim((string) ($validated['admin_remark'] ?? ''));

        try {
            $svc = app(StockExchangeService::class);
            if ($isApprove) {
                $svc->deductSellerStockForOffer($offer, Auth::user());
                $offer->update([
                    'status' => 'accepted',
                    'final_price' => $offer->final_price ?: $offer->offer_price,
                    'order_status' => 'approved',
                    'reject_reason' => null,
                ]);
                if ($offer->exchange && in_array($offer->exchange->status, ['approved', 'available', 'deal_done'], true)) {
                    $offer->exchange->update([
                        'status' => 'final',
                        'requester_distributor_id' => $offer->buyer_distributor_id,
                        'admin_remark' => $remark !== '' ? $remark : 'Deal approved by Admin.',
                    ]);
                }
            } else {
                $svc->restoreSellerStockForOffer($offer, Auth::user());
                $offer->update([
                    'status' => 'rejected',
                    'order_status' => 'cancelled',
                    'reject_reason' => $remark !== '' ? $remark : 'Rejected by Admin.',
                ]);
            }
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['offer' => $e->getMessage()]);
        }

        StockExchangeOfferMessage::create([
            'stock_exchange_offer_id' => $offer->id,
            'sender_id' => Auth::id(),
            'sender_role' => 'admin',
            'action_type' => $isApprove ? 'admin_approved' : 'admin_rejected',
            'offer_price' => $offer->final_price ?: $offer->offer_price,
            'message' => $remark !== ''
                ? $remark
                : ($isApprove ? 'Deal approved by Admin.' : 'Deal rejected by Admin.'),
        ]);

        $label = $isApprove ? 'approved' : 'rejected';

        return back()->with('success', "Offer #{$offer->id} {$label}.");
    }
}
