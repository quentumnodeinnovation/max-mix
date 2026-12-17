@extends('layouts.app')

@section('title', 'Distributor Visits')
@section('breadcrumb', 'Field Operations / Distributor Visits')
@section('page_title', 'Distributor Visits & Agent Onboarding')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
/* Table and Card Enhancements - Clean Bordered Enterprise Grid */
.visits-table-card {
    border-radius: 16px;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04), 0 2px 4px -2px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}
.visits-table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: collapse;
    vertical-align: middle;
}
.visits-table thead tr {
    background: #F8FAFC;
}
.visits-table th {
    padding: 12px 14px;
    font-size: 11px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    border: 1px solid #CBD5E1;
    white-space: nowrap;
}
.visits-table td {
    padding: 12px 14px;
    border: 1px solid #E2E8F0;
    vertical-align: middle;
}
.visits-table tbody tr:hover {
    background-color: #F8FAFC;
}

/* Bordered Sleek Icon Buttons for Action Column */
.action-btn-group {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    justify-content: center;
    flex-wrap: nowrap;
}
.btn-action-icon {
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    transition: all 0.15s ease-in-out;
    cursor: pointer;
    text-decoration: none;
    border: 1.5px solid transparent;
    padding: 0;
    flex-shrink: 0;
    outline: none;
    background: #FFFFFF;
}
.btn-action-map {
    border-color: #BAE6FD;
    background: #F0F9FF;
    color: #0284C7;
}
.btn-action-map:hover {
    background: #0284C7;
    color: #FFFFFF;
    border-color: #0284C7;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(2, 132, 199, 0.25);
}
.btn-action-view {
    border-color: #E2E8F0;
    background: #F8FAFC;
    color: #475569;
}
.btn-action-view:hover {
    background: #334155;
    color: #FFFFFF;
    border-color: #334155;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(51, 65, 85, 0.2);
}
.btn-action-edit {
    border-color: #CBD5E1;
    background: #FFFFFF;
    color: #334155;
}
.btn-action-edit:hover {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(15, 23, 42, 0.2);
}
.btn-action-approve {
    border-color: #BBF7D0;
    background: #F0FDF4;
    color: #16A34A;
}
.btn-action-approve:hover {
    background: #16A34A;
    color: #FFFFFF;
    border-color: #16A34A;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(22, 163, 74, 0.25);
}
.btn-action-reject {
    border-color: #FECACA;
    background: #FEF2F2;
    color: #DC2626;
}
.btn-action-reject:hover {
    background: #DC2626;
    color: #FFFFFF;
    border-color: #DC2626;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(220, 38, 38, 0.25);
}
.btn-action-cancel {
    border-color: #E2E8F0;
    background: #F8FAFC;
    color: #64748B;
}
.btn-action-cancel:hover {
    background: #64748B;
    color: #FFFFFF;
    border-color: #64748B;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(100, 116, 139, 0.2);
}

/* Real-Time Interactive Status Select Dropdown */
.status-select-wrap {
    display: inline-block;
    position: relative;
}
.status-select {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    padding: 5px 24px 5px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
    cursor: pointer;
    border: 1.5px solid transparent;
    outline: none;
    transition: all 0.15s ease-in-out;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 7px center;
    background-size: 11px 11px;
    line-height: 1.3;
}
.status-select:focus {
    box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.15);
}
.status-select-pending {
    background-color: #FEF3C7;
    color: #B45309;
    border-color: #FDE68A;
}
.status-select-pending:hover {
    background-color: #FDE68A;
}
.status-select-approved {
    background-color: #DCFCE7;
    color: #15803D;
    border-color: #86EFAC;
}
.status-select-approved:hover {
    background-color: #BBF7D0;
}
.status-select-rejected {
    background-color: #FEE2E2;
    color: #B91C1C;
    border-color: #FCA5A5;
}
.status-select-rejected:hover {
    background-color: #FECACA;
}
.status-select-cancelled {
    background-color: #F1F5F9;
    color: #475569;
    border-color: #CBD5E1;
}
.status-select-cancelled:hover {
    background-color: #E2E8F0;
}

/* Truncated Remark Badge */
.truncated-remark-badge {
    margin-top: 5px;
    padding: 4px 8px;
    border-radius: 7px;
    background: #FFFBEB;
    border: 1px solid #FDE68A;
    font-size: 11px;
    color: #92400E;
    max-width: 190px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
    transition: all 0.15s ease-in-out;
}
.truncated-remark-badge:hover {
    background: #FEF3C7;
    border-color: #FCD34D;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(217, 119, 6, 0.12);
}

/* Pulsing / Blinking Map Markers (Green & Yellow) */
.pulsing-marker-wrapper {
    position: relative;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.pulsing-marker-wrapper .pulse-ring {
    position: absolute;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    pointer-events: none;
}
.pulsing-marker-wrapper .core-dot {
    position: absolute;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 2px solid #FFFFFF;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
    z-index: 3;
}
/* GREEN Blinking (Within Geofence) */
.pulsing-marker-wrapper.marker-green .core-dot {
    background: #16A34A;
}
.pulsing-marker-wrapper.marker-green .pulse-ring {
    background: rgba(22, 163, 74, 0.6);
    animation: pulseGreenAnim 1.4s infinite ease-out;
}
/* YELLOW Blinking (Out of Geofence / Conflict) */
.pulsing-marker-wrapper.marker-yellow .core-dot {
    background: #EAB308;
}
.pulsing-marker-wrapper.marker-yellow .pulse-ring {
    background: rgba(234, 179, 8, 0.7);
    animation: pulseYellowAnim 1.4s infinite ease-out;
}

@keyframes pulseGreenAnim {
    0% {
        transform: scale(0.5);
        opacity: 1;
        box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.9);
    }
    70% {
        transform: scale(2.3);
        opacity: 0.15;
        box-shadow: 0 0 0 16px rgba(22, 163, 74, 0);
    }
    100% {
        transform: scale(2.8);
        opacity: 0;
    }
}

@keyframes pulseYellowAnim {
    0% {
        transform: scale(0.5);
        opacity: 1;
        box-shadow: 0 0 0 0 rgba(234, 179, 8, 0.95);
    }
    70% {
        transform: scale(2.3);
        opacity: 0.15;
        box-shadow: 0 0 0 16px rgba(234, 179, 8, 0);
    }
    100% {
        transform: scale(2.8);
        opacity: 0;
    }
}

