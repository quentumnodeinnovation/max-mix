@extends('layouts.app')

@section('title', ($orderType ?? 'all') === 'forward' ? 'Forward Orders' : match (strtolower((string) ($status ?? 'all'))) {
    'pending' => 'Pending Orders',
    'approved' => 'Approved Orders',
    'packing' => 'Packing Orders',
    'dispatched', 'dispatch' => 'Dispatched Orders',
    'delivered', 'completed' => 'Delivered Orders',
    'hold' => 'Hold Orders',
    'delayed' => 'Delayed Orders',
    'cancelled' => 'Cancelled Orders',
    default => 'All Orders',
})
@section('breadcrumb', 'Management / Order / ' . (($orderType ?? 'all') === 'forward' ? 'Forward Orders' : match (strtolower((string) ($status ?? 'all'))) {
    'pending' => 'Pending Orders',
    'approved' => 'Approved Orders',
    'packing' => 'Packing Orders',
    'dispatched', 'dispatch' => 'Dispatched Orders',
    'delivered', 'completed' => 'Delivered Orders',
    'hold' => 'Hold Orders',
    'delayed' => 'Delayed Orders',
    'cancelled' => 'Cancelled Orders',
    default => 'All Orders',
}))
@section('page_title', ($orderType ?? 'all') === 'forward' ? 'Forward Orders' : match (strtolower((string) ($status ?? 'all'))) {
    'pending' => 'Pending Orders',
    'approved' => 'Approved Orders',
    'packing' => 'Packing Orders',
    'dispatched', 'dispatch' => 'Dispatched Orders',
    'delivered', 'completed' => 'Delivered Orders',
    'hold' => 'Hold Orders',
    'delayed' => 'Delayed Orders',
    'cancelled' => 'Cancelled Orders',
    default => 'All Orders',
})

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .enterprise-table-card,
.main-content .table-wrap-bordered,
.main-content .table-action-btn,
.main-content .btn,
.main-content input,
.main-content select,
.main-content textarea,
.main-content .badge,
.pur-filter-panel,
.pur-autocomplete-menu,
.action-modal-card {
    border-radius: 2px !important;
}
.pur-input {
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
.pur-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.pur-collapse-panel {
    position: relative;
    z-index: 60;
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.main-content .enterprise-table-card {
    position: relative;
    z-index: 1;
}
.pur-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.pur-autocomplete-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    min-width: 290px;
    width: max(100%, 290px);
    max-width: min(380px, 90vw);
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
    z-index: 1200;
    max-height: 270px;
    overflow-y: auto;
    overflow-x: hidden;
    display: none;
}
.pur-autocomplete-item {
    padding: 9px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.pur-autocomplete-item > div {
    min-width: 0;
    flex: 1;
}
.pur-autocomplete-item > span {
    flex-shrink: 0;
    white-space: nowrap;
}
.pur-autocomplete-item:hover {
    background: #F8FAFC;
}
.pur-autocomplete-item:last-child {
    border-bottom: none;
}
#viewPurchaseModalBackdrop .action-modal-card {
    max-width: 820px;
    width: calc(100% - 24px);
    max-height: 90vh;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
    border-radius: 2px !important;
}
#viewPurchaseModalBody {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
    padding: 16px 20px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.pur-view-info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 720px) {
    .pur-view-info-grid {
        grid-template-columns: 1fr;
    }
}
.pur-view-box {
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    background: #FFFFFF;
    overflow: hidden;
}
.pur-view-box-head {
    background: #F8FAFC;
    border-bottom: 1px solid #CBD5E1;
    padding: 7px 12px;
    font-size: 11px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.pur-view-kv-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
}
.pur-view-kv-table td {
    padding: 6px 10px;
    border-bottom: 1px solid #E2E8F0;
    vertical-align: top;
}
.pur-view-kv-table tr:last-child td {
    border-bottom: none;
}
.pur-view-kv-table td.kv-key {
    width: 128px;
    color: #64748B;
    font-weight: 600;
    background: #FCFDFF;
    border-right: 1px solid #E2E8F0;
    white-space: nowrap;
}
.pur-view-kv-table td.kv-val {
    color: #0F172A;
    font-weight: 600;
    word-break: break-word;
}
.pur-view-items-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
    min-width: 560px;
}
.pur-view-items-table th,
.pur-view-items-table td {
    border: 1px solid #CBD5E1;
    padding: 8px 10px;
    vertical-align: middle;
}
.pur-view-items-table thead th {
    background: #F1F5F9;
    color: #334155;
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.pur-view-items-table tbody tr:hover {
    background: #F8FAFC;
}
.pur-view-items-table tfoot td {
    background: #F8FAFC;
    font-size: 12.5px;
    padding: 7px 10px;
}
.pur-view-spinner {
    width: 28px;
    height: 28px;
    border: 3px solid #E2E8F0;
    border-top-color: #2563EB;
    border-radius: 50%;
    animation: purViewSpin 0.7s linear infinite;
}
@keyframes purViewSpin {
    to { transform: rotate(360deg); }
}
@keyframes purShimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
.pur-skel-bar {
    height: 12px;
    border-radius: 2px;
    background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
    background-size: 200% 100%;
    animation: purShimmer 1.2s ease-in-out infinite;
}
.pur-modal-bd-collapse {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-top: 0;
    transform: translateY(-4px);
    transition: max-height 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.22s ease, transform 0.24s ease, margin-top 0.24s ease;
}
.pur-modal-bd-collapse.is-open {
    opacity: 1;
    margin-top: 6px;
    transform: translateY(0);
}
.pur-modal-bd-arrow {
    display: inline-block;
    transition: transform 0.24s ease;
}
.pur-modal-bd-arrow.is-open {
    transform: rotate(180deg);
}
.pur-track-v-wrap {
    position: relative;
    padding: 8px 4px;
    overflow: hidden;
}
.pur-track-v-rail {
    position: absolute;
    left: 116px;
    top: 24px;
    bottom: 24px;
    width: 2px;
    background: #E2E8F0;
    z-index: 1;
}
.pur-track-v-fill {
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    height: 0%;
    background: #14B8A6;
    transition: height 1.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.pur-track-v-car {
    position: absolute;
    left: 117px;
    top: 24px;
    transform: translate(-50%, -50%);
    transition: top 1.35s cubic-bezier(0.22, 1, 0.36, 1);
    color: #FFFFFF;
    background: #0D9488;
    border: 0;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: grid;
    place-items: center;
    box-shadow: 0 2px 6px rgba(13, 148, 136, 0.32);
    z-index: 6;
}
.pur-track-v-list {
    display: flex;
    flex-direction: column;
    gap: 24px;
    position: relative;
    z-index: 2;
}
.pur-track-v-step {
    display: grid;
    grid-template-columns: 92px 42px 1fr;
    align-items: center;
    gap: 0;
    min-height: 32px;
}
.pur-track-v-left {
    text-align: right;
    padding-right: 6px;
    line-height: 1.25;
}
.pur-track-v-d {
    font-size: 9.5px;
    color: #94A3B8;
    font-weight: 600;
}
.pur-track-v-t {
    font-size: 11px;
    color: #475569;
    font-weight: 700;
}
.pur-track-v-step.is-pending .pur-track-v-t {
    color: #CBD5E1;
}
.pur-track-v-dot-col {
    display: flex;
    align-items: center;
    justify-content: center;
}
.pur-track-v-dot {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #CBD5E1;
    color: #94A3B8;
    display: grid;
    place-items: center;
    box-sizing: border-box;
    transition: all 0.35s ease;
}
.pur-track-v-step.is-done .pur-track-v-dot {
    border-color: #EF4444;
    color: #EF4444;
    background: #FFFFFF;
}
.pur-track-v-step.is-active .pur-track-v-dot {
    border-color: #14B8A6;
    color: #0D9488;
    background: #FFFFFF;
    box-shadow: 0 0 0 4px rgba(20, 184, 166, 0.16);
}
.pur-track-v-step.is-amber .pur-track-v-dot {
    border-color: #D97706;
    color: #D97706;
    background: #FFFFFF;
    box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.16);
}
.pur-track-v-step.is-danger .pur-track-v-dot {
    border-color: #DC2626;
    color: #DC2626;
    background: #FFFFFF;
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15);
}
.pur-track-v-step.is-pending {
    opacity: 0.5;
}
.pur-track-v-step.is-pending .pur-track-v-dot {
    border-color: #CBD5E1;
    color: #94A3B8;
    background: #F8FAFC;
}
.pur-track-v-body {
    padding-left: 8px;
    min-width: 0;
}
.pur-track-v-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0F172A;
}
.pur-track-v-step.is-pending .pur-track-v-title {
    color: #94A3B8;
    font-weight: 600;
}
.pur-track-v-meta {
    margin-top: 2px;
    font-size: 11px;
    font-weight: 700;
    color: #0284C7;
}
.pur-track-v-remark {
    margin-top: 2px;
    font-size: 11px;
    font-weight: 600;
    color: #B91C1C;
}
.pur-track-v-step.is-amber .pur-track-v-remark {
    color: #B45309;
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
    min-width: 900px;
}
@media (max-width: 1100px) {
    #purchaseFilterPanel form {
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) !important;
    }
}
</style>
@endpush

