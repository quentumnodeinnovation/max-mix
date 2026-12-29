@extends('layouts.app')

@section('title', 'Edit Requests')
@section('breadcrumb', 'Management / Distributor Requests / Edit Requests')
@section('page_title', 'Edit Requests')

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .card,
.main-content .enterprise-table-card,
.main-content .btn,
.main-content input,
.main-content select,
.main-content textarea {
    border-radius: 2px !important;
}
.main-content {
    padding-top: 12px !important;
}
.er-input {
    width: 100%;
    height: 36px;
    padding: 5px 10px;
    border: 1px solid #CBD5E1;
    border-radius: 2px !important;
    background: #FFFFFF;
    font-size: 13px;
    color: #0F172A;
}
.er-collapse-panel {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.3s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.22s ease, transform 0.24s ease, margin-bottom 0.24s ease;
}
.er-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
@keyframes erShimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
.er-skel-bar {
    height: 12px;
    border-radius: 2px;
    background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
    background-size: 200% 100%;
    animation: erShimmer 1.2s ease-in-out infinite;
}
</style>
@endpush

@section('sub_header')
    @php
        $hasErFilters = !empty($search) || (int) ($distributorId ?? 0) > 0 || ($reqStatus && $reqStatus !== 'all') || !empty($fromDate) || !empty($toDate);
    @endphp
    <section class="profile-sub-toolbar" aria-label="Edit Requests Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Edit Requests</h1>
            </div>
            <div class="profile-toolbar-right">
                <button
                    type="button"
                    id="erFilterToggleBtn"
                    class="btn btn-sm {{ $hasErFilters ? 'btn-primary' : 'btn-outline' }}"
                    onclick="toggleErFilterPanel()"
                    style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Filter</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $hasErFilters = !empty($search) || (int) ($distributorId ?? 0) > 0 || ($reqStatus && $reqStatus !== 'all') || !empty($fromDate) || !empty($toDate);
