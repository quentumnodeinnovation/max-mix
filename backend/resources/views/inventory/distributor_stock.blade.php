@extends('layouts.app')

@section('title', 'Distributor Stock')
@section('breadcrumb', 'Product / Distributor Stock')
@section('page_title', 'Distributor Stock')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Distributor Stock Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Distributor Live Stock</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <button type="button"
                        class="btn btn-outline btn-sm"
                        onclick="openStockHistoryDrawer({ subtitle: 'All distributor stock movements' })"
                        style="display:inline-flex;align-items:center;gap:6px;border-color:#BAE6FD;background:#F0F9FF;color:#0284C7;font-weight:700;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>History</span>
                </button>
            </div>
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

    <!-- AJAX Distributor Stock Table Filter Selector -->
    <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:14px 18px;overflow:visible !important;position:relative;z-index:28;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;flex:1;min-width:260px;flex-wrap:wrap;">
            <label for="tableDistSearch" style="font-size:12.5px;font-weight:800;color:#0F172A;white-space:nowrap;">Select Distributor:</label>
            <div style="position:relative;flex:1;max-width:360px;min-width:220px;">
                <input type="text"
                       id="tableDistSearch"
                       class="form-control"
                       autocomplete="off"
                       placeholder="Search distributor name, phone, address..."
                       style="width:100%;padding-right:32px;background:#fff;"
                       onfocus="onTableDistFocus()"
                       oninput="onTableDistInput()">
                <button type="button"
                        id="clearTableDistBtn"
                        onclick="selectTableDistributor('', '')"
                        title="Show All Distributors"
                        style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:20px;height:20px;border-radius:50%;cursor:pointer;font-size:12px;line-height:1;">&times;</button>
                <div id="tableDistDropdown"
                     style="display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:65;background:#fff;border:1px solid #CBD5E1;border-radius:12px;box-shadow:0 16px 36px -8px rgba(15,23,42,0.18);max-height:220px;overflow-y:auto;"></div>
            </div>
        </div>
        <div id="stockProductFilterWrap" style="display:none;align-items:center;gap:8px;min-width:210px;">
            <input type="search"
                   id="stockProductFilterInput"
                   class="form-control"
                   placeholder="Filter product name / SKU..."
                   style="width:220px;background:#fff;"
                   oninput="onStockProductFilterInput()">
        </div>
        <span id="tableDistStatusBadge" style="font-size:12px;font-weight:700;color:#0284C7;background:#F0F9FF;border:1px solid #BAE6FD;padding:5px 12px;border-radius:999px;">
            {{ !empty($distributorId) ? 'Filtered' : 'No Distributor Selected' }}
        </span>
    </div>

    <!-- Distributor Stock Bordered Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:190px;">Distributor</th>
                        <th style="width:64px;">Photo</th>
                        <th style="min-width:200px;">Product &amp; SKU</th>
                        <th style="min-width:120px;">Price</th>
                        <th style="min-width:130px;">Available Stock</th>
                        <th style="min-width:130px;">Updated</th>
                        <th style="text-align:right;min-width:110px;">History</th>
                    </tr>
                </thead>
                <tbody id="stockTableBody">
                    @if (! empty($distributorId) || ! empty($search))
                        @include('inventory._stock_rows', ['stocks' => $stocks])
                    @else
                        <tr>
                            <td colspan="7" style="padding:38px 16px;text-align:center;color:#64748B;">
                                <div style="font-size:14px;font-weight:700;color:#334155;">Select a distributor above to view their live stock</div>
                                <div style="font-size:12px;margin-top:4px;">Data loads instantly when you pick a distributor.</div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="stockShowingCount">{{ $stocks->count() }}</strong> of <strong id="stockTotalCount">{{ $stocks->total() }}</strong> stock rows
            </div>
            <div class="table-preload-container" id="stockPreloadControls">
                <div id="stockPreloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 stock rows...</span>
                </div>
            </div>
            <div id="stockAllLoadedMsg" class="table-all-loaded-msg" style="{{ $stocks->total() > 0 && !$stocks->hasMorePages() ? 'display:flex;' : 'display:none;' }}">
                <span>&bull; All <span id="stockAllLoadedTotal">{{ $stocks->total() }}</span> stock rows loaded &bull;</span>
            </div>
        </div>
        <div id="stockScrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>
