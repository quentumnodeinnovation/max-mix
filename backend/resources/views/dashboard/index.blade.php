@extends('layouts.app')

@section('title', 'Analytics Dashboard')
@section('breadcrumb', 'Overview / Analytics')
@section('page_title', 'Analytics Dashboard')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
    .dash-sharp .stat-card,
    .dash-sharp .card,
    .dash-sharp .enterprise-table-card,
    .dash-sharp .table-wrap-bordered,
    .dash-sharp .table-action-btn,
    .dash-sharp .btn,
    .dash-sharp .stat-icon,
    .dash-sharp #distributorCoverageMap {
        border-radius: 2px !important;
    }
    .dist-map-tooltip {
        background: #0F172A;
        color: #FFFFFF;
        border: 1px solid #16A34A;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 12px;
        font-weight: 700;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.22);
    }
    .dist-map-tooltip::before {
        border-top-color: #0F172A !important;
    }
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar dash-sharp" aria-label="Dashboard Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">REDYON Analytics &amp; Operations</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <form method="GET" action="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;gap:6px;margin:0;flex-wrap:wrap;">
                    <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" title="From Date"
                           style="height:32px;padding:0 8px;border:1px solid #CBD5E1;border-radius:2px;font-size:12px;color:#0F172A;background:#FFFFFF;">
                    <span style="font-size:11.5px;font-weight:700;color:#64748B;">to</span>
                    <input type="date" name="to_date" value="{{ $toDate ?? '' }}" title="To Date"
                           style="height:32px;padding:0 8px;border:1px solid #CBD5E1;border-radius:2px;font-size:12px;color:#0F172A;background:#FFFFFF;">
                    <button type="submit" style="height:32px;padding:0 12px;border:0;border-radius:2px;background:#0F172A;color:#FFFFFF;font-size:12px;font-weight:700;cursor:pointer;">Apply</button>
                    @if (($fromDate ?? '') !== '' || ($toDate ?? '') !== '')
                        <a href="{{ route('dashboard') }}" style="height:32px;padding:0 10px;border:1px solid #CBD5E1;border-radius:2px;background:#FFFFFF;color:#334155;font-size:12px;font-weight:700;display:inline-flex;align-items:center;text-decoration:none;">Reset</a>
                    @endif
                </form>
                <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">Order List</a>
                <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">Product List</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('inventory.create') }}" class="btn btn-primary btn-sm">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        <span>Add Product</span>
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
<div class="dash-sharp" style="display:flex;flex-direction:column;gap:20px;">

    <!-- Primary KPI Cards -->
    <div class="grid-4">
        <div class="stat-card" style="border-top:3px solid #2563EB;">
            <div style="min-width:0;">
                <div class="stat-label">Total Order Revenue</div>
                <div class="stat-value" style="color:#1D4ED8;">₹{{ number_format($stats['total_revenue'], 0) }}</div>
                <div class="stat-meta" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                    <span style="background:#EFF6FF;color:#1D4ED8;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">Today: ₹{{ number_format($stats['today_revenue'], 0) }}</span>
                    <span style="background:#F1F5F9;color:#475569;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:600;">Month: ₹{{ number_format($stats['month_revenue'], 0) }}</span>
                </div>
            </div>
            <div class="stat-icon blue" style="width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                    <polyline points="17 6 23 6 23 12"/>
                </svg>
            </div>
        </div>

        <div class="stat-card" style="border-top:3px solid #7B1FA2;">
            <div style="min-width:0;">
                <div class="stat-label">Partner Orders</div>
                <div class="stat-value" style="color:#0F172A;">{{ $stats['total_orders'] }}</div>
                <div class="stat-meta" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                    <span style="background:#F3E8FF;color:#7B1FA2;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">{{ $stats['confirmed_orders'] }} Active</span>
                    <span style="background:#ECFDF5;color:#16A34A;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">{{ $stats['delivered_orders'] }} Delivered</span>
                </div>
            </div>
            <div class="stat-icon purple" style="width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
            </div>
        </div>

        <div class="stat-card" style="border-top:3px solid #16A34A;">
            <div style="min-width:0;">
                <div class="stat-label">Partners &amp; Distributors</div>
                <div class="stat-value" style="color:#16A34A;">{{ $stats['total_partners'] }}</div>
                <div class="stat-meta" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                    <span style="background:#ECFDF5;color:#15803D;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">{{ $stats['active_distributors'] }}/{{ $stats['total_distributors'] }} Active Distributors</span>
                </div>
            </div>
            <div class="stat-icon green" style="width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
            </div>
        </div>

        <div class="stat-card" style="border-top:3px solid #EA580C;">
            <div style="min-width:0;">
                <div class="stat-label">Catalog &amp; Live Stock</div>
                <div class="stat-value" style="color:#0F172A;">{{ $stats['active_products'] }} <span style="font-size:13px;font-weight:700;color:#64748B;">SKUs</span></div>
                <div class="stat-meta" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                    <span style="background:#FFF7ED;color:#C2410C;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">{{ number_format($stats['total_stock_pcs']) }} pcs with distributors</span>
                </div>
            </div>
            <div class="stat-icon orange" style="width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row -->
    <div style="display:grid;grid-template-columns:minmax(0, 2fr) minmax(280px, 1fr);gap:18px;">
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <div>
                    <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">14-Day Order Revenue &amp; Volume</h2>
                    <div style="font-size:12px;color:#64748B;">Daily order value (₹) vs order count</div>
                </div>
            </div>
            <div style="height:260px;position:relative;">
                <canvas id="revenueTrendChart"></canvas>
            </div>
        </div>

        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <div style="margin-bottom:12px;">
                <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Order Status Split</h2>
                <div style="font-size:12px;color:#64748B;">Distribution across all {{ $stats['total_orders'] }} orders</div>
            </div>
            <div style="height:220px;position:relative;">
                <canvas id="statusDoughnutChart"></canvas>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:8px;font-size:11.5px;color:#475569;">
                <span>Confirmed: <strong>{{ $statusBreakdown['Confirmed'] }}</strong></span>
                <span>&bull; Delivered: <strong>{{ $statusBreakdown['Delivered'] }}</strong></span>
                <span>&bull; Delayed: <strong>{{ $statusBreakdown['Delayed'] }}</strong></span>
            </div>
        </div>
    </div>

    <!-- Pending Requests (Latest 5 Edit + Latest 5 Cancel) -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(360px, 1fr));gap:18px;margin-bottom:18px;">
        <!-- Pending Edit Requests -->
        <div class="enterprise-table-card" style="border-radius:2px;border:1px solid #CBD5E1;">
            <div style="padding:12px 16px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#F8FAFC;">
                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                    <h2 style="font-size:14.5px;font-weight:800;color:#0F172A;margin:0;white-space:nowrap;">Pending Edit Requests</h2>
                    <span style="display:inline-block;padding:2px 7px;border-radius:2px;font-size:11px;font-weight:800;background:{{ $stats['pending_edit_requests'] > 0 ? '#FEF3C7' : '#F1F5F9' }};color:{{ $stats['pending_edit_requests'] > 0 ? '#B45309' : '#64748B' }};border:1px solid {{ $stats['pending_edit_requests'] > 0 ? '#FCD34D' : '#CBD5E1' }};">
                        {{ $stats['pending_edit_requests'] }}
                    </span>
                </div>
                <a href="{{ route('orders.edit-requests') }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;white-space:nowrap;">View All &rarr;</a>
            </div>
            <div class="table-wrap-bordered">
                <table class="enterprise-table" style="font-size:12.5px;">
                    <thead>
                        <tr>
                            <th>Order / Partner</th>
                            <th>Distributor &amp; Reason</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingEditReqs as $req)
                            <tr>
                                <td style="vertical-align:middle;">
                                    <div style="font-weight:700;color:#0F172A;">{{ $req->order?->order_number ?? 'N/A' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $req->order?->agent?->shop_name ?? '—' }}</div>
                                    <div style="font-size:10.5px;color:#94A3B8;">{{ $req->created_at?->format('d M, h:i A') }}</div>
                                </td>
                                <td style="max-width:200px;vertical-align:middle;">
                                    <div style="font-weight:600;color:#0F172A;font-size:12px;">{{ $req->distributor?->name ?? '—' }}</div>
                                    <div style="font-size:11px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $req->reason }}">{{ $req->reason ?: '—' }}</div>
                                </td>
                                <td style="text-align:right;white-space:nowrap;vertical-align:middle;">
                                    <div style="display:inline-flex;align-items:center;gap:5px;justify-content:flex-end;">
                                        <button type="button"
                                                title="Approve Edit Request"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('orders.edit-requests.review', $req) }}"
                                                data-decision="approve"
                                                data-kind="Edit Request"
                                                data-title="{{ $req->order?->order_number ?? ('REQ #' . $req->id) }}"
                                                data-sub="{{ ($req->distributor?->name ?? 'Distributor') . ' — 24h edit window milega' }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #86EFAC;background:#ECFDF5;color:#15803D;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                            Approve
                                        </button>
                                        <button type="button"
                                                title="Reject Edit Request"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('orders.edit-requests.review', $req) }}"
                                                data-decision="reject"
                                                data-kind="Edit Request"
                                                data-title="{{ $req->order?->order_number ?? ('REQ #' . $req->id) }}"
                                                data-sub="{{ $req->distributor?->name ?? 'Distributor' }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #FCA5A5;background:#FEF2F2;color:#B91C1C;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                            Reject
                                        </button>
                                        @if ($req->order)
                                            <a href="{{ route('orders.show', $req->order) }}" class="table-action-btn action-map" title="View Order" style="border-radius:2px;width:26px;height:26px;">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="padding:20px;text-align:center;color:#94A3B8;font-size:12.5px;">No pending edit requests.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pending Cancel Requests -->
        <div class="enterprise-table-card" style="border-radius:2px;border:1px solid #CBD5E1;">
            <div style="padding:12px 16px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#F8FAFC;">
                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                    <h2 style="font-size:14.5px;font-weight:800;color:#0F172A;margin:0;white-space:nowrap;">Pending Cancel Requests</h2>
                    <span style="display:inline-block;padding:2px 7px;border-radius:2px;font-size:11px;font-weight:800;background:{{ $stats['pending_cancel_requests'] > 0 ? '#FEE2E2' : '#F1F5F9' }};color:{{ $stats['pending_cancel_requests'] > 0 ? '#B91C1C' : '#64748B' }};border:1px solid {{ $stats['pending_cancel_requests'] > 0 ? '#FCA5A5' : '#CBD5E1' }};">
                        {{ $stats['pending_cancel_requests'] }}
                    </span>
                </div>
                <a href="{{ route('orders.index', ['status' => 'cancel_request']) }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;white-space:nowrap;">View All &rarr;</a>
            </div>
            <div class="table-wrap-bordered">
                <table class="enterprise-table" style="font-size:12.5px;">
                    <thead>
                        <tr>
                            <th>Order / Partner</th>
                            <th>Distributor &amp; Remark</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingCancelReqs as $corder)
                            <tr>
                                <td style="vertical-align:middle;">
                                    <div style="font-weight:700;color:#0F172A;">{{ $corder->order_number }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $corder->agent?->shop_name ?? '—' }}</div>
                                    <div style="font-size:10.5px;color:#94A3B8;">₹{{ number_format($corder->total_amount, 0) }} &bull; {{ $corder->updated_at?->format('d M, h:i A') }}</div>
                                </td>
                                <td style="max-width:200px;vertical-align:middle;">
                                    <div style="font-weight:600;color:#0F172A;font-size:12px;">{{ $corder->distributor?->name ?? '—' }}</div>
                                    <div style="font-size:11px;color:#DC2626;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $corder->status_remark }}">{{ $corder->status_remark ?: 'No remark' }}</div>
                                </td>
                                <td style="text-align:right;white-space:nowrap;vertical-align:middle;">
                                    <div style="display:inline-flex;align-items:center;gap:5px;justify-content:flex-end;">
                                        <button type="button"
                                                title="Approve Cancel Request"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('orders.cancel-requests.review', $corder) }}"
                                                data-decision="approve"
                                                data-kind="Cancel Request"
                                                data-title="{{ $corder->order_number }}"
                                                data-sub="{{ ($corder->distributor?->name ?? 'Distributor') . ' — Order cancel hoga & stock restore hoga' }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #86EFAC;background:#ECFDF5;color:#15803D;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                            Approve
                                        </button>
                                        <button type="button"
                                                title="Reject Cancel Request"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('orders.cancel-requests.review', $corder) }}"
                                                data-decision="reject"
                                                data-kind="Cancel Request"
                                                data-title="{{ $corder->order_number }}"
                                                data-sub="{{ $corder->distributor?->name ?? 'Distributor' }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #FCA5A5;background:#FEF2F2;color:#B91C1C;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                            Reject
                                        </button>
                                        <a href="{{ route('orders.show', $corder) }}" class="table-action-btn action-map" title="View Order" style="border-radius:2px;width:26px;height:26px;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="padding:20px;text-align:center;color:#94A3B8;font-size:12.5px;">No pending cancel requests.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Exchange Pending Requests (Latest 5 Pending Stock + Latest 5 Deal Pending) -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(360px, 1fr));gap:18px;margin-bottom:18px;">
        <!-- Exchange Pending Stock -->
        <div class="enterprise-table-card" style="border-radius:2px;border:1px solid #CBD5E1;">
            <div style="padding:12px 16px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#F8FAFC;">
                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                    <h2 style="font-size:14.5px;font-weight:800;color:#0F172A;margin:0;white-space:nowrap;">Exchange Pending Stock</h2>
                    <span style="display:inline-block;padding:2px 7px;border-radius:2px;font-size:11px;font-weight:800;background:{{ ($stats['pending_ex_stock'] ?? 0) > 0 ? '#FEF3C7' : '#F1F5F9' }};color:{{ ($stats['pending_ex_stock'] ?? 0) > 0 ? '#B45309' : '#64748B' }};border:1px solid {{ ($stats['pending_ex_stock'] ?? 0) > 0 ? '#FCD34D' : '#CBD5E1' }};">
                        {{ $stats['pending_ex_stock'] ?? 0 }}
                    </span>
                </div>
                <a href="{{ route('exchanges.index', ['tab' => 'pending']) }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;white-space:nowrap;">View All &rarr;</a>
            </div>
            <div class="table-wrap-bordered">
                <table class="enterprise-table" style="font-size:12.5px;">
                    <thead>
                        <tr>
                            <th>Code / Owner</th>
                            <th>Item &amp; Qty</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingExStocks ?? [] as $es)
                            <tr>
                                <td style="vertical-align:middle;">
                                    <div style="font-weight:700;color:#0F172A;">{{ $es->exchange_code }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $es->owner?->name ?? '—' }}</div>
                                    <div style="font-size:10.5px;color:#94A3B8;">{{ $es->created_at?->format('d M, h:i A') }}</div>
                                </td>
                                <td style="vertical-align:middle;">
                                    <div style="font-weight:600;color:#0F172A;font-size:12px;">{{ $es->clothingItem?->name ?? 'Stock Item' }}</div>
                                    <div style="font-size:11px;color:#1D4ED8;font-weight:700;">{{ (int) $es->quantity }} pcs</div>
                                </td>
                                <td style="text-align:right;white-space:nowrap;vertical-align:middle;">
                                    <div style="display:inline-flex;align-items:center;gap:5px;justify-content:flex-end;">
                                        <form method="POST" action="{{ route('exchanges.review', $es) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit"
                                                    title="Approve Stock Listing"
                                                    style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #86EFAC;background:#ECFDF5;color:#15803D;font-size:11px;font-weight:700;cursor:pointer;">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                                Approve
                                            </button>
                                        </form>
                                        <button type="button"
                                                title="Reject Stock Listing"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('exchanges.review', $es) }}"
                                                data-decision="reject"
                                                data-field-action="status"
                                                data-field-action-val="rejected"
                                                data-field-notes="admin_remark"
                                                data-notes-required="1"
                                                data-kind="Exchange Stock"
                                                data-title="{{ $es->exchange_code }}"
                                                data-sub="{{ ($es->owner?->name ?? 'Distributor') . ' — Remark compulsory hai' }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #FCA5A5;background:#FEF2F2;color:#B91C1C;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                            Reject
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="padding:20px;text-align:center;color:#94A3B8;font-size:12.5px;">No pending exchange stock listings.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Exchange Deal Pending -->
        <div class="enterprise-table-card" style="border-radius:2px;border:1px solid #CBD5E1;">
            <div style="padding:12px 16px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#F8FAFC;">
                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                    <h2 style="font-size:14.5px;font-weight:800;color:#0F172A;margin:0;white-space:nowrap;">Exchange Deal Pending</h2>
                    <span style="display:inline-block;padding:2px 7px;border-radius:2px;font-size:11px;font-weight:800;background:{{ ($stats['pending_ex_deals'] ?? 0) > 0 ? '#E0F2FE' : '#F1F5F9' }};color:{{ ($stats['pending_ex_deals'] ?? 0) > 0 ? '#0369A1' : '#64748B' }};border:1px solid {{ ($stats['pending_ex_deals'] ?? 0) > 0 ? '#7DD3FC' : '#CBD5E1' }};">
                        {{ $stats['pending_ex_deals'] ?? 0 }}
                    </span>
                </div>
                <a href="{{ route('exchanges.offers', ['type' => 'deal_pending']) }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;white-space:nowrap;">View All &rarr;</a>
            </div>
            <div class="table-wrap-bordered">
                <table class="enterprise-table" style="font-size:12.5px;">
                    <thead>
                        <tr>
                            <th>Code / Parties</th>
                            <th>Product &amp; Price</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingExDeals ?? [] as $ed)
                            @php
                                $edRate = (float) ($ed->final_price ?: $ed->offer_price);
                                $edTotal = $edRate * (int) $ed->quantity;
                            @endphp
                            <tr>
                                <td style="vertical-align:middle;">
                                    <div style="font-weight:700;color:#0F172A;">{{ $ed->exchange?->exchange_code ?? ('Offer #' . $ed->id) }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $ed->owner?->name ?? 'D1' }} &rarr; <strong style="color:#1D4ED8;">{{ $ed->buyer?->name ?? 'D2' }}</strong></div>
                                    <div style="font-size:10.5px;color:#94A3B8;">{{ $ed->updated_at?->format('d M, h:i A') }}</div>
                                </td>
                                <td style="vertical-align:middle;">
                                    <div style="font-weight:600;color:#0F172A;font-size:12px;">{{ $ed->clothingItem?->name ?? 'Product' }} ({{ (int) $ed->quantity }} pcs)</div>
                                    <div style="font-size:11px;color:#15803D;font-weight:700;">₹{{ number_format($edRate, 0) }}/pc &bull; ₹{{ number_format($edTotal, 0) }}</div>
                                </td>
                                <td style="text-align:right;white-space:nowrap;vertical-align:middle;">
                                    <div style="display:inline-flex;align-items:center;gap:5px;justify-content:flex-end;">
                                        <button type="button"
                                                title="Approve Deal"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('exchanges.offers.review', $ed) }}"
                                                data-decision="approve"
                                                data-field-action="action"
                                                data-field-action-val="approve"
                                                data-field-notes="admin_remark"
                                                data-kind="Exchange Deal"
                                                data-title="{{ $ed->exchange?->exchange_code ?? ('Offer #' . $ed->id) }}"
                                                data-sub="{{ ($ed->owner?->name ?? 'D1') . ' → ' . ($ed->buyer?->name ?? 'D2') . ' — Seller stock minus hoga' }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #86EFAC;background:#ECFDF5;color:#15803D;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                            Approve
                                        </button>
                                        <button type="button"
                                                title="Reject Deal"
                                                onclick="openDashReviewModal(this)"
                                                data-action-url="{{ route('exchanges.offers.review', $ed) }}"
                                                data-decision="reject"
                                                data-field-action="action"
                                                data-field-action-val="reject"
                                                data-field-notes="admin_remark"
                                                data-kind="Exchange Deal"
                                                data-title="{{ $ed->exchange?->exchange_code ?? ('Offer #' . $ed->id) }}"
                                                data-sub="{{ ($ed->owner?->name ?? 'D1') . ' → ' . ($ed->buyer?->name ?? 'D2') }}"
                                                style="display:inline-flex;align-items:center;gap:3px;height:26px;padding:0 8px;border-radius:2px;border:1px solid #FCA5A5;background:#FEF2F2;color:#B91C1C;font-size:11px;font-weight:700;cursor:pointer;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                            Reject
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="padding:20px;text-align:center;color:#94A3B8;font-size:12.5px;">No exchange deals pending approval.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Products & Top Distributors -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));gap:18px;">
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Top Selling Products</h2>
                <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">All Products</a>
            </div>
            @forelse ($topProducts as $tp)
                @php
                    $stockSum = $tp->clothingItem ? (int) $tp->clothingItem->distributorStocks->sum('quantity') : 0;
                @endphp
                <div style="display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid #F1F5F9;">
                    @if ($tp->clothingItem?->image_url)
                        <img src="{{ $tp->clothingItem->image_url }}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:8px;border:1px solid #E2E8F0;">
                    @else
                        <div style="width:40px;height:40px;border-radius:8px;background:#F1F5F9;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#64748B;">SKU</div>
                    @endif
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:13px;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $tp->clothingItem?->name ?? 'Product' }}</div>
                        <div style="font-size:11px;color:#64748B;display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:2px;">
                            <span>{{ $tp->clothingItem?->sku ?? '' }}</span>
                            <span style="background:{{ $stockSum > 0 ? '#ECFDF5' : '#FEF2F2' }};color:{{ $stockSum > 0 ? '#16A34A' : '#DC2626' }};padding:1px 6px;border-radius:999px;font-weight:700;font-size:10.5px;">
                                {{ $stockSum }} pcs stock
                            </span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:800;font-size:13px;color:#1D4ED8;">{{ (int) $tp->total_qty }} sold</div>
                        <div style="font-size:11px;color:#64748B;">₹{{ number_format($tp->total_sales, 0) }}</div>
                    </div>
                    @if ($tp->clothingItem)
                        <div class="table-actions-group" style="flex-shrink:0;">
                            <a href="{{ route('inventory.products.show', $tp->clothingItem) }}" class="table-action-btn action-map" title="View Product">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </a>
                            <a href="{{ route('inventory.products.edit', $tp->clothingItem) }}" class="table-action-btn action-edit" title="Edit Product">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <div style="padding:20px;text-align:center;color:#94A3B8;font-size:13px;">No product sales data yet.</div>
            @endforelse
        </div>

        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Top Distributors (By Revenue)</h2>
                <a href="{{ route('users.index', ['role' => 'distributor']) }}" class="btn btn-outline btn-sm">All Distributors</a>
            </div>
            @forelse ($topDistributors as $td)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #F1F5F9;">
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:13px;color:#0F172A;">{{ $td->distributor?->name ?? 'Distributor' }}</div>
                        <div style="font-size:11px;color:#64748B;">{{ $td->distributor?->distributor_code ?? '' }} {{ $td->distributor?->territory_name ? '• ' . $td->distributor->territory_name : '' }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:800;font-size:13px;color:#16A34A;">₹{{ number_format($td->total_sales, 0) }}</div>
                        <div style="font-size:11px;color:#64748B;">{{ (int) $td->orders_count }} orders &bull; {{ (int) $td->total_pcs }} pcs</div>
                    </div>
                    @if ($td->distributor)
                        <a href="{{ route('users.edit', $td->distributor) }}" class="table-action-btn action-map" title="View Distributor" style="flex-shrink:0;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </a>
                    @endif
                </div>
            @empty
                <div style="padding:20px;text-align:center;color:#94A3B8;font-size:13px;">No distributor order data yet.</div>
            @endforelse
        </div>
    </div>

    <!-- Bottom 2-Column: Recent Partner Orders & Recent Order Edit Requests -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(360px, 1fr));gap:18px;">
        <!-- Recent Partner Orders -->
        <div class="enterprise-table-card">
            <div style="padding:14px 18px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;background:#fff;">
                <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Recent Partner Orders</h2>
                <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">All Orders &rarr;</a>
            </div>
            <div class="table-wrap-bordered">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>PO Number</th>
                            <th>Partner</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            @php
                                $st = strtolower($order->status);
                                $stBg = $st === 'delivered' ? '#ECFDF5' : ($st === 'delayed' || $st === 'cancelled' ? '#FEF2F2' : '#EFF6FF');
                                $stColor = $st === 'delivered' ? '#16A34A' : ($st === 'delayed' || $st === 'cancelled' ? '#DC2626' : '#1D4ED8');
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:700;color:#0F172A;">{{ $order->order_number }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $order->created_at?->format('d M Y') }}</div>
                                </td>
                                <td>
                                    <div style="font-weight:600;">{{ $order->agent?->shop_name ?? '—' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $order->distributor?->name ?? '—' }}</div>
                                </td>
                                <td style="font-weight:700;">₹{{ number_format($order->total_amount, 0) }}</td>
                                <td>
                                    <span style="display:inline-block;padding:3px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:{{ $stBg }};color:{{ $stColor }};">
                                        {{ strtoupper($order->status) }}
                                    </span>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div class="table-actions-group" style="justify-content:flex-end;">
                                        <a href="{{ route('orders.show', $order) }}" class="table-action-btn action-map" title="View Order">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>
                                        <a href="{{ route('orders.edit', $order) }}" class="table-action-btn action-edit" title="Edit Order">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding:24px;text-align:center;color:#64748B;">No orders placed yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Order Edit Requests -->
        <div class="enterprise-table-card">
            <div style="padding:14px 18px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;background:#fff;">
                <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Recent Order Edit Requests</h2>
                <a href="{{ route('orders.edit-requests') }}" class="btn btn-outline btn-sm">All Requests &rarr;</a>
            </div>
            <div class="table-wrap-bordered">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>PO / Shop</th>
                            <th>Distributor &amp; Reason</th>
                            <th>Status</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentEditRequests as $req)
                            @php
                                $rBg = $req->status === 'approved' ? '#ECFDF5' : ($req->status === 'rejected' ? '#FEF2F2' : '#FFFBEB');
                                $rCol = $req->status === 'approved' ? '#16A34A' : ($req->status === 'rejected' ? '#DC2626' : '#D97706');
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:700;color:#0F172A;">{{ $req->order?->order_number ?? 'N/A' }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $req->order?->agent?->shop_name ?? '—' }}</div>
                                </td>
                                <td style="max-width:210px;">
                                    <div style="font-weight:600;font-size:12px;">{{ $req->distributor?->name ?? '—' }}</div>
                                    <div style="font-size:11px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $req->reason }}">{{ $req->reason }}</div>
                                </td>
                                <td>
                                    <span style="display:inline-block;padding:3px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:{{ $rBg }};color:{{ $rCol }};">
                                        {{ strtoupper($req->status) }}
                                    </span>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @if ($req->order)
                                        <div class="table-actions-group" style="justify-content:flex-end;">
                                            <a href="{{ route('orders.show', $req->order) }}" class="table-action-btn action-map" title="View Order">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </a>
                                            <a href="{{ route('orders.edit', $req->order) }}" class="table-action-btn action-edit" title="Edit Order">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding:24px;text-align:center;color:#64748B;">No edit requests yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bottom Full-Width: Distributor Locations & Drawn Coverage Map -->
    <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:2px;padding:18px;">
        <div style="margin-bottom:12px;">
            <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Distributor Coverage &amp; Location Map</h2>
        </div>
        <div id="distributorCoverageMap" style="height:460px;width:100%;border-radius:2px;border:1px solid #E2E8F0;background:#F8FAFC;z-index:1;"></div>
    </div>