/* Distributor Base Marker Pin */
.distributor-base-pin {
    background: #0F172A;
    color: #FFFFFF;
    border: 2px solid #FFFFFF;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
    border-radius: 999px;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Map Modal Split Layout */
.map-modal-dialog {
    background: #FFFFFF;
    border-radius: 20px;
    width: 95vw;
    max-width: 1240px;
    height: 88vh;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    animation: modalSlideUp 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes modalSlideUp {
    from {
        opacity: 0;
        transform: scale(0.97) translateY(12px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}
.map-modal-body {
    display: flex;
    flex: 1;
    min-height: 0;
}
.map-modal-canvas-pane {
    flex: 62;
    position: relative;
    background: #E2E8F0;
    min-height: 0;
}
.map-modal-details-pane {
    flex: 38;
    background: #FFFFFF;
    border-left: 1px solid #E2E8F0;
    display: flex;
    flex-direction: column;
    min-height: 0;
}
@media (max-width: 900px) {
    .map-modal-body {
        flex-direction: column;
    }
    .map-modal-canvas-pane {
        flex: 50;
        height: 45vh;
    }
    .map-modal-details-pane {
        flex: 50;
        border-left: none;
        border-top: 1px solid #E2E8F0;
    }
}
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Distributor Visits Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Distributor Market Visits</h1>
            </div>

            <div class="profile-toolbar-right" style="display:flex;gap:10px;align-items:center;">
                <!-- Live Map Full View Button -->
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    onclick="openAllVisitsMapModal()"
                    style="border:1.5px solid #0284C7;color:#0284C7;background:#F0F9FF;font-weight:800;display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:6px 13px;"
                    title="View all market visits on interactive geofence territory map"
                >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/>
                        <line x1="8" y1="2" x2="8" y2="18"/>
                        <line x1="16" y1="6" x2="16" y2="22"/>
                    </svg>
                    <span>🗺️ Live Geofence Map</span>
                </button>

                <!-- Filter Toggle Button -->
                <button
                    type="button"
                    class="btn btn-outline btn-sm filter-toggle-btn {{ request()->hasAny(['search', 'distributor_id', 'geofence']) ? 'is-active' : '' }}"
                    id="filterToggleBtn"
                    aria-expanded="{{ request()->hasAny(['search', 'distributor_id', 'geofence']) ? 'true' : 'false' }}"
                    aria-controls="filterDrawer"
                    title="Toggle Filter Options"
                    onclick="document.getElementById('filterDrawer').classList.toggle('is-open')"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters</span>
                    @if (request()->hasAny(['search', 'distributor_id', 'geofence']))
                        <span class="filter-badge-dot"></span>
                    @endif
                </button>
            </div>
        </div>

        <!-- Filter Drawer -->
        <div class="filter-drawer {{ request()->hasAny(['search', 'distributor_id', 'geofence']) ? 'is-open' : '' }}" id="filterDrawer">
            <form method="GET" action="{{ route('visits.index') }}" class="filter-drawer-form">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="filter-fields-row">
                    <div class="filter-input-wrap">
                        <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search shop, agent name, phone, distributor..."
                            value="{{ request('search') }}"
                        >
                    </div>

                    <select name="distributor_id" class="filter-select">
                        <option value="">All Distributors</option>
                        @foreach ($distributors as $dist)
                            <option value="{{ $dist->id }}" {{ request('distributor_id') == $dist->id ? 'selected' : '' }}>
                                {{ $dist->name }} ({{ $dist->distributor_code ?? 'RD-DIST' }})
                            </option>
                        @endforeach
                    </select>

                    <select name="geofence" class="filter-select">
                        <option value="">All Locations</option>
                        <option value="green" {{ request('geofence') === 'green' ? 'selected' : '' }}>🟢 Within Area (Green Mark)</option>
                        <option value="yellow" {{ request('geofence') === 'yellow' ? 'selected' : '' }}>🟡 Outside Area (Yellow Mark)</option>
                    </select>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <span>Apply</span>
                        </button>
                        @if (request()->hasAny(['search', 'distributor_id', 'geofence']))
                            <a href="{{ route('visits.index', ['tab' => $tab]) }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('content')
<div class="content-container" style="padding-top:14px;">
    @if (session('success'))
        <div class="alert alert-success" style="margin-bottom:16px;background:#DCFCE7;border:1px solid #86EFAC;color:#166534;padding:12px 16px;border-radius:12px;font-weight:600;">
            ✓ {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" style="margin-bottom:16px;background:#FEE2E2;border:1px solid #FCA5A5;color:#991B1B;padding:12px 16px;border-radius:12px;font-weight:600;">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    <!-- Clean Bordered Visits Table Card -->
    <div class="visits-table-card">
        <div class="table-responsive">
            <table class="visits-table">
                <thead>
                    <tr>
                        <th style="width:46px;text-align:center;">#</th>
                        <th>Shop / Retail Outlet</th>
                        <th>Agent Details</th>
                        <th>Distributor</th>
                        <th>Location &amp; Geofence</th>
                        <th>Photos</th>
                        <th style="min-width:130px;">Status</th>
                        <th style="text-align:center;min-width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visits as $visit)
                        @php
                            $isGreen = $visit->is_within_geofence && $visit->verification_status !== 'conflict';
                            $distKm = $visit->distance_from_distributor_km !== null ? (float) $visit->distance_from_distributor_km : $visit->calculated_distance_km;
                            $rowNum = ($visits->currentPage() - 1) * $visits->perPage() + $loop->iteration;
                        @endphp
                        <tr>
                            <!-- Row Number / S.No -->
                            <td style="text-align:center;font-weight:800;color:#64748B;font-size:12px;background:#F8FAFC;">
                                {{ $rowNum }}
                            </td>

                            <!-- Shop Details -->
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="width:38px;height:38px;border-radius:10px;background:#EFF6FF;border:1px solid #DBEAFE;display:flex;align-items:center;justify-content:center;color:#1D4ED8;font-weight:800;font-size:15px;flex-shrink:0;">
                                        🏪
                                    </div>
                                    <div>
                                        <div style="font-weight:800;color:#0F172A;font-size:14px;">{{ $visit->shop_name }}</div>
                                        <div style="font-size:12px;color:#64748B;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            {{ $visit->address }}{{ $visit->city ? ', ' . $visit->city : '' }}
                                        </div>
                                        <div style="font-size:11px;color:#94A3B8;margin-top:2px;">
                                            Code: <span style="font-family:monospace;font-weight:700;color:#334155;">{{ $visit->agent_code }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Agent Personal Details -->
                            <td>
                                <div style="font-weight:700;color:#0F172A;font-size:13px;">{{ $visit->owner_name }}</div>
                                <div style="font-size:12px;color:#475569;display:flex;align-items:center;gap:4px;margin-top:2px;">
                                    <span>📞 {{ $visit->phone }}</span>
                                </div>
                                @if ($visit->email)
                                    <div style="font-size:11px;color:#64748B;margin-top:1px;">
                                        ✉️ {{ $visit->email }}
                                    </div>
                                @endif
                            </td>

                            <!-- Distributor -->
                            <td>
                                @if ($visit->distributor)
                                    <div style="font-weight:700;color:#0F172A;font-size:13px;">{{ $visit->distributor->name }}</div>
                                    <div style="font-size:11px;font-weight:800;color:#1D4ED8;background:#DBEAFE;border:1px solid #BFDBFE;display:inline-block;padding:1px 6px;border-radius:4px;margin-top:2px;">
                                        {{ $visit->distributor->distributor_code ?? 'RD-DIST' }}
                                    </div>
                                @else
                                    <span style="color:#94A3B8;">-</span>
                                @endif
                                <div style="font-size:11px;color:#94A3B8;margin-top:3px;">
                                    {{ $visit->created_at->format('d M Y, h:i A') }}
                                </div>
                            </td>

                            <!-- Location & Geofence Indicator -->
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">
                                    @if ($isGreen)
                                        <span style="display:inline-flex;align-items:center;gap:4px;background:#DCFCE7;color:#166534;font-size:11.5px;font-weight:800;padding:3px 9px;border-radius:999px;border:1px solid #86EFAC;">
                                            <span style="width:7px;height:7px;border-radius:50%;background:#16A34A;"></span>
                                            Green Mark (Inside Area)
                                        </span>
                                    @else
                                        <span style="display:inline-flex;align-items:center;gap:4px;background:#FEF3C7;color:#92400E;font-size:11.5px;font-weight:800;padding:3px 9px;border-radius:999px;border:1px solid #FCD34D;">
                                            <span style="width:7px;height:7px;border-radius:50%;background:#F59E0B;"></span>
                                            Yellow Mark (Out of Area)
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size:11px;color:#64748B;">
                                    GPS: {{ number_format($visit->latitude, 4) }}, {{ number_format($visit->longitude, 4) }}
                                </div>
                                <div style="font-size:10.5px;color:#64748B;">
                                    Dist: <strong>{{ number_format($distKm, 1) }} km</strong>
                                    @if ($visit->distributor && $visit->distributor->radius_km)
                                        (Allowed: {{ $visit->distributor->radius_km }}km)
                                    @endif
                                </div>
                                @if ($visit->nearestConflictAgent)
                                    <div style="font-size:10.5px;color:#D97706;margin-top:2px;">
                                        ⚠️ Near: {{ $visit->nearestConflictAgent->shop_name }} ({{ round($visit->nearest_conflict_distance_m) }}m)
                                    </div>
                                @endif
                            </td>

                            <!-- Photos: Shop & Selfie -->
                            <td>
                                <div style="display:flex;gap:8px;align-items:center;">
                                    @if ($visit->shop_photo_url)
                                        <div style="text-align:center;">
                                            <img
                                                src="{{ $visit->shop_photo_url }}"
                                                alt="Shop Photo"
                                                onclick="openImageModal('{{ $visit->shop_photo_url }}', 'Shop Photo - {{ addslashes($visit->shop_name) }}')"
                                                style="width:42px;height:42px;object-fit:cover;border-radius:8px;border:1.5px solid #CBD5E1;cursor:pointer;"
                                                title="Click to zoom shop photo"
                                            />
                                            <div style="font-size:10px;color:#64748B;margin-top:1px;font-weight:600;">Shop</div>
                                        </div>
                                    @else
                                        <div style="width:42px;height:42px;border-radius:8px;background:#F1F5F9;border:1px dashed #CBD5E1;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:10px;text-align:center;">
                                            No Pic
                                        </div>
                                    @endif

                                    @if ($visit->selfie_photo_url)
                                        <div style="text-align:center;">
                                            <img
                                                src="{{ $visit->selfie_photo_url }}"
                                                alt="Selfie Photo"
                                                onclick="openImageModal('{{ $visit->selfie_photo_url }}', 'Selfie Photo - {{ addslashes($visit->owner_name) }}')"
                                                style="width:42px;height:42px;object-fit:cover;border-radius:8px;border:1.5px solid #CBD5E1;cursor:pointer;"
                                                title="Click to zoom selfie photo"
                                            />
                                            <div style="font-size:10px;color:#64748B;margin-top:1px;font-weight:600;">Selfie</div>
                                        </div>
                                    @else
                                        <div style="width:42px;height:42px;border-radius:8px;background:#F1F5F9;border:1px dashed #CBD5E1;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:10px;text-align:center;">
                                            No Selfie
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <!-- Real-time Status Dropdown & Truncated Remark -->
                            <td>
                                <div class="status-select-wrap">
                                    <select
                                        class="status-select status-select-{{ $visit->status }}"
                                        id="statusSelect-{{ $visit->id }}"
                                        data-visit-id="{{ $visit->id }}"
                                        data-shop-name="{{ addslashes($visit->shop_name) }}"
                                        data-current-status="{{ $visit->status }}"
                                        onchange="handleStatusDropdownChange(this)"
                                        title="Click to change status in real time"
                                    >
                                        <option value="pending" {{ $visit->status === 'pending' ? 'selected' : '' }}>⏳ Pending</option>
                                        <option value="approved" {{ $visit->status === 'approved' ? 'selected' : '' }}>✓ Approved</option>
                                        <option value="rejected" {{ $visit->status === 'rejected' ? 'selected' : '' }}>✗ Rejected</option>
                                        <option value="cancelled" {{ $visit->status === 'cancelled' ? 'selected' : '' }}>🚫 Cancelled</option>
                                    </select>
                                </div>

                                @if ($visit->admin_remark)
                                    @php
                                        $fullRemark = $visit->admin_remark;
                                        $isTruncated = mb_strlen($fullRemark) > 20;
                                        $truncatedText = $isTruncated ? mb_substr($fullRemark, 0, 20) . '...' : $fullRemark;
                                    @endphp
                                    <div
                                        class="truncated-remark-badge"
                                        id="remarkWrap-{{ $visit->id }}"
                                        onclick="openFullRemarkModal('{{ $visit->id }}', '{{ addslashes($visit->shop_name) }}', '{{ addslashes($fullRemark) }}', '{{ $visit->status }}')"
                                        title="{{ $isTruncated ? 'Click to view full remark' : 'Admin Remark' }}"
                                    >
                                        <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;">
                                            <strong>Remark:</strong> {{ $truncatedText }}
                                        </div>
                                        @if ($isTruncated)
                                            <span style="color:#D97706;font-weight:800;font-size:10.5px;flex-shrink:0;">[more]</span>
                                        @endif
                                    </div>
                                @else
                                    <div id="remarkWrap-{{ $visit->id }}" style="display:none;"></div>
                                @endif
                            </td>

                            <!-- Action Icon Buttons with Borders & Tooltips -->
                            <td style="text-align:center;">
                                <div class="action-btn-group">
                                    <!-- 🗺️ Geofence Live Map Icon Button -->
                                    <button
                                        type="button"
                                        class="btn-action-icon btn-action-map"
                                        onclick="openVisitMapModal({{ $visit->id }})"
                                        title="View Geofence Territory Live Map & Blinking Marker"
                                        aria-label="View Map"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/>
                                            <line x1="8" y1="2" x2="8" y2="18"/>
                                            <line x1="16" y1="6" x2="16" y2="22"/>
                                        </svg>
                                    </button>

                                    <!-- 👁️ View Details Modal Icon Button -->
                                    <button
                                        type="button"
                                        class="btn-action-icon btn-action-view"
                                        onclick="openVisitMapModal({{ $visit->id }})"
                                        title="View Complete Visit & Shop Details"
                                        aria-label="View Details"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>

                                    <!-- ✏️ Edit Details Icon Button -->
                                    <a
                                        href="{{ route('visits.edit', $visit) }}"
                                        class="btn-action-icon btn-action-edit"
                                        title="Edit Shop & Agent Details"
                                        aria-label="Edit Details"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </a>

                                    <!-- Quick Status Action Icons -->
                                    @if ($visit->status !== 'approved')
                                        <form method="POST" action="{{ route('visits.status', $visit) }}" style="display:inline;" onsubmit="return handleQuickApprove(event, {{ $visit->id }})">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button
                                                type="submit"
                                                class="btn-action-icon btn-action-approve"
                                                title="Quick Approve Visit"
                                                aria-label="Approve Visit"
                                            >
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Reject triggers Modal with Mandatory Remark -->
                                    <button
                                        type="button"
                                        class="btn-action-icon btn-action-reject"
                                        onclick="openStatusModal('{{ $visit->id }}', '{{ addslashes($visit->shop_name) }}', 'rejected')"
                                        title="Reject with Mandatory Remark"
                                        aria-label="Reject Visit"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="18" y1="6" x2="6" y2="18"/>
                                            <line x1="6" y1="6" x2="18" y2="18"/>
                                        </svg>
                                    </button>

                                    <!-- Cancel triggers Modal with Mandatory Remark -->
                                    <button
                                        type="button"
                                        class="btn-action-icon btn-action-cancel"
                                        onclick="openStatusModal('{{ $visit->id }}', '{{ addslashes($visit->shop_name) }}', 'cancelled')"
                                        title="Cancel with Mandatory Remark"
                                        aria-label="Cancel Visit"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"/>
                                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:48px 20px;color:#64748B;">
                                <div style="font-size:36px;margin-bottom:8px;">📍</div>
                                <div style="font-size:16px;font-weight:700;color:#0F172A;">No market visits found</div>
                                <p style="font-size:13px;margin-top:4px;">
                                    No visits matching the selected tab "{{ ucfirst($tab) }}" or filters.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($visits->hasPages())
            <div style="padding:14px 18px;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;">
                {{ $visits->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: INTERACTIVE GEOFENCE TERRITORY LIVE MAP (SPLIT-VIEW) -->
<!-- ========================================================= -->
<div id="geofenceMapModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);z-index:9999;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);">
    <div class="map-modal-dialog">
        <!-- Modal Header -->
        <div style="padding:14px 20px;background:#0F172A;color:#FFFFFF;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #1E293B;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.12);display:flex;align-items:center;justify-content:center;font-size:18px;">
                    🗺️
                </div>
                <div>
                    <div style="font-weight:900;font-size:16px;color:#FFFFFF;display:flex;align-items:center;gap:8px;">
                        <span id="modalMapHeaderTitle">Territory Geofence Live Map</span>
                        <span id="modalGeofenceHeaderBadge" style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:800;background:#DCFCE7;color:#166534;">
                            🟢 Inside Area
                        </span>
                    </div>
                    <div style="font-size:12px;color:#94A3B8;margin-top:1px;" id="modalMapHeaderSubtitle">
                        Distributor Assigned Territory Boundary &amp; GPS Blinking Marker
                    </div>
                </div>
            </div>

            <!-- Visit Selector & Close Button -->
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="display:flex;align-items:center;gap:6px;">
                    <label for="mapVisitSelector" style="font-size:12px;color:#94A3B8;font-weight:700;">Select Visit:</label>
                    <select id="mapVisitSelector" onchange="onMapVisitSelected(this.value)" style="background:#1E293B;color:#FFFFFF;border:1px solid #334155;border-radius:8px;padding:6px 10px;font-size:12.5px;font-weight:700;outline:none;">
                        <!-- Populated dynamically via JS -->
                    </select>
                </div>

                <button type="button" onclick="closeGeofenceMapModal()" style="background:rgba(255,255,255,0.1);border:none;width:32px;height:32px;border-radius:50%;color:#FFFFFF;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;" title="Close Map">
                    &times;
                </button>
            </div>
        </div>

        <!-- Modal Split Body -->
        <div class="map-modal-body">
            <!-- Left: Interactive Leaflet Map Canvas -->
            <div class="map-modal-canvas-pane">
                <div id="geofenceMapCanvas" style="width:100%;height:100%;"></div>

                <!-- Floating Legend -->
                <div style="position:absolute;bottom:14px;left:14px;background:rgba(255,255,255,0.95);backdrop-filter:blur(4px);border:1px solid #CBD5E1;border-radius:12px;padding:10px 14px;font-size:11.5px;font-weight:700;box-shadow:0 4px 6px rgba(0,0,0,0.1);z-index:999;color:#0F172A;line-height:1.6;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">
                        <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#3B82F6;border:1.5px dashed #1D4ED8;"></span>
                        <span>Distributor Territory Geofence Boundary</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">
                        <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#16A34A;box-shadow:0 0 0 3px rgba(22,163,74,0.4);"></span>
                        <span>🟢 Green Blinking Dot: Inside Territory (Verified)</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#EAB308;box-shadow:0 0 0 3px rgba(234,179,8,0.5);"></span>
                        <span>🟡 Yellow Blinking Dot: Outside Territory (Conflict/Out)</span>
                    </div>
                </div>
            </div>

            <!-- Right: Proper Visit Details Pane -->
            <div class="map-modal-details-pane">
                <!-- Pane Header -->
                <div style="padding:16px 18px;border-bottom:1px solid #E2E8F0;background:#F8FAFC;">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                        <div>
                            <div id="paneShopName" style="font-weight:900;font-size:17px;color:#0F172A;line-height:1.2;">Shop Name</div>
                            <div id="paneAgentCode" style="font-size:12px;color:#64748B;font-family:monospace;font-weight:700;margin-top:3px;">Code: AGT-001</div>
                        </div>
                        <span id="paneStatusBadge" style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:800;background:#FEF3C7;color:#B45309;">
                            ⏳ Pending
                        </span>
                    </div>
                </div>

                <!-- Pane Scrollable Details -->
                <div style="padding:18px;overflow-y:auto;flex:1;" id="paneDetailsScrollable">
                    <!-- Geofence Territory Status Card -->
                    <div id="paneGeofenceCard" style="padding:12px 14px;border-radius:12px;background:#DCFCE7;border:1px solid #86EFAC;margin-bottom:14px;">
                        <div id="paneGeofenceTitle" style="font-weight:800;font-size:12.5px;color:#166534;display:flex;align-items:center;gap:6px;">
                            🟢 Inside Territory Geofence
                        </div>
                        <div id="paneGeofenceDesc" style="font-size:12px;color:#14532D;margin-top:4px;line-height:1.4;">
                            Shop location is within the assigned distributor radius.
                        </div>
                    </div>

                    <!-- Admin Remark Alert (If Rejected/Cancelled) -->
                    <div id="paneRemarkAlert" style="display:none;padding:12px 14px;border-radius:12px;background:#FEF2F2;border:1px solid #FCA5A5;margin-bottom:14px;">
                        <div style="font-weight:800;font-size:12.5px;color:#991B1B;display:flex;align-items:center;gap:6px;">
                            ⚠️ Admin Remark / Reason
                        </div>
                        <div id="paneRemarkText" style="font-size:12px;color:#7F1D1D;margin-top:4px;font-weight:600;line-height:1.4;">
                            -
                        </div>
                    </div>

                    <!-- 1. Shop & Agent Details Section -->
                    <div style="font-size:12px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">
                        👤 Agent &amp; Shop Details
                    </div>
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Owner / Agent:</span>
                            <strong id="paneOwnerName" style="color:#0F172A;">-</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Phone:</span>
                            <span id="panePhone" style="font-weight:700;color:#0F172A;">-</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Email:</span>
                            <span id="paneEmail" style="color:#334155;">-</span>
                        </div>
                        <div style="border-top:1px solid #E2E8F0;padding-top:6px;margin-top:6px;">
                            <div style="color:#64748B;font-size:11.5px;margin-bottom:2px;">Address:</div>
                            <div id="paneAddress" style="color:#0F172A;font-weight:600;font-size:12px;line-height:1.35;">-</div>
                        </div>
                    </div>

                    <!-- 2. Territory & GPS Section -->
                    <div style="font-size:12px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">
                        📍 Territory &amp; GPS Metrics
                    </div>
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Distributor:</span>
                            <strong id="paneDistributorName" style="color:#0F172A;">-</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Territory:</span>
                            <span id="paneTerritoryName" style="font-weight:700;color:#0F172A;">-</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Distance from Base:</span>
                            <strong id="paneDistanceKm" style="color:#1D4ED8;">-</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <span style="color:#64748B;">Allowed Radius:</span>
                            <span id="paneAllowedRadius" style="font-weight:600;color:#334155;">-</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:#64748B;">GPS Lat/Long:</span>
                            <span id="paneCoordinates" style="font-family:monospace;font-weight:700;color:#334155;font-size:11.5px;">-</span>
                        </div>
                    </div>

                    <!-- 3. Photos Section -->
                    <div style="font-size:12px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">
                        📸 Captured Photos
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
                        <div id="paneShopPhotoWrap" style="text-align:center;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:8px;">
                            <img id="paneShopPhotoImg" src="" alt="Shop Photo" onclick="previewPanePhoto(this.src, 'Shop Photo')" style="width:100%;height:80px;object-fit:cover;border-radius:6px;cursor:pointer;display:none;" />
                            <div id="paneShopPhotoPlaceholder" style="height:80px;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:11px;">No Shop Photo</div>
                            <div style="font-size:11px;font-weight:700;color:#475569;margin-top:4px;">Shop Front</div>
                        </div>

                        <div id="paneSelfiePhotoWrap" style="text-align:center;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:8px;">
                            <img id="paneSelfiePhotoImg" src="" alt="Selfie Photo" onclick="previewPanePhoto(this.src, 'Selfie Photo')" style="width:100%;height:80px;object-fit:cover;border-radius:6px;cursor:pointer;display:none;" />
                            <div id="paneSelfiePhotoPlaceholder" style="height:80px;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:11px;">No Selfie Photo</div>
                            <div style="font-size:11px;font-weight:700;color:#475569;margin-top:4px;">Distributor Selfie</div>
                        </div>
                    </div>
                </div>

                <!-- Pane Footer Quick Actions -->
                <div style="padding:14px 18px;border-top:1px solid #E2E8F0;background:#F8FAFC;display:flex;gap:8px;align-items:center;justify-content:space-between;">
                    <div style="display:flex;gap:6px;" id="paneActionButtonsContainer">
                        <!-- Populated dynamically via JS -->
                    </div>
                    <a id="paneEditLink" href="#" class="btn btn-outline btn-sm" style="font-size:12px;font-weight:700;padding:6px 12px;">
                        ✏️ Edit Visit
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: STATUS CHANGE WITH MANDATORY REMARK -->
<!-- ========================================================= -->
<div id="statusRemarkModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:10001;align-items:center;justify-content:center;padding:16px;">
    <div style="background:#FFFFFF;border-radius:20px;width:100%;max-width:480px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1),0 10px 10px -5px rgba(0,0,0,0.04);overflow:hidden;animation:fadeIn 0.2s ease-out;">
        <div style="padding:18px 22px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;">
            <div style="font-weight:800;color:#0F172A;font-size:16px;" id="modalTitle">Set Status &amp; Mandatory Remark</div>
            <button type="button" onclick="closeStatusModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#64748B;line-height:1;">&times;</button>
        </div>
        <form id="statusRemarkForm" method="POST" action="" onsubmit="return submitStatusRemarkAjax(event)">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" id="modalStatusInput" value="">

            <div style="padding:22px;">
                <p style="font-size:13px;color:#475569;margin-bottom:14px;" id="modalDescription">
                    Please provide an explicit remark/reason. This remark will be saved and displayed in the distributor's mobile app ("See Your Visit").
                </p>

                <div style="margin-bottom:14px;">
                    <label for="adminRemarkText" style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                        Admin Remark / Reason <span style="color:#DC2626;">(Mandatory)*</span>
                    </label>
                    <textarea
                        name="admin_remark"
                        id="adminRemarkText"
                        rows="4"
                        class="form-control"
                        placeholder="e.g. Shop location is outside the designated territory radius, or photos unclear. Please revisit."
                        required
                        style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:10px;font-size:13px;resize:vertical;"
                    ></textarea>
                    <div id="remarkError" style="display:none;color:#DC2626;font-size:11.5px;margin-top:4px;font-weight:600;">
                        ⚠️ A remark of at least 3 characters is mandatory.
                    </div>
                </div>
            </div>

            <div style="padding:14px 22px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" onclick="closeStatusModal()" class="btn btn-outline btn-sm" style="padding:8px 14px;">
                    Cancel
                </button>
                <button type="submit" id="modalSubmitBtn" class="btn btn-primary btn-sm" style="padding:8px 16px;background:#DC2626;border-color:#DC2626;">
                    Submit Decision
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: PHOTO PREVIEW -->
<!-- ========================================================= -->
<div id="photoPreviewModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.85);z-index:10002;align-items:center;justify-content:center;padding:20px;" onclick="closeImageModal()">
    <div style="position:relative;max-width:90vw;max-height:90vh;text-align:center;" onclick="event.stopPropagation()">
        <img id="modalPreviewImg" src="" alt="Photo Preview" style="max-width:100%;max-height:80vh;border-radius:14px;box-shadow:0 10px 25px rgba(0,0,0,0.5);object-fit:contain;" />
        <div id="modalPreviewCaption" style="color:#FFFFFF;margin-top:10px;font-weight:700;font-size:14px;"></div>
        <button type="button" onclick="closeImageModal()" style="position:absolute;top:-14px;right:-14px;width:32px;height:32px;background:#FFFFFF;border:none;border-radius:50%;font-size:18px;font-weight:bold;cursor:pointer;color:#0F172A;box-shadow:0 2px 8px rgba(0,0,0,0.3);">&times;</button>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: VIEW FULL ADMIN REMARK -->
<!-- ========================================================= -->
<div id="fullRemarkModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);z-index:10003;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(2px);">
    <div style="background:#FFFFFF;border-radius:20px;width:100%;max-width:480px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1),0 10px 10px -5px rgba(0,0,0,0.04);overflow:hidden;animation:fadeIn 0.2s ease-out;">
        <div style="padding:16px 20px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:#FEF3C7;color:#D97706;display:flex;align-items:center;justify-content:center;font-size:18px;">
                    💬
                </div>
                <div>
                    <div style="font-weight:900;color:#0F172A;font-size:15.5px;" id="fullRemarkShopTitle">Shop Remark</div>
                    <div style="font-size:11.5px;color:#64748B;" id="fullRemarkSubtitle">Admin Decision Reason</div>
                </div>
            </div>
            <button type="button" onclick="closeFullRemarkModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#64748B;line-height:1;">&times;</button>
        </div>
        <div style="padding:20px;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
                <span style="font-size:12px;font-weight:700;color:#64748B;">Decision Status:</span>
                <span id="fullRemarkStatusBadge" style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:800;background:#FEE2E2;color:#B91C1C;">
                    ✗ Rejected
                </span>
            </div>

            <div style="background:#FFFBEB;border:1.5px solid #FCD34D;border-radius:14px;padding:16px 18px;position:relative;">
                <div style="font-size:38px;color:#D97706;line-height:1;position:absolute;top:8px;left:10px;opacity:0.25;font-family:serif;">“</div>
                <div id="fullRemarkContentText" style="font-size:13.5px;color:#78350F;line-height:1.55;font-weight:600;padding-left:16px;position:relative;z-index:1;word-break:break-word;">
                    Remark text...
                </div>
            </div>
        </div>
        <div style="padding:14px 20px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;">
            <button type="button" onclick="closeFullRemarkModal()" class="btn btn-primary btn-sm" style="padding:8px 18px;background:#0F172A;border-color:#0F172A;font-weight:700;border-radius:8px;">
                Close
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
// Pass visits dataset to JS for instant interactive map & details filtering
var visitsDataset = {!! json_encode($visitsJson) !!};
var mapInstance = null;
var mapMarkers = [];
var distributorCircle = null;
var distributorBaseMarker = null;
var distanceLine = null;
var distributorPolygon = null;
var distributorPolygonMarkers = [];
var distributorDottedLines = [];
var distributorDistanceBadges = [];
var currentSelectedVisitId = null;

// Leaflet local icon paths
if (window.L && L.Icon && L.Icon.Default) {
    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: '/vendor/leaflet/images/marker-icon-2x.png',
        iconUrl: '/vendor/leaflet/images/marker-icon.png',
        shadowUrl: '/vendor/leaflet/images/marker-shadow.png',
    });
}

function initMapIfNeeded() {
    if (!mapInstance) {
        mapInstance = L.map('geofenceMapCanvas', {
            zoomControl: true,
            scrollWheelZoom: true,
        }).setView([26.9124, 75.7873], 10);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(mapInstance);
    }
}

// Open Geofence Map focused on a specific visit
function openVisitMapModal(visitId) {
    initMapIfNeeded();
    populateVisitDropdown(visitId);

    var modal = document.getElementById('geofenceMapModal');
    modal.style.display = 'flex';

    setTimeout(function() {
        if (mapInstance) {
            mapInstance.invalidateSize();
            loadVisitOnMap(visitId);
        }
    }, 180);
}

// Open Geofence Map with all visits plotted
function openAllVisitsMapModal() {
    initMapIfNeeded();
    var firstId = visitsDataset.length > 0 ? visitsDataset[0].id : null;
    populateVisitDropdown(firstId);

    var modal = document.getElementById('geofenceMapModal');
    modal.style.display = 'flex';

    setTimeout(function() {
        if (mapInstance) {
            mapInstance.invalidateSize();
            plotAllVisitsOnMap();
        }
    }, 180);
}

function closeGeofenceMapModal() {
    document.getElementById('geofenceMapModal').style.display = 'none';
}

function populateVisitDropdown(selectedId) {
    var select = document.getElementById('mapVisitSelector');
    select.innerHTML = '';

    visitsDataset.forEach(function(v) {
        var opt = document.createElement('option');
        opt.value = v.id;
        var markEmoji = v.is_green ? '🟢' : '🟡';
        var statusBadge = v.status.toUpperCase();
        opt.textContent = markEmoji + ' ' + v.shop_name + ' (' + statusBadge + ')';
        if (v.id == selectedId) {
            opt.selected = true;
        }
        select.appendChild(opt);
    });
}

function onMapVisitSelected(visitId) {
    loadVisitOnMap(visitId);
}

function clearMapLayers() {
    mapMarkers.forEach(function(m) { mapInstance.removeLayer(m); });
    mapMarkers = [];
    if (distributorCircle) { mapInstance.removeLayer(distributorCircle); distributorCircle = null; }
    if (distributorBaseMarker) { mapInstance.removeLayer(distributorBaseMarker); distributorBaseMarker = null; }
    if (distanceLine) { mapInstance.removeLayer(distanceLine); distanceLine = null; }
    if (distributorPolygon) { mapInstance.removeLayer(distributorPolygon); distributorPolygon = null; }
    distributorPolygonMarkers.forEach(function(m) { mapInstance.removeLayer(m); });
    distributorPolygonMarkers = [];
    distributorDottedLines.forEach(function(l) { mapInstance.removeLayer(l); });
    distributorDottedLines = [];
    distributorDistanceBadges.forEach(function(b) { mapInstance.removeLayer(b); });
    distributorDistanceBadges = [];
}

function renderDistributorTerritory(dist) {
    var distLat = dist && dist.latitude ? parseFloat(dist.latitude) : 26.9124;
    var distLng = dist && dist.longitude ? parseFloat(dist.longitude) : 75.7873;
    var radiusKm = dist && dist.radius_km ? parseFloat(dist.radius_km) : 50;

    var rawPolygon = dist ? dist.coverage_polygon : null;
    var polygonPoints = [];
    var uniquePoints = [];

    if (rawPolygon && Array.isArray(rawPolygon) && rawPolygon.length >= 3) {
        rawPolygon.forEach(function(pt) {
            var pLat = parseFloat(pt.lat !== undefined ? pt.lat : (pt.latitude !== undefined ? pt.latitude : pt[0]));
            var pLng = parseFloat(pt.lng !== undefined ? pt.lng : (pt.longitude !== undefined ? pt.longitude : pt[1]));
            if (!isNaN(pLat) && !isNaN(pLng) && pLat !== 0 && pLng !== 0) {
                polygonPoints.push([pLat, pLng]);
            }
        });

        if (polygonPoints.length >= 3) {
            polygonPoints.forEach(function(pt) {
                var exists = uniquePoints.some(function(uPt) {
                    return Math.abs(uPt[0] - pt[0]) < 0.005 && Math.abs(uPt[1] - pt[1]) < 0.005;
                });
                if (!exists) {
                    uniquePoints.push(pt);
                }
            });
        }
    }

    if (uniquePoints.length >= 3) {
        // Draw 5-Point Custom Red Polygon
        distributorPolygon = L.polygon(polygonPoints, {
            color: '#DC2626',
            weight: 2.5,
            fillColor: '#EF4444',
            fillOpacity: 0.18,
            dashArray: '5, 5'
        }).addTo(mapInstance);

        var mainPinHtml = '<div class="distributor-base-pin" style="background:#0F172A;border:2px solid #FFFFFF;color:#FFF;padding:3px 9px;font-weight:900;border-radius:999px;box-shadow:0 3px 8px rgba(0,0,0,0.35);">📍 Main Pin</div>';
        var mainIcon = L.divIcon({
            className: 'dist-base-custom-icon',
            html: mainPinHtml,
            iconAnchor: [45, 12]
        });
        distributorBaseMarker = L.marker([distLat, distLng], { icon: mainIcon }).addTo(mapInstance);
        distributorBaseMarker.bindPopup('<strong>' + (dist ? dist.name : 'Distributor') + ' Main Hub Pin</strong><br>' + (dist ? dist.territory_name : '') + '<br>Custom ' + uniquePoints.length + '-Point Polygon Territory');

        var centerLatLng = L.latLng(distLat, distLng);
        uniquePoints.forEach(function(pt, idx) {
            var ptLatLng = L.latLng(pt[0], pt[1]);
            var distKm = (centerLatLng.distanceTo(ptLatLng) / 1000).toFixed(1);

            var line = L.polyline([[distLat, distLng], pt], {
                color: '#EF4444',
                dashArray: '6, 6',
                weight: 2.2,
                opacity: 0.90
            }).addTo(mapInstance);
            distributorDottedLines.push(line);

            var midLat = (distLat + pt[0]) / 2;
            var midLng = (distLng + pt[1]) / 2;
            var distBadgeHtml = '<div style="background:rgba(15,23,42,0.92);color:#FFFFFF;padding:2px 8px;border-radius:6px;font-size:10px;font-weight:800;border:1px solid rgba(239,68,68,0.7);white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.35);letter-spacing:0.3px;">📏 ' + distKm + ' KM from Main Pin</div>';
            var distBadgeIcon = L.divIcon({
                className: 'polygon-dist-pill-icon',
                html: distBadgeHtml,
                iconSize: [165, 22],
                iconAnchor: [82, 11]
            });
            var distBadge = L.marker([midLat, midLng], { icon: distBadgeIcon, interactive: false }).addTo(mapInstance);
            distributorDistanceBadges.push(distBadge);

            var vertexHtml = '<div style="width:26px;height:26px;border-radius:50%;background:#DC2626;color:#FFF;font-size:11.5px;font-weight:900;display:flex;align-items:center;justify-content:center;border:2.5px solid #FFFFFF;box-shadow:0 3px 8px rgba(0,0,0,0.45);cursor:default;">' + (idx + 1) + '</div>';
            var vertexIcon = L.divIcon({
                className: 'polygon-vertex-badge-icon',
                html: vertexHtml,
                iconSize: [26, 26],
                iconAnchor: [13, 13]
            });
            var vertexMarker = L.marker(pt, { icon: vertexIcon }).addTo(mapInstance);
            distributorPolygonMarkers.push(vertexMarker);
        });

        return distributorPolygon;
    } else {
        distributorCircle = L.circle([distLat, distLng], {
            radius: radiusKm * 1000,
            color: '#2563EB',
            fillColor: '#3B82F6',
            fillOpacity: 0.12,
            weight: 2.2,
            dashArray: '6, 6'
        }).addTo(mapInstance);

        var distPinHtml = '<div class="distributor-base-pin">📍 ' + (dist ? dist.name : 'Distributor') + ' Base (' + radiusKm + 'km)</div>';
        var distIcon = L.divIcon({
            className: 'dist-base-custom-icon',
            html: distPinHtml,
            iconAnchor: [45, 12]
        });
        distributorBaseMarker = L.marker([distLat, distLng], { icon: distIcon }).addTo(mapInstance);
        distributorBaseMarker.bindPopup('<strong>' + (dist ? dist.name : 'Distributor') + ' Territory Center</strong><br>' + (dist ? dist.territory_name : '') + '<br>Radius: ' + radiusKm + ' km');

        return distributorCircle;
    }
}

function loadVisitOnMap(visitId) {
    clearMapLayers();
    var visit = visitsDataset.find(function(v) { return v.id == visitId; });
    if (!visit) return;

    currentSelectedVisitId = visit.id;
    updateDetailsPane(visit);

    var dist = visit.distributor;
    var distLat = dist && dist.latitude ? dist.latitude : 26.9124;
    var distLng = dist && dist.longitude ? dist.longitude : 75.7873;

    // 1. Draw Distributor Territory (Polygon or Circle)
    var territoryLayer = renderDistributorTerritory(dist);

    // 2. Add Pulsing/Blinking Visit Marker Dot (Green if inside, Yellow if outside)
    var isGreen = visit.is_green;
    var markerClass = isGreen ? 'marker-green' : 'marker-yellow';
    var markerHtml = '<div class="pulsing-marker-wrapper ' + markerClass + '" title="' + (isGreen ? 'Within Territory (Green Mark)' : 'Outside Territory (Yellow Mark)') + '">' +
        '<span class="pulse-ring"></span>' +
        '<span class="core-dot"></span>' +
    '</div>';

    var pulsingIcon = L.divIcon({
        className: 'custom-pulsing-div-icon',
        html: markerHtml,
        iconSize: [28, 28],
        iconAnchor: [14, 14]
    });

    var visitMarker = L.marker([visit.latitude, visit.longitude], { icon: pulsingIcon }).addTo(mapInstance);
    mapMarkers.push(visitMarker);

    var popupContent = '<div style="font-size:12.5px;min-width:180px;">' +
        '<strong>' + visit.shop_name + '</strong><br>' +
        '<span style="color:#64748B;">Agent: ' + visit.owner_name + '</span><br>' +
        (isGreen ? '<span style="color:#16A34A;font-weight:800;">🟢 In Area (Green Mark)</span>' : '<span style="color:#D97706;font-weight:800;">🟡 Out of Area (Yellow Mark)</span>') + '<br>' +
        '<span style="font-size:11px;color:#64748B;">Distance: ' + (visit.distance_from_distributor_km || 0) + ' km</span>' +
    '</div>';
    visitMarker.bindPopup(popupContent);
    visitMarker.on('click', function() { updateDetailsPane(visit); });

    // 3. Draw Connecting Distance Line
    distanceLine = L.polyline([[distLat, distLng], [visit.latitude, visit.longitude]], {
        color: isGreen ? '#16A34A' : '#EAB308',
        weight: 2.2,
        dashArray: '5, 5'
    }).addTo(mapInstance);
    distanceLine.bindTooltip('Distance: ' + (visit.distance_from_distributor_km || 0) + ' km', { permanent: true, direction: 'center', className: 'dist-tooltip' });

    // 4. Fit Bounds to comfortably encompass territory and marker
    var group = L.featureGroup([territoryLayer, visitMarker]);
    mapInstance.fitBounds(group.getBounds().pad(0.18));
}

function plotAllVisitsOnMap() {
    clearMapLayers();
    if (visitsDataset.length === 0) return;

    var firstVisit = visitsDataset[0];
    var dist = firstVisit.distributor;
    var distLat = dist && dist.latitude ? dist.latitude : 26.9124;
    var distLng = dist && dist.longitude ? dist.longitude : 75.7873;

    // Draw Territory
    var territoryLayer = renderDistributorTerritory(dist);

    var bounds = L.latLngBounds([distLat, distLng]);

    visitsDataset.forEach(function(v) {
        var isGreen = v.is_green;
        var markerClass = isGreen ? 'marker-green' : 'marker-yellow';
        var markerHtml = '<div class="pulsing-marker-wrapper ' + markerClass + '">' +
            '<span class="pulse-ring"></span>' +
            '<span class="core-dot"></span>' +
        '</div>';

        var icon = L.divIcon({
            className: 'custom-pulsing-div-icon',
            html: markerHtml,
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        });

        var marker = L.marker([v.latitude, v.longitude], { icon: icon }).addTo(mapInstance);
        mapMarkers.push(marker);
        bounds.extend([v.latitude, v.longitude]);

        marker.on('click', function() {
            document.getElementById('mapVisitSelector').value = v.id;
            loadVisitOnMap(v.id);
        });
    });

    if (distributorPolygon) {
        bounds.extend(distributorPolygon.getBounds());
    } else if (distributorCircle) {
        bounds.extend(distributorCircle.getBounds());
    }
    updateDetailsPane(firstVisit);
    mapInstance.fitBounds(bounds.pad(0.15));
}

function updateDetailsPane(v) {
    document.getElementById('paneShopName').innerText = v.shop_name;
    document.getElementById('paneAgentCode').innerText = 'Code: ' + v.agent_code;

    // Header badge
    var headerBadge = document.getElementById('modalGeofenceHeaderBadge');
    if (v.is_green) {
        headerBadge.style.background = '#DCFCE7';
        headerBadge.style.color = '#166534';
        headerBadge.innerText = '🟢 Inside Area (Green Mark)';
    } else {
        headerBadge.style.background = '#FEF3C7';
        headerBadge.style.color = '#92400E';
        headerBadge.innerText = '🟡 Out of Area (Yellow Mark)';
    }

    // Status badge
    var statusBadge = document.getElementById('paneStatusBadge');
    var st = v.status.toLowerCase();
    if (st === 'approved') {
        statusBadge.style.background = '#DCFCE7';
        statusBadge.style.color = '#15803D';
        statusBadge.innerText = '✓ Approved';
    } else if (st === 'rejected') {
        statusBadge.style.background = '#FEE2E2';
        statusBadge.style.color = '#B91C1C';
        statusBadge.innerText = '✗ Rejected';
    } else if (st === 'cancelled') {
        statusBadge.style.background = '#F1F5F9';
        statusBadge.style.color = '#475569';
        statusBadge.innerText = '🚫 Cancelled';
    } else {
        statusBadge.style.background = '#FEF3C7';
        statusBadge.style.color = '#B45309';
        statusBadge.innerText = '⏳ Pending';
    }

    // Geofence Banner Card
    var geoCard = document.getElementById('paneGeofenceCard');
    var geoTitle = document.getElementById('paneGeofenceTitle');
    var geoDesc = document.getElementById('paneGeofenceDesc');
    var distRadius = v.distributor ? v.distributor.radius_km : 50;

    if (v.is_green) {
        geoCard.style.background = '#DCFCE7';
        geoCard.style.borderColor = '#86EFAC';
        geoTitle.style.color = '#166534';
        geoTitle.innerHTML = '🟢 Inside Territory Geofence (Green Mark)';
        geoDesc.style.color = '#14532D';
        geoDesc.innerHTML = 'Shop location is <strong>' + (v.distance_from_distributor_km || 0) + ' km</strong> from center (within allowed <strong>' + distRadius + ' km</strong> radius).';
    } else if (v.has_conflict) {
        geoCard.style.background = '#FEF3C7';
        geoCard.style.borderColor = '#FCD34D';
        geoTitle.style.color = '#92400E';
        geoTitle.innerHTML = '🟡 Territory Proximity Conflict (Yellow Mark)';
        geoDesc.style.color = '#78350F';
        geoDesc.innerHTML = '⚠️ Proximity Conflict: Only <strong>' + (v.conflict_distance_m || 0) + 'm</strong> from existing shop <em>"' + (v.conflict_shop_name || 'Nearby Partner') + '"</em> (minimum required spacing: 500m).';
    } else {
        geoCard.style.background = '#FEF3C7';
        geoCard.style.borderColor = '#FCD34D';
        geoTitle.style.color = '#92400E';
        geoTitle.innerHTML = '🟡 Outside Territory Geofence (Yellow Mark)';
        geoDesc.style.color = '#78350F';
        geoDesc.innerHTML = 'Shop location is <strong>' + (v.distance_from_distributor_km || 0) + ' km</strong> from center (exceeds allowed <strong>' + distRadius + ' km</strong> boundary).';
    }

    // Admin Remark Box
    var remarkAlert = document.getElementById('paneRemarkAlert');
    var remarkText = document.getElementById('paneRemarkText');
    if (v.admin_remark) {
        remarkAlert.style.display = 'block';
        remarkText.innerText = v.admin_remark;
    } else {
        remarkAlert.style.display = 'none';
    }

    // Agent Details
    document.getElementById('paneOwnerName').innerText = v.owner_name;
    document.getElementById('panePhone').innerText = v.phone;
    document.getElementById('paneEmail').innerText = v.email || 'Not specified';
    document.getElementById('paneAddress').innerText = v.address + (v.city ? ', ' + v.city : '') + (v.pincode ? ' - ' + v.pincode : '');

    // Territory Details
    document.getElementById('paneDistributorName').innerText = v.distributor ? (v.distributor.name + ' (' + v.distributor.distributor_code + ')') : '-';
    document.getElementById('paneTerritoryName').innerText = v.distributor ? v.distributor.territory_name : 'Designated Territory';
    document.getElementById('paneDistanceKm').innerText = (v.distance_from_distributor_km || 0) + ' km';
    document.getElementById('paneAllowedRadius').innerText = distRadius + ' km radius';
    document.getElementById('paneCoordinates').innerText = Number(v.latitude).toFixed(5) + ', ' + Number(v.longitude).toFixed(5);

    // Photos
    var shopImg = document.getElementById('paneShopPhotoImg');
    var shopPlaceholder = document.getElementById('paneShopPhotoPlaceholder');
    if (v.shop_photo_url) {
        shopImg.src = v.shop_photo_url;
        shopImg.style.display = 'block';
        shopPlaceholder.style.display = 'none';
    } else {
        shopImg.style.display = 'none';
        shopPlaceholder.style.display = 'flex';
    }

    var selfieImg = document.getElementById('paneSelfiePhotoImg');
    var selfiePlaceholder = document.getElementById('paneSelfiePhotoPlaceholder');
    if (v.selfie_photo_url) {
        selfieImg.src = v.selfie_photo_url;
        selfieImg.style.display = 'block';
        selfiePlaceholder.style.display = 'none';
    } else {
        selfieImg.style.display = 'none';
        selfiePlaceholder.style.display = 'flex';
    }

    // Action Buttons
    document.getElementById('paneEditLink').href = v.edit_url;
    var actionsContainer = document.getElementById('paneActionButtonsContainer');
    actionsContainer.innerHTML = '';

    if (v.status !== 'approved') {
        var approveForm = document.createElement('form');
        approveForm.method = 'POST';
        approveForm.action = v.status_url;
        approveForm.style.display = 'inline';
        approveForm.innerHTML = '@csrf @method("PATCH")<input type="hidden" name="status" value="approved">' +
            '<button type="submit" class="btn btn-sm btn-primary" style="background:#16A34A;border-color:#16A34A;padding:6px 12px;font-weight:700;">✓ Approve</button>';
        actionsContainer.appendChild(approveForm);
    }

    var rejectBtn = document.createElement('button');
    rejectBtn.type = 'button';
    rejectBtn.className = 'btn btn-sm btn-outline';
    rejectBtn.style.color = '#DC2626';
    rejectBtn.style.borderColor = '#FCA5A5';
    rejectBtn.style.fontWeight = '700';
    rejectBtn.style.padding = '6px 12px';
    rejectBtn.innerText = '✗ Reject';
    rejectBtn.onclick = function() {
        openStatusModal(v.id, v.shop_name, 'rejected');
    };
    actionsContainer.appendChild(rejectBtn);

    var cancelBtn = document.createElement('button');
    cancelBtn.type = 'button';
    cancelBtn.className = 'btn btn-sm btn-outline';
    cancelBtn.style.color = '#64748B';
    cancelBtn.style.borderColor = '#CBD5E1';
    cancelBtn.style.fontWeight = '700';
    cancelBtn.style.padding = '6px 12px';
    cancelBtn.innerText = 'Cancel';
    cancelBtn.onclick = function() {
        openStatusModal(v.id, v.shop_name, 'cancelled');
    };
    actionsContainer.appendChild(cancelBtn);
}

function previewPanePhoto(url, title) {
    openImageModal(url, title);
}

// Status & Photo Modals
function openStatusModal(visitId, shopName, status) {
    var form = document.getElementById('statusRemarkForm');
    form.action = '/visits/' + visitId + '/status';
    document.getElementById('modalStatusInput').value = status;

    var title = document.getElementById('modalTitle');
    var desc = document.getElementById('modalDescription');
    var submitBtn = document.getElementById('modalSubmitBtn');
    var remarkInput = document.getElementById('adminRemarkText');

    remarkInput.value = '';
    document.getElementById('remarkError').style.display = 'none';

    if (status === 'rejected') {
        title.innerHTML = '❌ Reject Visit: ' + shopName;
        desc.innerHTML = 'You are rejecting this market visit. Please specify the reason below. The distributor will see this notification in the app.';
        submitBtn.style.background = '#DC2626';
        submitBtn.style.borderColor = '#DC2626';
        submitBtn.innerText = 'Confirm Rejection';
    } else if (status === 'cancelled') {
        title.innerHTML = '🚫 Cancel Visit: ' + shopName;
        desc.innerHTML = 'You are cancelling this market visit. Please specify the reason below. The distributor will see this notification in the app.';
        submitBtn.style.background = '#475569';
        submitBtn.style.borderColor = '#475569';
        submitBtn.innerText = 'Confirm Cancellation';
    }

    var modal = document.getElementById('statusRemarkModal');
    modal.style.display = 'flex';
}

function closeStatusModal() {
    document.getElementById('statusRemarkModal').style.display = 'none';
}

function validateRemarkForm() {
    var remark = document.getElementById('adminRemarkText').value.trim();
    if (remark.length < 3) {
        document.getElementById('remarkError').style.display = 'block';
        return false;
    }
    return true;
}

function openImageModal(url, caption) {
    document.getElementById('modalPreviewImg').src = url;
    document.getElementById('modalPreviewCaption').innerText = caption;
    document.getElementById('photoPreviewModal').style.display = 'flex';
}

function closeImageModal() {
    document.getElementById('photoPreviewModal').style.display = 'none';
}

// Quick Approve Icon Click Handler (triggers AJAX real-time update)
function handleQuickApprove(e, visitId) {
    if (e) e.preventDefault();
    var selectElem = document.getElementById('statusSelect-' + visitId);
    if (selectElem) {
        selectElem.value = 'approved';
        handleStatusDropdownChange(selectElem);
    } else if (e && e.target) {
        e.target.submit();
    }
    return false;
}

// Real-time Status Dropdown Change Handler
function handleStatusDropdownChange(selectElem) {
    var visitId = selectElem.dataset.visitId;
    var shopName = selectElem.dataset.shopName;
    var oldStatus = selectElem.dataset.currentStatus;
    var newStatus = selectElem.value;

    if (newStatus === 'rejected' || newStatus === 'cancelled') {
        // Revert select display temporarily until modal confirmation
        selectElem.value = oldStatus;
        openStatusModal(visitId, shopName, newStatus);
        return;
    }

    // Real-time AJAX update for approved / pending
    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    selectElem.disabled = true;

    fetch('/visits/' + visitId + '/status', {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ status: newStatus })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        selectElem.disabled = false;
        if (data.success) {
            selectElem.dataset.currentStatus = newStatus;
            selectElem.className = 'status-select status-select-' + newStatus;
            if (window.toastSuccess) {
                window.toastSuccess(data.message || 'Status updated to ' + newStatus);
            }
            // Sync in dataset
            var item = visitsDataset.find(function(x) { return x.id == visitId; });
            if (item) item.status = newStatus;
        } else {
            selectElem.value = oldStatus;
            if (window.toastError) {
                window.toastError(data.message || 'Failed to update status');
            }
        }
    })
    .catch(function(err) {
        selectElem.disabled = false;
        selectElem.value = oldStatus;
        if (window.toastError) {
            window.toastError('Network error updating status');
        }
    });
}

// AJAX Submission for Status Remark Form (Reject / Cancel)
function submitStatusRemarkAjax(e) {
    e.preventDefault();
    var form = document.getElementById('statusRemarkForm');
    var remark = document.getElementById('adminRemarkText').value.trim();
    if (remark.length < 3) {
        document.getElementById('remarkError').style.display = 'block';
        return false;
    }

    var actionUrl = form.action;
    var status = document.getElementById('modalStatusInput').value;
    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var submitBtn = document.getElementById('modalSubmitBtn');
    submitBtn.disabled = true;

    fetch(actionUrl, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ status: status, admin_remark: remark })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        submitBtn.disabled = false;
        if (data.success) {
            closeStatusModal();
            if (window.toastSuccess) {
                window.toastSuccess(data.message);
            }
            // Update table row dropdown and remark badge
            var visitId = data.data.id;
            var selectElem = document.getElementById('statusSelect-' + visitId);
            if (selectElem) {
                selectElem.value = data.data.status;
                selectElem.dataset.currentStatus = data.data.status;
                selectElem.className = 'status-select status-select-' + data.data.status;
            }
            var remarkWrap = document.getElementById('remarkWrap-' + visitId);
            if (remarkWrap) {
                var isTruncated = remark.length > 20;
                var truncated = isTruncated ? remark.substring(0, 20) + '...' : remark;
                remarkWrap.style.display = 'flex';
                remarkWrap.innerHTML = '<div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;">' +
                    '<strong>Remark:</strong> ' + escapeHtml(truncated) +
                    '</div>' + (isTruncated ? '<span style="color:#D97706;font-weight:800;font-size:10.5px;flex-shrink:0;">[more]</span>' : '');
                remarkWrap.onclick = function() {
                    openFullRemarkModal(visitId, selectElem ? selectElem.dataset.shopName : 'Shop', remark, data.data.status);
                };
            }
            // Sync dataset
            var item = visitsDataset.find(function(x) { return x.id == visitId; });
            if (item) {
                item.status = data.data.status;
                item.admin_remark = remark;
            }
        } else {
            document.getElementById('remarkError').innerText = data.message || 'Validation error';
            document.getElementById('remarkError').style.display = 'block';
        }
    })
    .catch(function(err) {
        submitBtn.disabled = false;
        form.submit(); // fallback to normal submit if fetch fails
    });

    return false;
}

// Full Remark Modal Viewer
function openFullRemarkModal(visitId, shopName, fullRemark, status) {
    document.getElementById('fullRemarkShopTitle').innerText = shopName;
    document.getElementById('fullRemarkSubtitle').innerText = 'Visit #' + visitId + ' • Admin Decision Reason';
    document.getElementById('fullRemarkContentText').innerText = fullRemark;

    var badge = document.getElementById('fullRemarkStatusBadge');
    var st = (status || '').toLowerCase();
    if (st === 'rejected') {
        badge.style.background = '#FEE2E2';
        badge.style.color = '#B91C1C';
        badge.innerText = '✗ Rejected';
    } else if (st === 'cancelled') {
        badge.style.background = '#F1F5F9';
        badge.style.color = '#475569';
        badge.innerText = '🚫 Cancelled';
    } else {
        badge.style.background = '#FEF3C7';
        badge.style.color = '#B45309';
        badge.innerText = st.toUpperCase();
    }

    document.getElementById('fullRemarkModal').style.display = 'flex';
}

function closeFullRemarkModal() {
    document.getElementById('fullRemarkModal').style.display = 'none';
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>'"]/g, function(tag) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' })[tag] || tag;
    });
}
</script>
@endpush
@endsection
