<?php

namespace App\Services;

use App\Models\DistributorStock;
use App\Models\StockExchange;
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
}