</div>

<!-- Dashboard Approve / Reject Request Modal -->
<div id="dashReviewModalBackdrop" class="action-modal-backdrop" style="display:none;z-index:10060;" onclick="if(event.target===this) closeDashReviewModal();">
    <div class="action-modal-card" style="max-width:440px;width:calc(100% - 24px);border-radius:2px;overflow:hidden;" role="dialog" aria-modal="true">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <h3 id="dashReviewTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Review Request</h3>
                <div id="dashReviewSub" style="font-size:11.5px;color:#64748B;margin-top:2px;"></div>
            </div>
            <button type="button" onclick="closeDashReviewModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
        <form id="dashReviewForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action" id="dashReviewAction" value="approve">
            <div style="padding:16px 18px;">
                <label for="dashReviewNotes" style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:6px;">Admin Remark (Optional)</label>
                <textarea id="dashReviewNotes" name="admin_notes" rows="3" maxlength="500" placeholder="Enter remark for distributor..." style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:2px;font-size:13px;font-family:inherit;resize:vertical;box-sizing:border-box;"></textarea>
            </div>
            <div style="padding:10px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="closeDashReviewModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
                <button type="submit" id="dashReviewSubmitBtn" class="btn btn-sm" style="border-radius:2px;font-weight:700;color:#FFFFFF;border:0;background:#16A34A;padding:0 14px;height:32px;cursor:pointer;">Confirm</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trendCtx = document.getElementById('revenueTrendChart');
    if (trendCtx && window.Chart) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: @json($trendLabels),
                datasets: [
                    {
                        label: 'Revenue (₹)',
                        data: @json($trendRevenue),
                        backgroundColor: 'rgba(123, 31, 162, 0.78)',
                        borderRadius: 6,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Orders',
                        data: @json($trendOrders),
                        type: 'line',
                        borderColor: '#2563EB',
                        backgroundColor: 'rgba(37, 99, 235, 0.15)',
                        tension: 0.35,
                        pointRadius: 3,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const statusCtx = document.getElementById('statusDoughnutChart');
    if (statusCtx && window.Chart) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: @json(array_keys($statusBreakdown)),
                datasets: [{
                    data: @json(array_values($statusBreakdown)),
                    backgroundColor: ['#2563EB', '#F59E0B', '#16A34A', '#DC2626', '#94A3B8'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
                }
            }
        });
    }

    // Distributor Coverage & Location Map
    const distMapEl = document.getElementById('distributorCoverageMap');
    if (distMapEl && window.L) {
        const distributors = @json($distributorMapData ?? []);
        const map = L.map(distMapEl, { scrollWheelZoom: true }).setView([22.5937, 78.9629], 5);

        L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            attribution: '&copy; Google Maps'
        }).addTo(map);

        const bounds = [];
        const partnerLayerGroup = L.layerGroup().addTo(map);
        const quickZoomBar = document.getElementById('distQuickZoomBar');
        const resetBtn = document.getElementById('resetDistMapViewBtn');

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function parsePolygonPoints(rawPolygon) {
            if (!Array.isArray(rawPolygon)) return [];
            const pts = [];
            rawPolygon.forEach(function (pt) {
                if (!pt) return;
                const pLat = parseFloat(pt.lat !== undefined ? pt.lat : (pt.latitude !== undefined ? pt.latitude : pt[0]));
                const pLng = parseFloat(pt.lng !== undefined ? pt.lng : (pt.longitude !== undefined ? pt.longitude : pt[1]));
                if (!isNaN(pLat) && !isNaN(pLng) && pLat !== 0 && pLng !== 0) {
                    pts.push([pLat, pLng]);
                }
            });
            return pts;
        }

        distributors.forEach(function (d) {
            const polyPoints = parsePolygonPoints(d.coverage_polygon);
            const hasLatLng = d.latitude !== null && d.longitude !== null && !isNaN(d.latitude) && !isNaN(d.longitude) && d.latitude !== 0 && d.longitude !== 0;

            const safeName = escapeHtml(d.name);
            const safeCode = escapeHtml(d.distributor_code || '');
            const safeTerritory = escapeHtml(d.territory_name || [d.city, d.state].filter(Boolean).join(', ') || 'No territory');
            const tooltipHtml = safeName + (safeCode ? ' (' + safeCode + ')' : '');
            const popupHtml = '<div style="min-width:170px;">' +
                '<div style="font-weight:800;font-size:13.5px;color:#0F172A;">' + safeName + '</div>' +
                (safeCode ? '<div style="font-size:11px;color:#16A34A;font-weight:700;">' + safeCode + '</div>' : '') +
                '<div style="font-size:11.5px;color:#475569;margin-top:4px;">' + safeTerritory + '</div>' +
                '<div style="margin-top:8px;"><a href="' + escapeHtml(d.edit_url) + '" style="font-size:11.5px;font-weight:700;color:#2563EB;text-decoration:none;">View / Edit Distributor &rarr;</a></div>' +
                '</div>';

            let targetBounds = null;
            let polygonLayer = null;

            // 1. Draw distributor's drawn polygon map (if available)
            if (polyPoints.length >= 3) {
                const polygon = L.polygon(polyPoints, {
                    color: '#DC2626',
                    weight: 2.5,
                    fillColor: '#EF4444',
                    fillOpacity: 0.18
                }).addTo(map);

                polygon.bindTooltip(tooltipHtml + ' — Drawn Territory', {
                    sticky: true,
                    className: 'dist-map-tooltip'
                });
                polygon.bindPopup(popupHtml);

                polygonLayer = polygon;
                targetBounds = polygon.getBounds();
                polyPoints.forEach(function (pt) {
                    bounds.push(pt);
                });
            } else if (hasLatLng && d.radius_km > 0) {
                // Fallback: show radius coverage circle when no custom polygon is drawn
                const circle = L.circle([d.latitude, d.longitude], {
                    radius: d.radius_km * 1000,
                    color: '#DC2626',
                    weight: 1.8,
                    opacity: 0.7,
                    fillColor: '#EF4444',
                    fillOpacity: 0.08,
                    dashArray: '4, 4'
                }).addTo(map);

                circle.bindTooltip(tooltipHtml + ' (' + d.radius_km + ' km)', {
                    sticky: true,
                    className: 'dist-map-tooltip'
                });
                targetBounds = circle.getBounds();
            }

            // 2. Plot green dot for distributor location (or polygon center if lat/lng missing)
            let dotLatLng = null;
            if (hasLatLng) {
                dotLatLng = [d.latitude, d.longitude];
            } else if (polyPoints.length >= 3) {
                const sum = polyPoints.reduce(function (acc, pt) {
                    return [acc[0] + pt[0], acc[1] + pt[1]];
                }, [0, 0]);
                dotLatLng = [sum[0] / polyPoints.length, sum[1] / polyPoints.length];
            }

            function showPartnersForDistributor(distObj, focusBounds, fallbackLatLng) {
                partnerLayerGroup.clearLayers();
                const focusLatLngs = [];
                if (focusBounds) {
                    focusLatLngs.push(focusBounds.getSouthWest(), focusBounds.getNorthEast());
                } else if (fallbackLatLng) {
                    focusLatLngs.push(fallbackLatLng);
                }

                const partners = Array.isArray(distObj.partners) ? distObj.partners : [];
                partners.forEach(function (p) {
                    const pLat = parseFloat(p.latitude);
                    const pLng = parseFloat(p.longitude);
                    if (isNaN(pLat) || isNaN(pLng) || pLat === 0 || pLng === 0) return;

                    const pLatLng = [pLat, pLng];
                    focusLatLngs.push(pLatLng);

                    const pName = escapeHtml(p.shop_name || 'Partner');
                    const pCode = escapeHtml(p.partner_code || '');
                    const pOwner = escapeHtml(p.owner_name || '');
                    const pTooltip = pName + (pCode ? ' (' + pCode + ')' : '');
                    const pPopup = '<div style="min-width:165px;">' +
                        '<div style="font-size:10px;font-weight:800;color:#A16207;text-transform:uppercase;">Partner</div>' +
                        '<div style="font-weight:800;font-size:13px;color:#0F172A;">' + pName + '</div>' +
                        (pCode ? '<div style="font-size:11px;color:#CA8A04;font-weight:700;">' + pCode + '</div>' : '') +
                        (pOwner ? '<div style="font-size:11px;color:#475569;margin-top:2px;">Owner: ' + pOwner + '</div>' : '') +
                        '<div style="margin-top:6px;"><a href="' + escapeHtml(p.show_url) + '" style="font-size:11px;font-weight:700;color:#2563EB;text-decoration:none;">View Partner &rarr;</a></div>' +
                        '</div>';

                    const pDot = L.circleMarker(pLatLng, {
                        radius: 7,
                        color: '#A16207',
                        weight: 2,
                        fillColor: '#FACC15',
                        fillOpacity: 1
                    }).addTo(partnerLayerGroup);

                    pDot.bindTooltip(pTooltip, {
                        direction: 'top',
                        offset: [0, -8],
                        className: 'dist-map-tooltip'
                    });
                    pDot.bindPopup(pPopup);

                    pDot.on('mouseover', function () {
                        this.setRadius(9.5);
                    });
                    pDot.on('mouseout', function () {
                        this.setRadius(7);
                    });
                });

                if (focusLatLngs.length > 1) {
                    map.flyToBounds(L.latLngBounds(focusLatLngs), { padding: [45, 45], maxZoom: 14, duration: 0.6 });
                } else if (focusBounds) {
                    map.flyToBounds(focusBounds, { padding: [40, 40], maxZoom: 12, duration: 0.6 });
                } else if (fallbackLatLng) {
                    map.flyTo(fallbackLatLng, 12, { duration: 0.6 });
                }
            }

            if (polygonLayer) {
                polygonLayer.on('click', function () {
                    showPartnersForDistributor(d, targetBounds, dotLatLng);
                });
            }

            if (dotLatLng) {
                const dot = L.circleMarker(dotLatLng, {
                    radius: 6.5,
                    color: '#FFFFFF',
                    weight: 2,
                    fillColor: '#16A34A',
                    fillOpacity: 1
                }).addTo(map);

                dot.bindTooltip(tooltipHtml + ' (' + ((d.partners || []).length) + ' partners)', {
                    direction: 'top',
                    offset: [0, -8],
                    className: 'dist-map-tooltip'
                });
                dot.bindPopup(popupHtml);

                dot.on('mouseover', function () {
                    this.setRadius(9.5);
                    this.setStyle({ fillColor: '#15803D', weight: 2.5 });
                });
                dot.on('mouseout', function () {
                    this.setRadius(6.5);
                    this.setStyle({ fillColor: '#16A34A', weight: 2 });
                });
                dot.on('click', function () {
                    showPartnersForDistributor(d, targetBounds, dotLatLng);
                });

                bounds.push(dotLatLng);

                // Quick-zoom chip button
                if (quickZoomBar) {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.style.cssText = 'border:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;padding:4px 10px;border-radius:2px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;';
                    chip.innerHTML = '<span style="width:7px;height:7px;border-radius:999px;background:#16A34A;display:inline-block;"></span>' + safeName + (polyPoints.length >= 3 ? ' <span style="color:#16A34A;font-size:10px;">(' + polyPoints.length + ' pts)</span>' : '');
                    chip.addEventListener('click', function () {
                        showPartnersForDistributor(d, targetBounds, dotLatLng);
                        dot.openPopup();
                    });
                    quickZoomBar.appendChild(chip);
                }
            }
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [36, 36], maxZoom: 12 });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                partnerLayerGroup.clearLayers();
                if (bounds.length > 0) {
                    map.flyToBounds(bounds, { padding: [36, 36], maxZoom: 12, duration: 0.6 });
                } else {
                    map.setView([22.5937, 78.9629], 5);
                }
            });
        }
    }
});