<style>
    .stock-skel {
        background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
        background-size: 200% 100%;
        animation: stockSkelShimmer 1.2s ease-in-out infinite;
        border-radius: 6px;
        height: 14px;
    }
    @keyframes stockSkelShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
</style>
@include('inventory._history_drawer')
@endsection

@push('scripts')
<script>
const DIST_SEARCH_URL = @json(route('inventory.distributors-search'));
const STOCK_LIST_URL = @json(route('inventory.distributor-stock'));

// Table Distributor AJAX Selector + Infinite Scroll (20 rows per batch)
let selectedTableDistId = @json($distributorId ?? '');
let stockProductSearchQuery = '';
let stockProductFilterTimer = null;
let stockCurrentPage = {{ (int) $stocks->currentPage() }};
let stockHasMore = {{ $stocks->hasMorePages() ? 'true' : 'false' }};
let stockIsLoading = false;
let tDistPage = 1, tDistHasMore = true, tDistLoading = false, tDistInit = false, tDistQuery = '', tDistTimer = null, tDistAbort = null;

function onStockProductFilterInput() {
    if (!selectedTableDistId) return;
    stockProductSearchQuery = (document.getElementById('stockProductFilterInput')?.value || '').trim();
    clearTimeout(stockProductFilterTimer);
    stockProductFilterTimer = setTimeout(() => {
        const badgeLabel = document.getElementById('tableDistStatusBadge')?.textContent || '';
        selectTableDistributor(selectedTableDistId, badgeLabel, true);
    }, 260);
}
function onTableDistFocus() {
    const dd = document.getElementById('tableDistDropdown');
    if (!dd) return;
    if (!tDistInit) fetchTableDistributors({ reset: true, query: (document.getElementById('tableDistSearch').value || '').trim() });
    else dd.style.display = 'block';
}
function onTableDistInput() {
    const q = (document.getElementById('tableDistSearch').value || '').trim();
    clearTimeout(tDistTimer);
    tDistTimer = setTimeout(() => fetchTableDistributors({ reset: true, query: q }), 250);
}
async function selectTableDistributor(distId, label, keepProductSearch = false) {
    const dd = document.getElementById('tableDistDropdown');
    const input = document.getElementById('tableDistSearch');
    const clearBtn = document.getElementById('clearTableDistBtn');
    const badge = document.getElementById('tableDistStatusBadge');
    const filterWrap = document.getElementById('stockProductFilterWrap');
    const filterInp = document.getElementById('stockProductFilterInput');
    const tbody = document.getElementById('stockTableBody');
    const showCnt = document.getElementById('stockShowingCount');
    const totCnt = document.getElementById('stockTotalCount');
    const allMsg = document.getElementById('stockAllLoadedMsg');
    const allTot = document.getElementById('stockAllLoadedTotal');

    if (!keepProductSearch) {
        stockProductSearchQuery = '';
        if (filterInp) filterInp.value = '';
    }

    selectedTableDistId = distId || '';
    stockCurrentPage = 1;
    stockHasMore = false;
    if (allMsg) allMsg.style.display = 'none';

    if (dd) dd.style.display = 'none';
    if (input) input.value = label || '';
    if (clearBtn) clearBtn.style.display = distId ? 'block' : 'none';
    if (badge) badge.textContent = label || 'No Distributor Selected';
    if (!distId) {
        if (filterWrap) filterWrap.style.display = 'none';
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" style="padding:38px 16px;text-align:center;color:#64748B;"><div style="font-size:14px;font-weight:700;color:#334155;">Select a distributor above to view their live stock</div><div style="font-size:12px;margin-top:4px;">Data loads instantly when you pick a distributor.</div></td></tr>';
        if (showCnt) showCnt.textContent = '0';
        if (totCnt) totCnt.textContent = '0';
        return;
    }
    if (tbody) {
        const skelRow = `
            <tr>
                <td><div class="stock-skel" style="height:14px;width:72%;margin-bottom:6px;"></div><div class="stock-skel" style="height:10px;width:48%;"></div></td>
                <td><div class="stock-skel" style="width:44px;height:44px;border-radius:8px;"></div></td>
                <td><div class="stock-skel" style="height:14px;width:82%;margin-bottom:6px;"></div><div class="stock-skel" style="height:10px;width:54%;"></div></td>
                <td><div class="stock-skel" style="height:14px;width:62%;"></div></td>
                <td><div class="stock-skel" style="height:24px;width:76px;border-radius:999px;"></div></td>
                <td><div class="stock-skel" style="height:12px;width:84%;"></div></td>
                <td style="text-align:right;"><div class="stock-skel" style="height:30px;width:78px;border-radius:8px;margin-left:auto;"></div></td>
            </tr>`;
        tbody.innerHTML = skelRow.repeat(5);
    }

    stockIsLoading = true;
    try {
        const url = new URL(STOCK_LIST_URL, window.location.origin);
        url.searchParams.set('distributor_id', String(distId));
        url.searchParams.set('page', '1');
        if (stockProductSearchQuery) url.searchParams.set('search', stockProductSearchQuery);
        const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        if (tbody) tbody.innerHTML = data.html || '';
        if (filterWrap) filterWrap.style.display = ((data.total ?? 0) > 0 || stockProductSearchQuery) ? 'flex' : 'none';
        stockCurrentPage = data.current_page || 1;
        stockHasMore = !!data.has_more;
        if (showCnt) showCnt.textContent = String(tbody ? tbody.querySelectorAll('tr.stock-table-row').length : (data.showing ?? 0));
        if (totCnt) totCnt.textContent = String(data.total ?? 0);
        if (allTot) allTot.textContent = String(data.total ?? 0);
        if (!stockHasMore && (data.total ?? 0) > 0 && allMsg) allMsg.style.display = 'flex';
    } catch (_) {
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" style="padding:26px;text-align:center;color:#DC2626;font-weight:600;">Failed to load stock.</td></tr>';
    } finally {
        stockIsLoading = false;
    }
}

