@extends('layouts.app')

@section('title', 'Product List')
@section('breadcrumb', 'Management / Product List')
@section('page_title', 'Product List')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Product List Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Product List</h1>
            </div>

            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-outline btn-sm filter-toggle-btn {{ request()->hasAny(['search', 'category', 'stock_type']) ? 'is-active' : '' }}"
                    id="filterToggleBtn"
                    aria-expanded="{{ request()->hasAny(['search', 'category', 'stock_type']) ? 'true' : 'false' }}"
                    aria-controls="filterDrawer"
                    title="Toggle Filter Options"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters</span>
                    @if (request()->hasAny(['search', 'category', 'stock_type']))
                        <span class="filter-badge-dot"></span>
                    @endif
                    <svg class="filter-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>

                <a href="{{ route('inventory.create') }}" class="btn btn-primary btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Add New Product</span>
                </a>
            </div>
        </div>

        <div class="filter-drawer {{ request()->hasAny(['search', 'category', 'stock_type']) ? 'is-open' : '' }}" id="filterDrawer">
            <form method="GET" action="{{ route('inventory.index') }}" class="filter-drawer-form">
                <div class="filter-fields-row">
                    <div class="filter-input-wrap">
                        <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search SKU, product name, fabric..."
                            value="{{ $search }}"
                        >
                    </div>

                    <select name="category" class="filter-select">
                        <option value="">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>

                    <select name="stock_type" class="filter-select">
                        <option value="">All Item Types</option>
                        <option value="ready" {{ ($stockType ?? '') === 'ready' ? 'selected' : '' }}>Ready Stock</option>
                        <option value="forward" {{ ($stockType ?? '') === 'forward' ? 'selected' : '' }}>Forward Item</option>
                    </select>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Apply Filters</span>
                        </button>
                        @if (request()->hasAny(['search', 'category', 'stock_type']))
                            <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
                    </div>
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

    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;font-size:13px;">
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
                        <th style="text-align:right;min-width:200px;">Actions</th>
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

    let currentPage = {{ (int) $products->currentPage() }};
    let hasMore = {{ $products->hasMorePages() ? 'true' : 'false' }};
    let isLoading = false;

    const loadMoreBtn = document.getElementById('loadMoreBtn');
    const preloadSpinner = document.getElementById('preloadSpinner');
    const tableBody = document.getElementById('productTableBody');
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
                    loadedCount.textContent = tableBody.querySelectorAll('tr.product-table-row').length;
                }
                if (!hasMore) {
                    if (loadMoreBtn) loadMoreBtn.remove();
                    if (allLoadedMsg) allLoadedMsg.style.display = 'flex';
                } else if (loadMoreBtn) {
                    loadMoreBtn.style.display = 'inline-flex';
                }
            }
        } catch (err) {
            console.error('Failed to preload products:', err);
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
