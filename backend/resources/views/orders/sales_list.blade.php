@extends('layouts.app')

@section('title', 'Distributor Sales List')
@section('breadcrumb', 'Management / Distributor Sale / Distributor Sales List')
@section('page_title', 'Distributor Sales List')

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .card,
.main-content .enterprise-table-card,
.main-content .table-wrap-bordered,
.main-content .table-action-btn,
.main-content .btn,
.main-content input,
.main-content select,
.main-content .badge,
#salesFilterDrawer,
#salesPoDropdown,
#salesDistDropdown {
    border-radius: 2px !important;
}
#salesFilterDrawer {
    position: relative;
    z-index: 60;
}
#salesPoDropdown,
#salesDistDropdown {
    min-width: 280px;
    width: max(100%, 280px);
    max-width: min(380px, 90vw);
    overflow-x: hidden;
}
.main-content .enterprise-table-card {
    position: relative;
    z-index: 1;
}
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Distributor Sales Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Distributor Sales List</h1>
            </div>
            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-outline btn-sm filter-toggle-btn {{ (request('po_number') || request('from_date') || request('to_date') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0) ? 'is-active' : '' }}"
                    id="salesFilterToggleBtn"
                    aria-expanded="{{ (request('po_number') || request('from_date') || request('to_date') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0) ? 'true' : 'false' }}"
                    aria-controls="salesFilterDrawer"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters</span>
                </button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">Order List</a>
            </div>
        </div>

        <div class="filter-drawer {{ (request('po_number') || request('from_date') || request('to_date') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0) ? 'is-open' : '' }}" id="salesFilterDrawer" style="overflow:visible !important;">
            <form method="GET" action="{{ route('orders.sales-list') }}" class="filter-drawer-form">
                <div class="filter-fields-row" style="flex-wrap:wrap;align-items:center;">
                    <!-- 1. PO Number Search with Live Suggestions -->
                    <div class="filter-input-wrap" style="max-width:215px;position:relative;">
                        <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>
                        <input
                            type="search"
                            name="po_number"
                            id="salesPoSearchInput"
                            autocomplete="off"
                            class="form-control"
                            placeholder="Search PO Number..."
                            value="{{ $poNumber ?? '' }}"
                            onfocus="onSalesPoFocus()"
                            oninput="onSalesPoInput()"
                        >
                        <div id="salesPoDropdown"
                             style="display:none;position:absolute;left:0;top:calc(100% + 4px);z-index:1200;background:#fff;border:1px solid #CBD5E1;border-radius:2px;box-shadow:0 12px 28px rgba(15,23,42,0.16);max-height:240px;overflow-y:auto;"></div>
                    </div>

                    <!-- 2. Distributor Live Search Dropdown -->
                    @php
                        $selectedDistObj = $distributorId > 0 ? $distributors->firstWhere('id', $distributorId) : null;
                        $selectedDistLabel = $selectedDistObj
                            ? trim($selectedDistObj->name . ($selectedDistObj->distributor_code ? " ({$selectedDistObj->distributor_code})" : ''))
                            : '';
                    @endphp
                    <div style="position:relative;min-width:225px;">
                        <input type="hidden" name="distributor_id" id="salesDistIdInput" value="{{ $distributorId > 0 ? $distributorId : 0 }}">
                        <div style="position:relative;">
                            <input type="text"
                                   id="salesDistSearchInput"
                                   class="form-control"
                                   autocomplete="off"
                                   value="{{ $selectedDistLabel }}"
                                   placeholder="Distributor name, phone, address..."
                                   style="width:100%;padding-right:30px;background:#fff;"
                                   onfocus="onSalesDistFocus()"
                                   oninput="onSalesDistInput()">
                            <button type="button"
                                    id="salesDistClearBtn"
                                    onclick="clearSalesDist()"
                                    title="All Distributors"
                                    style="display:{{ $selectedDistLabel ? 'block' : 'none' }};position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:20px;height:20px;border-radius:2px;cursor:pointer;font-size:12px;line-height:1;">&times;</button>
                        </div>
                        <div id="salesDistDropdown"
                             style="display:none;position:absolute;left:0;top:calc(100% + 4px);z-index:1200;background:#fff;border:1px solid #CBD5E1;border-radius:2px;box-shadow:0 12px 28px rgba(15,23,42,0.16);max-height:240px;overflow-y:auto;"></div>
                    </div>

                    <!-- 3. Date Range -->
                    <div style="display:flex;align-items:center;gap:6px;">
                        <input type="date"
                               name="from_date"
                               class="form-control"
                               title="From Date"
                               value="{{ $fromDate ?? '' }}"
                               style="width:148px;background:#fff;">
                        <span style="font-size:12px;color:#64748B;font-weight:700;">to</span>
                        <input type="date"
                               name="to_date"
                               class="form-control"
                               title="To Date"
                               value="{{ $toDate ?? '' }}"
                               style="width:148px;background:#fff;">
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        @if (request('po_number') || request('from_date') || request('to_date') || $distributorId > 0)
                            <a href="{{ route('orders.sales-list') }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    <!-- Sales Summary KPIs (Delivered Only, Dynamic with Filters) -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(170px, 1fr));gap:12px;">
        <div class="card" style="background:#fff;border:1px solid #CBD5E1;border-radius:2px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Total Sales Order</div>
            <div style="font-size:22px;font-weight:800;color:#0F172A;margin-top:4px;">{{ number_format($stats['total_sales']) }}</div>
        </div>
        <div class="card" style="background:#fff;border:1px solid #CBD5E1;border-radius:2px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Total Sales Revenue</div>
            <div style="font-size:22px;font-weight:800;color:#1D4ED8;margin-top:4px;">₹{{ number_format($stats['total_revenue'], 0) }}</div>
        </div>
        <div class="card" style="background:#fff;border:1px solid #CBD5E1;border-radius:2px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Total Qty</div>
            <div style="font-size:22px;font-weight:800;color:#0F172A;margin-top:4px;">{{ number_format($stats['total_pieces']) }} pcs</div>
        </div>
        <div class="card" style="background:#ECFDF5;border:1px solid #86EFAC;border-radius:2px;padding:14px;">
            <div style="font-size:12px;color:#047857;font-weight:600;">Profit</div>
            <div style="font-size:22px;font-weight:800;color:#065F46;margin-top:4px;">₹{{ number_format($stats['total_profit'], 0) }}</div>
        </div>
    </div>

    <!-- Enterprise Bordered Sales Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:150px;">PO Number</th>
                        <th style="min-width:190px;">Partner Shop</th>
                        <th style="min-width:160px;">Distributor</th>
                        <th style="min-width:130px;">Items / Pcs</th>
                        <th style="min-width:110px;">Amount</th>
                        <th style="min-width:105px;">Profit</th>
                        <th style="min-width:140px;">Status &amp; Remark</th>
                        <th style="min-width:110px;">Date</th>
                        <th style="text-align:right;min-width:150px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="salesTableBody">
                    @include('orders._rows', ['orders' => $orders, 'showProfit' => true])
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="salesLoadedCount">{{ $orders->count() }}</strong> of <strong>{{ $orders->total() }}</strong> orders
            </div>

            <div class="table-preload-container" id="salesPreloadControls">
                <div id="salesPreloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 orders...</span>
                </div>
            </div>

            <div id="salesAllLoadedMsg" class="table-all-loaded-msg" style="{{ $orders->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $orders->total() }} orders loaded &bull;</span>
            </div>
        </div>

        <div id="salesScrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>
