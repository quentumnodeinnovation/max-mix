@extends('layouts.app')

@section('title', 'All Partners')
@section('breadcrumb', 'Management / Partner')
@section('page_title', 'All Partners')

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .enterprise-table-card,
.main-content .table-wrap-bordered,
.main-content .table-action-btn,
.main-content .btn,
.main-content input,
.main-content select,
.pm-filter-panel,
.pm-autocomplete-menu {
    border-radius: 2px !important;
}
.pm-input {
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
.pm-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.pm-collapse-panel {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.pm-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.pm-autocomplete-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
    z-index: 1200;
    max-height: 260px;
    overflow-y: auto;
    display: none;
}
.pm-autocomplete-item {
    padding: 8px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.pm-autocomplete-item:hover {
    background: #F8FAFC;
}
.pm-autocomplete-item:last-child {
    border-bottom: none;
}
.main-wrapper,
.main-content,
.page-content {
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
    min-width: 860px;
}
@keyframes partnerSkeletonShimmer {
    0% { background-position: -400px 0; }
    100% { background-position: 400px 0; }
}
.partner-skeleton-bar {
    height: 12px;
    border-radius: 2px;
    background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
    background-size: 800px 100%;
    animation: partnerSkeletonShimmer 1.2s infinite linear;
}
</style>
@endpush

@section('sub_header')
    @php
        $hasFilters = request()->hasAny(['search', 'distributor_id', 'from_date', 'to_date']) &&
            ($search !== '' || $distributorId || $fromDate || $toDate);
    @endphp
    <section class="profile-sub-toolbar" aria-label="Partner Directory Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">
                    @if ($tab === 'active')
                        Active Partners
                    @elseif ($tab === 'disabled')
                        Disabled Partners
                    @else
                        All Partners
                    @endif
                </h1>
            </div>

            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-sm {{ $hasFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="partnerFilterToggleBtn"
                    aria-expanded="{{ $hasFilters ? 'true' : 'false' }}"
                    aria-controls="partnerFilterPanel"
                    title="Toggle Filter Options"
                    onclick="togglePartnerFilterPanel()"
                    style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div class="page-content" style="padding-top:0;">
    @php
        $hasFilters = request()->hasAny(['search', 'distributor_id', 'from_date', 'to_date']) &&
            ($search !== '' || $distributorId || $fromDate || $toDate);
        $selectedDistObj = $distributorId ? $distributors->firstWhere('id', (int) $distributorId) : null;
        $selectedDistLabel = $selectedDistObj ? ($selectedDistObj->name . ' (' . ($selectedDistObj->distributor_code ?? 'RD-AREA') . ')') : '';
    @endphp

    <!-- Master-Style Collapsible Filter Panel -->
    <div id="partnerFilterPanel"
         class="pm-collapse-panel pm-filter-panel {{ $hasFilters ? 'is-open' : '' }}"
         style="{{ $hasFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Partners</span>
                <button type="button" onclick="togglePartnerFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('partners.index') }}" style="display:grid;grid-template-columns:minmax(220px, 2fr) minmax(180px, 1.3fr) repeat(2, minmax(135px, 1fr)) auto;gap:10px;align-items:center;">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div style="position:relative;">
                    <input
                        type="search"
                        name="search"
                        id="partnerSearchInput"
                        class="pm-input"
                        placeholder="Search partner name, RPF ID, owner, phone..."
                        value="{{ $search }}"
                        autocomplete="off"
                    >
                    <div id="partnerSearchSuggestions" class="pm-autocomplete-menu"></div>
                </div>

                <div style="position:relative;">
                    <input type="hidden" name="distributor_id" id="partnerDistIdInput" value="{{ $distributorId }}">
                    <input
                        type="search"
                        id="partnerDistSearchInput"
                        autocomplete="off"
                        class="pm-input"
                        placeholder="All Distributors"
                        aria-label="Filter by Distributor"
                        value="{{ $selectedDistLabel }}"
                    >
                    <div id="partnerDistMenu" class="pm-autocomplete-menu"></div>
                </div>

                <input type="date" name="from_date" title="From Date" aria-label="From Date" value="{{ $fromDate }}" class="pm-input">
                <input type="date" name="to_date" title="To Date" aria-label="To Date" value="{{ $toDate }}" class="pm-input">

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply Filter</span>
                    </button>
                    @if ($hasFilters)
                        <a href="{{ route('partners.index', ['tab' => $tab]) }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Bordered Table View -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="width:46px;text-align:center;">#</th>
                        <th style="min-width:120px;">Partner ID</th>
                        <th style="min-width:210px;">Partner / Shop</th>
                        <th style="min-width:180px;">Distributor</th>
                        <th style="min-width:190px;">Contact &amp; Location</th>
                        <th style="text-align:center;min-width:80px;">Status</th>
                        <th style="text-align:right;min-width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="partnersTableBody">
                    @include('partners._rows')
                </tbody>
                <tbody id="partnersSkeletonRows" style="display:none;">
                    @for ($s = 0; $s < 3; $s++)
                        <tr>
                            <td style="text-align:center;"><div class="partner-skeleton-bar" style="width:20px;margin:auto;"></div></td>
                            <td>
                                <div class="partner-skeleton-bar" style="width:90px;margin-bottom:6px;"></div>
                                <div class="partner-skeleton-bar" style="width:75px;height:10px;"></div>
                            </td>
                            <td>
                                <div class="partner-skeleton-bar" style="width:150px;margin-bottom:6px;"></div>
                                <div class="partner-skeleton-bar" style="width:110px;height:10px;"></div>
                            </td>
                            <td>
                                <div class="partner-skeleton-bar" style="width:120px;margin-bottom:6px;"></div>
                                <div class="partner-skeleton-bar" style="width:80px;height:10px;"></div>
                            </td>
                            <td>
                                <div class="partner-skeleton-bar" style="width:100px;margin-bottom:6px;"></div>
                                <div class="partner-skeleton-bar" style="width:130px;height:10px;"></div>
                            </td>
                            <td style="text-align:center;"><div class="partner-skeleton-bar" style="width:28px;height:28px;margin:auto;"></div></td>
                            <td><div class="partner-skeleton-bar" style="width:110px;height:28px;margin-left:auto;"></div></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar" style="padding:12px 16px;">
            <div class="table-footer-status">
                Showing <strong id="partnersLoadedCount">{{ $partners->count() }}</strong> of <strong>{{ $partners->total() }}</strong> partners
            </div>
            <div id="partnersAllLoadedMsg" style="font-size:12px;color:#64748B;{{ $partners->hasMorePages() ? 'display:none;' : 'display:block;' }}">
                All partners loaded
            </div>
        </div>
        <div id="partnersScrollSentinel" style="height:1px;width:100%;"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function togglePartnerFilterPanel(forceState) {
    const panel = document.getElementById('partnerFilterPanel');
    const btn = document.getElementById('partnerFilterToggleBtn');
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

function escPartnerHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', () => {
    const pInput = document.getElementById('partnerSearchInput');
    const pMenu = document.getElementById('partnerSearchSuggestions');
    let pTimer = null;

    if (pInput && pMenu) {
        pInput.addEventListener('input', () => {
            const q = pInput.value.trim();
            clearTimeout(pTimer);
            if (q.length < 1) {
                pMenu.style.display = 'none';
                pMenu.innerHTML = '';
                return;
            }
            pTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("partners.index") }}?autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    if (items.length === 0) {
                        pMenu.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No exact match — click Apply Filter for related search.</div>';
                        pMenu.style.display = 'block';
                        return;
                    }
                    pMenu.innerHTML = items.map((p) => {
                        const sub = [p.partner_code, p.owner_name, p.phone, p.city].filter(Boolean).join(' • ');
                        return '<div class="pm-autocomplete-item" data-pick="' + escPartnerHtml(p.partner_code || p.shop_name) + '">' +
                            '<div><div style="font-weight:700;color:#0F172A;">' + escPartnerHtml(p.shop_name) + '</div>' +
                            (sub ? '<div style="font-size:11px;color:#64748B;">' + escPartnerHtml(sub) + '</div>' : '') +
                            '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                    }).join('');
                    pMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });

        pMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pm-autocomplete-item');
            if (!item) return;
            pInput.value = item.getAttribute('data-pick') || '';
            pMenu.style.display = 'none';
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#partnerSearchInput') && !e.target.closest('#partnerSearchSuggestions')) {
                pMenu.style.display = 'none';
            }
        });
    }

    const dInput = document.getElementById('partnerDistSearchInput');
    const dIdInput = document.getElementById('partnerDistIdInput');
    const dMenu = document.getElementById('partnerDistMenu');
    let dTimer = null;

    if (dInput && dMenu && dIdInput) {
        dInput.addEventListener('input', () => {
            const q = dInput.value.trim();
            clearTimeout(dTimer);
            if (q.length < 1) {
                dIdInput.value = '';
                dMenu.style.display = 'none';
                dMenu.innerHTML = '';
                return;
            }
            dTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("partners.index") }}?distributor_autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    dMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching distributor found.</div>'
                        : items.map((d) => {
                            const label = d.name + ' (' + (d.distributor_code || 'RD-AREA') + ')';
                            const sub = [d.distributor_code, d.city].filter(Boolean).join(' • ');
                            return '<div class="pm-autocomplete-item" data-dist-id="' + d.id + '" data-dist-label="' + escPartnerHtml(label) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escPartnerHtml(d.name) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escPartnerHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    dMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });

        dMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pm-autocomplete-item');
            if (!item) return;
            dIdInput.value = item.getAttribute('data-dist-id') || '';
            dInput.value = item.getAttribute('data-dist-label') || '';
            dMenu.style.display = 'none';
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#partnerDistSearchInput') && !e.target.closest('#partnerDistMenu')) {
                dMenu.style.display = 'none';
            }
        });
    }

    // Infinite Scroll with Skeleton Effect (20 per batch, works with & without filters)
    let partnersPage = 1;
    let partnersHasMore = {{ $partners->hasMorePages() ? 'true' : 'false' }};
    let partnersLoading = false;
    const partnersTbody = document.getElementById('partnersTableBody');
    const partnersSkeleton = document.getElementById('partnersSkeletonRows');
    const partnersSentinel = document.getElementById('partnersScrollSentinel');
    const partnersLoadedCountEl = document.getElementById('partnersLoadedCount');
    const partnersAllLoadedEl = document.getElementById('partnersAllLoadedMsg');

    async function loadMorePartnersWithSkeleton() {
        if (!partnersHasMore || partnersLoading || !partnersTbody) return;
        partnersLoading = true;
        if (partnersSkeleton) partnersSkeleton.style.display = 'table-row-group';

        const nextPage = partnersPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(nextPage));
        url.searchParams.set('load_more', '1');

        try {
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data.html) {
                partnersTbody.insertAdjacentHTML('beforeend', data.html);
            }
            partnersPage = nextPage;
            partnersHasMore = !!data.has_more;
            if (partnersLoadedCountEl) {
                partnersLoadedCountEl.textContent = String(partnersTbody.querySelectorAll('tr').length);
            }
            if (!partnersHasMore && partnersAllLoadedEl) {
                partnersAllLoadedEl.style.display = 'block';
            }
        } catch (_) {
        } finally {
            partnersLoading = false;
            if (partnersSkeleton) partnersSkeleton.style.display = 'none';
        }
    }

    if (partnersSentinel && 'IntersectionObserver' in window) {
        const pObserver = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && partnersHasMore && !partnersLoading) {
                loadMorePartnersWithSkeleton();
            }
        }, { rootMargin: '220px' });
        pObserver.observe(partnersSentinel);
    }
});
</script>
@endpush