@section('sub_header')
    @php
        $hasPurFilters = $search || ($distributorId ?? 0) > 0 || !empty($fromDate) || !empty($toDate);
        $purTabTitle = ($orderType ?? 'all') === 'forward' ? 'Forward Orders' : match ($status) {
            'pending' => 'Pending Orders',
            'approved' => 'Approved Orders',
            'packing' => 'Packing Orders',
            'dispatched', 'dispatch' => 'Dispatched Orders',
            'delivered', 'completed' => 'Delivered Orders',
            'hold' => 'Hold Orders',
            'delayed' => 'Delayed Orders',
            'cancelled' => 'Cancelled Orders',
            default => 'All Orders',
        };
    @endphp
    <section class="profile-sub-toolbar" aria-label="Purchases Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $purTabTitle }}</h1>
            </div>
            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-sm {{ $hasPurFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="purFilterToggleBtn"
                    aria-expanded="{{ $hasPurFilters ? 'true' : 'false' }}"
                    aria-controls="purchaseFilterPanel"
                    onclick="togglePurchaseFilterPanel()"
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
    $hasPurFilters = $search || ($distributorId ?? 0) > 0 || !empty($fromDate) || !empty($toDate);
    $selectedDistObj = ($distributorId ?? 0) > 0 ? $distributors->firstWhere('id', (int) $distributorId) : null;
    $selectedDistLabel = $selectedDistObj ? ($selectedDistObj->name . ($selectedDistObj->distributor_code ? ' (' . $selectedDistObj->distributor_code . ')' : '')) : '';
@endphp

<div style="display:flex;flex-direction:column;">
    <!-- Master-Style Collapsible Filter Panel -->
    <div id="purchaseFilterPanel"
         class="pur-collapse-panel pur-filter-panel {{ $hasPurFilters ? 'is-open' : '' }}"
         style="{{ $hasPurFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Distributor Purchases</span>
                <button type="button" onclick="togglePurchaseFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('purchases.index') }}" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(175px, 1fr));gap:10px;align-items:center;">
                <div style="position:relative;">
                    <input
                        type="search"
                        name="search"
                        id="purPoSearchInput"
                        autocomplete="off"
                        class="pur-input"
                        value="{{ $search }}"
                        placeholder="Search PO, Bill, LR No..."
                        aria-label="Search PO, Bill or LR Number"
                    >
                    <div id="purPoMenu" class="pur-autocomplete-menu"></div>
                </div>

                <select name="order_type" aria-label="Order Type" class="pur-input">
                    <option value="all" {{ ($orderType ?? 'all') === 'all' ? 'selected' : '' }}>All Order Types</option>
                    <option value="ready" {{ ($orderType ?? 'all') === 'ready' ? 'selected' : '' }}>Ready Stock</option>
                    <option value="forward" {{ ($orderType ?? 'all') === 'forward' ? 'selected' : '' }}>Forward Order</option>
                </select>

                <div style="position:relative;">
                    <input type="hidden" name="distributor_id" id="purDistIdInput" value="{{ $distributorId ?? 0 }}">
                    <input
                        type="search"
                        id="purDistSearchInput"
                        autocomplete="off"
                        class="pur-input"
                        placeholder="Search distributor..."
                        aria-label="Search Distributor"
                        value="{{ $selectedDistLabel }}"
                    >
                    <div id="purDistMenu" class="pur-autocomplete-menu"></div>
                </div>

                @if (($orderType ?? 'ready') === 'forward')
                    <div style="position:relative;">
                        <input type="hidden" name="partner_id" id="purPartnerIdInput" value="{{ $partnerId ?? 0 }}">
                        <input
                            type="search"
                            id="purPartnerSearchInput"
                            autocomplete="off"
                            class="pur-input"
                            placeholder="Search partner..."
                            aria-label="Search Partner"
                            value="{{ $selectedPartnerLabel ?? '' }}"
                        >
                        <div id="purPartnerMenu" class="pur-autocomplete-menu"></div>
                    </div>
                @endif

                <select name="status" aria-label="Status" class="pur-input">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                    @foreach (['pending', 'approved', 'packing', 'dispatched', 'delivered', 'hold', 'cancelled'] as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>

                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" title="From Date" aria-label="From Date" class="pur-input">
                <input type="date" name="to_date" value="{{ $toDate ?? '' }}" title="To Date" aria-label="To Date" class="pur-input">

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply</span>
                    </button>
                    @if ($hasPurFilters)
                        <a href="{{ route('purchases.index', ['status' => $status ?: 'all']) }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Enterprise Bordered Purchases Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            @php
                $isFwdUnified = ($orderType ?? 'all') === 'forward';
                $pfList = $isFwdUnified ? ($partnerForwardOrders ?? collect()) : collect();
            @endphp
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:155px;">Order / PO No.</th>
                        <th style="min-width:160px;">Distributor</th>
                        @if ($isFwdUnified)
                            <th style="min-width:180px;">Partner / Shop</th>
                        @endif
                        <th style="min-width:130px;">Items / Pcs</th>
                        <th style="min-width:110px;">Amount</th>
                        <th style="min-width:150px;">Status &amp; Remark</th>
                        <th style="min-width:110px;">Date</th>
                        <th style="text-align:right;min-width:185px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="purchasesTableBody">
                    @include('purchases._rows', ['purchases' => $purchases, 'showPartnerCol' => $isFwdUnified])
                    @if ($isFwdUnified && $pfList->isNotEmpty())
                        @foreach ($pfList as $po)
                            @php
                                $poSt = strtolower((string) ($po->status ?? 'pending'));
                                $poBg = match ($poSt) { 'delivered', 'approved' => '#ECFDF5', 'dispatched' => '#F0F9FF', 'cancelled' => '#FEF2F2', default => '#FEF3C7' };
                                $poFg = match ($poSt) { 'delivered', 'approved' => '#16A34A', 'dispatched' => '#0284C7', 'cancelled' => '#DC2626', default => '#B45309' };
                            @endphp
                            <tr class="purchase-table-row">
                                <td style="font-weight:700;color:#0F172A;">
                                    {{ $po->order_number }}
                                </td>
                                <td>
                                    <div style="font-weight:600;color:#0F172A;">{{ $po->distributor?->name ?? '—' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $po->distributor?->distributor_code ?? '' }}</div>
                                </td>
                                <td>
                                    <div style="font-weight:700;color:#0F172A;">{{ $po->agent?->shop_name ?? '—' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ collect([$po->agent?->agent_code, $po->agent?->phone])->filter()->implode(' • ') }}</div>
                                </td>
                                <td>{{ (int) ($po->total_items ?? 0) }} pcs ({{ $po->items->count() }} SKUs)</td>
                                <td style="font-weight:700;color:#0F172A;">₹{{ number_format((float) ($po->total_amount ?? 0), 0) }}</td>
                                <td>
                                    <span style="display:inline-block;padding:2px 8px;border-radius:2px;font-size:11px;font-weight:800;background:{{ $poBg }};color:{{ $poFg }};border:1px solid {{ $poFg }};">{{ strtoupper($poSt) }}</span>
                                </td>
                                <td style="color:#64748B;font-size:12px;">{{ $po->created_at?->format('d M Y') }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div class="table-actions-group" style="justify-content:flex-end;">
                                        <a href="{{ route('orders.show', $po) }}" class="table-action-btn action-map" title="View Order" aria-label="View Order">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                        <a href="{{ route('orders.edit', $po) }}" class="table-action-btn action-edit" title="Edit Order" aria-label="Edit Order">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            @php $combinedTotal = $purchases->total() + $pfList->count(); @endphp
            <div class="table-footer-status">
                Showing <strong id="purchasesLoadedCount">{{ $purchases->count() + $pfList->count() }}</strong> of <strong>{{ $combinedTotal }}</strong> orders
            </div>

            <div class="table-preload-container" id="purchasesPreloadControls">
                <div id="purchasesPreloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 orders...</span>
                </div>
            </div>

            <div id="purchasesAllLoadedMsg" class="table-all-loaded-msg" style="{{ $purchases->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $combinedTotal }} orders loaded &bull;</span>
            </div>
        </div>

        <div id="purchasesScrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>

<!-- Toast Container for Real-Time Status Updates -->
<div id="purToastContainer" style="position:fixed;top:20px;right:20px;z-index:10050;display:flex;flex-direction:column;gap:8px;pointer-events:none;"></div>

<!-- Clone Confirmation Modal -->
<div id="purCloneModalBackdrop" class="action-modal-backdrop" style="display:none;z-index:10060;" onclick="if(event.target===this) closeCloneConfirmModal();">
    <div class="action-modal-card" style="max-width:420px;border-radius:2px;overflow:hidden;" role="dialog" aria-modal="true">
        <div style="padding:14px 18px;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;">
            <h3 style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Clone Purchase Order?</h3>
            <button type="button" onclick="closeCloneConfirmModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:26px;height:26px;border-radius:2px;cursor:pointer;font-size:15px;line-height:1;">&times;</button>
        </div>
        <div style="padding:16px 18px;font-size:13px;color:#334155;line-height:1.5;">
            Do you want to clone <strong id="purClonePoName" style="color:#0F172A;">this PO</strong> into a new draft purchase order?
        </div>
        <form id="purCloneConfirmForm" method="POST" action="#" style="padding:12px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
            @csrf
            <button type="button" onclick="closeCloneConfirmModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
            <button type="submit" class="btn btn-primary btn-sm" style="border-radius:2px;font-weight:700;">Yes, Clone PO</button>
        </form>
    </div>
</div>

<!-- Order Tracking Timeline Modal (Vertical + Animated Car on Line) -->
<div id="purTrackingModalBackdrop" class="action-modal-backdrop" style="display:none;z-index:10055;" onclick="if(event.target===this) closeTrackingModal();">
    <div class="action-modal-card" style="max-width:440px;width:calc(100% - 24px);border-radius:2px;overflow:hidden;" role="dialog" aria-modal="true">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <h3 id="trackModalTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Order Tracking</h3>
                <div id="trackModalSub" style="font-size:11.5px;color:#64748B;margin-top:2px;">Distributor</div>
            </div>
            <button type="button" onclick="closeTrackingModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
        <div style="padding:18px 20px;">
            <div class="pur-track-v-wrap">
                <div class="pur-track-v-rail">
                    <div id="purTrackFill" class="pur-track-v-fill"></div>
                </div>
                <div id="purTrackCar" class="pur-track-v-car" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <div class="pur-track-v-list" id="purTrackSteps"></div>
            </div>
        </div>
        <div style="padding:10px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;">
            <button type="button" onclick="closeTrackingModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Close</button>
        </div>
    </div>
</div>

<!-- Animated Remark Modal (Cancel / Hold / Delayed) -->
<div id="purRemarkModalBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closePurRemarkModal();">
    <div class="action-modal-card" style="max-width:440px;border-radius:2px;" role="dialog" aria-modal="true">
        <button type="button" class="action-modal-close" onclick="closePurRemarkModal()" aria-label="Close remark modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <form id="purRemarkForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" id="purRemarkStatusInput" value="">
            <input type="hidden" id="purRemarkPurchaseId" value="">
            <div style="padding:18px 22px 12px;border-bottom:1px solid #E2E8F0;">
                <h2 id="purRemarkModalTitle" style="margin:0;font-size:16px;font-weight:800;color:#0F172A;">Reason / Remark Required</h2>
                <div id="purRemarkModalSub" style="font-size:12px;color:#64748B;margin-top:2px;"></div>
            </div>
            <div style="padding:16px 22px;">
                <label style="display:block;font-size:11.5px;font-weight:700;color:#DC2626;text-transform:uppercase;margin-bottom:6px;">Remark *</label>
                <textarea name="status_remark" id="purRemarkTextarea" rows="3" required class="pur-input" placeholder="Enter reason for cancel / hold / delay..." style="height:auto;min-height:84px;resize:vertical;"></textarea>
            </div>
            <div style="padding:12px 22px 16px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closePurRemarkModal()" style="border-radius:2px;">Cancel</button>
                <button type="submit" id="purRemarkSubmitBtn" class="btn btn-primary btn-sm" style="border-radius:2px;background:#DC2626;border-color:#DC2626;">Save Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Animated Shipping Modal -->
<div id="shippingModalBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeShippingModal();">
    <div class="action-modal-card" style="max-width:560px;" role="dialog" aria-modal="true" aria-labelledby="shipModalTitle">
        <button type="button" class="action-modal-close" onclick="closeShippingModal()" aria-label="Close shipping modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <form id="shippingModalForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <div style="padding:22px 24px 16px;border-bottom:1px solid #F1F5F9;display:flex;align-items:center;gap:14px;">
                <div style="width:46px;height:46px;border-radius:14px;background:#E0F2FE;color:#0284C7;display:grid;place-items:center;flex-shrink:0;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <div>
                    <h2 id="shipModalTitle" style="margin:0;font-size:17px;font-weight:800;color:#0F172A;">Shipping &amp; Dispatch</h2>
                    <div id="shipModalSubtitle" style="font-size:12.5px;color:#64748B;margin-top:2px;">PO • Distributor</div>
                </div>
            </div>
            <div style="padding:18px 24px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div style="grid-column:1 / -1;">
                    <label style="font-size:12px;font-weight:700;color:#334155;display:block;margin-bottom:4px;">Shipping Status *</label>
                    <select name="status" id="shipStatusSelect" class="form-control" style="width:100%;" onchange="toggleShipRemark()">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="packing">Packing</option>
                        <option value="dispatched">Dispatched</option>
                        <option value="delivered">Delivered (Credit Stock)</option>
                        <option value="hold">Hold</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Courier / Transport</label>
                    <input type="text" name="courier_name" id="shipCourierInput" class="form-control" placeholder="e.g. V-Trans, BlueDart" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">L/R / Tracking No.</label>
                    <input type="text" name="lr_number" id="shipLrInput" class="form-control" placeholder="e.g. LR-984521" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Expected Delivery</label>
                    <input type="date" name="expected_delivery_date" id="shipDateInput" class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Shipping Charge (₹)</label>
                    <input type="number" step="0.01" min="0" name="shipping_charge" id="shipChargeInput" class="form-control" style="width:100%;">
                </div>
                <div style="grid-column:1 / -1;">
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Shipping Address</label>
                    <textarea name="shipping_address" id="shipAddressInput" rows="2" class="form-control" placeholder="Full delivery address, city, pincode..." style="width:100%;"></textarea>
                </div>
                <div id="shipRemarkWrap" style="grid-column:1 / -1;display:none;">
                    <label style="font-size:12px;font-weight:700;color:#DC2626;display:block;margin-bottom:4px;">Status Remark (Required for Hold / Delayed) *</label>
                    <textarea name="status_remark" id="shipRemarkInput" rows="2" class="form-control" placeholder="Enter reason..." style="width:100%;border-color:#FCA5A5;"></textarea>
                </div>
            </div>
            <div style="padding:14px 24px 20px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeShippingModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:#0284C7;border-color:#0284C7;display:inline-flex;align-items:center;gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Update Shipping</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Animated View Purchase Modal (AJAX Loaded + Scrollable + Bordered Tables) -->
<div id="viewPurchaseModalBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeViewPurchaseModal();">
    <div class="action-modal-card" role="dialog" aria-modal="true" aria-labelledby="viewModalTitle">
        <button type="button" class="action-modal-close" onclick="closeViewPurchaseModal()" aria-label="Close view modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>

        <!-- Fixed Header -->
        <div style="padding:14px 20px;border-bottom:1px solid #CBD5E1;background:#FFFFFF;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-shrink:0;padding-right:52px;">
            <div style="min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 id="viewModalTitle" style="margin:0;font-size:16px;font-weight:800;color:#0F172A;">Purchase Details</h2>
                    <span id="viewModalStatus" style="padding:2px 8px;border-radius:2px;font-size:10.5px;font-weight:800;border:1px solid #CBD5E1;background:#F1F5F9;color:#475569;">LOADING</span>
                    <span id="viewModalOrderType" style="display:none;padding:2px 8px;border-radius:2px;font-size:10.5px;font-weight:700;background:#EEF2FF;color:#4338CA;border:1px solid #C7D2FE;">READY STOCK</span>
                </div>
                <div id="viewModalMeta" style="font-size:12px;color:#64748B;margin-top:3px;">Fetching order details...</div>
            </div>
        </div>

        <!-- Scrollable Body -->
        <div id="viewPurchaseModalBody">
            <!-- Loading State -->
            <div id="viewModalLoader" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:48px 16px;color:#475569;font-size:13px;font-weight:600;">
                <div class="pur-view-spinner"></div>
                <span>Loading purchase details...</span>
            </div>

            <!-- Error State -->
            <div id="viewModalError" style="display:none;padding:14px 16px;border:1px solid #FCA5A5;background:#FEF2F2;color:#991B1B;border-radius:2px;font-size:13px;font-weight:600;"></div>

            <!-- Actual Content (Populated via AJAX) -->
            <div id="viewModalContent" style="display:none;flex-direction:column;gap:14px;">
                <div id="viewModalRemarkWrap" style="display:none;background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;border-radius:2px;padding:9px 12px;font-size:12.5px;font-weight:600;"></div>

                <!-- 2-Column Bordered Summary Grid -->
                <div class="pur-view-info-grid">
                    <div class="pur-view-box">
                        <div class="pur-view-box-head">Ordered By (Distributor)</div>
                        <table class="pur-view-kv-table">
                            <tbody>
                                <tr><td class="kv-key">Name</td><td class="kv-val" id="viewModalDistName">—</td></tr>
                                <tr><td class="kv-key">Code</td><td class="kv-val" id="viewModalDistCode">—</td></tr>
                                <tr><td class="kv-key">Phone</td><td class="kv-val" id="viewModalDistPhone">—</td></tr>
                                <tr><td class="kv-key">Email</td><td class="kv-val" id="viewModalDistEmail">—</td></tr>
                                <tr><td class="kv-key">Location</td><td class="kv-val" id="viewModalDistLoc">—</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="pur-view-box">
                        <div class="pur-view-box-head">Order &amp; Shipping Details</div>
                        <table class="pur-view-kv-table">
                            <tbody>
                                <tr><td class="kv-key">Bill No.</td><td class="kv-val" id="viewModalBill">—</td></tr>
                                <tr><td class="kv-key">Courier</td><td class="kv-val" id="viewModalCourier">—</td></tr>
                                <tr><td class="kv-key">L/R No.</td><td class="kv-val" id="viewModalLr">—</td></tr>
                                <tr><td class="kv-key">Expected Date</td><td class="kv-val" id="viewModalEta">—</td></tr>
                                <tr><td class="kv-key">Stock Credit</td><td class="kv-val" id="viewModalStockCredit">—</td></tr>
                                <tr><td class="kv-key">Ship Address</td><td class="kv-val" id="viewModalAddress">—</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="viewModalNotesWrap" class="pur-view-box" style="display:none;">
                    <div class="pur-view-box-head">Order Notes</div>
                    <div id="viewModalNotes" style="padding:9px 12px;font-size:12.5px;color:#0F172A;white-space:pre-line;"></div>
                </div>

                <!-- Bordered Order Items Table -->
                <div class="pur-view-box">
                    <div class="pur-view-box-head" style="display:flex;justify-content:space-between;align-items:center;">
                        <span>Order Items</span>
                        <span id="viewModalItemCount" style="font-weight:700;color:#475569;">0 pcs</span>
                    </div>
                    <div style="overflow-x:auto;">
                        <table class="pur-view-items-table">
                            <thead>
                                <tr>
                                    <th style="width:42px;text-align:center;">#</th>
                                    <th style="text-align:left;">Product</th>
                                    <th style="width:74px;text-align:right;">Qty</th>
                                    <th style="width:96px;text-align:right;">Rate</th>
                                    <th style="width:110px;text-align:right;">Total</th>
                                </tr>
                            </thead>
                            <tbody id="viewModalItemsBody"></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" style="text-align:right;color:#475569;font-weight:600;">Subtotal</td>
                                    <td style="text-align:right;color:#0F172A;font-weight:700;" id="viewModalSubtotal">₹0</td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="text-align:right;color:#475569;font-weight:600;">Discount</td>
                                    <td style="text-align:right;color:#0F172A;font-weight:700;" id="viewModalDiscount">₹0</td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="text-align:right;color:#475569;font-weight:600;">Shipping</td>
                                    <td style="text-align:right;color:#0F172A;font-weight:700;" id="viewModalShipping">₹0</td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="text-align:right;color:#0F172A;font-weight:800;font-size:13.5px;background:#F1F5F9;">Grand Total</td>
                                    <td style="text-align:right;color:#0F172A;font-weight:800;font-size:14px;background:#F1F5F9;" id="viewModalTotal">₹0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Edit Requests / History (shown only if present) -->
                <div id="viewModalHistoryWrap" class="pur-view-box" style="display:none;">
                    <div class="pur-view-box-head">Edit Requests History</div>
                    <div style="overflow-x:auto;">
                        <table class="pur-view-items-table" style="min-width:480px;">
                            <thead>
                                <tr>
                                    <th style="width:95px;text-align:left;">Status</th>
                                    <th style="text-align:left;">Reason</th>
                                    <th style="width:140px;text-align:left;">Reviewed By</th>
                                    <th style="width:145px;text-align:left;">Date</th>
                                </tr>
                            </thead>
                            <tbody id="viewModalHistoryBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fixed Footer -->
        <div style="padding:12px 20px;background:#F8FAFC;border-top:1px solid #CBD5E1;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;flex-wrap:wrap;">
            <button type="button" id="viewModalCloneBtn" disabled data-clone-url="" data-po-number="" onclick="openCloneConfirmModal(this)" class="btn btn-outline btn-sm" style="border-radius:2px;display:inline-flex;align-items:center;gap:5px;color:#475569;border-color:#CBD5E1;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                <span>Clone</span>
            </button>
            <button type="button" id="viewModalPdfLink" data-pdf-url="" data-pdf-name="Purchase.pdf" onclick="downloadPurchasePdfWithProgress(this)" class="btn btn-outline btn-sm" style="display:none;border-radius:2px;align-items:center;gap:5px;color:#16A34A;border-color:#86EFAC;min-width:128px;justify-content:center;">Download PDF</button>
            <a id="viewModalEditLink" href="#" class="btn btn-primary btn-sm" style="display:none;border-radius:2px;align-items:center;gap:5px;">Edit Purchase</a>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeViewPurchaseModal()" style="border-radius:2px;">Close</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleShipRemark() {
    const sel = document.getElementById('shipStatusSelect');
    const wrap = document.getElementById('shipRemarkWrap');
    const input = document.getElementById('shipRemarkInput');
    if (!sel || !wrap || !input) return;
    const needs = ['hold', 'cancelled', 'delayed'].includes(sel.value);
    wrap.style.display = needs ? 'block' : 'none';
    if (needs) input.setAttribute('required', 'required');
    else input.removeAttribute('required');
}

function openShippingModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-ship') || '{}');
    const backdrop = document.getElementById('shippingModalBackdrop');
    const form = document.getElementById('shippingModalForm');
    if (!backdrop || !form) return;

    form.action = data.action_url || '';
    document.getElementById('shipModalSubtitle').textContent = (data.purchase_number || 'PO') + ' • ' + (data.distributor_name || 'Distributor');
    document.getElementById('shipStatusSelect').value = data.status || 'dispatched';
    document.getElementById('shipCourierInput').value = data.courier_name || '';
    document.getElementById('shipLrInput').value = data.lr_number || '';
    document.getElementById('shipDateInput').value = data.expected_delivery_date || '';
    document.getElementById('shipChargeInput').value = data.shipping_charge ?? 0;
    document.getElementById('shipAddressInput').value = data.shipping_address || '';
    document.getElementById('shipRemarkInput').value = data.status_remark || '';
    toggleShipRemark();

    backdrop.classList.remove('is-closing');
    backdrop.style.display = 'flex';
    requestAnimationFrame(() => backdrop.classList.add('is-active'));
}

function closeShippingModal() {
    const backdrop = document.getElementById('shippingModalBackdrop');
    if (!backdrop) return;
    backdrop.classList.remove('is-active');
    backdrop.classList.add('is-closing');
    setTimeout(() => {
        backdrop.style.display = 'none';
        backdrop.classList.remove('is-closing');
    }, 220);
}

let purViewAbortController = null;

function formatInrAmount(val) {
    const num = Number(val || 0);
    return '₹' + num.toLocaleString('en-IN', { maximumFractionDigits: 0 });
}

function populateViewPurchaseModal(data) {
    document.getElementById('viewModalTitle').textContent = data.purchase_number || 'Purchase Details';

    const stEl = document.getElementById('viewModalStatus');
    stEl.textContent = data.status || 'PENDING';
    stEl.style.background = data.status_bg || '#FEF3C7';
    stEl.style.color = data.status_color || '#B45309';
    stEl.style.borderColor = data.status_color || '#F59E0B';

    const otEl = document.getElementById('viewModalOrderType');
    if (otEl) {
        otEl.textContent = data.order_type_label || 'Ready Stock';
        otEl.style.display = 'inline-block';
    }

    document.getElementById('viewModalMeta').textContent = 'Ordered on ' + (data.date || '—') + ' • Last updated ' + (data.updated_at || '—');

    const remarkWrap = document.getElementById('viewModalRemarkWrap');
    if (data.status_remark) {
        remarkWrap.textContent = 'Remark: ' + data.status_remark;
        remarkWrap.style.display = 'block';
    } else {
        remarkWrap.style.display = 'none';
    }

    const dist = data.distributor || {};
    document.getElementById('viewModalDistName').textContent = dist.name || '—';
    document.getElementById('viewModalDistCode').textContent = dist.code || '—';
    document.getElementById('viewModalDistPhone').textContent = dist.phone || '—';
    document.getElementById('viewModalDistEmail').textContent = dist.email || '—';
    document.getElementById('viewModalDistLoc').textContent = dist.city_state || '—';

    const ship = data.shipping || {};
    document.getElementById('viewModalBill').textContent = data.bill_number || 'Pending approval';
    document.getElementById('viewModalCourier').textContent = ship.courier_name || '—';
    document.getElementById('viewModalLr').textContent = ship.lr_number || '—';
    document.getElementById('viewModalEta').textContent = ship.expected_delivery_date || '—';
    document.getElementById('viewModalStockCredit').textContent = data.stock_credited ? 'Credited' : 'Not Credited';
    document.getElementById('viewModalAddress').textContent = ship.address || '—';

    const notesWrap = document.getElementById('viewModalNotesWrap');
    const rawNotes = String(data.notes || '');
    const comboBreakdownLines = [];
    let cleanUserNote = rawNotes;
    if (rawNotes.includes('[Combo & Size Breakdown]')) {
        const parts = rawNotes.split('[Combo & Size Breakdown]');
        cleanUserNote = (parts[0] || '').trim();
        const bdLines = (parts[1] || '').split(/\r?\n/);
        bdLines.forEach((l) => {
            const t = l.trim();
            if (t.startsWith('•')) {
                comboBreakdownLines.push(t.replace(/^•\s*/, '').trim());
            }
        });
    }
    if (cleanUserNote) {
        document.getElementById('viewModalNotes').textContent = cleanUserNote;
        notesWrap.style.display = 'block';
    } else {
        notesWrap.style.display = 'none';
    }

    const items = Array.isArray(data.items) ? data.items : [];
    const itemCountEl = document.getElementById('viewModalItemCount');
    if (itemCountEl) {
        itemCountEl.textContent = (data.total_items ?? 0) + ' pcs (' + items.length + ' SKUs)';
    }

    const tbody = document.getElementById('viewModalItemsBody');
    tbody.innerHTML = '';
    if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="5" style="padding:14px;text-align:center;color:#64748B;">No items found.</td></tr>';
    } else {
        items.forEach((it, idx) => {
            const tr = document.createElement('tr');

            const tdIdx = document.createElement('td');
            tdIdx.style.cssText = 'text-align:center;color:#64748B;font-weight:600;';
            tdIdx.textContent = String(idx + 1);

            const tdName = document.createElement('td');
            const rowWrap = document.createElement('div');
            rowWrap.style.cssText = 'display:flex;align-items:flex-start;gap:10px;';

            const thumb = document.createElement('div');
            thumb.style.cssText = 'width:40px;height:40px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;overflow:hidden;display:grid;place-items:center;flex-shrink:0;';
            if (it.image_url) {
                const img = document.createElement('img');
                img.src = it.image_url;
                img.alt = it.name || 'Product';
                img.style.cssText = 'width:40px;height:40px;object-fit:cover;display:block;';
                thumb.appendChild(img);
            } else {
                thumb.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
            }

            const textWrap = document.createElement('div');
            textWrap.style.minWidth = '0';
            const strong = document.createElement('strong');
            strong.style.color = '#0F172A';
            strong.textContent = it.name || 'Item';
            textWrap.appendChild(strong);

            const metaBits = [it.sku, it.size ? 'Size: ' + it.size : '', it.color ? 'Color: ' + it.color : ''].filter(Boolean);
            if (metaBits.length) {
                const skuDiv = document.createElement('div');
                skuDiv.style.cssText = 'font-size:11px;color:#64748B;margin-top:2px;';
                skuDiv.textContent = metaBits.join(' • ');
                textWrap.appendChild(skuDiv);
            }
            if (it.stock_type === 'forward' && (it.forward_delivery_days || it.forward_status)) {
                const fRow = document.createElement('div');
                fRow.style.cssText = 'display:flex;flex-wrap:wrap;gap:4px;margin-top:4px;';
                if (it.forward_delivery_days) {
                    const dB = document.createElement('span');
                    dB.style.cssText = 'font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;background:#EFF6FF;color:#1D4ED8;border:1px solid #93C5FD;';
                    dB.textContent = 'Delivery: ' + it.forward_delivery_days + ' Days';
                    fRow.appendChild(dB);
                }
                if (it.forward_status) {
                    const sB = document.createElement('span');
                    sB.style.cssText = 'font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;background:#EEF2FF;color:#4338CA;border:1px solid #C7D2FE;';
                    sB.textContent = String(it.forward_status).replace(/_/g, ' ').toUpperCase();
                    fRow.appendChild(sB);
                }
                textWrap.appendChild(fRow);
            }

            const itemNameLower = String(it.name || '').trim().toLowerCase();
            const matchedBreakdowns = comboBreakdownLines.filter((line) =>
                itemNameLower && line.toLowerCase().startsWith(itemNameLower + ' |')
            );
            if (matchedBreakdowns.length > 0) {
                const bdId = 'viewModalBd-' + (it.id || idx);
                const tWrap = document.createElement('div');
                tWrap.style.cssText = 'margin-top:4px;';
                const tBtn = document.createElement('button');
                tBtn.type = 'button';
                tBtn.style.cssText = 'font-size:10px;font-weight:800;padding:1px 7px;border-radius:2px;border:1px solid #93C5FD;background:#EFF6FF;color:#1D4ED8;cursor:pointer;display:inline-flex;align-items:center;gap:4px;';
                tBtn.innerHTML = '<span>Details (' + matchedBreakdowns.length + ')</span><span class="pur-modal-bd-arrow" style="font-size:9px;">&#9662;</span>';
                tBtn.onclick = () => {
                    const panel = document.getElementById(bdId);
                    const arr = tBtn.querySelector('.pur-modal-bd-arrow');
                    if (!panel) return;
                    const open = panel.classList.contains('is-open');
                    if (open) {
                        panel.style.maxHeight = panel.scrollHeight + 'px';
                        requestAnimationFrame(() => { panel.classList.remove('is-open'); panel.style.maxHeight = '0px'; });
                        if (arr) arr.classList.remove('is-open');
                    } else {
                        panel.classList.add('is-open');
                        panel.style.maxHeight = (panel.scrollHeight + 16) + 'px';
                        if (arr) arr.classList.add('is-open');
                    }
                };
                tWrap.appendChild(tBtn);

                const bdWrap = document.createElement('div');
                bdWrap.id = bdId;
                bdWrap.className = 'pur-modal-bd-collapse';
                matchedBreakdowns.forEach((bd) => {
                    const segs = bd.split('|').map((s) => s.trim()).filter(Boolean);
                    const detailSegs = segs.length > 1 ? segs.slice(1) : segs;
                    const comboSeg = detailSegs[0] || '';
                    const totalSeg = detailSegs.length > 1 ? detailSegs[detailSegs.length - 1] : '';
                    const sizeSeg = detailSegs.length > 2 ? detailSegs.slice(1, detailSegs.length - 1).join(' • ') : '';

                    const chip = document.createElement('div');
                    chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;font-size:10.5px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:3px 7px;max-width:100%;';
                    const cSp = document.createElement('span');
                    cSp.style.cssText = 'font-weight:700;color:#059669;';
                    cSp.textContent = comboSeg;
                    chip.appendChild(cSp);
                    if (sizeSeg) {
                        const s1 = document.createElement('span'); s1.style.color = '#64748B'; s1.textContent = '|';
                        const szSp = document.createElement('span'); szSp.style.cssText = 'font-weight:600;color:#334155;'; szSp.textContent = sizeSeg;
                        chip.appendChild(s1); chip.appendChild(szSp);
                    }
                    if (totalSeg) {
                        const s2 = document.createElement('span'); s2.style.color = '#64748B'; s2.textContent = '|';
                        const totSp = document.createElement('span'); totSp.style.cssText = 'font-weight:800;color:#1D4ED8;'; totSp.textContent = totalSeg;
                        chip.appendChild(s2); chip.appendChild(totSp);
                    }
                    bdWrap.appendChild(chip);
                });
                textWrap.appendChild(tWrap);
                textWrap.appendChild(bdWrap);
            }

            rowWrap.appendChild(thumb);
            rowWrap.appendChild(textWrap);
            tdName.appendChild(rowWrap);

            const tdQty = document.createElement('td');
            tdQty.style.cssText = 'text-align:right;font-weight:700;color:#0F172A;white-space:nowrap;';
            tdQty.textContent = String(it.qty ?? 0);

            const tdRate = document.createElement('td');
            tdRate.style.cssText = 'text-align:right;color:#334155;white-space:nowrap;';
            tdRate.textContent = formatInrAmount(it.unit_price);

            const tdTotal = document.createElement('td');
            tdTotal.style.cssText = 'text-align:right;font-weight:800;color:#0F172A;white-space:nowrap;';
            tdTotal.textContent = formatInrAmount(it.line_total);

            tr.appendChild(tdIdx);
            tr.appendChild(tdName);
            tr.appendChild(tdQty);
            tr.appendChild(tdRate);
            tr.appendChild(tdTotal);
            tbody.appendChild(tr);
        });
    }

    document.getElementById('viewModalSubtotal').textContent = formatInrAmount(data.subtotal);
    document.getElementById('viewModalDiscount').textContent = formatInrAmount(data.discount);
    document.getElementById('viewModalShipping').textContent = formatInrAmount(data.shipping_charge);
    document.getElementById('viewModalTotal').textContent = formatInrAmount(data.total_amount);

    const historyWrap = document.getElementById('viewModalHistoryWrap');
    const historyBody = document.getElementById('viewModalHistoryBody');
    const editReqs = Array.isArray(data.edit_requests) ? data.edit_requests : [];
    if (historyWrap && historyBody) {
        if (editReqs.length > 0) {
            historyBody.innerHTML = editReqs.map((er) =>
                '<tr>' +
                '<td style="font-weight:800;font-size:11px;">' + escPurHtml(er.status) + '</td>' +
                '<td>' + escPurHtml(er.reason) + '</td>' +
                '<td>' + escPurHtml(er.reviewer) + '</td>' +
                '<td style="font-size:11.5px;color:#64748B;">' + escPurHtml(er.date) + '</td>' +
                '</tr>'
            ).join('');
            historyWrap.style.display = 'block';
        } else {
            historyBody.innerHTML = '';
            historyWrap.style.display = 'none';
        }
    }

    const editLink = document.getElementById('viewModalEditLink');
    if (editLink) {
        editLink.href = data.edit_url || '#';
        editLink.style.display = data.edit_url ? 'inline-flex' : 'none';
    }
    const cloneBtn = document.getElementById('viewModalCloneBtn');
    if (cloneBtn) {
        cloneBtn.setAttribute('data-clone-url', data.clone_url || '');
        cloneBtn.setAttribute('data-po-number', data.purchase_number || 'PO');
        cloneBtn.disabled = !data.clone_url;
    }
    const pdfLink = document.getElementById('viewModalPdfLink');
    if (pdfLink) {
        if (data.pdf_url) {
            pdfLink.setAttribute('data-pdf-url', data.pdf_url);
            pdfLink.setAttribute('data-pdf-name', 'Purchase_' + (data.purchase_number || 'Order') + '.pdf');
            pdfLink.style.display = 'inline-flex';
        } else {
            pdfLink.style.display = 'none';
        }
    }
}

