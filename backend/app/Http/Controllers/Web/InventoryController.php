<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\PartnerOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $stockType = strtolower(trim((string) $request->query('stock_type', '')));
        $distributorId = $request->query('distributor_id');

        $productsQuery = ClothingItem::with(['distributorStocks.distributor:id,name,distributor_code'])
            ->orderByDesc('id');

        if ($category !== '') {
            $productsQuery->where('category', $category);
        }

        if (in_array($stockType, ['ready', 'forward'], true)) {
            $productsQuery->where('stock_type', $stockType);
        }

        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('fabric', 'like', "%{$search}%");
            });
        }

        $products = $productsQuery->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('inventory._rows', compact('products'))->render(),
                'current_page' => $products->currentPage(),
                'has_more' => $products->hasMorePages(),
                'total' => $products->total(),
            ]);
        }

        $categories = ClothingItem::distinct()->orderBy('category')->pluck('category');
        $allProducts = ClothingItem::orderBy('name')->get();
        $distributors = User::where('role', 'distributor')->orderBy('name')->get(['id', 'name', 'distributor_code', 'territory_name']);

        return view('inventory.index', compact(
            'products',
            'categories',
            'allProducts',
            'distributors',
            'search',
            'category',
            'stockType',
            'distributorId'
        ));
    }

    private function savedProductSuggestions(): array
    {
        return [
            'names' => ClothingItem::whereNotNull('name')->distinct()->orderBy('name')->pluck('name')->filter()->values()->all(),
            'skus' => ClothingItem::whereNotNull('sku')->distinct()->orderBy('sku')->pluck('sku')->filter()->values()->all(),
            'categories' => ClothingItem::whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->filter()->values()->all(),
            'styles' => ClothingItem::whereNotNull('style')->distinct()->orderBy('style')->pluck('style')->filter()->values()->all(),
            'fabrics' => ClothingItem::whereNotNull('fabric')->distinct()->orderBy('fabric')->pluck('fabric')->filter()->values()->all(),
            'fits' => ClothingItem::whereNotNull('fit')->distinct()->orderBy('fit')->pluck('fit')->filter()->values()->all(),
        ];
    }

    public function create(): View
    {
        $saved = $this->savedProductSuggestions();
        $categories = \App\Models\ProductCategory::where('is_active', true)->orderBy('name')->pluck('name')->all();
        $styles = \App\Models\ProductStyle::where('is_active', true)->orderBy('name')->pluck('name')->all();
        $fabrics = \App\Models\ProductFabric::where('is_active', true)->orderBy('name')->pluck('name')->all();
        $fits = \App\Models\ProductFit::where('is_active', true)->orderBy('name')->pluck('name')->all();
        return view('inventory.create', compact('saved', 'categories', 'styles', 'fabrics', 'fits'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:60', 'unique:clothing_items,sku'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:80'],
            'style' => ['nullable', 'string', 'max:80'],
            'fabric' => ['nullable', 'string', 'max:80'],
            'fit' => ['nullable', 'string', 'max:60'],
            'size' => ['nullable', 'string', 'max:255'],
            'size_ratios' => ['nullable', 'array'],
            'size_ratios.*' => ['nullable', 'string', 'max:80'],
            'row_pieces_per_set' => ['nullable', 'array'],
            'row_pieces_per_set.*' => ['nullable', 'integer', 'min:1'],
            'row_min_qty' => ['nullable', 'array'],
            'row_min_qty.*' => ['nullable', 'integer', 'min:1'],
            'available_sets' => ['nullable', 'array'],
            'available_sets.*' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:255'],
            'color_mode' => ['nullable', 'in:optional,all_compulsory,min_colors'],
            'min_colors' => ['nullable', 'integer', 'min:1'],
            'color_variant_names' => ['nullable', 'array'],
            'color_variant_names.*' => ['nullable', 'string', 'max:80'],
            'color_variant_codes' => ['nullable', 'array'],
            'color_variant_codes.*' => ['nullable', 'string', 'max:30'],
            'color_variant_groups' => ['nullable', 'array'],
            'color_variant_groups.*' => ['nullable', 'string', 'max:60'],
            'color_variant_existing_paths' => ['nullable', 'array'],
            'color_variant_existing_paths.*' => ['nullable', 'string', 'max:255'],
            'color_variant_photos' => ['nullable', 'array'],
            'color_variant_photos.*' => ['nullable', 'image', 'max:4096'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'stock_type' => ['required', 'in:ready,forward'],
            'forward_delivery_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'forward_status' => ['nullable', 'in:on_production,on_packing,dispatched,delivered'],
            'factory_stock' => ['required', 'integer', 'min:0'],
            'pieces_per_set' => ['required', 'integer', 'min:1'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'insta_link' => ['nullable', 'url', 'max:500'],
            'image' => ['nullable', 'image', 'max:4096'],
            'gallery_images' => ['nullable', 'array', 'max:15'],
            'gallery_images.*' => ['image', 'max:4096'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $galleryPaths = [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $galleryPaths[] = $file->store('products/gallery', 'public');
            }
        }

        $ratioPayload = $this->buildSizeRatioPayload(
            $validated,
            (int) $validated['pieces_per_set'],
            (int) $validated['min_qty'],
            (int) $validated['factory_stock']
        );
        $sizeRatios = $ratioPayload['size_ratios'];

        $sizeText = ! empty($validated['size'])
            ? trim($validated['size'])
            : (! empty($sizeRatios) ? implode(' | ', $sizeRatios) : 'M, L, XL');

        $colorVariants = $this->buildColorVariantsPayload($request, $validated);
        $colorRaw = ! empty($validated['color']) ? trim($validated['color']) : '';
        $colorsArray = $colorRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $colorRaw)), fn ($c) => $c !== ''))
            : [];
        if (! empty($colorVariants)) {
            $colorsArray = array_values(array_unique(
                array_map(fn ($v) => $v['name'], $colorVariants)
            ));
            $colorRaw = implode(', ', $colorsArray);
        }

        $isForward = $validated['stock_type'] === 'forward';
        $skuValue = ! empty($validated['sku'])
            ? strtoupper(trim($validated['sku']))
            : 'RDY-' . strtoupper(substr(uniqid('', true), -6));

        ClothingItem::create([
            'sku' => $skuValue,
            'name' => trim($validated['name']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'category' => trim($validated['category']),
            'style' => ! empty($validated['style']) ? trim($validated['style']) : null,
            'fabric' => ! empty($validated['fabric']) ? trim($validated['fabric']) : null,
            'fit' => ! empty($validated['fit']) ? trim($validated['fit']) : null,
            'size' => $sizeText,
            'size_ratios' => $sizeRatios,
            'size_ratio_details' => $ratioPayload['size_ratio_details'],
            'color' => $colorRaw !== '' ? $colorRaw : null,
            'colors' => $colorsArray,
            'color_variants' => $colorVariants,
            'color_mode' => $validated['color_mode'] ?? 'optional',
            'min_colors' => (int) ($validated['min_colors'] ?? 1),
            'wholesale_price' => (float) $validated['wholesale_price'],
            'mrp' => (float) $validated['mrp'],
            'unit' => 'pcs',
            'stock_type' => $validated['stock_type'],
            'forward_delivery_days' => $isForward ? ($validated['forward_delivery_days'] ?? null) : null,
            'forward_status' => $isForward ? ($validated['forward_status'] ?? 'on_production') : null,
            'factory_stock' => $ratioPayload['factory_stock'],
            'pieces_per_set' => $ratioPayload['pieces_per_set'],
            'min_qty' => $ratioPayload['min_qty'],
            'image_path' => $imagePath,
            'gallery_images' => $galleryPaths,
            'insta_link' => $validated['insta_link'] ?? null,
            'is_active' => $request->boolean('is_active', false),
            'show_on_home' => $request->boolean('show_on_home', false),
        ]);

        return redirect()->route('inventory.index')->with('success', 'Product added to REDYON Factory Catalog! Distributors can now purchase it.');
    }

    public function assignStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:users,id'],
            'clothing_item_id' => ['required', 'integer', 'exists:clothing_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated) {
            $stock = DistributorStock::firstOrCreate(
                [
                    'distributor_id' => (int) $validated['distributor_id'],
                    'clothing_item_id' => (int) $validated['clothing_item_id'],
                ],
                ['quantity' => 0]
            );
            $stock->increment('quantity', (int) $validated['quantity']);

            StockMovement::create([
                'clothing_item_id' => (int) $validated['clothing_item_id'],
                'from_type' => 'warehouse',
                'from_id' => null,
                'to_type' => 'distributor',
                'to_id' => (int) $validated['distributor_id'],
                'quantity' => (int) $validated['quantity'],
                'performed_by' => Auth::id(),
                'notes' => $validated['notes'] ?: 'Admin stock dispatch to distributor',
            ]);
        });

        return redirect()->route('inventory.distributor-stock')->with('success', 'Stock assigned to distributor successfully!');
    }

    public function searchDistributors(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));

        $query = User::where('role', 'distributor')
            ->orderBy('name')
            ->select(['id', 'name', 'distributor_code', 'territory_name', 'shop_address', 'city', 'district', 'state', 'pincode', 'phone']);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('distributor_code', 'like', "%{$q}%")
                    ->orWhere('territory_name', 'like', "%{$q}%")
                    ->orWhere('shop_address', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%")
                    ->orWhere('district', 'like', "%{$q}%")
                    ->orWhere('state', 'like', "%{$q}%")
                    ->orWhere('pincode', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $paginated = $query->paginate($perPage);

        $items = collect($paginated->items())->map(fn (User $d) => [
            'id' => $d->id,
            'name' => $d->name,
            'code' => $d->distributor_code ?? '',
            'territory' => $d->territory_name ?? '',
            'address' => implode(', ', array_filter([$d->shop_address, $d->city, $d->district, $d->state, $d->pincode])),
            'city' => $d->city ?? '',
            'phone' => $d->phone ?? '',
        ])->values();

        return response()->json([
            'items' => $items,
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'has_more' => $paginated->hasMorePages(),
        ]);
    }

    public function stockHistory(Request $request): JsonResponse
    {
        $clothingItemId = $request->query('clothing_item_id');
        $distributorId = $request->query('distributor_id');

        $query = StockMovement::with([
            'clothingItem:id,name,sku,size',
            'performer:id,name,role',
        ])->latest();

        if (! empty($clothingItemId)) {
            $query->where('clothing_item_id', (int) $clothingItemId);
        }

        if (! empty($distributorId)) {
            $distId = (int) $distributorId;
            $query->where(function ($sub) use ($distId) {
                $sub->where(function ($q) use ($distId) {
                    $q->where('to_type', 'distributor')->where('to_id', $distId);
                })->orWhere(function ($q) use ($distId) {
                    $q->where('from_type', 'distributor')->where('from_id', $distId);
                });
            });
        }

        $movements = $query->limit(60)->get();

        $userIds = collect();
        foreach ($movements as $m) {
            if (in_array($m->from_type, ['admin', 'distributor'], true) && $m->from_id) {
                $userIds->push((int) $m->from_id);
            }
            if (in_array($m->to_type, ['admin', 'distributor'], true) && $m->to_id) {
                $userIds->push((int) $m->to_id);
            }
        }
        $usersMap = $userIds->isNotEmpty()
            ? User::whereIn('id', $userIds->unique()->all())->pluck('name', 'id')
            : collect();

        $agentIds = collect();
        foreach ($movements as $m) {
            if ($m->from_type === 'agent' && $m->from_id) {
                $agentIds->push((int) $m->from_id);
            }
            if ($m->to_type === 'agent' && $m->to_id) {
                $agentIds->push((int) $m->to_id);
            }
        }
        $agentsMap = $agentIds->isNotEmpty()
            ? \App\Models\Agent::whereIn('id', $agentIds->unique()->all())->pluck('shop_name', 'id')
            : collect();

        $resolveParty = function (?string $type, $id) use ($usersMap, $agentsMap): string {
            $t = strtolower((string) $type);
            if ($t === 'factory') {
                return 'Factory';
            }
            if ($t === 'admin') {
                return $id && $usersMap->has((int) $id) ? ('Admin (' . $usersMap->get((int) $id) . ')') : 'Admin / Factory';
            }
            if ($t === 'distributor') {
                return $id && $usersMap->has((int) $id) ? $usersMap->get((int) $id) : ('Distributor #' . $id);
            }
            if ($t === 'agent') {
                return $id && $agentsMap->has((int) $id) ? $agentsMap->get((int) $id) : ('Partner #' . $id);
            }
            if ($t === 'sale' || $t === 'customer') {
                return 'Customer Sale';
            }
            return ucfirst($t ?: 'Unknown');
        };

        $items = $movements->map(function (StockMovement $m) use ($resolveParty, $distributorId) {
            $isOutgoing = ! empty($distributorId)
                ? (strtolower((string) $m->from_type) === 'distributor' && (int) $m->from_id === (int) $distributorId)
                : (strtolower((string) $m->from_type) === 'distributor');

            return [
                'id' => $m->id,
                'product_name' => $m->clothingItem?->name ?? 'Product',
                'sku' => $m->clothingItem?->sku ?? '',
                'from_type' => $m->from_type,
                'from_label' => $resolveParty($m->from_type, $m->from_id),
                'to_type' => $m->to_type,
                'to_label' => $resolveParty($m->to_type, $m->to_id),
                'quantity' => abs((int) $m->quantity),
                'is_outgoing' => $isOutgoing,
                'performed_by' => $m->performer?->name ?? 'System',
                'notes' => $m->notes ?: 'Stock updated',
                'date' => $m->created_at?->format('d M Y, h:i A') ?? '—',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'items' => $items,
        ]);
    }

    public function distributorStock(Request $request): View|JsonResponse
    {
        $distributorId = $request->query('distributor_id');
        $search = trim((string) $request->query('search', ''));

        $distributors = User::where('role', 'distributor')
            ->orderBy('name')
            ->get(['id', 'name', 'distributor_code', 'territory_name']);

        $allProducts = ClothingItem::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'wholesale_price', 'size', 'category']);

        $stocksQuery = DistributorStock::with([
            'distributor:id,name,distributor_code,territory_name',
            'clothingItem:id,name,sku,category,size,wholesale_price,image_path',
        ])->where('quantity', '>', 0)->orderByDesc('quantity');

        if (! $request->ajax() && ! $request->wantsJson() && empty($distributorId) && $search === '') {
            $stocksQuery->whereRaw('1 = 0');
        }

        if (! empty($distributorId)) {
            $stocksQuery->where('distributor_id', $distributorId);
        }

        if ($search !== '') {
            $stocksQuery->whereHas('clothingItem', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $stocks = $stocksQuery->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('inventory._stock_rows', ['stocks' => $stocks])->render(),
                'showing' => $stocks->count(),
                'total' => $stocks->total(),
                'current_page' => $stocks->currentPage(),
                'last_page' => $stocks->lastPage(),
                'has_more' => $stocks->hasMorePages(),
            ]);
        }

        return view('inventory.distributor_stock', compact(
            'stocks',
            'distributors',
            'allProducts',
            'distributorId',
            'search'
        ));
    }

    public function showProduct(ClothingItem $item): View
    {
        $item->load(['distributorStocks.distributor:id,name,distributor_code,territory_name']);

        $distributorSales = DB::table('partner_order_items')
            ->join('partner_orders', 'partner_order_items.partner_order_id', '=', 'partner_orders.id')
            ->join('users', 'partner_orders.distributor_id', '=', 'users.id')
            ->where('partner_order_items.clothing_item_id', $item->id)
            ->where('partner_orders.status', 'delivered')
            ->groupBy('users.id', 'users.name', 'users.distributor_code')
            ->selectRaw('users.id as distributor_id, users.name as distributor_name, users.distributor_code, SUM(partner_order_items.quantity) as sold_qty, COUNT(DISTINCT partner_orders.id) as delivered_orders')
            ->orderByDesc('sold_qty')
            ->get();

        $orderStats = [
            'total_orders' => (int) DB::table('partner_order_items')
                ->join('partner_orders', 'partner_order_items.partner_order_id', '=', 'partner_orders.id')
                ->where('partner_order_items.clothing_item_id', $item->id)
                ->where('partner_orders.status', '!=', 'cancelled')
                ->distinct('partner_orders.id')
                ->count('partner_orders.id'),
            'total_sold_qty' => (int) $distributorSales->sum('sold_qty'),
            'total_distributor_stock' => (int) $item->distributorStocks->sum('quantity'),
        ];

        return view('inventory.show', compact('item', 'distributorSales', 'orderStats'));
    }

    public function editProduct(ClothingItem $item): View
    {
        $saved = $this->savedProductSuggestions();
        $categories = \App\Models\ProductCategory::where('is_active', true)->orderBy('name')->pluck('name')->all();
        if ($item->category && ! in_array($item->category, $categories, true)) {
            $categories[] = $item->category;
            sort($categories);
        }
        $styles = \App\Models\ProductStyle::where('is_active', true)->orderBy('name')->pluck('name')->all();
        if ($item->style && ! in_array($item->style, $styles, true)) {
            $styles[] = $item->style;
            sort($styles);
        }
        $fabrics = \App\Models\ProductFabric::where('is_active', true)->orderBy('name')->pluck('name')->all();
        if ($item->fabric && ! in_array($item->fabric, $fabrics, true)) {
            $fabrics[] = $item->fabric;
            sort($fabrics);
        }
        $fits = \App\Models\ProductFit::where('is_active', true)->orderBy('name')->pluck('name')->all();
        if ($item->fit && ! in_array($item->fit, $fits, true)) {
            $fits[] = $item->fit;
            sort($fits);
        }
        return view('inventory.edit', compact('item', 'saved', 'categories', 'styles', 'fabrics', 'fits'));
    }

    public function updateProduct(Request $request, ClothingItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:60', 'unique:clothing_items,sku,' . $item->id],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:80'],
            'style' => ['nullable', 'string', 'max:80'],
            'fabric' => ['nullable', 'string', 'max:80'],
            'fit' => ['nullable', 'string', 'max:60'],
            'size' => ['nullable', 'string', 'max:255'],
            'size_ratios' => ['nullable', 'array'],
            'size_ratios.*' => ['nullable', 'string', 'max:80'],
            'row_pieces_per_set' => ['nullable', 'array'],
            'row_pieces_per_set.*' => ['nullable', 'integer', 'min:1'],
            'row_min_qty' => ['nullable', 'array'],
            'row_min_qty.*' => ['nullable', 'integer', 'min:1'],
            'available_sets' => ['nullable', 'array'],
            'available_sets.*' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:255'],
            'color_mode' => ['nullable', 'in:optional,all_compulsory,min_colors'],
            'min_colors' => ['nullable', 'integer', 'min:1'],
            'color_variant_names' => ['nullable', 'array'],
            'color_variant_names.*' => ['nullable', 'string', 'max:80'],
            'color_variant_codes' => ['nullable', 'array'],
            'color_variant_codes.*' => ['nullable', 'string', 'max:30'],
            'color_variant_groups' => ['nullable', 'array'],
            'color_variant_groups.*' => ['nullable', 'string', 'max:60'],
            'color_variant_existing_paths' => ['nullable', 'array'],
            'color_variant_existing_paths.*' => ['nullable', 'string', 'max:255'],
            'color_variant_photos' => ['nullable', 'array'],
            'color_variant_photos.*' => ['nullable', 'image', 'max:4096'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'stock_type' => ['required', 'in:ready,forward'],
            'forward_delivery_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'forward_status' => ['nullable', 'in:on_production,on_packing,dispatched,delivered'],
            'factory_stock' => ['required', 'integer', 'min:0'],
            'pieces_per_set' => ['required', 'integer', 'min:1'],
            'min_qty' => ['required', 'integer', 'min:1'],
            'insta_link' => ['nullable', 'url', 'max:500'],
            'image' => ['nullable', 'image', 'max:4096'],
            'gallery_images' => ['nullable', 'array', 'max:15'],
            'gallery_images.*' => ['image', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
        ]);

        $imagePath = $item->image_path;
        if ($request->boolean('remove_thumbnail') && $imagePath) {
            if (Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = null;
        }
        if ($request->hasFile('image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $galleryPaths = is_array($item->gallery_images) ? $item->gallery_images : [];
        $toRemove = $validated['remove_gallery'] ?? [];
        if (! empty($toRemove)) {
            $galleryPaths = array_values(array_filter($galleryPaths, function ($path) use ($toRemove) {
                if (in_array($path, $toRemove, true)) {
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                    return false;
                }
                return true;
            }));
        }
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $galleryPaths[] = $file->store('products/gallery', 'public');
            }
        }

        $ratioPayload = $this->buildSizeRatioPayload(
            $validated,
            (int) $validated['pieces_per_set'],
            (int) $validated['min_qty'],
            (int) $validated['factory_stock']
        );
        $sizeRatios = $ratioPayload['size_ratios'];

        $sizeText = ! empty($validated['size'])
            ? trim($validated['size'])
            : (! empty($sizeRatios) ? implode(' | ', $sizeRatios) : ($item->size ?: 'M, L, XL'));

        $colorVariants = $this->buildColorVariantsPayload($request, $validated);
        $colorRaw = ! empty($validated['color']) ? trim($validated['color']) : '';
        $colorsArray = $colorRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $colorRaw)), fn ($c) => $c !== ''))
            : [];
        if (! empty($colorVariants)) {
            $colorsArray = array_values(array_unique(
                array_map(fn ($v) => $v['name'], $colorVariants)
            ));
            $colorRaw = implode(', ', $colorsArray);
        }

        $isForward = $validated['stock_type'] === 'forward';
        $skuValue = ! empty($validated['sku'])
            ? strtoupper(trim($validated['sku']))
            : ($item->sku ?: 'RDY-' . strtoupper(substr(uniqid('', true), -6)));

        $item->update([
            'sku' => $skuValue,
            'name' => trim($validated['name']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'category' => trim($validated['category']),
            'style' => ! empty($validated['style']) ? trim($validated['style']) : null,
            'fabric' => ! empty($validated['fabric']) ? trim($validated['fabric']) : null,
            'fit' => ! empty($validated['fit']) ? trim($validated['fit']) : null,
            'size' => $sizeText,
            'size_ratios' => $sizeRatios,
            'size_ratio_details' => $ratioPayload['size_ratio_details'],
            'color' => $colorRaw !== '' ? $colorRaw : null,
            'colors' => $colorsArray,
            'color_variants' => $colorVariants,
            'color_mode' => $validated['color_mode'] ?? ($item->color_mode ?? 'optional'),
            'min_colors' => (int) ($validated['min_colors'] ?? ($item->min_colors ?? 1)),
            'wholesale_price' => (float) $validated['wholesale_price'],
            'mrp' => (float) $validated['mrp'],
            'stock_type' => $validated['stock_type'],
            'forward_delivery_days' => $isForward ? ($validated['forward_delivery_days'] ?? $item->forward_delivery_days) : null,
            'forward_status' => $isForward ? ($validated['forward_status'] ?? ($item->forward_status ?? 'on_production')) : null,
            'factory_stock' => $ratioPayload['factory_stock'],
            'pieces_per_set' => $ratioPayload['pieces_per_set'],
            'min_qty' => $ratioPayload['min_qty'],
            'image_path' => $imagePath,
            'gallery_images' => $galleryPaths,
            'insta_link' => ! empty($validated['insta_link']) ? trim($validated['insta_link']) : null,
            'is_active' => $request->boolean('is_active', $item->is_active),
            'show_on_home' => $request->boolean('show_on_home', $item->show_on_home),
        ]);

        return redirect()->route('inventory.products.edit', $item)->with('success', 'Product updated successfully!');
    }

    public function destroyProduct(ClothingItem $item): RedirectResponse
    {
        if ($item->image_path && Storage::disk('public')->exists($item->image_path)) {
            Storage::disk('public')->delete($item->image_path);
        }
        $item->update(['is_active' => false]);

        return redirect()->route('inventory.index')->with('success', 'Product removed from active catalog.');
    }

    /**
     * Build per-size-ratio configuration array and aggregate totals from form inputs.
     */
    private function buildSizeRatioPayload(array $validated, int $fallbackPps, int $fallbackMinQty, int $fallbackStock): array
    {
        $rawSizes = $validated['size_ratios'] ?? [];
        $rawPps = $validated['row_pieces_per_set'] ?? [];
        $rawMin = $validated['row_min_qty'] ?? [];
        $rawSets = $validated['available_sets'] ?? [];

        $sizeRatios = [];
        $details = [];
        $totalStock = 0;

        foreach ($rawSizes as $idx => $rawSize) {
            $sz = trim((string) $rawSize);
            if ($sz === '') {
                continue;
            }
            $pps = max(1, (int) ($rawPps[$idx] ?? $fallbackPps));
            $availSets = max(0, (int) ($rawSets[$idx] ?? 0));
            $minQty = max(1, (int) ($rawMin[$idx] ?? $fallbackMinQty));
            if (($validated['stock_type'] ?? 'ready') !== 'forward' && $availSets > 0 && $minQty > $availSets) {
                $minQty = $availSets;
            }

            $sizeRatios[] = $sz;
            $details[] = [
                'size' => $sz,
                'pieces_per_set' => $pps,
                'min_qty' => $minQty,
                'available_sets' => $availSets,
            ];
            $totalStock += $pps * $availSets;
        }

        return [
            'size_ratios' => $sizeRatios,
            'size_ratio_details' => $details,
            'factory_stock' => ! empty($details) ? $totalStock : $fallbackStock,
            'pieces_per_set' => ! empty($details) ? $details[0]['pieces_per_set'] : $fallbackPps,
            'min_qty' => ! empty($details) ? $details[0]['min_qty'] : $fallbackMinQty,
        ];
    }

    /**
     * Build color variants with optional group/set name and uploaded color photo.
     */
    private function buildColorVariantsPayload(Request $request, array $validated): array
    {
        $names = $validated['color_variant_names'] ?? [];
        $codes = $validated['color_variant_codes'] ?? [];
        $groups = $validated['color_variant_groups'] ?? [];
        $existingPaths = $validated['color_variant_existing_paths'] ?? [];
        $photos = $request->file('color_variant_photos', []);

        $max = max(
            count($names),
            count($codes),
            count($groups),
            count($existingPaths),
            is_array($photos) ? count($photos) : 0
        );

        $variants = [];
        for ($idx = 0; $idx < $max; $idx++) {
            $name = trim((string) ($names[$idx] ?? ''));
            $code = trim((string) ($codes[$idx] ?? ''));
            $group = trim((string) ($groups[$idx] ?? ''));
            $imagePath = trim((string) ($existingPaths[$idx] ?? ''));
            $hasNewPhoto = isset($photos[$idx]) && $photos[$idx] && $photos[$idx]->isValid();

            if ($name === '' && $code === '' && $imagePath === '' && ! $hasNewPhoto) {
                continue;
            }

            if ($hasNewPhoto) {
                $imagePath = $photos[$idx]->store('products/colors', 'public');
            }

            if ($name === '') {
                $name = $code !== '' ? $code : ('Color ' . ($idx + 1));
            }

            $variants[] = [
                'name' => $name,
                'code' => $code,
                'group' => $group,
                'image_path' => $imagePath,
            ];
        }

        return $variants;
    }
}