async function loadMoreStockRows() {
    if (!selectedTableDistId || !stockHasMore || stockIsLoading) return;
    const tbody = document.getElementById('stockTableBody');
    const spinner = document.getElementById('stockPreloadSpinner');
    const showCnt = document.getElementById('stockShowingCount');
    const allMsg = document.getElementById('stockAllLoadedMsg');
    if (!tbody) return;

    stockIsLoading = true;
    if (spinner) spinner.style.display = 'inline-flex';
    try {
        const url = new URL(STOCK_LIST_URL, window.location.origin);
        url.searchParams.set('distributor_id', String(selectedTableDistId));
        url.searchParams.set('page', String(stockCurrentPage + 1));
        if (stockProductSearchQuery) url.searchParams.set('search', stockProductSearchQuery);
        const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        if (data.html) {
            const temp = document.createElement('tbody');
            temp.innerHTML = data.html;
            Array.from(temp.querySelectorAll('tr')).forEach((r) => {
                r.classList.add('just-loaded');
                tbody.appendChild(r);
            });
            stockCurrentPage = data.current_page || (stockCurrentPage + 1);
            stockHasMore = !!data.has_more;
            if (showCnt) showCnt.textContent = String(tbody.querySelectorAll('tr.stock-table-row').length);
            if (!stockHasMore && allMsg) allMsg.style.display = 'flex';
        }
    } catch (err) {
        console.error('Failed to preload stock rows:', err);
    } finally {
        stockIsLoading = false;
        if (spinner) spinner.style.display = 'none';
    }
}
async function fetchTableDistributors({ reset = false, query = '' } = {}) {
    const dd = document.getElementById('tableDistDropdown');
    if (!dd) return;
    if (reset) {
        if (tDistAbort) tDistAbort.abort();
        tDistPage = 1; tDistHasMore = true; tDistQuery = query;
        dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#64748B;font-weight:600;">Loading distributors...</div>';
        dd.style.display = 'block';
    } else {
        if (tDistLoading || !tDistHasMore) return;
        const m = document.createElement('div'); m.id = 'tDistLoadRow';
        m.style.cssText = 'padding:10px;text-align:center;font-size:12px;color:#64748B;font-weight:600;';
        m.textContent = 'Loading more...'; dd.appendChild(m);
    }
    tDistLoading = true; tDistInit = true; tDistAbort = new AbortController();
    try {
        const url = new URL(DIST_SEARCH_URL, window.location.origin);
        url.searchParams.set('q', tDistQuery);
        url.searchParams.set('page', String(tDistPage));
        url.searchParams.set('per_page', '10');
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, signal: tDistAbort.signal });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        const loader = dd.querySelector('#tDistLoadRow'); if (loader) loader.remove();
        if (reset) dd.innerHTML = '';
        const items = Array.isArray(data.items) ? data.items : [];
        if (reset && !items.length) {
            dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#64748B;">No matching distributors found.</div>';
        } else {
            items.forEach((d) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.style.cssText = 'width:100%;border:0;border-bottom:1px solid #F1F5F9;background:#fff;padding:9px 12px;display:flex;flex-direction:column;align-items:flex-start;text-align:left;cursor:pointer;';
                btn.onmouseenter = () => { btn.style.background = '#F0F9FF'; };
                btn.onmouseleave = () => { btn.style.background = '#fff'; };
                const label = d.name + (d.code ? ' (' + d.code + ')' : '');
                btn.onclick = () => selectTableDistributor(d.id, label);
                const nd = document.createElement('div');
                nd.style.cssText = 'font-size:13px;font-weight:700;color:#0F172A;';
                nd.textContent = label;
                const md = document.createElement('div');
                md.style.cssText = 'font-size:11px;color:#64748B;margin-top:1px;';
                md.textContent = [d.phone, d.address || d.city || d.territory].filter(Boolean).join(' • ');
                btn.appendChild(nd); btn.appendChild(md); dd.appendChild(btn);
            });
        }
        tDistHasMore = !!data.has_more;
        tDistPage = (data.current_page || tDistPage) + 1;
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#DC2626;">Failed to load distributors.</div>';
    } finally { tDistLoading = false; }
}
let distPage = 1;
let distHasMore = true;
let distLoading = false;
let distInitialized = false;
let distQuery = '';
let distTimer = null;
let distAbort = null;

