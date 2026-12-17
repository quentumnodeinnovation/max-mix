<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\StockExchange;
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
        if ($exchange->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending exchanges can be edited.',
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

        $firstItem = $normalizedItems[0];
        $exchange->update([
            'clothing_item_id' => $firstItem['clothing_item_id'],
            'quantity' => $totalQty,
            'items' => $normalizedItems,
            'wanted_item_note' => trim((string) ($validated['wanted_item_note'] ?? '')) ?: 'Open to any matching stock',
            'photos' => $photoPaths,
            'video_path' => $videoPath,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Exchange {$exchange->exchange_code} updated!",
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
}
