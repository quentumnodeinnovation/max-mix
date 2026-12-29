@extends('layouts.app')

@section('title', 'View Product - ' . $item->name)
@section('breadcrumb', 'Stock Management / Product / View')
@section('page_title', 'Product Details')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="View Product Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $item->name }} <span style="font-size:13.5px;font-weight:600;color:#64748B;">({{ $item->sku }})</span></h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <button type="button"
                        class="btn btn-outline btn-sm"
                        onclick="openStockHistoryDrawer({ clothingItemId: {{ (int) $item->id }}, subtitle: @js($item->name . ' (' . $item->sku . ')') })"
                        style="display:inline-flex;align-items:center;gap:5px;border-radius:2px;border-color:#BAE6FD;background:#F0F9FF;color:#0284C7;font-weight:700;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>History</span>
                </button>
                <a href="{{ route('inventory.products.edit', $item) }}" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;border-radius:2px;font-weight:700;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    <span>Edit Product</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">&larr; Product List</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $colorVariants = is_array($item->color_variant_items) ? $item->color_variant_items : [];
    $variantMap = [];
    foreach ($colorVariants as $cv) {
        $vName = strtolower(trim((string) ($cv['name'] ?? '')));
        $vCode = strtolower(trim((string) ($cv['code'] ?? '')));
        if ($vName !== '') $variantMap[$vName] = $cv;
        if ($vCode !== '') $variantMap[$vCode] = $cv;
    }

    $allPhotos = collect([$item->image_url])
        ->merge($item->gallery_urls ?? [])
        ->merge(collect($colorVariants)->pluck('image_url'))
        ->filter()
        ->unique()
        ->values()
        ->all();

    $isForward = ($item->stock_type ?? 'ready') === 'forward';
    $activeDistStocks = $item->distributorStocks->where('quantity', '>', 0);
    $colorList = is_array($item->colors) ? array_filter($item->colors) : [];

    $parseDistBreakdown = function ($raw) use ($variantMap): array {
        if (is_string($raw)) $raw = json_decode($raw, true);
        if (! is_array($raw) || empty($raw)) return [];

        $expand = function (array $sizesRaw): array {
            $sizes = [];
            $total = 0;
            foreach ($sizesRaw as $sz => $qty) {
                $q = (int) $qty;
                $rk = trim((string) $sz);
                if ($q <= 0 || $rk === '') continue;
                $tokens = preg_split('/[\s,|\/]+/', $rk, -1, PREG_SPLIT_NO_EMPTY) ?: [$rk];
                $tc = max(1, count($tokens));
                foreach ($tokens as $ti => $tok) {
                    $norm = strtoupper(trim($tok));
                    $share = intdiv($q, $tc) + ($ti < ($q % $tc) ? 1 : 0);
                    if ($share > 0) {
                        $sizes[$norm] = ($sizes[$norm] ?? 0) + $share;
                        $total += $share;
                    }
                }
            }
            return [$sizes, $total];
        };

        $enrich = function (string $name, string $code, ?string $img) use ($variantMap): array {
            $m = $variantMap[strtolower($name)] ?? ($code !== '' ? ($variantMap[strtolower($code)] ?? null) : null);
            if ($m) {
                if ($code === '' && ! empty($m['code'])) $code = (string) $m['code'];
                if (empty($img) && ! empty($m['image_url'])) $img = (string) $m['image_url'];
            }
            if ($code === '' && preg_match('/^#[0-9A-Fa-f]{3,8}$/', $name)) $code = $name;
            return [$code, $img];
        };

        $out = [];
        if (array_is_list($raw)) {
            foreach ($raw as $entry) {
                if (! is_array($entry)) continue;
                $cn = trim((string) ($entry['color'] ?? $entry['name'] ?? 'Default'));
                $cc = trim((string) ($entry['code'] ?? $entry['hex'] ?? ''));
                $ci = ! empty($entry['image_url']) ? (string) $entry['image_url'] : null;
                [$cc, $ci] = $enrich($cn, $cc, $ci);
                [$sizes, $total] = $expand(is_array($entry['sizes'] ?? null) ? $entry['sizes'] : []);
                if ($total > 0) $out[] = ['color' => $cn ?: 'Default', 'code' => $cc, 'image_url' => $ci, 'sizes' => $sizes, 'total' => $total];
            }
            return $out;
        }

        foreach ($raw as $cn => $sizesRaw) {
            if (! is_array($sizesRaw)) continue;
            $cn = trim((string) $cn);
            [$cc, $ci] = $enrich($cn, '', null);
            [$sizes, $total] = $expand($sizesRaw);
            if ($total > 0) $out[] = ['color' => $cn ?: 'Default', 'code' => $cc, 'image_url' => $ci, 'sizes' => $sizes, 'total' => $total];
        }
        return $out;
    };

    // Aggregate overall distributor size-wise & color-wise totals
    $overallSizeTotals = [];
    foreach ($activeDistStocks as $stRow) {
        foreach ($parseDistBreakdown($stRow->stock_breakdown) as $ce) {
            foreach ($ce['sizes'] as $sz => $sq) {
                $overallSizeTotals[$sz] = ($overallSizeTotals[$sz] ?? 0) + (int) $sq;
            }
        }
    }
    uksort($overallSizeTotals, function ($a, $b) {
        $order = ['XS' => 1, 'S' => 2, 'M' => 3, 'L' => 4, 'XL' => 5, 'XXL' => 6, '2XL' => 6, '3XL' => 7, '4XL' => 8];
        $oa = $order[strtoupper($a)] ?? 99;
        $ob = $order[strtoupper($b)] ?? 99;
        return $oa === $ob ? strnatcasecmp($a, $b) : $oa <=> $ob;
    });