function onDistSearchFocus() {
    const dd = document.getElementById('assignDistributorDropdown');
    if (!dd) return;
    if (!distInitialized) {
        fetchDistributorsPage({ reset: true, query: (document.getElementById('assignDistributorSearch').value || '').trim() });
    } else {
        dd.style.display = 'block';
    }
}

function onDistSearchInput() {
    document.getElementById('assignDistributorId').value = '';
    const q = (document.getElementById('assignDistributorSearch').value || '').trim();
    clearTimeout(distTimer);
    distTimer = setTimeout(() => {
        fetchDistributorsPage({ reset: true, query: q });
    }, 250);
}

function clearAssignDistributor() {
    document.getElementById('assignDistributorId').value = '';
    document.getElementById('assignDistributorSearch').value = '';
    document.getElementById('clearAssignDistBtn').style.display = 'none';
    document.getElementById('assignDistributorDropdown').style.display = 'none';
}

function appendDistStatus(dd, text, id) {
    const old = id ? dd.querySelector('#' + id) : null;
    if (old) old.remove();
    const row = document.createElement('div');
    if (id) row.id = id;
    row.style.cssText = 'padding:10px 12px;text-align:center;font-size:12px;color:#64748B;font-weight:600;';
    row.textContent = text;
    dd.appendChild(row);
}

function renderDistRow(d) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.style.cssText = 'width:100%;border:0;border-bottom:1px solid #F1F5F9;background:#fff;padding:9px 12px;display:flex;flex-direction:column;align-items:flex-start;text-align:left;cursor:pointer;transition:background 0.12s;';
    btn.onmouseenter = () => { btn.style.background = '#F0F9FF'; };
    btn.onmouseleave = () => { btn.style.background = '#fff'; };
    btn.onclick = () => {
        document.getElementById('assignDistributorId').value = d.id;
        document.getElementById('assignDistributorSearch').value = d.name + (d.code ? ' (' + d.code + ')' : '');
        document.getElementById('clearAssignDistBtn').style.display = 'block';
        document.getElementById('assignDistributorDropdown').style.display = 'none';
    };

    const nameDiv = document.createElement('div');
    nameDiv.style.cssText = 'font-size:13px;font-weight:700;color:#0F172A;';
    nameDiv.textContent = d.name;

    const metaDiv = document.createElement('div');
    metaDiv.style.cssText = 'font-size:11px;color:#64748B;margin-top:1px;';
    metaDiv.textContent = [d.code, d.territory, d.city, d.phone].filter(Boolean).join(' • ');

    btn.appendChild(nameDiv);
    btn.appendChild(metaDiv);
    return btn;
}

