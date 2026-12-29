@extends('layouts.app')

@section('title', 'Partner Reviews')
@section('breadcrumb', 'Management / Partner / Reviews')
@section('page_title', 'Partner Reviews')

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .enterprise-table-card,
.main-content .table-wrap-bordered,
.main-content .btn,
.main-content input,
.main-content select,
.main-content textarea,
.pr-filter-panel,
.pr-autocomplete-menu {
    border-radius: 2px !important;
}
.pr-input {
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
.pr-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.pr-collapse-panel {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.pr-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.pr-autocomplete-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
    z-index: 1200;
    max-height: 250px;
    overflow-y: auto;
    display: none;
}
.pr-autocomplete-item {
    padding: 8px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.pr-autocomplete-item:hover {
    background: #F8FAFC;
}
.pr-autocomplete-item:last-child {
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
    min-width: 960px;
}
@media (max-width: 1100px) {
    #reviewFilterPanel form {
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) !important;
    }
}
</style>
@endpush

@section('sub_header')
    @php
        $hasFilters = ($search ?? '') !== '' || ($status ?? 'all') !== 'all' || !empty($distributorId) || !empty($partnerId) || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '';
    @endphp
    <section class="profile-sub-toolbar" aria-label="Partner Reviews Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Partner Reviews</h1>
            </div>

            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-sm {{ $hasFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="reviewFilterToggleBtn"
                    aria-expanded="{{ $hasFilters ? 'true' : 'false' }}"
                    aria-controls="reviewFilterPanel"
                    onclick="toggleReviewFilterPanel()"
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
    @php
        $hasFilters = ($search ?? '') !== '' || ($status ?? 'all') !== 'all' || !empty($distributorId) || !empty($partnerId) || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '';
        $selectedPartnerLabel = $selectedPartner ? ($selectedPartner->shop_name . ($selectedPartner->partner_code ? ' (' . $selectedPartner->partner_code . ')' : '')) : '';
        $selectedDistLabel = $selectedDistributor ? ($selectedDistributor->name . ($selectedDistributor->distributor_code ? ' (' . $selectedDistributor->distributor_code . ')' : '')) : '';
    @endphp

    <div id="prToastContainer" style="position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;pointer-events:none;"></div>

    <!-- Master-Style Collapsible Filter Panel -->
    <div id="reviewFilterPanel"
         class="pr-collapse-panel pr-filter-panel {{ $hasFilters ? 'is-open' : '' }}"
         style="{{ $hasFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Partner Reviews</span>
                <button type="button" onclick="toggleReviewFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('partners.reviews') }}" style="display:grid;grid-template-columns:minmax(180px, 1.5fr) minmax(170px, 1.2fr) minmax(170px, 1.2fr) minmax(120px, 0.9fr) minmax(135px, 1fr) minmax(135px, 1fr) auto;gap:10px;align-items:center;">
                <input
                    type="search"
                    name="search"
                    class="pr-input"
                    value="{{ $search }}"
                    placeholder="Search subject, review..."
                    aria-label="Search Subject or Review"
                >

                <div style="position:relative;">
                    <input type="hidden" name="partner_id" id="revPartnerIdInput" value="{{ $partnerId }}">
                    <input
                        type="search"
                        id="revPartnerSearchInput"
                        autocomplete="off"
                        class="pr-input"
                        placeholder="Search partner..."
                        aria-label="Search Partner"
                        value="{{ $selectedPartnerLabel }}"
                    >
                    <div id="revPartnerMenu" class="pr-autocomplete-menu"></div>
                </div>

                <div style="position:relative;">
                    <input type="hidden" name="distributor_id" id="revDistIdInput" value="{{ $distributorId }}">
                    <input
                        type="search"
                        id="revDistSearchInput"
                        autocomplete="off"
                        class="pr-input"
                        placeholder="Search distributor..."
                        aria-label="Search Distributor"
                        value="{{ $selectedDistLabel }}"
                    >
                    <div id="revDistMenu" class="pr-autocomplete-menu"></div>
                </div>

                <select name="status" aria-label="Status" class="pr-input">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Status</option>
                    <option value="New" {{ $status === 'New' ? 'selected' : '' }}>New</option>
                    <option value="Reviewed" {{ $status === 'Reviewed' ? 'selected' : '' }}>Reviewed</option>
                    <option value="Resolved" {{ $status === 'Resolved' ? 'selected' : '' }}>Resolved</option>
                </select>

                <input type="date" name="from_date" title="From Date" aria-label="From Date" value="{{ $fromDate }}" class="pr-input">
                <input type="date" name="to_date" title="To Date" aria-label="To Date" value="{{ $toDate }}" class="pr-input">

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply</span>
                    </button>
                    @if ($hasFilters)
                        <a href="{{ route('partners.reviews') }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Bordered Enterprise Reviews Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="width:46px;text-align:center;">#</th>
                        <th style="min-width:190px;">Partner</th>
                        <th style="min-width:160px;">Distributor</th>
                        <th style="min-width:260px;">Subject &amp; Review</th>
                        <th style="min-width:95px;">File</th>
                        <th style="min-width:105px;">Status</th>
                        <th style="width:120px;text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $fb)
                        @php
                            $rowNum = ($reviews->currentPage() - 1) * $reviews->perPage() + $loop->iteration;
                            $stBg = $fb->status === 'Resolved' ? '#ECFDF5' : ($fb->status === 'Reviewed' ? '#EFF6FF' : '#FFFBEB');
                            $stFg = $fb->status === 'Resolved' ? '#16A34A' : ($fb->status === 'Reviewed' ? '#1D4ED8' : '#D97706');
                            $stBd = $fb->status === 'Resolved' ? '#A7F3D0' : ($fb->status === 'Reviewed' ? '#BFDBFE' : '#FDE68A');
                            $fbPayload = [
                                'id' => $fb->id,
                                'partner_name' => $fb->agent?->shop_name ?? 'Partner',
                                'partner_code' => $fb->partner_code ?: ($fb->agent?->partner_code ?? $fb->agent?->agent_code ?? '-'),
                                'owner_name' => $fb->agent?->owner_name ?? '-',
                                'distributor_name' => $fb->distributor?->name ?? '-',
                                'distributor_code' => $fb->distributor?->distributor_code ?? '',
                                'date' => $fb->created_at?->format('d M Y, h:i A') ?? '-',
                                'subject' => $fb->subject,
                                'review' => $fb->review,
                                'status' => $fb->status,
                                'admin_reply' => $fb->admin_reply ?? '',
                                'attachment_url' => $fb->attachment_url ?? '',
                                'reply_url' => route('partners.reviews.reply', $fb),
                            ];
                        @endphp
                        <tr id="revRow-{{ $fb->id }}" style="vertical-align:top;">
                            <td style="text-align:center;font-weight:800;color:#64748B;font-size:12px;background:#F8FAFC;">
                                {{ $rowNum }}
                            </td>
                            <td>
                                <div style="font-weight:800;color:#0F172A;">{{ $fb->agent?->shop_name ?? 'Partner' }}</div>
                                <div style="font-size:11.5px;color:#64748B;margin-top:2px;">
                                    {{ $fb->partner_code ?: ($fb->agent?->partner_code ?? $fb->agent?->agent_code ?? '-') }}
                                    @if ($fb->agent?->owner_name)
                                        &bull; {{ $fb->agent->owner_name }}
                                    @endif
                                </div>
                                <div style="font-size:11px;color:#94A3B8;margin-top:2px;">
                                    {{ $fb->created_at?->format('d M Y, h:i A') }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#1E293B;">{{ $fb->distributor?->name ?? '-' }}</div>
                                <div style="font-size:11.5px;color:#64748B;">{{ $fb->distributor?->distributor_code ?? '' }}{{ $fb->distributor?->city ? ' • ' . $fb->distributor->city : '' }}</div>
                            </td>
                            <td style="max-width:340px;">
                                <div style="font-weight:800;color:#1D4ED8;margin-bottom:4px;">{{ $fb->subject }}</div>
                                <div style="color:#334155;line-height:1.45;white-space:pre-line;font-size:12.5px;">{{ $fb->review }}</div>
                                <div id="revReplyPreview-{{ $fb->id }}" style="{{ $fb->admin_reply ? 'margin-top:6px;padding:6px 8px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:2px;font-size:11.5px;color:#166534;' : 'display:none;' }}">
                                    <strong>Reply:</strong> <span class="rev-reply-text">{{ $fb->admin_reply }}</span>
                                </div>
                            </td>
                            <td>
                                @if ($fb->attachment_url)
                                    <a href="{{ $fb->attachment_url }}" target="_blank" class="btn btn-outline btn-sm" style="border-radius:2px;font-size:11.5px;padding:4px 9px;">
                                        View
                                    </a>
                                @else
                                    <span style="color:#94A3B8;font-size:12px;">—</span>
                                @endif
                            </td>
                            <td>
                                <span id="revStatusBadge-{{ $fb->id }}" style="display:inline-block;padding:4px 9px;border-radius:2px;border:1px solid {{ $stBd }};background:{{ $stBg }};color:{{ $stFg }};font-size:11px;font-weight:800;">
                                    {{ strtoupper($fb->status) }}
                                </span>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div style="display:inline-flex;gap:6px;align-items:center;">
                                    <button type="button"
                                            id="revPreviewBtn-{{ $fb->id }}"
                                            class="table-action-btn"
                                            title="Preview Review"
                                            aria-label="Preview Review"
                                            data-fb='@json($fbPayload)'
                                            onclick="openReviewPreviewModal(this)"
                                            style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #BFDBFE;border-radius:2px;background:#EFF6FF;color:#1D4ED8;cursor:pointer;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                    <button type="button"
                                            id="revReplyBtn-{{ $fb->id }}"
                                            class="table-action-btn"
                                            title="Reply to Review"
                                            aria-label="Reply to Review"
                                            data-fb='@json($fbPayload)'
                                            onclick="openReviewReplyModal(this)"
                                            style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #BBF7D0;border-radius:2px;background:#F0FDF4;color:#15803D;cursor:pointer;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="9 17 4 12 9 7"/>
                                            <path d="M20 18v-2a4 4 0 0 0-4-4H4"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:36px;text-align:center;color:#64748B;">
                                No partner reviews found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reviews->hasPages())
            <div style="padding:12px 16px;border-top:1px solid #E2E8F0;">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>

    <!-- Preview Review Modal -->
    <div id="revPreviewModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:9998;align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this) closeReviewPreviewModal();">
        <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;width:100%;max-width:560px;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.28);">
            <div style="padding:14px 18px;background:#0F172A;color:#FFFFFF;display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-weight:800;font-size:15px;">Review Preview</div>
                    <div id="pmPrevDate" style="font-size:11.5px;color:#94A3B8;margin-top:2px;"></div>
                </div>
                <button type="button" onclick="closeReviewPreviewModal()" style="background:rgba(255,255,255,0.12);border:none;width:28px;height:28px;border-radius:2px;color:#FFFFFF;font-size:18px;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <div style="padding:18px;display:flex;flex-direction:column;gap:12px;">
                <div style="border:1px solid #E2E8F0;border-radius:2px;overflow:hidden;font-size:12.5px;">
                    <div style="display:flex;justify-content:space-between;padding:8px 12px;border-bottom:1px solid #E2E8F0;">
                        <span style="color:#64748B;font-weight:600;">Partner</span>
                        <strong id="pmPrevPartner" style="color:#0F172A;"></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:8px 12px;border-bottom:1px solid #E2E8F0;background:#F8FAFC;">
                        <span style="color:#64748B;font-weight:600;">Distributor</span>
                        <strong id="pmPrevDist" style="color:#0F172A;"></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:8px 12px;">
                        <span style="color:#64748B;font-weight:600;">Status</span>
                        <strong id="pmPrevStatus" style="color:#1D4ED8;"></strong>
                    </div>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:4px;">Subject</div>
                    <div id="pmPrevSubject" style="font-weight:800;font-size:14px;color:#1D4ED8;"></div>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:4px;">Review</div>
                    <div id="pmPrevReview" style="padding:10px 12px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:2px;font-size:13px;color:#334155;line-height:1.5;white-space:pre-line;"></div>
                </div>
                <div id="pmPrevReplyWrap" style="display:none;">
                    <div style="font-size:11px;font-weight:700;color:#15803D;text-transform:uppercase;margin-bottom:4px;">Admin Reply</div>
                    <div id="pmPrevReply" style="padding:10px 12px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:2px;font-size:13px;color:#166534;line-height:1.5;white-space:pre-line;"></div>
                </div>
                <div id="pmPrevAttachWrap" style="display:none;">
                    <a id="pmPrevAttachLink" href="#" target="_blank" class="btn btn-outline btn-sm" style="border-radius:2px;">Open Attachment</a>
                </div>
            </div>
            <div style="padding:12px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeReviewPreviewModal()" style="border-radius:2px;">Close</button>
            </div>
        </div>
    </div>

    <!-- Reply Review Modal -->
    <div id="revReplyModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:9998;align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this) closeReviewReplyModal();">
        <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;width:100%;max-width:480px;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.28);">
            <div style="padding:14px 18px;background:#0F172A;color:#FFFFFF;display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-weight:800;font-size:15px;">Reply to Review</div>
                    <div id="rmReplyPartner" style="font-size:11.5px;color:#94A3B8;margin-top:2px;"></div>
                </div>
                <button type="button" onclick="closeReviewReplyModal()" style="background:rgba(255,255,255,0.12);border:none;width:28px;height:28px;border-radius:2px;color:#FFFFFF;font-size:18px;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <form id="revReplyModalForm" method="POST" action="">
                @csrf
                @method('PATCH')
                <input type="hidden" id="rmReviewId" value="">
                <div style="padding:18px;display:flex;flex-direction:column;gap:12px;">
                    <div>
                        <label style="display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px;">Status</label>
                        <select name="status" id="rmReplyStatus" class="pr-input">
                            <option value="New">New</option>
                            <option value="Reviewed">Reviewed</option>
                            <option value="Resolved">Resolved</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px;">Admin Reply (Visible in App)</label>
                        <textarea name="admin_reply" id="rmReplyText" rows="4" class="pr-input" placeholder="Write reply..." style="height:auto;min-height:96px;resize:vertical;"></textarea>
                    </div>
                </div>
                <div style="padding:12px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="closeReviewReplyModal()" style="border-radius:2px;">Cancel</button>
                    <button type="submit" id="rmReplySubmitBtn" class="btn btn-primary btn-sm" style="border-radius:2px;">Save Reply</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
