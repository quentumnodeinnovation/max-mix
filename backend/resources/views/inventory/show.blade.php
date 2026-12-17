@extends('layouts.app')

@section('title', 'View Product - ' . $item->name)
@section('breadcrumb', 'Stock Management / Product / View')
@section('page_title', 'Product Details')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="View Product Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $item->name }} <span style="font-size:14px;font-weight:600;color:#64748B;">({{ $item->sku }})</span></h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <button type="button"
                        class="btn btn-outline btn-sm"
                        onclick="openStockHistoryDrawer({ clothingItemId: {{ (int) $item->id }}, subtitle: @js($item->name . ' (' . $item->sku . ')') })"
                        style="display:inline-flex;align-items:center;gap:5px;border-color:#BAE6FD;background:#F0F9FF;color:#0284C7;font-weight:700;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>History</span>
                </button>
                <a href="{{ route('inventory.products.edit', $item) }}" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    <span>Edit Product</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">&larr; Product List</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $allPhotos = collect([$item->image_url])
        ->merge($item->gallery_urls ?? [])
        ->filter()
        ->unique()
        ->values()
        ->all();
    $isForward = ($item->stock_type ?? 'ready') === 'forward';
    $activeDistStocks = $item->distributorStocks->where('quantity', '>', 0);
    $colorList = is_array($item->colors) ? array_filter($item->colors) : [];
@endphp