@include('orders._tracking_modal')
@endsection

@push('scripts')
<script>
const SALES_PO_SEARCH_URL = @json(route('orders.po-search'));
let salesPoTimer = null;
let salesPoAbort = null;
let salesPoInit = false;

function onSalesPoFocus() {
    if (!salesPoInit) {
        fetchSalesPoSuggestions((document.getElementById('salesPoSearchInput')?.value || '').trim());
    } else {
        const dd = document.getElementById('salesPoDropdown');
        if (dd) dd.style.display = 'block';
    }
}

function onSalesPoInput() {
    const q = (document.getElementById('salesPoSearchInput')?.value || '').trim();
    clearTimeout(salesPoTimer);
    salesPoTimer = setTimeout(() => fetchSalesPoSuggestions(q), 220);
}

async function fetchSalesPoSuggestions(q) {
    const dd = document.getElementById('salesPoDropdown');
    if (!dd) return;
    if (salesPoAbort) salesPoAbort.abort();
    salesPoAbort = new AbortController();
    salesPoInit = true;
    dd.innerHTML = '<div style="padding:10px 12px;text-align:center;font-size:12px;color:#64748B;font-weight:600;">Searching PO...</div>';
    dd.style.display = 'block';

    try {
        const url = new URL(SALES_PO_SEARCH_URL, window.location.origin);
        url.searchParams.set('q', q);
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, signal: salesPoAbort.signal });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        const items = Array.isArray(data.items) ? data.items : [];
        dd.innerHTML = '';

        if (!items.length) {
            dd.innerHTML = '<div style="padding:10px 12px;text-align:center;font-size:12px;color:#64748B;">No matching PO found.</div>';
            return;
        }

        items.forEach((o) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.style.cssText = 'width:100%;border:0;border-bottom:1px solid #F1F5F9;background:#fff;padding:8px 12px;display:flex;flex-direction:column;align-items:flex-start;text-align:left;cursor:pointer;';
            btn.onmouseenter = () => { btn.style.background = '#F0F9FF'; };
            btn.onmouseleave = () => { btn.style.background = '#fff'; };
            btn.onclick = () => {
                document.getElementById('salesPoSearchInput').value = o.order_number;
                dd.style.display = 'none';
            };
            const top = document.createElement('div');
            top.style.cssText = 'width:100%;display:flex;justify-content:space-between;gap:8px;font-size:12.5px;font-weight:700;color:#0F172A;';
            const poSpan = document.createElement('span');
            poSpan.textContent = o.order_number;
            const amtSpan = document.createElement('span');
            amtSpan.style.color = '#1D4ED8';
            amtSpan.textContent = '₹' + Math.round(o.amount || 0);
            top.appendChild(poSpan);
            top.appendChild(amtSpan);

            const meta = document.createElement('div');
            meta.style.cssText = 'font-size:11px;color:#64748B;margin-top:1px;';
            meta.textContent = [o.distributor, o.shop, o.status, o.date].filter(Boolean).join(' • ');

            btn.appendChild(top);
            btn.appendChild(meta);
            dd.appendChild(btn);
        });
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        dd.innerHTML = '<div style="padding:10px 12px;text-align:center;font-size:12px;color:#DC2626;">Failed to load suggestions.</div>';
    }
}