function toggleReviewFilterPanel(forceState) {
    const panel = document.getElementById('reviewFilterPanel');
    const btn = document.getElementById('reviewFilterToggleBtn');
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

function escRevHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showRevToast(message, isError = false) {
    const container = document.getElementById('prToastContainer');
    if (!container || !message) return;
    const toast = document.createElement('div');
    toast.style.cssText =
        'pointer-events:auto;min-width:260px;max-width:380px;padding:12px 16px;border-radius:2px;' +
        'background:' + (isError ? '#FEF2F2' : '#0F172A') + ';' +
        'color:' + (isError ? '#991B1B' : '#FFFFFF') + ';' +
        'border-left:4px solid ' + (isError ? '#DC2626' : '#16A34A') + ';' +
        'box-shadow:0 10px 25px rgba(15,23,42,0.22);font-size:13px;font-weight:600;' +
        'opacity:0;transform:translateX(20px);transition:opacity 0.25s ease, transform 0.25s ease;';
    toast.textContent = message;
    container.appendChild(toast);
    requestAnimationFrame(() => { toast.style.opacity = '1'; toast.style.transform = 'translateX(0)'; });
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        setTimeout(() => toast.remove(), 260);
    }, 3500);
}

function openReviewPreviewModal(btn) {
    const d = JSON.parse(btn.getAttribute('data-fb') || '{}');
    document.getElementById('pmPrevDate').textContent = d.date || '';
    document.getElementById('pmPrevPartner').textContent = (d.partner_name || '') + (d.partner_code ? ' (' + d.partner_code + ')' : '');
    document.getElementById('pmPrevDist').textContent = (d.distributor_name || '-') + (d.distributor_code ? ' (' + d.distributor_code + ')' : '');
    document.getElementById('pmPrevStatus').textContent = (d.status || '').toUpperCase();
    document.getElementById('pmPrevSubject').textContent = d.subject || '';
    document.getElementById('pmPrevReview').textContent = d.review || '';

    const replyWrap = document.getElementById('pmPrevReplyWrap');
    if (d.admin_reply) {
        document.getElementById('pmPrevReply').textContent = d.admin_reply;
        replyWrap.style.display = 'block';
    } else {
        replyWrap.style.display = 'none';
    }

    const attWrap = document.getElementById('pmPrevAttachWrap');
    if (d.attachment_url) {
        document.getElementById('pmPrevAttachLink').href = d.attachment_url;
        attWrap.style.display = 'block';
    } else {
        attWrap.style.display = 'none';
    }

    document.getElementById('revPreviewModal').style.display = 'flex';
}
function closeReviewPreviewModal() {
    document.getElementById('revPreviewModal').style.display = 'none';
}

