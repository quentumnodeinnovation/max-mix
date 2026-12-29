@extends('layouts.app')

@section('title', 'Distributors & Users')
@section('breadcrumb', 'Users & Account / Directory')
@section('page_title', 'Distributors & User Access')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
/* Sharp 2px border-radius across User List UI */
.main-content .card,
.main-content .stat-card,
.main-content .stat-icon,
.main-content .enterprise-table-card,
.main-content .table-wrap-bordered,
.main-content .table-action-btn,
.main-content .form-control,
.main-content .btn,
.main-content input,
.main-content select,
.profile-sub-toolbar .btn,
.um-filter-panel,
.um-filter-panel .form-control,
.um-filter-panel .filter-select,
.um-filter-panel .btn,
.um-filter-panel input,
.um-filter-panel select,
.filter-autocomplete-menu,
.action-modal-card,
.action-modal-card .btn,
.action-modal-card input,
.action-modal-card select,
.action-modal-card textarea,
.user-map-modal-dialog,
.user-map-modal-dialog .map-filter-chip,
.user-map-details-pane .btn {
    border-radius: 2px !important;
}
.user-map-details-pane {
    border-left: 1px solid #E2E8F0 !important;
}
.um-form-label {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 5px;
}
.um-input {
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
.um-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.um-collapse-panel {
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-bottom: 0;
    transform: translateY(-6px);
    pointer-events: none;
    transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
}
.um-collapse-panel.is-open {
    overflow: visible !important;
    opacity: 1;
    margin-bottom: 14px;
    transform: translateY(0);
    pointer-events: auto;
}
.main-content {
    padding-top: 12px !important;
}
.filter-autocomplete-menu {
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
.filter-autocomplete-item {
    padding: 8px 12px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
}
.filter-autocomplete-item:hover {
    background: #F8FAFC;
}
.filter-autocomplete-item:last-child {
    border-bottom: none;
}
.main-content .role-pill,
.main-content .status-badge,
.main-content .dist-code-badge,
.main-content .badge {
    border-radius: 3px !important;
}

/* Map Action Button */
.table-action-btn.action-map {
    background: #F0F9FF;
    border-color: #BAE6FD;
    color: #0284C7;
}
.table-action-btn.action-map:hover {
    background: #0284C7;
    border-color: #0284C7;
    color: #FFFFFF;
    box-shadow: 0 4px 10px rgba(2, 132, 199, 0.28);
}
.map-chip-btn {
    background: #EFF6FF;
    border: 1px solid #BFDBFE;
    color: #1D4ED8;
    font-size: 10px;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 2px;
    cursor: pointer;
    line-height: 1.3;
    transition: all 0.15s ease;
}
.map-chip-btn:hover {
    background: #1D4ED8;
    color: #FFFFFF;
    border-color: #1D4ED8;
}

/* Pulsing Status Dots for Leaflet Map */
.visit-dot-wrapper {
    position: relative;
    width: 26px;
    height: 26px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.visit-dot-wrapper .dot-pulse {
    position: absolute;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    pointer-events: none;
}
.visit-dot-wrapper .dot-core {
    position: absolute;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    border: 2px solid #FFFFFF;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
    z-index: 3;
}

/* Green Dot (Approved) */
.visit-dot-green .dot-core { background: #16A34A; }
.visit-dot-green .dot-pulse {
    background: rgba(22, 163, 74, 0.6);
    animation: pulseGreenAnim 1.4s infinite ease-out;
}

/* Yellow Dot (Pending) */
.visit-dot-yellow .dot-core { background: #EAB308; }
.visit-dot-yellow .dot-pulse {
    background: rgba(234, 179, 8, 0.7);
    animation: pulseYellowAnim 1.4s infinite ease-out;
}

/* Red Dot (Cancelled / Rejected) */
.visit-dot-red .dot-core { background: #DC2626; }
.visit-dot-red .dot-pulse {
    background: rgba(220, 38, 38, 0.65);
    animation: pulseRedAnim 1.4s infinite ease-out;
}

@keyframes pulseGreenAnim {
    0% { transform: scale(0.5); opacity: 1; box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.9); }
    70% { transform: scale(2.4); opacity: 0.15; box-shadow: 0 0 0 16px rgba(22, 163, 74, 0); }
    100% { transform: scale(2.8); opacity: 0; }
}
@keyframes pulseYellowAnim {
    0% { transform: scale(0.5); opacity: 1; box-shadow: 0 0 0 0 rgba(234, 179, 8, 0.95); }
    70% { transform: scale(2.4); opacity: 0.15; box-shadow: 0 0 0 16px rgba(234, 179, 8, 0); }
    100% { transform: scale(2.8); opacity: 0; }
}
@keyframes pulseRedAnim {
    0% { transform: scale(0.5); opacity: 1; box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.9); }
    70% { transform: scale(2.4); opacity: 0.15; box-shadow: 0 0 0 16px rgba(220, 38, 38, 0); }
    100% { transform: scale(2.8); opacity: 0; }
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

/* User Map Modal Dialog */
.user-map-modal-dialog {
    background: #FFFFFF;
    border-radius: 20px;
    width: 95vw;
    max-width: 1200px;
    height: 88vh;
    max-height: 850px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    overflow: hidden;
    animation: fadeIn 0.2s ease-out;
}
.user-map-modal-body {
    display: flex;
    flex: 1;
    overflow: hidden;
    position: relative;
}
.user-map-canvas-pane {
    flex: 1;
    position: relative;
    height: 100%;
}
.user-map-details-pane {
    width: 360px;
    background: #FFFFFF;
    border-left: 1px solid #E2E8F0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
@media (max-width: 900px) {
    .user-map-modal-body { flex-direction: column; }
    .user-map-details-pane { width: 100%; height: 260px; border-left: none; border-top: 1px solid #E2E8F0; }
}

.map-filter-chip {
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid #CBD5E1;
    background: #F8FAFC;
    color: #475569;
    transition: all 0.15s ease;
}
.map-filter-chip:hover {
    background: #E2E8F0;
}
.map-filter-chip.active {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}
.map-filter-chip.chip-green.active {
    background: #16A34A;
    color: #FFFFFF;
    border-color: #16A34A;
}
.map-filter-chip.chip-yellow.active {
    background: #D97706;
    color: #FFFFFF;
    border-color: #D97706;
}
.map-filter-chip.chip-red.active {
    background: #DC2626;
    color: #FFFFFF;
    border-color: #DC2626;
}
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="User Directory Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Distributors &amp; Users</h1>
            </div>

            <div class="profile-toolbar-right">
                @php
                    $hasUserFilters = request()->hasAny(['search', 'role', 'status', 'from_date', 'to_date']);
                @endphp
                <!-- Filter Toggle Button -->
                <button
                    type="button"
                    class="btn btn-sm {{ $hasUserFilters ? 'btn-primary' : 'btn-outline' }}"
                    id="filterToggleBtn"
                    onclick="toggleUserFilterPanel()"
                    aria-expanded="{{ $hasUserFilters ? 'true' : 'false' }}"
                    aria-controls="userFilterPanel"
                    title="Toggle Filter Options"
                    style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>

                @if (auth()->user()->isAdmin())
                    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        <span>Add New User</span>
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
    @php
        $hasUserFilters = request()->hasAny(['search', 'role', 'status', 'from_date', 'to_date']);
    @endphp

    <!-- Master-Style Collapsible Filter Panel -->
    <div id="userFilterPanel"
         class="um-collapse-panel um-filter-panel {{ $hasUserFilters ? 'is-open' : '' }}"
         style="{{ $hasUserFilters ? 'max-height:600px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Distributors &amp; Users</span>
                <button type="button" onclick="toggleUserFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('users.index') }}" id="usersFilterForm" style="display:grid;grid-template-columns:minmax(220px, 2fr) repeat(2, minmax(130px, 1fr)) repeat(2, minmax(135px, 1fr)) minmax(150px, 1fr) auto;gap:10px;align-items:center;">
                <div style="position:relative;">
                    <input
                        type="search"
                        name="search"
                        id="userSearchInput"
                        autocomplete="off"
                        class="um-input"
                        placeholder="Search name, RD code, district, phone..."
                        aria-label="Search Name / RD Code / District"
                        value="{{ request('search') }}"
                    >
                    <div id="userSearchSuggestions" class="filter-autocomplete-menu"></div>
                </div>

                <div>
                    <select id="userRoleFilter" name="role" aria-label="Role" class="um-input">
                        <option value="">All Roles</option>
                        <option value="distributor" {{ request('role') === 'distributor' ? 'selected' : '' }}>Distributor</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff</option>
                        <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>Customer</option>
                    </select>
                </div>

                <div>
                    <select id="userStatusFilter" name="status" aria-label="Status" class="um-input">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Verified &amp; Allowed</option>
                        <option value="pending_verify" {{ request('status') === 'pending_verify' ? 'selected' : '' }}>Pending Verification</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Blocked / Inactive</option>
                    </select>
                </div>

                <div>
                    <input type="date" id="userFromDate" name="from_date" title="From Date" aria-label="From Date" value="{{ request('from_date') }}" class="um-input">
                </div>

                <div>
                    <input type="date" id="userToDate" name="to_date" title="To Date" aria-label="To Date" value="{{ request('to_date') }}" class="um-input">
                </div>

                <div>
                    <select id="quickPresetSelect" aria-label="Quick Presets" class="um-input" onchange="if(this.value) window.location.href = this.value;">
                        <option value="{{ route('users.index') }}" {{ !request()->hasAny(['role', 'status']) ? 'selected' : '' }}>All Accounts</option>
                        <option value="{{ route('users.index', ['role' => 'distributor']) }}" {{ request('role') === 'distributor' && !request('status') ? 'selected' : '' }}>Distributors Only</option>
                        <option value="{{ route('users.index', ['status' => 'pending_verify']) }}" {{ request('status') === 'pending_verify' ? 'selected' : '' }}>Pending Verification</option>
                        <option value="{{ route('users.index', ['status' => 'active']) }}" {{ request('status') === 'active' ? 'selected' : '' }}>Verified &amp; Allowed</option>
                        <option value="{{ route('users.index', ['role' => 'admin']) }}" {{ request('role') === 'admin' ? 'selected' : '' }}>Admins</option>
                    </select>
                </div>

                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply Filter</span>
                    </button>
                    @if ($hasUserFilters)
                        <a href="{{ route('users.index') }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- <div class="grid-4">
        <div class="stat-card">
            <div><div class="stat-label">Total Accounts</div><div class="stat-value">{{ $summary['total'] }}</div></div>
            <div class="stat-icon purple">👥</div>
        </div>
        <div class="stat-card">
            <div><div class="stat-label">Distributors</div><div class="stat-value">{{ $summary['distributors'] }}</div></div>
            <div class="stat-icon orange">🚚</div>
        </div>
        <div class="stat-card">
            <div><div class="stat-label">Verified &amp; Allowed</div><div class="stat-value">{{ $summary['verified_distributors'] }}</div></div>
            <div class="stat-icon green">✓</div>
        </div>
        <div class="stat-card">
            <div><div class="stat-label">Admins</div><div class="stat-value">{{ $summary['admins'] }}</div></div>
            <div class="stat-icon blue">🛡️</div>
        </div>
    </div> -->

    <!-- Enterprise Bordered Table Card -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table" id="userAccountsTable">
                <thead>
                    <tr>
                        <th style="min-width:220px;">User / Distributor</th>
                        <th style="min-width:180px;">Login ID &amp; Territory</th>
                        <th style="min-width:120px;">Role</th>
                        <th style="min-width:140px;">Field Stats</th>
                        <th style="min-width:100px;">Stock Held</th>
                        <th style="min-width:160px;">Allow &amp; Verification</th>
                        <th style="text-align:right;min-width:180px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="userTableBody">
                    @include('users._rows')
                </tbody>
            </table>
        </div>

        <!-- Preload & Infinite Scroll Dynamic Footer -->
        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="loadedCount">{{ count($users) }}</strong> of <strong>{{ $users->total() }}</strong> accounts
            </div>

            <div class="table-preload-container" id="preloadControls">
                <div id="preloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 accounts...</span>
                </div>

                @if ($users->hasMorePages())
                    <button type="button" id="loadMoreBtn" class="btn btn-outline btn-sm load-more-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polyline points="7 13 12 18 17 13"/>
                            <polyline points="7 6 12 11 17 6"/>
                        </svg>
                        <span>Load More Accounts (+20)</span>
                    </button>
                @endif
            </div>

            <div id="allLoadedMsg" class="table-all-loaded-msg" style="{{ $users->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $users->total() }} accounts loaded &bull;</span>
            </div>
        </div>

        <!-- Scroll Sentinel Element for Scroll-Triggered Preload -->
        <div id="scrollSentinel" style="height: 1px; width: 100%;"></div>
    </div>

    <!-- Action Confirmation Modal Dialog -->
    <div class="action-modal-backdrop" id="actionConfirmModal" role="dialog" aria-modal="true" aria-labelledby="modalActionTitle" style="display:none;">
        <div class="action-modal-card">
            <button type="button" class="action-modal-close" id="modalCloseBtn" aria-label="Close dialog">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>

            <div class="action-modal-body">
                <div class="action-modal-icon-wrap" id="modalIconBox"></div>
                <div class="action-modal-content">
                    <h3 class="action-modal-title" id="modalActionTitle">Confirm Action</h3>
                    <div class="action-modal-user-pill">
                        <span id="modalTargetName">User</span>
                        <span id="modalTargetCode" class="font-mono"></span>
                    </div>
                    <p class="action-modal-desc" id="modalActionDesc">
                        Are you sure you want to proceed with this operation?
                    </p>
                    <div class="action-modal-warning-box" id="modalWarningBox" style="display:none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span id="modalWarningText"></span>
                    </div>

                    <!-- Password Generator Section (Visible for regenerate action) -->
                    <div id="modalPasswordSection" class="modal-password-section" style="display:none;">
                        <!-- Segmented Mode Control (Auto vs Custom) -->
                        <div class="modal-segmented-control" role="tablist">
                            <button type="button" class="segmented-tab active" id="tabAutoPassword" data-mode="auto">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                                </svg>
                                <span>Auto Generate</span>
                            </button>
                            <button type="button" class="segmented-tab" id="tabCustomPassword" data-mode="custom">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                                <span>Custom Password</span>
                            </button>
                        </div>

                        <!-- Panel 1: Auto Generate Mode -->
                        <div id="panelAutoPassword" class="password-mode-panel">
                            <div class="auto-password-card">
                                <div class="auto-password-preview">
                                    <span class="password-label">Preview Password:</span>
                                    <div class="password-value-row">
                                        <code id="previewGeneratedPassword" class="password-code-display">••••••••</code>
                                        <button type="button" class="btn-pass-action" id="btnRollNewPassword" title="Roll another random password">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <polyline points="23 4 23 10 17 10"/>
                                                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                                            </svg>
                                            <span>Roll New</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="auto-password-note">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"/>
                                        <line x1="12" y1="16" x2="12" y2="12"/>
                                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                                    </svg>
                                    <span>New password will be set for mobile app login.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 2: Custom Password Mode -->
                        <div id="panelCustomPassword" class="password-mode-panel" style="display:none;">
                            <div class="custom-password-field-group">
                                <label for="modalCustomPasswordInput" class="custom-password-label">
                                    Set Custom Password <span class="required-star">*</span>
                                </label>
                                <div class="input-icon-wrap password-wrap">
                                    <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                    </svg>
                                    <input
                                        type="password"
                                        id="modalCustomPasswordInput"
                                        class="form-control auth-input has-trailing"
                                        placeholder="Enter custom password (min 6 chars)"
                                        autocomplete="new-password"
                                    >
                                    <button type="button" class="password-toggle" id="toggleModalPasswordBtn" aria-label="Toggle password visibility">
                                        <svg data-eye-open width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg data-eye-closed width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                            <line x1="2" y1="2" x2="22" y2="22"/>
                                        </svg>
                                    </button>
                                </div>
                                <div id="customPasswordError" class="field-error" style="display:none;">
                                    Password must be at least 6 characters.
                                </div>
                                <div class="custom-password-helpers">
                                    <span class="custom-password-hint">Minimum 6 characters required</span>
                                    <button type="button" class="btn-suggest-pass" id="btnSuggestPassword">
                                        Suggest strong password
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="action-modal-footer">
                <button type="button" class="btn btn-outline btn-sm" id="modalCancelBtn">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="modalConfirmBtn">Confirm &amp; Proceed</button>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL: DISTRIBUTOR VISITS MAP WITH COLORED STATUS DOTS -->
    <!-- ========================================================= -->
    <div id="userVisitsMapModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);z-index:9999;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);">
        <div class="user-map-modal-dialog">
            <!-- Modal Header -->
            <div style="padding:12px 18px;background:#0F172A;color:#FFFFFF;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #1E293B;">
                <div>
                    <div style="font-weight:800;font-size:15px;color:#FFFFFF;display:flex;align-items:center;gap:8px;">
                        <span id="userMapHeaderTitle">Distributor Visits Map</span>
                        <span id="userMapDistCodeBadge" class="font-mono" style="display:inline-block;padding:2px 7px;border-radius:2px;font-size:11px;font-weight:700;background:#2563EB;color:#FFFFFF;">
                            RD-DIST-01
                        </span>
                    </div>
                    <div style="font-size:11.5px;color:#94A3B8;margin-top:2px;" id="userMapHeaderSubtitle">
                        Territory Boundary &amp; Market Visits
                    </div>
                </div>

                <!-- Status Filter Chips Toolbar -->
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <button type="button" class="map-filter-chip active" id="chipFilterAll" onclick="filterUserMapVisits('all')">
                        All (<span id="countMapAll">0</span>)
                    </button>
                    <button type="button" class="map-filter-chip chip-green" id="chipFilterGreen" onclick="filterUserMapVisits('green')" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:8px;height:8px;border-radius:999px;background:#16A34A;display:inline-block;"></span>
                        Approved (<span id="countMapApproved">0</span>)
                    </button>
                    <button type="button" class="map-filter-chip chip-yellow" id="chipFilterYellow" onclick="filterUserMapVisits('yellow')" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:8px;height:8px;border-radius:999px;background:#EAB308;display:inline-block;"></span>
                        Pending (<span id="countMapPending">0</span>)
                    </button>
                    <button type="button" class="map-filter-chip chip-red" id="chipFilterRed" onclick="filterUserMapVisits('red')" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:8px;height:8px;border-radius:999px;background:#DC2626;display:inline-block;"></span>
                        Cancel / Reject (<span id="countMapCancelled">0</span>)
                    </button>

                    <button type="button" onclick="closeUserVisitsMapModal()" style="background:rgba(255,255,255,0.1);border:none;width:30px;height:30px;border-radius:2px;color:#FFFFFF;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;margin-left:6px;" title="Close Map">
                        &times;
                    </button>
                </div>
            </div>

            <!-- Modal Body (Canvas + Details Pane) -->
            <div class="user-map-modal-body">
                <!-- Left: Interactive Leaflet Map Canvas -->
                <div class="user-map-canvas-pane">
                    <div id="userVisitsMapCanvas" style="width:100%;height:100%;"></div>
                </div>

                <!-- Right: Visit Details / Inspector Pane -->
                <div class="user-map-details-pane">
                    <div style="padding:14px 16px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;">
                        <div style="font-size:11px;font-weight:800;color:#64748B;text-transform:uppercase;letter-spacing:0.5px;">Selected Visit Details</div>
                        <div id="inspectorShopTitle" style="font-weight:800;font-size:15px;color:#0F172A;margin-top:2px;">Select a dot on map</div>
                        <div id="inspectorAgentSubtitle" style="font-size:12px;color:#64748B;margin-top:1px;">Click any visit marker to view info</div>
                    </div>

                    <div style="padding:16px;flex:1;overflow-y:auto;" id="inspectorDetailsContent">
                        <!-- Default placeholder -->
                        <div id="inspectorPlaceholder" style="text-align:center;padding:40px 12px;color:#94A3B8;">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="1.8" style="margin-bottom:8px;">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <div style="font-weight:700;color:#475569;font-size:13.5px;">Interactive Visit Map</div>
                            <p style="font-size:12px;margin-top:4px;color:#64748B;">
                                Click on any dot on the map to inspect shop details, GPS distance, and admin remarks.
                            </p>
                        </div>

                        <!-- Dynamic Card -->
                        <div id="inspectorCard" style="display:none;">
                            <div id="inspectorStatusBadge" style="display:inline-block;padding:4px 10px;border-radius:2px;border:1px solid transparent;font-size:11.5px;font-weight:800;margin-bottom:12px;">
                                Status
                            </div>

                            <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;font-size:12.5px;margin-bottom:12px;overflow:hidden;">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid #E2E8F0;">
                                    <span style="color:#64748B;font-weight:600;">Agent / Owner</span>
                                    <strong id="inspectorOwnerName" style="color:#0F172A;text-align:right;">-</strong>
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid #E2E8F0;background:#F8FAFC;">
                                    <span style="color:#64748B;font-weight:600;">Phone</span>
                                    <span id="inspectorPhone" style="font-weight:700;color:#0F172A;text-align:right;">-</span>
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid #E2E8F0;">
                                    <span style="color:#64748B;font-weight:600;">Distance from Base</span>
                                    <strong id="inspectorDistanceKm" style="color:#1D4ED8;text-align:right;">-</strong>
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid #E2E8F0;background:#F8FAFC;">
                                    <span style="color:#64748B;font-weight:600;">Date / Time</span>
                                    <span id="inspectorDateTime" style="color:#475569;text-align:right;">-</span>
                                </div>
                                <div style="padding:10px 12px;">
                                    <div style="color:#64748B;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:4px;">Address</div>
                                    <div id="inspectorAddress" style="color:#0F172A;font-weight:600;font-size:12px;line-height:1.4;">-</div>
                                </div>
                            </div>

                            <!-- Admin Remark Card (If any) -->
                            <div id="inspectorRemarkBox" style="display:none;background:#FFFBEB;border:1px solid #FCD34D;border-radius:2px;padding:10px 12px;margin-bottom:12px;">
                                <div style="font-weight:800;font-size:11.5px;color:#92400E;margin-bottom:4px;">Admin Remark</div>
                                <div id="inspectorRemarkText" style="font-size:12px;color:#78350F;line-height:1.4;font-weight:600;">-</div>
                            </div>

                            <!-- Action link -->
                            <div style="display:flex;gap:8px;">
                                <a id="inspectorVisitsLink" href="{{ route('visits.index') }}" class="btn btn-primary btn-sm" style="flex:1;text-align:center;padding:8px 12px;font-size:12px;border-radius:2px;">
                                    Open in Visits Table &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
// Distributor Visits Map Cache & State
var userVisitsCache = {};
var userMapInstance = null;
var userMapMarkers = [];
var userMapDistCircle = null;
var userMapBaseMarker = null;
var userMapPolygon = null;
var userMapPolygonMarkers = [];
var userMapDottedLines = [];
var userMapDistanceBadges = [];
var currentUserVisitsData = null;
var currentStatusFilter = 'all';

function openUserVisitsMapModal(userId, userName, userCode) {
    var modal = document.getElementById('userVisitsMapModal');
    modal.style.display = 'flex';
    document.getElementById('userMapHeaderTitle').innerText = (userName || 'Distributor') + ' — Visits Map';
    document.getElementById('userMapDistCodeBadge').innerText = userCode || 'DIST';

    initUserVisitsMap();

    // Check Cache or Fetch
    if (userVisitsCache[userId]) {
        renderUserVisitsOnMap(userVisitsCache[userId]);
    } else {
        fetch('/users/' + userId + '/visits-map')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    userVisitsCache[userId] = data;
                    renderUserVisitsOnMap(data);
                } else {
                    alert('Could not load distributor visits data.');
                }
            })
            .catch(function(err) {
                console.error(err);
                alert('Network error loading visits map.');
            });
    }
}

function closeUserVisitsMapModal() {
    document.getElementById('userVisitsMapModal').style.display = 'none';
}

function initUserVisitsMap() {
    if (!userMapInstance) {
        if (window.L && L.Icon && L.Icon.Default) {
            delete L.Icon.Default.prototype._getIconUrl;
            L.Icon.Default.mergeOptions({
                iconRetinaUrl: '/vendor/leaflet/images/marker-icon-2x.png',
                iconUrl: '/vendor/leaflet/images/marker-icon.png',
                shadowUrl: '/vendor/leaflet/images/marker-shadow.png',
            });
        }

        userMapInstance = L.map('userVisitsMapCanvas', {
            zoomControl: true,
            scrollWheelZoom: true,
        }).setView([26.9124, 75.7873], 10);

        L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            attribution: '&copy; Google Maps',
            maxZoom: 20,
        }).addTo(userMapInstance);
    }
}

function clearUserMapLayers() {
    userMapMarkers.forEach(function(m) { userMapInstance.removeLayer(m); });
    userMapMarkers = [];
    if (userMapDistCircle) { userMapInstance.removeLayer(userMapDistCircle); userMapDistCircle = null; }
    if (userMapBaseMarker) { userMapInstance.removeLayer(userMapBaseMarker); userMapBaseMarker = null; }
    if (userMapPolygon) { userMapInstance.removeLayer(userMapPolygon); userMapPolygon = null; }
    userMapPolygonMarkers.forEach(function(m) { userMapInstance.removeLayer(m); });
    userMapPolygonMarkers = [];
    userMapDottedLines.forEach(function(l) { userMapInstance.removeLayer(l); });
    userMapDottedLines = [];
    userMapDistanceBadges.forEach(function(b) { userMapInstance.removeLayer(b); });
    userMapDistanceBadges = [];
}

function renderUserVisitsOnMap(data) {
    currentUserVisitsData = data;
    currentStatusFilter = 'all';

    // Update filter counts
    document.getElementById('countMapAll').innerText = data.counts.total;
    document.getElementById('countMapApproved').innerText = data.counts.approved;
    document.getElementById('countMapPending').innerText = data.counts.pending;
    document.getElementById('countMapCancelled').innerText = data.counts.cancelled_or_rejected;

    // Reset filter chips
    document.querySelectorAll('.map-filter-chip').forEach(function(c) { c.classList.remove('active'); });
    document.getElementById('chipFilterAll').classList.add('active');

    // Reset inspector
    document.getElementById('inspectorPlaceholder').style.display = 'block';
    document.getElementById('inspectorCard').style.display = 'none';

    setTimeout(function() {
        if (userMapInstance) {
            userMapInstance.invalidateSize();
            plotVisitsWithFilter('all');
        }
    }, 180);
}

function filterUserMapVisits(filter) {
    currentStatusFilter = filter;
    document.querySelectorAll('.map-filter-chip').forEach(function(c) { c.classList.remove('active'); });
    if (filter === 'all') document.getElementById('chipFilterAll').classList.add('active');
    else if (filter === 'green') document.getElementById('chipFilterGreen').classList.add('active');
    else if (filter === 'yellow') document.getElementById('chipFilterYellow').classList.add('active');
    else if (filter === 'red') document.getElementById('chipFilterRed').classList.add('active');

    plotVisitsWithFilter(filter);
}

function plotVisitsWithFilter(filter) {
    if (!currentUserVisitsData || !userMapInstance) return;
    clearUserMapLayers();

    var u = currentUserVisitsData.user;
    var distLat = parseFloat(u.latitude);
    var distLng = parseFloat(u.longitude);
    var radiusKm = parseFloat(u.radius_km || 50);

    // 1. Check for custom coverage_polygon
    var rawPolygon = u.coverage_polygon;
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

    var hasPolygon = uniquePoints.length >= 3;

    if (hasPolygon) {
        // A. Draw Custom Red Polygon
        userMapPolygon = L.polygon(polygonPoints, {
            color: '#DC2626',
            weight: 2.2,
            fillColor: '#EF4444',
            fillOpacity: 0.14
        }).addTo(userMapInstance);

        // B. Clean Center Hub Dot (no cluttering pill/lines)
        userMapBaseMarker = L.circleMarker([distLat, distLng], {
            radius: 6,
            color: '#FFFFFF',
            weight: 2,
            fillColor: '#0F172A',
            fillOpacity: 1
        }).addTo(userMapInstance);
        userMapBaseMarker.bindTooltip(u.name + ' (Hub)', { direction: 'top', offset: [0, -6] });
        userMapBaseMarker.bindPopup('<strong>' + u.name + '</strong><br>' + (u.territory_name || '') + '<br>' + uniquePoints.length + '-Point Territory');

        // D. Update Legend to Red Polygon
        var legIcon = document.getElementById('userMapLegendBoundaryIcon');
        var legText = document.getElementById('userMapLegendBoundaryText');
        if (legIcon && legText) {
            legIcon.style.borderRadius = '3px';
            legIcon.style.background = 'rgba(239,68,68,0.25)';
            legIcon.style.border = '2px dashed #DC2626';
            legText.innerText = 'Distributor Territory (' + uniquePoints.length + '-Point Polygon)';
        }

        // E. Subtitle
        document.getElementById('userMapHeaderSubtitle').innerText =
            'Territory: ' + u.territory_name + ' • ' + uniquePoints.length + '-Point Custom Territory • Base: ' + distLat.toFixed(4) + ', ' + distLng.toFixed(4);

    } else {
        // Fallback: Circular Radius
        userMapDistCircle = L.circle([distLat, distLng], {
            radius: radiusKm * 1000,
            color: '#2563EB',
            fillColor: '#3B82F6',
            fillOpacity: 0.1,
            weight: 2,
            dashArray: '6, 6'
        }).addTo(userMapInstance);

        var basePinHtml = '<div class="distributor-base-pin">📍 ' + u.name + ' Base (' + radiusKm + 'km)</div>';
        var baseIcon = L.divIcon({
            className: 'user-base-custom-icon',
            html: basePinHtml,
            iconAnchor: [45, 12]
        });
        userMapBaseMarker = L.marker([distLat, distLng], { icon: baseIcon }).addTo(userMapInstance);
        userMapBaseMarker.bindPopup('<strong>' + u.name + ' Territory Base</strong><br>' + u.territory_name + '<br>Allowed Radius: ' + radiusKm + ' km');

        var legIcon = document.getElementById('userMapLegendBoundaryIcon');
        var legText = document.getElementById('userMapLegendBoundaryText');
        if (legIcon && legText) {
            legIcon.style.borderRadius = '50%';
            legIcon.style.background = '#3B82F6';
            legIcon.style.border = '1.5px dashed #1D4ED8';
            legText.innerText = 'Distributor Territory Boundary (Radius)';
        }

        document.getElementById('userMapHeaderSubtitle').innerText =
            'Territory: ' + u.territory_name + ' • Allowed Radius: ' + radiusKm + ' km • Base: ' + distLat.toFixed(4) + ', ' + distLng.toFixed(4);
    }

    var bounds = L.latLngBounds([distLat, distLng]);
    var visits = currentUserVisitsData.visits;

    if (filter !== 'all') {
        visits = visits.filter(function(v) { return v.dot_color === filter; });
    }

    visits.forEach(function(v) {
        var markerClass = 'visit-dot-' + v.dot_color; // green, yellow, red
        var dotHtml = '<div class="visit-dot-wrapper ' + markerClass + '" title="' + v.shop_name + ' (' + v.status.toUpperCase() + ')">' +
            '<span class="dot-pulse"></span>' +
            '<span class="dot-core"></span>' +
        '</div>';

        var icon = L.divIcon({
            className: 'custom-visit-dot-icon',
            html: dotHtml,
            iconSize: [26, 26],
            iconAnchor: [13, 13]
        });

        var marker = L.marker([v.latitude, v.longitude], { icon: icon }).addTo(userMapInstance);
        userMapMarkers.push(marker);

        var statusEmoji = v.dot_color === 'green' ? '🟢' : (v.dot_color === 'yellow' ? '🟡' : '🔴');
        var popupContent = '<div style="font-size:12.5px;min-width:180px;">' +
            '<strong>' + v.shop_name + '</strong><br>' +
            '<span style="color:#64748B;">Agent: ' + v.owner_name + ' (' + v.phone + ')</span><br>' +
            '<span style="font-weight:800;">' + statusEmoji + ' ' + v.status.toUpperCase() + '</span><br>' +
            '<span style="font-size:11px;color:#64748B;">Distance: ' + v.distance_km + ' km</span>' +
            (v.admin_remark ? '<div style="margin-top:4px;font-size:11px;color:#B91C1C;"><strong>Remark:</strong> ' + v.admin_remark + '</div>' : '') +
        '</div>';

        marker.bindPopup(popupContent);
        marker.on('click', function() {
            showVisitInInspector(v);
        });

        bounds.extend([v.latitude, v.longitude]);
    });

    // Fit camera to polygon/circle and visits
    var boundsToFit;
    if (hasPolygon && userMapPolygon) {
        boundsToFit = L.latLngBounds(userMapPolygon.getBounds()).extend([distLat, distLng]);
    } else if (userMapDistCircle) {
        boundsToFit = L.latLngBounds(userMapDistCircle.getBounds());
    } else {
        boundsToFit = L.latLngBounds([distLat, distLng]);
    }

    var localVisits = visits.filter(function(v) { return v.distance_km < 1000; });
    localVisits.forEach(function(v) {
        boundsToFit.extend([v.latitude, v.longitude]);
    });
    userMapInstance.fitBounds(boundsToFit.pad(0.12));
}

function showVisitInInspector(v) {
    document.getElementById('inspectorPlaceholder').style.display = 'none';
    var card = document.getElementById('inspectorCard');
    card.style.display = 'block';

    document.getElementById('inspectorShopTitle').innerText = v.shop_name;
    document.getElementById('inspectorAgentSubtitle').innerText = 'Code: ' + v.agent_code + ' • Agent: ' + v.owner_name;

    var badge = document.getElementById('inspectorStatusBadge');
    if (v.dot_color === 'green') {
        badge.style.background = '#DCFCE7';
        badge.style.borderColor = '#86EFAC';
        badge.style.color = '#15803D';
        badge.innerText = 'Approved Visit';
    } else if (v.dot_color === 'yellow') {
        badge.style.background = '#FEF3C7';
        badge.style.borderColor = '#FDE68A';
        badge.style.color = '#B45309';
        badge.innerText = 'Pending Visit';
    } else {
        badge.style.background = '#FEE2E2';
        badge.style.borderColor = '#FECACA';
        badge.style.color = '#B91C1C';
        badge.innerText = 'Cancelled / Rejected (' + v.status.toUpperCase() + ')';
    }

    document.getElementById('inspectorOwnerName').innerText = v.owner_name;
    document.getElementById('inspectorPhone').innerText = v.phone;
    document.getElementById('inspectorDistanceKm').innerText = v.distance_km + ' km ' + (v.is_within_geofence ? '(Inside Area)' : '(Outside Area)');
    document.getElementById('inspectorDateTime').innerText = v.created_at_human || '-';
    document.getElementById('inspectorAddress').innerText = v.address + (v.city ? ', ' + v.city : '');

    var remarkBox = document.getElementById('inspectorRemarkBox');
    if (v.admin_remark) {
        remarkBox.style.display = 'block';
        document.getElementById('inspectorRemarkText').innerText = v.admin_remark;
    } else {
        remarkBox.style.display = 'none';
    }

    document.getElementById('inspectorVisitsLink').href = '/visits?search=' + encodeURIComponent(v.shop_name);
}

    // Copy distributor credentials helper
    function copyDistCreds(id, pass) {
        const text = `REDYON Distributor App Credentials\nDistributor ID: ${id}\nPassword: ${pass}`;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Copied to clipboard:\n' + text);
            });
        } else {
            prompt('Copy Distributor Credentials:', text);
        }
    }

    function toggleUserFilterPanel(forceState) {
        const panel = document.getElementById('userFilterPanel');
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

        // Preload / Dynamic 10-Users Loader
        let currentPage = 1;
        let hasMore = {{ $users->hasMorePages() ? 'true' : 'false' }};
        let isLoading = false;
        const totalAccounts = {{ (int) $users->total() }};

        const loadMoreBtn = document.getElementById('loadMoreBtn');
        const preloadSpinner = document.getElementById('preloadSpinner');
        const userTableBody = document.getElementById('userTableBody');
        const loadedCount = document.getElementById('loadedCount');
        const allLoadedMsg = document.getElementById('allLoadedMsg');
        const scrollSentinel = document.getElementById('scrollSentinel');

        const loadNextBatch = async () => {
            if (!hasMore || isLoading) return;

            isLoading = true;
            if (loadMoreBtn) loadMoreBtn.style.display = 'none';
            if (preloadSpinner) preloadSpinner.style.display = 'inline-flex';

            const nextPage = currentPage + 1;
            const url = new URL(window.location.href);
            url.searchParams.set('page', nextPage);

            try {
                const response = await fetch(url.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) throw new Error('Network response was not ok');

                const data = await response.json();

                if (data.html) {
                    // Create temporary container to parse new rows
                    const temp = document.createElement('tbody');
                    temp.innerHTML = data.html;
                    const newRows = Array.from(temp.querySelectorAll('tr'));

                    newRows.forEach(row => {
                        row.classList.add('just-loaded');
                        userTableBody.appendChild(row);
                    });

                    currentPage = data.current_page;
                    hasMore = data.has_more;

                    const currentRowsCount = userTableBody.querySelectorAll('tr.user-table-row').length;
                    if (loadedCount) loadedCount.textContent = currentRowsCount;

                    if (!hasMore) {
                        if (loadMoreBtn) loadMoreBtn.remove();
                        if (allLoadedMsg) allLoadedMsg.style.display = 'flex';
                    } else {
                        if (loadMoreBtn) loadMoreBtn.style.display = 'inline-flex';
                    }
                }
            } catch (err) {
                console.error('Failed to preload users:', err);
                if (loadMoreBtn) loadMoreBtn.style.display = 'inline-flex';
            } finally {
                isLoading = false;
                if (preloadSpinner) preloadSpinner.style.display = 'none';
            }
        };

        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', loadNextBatch);
        }

        // Automatic scroll preload via IntersectionObserver
        if ('IntersectionObserver' in window && scrollSentinel) {
            const observer = new IntersectionObserver((entries) => {
                const [entry] = entries;
                if (entry.isIntersecting && hasMore && !isLoading) {
                    loadNextBatch();
                }
            }, {
                root: null,
                rootMargin: '250px',
                threshold: 0.1
            });

            observer.observe(scrollSentinel);
        }

        // Live Search Autocomplete (Name, RD Code, District, Phone)
        const searchInput = document.getElementById('userSearchInput');
        const suggestMenu = document.getElementById('userSearchSuggestions');
        let searchDebounce = null;

        function escSuggest(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        if (searchInput && suggestMenu) {
            searchInput.addEventListener('input', function () {
                const q = searchInput.value.trim();
                clearTimeout(searchDebounce);
                if (q.length < 1) {
                    suggestMenu.style.display = 'none';
                    suggestMenu.innerHTML = '';
                    return;
                }

                searchDebounce = setTimeout(async () => {
                    try {
                        const res = await fetch('{{ route("users.index") }}?autocomplete=1&q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await res.json();
                        const items = Array.isArray(data.items) ? data.items : [];
                        if (items.length === 0) {
                            suggestMenu.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No exact match — click Apply Filters for related search.</div>';
                            suggestMenu.style.display = 'block';
                            return;
                        }

                        suggestMenu.innerHTML = items.map((u) => {
                            const sub = [u.distributor_code, u.phone, u.district || u.city].filter(Boolean).join(' • ');
                            const pickVal = u.distributor_code || u.name;
                            return '<div class="filter-autocomplete-item" data-pick="' + escSuggest(pickVal) + '">' +
                                '<div><div style="font-weight:700;color:#0F172A;">' + escSuggest(u.name) + '</div>' +
                                (sub ? '<div style="font-size:11px;color:#64748B;">' + escSuggest(sub) + '</div>' : '') +
                                '</div>' +
                                '<span style="font-size:11px;font-weight:700;color:#2563EB;">Select</span>' +
                            '</div>';
                        }).join('');
                        suggestMenu.style.display = 'block';
                    } catch (_) {}
                }, 200);
            });

            suggestMenu.addEventListener('click', function (e) {
                const item = e.target.closest('.filter-autocomplete-item');
                if (!item) return;
                searchInput.value = item.getAttribute('data-pick') || '';
                suggestMenu.style.display = 'none';
            });

            document.addEventListener('click', function (e) {
                if (!e.target.closest('#userSearchInput') && !e.target.closest('#userSearchSuggestions')) {
                    suggestMenu.style.display = 'none';
                }
            });
        }

        // Action Confirmation Modal Controller
        const confirmModal = document.getElementById('actionConfirmModal');
        const modalCloseBtn = document.getElementById('modalCloseBtn');
        const modalCancelBtn = document.getElementById('modalCancelBtn');
        const modalConfirmBtn = document.getElementById('modalConfirmBtn');
        const modalTitle = document.getElementById('modalActionTitle');
        const modalDesc = document.getElementById('modalActionDesc');
        const modalTargetName = document.getElementById('modalTargetName');
        const modalTargetCode = document.getElementById('modalTargetCode');
        const modalIconBox = document.getElementById('modalIconBox');
        const modalWarningBox = document.getElementById('modalWarningBox');
        const modalWarningText = document.getElementById('modalWarningText');

        // Password Generator & Custom Mode Elements
        const modalPasswordSection = document.getElementById('modalPasswordSection');
        const tabAutoPassword = document.getElementById('tabAutoPassword');
        const tabCustomPassword = document.getElementById('tabCustomPassword');
        const panelAutoPassword = document.getElementById('panelAutoPassword');
        const panelCustomPassword = document.getElementById('panelCustomPassword');
        const previewGeneratedPassword = document.getElementById('previewGeneratedPassword');
        const btnRollNewPassword = document.getElementById('btnRollNewPassword');
        const modalCustomPasswordInput = document.getElementById('modalCustomPasswordInput');
        const toggleModalPasswordBtn = document.getElementById('toggleModalPasswordBtn');
        const customPasswordError = document.getElementById('customPasswordError');
        const btnSuggestPassword = document.getElementById('btnSuggestPassword');

        let activeTargetFormId = null;
        let activeActionType = null;
        let activePasswordMode = 'auto'; // 'auto' or 'custom'

        function generateSecureReadablePassword() {
            const prefixes = ['Redyon', 'Swift', 'Prime', 'Apex', 'Star', 'Vibe', 'Elite', 'Alpha', 'Pro', 'Max'];
            const specialChars = ['#', '@', '!'];
            const word = prefixes[Math.floor(Math.random() * prefixes.length)];
            const char = specialChars[Math.floor(Math.random() * specialChars.length)];
            const num = Math.floor(100 + Math.random() * 900);
            return `${word}${char}${num}`;
        }

        function resetPasswordSection() {
            activePasswordMode = 'auto';
            if (tabAutoPassword) tabAutoPassword.classList.add('active');
            if (tabCustomPassword) tabCustomPassword.classList.remove('active');
            if (panelAutoPassword) panelAutoPassword.style.display = 'block';
            if (panelCustomPassword) panelCustomPassword.style.display = 'none';

            if (previewGeneratedPassword) {
                previewGeneratedPassword.textContent = generateSecureReadablePassword();
            }
            if (modalCustomPasswordInput) {
                modalCustomPasswordInput.value = '';
                modalCustomPasswordInput.type = 'password';
                modalCustomPasswordInput.classList.remove('is-invalid');
            }
            if (customPasswordError) {
                customPasswordError.style.display = 'none';
            }
            if (toggleModalPasswordBtn) {
                const eyeOpen = toggleModalPasswordBtn.querySelector('[data-eye-open]');
                const eyeClosed = toggleModalPasswordBtn.querySelector('[data-eye-closed]');
                if (eyeOpen) eyeOpen.style.display = 'block';
                if (eyeClosed) eyeClosed.style.display = 'none';
            }
        }

        if (tabAutoPassword) {
            tabAutoPassword.addEventListener('click', () => {
                activePasswordMode = 'auto';
                tabAutoPassword.classList.add('active');
                tabCustomPassword.classList.remove('active');
                panelAutoPassword.style.display = 'block';
                panelCustomPassword.style.display = 'none';
                if (customPasswordError) customPasswordError.style.display = 'none';
                if (modalCustomPasswordInput) modalCustomPasswordInput.classList.remove('is-invalid');
            });
        }

        if (tabCustomPassword) {
            tabCustomPassword.addEventListener('click', () => {
                activePasswordMode = 'custom';
                tabCustomPassword.classList.add('active');
                tabAutoPassword.classList.remove('active');
                panelCustomPassword.style.display = 'block';
                panelAutoPassword.style.display = 'none';
                if (modalCustomPasswordInput) {
                    setTimeout(() => modalCustomPasswordInput.focus(), 50);
                }
            });
        }

        if (btnRollNewPassword) {
            btnRollNewPassword.addEventListener('click', () => {
                const svg = btnRollNewPassword.querySelector('svg');
                if (svg) {
                    svg.style.transform = 'rotate(360deg)';
                    setTimeout(() => svg.style.transform = 'none', 300);
                }
                if (previewGeneratedPassword) {
                    previewGeneratedPassword.textContent = generateSecureReadablePassword();
                }
            });
        }

        if (btnSuggestPassword) {
            btnSuggestPassword.addEventListener('click', () => {
                const pass = generateSecureReadablePassword();
                if (modalCustomPasswordInput) {
                    modalCustomPasswordInput.value = pass;
                    modalCustomPasswordInput.type = 'text';
                    modalCustomPasswordInput.classList.remove('is-invalid');
                    if (customPasswordError) customPasswordError.style.display = 'none';
                    if (toggleModalPasswordBtn) {
                        const eyeOpen = toggleModalPasswordBtn.querySelector('[data-eye-open]');
                        const eyeClosed = toggleModalPasswordBtn.querySelector('[data-eye-closed]');
                        if (eyeOpen) eyeOpen.style.display = 'none';
                        if (eyeClosed) eyeClosed.style.display = 'block';
                    }
                }
            });
        }

        if (toggleModalPasswordBtn && modalCustomPasswordInput) {
            toggleModalPasswordBtn.addEventListener('click', () => {
                const isPassword = modalCustomPasswordInput.type === 'password';
                modalCustomPasswordInput.type = isPassword ? 'text' : 'password';
                const eyeOpen = toggleModalPasswordBtn.querySelector('[data-eye-open]');
                const eyeClosed = toggleModalPasswordBtn.querySelector('[data-eye-closed]');
                if (eyeOpen) eyeOpen.style.display = isPassword ? 'none' : 'block';
                if (eyeClosed) eyeClosed.style.display = isPassword ? 'block' : 'none';
            });
        }

        if (modalCustomPasswordInput) {
            modalCustomPasswordInput.addEventListener('input', () => {
                if (modalCustomPasswordInput.value.trim().length >= 6) {
                    modalCustomPasswordInput.classList.remove('is-invalid');
                    if (customPasswordError) customPasswordError.style.display = 'none';
                }
            });
        }

        const actionConfigs = {
            regenerate: {
                title: 'Change Password',
                desc: 'Set a new login password for this distributor.',
                warning: 'Old password will stop working after update.',
                iconClass: 'icon-purple',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
                btnText: 'Update Password',
                btnClass: 'btn btn-primary btn-sm'
            },
            delete: {
                title: 'Delete Account Permanently?',
                desc: 'Are you sure you want to delete this account? All personal details, shop assignments, and user records will be deleted from the database.',
                warning: 'This action is irreversible and cannot be undone. Please proceed with caution.',
                iconClass: 'icon-red',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>',
                btnText: 'Yes, Delete Account',
                btnClass: 'btn btn-danger btn-sm'
            },
            verify: {
                title: 'Verify & Allow Distributor?',
                desc: 'Approving this distributor marks their KYC profile and documents as verified, authorizing them to log into the mobile app and start field operations.',
                warning: 'The distributor will receive full operating clearance once verified.',
                iconClass: 'icon-green',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
                btnText: 'Verify & Allow',
                btnClass: 'btn btn-primary btn-sm'
            },
            unverify: {
                title: 'Revoke Verification?',
                desc: 'Are you sure you want to revoke verification for this account? The user will be marked as unverified pending re-verification.',
                warning: 'Distributor may be restricted from submitting new orders until re-verified.',
                iconClass: 'icon-amber',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="9.5" y1="9" x2="14.5" y2="14"/><line x1="14.5" y1="9" x2="9.5" y2="14"/></svg>',
                btnText: 'Revoke Verification',
                btnClass: 'btn btn-warning btn-sm'
            },
            block: {
                title: 'Block Account Access?',
                desc: 'This will instantly suspend the user account. Their active mobile app and web sessions will be terminated.',
                warning: 'The user will not be able to log in or sync orders until unblocked by an Admin.',
                iconClass: 'icon-orange',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>',
                btnText: 'Block User',
                btnClass: 'btn btn-danger btn-sm'
            },
            allow: {
                title: 'Restore Account Access?',
                desc: 'This will reactivate this user account and restore full access to log in and sync field operations.',
                warning: null,
                iconClass: 'icon-green',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>',
                btnText: 'Restore Access',
                btnClass: 'btn btn-primary btn-sm'
            }
        };

        const closeActionModal = () => {
            if (!confirmModal || confirmModal.style.display === 'none') return;
            confirmModal.classList.remove('is-active');
            confirmModal.classList.add('is-closing');
            setTimeout(() => {
                confirmModal.style.display = 'none';
                confirmModal.classList.remove('is-closing');
                activeTargetFormId = null;
                activeActionType = null;
            }, 220);
        };

        const openActionModal = (actionType, formId, userName, userCode) => {
            activeActionType = actionType;
            activeTargetFormId = formId;

            const config = actionConfigs[actionType] || {
                title: 'Confirm Operation',
                desc: 'Are you sure you want to proceed with this action?',
                warning: null,
                iconClass: 'icon-amber',
                iconSvg: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
                btnText: 'Confirm',
                btnClass: 'btn btn-primary btn-sm'
            };

            if (modalTitle) modalTitle.textContent = config.title;
            if (modalDesc) modalDesc.textContent = config.desc;
            if (modalTargetName) modalTargetName.textContent = userName || 'User Account';
            if (modalTargetCode) modalTargetCode.textContent = userCode ? `(${userCode})` : '';

            if (modalIconBox) {
                modalIconBox.className = `action-modal-icon-wrap ${config.iconClass}`;
                modalIconBox.innerHTML = config.iconSvg;
            }

            if (modalWarningBox && modalWarningText) {
                if (config.warning) {
                    modalWarningText.textContent = config.warning;
                    modalWarningBox.style.display = 'flex';
                } else {
                    modalWarningBox.style.display = 'none';
                }
            }

            // Setup or hide password section
            if (actionType === 'regenerate') {
                if (modalPasswordSection) modalPasswordSection.style.display = 'block';
                resetPasswordSection();
            } else {
                if (modalPasswordSection) modalPasswordSection.style.display = 'none';
            }

            if (modalConfirmBtn) {
                modalConfirmBtn.className = config.btnClass;
                modalConfirmBtn.textContent = config.btnText;
                modalConfirmBtn.disabled = false;
            }

            confirmModal.style.display = 'flex';
            void confirmModal.offsetWidth; // Force reflow
            confirmModal.classList.add('is-active');
        };

        // Event delegation for table action buttons (supports dynamic preloaded rows)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-open-confirm-modal]');
            if (!btn) return;
            e.preventDefault();

            const action = btn.dataset.action;
            const formId = btn.dataset.formId;
            const userName = btn.dataset.userName;
            const userCode = btn.dataset.userCode;

            openActionModal(action, formId, userName, userCode);
        });

        if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeActionModal);
        if (modalCancelBtn) modalCancelBtn.addEventListener('click', closeActionModal);

        if (confirmModal) {
            confirmModal.addEventListener('click', (e) => {
                if (e.target === confirmModal) {
                    closeActionModal();
                }
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && confirmModal && confirmModal.classList.contains('is-active')) {
                closeActionModal();
            }
        });

        function showUsersToast(msg, isError = false) {
            if (typeof window.showToast === 'function') {
                window.showToast(msg, isError ? 'error' : 'success');
                return;
            }
            const t = document.createElement('div');
            t.style.cssText = 'position:fixed;top:20px;right:20px;z-index:10050;padding:12px 16px;border-radius:2px;font-size:13px;font-weight:600;box-shadow:0 10px 25px rgba(15,23,42,0.22);background:' + (isError ? '#FEF2F2' : '#0F172A') + ';color:' + (isError ? '#991B1B' : '#FFFFFF') + ';border-left:4px solid ' + (isError ? '#DC2626' : '#16A34A') + ';';
            t.textContent = msg;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3500);
        }

        if (modalConfirmBtn) {
            modalConfirmBtn.addEventListener('click', async () => {
                if (!activeTargetFormId) return;
                const targetForm = document.getElementById(activeTargetFormId);
                if (!targetForm) return;

                if (activeActionType === 'regenerate') {
                    let passwordToUse = '';
                    if (activePasswordMode === 'custom') {
                        const customPass = (modalCustomPasswordInput.value || '').trim();
                        if (customPass.length < 6) {
                            if (customPasswordError) customPasswordError.style.display = 'flex';
                            modalCustomPasswordInput.classList.add('is-invalid');
                            modalCustomPasswordInput.focus();
                            modalCustomPasswordInput.classList.remove('field-shake');
                            void modalCustomPasswordInput.offsetWidth;
                            modalCustomPasswordInput.classList.add('field-shake');
                            setTimeout(() => modalCustomPasswordInput.classList.remove('field-shake'), 400);
                            return;
                        }
                        passwordToUse = customPass;
                    } else {
                        passwordToUse = previewGeneratedPassword.textContent.trim();
                    }

                    let passInput = targetForm.querySelector('input[name="custom_password"]');
                    if (!passInput) {
                        passInput = document.createElement('input');
                        passInput.type = 'hidden';
                        passInput.name = 'custom_password';
                        targetForm.appendChild(passInput);
                    }
                    passInput.value = passwordToUse;
                }

                modalConfirmBtn.disabled = true;
                modalConfirmBtn.textContent = 'Processing...';

                try {
                    const res = await fetch(targetForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new FormData(targetForm)
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        showUsersToast(data?.message || 'Action failed.', true);
                        modalConfirmBtn.disabled = false;
                        return;
                    }

                    closeActionModal();
                    showUsersToast(data?.message || 'Updated successfully.');

                    // Refresh only the filtered table body so active filters stay intact
                    const pageRes = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const pageHtml = await pageRes.text();
                    const doc = new DOMParser().parseFromString(pageHtml, 'text/html');
                    const newBody = doc.getElementById('userTableBody');
                    const curBody = document.getElementById('userTableBody');
                    if (newBody && curBody) {
                        curBody.innerHTML = newBody.innerHTML;
                    }
                } catch (err) {
                    showUsersToast('Network error while saving.', true);
                    modalConfirmBtn.disabled = false;
                }
            });
        }
    });
