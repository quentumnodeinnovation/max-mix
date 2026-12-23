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
        $search = trim((string) $request->query('search', ''));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $orderType = strtolower(trim((string) $request->query('order_type', 'all')));
        $distributorId = (int) $request->query('distributor_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = DistributorPurchase::with([
            'distributor:id,name,distributor_code,phone,shop_address,city,district,state,pincode',
            'items.clothingItem',
            'latestEditRequest',
        ])->latest();

        if (in_array($orderType, ['ready', 'forward'], true)) {
            $query->where('order_type', $orderType);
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
            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhere('bill_number', 'like', "%{$search}%")
                    ->orWhere('courier_name', 'like', "%{$search}%")
                    ->orWhere('lr_number', 'like', "%{$search}%")
                    ->orWhere('status_remark', 'like', "%{$search}%")
                    ->orWhereHas('distributor', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%")
                            ->orWhere('distributor_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%");
                    });
            });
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

        return view('purchases.index', compact(
            'purchases',
            'distributors',
            'stats',
            'search',
            'status',
            'orderType',
            'distributorId',
            'fromDate',
            'toDate'
        ));
    }

    public function edit(DistributorPurchase $purchase): View
    {
        $purchase->load([
            'distributor:id,name,distributor_code,phone,shop_address,city,district,state,pincode',
            'items.clothingItem',
            'editRequests.reviewer:id,name',
        ]);

        return view('purchases.edit', compact('purchase'));
    }

    public function searchCatalog(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));

        $query = ClothingItem::where('is_active', true)
            ->orderBy('name')
            ->select(['id', 'sku', 'name', 'size', 'color', 'wholesale_price', 'factory_stock', 'image_path']);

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
            'color' => $cat->color ?? '',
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
        ]);

        $clothingItem = ClothingItem::findOrFail((int) $validated['clothing_item_id']);
        $addQty = (int) $validated['quantity'];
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

        $result = DB::transaction(function () use ($purchase, $clothingItem, $existing, $addQty) {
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

            $purchase->update([
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'total_amount' => $grandTotal,
            ]);

            return [
                'is_new' => $isNew,
                'item' => [
                    'id' => $itemRow->id,
                    'clothing_item_id' => $itemRow->clothing_item_id,
                    'name' => $itemRow->clothingItem?->name ?? 'Item',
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
            'notes' => ['nullable', 'string', 'max:500'],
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

            $purchase->update([
                'status' => $normalizedStatus,
                'status_remark' => $statusRemark ?: null,
                'bill_number' => $validated['bill_number'] ?? $purchase->bill_number,
                'bill_photo_path' => $billPhotoPath,
                'total_items' => $totalItems,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_charge' => $shippingCharge,
                'total_amount' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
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

    public function ship(Request $request, DistributorPurchase $purchase): RedirectResponse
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

            $purchase->update([
                'status' => $normalizedStatus,
                'courier_name' => trim((string) ($validated['courier_name'] ?? '')) ?: null,
                'lr_number' => trim((string) ($validated['lr_number'] ?? '')) ?: null,
                'shipping_address' => trim((string) ($validated['shipping_address'] ?? '')) ?: null,
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'shipping_charge' => $shippingCharge,
                'total_amount' => $grandTotal,
                'status_remark' => trim((string) ($validated['status_remark'] ?? '')) ?: $purchase->status_remark,
                'stock_credited' => $stockCredited,
                'approved_at' => $isApprovedFlow && ! $purchase->approved_at ? now() : $purchase->approved_at,
                'shipped_at' => in_array($normalizedStatus, ['dispatched', 'delivered'], true) && ! $purchase->shipped_at ? now() : $purchase->shipped_at,
                'delivered_at' => $normalizedStatus === 'delivered' && ! $purchase->delivered_at ? now() : $purchase->delivered_at,
            ]);
        });

        return back()->with('success', "Shipping details updated for {$purchase->purchase_number}.");
    }

    public function clone(DistributorPurchase $purchase): RedirectResponse
    {
        $purchase->load('items');

        $cloned = DB::transaction(function () use ($purchase) {
            $newNumber = 'PUR-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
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
            'distributor:id,name,distributor_code,territory_name,city,state,phone,email',
            'items.clothingItem',
        ]);

        return Pdf::loadView('pdf.purchase_invoice', compact('purchase'))
            ->setPaper('a4', 'portrait')
            ->download("Purchase_{$purchase->purchase_number}.pdf");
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
                                    $parsedSizes[$szKey] = ($parsedSizes[$szKey] ?? 0) + $pcsCount;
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
                            $base = intdiv($totalPcs, $colorCount);
                            $rem = $totalPcs % $colorCount;
                            $share = $base + ($cIdx < $rem ? 1 : 0);
                            if ($share > 0) {
                                $colorSizes[$sz] = $share;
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
                }
                $stock->update(['stock_breakdown' => $existing]);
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
