@extends('layouts.app')

@section('title', 'Analytics Dashboard')
@section('breadcrumb', 'Overview / Analytics')
@section('page_title', 'Analytics Dashboard')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Dashboard Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">REDYON Analytics &amp; Operations</h1>
            </div>
            <div class="profile-toolbar-right">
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
<div style="display:flex;flex-direction:column;gap:20px;">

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
</div>
@endsection

@push('scripts')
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
});
</script>
@endpush