@endphp
<div style="display:flex;flex-direction:column;">

    <!-- Collapsible Filter Panel -->
    <div id="erFilterPanel" class="er-collapse-panel {{ $hasErFilters ? 'is-open' : '' }}" style="{{ $hasErFilters ? 'max-height:420px;' : '' }}">
        <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Edit Requests</span>
                <button type="button" onclick="toggleErFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('orders.edit-requests') }}" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(170px, 1fr));gap:10px;align-items:center;">
                <input type="search" name="search" value="{{ $search ?? '' }}" placeholder="Search Order No., reason..." class="er-input" autocomplete="off">
                <select name="distributor_id" class="er-input" aria-label="Distributor">
                    <option value="0">All Distributors</option>
                    @foreach (($distributors ?? collect()) as $d)
                        <option value="{{ $d->id }}" {{ (int) ($distributorId ?? 0) === $d->id ? 'selected' : '' }}>{{ $d->name }}{{ $d->distributor_code ? ' (' . $d->distributor_code . ')' : '' }}</option>
                    @endforeach
                </select>
                <select name="status" class="er-input" aria-label="Status">
                    <option value="all" {{ $reqStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="pending" {{ $reqStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ $reqStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ $reqStatus === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="used" {{ $reqStatus === 'used' ? 'selected' : '' }}>Used</option>
                </select>
                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" title="From Date" class="er-input">
                <input type="date" name="to_date" value="{{ $toDate ?? '' }}" title="To Date" class="er-input">
                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:36px;padding:0 16px;border-radius:2px;font-weight:700;">Apply</button>
                    @if ($hasErFilters)
                        <a href="{{ route('orders.edit-requests') }}" class="btn btn-outline btn-sm" style="height:36px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:165px;">Order / Partner</th>
                        <th style="min-width:165px;">Distributor</th>
                        <th style="min-width:130px;">Status / Timer</th>
                        <th style="min-width:155px;">Requested At</th>
                        <th style="text-align:right;min-width:165px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="erTableBody">
                    @include('orders._edit_request_rows', ['editRequests' => $editRequests])
                </tbody>
            </table>
        </div>
        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="erLoadedCount">{{ $editRequests->count() }}</strong> of <strong>{{ $editRequests->total() }}</strong> requests
            </div>
            <div class="table-preload-container">
                <div id="erPreloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Loading next 20 requests...</span>
                </div>
            </div>
            <div id="erAllLoadedMsg" class="table-all-loaded-msg" style="{{ $editRequests->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $editRequests->total() }} requests loaded &bull;</span>
            </div>
        </div>
        <div id="erScrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>

<!-- Right-Side Request History Tracking Drawer -->
<div id="erHistoryDrawerBackdrop"
     style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);z-index:10045;opacity:0;transition:opacity 0.22s ease;"
     onclick="if(event.target===this) closeErHistoryDrawer();">
    <aside id="erHistoryDrawer"
           role="dialog"
           aria-modal="true"
           style="position:fixed;top:0;right:0;height:100vh;width:min(460px,100vw);background:#FFFFFF;border-left:1px solid #CBD5E1;box-shadow:-12px 0 40px rgba(15,23,42,0.22);display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.28s cubic-bezier(0.22,1,0.36,1);">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-shrink:0;">
            <div>
                <h3 id="erHistTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Request History</h3>
                <div id="erHistSub" style="font-size:11.5px;color:#64748B;margin-top:2px;">Distributor • Partner</div>
            </div>
            <button type="button" onclick="closeErHistoryDrawer()" aria-label="Close" style="width:28px;height:28px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;font-size:17px;line-height:1;cursor:pointer;">&times;</button>
        </div>
        <div id="erHistTimeline" style="flex:1 1 auto;min-height:0;overflow-y:auto;padding:16px 18px;"></div>
    </aside>
</div>

<!-- Approve / Reject Remark Modal -->
<div id="reviewReqModalBackdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.48);z-index:10050;align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this) closeReviewReqModal();">
    <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;width:100%;max-width:440px;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.28);">
        <form id="reviewReqForm" method="POST" action="#">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action" id="reviewReqActionInput" value="approve">
            <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;justify-content:space-between;align-items:center;">
                <h3 id="reviewReqTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Review Request</h3>
                <button type="button" onclick="closeReviewReqModal()" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:26px;height:26px;border-radius:2px;cursor:pointer;font-size:15px;">&times;</button>
            </div>
            <div style="padding:16px 18px;">
                <label style="display:block;font-size:11.5px;font-weight:700;color:#334155;text-transform:uppercase;margin-bottom:6px;">Admin Remark</label>
                <textarea name="admin_notes" id="reviewReqRemark" rows="3" class="form-control" style="width:100%;border-radius:2px;" placeholder="Enter approval/rejection remark..."></textarea>
            </div>
            <div style="padding:12px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="closeReviewReqModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
                <button type="submit" id="reviewReqSubmitBtn" class="btn btn-primary btn-sm" style="border-radius:2px;font-weight:700;">Confirm</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleErFilterPanel(forceState) {
    const panel = document.getElementById('erFilterPanel');
    const btn = document.getElementById('erFilterToggleBtn');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    if (shouldOpen) {
        panel.classList.add('is-open');
        panel.style.maxHeight = (panel.scrollHeight + 180) + 'px';
    } else {
        panel.style.maxHeight = panel.scrollHeight + 'px';
        requestAnimationFrame(() => { panel.classList.remove('is-open'); panel.style.maxHeight = '0px'; });
    }
    if (btn) {
        btn.classList.toggle('btn-primary', shouldOpen);
        btn.classList.toggle('btn-outline', !shouldOpen);
    }
}
function escErHtml(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function formatReadMoreText(text, idKey) {
    const words = String(text || '').trim().split(/\s+/).filter(Boolean);
    if (words.length <= 20) return escErHtml(text);
    const shortTxt = escErHtml(words.slice(0, 20).join(' ')) + '...';
    const fullTxt = escErHtml(text);
    return '<span id="erShort-' + idKey + '">' + shortTxt + ' <button type="button" onclick="document.getElementById(\'erShort-' + idKey + '\').style.display=\'none\';document.getElementById(\'erFull-' + idKey + '\').style.display=\'inline\';" style="border:0;background:none;color:#2563EB;font-weight:700;font-size:11px;cursor:pointer;padding:0;">Read more</button></span>' +
           '<span id="erFull-' + idKey + '" style="display:none;">' + fullTxt + ' <button type="button" onclick="document.getElementById(\'erFull-' + idKey + '\').style.display=\'none\';document.getElementById(\'erShort-' + idKey + '\').style.display=\'inline\';" style="border:0;background:none;color:#64748B;font-weight:700;font-size:11px;cursor:pointer;padding:0;">Less</button></span>';
}

function openErHistoryDrawer(btn) {
    let data = {};
    try { data = JSON.parse(btn.getAttribute('data-history') || '{}'); } catch (_) {}
    document.getElementById('erHistTitle').textContent = 'History — ' + (data.order_number || 'Order');
    document.getElementById('erHistSub').textContent = [data.distributor || '—', data.partner || '—'].join(' • ');

    const reqs = Array.isArray(data.requests) ? data.requests : [];
    const box = document.getElementById('erHistTimeline');
    if (!reqs.length) {
        box.innerHTML = '<div style="padding:20px;text-align:center;color:#64748B;font-size:13px;">No history found.</div>';
    } else {
        box.innerHTML = '<div style="position:relative;padding-left:22px;border-left:2px solid #CBD5E1;display:flex;flex-direction:column;gap:14px;">' +
            reqs.map((r, i) => {
                const st = r.status || 'pending';
                const dotColor = st === 'approved' ? '#16A34A' : (st === 'rejected' ? '#DC2626' : (st === 'used' ? '#475569' : '#D97706'));
                const bg = st === 'approved' ? '#ECFDF5' : (st === 'rejected' ? '#FEF2F2' : (st === 'used' ? '#F8FAFC' : '#FFFBEB'));
                return '<div style="position:relative;border:1px solid #CBD5E1;border-radius:2px;background:#FFFFFF;padding:10px 12px;">' +
                    '<span style="position:absolute;left:-29px;top:14px;width:12px;height:12px;border-radius:50%;background:' + dotColor + ';border:2px solid #FFFFFF;box-shadow:0 0 0 1px ' + dotColor + ';"></span>' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">' +
                        '<span style="font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;background:' + bg + ';color:' + dotColor + ';border:1px solid ' + dotColor + ';">' + escErHtml(st.toUpperCase()) + '</span>' +
                        '<span style="font-size:10.5px;color:#64748B;font-weight:600;">' + escErHtml(r.created_at) + '</span>' +
                    '</div>' +
                    '<div style="margin-top:8px;display:flex;flex-direction:column;gap:7px;">' +
                        '<div style="align-self:flex-end;max-width:88%;background:#EFF6FF;border:1px solid #93C5FD;border-radius:2px;padding:7px 10px;font-size:12px;color:#0F172A;line-height:1.45;">' +
                            '<div style="font-size:9.5px;font-weight:800;color:#1D4ED8;text-transform:uppercase;margin-bottom:2px;text-align:right;">Distributor</div>' +
                            '<div>' + formatReadMoreText(r.reason, 'rs-' + i) + '</div>' +
                        '</div>' +
                        (r.admin_notes
                            ? '<div style="align-self:flex-start;max-width:88%;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:7px 10px;font-size:12px;color:#0F172A;line-height:1.45;">' +
                                '<div style="font-size:9.5px;font-weight:800;color:#475569;text-transform:uppercase;margin-bottom:2px;">Admin' + (r.reviewer ? ' • ' + escErHtml(r.reviewer) : '') + '</div>' +
                                '<div>' + formatReadMoreText(r.admin_notes, 'ad-' + i) + '</div>' +
                              '</div>'
                            : '') +
                    '</div>' +
                    (r.edit_summary ? '<div style="margin-top:7px;font-size:11px;color:#065F46;background:#ECFDF5;border:1px solid #86EFAC;border-radius:2px;padding:4px 7px;font-weight:600;"><strong>Edited:</strong> ' + escErHtml(r.edit_summary) + '</div>' : '') +
                    (r.reviewed_at ? '<div style="margin-top:4px;font-size:10.5px;color:#64748B;">Reviewed: ' + escErHtml(r.reviewed_at) + (r.reviewer ? ' by ' + escErHtml(r.reviewer) : '') + '</div>' : '') +
                    (r.used_at ? '<div style="margin-top:2px;font-size:10.5px;color:#475569;font-weight:600;">Edited at: ' + escErHtml(r.used_at) + '</div>' : '') +
                '</div>';
            }).join('') + '</div>';
    }

    const bd = document.getElementById('erHistoryDrawerBackdrop');
    const dr = document.getElementById('erHistoryDrawer');
    document.body.style.overflow = 'hidden';
    bd.style.display = 'block';
    requestAnimationFrame(() => { bd.style.opacity = '1'; dr.style.transform = 'translateX(0)'; });
}

function closeErHistoryDrawer() {
    const bd = document.getElementById('erHistoryDrawerBackdrop');
    const dr = document.getElementById('erHistoryDrawer');
    document.body.style.overflow = '';
    if (!bd || !dr) return;
    bd.style.opacity = '0';
    dr.style.transform = 'translateX(100%)';
    setTimeout(() => { bd.style.display = 'none'; }, 260);
}

function openReviewReqModal(url, action, orderNo) {
    document.getElementById('reviewReqForm').action = url;
    document.getElementById('reviewReqActionInput').value = action;
    document.getElementById('reviewReqTitle').textContent = (action === 'approve' ? 'Approve' : 'Reject') + ' Edit Request — ' + orderNo;
    document.getElementById('reviewReqRemark').value = '';
    const btn = document.getElementById('reviewReqSubmitBtn');
    btn.textContent = action === 'approve' ? 'Approve Request' : 'Reject Request';
    btn.style.background = action === 'approve' ? '#16A34A' : '#DC2626';
    btn.style.borderColor = action === 'approve' ? '#16A34A' : '#DC2626';
    document.getElementById('reviewReqModalBackdrop').style.display = 'flex';
}
function closeReviewReqModal() {
    document.getElementById('reviewReqModalBackdrop').style.display = 'none';
}

function updateErCountdowns() {
    document.querySelectorAll('.er-countdown').forEach((el) => {
        const exp = new Date(el.getAttribute('data-expires') || '').getTime();
        if (!exp) return;
        const diff = exp - Date.now();
        if (diff <= 0) {
            el.textContent = 'Expired';
            el.style.color = '#DC2626';
            return;
        }
        const hrs = Math.floor(diff / 3600000);
        const mins = Math.floor((diff % 3600000) / 60000);
        const secs = Math.floor((diff % 60000) / 1000);
        el.textContent = hrs + 'h ' + String(mins).padStart(2, '0') + 'm ' + String(secs).padStart(2, '0') + 's left';
    });
}
updateErCountdowns();
setInterval(updateErCountdowns, 1000);

document.addEventListener('DOMContentLoaded', () => {
    let erPage = {{ (int) $editRequests->currentPage() }};
    let erHasMore = {{ $editRequests->hasMorePages() ? 'true' : 'false' }};
    let erLoading = false;
    const erBody = document.getElementById('erTableBody');
    const erCount = document.getElementById('erLoadedCount');
    const erSpin = document.getElementById('erPreloadSpinner');
    const erAll = document.getElementById('erAllLoadedMsg');
    const erSentinel = document.getElementById('erScrollSentinel');

    const appendErSkel = () => {
        const frag = document.createDocumentFragment();
        for (let i = 0; i < 3; i++) {
            const tr = document.createElement('tr');
            tr.className = 'er-skel-row';
            tr.innerHTML = '<td><div class="er-skel-bar" style="width:72%;"></div></td><td><div class="er-skel-bar" style="width:70%;"></div></td><td><div class="er-skel-bar" style="width:60%;"></div></td><td><div class="er-skel-bar" style="width:65%;"></div></td><td><div class="er-skel-bar" style="width:75%;margin-left:auto;"></div></td>';
            frag.appendChild(tr);
        }
        erBody.appendChild(frag);
    };

    const loadMoreEr = async () => {
        if (!erHasMore || erLoading || !erBody) return;
        erLoading = true;
        if (erSpin) erSpin.style.display = 'inline-flex';
        appendErSkel();
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(erPage + 1));
        try {
            const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const data = await res.json();
            erBody.querySelectorAll('tr.er-skel-row').forEach((r) => r.remove());
            if (data.html) {
                const tmp = document.createElement('tbody');
                tmp.innerHTML = data.html;
                Array.from(tmp.querySelectorAll('tr')).forEach((r) => erBody.appendChild(r));
                erPage = data.current_page;
                erHasMore = !!data.has_more;
                if (erCount) erCount.textContent = erBody.querySelectorAll('tr.er-table-row').length;
                if (!erHasMore && erAll) erAll.style.display = 'flex';
                updateErCountdowns();
            }
        } catch (_) {
            erBody.querySelectorAll('tr.er-skel-row').forEach((r) => r.remove());
        } finally {
            erLoading = false;
            if (erSpin) erSpin.style.display = 'none';
        }
    };

    if ('IntersectionObserver' in window && erSentinel) {
        new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && erHasMore && !erLoading) loadMoreEr();
        }, { root: null, rootMargin: '250px', threshold: 0.1 }).observe(erSentinel);
    }
    window.addEventListener('scroll', () => {
        if (!erHasMore || erLoading) return;
        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 260) loadMoreEr();
    }, { passive: true });
});
</script>
@endpush