async function openViewPurchaseModal(btn) {
    const detailsUrl = btn.getAttribute('data-details-url') || '';
    const poNumber = btn.getAttribute('data-purchase-number') || 'Purchase Details';
    const backdrop = document.getElementById('viewPurchaseModalBackdrop');
    if (!backdrop || !detailsUrl) return;

    if (purViewAbortController) {
        try { purViewAbortController.abort(); } catch (_) {}
    }
    purViewAbortController = new AbortController();

    // Reset modal immediately to loading state
    document.getElementById('viewModalTitle').textContent = poNumber;
    const stEl = document.getElementById('viewModalStatus');
    stEl.textContent = 'LOADING';
    stEl.style.background = '#F1F5F9';
    stEl.style.color = '#475569';
    stEl.style.borderColor = '#CBD5E1';
    document.getElementById('viewModalOrderType').style.display = 'none';
    document.getElementById('viewModalMeta').textContent = 'Fetching order details...';
    document.getElementById('viewModalLoader').style.display = 'flex';
    document.getElementById('viewModalError').style.display = 'none';
    document.getElementById('viewModalContent').style.display = 'none';
    document.getElementById('viewModalPdfLink').style.display = 'none';
    document.getElementById('viewModalEditLink').style.display = 'none';
    document.getElementById('viewModalCloneBtn').disabled = true;
    const modalBody = document.getElementById('viewPurchaseModalBody');
    if (modalBody) modalBody.scrollTop = 0;

    // Open modal immediately & lock page scroll
    document.body.style.overflow = 'hidden';
    backdrop.classList.remove('is-closing');
    backdrop.style.display = 'flex';
    requestAnimationFrame(() => backdrop.classList.add('is-active'));

    try {
        const res = await fetch(detailsUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: purViewAbortController.signal,
        });
        if (!res.ok) throw new Error('Failed to load order details (HTTP ' + res.status + ')');
        const data = await res.json();
        populateViewPurchaseModal(data);
        document.getElementById('viewModalLoader').style.display = 'none';
        document.getElementById('viewModalContent').style.display = 'flex';
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        document.getElementById('viewModalLoader').style.display = 'none';
        const errBox = document.getElementById('viewModalError');
        errBox.textContent = (err && err.message) ? err.message : 'Unable to load purchase details. Please try again.';
        errBox.style.display = 'block';
    }
}

