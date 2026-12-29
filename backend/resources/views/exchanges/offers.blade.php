@extends('layouts.app')

@php
    $isDealPending = ($type ?? 'pricing') === 'deal_pending';
    $pageHeading = $isDealPending ? 'Deal Pending' : 'Offer Pricing';
    $pageSub = $isDealPending
        ? 'Accepted deals waiting for Admin final approval'
        : 'Live D1 ↔ D2 price offers & counter negotiations';
@endphp

@section('title', $pageHeading . ' — Stock Exchange')
@section('breadcrumb', 'Stock Exchange / ' . $pageHeading)
@section('page_title', $pageHeading)

@section('sub_header')
    @php
        $hasExoFilters = ($search !== '' || ($stockName ?? '') !== '' || ($distributorId ?? 0) > 0 || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '');
    @endphp
    <section class="profile-sub-toolbar" aria-label="{{ $pageHeading }} Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $pageHeading }}</h1>
            </div>
            <div class="profile-toolbar-right">
                <button type="button"
                        id="exoFilterToggleBtn"
                        onclick="toggleExoFilterPanel()"
                        style="display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 13px;border-radius:2px;border:1px solid {{ $hasExoFilters ? '#0F172A' : '#CBD5E1' }};background:{{ $hasExoFilters ? '#0F172A' : '#FFFFFF' }};color:{{ $hasExoFilters ? '#FFFFFF' : '#0F172A' }};font-size:12.5px;font-weight:700;cursor:pointer;">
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
.exo-collapse-panel {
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
.exo-collapse-panel.is-open {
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
.exo-wrap {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.exo-bar {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    padding: 12px 14px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}
.exo-tab-group {
    display: inline-flex;
    gap: 6px;
}
.exo-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 34px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    background: #FFFFFF;
    color: #334155;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
}
.exo-tab.is-active {
    background: #0F172A;
    border-color: #0F172A;
    color: #FFFFFF;
}
.exo-tab-cnt {
    padding: 1px 6px;
    border-radius: 2px;
    font-size: 10.5px;
    font-weight: 800;
    background: #F1F5F9;
    color: #334155;
}
.exo-tab.is-active .exo-tab-cnt {
    background: rgba(255, 255, 255, 0.18);
    color: #FFFFFF;
}
.exo-table-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    overflow: hidden;
}
.exo-badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 2px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
/* Right-Side Slide-Out Chat Drawer */
.exo-drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 10070;
    display: none;
    justify-content: flex-end;
    opacity: 0;
    transition: opacity 0.2s ease;
}
.exo-drawer-backdrop.is-active {
    opacity: 1;
}
.exo-drawer {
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
.exo-drawer-backdrop.is-active .exo-drawer {
    transform: translateX(0);
}
.exo-chat-row {
    display: flex;
    flex-direction: column;
    margin-bottom: 10px;
}
.exo-chat-row.is-right { align-items: flex-end; }
.exo-chat-row.is-left { align-items: flex-start; }
.exo-chat-bubble {
    max-width: 86%;
    padding: 9px 12px;
    border-radius: 2px;
    font-size: 12.5px;
    line-height: 1.4;
    border: 1px solid #CBD5E1;
}
.exo-chat-bubble.is-buyer {
    background: #EFF6FF;
    border-color: #93C5FD;
    color: #0F172A;
}
.exo-chat-bubble.is-owner {
    background: #F8FAFC;
    border-color: #CBD5E1;
    color: #0F172A;
}
.exo-chat-bubble.is-admin {
    background: #ECFDF5;
    border-color: #86EFAC;
    color: #0F172A;
}
.exo-chat-meta {
    font-size: 10px;
    color: #64748B;
    margin-top: 3px;
    font-weight: 600;
}
</style>

@php
    $hasExoFilters = ($search !== '' || ($stockName ?? '') !== '' || ($distributorId ?? 0) > 0 || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '');
@endphp

<div class="exo-wrap">
    <!-- Order-List Style Collapsible Filter Panel -->
    <div id="exoFilterPanel" class="exo-collapse-panel {{ $hasExoFilters ? 'is-open' : '' }}">
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;margin-bottom:14px;border-bottom:1px solid #F1F5F9;">
            <span style="font-size:14px;font-weight:800;color:#0F172A;">Filter {{ $pageHeading }}</span>
            <button type="button" onclick="toggleExoFilterPanel(false)" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;height:28px;padding:0 12px;border-radius:2px;font-size:12px;font-weight:700;cursor:pointer;">Close</button>
        </div>
        <form method="GET" action="{{ route('exchanges.offers') }}" style="display:grid;grid-template-columns:minmax(150px,1.1fr) minmax(170px,1.2fr) minmax(175px,1.1fr) 150px 150px auto;gap:10px;align-items:center;">
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="EXG / PO code..." style="height:40px;padding:0 12px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;outline:none;">
            <input type="search" name="stock_name" value="{{ $stockName ?? '' }}" placeholder="Stock name / SKU..." style="height:40px;padding:0 12px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;outline:none;">
            <div style="position:relative;">
                @php
                    $selExoDist = collect($distributors ?? [])->firstWhere('id', (int) ($distributorId ?? 0));
                    $selExoDistLabel = $selExoDist ? trim($selExoDist->name . ($selExoDist->distributor_code ? ' (' . $selExoDist->distributor_code . ')' : '')) : '';
                @endphp
                <input type="hidden" name="distributor_id" id="exoDistIdInput" value="{{ (int) ($distributorId ?? 0) }}">
                <input type="text"
                       id="exoDistSearchInput"
                       autocomplete="off"
                       value="{{ $selExoDistLabel }}"
                       placeholder="All Distributors"
                       style="width:100%;height:40px;padding:0 28px 0 12px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;background:#FFFFFF;box-sizing:border-box;outline:none;">
                <button type="button"
                        id="exoDistClearBtn"
                        title="Clear distributor"
                        style="display:{{ $selExoDistLabel ? 'inline-flex' : 'none' }};position:absolute;right:6px;top:50%;transform:translateY(-50%);width:20px;height:20px;border:0;border-radius:2px;background:#E2E8F0;color:#475569;font-size:12px;line-height:1;cursor:pointer;align-items:center;justify-content:center;">&times;</button>
                <div id="exoDistAcMenu"
                     style="display:none;position:absolute;left:0;top:calc(100% + 4px);min-width:290px;width:max(100%,290px);max-width:min(380px,90vw);max-height:260px;overflow-y:auto;background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;box-shadow:0 12px 28px rgba(15,23,42,0.16);z-index:1200;"></div>
            </div>
            <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" title="From Date" style="height:40px;padding:0 10px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;">
            <input type="date" name="to_date" value="{{ $toDate ?? '' }}" title="To Date" style="height:40px;padding:0 10px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;">
            <div style="display:flex;gap:8px;white-space:nowrap;">
                <button type="submit" style="display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 16px;border:0;border-radius:2px;background:#0F172A;color:#FFFFFF;font-size:12.5px;font-weight:700;cursor:pointer;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    Apply Filter
                </button>
                @if ($hasExoFilters)
                    <a href="{{ route('exchanges.offers', ['type' => $type]) }}" style="display:inline-flex;align-items:center;height:40px;padding:0 12px;border:1px solid #CBD5E1;border-radius:2px;background:#FFFFFF;color:#334155;font-size:12.5px;font-weight:700;text-decoration:none;">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Offers Table -->
    <div class="exo-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th style="min-width:130px;">Offer / Exchange</th>
                        <th style="min-width:170px;">Seller (D1)</th>
                        <th style="min-width:170px;">Buyer (D2)</th>
                        <th style="min-width:220px;">Product &amp; Stock</th>
                        <th style="min-width:155px;text-align:right;">Pricing</th>
                        <th style="min-width:115px;">Status</th>
                        <th style="min-width:130px;text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($offers as $off)
                        @php
                            $finalRate = (float) ($off->final_price ?: $off->offer_price);
                            $listedRate = (float) $off->listed_price;
                            $totalVal = $finalRate * (int) $off->quantity;
                            $offerPayload = [
                                'id' => $off->id,
                                'exchange_code' => $off->exchange?->exchange_code ?? ('EXG #' . $off->stock_exchange_id),
                                'product_name' => $off->clothingItem?->name ?? 'Product',
                                'sku' => $off->clothingItem?->sku ?? '',
                                'quantity' => (int) $off->quantity,
                                'color' => $off->selected_color ?? '',
                                'size' => $off->selected_size ?? '',
                                'listed_price' => $listedRate,
                                'offer_price' => (float) $off->offer_price,
                                'final_price' => $finalRate,
                                'total_val' => $totalVal,
                                'status' => $off->status,
                                'order_status' => $off->order_status ?? '',
                                'owner_name' => $off->owner?->name ?? 'Seller',
                                'buyer_name' => $off->buyer?->name ?? 'Buyer',
                                'review_url' => route('exchanges.offers.review', $off),
                                'csrf_token' => csrf_token(),
                                'can_review' => $isDealPending,
                                'messages' => $off->messages->map(fn ($m) => [
                                    'sender_name' => $m->sender?->name ?? 'User',
                                    'sender_role' => strtolower((string) $m->sender_role),
                                    'action_type' => (string) $m->action_type,
                                    'offer_price' => $m->offer_price ? (float) $m->offer_price : null,
                                    'message' => (string) ($m->message ?? ''),
                                    'time' => $m->created_at?->format('d M Y, h:i A') ?? '',
                                ])->values()->all(),
                            ];
                            $bdChips = [];
                            if (is_array($off->color_size_breakdown)) {
                                foreach ($off->color_size_breakdown as $row) {
                                    if (is_array($row) && ! empty($row['color'])) {
                                        $bdChips[] = $row['color'] . (! empty($row['size']) ? ' / ' . $row['size'] : '') . (isset($row['qty']) ? ' (' . $row['qty'] . ')' : '');
                                    }
                                }
                            }
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:800;color:#0F172A;">{{ $off->exchange?->exchange_code ?? ('#' . $off->stock_exchange_id) }}</div>
                                <div style="font-size:11px;color:#64748B;">Offer #{{ $off->id }} &bull; {{ $off->updated_at?->format('d M Y') }}</div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0F172A;">{{ $off->owner?->name ?? '—' }}</div>
                                <div style="font-size:11px;color:#64748B;">{{ collect([$off->owner?->distributor_code, $off->owner?->city, $off->owner?->phone])->filter()->implode(' • ') }}</div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#1D4ED8;">{{ $off->buyer?->name ?? '—' }}</div>
                                <div style="font-size:11px;color:#64748B;">{{ collect([$off->buyer?->distributor_code, $off->buyer?->city, $off->buyer?->phone])->filter()->implode(' • ') }}</div>
                            </td>
                            <td>
                                <div style="display:flex;align-items:flex-start;gap:8px;">
                                    @if ($off->clothingItem?->image_url)
                                        <img src="{{ $off->clothingItem->image_url }}" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;flex-shrink:0;">
                                    @endif
                                    <div style="min-width:0;">
                                        <div style="font-weight:700;color:#0F172A;">{{ $off->clothingItem?->name ?? 'Product' }}</div>
                                        <div style="font-size:11px;color:#64748B;">
                                            {{ $off->clothingItem?->sku ?? '' }} &bull; <strong style="color:#0F172A;">{{ (int) $off->quantity }} pcs</strong>
                                        </div>
                                        @if ($off->selected_color || $off->selected_size)
                                            <div style="font-size:10.5px;color:#475569;margin-top:2px;">
                                                {{ collect([$off->selected_color, $off->selected_size])->filter()->implode(' / ') }}
                                            </div>
                                        @endif
                                        @foreach ($bdChips as $chip)
                                            <span style="display:inline-block;margin-top:2px;margin-right:3px;padding:1px 5px;border:1px solid #CBD5E1;background:#F8FAFC;border-radius:2px;font-size:10px;font-weight:600;color:#334155;">{{ $chip }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div style="font-size:11px;color:#64748B;">Listed: ₹{{ number_format($listedRate, 0) }}/pc</div>
                                <div style="font-size:13px;font-weight:800;color:{{ $isDealPending ? '#15803D' : '#1D4ED8' }};">
                                    {{ $isDealPending ? 'Final' : 'Offer' }}: ₹{{ number_format($finalRate, 0) }}/pc
                                </div>
                                <div style="font-size:11px;font-weight:700;color:#0F172A;">Total: ₹{{ number_format($totalVal, 0) }}</div>
                            </td>
                            <td>
                                @if ($isDealPending)
                                    <span class="exo-badge" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #93C5FD;">Deal Pending</span>
                                @else
                                    <span class="exo-badge" style="background:#FFFBEB;color:#B45309;border:1px solid #FCD34D;">Negotiating</span>
                                @endif
                                <div style="font-size:10.5px;color:#64748B;margin-top:3px;">{{ $off->messages->count() }} msg(s)</div>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div class="table-actions-group" style="justify-content:flex-end;">
                                    <button type="button"
                                            class="table-action-btn"
                                            title="Chat History ({{ $off->messages->count() }})"
                                            style="border-radius:2px;background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;"
                                            data-offer='@json($offerPayload)'
                                            onclick="openExoChatDrawer(this)">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                    </button>
                                    @if ($isDealPending)
                                        <button type="button"
                                                class="table-action-btn"
                                                title="Approve Deal"
                                                style="border-radius:2px;background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;"
                                                onclick="openExoReviewModal('{{ route('exchanges.offers.review', $off) }}', 'approve', '{{ $off->exchange?->exchange_code ?? ('#' . $off->id) }}')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                        </button>
                                        <button type="button"
                                                class="table-action-btn"
                                                title="Reject Deal"
                                                style="border-radius:2px;background:#FEF2F2;color:#B91C1C;border:1px solid #FCA5A5;"
                                                onclick="openExoReviewModal('{{ route('exchanges.offers.review', $off) }}', 'reject', '{{ $off->exchange?->exchange_code ?? ('#' . $off->id) }}')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:36px;text-align:center;color:#64748B;">
                                {{ $isDealPending ? 'No accepted deals waiting for Admin approval.' : 'No active offer negotiations right now.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($offers->hasPages())
            <div style="padding:10px 14px;border-top:1px solid #E2E8F0;background:#F8FAFC;">
                {{ $offers->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Right-Side Slide-Out Negotiation Chat Drawer -->
<div id="exoChatDrawerBackdrop" class="exo-drawer-backdrop" onclick="if(event.target===this) closeExoChatDrawer();">
    <aside class="exo-drawer" role="dialog" aria-modal="true">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-shrink:0;">
            <div style="min-width:0;">
                <h3 id="exoChatTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Negotiation Chat</h3>
                <div id="exoChatSub" style="font-size:11.5px;color:#64748B;margin-top:2px;"></div>
            </div>
            <button type="button" onclick="closeExoChatDrawer()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
        <div id="exoChatBody" style="padding:16px 18px;overflow-y:auto;flex:1 1 auto;min-height:0;"></div>
        <div id="exoChatFooter" style="display:none;padding:10px 18px;background:#F8FAFC;border-top:1px solid #CBD5E1;justify-content:flex-end;gap:8px;flex-shrink:0;"></div>
    </aside>
</div>

<!-- Approve / Reject Deal Modal -->
<div id="exoReviewModalBackdrop" class="action-modal-backdrop" style="display:none;z-index:10080;" onclick="if(event.target===this) closeExoReviewModal();">
    <div class="action-modal-card" style="max-width:440px;width:calc(100% - 24px);border-radius:2px;overflow:hidden;" role="dialog" aria-modal="true">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;justify-content:space-between;align-items:center;">
            <h3 id="exoReviewTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Review Deal</h3>
            <button type="button" onclick="closeExoReviewModal()" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
        <form id="exoReviewForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action" id="exoReviewAction" value="approve">
            <div style="padding:16px 18px;">
                <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:6px;">Admin Remark (Optional)</label>
                <textarea name="admin_remark" id="exoReviewRemark" rows="3" maxlength="500" placeholder="Enter note for Seller &amp; Buyer..." style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;font-family:inherit;box-sizing:border-box;"></textarea>
            </div>
            <div style="padding:10px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="closeExoReviewModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
                <button type="submit" id="exoReviewSubmitBtn" class="btn btn-sm" style="border-radius:2px;border:0;color:#FFFFFF;background:#16A34A;font-weight:700;height:32px;padding:0 14px;cursor:pointer;">Confirm</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function escExo(v) {
    return String(v == null ? '' : v)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function openExoChatDrawer(btn) {
    const data = JSON.parse(btn.getAttribute('data-offer') || '{}');
    document.getElementById('exoChatTitle').textContent = (data.exchange_code || 'Offer') + ' — Chat History';
    document.getElementById('exoChatSub').textContent = (data.buyer_name || 'Buyer') + ' (Right) ↔ ' + (data.owner_name || 'Seller') + ' (Left)';

    const body = document.getElementById('exoChatBody');
    let html = '<div style="padding:10px 12px;border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;margin-bottom:14px;font-size:12px;">' +
        '<div style="font-weight:800;color:#0F172A;">' + escExo(data.product_name) + ' (' + escExo(data.quantity) + ' pcs)</div>' +
        '<div style="color:#475569;margin-top:3px;">Listed: ₹' + escExo(Math.round(data.listed_price || 0)) + '/pc • Final/Offer: <strong>₹' + escExo(Math.round(data.final_price || 0)) + '/pc</strong> • Total: <strong>₹' + escExo(Math.round(data.total_val || 0)) + '</strong></div>' +
    '</div>';

    const msgs = Array.isArray(data.messages) ? data.messages : [];
    if (msgs.length === 0) {
        html += '<div style="padding:24px;text-align:center;color:#94A3B8;font-size:12.5px;border:1px dashed #CBD5E1;border-radius:2px;">No negotiation messages recorded yet.</div>';
    } else {
        msgs.forEach((m) => {
            const role = String(m.sender_role || '').toLowerCase();
            const isBuyer = role === 'buyer';
            const isAdmin = role === 'admin';
            const rowCls = isBuyer ? 'is-right' : 'is-left';
            const bubbleCls = isAdmin ? 'is-admin' : (isBuyer ? 'is-buyer' : 'is-owner');
            html += '<div class="exo-chat-row ' + rowCls + '">' +
                '<div class="exo-chat-bubble ' + bubbleCls + '">' +
                    '<div style="font-size:10px;font-weight:800;text-transform:uppercase;color:#475569;margin-bottom:2px;">' +
                        escExo(m.sender_name) + ' (' + escExo(role) + ') • ' + escExo(String(m.action_type || '').replace(/_/g, ' ')) +
                    '</div>' +
                    (m.offer_price ? '<div style="font-weight:800;color:#1D4ED8;margin-bottom:2px;">Price: ₹' + escExo(Math.round(m.offer_price)) + '/pc</div>' : '') +
                    (m.message ? '<div>' + escExo(m.message) + '</div>' : '') +
                '</div>' +
                '<div class="exo-chat-meta">' + escExo(m.time) + '</div>' +
            '</div>';
        });
    }
    body.innerHTML = html;

    const footer = document.getElementById('exoChatFooter');
    if (data.can_review && data.review_url) {
        footer.style.display = 'flex';
        footer.innerHTML =
            '<button type="button" class="btn btn-outline btn-sm" style="border-radius:2px;border-color:#FCA5A5;background:#FEF2F2;color:#B91C1C;font-weight:700;" onclick="closeExoChatDrawer(); openExoReviewModal(\'' + escExo(data.review_url) + '\', \'reject\', \'' + escExo(data.exchange_code) + '\');">Reject Deal</button>' +
            '<button type="button" class="btn btn-sm" style="border-radius:2px;border:0;background:#16A34A;color:#FFFFFF;font-weight:700;height:32px;padding:0 14px;cursor:pointer;" onclick="closeExoChatDrawer(); openExoReviewModal(\'' + escExo(data.review_url) + '\', \'approve\', \'' + escExo(data.exchange_code) + '\');">Approve Deal</button>';
    } else {
        footer.style.display = 'none';
        footer.innerHTML = '';
    }

    const bd = document.getElementById('exoChatDrawerBackdrop');
    bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}

function closeExoChatDrawer() {
    const bd = document.getElementById('exoChatDrawerBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    setTimeout(() => { bd.style.display = 'none'; }, 220);
}

function openExoReviewModal(url, action, code) {
    document.getElementById('exoReviewForm').action = url;
    document.getElementById('exoReviewAction').value = action;
    document.getElementById('exoReviewTitle').textContent = (action === 'approve' ? 'Approve Deal — ' : 'Reject Deal — ') + code;
    document.getElementById('exoReviewRemark').value = '';
    const btn = document.getElementById('exoReviewSubmitBtn');
    btn.textContent = action === 'approve' ? 'Yes, Approve Deal' : 'Yes, Reject Deal';
    btn.style.background = action === 'approve' ? '#16A34A' : '#DC2626';

    const bd = document.getElementById('exoReviewModalBackdrop');
    bd.classList.remove('is-closing');
    bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}

function closeExoReviewModal() {
    const bd = document.getElementById('exoReviewModalBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    bd.classList.add('is-closing');
    setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 200);
}

function toggleExoFilterPanel(forceState) {
    const panel = document.getElementById('exoFilterPanel');
    const btn = document.getElementById('exoFilterToggleBtn');
    if (!panel) return;
    const isOpen = typeof forceState === 'boolean' ? forceState : !panel.classList.contains('is-open');
    panel.classList.toggle('is-open', isOpen);
    if (btn) {
        btn.style.background = isOpen ? '#0F172A' : '#FFFFFF';
        btn.style.borderColor = isOpen ? '#0F172A' : '#CBD5E1';
        btn.style.color = isOpen ? '#FFFFFF' : '#0F172A';
    }
}

// AJAX Distributor Autocomplete (10 initial, scroll for 20 more, live search)
(function () {
    const acUrl = @json(route('distributor-stock.index'));
    const input = document.getElementById('exoDistSearchInput');
    const hiddenId = document.getElementById('exoDistIdInput');
    const clearBtn = document.getElementById('exoDistClearBtn');
    const menu = document.getElementById('exoDistAcMenu');
    if (!input || !hiddenId || !menu) return;

    let acOffset = 0;
    let acHasMore = false;
    let acLoading = false;
    let acLoadedOnce = false;
    let acSearch = '';
    let acTimer = null;

    async function loadExoDist({ reset = false } = {}) {
        if (acLoading) return;
        if (!reset && !acHasMore) return;
        acLoading = true;
        const limit = reset ? 10 : 20;
        const offset = reset ? 0 : acOffset;

        if (reset) {
            menu.innerHTML = '<div style="padding:10px 12px;text-align:center;font-size:11.5px;color:#64748B;">Loading distributors...</div>';
        } else {
            const ld = document.createElement('div');
            ld.className = 'exo-ac-ld';
            ld.style.cssText = 'padding:8px;text-align:center;font-size:11px;color:#64748B;';
            ld.textContent = 'Loading more...';
            menu.appendChild(ld);
        }

        try {
            const params = new URLSearchParams({
                distributor_autocomplete: '1',
                search: acSearch,
                offset: String(offset),
                limit: String(limit),
            });
            const res = await fetch(acUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (reset) menu.innerHTML = '';
            else menu.querySelectorAll('.exo-ac-ld, .exo-ac-end').forEach((el) => el.remove());

            const items = Array.isArray(data.items) ? data.items : [];
            if (reset && items.length === 0) {
                menu.innerHTML = '<div style="padding:10px 12px;text-align:center;font-size:11.5px;color:#64748B;">No distributors found.</div>';
            } else {
                const frag = document.createDocumentFragment();
                items.forEach((d) => {
                    const row = document.createElement('div');
                    row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 11px;border-bottom:1px solid #F1F5F9;cursor:pointer;';
                    row.addEventListener('mouseenter', () => row.style.background = '#EFF6FF');
                    row.addEventListener('mouseleave', () => row.style.background = '#FFFFFF');
                    const meta = [d.code, d.city, d.phone].filter(Boolean).join(' • ');
                    row.innerHTML = '<div style="min-width:0;">' +
                        '<div style="font-size:12.5px;font-weight:700;color:#0F172A;">' + escExo(d.name) + '</div>' +
                        '<div style="font-size:10.5px;color:#64748B;">' + escExo(meta || '—') + '</div>' +
                    '</div>' +
                    '<span style="font-size:11px;font-weight:700;color:#2563EB;white-space:nowrap;">Select</span>';
                    row.addEventListener('click', () => {
                        hiddenId.value = String(d.id);
                        input.value = d.name + (d.code && d.code !== '—' ? ' (' + d.code + ')' : '');
                        if (clearBtn) clearBtn.style.display = 'inline-flex';
                        menu.style.display = 'none';
                    });
                    frag.appendChild(row);
                });
                menu.appendChild(frag);
            }

            acOffset = Number(data.next_offset || (offset + items.length));
            acHasMore = Boolean(data.has_more);
            acLoadedOnce = true;

            if (items.length > 0) {
                const end = document.createElement('div');
                end.className = 'exo-ac-end';
                end.style.cssText = 'padding:7px;text-align:center;font-size:10.5px;color:#64748B;';
                end.textContent = acHasMore ? ('Showing ' + acOffset + ' of ' + data.total + ' — scroll for more') : ('All ' + data.total + ' loaded');
                menu.appendChild(end);
            }
        } catch (err) {
            if (reset) menu.innerHTML = '<div style="padding:10px;text-align:center;font-size:11.5px;color:#DC2626;">Failed to load.</div>';
        } finally {
            acLoading = false;
        }
    }

    input.addEventListener('focus', () => {
        menu.style.display = 'block';
        if (!acLoadedOnce) { acSearch = ''; loadExoDist({ reset: true }); }
    });
    input.addEventListener('click', () => {
        menu.style.display = 'block';
        if (!acLoadedOnce) { acSearch = ''; loadExoDist({ reset: true }); }
    });
    input.addEventListener('input', () => {
        hiddenId.value = '0';
        if (clearBtn) clearBtn.style.display = input.value.trim() ? 'inline-flex' : 'none';
        menu.style.display = 'block';
        clearTimeout(acTimer);
        acTimer = setTimeout(() => { acSearch = input.value.trim(); loadExoDist({ reset: true }); }, 250);
    });
    menu.addEventListener('scroll', () => {
        if (!acLoading && acHasMore && menu.scrollTop + menu.clientHeight >= menu.scrollHeight - 40) {
            loadExoDist({ reset: false });
        }
    });
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            hiddenId.value = '0';
            input.value = '';
            clearBtn.style.display = 'none';
            acSearch = '';
            menu.style.display = 'block';
            loadExoDist({ reset: true });
        });
    }
    document.addEventListener('click', (e) => {
        if (!input.contains(e.target) && !menu.contains(e.target) && e.target !== clearBtn) {
            menu.style.display = 'none';
        }
    });
})();

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeExoChatDrawer();
        closeExoReviewModal();
    }
});
</script>
@endpush