@endphp

<style>
.pv-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 16px;
}
.pv-title {
    font-size: 13.5px;
    font-weight: 800;
    color: #0F172A;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.pv-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 2px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.pv-kpi-box {
    background: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 9px 11px;
}
.pv-kpi-lbl {
    font-size: 10px;
    font-weight: 800;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.pv-kpi-val {
    font-size: 15px;
    font-weight: 800;
    color: #0F172A;
    margin-top: 2px;
}
.pv-variant-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(126px, 1fr));
    gap: 8px;
    margin-top: 10px;
}
.pv-variant-card {
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    background: #F8FAFC;
    overflow: hidden;
    cursor: pointer;
    padding: 0;
    text-align: left;
    transition: border-color 0.15s ease;
}
.pv-variant-card:hover {
    border-color: #2563EB;
}
.pv-variant-img {
    width: 100%;
    height: 92px;
    object-fit: cover;
    display: block;
    background: #E2E8F0;
}
.pv-variant-noimg {
    width: 100%;
    height: 92px;
    display: grid;
    place-items: center;
    font-size: 10px;
    font-weight: 700;
    color: #64748B;
    background: #F1F5F9;
}
.pv-swatch {
    width: 12px;
    height: 12px;
    border-radius: 2px;
    border: 1px solid rgba(15, 23, 42, 0.25);
    flex-shrink: 0;
    display: inline-block;
}
.pv-color-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    padding: 6px 8px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 2px;
}
.pv-sz-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 6px;
    border: 1px solid #CBD5E1;
    background: #F8FAFC;
    border-radius: 2px;
    font-size: 11px;
    font-weight: 700;
    color: #334155;
}
.pv-sz-pill b {
    color: #0F172A;
}
@media (max-width: 900px) {
    .product-detail-grid { grid-template-columns: 1fr !important; }
}
</style>

