@extends('layouts.app')

@section('title', 'Distributor Stock — REDYON')
@section('page_title', 'Distributor Stock')

@section('content')
<style>
.ds-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ds-search-bar {
    position: relative;
    z-index: 10;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 14px 16px;
}
.ds-search-grid {
    display: grid;
    grid-template-columns: minmax(260px, 1.4fr) minmax(180px, 0.9fr) minmax(150px, 0.5fr) auto;
    gap: 10px;
    align-items: end;
}
@media (max-width: 900px) {
    .ds-search-grid {
        grid-template-columns: 1fr;
    }
}
.ds-field label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 5px;
}
.ds-input-wrap {
    position: relative;
}
.ds-input {
    width: 100%;
    height: 36px;
    padding: 0 34px 0 11px;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    font-size: 13px;
    color: #0F172A;
    background: #FFFFFF;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.15s ease;
}
.ds-input:focus {
    border-color: #2563EB;
}
.ds-clear-btn {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    width: 24px;
    height: 24px;
    border: 0;
    background: transparent;
    color: #64748B;
    cursor: pointer;
    font-size: 16px;
    line-height: 1;
    display: none;
    align-items: center;
    justify-content: center;
    border-radius: 2px;
}
.ds-clear-btn:hover {
    background: #F1F5F9;
    color: #0F172A;
}
.ds-ac-menu {
    position: absolute;
    left: 0;
    top: calc(100% + 4px);
    min-width: 100%;
    width: max(100%, 340px);
    max-width: min(460px, calc(100vw - 40px));
    max-height: 320px;
    overflow-y: auto;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
    z-index: 20;
    display: none;
}
.ds-ac-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    transition: background 0.12s ease;
}
.ds-ac-item:hover,
.ds-ac-item.is-selected {
    background: #EFF6FF;
}
.ds-ac-name {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
    line-height: 1.25;
}
.ds-ac-meta {
    font-size: 11px;
    color: #64748B;
    margin-top: 2px;
}
.ds-ac-badge {
    font-size: 11px;
    font-weight: 700;
    color: #1D4ED8;
    background: #DBEAFE;
    padding: 2px 7px;
    border-radius: 2px;
    white-space: nowrap;
    flex-shrink: 0;
}
.ds-ac-badge.is-empty {
    color: #64748B;
    background: #F1F5F9;
}
.ds-ac-status {
    padding: 10px 12px;
    text-align: center;
    font-size: 11.5px;
    color: #64748B;
}
.ds-summary-strip {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.ds-summary-top {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.ds-dist-title {
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    margin: 0;
}
.ds-dist-meta {
    font-size: 12px;
    color: #64748B;
    margin-top: 2px;
}
.ds-kpi-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ds-kpi {
    padding: 6px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    background: #F8FAFC;
    min-width: 96px;
}
.ds-kpi-lbl {
    font-size: 10px;
    font-weight: 800;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.ds-kpi-val {
    font-size: 15px;
    font-weight: 800;
    color: #0F172A;
    margin-top: 1px;
}
.ds-size-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    padding-top: 10px;
    border-top: 1px solid #E2E8F0;
}
.ds-size-bar-lbl {
    font-size: 11px;
    font-weight: 800;
    color: #475569;
    text-transform: uppercase;
    margin-right: 4px;
}
.ds-size-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 8px;
    border: 1px solid #BFDBFE;
    background: #EFF6FF;
    color: #1E3A8A;
    border-radius: 2px;
    font-size: 11.5px;
    font-weight: 700;
}
.ds-size-chip strong {
    color: #0F172A;
    font-weight: 800;
}
.ds-table-card {
    position: relative;
    z-index: 1;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    overflow: hidden;
}
.ds-bd-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ds-color-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    padding: 6px 8px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 2px;
}
.ds-color-head {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-width: 115px;
    font-size: 11.5px;
    font-weight: 700;
    color: #0F172A;
}
.ds-swatch {
    width: 13px;
    height: 13px;
    border-radius: 2px;
    border: 1px solid rgba(15, 23, 42, 0.25);
    flex-shrink: 0;
}
.ds-color-thumb {
    width: 30px;
    height: 30px;
    border-radius: 2px;
    object-fit: cover;
    border: 1px solid #CBD5E1;
    flex-shrink: 0;
}
/* Right-Side History Drawer */
.ds-drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 10070;
    display: none;
    justify-content: flex-end;
    opacity: 0;
    transition: opacity 0.2s ease;
}
.ds-drawer-backdrop.is-active {
    opacity: 1;
}
.ds-drawer {
    width: min(560px, 100vw);
    height: 100vh;
    background: #FFFFFF;
    border-left: 1px solid #CBD5E1;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1);
    box-shadow: -8px 0 28px rgba(15, 23, 42, 0.16);
}
.ds-drawer-backdrop.is-active .ds-drawer {
    transform: translateX(0);
}
.ds-drawer-head {
    padding: 14px 18px;
    background: #F8FAFC;
    border-bottom: 1px solid #CBD5E1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-shrink: 0;
}
.ds-drawer-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.ds-drawer-sec-title {
    font-size: 11.5px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin: 0 0 8px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.ds-hist-card {
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 10px 12px;
    background: #FFFFFF;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ds-hist-badge {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 2px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.ds-sz-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 6px;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    border-radius: 2px;
    font-size: 11px;
    font-weight: 700;
    color: #334155;
}
.ds-sz-pill b {
    color: #0F172A;
}
.ds-color-total {
    margin-left: auto;
    font-size: 11px;
    font-weight: 800;
    color: #1D4ED8;
    background: #EFF6FF;
    border: 1px solid #BFDBFE;
    padding: 2px 6px;
    border-radius: 2px;
    white-space: nowrap;
}
.ds-type-tag {
    display: inline-block;
    padding: 1px 6px;
    font-size: 10px;
    font-weight: 800;
    border-radius: 2px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.ds-type-tag.is-ready {
    background: #ECFDF5;
    color: #15803D;
    border: 1px solid #86EFAC;
}
.ds-type-tag.is-forward {
    background: #FFFBEB;
    color: #B45309;
    border: 1px solid #FCD34D;
}
.ds-skeleton-bar {
    height: 12px;
    border-radius: 2px;
    background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
    background-size: 200% 100%;
    animation: dsShimmer 1.2s infinite;
}
@keyframes dsShimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
.ds-footer-bar {
    padding: 10px 16px;
    background: #F8FAFC;
    border-top: 1px solid #E2E8F0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #64748B;
}
</style>

<div class="ds-page">
    <!-- Header Info & Distributor AJAX Search -->
    <div class="ds-search-bar">
        <div class="ds-search-grid">
            <div class="ds-field" style="position:relative;">
                <label for="dsDistSearchInput">Select / Search Distributor</label>
                <div class="ds-input-wrap">
                    <input type="text"
                           id="dsDistSearchInput"
                           class="ds-input"
                           autocomplete="off"
                           placeholder="Click or type distributor name, code, city, phone..."
                           value="{{ $selectedDistributor ? ($selectedDistributor->name . ($selectedDistributor->distributor_code ? ' (' . $selectedDistributor->distributor_code . ')' : '')) : '' }}">
                    <button type="button" id="dsDistClearBtn" class="ds-clear-btn" title="Clear distributor">&times;</button>
                </div>
                <div id="dsDistMenu" class="ds-ac-menu" role="listbox"></div>
            </div>

            <div class="ds-field">
                <label for="dsProdSearchInput">Filter Product / SKU</label>
                <input type="text"
                       id="dsProdSearchInput"
                       class="ds-input"
                       autocomplete="off"
                       placeholder="Search product name or SKU..."
                       disabled>
            </div>

            <div class="ds-field">
                <label for="dsStockTypeSelect">Stock Type</label>
                <select id="dsStockTypeSelect" class="ds-input" style="padding-right:34px;" disabled>
                    <option value="all">All Types</option>
                    <option value="ready">Ready Stock</option>
                    <option value="forward">Forward Stock</option>
                </select>
            </div>

            <div style="display:flex;gap:8px;">
                <button type="button" id="dsApplyFilterBtn" class="btn btn-primary btn-sm" style="height:36px;border-radius:2px;font-weight:700;padding:0 14px;" disabled>Apply</button>
                <button type="button" id="dsResetBtn" class="btn btn-outline btn-sm" style="height:36px;border-radius:2px;font-weight:700;padding:0 12px;">Reset</button>
            </div>
        </div>
    </div>

    <!-- Summary Strip (Visible after distributor selected) -->
    <div id="dsSummaryStrip" class="ds-summary-strip" style="display:none;">
        <div class="ds-summary-top">
            <div>
                <h2 id="dsDistName" class="ds-dist-title">—</h2>
                <div id="dsDistMeta" class="ds-dist-meta">—</div>
            </div>
            <div class="ds-kpi-row">
                <div class="ds-kpi">
                    <div class="ds-kpi-lbl">Total SKUs</div>
                    <div id="dsKpiSkus" class="ds-kpi-val">0</div>
                </div>
                <div class="ds-kpi">
                    <div class="ds-kpi-lbl">Total Pcs</div>
                    <div id="dsKpiPcs" class="ds-kpi-val" style="color:#1D4ED8;">0</div>
                </div>
                <div class="ds-kpi">
                    <div class="ds-kpi-lbl">Ready Pcs</div>
                    <div id="dsKpiReady" class="ds-kpi-val" style="color:#15803D;">0</div>
                </div>
                <div class="ds-kpi">
                    <div class="ds-kpi-lbl">Forward Pcs</div>
                    <div id="dsKpiForward" class="ds-kpi-val" style="color:#B45309;">0</div>
                </div>
            </div>
        </div>
        <div id="dsSizeTotalsBar" class="ds-size-bar" style="display:none;">
            <span class="ds-size-bar-lbl">Size-Wise Total:</span>
            <div id="dsSizeTotalsList" style="display:flex;flex-wrap:wrap;gap:6px;"></div>
        </div>
    </div>

    <!-- Stock Table Card -->
    <div class="ds-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th style="min-width:230px;">Product</th>
                        <th style="width:110px;text-align:right;">Total Qty</th>
                        <th style="min-width:340px;">Color &amp; Size Breakdown</th>
                        <th style="width:145px;">Last Updated</th>
                        <th style="width:98px;text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody id="dsStockTbody">
                    <tr>
                        <td colspan="5" style="padding:46px 20px;text-align:center;color:#64748B;">
                            <div style="font-size:14.5px;font-weight:800;color:#0F172A;margin-bottom:4px;">Select a Distributor to View Stock</div>
                            <div style="font-size:12.5px;color:#64748B;">
                                Click the search box above to load <strong>10 distributors</strong> (scroll for <strong>20 more</strong>) — total {{ $totalDistributors }} distributors ({{ $distributorsWithStock }} with active stock).
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="ds-footer-bar">
            <span id="dsShowingText">No distributor selected</span>
            <span id="dsScrollHint"></span>
        </div>
    </div>
</div>

<!-- Right-Side Slide-Out Stock & Partner Sale History Drawer -->
<div id="dsHistoryDrawerBackdrop" class="ds-drawer-backdrop" onclick="if(event.target===this) closeDsHistoryDrawer();">
    <aside class="ds-drawer" role="dialog" aria-modal="true" aria-labelledby="dsHistTitle">
        <div class="ds-drawer-head">
            <div style="min-width:0;">
                <h3 id="dsHistTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Stock History</h3>
                <div id="dsHistSub" style="font-size:11.5px;color:#64748B;margin-top:2px;">Distributor • Product</div>
            </div>
            <button type="button" onclick="closeDsHistoryDrawer()" aria-label="Close history" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;flex-shrink:0;">&times;</button>
        </div>
        <div id="dsHistBody" class="ds-drawer-body">
            <div style="padding:36px 12px;text-align:center;color:#64748B;font-size:13px;">Loading history...</div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const endpoint = @json(route('distributor-stock.index'));
    const historyEndpoint = @json(route('distributor-stock.history'));
    const initialDistId = @json($selectedDistributor?->id);
    const initialDistName = @json($selectedDistributor?->name ?? '');

    const distInput = document.getElementById('dsDistSearchInput');
    const distClearBtn = document.getElementById('dsDistClearBtn');
    const distMenu = document.getElementById('dsDistMenu');

    const prodInput = document.getElementById('dsProdSearchInput');
    const stockTypeSelect = document.getElementById('dsStockTypeSelect');
    const applyBtn = document.getElementById('dsApplyFilterBtn');
    const resetBtn = document.getElementById('dsResetBtn');

    const summaryStrip = document.getElementById('dsSummaryStrip');
    const sizeTotalsBar = document.getElementById('dsSizeTotalsBar');
    const sizeTotalsList = document.getElementById('dsSizeTotalsList');
    const tbody = document.getElementById('dsStockTbody');
    const showingText = document.getElementById('dsShowingText');
    const scrollHint = document.getElementById('dsScrollHint');

    // Distributor autocomplete state
    let acSearch = '';
    let acOffset = 0;
    let acHasMore = false;
    let acLoading = false;
    let acLoadedOnce = false;
    let acTimer = null;

    // Selected distributor & stock infinite-scroll state
    let selectedDistId = initialDistId ? Number(initialDistId) : 0;
    let stOffset = 0;
    let stTotal = 0;
    let stLoaded = 0;
    let stHasMore = false;
    let stLoading = false;

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateClearBtn() {
        distClearBtn.style.display = (selectedDistId > 0 || distInput.value.trim() !== '') ? 'inline-flex' : 'none';
    }

    function enableProductFilters(enabled) {
        prodInput.disabled = !enabled;
        stockTypeSelect.disabled = !enabled;
        applyBtn.disabled = !enabled;
    }

    function openDistMenu() {
        distMenu.style.display = 'block';
    }

    function closeDistMenu() {
        distMenu.style.display = 'none';
    }

    async function fetchDistributors({ reset = false } = {}) {
        if (acLoading) return;
        if (!reset && !acHasMore) return;

        acLoading = true;
        const limit = reset ? 10 : 20;
        const offset = reset ? 0 : acOffset;

        let loaderEl = distMenu.querySelector('.ds-ac-loader');
        if (reset) {
            distMenu.innerHTML = '<div class="ds-ac-status ds-ac-loader">Loading distributors...</div>';
        } else if (!loaderEl) {
            loaderEl = document.createElement('div');
            loaderEl.className = 'ds-ac-status ds-ac-loader';
            loaderEl.textContent = 'Loading more...';
            distMenu.appendChild(loaderEl);
        }

        try {
            const params = new URLSearchParams({
                distributor_autocomplete: '1',
                search: acSearch,
                offset: String(offset),
                limit: String(limit),
            });
            const res = await fetch(endpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();

            if (reset) distMenu.innerHTML = '';
            else {
                const oldLoader = distMenu.querySelector('.ds-ac-loader');
                if (oldLoader) oldLoader.remove();
            }

            const items = Array.isArray(data.items) ? data.items : [];
            if (reset && items.length === 0) {
                distMenu.innerHTML = '<div class="ds-ac-status">No distributors found.</div>';
            } else {
                const frag = document.createDocumentFragment();
                items.forEach((d) => {
                    const row = document.createElement('div');
                    row.className = 'ds-ac-item' + (d.id === selectedDistId ? ' is-selected' : '');
                    const loc = [d.city, d.state].filter(Boolean).join(', ');
                    const meta = [d.code, loc, d.phone].filter(Boolean).join(' • ');
                    const badgeCls = d.stock_pcs > 0 ? 'ds-ac-badge' : 'ds-ac-badge is-empty';
                    row.innerHTML =
                        '<div style="min-width:0;">' +
                            '<div class="ds-ac-name">' + esc(d.name) + '</div>' +
                            '<div class="ds-ac-meta">' + esc(meta || '—') + '</div>' +
                        '</div>' +
                        '<span class="' + badgeCls + '">' + esc(d.stock_pcs) + ' pcs</span>';
                    row.addEventListener('click', () => selectDistributor(d));
                    frag.appendChild(row);
                });
                distMenu.appendChild(frag);
            }

            acOffset = Number(data.next_offset || (offset + items.length));
            acHasMore = Boolean(data.has_more);
            acLoadedOnce = true;

            const oldEnd = distMenu.querySelector('.ds-ac-end');
            if (oldEnd) oldEnd.remove();
            if (items.length > 0) {
                const endNote = document.createElement('div');
                endNote.className = 'ds-ac-status ds-ac-end';
                endNote.textContent = acHasMore
                    ? ('Showing ' + acOffset + ' of ' + data.total + ' — scroll for more')
                    : ('All ' + data.total + ' distributors loaded');
                distMenu.appendChild(endNote);
            }
        } catch (err) {
            if (reset) {
                distMenu.innerHTML = '<div class="ds-ac-status" style="color:#DC2626;">Failed to load distributors.</div>';
            }
        } finally {
            acLoading = false;
        }
    }

    function selectDistributor(d) {
        selectedDistId = Number(d.id);
        distInput.value = d.name + (d.code && d.code !== '—' ? ' (' + d.code + ')' : '');
        closeDistMenu();
        updateClearBtn();
        enableProductFilters(true);

        const url = new URL(window.location.href);
        url.searchParams.set('distributor_id', String(selectedDistId));
        window.history.replaceState({}, '', url.toString());

        loadStock({ reset: true });
    }

    function appendSkeletonRows(count) {
        for (let i = 0; i < count; i++) {
            const tr = document.createElement('tr');
            tr.className = 'ds-skeleton-row';
            tr.innerHTML =
                '<td><div class="ds-skeleton-bar" style="width:72%;margin-bottom:6px;"></div><div class="ds-skeleton-bar" style="width:45%;"></div></td>' +
                '<td style="text-align:right;"><div class="ds-skeleton-bar" style="width:60%;margin-left:auto;"></div></td>' +
                '<td><div class="ds-skeleton-bar" style="width:92%;margin-bottom:6px;"></div><div class="ds-skeleton-bar" style="width:68%;"></div></td>' +
                '<td><div class="ds-skeleton-bar" style="width:75%;"></div></td>' +
                '<td><div class="ds-skeleton-bar" style="width:28px;margin-left:auto;"></div></td>';
            tbody.appendChild(tr);
        }
    }

    function removeSkeletonRows() {
        tbody.querySelectorAll('.ds-skeleton-row').forEach((el) => el.remove());
    }

    function renderBreakdownHtml(row) {
        const colors = Array.isArray(row.colors) ? row.colors : [];
        if (colors.length === 0) {
            const ref = [
                row.ref_size ? ('Sizes: ' + row.ref_size) : '',
                row.ref_colors ? ('Colors: ' + row.ref_colors) : '',
            ].filter(Boolean).join(' • ');
            return '<div style="font-size:11.5px;color:#64748B;">No color/size split recorded' + (ref ? (' — ' + esc(ref)) : '') + '</div>';
        }

        let html = '<div class="ds-bd-list">';
        colors.forEach((c) => {
            const isHex = /^#[0-9A-Fa-f]{3,8}$/.test(c.code || '');
            const thumbHtml = c.image_url
                ? '<img src="' + esc(c.image_url) + '" alt="' + esc(c.color) + '" class="ds-color-thumb">'
                : '';
            const swatchHtml = isHex
                ? '<span class="ds-swatch" style="background:' + esc(c.code) + ';" title="' + esc(c.code) + '"></span>'
                : (!c.image_url ? '<span class="ds-swatch" style="background:#CBD5E1;"></span>' : '');

            let sizesHtml = '';
            Object.entries(c.sizes || {}).forEach(([sz, q]) => {
                sizesHtml += '<span class="ds-sz-pill">' + esc(sz) + ': <b>' + esc(q) + '</b></span>';
            });

            html += '<div class="ds-color-row">' +
                '<div class="ds-color-head">' + thumbHtml + swatchHtml + '<span>' + esc(c.color) + '</span></div>' +
                '<div style="display:flex;flex-wrap:wrap;gap:4px;align-items:center;">' + sizesHtml + '</div>' +
                '<span class="ds-color-total">' + esc(c.total) + ' pcs</span>' +
            '</div>';
        });
        html += '</div>';
        return html;
    }

    function renderStockRow(row) {
        const tr = document.createElement('tr');
        const imgHtml = row.image_url
            ? '<img src="' + esc(row.image_url) + '" alt="" style="width:42px;height:42px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;flex-shrink:0;">'
            : '<div style="width:42px;height:42px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;display:grid;place-items:center;font-size:10px;font-weight:800;color:#64748B;flex-shrink:0;">SKU</div>';

        const typeTag = row.stock_type === 'forward'
            ? '<span class="ds-type-tag is-forward">Forward</span>'
            : '<span class="ds-type-tag is-ready">Ready</span>';

        const histBtnHtml = '<button type="button" class="table-action-btn ds-hist-btn" title="Stock &amp; Partner Sale History" aria-label="History" data-item-id="' + esc(row.clothing_item_id) + '" style="border-radius:2px;background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>' +
        '</button>';

        const viewBtnHtml = row.view_url
            ? '<a href="' + esc(row.view_url) + '" class="table-action-btn action-map" title="View Product" style="border-radius:2px;">' +
                '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>' +
              '</a>'
            : '';

        const actionHtml = '<div class="table-actions-group" style="justify-content:flex-end;">' + histBtnHtml + viewBtnHtml + '</div>';

        tr.innerHTML =
            '<td style="vertical-align:top;">' +
                '<div style="display:flex;align-items:flex-start;gap:10px;">' +
                    imgHtml +
                    '<div style="min-width:0;">' +
                        '<div style="font-weight:700;color:#0F172A;line-height:1.3;">' + esc(row.name) + '</div>' +
                        '<div style="font-size:11px;color:#64748B;margin-top:2px;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">' +
                            '<span>' + esc(row.sku) + '</span>' +
                            (row.category ? '<span>• ' + esc(row.category) + '</span>' : '') +
                            typeTag +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</td>' +
            '<td style="vertical-align:top;text-align:right;white-space:nowrap;">' +
                '<div style="font-size:15px;font-weight:800;color:#1D4ED8;">' + esc(row.quantity) + '</div>' +
                '<div style="font-size:10.5px;color:#64748B;font-weight:600;">pcs</div>' +
            '</td>' +
            '<td style="vertical-align:top;">' + renderBreakdownHtml(row) + '</td>' +
            '<td style="vertical-align:top;font-size:11.5px;color:#64748B;white-space:nowrap;">' + esc(row.updated_at) + '</td>' +
            '<td style="vertical-align:top;text-align:right;white-space:nowrap;">' + actionHtml + '</td>';

        const hBtn = tr.querySelector('.ds-hist-btn');
        if (hBtn) {
            hBtn.addEventListener('click', () => openDsHistoryDrawer(selectedDistId, row.clothing_item_id));
        }

        return tr;
    }

    async function loadStock({ reset = false } = {}) {
        if (!selectedDistId || stLoading) return;
        if (!reset && !stHasMore) return;

        stLoading = true;
        if (reset) {
            stOffset = 0;
            stLoaded = 0;
            stTotal = 0;
            tbody.innerHTML = '';
            appendSkeletonRows(4);
            showingText.textContent = 'Loading stock...';
            scrollHint.textContent = '';
        } else {
            appendSkeletonRows(3);
            scrollHint.textContent = 'Loading more...';
        }

        try {
            const params = new URLSearchParams({
                ajax_stock: '1',
                distributor_id: String(selectedDistId),
                search: prodInput.value.trim(),
                stock_type: stockTypeSelect.value,
                offset: String(stOffset),
                limit: '20',
            });
            const res = await fetch(endpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            removeSkeletonRows();

            if (!res.ok) {
                if (reset) {
                    tbody.innerHTML = '<tr><td colspan="5" style="padding:26px;text-align:center;color:#DC2626;">' + esc(data.error || 'Error loading stock.') + '</td></tr>';
                }
                return;
            }

            if (reset && data.distributor && data.summary) {
                summaryStrip.style.display = 'flex';
                document.getElementById('dsDistName').textContent = data.distributor.name;
                const metaParts = [
                    data.distributor.code,
                    [data.distributor.city, data.distributor.state].filter(Boolean).join(', '),
                    data.distributor.phone,
                    data.distributor.territory_name,
                ].filter(Boolean);
                document.getElementById('dsDistMeta').textContent = metaParts.join(' • ') || '—';

                document.getElementById('dsKpiSkus').textContent = data.summary.total_skus;
                document.getElementById('dsKpiPcs').textContent = data.summary.total_pcs;
                document.getElementById('dsKpiReady').textContent = data.summary.ready_pcs;
                document.getElementById('dsKpiForward').textContent = data.summary.forward_pcs;

                const stList = Array.isArray(data.summary.size_totals) ? data.summary.size_totals : [];
                if (stList.length > 0) {
                    sizeTotalsBar.style.display = 'flex';
                    sizeTotalsList.innerHTML = stList.map((s) =>
                        '<span class="ds-size-chip">' + esc(s.size) + ': <strong>' + esc(s.qty) + ' pcs</strong></span>'
                    ).join('');
                } else {
                    sizeTotalsBar.style.display = 'none';
                    sizeTotalsList.innerHTML = '';
                }
            }

            const rows = Array.isArray(data.rows) ? data.rows : [];
            if (reset && rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="padding:36px;text-align:center;color:#64748B;">No stock items found for this distributor.</td></tr>';
            } else {
                const frag = document.createDocumentFragment();
                rows.forEach((r) => frag.appendChild(renderStockRow(r)));
                tbody.appendChild(frag);
            }

            stOffset = Number(data.next_offset || (stOffset + rows.length));
            stLoaded = stOffset;
            stTotal = Number(data.total || 0);
            stHasMore = Boolean(data.has_more);

            showingText.textContent = stTotal > 0
                ? ('Showing ' + stLoaded + ' of ' + stTotal + ' products')
                : '0 products';
            scrollHint.textContent = stHasMore ? 'Scroll down for more...' : (stTotal > 0 ? '• All stock loaded •' : '');
        } catch (err) {
            removeSkeletonRows();
            if (reset) {
                tbody.innerHTML = '<tr><td colspan="5" style="padding:26px;text-align:center;color:#DC2626;">Failed to load stock. Please try again.</td></tr>';
            }
        } finally {
            stLoading = false;
        }
    }

    // Events: Distributor autocomplete
    distInput.addEventListener('focus', () => {
        openDistMenu();
        if (!acLoadedOnce) {
            acSearch = '';
            fetchDistributors({ reset: true });
        }
    });

    distInput.addEventListener('click', () => {
        openDistMenu();
        if (!acLoadedOnce) {
            acSearch = '';
            fetchDistributors({ reset: true });
        }
    });

    distInput.addEventListener('input', () => {
        updateClearBtn();
        openDistMenu();
        clearTimeout(acTimer);
        acTimer = setTimeout(() => {
            acSearch = distInput.value.trim();
            fetchDistributors({ reset: true });
        }, 250);
    });

    distMenu.addEventListener('scroll', () => {
        if (acLoading || !acHasMore) return;
        if (distMenu.scrollTop + distMenu.clientHeight >= distMenu.scrollHeight - 40) {
            fetchDistributors({ reset: false });
        }
    });

    document.addEventListener('click', (e) => {
        if (!distInput.contains(e.target) && !distMenu.contains(e.target) && e.target !== distClearBtn) {
            closeDistMenu();
        }
    });

    distClearBtn.addEventListener('click', () => {
        selectedDistId = 0;
        distInput.value = '';
        acSearch = '';
        prodInput.value = '';
        stockTypeSelect.value = 'all';
        enableProductFilters(false);
        summaryStrip.style.display = 'none';
        sizeTotalsBar.style.display = 'none';
        tbody.innerHTML = '<tr><td colspan="5" style="padding:46px 20px;text-align:center;color:#64748B;">' +
            '<div style="font-size:14.5px;font-weight:800;color:#0F172A;margin-bottom:4px;">Select a Distributor to View Stock</div>' +
            '<div style="font-size:12.5px;color:#64748B;">Click the search box above to load 10 distributors (scroll for 20 more).</div>' +
            '</td></tr>';
        showingText.textContent = 'No distributor selected';
        scrollHint.textContent = '';
        updateClearBtn();

        const url = new URL(window.location.href);
        url.searchParams.delete('distributor_id');
        window.history.replaceState({}, '', url.toString());

        distInput.focus();
        openDistMenu();
        fetchDistributors({ reset: true });
    });

    applyBtn.addEventListener('click', () => loadStock({ reset: true }));
    stockTypeSelect.addEventListener('change', () => loadStock({ reset: true }));
    prodInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadStock({ reset: true });
        }
    });

    resetBtn.addEventListener('click', () => {
        if (selectedDistId > 0) {
            prodInput.value = '';
            stockTypeSelect.value = 'all';
            loadStock({ reset: true });
        } else {
            distClearBtn.click();
        }
    });

    // Window infinite scroll for stock table (20 per batch)
    window.addEventListener('scroll', () => {
        if (!selectedDistId || stLoading || !stHasMore) return;
        const nearBottom = (window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 260);
        if (nearBottom) {
            loadStock({ reset: false });
        }
    }, { passive: true });

    // Initial load if URL had ?distributor_id=...
    updateClearBtn();
    if (selectedDistId > 0) {
        enableProductFilters(true);
        loadStock({ reset: true });
    }

    // History Drawer Helpers
    function statusStyle(st) {
        const s = String(st || '').toLowerCase();
        if (['delivered', 'completed', 'approved', 'confirmed'].includes(s)) return 'background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;';
        if (['dispatched', 'dispatch', 'invoiced'].includes(s)) return 'background:#F0F9FF;color:#0369A1;border:1px solid #BAE6FD;';
        if (['cancelled', 'returned', 'delayed', 'over_delayed', 'cancel_request'].includes(s)) return 'background:#FEF2F2;color:#B91C1C;border:1px solid #FCA5A5;';
        return 'background:#FFFBEB;color:#B45309;border:1px solid #FCD34D;';
    }

    window.openDsHistoryDrawer = async function (distId, itemId) {
        const bd = document.getElementById('dsHistoryDrawerBackdrop');
        const body = document.getElementById('dsHistBody');
        if (!bd || !body) return;

        document.getElementById('dsHistTitle').textContent = 'Stock History';
        document.getElementById('dsHistSub').textContent = 'Loading details...';
        body.innerHTML = '<div style="padding:36px 12px;text-align:center;color:#64748B;font-size:13px;">Loading history...</div>';

        bd.style.display = 'flex';
        requestAnimationFrame(() => bd.classList.add('is-active'));

        try {
            const params = new URLSearchParams({
                distributor_id: String(distId),
                clothing_item_id: String(itemId),
            });
            const res = await fetch(historyEndpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) {
                body.innerHTML = '<div style="padding:24px;color:#DC2626;font-size:13px;">' + esc(data.error || 'Failed to load history.') + '</div>';
                return;
            }

            const p = data.product || {};
            const d = data.distributor || {};
            const sum = data.summary || {};

            document.getElementById('dsHistTitle').textContent = p.name || 'Stock History';
            document.getElementById('dsHistSub').textContent = [d.name, p.sku].filter(Boolean).join(' • ');

            const pImg = p.image_url
                ? '<img src="' + esc(p.image_url) + '" alt="" style="width:46px;height:46px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;flex-shrink:0;">'
                : '<div style="width:46px;height:46px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;display:grid;place-items:center;font-size:10px;font-weight:800;color:#64748B;flex-shrink:0;">SKU</div>';

            let html = '';

            // Product Card + KPIs
            html += '<div style="border:1px solid #CBD5E1;border-radius:2px;padding:12px;background:#F8FAFC;display:flex;flex-direction:column;gap:10px;">' +
                '<div style="display:flex;align-items:center;gap:10px;">' +
                    pImg +
                    '<div style="min-width:0;">' +
                        '<div style="font-size:14px;font-weight:800;color:#0F172A;">' + esc(p.name) + '</div>' +
                        '<div style="font-size:11.5px;color:#64748B;">' + esc(p.sku) + (p.category ? (' • ' + esc(p.category)) : '') + '</div>' +
                    '</div>' +
                '</div>' +
                '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">' +
                    '<div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;padding:7px 9px;">' +
                        '<div style="font-size:10px;font-weight:800;color:#64748B;text-transform:uppercase;">Purchased (IN)</div>' +
                        '<div style="font-size:15px;font-weight:800;color:#15803D;">' + esc(sum.total_purchased || 0) + ' pcs</div>' +
                    '</div>' +
                    '<div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;padding:7px 9px;">' +
                        '<div style="font-size:10px;font-weight:800;color:#64748B;text-transform:uppercase;">Sold (OUT)</div>' +
                        '<div style="font-size:15px;font-weight:800;color:#B45309;">' + esc(sum.total_sold || 0) + ' pcs</div>' +
                    '</div>' +
                    '<div style="background:#FFFFFF;border:1px solid #BFDBFE;border-radius:2px;padding:7px 9px;">' +
                        '<div style="font-size:10px;font-weight:800;color:#1D4ED8;text-transform:uppercase;">Current Stock</div>' +
                        '<div style="font-size:15px;font-weight:800;color:#1D4ED8;">' + esc(sum.current_qty || 0) + ' pcs</div>' +
                    '</div>' +
                '</div>' +
            '</div>';

            // Current Available Breakdown
            html += '<div><h4 class="ds-drawer-sec-title"><span>Current Stock Breakdown</span><span>' + esc(sum.current_qty || 0) + ' pcs</span></h4>';
            if (Array.isArray(data.current_colors) && data.current_colors.length > 0) {
                html += renderBreakdownHtml({ colors: data.current_colors });
            } else {
                html += '<div style="font-size:12px;color:#64748B;padding:10px;border:1px solid #E2E8F0;border-radius:2px;">No color/size split available.</div>';
            }
            html += '</div>';

            // Partner Sale History (OUT)
            const sales = Array.isArray(data.sales) ? data.sales : [];
            html += '<div><h4 class="ds-drawer-sec-title"><span>Partner Sale History (OUT)</span><span>' + sales.length + ' orders</span></h4>';
            if (sales.length === 0) {
                html += '<div style="font-size:12px;color:#64748B;padding:12px;border:1px dashed #CBD5E1;border-radius:2px;text-align:center;">Is product ki abhi tak koi partner sale nahi hui.</div>';
            } else {
                html += '<div style="display:flex;flex-direction:column;gap:8px;">';
                sales.forEach((s) => {
                    const pMeta = [s.partner_code, s.partner_city, s.partner_phone].filter(Boolean).join(' • ');
                    html += '<div class="ds-hist-card">' +
                        '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">' +
                            '<div style="min-width:0;">' +
                                '<div style="font-size:13px;font-weight:800;color:#0F172A;">' + esc(s.partner_name) + '</div>' +
                                (pMeta ? '<div style="font-size:11px;color:#64748B;">' + esc(pMeta) + '</div>' : '') +
                            '</div>' +
                            '<span class="ds-hist-badge" style="' + statusStyle(s.status) + '">' + esc(String(s.status || '').replace(/_/g, ' ')) + '</span>' +
                        '</div>' +
                        '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;font-size:11.5px;color:#334155;padding-top:4px;border-top:1px solid #F1F5F9;">' +
                            '<span><strong>' + esc(s.order_number) + '</strong> • ' + esc(s.quantity) + ' pcs • ₹' + esc(Math.round(s.line_total || 0)) + '</span>' +
                            '<span style="color:#64748B;font-size:11px;">' + esc(s.date) + '</span>' +
                        '</div>' +
                        (s.courier_lr ? '<div style="font-size:11px;color:#0369A1;font-weight:600;">' + esc(s.courier_lr) + '</div>' : '') +
                        (Array.isArray(s.colors) && s.colors.length > 0 ? renderBreakdownHtml({ colors: s.colors }) : '') +
                        (s.view_url ? '<div style="text-align:right;"><a href="' + esc(s.view_url) + '" style="font-size:11px;font-weight:700;color:#1D4ED8;text-decoration:none;">View Order &rarr;</a></div>' : '') +
                    '</div>';
                });
                html += '</div>';
            }
            html += '</div>';

            // Purchase History (IN)
            const purchases = Array.isArray(data.purchases) ? data.purchases : [];
            html += '<div><h4 class="ds-drawer-sec-title"><span>Purchase History (Factory IN)</span><span>' + purchases.length + ' POs</span></h4>';
            if (purchases.length === 0) {
                html += '<div style="font-size:12px;color:#64748B;padding:12px;border:1px dashed #CBD5E1;border-radius:2px;text-align:center;">No purchase records found.</div>';
            } else {
                html += '<div style="display:flex;flex-direction:column;gap:8px;">';
                purchases.forEach((po) => {
                    html += '<div class="ds-hist-card">' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">' +
                            '<div><strong style="font-size:12.5px;color:#0F172A;">' + esc(po.purchase_number) + '</strong>' + (po.bill_number ? ' <span style="font-size:11px;color:#64748B;">(' + esc(po.bill_number) + ')</span>' : '') + '</div>' +
                            '<span class="ds-hist-badge" style="' + statusStyle(po.status) + '">' + esc(po.status) + '</span>' +
                        '</div>' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:#334155;">' +
                            '<span><strong>+' + esc(po.quantity) + ' pcs</strong> • ₹' + esc(Math.round(po.line_total || 0)) + '</span>' +
                            '<span style="color:#64748B;font-size:11px;">' + esc(po.delivered_at || po.date) + '</span>' +
                        '</div>' +
                        (po.edit_url ? '<div style="text-align:right;"><a href="' + esc(po.edit_url) + '" style="font-size:11px;font-weight:700;color:#1D4ED8;text-decoration:none;">Open PO &rarr;</a></div>' : '') +
                    '</div>';
                });
                html += '</div>';
            }
            html += '</div>';

            // Stock Movements Log
            const movements = Array.isArray(data.movements) ? data.movements : [];
            if (movements.length > 0) {
                html += '<div><h4 class="ds-drawer-sec-title"><span>Stock Movements Log</span><span>' + movements.length + '</span></h4>' +
                    '<div style="display:flex;flex-direction:column;gap:6px;">';
                movements.forEach((m) => {
                    const isIn = m.direction === 'IN';
                    html += '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:7px 10px;border:1px solid #E2E8F0;border-radius:2px;font-size:11.5px;">' +
                        '<div style="min-width:0;">' +
                            '<span class="ds-hist-badge" style="' + (isIn ? 'background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;' : 'background:#FEF2F2;color:#B91C1C;border:1px solid #FCA5A5;') + 'margin-right:6px;">' + (isIn ? 'IN +' : 'OUT -') + esc(m.quantity) + '</span>' +
                            '<span style="color:#334155;">' + esc(m.notes) + '</span>' +
                        '</div>' +
                        '<span style="color:#94A3B8;font-size:10.5px;white-space:nowrap;">' + esc(m.date) + '</span>' +
                    '</div>';
                });
                html += '</div></div>';
            }

            body.innerHTML = html;
        } catch (err) {
            body.innerHTML = '<div style="padding:24px;color:#DC2626;font-size:13px;">Network error while loading history.</div>';
        }
    };

    window.closeDsHistoryDrawer = function () {
        const bd = document.getElementById('dsHistoryDrawerBackdrop');
        if (!bd) return;
        bd.classList.remove('is-active');
        setTimeout(() => { bd.style.display = 'none'; }, 220);
    };

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const bd = document.getElementById('dsHistoryDrawerBackdrop');
            if (bd && bd.style.display === 'flex') closeDsHistoryDrawer();
        }
    });
})();
</script>
@endpush
