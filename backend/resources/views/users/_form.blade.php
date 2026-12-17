@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
/* Custom Radius Drag Knob on Map */
.custom-radius-handle {
    background: transparent;
    border: none;
}
.radius-drag-knob {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #EF4444;
    color: #FFFFFF;
    border: 3px solid #FFFFFF;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 800;
    cursor: grab;
    transition: transform 0.15s ease, background 0.15s ease;
}
.radius-drag-knob:active {
    cursor: grabbing;
    transform: scale(1.15);
    background: #DC2626;
}
.vertex-drag-knob {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #DC2626;
    color: #FFFFFF;
    border: 2.5px solid #FFFFFF;
    box-shadow: 0 3px 10px rgba(220, 38, 38, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 800;
    cursor: grab;
    transition: transform 0.15s ease, background 0.15s ease;
}
.vertex-drag-knob:hover {
    transform: scale(1.2);
    background: #B91C1C;
}
.vertex-drag-knob:active {
    cursor: grabbing;
    transform: scale(1.25);
}
.custom-pin-marker {
    background: transparent;
    border: none;
}
.pin-marker-core {
    width: 36px;
    height: 36px;
    border-radius: 50% 50% 50% 0;
    background: linear-gradient(135deg, #1E1B4B 0%, #312E81 100%);
    border: 3px solid #FFFFFF;
    transform: rotate(-45deg);
    box-shadow: 0 4px 14px rgba(30, 27, 75, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: grab;
}
.pin-marker-core::after {
    content: '';
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #EF4444;
    transform: rotate(45deg);
}
</style>
@endpush

<input type="hidden" name="remove_avatar" id="removeAvatarInput" value="0">
<input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;">

<!-- Hidden Coordinates Inputs (No manual latitude/longitude typing boxes!) -->
<input type="hidden" name="latitude" id="inputLatitude" value="{{ old('latitude', $user->latitude ?? 26.912400) }}">
<input type="hidden" name="longitude" id="inputLongitude" value="{{ old('longitude', $user->longitude ?? 75.787300) }}">
<input type="hidden" name="radius_km" id="radius_km" value="{{ old('radius_km', $user->radius_km ?? 0) }}">
<input type="hidden" name="assigned_radius_m" id="assigned_radius_m" value="{{ old('assigned_radius_m', $user->assigned_radius_m ?? 0) }}">
<input type="hidden" name="coverage_polygon" id="coverage_polygon_input" value="{{ old('coverage_polygon', is_array($user->coverage_polygon) ? json_encode($user->coverage_polygon) : ($user->coverage_polygon ?? '')) }}">

<!-- Draft Recovery Banner -->
<div id="draftAlertBanner" class="draft-alert-banner" style="display:none;margin-bottom:20px;">
    <div class="draft-alert-left">
        <span class="draft-alert-icon">📝</span>
        <div>
            <div class="draft-alert-title">Partially Filled Application Draft Found</div>
            <div class="draft-alert-sub">You have an unsaved application from <strong id="draftTimeSaved">recently</strong>. Would you like to resume?</div>
        </div>
    </div>
    <div class="draft-alert-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnRestoreDraft">
            Resume Draft
        </button>
        <button type="button" class="btn btn-ghost btn-sm" id="btnDiscardDraft" style="color:#64748B;">
            Discard
        </button>
    </div>
</div>

<div class="profile-layout-grid">
    <!-- Left Column: Multi-Step Wizard Content -->
    <div class="profile-main-stack">
        <!-- 4-Step Stepper Header Navigation -->
        <div class="wizard-stepper-card">
            <div class="wizard-stepper-nav" id="wizardStepperNav">
                <!-- Step 1 Nav -->
                <button type="button" class="wizard-step-item active" data-step-target="1" id="stepNavItem1" onclick="navigateToStep(1)">
                    <div class="wizard-step-node" id="stepNavNode1">1</div>
                    <div class="wizard-step-content">
                        <span class="wizard-step-label">Step 1</span>
                        <span class="wizard-step-title">Personal Details</span>
                    </div>
                </button>
                <div class="wizard-step-divider" id="stepNavDivider1"></div>

                <!-- Step 2 Nav -->
                <button type="button" class="wizard-step-item" data-step-target="2" id="stepNavItem2" onclick="navigateToStep(2)">
                    <div class="wizard-step-node" id="stepNavNode2">2</div>
                    <div class="wizard-step-content">
                        <span class="wizard-step-label">Step 2</span>
                        <span class="wizard-step-title">Location &amp; Coverage</span>
                    </div>
                </button>
                <div class="wizard-step-divider" id="stepNavDivider2"></div>

                <!-- Step 3 Nav -->
                <button type="button" class="wizard-step-item" data-step-target="3" id="stepNavItem3" onclick="navigateToStep(3)">
                    <div class="wizard-step-node" id="stepNavNode3">3</div>
                    <div class="wizard-step-content">
                        <span class="wizard-step-label">Step 3</span>
                        <span class="wizard-step-title">KYC Documents</span>
                    </div>
                </button>
                <div class="wizard-step-divider" id="stepNavDivider3"></div>

                <!-- Step 4 Nav -->
                <button type="button" class="wizard-step-item" data-step-target="4" id="stepNavItem4" onclick="navigateToStep(4)">
                    <div class="wizard-step-node" id="stepNavNode4">4</div>
                    <div class="wizard-step-content">
                        <span class="wizard-step-label">Step 4</span>
                        <span class="wizard-step-title">Security &amp; Review</span>
                    </div>
                </button>
            </div>
        </div>

        <!-- =========================================================================
             STEP 1: Personal Details
             ========================================================================= -->
        <div class="wizard-panel active" id="stepPanel1">
            <!-- Profile Photo Card -->
            <div class="clean-form-card" style="margin-bottom:20px;">
                <div class="clean-form-header">
                    <h2>Profile Photo</h2>
                    <span class="preview-live-badge" style="background:#F1F5F9;color:#475569;">Optional</span>
                </div>
                <div class="clean-form-body">
                    <div class="clean-avatar-row">
                        <div class="clean-avatar-frame" id="avatarFrameWrap" title="Click to upload photo">
                            <img
                                id="avatarPreviewImg"
                                src="{{ $user->avatarUrl() ?: '' }}"
                                alt="{{ $user->name ?: 'User' }}"
                                class="clean-avatar-img"
                                style="{{ $user->avatarUrl() ? '' : 'display:none;' }}"
                            >
                            <div id="dummyPhotoContainer" class="clean-avatar-dummy" style="{{ $user->avatarUrl() ? 'display:none;' : '' }}">
                                <span id="dummyInitials">{{ $user->exists ? $user->initials() : 'RD' }}</span>
                            </div>
                        </div>

                        <div class="clean-avatar-actions">
                            <div class="clean-avatar-btn-row">
                                <button type="button" class="btn btn-outline btn-sm" id="triggerUploadBtn">
                                    Upload Photo
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-sm"
                                    id="removeAvatarBtn"
                                    style="{{ $user->avatarUrl() ? 'color:#DC2626;' : 'display:none;color:#DC2626;' }}"
                                >
                                    Remove
                                </button>
                            </div>
                            <p class="clean-avatar-hint">JPG, PNG, WebP or GIF up to 2MB.</p>
                            <div id="avatarFileName" class="profile-upload-filename" style="display:none;font-size:11.5px;color:#0F172A;font-weight:600;"></div>
                            @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Personal Details Card -->
            <div class="clean-form-card">
                <div class="clean-form-header">
                    <h2>Personal Information</h2>
                    <span class="preview-live-badge" style="background:#FEF2F2;color:#DC2626;border-color:#FCA5A5;">Step 1 of 4</span>
                </div>
                <div class="clean-form-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name <span class="required-star">*</span></label>
                            <input id="name" type="text" name="name" class="form-control auth-input @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required placeholder="e.g. Ramesh Kumar">
                            @error('name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Email Address <span class="required-star">*</span></label>
                            <input id="email" type="email" name="email" class="form-control auth-input @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required placeholder="ramesh@example.com">
                            @error('email') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="phone" class="form-label">Phone / Mobile Number</label>
                            <input id="phone" type="text" name="phone" class="form-control auth-input @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="+91 9876543210">
                            @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="role" class="form-label">System Role <span class="required-star">*</span></label>
                            <select id="role" name="role" class="form-control auth-input" {{ ($isSelf ?? false) ? 'disabled' : '' }}>
                                @foreach ([
                                    'distributor' => 'Distributor (Field App)',
                                    'admin' => 'Admin (Full Control)',
                                    'staff' => 'Staff (Support / Ops)',
                                    'customer' => 'Customer / Partner',
                                ] as $value => $label)
                                    <option value="{{ $value }}" {{ old('role', $user->role ?? 'distributor') === $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($isSelf ?? false)
                                <input type="hidden" name="role" value="{{ $user->role }}">
                            @endif
                            @error('role') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="distributor_code" class="form-label">Distributor Code / Login ID</label>
                            <input id="distributor_code" type="text" name="distributor_code" class="form-control auth-input font-mono @error('distributor_code') is-invalid @enderror" value="{{ old('distributor_code', $user->distributor_code) }}" placeholder="Leave blank to auto-generate (e.g. RD-DIST-04)">
                            @error('distributor_code') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Wizard Step 1 Footer -->
            <div class="wizard-footer-actions">
                <div class="wizard-footer-left">
                    <a href="{{ route('users.index') }}" class="btn btn-outline">
                        Cancel
                    </a>
                </div>
                <div class="wizard-footer-right">
                    <button type="button" class="btn btn-outline" onclick="triggerManualDraftSave()">
                        💾 Save Draft
                    </button>
                    <button type="button" class="btn btn-primary" onclick="proceedToStep(2)">
                        Next: Location &amp; Coverage &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             STEP 2: Distribution Location & Coverage (With Interactive Custom Map)
             ========================================================================= -->
        <div class="wizard-panel" id="stepPanel2">
            <div class="clean-form-card" id="cardDistributionLocation">
                <div class="clean-form-header">
                    <h2>Distribution Location &amp; Coverage</h2>
                    <span class="preview-live-badge" style="background:#EEF2FF;color:#4338CA;border-color:#C7D2FE;">
                        Distribution Map Preview &bull; Step 2 of 4
                    </span>
                </div>
                <div class="clean-form-body">
                    <div class="form-grid">
                        <!-- PIN Code Input with Auto-Fetch Button -->
                        <div class="form-group">
                            <label for="pincode" class="form-label">Distribution PIN Code <span class="required-star">*</span></label>
                            <div class="pincode-fetch-wrap">
                                <input
                                    id="pincode"
                                    type="text"
                                    name="pincode"
                                    maxlength="6"
                                    class="form-control auth-input font-mono @error('pincode') is-invalid @enderror"
                                    value="{{ old('pincode', $user->pincode) }}"
                                    placeholder="e.g. 302001"
                                    autocomplete="postal-code"
                                >
                                <button type="button" class="btn btn-outline btn-sm pincode-fetch-btn" id="btnFetchPincode" title="Fetch city & post offices from Postal API">
                                    <span class="pincode-spinner" id="pincodeSpinner" style="display:none;"></span>
                                    <span id="pincodeBtnLabel">Fetch Area</span>
                                </button>
                            </div>
                            <div id="pincodeStatusMsg" class="pincode-status-hint" style="display:none;"></div>
                            @error('pincode') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <!-- City / Area Dropdown -->
                        <div class="form-group">
                            <label for="city_select" class="form-label">City / Post Office Area <span class="required-star">*</span></label>
                            <select id="city_select" name="city" class="form-control auth-input @error('city') is-invalid @enderror">
                                @if (! empty($user->city))
                                    <option value="{{ $user->city }}" selected>{{ $user->city }}</option>
                                @else
                                    <option value="">Enter 6-digit PIN code to load areas</option>
                                @endif
                            </select>
                            @error('city') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <!-- District -->
                        <div class="form-group">
                            <label for="district" class="form-label">District</label>
                            <input id="district" type="text" name="district" class="form-control auth-input @error('district') is-invalid @enderror" value="{{ old('district', $user->district) }}" placeholder="Auto-fetched (e.g. Jaipur)">
                            @error('district') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <!-- State -->
                        <div class="form-group">
                            <label for="state" class="form-label">State</label>
                            <input id="state" type="text" name="state" class="form-control auth-input @error('state') is-invalid @enderror" value="{{ old('state', $user->state) }}" placeholder="Auto-fetched (e.g. Rajasthan)">
                            @error('state') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <!-- Shop / Hub Name with Live Search Autocomplete -->
                        <div class="form-group position-relative" id="shopSearchGroup">
                            <label for="shop_name" class="form-label">
                                Shop / Distribution Hub Name
                                <span style="font-size:11px;font-weight:500;color:#64748B;">(Search shop / market)</span>
                            </label>
                            <div class="input-icon-wrap" style="position:relative;">
                                <input
                                    id="shop_name"
                                    type="text"
                                    name="shop_name"
                                    class="form-control auth-input @error('shop_name') is-invalid @enderror"
                                    value="{{ old('shop_name', $user->shop_name) }}"
                                    placeholder="e.g. Bapu Bazaar Fashion Hub or Urban Threadz"
                                    autocomplete="off"
                                >
                                <span class="shop-search-spinner" id="shopSearchSpinner" style="display:none;"></span>
                            </div>
                            <div id="shopSearchResults" class="shop-autocomplete-dropdown" style="display:none;"></div>
                            @error('shop_name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <!-- Assigned Territory Name -->
                        <div class="form-group">
                            <label for="territory_name" class="form-label">Assigned Territory / Region Name</label>
                            <input id="territory_name" type="text" name="territory_name" class="form-control auth-input @error('territory_name') is-invalid @enderror" value="{{ old('territory_name', $user->territory_name) }}" placeholder="e.g. Jaipur Central - 302001">
                            @error('territory_name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Shop Address Full Text -->
                    <div class="form-group" style="margin-top:14px;margin-bottom:18px;">
                        <label for="shop_address" class="form-label">Shop Address / Detailed Street Location</label>
                        <textarea id="shop_address" name="shop_address" rows="2" class="form-control auth-input @error('shop_address') is-invalid @enderror" style="height:auto;resize:vertical;" placeholder="e.g. Shop 10, Ground Floor, Bapu Bazaar, Jaipur, Rajasthan">{{ old('shop_address', $user->shop_address) }}</textarea>
                        @error('shop_address') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <!-- =========================================================================
                         CUSTOM TERRITORY BOUNDARY DRAWING (NO CIRCLE - FREEFORM AREA)
                         ========================================================================= -->
                    <div class="range-custom-box">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
                            <div>
                                <label class="form-label" style="margin-bottom:2px;font-size:14px;font-weight:800;color:#0F172A;display:flex;align-items:center;gap:6px;">
                                    <span>✏️</span>
                                    <span>Custom Freeform Territory Boundary (No Circle)</span>
                                </label>
                                <p style="font-size:12px;color:#64748B;margin:0;">
                                    Map par jaha jaha boundary chahiye waha click karein (e.g. Udaipur me alag-alag sides). <strong>Dotted Line</strong> center pin se har point ka distance batayegi.
                                </p>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="range-live-badge" id="liveKmBadge" style="background:#1E1B4B;color:#FFF;padding:6px 14px;border-radius:8px;font-size:13.5px;font-weight:800;">
                                    📍 Max Reach: <span id="zoneCardKm">{{ old('radius_km', $user->radius_km ?? 0) }}</span> KM
                                </div>
                                <span class="badge" id="boundaryPointsCountBadge" style="background:#EEF2FF;color:#4338CA;font-weight:800;padding:6px 12px;border-radius:8px;font-size:12.5px;">
                                    0 Points Added
                                </span>
                            </div>
                        </div>

                        <!-- Active Drawing Tools -->
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span style="font-size:12px;font-weight:700;color:#475569;">Tools:</span>
                            <button type="button" class="btn-draw-tool active" id="toolAddPoint" onclick="setDrawMode('draw_points')">
                                ✏️ Click to Add Boundary Points
                            </button>
                            <button type="button" class="btn-draw-tool" id="toolMovePin" onclick="setDrawMode('move_pin')">
                                📍 Move Main Pin
                            </button>
                            <button type="button" class="btn-draw-tool" id="btnUndoPoint" onclick="undoLastPoint()" title="Undo last clicked point">
                                ↩️ Undo Point
                            </button>
                            <button type="button" class="btn-draw-tool btn-tool-reset" onclick="clearAllBoundaryPoints()" title="Clear and re-draw area">
                                🔄 Clear / Re-draw Area
                            </button>
                        </div>
                    </div>

                    <!-- Map Search & Embedded Frame -->
                    <div style="margin-top:16px;">
                        <div class="map-search-bar-wrap position-relative" style="margin-bottom:8px;">
                            <div class="input-icon-wrap" style="position:relative;width:100%;">
                                <input
                                    type="text"
                                    id="mapPlaceSearchInput"
                                    class="form-control auth-input map-search-field"
                                    placeholder="🔍 Search shop, market, landmark or city to center map..."
                                    autocomplete="off"
                                >
                                <span class="shop-search-spinner" id="mapPlaceSpinner" style="display:none;"></span>
                            </div>
                            <div id="mapPlaceSearchResults" class="shop-autocomplete-dropdown" style="display:none;"></div>
                        </div>

                        <!-- Map Location Feedback Status Alert -->
                        <div id="mapLocationAlert" class="map-location-status" style="display:none;margin-bottom:8px;"></div>

                        <!-- Embedded Leaflet Map Frame -->
                        <div class="step-embedded-map" id="distributorMap"></div>

                        <!-- Map Controls Bar -->
                        <div class="map-controls-bar">
                            <div class="map-coords-badge">
                                <span>📍</span>
                                <span id="mapDisplayCoords">{{ number_format((float) old('latitude', $user->latitude ?? 26.9124), 5) }}, {{ number_format((float) old('longitude', $user->longitude ?? 75.7873), 5) }}</span>
                            </div>
                            <div class="map-action-btns">
                                <button type="button" class="btn btn-outline btn-xs" id="btnZoomIn" title="Zoom In (+)">
                                    <strong>+</strong>
                                </button>
                                <button type="button" class="btn btn-outline btn-xs" id="btnZoomOut" title="Zoom Out (-)">
                                    <strong>&minus;</strong>
                                </button>
                                <button type="button" class="btn btn-outline btn-xs" id="btnFitCircle" title="Fit Entire Coverage Zone in View">
                                    <span>Fit Area</span>
                                </button>
                                <button type="button" class="btn btn-outline btn-xs" id="btnMyCurrentGps" title="Set to My Device GPS">
                                    <span>GPS</span>
                                </button>
                            </div>
                        </div>

                        <!-- Map Hint -->
                        <div class="map-hint-text">
                            <strong>Interactive Controls:</strong> Click anywhere on map to drop territory boundary points &bull; Drag point knobs (1, 2, 3...) to reshape &bull; Drag center pin 📍 to move hub &bull; Dynamic dotted line shows exact distance in KM &bull; Wheel to zoom.
                        </div>
                    </div>

                    <!-- Coverage Visual Text Badge -->
                    <div class="distribution-coverage-card" id="coverageVisualCard" style="margin-top:14px;">
                        <div class="coverage-card-icon">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <circle cx="12" cy="12" r="3"/>
                                <line x1="12" y1="2" x2="12" y2="5"/>
                                <line x1="12" y1="19" x2="12" y2="22"/>
                                <line x1="2" y1="12" x2="5" y2="12"/>
                                <line x1="19" y1="12" x2="22" y2="12"/>
                            </svg>
                        </div>
                        <div class="coverage-card-details">
                            <div class="coverage-card-title">
                                Authorized Coverage: <strong><span id="zoneCardKmSub">{{ old('radius_km', $user->radius_km ?? 0) }}</span> KM Max Reach</strong>
                                <span class="coverage-meters-badge" id="zoneCardMeters">({{ number_format((int) old('assigned_radius_m', $user->assigned_radius_m ?? 0)) }} meters)</span>
                            </div>
                            <div class="coverage-card-text" id="zoneCardDescription">
                                Distributor is authorized within custom territory boundary up to <strong><span id="zoneCardKmText">{{ old('radius_km', $user->radius_km ?? 0) }}</span> km</strong> from <strong id="zoneCardLocationSub">{{ old('city', $user->city) ?: (old('district', $user->district) ?: 'selected hub') }}</strong>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Wizard Step 2 Footer -->
            <div class="wizard-footer-actions">
                <div class="wizard-footer-left">
                    <button type="button" class="btn btn-outline" onclick="proceedToStep(1, false)">
                        &larr; Back to Personal Details
                    </button>
                </div>
                <div class="wizard-footer-right">
                    <button type="button" class="btn btn-outline" onclick="triggerManualDraftSave()">
                        💾 Save Draft
                    </button>
                    <button type="button" class="btn btn-primary" onclick="proceedToStep(3)">
                        Next: KYC Documents &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             STEP 3: KYC & Identity Documents
             ========================================================================= -->
        <div class="wizard-panel" id="stepPanel3">
            <div class="clean-form-card">
                <div class="clean-form-header">
                    <h2>KYC &amp; Identity Verification Documents</h2>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span class="preview-live-badge" style="background:#FEF3C7;color:#D97706;border-color:#FDE68A;">Step 3 of 4</span>
                        <button type="button" class="btn btn-outline btn-sm" id="cloneDocBtn">
                            + Add Document
                        </button>
                    </div>
                </div>
                <div class="clean-form-body">
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:12px 14px;margin-bottom:16px;display:flex;align-items:center;gap:10px;">
                        <span style="font-size:18px;">📋</span>
                        <span style="font-size:12.5px;color:#475569;">
                            Please attach government-issued identity documents (Aadhaar, PAN, Trade License, or GST certificate) to verify distributor legitimacy.
                        </span>
                    </div>

                    @php
                        $existingDocs = is_array($user->documents) && count($user->documents) > 0
                            ? $user->documents
                            : [['type' => 'aadhaar', 'number' => '', 'file_path' => null, 'file_name' => null]];
                    @endphp

                    <div id="docsRepeaterContainer" style="display:flex;flex-direction:column;gap:14px;">
                        @foreach ($existingDocs as $index => $doc)
                            <div class="clean-doc-card doc-item-card" data-doc-index="{{ $index }}">
                                <div class="clean-doc-head">
                                    <span class="clean-doc-badge">Document #<span class="doc-num">{{ $index + 1 }}</span></span>
                                    <button type="button" class="table-action-btn action-delete doc-remove-btn" title="Remove this document" aria-label="Remove this document" style="{{ count($existingDocs) > 1 ? '' : 'display:none;' }}">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="form-grid">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label class="form-label">Document Type <span class="required-star">*</span></label>
                                        <select name="documents[{{ $index }}][type]" class="form-control auth-input doc-type-select">
                                            <option value="aadhaar" {{ ($doc['type'] ?? '') === 'aadhaar' ? 'selected' : '' }}>Aadhaar Card (UIDAI)</option>
                                            <option value="pan" {{ ($doc['type'] ?? '') === 'pan' ? 'selected' : '' }}>PAN Card (Income Tax)</option>
                                            <option value="gst" {{ ($doc['type'] ?? '') === 'gst' ? 'selected' : '' }}>GST Registration Certificate</option>
                                            <option value="trade_license" {{ ($doc['type'] ?? '') === 'trade_license' ? 'selected' : '' }}>Trade License / Shop Registration</option>
                                            <option value="driving_license" {{ ($doc['type'] ?? '') === 'driving_license' ? 'selected' : '' }}>Driving License (DL)</option>
                                            <option value="voter_id" {{ ($doc['type'] ?? '') === 'voter_id' ? 'selected' : '' }}>Voter ID Card (EPIC)</option>
                                            <option value="other" {{ ($doc['type'] ?? '') === 'other' ? 'selected' : '' }}>Other Supporting Document</option>
                                        </select>
                                    </div>

                                    <div class="form-group" style="margin-bottom:0;">
                                        <label class="form-label">Document Number / ID</label>
                                        <input type="text" name="documents[{{ $index }}][number]" class="form-control auth-input font-mono doc-number-input" value="{{ $doc['number'] ?? '' }}" placeholder="e.g. 1234 5678 9012">
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">Document File (PDF, PNG, JPG, WebP - max 5MB)</label>
                                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                        <input type="file" name="documents[{{ $index }}][file]" class="form-control auth-input" accept=".pdf,image/png,image/jpeg,image/webp" style="flex:1;min-width:200px;height:auto;padding:7px 10px;">
                                        @if (! empty($doc['file_path']))
                                            <input type="hidden" name="documents[{{ $index }}][existing_path]" value="{{ $doc['file_path'] }}">
                                            <input type="hidden" name="documents[{{ $index }}][existing_name]" value="{{ $doc['file_name'] ?? 'Attached Document' }}">
                                            <a href="{{ asset($doc['file_path']) }}" target="_blank" class="btn btn-outline btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <span>View Attached</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Wizard Step 3 Footer -->
            <div class="wizard-footer-actions">
                <div class="wizard-footer-left">
                    <button type="button" class="btn btn-outline" onclick="proceedToStep(2, false)">
                        &larr; Back to Location &amp; Coverage
                    </button>
                </div>
                <div class="wizard-footer-right">
                    <button type="button" class="btn btn-outline" onclick="triggerManualDraftSave()">
                        💾 Save Draft
                    </button>
                    <button type="button" class="btn btn-primary" onclick="proceedToStep(4)">
                        Next: Security &amp; Review &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             STEP 4: Security & Final Review & Submission
             ========================================================================= -->
        <div class="wizard-panel" id="stepPanel4">
            <!-- Security & Password Card -->
            <div class="clean-form-card" style="margin-bottom:20px;">
                <div class="clean-form-header">
                    <h2>Account Security &amp; Credentials</h2>
                    <span class="preview-live-badge" style="background:#ECFDF5;color:#059669;border-color:#A7F3D0;">Step 4 of 4 &bull; Final Step</span>
                </div>
                <div class="clean-form-body">
                    @if (! $user->exists)
                        <div style="margin-bottom:16px;">
                            <label class="checkbox-label" style="font-weight:600;color:#0F172A;">
                                <input type="checkbox" id="autoGenerateCreds" name="auto_generate_credentials" value="1" {{ old('auto_generate_credentials', '0') ? 'checked' : '' }}>
                                <span>Auto-generate strong password if left blank</span>
                            </label>
                        </div>
                    @endif

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="password" class="form-label">
                                {{ $user->exists ? 'New Password' : 'Password' }}
                            </label>
                            <div class="input-icon-wrap password-wrap">
                                <input id="password" type="password" name="password" class="form-control auth-input has-trailing @error('password') is-invalid @enderror" placeholder="{{ $user->exists ? 'Leave blank to keep current' : 'Min 6 characters' }}">
                                <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Toggle password visibility">
                                    <svg data-eye-open width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg data-eye-closed width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="password_confirmation" class="form-label">Confirm Password</label>
                            <div class="input-icon-wrap password-wrap">
                                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control auth-input has-trailing" placeholder="Repeat password">
                                <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-label="Toggle password visibility">
                                    <svg data-eye-open width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg data-eye-closed width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:14px;display:flex;gap:20px;flex-wrap:wrap;">
                        <label class="checkbox-label" style="font-weight:600;">
                            <input
                                type="checkbox"
                                id="isVerifiedCheck"
                                name="is_verified"
                                value="1"
                                {{ old('is_verified', $user->is_verified ?? true) ? 'checked' : '' }}
                                {{ ($isSelf ?? false) ? 'disabled' : '' }}
                            >
                            <span>Verified Account</span>
                        </label>

                        <label class="checkbox-label" style="font-weight:600;">
                            <input
                                type="checkbox"
                                id="isActiveCheck"
                                name="is_active"
                                value="1"
                                {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}
                                {{ ($isSelf ?? false) ? 'disabled' : '' }}
                            >
                            <span>Account Active</span>
                        </label>
                        @if ($isSelf ?? false)
                            <input type="hidden" name="is_active" value="1">
                            <input type="hidden" name="is_verified" value="1">
                        @endif
                    </div>
                </div>
            </div>

            <!-- Application Review Card (Full Summary before Submit) -->
            <div class="review-summary-card">
                <div class="clean-form-header" style="padding-bottom:12px;margin-bottom:16px;">
                    <h2>Application Overview &amp; Verification Check</h2>
                    <span class="preview-live-badge" style="background:#ECFDF5;color:#059669;">Ready for Submission</span>
                </div>

                <!-- Section 1: Personal Details Summary -->
                <div class="review-section-title">
                    <span>👤</span>
                    <span>1. Personal &amp; Account Details</span>
                </div>
                <div class="review-grid-2col">
                    <div>
                        <div class="review-item-label">Full Name</div>
                        <div class="review-item-value" id="revName">—</div>
                    </div>
                    <div>
                        <div class="review-item-label">Email Address</div>
                        <div class="review-item-value" id="revEmail">—</div>
                    </div>
                    <div>
                        <div class="review-item-label">Phone Number</div>
                        <div class="review-item-value" id="revPhone">—</div>
                    </div>
                    <div>
                        <div class="review-item-label">Role &amp; Distributor Code</div>
                        <div class="review-item-value" id="revRoleCode">—</div>
                    </div>
                </div>

                <!-- Section 2: Distribution Location Summary -->
                <div class="review-section-title">
                    <span>📍</span>
                    <span>2. Distribution Territory &amp; Custom Coverage</span>
                </div>
                <div class="review-grid-2col">
                    <div>
                        <div class="review-item-label">Distribution Hub / Shop</div>
                        <div class="review-item-value" id="revShop">—</div>
                    </div>
                    <div>
                        <div class="review-item-label">PIN Code &amp; City</div>
                        <div class="review-item-value" id="revPinCity">—</div>
                    </div>
                    <div>
                        <div class="review-item-label">Authorized Range</div>
                        <div class="review-item-value" id="revRadius" style="color:#059669;font-weight:800;">50 KM</div>
                    </div>
                    <div>
                        <div class="review-item-label">Pinned GPS Center</div>
                        <div class="review-item-value font-mono" id="revCoords">26.9124, 75.7873</div>
                    </div>
                </div>

                <!-- Section 3: KYC Summary -->
                <div class="review-section-title">
                    <span>📄</span>
                    <span>3. KYC &amp; Verification Documents</span>
                </div>
                <div style="font-size:13px;color:#0F172A;font-weight:600;" id="revDocsSummary">
                    1 Document(s) attached
                </div>
            </div>

            <!-- Wizard Step 4 Footer -->
            <div class="wizard-footer-actions" style="margin-top:20px;">
                <div class="wizard-footer-left">
                    <button type="button" class="btn btn-outline" onclick="proceedToStep(3, false)">
                        &larr; Back to KYC Documents
                    </button>
                </div>
                <div class="wizard-footer-right">
                    <button type="button" class="btn btn-outline" onclick="triggerManualDraftSave()">
                        💾 Save Draft
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnFinalSubmit">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span>{{ $submitLabel }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Profile Preview & Live Wizard Guide -->
    <div class="profile-side-stack">
        <!-- Live Profile Card -->
        <div class="clean-form-card profile-preview-card">
            <div class="clean-form-header">
                <h2>Distributor Preview</h2>
                <span class="preview-live-badge">Live</span>
            </div>

            <div class="preview-card-body">
                <div class="preview-avatar-section">
                    <div class="preview-avatar-frame">
                        <img
                            id="sideLiveAvatarImg"
                            src="{{ $user->avatarUrl() ?: '' }}"
                            alt="{{ $user->name ?: 'User' }}"
                            class="preview-avatar-img"
                            style="{{ $user->avatarUrl() ? '' : 'display:none;' }}"
                        >
                        <div id="sideLiveDummyAvatar" class="preview-avatar-dummy" style="{{ $user->avatarUrl() ? 'display:none;' : '' }}">
                            <span id="sideLiveInitials">{{ $user->exists ? $user->initials() : 'RD' }}</span>
                        </div>
                        <span id="sideLiveDot" class="preview-status-dot {{ old('is_active', $user->is_active ?? true) ? 'status-active' : 'status-inactive' }}"></span>
                    </div>

                    <h3 class="preview-name" id="sideLiveName">{{ old('name', $user->name ?: 'New Distributor') }}</h3>
                    <p class="preview-email" id="sideLiveEmail">{{ old('email', $user->email ?: 'distributor@redyon.com') }}</p>

                    <div class="preview-badges-row">
                        <span class="clean-badge clean-badge-role" id="sideLiveRole">{{ strtoupper(old('role', $user->role ?? 'distributor')) }}</span>
                        <span class="clean-badge {{ old('is_verified', $user->is_verified ?? true) ? 'clean-badge-success' : 'clean-badge-pending' }}" id="sideLiveVerified">
                            {{ old('is_verified', $user->is_verified ?? true) ? 'Verified' : 'Pending' }}
                        </span>
                    </div>
                </div>

                <div class="preview-meta-list">
                    <div class="preview-meta-row">
                        <span class="preview-meta-label">Distributor ID</span>
                        <span class="preview-meta-value font-mono" id="sideLiveCode">{{ old('distributor_code', $user->distributor_code ?: ($user->exists ? 'None' : 'Auto-generated')) }}</span>
                    </div>
                    <div class="preview-meta-row">
                        <span class="preview-meta-label">Location / City</span>
                        <span class="preview-meta-value" id="sideLiveArea">{{ old('city', $user->city) ?: (old('territory_name', $user->territory_name) ?: 'Not assigned') }}</span>
                    </div>
                    <div class="preview-meta-row">
                        <span class="preview-meta-label">PIN &amp; District</span>
                        <span class="preview-meta-value" id="sideLiveDistrict">{{ old('pincode', $user->pincode) ? old('pincode', $user->pincode) . ' (' . (old('district', $user->district) ?: 'IN') . ')' : (old('district', $user->district) ?: 'Not set') }}</span>
                    </div>
                    <div class="preview-meta-row">
                        <span class="preview-meta-label">Coverage Radius</span>
                        <span class="preview-meta-value" id="sideLiveRadius" style="color:#059669;font-weight:700;">{{ old('radius_km', $user->radius_km ?? 50) }} KM ({{ number_format((int) old('assigned_radius_m', $user->assigned_radius_m ?? 50000)) }}m)</span>
                    </div>
                    <div class="preview-meta-row">
                        <span class="preview-meta-label">Hub / Shop</span>
                        <span class="preview-meta-value" id="sideLiveShop">{{ old('shop_name', $user->shop_name ?: 'Not assigned') }}</span>
                    </div>
                    <div class="preview-meta-row">
                        <span class="preview-meta-label">KYC Documents</span>
                        <span class="preview-meta-value" id="sideLiveDocsCount">{{ count($existingDocs) }} uploaded</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Wizard Step Helper & Draft Status Card -->
        <div class="clean-form-card" style="margin-top:16px;">
            <div class="clean-form-header">
                <h2>Application Guide</h2>
                <span class="draft-save-pill" id="draftStatusBadge">
                    <span class="dot-saved-pulse"></span> Auto-save On
                </span>
            </div>
            <div class="clean-form-body" style="font-size:12.5px;color:#475569;line-height:1.5;">
                <div id="stepHelpContent">
                    <p><strong>Step 1: Personal Details</strong><br>Enter distributor's basic identity, contact email, phone, and optional profile photo.</p>
                </div>
                <div style="margin-top:12px;padding-top:12px;border-top:1px solid #F1F5F9;display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:11.5px;color:#64748B;">Unsaved work is saved locally.</span>
                    <button type="button" class="btn btn-ghost btn-xs" onclick="clearApplicationDraft()" style="color:#EF4444;">
                        Clear Draft
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const DRAFT_KEY = 'redyon_distributor_form_draft_{{ $user->id ?: "new" }}';
    let currentStep = 1;

    // Elements - Step 1 Inputs
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const roleSelect = document.getElementById('role');
    const distCodeInput = document.getElementById('distributor_code');
    const avatarInput = document.getElementById('avatarInput');
    const triggerUploadBtn = document.getElementById('triggerUploadBtn');
    const avatarFrameWrap = document.getElementById('avatarFrameWrap');
    const avatarPreviewImg = document.getElementById('avatarPreviewImg');
    const dummyPhotoContainer = document.getElementById('dummyPhotoContainer');
    const removeAvatarBtn = document.getElementById('removeAvatarBtn');
    const removeAvatarInput = document.getElementById('removeAvatarInput');
    const avatarFileName = document.getElementById('avatarFileName');
    const dummyInitials = document.getElementById('dummyInitials');

    // Elements - Step 2 Inputs
    const pincodeInput = document.getElementById('pincode');
    const btnFetchPincode = document.getElementById('btnFetchPincode');
    const pincodeSpinner = document.getElementById('pincodeSpinner');
    const pincodeBtnLabel = document.getElementById('pincodeBtnLabel');
    const pincodeStatusMsg = document.getElementById('pincodeStatusMsg');
    const citySelect = document.getElementById('city_select');
    const districtInput = document.getElementById('district');
    const stateInput = document.getElementById('state');
    const shopInput = document.getElementById('shop_name');
    const shopSearchResults = document.getElementById('shopSearchResults');
    const shopSearchSpinner = document.getElementById('shopSearchSpinner');
    const territoryInput = document.getElementById('territory_name');
    const shopAddressInput = document.getElementById('shop_address');
    const radiusKmInput = document.getElementById('radius_km');
    const radiusSlider = document.getElementById('radiusSlider');
    const assignedRadiusMInput = document.getElementById('assigned_radius_m');
    const inputLat = document.getElementById('inputLatitude');
    const inputLng = document.getElementById('inputLongitude');
    const zoneCardKm = document.getElementById('zoneCardKm');
    const zoneCardKmSub = document.getElementById('zoneCardKmSub');
    const zoneCardKmText = document.getElementById('zoneCardKmText');
    const zoneCardMeters = document.getElementById('zoneCardMeters');
    const zoneCardLocationSub = document.getElementById('zoneCardLocationSub');
    const mapDisplayCoords = document.getElementById('mapDisplayCoords');
    const mapPlaceSearchInput = document.getElementById('mapPlaceSearchInput');
    const mapPlaceSearchResults = document.getElementById('mapPlaceSearchResults');
    const mapPlaceSpinner = document.getElementById('mapPlaceSpinner');
    const mapLocationAlert = document.getElementById('mapLocationAlert');
    const btnZoomIn = document.getElementById('btnZoomIn');
    const btnZoomOut = document.getElementById('btnZoomOut');
    const btnFitCircle = document.getElementById('btnFitCircle');
    const btnMyCurrentGps = document.getElementById('btnMyCurrentGps');

    // Elements - Step 3 KYC Inputs
    const cloneDocBtn = document.getElementById('cloneDocBtn');
    const docsContainer = document.getElementById('docsRepeaterContainer');

    // Elements - Step 4 Security & Review
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirmation');
    const autoGenerateCreds = document.getElementById('autoGenerateCreds');
    const isVerifiedCheck = document.getElementById('isVerifiedCheck');
    const isActiveCheck = document.getElementById('isActiveCheck');
    const revName = document.getElementById('revName');
    const revEmail = document.getElementById('revEmail');
    const revPhone = document.getElementById('revPhone');
    const revRoleCode = document.getElementById('revRoleCode');
    const revShop = document.getElementById('revShop');
    const revPinCity = document.getElementById('revPinCity');
    const revRadius = document.getElementById('revRadius');
    const revCoords = document.getElementById('revCoords');
    const revDocsSummary = document.getElementById('revDocsSummary');

    // Right Preview Elements
    const sideLiveAvatarImg = document.getElementById('sideLiveAvatarImg');
    const sideLiveDummyAvatar = document.getElementById('sideLiveDummyAvatar');
    const sideLiveInitials = document.getElementById('sideLiveInitials');
    const sideLiveDot = document.getElementById('sideLiveDot');
    const sideLiveName = document.getElementById('sideLiveName');
    const sideLiveEmail = document.getElementById('sideLiveEmail');
    const sideLiveRole = document.getElementById('sideLiveRole');
    const sideLiveVerified = document.getElementById('sideLiveVerified');
    const sideLiveCode = document.getElementById('sideLiveCode');
    const sideLiveShop = document.getElementById('sideLiveShop');
    const sideLiveArea = document.getElementById('sideLiveArea');
    const sideLiveDistrict = document.getElementById('sideLiveDistrict');
    const sideLiveRadius = document.getElementById('sideLiveRadius');
    const sideLiveDocsCount = document.getElementById('sideLiveDocsCount');
    const stepHelpContent = document.getElementById('stepHelpContent');

    // Draft Elements
    const draftAlertBanner = document.getElementById('draftAlertBanner');
    const draftTimeSaved = document.getElementById('draftTimeSaved');
    const btnRestoreDraft = document.getElementById('btnRestoreDraft');
    const btnDiscardDraft = document.getElementById('btnDiscardDraft');
    const draftStatusBadge = document.getElementById('draftStatusBadge');

    // =========================================================================
    // Multi-Step Wizard Engine
    // =========================================================================
    const stepHelpTexts = {
        1: '<p><strong>Step 1: Personal Details</strong><br>Enter distributor full name, primary email address for notifications &amp; login, contact number, and select role.</p>',
        2: '<p><strong>Step 2: Location &amp; Coverage</strong><br>Enter distribution PIN code to fetch areas. Adjust the custom coverage circle by dragging the red knob on the map, using the slider, or clicking presets.</p>',
        3: '<p><strong>Step 3: KYC Documents</strong><br>Upload identity &amp; business documents (Aadhaar, PAN, GST, Trade License) to satisfy distributor verification standards.</p>',
        4: '<p><strong>Step 4: Security &amp; Review</strong><br>Set password credentials or enable auto-generate, review the application summary, and submit distributor creation.</p>'
    };

    function validateStep(step) {
        if (step === 1) {
            let valid = true;
            if (!nameInput || !nameInput.value.trim()) {
                nameInput.classList.add('is-invalid');
                valid = false;
            } else {
                nameInput.classList.remove('is-invalid');
            }
            if (!emailInput || !emailInput.value.trim() || !/\S+@\S+\.\S+/.test(emailInput.value.trim())) {
                emailInput.classList.add('is-invalid');
                valid = false;
            } else {
                emailInput.classList.remove('is-invalid');
            }
            if (!valid) {
                if (window.toastError) {
                    window.toastError('Please fill in required Name and valid Email in Step 1.');
                }
                return false;
            }
            return true;
        }

        if (step === 2) {
            let valid = true;
            if (pincodeInput && pincodeInput.value.trim().length !== 6) {
                pincodeInput.classList.add('is-invalid');
                valid = false;
            } else if (pincodeInput) {
                pincodeInput.classList.remove('is-invalid');
            }
            if (!valid) {
                if (window.toastError) {
                    window.toastError('Please enter a valid 6-digit PIN code in Step 2.');
                }
                return false;
            }
            return true;
        }

        return true;
    }

    window.proceedToStep = function(targetStep, validateCurrent = true) {
        if (validateCurrent && targetStep > currentStep) {
            if (!validateStep(currentStep)) return;
        }
        window.navigateToStep(targetStep);
    };

    window.navigateToStep = function(targetStep) {
        if (targetStep < 1 || targetStep > 4) return;

        // If jumping forward more than 1 step, validate step 1
        if (targetStep > 1 && !validateStep(1)) return;

        currentStep = targetStep;

        // Update Panels
        for (let i = 1; i <= 4; i++) {
            const panel = document.getElementById('stepPanel' + i);
            const navItem = document.getElementById('stepNavItem' + i);
            const navNode = document.getElementById('stepNavNode' + i);
            const navDivider = document.getElementById('stepNavDivider' + (i - 1));

            if (panel) {
                if (i === currentStep) {
                    panel.classList.add('active');
                } else {
                    panel.classList.remove('active');
                }
            }

            if (navItem) {
                navItem.classList.remove('active', 'completed');
                if (i === currentStep) {
                    navItem.classList.add('active');
                    if (navNode) navNode.innerHTML = i;
                } else if (i < currentStep) {
                    navItem.classList.add('completed');
                    if (navNode) navNode.innerHTML = '✓';
                } else {
                    if (navNode) navNode.innerHTML = i;
                }
            }

            if (navDivider) {
                if (i <= currentStep) {
                    navDivider.classList.add('filled');
                } else {
                    navDivider.classList.remove('filled');
                }
            }
        }

        // Update help box
        if (stepHelpContent && stepHelpTexts[currentStep]) {
            stepHelpContent.innerHTML = stepHelpTexts[currentStep];
        }

        // When switching to step 2, invalidate Leaflet map size so tiles render immediately
        if (currentStep === 2) {
            setTimeout(() => {
                if (mapInstance && mapCenterMarker) {
                    mapInstance.invalidateSize();
                    if (polygonPoints.length > 0 && coveragePolygon) {
                        mapInstance.fitBounds(coveragePolygon.getBounds().extend(mapCenterMarker.getLatLng()), { padding: [30, 30], maxZoom: 14 });
                    } else {
                        mapInstance.setView(mapCenterMarker.getLatLng(), 11);
                    }
                }
            }, 120);
        }

        // When switching to step 4, update the Review Summary Card
        if (currentStep === 4) {
            updateReviewSummary();
        }

        // Auto-save draft on step navigation
        saveDraft();

        // Smooth scroll to top of wizard
        const stepperCard = document.querySelector('.wizard-stepper-card');
        if (stepperCard) {
            stepperCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    function updateReviewSummary() {
        if (revName) revName.textContent = nameInput?.value.trim() || '—';
        if (revEmail) revEmail.textContent = emailInput?.value.trim() || '—';
        if (revPhone) revPhone.textContent = phoneInput?.value.trim() || '—';

        const roleVal = roleSelect?.options[roleSelect.selectedIndex]?.text || 'Distributor';
        const codeVal = distCodeInput?.value.trim() || 'Auto-generated on save';
        if (revRoleCode) revRoleCode.textContent = `${roleVal} (${codeVal})`;

        if (revShop) revShop.textContent = shopInput?.value.trim() || 'Not specified';
        const pin = pincodeInput?.value.trim() || '';
        const city = citySelect?.value || '';
        const dist = districtInput?.value.trim() || '';
        if (revPinCity) revPinCity.textContent = `${city || '—'}, ${dist} (PIN: ${pin || '—'})`;

        const radKm = radiusKmInput?.value || '0';
        if (revRadius) {
            if (polygonPoints.length > 0) {
                revRadius.textContent = `Custom Territory (${polygonPoints.length} Points, Max Reach: ${radKm} KM)`;
            } else {
                revRadius.textContent = `Center Hub Only (No boundary drawn)`;
            }
        }

        const lat = parseFloat(inputLat?.value || 26.9124).toFixed(5);
        const lng = parseFloat(inputLng?.value || 75.7873).toFixed(5);
        if (revCoords) revCoords.textContent = `${lat}, ${lng}`;

        if (docsContainer && revDocsSummary) {
            const count = docsContainer.querySelectorAll('.doc-item-card').length;
            revDocsSummary.textContent = `${count} Verification Document(s) attached`;
        }
    }

    // =========================================================================
    // Draft Auto-Save & Recovery Engine
    // =========================================================================
    let draftSaveTimeout = null;

    function saveDraft() {
        const draft = {
            name: nameInput?.value || '',
            email: emailInput?.value || '',
            phone: phoneInput?.value || '',
            role: roleSelect?.value || 'distributor',
            distributor_code: distCodeInput?.value || '',
            pincode: pincodeInput?.value || '',
            city: citySelect?.value || '',
            district: districtInput?.value || '',
            state: stateInput?.value || '',
            shop_name: shopInput?.value || '',
            territory_name: territoryInput?.value || '',
            shop_address: shopAddressInput?.value || '',
            radius_km: radiusKmInput?.value || '50',
            latitude: inputLat?.value || '26.912400',
            longitude: inputLng?.value || '75.787300',
            currentStep: currentStep,
            savedAt: new Date().toLocaleString()
        };

        try {
            localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
            if (draftStatusBadge) {
                draftStatusBadge.innerHTML = '<span class="dot-saved-pulse"></span> Draft Saved';
                setTimeout(() => {
                    if (draftStatusBadge) draftStatusBadge.innerHTML = '<span class="dot-saved-pulse"></span> Auto-save On';
                }, 2000);
            }
        } catch (e) {
            // Storage quota
        }
    }

    function triggerAutoSave() {
        clearTimeout(draftSaveTimeout);
        draftSaveTimeout = setTimeout(saveDraft, 500);
    }

    window.triggerManualDraftSave = function() {
        saveDraft();
        if (window.toastSuccess) {
            window.toastSuccess('Application draft saved locally!');
        } else {
            alert('Application draft saved successfully.');
        }
    };

    window.clearApplicationDraft = function() {
        if (confirm('Are you sure you want to clear your saved draft?')) {
            localStorage.removeItem(DRAFT_KEY);
            if (draftAlertBanner) draftAlertBanner.style.display = 'none';
            if (window.toastSuccess) window.toastSuccess('Draft cleared.');
        }
    };

    // Check existing draft on load (for new user creation)
    @if (! $user->exists)
    try {
        const existingDraftRaw = localStorage.getItem(DRAFT_KEY);
        if (existingDraftRaw) {
            const draft = JSON.parse(existingDraftRaw);
            if (draft && (draft.name || draft.email || draft.pincode)) {
                if (draftTimeSaved) draftTimeSaved.textContent = draft.savedAt || 'recently';
                if (draftAlertBanner) draftAlertBanner.style.display = 'flex';

                if (btnRestoreDraft) {
                    btnRestoreDraft.onclick = () => {
                        restoreDraft(draft);
                        draftAlertBanner.style.display = 'none';
                        if (window.toastSuccess) window.toastSuccess('Draft restored successfully!');
                    };
                }

                if (btnDiscardDraft) {
                    btnDiscardDraft.onclick = () => {
                        localStorage.removeItem(DRAFT_KEY);
                        draftAlertBanner.style.display = 'none';
                    };
                }
            }
        }
    } catch (e) {}
    @endif

    function restoreDraft(draft) {
        if (draft.name && nameInput) nameInput.value = draft.name;
        if (draft.email && emailInput) emailInput.value = draft.email;
        if (draft.phone && phoneInput) phoneInput.value = draft.phone;
        if (draft.role && roleSelect) roleSelect.value = draft.role;
        if (draft.distributor_code && distCodeInput) distCodeInput.value = draft.distributor_code;

        if (draft.pincode && pincodeInput) pincodeInput.value = draft.pincode;
        if (draft.district && districtInput) districtInput.value = draft.district;
        if (draft.state && stateInput) stateInput.value = draft.state;
        if (draft.city && citySelect) {
            let exists = Array.from(citySelect.options).some(o => o.value === draft.city);
            if (!exists) {
                citySelect.add(new Option(draft.city, draft.city, true, true));
            }
            citySelect.value = draft.city;
        }

        if (draft.shop_name && shopInput) shopInput.value = draft.shop_name;
        if (draft.territory_name && territoryInput) territoryInput.value = draft.territory_name;
        if (draft.shop_address && shopAddressInput) shopAddressInput.value = draft.shop_address;

        if (draft.radius_km) {
            const rad = parseFloat(draft.radius_km);
            if (!isNaN(rad)) window.setRadiusPreset(rad);
        }

        if (draft.latitude && draft.longitude) {
            const lat = parseFloat(draft.latitude);
            const lng = parseFloat(draft.longitude);
            if (!isNaN(lat) && !isNaN(lng)) {
                if (window.__setMapCenter) window.__setMapCenter(lat, lng);
            }
        }

        updateLivePreview();

        if (draft.currentStep && draft.currentStep > 1) {
            window.navigateToStep(draft.currentStep);
        }
    }

    // Clear draft on successful form submit
    const userForm = document.getElementById('userForm');
    if (userForm) {
        userForm.addEventListener('submit', () => {
            localStorage.removeItem(DRAFT_KEY);
        });
    }

    // Attach auto-save to input events
    [nameInput, emailInput, phoneInput, roleSelect, distCodeInput, pincodeInput, shopInput, territoryInput, shopAddressInput].forEach(el => {
        if (el) el.addEventListener('input', triggerAutoSave);
    });

    // =========================================================================
    // Live Synchronized Preview Updates
    // =========================================================================
    const computeInitials = (text) => {
        const parts = (text || '').trim().split(/\s+/).filter(Boolean);
        let letters = '';
        for (let i = 0; i < Math.min(parts.length, 2); i++) {
            letters += parts[i].charAt(0).toUpperCase();
        }
        return letters || 'RD';
    };

    function updateLivePreview() {
        const nameVal = nameInput?.value.trim() || '';
        if (sideLiveName) sideLiveName.textContent = nameVal || 'New Distributor';
        const inits = computeInitials(nameVal);
        if (dummyInitials) dummyInitials.textContent = inits;
        if (sideLiveInitials) sideLiveInitials.textContent = inits;

        if (emailInput && sideLiveEmail) {
            sideLiveEmail.textContent = emailInput.value.trim() || 'distributor@redyon.com';
        }

        if (roleSelect && sideLiveRole) {
            sideLiveRole.textContent = roleSelect.value.toUpperCase();
        }

        if (distCodeInput && sideLiveCode) {
            sideLiveCode.textContent = distCodeInput.value.trim() || 'Auto-generated';
        }

        if (shopInput && sideLiveShop) {
            sideLiveShop.textContent = shopInput.value.trim() || 'Not assigned';
        }

        const pin = pincodeInput?.value || '';
        const city = citySelect?.value || '';
        const dist = districtInput?.value || '';
        const terr = territoryInput?.value || '';

        if (sideLiveArea) {
            sideLiveArea.textContent = city || (terr || 'Not assigned');
        }
        if (sideLiveDistrict) {
            sideLiveDistrict.textContent = pin ? `${pin} (${dist || 'IN'})` : (dist || 'Not set');
        }
    }

    if (nameInput) nameInput.addEventListener('input', updateLivePreview);
    if (emailInput) emailInput.addEventListener('input', updateLivePreview);
    if (roleSelect) roleSelect.addEventListener('change', updateLivePreview);
    if (distCodeInput) distCodeInput.addEventListener('input', updateLivePreview);
    if (shopInput) shopInput.addEventListener('input', updateLivePreview);

    // =========================================================================
    // Leaflet Map with Custom Freeform Boundary (No Circle) & Live Dotted Lines
    // =========================================================================
    let mapInstance = null;
    let mapCenterMarker = null;       // Main Pin (📍 Center Distribution Hub)
    let coveragePolygon = null;       // Shaded polygon or line connecting boundary points
    let polygonPoints = [];           // Array of L.latLng
    let polygonMarkers = [];          // Draggable vertex markers for each boundary point
    let pointDottedLines = [];        // Dotted lines from mapCenterMarker to each vertex
    let pointDistanceBadges = [];     // Distance badges on each dotted line ("📏 XX.X KM from Main Pin")
    let guideDottedLine = null;       // Dynamic dotted line tracking mouse cursor
    let guideDistanceBadge = null;    // Dynamic floating badge tracking cursor distance
    let currentDrawMode = 'draw_points'; // 'draw_points' | 'move_pin'
    const coveragePolygonInput = document.getElementById('coverage_polygon_input');
    const boundaryPointsCountBadge = document.getElementById('boundaryPointsCountBadge');

    const showMapLocationStatus = (msg, type = 'success') => {
        if (!mapLocationAlert) return;
        mapLocationAlert.textContent = msg;
        mapLocationAlert.className = 'map-location-status ' + type;
        mapLocationAlert.style.display = 'flex';
    };

    function syncCoverageInputs(distKm, distMeters) {
        if (radiusKmInput) radiusKmInput.value = distKm;
        if (assignedRadiusMInput) assignedRadiusMInput.value = Math.round(distMeters);
        if (zoneCardKm) zoneCardKm.textContent = distKm;
        if (zoneCardKmSub) zoneCardKmSub.textContent = distKm;
        if (zoneCardKmText) zoneCardKmText.textContent = distKm;
        if (zoneCardMeters) zoneCardMeters.textContent = `(${Math.round(distMeters).toLocaleString()} meters)`;
        if (sideLiveRadius) sideLiveRadius.textContent = distKm > 0 ? `${distKm} KM (${polygonPoints.length} pts)` : 'Not drawn';

        const loc = citySelect?.value || districtInput?.value || 'selected hub';
        if (zoneCardLocationSub) zoneCardLocationSub.textContent = loc;
    }

    function serializePolygon() {
        const coords = polygonPoints.map(p => ({
            lat: parseFloat(p.lat.toFixed(6)),
            lng: parseFloat(p.lng.toFixed(6))
        }));
        if (coveragePolygonInput) {
            coveragePolygonInput.value = coords.length > 0 ? JSON.stringify(coords) : '';
        }
        if (boundaryPointsCountBadge) {
            boundaryPointsCountBadge.textContent = `${polygonPoints.length} Points Added`;
        }
        triggerAutoSave();
    }

    function recalculateMaxReach() {
        if (!mapCenterMarker || polygonPoints.length === 0) {
            syncCoverageInputs('0', 0);
            return;
        }
        const center = mapCenterMarker.getLatLng();
        let maxDistMeters = 0;
        polygonPoints.forEach(pt => {
            const d = center.distanceTo(pt);
            if (d > maxDistMeters) maxDistMeters = d;
        });
        const maxKm = (maxDistMeters / 1000).toFixed(1);
        syncCoverageInputs(maxKm, maxDistMeters);
    }

    function renderPolygon() {
        if (!mapInstance) return;

        if (coveragePolygon) {
            mapInstance.removeLayer(coveragePolygon);
            coveragePolygon = null;
        }

        if (polygonPoints.length >= 3) {
            coveragePolygon = L.polygon(polygonPoints, {
                color: '#DC2626',
                weight: 2.5,
                fillColor: '#EF4444',
                fillOpacity: 0.18,
                dashArray: '5, 5'
            }).addTo(mapInstance);
        } else if (polygonPoints.length === 2) {
            coveragePolygon = L.polyline(polygonPoints, {
                color: '#DC2626',
                weight: 2.5,
                dashArray: '5, 5'
            }).addTo(mapInstance);
        }
        serializePolygon();
    }

    function updatePointDottedLine(index) {
        if (!mapInstance || !mapCenterMarker) return;
        const center = mapCenterMarker.getLatLng();
        const pt = polygonPoints[index];
        if (!pt) return;

        const distMeters = center.distanceTo(pt);
        const distKm = (distMeters / 1000).toFixed(1);

        // Dotted line
        if (!pointDottedLines[index]) {
            pointDottedLines[index] = L.polyline([center, pt], {
                color: '#EF4444',
                dashArray: '6, 6',
                weight: 2.5,
                opacity: 0.95
            }).addTo(mapInstance);
        } else {
            pointDottedLines[index].setLatLngs([center, pt]);
        }

        // Midpoint distance badge
        const midLat = (center.lat + pt.lat) / 2;
        const midLng = (center.lng + pt.lng) / 2;
        const badgeIcon = L.divIcon({
            className: 'dotted-line-distance-badge',
            html: `<span>📏 ${distKm} KM from Main Pin</span>`,
            iconSize: [160, 24],
            iconAnchor: [80, 12]
        });

        if (!pointDistanceBadges[index]) {
            pointDistanceBadges[index] = L.marker([midLat, midLng], {
                icon: badgeIcon,
                interactive: false
            }).addTo(mapInstance);
        } else {
            pointDistanceBadges[index].setLatLng([midLat, midLng]);
            pointDistanceBadges[index].setIcon(badgeIcon);
        }
    }

    function updateAllPointDottedLines() {
        for (let i = 0; i < polygonPoints.length; i++) {
            updatePointDottedLine(i);
        }
        recalculateMaxReach();
    }

    function updateGuideLine(targetLatLng) {
        if (!mapInstance || !mapCenterMarker || currentDrawMode !== 'draw_points') {
            hideGuideLine();
            return;
        }
        const center = mapCenterMarker.getLatLng();
        const distMeters = center.distanceTo(targetLatLng);
        const distKm = (distMeters / 1000).toFixed(1);

        if (!guideDottedLine) {
            guideDottedLine = L.polyline([center, targetLatLng], {
                color: '#DC2626',
                dashArray: '4, 6',
                weight: 2,
                opacity: 0.85
            }).addTo(mapInstance);
        } else {
            guideDottedLine.setLatLngs([center, targetLatLng]);
        }

        const badgeIcon = L.divIcon({
            className: 'dotted-line-distance-badge',
            html: `<span>📏 ${distKm} KM from Main Pin</span>`,
            iconSize: [160, 24],
            iconAnchor: [80, 12]
        });

        const midLat = (center.lat + targetLatLng.lat) / 2;
        const midLng = (center.lng + targetLatLng.lng) / 2;

        if (!guideDistanceBadge) {
            guideDistanceBadge = L.marker([midLat, midLng], {
                icon: badgeIcon,
                interactive: false
            }).addTo(mapInstance);
        } else {
            guideDistanceBadge.setLatLng([midLat, midLng]);
            guideDistanceBadge.setIcon(badgeIcon);
        }
    }

    function hideGuideLine() {
        if (guideDottedLine && mapInstance) {
            mapInstance.removeLayer(guideDottedLine);
            guideDottedLine = null;
        }
        if (guideDistanceBadge && mapInstance) {
            mapInstance.removeLayer(guideDistanceBadge);
            guideDistanceBadge = null;
        }
    }

    function addBoundaryPoint(latlng) {
        if (!mapInstance || !mapCenterMarker) return;

        const index = polygonPoints.length;
        polygonPoints.push(latlng);

        const vertexIcon = L.divIcon({
            className: 'custom-radius-handle',
            html: `<div class="vertex-drag-knob" title="Boundary Point #${index + 1} (Drag to reshape)">${index + 1}</div>`,
            iconSize: [26, 26],
            iconAnchor: [13, 13]
        });

        const marker = L.marker(latlng, {
            draggable: true,
            icon: vertexIcon,
            title: `Boundary Point #${index + 1} (Drag to reshape)`
        }).addTo(mapInstance);

        marker.on('drag', function(e) {
            const newPos = e.target.getLatLng();
            polygonPoints[index] = newPos;
            renderPolygon();
            updatePointDottedLine(index);
            recalculateMaxReach();
        });

        marker.on('dragend', function() {
            triggerAutoSave();
        });

        polygonMarkers.push(marker);

        updatePointDottedLine(index);
        renderPolygon();
        recalculateMaxReach();

        const distKm = (mapCenterMarker.getLatLng().distanceTo(latlng) / 1000).toFixed(1);
        showMapLocationStatus(`✓ Boundary Point #${polygonPoints.length} added (${distKm} KM from Main Pin). Click more points around the area to complete custom territory.`, 'success');
    }

    window.undoLastPoint = function() {
        if (polygonPoints.length === 0) {
            showMapLocationStatus('Koi boundary point add nahi hai.', 'info');
            return;
        }
        polygonPoints.pop();

        const marker = polygonMarkers.pop();
        if (marker && mapInstance) mapInstance.removeLayer(marker);

        const line = pointDottedLines.pop();
        if (line && mapInstance) mapInstance.removeLayer(line);

        const badge = pointDistanceBadges.pop();
        if (badge && mapInstance) mapInstance.removeLayer(badge);

        renderPolygon();
        recalculateMaxReach();
        showMapLocationStatus(`↩️ Last point removed. ${polygonPoints.length} points remaining.`, 'info');
    };

    window.clearAllBoundaryPoints = function() {
        polygonPoints = [];
        polygonMarkers.forEach(m => mapInstance && mapInstance.removeLayer(m));
        polygonMarkers = [];
        pointDottedLines.forEach(l => mapInstance && mapInstance.removeLayer(l));
        pointDottedLines = [];
        pointDistanceBadges.forEach(b => mapInstance && mapInstance.removeLayer(b));
        pointDistanceBadges = [];

        if (coveragePolygon && mapInstance) {
            mapInstance.removeLayer(coveragePolygon);
            coveragePolygon = null;
        }

        hideGuideLine();

        if (coveragePolygonInput) coveragePolygonInput.value = '';
        if (boundaryPointsCountBadge) boundaryPointsCountBadge.textContent = '0 Points Added';
        syncCoverageInputs('0', 0);

        showMapLocationStatus('🔄 Custom territory boundary cleared. Click anywhere on the map to add fresh points (No Circle).', 'info');
        window.setDrawMode('draw_points');
    };

    window.setDrawMode = function(mode) {
        currentDrawMode = mode;
        const btnAdd = document.getElementById('toolAddPoint');
        const btnPin = document.getElementById('toolMovePin');

        if (mode === 'draw_points') {
            if (btnAdd) btnAdd.classList.add('active');
            if (btnPin) btnPin.classList.remove('active');
            if (mapCenterMarker) mapCenterMarker.dragging.disable();
            showMapLocationStatus('✏️ Custom Area Mode: Map par click karke alag-alag boundary points lagayein. Dotted line center pin se distance batayegi.', 'info');
        } else if (mode === 'move_pin') {
            if (btnAdd) btnAdd.classList.remove('active');
            if (btnPin) btnPin.classList.add('active');
            if (mapCenterMarker) mapCenterMarker.dragging.enable();
            hideGuideLine();
            showMapLocationStatus('📍 Move Pin Mode: Center Hub pin ko drag karein ya map par click karke nayi hub position set karein.', 'info');
        }
    };

    window.switchDrawMode = function(mode) {
        if (mode === 'pin') window.setDrawMode('move_pin');
        else window.setDrawMode('draw_points');
    };

    window.resetDrawnCoverage = function() {
        window.clearAllBoundaryPoints();
    };

    const initMap = () => {
        const mapEl = document.getElementById('distributorMap');
        if (!mapEl || typeof L === 'undefined') return;

        let curLat = parseFloat(inputLat?.value) || 26.912400;
        let curLng = parseFloat(inputLng?.value) || 75.787300;

        delete L.Icon.Default.prototype._getIconUrl;
        L.Icon.Default.mergeOptions({
            iconRetinaUrl: '/vendor/leaflet/images/marker-icon-2x.png',
            iconUrl: '/vendor/leaflet/images/marker-icon.png',
            shadowUrl: '/vendor/leaflet/images/marker-shadow.png',
        });

        try {
            mapInstance = L.map('distributorMap', {
                zoomControl: false,
                scrollWheelZoom: true,
                smoothWheelZoom: true,
                doubleClickZoom: false,
                touchZoom: true,
                boxZoom: true,
            }).setView([curLat, curLng], 10);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap',
                maxZoom: 18,
            }).addTo(mapInstance);

            // Center Distribution Hub Pin (📍 Custom REDYON Pin)
            const pinIcon = L.divIcon({
                className: 'custom-pin-marker',
                html: '<div class="pin-marker-core" title="Center Distribution Hub (Drag to move in Pin mode)"></div>',
                iconSize: [36, 36],
                iconAnchor: [18, 36]
            });

            mapCenterMarker = L.marker([curLat, curLng], {
                draggable: false, // Enabled when in 'move_pin' mode
                icon: pinIcon,
                title: 'Center Distribution Pin'
            }).addTo(mapInstance);

            // Center Pin drag events
            mapCenterMarker.on('drag', function(e) {
                const pos = e.target.getLatLng();
                if (inputLat) inputLat.value = pos.lat.toFixed(6);
                if (inputLng) inputLng.value = pos.lng.toFixed(6);
                if (mapDisplayCoords) mapDisplayCoords.textContent = `${pos.lat.toFixed(5)}, ${pos.lng.toFixed(5)}`;
                updateAllPointDottedLines();
            });

            mapCenterMarker.on('dragend', function(e) {
                const pos = e.target.getLatLng();
                updateCoords(pos.lat, pos.lng, false);
                showMapLocationStatus(`📍 Main Pin moved to ${pos.lat.toFixed(5)}, ${pos.lng.toFixed(5)}`, 'success');
            });

            // Live Cursor Move for Dotted Line
            mapInstance.on('mousemove', function(e) {
                if (currentDrawMode === 'draw_points') {
                    updateGuideLine(e.latlng);
                }
            });

            mapInstance.on('mouseout', function() {
                hideGuideLine();
            });

            // Map Click: Add point (in draw_points mode) or reposition main pin (in move_pin mode)
            mapInstance.on('click', function(e) {
                if (currentDrawMode === 'move_pin') {
                    updateCoords(e.latlng.lat, e.latlng.lng, false);
                    showMapLocationStatus(`📍 Main Pin pinned at ${e.latlng.lat.toFixed(5)}, ${e.latlng.lng.toFixed(5)}`, 'success');
                } else if (currentDrawMode === 'draw_points') {
                    addBoundaryPoint(e.latlng);
                }
            });

            // Update Coordinates helper
            const updateCoords = (lat, lng, fly = false, zoomLevel = null) => {
                const formattedLat = parseFloat(lat).toFixed(6);
                const formattedLng = parseFloat(lng).toFixed(6);

                if (inputLat) inputLat.value = formattedLat;
                if (inputLng) inputLng.value = formattedLng;
                if (mapDisplayCoords) mapDisplayCoords.textContent = `${parseFloat(lat).toFixed(5)}, ${parseFloat(lng).toFixed(5)}`;

                if (mapCenterMarker) {
                    mapCenterMarker.setLatLng([lat, lng]);
                }

                updateAllPointDottedLines();

                if (mapInstance) {
                    if (zoomLevel) {
                        mapInstance.flyTo([lat, lng], zoomLevel);
                    } else if (fly) {
                        if (polygonPoints.length > 0 && coveragePolygon) {
                            mapInstance.fitBounds(coveragePolygon.getBounds().extend([lat, lng]), { padding: [30, 30], maxZoom: 14 });
                        } else {
                            mapInstance.flyTo([lat, lng], 12);
                        }
                    }
                }
                triggerAutoSave();
            };

            // Zoom & Control buttons
            if (btnZoomIn) btnZoomIn.onclick = (e) => { e.preventDefault(); mapInstance.zoomIn(); };
            if (btnZoomOut) btnZoomOut.onclick = (e) => { e.preventDefault(); mapInstance.zoomOut(); };
            if (btnFitCircle) {
                btnFitCircle.onclick = (e) => {
                    e.preventDefault();
                    if (mapInstance && mapCenterMarker) {
                        if (polygonPoints.length > 0 && coveragePolygon) {
                            mapInstance.fitBounds(coveragePolygon.getBounds().extend(mapCenterMarker.getLatLng()), { padding: [30, 30], maxZoom: 14 });
                        } else {
                            mapInstance.setView(mapCenterMarker.getLatLng(), 11);
                        }
                    }
                };
            }

            if (btnMyCurrentGps) {
                btnMyCurrentGps.onclick = () => {
                    if (navigator.geolocation) {
                        btnMyCurrentGps.disabled = true;
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                updateCoords(pos.coords.latitude, pos.coords.longitude, true);
                                btnMyCurrentGps.disabled = false;
                                showMapLocationStatus(`✓ Set to device GPS (${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)})`, 'success');
                            },
                            (err) => {
                                alert('Could not access GPS.');
                                btnMyCurrentGps.disabled = false;
                            },
                            { timeout: 8000, enableHighAccuracy: true }
                        );
                    }
                };
            }

            window.__setMapCenter = (lat, lng, zoomLevel = null) => {
                updateCoords(lat, lng, true, zoomLevel);
            };

            // Load existing coverage polygon if present
            if (coveragePolygonInput && coveragePolygonInput.value) {
                try {
                    const raw = JSON.parse(coveragePolygonInput.value);
                    if (Array.isArray(raw) && raw.length > 0) {
                        raw.forEach(pt => {
                            const pLat = parseFloat(pt.lat !== undefined ? pt.lat : pt[0]);
                            const pLng = parseFloat(pt.lng !== undefined ? pt.lng : pt[1]);
                            if (!isNaN(pLat) && !isNaN(pLng)) {
                                addBoundaryPoint(L.latLng(pLat, pLng));
                            }
                        });
                        setTimeout(() => {
                            if (coveragePolygon && mapInstance) {
                                mapInstance.fitBounds(coveragePolygon.getBounds().extend(mapCenterMarker.getLatLng()), { padding: [30, 30], maxZoom: 14 });
                            }
                        }, 250);
                    }
                } catch (err) {
                    console.warn('Could not parse coverage_polygon JSON:', err);
                }
            }

        } catch (e) {
            console.warn('Map initialization error:', e);
        }
    };

    // =========================================================================
    // Postal PIN API & Location Geocoding
    // =========================================================================
    const setPincodeLoading = (loading) => {
        if (pincodeSpinner) pincodeSpinner.style.display = loading ? 'inline-block' : 'none';
        if (pincodeBtnLabel) pincodeBtnLabel.textContent = loading ? 'Fetching...' : 'Fetch Area';
        if (btnFetchPincode) btnFetchPincode.disabled = loading;
    };

    const showPincodeStatus = (msg, isError = false) => {
        if (!pincodeStatusMsg) return;
        pincodeStatusMsg.textContent = msg;
        pincodeStatusMsg.className = 'pincode-status-hint ' + (isError ? 'error' : 'success');
        pincodeStatusMsg.style.display = 'block';
    };

    const populatePostalData = (data) => {
        if (!data || (data.status !== 'Success' && data.Status !== 'Success')) {
            showPincodeStatus('No postal records found for this PIN code.', true);
            return;
        }

        let offices = [];
        let district = '';
        let state = '';

        if (Array.isArray(data) && data[0] && data[0].PostOffice) {
            offices = data[0].PostOffice;
            district = offices[0]?.District || '';
            state = offices[0]?.State || '';
        } else if (data.cities && Array.isArray(data.cities)) {
            offices = data.cities.map(name => ({ Name: name, District: data.district, State: data.state }));
            district = data.district || '';
            state = data.state || '';
        }

        if (districtInput && district) districtInput.value = district;
        if (stateInput && state) stateInput.value = state;

        if (citySelect && offices.length > 0) {
            citySelect.innerHTML = '';
            offices.forEach(po => {
                const opt = document.createElement('option');
                opt.value = po.Name;
                opt.textContent = `${po.Name} (${po.District || district})`;
                citySelect.appendChild(opt);
            });
        }

        const selectedCity = citySelect?.value || offices[0]?.Name || '';
        const currentPin = pincodeInput?.value || '';

        if (territoryInput) {
            const sName = shopInput?.value.trim() || '';
            const prefix = sName ? `${sName}, ` : '';
            territoryInput.value = `${prefix}${selectedCity}, ${district} - ${currentPin}`;
        }

        autoFillShopAddress();
        updateLivePreview();
        showPincodeStatus(`✓ Found ${offices.length} areas for PIN ${currentPin} (${district}, ${state})`, false);

        // Center map to city
        const lat = parseFloat(data.latitude);
        const lng = parseFloat(data.longitude);
        if (!isNaN(lat) && !isNaN(lng)) {
            if (window.__setMapCenter) window.__setMapCenter(lat, lng);
        } else {
            geocodeCity(district, state, selectedCity, currentPin);
        }
        triggerAutoSave();
    };

    const geocodeCity = async (dist, st, city, pin) => {
        const query = [city, dist, st, 'India'].filter(Boolean).join(', ');
        try {
            const params = new URLSearchParams({ q: query, pincode: pin, district: dist, state: st });
            const res = await fetch(`/api/geocode?${params.toString()}`);
            if (res.ok) {
                const data = await res.json();
                if (data.status === 'Success' && data.latitude && data.longitude) {
                    const lat = parseFloat(data.latitude);
                    const lng = parseFloat(data.longitude);
                    if (!isNaN(lat) && !isNaN(lng) && window.__setMapCenter) {
                        window.__setMapCenter(lat, lng);
                        showMapLocationStatus(`✓ Map centered on ${city || dist} (${lat.toFixed(4)}, ${lng.toFixed(4)})`, 'success');
                    }
                }
            }
        } catch (e) {}
    };

    const fetchPincodeDetails = async (pin) => {
        pin = (pin || '').trim();
        if (!/^[1-9][0-9]{5}$/.test(pin)) {
            showPincodeStatus('Please enter a valid 6-digit Indian PIN code (e.g. 302001).', true);
            return;
        }

        setPincodeLoading(true);
        showPincodeStatus(`Fetching postal details for PIN ${pin}...`, false);

        try {
            const res = await fetch(`/api/pincode/${pin}`, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const json = await res.json();
                populatePostalData(json);
                setPincodeLoading(false);
                return;
            }
        } catch (e) {}

        try {
            const directRes = await fetch(`https://api.postalpincode.in/pincode/${pin}`);
            if (directRes.ok) {
                const directJson = await directRes.json();
                populatePostalData(directJson);
            }
        } catch (e) {
            showPincodeStatus('Postal directory unavailable. You can enter details manually.', true);
        } finally {
            setPincodeLoading(false);
        }
    };

    if (btnFetchPincode && pincodeInput) {
        btnFetchPincode.addEventListener('click', () => fetchPincodeDetails(pincodeInput.value));
    }

    if (pincodeInput) {
        pincodeInput.addEventListener('input', () => {
            const val = pincodeInput.value.replace(/\D/g, '').slice(0, 6);
            pincodeInput.value = val;
            updateLivePreview();
            if (val.length === 6) fetchPincodeDetails(val);
        });
    }

    const autoFillShopAddress = (customShopName = null) => {
        if (!shopAddressInput) return;
        if (shopAddressInput.value && shopAddressInput.dataset.manualEdited === '1') return;

        const sName = customShopName !== null ? customShopName : (shopInput?.value.trim() || '');
        const city = citySelect?.value || '';
        const dist = districtInput?.value || '';
        const st = stateInput?.value || '';
        const pin = pincodeInput?.value || '';

        const parts = [sName, city, dist, st ? `${st} - ${pin}` : pin].filter(Boolean);
        if (parts.length > 0) {
            shopAddressInput.value = parts.join(', ');
            shopAddressInput.dataset.autofilled = '1';
        }
    };

    if (shopAddressInput) {
        shopAddressInput.addEventListener('input', () => {
            if (shopAddressInput.value.trim()) {
                shopAddressInput.dataset.manualEdited = '1';
            } else {
                shopAddressInput.dataset.manualEdited = '0';
            }
        });
    }

    if (citySelect) {
        citySelect.addEventListener('change', () => {
            const selectedCity = citySelect.value;
            const currentPin = pincodeInput?.value || '';
            const district = districtInput?.value || '';
            const sName = shopInput?.value.trim() || '';
            const prefix = sName ? `${sName}, ` : '';
            if (territoryInput) {
                territoryInput.value = `${prefix}${selectedCity}, ${district} - ${currentPin}`;
            }
            autoFillShopAddress();
            updateLivePreview();
            geocodeCity(district, stateInput?.value, selectedCity, currentPin);
            triggerAutoSave();
        });
    }

    // =========================================================================
    // Place / Shop Search Autocomplete Engine
    // =========================================================================
    let placeSearchTimer = null;

    const renderPlaceResults = (places, container, onSelect, currentQuery = '') => {
        container.innerHTML = '';
        currentQuery = (currentQuery || '').trim();

        // 1. Render all matching places found
        (places || []).forEach((place, idx) => {
            const item = document.createElement('div');
            item.className = 'shop-autocomplete-item' + (idx === 0 ? ' first-match' : '');
            
            const badgesHtml = [];
            if (place.pincode) badgesHtml.push(`<span style="background:#E0F2FE;color:#0369A1;padding:2px 7px;border-radius:4px;font-weight:700;font-size:11px;">PIN ${place.pincode}</span>`);
            if (place.district) badgesHtml.push(`<span style="background:#F1F5F9;color:#334155;padding:2px 7px;border-radius:4px;font-weight:600;font-size:11px;">${place.district}${place.state ? ', ' + place.state : ''}</span>`);

            item.innerHTML = `
                <div class="shop-item-head" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                    <span class="shop-item-name" style="font-weight:700;color:#0F172A;">📍 ${place.name}</span>
                    <span class="shop-item-tag" style="background:#F8FAFC;border:1px solid #E2E8F0;color:#475569;font-size:11px;padding:2px 6px;border-radius:4px;">${place.type || 'Shop'}</span>
                </div>
                <div class="shop-item-address" style="color:#64748B;font-size:12px;margin:3px 0;">${place.address || ''}</div>
                ${badgesHtml.length > 0 ? `<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:4px;">${badgesHtml.join('')}</div>` : ''}
            `;
            item.addEventListener('click', () => {
                onSelect(place);
                container.style.display = 'none';
            });
            container.appendChild(item);
        });

        // 2. Always provide an option to use currentQuery as Shop / Hub Name
        if (currentQuery) {
            const currentArea = citySelect?.value || districtInput?.value || '';
            const customItem = document.createElement('div');
            customItem.className = 'shop-autocomplete-item custom-name-item';
            customItem.innerHTML = `
                <div class="shop-item-head">
                    <span class="shop-item-name">📍 Use "<b>${currentQuery}</b>" as Shop / Hub Name</span>
                    <span class="shop-item-tag" style="background:#EEF2FF;color:#4338CA;font-weight:700;">✓ Select</span>
                </div>
                <div class="shop-item-address" style="color:#64748B;font-size:12px;margin-top:2px;">
                    Set as registered hub &amp; auto-fill address in ${currentArea || 'selected area'}
                </div>
            `;
            customItem.addEventListener('click', () => {
                if (shopInput) shopInput.value = currentQuery;
                container.style.display = 'none';

                autoFillShopAddress(currentQuery);

                if (territoryInput) {
                    const area = citySelect?.value || '';
                    const dist = districtInput?.value || '';
                    const pin = pincodeInput?.value || '';
                    const loc = [area, dist].filter(Boolean).join(', ');
                    territoryInput.value = `${currentQuery}, ${loc} - ${pin}`;
                }

                if (mapPlaceSearchInput) {
                    mapPlaceSearchInput.value = `${currentQuery}, ${currentArea}`;
                }

                updateLivePreview();
                triggerAutoSave();
            });
            container.appendChild(customItem);
        }

        container.style.display = 'block';
    };

    const searchPlaces = async (query, resultsContainer, spinner, onSelect) => {
        query = (query || '').trim();
        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }
        if (spinner) spinner.style.display = 'block';

        try {
            const params = new URLSearchParams({
                q: query,
                lat: inputLat?.value || '',
                lng: inputLng?.value || '',
                district: districtInput?.value || '',
                city: citySelect?.value || '',
                state: stateInput?.value || '',
            });
            const res = await fetch(`/api/places/search?${params.toString()}`);
            if (res.ok) {
                const data = await res.json();
                renderPlaceResults(data.places || [], resultsContainer, onSelect, query);
            }
        } catch (e) {
            resultsContainer.style.display = 'none';
        } finally {
            if (spinner) spinner.style.display = 'none';
        }
    };

    const handlePlaceSelected = async (place) => {
        if (!place) return;

        // 1. Fill Shop Name
        if (shopInput) shopInput.value = place.name;
        if (mapPlaceSearchInput) mapPlaceSearchInput.value = place.name;

        // 2. Extract PIN code, District, State, City/Area
        let pin = (place.pincode || '').toString().trim();
        let dist = (place.district || '').toString().trim();
        let st = (place.state || '').toString().trim();
        let city = (place.city || place.area || '').toString().trim();

        // Fallback: If pin is missing, regex match from full address
        if (!pin && place.address) {
            const pinMatch = place.address.match(/\b([1-9][0-9]{5})\b/);
            if (pinMatch) pin = pinMatch[1];
        }

        // 3. Fill Shop Address directly with place address
        if (shopAddressInput) {
            if (place.address && place.address.length > 5) {
                shopAddressInput.value = place.address;
                shopAddressInput.dataset.manualEdited = '1';
            } else {
                autoFillShopAddress(place.name);
            }
        }

        // 4. Fill District & State immediately
        if (districtInput && dist) districtInput.value = dist;
        if (stateInput && st) stateInput.value = st;

        // 5. Automatic Pincode & City/Area Population
        if (pin && pincodeInput) {
            pincodeInput.value = pin;
            showPincodeStatus(`✓ Auto-detected PIN ${pin} for "${place.name}". Loading postal areas...`, false);

            // Fetch postal details so citySelect is loaded with official post offices
            if (typeof fetchPincodeDetails === 'function') {
                await fetchPincodeDetails(pin);
            }

            // If a specific city/sublocality was provided by Google, select or prepend it
            if (citySelect && (city || place.area)) {
                const targetArea = (city || place.area).trim();
                let matched = false;
                for (let i = 0; i < citySelect.options.length; i++) {
                    const optVal = citySelect.options[i].value.toLowerCase();
                    if (optVal.includes(targetArea.toLowerCase()) || targetArea.toLowerCase().includes(optVal)) {
                        citySelect.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
                if (!matched && targetArea) {
                    const customOpt = document.createElement('option');
                    customOpt.value = targetArea;
                    customOpt.textContent = `${targetArea} (${dist || 'Selected Place'})`;
                    citySelect.insertBefore(customOpt, citySelect.firstChild);
                    citySelect.selectedIndex = 0;
                }
            }
        } else if (dist) {
            // Even if PIN wasn't in address, populate citySelect with city & district
            if (citySelect && city) {
                citySelect.innerHTML = `<option value="${city}">${city} (${dist})</option>`;
            }
        }

        // 6. Synchronize Assigned Territory Name
        if (territoryInput) {
            const loc = citySelect?.value || city || dist || '';
            const currentPin = pincodeInput?.value || pin || '';
            const pinSuffix = currentPin ? ` - ${currentPin}` : '';
            territoryInput.value = loc ? `${place.name}, ${loc}${pinSuffix}` : place.name;
        }

        // 7. Update Map Coordinates & Move Map Pin
        if (place.latitude && place.longitude) {
            const lat = parseFloat(place.latitude);
            const lng = parseFloat(place.longitude);
            if (!isNaN(lat) && !isNaN(lng)) {
                if (inputLat) inputLat.value = lat.toFixed(7);
                if (inputLng) inputLng.value = lng.toFixed(7);
                if (window.__setMapCenter) {
                    window.__setMapCenter(lat, lng, 14);
                }
                showMapLocationStatus(`✓ Auto-filled location for "${place.name}": PIN ${pin || 'N/A'}, ${dist || ''}, ${st || ''} (${lat.toFixed(4)}, ${lng.toFixed(4)})`, 'success');
            }
        }

        updateLivePreview();
        triggerAutoSave();
    };

    if (shopInput && shopSearchResults) {
        shopInput.addEventListener('input', () => {
            clearTimeout(placeSearchTimer);
            autoFillShopAddress(shopInput.value);
            if (territoryInput) {
                const sName = shopInput.value.trim();
                const prefix = sName ? `${sName}, ` : '';
                const area = citySelect?.value || '';
                const dist = districtInput?.value || '';
                const pin = pincodeInput?.value || '';
                territoryInput.value = `${prefix}${area}, ${dist} - ${pin}`;
            }
            placeSearchTimer = setTimeout(() => {
                searchPlaces(shopInput.value, shopSearchResults, shopSearchSpinner, handlePlaceSelected);
            }, 300);
        });

        shopInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const firstItem = shopSearchResults.querySelector('.shop-autocomplete-item:not(.custom-name-item)');
                if (firstItem) {
                    e.preventDefault();
                    firstItem.click();
                }
            }
        });
    }

    if (mapPlaceSearchInput && mapPlaceSearchResults) {
        mapPlaceSearchInput.addEventListener('input', () => {
            clearTimeout(placeSearchTimer);
            placeSearchTimer = setTimeout(() => {
                searchPlaces(mapPlaceSearchInput.value, mapPlaceSearchResults, mapPlaceSpinner, handlePlaceSelected);
            }, 300);
        });

        mapPlaceSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const firstItem = mapPlaceSearchResults.querySelector('.shop-autocomplete-item:not(.custom-name-item)');
                if (firstItem) {
                    e.preventDefault();
                    firstItem.click();
                }
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (shopSearchResults && !e.target.closest('#shopSearchGroup')) {
            shopSearchResults.style.display = 'none';
        }
        if (mapPlaceSearchResults && !e.target.closest('.map-search-bar-wrap')) {
            mapPlaceSearchResults.style.display = 'none';
        }
    });

    // =========================================================================
    // Photo Upload Listeners
    // =========================================================================
    const openFileChooser = () => avatarInput && avatarInput.click();
    if (triggerUploadBtn) triggerUploadBtn.addEventListener('click', openFileChooser);
    if (avatarFrameWrap) {
        avatarFrameWrap.addEventListener('click', (e) => {
            if (e.target.closest('#removeAvatarBtn')) return;
            openFileChooser();
        });
    }

    if (avatarInput) {
        avatarInput.addEventListener('change', (e) => {
            if (e.target.files && e.target.files[0]) {
                const file = e.target.files[0];
                if (!file.type.match('image.*')) {
                    alert('Please select an image file (PNG, JPG, WebP, GIF).');
                    avatarInput.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (ev) => {
                    if (avatarPreviewImg) {
                        avatarPreviewImg.src = ev.target.result;
                        avatarPreviewImg.style.display = 'block';
                    }
                    if (dummyPhotoContainer) dummyPhotoContainer.style.display = 'none';
                    if (sideLiveAvatarImg) {
                        sideLiveAvatarImg.src = ev.target.result;
                        sideLiveAvatarImg.style.display = 'block';
                    }
                    if (sideLiveDummyAvatar) sideLiveDummyAvatar.style.display = 'none';
                    if (removeAvatarBtn) removeAvatarBtn.style.display = 'inline-flex';
                    if (removeAvatarInput) removeAvatarInput.value = '0';
                    if (avatarFileName) {
                        avatarFileName.textContent = 'Selected: ' + file.name;
                        avatarFileName.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    if (removeAvatarBtn) {
        removeAvatarBtn.addEventListener('click', () => {
            if (avatarInput) avatarInput.value = '';
            if (removeAvatarInput) removeAvatarInput.value = '1';
            if (avatarPreviewImg) { avatarPreviewImg.style.display = 'none'; avatarPreviewImg.src = ''; }
            if (dummyPhotoContainer) dummyPhotoContainer.style.display = 'flex';
            if (sideLiveAvatarImg) { sideLiveAvatarImg.style.display = 'none'; sideLiveAvatarImg.src = ''; }
            if (sideLiveDummyAvatar) sideLiveDummyAvatar.style.display = 'flex';
            removeAvatarBtn.style.display = 'none';
            if (avatarFileName) avatarFileName.style.display = 'none';
        });
    }

    // =========================================================================
    // KYC Documents Dynamic Repeater
    // =========================================================================
    const updateDocHeadersAndCounts = () => {
        if (!docsContainer) return;
        const cards = docsContainer.querySelectorAll('.doc-item-card');
        cards.forEach((card, idx) => {
            const numSpan = card.querySelector('.doc-num');
            if (numSpan) numSpan.textContent = idx + 1;
            const removeBtn = card.querySelector('.doc-remove-btn');
            if (removeBtn) removeBtn.style.display = cards.length > 1 ? 'inline-flex' : 'none';
        });
        if (sideLiveDocsCount) sideLiveDocsCount.textContent = `${cards.length} uploaded`;
    };

    if (docsContainer) {
        docsContainer.addEventListener('click', (e) => {
            const btn = e.target.closest('.doc-remove-btn');
            if (btn) {
                const card = btn.closest('.doc-item-card');
                if (card && docsContainer.querySelectorAll('.doc-item-card').length > 1) {
                    card.style.transition = 'all 0.2s ease';
                    card.style.opacity = '0';
                    setTimeout(() => {
                        card.remove();
                        updateDocHeadersAndCounts();
                        triggerAutoSave();
                    }, 200);
                }
            }
        });
    }

    if (cloneDocBtn && docsContainer) {
        cloneDocBtn.addEventListener('click', () => {
            const cards = docsContainer.querySelectorAll('.doc-item-card');
            const newIndex = cards.length;

            const newCard = document.createElement('div');
            newCard.className = 'clean-doc-card doc-item-card';
            newCard.setAttribute('data-doc-index', newIndex);

            newCard.innerHTML = `
                <div class="clean-doc-head">
                    <span class="clean-doc-badge">Document #<span class="doc-num">${newIndex + 1}</span></span>
                    <button type="button" class="table-action-btn action-delete doc-remove-btn" title="Remove this document">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
                <div class="form-grid">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Document Type <span class="required-star">*</span></label>
                        <select name="documents[${newIndex}][type]" class="form-control auth-input doc-type-select">
                            <option value="pan" selected>PAN Card (Income Tax)</option>
                            <option value="aadhaar">Aadhaar Card (UIDAI)</option>
                            <option value="gst">GST Registration Certificate</option>
                            <option value="trade_license">Trade License / Shop Registration</option>
                            <option value="driving_license">Driving License (DL)</option>
                            <option value="voter_id">Voter ID Card (EPIC)</option>
                            <option value="other">Other Supporting Document</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Document Number / ID</label>
                        <input type="text" name="documents[${newIndex}][number]" class="form-control auth-input font-mono doc-number-input" placeholder="e.g. ABCDE1234F">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Document File (PDF, PNG, JPG, WebP - max 5MB)</label>
                    <input type="file" name="documents[${newIndex}][file]" class="form-control auth-input" accept=".pdf,image/png,image/jpeg,image/webp" style="height:auto;padding:7px 10px;">
                </div>
            `;

            docsContainer.appendChild(newCard);
            updateDocHeadersAndCounts();
            triggerAutoSave();
        });
    }

    // =========================================================================
    // Password & Security Listeners
    // =========================================================================
    if (passwordInput && autoGenerateCreds) {
        passwordInput.addEventListener('input', () => {
            if (passwordInput.value.length > 0) autoGenerateCreds.checked = false;
        });
        autoGenerateCreds.addEventListener('change', () => {
            if (autoGenerateCreds.checked) {
                passwordInput.value = '';
                if (passwordConfirmInput) passwordConfirmInput.value = '';
            }
        });
    }

    // Initialize Map and UI
    initMap();
    updateLivePreview();
});
</script>
@endpush
