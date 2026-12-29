@extends('layouts.app')

@section('title', 'Product List')
@section('breadcrumb', 'Management / Product List')
@section('page_title', 'Product List')

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .enterprise-table-card,
.main-content .table-wrap-bordered,
.main-content .table-action-btn,
.main-content .btn,
.main-content input,
.main-content select,
.main-content .badge,
.prod-filter-panel,
.prod-autocomplete-menu {
    border-radius: 2px !important;
}
.main-wrapper,
.main-content {
    min-width: 0 !important;
    max-width: 100% !important;
}
.main-content {
    padding-top: 12px !important;
}
.prod-input {
    width: 100%;
    height: 36px;
    padding: 5px 10px;
    border: 1px solid #CBD5E1;
    border-radius: 2px !important;
    background: #FFFFFF;
    font-size: 13px;
    color: #0F172A;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.prod-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.prod-collapse-panel {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.prod-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.prod-autocomplete-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
    z-index: 1200;
    max-height: 250px;
    overflow-y: auto;
    display: none;
}
.prod-autocomplete-item {
    padding: 8px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.prod-autocomplete-item:hover {
    background: #F8FAFC;
}
.prod-autocomplete-item:last-child {
    border-bottom: none;
}
.main-content .table-wrap-bordered {
    display: block;
    width: 100%;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
}
.main-content .enterprise-table {
    min-width: 900px;
}
@keyframes prodShimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
.prod-skel-bar {
    height: 12px;
    border-radius: 2px;
    background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
    background-size: 200% 100%;
    animation: prodShimmer 1.2s ease-in-out infinite;
}
</style>
@endpush

@section('sub_header')
    @php
        $hasProdFilters = $search || $category || ($fabric ?? '') || ($style ?? '') || ($fit ?? '') || ($status ?? '') || ($stockType ?? '') || !empty($fromDate) || !empty($toDate);
    @endphp
    <section class="profile-sub-toolbar" aria-label="Product List Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Product List</h1>
            </div>

            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <button
                    type="button"
                    class="btn btn-sm {{ $hasProdFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="prodFilterToggleBtn"
                    aria-expanded="{{ $hasProdFilters ? 'true' : 'false' }}"
                    aria-controls="prodFilterPanel"
                    onclick="toggleProductFilterPanel()"
                    style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>

                <a href="{{ route('inventory.create') }}" class="btn btn-primary btn-sm" style="border-radius:2px;display:inline-flex;align-items:center;gap:5px;font-weight:700;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Add New Product</span>
                </a>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $hasProdFilters = $search || $category || ($fabric ?? '') || ($style ?? '') || ($fit ?? '') || ($status ?? '') || ($stockType ?? '') || !empty($fromDate) || !empty($toDate);
@endphp
<div style="display:flex;flex-direction:column;">

    <!-- Master-Style Collapsible Filter Panel -->
    <div id="prodFilterPanel"
         class="prod-collapse-panel prod-filter-panel {{ $hasProdFilters ? 'is-open' : '' }}"
         style="{{ $hasProdFilters ? 'max-height:600px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Products</span>
                <button type="button" onclick="toggleProductFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('inventory.index') }}" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(165px, 1fr));gap:10px;align-items:center;">
                <div style="position:relative;grid-column:span 2;min-width:220px;">
                    <input
                        type="search"
                        name="search"
                        id="prodSearchInput"
                        autocomplete="off"
                        class="prod-input"
                        placeholder="Search product name, SKU..."
                        aria-label="Search product name or SKU"
                        value="{{ $search }}"
                    >
                    <div id="prodSearchMenu" class="prod-autocomplete-menu"></div>
                </div>

                <select name="category" aria-label="Category" class="prod-input">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>

                <select name="fabric" aria-label="Fabric" class="prod-input">
                    <option value="">All Fabrics</option>
                    @foreach ($fabrics as $fab)
                        <option value="{{ $fab }}" {{ ($fabric ?? '') === $fab ? 'selected' : '' }}>{{ $fab }}</option>
                    @endforeach
                </select>

                <select name="style" aria-label="Style" class="prod-input">
                    <option value="">All Styles</option>
                    @foreach ($styles as $sty)
                        <option value="{{ $sty }}" {{ ($style ?? '') === $sty ? 'selected' : '' }}>{{ $sty }}</option>
                    @endforeach
                </select>

                <select name="fit" aria-label="Fit" class="prod-input">
                    <option value="">All Fits</option>
                    @foreach ($fits as $ft)
                        <option value="{{ $ft }}" {{ ($fit ?? '') === $ft ? 'selected' : '' }}>{{ $ft }}</option>
                    @endforeach
                </select>

                <select name="status" aria-label="Status" class="prod-input">
                    <option value="">All Status</option>
                    <option value="active" {{ ($status ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="draft" {{ ($status ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>

                <select name="stock_type" aria-label="Stock Type" class="prod-input">
                    <option value="">All Stock Types</option>
                    <option value="ready" {{ ($stockType ?? '') === 'ready' ? 'selected' : '' }}>Ready Stock</option>
                    <option value="forward" {{ ($stockType ?? '') === 'forward' ? 'selected' : '' }}>Forward Order</option>
                </select>

                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" title="From Date" aria-label="From Date" class="prod-input">
                <input type="date" name="to_date" value="{{ $toDate ?? '' }}" title="To Date" aria-label="To Date" class="prod-input">

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:36px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply</span>
                    </button>
                    @if ($hasProdFilters)
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm" style="height:36px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:10px 14px;border-radius:2px;font-weight:600;font-size:13px;margin-bottom:14px;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:10px 14px;border-radius:2px;font-size:13px;margin-bottom:14px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Enterprise Bordered Product Table Card -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="width:70px;">Photo</th>
                        <th style="min-width:210px;">Product &amp; SKU</th>
                        <th style="min-width:180px;">Category / Style / Fabric</th>
                        <th style="min-width:110px;">Price</th>
                        <th style="min-width:150px;">Factory Stock</th>
                        <th style="min-width:115px;">Status</th>
                        <th style="text-align:right;min-width:175px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="productTableBody">
                    @include('inventory._rows')
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="loadedCount">{{ $products->count() }}</strong> of <strong>{{ $products->total() }}</strong> products
            </div>

            <div class="table-preload-container" id="preloadControls">
                <div id="preloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 products...</span>
                </div>
            </div>

            <div id="allLoadedMsg" class="table-all-loaded-msg" style="{{ $products->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $products->total() }} products loaded &bull;</span>
            </div>
        </div>

        <div id="scrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>
<div id="prodToastContainer" style="position:fixed;top:20px;right:20px;z-index:10050;display:flex;flex-direction:column;gap:8px;pointer-events:none;"></div>

<!-- Right-Side Product History Drawer -->
<div id="prodHistoryDrawerBackdrop"
     style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);z-index:10040;opacity:0;transition:opacity 0.22s ease;"
     onclick="if(event.target===this) closeProductHistoryDrawer();">
    <aside id="prodHistoryDrawer"
           role="dialog"
           aria-modal="true"
           style="position:fixed;top:0;right:0;height:100vh;width:min(480px,100vw);background:#FFFFFF;border-left:1px solid #CBD5E1;box-shadow:-12px 0 40px rgba(15,23,42,0.22);display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.28s cubic-bezier(0.22,1,0.36,1);">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;gap:12px;flex-shrink:0;">
            <div id="phProdThumb" style="width:44px;height:44px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;overflow:hidden;display:grid;place-items:center;flex-shrink:0;"></div>
            <div style="min-width:0;flex:1;">
                <div id="phProdName" style="font-size:14.5px;font-weight:800;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Product History</div>
                <div id="phProdSku" style="font-size:11.5px;color:#64748B;margin-top:2px;">Loading...</div>
            </div>
            <button type="button" onclick="closeProductHistoryDrawer()" aria-label="Close"
                    style="width:28px;height:28px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;font-size:17px;line-height:1;cursor:pointer;flex-shrink:0;">&times;</button>
        </div>

        <div id="phDrawerBody" style="flex:1 1 auto;min-height:0;overflow-y:auto;padding:16px 18px;display:flex;flex-direction:column;gap:14px;">
            <div id="phLoader" style="padding:40px 10px;text-align:center;color:#64748B;font-size:13px;font-weight:600;">Loading history...</div>
            <div id="phContent" style="display:none;flex-direction:column;gap:14px;">
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
                    <div style="border:1px solid #CBD5E1;border-radius:2px;padding:9px 10px;background:#F8FAFC;">
                        <div style="font-size:10px;font-weight:700;color:#64748B;text-transform:uppercase;">Factory Stock</div>
                        <div id="phStockVal" style="font-size:15px;font-weight:800;color:#0F172A;margin-top:2px;">0 pcs</div>
                    </div>
                    <div style="border:1px solid #CBD5E1;border-radius:2px;padding:9px 10px;background:#F0F9FF;">
                        <div style="font-size:10px;font-weight:700;color:#0369A1;text-transform:uppercase;">Total Sent</div>
                        <div id="phSentVal" style="font-size:15px;font-weight:800;color:#0284C7;margin-top:2px;">0 pcs</div>
                    </div>
                    <div style="border:1px solid #CBD5E1;border-radius:2px;padding:9px 10px;background:#ECFDF5;">
                        <div style="font-size:10px;font-weight:700;color:#15803D;text-transform:uppercase;">Distributors</div>
                        <div id="phDistCount" style="font-size:15px;font-weight:800;color:#16A34A;margin-top:2px;">0</div>
                    </div>
                </div>

                <div style="border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;padding:9px 11px;display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:11.5px;">
                    <div>
                        <div style="font-weight:800;color:#0F172A;">Product First Added</div>
                        <div id="phCreatedAt" style="color:#475569;margin-top:1px;">—</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:10px;font-weight:700;color:#64748B;text-transform:uppercase;">Price</div>
                        <div id="phCreatedPrice" style="font-weight:800;color:#0F172A;">₹0</div>
                    </div>
                </div>

                <div id="phSummaryWrap" style="display:none;border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;">
                    <div style="background:#F8FAFC;border-bottom:1px solid #CBD5E1;padding:6px 10px;font-size:10.5px;font-weight:800;color:#334155;text-transform:uppercase;">Distributor-wise Total</div>
                    <table style="width:100%;border-collapse:collapse;font-size:12px;">
                        <tbody id="phSummaryBody"></tbody>
                    </table>
                </div>

                <div style="border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;">
                    <div style="background:#F8FAFC;border-bottom:1px solid #CBD5E1;padding:6px 10px;font-size:10.5px;font-weight:800;color:#334155;text-transform:uppercase;">Order &amp; Color Dispatch History</div>
                    <div id="phEntriesList" style="display:flex;flex-direction:column;"></div>
                </div>
            </div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
function closeProductHistoryDrawer() {
    const bd = document.getElementById('prodHistoryDrawerBackdrop');
    const dr = document.getElementById('prodHistoryDrawer');
    document.body.style.overflow = '';
    if (!bd || !dr) return;
    bd.style.opacity = '0';
    dr.style.transform = 'translateX(100%)';
    setTimeout(() => { bd.style.display = 'none'; }, 260);
}

async function openProductHistoryDrawer(btn) {
    const url = btn.getAttribute('data-history-url') || '';
    const pName = btn.getAttribute('data-product-name') || 'Product History';
    const bd = document.getElementById('prodHistoryDrawerBackdrop');
    const dr = document.getElementById('prodHistoryDrawer');
    if (!bd || !dr || !url) return;

    document.getElementById('phProdName').textContent = pName;
    document.getElementById('phProdSku').textContent = 'Loading history...';
    document.getElementById('phProdThumb').innerHTML = '';
    document.getElementById('phLoader').style.display = 'block';
    document.getElementById('phContent').style.display = 'none';

    document.body.style.overflow = 'hidden';
    bd.style.display = 'block';
    requestAnimationFrame(() => {
        bd.style.opacity = '1';
        dr.style.transform = 'translateX(0)';
    });

    try {
        const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        const prod = data.product || {};

        document.getElementById('phProdName').textContent = prod.name || pName;
        document.getElementById('phProdSku').textContent = prod.sku ? ('SKU: ' + prod.sku) : 'History Overview';
        document.getElementById('phProdThumb').innerHTML = prod.image_url
            ? '<img src="' + escProdHtml(prod.image_url) + '" style="width:44px;height:44px;object-fit:cover;display:block;">'
            : '<span style="font-size:10px;font-weight:700;color:#94A3B8;">SKU</span>';

        document.getElementById('phStockVal').textContent = (prod.factory_stock ?? 0) + ' pcs';
        document.getElementById('phSentVal').textContent = (data.total_dispatched_pcs ?? 0) + ' pcs';
        document.getElementById('phDistCount').textContent = String(data.distributor_count ?? 0);
        const createdEl = document.getElementById('phCreatedAt');
        if (createdEl) createdEl.textContent = (prod.created_at || '—') + ' • Status: ' + (prod.is_active ? 'Active' : 'Draft');
        const priceEl = document.getElementById('phCreatedPrice');
        if (priceEl) priceEl.textContent = '₹' + Math.round(prod.wholesale_price || 0).toLocaleString('en-IN');

        const sumList = Array.isArray(data.distributor_summary) ? data.distributor_summary : [];
        const sumWrap = document.getElementById('phSummaryWrap');
        const sumBody = document.getElementById('phSummaryBody');
        if (sumList.length > 0) {
            sumBody.innerHTML = sumList.map((d) =>
                '<tr style="border-bottom:1px solid #F1F5F9;">' +
                '<td style="padding:7px 10px;"><strong>' + escProdHtml(d.name) + '</strong>' + (d.code ? ' <span style="color:#64748B;font-size:11px;">(' + escProdHtml(d.code) + ')</span>' : '') + '</td>' +
                '<td style="padding:7px 10px;text-align:right;font-weight:800;color:#0284C7;white-space:nowrap;">' + d.total_qty + ' pcs</td>' +
                '</tr>'
            ).join('');
            sumWrap.style.display = 'block';
        } else {
            sumWrap.style.display = 'none';
        }

        const entries = Array.isArray(data.entries) ? data.entries : [];
        const listEl = document.getElementById('phEntriesList');
        if (!entries.length) {
            listEl.innerHTML = '<div style="padding:20px;text-align:center;color:#64748B;font-size:12.5px;">No distributor orders found for this product yet.</div>';
        } else {
            listEl.innerHTML = entries.map((e) => {
                const isCancel = e.status_key === 'cancelled';
                const stBg = isCancel ? '#FEF2F2' : (e.status_key === 'delivered' ? '#ECFDF5' : '#EFF6FF');
                const stFg = isCancel ? '#DC2626' : (e.status_key === 'delivered' ? '#16A34A' : '#1D4ED8');
                const bdHtml = (Array.isArray(e.breakdowns) && e.breakdowns.length)
                    ? '<div style="margin-top:5px;display:flex;flex-wrap:wrap;gap:4px;">' + e.breakdowns.map((b) =>
                        '<span style="font-size:10px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:2px 6px;color:#334155;font-weight:600;">' + escProdHtml(b) + '</span>'
                    ).join('') + '</div>'
                    : '';
                return '<div style="padding:10px 12px;border-bottom:1px solid #E2E8F0;">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">' +
                        '<div style="font-weight:800;font-size:12.5px;color:#0F172A;">' + escProdHtml(e.distributor_name) + (e.distributor_code ? ' <span style="font-size:10.5px;color:#64748B;font-weight:600;">(' + escProdHtml(e.distributor_code) + ')</span>' : '') + '</div>' +
                        '<span style="font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;background:' + stBg + ';color:' + stFg + ';border:1px solid ' + stFg + ';">' + escProdHtml(e.status) + '</span>' +
                    '</div>' +
                    '<div style="display:flex;justify-content:space-between;font-size:11px;color:#64748B;margin-top:3px;">' +
                        '<span>' + escProdHtml(e.purchase_number) + ' • ' + escProdHtml(e.date) + '</span>' +
                        '<strong style="color:#0F172A;">' + e.qty + ' pcs</strong>' +
                    '</div>' +
                    bdHtml +
                '</div>';
            }).join('');
        }

        document.getElementById('phLoader').style.display = 'none';
        document.getElementById('phContent').style.display = 'flex';
    } catch (err) {
        document.getElementById('phLoader').innerHTML = '<span style="color:#DC2626;">Failed to load history.</span>';
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const bd = document.getElementById('prodHistoryDrawerBackdrop');
        if (bd && bd.style.display === 'block') closeProductHistoryDrawer();
    }
});

function showProdToast(message, isError = false) {
    const container = document.getElementById('prodToastContainer');
    if (!container || !message) return;
    const toast = document.createElement('div');
    toast.style.cssText =
        'pointer-events:auto;min-width:240px;max-width:360px;padding:11px 15px;border-radius:2px;' +
        'background:' + (isError ? '#FEF2F2' : '#0F172A') + ';' +
        'color:' + (isError ? '#991B1B' : '#FFFFFF') + ';' +
        'border-left:4px solid ' + (isError ? '#DC2626' : '#16A34A') + ';' +
        'box-shadow:0 10px 25px rgba(15,23,42,0.22);font-size:12.5px;font-weight:600;';
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3200);
}

function applyProdStatusStyle(sel, isActive) {
    const fg = isActive ? '#16A34A' : '#B45309';
    const bg = isActive ? '#ECFDF5' : '#FEF3C7';
    sel.style.borderColor = fg;
    sel.style.background = bg;
    sel.style.color = fg;
    sel.value = isActive ? '1' : '0';
    sel.setAttribute('data-current', isActive ? '1' : '0');
    const id = sel.getAttribute('data-product-id');
    const chevron = id ? document.getElementById('prodStatusChevron-' + id) : null;
    if (chevron) chevron.setAttribute('stroke', fg);
}

async function handleProductStatusChange(sel) {
    const url = sel.getAttribute('data-url') || '';
    const prev = sel.getAttribute('data-current') === '1';
    const next = sel.value === '1';
    if (!url || prev === next) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const fd = new FormData();
    fd.append('_token', csrf);
    fd.append('_method', 'PATCH');
    fd.append('is_active', next ? '1' : '0');

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            applyProdStatusStyle(sel, prev);
            showProdToast(data?.message || 'Could not update status.', true);
            return;
        }
        applyProdStatusStyle(sel, !!data.is_active);
        showProdToast(data.message || 'Product status updated.');
    } catch (_) {
        applyProdStatusStyle(sel, prev);
        showProdToast('Network error while updating status.', true);
    }
}

function toggleProductFilterPanel(forceState) {
    const panel = document.getElementById('prodFilterPanel');
    const btn = document.getElementById('prodFilterToggleBtn');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    if (shouldOpen) {
        panel.classList.add('is-open');
        panel.style.maxHeight = (panel.scrollHeight + 280) + 'px';
    } else {
        panel.style.maxHeight = panel.scrollHeight + 'px';
        requestAnimationFrame(() => {
            panel.classList.remove('is-open');
            panel.style.maxHeight = '0px';
        });
    }
    if (btn) {
        btn.classList.toggle('btn-primary', shouldOpen);
        btn.classList.toggle('btn-outline', !shouldOpen);
        btn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
    }
}

function escProdHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', () => {
    // AJAX Product Name / SKU Autocomplete
    const sInput = document.getElementById('prodSearchInput');
    const sMenu = document.getElementById('prodSearchMenu');
    let sTimer = null;

    if (sInput && sMenu) {
        sInput.addEventListener('input', () => {
            const q = sInput.value.trim();
            clearTimeout(sTimer);
            if (q.length < 1) {
                sMenu.style.display = 'none';
                sMenu.innerHTML = '';
                return;
            }
            sTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("inventory.index") }}?product_autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    sMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No exact match — click Apply for related search.</div>'
                        : items.map((p) => {
                            const sub = [p.sku, p.category, p.status].filter(Boolean).join(' • ');
                            return '<div class="prod-autocomplete-item" data-pick="' + escProdHtml(p.name) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escProdHtml(p.name) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escProdHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    sMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });
        sMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.prod-autocomplete-item');
            if (!item) return;
            sInput.value = item.getAttribute('data-pick') || '';
            sMenu.style.display = 'none';
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#prodSearchInput') && !e.target.closest('#prodSearchMenu')) {
                sMenu.style.display = 'none';
            }
        });
    }

    // 20-Item Infinite Scroll with Skeleton Rows
    let currentPage = {{ (int) $products->currentPage() }};
    let hasMore = {{ $products->hasMorePages() ? 'true' : 'false' }};
    let isLoading = false;

    const preloadSpinner = document.getElementById('preloadSpinner');
    const tableBody = document.getElementById('productTableBody');
    const loadedCount = document.getElementById('loadedCount');
    const allLoadedMsg = document.getElementById('allLoadedMsg');
    const scrollSentinel = document.getElementById('scrollSentinel');

    const appendSkeletons = () => {
        const frag = document.createDocumentFragment();
        for (let i = 0; i < 3; i++) {
            const tr = document.createElement('tr');
            tr.className = 'prod-skeleton-row';
            tr.innerHTML =
                '<td><div class="prod-skel-bar" style="width:44px;height:44px;"></div></td>' +
                '<td><div class="prod-skel-bar" style="width:78%;"></div></td>' +
                '<td><div class="prod-skel-bar" style="width:72%;"></div></td>' +
                '<td><div class="prod-skel-bar" style="width:55%;"></div></td>' +
                '<td><div class="prod-skel-bar" style="width:65%;"></div></td>' +
                '<td><div class="prod-skel-bar" style="width:68%;height:26px;"></div></td>' +
                '<td><div class="prod-skel-bar" style="width:75%;margin-left:auto;"></div></td>';
            frag.appendChild(tr);
        }
        tableBody.appendChild(frag);
    };

    const removeSkeletons = () => {
        tableBody.querySelectorAll('tr.prod-skeleton-row').forEach((r) => r.remove());
    };

    const loadNextBatch = async () => {
        if (!hasMore || isLoading || !tableBody) return;
        isLoading = true;
        if (preloadSpinner) preloadSpinner.style.display = 'inline-flex';
        appendSkeletons();

        const url = new URL(window.location.href);
        url.searchParams.set('page', String(currentPage + 1));

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Network error');
            const data = await response.json();
            removeSkeletons();
            if (data.html) {
                const temp = document.createElement('tbody');
                temp.innerHTML = data.html;
                Array.from(temp.querySelectorAll('tr')).forEach(row => {
                    row.classList.add('just-loaded');
                    tableBody.appendChild(row);
                });
                currentPage = data.current_page;
                hasMore = !!data.has_more;
                if (loadedCount) {
                    loadedCount.textContent = tableBody.querySelectorAll('tr.product-table-row').length;
                }
                if (!hasMore && allLoadedMsg) {
                    allLoadedMsg.style.display = 'flex';
                }
            }
        } catch (err) {
            removeSkeletons();
            console.error('Failed to preload products:', err);
        } finally {
            isLoading = false;
            if (preloadSpinner) preloadSpinner.style.display = 'none';
        }
    };

    if ('IntersectionObserver' in window && scrollSentinel) {
        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && hasMore && !isLoading) {
                loadNextBatch();
            }
        }, { root: null, rootMargin: '250px', threshold: 0.1 });
        observer.observe(scrollSentinel);
    }

    window.addEventListener('scroll', () => {
        if (!hasMore || isLoading) return;
        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 260) {
            loadNextBatch();
        }
    }, { passive: true });
});
</script>
@endpush
