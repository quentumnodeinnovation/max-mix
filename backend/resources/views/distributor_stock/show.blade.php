@extends('layouts.app')

@section('title', $distributor->name . ' — ' . $item->name . ' Stock')
@section('breadcrumb', 'Distributor Stock / View')
@section('page_title', 'Distributor Stock Details')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Distributor Stock View Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">
                    {{ $distributor->name }}
                    <span style="font-size:13.5px;font-weight:600;color:#64748B;">&mdash; {{ $item->name }} ({{ $item->sku }})</span>
                </h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <a href="{{ route('inventory.products.show', $item) }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Factory Product View</a>
                <a href="{{ route('distributor-stock.index', ['distributor_id' => $distributor->id]) }}" class="btn btn-primary btn-sm" style="border-radius:2px;font-weight:700;">&larr; Back to Stock List</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $colorVariants = is_array($item->color_variant_items) ? $item->color_variant_items : [];
    $allPhotos = collect([$item->image_url])
        ->merge(collect($currentColors)->pluck('image_url'))
        ->merge(collect($colorVariants)->pluck('image_url'))
        ->filter()
        ->unique()
        ->values()
        ->all();
    $isForward = ($item->stock_type ?? 'ready') === 'forward';
    $statusBadgeStyle = function (string $st): string {
        $s = strtolower($st);
        if (in_array($s, ['delivered', 'completed', 'approved', 'confirmed'], true)) return 'background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;';
        if (in_array($s, ['dispatched', 'dispatch', 'invoiced'], true)) return 'background:#F0F9FF;color:#0369A1;border:1px solid #BAE6FD;';
        if (in_array($s, ['cancelled', 'returned', 'delayed', 'over_delayed', 'cancel_request'], true)) return 'background:#FEF2F2;color:#B91C1C;border:1px solid #FCA5A5;';
        return 'background:#FFFBEB;color:#B45309;border:1px solid #FCD34D;';
    };
@endphp