function closeViewPurchaseModal() {
    if (purViewAbortController) {
        try { purViewAbortController.abort(); } catch (_) {}
        purViewAbortController = null;
    }
    document.body.style.overflow = '';
    const backdrop = document.getElementById('viewPurchaseModalBackdrop');
    if (!backdrop) return;
    backdrop.classList.remove('is-active');
    backdrop.classList.add('is-closing');
    setTimeout(() => {
        backdrop.style.display = 'none';
        backdrop.classList.remove('is-closing');
    }, 220);
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const shipBackdrop = document.getElementById('shippingModalBackdrop');
        if (shipBackdrop && shipBackdrop.style.display === 'flex') closeShippingModal();
        const viewBackdrop = document.getElementById('viewPurchaseModalBackdrop');
        if (viewBackdrop && viewBackdrop.style.display === 'flex') closeViewPurchaseModal();
    }
});

function openCloneConfirmModal(btn) {
    const url = btn.getAttribute('data-clone-url') || '';
    const po = btn.getAttribute('data-po-number') || 'this PO';
    if (!url) return;
    document.getElementById('purClonePoName').textContent = po;
    document.getElementById('purCloneConfirmForm').action = url;
    const bd = document.getElementById('purCloneModalBackdrop');
    if (!bd) return;
    bd.classList.remove('is-closing');
    bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}

