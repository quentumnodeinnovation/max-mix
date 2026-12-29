@extends('layouts.app')

@php
    $activeTab = strtolower($tab ?? ($status ?? 'all'));
    $tabTitle = match($activeTab) {
        'pending' => 'Pending Stock',
        'available', 'approved' => 'Exchange Available',
        'sales' => 'Exchange Sales',
        default => 'Stock Exchanges',
    };
@endphp

@section('title', $tabTitle)
@section('breadcrumb', 'Stock Exchange / ' . $tabTitle)
@section('page_title', $tabTitle)

@section('sub_header')
    @php
        $hasExFilters = ($search !== '' || ($distributorId ?? 0) > 0 || !empty($fromDate) || !empty($toDate) || ($status !== 'all' && $status !== ''));
        $selDistLabel = isset($selectedDistributor) && $selectedDistributor
            ? trim($selectedDistributor->name . ($selectedDistributor->distributor_code ? " ({$selectedDistributor->distributor_code})" : ''))
            : '';
    @endphp
    <section class="profile-sub-toolbar" aria-label="Exchanges Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $tabTitle }}</h1>
            </div>
            <div class="profile-toolbar-right">
                <button
                    type="button"
                    id="exFilterToggleBtn"
                    aria-expanded="{{ $hasExFilters ? 'true' : 'false' }}"
                    aria-controls="exFilterDrawer"
                    style="display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 13px;border-radius:2px;border:1px solid {{ $hasExFilters ? '#0F172A' : '#CBD5E1' }};background:{{ $hasExFilters ? '#0F172A' : '#FFFFFF' }};color:{{ $hasExFilters ? '#FFFFFF' : '#0F172A' }};font-size:12.5px;font-weight:700;cursor:pointer;"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
