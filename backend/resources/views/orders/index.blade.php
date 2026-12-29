@extends('layouts.app')

@section('title', 'Order List')
@section('breadcrumb', 'Management / Order / List')
@section('page_title', 'Partner Order List')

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
.om-filter-panel,
.om-autocomplete-menu {
    border-radius: 2px !important;
}
.om-input {
    width: 100%;
    height: 38px;
    padding: 6px 10px;
    border: 1px solid #CBD5E1;
    border-radius: 2px !important;
    background: #FFFFFF;
    font-size: 13px;
    color: #0F172A;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.om-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.om-collapse-panel {
    position: relative;
    z-index: 60;
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.main-content .enterprise-table-card {
    position: relative;
    z-index: 1;
}
.om-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.om-autocomplete-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    min-width: 290px;
    width: max(100%, 290px);
    max-width: min(380px, 90vw);
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
    z-index: 1200;
    max-height: 260px;
    overflow-y: auto;
    overflow-x: hidden;
    display: none;
}
.om-autocomplete-item {
    padding: 8px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.om-autocomplete-item > div { min-width: 0; flex: 1; }
.om-autocomplete-item > span { flex-shrink: 0; white-space: nowrap; }
.om-autocomplete-item:hover {
    background: #F8FAFC;
}
.om-autocomplete-item:last-child {
    border-bottom: none;
}
.main-wrapper,
.main-content {
    min-width: 0 !important;
    max-width: 100% !important;
}
.main-content {
    padding-top: 12px !important;
}
.main-content .table-wrap-bordered {
    display: block;
    width: 100%;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
}
.main-content .enterprise-table {
    min-width: 920px;
}
@media (max-width: 1100px) {
    #orderFilterPanel form {
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) !important;
    }
}
</style>
@endpush