function closeCloneConfirmModal() {
    const bd = document.getElementById('purCloneModalBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    bd.classList.add('is-closing');
    setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 200);
}

const trackStepDefs = [
    { key: 'pending', label: 'Pending', icon: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>' },
    { key: 'approved', label: 'Approved', icon: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>' },
    { key: 'packing', label: 'Packing', icon: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>' },
    { key: 'dispatched', label: 'Dispatched', icon: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>' },
    { key: 'delivered', label: 'Delivered', icon: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>' },
];

function openTrackingModal(btn) {
    let data = {};
    try { data = JSON.parse(btn.getAttribute('data-track') || '{}'); } catch (_) {}
    const st = String(data.status || 'pending').toLowerCase();
    const normSt = st === 'dispatch' ? 'dispatched' : (st === 'completed' ? 'delivered' : st);
    const isException = ['hold', 'delayed', 'cancelled'].includes(normSt);

    document.getElementById('trackModalTitle').textContent = 'Tracking — ' + (data.purchase_number || 'PO');
    document.getElementById('trackModalSub').textContent = data.distributor_name || 'Distributor';

    const listEl = document.getElementById('purTrackSteps');
    if (!listEl) return;

    let stepsToShow;
    if (isException) {
        const isAmber = normSt === 'hold' || normSt === 'delayed';
        stepsToShow = [
            trackStepDefs[0],
            {
                key: normSt,
                label: normSt.charAt(0).toUpperCase() + normSt.slice(1),
                stateClass: isAmber ? 'is-amber' : 'is-danger',
                isExceptionNode: true,
                icon: isAmber
                    ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><line x1="10" y1="9" x2="10" y2="15"/><line x1="14" y1="9" x2="14" y2="15"/></svg>'
                    : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
            },
        ];
    } else {
        stepsToShow = trackStepDefs.slice();
    }

    const activeIdx = isException
        ? stepsToShow.length - 1
        : Math.max(0, stepsToShow.findIndex((s) => s.key === normSt));

    listEl.innerHTML = stepsToShow.map((s, idx) => {
        const cls = s.stateClass
            ? s.stateClass
            : (idx < activeIdx ? 'is-done' : (idx === activeIdx ? 'is-active' : 'is-pending'));
        const rawDate = (idx === 0 ? (data.date || '') : (idx === activeIdx ? (data.updated_at || data.date || '') : ''));
        let dateLine = '';
        let timeLine = '';
        if (rawDate && rawDate.includes(',')) {
            const parts = rawDate.split(',');
            dateLine = (parts[0] || '').trim();
            timeLine = (parts[1] || '').trim();
        } else {
            dateLine = rawDate;
        }
        const showLr = s.key === 'dispatched' && (data.courier_name || data.lr_number);
        const lrText = showLr ? [data.courier_name, data.lr_number ? ('LR: ' + data.lr_number) : ''].filter(Boolean).join(' • ') : '';
        const showRemark = s.isExceptionNode && data.status_remark;

        return '<div class="pur-track-v-step ' + cls + '">' +
            '<div class="pur-track-v-left">' +
                (dateLine ? '<div class="pur-track-v-d">' + escPurHtml(dateLine) + '</div>' : '') +
                (timeLine ? '<div class="pur-track-v-t">' + escPurHtml(timeLine) + '</div>' : '') +
            '</div>' +
            '<div class="pur-track-v-dot-col"><div class="pur-track-v-dot">' + s.icon.replace(/width="16" height="16"/g, 'width="13" height="13"') + '</div></div>' +
            '<div class="pur-track-v-body">' +
                '<div class="pur-track-v-title">' + escPurHtml(s.label) + '</div>' +
                (lrText ? '<div class="pur-track-v-meta">' + escPurHtml(lrText) + '</div>' : '') +
                (showRemark ? '<div class="pur-track-v-remark">Remark: ' + escPurHtml(data.status_remark) + '</div>' : '') +
            '</div>' +
        '</div>';
    }).join('');

    const pct = stepsToShow.length <= 1 ? 0 : (activeIdx / (stepsToShow.length - 1)) * 100;
    const fill = document.getElementById('purTrackFill');
    const car = document.getElementById('purTrackCar');
    if (fill) {
        fill.style.transition = 'none';
        fill.style.height = '0%';
        fill.style.background = isException
            ? (normSt === 'cancelled' ? '#DC2626' : '#D97706')
            : '#14B8A6';
    }
    if (car) {
        car.style.transition = 'none';
        car.style.top = '24px';
        car.style.color = '#FFFFFF';
        car.style.background = isException
            ? (normSt === 'cancelled' ? '#DC2626' : '#D97706')
            : '#0D9488';
    }

    const bd = document.getElementById('purTrackingModalBackdrop');
    if (!bd) return;
    bd.classList.remove('is-closing');
    bd.style.display = 'flex';
    requestAnimationFrame(() => {
        bd.classList.add('is-active');
        setTimeout(() => {
            if (fill) {
                fill.style.transition = 'height 1.35s cubic-bezier(0.22, 1, 0.36, 1)';
                fill.style.height = pct + '%';
            }
            if (car) {
                const wrapEl = car.parentElement;
                const getCenterY = (el) => {
                    let y = el.offsetHeight / 2;
                    let cur = el;
                    while (cur && cur !== wrapEl) {
                        y += cur.offsetTop;
                        cur = cur.offsetParent;
                    }
                    return y;
                };
                const dots = listEl.querySelectorAll('.pur-track-v-dot');
                const firstDot = dots[0];
                const lastDot = dots[dots.length - 1];
                const targetDot = dots[activeIdx];

                const startY = firstDot ? getCenterY(firstDot) : 24;
                const endY = lastDot ? getCenterY(lastDot) : startY;
                const targetTop = targetDot ? getCenterY(targetDot) : startY;

                const railEl = fill ? fill.parentElement : null;
                if (railEl) {
                    railEl.style.bottom = 'auto';
                    railEl.style.top = startY + 'px';
                    railEl.style.height = Math.max(0, endY - startY) + 'px';
                }
                car.style.transition = 'none';
                car.style.top = startY + 'px';
                void car.offsetWidth;
                car.style.transition = 'top 1.35s cubic-bezier(0.22, 1, 0.36, 1)';
                car.style.top = targetTop + 'px';
            }
        }, 90);
    });
}

function closeTrackingModal() {
    const bd = document.getElementById('purTrackingModalBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    bd.classList.add('is-closing');
    setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 200);
}

function downloadPurchasePdfWithProgress(btn) {
    if (!btn || btn.dataset.downloading === '1') return;
    const url = btn.getAttribute('data-pdf-url') || '';
    const fileName = btn.getAttribute('data-pdf-name') || 'Purchase_Order.pdf';
    if (!url) return;

    const originalHtml = btn.innerHTML;
    const isSmallBtn = btn.classList.contains('pur-pdf-btn');
    btn.dataset.downloading = '1';
    btn.disabled = true;
    btn.style.cursor = 'wait';

    let fakePct = 8;
    const renderPct = (pct) => {
        const safe = Math.max(1, Math.min(100, Math.round(pct)));
        btn.textContent = isSmallBtn ? (safe + '%') : ('Downloading ' + safe + '%');
    };
    renderPct(fakePct);

    const fakeTimer = setInterval(() => {
        if (fakePct < 88) {
            fakePct += (fakePct < 50 ? 11 : 5);
            renderPct(fakePct);
        }
    }, 180);

    const restore = () => {
        clearInterval(fakeTimer);
        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.disabled = false;
            btn.style.cursor = 'pointer';
            delete btn.dataset.downloading;
        }, 450);
    };

    const xhr = new XMLHttpRequest();
    xhr.open('GET', url, true);
    xhr.responseType = 'blob';
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.onprogress = function (e) {
        if (e.lengthComputable && e.total > 0) {
            clearInterval(fakeTimer);
            const pct = (e.loaded / e.total) * 100;
            renderPct(pct);
        }
    };

    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            clearInterval(fakeTimer);
            renderPct(100);
            const blob = xhr.response;
            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 2500);
            showPurToast(fileName + ' downloaded (100%).');
        } else {
            showPurToast('Failed to download PDF (HTTP ' + xhr.status + ').', true);
        }
        restore();
    };

    xhr.onerror = function () {
        showPurToast('Network error while downloading PDF.', true);
        restore();
    };

    xhr.send();
}

