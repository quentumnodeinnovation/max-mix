<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\StockExchange;
use App\Models\StockExchangeOffer;
use App\Models\StockExchangeOfferMessage;
use App\Services\StockExchangeService;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockExchangeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $relations = [
            'owner:id,name,distributor_code,territory_name,city,state,phone',
            'requester:id,name,distributor_code,territory_name,city,state,phone',
            'clothingItem',
            'offeredClothingItem',
        ];

        $available = StockExchange::with($relations)
            ->where('status', 'approved')
            ->where('owner_distributor_id', '!=', $user->id)
            ->latest()
            ->get();

        // Enrich available listings with owner's color/size stock breakdown + product metadata for filters
        $offerRelations = [
            'exchange:id,exchange_code,status,wanted_item_note',
            'clothingItem',
            'owner:id,name,distributor_code,shop_name,shop_address,pincode,city,district,state,phone',
            'buyer:id,name,distributor_code,shop_name,shop_address,pincode,city,district,state,phone',
            'messages.sender:id,name',
        ];

        $myStockOffers = StockExchangeOffer::with($offerRelations)
            ->where('owner_distributor_id', $user->id)
            ->latest()
            ->get();

        $purchaseOffers = StockExchangeOffer::with($offerRelations)
            ->where('buyer_distributor_id', $user->id)
            ->latest()
            ->get();

        $pendingOfferKeys = [];
        foreach ($purchaseOffers as $po) {
            if ($po->status === 'pending') {
                $pendingOfferKeys[$po->stock_exchange_id . ':' . ($po->clothing_item_id ?? 0)] = true;
            }
        }

        $available->each(function (StockExchange $ex) use ($pendingOfferKeys) {
            $rawItems = is_array($ex->items) && ! empty($ex->items)
                ? $ex->items
                : [[
                    'clothing_item_id' => $ex->clothing_item_id,
                    'name' => $ex->clothingItem?->name ?? 'Product',
                    'sku' => $ex->clothingItem?->sku ?? '',
                    'quantity' => $ex->quantity,
                    'exchange_price' => $ex->clothingItem?->wholesale_price ?? 0,
                    'image_url' => $ex->clothingItem?->image_url,
                ]];

            $enriched = [];
            foreach ($rawItems as $it) {
                $qty = (int) ($it['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $cid = (int) ($it['clothing_item_id'] ?? 0);
                $ci = $cid > 0 ? ClothingItem::find($cid) : $ex->clothingItem;
                $ownerStock = $cid > 0
                    ? DistributorStock::where('distributor_id', $ex->owner_distributor_id)
                        ->where('clothing_item_id', $cid)
                        ->first()
                    : null;

                $it['category'] = $ci?->category ?? '';
                $it['style'] = $ci?->style ?? '';
                $it['fabric'] = $ci?->fabric ?? '';
                $it['fit'] = $ci?->fit ?? '';
                $it['size'] = $ci?->size ?? '';
                $it['size_ratios'] = $ci?->size_ratios ?? [];
                $it['color_variant_items'] = $ci?->color_variant_items ?? [];
                $it['colors'] = $ci?->colors ?? [];
                $it['stock_breakdown'] = $ownerStock?->stock_breakdown ?? [];
                $it['has_pending_offer'] = isset($pendingOfferKeys[$ex->id . ':' . $cid]);
                $enriched[] = $it;
            }
            $ex->setAttribute('enriched_items', $enriched);
        });
        $available = $available->filter(fn (StockExchange $ex) => ! empty($ex->getAttribute('enriched_items')))->values();

        $myListings = StockExchange::with($relations)
            ->where('owner_distributor_id', $user->id)
            ->latest()
            ->get();

        $exchangePurchases = StockExchange::with($relations)
            ->where('requester_distributor_id', $user->id)
            ->latest()
            ->get();

        $exchangeSalesPending = StockExchange::with($relations)
            ->where('owner_distributor_id', $user->id)
            ->whereIn('status', ['requested', 'accepted', 'in_progress', 'hold'])
            ->latest()
            ->get();

        $exchangeSalesHistory = StockExchange::with($relations)
            ->where('owner_distributor_id', $user->id)
            ->where('status', 'delivered')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'available' => $available,
                'my_listings' => $myListings,
                'exchange_purchases' => $exchangePurchases,
                'exchange_sales_pending' => $exchangeSalesPending,
                'exchange_sales_history' => $exchangeSalesHistory,
                'my_stock_offers' => $myStockOffers,
                'purchase_offers' => $purchaseOffers,
                'sales_exchange_orders' => $myStockOffers
                    ->where('status', 'accepted')
                    ->filter(fn ($o) => in_array(strtolower((string) $o->order_status), ['approved', 'dispatched', 'delivered'], true))
                    ->values(),
                'purchase_exchange_orders' => $purchaseOffers
                    ->where('status', 'accepted')
                    ->filter(fn ($o) => in_array(strtolower((string) $o->order_status), ['approved', 'dispatched', 'delivered'], true))
                    ->values(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }

        $validated = $request->validate([
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.clothing_item_id' => ['required_with:items', 'integer', 'exists:clothing_items,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.exchange_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'clothing_item_id' => ['nullable', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'wanted_item_note' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'max:5120'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,avi,webm,mkv', 'max:25600'],
        ]);

        $itemsInput = $validated['items'] ?? [];
        if (empty($itemsInput) && ! empty($validated['clothing_item_id']) && ! empty($validated['quantity'])) {
            $itemsInput = [[
                'clothing_item_id' => (int) $validated['clothing_item_id'],
                'quantity' => (int) $validated['quantity'],
            ]];
        }

        if (empty($itemsInput)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one stock item for exchange.',
            ], 422);
        }

        $user = $request->user();
        $normalizedItems = [];
        $totalQty = 0;

        foreach ($itemsInput as $row) {
            $cid = (int) $row['clothing_item_id'];
            $qty = (int) $row['quantity'];
            $stock = DistributorStock::where('distributor_id', $user->id)
                ->where('clothing_item_id', $cid)
                ->first();
            $clothing = ClothingItem::find($cid);

            if (! $stock || $stock->quantity < $qty) {
                $name = $clothing?->name ?? "Item #{$cid}";
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock for {$name}. Available: " . ($stock?->quantity ?? 0),
                ], 422);
            }

            $totalQty += $qty;
            $exPrice = isset($row['exchange_price']) ? (float) $row['exchange_price'] : (float) ($clothing?->wholesale_price ?? 0);
            $normalizedItems[] = [
                'clothing_item_id' => $cid,
                'quantity' => $qty,
                'exchange_price' => $exPrice,
                'description' => trim((string) ($row['description'] ?? '')),
                'name' => $clothing?->name ?? 'Product',
                'sku' => $clothing?->sku ?? '',
                'image_url' => $clothing?->image_url,
            ];
        }

        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $photo->store('exchanges/photos', 'public');
            }
        }

        $videoPath = null;
        if ($request->hasFile('video')) {
            $videoPath = $request->file('video')->store('exchanges/videos', 'public');
        }

        $firstItem = $normalizedItems[0];
        $exchange = StockExchange::create([
            'exchange_code' => 'EXG-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -4)),
            'owner_distributor_id' => $user->id,
            'clothing_item_id' => $firstItem['clothing_item_id'],
            'quantity' => $totalQty,
            'items' => $normalizedItems,
            'wanted_item_note' => trim((string) ($validated['wanted_item_note'] ?? '')) ?: 'Open to any matching stock',
            'photos' => $photoPaths,
            'video_path' => $videoPath,
            'status' => 'pending',
            'review_history' => [[
                'role' => 'distributor',
                'name' => $request->user()->name,
                'action' => 'submitted',
                'status' => 'pending',
                'message' => 'Stock submitted for Admin approval (' . $totalQty . ' pcs). ' . (trim((string) ($validated['wanted_item_note'] ?? '')) ?: ''),
                'time' => now()->format('d M Y, h:i A'),
            ]],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Stock exchange submitted for Admin approval!',
            'data' => $exchange->load(['owner:id,name,distributor_code,city', 'clothingItem']),
        ], 201);
    }

    public function update(Request $request, StockExchange $exchange): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $exchange->owner_distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if (! in_array($exchange->status, ['pending', 'rejected'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending or rejected exchanges can be edited.',
            ], 422);
        }

        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.exchange_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'wanted_item_note' => ['nullable', 'string', 'max:255'],
            'resubmit_note' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'max:5120'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,avi,webm,mkv', 'max:25600'],
        ]);

        $normalizedItems = [];
        $totalQty = 0;

        foreach ($validated['items'] as $row) {
            $cid = (int) $row['clothing_item_id'];
            $qty = (int) $row['quantity'];
            $stock = DistributorStock::where('distributor_id', $exchange->owner_distributor_id)
                ->where('clothing_item_id', $cid)
                ->first();
            $clothing = ClothingItem::find($cid);

            if (! $stock || $stock->quantity < $qty) {
                $name = $clothing?->name ?? "Item #{$cid}";
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock for {$name}. Available: " . ($stock?->quantity ?? 0),
                ], 422);
            }

            $totalQty += $qty;
            $exPrice = isset($row['exchange_price']) ? (float) $row['exchange_price'] : (float) ($clothing?->wholesale_price ?? 0);
            $normalizedItems[] = [
                'clothing_item_id' => $cid,
                'quantity' => $qty,
                'exchange_price' => $exPrice,
                'description' => trim((string) ($row['description'] ?? '')),
                'name' => $clothing?->name ?? 'Product',
                'sku' => $clothing?->sku ?? '',
                'image_url' => $clothing?->image_url,
            ];
        }

        $photoPaths = is_array($exchange->photos) ? $exchange->photos : [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $photo->store('exchanges/photos', 'public');
            }
        }

        $videoPath = $exchange->video_path;
        if ($request->hasFile('video')) {
            $videoPath = $request->file('video')->store('exchanges/videos', 'public');
        }

        $wasRejected = $exchange->status === 'rejected';
        $history = is_array($exchange->review_history) ? $exchange->review_history : [];
        $resubmitNote = trim((string) ($validated['resubmit_note'] ?? ''));
        $history[] = [
            'role' => 'distributor',
            'name' => $user->name,
            'action' => $wasRejected ? 'resubmitted' : 'edited',
            'status' => 'pending',
            'message' => $resubmitNote !== ''
                ? $resubmitNote
                : ($wasRejected
                    ? "Edited & resubmitted for Admin approval ({$totalQty} pcs)."
                    : "Updated stock listing ({$totalQty} pcs)."),
            'time' => now()->format('d M Y, h:i A'),
        ];

        $firstItem = $normalizedItems[0];
        $exchange->update([
            'clothing_item_id' => $firstItem['clothing_item_id'],
            'quantity' => $totalQty,
            'items' => $normalizedItems,
            'wanted_item_note' => trim((string) ($validated['wanted_item_note'] ?? '')) ?: 'Open to any matching stock',
            'photos' => $photoPaths,
            'video_path' => $videoPath,
            'status' => 'pending',
            'admin_remark' => $wasRejected ? null : $exchange->admin_remark,
            'review_history' => $history,
        ]);

        return response()->json([
            'success' => true,
            'message' => $wasRejected
                ? "Exchange {$exchange->exchange_code} resubmitted for Admin approval!"
                : "Exchange {$exchange->exchange_code} updated!",
            'data' => $exchange->fresh(['owner:id,name,distributor_code,city', 'clothingItem']),
        ]);
    }

    public function requestExchange(Request $request, StockExchange $exchange): JsonResponse
    {
        $user = $request->user();
        if ($exchange->owner_distributor_id === $user->id) {
            return response()->json(['success' => false, 'message' => 'Cannot request your own listing.'], 422);
        }
        if ($exchange->status !== 'approved') {
            return response()->json(['success' => false, 'message' => 'This listing is not approved or no longer available.'], 422);
        }

        $validated = $request->validate([
            'offered_clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'offered_quantity' => ['required', 'integer', 'min:1'],
            'request_note' => ['nullable', 'string', 'max:255'],
        ]);

        $myStock = DistributorStock::where('distributor_id', $user->id)
            ->where('clothing_item_id', $validated['offered_clothing_item_id'])
            ->first();

        if (! $myStock || $myStock->quantity < (int) $validated['offered_quantity']) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock for the item you are offering.',
            ], 422);
        }

        $exchange->update([
            'status' => 'requested',
            'requester_distributor_id' => $user->id,
            'offered_clothing_item_id' => (int) $validated['offered_clothing_item_id'],
            'offered_quantity' => (int) $validated['offered_quantity'],
            'request_note' => trim((string) ($validated['request_note'] ?? '')) ?: null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Exchange request sent!',
            'data' => $exchange->fresh(['owner:id,name,distributor_code,city', 'requester:id,name,distributor_code,city', 'clothingItem', 'offeredClothingItem']),
        ]);
    }

    public function respond(Request $request, StockExchange $exchange): JsonResponse
    {
        $user = $request->user();
        if ($exchange->owner_distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if ($exchange->status !== 'requested') {
            return response()->json(['success' => false, 'message' => 'No pending request on this exchange.'], 422);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:accept,decline'],
        ]);

        if ($validated['action'] === 'decline') {
            $exchange->update([
                'status' => 'approved',
                'requester_distributor_id' => null,
                'offered_clothing_item_id' => null,
                'offered_quantity' => null,
                'request_note' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Exchange request declined. Listing is approved and available again.',
                'data' => $exchange->fresh(),
            ]);
        }

        $exchange->update([
            'status' => 'deal_done',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Deal finalized (Deal Done)! Waiting for Admin Final Approval.',
            'data' => $exchange->fresh(),
        ]);
    }

    public function cancel(Request $request, StockExchange $exchange): JsonResponse
    {
        $user = $request->user();
        if ($exchange->owner_distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if (! in_array($exchange->status, ['pending', 'approved', 'open'], true)) {
            return response()->json(['success' => false, 'message' => 'Only pending or approved listings can be cancelled.'], 422);
        }

        $exchange->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Exchange listing cancelled.',
        ]);
    }

    public function updateSaleStatus(Request $request, StockExchange $exchange): JsonResponse
    {
        $user = $request->user();
        $isOwner = $exchange->owner_distributor_id === $user->id;
        $isBuyer = $exchange->requester_distributor_id === $user->id;
        if (! $user->isAdmin() && ! $isOwner && ! $isBuyer) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:deal_done,final,dispatched,delivered,accepted,cancelled,hold,in_progress'],
            'remark' => ['nullable', 'string', 'max:500'],
            'payment_details' => ['nullable', 'string', 'max:500'],
            'transport_details' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];

        try {
            if ($newStatus === 'delivered') {
                app(StockExchangeService::class)->transferInventoryOnDelivery($exchange, $user);
                if (array_key_exists('remark', $validated) && trim((string) $validated['remark']) !== '') {
                    $exchange->update(['admin_remark' => trim((string) $validated['remark'])]);
                }
            } else {
                $update = ['status' => $newStatus];
                if ($newStatus === 'dispatched' && ! $exchange->dispatched_at) {
                    $update['dispatched_at'] = now();
                }
                if (array_key_exists('remark', $validated) && trim((string) $validated['remark']) !== '') {
                    $update['admin_remark'] = trim((string) $validated['remark']);
                }
                if (! empty($validated['payment_details'])) {
                    $update['payment_details'] = trim((string) $validated['payment_details']);
                }
                if (! empty($validated['transport_details'])) {
                    $update['transport_details'] = trim((string) $validated['transport_details']);
                }
                $exchange->update($update);
            }
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Exchange {$exchange->exchange_code} updated to " . strtoupper(str_replace('_', ' ', $newStatus)) . '.',
            'data' => $exchange->fresh(),
        ]);
    }

    public function submitOffer(Request $request, StockExchange $exchange): JsonResponse
    {
        $user = $request->user();
        if ($exchange->owner_distributor_id === $user->id) {
            return response()->json(['success' => false, 'message' => 'You cannot make an offer on your own stock.'], 422);
        }
        if (strtolower((string) $exchange->status) !== 'approved') {
            return response()->json(['success' => false, 'message' => 'This exchange listing is not open for offers.'], 422);
        }

        $validated = $request->validate([
            'clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'offer_price' => ['required', 'numeric', 'min:1'],
            'selected_color' => ['nullable', 'string', 'max:100'],
            'selected_size' => ['nullable', 'string', 'max:60'],
            'color_size_breakdown' => ['nullable', 'array'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $cid = (int) $validated['clothing_item_id'];
        $existingPending = StockExchangeOffer::where('stock_exchange_id', $exchange->id)
            ->where('clothing_item_id', $cid)
            ->where('buyer_distributor_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if ($existingPending) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending offer for this product. Please continue in Purchase Offers.',
            ], 422);
        }

        $listedPrice = 0.0;
        $maxQty = (int) $exchange->quantity;
        if (is_array($exchange->items)) {
            foreach ($exchange->items as $it) {
                if ((int) ($it['clothing_item_id'] ?? 0) === $cid) {
                    $listedPrice = (float) ($it['exchange_price'] ?? 0);
                    $maxQty = (int) ($it['quantity'] ?? $maxQty);
                    break;
                }
            }
        }
        if ($listedPrice <= 0) {
            $listedPrice = (float) (ClothingItem::find($cid)?->wholesale_price ?? 0);
        }
        if ((int) $validated['quantity'] > $maxQty) {
            return response()->json([
                'success' => false,
                'message' => "Only {$maxQty} pcs available for this item.",
            ], 422);
        }

        $offer = DB::transaction(function () use ($validated, $exchange, $user, $cid, $listedPrice) {
            $offer = StockExchangeOffer::create([
                'stock_exchange_id' => $exchange->id,
                'clothing_item_id' => $cid,
                'owner_distributor_id' => $exchange->owner_distributor_id,
                'buyer_distributor_id' => $user->id,
                'selected_color' => $validated['selected_color'] ?? null,
                'selected_size' => $validated['selected_size'] ?? null,
                'quantity' => (int) $validated['quantity'],
                'color_size_breakdown' => $validated['color_size_breakdown'] ?? null,
                'listed_price' => $listedPrice,
                'offer_price' => (float) $validated['offer_price'],
                'status' => 'pending',
                'last_offered_by' => 'buyer',
            ]);

            StockExchangeOfferMessage::create([
                'stock_exchange_offer_id' => $offer->id,
                'sender_id' => $user->id,
                'sender_role' => 'buyer',
                'action_type' => 'offer',
                'offer_price' => (float) $validated['offer_price'],
                'message' => trim((string) ($validated['message'] ?? '')) ?: 'Initial offer submitted.',
            ]);

            return $offer->load([
                'exchange:id,exchange_code,status,wanted_item_note',
                'clothingItem',
                'owner:id,name,distributor_code,city,phone',
                'buyer:id,name,distributor_code,city,phone',
                'messages.sender:id,name',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Offer sent! Waiting for owner response.',
            'data' => $offer,
        ], 201);
    }

    public function replyOffer(Request $request, StockExchangeOffer $offer): JsonResponse
    {
        $user = $request->user();
        $isOwner = $offer->owner_distributor_id === $user->id;
        $isBuyer = $offer->buyer_distributor_id === $user->id;
        if (! $isOwner && ! $isBuyer) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if ($offer->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'This offer is already ' . $offer->status . '.'], 422);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:accept,reject,counter'],
            'offer_price' => ['nullable', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $action = $validated['action'];
        $msg = trim((string) ($validated['message'] ?? ''));

        if ($action === 'reject' && $msg === '') {
            return response()->json(['success' => false, 'message' => 'Please enter a reason to reject.'], 422);
        }
        if ($action === 'counter' && empty($validated['offer_price'])) {
            return response()->json(['success' => false, 'message' => 'Please enter a counter offer price.'], 422);
        }

        $senderRole = $isOwner ? 'owner' : 'buyer';

        DB::transaction(function () use ($offer, $user, $senderRole, $action, $validated, $msg) {
            $price = isset($validated['offer_price']) ? (float) $validated['offer_price'] : (float) $offer->offer_price;

            if ($action === 'accept') {
                $offer->update([
                    'status' => 'accepted',
                    'order_status' => 'approved',
                    'final_price' => $price,
                ]);

                // Deduct sold qty from Seller's DistributorStock & stock_breakdown
                if ($offer->clothing_item_id) {
                    $sellerStock = DistributorStock::where('distributor_id', $offer->owner_distributor_id)
                        ->where('clothing_item_id', $offer->clothing_item_id)
                        ->lockForUpdate()
                        ->first();
                    if ($sellerStock) {
                        $newQty = max(0, (int) $sellerStock->quantity - (int) $offer->quantity);
                        $breakdown = is_array($sellerStock->stock_breakdown) ? $sellerStock->stock_breakdown : [];
                        $c = trim((string) ($offer->selected_color ?? ''));
                        $s = trim((string) ($offer->selected_size ?? ''));
                        if ($c !== '' && $s !== '' && isset($breakdown[$c][$s])) {
                            $breakdown[$c][$s] = max(0, (int) $breakdown[$c][$s] - (int) $offer->quantity);
                        }
                        $sellerStock->update([
                            'quantity' => $newQty,
                            'stock_breakdown' => $breakdown,
                        ]);
                    }
                }

                // Deduct sold qty from StockExchange listing items & total quantity
                $exchange = StockExchange::where('id', $offer->stock_exchange_id)->lockForUpdate()->first();
                if ($exchange) {
                    $rawItems = is_array($exchange->items) ? $exchange->items : [];
                    $updatedItems = [];
                    $remainingTotal = 0;
                    $deducted = false;
                    foreach ($rawItems as $it) {
                        $cid = (int) ($it['clothing_item_id'] ?? 0);
                        $itQty = (int) ($it['quantity'] ?? 0);
                        if (! $deducted && $cid === (int) $offer->clothing_item_id) {
                            $itQty = max(0, $itQty - (int) $offer->quantity);
                            $deducted = true;
                        }
                        if ($itQty > 0) {
                            $it['quantity'] = $itQty;
                            $updatedItems[] = $it;
                            $remainingTotal += $itQty;
                        }
                    }
                    if (empty($rawItems)) {
                        $remainingTotal = max(0, (int) $exchange->quantity - (int) $offer->quantity);
                    }
                    $exchange->update([
                        'items' => $updatedItems,
                        'quantity' => $remainingTotal,
                        'status' => $remainingTotal <= 0 ? 'completed' : $exchange->status,
                    ]);
                }
            } elseif ($action === 'reject') {
                $offer->update([
                    'status' => 'rejected',
                    'reject_reason' => $msg,
                ]);
            } else {
                $offer->update([
                    'offer_price' => $price,
                    'last_offered_by' => $senderRole,
                    'status' => 'pending',
                ]);
            }

            StockExchangeOfferMessage::create([
                'stock_exchange_offer_id' => $offer->id,
                'sender_id' => $user->id,
                'sender_role' => $senderRole,
                'action_type' => $action,
                'offer_price' => $action === 'reject' ? null : $price,
                'message' => $msg !== '' ? $msg : ($action === 'accept' ? 'Offer accepted.' : 'Counter offer sent.'),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => match ($action) {
                'accept' => 'Offer accepted!',
                'reject' => 'Offer rejected.',
                default => 'Counter offer sent!',
            },
            'data' => $offer->fresh([
                'exchange:id,exchange_code,status,wanted_item_note',
                'clothingItem',
                'owner:id,name,distributor_code,city,phone',
                'buyer:id,name,distributor_code,city,phone',
                'messages.sender:id,name',
            ]),
        ]);
    }

    public function updateOfferOrderAddress(Request $request, StockExchangeOffer $offer): JsonResponse
    {
        $user = $request->user();
        if ($offer->buyer_distributor_id !== $user->id && $offer->owner_distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if ($offer->status !== 'accepted') {
            return response()->json(['success' => false, 'message' => 'Offer must be accepted first.'], 422);
        }
        if ($offer->order_status === 'delivered') {
            return response()->json(['success' => false, 'message' => 'Order is already delivered.'], 422);
        }

        $validated = $request->validate([
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'lr_number' => ['nullable', 'string', 'max:120'],
        ]);

        $updates = [];
        if (array_key_exists('delivery_address', $validated) && trim((string) ($validated['delivery_address'] ?? '')) !== '') {
            $updates['delivery_address'] = trim((string) $validated['delivery_address']);
        }
        if (array_key_exists('lr_number', $validated) && trim((string) ($validated['lr_number'] ?? '')) !== '') {
            $updates['lr_number'] = trim((string) $validated['lr_number']);
        }
        if (empty($updates)) {
            return response()->json(['success' => false, 'message' => 'Please enter address or LR number.'], 422);
        }
        $offer->update($updates);

        return response()->json([
            'success' => true,
            'message' => 'Address & LR updated.',
            'data' => $offer->fresh([
                'exchange:id,exchange_code,status,wanted_item_note',
                'clothingItem',
                'owner:id,name,distributor_code,shop_name,shop_address,pincode,city,district,state,phone',
                'buyer:id,name,distributor_code,shop_name,shop_address,pincode,city,district,state,phone',
                'messages.sender:id,name',
            ]),
        ]);
    }

    public function updateOfferOrderStatus(Request $request, StockExchangeOffer $offer): JsonResponse
    {
        $user = $request->user();
        if ($offer->owner_distributor_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Only the seller can update order status.'], 403);
        }
        if ($offer->status !== 'accepted') {
            return response()->json(['success' => false, 'message' => 'Offer must be accepted first.'], 422);
        }

        $validated = $request->validate([
            'order_status' => ['required', 'in:approved,packing,dispatched,delivered'],
            'lr_number' => ['nullable', 'string', 'max:120'],
        ]);

        $nextStatus = $validated['order_status'];
        $lrNumber = trim((string) ($validated['lr_number'] ?? ''));

        if ($nextStatus === 'dispatched' && $lrNumber === '' && empty($offer->lr_number)) {
            return response()->json(['success' => false, 'message' => 'Please enter LR Number to mark as Dispatched.'], 422);
        }

        $updates = ['order_status' => $nextStatus];
        if ($lrNumber !== '') {
            $updates['lr_number'] = $lrNumber;
        }
        if ($nextStatus === 'dispatched' && ! $offer->dispatched_at) {
            $updates['dispatched_at'] = now();
        }
        if ($nextStatus === 'delivered' && ! $offer->delivered_at) {
            $updates['delivered_at'] = now();

            // Credit delivered qty to Buyer's DistributorStock
            if ($offer->clothing_item_id) {
                $buyerStock = DistributorStock::firstOrCreate(
                    [
                        'distributor_id' => $offer->buyer_distributor_id,
                        'clothing_item_id' => $offer->clothing_item_id,
                    ],
                    ['quantity' => 0, 'stock_breakdown' => []]
                );
                $breakdown = is_array($buyerStock->stock_breakdown) ? $buyerStock->stock_breakdown : [];
                $c = trim((string) ($offer->selected_color ?? 'Standard'));
                $s = trim((string) ($offer->selected_size ?? 'Free Size'));
                $breakdown[$c][$s] = (int) ($breakdown[$c][$s] ?? 0) + (int) $offer->quantity;
                $buyerStock->update([
                    'quantity' => (int) $buyerStock->quantity + (int) $offer->quantity,
                    'stock_breakdown' => $breakdown,
                ]);
            }
        }

        $offer->update($updates);

        return response()->json([
            'success' => true,
            'message' => 'Order status updated to ' . ucfirst($nextStatus) . '.',
            'data' => $offer->fresh([
                'exchange:id,exchange_code,status,wanted_item_note',
                'clothingItem',
                'owner:id,name,distributor_code,city,phone',
                'buyer:id,name,distributor_code,city,phone',
                'messages.sender:id,name',
            ]),
        ]);
    }
}
