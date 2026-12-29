<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentStock;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\PartnerOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockTransferService
{
    public static function isStockDeductedStatus(string $status): bool
    {
        return in_array(strtolower(trim($status)), [
            'approved',
            'confirmed',
            'invoiced',
            'dispatch',
            'dispatched',
            'delivered',
            'completed',
            'hold',
            'cancel_request',
            'delayed',
            'over_delayed',
        ], true);
    }

    public function syncPartnerOrderStock(
        PartnerOrder $order,
        string $oldStatus,
        string $newStatus,
        ?User $actor = null
    ): void {
        $wasDeducted = self::isStockDeductedStatus($oldStatus);
        $shouldDeduct = self::isStockDeductedStatus($newStatus);

        if ($wasDeducted === $shouldDeduct) {
            return;
        }

        $order->loadMissing(['items.clothingItem', 'distributor', 'agent']);
        $distributor = $order->distributor;
        $agent = $order->agent;
        if (! $distributor) {
            return;
        }

        if (! $wasDeducted && $shouldDeduct) {
            foreach ($order->items as $itemRow) {
                $clothing = $itemRow->clothingItem;
                if ($clothing && ($clothing->stock_type ?? 'ready') !== 'forward' && $agent) {
                    $this->transferToAgent(
                        $distributor,
                        $agent,
                        $clothing,
                        (int) $itemRow->quantity,
                        $actor ?? $distributor,
                        "Order {$order->order_number} approved",
                        is_array($itemRow->stock_breakdown) ? $itemRow->stock_breakdown : null
                    );
                }
            }
            return;
        }

        // Restoring stock when cancelled / returned / rejected after approval
        foreach ($order->items as $itemRow) {
            $clothing = $itemRow->clothingItem;
            if ($clothing && ($clothing->stock_type ?? 'ready') !== 'forward') {
                $stock = DistributorStock::firstOrCreate(
                    ['distributor_id' => $distributor->id, 'clothing_item_id' => $clothing->id],
                    ['quantity' => 0]
                );
                $stock->increment('quantity', (int) $itemRow->quantity);

                // Restore color & size breakdown into distributor_stocks
                $itemBd = is_array($itemRow->stock_breakdown) ? $itemRow->stock_breakdown : null;
                if (! empty($itemBd) || ! empty($stock->stock_breakdown)) {
                    $updatedBd = $this->restoreBreakdown(
                        $stock->stock_breakdown,
                        $itemBd,
                        (int) $itemRow->quantity
                    );
                    $stock->update(['stock_breakdown' => $updatedBd]);
                }

                if ($agent) {
                    $agentStock = AgentStock::where('agent_id', $agent->id)
                        ->where('clothing_item_id', $clothing->id)
                        ->first();
                    if ($agentStock) {
                        $agentStock->update([
                            'quantity' => max(0, (int) $agentStock->quantity - (int) $itemRow->quantity),
                        ]);
                    }
                }

                StockMovement::create([
                    'clothing_item_id' => $clothing->id,
                    'from_type' => 'agent',
                    'from_id' => $agent?->id,
                    'to_type' => 'distributor',
                    'to_id' => $distributor->id,
                    'quantity' => (int) $itemRow->quantity,
                    'performed_by' => ($actor ?? $distributor)->id,
                    'notes' => "Stock restored on Order {$order->order_number} ({$newStatus})",
                ]);
            }
        }
    }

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
        ?string $notes = null,
        ?array $itemBreakdown = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        if ($agent->approval_status !== 'approved') {
            throw new InvalidArgumentException('Stock can only be allocated to an approved shop/agent.');
        }

        return DB::transaction(function () use ($distributor, $agent, $item, $quantity, $actor, $notes, $itemBreakdown) {
            $distStock = DistributorStock::where('distributor_id', $distributor->id)
                ->where('clothing_item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $distStock || $distStock->quantity < $quantity) {
                $available = $distStock?->quantity ?? 0;
                throw new InvalidArgumentException("Insufficient distributor stock ({$available} available, {$quantity} requested).");
            }

            $distStock->decrement('quantity', $quantity);

            // Deduct exact color & size breakdown from distributor_stocks
            if (! empty($distStock->stock_breakdown)) {
                $updatedBd = $this->deductBreakdown($distStock->stock_breakdown, $itemBreakdown, $quantity);
                $distStock->update(['stock_breakdown' => $updatedBd]);
            }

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
     * Normalize stored breakdown (list or map) into standard list format with uppercase size keys.
     *
     * @param mixed $raw
     * @return array<int, array{color: string, code: string, image_url: ?string, sizes: array<string, int>}>
     */
    private function normalizeBreakdown(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        $out = [];
        if (array_is_list($raw)) {
            foreach ($raw as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $color = trim((string) ($entry['color'] ?? $entry['name'] ?? 'Default'));
                $code = trim((string) ($entry['code'] ?? $entry['hex'] ?? ''));
                $img = ! empty($entry['image_url']) ? (string) $entry['image_url'] : null;
                $sizes = [];
                foreach ((is_array($entry['sizes'] ?? null) ? $entry['sizes'] : []) as $sz => $q) {
                    $qty = (int) $q;
                    $nk = strtoupper(trim((string) $sz));
                    if ($nk !== '' && $qty > 0) {
                        $sizes[$nk] = ($sizes[$nk] ?? 0) + $qty;
                    }
                }
                if (! empty($sizes)) {
                    $out[] = ['color' => $color ?: 'Default', 'code' => $code, 'image_url' => $img, 'sizes' => $sizes];
                }
            }
            return $out;
        }

        foreach ($raw as $colorName => $sizesRaw) {
            if (! is_array($sizesRaw)) {
                continue;
            }
            $color = trim((string) $colorName);
            $sizes = [];
            foreach ($sizesRaw as $sz => $q) {
                $qty = (int) $q;
                $nk = strtoupper(trim((string) $sz));
                if ($nk !== '' && $qty > 0) {
                    $sizes[$nk] = ($sizes[$nk] ?? 0) + $qty;
                }
            }
            if (! empty($sizes)) {
                $out[] = [
                    'color' => $color ?: 'Default',
                    'code' => preg_match('/^#[0-9A-Fa-f]{3,8}$/', $color) ? $color : '',
                    'image_url' => null,
                    'sizes' => $sizes,
                ];
            }
        }
        return $out;
    }

    /**
     * Deduct exact requested color/size breakdown, or evenly across available entries when unspecified.
     */
    private function deductBreakdown(mixed $currentRaw, ?array $requestedRaw, int $quantity): array
    {
        $current = $this->normalizeBreakdown($currentRaw);
        if (empty($current) || $quantity <= 0) {
            return $current;
        }

        $requested = $this->normalizeBreakdown($requestedRaw);
        $remaining = $quantity;

        // 1. Apply explicit color/size deductions first
        if (! empty($requested)) {
            foreach ($requested as $req) {
                $idx = null;
                foreach ($current as $i => $cur) {
                    if (strtolower($cur['color']) === strtolower($req['color'])) {
                        $idx = $i;
                        break;
                    }
                }
                if ($idx === null) {
                    continue;
                }
                foreach ($req['sizes'] as $sz => $reqQty) {
                    if ($remaining <= 0) {
                        break 2;
                    }
                    $avail = (int) ($current[$idx]['sizes'][$sz] ?? 0);
                    $take = min($avail, $reqQty, $remaining);
                    if ($take > 0) {
                        $current[$idx]['sizes'][$sz] = $avail - $take;
                        $remaining -= $take;
                        if ($current[$idx]['sizes'][$sz] <= 0) {
                            unset($current[$idx]['sizes'][$sz]);
                        }
                    }
                }
            }
        }

        // 2. Fallback: deduct any remaining qty across available color/size buckets in order
        if ($remaining > 0) {
            foreach ($current as $i => &$cur) {
                foreach ($cur['sizes'] as $sz => $avail) {
                    if ($remaining <= 0) {
                        break 2;
                    }
                    $take = min((int) $avail, $remaining);
                    if ($take > 0) {
                        $cur['sizes'][$sz] = (int) $avail - $take;
                        $remaining -= $take;
                        if ($cur['sizes'][$sz] <= 0) {
                            unset($cur['sizes'][$sz]);
                        }
                    }
                }
            }
            unset($cur);
        }

        // Remove empty color entries
        return array_values(array_filter($current, fn ($c) => ! empty($c['sizes'])));
    }

    /**
     * Restore color/size breakdown when a partner order is cancelled/rejected after approval.
     */
    private function restoreBreakdown(mixed $currentRaw, ?array $requestedRaw, int $quantity): array
    {
        $current = $this->normalizeBreakdown($currentRaw);
        $requested = $this->normalizeBreakdown($requestedRaw);

        if (! empty($requested)) {
            foreach ($requested as $req) {
                $idx = null;
                foreach ($current as $i => $cur) {
                    if (strtolower($cur['color']) === strtolower($req['color'])) {
                        $idx = $i;
                        break;
                    }
                }
                if ($idx !== null) {
                    foreach ($req['sizes'] as $sz => $qty) {
                        $current[$idx]['sizes'][$sz] = (int) ($current[$idx]['sizes'][$sz] ?? 0) + (int) $qty;
                    }
                    if ($req['code'] !== '' && $current[$idx]['code'] === '') {
                        $current[$idx]['code'] = $req['code'];
                    }
                } else {
                    $current[] = $req;
                }
            }
            return array_values($current);
        }

        // Fallback: if no explicit breakdown was recorded on the item, distribute restored qty back into existing buckets
        if (! empty($current) && $quantity > 0) {
            $slots = [];
            foreach ($current as $i => $cur) {
                foreach ($cur['sizes'] as $sz => $_) {
                    $slots[] = [$i, $sz];
                }
            }
            $slotCount = count($slots);
            if ($slotCount > 0) {
                foreach ($slots as $sIdx => [$ci, $sz]) {
                    $add = intdiv($quantity, $slotCount) + ($sIdx < ($quantity % $slotCount) ? 1 : 0);
                    if ($add > 0) {
                        $current[$ci]['sizes'][$sz] = (int) ($current[$ci]['sizes'][$sz] ?? 0) + $add;
                    }
                }
            }
        }

        return array_values($current);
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