<div style="display:flex;flex-direction:column;gap:14px;">
    <div class="product-detail-grid" style="display:grid;grid-template-columns:minmax(320px, 5fr) minmax(320px, 7fr);gap:14px;align-items:start;">
        <!-- Left Column: Multi-Photo Gallery + Color-Wise Variant Photos -->
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="pv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <h2 class="pv-title">Product Photos</h2>
                    <span class="pv-badge" style="background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;">
                        {{ count($allPhotos) }} {{ count($allPhotos) === 1 ? 'Photo' : 'Photos' }}
                    </span>
                </div>

                @if (! empty($allPhotos))
                    <div style="position:relative;border-radius:2px;overflow:hidden;border:1px solid #CBD5E1;background:#F8FAFC;aspect-ratio:4/4;max-height:420px;display:flex;align-items:center;justify-content:center;">
                        <a id="mainProductPhotoLink" href="{{ $allPhotos[0] }}" target="_blank" rel="noopener" style="display:block;width:100%;height:100%;">
                            <img id="mainProductPhoto" src="{{ $allPhotos[0] }}" alt="{{ $item->name }}" style="width:100%;height:100%;object-fit:cover;display:block;transition:opacity 0.2s ease;">
                        </a>
                        <span id="photoCounterBadge" style="position:absolute;bottom:8px;right:8px;background:rgba(15,23,42,0.78);color:#fff;font-size:10.5px;font-weight:700;padding:3px 8px;border-radius:2px;">
                            1 / {{ count($allPhotos) }}
                        </span>
                    </div>

                    @if (count($allPhotos) > 1)
                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
                            @foreach ($allPhotos as $idx => $url)
                                <button type="button"
                                        class="product-gallery-thumb"
                                        data-url="{{ $url }}"
                                        data-index="{{ $idx + 1 }}"
                                        onclick="switchProductPhoto(this)"
                                        style="padding:0;border:2px solid {{ $idx === 0 ? '#2563EB' : '#CBD5E1' }};border-radius:2px;overflow:hidden;width:62px;height:62px;background:#F8FAFC;cursor:pointer;transition:border-color 0.15s ease;">
                                    <img src="{{ $url }}" alt="Photo {{ $idx + 1 }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div style="padding:64px 20px;text-align:center;background:#F8FAFC;border:1px dashed #CBD5E1;border-radius:2px;color:#94A3B8;">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:8px;"><rect x="3" y="3" width="18" height="18" rx="1"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <div style="font-size:12.5px;font-weight:600;">No photos uploaded yet</div>
                    </div>
                @endif
            </div>

            <!-- Color-Wise Photos Card -->
            @if (! empty($colorVariants))
                <div class="pv-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;">
                        <h2 class="pv-title">Color-Wise Photos</h2>
                        <span class="pv-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;">{{ count($colorVariants) }} Colors</span>
                    </div>
                    <div class="pv-variant-grid">
                        @foreach ($colorVariants as $cv)
                            @php
                                $cvName = (string) ($cv['name'] ?? 'Color');
                                $cvCode = trim((string) ($cv['code'] ?? ''));
                                $cvGroup = trim((string) ($cv['group'] ?? ''));
                                $cvImg = $cv['image_url'] ?? null;
                                $isHex = (bool) preg_match('/^#[0-9A-Fa-f]{3,8}$/', $cvCode);
                            @endphp
                            <button type="button"
                                    class="pv-variant-card"
                                    @if ($cvImg) onclick="switchToDirectPhoto(@js($cvImg))" @endif>
                                @if ($cvImg)
                                    <img src="{{ $cvImg }}" alt="{{ $cvName }}" class="pv-variant-img">
                                @else
                                    <div class="pv-variant-noimg" @if ($isHex) style="background:{{ $cvCode }};color:#fff;text-shadow:0 1px 2px rgba(0,0,0,0.45);" @endif>
                                        {{ $isHex ? $cvCode : 'NO PHOTO' }}
                                    </div>
                                @endif
                                <div style="padding:7px 8px;">
                                    <div style="display:flex;align-items:center;gap:5px;">
                                        @if ($isHex)
                                            <span class="pv-swatch" style="background:{{ $cvCode }};"></span>
                                        @endif
                                        <span style="font-size:11.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $cvName }}</span>
                                    </div>
                                    @if ($cvGroup !== '')
                                        <div style="font-size:10px;font-weight:700;color:#64748B;margin-top:2px;">{{ $cvGroup }}</div>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Column: Specs + Color/Size-Wise Distributor Stock + Sales -->
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="pv-card">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <div>
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <span class="pv-badge" style="background:{{ $isForward ? '#FFFBEB' : '#EFF6FF' }};color:{{ $isForward ? '#B45309' : '#1D4ED8' }};border:1px solid {{ $isForward ? '#FCD34D' : '#BFDBFE' }};">
                                {{ $isForward ? 'Forward Stock' : 'Ready Stock' }}
                            </span>
                            <span class="pv-badge" style="background:{{ $item->is_active ? '#ECFDF5' : '#FEF2F2' }};color:{{ $item->is_active ? '#15803D' : '#B91C1C' }};border:1px solid {{ $item->is_active ? '#86EFAC' : '#FCA5A5' }};">
                                {{ $item->is_active ? 'Active' : 'Draft' }}
                            </span>
                        </div>
                        <h2 style="font-size:19px;font-weight:800;color:#0F172A;margin:9px 0 3px 0;">{{ $item->name }}</h2>
                        <div style="font-size:12px;color:#64748B;font-weight:600;">SKU: {{ $item->sku }} &bull; Category: {{ $item->category }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:10.5px;color:#64748B;font-weight:700;text-transform:uppercase;">Wholesale Price</div>
                        <div style="font-size:22px;font-weight:800;color:#1D4ED8;line-height:1.15;">₹{{ number_format($item->wholesale_price, 2) }}</div>
                        <div style="font-size:11.5px;color:#64748B;">MRP: ₹{{ number_format($item->mrp, 2) }}</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(130px, 1fr));gap:8px;margin-top:14px;padding-top:14px;border-top:1px solid #E2E8F0;">
                    <div class="pv-kpi-box">
                        <div class="pv-kpi-lbl">Factory Stock</div>
                        <div class="pv-kpi-val" style="color:{{ ($item->factory_stock ?? 0) > 0 ? '#15803D' : '#DC2626' }};">{{ number_format($item->factory_stock ?? 0) }} pcs</div>
                    </div>
                    <div class="pv-kpi-box">
                        <div class="pv-kpi-lbl">Dist. Stock</div>
                        <div class="pv-kpi-val" style="color:#1D4ED8;">{{ number_format($activeDistStocks->sum('quantity')) }} pcs</div>
                    </div>
                    <div class="pv-kpi-box">
                        <div class="pv-kpi-lbl">Size / Ratio</div>
                        <div class="pv-kpi-val" style="font-size:13px;">{{ $item->size ?: '—' }}</div>
                    </div>
                    <div class="pv-kpi-box">
                        <div class="pv-kpi-lbl">Pcs / Set</div>
                        <div class="pv-kpi-val" style="font-size:13px;">{{ $item->pieces_per_set ?? 1 }} pcs</div>
                    </div>
                    <div class="pv-kpi-box">
                        <div class="pv-kpi-lbl">Min Qty</div>
                        <div class="pv-kpi-val" style="font-size:13px;">{{ $item->min_qty ?? 1 }} {{ $item->unit ?: 'pcs' }}</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:8px;margin-top:14px;font-size:12.5px;color:#334155;">
                    <div><span style="color:#64748B;font-weight:600;">Style:</span> <strong>{{ $item->style ?: '—' }}</strong></div>
                    <div><span style="color:#64748B;font-weight:600;">Fabric:</span> <strong>{{ $item->fabric ?: '—' }}</strong></div>
                    <div><span style="color:#64748B;font-weight:600;">Fit:</span> <strong>{{ $item->fit ?: '—' }}</strong></div>
                    <div><span style="color:#64748B;font-weight:600;">Unit:</span> <strong>{{ $item->unit ?: 'pcs' }}</strong></div>
                    @if ($isForward)
                        <div><span style="color:#64748B;font-weight:600;">Forward Timeline:</span> <strong>{{ $item->forward_delivery_days ? $item->forward_delivery_days . ' Days' : '—' }}</strong></div>
                        <div><span style="color:#64748B;font-weight:600;">Forward Status:</span> <strong style="color:#B45309;">{{ $item->forward_status ? strtoupper(str_replace('_', ' ', $item->forward_status)) : 'ON PRODUCTION' }}</strong></div>
                    @endif
                    @if (!empty($item->insta_link))
                        <div style="grid-column:1 / -1;">
                            <span style="color:#64748B;font-weight:600;">Insta Video &amp; Photo:</span>
                            <a href="{{ $item->insta_link }}" target="_blank" rel="noopener" style="color:#1D4ED8;font-weight:700;text-decoration:underline;">Open Link</a>
                        </div>
                    @endif
                    @if (!empty($item->description))
                        <div style="grid-column:1 / -1;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:9px 11px;">
                            <div style="font-size:10.5px;color:#64748B;font-weight:800;text-transform:uppercase;margin-bottom:3px;">Item Detail</div>
                            <div style="font-size:12.5px;color:#0F172A;line-height:1.45;white-space:pre-line;">{{ $item->description }}</div>
                        </div>
                    @endif
                    @if (! empty($colorList) && empty($colorVariants))
                        <div style="grid-column:1 / -1;">
                            <span style="color:#64748B;font-weight:600;">Color(s):</span>
                            <span style="display:inline-flex;gap:5px;flex-wrap:wrap;vertical-align:middle;margin-left:4px;">
                                @foreach ($colorList as $col)
                                    @php $colStr = is_array($col) ? ($col['name'] ?? json_encode($col)) : (string) $col; @endphp
                                    <span style="padding:2px 7px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;font-size:11px;font-weight:700;color:#0F172A;">{{ $colStr }}</span>
                                @endforeach
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Admin / Factory Stock (Set-Wise & Color-Wise) -->
            @php
                $factoryTotalPcs = (int) ($item->factory_stock ?? 0);
                $defaultPps = max(1, (int) ($item->pieces_per_set ?? 1));
                $ratioDetails = is_array($item->size_ratio_details) ? array_values(array_filter($item->size_ratio_details, 'is_array')) : [];
                $comboGroups = [];
                foreach ($colorVariants as $cv) {
                    $gName = trim((string) ($cv['group'] ?? '')) ?: 'Colors';
                    $comboGroups[$gName][] = $cv;
                }
                $setRows = [];
                $totalRatioSets = 0;
                $totalRatioPcs = 0;
                if (! empty($ratioDetails)) {
                    foreach ($ratioDetails as $rd) {
                        $rSize = trim((string) ($rd['size'] ?? 'Standard'));
                        $rPps = max(1, (int) ($rd['pieces_per_set'] ?? $defaultPps));
                        $rMin = max(1, (int) ($rd['min_qty'] ?? ($item->min_qty ?? 1)));
                        $rSets = max(0, (int) ($rd['available_sets'] ?? 0));
                        $rPcs = $rSets * $rPps;
                        $totalRatioSets += $rSets;
                        $totalRatioPcs += $rPcs;
                        $setRows[] = [
                            'size' => $rSize,
                            'pps' => $rPps,
                            'min_qty' => $rMin,
                            'sets' => $rSets,
                            'pcs' => $rPcs,
                        ];
                    }
                } else {
                    $fSets = intdiv($factoryTotalPcs, $defaultPps);
                    $totalRatioSets = $fSets;
                    $totalRatioPcs = $factoryTotalPcs;
                    $setRows[] = [
                        'size' => $item->size ?: 'Standard',
                        'pps' => $defaultPps,
                        'min_qty' => max(1, (int) ($item->min_qty ?? 1)),
                        'sets' => $fSets,
                        'pcs' => $factoryTotalPcs,
                    ];
                }
            @endphp
            <div class="pv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <h3 class="pv-title">Admin / Factory Stock (Set-Wise &amp; Color-Wise)</h3>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <span class="pv-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;">
                            {{ number_format($totalRatioSets) }} Sets
                        </span>
                        <span class="pv-badge" style="background:{{ $factoryTotalPcs > 0 ? '#ECFDF5' : '#FEF2F2' }};color:{{ $factoryTotalPcs > 0 ? '#15803D' : '#B91C1C' }};border:1px solid {{ $factoryTotalPcs > 0 ? '#86EFAC' : '#FCA5A5' }};">
                            Live Stock: {{ number_format($factoryTotalPcs) }} pcs
                        </span>
                    </div>
                </div>

                <!-- Set-Wise Table -->
                <div style="overflow-x:auto;border:1px solid #CBD5E1;border-radius:2px;">
                    <table style="width:100%;border-collapse:collapse;font-size:12px;">
                        <thead>
                            <tr style="background:#F8FAFC;border-bottom:1px solid #CBD5E1;">
                                <th style="padding:7px 10px;text-align:left;font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;border-right:1px solid #E2E8F0;">Size / Ratio</th>
                                <th style="padding:7px 10px;text-align:center;font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;border-right:1px solid #E2E8F0;">Pcs / Set</th>
                                <th style="padding:7px 10px;text-align:center;font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;border-right:1px solid #E2E8F0;">MOQ (Sets)</th>
                                <th style="padding:7px 10px;text-align:right;font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;border-right:1px solid #E2E8F0;">Available Sets</th>
                                <th style="padding:7px 10px;text-align:right;font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;">Total Pcs</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($setRows as $sr)
                                <tr style="border-bottom:1px solid #E2E8F0;">
                                    <td style="padding:7px 10px;font-weight:800;color:#0F172A;border-right:1px solid #E2E8F0;">{{ $sr['size'] }}</td>
                                    <td style="padding:7px 10px;text-align:center;color:#334155;font-weight:600;border-right:1px solid #E2E8F0;">{{ $sr['pps'] }} pcs</td>
                                    <td style="padding:7px 10px;text-align:center;color:#334155;font-weight:600;border-right:1px solid #E2E8F0;">{{ $sr['min_qty'] }}</td>
                                    <td style="padding:7px 10px;text-align:right;font-weight:800;color:#1D4ED8;border-right:1px solid #E2E8F0;">{{ number_format($sr['sets']) }} sets</td>
                                    <td style="padding:7px 10px;text-align:right;font-weight:800;color:{{ $sr['pcs'] > 0 ? '#15803D' : '#DC2626' }};">{{ number_format($sr['pcs']) }} pcs</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background:#F8FAFC;">
                                <td colspan="3" style="padding:7px 10px;font-weight:800;color:#334155;font-size:11px;text-transform:uppercase;border-right:1px solid #E2E8F0;">Ratio Total</td>
                                <td style="padding:7px 10px;text-align:right;font-weight:800;color:#1D4ED8;border-right:1px solid #E2E8F0;">{{ number_format($totalRatioSets) }} sets</td>
                                <td style="padding:7px 10px;text-align:right;font-weight:800;color:#0F172A;">{{ number_format($totalRatioPcs) }} pcs</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Color / Combo-Wise Available Colors -->
                @if (! empty($comboGroups))
                    <div style="display:flex;flex-direction:column;gap:8px;margin-top:10px;">
                        @foreach ($comboGroups as $gLabel => $gItems)
                            <div style="border:1px solid #E2E8F0;border-radius:2px;padding:8px 10px;background:#F8FAFC;">
                                <div style="font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;">
                                    <span>{{ $gLabel }}</span>
                                    <span style="color:#1D4ED8;">{{ count($gItems) }} {{ count($gItems) === 1 ? 'Color' : 'Colors' }}</span>
                                </div>
                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    @foreach ($gItems as $gi)
                                        @php
                                            $giName = (string) ($gi['name'] ?? 'Color');
                                            $giCode = trim((string) ($gi['code'] ?? ''));
                                            $giImg = $gi['image_url'] ?? null;
                                            $giHex = (bool) preg_match('/^#[0-9A-Fa-f]{3,8}$/', $giCode);
                                        @endphp
                                        <div style="display:inline-flex;align-items:center;gap:6px;padding:4px 8px;background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;">
                                            @if ($giImg)
                                                <img src="{{ $giImg }}" alt="{{ $giName }}" style="width:24px;height:24px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;cursor:pointer;" onclick="switchToDirectPhoto(@js($giImg))">
                                            @endif
                                            @if ($giHex)
                                                <span class="pv-swatch" style="background:{{ $giCode }};"></span>
                                            @endif
                                            <span style="font-size:11.5px;font-weight:700;color:#0F172A;">{{ $giName }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Assigned Distributor Stock (Quick Summary — click to open Distributor Stock View) -->
            <div class="pv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <h3 class="pv-title">Distributors Holding This Stock</h3>
                    <span class="pv-badge" style="background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;">
                        Total: {{ number_format($activeDistStocks->sum('quantity')) }} pcs
                    </span>
                </div>
                @if ($activeDistStocks->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:6px;">
                        @foreach ($activeDistStocks as $st)
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 12px;border-radius:2px;background:#F8FAFC;border:1px solid #CBD5E1;">
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#0F172A;">{{ $st->distributor?->name ?? 'Distributor' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $st->distributor?->distributor_code ?? '' }} {{ $st->distributor?->territory_name ? '• ' . $st->distributor->territory_name : '' }}</div>
                                </div>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <span class="pv-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;font-size:11px;">
                                        {{ $st->quantity }} pcs
                                    </span>
                                    @if ($st->distributor)
                                        <a href="{{ route('distributor-stock.show', ['distributor_id' => $st->distributor_id, 'clothing_item_id' => $item->id]) }}"
                                           class="btn btn-outline btn-sm"
                                           style="border-radius:2px;height:26px;padding:0 9px;font-size:11px;font-weight:700;">
                                            View Stock &rarr;
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12.5px;color:#94A3B8;padding:8px 0;">No distributor stock assigned yet.</div>
                @endif
            </div>

            <!-- Item Orders & Distributor-wise Sales Summary -->
            <div class="pv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
                    <h3 class="pv-title">Orders &amp; Distributor-wise Sales</h3>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <span class="pv-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;">
                            Orders: {{ number_format($orderStats['total_orders'] ?? 0) }}
                        </span>
                        <span class="pv-badge" style="background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;">
                            Sold: {{ number_format($orderStats['total_sold_qty'] ?? 0) }} pcs
                        </span>
                    </div>
                </div>
                @if (isset($distributorSales) && $distributorSales->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach ($distributorSales as $sale)
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 12px;border-radius:2px;background:#F8FAFC;border:1px solid #CBD5E1;">
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#0F172A;">{{ $sale->distributor_name }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $sale->distributor_code ?? '' }} &bull; {{ $sale->delivered_orders }} delivered order(s)</div>
                                </div>
                                <span class="pv-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;font-size:11.5px;">
                                    {{ number_format($sale->sold_qty) }} pcs sold
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12.5px;color:#94A3B8;padding:6px 0;">No delivered sales recorded for this item yet.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@include('inventory._history_drawer')
@endsection

@push('scripts')
<script>
function switchProductPhoto(btn) {
    const url = btn.getAttribute('data-url');
    const idx = btn.getAttribute('data-index');
    const mainImg = document.getElementById('mainProductPhoto');
    const mainLink = document.getElementById('mainProductPhotoLink');
    const counter = document.getElementById('photoCounterBadge');
    const total = document.querySelectorAll('.product-gallery-thumb').length;
    if (!url || !mainImg) return;

    mainImg.style.opacity = '0.35';
    setTimeout(() => {
        mainImg.src = url;
        if (mainLink) mainLink.href = url;
        if (counter) counter.textContent = idx + ' / ' + total;
        mainImg.style.opacity = '1';
    }, 100);

    document.querySelectorAll('.product-gallery-thumb').forEach((el) => {
        el.style.borderColor = '#CBD5E1';
    });
    btn.style.borderColor = '#2563EB';
}

function switchToDirectPhoto(url) {
    if (!url) return;
    const thumbs = Array.from(document.querySelectorAll('.product-gallery-thumb'));
    const match = thumbs.find((el) => el.getAttribute('data-url') === url);
    if (match) {
        switchProductPhoto(match);
    } else {
        const mainImg = document.getElementById('mainProductPhoto');
        const mainLink = document.getElementById('mainProductPhotoLink');
        if (mainImg) mainImg.src = url;
        if (mainLink) mainLink.href = url;
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
@endpush