<style>
.ex-collapse-panel {
    position: relative;
    z-index: 60;
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    padding: 0 18px;
    background: #FFFFFF;
    border: 1px solid transparent;
    border-top: 3px solid transparent;
    border-radius: 2px;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, padding 0.28s ease, border-color 0.24s ease, margin-bottom 0.28s ease;
}
.ex-collapse-panel.is-open {
    overflow: visible !important;
    max-height: 420px;
    opacity: 1;
    padding: 16px 18px 18px;
    border-color: #CBD5E1;
    border-top: 3px solid #2563EB;
    margin-bottom: 4px;
    transform: translateY(0);
    pointer-events: auto;
}
.ex-filter-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 12px;
    margin-bottom: 14px;
    border-bottom: 1px solid #F1F5F9;
}
.ex-filter-grid {
    display: grid;
    grid-template-columns: minmax(150px, 1fr) minmax(200px, 1.3fr) minmax(155px, 1fr) 145px 145px auto;
    gap: 8px;
    align-items: center;
}
@media (max-width: 1100px) {
    .ex-filter-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.ex-filter-ctrl {
    width: 100%;
    height: 40px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    font-size: 13px;
    color: #0F172A;
    background: #FFFFFF;
    box-sizing: border-box;
    outline: none;
}
.ex-filter-ctrl:focus {
    border-color: #2563EB;
}
</style>

<div style="display:flex;flex-direction:column;gap:14px;">
    <!-- Order-List Style Collapsible Filter Panel -->
    <div class="ex-collapse-panel {{ $hasExFilters ? 'is-open' : '' }}" id="exFilterDrawer">
        <div class="ex-filter-head">
            <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter {{ $tabTitle }}</span>
            <button type="button" onclick="toggleExFilterPanel(false)" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;height:26px;padding:0 10px;border-radius:2px;font-size:11.5px;font-weight:700;cursor:pointer;">Close</button>
        </div>
        <form method="GET" action="{{ route('exchanges.index') }}">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="ex-filter-grid">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search EXG code..." class="ex-filter-ctrl">

                <div style="position:relative;">
                    <input type="hidden" name="distributor_id" id="exDistIdInput" value="{{ ($distributorId ?? 0) > 0 ? $distributorId : 0 }}">
                    <input type="text"
                           id="exDistSearchInput"
                           class="ex-filter-ctrl"
                           autocomplete="off"
                           value="{{ $selDistLabel }}"
                           placeholder="Search distributor..."
                           style="padding-right:28px;"
                           onfocus="onExDistFocus()"
                           oninput="onExDistInput()">
                    <button type="button"
                            id="exDistClearBtn"
                            onclick="clearExDist()"
                            title="Clear Distributor"
                            style="display:{{ $selDistLabel ? 'block' : 'none' }};position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:20px;height:20px;border-radius:2px;cursor:pointer;font-size:12px;line-height:1;">&times;</button>
                    <div id="exDistDropdown"
                         style="display:none;position:absolute;left:0;min-width:290px;width:100%;top:calc(100% + 4px);z-index:90;background:#fff;border:1px solid #CBD5E1;border-radius:2px;box-shadow:0 16px 36px -8px rgba(15,23,42,0.18);max-height:240px;overflow-y:auto;"></div>
                </div>

                <select name="status" class="ex-filter-ctrl" style="padding-right:34px;">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ in_array($status, ['available', 'approved'], true) ? 'selected' : '' }}>Approved</option>
                    <option value="deal_done" {{ $status === 'deal_done' ? 'selected' : '' }}>Deal Done</option>
                    <option value="final" {{ $status === 'final' ? 'selected' : '' }}>Final</option>
                    <option value="packing" {{ $status === 'packing' ? 'selected' : '' }}>Packing</option>
                    <option value="dispatched" {{ $status === 'dispatched' ? 'selected' : '' }}>Dispatched</option>
                    <option value="delivered" {{ $status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="hold" {{ $status === 'hold' ? 'selected' : '' }}>Hold</option>
                    <option value="delayed" {{ $status === 'delayed' ? 'selected' : '' }}>Delayed</option>
                    <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>

                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="ex-filter-ctrl" title="From Date">
                <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="ex-filter-ctrl" title="To Date">

                <div style="display:flex;gap:6px;white-space:nowrap;">
                    <button type="submit" style="display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 16px;border:0;border-radius:2px;background:#0F172A;color:#FFFFFF;font-size:12.5px;font-weight:700;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        Apply Filter
                    </button>
                    @if ($hasExFilters)
                        <a href="{{ route('exchanges.index', ['tab' => $activeTab]) }}" style="display:inline-flex;align-items:center;height:40px;padding:0 12px;border:1px solid #CBD5E1;border-radius:2px;background:#FFFFFF;color:#334155;font-size:12.5px;font-weight:700;text-decoration:none;">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:10px 14px;border-radius:2px;font-size:13px;">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Enterprise Bordered Exchange Table -->
    <div class="enterprise-table-card" style="position:relative;z-index:1;border-radius:2px;border:1px solid #CBD5E1;">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:140px;">Exchange Code</th>
                        <th style="min-width:170px;">Owner Distributor</th>
                        <th style="min-width:210px;">Items &amp; Media</th>
                        <th style="min-width:180px;">Requested / Buyer</th>
                        <th style="min-width:165px;">Status &amp; Remark</th>
                        <th style="text-align:right;min-width:110px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="exchangeTableBody">
                    @include('exchanges._rows', ['exchanges' => $exchanges])
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="exLoadedCount">{{ $exchanges->count() }}</strong> of <strong>{{ $exchanges->total() }}</strong> exchanges
            </div>
            <div class="table-preload-container">
                <div id="exPreloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 exchanges...</span>
                </div>
            </div>
            <div id="exAllLoadedMsg" class="table-all-loaded-msg" style="{{ $exchanges->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $exchanges->total() }} exchanges loaded &bull;</span>
            </div>
        </div>
        <div id="exScrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>

<!-- Animated View Exchange Modal -->
<div id="viewExchangeBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeViewExchangeModal();">
    <div class="action-modal-card" style="max-width:640px;max-height:88vh;display:flex;flex-direction:column;" role="dialog" aria-modal="true">
        <button type="button" class="action-modal-close" onclick="closeViewExchangeModal()" aria-label="Close">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div style="padding:20px 24px 14px;border-bottom:1px solid #F1F5F9;display:flex;align-items:center;gap:12px;flex-shrink:0;">
            <div style="width:44px;height:44px;border-radius:12px;background:#F3E8FF;color:#7B1FA2;display:grid;place-items:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 id="vxTitle" style="margin:0;font-size:17px;font-weight:800;color:#0F172A;">Exchange Details</h2>
                    <span id="vxStatusPill" style="padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;"></span>
                </div>
                <div id="vxMeta" style="font-size:12px;color:#64748B;margin-top:2px;"></div>
            </div>
        </div>
        <div style="padding:18px 24px;overflow-y:auto;display:flex;flex-direction:column;gap:14px;">
            <div id="vxRemarkBox" style="display:none;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;border-radius:10px;padding:10px 12px;font-size:12.5px;font-weight:600;"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:12px 14px;font-size:12.5px;">
                <div><span style="color:#64748B;font-weight:600;">Owner:</span> <strong id="vxOwner">—</strong></div>
                <div><span style="color:#64748B;font-weight:600;">Requester / Buyer:</span> <strong id="vxRequester">—</strong></div>
                <div style="grid-column:1 / -1;"><span style="color:#64748B;font-weight:600;">Wanted Note:</span> <span id="vxWanted">—</span></div>
                <div id="vxOfferedWrap" style="grid-column:1 / -1;display:none;"><span style="color:#64748B;font-weight:600;">Offered Item:</span> <strong id="vxOffered"></strong></div>
            </div>
            <div>
                <div style="font-size:12px;font-weight:800;color:#475569;margin-bottom:6px;">EXCHANGE ITEMS</div>
                <div id="vxItemsList" style="display:flex;flex-direction:column;gap:6px;"></div>
            </div>
            <div id="vxMediaWrap" style="display:none;">
                <div style="font-size:12px;font-weight:800;color:#475569;margin-bottom:6px;">PHOTOS &amp; VIDEO</div>
                <div id="vxPhotosGrid" style="display:flex;gap:8px;flex-wrap:wrap;"></div>
                <a id="vxVideoLink" href="#" target="_blank" rel="noopener" class="btn btn-outline btn-sm" style="display:none;margin-top:8px;">Open Video</a>
            </div>
        </div>
        <div style="padding:12px 24px 18px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;">
            <button type="button" class="btn btn-primary btn-sm" id="vxReviewBtn">Update Status</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeViewExchangeModal()">Close</button>
        </div>
    </div>
</div>

<!-- Animated Review / Status Modal -->
<div id="reviewExchangeBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeReviewExchangeModal();">
    <div class="action-modal-card" style="max-width:480px;" role="dialog" aria-modal="true">
        <button type="button" class="action-modal-close" onclick="closeReviewExchangeModal()" aria-label="Close">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <form id="reviewExchangeForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <div style="padding:20px 24px 14px;border-bottom:1px solid #F1F5F9;">
                <h2 style="margin:0;font-size:16.5px;font-weight:800;color:#0F172A;">Review Exchange</h2>
                <div id="rxSubtitle" style="font-size:12px;color:#64748B;margin-top:2px;"></div>
            </div>
            <div style="padding:18px 24px;display:flex;flex-direction:column;gap:12px;">
                <div>
                    <label style="font-size:12px;font-weight:700;color:#334155;display:block;margin-bottom:4px;">Status *</label>
                    <select name="status" id="rxStatusSelect" class="form-control" style="width:100%;" onchange="toggleRxRemark()">
                        <option value="pending">Pending for Exchange</option>
                        <option value="pending">1. Pending (D1 Places Stock)</option>
                        <option value="approved">2. Approved (Admin Approves Listing)</option>
                        <option value="deal_done">3. Deal Done (D1 &amp; D2 Finalize Terms)</option>
                        <option value="final">4. Final (Admin Verifies Payment &amp; Transport)</option>
                        <option value="packing">5. Packing (D1 Packing)</option>
                        <option value="dispatched">6. Dispatched (D1 Ships Stock + LR No.)</option>
                        <option value="delivered">7. Delivered (D2 Confirms — Transfers D1 → D2 Stock)</option>
                        <option value="hold">Hold</option>
                        <option value="delayed">Delayed</option>
                        <option value="rejected">Rejected</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:#475569;display:block;margin-bottom:4px;">Payment Details (for Final Approval)</label>
                    <input type="text" name="payment_details" id="rxPaymentInput" class="form-control" placeholder="e.g. UPI / UTR / NEFT verified" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:#475569;display:block;margin-bottom:4px;">Transport Details (for Final Approval)</label>
                    <input type="text" name="transport_details" id="rxTransportInput" class="form-control" placeholder="e.g. VRL Logistics / LR No." style="width:100%;">
                </div>
                <div>
                    <label id="rxRemarkLabel" style="font-size:12px;font-weight:700;color:#475569;display:block;margin-bottom:4px;">Admin Remark</label>
                    <textarea name="admin_remark" id="rxRemarkInput" rows="3" class="form-control" placeholder="Optional note (required for Hold / Delayed / Rejected / Cancelled)..." style="width:100%;"></textarea>
                </div>
            </div>
            <div style="padding:12px 24px 18px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeReviewExchangeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Save Status</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<style>
.ex-drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 10070;
    display: none;
    justify-content: flex-end;
    opacity: 0;
    transition: opacity 0.2s ease;
}
.ex-drawer-backdrop.is-active {
    opacity: 1;
}
.ex-drawer {
    width: min(500px, 100vw);
    height: 100vh;
    background: #FFFFFF;
    border-left: 1px solid #CBD5E1;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1);
    box-shadow: -8px 0 28px rgba(15, 23, 42, 0.16);
}
.ex-drawer-backdrop.is-active .ex-drawer {
    transform: translateX(0);
}
.ex-chat-row {
    display: flex;
    flex-direction: column;
    margin-bottom: 10px;
}
.ex-chat-row.is-right {
    align-items: flex-end;
}
.ex-chat-row.is-left {
    align-items: flex-start;
}
.ex-chat-bubble {
    max-width: 86%;
    padding: 9px 12px;
    border-radius: 2px;
    font-size: 12.5px;
    line-height: 1.4;
    border: 1px solid #CBD5E1;
}
.ex-chat-bubble.is-distributor {
    background: #EFF6FF;
    border-color: #93C5FD;
    color: #0F172A;
}
.ex-chat-bubble.is-admin {
    background: #F8FAFC;
    border-color: #CBD5E1;
    color: #0F172A;
}
.ex-chat-bubble.is-admin.is-approved {
    background: #ECFDF5;
    border-color: #86EFAC;
}
.ex-chat-bubble.is-admin.is-rejected {
    background: #FEF2F2;
    border-color: #FCA5A5;
}
.ex-chat-meta {
    font-size: 10px;
    color: #64748B;
    margin-top: 3px;
    font-weight: 600;
}
</style>

<!-- Right-Side Slide-Out Chat & History Drawer -->
<div id="offerHistoryBackdrop" class="ex-drawer-backdrop" onclick="if(event.target===this) closeOfferHistoryModal();">
    <aside class="ex-drawer" role="dialog" aria-modal="true">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-shrink:0;">
            <div style="min-width:0;">
                <h3 style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Exchange Chat &amp; History</h3>
                <div id="ohSubtitle" style="font-size:11.5px;color:#64748B;margin-top:2px;"></div>
            </div>
            <button type="button" onclick="closeOfferHistoryModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
        <div id="ohBody" style="padding:16px 18px;overflow-y:auto;flex:1 1 auto;min-height:0;display:flex;flex-direction:column;gap:16px;"></div>
        <div id="ohFooterActions" style="display:none;padding:10px 18px;background:#F8FAFC;border-top:1px solid #CBD5E1;justify-content:flex-end;gap:8px;flex-shrink:0;"></div>
    </aside>
</div>

<script>
function openOfferHistoryModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-ex') || '{}');
    document.getElementById('ohSubtitle').textContent = (data.code || '') + ' • ' + (data.owner_name || '');
    const body = document.getElementById('ohBody');
    const footer = document.getElementById('ohFooterActions');

    let html = '';

    // 1. Approval / Rejection Chat (Distributor RIGHT, Admin LEFT)
    const revHist = Array.isArray(data.review_history) && data.review_history.length > 0
        ? data.review_history
        : [
            {
                role: 'distributor',
                name: data.owner_name || 'Distributor',
                action: 'submitted',
                status: 'pending',
                message: 'Stock submitted for Admin approval.' + (data.wanted_note ? ' Note: ' + data.wanted_note : ''),
                time: data.created_at || '',
            },
            ...(data.admin_remark ? [{
                role: 'admin',
                name: 'Admin',
                action: data.status || 'remark',
                status: data.status || '',
                message: data.admin_remark,
                time: '',
            }] : []),
        ];

    html += '<div>' +
        '<div style="font-size:11px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:10px;">Approval &amp; Remark Chat</div>';
    revHist.forEach((entry) => {
        const isDist = String(entry.role || '').toLowerCase() === 'distributor';
        const st = String(entry.status || entry.action || '').toLowerCase();
        const extraCls = !isDist
            ? (st === 'approved' ? ' is-approved' : (['rejected', 'cancelled'].includes(st) ? ' is-rejected' : ''))
            : '';
        html += '<div class="ex-chat-row ' + (isDist ? 'is-right' : 'is-left') + '">' +
            '<div class="ex-chat-bubble ' + (isDist ? 'is-distributor' : 'is-admin') + extraCls + '">' +
                '<div style="font-size:10px;font-weight:800;text-transform:uppercase;color:' + (isDist ? '#1D4ED8' : '#475569') + ';margin-bottom:2px;">' +
                    escEx(entry.name || (isDist ? 'Distributor' : 'Admin')) + ' • ' + escEx(String(entry.action || '').replace(/_/g, ' ')) +
                '</div>' +
                '<div>' + escEx(entry.message || '') + '</div>' +
            '</div>' +
            (entry.time ? '<div class="ex-chat-meta">' + escEx(entry.time) + '</div>' : '') +
        '</div>';
    });
    html += '</div>';

    // 2. Offer Negotiation Chat (Buyer RIGHT, Owner LEFT)
    const offers = Array.isArray(data.offers_history) ? data.offers_history : [];
    html += '<div style="border-top:1px solid #E2E8F0;padding-top:12px;">' +
        '<div style="font-size:11px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:10px;">Offer Negotiation History (' + offers.length + ')</div>';
    if (offers.length === 0) {
        html += '<div style="padding:18px;text-align:center;color:#94A3B8;font-size:12px;border:1px dashed #CBD5E1;border-radius:2px;">No buyer offers yet on this exchange.</div>';
    } else {
        offers.forEach((off) => {
            const stColor = off.status === 'accepted' ? '#15803D' : (off.status === 'rejected' ? '#B91C1C' : '#B45309');
            const stBg = off.status === 'accepted' ? '#ECFDF5' : (off.status === 'rejected' ? '#FEF2F2' : '#FFFBEB');
            const msgs = (off.messages || []).map((m) => {
                const isOwner = m.sender_role === 'owner';
                return '<div class="ex-chat-row ' + (isOwner ? 'is-left' : 'is-right') + '">' +
                    '<div class="ex-chat-bubble ' + (isOwner ? 'is-admin' : 'is-distributor') + '">' +
                        '<div style="font-size:10px;font-weight:800;color:#475569;margin-bottom:2px;">' + escEx(m.sender_name) + ' (' + escEx(String(m.sender_role || '').toUpperCase()) + ') • ' + escEx(String(m.action_type || '').toUpperCase()) + '</div>' +
                        (m.offer_price ? '<div style="font-weight:800;color:#1D4ED8;margin-bottom:2px;">Offer: ₹' + escEx(m.offer_price) + '/pc</div>' : '') +
                        (m.message ? '<div>' + escEx(m.message) + '</div>' : '') +
                    '</div>' +
                    '<div class="ex-chat-meta">' + escEx(m.time) + '</div>' +
                '</div>';
            }).join('');
            html += '<div style="border:1px solid #CBD5E1;border-radius:2px;padding:10px 12px;margin-bottom:10px;background:#FFFFFF;">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">' +
                    '<div>' +
                        '<div style="font-weight:800;font-size:12.5px;color:#0F172A;">' + escEx(off.product_name) + ' (' + escEx(off.quantity) + ' pcs)</div>' +
                        '<div style="font-size:11px;color:#64748B;">Buyer: ' + escEx(off.buyer_name) + ' • ₹' + escEx(off.final_price || off.offer_price) + '/pc</div>' +
                    '</div>' +
                    '<span style="padding:2px 7px;border-radius:2px;font-size:10px;font-weight:800;background:' + stBg + ';color:' + stColor + ';border:1px solid ' + stColor + ';">' + escEx(String(off.status || '').toUpperCase()) + '</span>' +
                '</div>' +
                msgs +
            '</div>';
        });
    }
    html += '</div>';
    body.innerHTML = html;

    // Quick Approve / Reject actions when pending
    if (footer) {
        if (data.status === 'pending' && data.review_url) {
            footer.style.display = 'flex';
            footer.innerHTML =
                '<button type="button" id="ohRejectBtn" class="btn btn-outline btn-sm" style="border-radius:2px;border-color:#FCA5A5;background:#FEF2F2;color:#B91C1C;font-weight:700;">Reject with Remark</button>' +
                '<form method="POST" action="' + escEx(data.review_url) + '" style="margin:0;">' +
                    '<input type="hidden" name="_token" value="' + escEx(data.csrf_token || '') + '">' +
                    '<input type="hidden" name="_method" value="PATCH">' +
                    '<input type="hidden" name="status" value="approved">' +
                    '<button type="submit" class="btn btn-sm" style="border-radius:2px;border:0;background:#16A34A;color:#FFFFFF;font-weight:700;height:32px;padding:0 14px;cursor:pointer;">Approve Stock</button>' +
                '</form>';
            const rBtn = document.getElementById('ohRejectBtn');
            if (rBtn) {
                rBtn.addEventListener('click', () => {
                    closeOfferHistoryModal();
                    openRejectExchangeModal(btn);
                });
            }
        } else {
            footer.style.display = 'none';
            footer.innerHTML = '';
        }
    }

    const bd = document.getElementById('offerHistoryBackdrop');
    bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}