function openReviewReplyModal(btn) {
    const d = JSON.parse(btn.getAttribute('data-fb') || '{}');
    document.getElementById('revReplyModalForm').action = d.reply_url || '';
    document.getElementById('rmReviewId').value = d.id || '';
    document.getElementById('rmReplyPartner').textContent = (d.partner_name || '') + ' — ' + (d.subject || '');
    document.getElementById('rmReplyStatus').value = d.status || 'New';
    document.getElementById('rmReplyText').value = d.admin_reply || '';
    document.getElementById('revReplyModal').style.display = 'flex';
}
function closeReviewReplyModal() {
    document.getElementById('revReplyModal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', () => {
    // AJAX Partner Search
    const pInput = document.getElementById('revPartnerSearchInput');
    const pId = document.getElementById('revPartnerIdInput');
    const pMenu = document.getElementById('revPartnerMenu');
    let pTimer = null;

    if (pInput && pId && pMenu) {
        pInput.addEventListener('input', () => {
            const q = pInput.value.trim();
            clearTimeout(pTimer);
            if (q.length < 1) {
                pId.value = '';
                pMenu.style.display = 'none';
                pMenu.innerHTML = '';
                return;
            }
            pTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("partners.reviews") }}?autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    pMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching partner found.</div>'
                        : items.map((p) => {
                            const label = p.shop_name + (p.partner_code ? ' (' + p.partner_code + ')' : '');
                            const sub = [p.partner_code, p.owner_name, p.city].filter(Boolean).join(' • ');
                            return '<div class="pr-autocomplete-item" data-id="' + p.id + '" data-label="' + escRevHtml(label) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escRevHtml(p.shop_name) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escRevHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    pMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });
        pMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pr-autocomplete-item');
            if (!item) return;
            pId.value = item.getAttribute('data-id') || '';
            pInput.value = item.getAttribute('data-label') || '';
            pMenu.style.display = 'none';
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#revPartnerSearchInput') && !e.target.closest('#revPartnerMenu')) {
                pMenu.style.display = 'none';
            }
        });
    }

    // AJAX Distributor Search
    const dInput = document.getElementById('revDistSearchInput');
    const dId = document.getElementById('revDistIdInput');
    const dMenu = document.getElementById('revDistMenu');
    let dTimer = null;

    if (dInput && dId && dMenu) {
        dInput.addEventListener('input', () => {
            const q = dInput.value.trim();
            clearTimeout(dTimer);
            if (q.length < 1) {
                dId.value = '';
                dMenu.style.display = 'none';
                dMenu.innerHTML = '';
                return;
            }
            dTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("partners.reviews") }}?distributor_autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    dMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching distributor found.</div>'
                        : items.map((d) => {
                            const label = d.name + (d.distributor_code ? ' (' + d.distributor_code + ')' : '');
                            const sub = [d.distributor_code, d.city].filter(Boolean).join(' • ');
                            return '<div class="pr-autocomplete-item" data-id="' + d.id + '" data-label="' + escRevHtml(label) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escRevHtml(d.name) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escRevHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    dMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });
        dMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pr-autocomplete-item');
            if (!item) return;
            dId.value = item.getAttribute('data-id') || '';
            dInput.value = item.getAttribute('data-label') || '';
            dMenu.style.display = 'none';
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#revDistSearchInput') && !e.target.closest('#revDistMenu')) {
                dMenu.style.display = 'none';
            }
        });
    }

    // Real-time AJAX Reply Save inside Modal (preserves active filters)
    const replyModalForm = document.getElementById('revReplyModalForm');
    if (replyModalForm) {
        replyModalForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('rmReplySubmitBtn');
            const revId = document.getElementById('rmReviewId').value;
            if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

            try {
                const res = await fetch(replyModalForm.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(replyModalForm)
                });
                const data = await res.json();
                if (!res.ok) {
                    showRevToast(data?.message || 'Could not save reply.', true);
                    return;
                }

                const badge = document.getElementById('revStatusBadge-' + revId);
                if (badge && data.status) {
                    badge.textContent = data.status.toUpperCase();
                    if (data.status === 'Resolved') {
                        badge.style.background = '#ECFDF5'; badge.style.color = '#16A34A'; badge.style.borderColor = '#A7F3D0';
                    } else if (data.status === 'Reviewed') {
                        badge.style.background = '#EFF6FF'; badge.style.color = '#1D4ED8'; badge.style.borderColor = '#BFDBFE';
                    } else {
                        badge.style.background = '#FFFBEB'; badge.style.color = '#D97706'; badge.style.borderColor = '#FDE68A';
                    }
                }

                const replyPreview = document.getElementById('revReplyPreview-' + revId);
                if (replyPreview && data.admin_reply) {
                    replyPreview.style.display = 'block';
                    replyPreview.style.cssText = 'margin-top:6px;padding:6px 8px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:2px;font-size:11.5px;color:#166534;';
                    replyPreview.innerHTML = '<strong>Reply:</strong> <span class="rev-reply-text">' + escRevHtml(data.admin_reply) + '</span>';
                }

                // Keep Preview & Reply button payloads synced
                ['revPreviewBtn-' + revId, 'revReplyBtn-' + revId].forEach((bid) => {
                    const el = document.getElementById(bid);
                    if (!el) return;
                    const payload = JSON.parse(el.getAttribute('data-fb') || '{}');
                    payload.status = data.status || payload.status;
                    payload.admin_reply = data.admin_reply || payload.admin_reply;
                    el.setAttribute('data-fb', JSON.stringify(payload));
                });

                closeReviewReplyModal();
                showRevToast(data.message || 'Reply saved.');
            } catch (_) {
                showRevToast('Network error while saving reply.', true);
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = 'Save Reply'; }
            }
        });
    }
});
</script>
@endpush