function showPurToast(message, isError = false) {
    const container = document.getElementById('purToastContainer');
    if (!container || !message) return;
    const toast = document.createElement('div');
    toast.style.cssText =
        'pointer-events:auto;min-width:260px;max-width:380px;padding:12px 16px;border-radius:2px;' +
        'background:' + (isError ? '#FEF2F2' : '#0F172A') + ';' +
        'color:' + (isError ? '#991B1B' : '#FFFFFF') + ';' +
        'border-left:4px solid ' + (isError ? '#DC2626' : '#16A34A') + ';' +
        'box-shadow:0 10px 25px rgba(15,23,42,0.22);font-size:13px;font-weight:600;';
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

const purStatusColors = {
    delivered: { bg: '#ECFDF5', fg: '#16A34A' },
    approved: { bg: '#ECFDF5', fg: '#16A34A' },
    packing: { bg: '#EEF2FF', fg: '#4F46E5' },
    dispatched: { bg: '#F0F9FF', fg: '#0284C7' },
    cancelled: { bg: '#FEF2F2', fg: '#DC2626' },
    delayed: { bg: '#FEF2F2', fg: '#DC2626' },
    hold: { bg: '#FFFBEB', fg: '#D97706' },
    pending: { bg: '#FEF3C7', fg: '#B45309' },
};

function applyPurStatusStyle(sel, status) {
    const c = purStatusColors[status] || purStatusColors.pending;
    sel.style.background = c.bg;
    sel.style.color = c.fg;
    sel.style.borderColor = c.fg;
    sel.setAttribute('data-current-status', status);
    sel.value = status;
    const id = sel.getAttribute('data-purchase-id');
    const chevron = id ? document.getElementById('purStatusChevron-' + id) : null;
    if (chevron) chevron.setAttribute('stroke', c.fg);
}

function updatePurchaseRowUi(id, data) {
    const sel = document.getElementById('purStatusSelect-' + id);
    if (sel && data.status) {
        applyPurStatusStyle(sel, data.status);
    }
    if (data.bill_number) {
        const billWrap = document.getElementById('purBillWrap-' + id);
        const billText = document.getElementById('purBillText-' + id);
        if (billText) billText.textContent = data.bill_number;
        if (billWrap) billWrap.style.display = 'block';
    }
    if (data.status_remark) {
        const remWrap = document.getElementById('purRemarkMeta-' + id);
        const remText = document.getElementById('purRemarkMetaText-' + id);
        if (remText) remText.textContent = data.status_remark;
        if (remWrap) {
            remWrap.style.cssText = 'font-size:11px;color:#DC2626;margin-top:3px;font-weight:600;';
        }
    }
    if (data.courier_name || data.lr_number) {
        const shipWrap = document.getElementById('purShippingMeta-' + id);
        const shipText = document.getElementById('purShippingMetaText-' + id);
        if (shipText) {
            shipText.textContent = ((data.courier_name || '') + (data.lr_number ? ' • LR: ' + data.lr_number : '')).trim();
        }
        if (shipWrap) {
            shipWrap.style.cssText = 'font-size:11px;color:#0284C7;margin-top:4px;font-weight:600;display:flex;align-items:center;gap:4px;';
        }
    }
}

let pendingStatusRevertSelect = null;

function openPurRemarkModal(selectEl, nextStatus) {
    pendingStatusRevertSelect = selectEl;
    const id = selectEl.getAttribute('data-purchase-id');
    const po = selectEl.getAttribute('data-purchase-number');
    const url = selectEl.getAttribute('data-action-url');

    document.getElementById('purRemarkForm').action = url;
    document.getElementById('purRemarkStatusInput').value = nextStatus;
    document.getElementById('purRemarkPurchaseId').value = id;
    document.getElementById('purRemarkModalTitle').textContent = 'Remark Required (' + nextStatus.toUpperCase() + ')';
    document.getElementById('purRemarkModalSub').textContent = po + ' — Enter reason before saving';
    document.getElementById('purRemarkTextarea').value = '';

    const bd = document.getElementById('purRemarkModalBackdrop');
    bd.classList.remove('is-closing');
    bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}

function closePurRemarkModal(keepStatus = false) {
    const bd = document.getElementById('purRemarkModalBackdrop');
    if (bd) {
        bd.classList.remove('is-active');
        bd.classList.add('is-closing');
        setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 200);
    }
    if (!keepStatus && pendingStatusRevertSelect) {
        const prev = pendingStatusRevertSelect.getAttribute('data-current-status') || 'pending';
        applyPurStatusStyle(pendingStatusRevertSelect, prev);
    }
    pendingStatusRevertSelect = null;
}