<div style="display:flex;flex-direction:column;gap:18px;">
    <div class="product-detail-grid" style="display:grid;grid-template-columns:minmax(320px, 5fr) minmax(320px, 7fr);gap:18px;align-items:start;">
        <!-- Left Column: Multi-Photo Gallery -->
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <h2 style="font-size:15px;font-weight:800;color:#0F172A;margin:0;">Product Photos</h2>
                <span style="font-size:11.5px;font-weight:700;color:#64748B;background:#F1F5F9;padding:3px 10px;border-radius:999px;">
                    {{ count($allPhotos) }} {{ count($allPhotos) === 1 ? 'Photo' : 'Photos' }}
                </span>
            </div>

            @if (! empty($allPhotos))
                <div style="position:relative;border-radius:14px;overflow:hidden;border:1px solid #E2E8F0;background:#F8FAFC;aspect-ratio:4/4;max-height:430px;display:flex;align-items:center;justify-content:center;">
                    <a id="mainProductPhotoLink" href="{{ $allPhotos[0] }}" target="_blank" rel="noopener" style="display:block;width:100%;height:100%;">
                        <img id="mainProductPhoto" src="{{ $allPhotos[0] }}" alt="{{ $item->name }}" style="width:100%;height:100%;object-fit:cover;display:block;transition:opacity 0.2s ease;">
                    </a>
                    <span id="photoCounterBadge" style="position:absolute;bottom:10px;right:10px;background:rgba(15,23,42,0.72);color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;backdrop-filter:blur(4px);">
                        1 / {{ count($allPhotos) }}
                    </span>
                </div>

                @if (count($allPhotos) > 1)
                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px;">
                        @foreach ($allPhotos as $idx => $url)
                            <button type="button"
                                    class="product-gallery-thumb"
                                    data-url="{{ $url }}"
                                    data-index="{{ $idx + 1 }}"
                                    onclick="switchProductPhoto(this)"
                                    style="padding:0;border:2px solid {{ $idx === 0 ? '#2563EB' : '#E2E8F0' }};border-radius:10px;overflow:hidden;width:68px;height:68px;background:#F8FAFC;cursor:pointer;transition:border-color 0.15s ease;">
                                <img src="{{ $url }}" alt="Photo {{ $idx + 1 }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                            </button>
                        @endforeach
                    </div>
                @endif
            @else
                <div style="padding:72px 20px;text-align:center;background:#F8FAFC;border:1px dashed #CBD5E1;border-radius:14px;color:#94A3B8;">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:8px;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <div style="font-size:13px;font-weight:600;">No photos uploaded yet</div>
                </div>
            @endif
        </div>

        <!-- Right Column: Full Product Details & Stock -->
        <div style="display:flex;flex-direction:column;gap:16px;">
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:20px;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span style="font-size:11px;font-weight:800;padding:3px 9px;border-radius:999px;background:{{ $isForward ? '#FFFBEB' : '#EFF6FF' }};color:{{ $isForward ? '#D97706' : '#1D4ED8' }};">
                                {{ $isForward ? 'Forward Stock' : 'Ready Stock' }}
                            </span>
                            <span style="font-size:11px;font-weight:800;padding:3px 9px;border-radius:999px;background:{{ $item->is_active ? '#ECFDF5' : '#FEF2F2' }};color:{{ $item->is_active ? '#16A34A' : '#DC2626' }};">
                                {{ $item->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <h2 style="font-size:20px;font-weight:800;color:#0F172A;margin:10px 0 4px 0;">{{ $item->name }}</h2>
                        <div style="font-size:12.5px;color:#64748B;font-weight:600;">SKU: {{ $item->sku }} &bull; Category: {{ $item->category }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:11.5px;color:#64748B;font-weight:600;">Wholesale Price</div>
                        <div style="font-size:24px;font-weight:800;color:#1D4ED8;line-height:1.15;">₹{{ number_format($item->wholesale_price, 2) }}</div>
                        <div style="font-size:12px;color:#64748B;">MRP: ₹{{ number_format($item->mrp, 2) }}</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:12px;margin-top:18px;padding-top:16px;border-top:1px solid #F1F5F9;">
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;">
                        <div style="font-size:11px;color:#64748B;font-weight:600;">Factory Stock</div>
                        <div style="font-size:16px;font-weight:800;color:{{ ($item->factory_stock ?? 0) > 0 ? '#16A34A' : '#DC2626' }};margin-top:2px;">{{ number_format($item->factory_stock ?? 0) }} pcs</div>
                    </div>
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;">
                        <div style="font-size:11px;color:#64748B;font-weight:600;">Size / Ratio</div>
                        <div style="font-size:14px;font-weight:700;color:#0F172A;margin-top:3px;">{{ $item->size ?: '—' }}</div>
                    </div>
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;">
                        <div style="font-size:11px;color:#64748B;font-weight:600;">Pieces / Set</div>
                        <div style="font-size:14px;font-weight:700;color:#0F172A;margin-top:3px;">{{ $item->pieces_per_set ?? 24 }} pcs</div>
                    </div>
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;">
                        <div style="font-size:11px;color:#64748B;font-weight:600;">Min Qty</div>
                        <div style="font-size:14px;font-weight:700;color:#0F172A;margin-top:3px;">{{ $item->min_qty ?? 1 }} {{ $item->unit ?: 'pcs' }}</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:10px;margin-top:16px;font-size:13px;color:#334155;">
                    <div><span style="color:#64748B;font-weight:600;">Style:</span> <strong>{{ $item->style ?: '—' }}</strong></div>
                    <div><span style="color:#64748B;font-weight:600;">Fabric:</span> <strong>{{ $item->fabric ?: '—' }}</strong></div>
                    <div><span style="color:#64748B;font-weight:600;">Fit:</span> <strong>{{ $item->fit ?: '—' }}</strong></div>
                    <div><span style="color:#64748B;font-weight:600;">Unit:</span> <strong>{{ $item->unit ?: 'pcs' }}</strong></div>
                    @if ($isForward)
                        <div><span style="color:#64748B;font-weight:600;">Forward Timeline:</span> <strong>{{ $item->forward_delivery_days ? $item->forward_delivery_days . ' Days' : '—' }}</strong></div>
                        <div><span style="color:#64748B;font-weight:600;">Forward Status:</span> <strong style="color:#D97706;">{{ $item->forward_status ? strtoupper(str_replace('_', ' ', $item->forward_status)) : 'ON PRODUCTION' }}</strong></div>
                    @endif
                    @if (!empty($item->insta_link))
                        <div style="grid-column:1 / -1;">
                            <span style="color:#64748B;font-weight:600;">Insta Video &amp; Photo:</span>
                            <a href="{{ $item->insta_link }}" target="_blank" rel="noopener" style="color:#1D4ED8;font-weight:700;text-decoration:underline;">Open Link</a>
                        </div>
                    @endif
                    @if (!empty($item->description))
                        <div style="grid-column:1 / -1;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;">
                            <div style="font-size:11px;color:#64748B;font-weight:700;margin-bottom:4px;">Item Detail</div>
                            <div style="font-size:12.5px;color:#0F172A;line-height:1.45;white-space:pre-line;">{{ $item->description }}</div>
                        </div>
                    @endif
                    <div style="grid-column:1 / -1;">
                        <span style="color:#64748B;font-weight:600;">Color(s):</span>
                        @if (! empty($colorList))
                            <span style="display:inline-flex;gap:6px;flex-wrap:wrap;vertical-align:middle;margin-left:4px;">
                                @foreach ($colorList as $col)
                                    <span style="padding:2px 9px;border-radius:999px;background:#F1F5F9;border:1px solid #E2E8F0;font-size:11.5px;font-weight:700;color:#0F172A;">{{ is_array($col) ? ($col['name'] ?? json_encode($col)) : $col }}</span>
                                @endforeach
                            </span>
                        @else
                            <strong>{{ $item->color ?: '—' }}</strong>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Assigned Distributor Stock (only quantity > 0) -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <h3 style="font-size:14.5px;font-weight:800;color:#0F172A;margin:0;">Assigned Distributor Stock</h3>
                    <span style="font-size:11.5px;font-weight:700;color:#16A34A;background:#ECFDF5;padding:3px 10px;border-radius:999px;">
                        Total: {{ number_format($activeDistStocks->sum('quantity')) }} pcs
                    </span>
                </div>
                @if ($activeDistStocks->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach ($activeDistStocks as $st)
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 12px;border-radius:10px;background:#F8FAFC;border:1px solid #E2E8F0;">
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#0F172A;">{{ $st->distributor?->name ?? 'Distributor' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $st->distributor?->distributor_code ?? '' }} {{ $st->distributor?->territory_name ? '• ' . $st->distributor->territory_name : '' }}</div>
                                </div>
                                <span style="background:#ECFDF5;color:#16A34A;border:1px solid #A7F3D0;border-radius:999px;padding:3px 11px;font-size:12px;font-weight:800;">
                                    {{ $st->quantity }} pcs
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12.5px;color:#94A3B8;padding:10px 0;">No distributor stock assigned yet.</div>
                @endif
            </div>

            <!-- Item Orders & Distributor-wise Sales Summary -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
                    <h3 style="font-size:14.5px;font-weight:800;color:#0F172A;margin:0;">Orders &amp; Distributor-wise Sales</h3>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <span style="font-size:11.5px;font-weight:700;color:#1D4ED8;background:#EFF6FF;padding:3px 10px;border-radius:999px;">
                            Orders: {{ number_format($orderStats['total_orders'] ?? 0) }}
                        </span>
                        <span style="font-size:11.5px;font-weight:700;color:#065F46;background:#ECFDF5;padding:3px 10px;border-radius:999px;">
                            Sold: {{ number_format($orderStats['total_sold_qty'] ?? 0) }} pcs
                        </span>
                    </div>
                </div>
                @if (isset($distributorSales) && $distributorSales->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach ($distributorSales as $sale)
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 12px;border-radius:10px;background:#F8FAFC;border:1px solid #E2E8F0;">
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#0F172A;">{{ $sale->distributor_name }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $sale->distributor_code ?? '' }} &bull; {{ $sale->delivered_orders }} delivered order(s)</div>
                                </div>
                                <span style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;border-radius:999px;padding:3px 11px;font-size:12px;font-weight:800;">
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
<style>
    @media (max-width: 900px) {
        .product-detail-grid { grid-template-columns: 1fr !important; }
    }
</style>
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
        el.style.borderColor = '#E2E8F0';
    });
    btn.style.borderColor = '#2563EB';
}
</script>
@endpush
