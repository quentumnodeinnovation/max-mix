<?php

namespace App\Services;

use App\Models\DistributorStock;
use App\Models\StockExchange;
use App\Models\StockExchangeOffer;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockExchangeService
{
    /**
     * Transfer inventory from D1 (owner/seller) to D2 (requester/buyer)
     * ONLY when the exchange is marked as Delivered.
     */
    public function transferInventoryOnDelivery(StockExchange $exchange, ?User $actor = null): void
    {
        DB::transaction(function () use ($exchange, $actor) {
            $locked = StockExchange::where('id', $exchange->id)->lockForUpdate()->firstOrFail();

            if ($locked->completed_at !== null) {
                return;
            }

            if (! $locked->requester_distributor_id) {
                throw new InvalidArgumentException('Cannot complete delivery without a buyer distributor (D2).');
            }

            $ownerItems = is_array($locked->items) && ! empty($locked->items)
                ? $locked->items
                : [['clothing_item_id' => $locked->clothing_item_id, 'quantity' => $locked->quantity]];

            foreach ($ownerItems as $row) {
                $cid = (int) ($row['clothing_item_id'] ?? 0);
                $qty = (int) ($row['quantity'] ?? 0);
                if ($cid <= 0 || $qty <= 0) {
                    continue;
                }

                $ownerStock = DistributorStock::where('distributor_id', $locked->owner_distributor_id)
                    ->where('clothing_item_id', $cid)
                    ->lockForUpdate()
                    ->first();

                if (! $ownerStock || $ownerStock->quantity < $qty) {
                    throw new InvalidArgumentException('Seller (D1) stock is insufficient to complete delivery.');
                }

                $ownerStock->decrement('quantity', $qty);

                $buyerStock = DistributorStock::firstOrCreate(
                    ['distributor_id' => $locked->requester_distributor_id, 'clothing_item_id' => $cid],
                    ['quantity' => 0]
                );
                $buyerStock->increment('quantity', $qty);

                StockMovement::create([
                    'clothing_item_id' => $cid,
                    'from_type' => 'distributor',
                    'from_id' => $locked->owner_distributor_id,
                    'to_type' => 'distributor',
                    'to_id' => $locked->requester_distributor_id,
                    'quantity' => $qty,
                    'performed_by' => $actor?->id,
                    'notes' => "Stock Exchange Delivered ({$locked->exchange_code}): D1 -> D2",
                ]);
            }

            if ($locked->offered_clothing_item_id && (int) $locked->offered_quantity > 0) {
                $reqStock = DistributorStock::where('distributor_id', $locked->requester_distributor_id)
                    ->where('clothing_item_id', $locked->offered_clothing_item_id)
                    ->lockForUpdate()
                    ->first();

                if (! $reqStock || $reqStock->quantity < (int) $locked->offered_quantity) {
                    throw new InvalidArgumentException('Buyer (D2) offered stock is insufficient to complete delivery.');
                }

                $reqStock->decrement('quantity', (int) $locked->offered_quantity);

                $ownerReceiver = DistributorStock::firstOrCreate(
                    ['distributor_id' => $locked->owner_distributor_id, 'clothing_item_id' => $locked->offered_clothing_item_id],
                    ['quantity' => 0]
                );
                $ownerReceiver->increment('quantity', (int) $locked->offered_quantity);

                StockMovement::create([
                    'clothing_item_id' => $locked->offered_clothing_item_id,
                    'from_type' => 'distributor',
                    'from_id' => $locked->requester_distributor_id,
                    'to_type' => 'distributor',
                    'to_id' => $locked->owner_distributor_id,
                    'quantity' => (int) $locked->offered_quantity,
                    'performed_by' => $actor?->id,
                    'notes' => "Stock Exchange Barter Delivered ({$locked->exchange_code}): D2 -> D1",
                ]);
            }

            $locked->update([
                'status' => 'delivered',
                'delivered_at' => $locked->delivered_at ?? now(),
                'completed_at' => now(),
            ]);
        });
    }

    /**
     * Deduct Seller (D1) stock immediately when Admin approves an exchange deal (Deal Done).
     * Double-deduct safe via StockMovement marker.
     */
    public function deductSellerStockForOffer(StockExchangeOffer $offer, ?User $actor = null): void
    {
        if (! $offer->clothing_item_id || (int) $offer->quantity <= 0) {
            return;
        }

        $marker = "Exchange Deal Approved (Offer #{$offer->id})";
        $already = StockMovement::where('clothing_item_id', $offer->clothing_item_id)
            ->where('from_type', 'distributor')
            ->where('from_id', $offer->owner_distributor_id)
            ->where('notes', 'like', "%Offer #{$offer->id}%")
            ->exists();

        if ($already) {
            return;
        }

        DB::transaction(function () use ($offer, $actor, $marker) {
            $ownerStock = DistributorStock::where('distributor_id', $offer->owner_distributor_id)
                ->where('clothing_item_id', $offer->clothing_item_id)
                ->lockForUpdate()
                ->first();

            $qty = (int) $offer->quantity;
            if (! $ownerStock || (int) $ownerStock->quantity < $qty) {
                $avail = (int) ($ownerStock?->quantity ?? 0);
                throw new InvalidArgumentException("Seller (D1) stock insufficient ({$avail} available, {$qty} required).");
            }

            $ownerStock->decrement('quantity', $qty);

            // Deduct matching color/size from stock_breakdown if present
            $bd = $ownerStock->stock_breakdown;
            if (is_array($bd) && ! empty($bd)) {
                $targetColor = strtolower(trim((string) ($offer->selected_color ?? '')));
                $targetSize = strtoupper(trim((string) ($offer->selected_size ?? '')));
                $remaining = $qty;

                if (array_is_list($bd)) {
                    foreach ($bd as $i => &$entry) {
                        if ($remaining <= 0) break;
                        $cName = strtolower(trim((string) ($entry['color'] ?? $entry['name'] ?? '')));
                        if ($targetColor !== '' && $cName !== $targetColor) continue;
                        if (! is_array($entry['sizes'] ?? null)) continue;
                        foreach ($entry['sizes'] as $sz => $avail) {
                            if ($remaining <= 0) break;
                            if ($targetSize !== '' && strtoupper(trim((string) $sz)) !== $targetSize) continue;
                            $take = min((int) $avail, $remaining);
                            if ($take > 0) {
                                $entry['sizes'][$sz] = (int) $avail - $take;
                                $remaining -= $take;
                                if ($entry['sizes'][$sz] <= 0) unset($entry['sizes'][$sz]);
                            }
                        }
                    }
                    unset($entry);
                    $bd = array_values(array_filter($bd, fn ($e) => ! empty($e['sizes'])));
                } else {
                    foreach ($bd as $cName => &$sizes) {
                        if ($remaining <= 0) break;
                        if ($targetColor !== '' && strtolower(trim((string) $cName)) !== $targetColor) continue;
                        if (! is_array($sizes)) continue;
                        foreach ($sizes as $sz => $avail) {
                            if ($remaining <= 0) break;
                            if ($targetSize !== '' && strtoupper(trim((string) $sz)) !== $targetSize) continue;
                            $take = min((int) $avail, $remaining);
                            if ($take > 0) {
                                $sizes[$sz] = (int) $avail - $take;
                                $remaining -= $take;
                                if ($sizes[$sz] <= 0) unset($sizes[$sz]);
                            }
                        }
                        if (empty($sizes)) unset($bd[$cName]);
                    }
                    unset($sizes);
                }
                $ownerStock->update(['stock_breakdown' => $bd]);
            }

            StockMovement::create([
                'clothing_item_id' => $offer->clothing_item_id,
                'from_type' => 'distributor',
                'from_id' => $offer->owner_distributor_id,
                'to_type' => 'distributor',
                'to_id' => $offer->buyer_distributor_id,
                'quantity' => $qty,
                'performed_by' => $actor?->id ?? $offer->owner_distributor_id,
                'notes' => "{$marker} — Seller D1 stock deducted",
            ]);
        });
    }

    /**
     * Restore Seller (D1) stock if a previously approved deal is rejected/cancelled.
     */
    public function restoreSellerStockForOffer(StockExchangeOffer $offer, ?User $actor = null): void
    {
        if (! $offer->clothing_item_id || (int) $offer->quantity <= 0) {
            return;
        }

        $deducted = StockMovement::where('clothing_item_id', $offer->clothing_item_id)
            ->where('from_type', 'distributor')
            ->where('from_id', $offer->owner_distributor_id)
            ->where('notes', 'like', "%Offer #{$offer->id}%deducted%")
            ->exists();

        $alreadyRestored = StockMovement::where('clothing_item_id', $offer->clothing_item_id)
            ->where('to_type', 'distributor')
            ->where('to_id', $offer->owner_distributor_id)
            ->where('notes', 'like', "%Offer #{$offer->id}%restored%")
            ->exists();

        if (! $deducted || $alreadyRestored) {
            return;
        }

        DB::transaction(function () use ($offer, $actor) {
            $ownerStock = DistributorStock::firstOrCreate(
                ['distributor_id' => $offer->owner_distributor_id, 'clothing_item_id' => $offer->clothing_item_id],
                ['quantity' => 0]
            );
            $qty = (int) $offer->quantity;
            $ownerStock->increment('quantity', $qty);

            StockMovement::create([
                'clothing_item_id' => $offer->clothing_item_id,
                'from_type' => 'distributor',
                'from_id' => $offer->buyer_distributor_id,
                'to_type' => 'distributor',
                'to_id' => $offer->owner_distributor_id,
                'quantity' => $qty,
                'performed_by' => $actor?->id ?? $offer->owner_distributor_id,
                'notes' => "Exchange Deal Rejected (Offer #{$offer->id}) — Seller D1 stock restored",
            ]);
        });
    }
}