async function fetchDistributorsPage({ reset = false, query = '' } = {}) {
    const dd = document.getElementById('assignDistributorDropdown');
    if (!dd) return;

    if (reset) {
        if (distAbort) distAbort.abort();
        distPage = 1;
        distHasMore = true;
        distQuery = query;
        dd.innerHTML = '';
        appendDistStatus(dd, 'Loading distributors...', 'distLoadingRow');
        dd.style.display = 'block';
    } else {
        if (distLoading || !distHasMore) return;
        appendDistStatus(dd, 'Loading more...', 'distLoadingRow');
    }

    distLoading = true;
    distInitialized = true;
    distAbort = new AbortController();

    try {
        const url = new URL(DIST_SEARCH_URL, window.location.origin);
        url.searchParams.set('q', distQuery);
        url.searchParams.set('page', String(distPage));
        url.searchParams.set('per_page', '10');

        const res = await fetch(url.toString(), {
            headers: { 'Accept': 'application/json' },
            signal: distAbort.signal,
        });
        if (!res.ok) throw new Error('Request failed');
        const data = await res.json();

        const loader = dd.querySelector('#distLoadingRow');
        if (loader) loader.remove();
        if (reset) dd.innerHTML = '';

        const items = Array.isArray(data.items) ? data.items : [];
        if (reset && !items.length) {
            appendDistStatus(dd, 'No matching distributors found.', 'distEmptyRow');
        } else {
            items.forEach((d) => dd.appendChild(renderDistRow(d)));
        }

        distHasMore = !!data.has_more;
        distPage = (data.current_page || distPage) + 1;
        if (!distHasMore && (items.length || !reset)) {
            appendDistStatus(dd, 'All matching distributors loaded.', 'distEndRow');
        }
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        const loader = dd.querySelector('#distLoadingRow');
        if (loader) loader.remove();
        appendDistStatus(dd, 'Failed to load distributors.', 'distErrorRow');
    } finally {
        distLoading = false;
    }
}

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

    const dd = document.getElementById('assignDistributorDropdown');
    if (dd) {
        dd.addEventListener('scroll', () => {
            if (!distLoading && distHasMore && dd.scrollTop + dd.clientHeight >= dd.scrollHeight - 36) {
                fetchDistributorsPage({ reset: false, query: distQuery });
            }
        });
    }

    const form = document.getElementById('assignStockForm');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (!document.getElementById('assignDistributorId').value) {
                e.preventDefault();
                if (typeof window.showToast === 'function') {
                    window.showToast({ type: 'warning', title: 'Select Distributor', message: 'Please search and select a distributor from the list.' });
                }
                document.getElementById('assignDistributorSearch')?.focus();
            }
        });
    }

    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('assignDistributorSearch')?.closest('div')?.parentElement;
        if (dd && wrap && !wrap.contains(e.target)) {
            dd.style.display = 'none';
        }
        const tDd = document.getElementById('tableDistDropdown');
        const tWrap = document.getElementById('tableDistSearch')?.parentElement;
        if (tDd && tWrap && !tWrap.contains(e.target)) {
            tDd.style.display = 'none';
        }
    });

    const tDdScroll = document.getElementById('tableDistDropdown');
    if (tDdScroll) {
        tDdScroll.addEventListener('scroll', () => {
            if (!tDistLoading && tDistHasMore && tDdScroll.scrollTop + tDdScroll.clientHeight >= tDdScroll.scrollHeight - 36) {
                fetchTableDistributors({ reset: false, query: tDistQuery });
            }
        });
    }

    const stockSentinel = document.getElementById('stockScrollSentinel');
    if ('IntersectionObserver' in window && stockSentinel) {
        const obs = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && selectedTableDistId && stockHasMore && !stockIsLoading) {
                loadMoreStockRows();
            }
        }, { root: null, rootMargin: '250px', threshold: 0.1 });
        obs.observe(stockSentinel);
    }
});
</script>
@endpush