async function handlePurchaseStatusChange(selectEl) {
    const nextStatus = (selectEl.value || '').toLowerCase();
    const prevStatus = (selectEl.getAttribute('data-current-status') || 'pending').toLowerCase();
    const id = selectEl.getAttribute('data-purchase-id');
    const actionUrl = selectEl.getAttribute('data-action-url');

    if (nextStatus === prevStatus) return;

    // Dispatched -> Open Shipping / LR Number modal
    if (nextStatus === 'dispatched') {
        const payload = JSON.parse(selectEl.getAttribute('data-ship') || '{}');
        payload.status = 'dispatched';
        const tempBtn = document.createElement('button');
        tempBtn.setAttribute('data-ship', JSON.stringify(payload));
        openShippingModal(tempBtn);
        applyPurStatusStyle(selectEl, prevStatus);
        return;
    }

    // Cancelled / Hold / Delayed -> Open mandatory Remark modal
    if (['cancelled', 'hold', 'delayed'].includes(nextStatus)) {
        openPurRemarkModal(selectEl, nextStatus);
        return;
    }

    // Direct real-time status update (Pending / Approved / Packing / Delivered)
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const fd = new FormData();
    fd.append('_token', csrf);
    fd.append('_method', 'PATCH');
    fd.append('status', nextStatus);

    try {
        const res = await fetch(actionUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const data = await res.json();
        if (!res.ok) {
            applyPurStatusStyle(selectEl, prevStatus);
            showPurToast(data?.message || 'Could not update status.', true);
            return;
        }
        updatePurchaseRowUi(id, data);
        showPurToast(data.message || 'Status updated.');
    } catch (_) {
        applyPurStatusStyle(selectEl, prevStatus);
        showPurToast('Network error while updating status.', true);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const remForm = document.getElementById('purRemarkForm');
    if (remForm) {
        remForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('purRemarkSubmitBtn');
            const id = document.getElementById('purRemarkPurchaseId').value;
            if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

            try {
                const res = await fetch(remForm.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(remForm)
                });
                const data = await res.json();
                if (!res.ok) {
                    showPurToast(data?.message || 'Remark is required.', true);
                    return;
                }
                updatePurchaseRowUi(id, data);
                closePurRemarkModal(true);
                showPurToast(data.message || 'Status updated.');
            } catch (_) {
                showPurToast('Network error while saving.', true);
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = 'Save Status'; }
            }
        });
    }
});