const SALES_DIST_SEARCH_URL = @json(route('inventory.distributors-search'));
let salesDistPage = 1;
let salesDistHasMore = true;
let salesDistLoading = false;
let salesDistInit = false;
let salesDistQuery = '';
let salesDistTimer = null;
let salesDistAbort = null;

function onSalesDistFocus() {
    const dd = document.getElementById('salesDistDropdown');
    if (!dd) return;
    if (!salesDistInit) {
        fetchSalesDistPage({ reset: true, query: (document.getElementById('salesDistSearchInput').value || '').trim() });
    } else {
        dd.style.display = 'block';
    }
}

function onSalesDistInput() {
    document.getElementById('salesDistIdInput').value = '0';
    const q = (document.getElementById('salesDistSearchInput').value || '').trim();
    document.getElementById('salesDistClearBtn').style.display = q ? 'block' : 'none';
    clearTimeout(salesDistTimer);
    salesDistTimer = setTimeout(() => {
        fetchSalesDistPage({ reset: true, query: q });
    }, 250);
}

function clearSalesDist() {
    document.getElementById('salesDistIdInput').value = '0';
    document.getElementById('salesDistSearchInput').value = '';
    document.getElementById('salesDistClearBtn').style.display = 'none';
    document.getElementById('salesDistDropdown').style.display = 'none';
}

function appendSalesDistStatus(dd, text, id) {
    const old = id ? dd.querySelector('#' + id) : null;
    if (old) old.remove();
    const row = document.createElement('div');
    if (id) row.id = id;
    row.style.cssText = 'padding:10px 12px;text-align:center;font-size:12px;color:#64748B;font-weight:600;';
    row.textContent = text;
    dd.appendChild(row);
}

function renderSalesDistRow(d) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.style.cssText = 'width:100%;border:0;border-bottom:1px solid #F1F5F9;background:#fff;padding:9px 12px;display:flex;flex-direction:column;align-items:flex-start;text-align:left;cursor:pointer;transition:background 0.12s;';
    btn.onmouseenter = () => { btn.style.background = '#F0F9FF'; };
    btn.onmouseleave = () => { btn.style.background = '#fff'; };
    btn.onclick = () => {
        document.getElementById('salesDistIdInput').value = d.id;
        document.getElementById('salesDistSearchInput').value = d.name + (d.code ? ' (' + d.code + ')' : '');
        document.getElementById('salesDistClearBtn').style.display = 'block';
        document.getElementById('salesDistDropdown').style.display = 'none';
    };

    const nameDiv = document.createElement('div');
    nameDiv.style.cssText = 'font-size:13px;font-weight:700;color:#0F172A;';
    nameDiv.textContent = d.name + (d.code ? ' (' + d.code + ')' : '');

    const metaDiv = document.createElement('div');
    metaDiv.style.cssText = 'font-size:11px;color:#64748B;margin-top:2px;';
    metaDiv.textContent = [d.phone, d.address || d.city || d.territory].filter(Boolean).join(' • ');

    btn.appendChild(nameDiv);
    btn.appendChild(metaDiv);
    return btn;
}

