@extends('layouts.app')

@section('title', 'Distributor Visits')
@section('breadcrumb', 'Field Operations / Distributor Visits')
@section('page_title', 'Distributor Visits & Agent Onboarding')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
/* Sharp 2px border-radius across Distributor Visits UI */
.profile-sub-toolbar .btn,
.main-content .visits-table-card,
.main-content .btn-action-icon,
.main-content .status-select,
.main-content .btn,
.main-content input,
.main-content select,
.main-content .alert,
.vm-filter-panel,
.vm-autocomplete-menu,
.action-modal-card,
.map-modal-dialog,
.map-modal-details-pane .btn {
    border-radius: 2px !important;
}
.map-modal-details-pane {
    border-left: 1px solid #E2E8F0 !important;
}
.map-modal-body {
    grid-template-columns: 1fr !important;
}
.vm-input {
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
.vm-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.vm-collapse-panel {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.vm-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.vm-autocomplete-menu {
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
.vm-autocomplete-item {
    padding: 8px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.vm-autocomplete-item:hover {
    background: #F8FAFC;
}
.vm-autocomplete-item:last-child {
    border-bottom: none;
}
.main-wrapper,
.main-content,
.content-container {
    min-width: 0 !important;
    max-width: 100% !important;
}
.main-content {
    padding-top: 12px !important;
}
.visits-table-card {
    width: 100%;
    max-width: 100%;
}
.visits-table-card .table-responsive {
    display: block;
    width: 100%;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
}
.visits-table {
    min-width: 920px;
}
@keyframes visitSkeletonShimmer {
    0% { background-position: -400px 0; }
    100% { background-position: 400px 0; }
}
.visit-skeleton-bar {
    height: 12px;
    border-radius: 2px;
    background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
    background-size: 800px 100%;
    animation: visitSkeletonShimmer 1.2s infinite linear;
}
@media (max-width: 1024px) {
    #visitFilterPanel form {
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) !important;
    }
}
@media (max-width: 900px) {
    .map-modal-body {
        grid-template-columns: 1fr !important;
    }
    .map-modal-canvas-pane {
        min-height: 300px;
    }
    .map-modal-details-pane {
        border-left: none !important;
        border-top: 1px solid #E2E8F0 !important;
    }
}

/* Table and Card Enhancements - Clean Bordered Enterprise Grid */
.visits-table-card {
    border-radius: 2px;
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

                @php
                    $hasVisitFilters = request()->hasAny(['search', 'distributor_id', 'geofence', 'from_date', 'to_date']);
                @endphp
                <!-- Filter Toggle Button -->
                <button
                    type="button"
                    class="btn btn-sm {{ $hasVisitFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="filterToggleBtn"
                    aria-expanded="{{ $hasVisitFilters ? 'true' : 'false' }}"
                    aria-controls="visitFilterPanel"
                    title="Toggle Filter Options"
                    onclick="toggleVisitFilterPanel()"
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
<div class="content-container" style="padding-top:0;">
    @php
        $hasVisitFilters = request()->hasAny(['search', 'distributor_id', 'geofence', 'from_date', 'to_date']);
    @endphp

    <!-- Master-Style Collapsible Filter Panel -->
    <div id="visitFilterPanel"
         class="vm-collapse-panel vm-filter-panel {{ $hasVisitFilters ? 'is-open' : '' }}"
         style="{{ $hasVisitFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Distributor Visits</span>
                <button type="button" onclick="toggleVisitFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('visits.index') }}" style="display:grid;grid-template-columns:minmax(220px, 2fr) repeat(2, minmax(145px, 1fr)) repeat(2, minmax(135px, 1fr)) auto;gap:10px;align-items:center;">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div style="position:relative;">
                    <input
                        type="search"
                        name="search"
                        id="visitSearchInput"
                        autocomplete="off"
                        class="vm-input"
                        placeholder="Search shop, agent, code, phone, city..."
                        aria-label="Search Visits"
                        value="{{ request('search') }}"
                    >
                    <div id="visitSearchSuggestions" class="vm-autocomplete-menu"></div>
                </div>

                @php
                    $selectedDistObj = request('distributor_id') ? $distributors->firstWhere('id', (int) request('distributor_id')) : null;
                    $selectedDistLabel = $selectedDistObj ? ($selectedDistObj->name . ' (' . ($selectedDistObj->distributor_code ?? 'RD-AREA') . ')') : '';
                @endphp
                <div style="position:relative;">
                    <input type="hidden" name="distributor_id" id="visitDistIdInput" value="{{ request('distributor_id') }}">
                    <input
                        type="search"
                        id="visitDistSearchInput"
                        autocomplete="off"
                        class="vm-input"
                        placeholder="All Distributors"
                        aria-label="Filter by Distributor"
                        value="{{ $selectedDistLabel }}"
                    >
                    <div id="visitDistMenu" class="vm-autocomplete-menu"></div>
                </div>

                <select name="geofence" aria-label="Location" class="vm-input">
                    <option value="">All Locations</option>
                    <option value="green" {{ request('geofence') === 'green' ? 'selected' : '' }}>Within Area (Green)</option>
                    <option value="yellow" {{ request('geofence') === 'yellow' ? 'selected' : '' }}>Outside Area (Yellow)</option>
                </select>

                <input type="date" name="from_date" title="From Date" aria-label="From Date" value="{{ request('from_date') }}" class="vm-input">
                <input type="date" name="to_date" title="To Date" aria-label="To Date" value="{{ request('to_date') }}" class="vm-input">

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply Filter</span>
                    </button>
                    @if ($hasVisitFilters)
                        <a href="{{ route('visits.index', ['tab' => $tab]) }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>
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
                        <th>Photos</th>
                        <th style="min-width:130px;">Status</th>
                        <th style="text-align:center;min-width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="visitsTableBody">
                    @include('visits._rows')
                </tbody>
                <tbody id="visitsSkeletonRows" style="display:none;">
                    @for ($s = 0; $s < 3; $s++)
                        <tr>
                            <td style="text-align:center;"><div class="visit-skeleton-bar" style="width:20px;margin:auto;"></div></td>
                            <td>
                                <div class="visit-skeleton-bar" style="width:150px;margin-bottom:6px;"></div>
                                <div class="visit-skeleton-bar" style="width:190px;height:10px;"></div>
                            </td>
                            <td>
                                <div class="visit-skeleton-bar" style="width:110px;margin-bottom:6px;"></div>
                                <div class="visit-skeleton-bar" style="width:90px;height:10px;"></div>
                            </td>
                            <td>
                                <div class="visit-skeleton-bar" style="width:120px;margin-bottom:6px;"></div>
                                <div class="visit-skeleton-bar" style="width:80px;height:10px;"></div>
                            </td>
                            <td><div class="visit-skeleton-bar" style="width:90px;height:36px;"></div></td>
                            <td><div class="visit-skeleton-bar" style="width:95px;height:24px;"></div></td>
                            <td><div class="visit-skeleton-bar" style="width:100px;height:28px;margin:auto;"></div></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div style="padding:12px 18px;border-top:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#64748B;background:#F8FAFC;">
            <div>Showing <strong id="visitsLoadedCount">{{ $visits->count() }}</strong> of <strong>{{ $visits->total() }}</strong> visits</div>
            <div id="visitsAllLoadedMsg" style="{{ $visits->hasMorePages() ? 'display:none;' : 'display:block;' }}">All visits loaded</div>
        </div>
        <div id="visitsScrollSentinel" style="height:1px;width:100%;"></div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: INTERACTIVE GEOFENCE TERRITORY LIVE MAP (SPLIT-VIEW) -->
<!-- ========================================================= -->
<div id="geofenceMapModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);z-index:9999;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);">
    <div class="map-modal-dialog">
        <!-- Modal Header (Clean Map Only) -->
        <div style="padding:12px 18px;background:#0F172A;color:#FFFFFF;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #1E293B;">
            <div>
                <div style="font-weight:800;font-size:15px;color:#FFFFFF;display:flex;align-items:center;gap:8px;">
                    <span id="modalMapHeaderTitle">Territory Map</span>
                </div>
                <div style="font-size:11.5px;color:#94A3B8;margin-top:1px;" id="modalMapHeaderSubtitle">
                    Distributor Drawn Area &amp; Visit Marker
                </div>
            </div>

            <!-- Visit Selector & Close Button -->
            <div style="display:flex;align-items:center;gap:10px;">
                <select id="mapVisitSelector" aria-label="Select Visit" onchange="onMapVisitSelected(this.value)" style="background:#1E293B;color:#FFFFFF;border:1px solid #334155;border-radius:2px;padding:6px 10px;font-size:12px;font-weight:700;outline:none;">
                    <!-- Populated dynamically via JS -->
                </select>

                <button type="button" onclick="closeGeofenceMapModal()" style="background:rgba(255,255,255,0.1);border:none;width:30px;height:30px;border-radius:2px;color:#FFFFFF;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;" title="Close Map">
                    &times;
                </button>
            </div>
        </div>

        <!-- Modal Body (Full-Width Google Map Only) -->
        <div class="map-modal-body">
            <!-- Interactive Google Map Canvas -->
            <div class="map-modal-canvas-pane">
                <div id="geofenceMapCanvas" style="width:100%;height:100%;"></div>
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

        L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            attribution: '&copy; Google Maps',
            maxZoom: 20,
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
    }

    if (polygonPoints.length >= 3) {
        // Draw Clean Red Polygon Territory
        distributorPolygon = L.polygon(polygonPoints, {
            color: '#DC2626',
            weight: 2.2,
            fillColor: '#EF4444',
            fillOpacity: 0.14
        }).addTo(mapInstance);

        distributorBaseMarker = L.circleMarker([distLat, distLng], {
            radius: 6,
            color: '#FFFFFF',
            weight: 2,
            fillColor: '#0F172A',
            fillOpacity: 1
        }).addTo(mapInstance);
        distributorBaseMarker.bindTooltip((dist ? dist.name : 'Distributor') + ' (Hub)', { direction: 'top', offset: [0, -6] });

        return distributorPolygon;
    } else {
        distributorCircle = L.circle([distLat, distLng], {
            radius: radiusKm * 1000,
            color: '#DC2626',
            fillColor: '#EF4444',
            fillOpacity: 0.10,
            weight: 2,
            dashArray: '6, 6'
        }).addTo(mapInstance);

        distributorBaseMarker = L.circleMarker([distLat, distLng], {
            radius: 6,
            color: '#FFFFFF',
            weight: 2,
            fillColor: '#0F172A',
            fillOpacity: 1
        }).addTo(mapInstance);
        distributorBaseMarker.bindTooltip((dist ? dist.name : 'Distributor') + ' (' + radiusKm + ' km)', { direction: 'top', offset: [0, -6] });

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

    // 2. Blinking Yellow Visit Marker Dot
    var markerHtml = '<div class="pulsing-marker-wrapper marker-yellow" title="' + escapeHtml(visit.shop_name) + '">' +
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

    var popupContent = '<div style="font-size:12.5px;min-width:170px;">' +
        '<strong>' + escapeHtml(visit.shop_name) + '</strong><br>' +
        '<span style="color:#64748B;">Agent: ' + escapeHtml(visit.owner_name) + '</span><br>' +
        '<span style="font-size:11px;color:#64748B;">Distance: ' + (visit.distance_from_distributor_km || 0) + ' km</span>' +
    '</div>';
    visitMarker.bindPopup(popupContent);
    visitMarker.on('click', function() { updateDetailsPane(visit); });

    // 3. Fit Bounds to comfortably encompass territory and marker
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
    if (!document.getElementById('paneShopName')) return;
    document.getElementById('paneShopName').innerText = v.shop_name;
    document.getElementById('paneAgentCode').innerText = 'Code: ' + v.agent_code;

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

function toggleVisitFilterPanel(forceState) {
    const panel = document.getElementById('visitFilterPanel');
    const btn = document.getElementById('filterToggleBtn');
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

document.addEventListener('DOMContentLoaded', () => {
    const vInput = document.getElementById('visitSearchInput');
    const vMenu = document.getElementById('visitSearchSuggestions');
    let vTimer = null;

    if (vInput && vMenu) {
        vInput.addEventListener('input', () => {
            const q = vInput.value.trim();
            clearTimeout(vTimer);
            if (q.length < 1) {
                vMenu.style.display = 'none';
                vMenu.innerHTML = '';
                return;
            }
            vTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route("visits.index") }}?autocomplete=1&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    if (items.length === 0) {
                        vMenu.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No exact match — click Apply Filter for related search.</div>';
                        vMenu.style.display = 'block';
                        return;
                    }
                    vMenu.innerHTML = items.map((a) => {
                        const sub = [a.agent_code, a.owner_name, a.phone, a.city].filter(Boolean).join(' • ');
                        return '<div class="vm-autocomplete-item" data-pick="' + escapeHtml(a.shop_name) + '">' +
                            '<div><div style="font-weight:700;color:#0F172A;">' + escapeHtml(a.shop_name) + '</div>' +
                            (sub ? '<div style="font-size:11px;color:#64748B;">' + escapeHtml(sub) + '</div>' : '') +
                            '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                    }).join('');
                    vMenu.style.display = 'block';
                } catch (_) {}
            }, 200);
        });

        vMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.vm-autocomplete-item');
            if (!item) return;
            vInput.value = item.getAttribute('data-pick') || '';
            vMenu.style.display = 'none';
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#visitSearchInput') && !e.target.closest('#visitSearchSuggestions')) {
                vMenu.style.display = 'none';
            }
        });
    }

    // AJAX 10-Distributor Search Dropdown
    const dInput = document.getElementById('visitDistSearchInput');
    const dIdInput = document.getElementById('visitDistIdInput');
    const dMenu = document.getElementById('visitDistMenu');
    let dTimer = null;

    async function loadDistributorOptions(q) {
        if (!dMenu) return;
        try {
            const res = await fetch('{{ route("visits.index") }}?distributor_autocomplete=1&q=' + encodeURIComponent(q || ''), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];

            let html = '';
            if (items.length === 0) {
                html = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching distributor found — click Apply Filter for related search.</div>';
            } else {
                html = items.map((d) => {
                    const label = d.name + ' (' + (d.distributor_code || 'RD-AREA') + ')';
                    const sub = [d.distributor_code, d.city].filter(Boolean).join(' • ');
                    return '<div class="vm-autocomplete-item" data-dist-id="' + d.id + '" data-dist-label="' + escapeHtml(label) + '">' +
                        '<div><div style="font-weight:700;color:#0F172A;">' + escapeHtml(d.name) + '</div>' +
                        (sub ? '<div style="font-size:11px;color:#64748B;">' + escapeHtml(sub) + '</div>' : '') +
                        '</div><span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span></div>';
                }).join('');
            }
            dMenu.innerHTML = html;
            dMenu.style.display = 'block';
        } catch (_) {}
    }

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
            dTimer = setTimeout(() => loadDistributorOptions(q), 200);
        });
        dMenu.addEventListener('click', (e) => {
            const item = e.target.closest('.vm-autocomplete-item');
            if (!item) return;
            dIdInput.value = item.getAttribute('data-dist-id') || '';
            dInput.value = item.getAttribute('data-dist-label') || '';
            dMenu.style.display = 'none';
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#visitDistSearchInput') && !e.target.closest('#visitDistMenu')) {
                dMenu.style.display = 'none';
            }
        });
    }
    // Infinite Scroll with Skeleton Effect (20 per batch, works with & without filters)
    let visitsPage = 1;
    let visitsHasMore = {{ $visits->hasMorePages() ? 'true' : 'false' }};
    let visitsLoading = false;
    const visitsTbody = document.getElementById('visitsTableBody');
    const visitsSkeleton = document.getElementById('visitsSkeletonRows');
    const visitsSentinel = document.getElementById('visitsScrollSentinel');
    const visitsLoadedCountEl = document.getElementById('visitsLoadedCount');
    const visitsAllLoadedEl = document.getElementById('visitsAllLoadedMsg');

    async function loadMoreVisitsWithSkeleton() {
        if (!visitsHasMore || visitsLoading || !visitsTbody) return;
        visitsLoading = true;
        if (visitsSkeleton) visitsSkeleton.style.display = 'table-row-group';

        const nextPage = visitsPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(nextPage));
        url.searchParams.set('load_more', '1');

        try {
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data.html) {
                visitsTbody.insertAdjacentHTML('beforeend', data.html);
            }
            if (Array.isArray(data.visits_json)) {
                visitsDataset = visitsDataset.concat(data.visits_json);
            }
            visitsPage = nextPage;
            visitsHasMore = !!data.has_more;
            if (visitsLoadedCountEl) {
                visitsLoadedCountEl.textContent = String(visitsTbody.querySelectorAll('tr').length);
            }
            if (!visitsHasMore && visitsAllLoadedEl) {
                visitsAllLoadedEl.style.display = 'block';
            }
        } catch (_) {
        } finally {
            visitsLoading = false;
            if (visitsSkeleton) visitsSkeleton.style.display = 'none';
        }
    }

    if (visitsSentinel && 'IntersectionObserver' in window) {
        const vObserver = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && visitsHasMore && !visitsLoading) {
                loadMoreVisitsWithSkeleton();
            }
        }, { rootMargin: '220px' });
        vObserver.observe(visitsSentinel);
    }
});

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>'"]/g, function(tag) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' })[tag] || tag;
    });
}
</script>
@endpush
@endsection