@section('sub_header')
    @php
        $hasOrderFilters = request('search') || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date');
        $ordTabTitle = match (strtolower((string) request('status', 'all'))) {
            'not_approved' => 'Pending / Not Approved',
            'pending' => 'Pending Orders',
            'approved' => 'Approved Orders',
            'hold' => 'Hold Orders',
            'dispatched', 'dispatch' => 'Dispatched Orders',
            'delivered' => 'Delivered Orders',
            'cancelled' => 'Cancelled Orders',
            'cancel_request' => 'Cancel Requests',
            default => 'All Partner Orders',
        };
    @endphp
    <section class="profile-sub-toolbar" aria-label="Orders Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $ordTabTitle }}</h1>
            </div>
            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-sm {{ $hasOrderFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="orderFilterToggleBtn"
                    aria-expanded="{{ $hasOrderFilters ? 'true' : 'false' }}"
                    aria-controls="orderFilterPanel"
                    onclick="toggleOrderFilterPanel()"
                    style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>

                <a href="{{ route('orders.sales-list') }}" class="btn btn-outline btn-sm">
                    <span>Distributor Sales List</span>
                </a>

                <a href="{{ route('orders.edit-requests') }}" class="btn btn-outline btn-sm">
                    <span>Edit Requests</span>
                    @if ($stats['pending_requests'] > 0)
                        <span class="badge" style="background:#D97706;color:#fff;font-size:10.5px;padding:1px 6px;border-radius:2px;margin-left:4px;">{{ $stats['pending_requests'] }}</span>
                    @endif
                </a>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $hasOrderFilters = request('search') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date');
    $selectedDistObj = ($distributorId ?? 0) > 0 ? $distributors->firstWhere('id', (int) $distributorId) : null;
    $selectedDistLabel = $selectedDistObj ? ($selectedDistObj->name . ($selectedDistObj->distributor_code ? ' (' . $selectedDistObj->distributor_code . ')' : '')) : '';
@endphp

<div style="display:flex;flex-direction:column;">
    <!-- Master-Style Collapsible Filter Panel -->
    <div id="orderFilterPanel"
         class="om-collapse-panel om-filter-panel {{ $hasOrderFilters ? 'is-open' : '' }}"
         style="{{ $hasOrderFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Partner Orders</span>
                <button type="button" onclick="toggleOrderFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('orders.index') }}" style="display:grid;grid-template-columns:minmax(200px, 1.8fr) minmax(180px, 1.4fr) minmax(140px, 1fr) repeat(2, minmax(135px, 1fr)) auto;gap:10px;align-items:center;">
                <div style="position:relative;">
                    <input
                        type="search"
                        name="search"
                        id="orderPoSearchInput"
                        autocomplete="off"
                        class="om-input"
                        placeholder="Search PO number, shop name..."
                        aria-label="Search PO Number"
                        value="{{ $search }}"
                    >
                    <div id="orderPoMenu" class="om-autocomplete-menu"></div>
                </div>

                <div style="position:relative;">
                    <input type="hidden" name="distributor_id" id="orderDistIdInput" value="{{ $distributorId ?? 0 }}">
                    <input
                        type="search"
                        id="orderDistSearchInput"
                        autocomplete="off"
                        class="om-input"
                        placeholder="Search distributor..."
                        aria-label="Search Distributor"
                        value="{{ $selectedDistLabel }}"
                    >
                    <div id="orderDistMenu" class="om-autocomplete-menu"></div>
                </div>

                <select name="status" aria-label="Status" class="om-input">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Approval</option>
                    <option value="hold" {{ $status === 'hold' ? 'selected' : '' }}>Hold</option>
                    <option value="cancel_request" {{ $status === 'cancel_request' ? 'selected' : '' }}>Cancel Request</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="invoiced" {{ $status === 'invoiced' ? 'selected' : '' }}>Invoiced</option>
                    <option value="dispatched" {{ $status === 'dispatched' ? 'selected' : '' }}>Dispatched</option>
                    <option value="delivered" {{ $status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="delayed" {{ $status === 'delayed' ? 'selected' : '' }}>Delayed</option>
                    <option value="over_delayed" {{ $status === 'over_delayed' ? 'selected' : '' }}>Over Delayed</option>
                </select>

                <input type="date" name="from_date" title="From Date" aria-label="From Date" value="{{ $fromDate ?? '' }}" class="om-input">
                <input type="date" name="to_date" title="To Date" aria-label="To Date" value="{{ $toDate ?? '' }}" class="om-input">

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply</span>
                    </button>
                    @if ($hasOrderFilters)
                        <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Enterprise Bordered Orders Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:150px;">PO Number</th>
                        <th style="min-width:190px;">Partner Shop</th>
                        <th style="min-width:150px;">Distributor</th>
                        <th style="min-width:120px;">Items</th>
                        <th style="min-width:110px;">Amount</th>
                        <th style="min-width:110px;">Status</th>
                        <th style="min-width:110px;">Date</th>
                        <th style="text-align:right;min-width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="orderTableBody">
                    @include('orders._rows')
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="loadedCount">{{ $orders->count() }}</strong> of <strong>{{ $orders->total() }}</strong> orders
            </div>

            <div class="table-preload-container" id="preloadControls">
                <div id="preloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 orders...</span>
                </div>
            </div>

            <div id="allLoadedMsg" class="table-all-loaded-msg" style="{{ $orders->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $orders->total() }} orders loaded &bull;</span>
            </div>
        </div>

        <div id="scrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>
@include('orders._tracking_modal')
@endsection

@push('scripts')
<script>
function toggleOrderFilterPanel(forceState) {
    const panel = document.getElementById('orderFilterPanel');
    const btn = document.getElementById('orderFilterToggleBtn');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    if (shouldOpen) {
        panel.classList.add('is-open');
        panel.style.maxHeight = (panel.scrollHeight + 260) + 'px';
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

function escOrderHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', () => {
    // AJAX PO Number / Shop Search
    const poInput = document.getElementById('orderPoSearchInput');
    const poMenu = document.getElementById('orderPoMenu');
    let poTimer = null;

    if (poInput && poMenu) {
        poInput.addEventListener('input', () => {
            const q = poInput.value.trim();
            clearTimeout(poTimer);
            if (q.length < 1) {
                poMenu.style.display = 'none';
                poMenu.innerHTML = '';
                return;
            }
            poTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("orders.index") }}?po_autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    poMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No exact PO match — click Apply for related search.</div>'
                        : items.map((o) => {
                            const sub = [o.shop, o.distributor, o.status].filter(Boolean).join(' • ');
                            return '<div class="om-autocomplete-item" data-pick="' + escOrderHtml(o.order_number) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escOrderHtml(o.order_number) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escOrderHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    poMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });

        poMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.om-autocomplete-item');
            if (!item) return;
            poInput.value = item.getAttribute('data-pick') || '';
            poMenu.style.display = 'none';
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#orderPoSearchInput') && !e.target.closest('#orderPoMenu')) {
                poMenu.style.display = 'none';
            }
        });
    }

    // AJAX Distributor Search
    const dInput = document.getElementById('orderDistSearchInput');
    const dId = document.getElementById('orderDistIdInput');
    const dMenu = document.getElementById('orderDistMenu');
    let dTimer = null;

    if (dInput && dId && dMenu) {
        dInput.addEventListener('input', () => {
            const q = dInput.value.trim();
            clearTimeout(dTimer);
            if (q.length < 1) {
                dId.value = '0';
                dMenu.style.display = 'none';
                dMenu.innerHTML = '';
                return;
            }
            dTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("orders.index") }}?distributor_autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    dMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching distributor found.</div>'
                        : items.map((d) => {
                            const label = d.name + (d.distributor_code ? ' (' + d.distributor_code + ')' : '');
                            const sub = [d.distributor_code, d.city].filter(Boolean).join(' • ');
                            return '<div class="om-autocomplete-item" data-id="' + d.id + '" data-label="' + escOrderHtml(label) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escOrderHtml(d.name) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escOrderHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    dMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });

        dMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.om-autocomplete-item');
            if (!item) return;
            dId.value = item.getAttribute('data-id') || '0';
            dInput.value = item.getAttribute('data-label') || '';
            dMenu.style.display = 'none';
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#orderDistSearchInput') && !e.target.closest('#orderDistMenu')) {
                dMenu.style.display = 'none';
            }
        });
    }

    // Infinite scroll (20 orders per batch)
    let currentPage = {{ (int) $orders->currentPage() }};
    let hasMore = {{ $orders->hasMorePages() ? 'true' : 'false' }};
    let isLoading = false;

    const preloadSpinner = document.getElementById('preloadSpinner');
    const tableBody = document.getElementById('orderTableBody');
    const loadedCount = document.getElementById('loadedCount');
    const allLoadedMsg = document.getElementById('allLoadedMsg');
    const scrollSentinel = document.getElementById('scrollSentinel');

    const loadNextBatch = async () => {
        if (!hasMore || isLoading) return;
        isLoading = true;
        if (preloadSpinner) preloadSpinner.style.display = 'inline-flex';

        const url = new URL(window.location.href);
        url.searchParams.set('page', currentPage + 1);

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Network error');
            const data = await response.json();
            if (data.html) {
                const temp = document.createElement('tbody');
                temp.innerHTML = data.html;
                Array.from(temp.querySelectorAll('tr')).forEach(row => {
                    row.classList.add('just-loaded');
                    tableBody.appendChild(row);
                });
                currentPage = data.current_page;
                hasMore = data.has_more;
                if (loadedCount) {
                    loadedCount.textContent = tableBody.querySelectorAll('tr.order-table-row').length;
                }
                if (!hasMore && allLoadedMsg) {
                    allLoadedMsg.style.display = 'flex';
                }
            }
        } catch (err) {
            console.error('Failed to preload orders:', err);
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
});
</script>
@endpush
