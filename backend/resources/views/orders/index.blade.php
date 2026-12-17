@extends('layouts.app')

@section('title', 'Order List')
@section('breadcrumb', 'Management / Order / List')
@section('page_title', 'Partner Order List')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Orders Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Partner Orders</h1>
            </div>
            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-outline btn-sm filter-toggle-btn {{ request()->hasAny(['search', 'status', 'distributor_id', 'from_date', 'to_date']) && (request('search') || request('status') !== 'all' || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date')) ? 'is-active' : '' }}"
                    id="filterToggleBtn"
                    aria-expanded="{{ request()->hasAny(['search', 'status', 'distributor_id', 'from_date', 'to_date']) && (request('search') || request('status') !== 'all' || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date')) ? 'true' : 'false' }}"
                    aria-controls="filterDrawer"
                    title="Toggle Filter Options"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters</span>
                    @if (request('search') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date'))
                        <span class="filter-badge-dot"></span>
                    @endif
                    <svg class="filter-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>

                <a href="{{ route('orders.sales-list') }}" class="btn btn-outline btn-sm">
                    <span>Distributor Sales List</span>
                </a>

                <a href="{{ route('orders.edit-requests') }}" class="btn btn-outline btn-sm">
                    <span>Edit Requests</span>
                    @if ($stats['pending_requests'] > 0)
                        <span class="badge" style="background:#D97706;color:#fff;font-size:10.5px;padding:1px 6px;border-radius:999px;margin-left:4px;">{{ $stats['pending_requests'] }}</span>
                    @endif
                </a>
            </div>
        </div>

        <div class="filter-drawer {{ request('search') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date') ? 'is-open' : '' }}" id="filterDrawer">
            <form method="GET" action="{{ route('orders.index') }}" class="filter-drawer-form">
                <div class="filter-fields-row" style="flex-wrap:wrap;align-items:center;">
                    <div class="filter-input-wrap">
                        <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search PO number, shop name, distributor..."
                            value="{{ $search }}"
                        >
                    </div>

                    <select name="distributor_id" class="filter-select" style="min-width:190px;">
                        <option value="0">All Distributors</option>
                        @foreach ($distributors as $dist)
                            <option value="{{ $dist->id }}" {{ ($distributorId ?? 0) === $dist->id ? 'selected' : '' }}>
                                {{ $dist->name }}{{ $dist->distributor_code ? ' (' . $dist->distributor_code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>

                    <div style="display:flex;align-items:center;gap:6px;">
                        <input type="date" name="from_date" class="form-control" title="From Date" value="{{ $fromDate ?? '' }}" style="width:142px;background:#fff;">
                        <span style="font-size:12px;color:#64748B;font-weight:700;">to</span>
                        <input type="date" name="to_date" class="form-control" title="To Date" value="{{ $toDate ?? '' }}" style="width:142px;background:#fff;">
                    </div>

                    <select name="status" class="filter-select">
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

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Apply Filters</span>
                        </button>
                        @if (request('search') || (request('status') && request('status') !== 'all') || (int) request('distributor_id', 0) > 0 || request('from_date') || request('to_date'))
                            <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
                    </div>
                </div>

                <div class="filter-chips-row" style="flex-wrap:wrap;gap:6px;">
                    <span style="font-weight:600;">Quick Presets:</span>
                    <a href="{{ route('orders.index') }}" class="filter-chip {{ $status === 'all' ? 'is-active' : '' }}">All</a>
                    <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="filter-chip {{ $status === 'pending' ? 'is-active' : '' }}">Pending</a>
                    <a href="{{ route('orders.index', ['status' => 'approved']) }}" class="filter-chip {{ $status === 'approved' ? 'is-active' : '' }}">Approval</a>
                    <a href="{{ route('orders.index', ['status' => 'hold']) }}" class="filter-chip {{ $status === 'hold' ? 'is-active' : '' }}">Hold</a>
                    <a href="{{ route('orders.index', ['status' => 'cancel_request']) }}" class="filter-chip {{ $status === 'cancel_request' ? 'is-active' : '' }}">Cancel Request</a>
                    <a href="{{ route('orders.index', ['status' => 'cancelled']) }}" class="filter-chip {{ $status === 'cancelled' ? 'is-active' : '' }}">Cancelled</a>
                    <a href="{{ route('orders.index', ['status' => 'invoiced']) }}" class="filter-chip {{ $status === 'invoiced' ? 'is-active' : '' }}">Invoiced</a>
                    <a href="{{ route('orders.index', ['status' => 'dispatched']) }}" class="filter-chip {{ $status === 'dispatched' ? 'is-active' : '' }}">Dispatched</a>
                    <a href="{{ route('orders.index', ['status' => 'delivered']) }}" class="filter-chip {{ $status === 'delivered' ? 'is-active' : '' }}">Delivered</a>
                    <a href="{{ route('orders.index', ['status' => 'delayed']) }}" class="filter-chip {{ $status === 'delayed' ? 'is-active' : '' }}">Delayed</a>
                    <a href="{{ route('orders.index', ['status' => 'over_delayed']) }}" class="filter-chip {{ $status === 'over_delayed' ? 'is-active' : '' }}">Over Delayed</a>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    @if (session('success'))
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:12px 16px;border-radius:10px;font-weight:600;font-size:13.5px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Stats Row -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:14px;">
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#64748B;">Total Orders</div>
            <div style="font-size:24px;font-weight:800;color:#0F172A;margin-top:4px;">{{ $stats['total_orders'] }}</div>
        </div>
        <div class="card" style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#B45309;">Pending Edit Requests</div>
            <div style="font-size:24px;font-weight:800;color:#D97706;margin-top:4px;">{{ $stats['pending_requests'] }}</div>
        </div>
        <div class="card" style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#1D4ED8;">Active / Confirmed</div>
            <div style="font-size:24px;font-weight:800;color:#1E40AF;margin-top:4px;">{{ $stats['confirmed_orders'] }}</div>
        </div>
        <div class="card" style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#047857;">Delivered</div>
            <div style="font-size:24px;font-weight:800;color:#065F46;margin-top:4px;">{{ $stats['delivered_orders'] }}</div>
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
document.addEventListener('DOMContentLoaded', () => {
    const filterToggleBtn = document.getElementById('filterToggleBtn');
    const filterDrawer = document.getElementById('filterDrawer');
    if (filterToggleBtn && filterDrawer) {
        filterToggleBtn.addEventListener('click', () => {
            const isOpen = filterDrawer.classList.toggle('is-open');
            filterToggleBtn.classList.toggle('is-active', isOpen);
            filterToggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    let currentPage = {{ (int) $orders->currentPage() }};
    let hasMore = {{ $orders->hasMorePages() ? 'true' : 'false' }};
    let isLoading = false;

    const loadMoreBtn = document.getElementById('loadMoreBtn');
    const preloadSpinner = document.getElementById('preloadSpinner');
    const tableBody = document.getElementById('orderTableBody');
    const loadedCount = document.getElementById('loadedCount');
    const allLoadedMsg = document.getElementById('allLoadedMsg');
    const scrollSentinel = document.getElementById('scrollSentinel');

    const loadNextBatch = async () => {
        if (!hasMore || isLoading) return;
        isLoading = true;
        if (loadMoreBtn) loadMoreBtn.style.display = 'none';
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
                if (!hasMore) {
                    if (loadMoreBtn) loadMoreBtn.remove();
                    if (allLoadedMsg) allLoadedMsg.style.display = 'flex';
                } else if (loadMoreBtn) {
                    loadMoreBtn.style.display = 'inline-flex';
                }
            }
        } catch (err) {
            console.error('Failed to preload orders:', err);
            if (loadMoreBtn) loadMoreBtn.style.display = 'inline-flex';
        } finally {
            isLoading = false;
            if (preloadSpinner) preloadSpinner.style.display = 'none';
        }
    };

    if (loadMoreBtn) loadMoreBtn.addEventListener('click', loadNextBatch);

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
