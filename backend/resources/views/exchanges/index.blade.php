@extends('layouts.app')

@php
    $activeTab = strtolower($tab ?? ($status ?? 'all'));
    $tabTitle = match($activeTab) {
        'pending' => 'Pending for Exchange',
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
                    class="btn btn-outline btn-sm filter-toggle-btn {{ $hasExFilters ? 'is-active' : '' }}"
                    id="exFilterToggleBtn"
                    aria-expanded="{{ $hasExFilters ? 'true' : 'false' }}"
                    aria-controls="exFilterDrawer"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters</span>
                    @if ($hasExFilters)
                        <span class="filter-badge-dot"></span>
                    @endif
                    <svg class="filter-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="filter-drawer {{ $hasExFilters ? 'is-open' : '' }}" id="exFilterDrawer" style="overflow:visible !important;">
            <form method="GET" action="{{ route('exchanges.index') }}" class="filter-drawer-form">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="filter-fields-row" style="flex-wrap:wrap;align-items:center;">
                    <div class="filter-input-wrap" style="max-width:210px;">
                        <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="search" name="search" value="{{ $search }}" placeholder="Search EXG code..." class="form-control">
                    </div>

                    <div style="position:relative;min-width:225px;">
                        <input type="hidden" name="distributor_id" id="exDistIdInput" value="{{ ($distributorId ?? 0) > 0 ? $distributorId : 0 }}">
                        <div style="position:relative;">
                            <input type="text"
                                   id="exDistSearchInput"
                                   class="form-control"
                                   autocomplete="off"
                                   value="{{ $selDistLabel }}"
                                   placeholder="Distributor name, phone, address..."
                                   style="width:100%;padding-right:30px;background:#fff;"
                                   onfocus="onExDistFocus()"
                                   oninput="onExDistInput()">
                            <button type="button"
                                    id="exDistClearBtn"
                                    onclick="clearExDist()"
                                    title="Clear Distributor"
                                    style="display:{{ $selDistLabel ? 'block' : 'none' }};position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:20px;height:20px;border-radius:50%;cursor:pointer;font-size:12px;line-height:1;">&times;</button>
                        </div>
                        <div id="exDistDropdown"
                             style="display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:65;background:#fff;border:1px solid #CBD5E1;border-radius:12px;box-shadow:0 16px 36px -8px rgba(15,23,42,0.18);max-height:220px;overflow-y:auto;"></div>
                    </div>

                    <select name="status" class="filter-select">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>1. Pending (D1 Places Stock)</option>
                        <option value="approved" {{ in_array($status, ['available', 'approved'], true) ? 'selected' : '' }}>2. Approved (Admin Approved)</option>
                        <option value="deal_done" {{ $status === 'deal_done' ? 'selected' : '' }}>3. Deal Done (D1 &amp; D2)</option>
                        <option value="final" {{ $status === 'final' ? 'selected' : '' }}>4. Final (Admin Final Approval)</option>
                        <option value="dispatched" {{ $status === 'dispatched' ? 'selected' : '' }}>5. Dispatched (D1 Shipped)</option>
                        <option value="delivered" {{ $status === 'delivered' ? 'selected' : '' }}>6. Delivered (D2 Confirmed)</option>
                        <option value="hold" {{ $status === 'hold' ? 'selected' : '' }}>Hold</option>
                        <option value="delayed" {{ $status === 'delayed' ? 'selected' : '' }}>Delayed</option>
                        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>

                    <div style="display:flex;align-items:center;gap:6px;">
                        <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="form-control" title="From Date" style="width:148px;background:#fff;">
                        <span style="font-size:12px;color:#64748B;font-weight:700;">to</span>
                        <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="form-control" title="To Date" style="width:148px;background:#fff;">
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        @if ($hasExFilters)
                            <a href="{{ route('exchanges.index', ['tab' => $activeTab]) }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:18px;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;font-size:13px;">
            {{ $errors->first() }}
        </div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(145px, 1fr));gap:12px;">
        <a href="{{ route('exchanges.index', ['tab' => 'all']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ $activeTab === 'all' ? '#0F172A' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">All Exchanges</div>
            <div style="font-size:20px;font-weight:800;color:#0F172A;margin-top:3px;">{{ number_format($stats['total']) }}</div>
        </a>
        <a href="{{ route('exchanges.index', ['tab' => 'pending']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ $activeTab === 'pending' ? '#D97706' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">1. Pending</div>
            <div style="font-size:20px;font-weight:800;color:#D97706;margin-top:3px;">{{ number_format($stats['pending']) }}</div>
        </a>
        <a href="{{ route('exchanges.index', ['tab' => 'approved']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ in_array($activeTab, ['available', 'approved'], true) ? '#16A34A' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">2. Approved</div>
            <div style="font-size:20px;font-weight:800;color:#16A34A;margin-top:3px;">{{ number_format($stats['available']) }}</div>
        </a>
        <a href="{{ route('exchanges.index', ['tab' => 'deal_done']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ $activeTab === 'deal_done' ? '#1D4ED8' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">3. Deal Done</div>
            <div style="font-size:20px;font-weight:800;color:#1D4ED8;margin-top:3px;">{{ number_format($stats['deal_done']) }}</div>
        </a>
        <a href="{{ route('exchanges.index', ['tab' => 'final']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ $activeTab === 'final' ? '#7C3AED' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">4. Final</div>
            <div style="font-size:20px;font-weight:800;color:#7C3AED;margin-top:3px;">{{ number_format($stats['final']) }}</div>
        </a>
        <a href="{{ route('exchanges.index', ['tab' => 'dispatched']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ $activeTab === 'dispatched' ? '#0284C7' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">5. Dispatched</div>
            <div style="font-size:20px;font-weight:800;color:#0284C7;margin-top:3px;">{{ number_format($stats['dispatched']) }}</div>
        </a>
        <a href="{{ route('exchanges.index', ['tab' => 'delivered']) }}" class="card" style="text-decoration:none;background:#fff;border:1px solid {{ $activeTab === 'delivered' ? '#065F46' : '#E2E8F0' }};border-radius:12px;padding:12px;">
            <div style="font-size:11.5px;color:#64748B;font-weight:600;">6. Delivered</div>
            <div style="font-size:20px;font-weight:800;color:#065F46;margin-top:3px;">{{ number_format($stats['delivered']) }}</div>
        </a>
    </div>

    <!-- Enterprise Bordered Exchange Table -->
    <div class="enterprise-table-card">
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
                        <option value="dispatched">5. Dispatched (D1 Ships Stock)</option>
                        <option value="delivered">6. Delivered (D2 Confirms — Transfers D1 → D2 Stock)</option>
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
<script>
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
    list.innerHTML = (data.items || []).map((it) => `
        <div style="display:flex;justify-content:space-between;padding:8px 12px;border:1px solid #E2E8F0;border-radius:10px;background:#fff;font-size:13px;">
            <div><strong>${escEx(it.name || 'Item')}</strong> ${it.sku ? `<span style="font-size:11px;color:#64748B;">(${escEx(it.sku)})</span>` : ''}</div>
            <strong style="color:#1D4ED8;">${it.quantity || 0} pcs</strong>
        </div>
    `).join('');

    const mWrap = document.getElementById('vxMediaWrap');
    const pGrid = document.getElementById('vxPhotosGrid');
    const vLink = document.getElementById('vxVideoLink');
    const photos = Array.isArray(data.photos) ? data.photos : [];
    pGrid.innerHTML = photos.map((u) => `<a href="${escEx(u)}" target="_blank" rel="noopener"><img src="${escEx(u)}" style="width:76px;height:76px;object-fit:cover;border-radius:10px;border:1px solid #CBD5E1;display:block;"></a>`).join('');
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

document.addEventListener('DOMContentLoaded', () => {
    const fBtn = document.getElementById('exFilterToggleBtn');
    const fDrawer = document.getElementById('exFilterDrawer');
    if (fBtn && fDrawer) {
        fBtn.addEventListener('click', () => {
            const isOpen = fDrawer.classList.toggle('is-open');
            fBtn.classList.toggle('is-active', isOpen);
            fBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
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
