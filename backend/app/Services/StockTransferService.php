<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentStock;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockTransferService
{
    /**
     * Dispatch clothing inventory from Brand Warehouse to a Distributor.
     */
    public function dispatchToDistributor(
        User $distributor,
        ClothingItem $item,
        int $quantity,
        User $actor,
        ?string $notes = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($distributor, $item, $quantity, $actor, $notes) {
            $stock = DistributorStock::firstOrCreate(
                ['distributor_id' => $distributor->id, 'clothing_item_id' => $item->id],
                ['quantity' => 0]
            );
            $stock->increment('quantity', $quantity);

            return StockMovement::create([
                'clothing_item_id' => $item->id,
                'from_type' => 'warehouse',
                'from_id' => null,
                'to_type' => 'distributor',
                'to_id' => $distributor->id,
                'quantity' => $quantity,
                'performed_by' => $actor->id,
                'notes' => $notes ?? "Dispatched {$quantity} {$item->unit} to {$distributor->name}",
            ]);
        });
    }

    /**
     * Transfer clothing inventory from a Distributor to an approved Agent/Shop.
     */
    public function transferToAgent(
        User $distributor,
        Agent $agent,
        ClothingItem $item,
        int $quantity,
        User $actor,
        ?string $notes = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        if ($agent->approval_status !== 'approved') {
            throw new InvalidArgumentException('Stock can only be allocated to an approved shop/agent.');
        }

        return DB::transaction(function () use ($distributor, $agent, $item, $quantity, $actor, $notes) {
            $distStock = DistributorStock::where('distributor_id', $distributor->id)
                ->where('clothing_item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $distStock || $distStock->quantity < $quantity) {
                $available = $distStock?->quantity ?? 0;
                throw new InvalidArgumentException("Insufficient distributor stock ({$available} available, {$quantity} requested).");
            }

            $distStock->decrement('quantity', $quantity);

            $agentStock = AgentStock::firstOrCreate(
                ['agent_id' => $agent->id, 'clothing_item_id' => $item->id],
                ['quantity' => 0]
            );
            $agentStock->increment('quantity', $quantity);

            return StockMovement::create([
                'clothing_item_id' => $item->id,
                'from_type' => 'distributor',
                'from_id' => $distributor->id,
                'to_type' => 'agent',
                'to_id' => $agent->id,
                'quantity' => $quantity,
                'performed_by' => $actor->id,
                'notes' => $notes ?? "Allocated to {$agent->shop_name}",
            ]);
        });
    }

    /**
     * Record units sold out of an Agent/Shop inventory.
     */
    public function recordAgentSale(
        Agent $agent,
        ClothingItem $item,
        int $quantitySold,
        User $actor,
        ?string $notes = null
    ): StockMovement {
        if ($quantitySold <= 0) {
            throw new InvalidArgumentException('Sold quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($agent, $item, $quantitySold, $actor, $notes) {
            $agentStock = AgentStock::where('agent_id', $agent->id)
                ->where('clothing_item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $agentStock || $agentStock->quantity < $quantitySold) {
                $available = $agentStock?->quantity ?? 0;
                throw new InvalidArgumentException("Insufficient agent stock ({$available} available, {$quantitySold} sold).");
            }

            $agentStock->decrement('quantity', $quantitySold);

            return StockMovement::create([
                'clothing_item_id' => $item->id,
                'from_type' => 'agent',
                'from_id' => $agent->id,
                'to_type' => 'sold',
                'to_id' => null,
                'quantity' => $quantitySold,
                'performed_by' => $actor->id,
                'notes' => $notes ?? "Retail sale recorded at {$agent->shop_name}",
            ]);
        });
    }
}