async function fetchSalesDistPage({ reset = false, query = '' } = {}) {
    const dd = document.getElementById('salesDistDropdown');
    if (!dd) return;

    if (reset) {
        if (salesDistAbort) salesDistAbort.abort();
        salesDistPage = 1;
        salesDistHasMore = true;
        salesDistQuery = query;
        dd.innerHTML = '';
        appendSalesDistStatus(dd, 'Loading distributors...', 'salesDistLoadingRow');
        dd.style.display = 'block';
    } else {
        if (salesDistLoading || !salesDistHasMore) return;
        appendSalesDistStatus(dd, 'Loading more...', 'salesDistLoadingRow');
    }

    salesDistLoading = true;
    salesDistInit = true;
    salesDistAbort = new AbortController();

    try {
        const url = new URL(SALES_DIST_SEARCH_URL, window.location.origin);
        url.searchParams.set('q', salesDistQuery);
        url.searchParams.set('page', String(salesDistPage));
        url.searchParams.set('per_page', '10');

        const res = await fetch(url.toString(), {
            headers: { 'Accept': 'application/json' },
            signal: salesDistAbort.signal,
        });
        if (!res.ok) throw new Error('Request failed');
        const data = await res.json();

        const loader = dd.querySelector('#salesDistLoadingRow');
        if (loader) loader.remove();
        if (reset) dd.innerHTML = '';

        const items = Array.isArray(data.items) ? data.items : [];
        if (reset && !items.length) {
            appendSalesDistStatus(dd, 'No matching distributors found.', 'salesDistEmptyRow');
        } else {
            items.forEach((d) => dd.appendChild(renderSalesDistRow(d)));
        }

        salesDistHasMore = !!data.has_more;
        salesDistPage = (data.current_page || salesDistPage) + 1;
        if (!salesDistHasMore && (items.length || !reset)) {
            appendSalesDistStatus(dd, 'All matching distributors loaded.', 'salesDistEndRow');
        }
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        const loader = dd.querySelector('#salesDistLoadingRow');
        if (loader) loader.remove();
        appendSalesDistStatus(dd, 'Failed to load distributors.', 'salesDistErrorRow');
    } finally {
        salesDistLoading = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('salesFilterToggleBtn');
    const drawer = document.getElementById('salesFilterDrawer');
    if (btn && drawer) {
        btn.addEventListener('click', () => {
            const isOpen = drawer.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    const dd = document.getElementById('salesDistDropdown');
    if (dd) {
        dd.addEventListener('scroll', () => {
            if (!salesDistLoading && salesDistHasMore && dd.scrollTop + dd.clientHeight >= dd.scrollHeight - 36) {
                fetchSalesDistPage({ reset: false, query: salesDistQuery });
            }
        });
    }

    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('salesDistSearchInput')?.closest('div')?.parentElement;
        if (dd && wrap && !wrap.contains(e.target)) {
            dd.style.display = 'none';
        }
        const poDd = document.getElementById('salesPoDropdown');
        const poWrap = document.getElementById('salesPoSearchInput')?.parentElement;
        if (poDd && poWrap && !poWrap.contains(e.target)) {
            poDd.style.display = 'none';
        }
    });

    // Infinite scroll (20 orders per batch, matching Product List)
    let salesCurrentPage = {{ (int) $orders->currentPage() }};
    let salesHasMore = {{ $orders->hasMorePages() ? 'true' : 'false' }};
    let salesIsLoading = false;
    const salesTbody = document.getElementById('salesTableBody');
    const salesLoadedCount = document.getElementById('salesLoadedCount');
    const salesSpinner = document.getElementById('salesPreloadSpinner');
    const salesAllLoaded = document.getElementById('salesAllLoadedMsg');
    const salesSentinel = document.getElementById('salesScrollSentinel');

    const loadNextSalesBatch = async () => {
        if (!salesHasMore || salesIsLoading || !salesTbody) return;
        salesIsLoading = true;
        if (salesSpinner) salesSpinner.style.display = 'inline-flex';

        const url = new URL(window.location.href);
        url.searchParams.set('page', String(salesCurrentPage + 1));

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            if (!response.ok) throw new Error('Network error');
            const data = await response.json();
            if (data.html) {
                const temp = document.createElement('tbody');
                temp.innerHTML = data.html;
                Array.from(temp.querySelectorAll('tr')).forEach((row) => {
                    row.classList.add('just-loaded');
                    salesTbody.appendChild(row);
                });
                salesCurrentPage = data.current_page;
                salesHasMore = !!data.has_more;
                if (salesLoadedCount) {
                    salesLoadedCount.textContent = salesTbody.querySelectorAll('tr.order-table-row').length;
                }
                if (!salesHasMore && salesAllLoaded) {
                    salesAllLoaded.style.display = 'flex';
                }
            }
        } catch (err) {
            console.error('Failed to preload orders:', err);
        } finally {
            salesIsLoading = false;
            if (salesSpinner) salesSpinner.style.display = 'none';
        }
    };

    if ('IntersectionObserver' in window && salesSentinel) {
        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && salesHasMore && !salesIsLoading) {
                loadNextSalesBatch();
            }
        }, { root: null, rootMargin: '250px', threshold: 0.1 });
        observer.observe(salesSentinel);
    }
});
</script>
@endpush