</script>

<!-- Set Sales Target Modal -->
<div class="action-modal-backdrop" id="targetSetModal" role="dialog" aria-modal="true" style="display:none;">
    <div class="action-modal-card" style="max-width:440px;">
        <button type="button" class="action-modal-close" id="targetModalCloseBtn" aria-label="Close dialog">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="18" y1="6" x2="6" y2="18"/>
                <line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
        <form id="targetSetForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <div class="action-modal-body" style="flex-direction:column; gap:12px;">
                <div>
                    <h3 class="action-modal-title" style="margin-bottom:6px;">Set Sales Target</h3>
                    <div class="action-modal-user-pill">
                        <span id="targetModalUserName">Distributor</span>
                        <span id="targetModalUserCode" class="font-mono"></span>
                    </div>
                </div>
                <div>
                    <label for="salesTargetInput" style="display:block; font-size:12px; font-weight:600; color:#475569; margin-bottom:6px;">
                        Sales Target Amount (₹)
                    </label>
                    <input
                        type="number"
                        step="1"
                        min="0"
                        name="sales_target"
                        id="salesTargetInput"
                        class="form-control"
                        placeholder="e.g. 1000000"
                        required
                        style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; font-size:14px;"
                    >
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="btn btn-outline btn-sm target-preset-btn" data-amount="100000">₹1,00,000</button>
                    <button type="button" class="btn btn-outline btn-sm target-preset-btn" data-amount="500000">₹5,00,000</button>
                    <button type="button" class="btn btn-outline btn-sm target-preset-btn" data-amount="1000000">₹10,00,000</button>
                    <button type="button" class="btn btn-outline btn-sm target-preset-btn" data-amount="2500000">₹25,00,000</button>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:8px;">
                    <button type="button" class="btn btn-outline" id="targetModalCancelBtn">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Target</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const targetModal = document.getElementById('targetSetModal');
        const targetForm = document.getElementById('targetSetForm');
        const targetInput = document.getElementById('salesTargetInput');
        const targetUserName = document.getElementById('targetModalUserName');
        const targetUserCode = document.getElementById('targetModalUserCode');
        const closeBtn = document.getElementById('targetModalCloseBtn');
        const cancelBtn = document.getElementById('targetModalCancelBtn');

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-open-target-modal]');
            if (!btn) return;
            targetForm.action = btn.getAttribute('data-action-url') || '';
            targetUserName.textContent = btn.getAttribute('data-user-name') || 'Distributor';
            targetUserCode.textContent = btn.getAttribute('data-user-code') || '';
            const cur = parseFloat(btn.getAttribute('data-current-target') || '0');
            targetInput.value = cur > 0 ? Math.round(cur) : '';
            targetModal.style.display = 'flex';
            setTimeout(() => targetInput.focus(), 80);
        });

        document.querySelectorAll('.target-preset-btn').forEach(function (preset) {
            preset.addEventListener('click', function () {
                targetInput.value = preset.getAttribute('data-amount') || '0';
            });
        });

        function closeTargetModal() {
            targetModal.style.display = 'none';
        }
        if (closeBtn) closeBtn.addEventListener('click', closeTargetModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeTargetModal);
        if (targetModal) {
            targetModal.addEventListener('click', function (e) {
                if (e.target === targetModal) closeTargetModal();
            });
        }
    });
</script>
@endpush
