<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\DistributorPurchaseItem;
use App\Models\DistributorStock;
use App\Models\PartnerOrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDistributorStockController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('distributor_autocomplete')) {
            return $this->distributorAutocomplete($request);
        }

        if ($request->boolean('ajax_stock')) {
            return $this->stockJson($request);
        }

        $selectedDistributor = null;
        if ($request->filled('distributor_id')) {
            $selectedDistributor = User::where('role', 'distributor')
                ->where('id', (int) $request->input('distributor_id'))
                ->select(['id', 'name', 'distributor_code', 'city', 'state', 'phone'])
                ->first();
        }

        $totalDistributors = User::where('role', 'distributor')->count();
        $distributorsWithStock = DistributorStock::where('quantity', '>', 0)
            ->distinct('distributor_id')
            ->count('distributor_id');

        return view('distributor_stock.index', compact(
            'selectedDistributor',
            'totalDistributors',
            'distributorsWithStock'
        ));
    }

    public function show(Request $request): View
    {
        $distributorId = (int) $request->input('distributor_id', 0);
        $clothingItemId = (int) $request->input('clothing_item_id', 0);

        $distributor = User::where('id', $distributorId)
            ->select(['id', 'name', 'distributor_code', 'city', 'state', 'phone', 'territory_name'])
            ->firstOrFail();
        $item = ClothingItem::findOrFail($clothingItemId);

        $stock = DistributorStock::where('distributor_id', $distributorId)
            ->where('clothing_item_id', $clothingItemId)
            ->first();

        $currentQty = (int) ($stock?->quantity ?? 0);
        $currentColors = $this->parseBreakdown($stock?->stock_breakdown, $item);

        // Size totals for this distributor & product
        $sizeTotals = [];
        foreach ($currentColors as $ce) {
            foreach ($ce['sizes'] as $sz => $sq) {
                $sizeTotals[$sz] = ($sizeTotals[$sz] ?? 0) + (int) $sq;
            }
        }
        uksort($sizeTotals, function ($a, $b) {
            $order = ['XS' => 1, 'S' => 2, 'M' => 3, 'L' => 4, 'XL' => 5, 'XXL' => 6, '2XL' => 6, '3XL' => 7, '4XL' => 8];
            $oa = $order[strtoupper($a)] ?? 99;
            $ob = $order[strtoupper($b)] ?? 99;
            return $oa === $ob ? strnatcasecmp($a, $b) : $oa <=> $ob;
        });

        // Partner Sale History (OUT)
        $sales = PartnerOrderItem::with([
            'order:id,order_number,status,order_type,distributor_id,agent_id,courier_name,lr_number,created_at',
            'order.agent:id,shop_name,partner_code,agent_code,city,phone',
        ])
            ->where('clothing_item_id', $clothingItemId)
            ->whereHas('order', fn ($q) => $q->where('distributor_id', $distributorId))
            ->latest('id')
            ->get()
            ->map(function (PartnerOrderItem $oi) use ($item) {
                $ord = $oi->order;
                return [
                    'order_id' => $ord?->id,
                    'order_number' => $ord?->order_number ?? '—',
                    'status' => strtolower((string) ($ord?->status ?? 'pending')),
                    'partner_name' => $ord?->agent?->shop_name ?? '—',
                    'partner_code' => $ord?->agent?->partner_code ?: ($ord?->agent?->agent_code ?: ''),
                    'partner_city' => $ord?->agent?->city ?: '',
                    'partner_phone' => $ord?->agent?->phone ?: '',
                    'quantity' => (int) $oi->quantity,
                    'line_total' => (float) $oi->line_total,
                    'colors' => $this->parseBreakdown($oi->stock_breakdown, $item),
                    'courier_lr' => trim(implode(' • ', array_filter([
                        $ord?->courier_name ?: '',
                        $ord?->lr_number ? ('LR: ' . $ord->lr_number) : '',
                    ]))),
                    'date' => $ord?->created_at?->format('d M Y, h:i A') ?? '—',
                    'view_url' => $ord ? route('orders.show', $ord) : null,
                ];
            });

        $totalSold = $sales->filter(fn ($s) => ! in_array($s['status'], ['cancelled', 'returned'], true))->sum('quantity');

        // Purchase History (IN)
        $purchases = DistributorPurchaseItem::with([
            'purchase:id,purchase_number,bill_number,status,order_type,created_at,delivered_at,distributor_id',
        ])
            ->where('clothing_item_id', $clothingItemId)
            ->whereHas('purchase', fn ($q) => $q->where('distributor_id', $distributorId))
            ->latest('id')
            ->get()
            ->map(function (DistributorPurchaseItem $pi) {
                $po = $pi->purchase;
                return [
                    'purchase_number' => $po?->purchase_number ?? '—',
                    'bill_number' => $po?->bill_number ?: '',
                    'status' => strtolower((string) ($po?->status ?? 'pending')),
                    'quantity' => (int) $pi->quantity,
                    'line_total' => (float) $pi->line_total,
                    'date' => $po?->delivered_at?->format('d M Y, h:i A') ?? ($po?->created_at?->format('d M Y, h:i A') ?? '—'),
                    'edit_url' => $po ? route('purchases.edit', $po) : null,
                ];
            });

        $totalPurchased = $purchases->filter(fn ($p) => in_array($p['status'], ['delivered', 'completed'], true))->sum('quantity');

        return view('distributor_stock.show', compact(
            'distributor',
            'item',
            'stock',
            'currentQty',
            'currentColors',
            'sizeTotals',
            'sales',
            'totalSold',
            'purchases',
            'totalPurchased'
        ));
    }

    public function history(Request $request): JsonResponse
    {
        $distributorId = (int) $request->input('distributor_id', 0);
        $clothingItemId = (int) $request->input('clothing_item_id', 0);

        if ($distributorId <= 0 || $clothingItemId <= 0) {
            return response()->json(['error' => 'Invalid distributor or product.'], 422);
        }

        $distributor = User::where('id', $distributorId)
            ->select(['id', 'name', 'distributor_code', 'city', 'state'])
            ->first();
        $item = ClothingItem::find($clothingItemId);

        if (! $distributor || ! $item) {
            return response()->json(['error' => 'Distributor or product not found.'], 404);
        }

        $stock = DistributorStock::where('distributor_id', $distributorId)
            ->where('clothing_item_id', $clothingItemId)
            ->first();

        $currentQty = (int) ($stock?->quantity ?? 0);
        $currentColors = $this->parseBreakdown($stock?->stock_breakdown, $item);

        // 1. Purchase History (Factory -> Distributor IN)
        $purchaseItems = DistributorPurchaseItem::with([
            'purchase:id,purchase_number,bill_number,status,order_type,created_at,delivered_at,distributor_id',
        ])
            ->where('clothing_item_id', $clothingItemId)
            ->whereHas('purchase', function ($q) use ($distributorId) {
                $q->where('distributor_id', $distributorId);
            })
            ->latest('id')
            ->get();

        $totalPurchased = 0;
        $purchases = $purchaseItems->map(function (DistributorPurchaseItem $pi) use (&$totalPurchased) {
            $po = $pi->purchase;
            $st = strtolower((string) ($po?->status ?? 'pending'));
            if (in_array($st, ['delivered', 'completed'], true)) {
                $totalPurchased += (int) $pi->quantity;
            }
            return [
                'purchase_id' => $po?->id,
                'purchase_number' => $po?->purchase_number ?? '—',
                'bill_number' => $po?->bill_number ?: '',
                'order_type' => strtolower((string) ($po?->order_type ?? 'ready')),
                'status' => $st,
                'quantity' => (int) $pi->quantity,
                'unit_price' => (float) $pi->unit_price,
                'line_total' => (float) $pi->line_total,
                'date' => $po?->created_at?->format('d M Y, h:i A') ?? '—',
                'delivered_at' => $po?->delivered_at?->format('d M Y, h:i A') ?? '',
                'edit_url' => $po ? route('purchases.edit', $po) : null,
            ];
        })->values();

        // 2. Partner Sale History (Distributor -> Partner OUT)
        $partnerOrderItems = PartnerOrderItem::with([
            'order:id,order_number,status,order_type,distributor_id,agent_id,courier_name,lr_number,created_at,approved_at',
            'order.agent:id,shop_name,partner_code,agent_code,city,phone',
        ])
            ->where('clothing_item_id', $clothingItemId)
            ->whereHas('order', function ($q) use ($distributorId) {
                $q->where('distributor_id', $distributorId);
            })
            ->latest('id')
            ->get();

        $totalSold = 0;
        $sales = $partnerOrderItems->map(function (PartnerOrderItem $oi) use (&$totalSold, $item) {
            $ord = $oi->order;
            $st = strtolower((string) ($ord?->status ?? 'pending'));
            if (! in_array($st, ['cancelled', 'returned'], true)) {
                $totalSold += (int) $oi->quantity;
            }
            $agent = $ord?->agent;
            return [
                'order_id' => $ord?->id,
                'order_number' => $ord?->order_number ?? '—',
                'status' => $st,
                'partner_name' => $agent?->shop_name ?? '—',
                'partner_code' => $agent?->partner_code ?: ($agent?->agent_code ?: ''),
                'partner_city' => $agent?->city ?: '',
                'partner_phone' => $agent?->phone ?: '',
                'quantity' => (int) $oi->quantity,
                'unit_price' => (float) $oi->unit_price,
                'line_total' => (float) $oi->line_total,
                'colors' => $this->parseBreakdown($oi->stock_breakdown, $item),
                'courier_lr' => trim(implode(' • ', array_filter([
                    $ord?->courier_name ?: '',
                    $ord?->lr_number ? ('LR: ' . $ord->lr_number) : '',
                ]))),
                'date' => $ord?->created_at?->format('d M Y, h:i A') ?? '—',
                'view_url' => $ord ? route('orders.show', $ord) : null,
            ];
        })->values();

        // 3. Stock Movements log for this distributor + product
        $movements = StockMovement::with('performer:id,name')
            ->where('clothing_item_id', $clothingItemId)
            ->where(function ($q) use ($distributorId) {
                $q->where(function ($s) use ($distributorId) {
                    $s->where('to_type', 'distributor')->where('to_id', $distributorId);
                })->orWhere(function ($s) use ($distributorId) {
                    $s->where('from_type', 'distributor')->where('from_id', $distributorId);
                });
            })
            ->latest('id')
            ->take(30)
            ->get()
            ->map(function (StockMovement $m) use ($distributorId) {
                $isIn = $m->to_type === 'distributor' && (int) $m->to_id === $distributorId;
                return [
                    'id' => $m->id,
                    'direction' => $isIn ? 'IN' : 'OUT',
                    'quantity' => (int) $m->quantity,
                    'notes' => $m->notes ?: '—',
                    'by' => $m->performer?->name ?? 'System',
                    'date' => $m->created_at?->format('d M Y, h:i A') ?? '—',
                ];
            })->values();

        return response()->json([
            'distributor' => [
                'id' => $distributor->id,
                'name' => $distributor->name,
                'code' => $distributor->distributor_code ?: '—',
                'city' => $distributor->city ?: '',
                'state' => $distributor->state ?: '',
            ],
            'product' => [
                'id' => $item->id,
                'name' => $item->name,
                'sku' => $item->sku ?: '—',
                'category' => $item->category ?: '',
                'stock_type' => strtolower((string) ($item->stock_type ?? 'ready')),
                'image_url' => $item->image_url,
            ],
            'summary' => [
                'current_qty' => $currentQty,
                'total_purchased' => $totalPurchased,
                'total_sold' => $totalSold,
                'partner_orders_count' => $sales->count(),
                'purchase_orders_count' => $purchases->count(),
            ],
            'current_colors' => $currentColors,
            'sales' => $sales,
            'purchases' => $purchases,
            'movements' => $movements,
        ]);
    }

    private function distributorAutocomplete(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $offset = max(0, (int) $request->input('offset', 0));
        $limit = max(1, min(50, (int) $request->input('limit', $offset === 0 ? 10 : 20)));

        $query = User::where('role', 'distributor')
            ->select(['id', 'name', 'distributor_code', 'city', 'state', 'phone'])
            ->withCount(['distributorStocks as stock_skus' => function ($q) {
                $q->where('quantity', '>', 0);
            }])
            ->withSum(['distributorStocks as stock_pcs' => function ($q) {
                $q->where('quantity', '>', 0);
            }], 'quantity');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('distributor_code', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('state', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $total = (clone $query)->count();

        $distributors = $query
            ->orderBy('name')
            ->skip($offset)
            ->take($limit)
            ->get();

        $items = $distributors->map(function (User $u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'code' => $u->distributor_code ?: '—',
                'city' => $u->city ?: '',
                'state' => $u->state ?: '',
                'phone' => $u->phone ?: '',
                'stock_skus' => (int) ($u->stock_skus ?? 0),
                'stock_pcs' => (int) ($u->stock_pcs ?? 0),
            ];
        })->values();

        $nextOffset = $offset + $items->count();

        return response()->json([
            'items' => $items,
            'total' => $total,
            'offset' => $offset,
            'next_offset' => $nextOffset,
            'has_more' => $nextOffset < $total,
        ]);
    }

    private function stockJson(Request $request): JsonResponse
    {
        $distributorId = (int) $request->input('distributor_id', 0);
        if ($distributorId <= 0) {
            return response()->json(['error' => 'Please select a distributor.'], 422);
        }

        $distributor = User::where('role', 'distributor')
            ->where('id', $distributorId)
            ->select(['id', 'name', 'distributor_code', 'city', 'state', 'phone', 'territory_name'])
            ->first();

        if (! $distributor) {
            return response()->json(['error' => 'Distributor not found.'], 404);
        }

        $search = trim((string) $request->input('search', ''));
        $stockType = strtolower(trim((string) $request->input('stock_type', 'all')));
        $offset = max(0, (int) $request->input('offset', 0));
        $limit = max(1, min(50, (int) $request->input('limit', 20)));

        $baseQuery = DistributorStock::with([
            'clothingItem:id,name,sku,category,size,color,colors,color_variants,stock_type,pieces_per_set,image_path',
        ])
            ->where('distributor_id', $distributorId)
            ->where('quantity', '>', 0);

        $summary = null;
        if ($offset === 0) {
            $allStocks = (clone $baseQuery)->get();
            $totalPcs = 0;
            $readyPcs = 0;
            $forwardPcs = 0;
            $sizeTotals = [];

            foreach ($allStocks as $s) {
                $qty = (int) $s->quantity;
                $totalPcs += $qty;
                $st = strtolower((string) ($s->clothingItem?->stock_type ?? 'ready'));
                if ($st === 'forward') {
                    $forwardPcs += $qty;
                } else {
                    $readyPcs += $qty;
                }

                $parsed = $this->parseBreakdown($s->stock_breakdown, $s->clothingItem);
                foreach ($parsed as $cEntry) {
                    foreach ($cEntry['sizes'] as $sz => $szQty) {
                        $label = strtoupper(trim((string) $sz));
                        if ($label === '' || $szQty <= 0) {
                            continue;
                        }
                        $sizeTotals[$label] = ($sizeTotals[$label] ?? 0) + (int) $szQty;
                    }
                }
            }

            uksort($sizeTotals, function ($a, $b) {
                $order = ['XS' => 1, 'S' => 2, 'M' => 3, 'L' => 4, 'XL' => 5, 'XXL' => 6, '2XL' => 6, '3XL' => 7, '4XL' => 8];
                $oa = $order[strtoupper($a)] ?? 99;
                $ob = $order[strtoupper($b)] ?? 99;
                return $oa === $ob ? strnatcasecmp($a, $b) : $oa <=> $ob;
            });

            $summary = [
                'total_skus' => $allStocks->count(),
                'total_pcs' => $totalPcs,
                'ready_pcs' => $readyPcs,
                'forward_pcs' => $forwardPcs,
                'size_totals' => collect($sizeTotals)->map(fn ($qty, $size) => [
                    'size' => (string) $size,
                    'qty' => (int) $qty,
                ])->values()->all(),
            ];
        }

        $query = clone $baseQuery;
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->whereHas('clothingItem', function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('category', 'like', $like);
            });
        }

        if (in_array($stockType, ['ready', 'forward'], true)) {
            $query->whereHas('clothingItem', function ($q) use ($stockType) {
                if ($stockType === 'forward') {
                    $q->where('stock_type', 'forward');
                } else {
                    $q->where(function ($sq) {
                        $sq->whereNull('stock_type')->orWhere('stock_type', '!=', 'forward');
                    });
                }
            });
        }

        $total = (clone $query)->count();

        $stocks = $query
            ->orderByDesc('updated_at')
            ->skip($offset)
            ->take($limit)
            ->get();

        $rows = $stocks->map(function (DistributorStock $s) {
            $item = $s->clothingItem;
            $colors = $this->parseBreakdown($s->stock_breakdown, $item);
            $breakdownSum = 0;
            foreach ($colors as $c) {
                $breakdownSum += $c['total'];
            }

            return [
                'id' => $s->id,
                'clothing_item_id' => $s->clothing_item_id,
                'name' => $item?->name ?? ('Product #' . $s->clothing_item_id),
                'sku' => $item?->sku ?? '—',
                'category' => $item?->category ?? '',
                'stock_type' => strtolower((string) ($item?->stock_type ?? 'ready')),
                'pieces_per_set' => (int) ($item?->pieces_per_set ?? 1),
                'image_url' => $item?->image_url,
                'ref_size' => $item?->size ?? '',
                'ref_colors' => is_array($item?->colors) ? implode(', ', $item->colors) : ($item?->color ?? ''),
                'quantity' => (int) $s->quantity,
                'colors' => $colors,
                'breakdown_sum' => $breakdownSum,
                'updated_at' => $s->updated_at?->format('d M Y, h:i A') ?? '—',
                'view_url' => $item ? route('distributor-stock.show', ['distributor_id' => $distributorId, 'clothing_item_id' => $item->id]) : null,
            ];
        })->values();

        $nextOffset = $offset + $rows->count();

        return response()->json([
            'distributor' => [
                'id' => $distributor->id,
                'name' => $distributor->name,
                'code' => $distributor->distributor_code ?: '—',
                'city' => $distributor->city ?: '',
                'state' => $distributor->state ?: '',
                'phone' => $distributor->phone ?: '',
                'territory_name' => $distributor->territory_name ?: '',
            ],
            'summary' => $summary,
            'rows' => $rows,
            'total' => $total,
            'offset' => $offset,
            'next_offset' => $nextOffset,
            'has_more' => $nextOffset < $total,
        ]);
    }

    /**
     * Parses both list-of-objects and associative-map stock_breakdown formats,
     * normalizes size keys (uppercase + splits ratio strings like "M L XL"),
     * and enriches each color with its matching photo & hex code from ClothingItem.
     *
     * @param mixed $raw
     * @return array<int, array{color: string, code: string, image_url: ?string, sizes: array<string, int>, total: int}>
     */
    private function parseBreakdown(mixed $raw, ?ClothingItem $item = null): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        // Build lookup map from ClothingItem color_variant_items
        $variantMap = [];
        if ($item) {
            foreach ($item->color_variant_items as $v) {
                $vName = strtolower(trim((string) ($v['name'] ?? '')));
                $vCode = strtolower(trim((string) ($v['code'] ?? '')));
                if ($vName !== '') {
                    $variantMap[$vName] = $v;
                }
                if ($vCode !== '') {
                    $variantMap[$vCode] = $v;
                }
            }
        }

        $expandSizes = function (array $sizesRaw): array {
            $sizes = [];
            $total = 0;
            foreach ($sizesRaw as $sz => $qty) {
                $q = (int) $qty;
                $rawKey = trim((string) $sz);
                if ($q <= 0 || $rawKey === '') {
                    continue;
                }
                $tokens = preg_split('/[\s,|\/]+/', $rawKey, -1, PREG_SPLIT_NO_EMPTY) ?: [$rawKey];
                $tCount = max(1, count($tokens));
                foreach ($tokens as $ti => $tok) {
                    $norm = strtoupper(trim($tok));
                    $share = intdiv($q, $tCount) + ($ti < ($q % $tCount) ? 1 : 0);
                    if ($share > 0) {
                        $sizes[$norm] = ($sizes[$norm] ?? 0) + $share;
                        $total += $share;
                    }
                }
            }
            return [$sizes, $total];
        };

        $enrichColor = function (string $colorName, string $code, ?string $img) use ($variantMap): array {
            $lkName = strtolower($colorName);
            $lkCode = strtolower($code);
            $match = $variantMap[$lkName] ?? ($lkCode !== '' ? ($variantMap[$lkCode] ?? null) : null);
            if ($match) {
                if ($code === '' && ! empty($match['code'])) {
                    $code = (string) $match['code'];
                }
                if (empty($img) && ! empty($match['image_url'])) {
                    $img = (string) $match['image_url'];
                }
            }
            if ($code === '' && preg_match('/^#[0-9A-Fa-f]{3,8}$/', $colorName)) {
                $code = $colorName;
            }
            return [$code, $img];
        };

        $result = [];

        if (array_is_list($raw)) {
            foreach ($raw as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $colorName = trim((string) ($entry['color'] ?? $entry['name'] ?? 'Default'));
                $code = trim((string) ($entry['code'] ?? $entry['hex'] ?? ''));
                $img = ! empty($entry['image_url']) ? (string) $entry['image_url'] : null;
                [$code, $img] = $enrichColor($colorName, $code, $img);
                [$sizes, $total] = $expandSizes(is_array($entry['sizes'] ?? null) ? $entry['sizes'] : []);
                if ($total > 0) {
                    $result[] = [
                        'color' => $colorName !== '' ? $colorName : 'Default',
                        'code' => $code,
                        'image_url' => $img,
                        'sizes' => $sizes,
                        'total' => $total,
                    ];
                }
            }
            return $result;
        }

        foreach ($raw as $colorName => $sizesRaw) {
            if (! is_array($sizesRaw)) {
                continue;
            }
            $name = trim((string) $colorName);
            [$code, $img] = $enrichColor($name, '', null);
            [$sizes, $total] = $expandSizes($sizesRaw);
            if ($total > 0) {
                $result[] = [
                    'color' => $name !== '' ? $name : 'Default',
                    'code' => $code,
                    'image_url' => $img,
                    'sizes' => $sizes,
                    'total' => $total,
                ];
            }
        }

        return $result;
    }
}