function openDashReviewModal(btn) {
    const bd = document.getElementById('dashReviewModalBackdrop');
    const form = document.getElementById('dashReviewForm');
    if (!bd || !form) return;

    const url = btn.getAttribute('data-action-url') || '';
    const decision = btn.getAttribute('data-decision') === 'reject' ? 'reject' : 'approve';
    const actionName = btn.getAttribute('data-field-action') || 'action';
    const actionVal = btn.getAttribute('data-field-action-val') || decision;
    const notesName = btn.getAttribute('data-field-notes') || 'admin_notes';
    const notesReq = btn.getAttribute('data-notes-required') === '1';
    const kind = btn.getAttribute('data-kind') || 'Request';
    const title = btn.getAttribute('data-title') || '';
    const sub = btn.getAttribute('data-sub') || '';

    form.action = url;
    const actInput = document.getElementById('dashReviewAction');
    actInput.name = actionName;
    actInput.value = actionVal;
    const notesEl = document.getElementById('dashReviewNotes');
    notesEl.name = notesName;
    notesEl.required = notesReq;
    notesEl.value = '';
    document.getElementById('dashReviewTitle').textContent = (decision === 'approve' ? 'Approve ' : 'Reject ') + kind + (title ? ' — ' + title : '');
    document.getElementById('dashReviewSub').textContent = sub;

    const submitBtn = document.getElementById('dashReviewSubmitBtn');
    if (submitBtn) {
        submitBtn.textContent = decision === 'approve' ? 'Yes, Approve' : 'Yes, Reject';
        submitBtn.style.background = decision === 'approve' ? '#16A34A' : '#DC2626';
    }

    bd.classList.remove('is-closing');
    bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}

function closeDashReviewModal() {
    const bd = document.getElementById('dashReviewModalBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    bd.classList.add('is-closing');
    setTimeout(() => {
        bd.style.display = 'none';
        bd.classList.remove('is-closing');
    }, 200);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const bd = document.getElementById('dashReviewModalBackdrop');
        if (bd && bd.style.display === 'flex') closeDashReviewModal();
    }
});
</script>
@endpush