// Infinite scroll (20 orders per batch, matching Product List & Distributor Sales List)
function togglePurchaseFilterPanel(forceState) {
    const panel = document.getElementById('purchaseFilterPanel');
    const btn = document.getElementById('purFilterToggleBtn');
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

function escPurHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', function () {
    // AJAX PO / Bill Search
    const poInput = document.getElementById('purPoSearchInput');
    const poMenu = document.getElementById('purPoMenu');
    let poTimer = null;

    if (poInput && poMenu) {
        poInput.addEventListener('input', () => {
            const q = poInput.value.trim();
            clearTimeout(poTimer);
            if (q.length < 1) {
                poMenu.style.display = 'none';
                poMenu.innerHTML = '';
                return;
            }
            poTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("purchases.index") }}?po_autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    poMenu.innerHTML = items.length === 0
                        ? '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No exact PO match — click Apply for related search.</div>'
                        : items.map((p) => {
                            const sub = [
                                p.bill_number ? 'Bill: ' + p.bill_number : '',
                                p.lr_number ? 'LR: ' + p.lr_number : '',
                                p.courier_name || '',
                                p.distributor,
                                p.status,
                            ].filter(Boolean).join(' • ');
                            return '<div class="pur-autocomplete-item" data-pick="' + escPurHtml(p.lr_number && p.lr_number.toLowerCase().includes(q.toLowerCase()) ? p.lr_number : p.purchase_number) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escPurHtml(p.purchase_number) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escPurHtml(sub) + '</div>' : '') +
                                '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                        }).join('');
                    poMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });
        poMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pur-autocomplete-item');
            if (!item) return;
            poInput.value = item.getAttribute('data-pick') || '';
            poMenu.style.display = 'none';
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#purPoSearchInput') && !e.target.closest('#purPoMenu')) {
                poMenu.style.display = 'none';
            }
        });
    }

    // Infinite-Scroll AJAX Distributor Search (10 per page)
    const dInput = document.getElementById('purDistSearchInput');
    const dId = document.getElementById('purDistIdInput');
    const dMenu = document.getElementById('purDistMenu');
    let dTimer = null, dPage = 1, dHasMore = false, dLoading = false, dQuery = '';

    const loadDistPage = async (reset = false) => {
        if (!dMenu || dLoading || (!reset && !dHasMore)) return;
        if (reset) { dPage = 1; dHasMore = true; dMenu.innerHTML = ''; }
        dLoading = true;
        const loader = document.createElement('div');
        loader.className = 'pur-ac-loader';
        loader.style.cssText = 'padding:8px 12px;font-size:11.5px;color:#64748B;text-align:center;';
        loader.textContent = 'Loading distributors...';
        dMenu.appendChild(loader);
        dMenu.style.display = 'block';
        try {
            const res = await fetch('{{ route("purchases.index") }}?distributor_autocomplete=1&q=' + encodeURIComponent(dQuery) + '&page=' + dPage, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            loader.remove();
            const items = Array.isArray(data.items) ? data.items : [];
            if (reset && items.length === 0) {
                dMenu.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching distributor found.</div>';
            } else {
                items.forEach((d) => {
                    const label = d.name + (d.distributor_code ? ' (' + d.distributor_code + ')' : '');
                    const sub = [d.distributor_code, d.city].filter(Boolean).join(' • ');
                    const row = document.createElement('div');
                    row.className = 'pur-autocomplete-item';
                    row.setAttribute('data-id', d.id);
                    row.setAttribute('data-label', label);
                    row.innerHTML = '<div><div style="font-weight:700;color:#0F172A;">' + escPurHtml(d.name) + '</div>' +
                        (sub ? '<div style="font-size:11px;color:#64748B;">' + escPurHtml(sub) + '</div>' : '') +
                        '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span>';
                    dMenu.appendChild(row);
                });
            }
            dHasMore = !!data.has_more;
            dPage = (data.current_page || dPage) + 1;
        } catch (_) {
            loader.remove();
        } finally {
            dLoading = false;
        }
    };

    if (dInput && dId && dMenu) {
        dInput.addEventListener('focus', () => { dQuery = dInput.value.trim(); loadDistPage(true); });
        dInput.addEventListener('input', () => {
            dQuery = dInput.value.trim();
            if (!dQuery) {
                dId.value = '0';
                const pIdEl = document.getElementById('purPartnerIdInput');
                const pInEl = document.getElementById('purPartnerSearchInput');
                if (pIdEl) pIdEl.value = '0';
                if (pInEl) pInEl.value = '';
            }
            clearTimeout(dTimer);
            dTimer = setTimeout(() => loadDistPage(true), 200);
        });
        dMenu.addEventListener('scroll', () => {
            if (!dLoading && dHasMore && dMenu.scrollTop + dMenu.clientHeight >= dMenu.scrollHeight - 28) {
                loadDistPage(false);
            }
        });
        dMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pur-autocomplete-item');
            if (!item) return;
            const prevId = dId.value;
            dId.value = item.getAttribute('data-id') || '0';
            dInput.value = item.getAttribute('data-label') || '';
            dMenu.style.display = 'none';
            if (prevId !== dId.value) {
                const pIdEl = document.getElementById('purPartnerIdInput');
                const pInEl = document.getElementById('purPartnerSearchInput');
                if (pIdEl) pIdEl.value = '0';
                if (pInEl) pInEl.value = '';
            }
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#purDistSearchInput') && !e.target.closest('#purDistMenu')) {
                dMenu.style.display = 'none';
            }
        });
    }

    // Infinite-Scroll AJAX Partner Search (20 per page, filtered by selected distributor if any)
    const pInput = document.getElementById('purPartnerSearchInput');
    const pId = document.getElementById('purPartnerIdInput');
    const pMenu = document.getElementById('purPartnerMenu');
    let pTimer = null, pPage = 1, pHasMore = false, pLoading = false, pQuery = '';

    const loadPartnerPage = async (reset = false) => {
        if (!pMenu || pLoading || (!reset && !pHasMore)) return;
        if (reset) { pPage = 1; pHasMore = true; pMenu.innerHTML = ''; }
        pLoading = true;
        const loader = document.createElement('div');
        loader.style.cssText = 'padding:8px 12px;font-size:11.5px;color:#64748B;text-align:center;';
        loader.textContent = 'Loading partners...';
        pMenu.appendChild(loader);
        pMenu.style.display = 'block';
        const distVal = dId ? (parseInt(dId.value || '0', 10) || 0) : 0;
        try {
            const res = await fetch('{{ route("purchases.index") }}?partner_autocomplete=1&distributor_id=' + distVal + '&q=' + encodeURIComponent(pQuery) + '&page=' + pPage, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            loader.remove();
            const items = Array.isArray(data.items) ? data.items : [];
            if (reset && items.length === 0) {
                pMenu.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching partner found.</div>';
            } else {
                items.forEach((pt) => {
                    const label = pt.shop_name + (pt.agent_code ? ' (' + pt.agent_code + ')' : '');
                    const sub = [pt.agent_code, pt.phone].filter(Boolean).join(' • ');
                    const row = document.createElement('div');
                    row.className = 'pur-autocomplete-item';
                    row.setAttribute('data-id', pt.id);
                    row.setAttribute('data-label', label);
                    row.innerHTML = '<div><div style="font-weight:700;color:#0F172A;">' + escPurHtml(pt.shop_name) + '</div>' +
                        (sub ? '<div style="font-size:11px;color:#64748B;">' + escPurHtml(sub) + '</div>' : '') +
                        '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span>';
                    pMenu.appendChild(row);
                });
            }
            pHasMore = !!data.has_more;
            pPage = (data.current_page || pPage) + 1;
        } catch (_) {
            loader.remove();
        } finally {
            pLoading = false;
        }
    };

    if (pInput && pId && pMenu) {
        pInput.addEventListener('focus', () => { pQuery = pInput.value.trim(); loadPartnerPage(true); });
        pInput.addEventListener('input', () => {
            pQuery = pInput.value.trim();
            if (!pQuery) pId.value = '0';
            clearTimeout(pTimer);
            pTimer = setTimeout(() => loadPartnerPage(true), 200);
        });
        pMenu.addEventListener('scroll', () => {
            if (!pLoading && pHasMore && pMenu.scrollTop + pMenu.clientHeight >= pMenu.scrollHeight - 28) {
                loadPartnerPage(false);
            }
        });
        pMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.pur-autocomplete-item');
            if (!item) return;
            pId.value = item.getAttribute('data-id') || '0';
            pInput.value = item.getAttribute('data-label') || '';
            pMenu.style.display = 'none';
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#purPartnerSearchInput') && !e.target.closest('#purPartnerMenu')) {
                pMenu.style.display = 'none';
            }
        });
    }
    let purCurrentPage = {{ (int) $purchases->currentPage() }};
    let purHasMore = {{ $purchases->hasMorePages() ? 'true' : 'false' }};
    let purIsLoading = false;
    const purTbody = document.getElementById('purchasesTableBody');
    const purLoadedCount = document.getElementById('purchasesLoadedCount');
    const purSpinner = document.getElementById('purchasesPreloadSpinner');
    const purAllLoaded = document.getElementById('purchasesAllLoadedMsg');
    const purSentinel = document.getElementById('purchasesScrollSentinel');

    const appendPurSkeletons = () => {
        const frag = document.createDocumentFragment();
        for (let i = 0; i < 3; i++) {
            const tr = document.createElement('tr');
            tr.className = 'pur-skeleton-row';
            tr.innerHTML =
                '<td><div class="pur-skel-bar" style="width:72%;"></div></td>' +
                '<td><div class="pur-skel-bar" style="width:78%;"></div></td>' +
                '<td><div class="pur-skel-bar" style="width:65%;"></div></td>' +
                '<td><div class="pur-skel-bar" style="width:58%;"></div></td>' +
                '<td><div class="pur-skel-bar" style="width:70%;height:26px;"></div></td>' +
                '<td><div class="pur-skel-bar" style="width:60%;"></div></td>' +
                '<td><div class="pur-skel-bar" style="width:82%;margin-left:auto;"></div></td>';
            frag.appendChild(tr);
        }
        purTbody.appendChild(frag);
    };

    const removePurSkeletons = () => {
        purTbody.querySelectorAll('tr.pur-skeleton-row').forEach((r) => r.remove());
    };

    const loadNextPurchasesBatch = async () => {
        if (!purHasMore || purIsLoading || !purTbody) return;
        purIsLoading = true;
        if (purSpinner) purSpinner.style.display = 'inline-flex';
        appendPurSkeletons();

        const url = new URL(window.location.href);
        url.searchParams.set('page', String(purCurrentPage + 1));

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            if (!response.ok) throw new Error('Network error');
            const data = await response.json();
            removePurSkeletons();
            if (data.html) {
                const temp = document.createElement('tbody');
                temp.innerHTML = data.html;
                Array.from(temp.querySelectorAll('tr')).forEach((row) => {
                    row.classList.add('just-loaded');
                    purTbody.appendChild(row);
                });
                purCurrentPage = data.current_page;
                purHasMore = !!data.has_more;
                if (purLoadedCount) {
                    purLoadedCount.textContent = purTbody.querySelectorAll('tr.purchase-table-row').length;
                }
                if (!purHasMore && purAllLoaded) {
                    purAllLoaded.style.display = 'flex';
                }
            }
        } catch (err) {
            removePurSkeletons();
            console.error('Failed to preload purchases:', err);
        } finally {
            purIsLoading = false;
            if (purSpinner) purSpinner.style.display = 'none';
        }
    };

    if ('IntersectionObserver' in window && purSentinel) {
        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && purHasMore && !purIsLoading) {
                loadNextPurchasesBatch();
            }
        }, { root: null, rootMargin: '250px', threshold: 0.1 });
        observer.observe(purSentinel);
    }

    window.addEventListener('scroll', () => {
        if (!purHasMore || purIsLoading) return;
        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 260) {
            loadNextPurchasesBatch();
        }
    }, { passive: true });
});
</script>
@endpush