function closeOfferHistoryModal() {
    const bd = document.getElementById('offerHistoryBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    setTimeout(() => { bd.style.display = 'none'; }, 220);
}
let currentExPayload = null;

function escEx(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}

function openViewExchangeModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-ex') || '{}');
    currentExPayload = data;
    document.getElementById('vxTitle').textContent = data.code || 'Exchange Details';
    const pill = document.getElementById('vxStatusPill');
    pill.textContent = data.status_label || data.status;
    pill.style.background = data.status_bg || '#F1F5F9';
    pill.style.color = data.status_color || '#0F172A';
    document.getElementById('vxMeta').textContent = 'Created: ' + (data.created_at || '—') + (data.completed_at ? ' • Completed: ' + data.completed_at : '');

    const rBox = document.getElementById('vxRemarkBox');
    if (data.admin_remark) { rBox.textContent = 'Admin Remark: ' + data.admin_remark; rBox.style.display = 'block'; }
    else rBox.style.display = 'none';

    document.getElementById('vxOwner').textContent = [data.owner_name, data.owner_city, data.owner_phone].filter(Boolean).join(' • ') || '—';
    document.getElementById('vxRequester').textContent = data.requester_name ? [data.requester_name, data.requester_city].filter(Boolean).join(' • ') : '—';
    document.getElementById('vxWanted').textContent = data.wanted_note || '—';

    const offWrap = document.getElementById('vxOfferedWrap');
    if (data.offered_item) {
        document.getElementById('vxOffered').textContent = data.offered_item + ' (' + (data.offered_qty || 0) + ' pcs)';
        offWrap.style.display = 'block';
    } else offWrap.style.display = 'none';

    const list = document.getElementById('vxItemsList');
    list.innerHTML = (data.items || []).map((it) => {
        const img = it.image_url || '';
        const price = Number(it.exchange_price || 0);
        const colors = Array.isArray(it.colors) ? it.colors : [];
        const colorHtml = colors.map((c) => {
            const hex = /^#[0-9A-Fa-f]{3,8}$/.test(String(c.code || ''));
            const swatch = c.image_url
                ? `<img src="${escEx(c.image_url)}" style="width:14px;height:14px;object-fit:cover;border-radius:1px;">`
                : (hex ? `<span style="width:11px;height:11px;border-radius:1px;background:${escEx(c.code)};border:1px solid rgba(0,0,0,0.2);display:inline-block;"></span>` : '');
            return `<span style="display:inline-flex;align-items:center;gap:4px;padding:2px 6px;border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;font-size:10.5px;font-weight:600;color:#334155;">${swatch}${escEx(c.name || '')}</span>`;
        }).join('');
        return `
        <div style="display:flex;align-items:flex-start;gap:10px;padding:9px 11px;border:1px solid #CBD5E1;border-radius:2px;background:#fff;font-size:12.5px;">
            ${img ? `<img src="${escEx(img)}" style="width:48px;height:48px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;flex-shrink:0;">` : `<div style="width:48px;height:48px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;display:grid;place-items:center;font-size:9px;font-weight:800;color:#64748B;flex-shrink:0;">SKU</div>`}
            <div style="flex:1;min-width:0;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                    <div>
                        <strong style="color:#0F172A;">${escEx(it.name || 'Item')}</strong>
                        ${it.sku ? `<span style="font-size:11px;color:#64748B;margin-left:4px;">(${escEx(it.sku)})</span>` : ''}
                    </div>
                    <strong style="color:#1D4ED8;white-space:nowrap;">${it.quantity || 0} pcs</strong>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px;font-size:11px;">
                    ${price > 0 ? `<span style="font-weight:700;color:#15803D;">₹${Math.round(price)}/pc</span>` : ''}
                    ${it.size ? `<span style="padding:1px 6px;border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;font-weight:700;color:#334155;">Size: ${escEx(it.size)}</span>` : ''}
                    ${it.owner_live_qty ? `<span style="color:#64748B;">Live Stock: ${it.owner_live_qty} pcs</span>` : ''}
                </div>
                ${colorHtml ? `<div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:6px;">${colorHtml}</div>` : ''}
                ${it.description ? `<div style="font-size:11px;color:#475569;margin-top:4px;">${escEx(it.description)}</div>` : ''}
            </div>
        </div>`;
    }).join('');

    const mWrap = document.getElementById('vxMediaWrap');
    const pGrid = document.getElementById('vxPhotosGrid');
    const vLink = document.getElementById('vxVideoLink');
    const photos = Array.isArray(data.photos) ? data.photos : [];
    pGrid.innerHTML = photos.map((u) => `<a href="${escEx(u)}" target="_blank" rel="noopener"><img src="${escEx(u)}" style="width:74px;height:74px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;display:block;"></a>`).join('');
    if (data.video_url) { vLink.href = data.video_url; vLink.style.display = 'inline-flex'; } else vLink.style.display = 'none';
    mWrap.style.display = (photos.length || data.video_url) ? 'block' : 'none';

    document.getElementById('vxReviewBtn').onclick = () => { closeViewExchangeModal(); setTimeout(() => openReviewExchangeWithData(currentExPayload), 180); };

    const bd = document.getElementById('viewExchangeBackdrop');
    bd.classList.remove('is-closing'); bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}
function closeViewExchangeModal() {
    const bd = document.getElementById('viewExchangeBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active'); bd.classList.add('is-closing');
    setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 220);
}
function openReviewExchangeModal(btn) {
    openReviewExchangeWithData(JSON.parse(btn.getAttribute('data-ex') || '{}'));
}
function openRejectExchangeModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-ex') || '{}');
    data.status = 'rejected';
    openReviewExchangeWithData(data);
    setTimeout(() => document.getElementById('rxRemarkInput')?.focus(), 120);
}
function openReviewExchangeWithData(data) {
    if (!data) return;
    document.getElementById('reviewExchangeForm').action = data.review_url || '';
    document.getElementById('rxSubtitle').textContent = (data.code || '') + ' • ' + (data.owner_name || '');
    document.getElementById('rxStatusSelect').value = data.status || 'pending';
    document.getElementById('rxRemarkInput').value = data.admin_remark || '';
    toggleRxRemark();
    const bd = document.getElementById('reviewExchangeBackdrop');
    bd.classList.remove('is-closing'); bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}
function closeReviewExchangeModal() {
    const bd = document.getElementById('reviewExchangeBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active'); bd.classList.add('is-closing');
    setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 220);
}
function toggleRxRemark() {
    const st = document.getElementById('rxStatusSelect').value;
    const req = ['hold', 'delayed', 'rejected', 'cancelled'].includes(st);
    const inp = document.getElementById('rxRemarkInput');
    const lbl = document.getElementById('rxRemarkLabel');
    if (req) { inp.setAttribute('required', 'required'); lbl.textContent = 'Admin Remark (Required) *'; lbl.style.color = '#DC2626'; }
    else { inp.removeAttribute('required'); lbl.textContent = 'Admin Remark'; lbl.style.color = '#475569'; }
}
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        if (document.getElementById('viewExchangeBackdrop').style.display === 'flex') closeViewExchangeModal();
        if (document.getElementById('reviewExchangeBackdrop').style.display === 'flex') closeReviewExchangeModal();
    }
});
const EX_DIST_SEARCH_URL = @json(route('inventory.distributors-search'));
let exDistPage = 1, exDistHasMore = true, exDistLoading = false, exDistInit = false, exDistQuery = '', exDistTimer = null, exDistAbort = null;

function onExDistFocus() {
    const dd = document.getElementById('exDistDropdown');
    if (!dd) return;
    if (!exDistInit) fetchExDistPage({ reset: true, query: (document.getElementById('exDistSearchInput').value || '').trim() });
    else dd.style.display = 'block';
}
function onExDistInput() {
    document.getElementById('exDistIdInput').value = '0';
    const q = (document.getElementById('exDistSearchInput').value || '').trim();
    document.getElementById('exDistClearBtn').style.display = q ? 'block' : 'none';
    clearTimeout(exDistTimer);
    exDistTimer = setTimeout(() => fetchExDistPage({ reset: true, query: q }), 250);
}
function clearExDist() {
    document.getElementById('exDistIdInput').value = '0';
    document.getElementById('exDistSearchInput').value = '';
    document.getElementById('exDistClearBtn').style.display = 'none';
    document.getElementById('exDistDropdown').style.display = 'none';
}
async function fetchExDistPage({ reset = false, query = '' } = {}) {
    const dd = document.getElementById('exDistDropdown');
    if (!dd) return;
    if (reset) {
        if (exDistAbort) exDistAbort.abort();
        exDistPage = 1; exDistHasMore = true; exDistQuery = query;
        dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#64748B;font-weight:600;">Loading distributors...</div>';
        dd.style.display = 'block';
    } else {
        if (exDistLoading || !exDistHasMore) return;
        const m = document.createElement('div'); m.id = 'exDistLoadRow';
        m.style.cssText = 'padding:10px;text-align:center;font-size:12px;color:#64748B;font-weight:600;';
        m.textContent = 'Loading more...'; dd.appendChild(m);
    }
    exDistLoading = true; exDistInit = true; exDistAbort = new AbortController();
    try {
        const url = new URL(EX_DIST_SEARCH_URL, window.location.origin);
        url.searchParams.set('q', exDistQuery);
        url.searchParams.set('page', String(exDistPage));
        url.searchParams.set('per_page', '10');
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, signal: exDistAbort.signal });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        const loader = dd.querySelector('#exDistLoadRow'); if (loader) loader.remove();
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
                btn.onclick = () => {
                    document.getElementById('exDistIdInput').value = d.id;
                    document.getElementById('exDistSearchInput').value = d.name + (d.code ? ' (' + d.code + ')' : '');
                    document.getElementById('exDistClearBtn').style.display = 'block';
                    dd.style.display = 'none';
                };
                const nd = document.createElement('div');
                nd.style.cssText = 'font-size:13px;font-weight:700;color:#0F172A;';
                nd.textContent = d.name + (d.code ? ' (' + d.code + ')' : '');
                const md = document.createElement('div');
                md.style.cssText = 'font-size:11px;color:#64748B;margin-top:1px;';
                md.textContent = [d.phone, d.address || d.city || d.territory].filter(Boolean).join(' • ');
                btn.appendChild(nd); btn.appendChild(md); dd.appendChild(btn);
            });
        }
        exDistHasMore = !!data.has_more;
        exDistPage = (data.current_page || exDistPage) + 1;
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#DC2626;">Failed to load distributors.</div>';
    } finally { exDistLoading = false; }
}

function toggleExFilterPanel(forceState) {
    const fBtn = document.getElementById('exFilterToggleBtn');
    const fDrawer = document.getElementById('exFilterDrawer');
    if (!fDrawer) return;
    const isOpen = typeof forceState === 'boolean' ? forceState : !fDrawer.classList.contains('is-open');
    fDrawer.classList.toggle('is-open', isOpen);
    if (fBtn) {
        fBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        fBtn.style.background = isOpen ? '#0F172A' : '#FFFFFF';
        fBtn.style.borderColor = isOpen ? '#0F172A' : '#CBD5E1';
        fBtn.style.color = isOpen ? '#FFFFFF' : '#0F172A';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const fBtn = document.getElementById('exFilterToggleBtn');
    if (fBtn) {
        fBtn.addEventListener('click', () => toggleExFilterPanel());
    }
    const exDd = document.getElementById('exDistDropdown');
    if (exDd) {
        exDd.addEventListener('scroll', () => {
            if (!exDistLoading && exDistHasMore && exDd.scrollTop + exDd.clientHeight >= exDd.scrollHeight - 36) {
                fetchExDistPage({ reset: false, query: exDistQuery });
            }
        });
    }
    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('exDistSearchInput')?.closest('div')?.parentElement;
        if (exDd && wrap && !wrap.contains(e.target)) exDd.style.display = 'none';
    });

    let page = {{ (int) $exchanges->currentPage() }};
    let hasMore = {{ $exchanges->hasMorePages() ? 'true' : 'false' }};
    let loading = false;
    const tbody = document.getElementById('exchangeTableBody');
    const cnt = document.getElementById('exLoadedCount');
    const spinner = document.getElementById('exPreloadSpinner');
    const allMsg = document.getElementById('exAllLoadedMsg');
    const sentinel = document.getElementById('exScrollSentinel');

    const loadNext = async () => {
        if (!hasMore || loading || !tbody) return;
        loading = true;
        if (spinner) spinner.style.display = 'inline-flex';
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(page + 1));
        try {
            const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Failed');
            const data = await res.json();
            if (data.html) {
                const temp = document.createElement('tbody');
                temp.innerHTML = data.html;
                Array.from(temp.querySelectorAll('tr')).forEach((r) => { r.classList.add('just-loaded'); tbody.appendChild(r); });
                page = data.current_page;
                hasMore = !!data.has_more;
                if (cnt) cnt.textContent = tbody.querySelectorAll('tr.exchange-table-row').length;
                if (!hasMore && allMsg) allMsg.style.display = 'flex';
            }
        } catch (err) { console.error(err); }
        finally { loading = false; if (spinner) spinner.style.display = 'none'; }
    };
    if ('IntersectionObserver' in window && sentinel) {
        new IntersectionObserver((entries) => { if (entries[0].isIntersecting && hasMore && !loading) loadNext(); }, { rootMargin: '250px' }).observe(sentinel);
    }
});
</script>
@endpush