<style>
.dsv-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 16px;
}
.dsv-title {
    font-size: 13px;
    font-weight: 800;
    color: #0F172A;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.35px;
}
.dsv-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 2px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.dsv-kpi {
    background: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 9px 11px;
}
.dsv-kpi-lbl {
    font-size: 10px;
    font-weight: 800;
    color: #64748B;
    text-transform: uppercase;
}
.dsv-kpi-val {
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    margin-top: 2px;
}
.dsv-color-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    background: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
}
.dsv-swatch {
    width: 13px;
    height: 13px;
    border-radius: 2px;
    border: 1px solid rgba(15, 23, 42, 0.25);
    flex-shrink: 0;
    display: inline-block;
}
.dsv-sz-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 7px;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    border-radius: 2px;
    font-size: 11.5px;
    font-weight: 700;
    color: #334155;
}
.dsv-sz-pill b { color: #0F172A; }
@media (max-width: 900px) {
    .dsv-grid { grid-template-columns: 1fr !important; }
}
</style>

<div style="display:flex;flex-direction:column;gap:14px;">
    <div class="dsv-grid" style="display:grid;grid-template-columns:minmax(300px, 4fr) minmax(320px, 8fr);gap:14px;align-items:start;">
        <!-- Left: Distributor Card + Product Photos -->
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="dsv-card">
                <div style="font-size:10.5px;font-weight:800;color:#1D4ED8;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:4px;">Distributor</div>
                <div style="font-size:16px;font-weight:800;color:#0F172A;">{{ $distributor->name }}</div>
                <div style="font-size:12px;color:#64748B;margin-top:2px;">
                    {{ collect([$distributor->distributor_code, collect([$distributor->city, $distributor->state])->filter()->implode(', '), $distributor->phone])->filter()->implode(' • ') }}
                </div>
            </div>

            <div class="dsv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <h2 class="dsv-title">Color &amp; Product Photos</h2>
                    <span class="dsv-badge" style="background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;">{{ count($allPhotos) }} Photos</span>
                </div>
                @if (! empty($allPhotos))
                    <div style="border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;background:#F8FAFC;aspect-ratio:4/4;max-height:360px;">
                        <a id="dsvMainPhotoLink" href="{{ $allPhotos[0] }}" target="_blank" rel="noopener" style="display:block;width:100%;height:100%;">
                            <img id="dsvMainPhoto" src="{{ $allPhotos[0] }}" alt="{{ $item->name }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                        </a>
                    </div>
                    @if (count($allPhotos) > 1)
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;">
                            @foreach ($allPhotos as $idx => $url)
                                <button type="button" onclick="switchDsvPhoto(this)" data-url="{{ $url }}" class="dsv-thumb"
                                        style="padding:0;width:54px;height:54px;border:2px solid {{ $idx === 0 ? '#2563EB' : '#CBD5E1' }};border-radius:2px;overflow:hidden;background:#F8FAFC;cursor:pointer;">
                                    <img src="{{ $url }}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div style="padding:48px 16px;text-align:center;border:1px dashed #CBD5E1;border-radius:2px;color:#94A3B8;font-size:12px;">No photos available</div>
                @endif
            </div>
        </div>

        <!-- Right: Distributor's Own Color & Size Stock + History -->
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="dsv-card">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
                    <div>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <span class="dsv-badge" style="background:{{ $isForward ? '#FFFBEB' : '#EFF6FF' }};color:{{ $isForward ? '#B45309' : '#1D4ED8' }};border:1px solid {{ $isForward ? '#FCD34D' : '#BFDBFE' }};">
                                {{ $isForward ? 'Forward Stock' : 'Ready Stock' }}
                            </span>
                            <span class="dsv-badge" style="background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;">{{ $item->sku }}</span>
                        </div>
                        <h2 style="font-size:18px;font-weight:800;color:#0F172A;margin:8px 0 2px 0;">{{ $item->name }}</h2>
                        <div style="font-size:12px;color:#64748B;">Category: {{ $item->category ?: '—' }} &bull; Last Updated: {{ $stock?->updated_at?->format('d M Y, h:i A') ?? '—' }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:10px;font-weight:800;color:#64748B;text-transform:uppercase;">Wholesale Rate</div>
                        <div style="font-size:20px;font-weight:800;color:#1D4ED8;">₹{{ number_format($item->wholesale_price, 2) }}</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px;padding-top:14px;border-top:1px solid #E2E8F0;">
                    <div class="dsv-kpi">
                        <div class="dsv-kpi-lbl">Purchased (IN)</div>
                        <div class="dsv-kpi-val" style="color:#15803D;">{{ number_format($totalPurchased) }} pcs</div>
                    </div>
                    <div class="dsv-kpi">
                        <div class="dsv-kpi-lbl">Sold to Partners (OUT)</div>
                        <div class="dsv-kpi-val" style="color:#B45309;">{{ number_format($totalSold) }} pcs</div>
                    </div>
                    <div class="dsv-kpi" style="border-color:#93C5FD;background:#EFF6FF;">
                        <div class="dsv-kpi-lbl" style="color:#1D4ED8;">Current Balance</div>
                        <div class="dsv-kpi-val" style="color:#1D4ED8;">{{ number_format($currentQty) }} pcs</div>
                    </div>
                </div>
            </div>

            <!-- Current Stock Breakdown (Color & Size Wise with Photos) -->
            <div class="dsv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <h3 class="dsv-title">Available Stock — Color &amp; Size Wise</h3>
                    <span class="dsv-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;">{{ number_format($currentQty) }} pcs</span>
                </div>

                @if (! empty($sizeTotals))
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:8px 10px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:2px;margin-bottom:10px;">
                        <span style="font-size:10.5px;font-weight:800;color:#1E3A8A;text-transform:uppercase;">Size-Wise Total:</span>
                        @foreach ($sizeTotals as $sz => $sq)
                            <span style="padding:2px 7px;border-radius:2px;background:#FFFFFF;border:1px solid #93C5FD;font-size:11px;font-weight:700;color:#1E3A8A;">
                                {{ $sz }}: <strong style="color:#0F172A;">{{ $sq }} pcs</strong>
                            </span>
                        @endforeach
                    </div>
                @endif

                @if (! empty($currentColors))
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach ($currentColors as $cc)
                            @php $isHex = (bool) preg_match('/^#[0-9A-Fa-f]{3,8}$/', $cc['code'] ?? ''); @endphp
                            <div class="dsv-color-row">
                                <div style="display:inline-flex;align-items:center;gap:8px;min-width:140px;">
                                    @if (! empty($cc['image_url']))
                                        <img src="{{ $cc['image_url'] }}" alt="{{ $cc['color'] }}" style="width:40px;height:40px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;cursor:pointer;" onclick="setDsvMainPhoto(@js($cc['image_url']))">
                                    @endif
                                    @if ($isHex)
                                        <span class="dsv-swatch" style="background:{{ $cc['code'] }};"></span>
                                    @elseif (empty($cc['image_url']))
                                        <span class="dsv-swatch" style="background:#CBD5E1;"></span>
                                    @endif
                                    <span style="font-size:12.5px;font-weight:700;color:#0F172A;">{{ $cc['color'] }}</span>
                                </div>
                                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                    @foreach ($cc['sizes'] as $sz => $sq)
                                        <span class="dsv-sz-pill">{{ $sz }}: <b>{{ $sq }}</b></span>
                                    @endforeach
                                </div>
                                <span style="margin-left:auto;font-size:11.5px;font-weight:800;color:#1D4ED8;background:#EFF6FF;border:1px solid #BFDBFE;padding:2px 8px;border-radius:2px;">
                                    {{ $cc['total'] }} pcs
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12.5px;color:#64748B;padding:12px;border:1px dashed #CBD5E1;border-radius:2px;text-align:center;">No color/size split recorded yet.</div>
                @endif
            </div>

            <!-- Partner Sale History (OUT) -->
            <div class="dsv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <h3 class="dsv-title">Partner Sale History (OUT)</h3>
                    <span class="dsv-badge" style="background:#FFFBEB;color:#B45309;border:1px solid #FCD34D;">{{ $sales->count() }} Orders</span>
                </div>
                @if ($sales->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach ($sales as $s)
                            <div style="border:1px solid #CBD5E1;border-radius:2px;padding:10px 12px;background:#F8FAFC;display:flex;flex-direction:column;gap:6px;">
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                                    <div>
                                        <div style="font-size:13px;font-weight:800;color:#0F172A;">{{ $s['partner_name'] }}</div>
                                        <div style="font-size:11px;color:#64748B;">{{ collect([$s['partner_code'], $s['partner_city'], $s['partner_phone']])->filter()->implode(' • ') }}</div>
                                    </div>
                                    <span class="dsv-badge" style="{{ $statusBadgeStyle($s['status']) }}">{{ str_replace('_', ' ', $s['status']) }}</span>
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#334155;border-top:1px solid #E2E8F0;padding-top:6px;">
                                    <span><strong>{{ $s['order_number'] }}</strong> &bull; {{ $s['quantity'] }} pcs &bull; ₹{{ number_format($s['line_total'], 0) }}</span>
                                    <span style="font-size:11px;color:#64748B;">{{ $s['date'] }}</span>
                                </div>
                                @if ($s['courier_lr'] !== '')
                                    <div style="font-size:11px;color:#0369A1;font-weight:600;">{{ $s['courier_lr'] }}</div>
                                @endif
                                @if (! empty($s['colors']))
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                        @foreach ($s['colors'] as $sc)
                                            <span style="font-size:11px;background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;padding:2px 6px;font-weight:600;color:#0F172A;">
                                                {{ $sc['color'] }}:
                                                @foreach ($sc['sizes'] as $sz => $sq) {{ $sz }}({{ $sq }}) @endforeach
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($s['view_url'])
                                    <div style="text-align:right;"><a href="{{ $s['view_url'] }}" style="font-size:11px;font-weight:700;color:#1D4ED8;text-decoration:none;">View Order &rarr;</a></div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12.5px;color:#64748B;padding:12px;border:1px dashed #CBD5E1;border-radius:2px;text-align:center;">No partner sales for this product yet.</div>
                @endif
            </div>

            <!-- Purchase History (Factory IN) -->
            <div class="dsv-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <h3 class="dsv-title">Purchase History (Factory IN)</h3>
                    <span class="dsv-badge" style="background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;">{{ $purchases->count() }} POs</span>
                </div>
                @if ($purchases->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach ($purchases as $po)
                            <div style="border:1px solid #CBD5E1;border-radius:2px;padding:9px 12px;background:#F8FAFC;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                                <div>
                                    <div style="font-size:12.5px;font-weight:800;color:#0F172A;">{{ $po['purchase_number'] }} @if ($po['bill_number']) <span style="font-weight:600;color:#64748B;">({{ $po['bill_number'] }})</span> @endif</div>
                                    <div style="font-size:11px;color:#64748B;">+{{ $po['quantity'] }} pcs &bull; ₹{{ number_format($po['line_total'], 0) }} &bull; {{ $po['date'] }}</div>
                                </div>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <span class="dsv-badge" style="{{ $statusBadgeStyle($po['status']) }}">{{ $po['status'] }}</span>
                                    @if ($po['edit_url'])
                                        <a href="{{ $po['edit_url'] }}" class="btn btn-outline btn-sm" style="border-radius:2px;height:26px;padding:0 8px;font-size:11px;font-weight:700;">Open</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12.5px;color:#64748B;padding:12px;border:1px dashed #CBD5E1;border-radius:2px;text-align:center;">No purchase records found.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setDsvMainPhoto(url) {
    if (!url) return;
    const img = document.getElementById('dsvMainPhoto');
    const link = document.getElementById('dsvMainPhotoLink');
    if (img) img.src = url;
    if (link) link.href = url;
}
function switchDsvPhoto(btn) {
    const url = btn.getAttribute('data-url');
    setDsvMainPhoto(url);
    document.querySelectorAll('.dsv-thumb').forEach((el) => el.style.borderColor = '#CBD5E1');
    btn.style.borderColor = '#2563EB';
}
</script>
@endpush
