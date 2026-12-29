@push('styles')
@php
    $googleMapsApiKey = config('services.google.maps_api_key') ?: env('GOOGLE_MAPS_API_KEY');
@endphp
<style>
/* Sharp 2px border-radius & Sleek Horizontal Line Stepper */
.profile-sub-toolbar .btn,
.main-content .card,
.main-content .wizard-stepper-card,
.main-content .draft-alert-banner,
.main-content .form-control,
.main-content .btn,
.main-content input,
.main-content select,
.main-content textarea,
.main-content .upload-dropzone,
.main-content .kyc-doc-card,
.main-content .summary-card {
    border-radius: 2px !important;
}
.main-content .profile-layout-grid {
    display: block !important;
    grid-template-columns: 1fr !important;
    width: 100% !important;
}
.main-content .profile-main-stack {
    width: 100% !important;
    max-width: 100% !important;
}
.main-content .clean-form-card {
    border-radius: 2px !important;
    overflow: visible !important;
}
.main-content .clean-form-body {
    overflow: visible !important;
}
.shop-autocomplete-dropdown {
    position: absolute !important;
    top: calc(100% + 4px) !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 2500 !important;
    background: #FFFFFF !important;
    border: 1px solid #CBD5E1 !important;
    border-radius: 2px !important;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18) !important;
    max-height: 240px !important;
    overflow-y: auto !important;
}
.main-content .form-control.auth-input,
.main-content select.form-control {
    padding-left: 12px !important;
}
.step2-map-card.step2-map-expanded {
    position: fixed !important;
    inset: 16px !important;
    z-index: 9999 !important;
    margin: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35) !important;
    border-radius: 2px !important;
}
.step2-map-card.step2-map-expanded .clean-form-body {
    flex: 1 !important;
    display: flex !important;
    flex-direction: column !important;
    overflow-y: auto !important;
}
.step2-map-card.step2-map-expanded #distributorMap {
    flex: 1 !important;
    height: auto !important;
    min-height: 440px !important;
}
.main-content .wizard-stepper-card {
    padding: 14px 28px !important;
    margin-bottom: 14px !important;
    border: 1px solid #E2E8F0 !important;
    background: #FFFFFF !important;
}
.main-content .wizard-stepper-nav {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 0 !important;
    width: 100% !important;
}
.main-content .wizard-step-item {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
    gap: 6px !important;
    flex: 0 0 auto !important;
    min-width: 90px;
}
.main-content .wizard-step-node {
    width: 24px !important;
    height: 24px !important;
    border-radius: 50% !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    border: 2px solid #CBD5E1 !important;
    background: #FFFFFF !important;
    color: #64748B !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: all 0.2s ease !important;
}
.main-content .wizard-step-item.active .wizard-step-node {
    border-color: #5B46F6 !important;
    background: #5B46F6 !important;
    color: #FFFFFF !important;
    box-shadow: 0 0 0 3px rgba(91, 70, 246, 0.16) !important;
}
.main-content .wizard-step-item.completed .wizard-step-node {
    border-color: #5B46F6 !important;
    background: #5B46F6 !important;
    color: #FFFFFF !important;
}
.main-content .wizard-step-content {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    text-align: center !important;
}
.main-content .wizard-step-label {
    display: none !important;
}
.main-content .wizard-step-title {
    font-size: 11.5px !important;
    font-weight: 600 !important;
    color: #94A3B8 !important;
    line-height: 1.2 !important;
    white-space: nowrap !important;
}
.main-content .wizard-step-item.active .wizard-step-title {
    color: #5B46F6 !important;
    font-weight: 700 !important;
}
.main-content .wizard-step-item.completed .wizard-step-title {
    color: #475569 !important;
}
.main-content .wizard-step-divider {
    flex: 1 !important;
    height: 2px !important;
    min-height: 2px !important;
    background: #E2E8F0 !important;
    margin: 11px 6px 0 !important;
    border-radius: 0 !important;
}
.main-content .wizard-step-divider.completed,
.main-content .wizard-step-divider.filled {
    background: #5B46F6 !important;
}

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
        <!-- 5-Step Stepper Header Navigation + Clear Button -->
        <div class="wizard-stepper-card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 14px 0;">
                <span style="font-size:11.5px;font-weight:700;color:#64748B;">Application Steps</span>
                <button type="button" onclick="clearEntireFormDraft()" class="btn btn-outline btn-xs" style="color:#DC2626;border-color:#FECACA;background:#FEF2F2;font-weight:700;padding:4px 10px;border-radius:8px;">
                    🗑️ Clear
                </button>
            </div>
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
                        <span class="wizard-step-title">Security</span>
                    </div>
                </button>
                <div class="wizard-step-divider" id="stepNavDivider4"></div>

                <!-- Step 5 Nav -->
                <button type="button" class="wizard-step-item" data-step-target="5" id="stepNavItem5" onclick="navigateToStep(5)">
                    <div class="wizard-step-node" id="stepNavNode5">5</div>
                    <div class="wizard-step-content">
                        <span class="wizard-step-label">Step 5</span>
                        <span class="wizard-step-title">Review</span>
                    </div>
                </button>
            </div>
        </div>

        <!-- =========================================================================
             STEP 1: Personal Details (8-4 Grid: Personal Info 8, Photo 4)
             ========================================================================= -->
        <div class="wizard-panel active" id="stepPanel1">
            <div style="display:grid;grid-template-columns:minmax(0, 8fr) minmax(250px, 4fr);gap:16px;align-items:start;">
                <!-- Left 8 Cols: Personal Details Card -->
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
                                <input id="distributor_code" type="text" name="distributor_code" class="form-control auth-input font-mono @error('distributor_code') is-invalid @enderror" value="{{ old('distributor_code', $user->distributor_code) }}" placeholder="Leave blank to auto-generate (e.g. RD-AREA-01)">
                                @error('distributor_code') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right 4 Cols: Profile Photo Card -->
                <div class="clean-form-card">
                    <div class="clean-form-header">
                        <h2>Profile Photo</h2>
                        <span class="preview-live-badge" style="background:#F1F5F9;color:#475569;">Optional</span>
                    </div>
                    <div class="clean-form-body" style="display:flex;flex-direction:column;align-items:center;text-align:center;padding:24px 16px;">
                        <div style="position:relative;width:96px;height:96px;margin-bottom:14px;">
                            <div class="clean-avatar-frame" id="avatarFrameWrap" title="Click to upload photo" style="width:96px;height:96px;border-radius:50%;border:2px solid #CBD5E1;background:#F1F5F9;display:flex;align-items:center;justify-content:center;overflow:hidden;cursor:pointer;">
                                <img
                                    id="avatarPreviewImg"
                                    src="{{ $user->avatarUrl() ?: '' }}"
                                    alt="{{ $user->name ?: 'User' }}"
                                    class="clean-avatar-img"
                                    style="{{ $user->avatarUrl() ? 'width:100%;height:100%;object-fit:cover;' : 'display:none;width:100%;height:100%;object-fit:cover;' }}"
                                >
                                <div id="dummyPhotoContainer" style="{{ $user->avatarUrl() ? 'display:none;' : 'display:flex;align-items:center;justify-content:center;width:100%;height:100%;color:#64748B;' }}">
                                    <svg width="42" height="42" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.33 0-10 1.67-10 5v3h20v-3c0-3.33-6.67-5-10-5z"/>
                                    </svg>
                                </div>
                            </div>
                            <button type="button"
                                    id="removeAvatarBtn"
                                    title="Remove Photo"
                                    aria-label="Remove Photo"
                                    style="{{ $user->avatarUrl() ? 'display:flex;' : 'display:none;' }}position:absolute;top:0;right:0;width:24px;height:24px;border-radius:50% !important;background:#DC2626;color:#FFFFFF;border:2px solid #FFFFFF;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 6px rgba(15,23,42,0.25);font-size:14px;font-weight:800;line-height:1;">
                                &times;
                            </button>
                            <button type="button"
                                    id="triggerUploadBtn"
                                    title="Upload / Change Photo"
                                    aria-label="Upload Photo"
                                    style="position:absolute;bottom:0;right:0;width:30px;height:30px;border-radius:50% !important;background:#2563EB;color:#FFFFFF;border:2px solid #FFFFFF;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 6px rgba(15,23,42,0.25);">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                                </svg>
                            </button>
                        </div>

                        <div style="font-size:13px;font-weight:700;color:#0F172A;">Upload Profile Image</div>
                        <div style="font-size:11.5px;color:#64748B;margin-top:3px;">Click the pencil icon to select PNG, JPG, or WebP (max 2MB)</div>
                        @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <!-- Step 1 Actions inside Profile Photo Card -->
                    <div style="padding:12px 16px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;flex-direction:column;gap:8px;">
                        <button type="button" class="btn btn-primary" onclick="proceedToStep(2)" style="width:100%;justify-content:center;">
                            Next: Location &amp; Coverage &rarr;
                        </button>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                            <a href="{{ route('users.index') }}" class="btn btn-outline btn-sm" style="justify-content:center;">
                                Cancel
                            </a>
                            <button type="button" class="btn btn-outline btn-sm" onclick="triggerManualDraftSave()" style="justify-content:center;">
                                Save Draft
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             STEP 2: Distribution Location & Coverage (With Interactive Custom Map)
             ========================================================================= -->
        <div class="wizard-panel" id="stepPanel2">
            <div style="display:grid;grid-template-columns:minmax(0, 8fr) minmax(300px, 3.2fr);gap:16px;align-items:start;">
                <!-- Left 8 Cols: Distribution Location & Coverage Form -->
                <div class="clean-form-card" id="cardDistributionLocation">
                    <div class="clean-form-header">
                        <h2>Distribution Location &amp; Coverage</h2>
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
                        <div class="form-group" style="margin-top:14px;margin-bottom:14px;">
                            <label for="shop_address" class="form-label">Shop Address / Detailed Street Location</label>
                            <textarea id="shop_address" name="shop_address" rows="2" class="form-control auth-input @error('shop_address') is-invalid @enderror" style="height:auto;resize:vertical;" placeholder="e.g. Shop 10, Ground Floor, Bapu Bazaar, Jaipur, Rajasthan">{{ old('shop_address', $user->shop_address) }}</textarea>
                            @error('shop_address') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <!-- Coverage Visual Text Badge -->
                        <div class="distribution-coverage-card" id="coverageVisualCard" style="margin-top:8px;">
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

                <!-- Right 3 Cols: Territory Map Card with Expand Button -->
                <div class="clean-form-card step2-map-card" id="step2MapCard">
                    <div class="clean-form-header" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <h2 style="margin:0;font-size:14.5px;">Territory Map</h2>
                        <button type="button"
                                id="btnExpandStep2Map"
                                onclick="toggleStep2MapExpand()"
                                class="btn btn-outline btn-xs"
                                title="Expand Map"
                                style="display:inline-flex;align-items:center;gap:5px;font-weight:700;border-radius:2px;">
                            <svg id="iconExpandStep2Map" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="15 3 21 3 21 9"/>
                                <polyline points="9 21 3 21 3 15"/>
                                <line x1="21" y1="3" x2="14" y2="10"/>
                                <line x1="3" y1="21" x2="10" y2="14"/>
                            </svg>
                            <span id="labelExpandStep2Map">Expand</span>
                        </button>
                    </div>
                    <div class="clean-form-body" style="padding:12px;">
                        <!-- Active Drawing Tools -->
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
                            <button type="button" class="btn-draw-tool active" id="toolAddPoint" onclick="setDrawMode('draw_points')" style="font-size:11px;padding:4px 8px;">
                                Draw Points
                            </button>
                            <button type="button" class="btn-draw-tool" id="toolMovePin" onclick="setDrawMode('move_pin')" style="font-size:11px;padding:4px 8px;">
                                Move Pin
                            </button>
                            <button type="button" class="btn-draw-tool" id="btnUndoPoint" onclick="undoLastPoint()" style="font-size:11px;padding:4px 8px;">
                                Undo
                            </button>
                            <button type="button" class="btn-draw-tool btn-tool-reset" onclick="clearAllBoundaryPoints()" style="font-size:11px;padding:4px 8px;">
                                Clear
                            </button>
                        </div>

                        <!-- Map Location Feedback Status Alert -->
                        <div id="mapLocationAlert" class="map-location-status" style="display:none;margin-bottom:8px;"></div>

                        <!-- Embedded Google Map Frame -->
                        <div class="step-embedded-map" id="distributorMap" style="height:260px;position:relative;z-index:1;"></div>

                        <!-- Map Controls Bar -->
                        <div class="map-controls-bar" style="margin-top:8px;">
                            <div class="map-coords-badge" style="font-size:11px;">
                                <span id="mapDisplayCoords">{{ number_format((float) old('latitude', $user->latitude ?? 26.9124), 5) }}, {{ number_format((float) old('longitude', $user->longitude ?? 75.7873), 5) }}</span>
                            </div>
                            <div class="map-action-btns">
                                <button type="button" class="btn btn-outline btn-xs" id="btnZoomIn" title="Zoom In (+)"><strong>+</strong></button>
                                <button type="button" class="btn btn-outline btn-xs" id="btnZoomOut" title="Zoom Out (-)"><strong>&minus;</strong></button>
                                <button type="button" class="btn btn-outline btn-xs" id="btnFitCircle" title="Fit Area"><span>Fit</span></button>
                                <button type="button" class="btn btn-outline btn-xs" id="btnMyCurrentGps" title="GPS"><span>GPS</span></button>
                            </div>
                        </div>

                        <!-- Wizard Step 2 Footer (Inside Map Card) -->
                        <div class="wizard-footer-actions" style="margin-top:12px;padding-top:12px;border-top:1px solid #E2E8F0;flex-wrap:wrap;gap:8px;">
                            <div class="wizard-footer-left">
                                <button type="button" class="btn btn-outline btn-sm" onclick="proceedToStep(1, false)">
                                    &larr; Back
                                </button>
                            </div>
                            <div class="wizard-footer-right" style="gap:8px;">
                                <button type="button" class="btn btn-outline btn-sm" onclick="triggerManualDraftSave()">
                                    💾 Save Draft
                                </button>
                                <button type="button" class="btn btn-primary btn-sm" onclick="proceedToStep(3)">
                                    Next: KYC &rarr;
                                </button>
                            </div>
                        </div>
                    </div>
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
                        <button type="button" class="btn btn-outline btn-sm" id="cloneDocBtn">
                            + Add Document
                        </button>
                    </div>
                </div>
                <div class="clean-form-body">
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
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
                                            <label class="form-label" style="margin-bottom:0;">Document Number / ID</label>
                                            <span class="kyc-verify-badge" style="display:none;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;"></span>
                                        </div>
                                        <input type="text" name="documents[{{ $index }}][number]" class="form-control auth-input font-mono doc-number-input" value="{{ $doc['number'] ?? '' }}" placeholder="e.g. 1234 5678 9012">
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom:0;margin-top:12px;">
                                    <label class="form-label">Document File (PDF, PNG, JPG, WebP - max 5MB)</label>
                                    @if (! empty($doc['file_path']))
                                        <input type="hidden" name="documents[{{ $index }}][existing_path]" value="{{ $doc['file_path'] }}">
                                        <input type="hidden" name="documents[{{ $index }}][existing_name]" value="{{ $doc['file_name'] ?? 'Attached Document' }}">
                                    @endif
                                    <div class="kyc-dropzone" data-existing-name="{{ $doc['file_name'] ?? '' }}" data-existing-url="{{ ! empty($doc['file_path']) ? asset($doc['file_path']) : '' }}" style="border:1.5px dashed #CBD5E1;border-radius:12px;background:#F8FAFC;padding:14px;text-align:center;cursor:pointer;transition:all 0.18s ease;">
                                        <input type="file" name="documents[{{ $index }}][file]" class="kyc-file-input" accept=".pdf,image/png,image/jpeg,image/webp" style="display:none;">
                                        <div class="kyc-dropzone-empty" style="{{ ! empty($doc['file_path']) ? 'display:none;' : '' }}">
                                            <div style="width:38px;height:38px;margin:0 auto 8px;border-radius:10px;background:#EFF6FF;color:#1D4ED8;display:flex;align-items:center;justify-content:center;">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                            </div>
                                            <div style="font-size:12.5px;font-weight:700;color:#0F172A;">Drag &amp; drop document here, or <span style="color:#1D4ED8;text-decoration:underline;">browse</span></div>
                                            <div style="font-size:11px;color:#64748B;margin-top:2px;">Supports PDF, PNG, JPG, WebP up to 5MB</div>
                                        </div>
                                        <div class="kyc-dropzone-preview" style="{{ ! empty($doc['file_path']) ? 'display:flex;' : 'display:none;' }}align-items:center;justify-content:space-between;gap:10px;text-align:left;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:8px 10px;">
                                            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                                <img class="kyc-thumb" src="" alt="" style="display:none;width:42px;height:42px;border-radius:8px;object-fit:cover;border:1px solid #E2E8F0;">
                                                <div class="kyc-file-icon" style="width:42px;height:42px;border-radius:8px;background:#EFF6FF;color:#1D4ED8;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0;">DOC</div>
                                                <div style="min-width:0;">
                                                    <div class="kyc-file-name" style="font-size:12.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $doc['file_name'] ?? 'Attached Document' }}</div>
                                                    <div class="kyc-file-meta" style="font-size:11px;color:#64748B;">{{ ! empty($doc['file_path']) ? 'Saved on server' : '' }}</div>
                                                </div>
                                            </div>
                                            <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                                                @if (! empty($doc['file_path']))
                                                    <a href="{{ asset($doc['file_path']) }}" target="_blank" onclick="event.stopPropagation();" class="btn btn-outline btn-xs" style="padding:4px 8px;font-size:11px;">View</a>
                                                @endif
                                                <button type="button" class="btn btn-outline btn-xs kyc-clear-file" onclick="event.stopPropagation();" style="padding:4px 8px;font-size:11px;color:#DC2626;border-color:#FECACA;">Change</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Wizard Step 3 Footer (Inside KYC Card) -->
                    <div class="wizard-footer-actions" style="margin-top:16px;padding-top:14px;border-top:1px solid #E2E8F0;flex-wrap:wrap;gap:8px;">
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

                    <!-- Wizard Step 4 Footer -->
                    <div class="wizard-footer-actions" style="margin-top:18px;padding-top:14px;border-top:1px solid #E2E8F0;flex-wrap:wrap;gap:8px;">
                        <div class="wizard-footer-left">
                            <button type="button" class="btn btn-outline" onclick="proceedToStep(3, false)">
                                &larr; Back to KYC Documents
                            </button>
                        </div>
                        <div class="wizard-footer-right">
                            <button type="button" class="btn btn-outline" onclick="triggerManualDraftSave()">
                                💾 Save Draft
                            </button>
                            <button type="button" class="btn btn-primary" onclick="proceedToStep(5)">
                                Next: Final Review &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             STEP 5: Final Review & Submission (8-4 Column Grid)
             ========================================================================= -->
        <div class="wizard-panel" id="stepPanel5">
            <div class="review-summary-card" id="reviewSummaryCard">
                <div class="clean-form-header" style="padding-bottom:12px;margin-bottom:16px;">
                    <h2>Application Overview &amp; Verification Check</h2>
                    <span class="preview-live-badge" style="background:#ECFDF5;color:#059669;">Ready for Submission</span>
                </div>

                <div style="display:grid;grid-template-columns:minmax(0, 8fr) minmax(260px, 4fr);gap:16px;align-items:start;">
                    <!-- Left 8 Cols: All Tables & Details -->
                    <div style="min-width:0;">
                        <!-- Profile Photo & Header Preview -->
                        <div style="display:flex;align-items:center;gap:14px;padding:12px 14px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;margin-bottom:16px;">
                            <div style="width:54px;height:54px;border-radius:12px;overflow:hidden;border:1px solid #CBD5E1;background:#EFF6FF;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <img id="revAvatarImg" src="{{ ! empty($user->avatar) ? asset($user->avatar) : '' }}" alt="Profile Photo" style="{{ ! empty($user->avatar) ? 'display:block;' : 'display:none;' }}width:100%;height:100%;object-fit:cover;">
                                <span id="revAvatarFallback" style="{{ ! empty($user->avatar) ? 'display:none;' : 'display:flex;' }}font-size:20px;font-weight:800;color:#1D4ED8;">{{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}</span>
                            </div>
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:15px;font-weight:800;color:#0F172A;" id="revHeaderName">{{ $user->name ?: 'New User' }}</div>
                                <div style="font-size:12px;color:#475569;font-weight:600;margin-top:2px;" id="revHeaderSub">{{ ucfirst($user->role ?? 'distributor') }}</div>
                            </div>
                        </div>

                        <!-- Section 1: Personal Details Table -->
                        <div class="review-section-title" style="margin-bottom:8px;">
                            <span>👤</span>
                            <span>1. Personal &amp; Account Details</span>
                        </div>
                        <div style="border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;margin-bottom:16px;">
                            <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                                <tbody>
                                    <tr style="border-bottom:1px solid #E2E8F0;">
                                        <th style="width:22%;padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">Full Name</th>
                                        <td style="width:28%;padding:9px 12px;color:#0F172A;font-weight:700;border-right:1px solid #E2E8F0;" id="revName">—</td>
                                        <th style="width:22%;padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">Email Address</th>
                                        <td style="width:28%;padding:9px 12px;color:#0F172A;font-weight:600;" id="revEmail">—</td>
                                    </tr>
                                    <tr>
                                        <th style="padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">Phone Number</th>
                                        <td style="padding:9px 12px;color:#0F172A;font-weight:700;border-right:1px solid #E2E8F0;" id="revPhone">—</td>
                                        <th style="padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">Role &amp; Code</th>
                                        <td style="padding:9px 12px;color:#1D4ED8;font-weight:700;" id="revRoleCode">—</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Section 2: Distribution Territory Table -->
                        <div class="review-section-title" style="margin-bottom:8px;">
                            <span>📍</span>
                            <span>2. Distribution Territory</span>
                        </div>
                        <div style="border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;margin-bottom:16px;">
                            <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                                <tbody>
                                    <tr style="border-bottom:1px solid #E2E8F0;">
                                        <th style="width:22%;padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">Hub / Shop</th>
                                        <td style="width:28%;padding:9px 12px;color:#0F172A;font-weight:700;border-right:1px solid #E2E8F0;" id="revShop">—</td>
                                        <th style="width:22%;padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">PIN &amp; City</th>
                                        <td style="width:28%;padding:9px 12px;color:#0F172A;font-weight:600;" id="revPinCity">—</td>
                                    </tr>
                                    <tr>
                                        <th style="padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">Authorized Range</th>
                                        <td style="padding:9px 12px;color:#059669;font-weight:800;border-right:1px solid #E2E8F0;" id="revRadius">50 KM</td>
                                        <th style="padding:9px 12px;background:#F8FAFC;color:#64748B;font-weight:700;text-align:left;border-right:1px solid #E2E8F0;">GPS Center</th>
                                        <td style="padding:9px 12px;color:#0F172A;font-weight:600;" class="font-mono" id="revCoords">26.9124, 75.7873</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Section 3: KYC Documents Table -->
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                            <div class="review-section-title" style="margin-bottom:0;">
                                <span>📄</span>
                                <span>3. KYC &amp; Verification Documents</span>
                            </div>
                            <span style="font-size:11.5px;font-weight:700;color:#475569;background:#F1F5F9;padding:3px 9px;border-radius:999px;" id="revDocsSummary">1 Document(s)</span>
                        </div>
                        <div style="border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;">
                            <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                                <thead>
                                    <tr style="background:#F8FAFC;border-bottom:1px solid #E2E8F0;text-align:left;">
                                        <th style="padding:8px 10px;font-size:11px;font-weight:800;color:#64748B;border-right:1px solid #E2E8F0;width:36px;">#</th>
                                        <th style="padding:8px 10px;font-size:11px;font-weight:800;color:#64748B;border-right:1px solid #E2E8F0;">DOCUMENT TYPE</th>
                                        <th style="padding:8px 10px;font-size:11px;font-weight:800;color:#64748B;border-right:1px solid #E2E8F0;">NUMBER / ID</th>
                                        <th style="padding:8px 10px;font-size:11px;font-weight:800;color:#64748B;">VERIFICATION</th>
                                    </tr>
                                </thead>
                                <tbody id="revDocsTableBody">
                                    <tr>
                                        <td colspan="4" style="padding:14px;text-align:center;color:#64748B;">No documents added yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right 4 Cols: Territory Map + Uploaded Document Previews -->
                    <div style="display:flex;flex-direction:column;gap:14px;">
                        <div style="border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;background:#F8FAFC;">
                            <div style="padding:8px 12px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-size:11px;font-weight:800;color:#64748B;text-transform:uppercase;letter-spacing:0.6px;">
                                📍 Territory Map
                            </div>
                            <div id="step5ReviewMap" style="height:220px;min-height:220px;width:100%;background:#E2E8F0;"></div>
                        </div>

                        <div style="border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;background:#FFFFFF;">
                            <div style="padding:8px 12px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-size:11px;font-weight:800;color:#64748B;text-transform:uppercase;letter-spacing:0.6px;">
                                🖼️ Uploaded Document Previews
                            </div>
                            <div id="revDocsVisualPreview" style="padding:10px;display:flex;flex-direction:column;gap:10px;">
                                <div style="font-size:12px;color:#94A3B8;text-align:center;padding:10px;">No files uploaded yet.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Wizard Step 5 Footer (Inside Review Card) -->
                <div class="wizard-footer-actions" style="margin-top:18px;padding-top:14px;border-top:1px solid #E2E8F0;flex-wrap:wrap;gap:8px;">
                    <div class="wizard-footer-left">
                        <button type="button" class="btn btn-outline" onclick="proceedToStep(4, false)">
                            &larr; Back to Security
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
    </div>
</div>

<!-- Full Application Preview Modal -->
<div id="fullAppPreviewBackdrop" onclick="if(event.target===this) closeFullPreviewModal()" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:9999;align-items:center;justify-content:center;padding:18px;">
    <div style="background:#fff;border-radius:16px;max-width:780px;width:100%;max-height:88vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.28);">
        <div style="padding:14px 18px;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;">
            <strong style="font-size:15.5px;color:#0F172A;">Application Preview</strong>
            <button type="button" onclick="closeFullPreviewModal()" style="border:none;background:#F1F5F9;color:#475569;width:30px;height:30px;border-radius:8px;font-weight:800;cursor:pointer;">&times;</button>
        </div>
        <div id="fullAppPreviewBody" style="padding:16px 18px;overflow-y:auto;"></div>
        <div style="padding:12px 18px;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:10px;background:#F8FAFC;">
            <button type="button" class="btn btn-outline" onclick="closeFullPreviewModal()">Close</button>
            <button type="button" class="btn btn-primary" onclick="closeFullPreviewModal(); document.getElementById('btnFinalSubmit')?.click();">Confirm &amp; Submit</button>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://maps.googleapis.com/maps/api/js?key={{ $googleMapsApiKey }}"></script>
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
        4: '<p><strong>Step 4: Security</strong><br>Set password credentials or enable auto-generate, and configure account verification status.</p>',
        5: '<p><strong>Step 5: Final Review</strong><br>Review personal details, territory map, and uploaded KYC document previews before final submission.</p>'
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

    window.toggleStep2MapExpand = function() {
        const card = document.getElementById('step2MapCard');
        const label = document.getElementById('labelExpandStep2Map');
        if (!card) return;
        const expanded = card.classList.toggle('step2-map-expanded');
        if (label) label.textContent = expanded ? 'Collapse' : 'Expand';
        setTimeout(() => { if (mapInstance && typeof google !== 'undefined') google.maps.event.trigger(mapInstance, 'resize'); }, 60);
        setTimeout(() => { if (mapInstance && typeof google !== 'undefined') google.maps.event.trigger(mapInstance, 'resize'); }, 250);
    };

    const STEP_STORAGE_KEY = 'redyon_user_form_step_{{ $user->id ?: "new" }}';

    window.navigateToStep = function(targetStep, skipValidation = false) {
        if (targetStep < 1 || targetStep > 5) return;

        // If jumping forward more than 1 step, validate step 1 (unless restoring on refresh)
        if (!skipValidation && targetStep > 1 && !validateStep(1)) return;

        currentStep = targetStep;
        try { sessionStorage.setItem(STEP_STORAGE_KEY, String(currentStep)); } catch (_) {}

        // Update Panels
        for (let i = 1; i <= 5; i++) {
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
                if (mapInstance && mapCenterMarker && typeof google !== 'undefined') {
                    google.maps.event.trigger(mapInstance, 'resize');
                    const centerPos = mapCenterMarker.getPosition();
                    if (polygonPoints.length > 0 && coveragePolygon) {
                        const bounds = new google.maps.LatLngBounds();
                        if (centerPos) bounds.extend(centerPos);
                        polygonPoints.forEach(p => bounds.extend(p));
                        mapInstance.fitBounds(bounds);
                    } else if (centerPos) {
                        mapInstance.setCenter(centerPos);
                        mapInstance.setZoom(11);
                    }
                }
            }, 120);
        }

        // When switching to step 5, update the Review Summary Card & render Map
        if (currentStep === 5) {
            updateReviewSummary();
            updateLivePreview();
            setTimeout(() => renderReviewMapInto('step5ReviewMap'), 80);
        }

        // Auto-save draft on step navigation
        saveDraft();

        // Smooth scroll to top of wizard
        const stepperCard = document.querySelector('.wizard-stepper-card');
        if (stepperCard && !skipValidation) {
            stepperCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    // Restore last active step on page refresh
    try {
        // Always start on Step 1 on page refresh (draft data is still restored)
        try { sessionStorage.removeItem(STEP_STORAGE_KEY); } catch (_) {}
    } catch (_) {}

    const userFormEl = document.getElementById('userForm');
    if (userFormEl) {
        userFormEl.addEventListener('submit', () => {
            try { sessionStorage.removeItem(STEP_STORAGE_KEY); } catch (_) {}
        });
    }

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
            const cards = docsContainer.querySelectorAll('.doc-item-card');
            revDocsSummary.textContent = `${cards.length} Document(s)`;

            const revHeaderName = document.getElementById('revHeaderName');
            const revHeaderSub = document.getElementById('revHeaderSub');
            if (revHeaderName) revHeaderName.textContent = nameInput?.value.trim() || 'New User';
            if (revHeaderSub) revHeaderSub.textContent = `${roleSelect?.options[roleSelect.selectedIndex]?.text || 'Distributor'}${distCodeInput?.value.trim() ? ' • ' + distCodeInput.value.trim() : ''}`;

            const revAvatarImg = document.getElementById('revAvatarImg');
            const revAvatarFallback = document.getElementById('revAvatarFallback');
            if (revAvatarImg && revAvatarFallback) {
                if (avatarPreviewImg && avatarPreviewImg.src && avatarPreviewImg.style.display !== 'none') {
                    revAvatarImg.src = avatarPreviewImg.src;
                    revAvatarImg.style.display = 'block';
                    revAvatarFallback.style.display = 'none';
                } else {
                    revAvatarImg.style.display = 'none';
                    revAvatarFallback.style.display = 'flex';
                    revAvatarFallback.textContent = (nameInput?.value.trim() || 'U').substring(0, 1).toUpperCase();
                }
            }

            const tbody = document.getElementById('revDocsTableBody');
            const visualBox = document.getElementById('revDocsVisualPreview');
            if (tbody) {
                tbody.innerHTML = '';
                if (visualBox) visualBox.innerHTML = '';
                let hasAnyFile = false;

                cards.forEach((card, idx) => {
                    const typeSel = card.querySelector('.doc-type-select');
                    const typeLabel = typeSel ? typeSel.options[typeSel.selectedIndex]?.text || typeSel.value : 'Document';
                    const numVal = card.querySelector('.doc-number-input')?.value.trim() || '—';
                    const verifyBadge = card.querySelector('.kyc-verify-badge');
                    const verifyHtml = (verifyBadge && verifyBadge.style.display !== 'none')
                        ? `<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:${verifyBadge.style.background};color:${verifyBadge.style.color};border:${verifyBadge.style.border};">${verifyBadge.textContent}</span>`
                        : '<span style="color:#94A3B8;font-size:11.5px;">Not entered</span>';

                    const thumb = card.querySelector('.kyc-thumb');
                    const fileName = card.querySelector('.kyc-file-name')?.textContent.trim() || '';
                    const existingUrl = card.querySelector('.kyc-dropzone')?.getAttribute('data-existing-url') || '';

                    const tr = document.createElement('tr');
                    tr.style.borderBottom = idx < cards.length - 1 ? '1px solid #E2E8F0' : 'none';
                    tr.innerHTML = `
                        <td style="padding:9px 10px;border-right:1px solid #E2E8F0;font-weight:700;color:#64748B;">${idx + 1}</td>
                        <td style="padding:9px 10px;border-right:1px solid #E2E8F0;font-weight:700;color:#0F172A;">${typeLabel}</td>
                        <td style="padding:9px 10px;border-right:1px solid #E2E8F0;font-family:monospace;font-weight:700;color:#1E293B;">${numVal}</td>
                        <td style="padding:9px 10px;">${verifyHtml}</td>
                    `;
                    tbody.appendChild(tr);

                    if (visualBox) {
                        if (thumb && thumb.src && thumb.style.display !== 'none') {
                            hasAnyFile = true;
                            visualBox.insertAdjacentHTML('beforeend', `
                                <div style="border:1px solid #E2E8F0;border-radius:10px;padding:8px;background:#F8FAFC;">
                                    <div style="font-size:11px;font-weight:700;color:#475569;margin-bottom:6px;">#${idx + 1} • ${typeLabel}</div>
                                    <img src="${thumb.src}" style="width:100%;max-height:130px;object-fit:cover;border-radius:8px;border:1px solid #CBD5E1;">
                                    <div style="font-size:11px;color:#0F172A;font-weight:600;margin-top:4px;word-break:break-all;">${fileName}</div>
                                </div>
                            `);
                        } else if (existingUrl) {
                            hasAnyFile = true;
                            const isImg = /\.(png|jpe?g|webp|gif)$/i.test(existingUrl);
                            visualBox.insertAdjacentHTML('beforeend', `
                                <div style="border:1px solid #E2E8F0;border-radius:10px;padding:8px;background:#F8FAFC;">
                                    <div style="font-size:11px;font-weight:700;color:#475569;margin-bottom:6px;">#${idx + 1} • ${typeLabel}</div>
                                    ${isImg ? `<img src="${existingUrl}" style="width:100%;max-height:130px;object-fit:cover;border-radius:8px;border:1px solid #CBD5E1;">` : ''}
                                    <div style="margin-top:6px;"><a href="${existingUrl}" target="_blank" style="font-size:11.5px;font-weight:700;color:#1D4ED8;">Open Saved File &rarr;</a></div>
                                </div>
                            `);
                        } else if (fileName && fileName !== 'Attached Document') {
                            hasAnyFile = true;
                            visualBox.insertAdjacentHTML('beforeend', `
                                <div style="border:1px solid #E2E8F0;border-radius:10px;padding:8px;background:#F8FAFC;display:flex;align-items:center;gap:8px;">
                                    <span style="padding:4px 8px;border-radius:6px;background:#EFF6FF;color:#1D4ED8;font-size:10.5px;font-weight:800;">PDF/DOC</span>
                                    <div style="min-width:0;">
                                        <div style="font-size:11px;font-weight:700;color:#475569;">#${idx + 1} • ${typeLabel}</div>
                                        <div style="font-size:11.5px;font-weight:600;color:#0F172A;word-break:break-all;">${fileName}</div>
                                    </div>
                                </div>
                            `);
                        }
                    }
                });

                if (visualBox && !hasAnyFile) {
                    visualBox.innerHTML = '<div style="font-size:12px;color:#94A3B8;text-align:center;padding:12px;">No files uploaded yet.</div>';
                }
            }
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
            radius_km: radiusKmInput?.value || '0',
            assigned_radius_m: assignedRadiusMInput?.value || '0',
            coverage_polygon: coveragePolygonInput?.value || '',
            latitude: inputLat?.value || '26.912400',
            longitude: inputLng?.value || '75.787300',
            is_verified: document.getElementById('isVerifiedCheck')?.checked ?? true,
            is_active: document.getElementById('isActiveCheck')?.checked ?? true,
            documents_meta: docsContainer
                ? Array.from(docsContainer.querySelectorAll('.doc-item-card')).map(card => ({
                      type: card.querySelector('.doc-type-select')?.value || 'aadhaar',
                      number: card.querySelector('.doc-number-input')?.value || '',
                  }))
                : [],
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

    window.clearEntireFormDraft = function() {
        if (!confirm('Clear all entered form & map data and start fresh from Step 1?')) return;
        try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
        try { sessionStorage.removeItem(STEP_STORAGE_KEY); } catch (_) {}
        window.location.href = window.location.pathname;
    };

    window.clearApplicationDraft = function() {
        if (confirm('Are you sure you want to clear your saved draft?')) {
            localStorage.removeItem(DRAFT_KEY);
            if (draftAlertBanner) draftAlertBanner.style.display = 'none';
            if (window.toastSuccess) window.toastSuccess('Draft cleared.');
        }
    };

    // Check existing draft on load (for new user creation) and auto-restore on refresh
    @if (! $user->exists && ! old('name'))
    try {
        const existingDraftRaw = localStorage.getItem(DRAFT_KEY);
        if (existingDraftRaw) {
            const draft = JSON.parse(existingDraftRaw);
            if (draft && (draft.name || draft.email || draft.pincode || draft.coverage_polygon)) {
                setTimeout(() => {
                    restoreDraft(draft);
                    if (currentStep === 5) renderReviewMapInto('step5ReviewMap');
                }, 150);
                if (draftTimeSaved) draftTimeSaved.textContent = draft.savedAt || 'recently';
                if (draftAlertBanner) draftAlertBanner.style.display = 'flex';
                if (btnRestoreDraft) {
                    btnRestoreDraft.onclick = () => {
                        restoreDraft(draft);
                        draftAlertBanner.style.display = 'none';
                    };
                }
                if (btnDiscardDraft) {
                    btnDiscardDraft.onclick = () => {
                        localStorage.removeItem(DRAFT_KEY);
                        draftAlertBanner.style.display = 'none';
                        location.reload();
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

        if (draft.latitude && draft.longitude) {
            const lat = parseFloat(draft.latitude);
            const lng = parseFloat(draft.longitude);
            if (!isNaN(lat) && !isNaN(lng)) {
                if (inputLat) inputLat.value = lat.toFixed(6);
                if (inputLng) inputLng.value = lng.toFixed(6);
                if (mapDisplayCoords) mapDisplayCoords.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                if (window.__setMapCenter) window.__setMapCenter(lat, lng);
            }
        }

        if (draft.coverage_polygon && coveragePolygonInput) {
            coveragePolygonInput.value = draft.coverage_polygon;
            if (typeof addBoundaryPoint === 'function' && polygonPoints.length === 0) {
                try {
                    const pts = JSON.parse(draft.coverage_polygon);
                    if (Array.isArray(pts)) {
                        pts.forEach(pt => {
                            const pLat = parseFloat(pt.lat !== undefined ? pt.lat : pt[0]);
                            const pLng = parseFloat(pt.lng !== undefined ? pt.lng : pt[1]);
                            if (!isNaN(pLat) && !isNaN(pLng)) {
                                addBoundaryPoint({ lat: pLat, lng: pLng });
                            }
                        });
                    }
                } catch (_) {}
            }
        }

        if (Array.isArray(draft.documents_meta) && docsContainer) {
            const cards = docsContainer.querySelectorAll('.doc-item-card');
            draft.documents_meta.forEach((docMeta, idx) => {
                if (idx >= cards.length && cloneDocBtn) {
                    cloneDocBtn.click();
                }
                const targetCard = docsContainer.querySelectorAll('.doc-item-card')[idx];
                if (targetCard) {
                    const typeEl = targetCard.querySelector('.doc-type-select');
                    const numEl = targetCard.querySelector('.doc-number-input');
                    if (typeEl && docMeta.type) typeEl.value = docMeta.type;
                    if (numEl && docMeta.number) numEl.value = docMeta.number;
                    if (typeof validateKycNumber === 'function') validateKycNumber(targetCard);
                }
            });
        }

        const verChk = document.getElementById('isVerifiedCheck');
        const actChk = document.getElementById('isActiveCheck');
        if (verChk && typeof draft.is_verified === 'boolean') verChk.checked = draft.is_verified;
        if (actChk && typeof draft.is_active === 'boolean') actChk.checked = draft.is_active;

        updateLivePreview();
        updateReviewSummary();
        if (currentStep === 5) {
            setTimeout(() => renderReviewMapInto('step5ReviewMap'), 80);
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

    function haversineMeters(p1, p2) {
        const toRad = (v) => (v * Math.PI) / 180;
        const R = 6371000;
        const dLat = toRad(p2.lat - p1.lat);
        const dLng = toRad(p2.lng - p1.lng);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(p1.lat)) * Math.cos(toRad(p2.lat)) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function getCenterCoords() {
        if (!mapCenterMarker) return null;
        const pos = mapCenterMarker.getPosition();
        return pos ? { lat: pos.lat(), lng: pos.lng() } : null;
    }

    function recalculateMaxReach() {
        const center = getCenterCoords();
        if (!center || polygonPoints.length === 0) {
            syncCoverageInputs('0', 0);
            return;
        }
        let maxDistMeters = 0;
        polygonPoints.forEach(pt => {
            const d = haversineMeters(center, pt);
            if (d > maxDistMeters) maxDistMeters = d;
        });
        const maxKm = (maxDistMeters / 1000).toFixed(1);
        syncCoverageInputs(maxKm, maxDistMeters);
    }

    function renderPolygon() {
        if (!mapInstance || typeof google === 'undefined') return;

        if (coveragePolygon) {
            coveragePolygon.setMap(null);
            coveragePolygon = null;
        }

        if (polygonPoints.length >= 3) {
            coveragePolygon = new google.maps.Polygon({
                paths: polygonPoints,
                strokeColor: '#DC2626',
                strokeOpacity: 0.9,
                strokeWeight: 2.5,
                fillColor: '#EF4444',
                fillOpacity: 0.18,
                clickable: false,
                map: mapInstance,
            });
        } else if (polygonPoints.length === 2) {
            coveragePolygon = new google.maps.Polyline({
                path: polygonPoints,
                strokeColor: '#DC2626',
                strokeOpacity: 0.9,
                strokeWeight: 2.5,
                clickable: false,
                map: mapInstance,
            });
        }
        serializePolygon();
    }

    function updatePointDottedLine(index) {
        if (!mapInstance || !mapCenterMarker || typeof google === 'undefined') return;
        const center = getCenterCoords();
        const pt = polygonPoints[index];
        if (!center || !pt) return;

        const distMeters = haversineMeters(center, pt);
        const distKm = (distMeters / 1000).toFixed(1);

        if (!pointDottedLines[index]) {
            pointDottedLines[index] = new google.maps.Polyline({
                path: [center, pt],
                strokeColor: '#EF4444',
                strokeOpacity: 0,
                icons: [{
                    icon: { path: 'M 0,-1 0,1', strokeOpacity: 1, strokeWeight: 2.5, scale: 3 },
                    offset: '0',
                    repeat: '12px',
                }],
                clickable: false,
                map: mapInstance,
            });
        } else {
            pointDottedLines[index].setPath([center, pt]);
        }

        const midPos = { lat: (center.lat + pt.lat) / 2, lng: (center.lng + pt.lng) / 2 };
        if (!pointDistanceBadges[index]) {
            pointDistanceBadges[index] = new google.maps.Marker({
                position: midPos,
                map: mapInstance,
                clickable: false,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 0,
                },
                label: {
                    text: `${distKm} KM`,
                    color: '#991B1B',
                    fontSize: '10px',
                    fontWeight: '800',
                    className: 'gmap-dist-label',
                },
            });
        } else {
            pointDistanceBadges[index].setPosition(midPos);
            pointDistanceBadges[index].setLabel({
                text: `${distKm} KM`,
                color: '#991B1B',
                fontSize: '10px',
                fontWeight: '800',
                className: 'gmap-dist-label',
            });
        }
    }

    function updateAllPointDottedLines() {
        for (let i = 0; i < polygonPoints.length; i++) {
            updatePointDottedLine(i);
        }
        recalculateMaxReach();
    }

    function updateGuideLine(targetLatLng) {
        if (!mapInstance || !mapCenterMarker || currentDrawMode !== 'draw_points' || typeof google === 'undefined') {
            hideGuideLine();
            return;
        }
        const center = getCenterCoords();
        if (!center) return;

        if (!guideDottedLine) {
            guideDottedLine = new google.maps.Polyline({
                path: [center, targetLatLng],
                strokeColor: '#DC2626',
                strokeOpacity: 0,
                icons: [{
                    icon: { path: 'M 0,-1 0,1', strokeOpacity: 0.85, strokeWeight: 2, scale: 3 },
                    offset: '0',
                    repeat: '10px',
                }],
                clickable: false,
                map: mapInstance,
            });
        } else {
            guideDottedLine.setPath([center, targetLatLng]);
        }
    }

    function hideGuideLine() {
        if (guideDottedLine) {
            guideDottedLine.setMap(null);
            guideDottedLine = null;
        }
        if (guideDistanceBadge) {
            guideDistanceBadge.setMap(null);
            guideDistanceBadge = null;
        }
    }

    function addBoundaryPoint(latlng) {
        if (!mapInstance || !mapCenterMarker || typeof google === 'undefined') return;
        const pt = { lat: Number(latlng.lat), lng: Number(latlng.lng) };
        const index = polygonPoints.length;
        polygonPoints.push(pt);

        const marker = new google.maps.Marker({
            position: pt,
            map: mapInstance,
            draggable: true,
            title: `Boundary Point #${index + 1} (Drag to reshape)`,
            label: {
                text: String(index + 1),
                color: '#FFFFFF',
                fontSize: '11px',
                fontWeight: '800',
            },
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 11,
                fillColor: '#1E3A8A',
                fillOpacity: 1,
                strokeColor: '#FFFFFF',
                strokeWeight: 2,
            },
        });

        marker.addListener('drag', function(e) {
            polygonPoints[index] = { lat: e.latLng.lat(), lng: e.latLng.lng() };
            renderPolygon();
            updatePointDottedLine(index);
            recalculateMaxReach();
        });

        marker.addListener('dragend', function() {
            triggerAutoSave();
        });

        polygonMarkers.push(marker);

        updatePointDottedLine(index);
        renderPolygon();
        recalculateMaxReach();

        const center = getCenterCoords();
        const distKm = center ? (haversineMeters(center, pt) / 1000).toFixed(1) : '0.0';
        showMapLocationStatus(`✓ Boundary Point #${polygonPoints.length} added (${distKm} KM from Main Pin).`, 'success');
    }

    window.undoLastPoint = function() {
        if (polygonPoints.length === 0) {
            showMapLocationStatus('Koi boundary point add nahi hai.', 'info');
            return;
        }
        polygonPoints.pop();

        const marker = polygonMarkers.pop();
        if (marker) marker.setMap(null);

        const line = pointDottedLines.pop();
        if (line) line.setMap(null);

        const badge = pointDistanceBadges.pop();
        if (badge) badge.setMap(null);

        renderPolygon();
        recalculateMaxReach();
        showMapLocationStatus(`↩️ Last point removed. ${polygonPoints.length} points remaining.`, 'info');
    };

    window.clearAllBoundaryPoints = function() {
        polygonPoints = [];
        polygonMarkers.forEach(m => m.setMap(null));
        polygonMarkers = [];
        pointDottedLines.forEach(l => l.setMap(null));
        pointDottedLines = [];
        pointDistanceBadges.forEach(b => b.setMap(null));
        pointDistanceBadges = [];

        if (coveragePolygon) {
            coveragePolygon.setMap(null);
            coveragePolygon = null;
        }

        hideGuideLine();

        if (coveragePolygonInput) coveragePolygonInput.value = '';
        syncCoverageInputs('0', 0);

        showMapLocationStatus('🔄 Custom territory boundary cleared. Click anywhere on the map to add fresh points.', 'info');
        window.setDrawMode('draw_points');
    };

    window.setDrawMode = function(mode) {
        currentDrawMode = mode;
        const btnAdd = document.getElementById('toolAddPoint');
        const btnPin = document.getElementById('toolMovePin');

        if (mode === 'draw_points') {
            if (btnAdd) btnAdd.classList.add('active');
            if (btnPin) btnPin.classList.remove('active');
            if (mapCenterMarker) mapCenterMarker.setDraggable(false);
            showMapLocationStatus('✏️ Custom Area Mode: Map par click karke alag-alag boundary points lagayein.', 'info');
        } else if (mode === 'move_pin') {
            if (btnAdd) btnAdd.classList.remove('active');
            if (btnPin) btnPin.classList.add('active');
            if (mapCenterMarker) mapCenterMarker.setDraggable(true);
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
        if (!mapEl || typeof google === 'undefined' || !google.maps) return;

        let curLat = parseFloat(inputLat?.value) || 26.912400;
        let curLng = parseFloat(inputLng?.value) || 75.787300;

        try {
            mapInstance = new google.maps.Map(mapEl, {
                center: { lat: curLat, lng: curLng },
                zoom: 11,
                mapTypeId: google.maps.MapTypeId.ROADMAP,
                disableDefaultUI: true,
                gestureHandling: 'greedy',
            });

            mapCenterMarker = new google.maps.Marker({
                position: { lat: curLat, lng: curLng },
                map: mapInstance,
                draggable: false,
                title: 'Center Distribution Pin',
            });

            const updateCoords = (lat, lng, fly = false, zoomLevel = null) => {
                const formattedLat = parseFloat(lat).toFixed(6);
                const formattedLng = parseFloat(lng).toFixed(6);

                if (inputLat) inputLat.value = formattedLat;
                if (inputLng) inputLng.value = formattedLng;
                if (mapDisplayCoords) mapDisplayCoords.textContent = `${parseFloat(lat).toFixed(5)}, ${parseFloat(lng).toFixed(5)}`;

                if (mapCenterMarker) {
                    mapCenterMarker.setPosition({ lat: parseFloat(lat), lng: parseFloat(lng) });
                }

                updateAllPointDottedLines();

                if (mapInstance) {
                    if (zoomLevel) {
                        mapInstance.panTo({ lat: parseFloat(lat), lng: parseFloat(lng) });
                        mapInstance.setZoom(zoomLevel);
                    } else if (fly) {
                        if (polygonPoints.length > 0 && coveragePolygon) {
                            const bounds = new google.maps.LatLngBounds();
                            bounds.extend({ lat: parseFloat(lat), lng: parseFloat(lng) });
                            polygonPoints.forEach(p => bounds.extend(p));
                            mapInstance.fitBounds(bounds);
                        } else {
                            mapInstance.panTo({ lat: parseFloat(lat), lng: parseFloat(lng) });
                            mapInstance.setZoom(12);
                        }
                    }
                }
                triggerAutoSave();
            };

            mapCenterMarker.addListener('drag', function(e) {
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();
                if (inputLat) inputLat.value = lat.toFixed(6);
                if (inputLng) inputLng.value = lng.toFixed(6);
                if (mapDisplayCoords) mapDisplayCoords.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                updateAllPointDottedLines();
            });

            mapCenterMarker.addListener('dragend', function(e) {
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();
                updateCoords(lat, lng, false);
                showMapLocationStatus(`📍 Main Pin moved to ${lat.toFixed(5)}, ${lng.toFixed(5)}`, 'success');
            });

            mapInstance.addListener('mousemove', function(e) {
                if (currentDrawMode === 'draw_points' && e.latLng) {
                    updateGuideLine({ lat: e.latLng.lat(), lng: e.latLng.lng() });
                }
            });

            mapInstance.addListener('mouseout', function() {
                hideGuideLine();
            });

            mapInstance.addListener('click', function(e) {
                if (!e.latLng) return;
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();
                if (currentDrawMode === 'move_pin') {
                    updateCoords(lat, lng, false);
                    showMapLocationStatus(`📍 Main Pin pinned at ${lat.toFixed(5)}, ${lng.toFixed(5)}`, 'success');
                } else if (currentDrawMode === 'draw_points') {
                    addBoundaryPoint({ lat, lng });
                }
            });

            if (btnZoomIn) btnZoomIn.onclick = (e) => { e.preventDefault(); mapInstance.setZoom((mapInstance.getZoom() || 11) + 1); };
            if (btnZoomOut) btnZoomOut.onclick = (e) => { e.preventDefault(); mapInstance.setZoom((mapInstance.getZoom() || 11) - 1); };
            if (btnFitCircle) {
                btnFitCircle.onclick = (e) => {
                    e.preventDefault();
                    if (mapInstance && mapCenterMarker) {
                        const centerPos = mapCenterMarker.getPosition();
                        if (polygonPoints.length > 0 && coveragePolygon) {
                            const bounds = new google.maps.LatLngBounds();
                            if (centerPos) bounds.extend(centerPos);
                            polygonPoints.forEach(p => bounds.extend(p));
                            mapInstance.fitBounds(bounds);
                        } else if (centerPos) {
                            mapInstance.setCenter(centerPos);
                            mapInstance.setZoom(11);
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
                            () => {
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

            if (coveragePolygonInput && coveragePolygonInput.value) {
                try {
                    const raw = JSON.parse(coveragePolygonInput.value);
                    if (Array.isArray(raw) && raw.length > 0) {
                        raw.forEach(pt => {
                            const pLat = parseFloat(pt.lat !== undefined ? pt.lat : pt[0]);
                            const pLng = parseFloat(pt.lng !== undefined ? pt.lng : pt[1]);
                            if (!isNaN(pLat) && !isNaN(pLng)) {
                                addBoundaryPoint({ lat: pLat, lng: pLng });
                            }
                        });
                        setTimeout(() => {
                            if (coveragePolygon && mapInstance && mapCenterMarker) {
                                const bounds = new google.maps.LatLngBounds();
                                const centerPos = mapCenterMarker.getPosition();
                                if (centerPos) bounds.extend(centerPos);
                                polygonPoints.forEach(p => bounds.extend(p));
                                mapInstance.fitBounds(bounds);
                            }
                        }, 250);
                    }
                } catch (err) {
                    console.warn('Could not parse coverage_polygon JSON:', err);
                }
            }
            const hasSavedLocation = {{ ($user->exists && $user->latitude && $user->longitude) || old('latitude') ? 'true' : 'false' }};
            const hasLocalDraft = !!localStorage.getItem(DRAFT_KEY);
            if (!hasSavedLocation && !hasLocalDraft && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (polygonPoints.length === 0) {
                            updateCoords(pos.coords.latitude, pos.coords.longitude, true, 13);
                            showMapLocationStatus(`📍 Live GPS location detected (${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)})`, 'success');
                        }
                    },
                    () => {},
                    { timeout: 8000, enableHighAccuracy: true }
                );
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

    const searchPlaces = async (query, resultsContainer, spinner, onSelect, ignoreRegion = false) => {
        query = (query || '').trim();
        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }
        if (spinner) spinner.style.display = 'block';

        try {
            const params = new URLSearchParams({
                q: query,
                lat: ignoreRegion ? '' : (inputLat?.value || ''),
                lng: ignoreRegion ? '' : (inputLng?.value || ''),
                district: ignoreRegion ? '' : (districtInput?.value || ''),
                city: ignoreRegion ? '' : (citySelect?.value || ''),
                state: ignoreRegion ? '' : (stateInput?.value || ''),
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
                searchPlaces(mapPlaceSearchInput.value, mapPlaceSearchResults, mapPlaceSpinner, handlePlaceSelected, true);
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
                    if (removeAvatarBtn) removeAvatarBtn.style.display = 'flex';
                    if (removeAvatarInput) removeAvatarInput.value = '0';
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
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
                            <label class="form-label" style="margin-bottom:0;">Document Number / ID</label>
                            <span class="kyc-verify-badge" style="display:none;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;"></span>
                        </div>
                        <input type="text" name="documents[${newIndex}][number]" class="form-control auth-input font-mono doc-number-input" placeholder="e.g. ABCDE1234F">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0;margin-top:12px;">
                    <label class="form-label">Document File (PDF, PNG, JPG, WebP - max 5MB)</label>
                    <div class="kyc-dropzone" style="border:1.5px dashed #CBD5E1;border-radius:12px;background:#F8FAFC;padding:14px;text-align:center;cursor:pointer;transition:all 0.18s ease;">
                        <input type="file" name="documents[${newIndex}][file]" class="kyc-file-input" accept=".pdf,image/png,image/jpeg,image/webp" style="display:none;">
                        <div class="kyc-dropzone-empty">
                            <div style="width:38px;height:38px;margin:0 auto 8px;border-radius:10px;background:#EFF6FF;color:#1D4ED8;display:flex;align-items:center;justify-content:center;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            </div>
                            <div style="font-size:12.5px;font-weight:700;color:#0F172A;">Drag &amp; drop document here, or <span style="color:#1D4ED8;text-decoration:underline;">browse</span></div>
                            <div style="font-size:11px;color:#64748B;margin-top:2px;">Supports PDF, PNG, JPG, WebP up to 5MB</div>
                        </div>
                        <div class="kyc-dropzone-preview" style="display:none;align-items:center;justify-content:space-between;gap:10px;text-align:left;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;padding:8px 10px;">
                            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                <img class="kyc-thumb" src="" alt="" style="display:none;width:42px;height:42px;border-radius:8px;object-fit:cover;border:1px solid #E2E8F0;">
                                <div class="kyc-file-icon" style="width:42px;height:42px;border-radius:8px;background:#EFF6FF;color:#1D4ED8;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0;">DOC</div>
                                <div style="min-width:0;">
                                    <div class="kyc-file-name" style="font-size:12.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></div>
                                    <div class="kyc-file-meta" style="font-size:11px;color:#64748B;"></div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline btn-xs kyc-clear-file" onclick="event.stopPropagation();" style="padding:4px 8px;font-size:11px;color:#DC2626;border-color:#FECACA;">Change</button>
                        </div>
                    </div>
                </div>
            `;

            docsContainer.appendChild(newCard);
            bindKycCard(newCard);
            updateDocHeadersAndCounts();
            triggerAutoSave();
        });
    }

    // =========================================================================
    // Free KYC Format + Checksum Validation & Drag-Drop Upload
    // =========================================================================
    const verhoeffD = [
        [0,1,2,3,4,5,6,7,8,9],[1,2,3,4,0,6,7,8,9,5],[2,3,4,0,1,7,8,9,5,6],
        [3,4,0,1,2,8,9,5,6,7],[4,0,1,2,3,9,5,6,7,8],[5,9,8,7,6,0,4,3,2,1],
        [6,5,9,8,7,1,0,4,3,2],[7,6,5,9,8,2,1,0,4,3],[8,7,6,5,9,3,2,1,0,4],
        [9,8,7,6,5,4,3,2,1,0]
    ];
    const verhoeffP = [
        [0,1,2,3,4,5,6,7,8,9],[1,5,7,6,2,8,3,0,9,4],[5,8,0,3,7,9,6,1,4,2],
        [8,9,1,6,0,4,3,5,2,7],[9,4,5,3,1,2,6,8,7,0],[4,2,8,6,5,7,3,9,0,1],
        [2,7,9,3,8,0,6,4,1,5],[7,0,4,6,9,1,3,2,5,8]
    ];
    function isValidAadhaarVerhoeff(num) {
        if (!/^[2-9][0-9]{11}$/.test(num)) return false;
        let c = 0;
        const rev = num.split('').reverse().map(Number);
        for (let i = 0; i < rev.length; i++) {
            c = verhoeffD[c][verhoeffP[i % 8][rev[i]]];
        }
        return c === 0;
    }

    function isValidGstinChecksum(gst) {
        if (!/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/.test(gst)) return false;
        const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        let factor = 2, sum = 0;
        for (let i = 13; i >= 0; i--) {
            const code = chars.indexOf(gst[i]);
            let addend = factor * code;
            factor = factor === 2 ? 1 : 2;
            addend = Math.floor(addend / 36) + (addend % 36);
            sum += addend;
        }
        const checkCode = (36 - (sum % 36)) % 36;
        return chars[checkCode] === gst[14];
    }

    function validateKycNumber(card) {
        const typeEl = card.querySelector('.doc-type-select');
        const numEl = card.querySelector('.doc-number-input');
        const badge = card.querySelector('.kyc-verify-badge');
        if (!typeEl || !numEl || !badge) return;

        const type = typeEl.value;
        let raw = numEl.value.trim();
        if (!raw) {
            badge.style.display = 'none';
            numEl.style.borderColor = '';
            return;
        }

        let valid = false;
        let msg = '';
        if (type === 'aadhaar') {
            const digits = raw.replace(/\D/g, '');
            if (digits.length === 12) {
                valid = isValidAadhaarVerhoeff(digits);
                msg = valid ? '✓ Valid Aadhaar (UIDAI)' : '✗ Invalid Aadhaar Checksum';
            } else {
                msg = `Enter 12 digits (${digits.length}/12)`;
            }
        } else if (type === 'pan') {
            const pan = raw.toUpperCase().replace(/\s+/g, '');
            numEl.value = pan;
            valid = /^[A-Z]{5}[0-9]{4}[A-Z]$/.test(pan);
            const types = { P: 'Individual', C: 'Company', F: 'Firm', H: 'HUF', T: 'Trust' };
            msg = valid ? `✓ Valid PAN (${types[pan[3]] || 'Entity'})` : '✗ Format: ABCDE1234F';
        } else if (type === 'gst') {
            const gst = raw.toUpperCase().replace(/\s+/g, '');
            numEl.value = gst;
            valid = isValidGstinChecksum(gst);
            msg = valid ? '✓ Valid GSTIN' : '✗ Invalid GSTIN Format/Checksum';
        } else if (type === 'voter_id') {
            const v = raw.toUpperCase().replace(/\s+/g, '');
            numEl.value = v;
            valid = /^[A-Z]{3}[0-9]{7}$/.test(v);
            msg = valid ? '✓ Valid Voter ID' : '✗ Format: ABC1234567';
        } else if (type === 'driving_license') {
            const dl = raw.toUpperCase().replace(/[\s-]+/g, '');
            valid = /^[A-Z]{2}[0-9]{2}[0-9A-Z]{9,13}$/.test(dl);
            msg = valid ? '✓ Valid DL Format' : '✗ Invalid DL Format';
        } else {
            valid = raw.length >= 4;
            msg = valid ? '✓ Recorded' : 'Min 4 chars';
        }

        badge.style.display = 'inline-flex';
        badge.textContent = msg;
        badge.style.background = valid ? '#ECFDF5' : '#FEF2F2';
        badge.style.color = valid ? '#15803D' : '#DC2626';
        badge.style.border = valid ? '1px solid #A7F3D0' : '1px solid #FECACA';
        numEl.style.borderColor = valid ? '#16A34A' : '#EF4444';
        if (typeof updateLivePreview === 'function') updateLivePreview();
    }

    function bindKycCard(card) {
        const typeEl = card.querySelector('.doc-type-select');
        const numEl = card.querySelector('.doc-number-input');
        const zone = card.querySelector('.kyc-dropzone');
        const fileInput = card.querySelector('.kyc-file-input');
        const emptyBox = card.querySelector('.kyc-dropzone-empty');
        const previewBox = card.querySelector('.kyc-dropzone-preview');
        const thumb = card.querySelector('.kyc-thumb');
        const fileIcon = card.querySelector('.kyc-file-icon');
        const fileNameEl = card.querySelector('.kyc-file-name');
        const fileMetaEl = card.querySelector('.kyc-file-meta');
        const clearBtn = card.querySelector('.kyc-clear-file');

        const updatePlaceholder = () => {
            if (!typeEl || !numEl) return;
            const placeholders = {
                aadhaar: 'e.g. 1234 5678 9012',
                pan: 'e.g. ABCDE1234F',
                gst: 'e.g. 27ABCDE1234F1Z5',
                voter_id: 'e.g. ABC1234567',
                driving_license: 'e.g. MH1420110062821',
            };
            numEl.placeholder = placeholders[typeEl.value] || 'Enter Document ID';
        };

        if (typeEl) {
            typeEl.addEventListener('change', () => {
                updatePlaceholder();
                validateKycNumber(card);
            });
            updatePlaceholder();
        }
        if (numEl) {
            numEl.addEventListener('input', () => validateKycNumber(card));
            if (numEl.value.trim()) validateKycNumber(card);
        }

        const handleFile = (file) => {
            if (!file) return;
            const allowed = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'];
            if (!allowed.includes(file.type) && !/\.(pdf|png|jpe?g|webp)$/i.test(file.name)) {
                alert('Only PDF, PNG, JPG, or WebP files are allowed.');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be under 5MB.');
                return;
            }
            const sizeKb = file.size >= 1024 * 1024
                ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
                : `${Math.max(1, Math.round(file.size / 1024))} KB`;

            if (fileNameEl) fileNameEl.textContent = file.name;
            if (fileMetaEl) fileMetaEl.textContent = `${sizeKb} • Ready to upload`;
            if (emptyBox) emptyBox.style.display = 'none';
            if (previewBox) previewBox.style.display = 'flex';

            if (file.type.startsWith('image/') && thumb && fileIcon) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    thumb.src = ev.target.result;
                    thumb.style.display = 'block';
                    fileIcon.style.display = 'none';
                    if (typeof updateLivePreview === 'function') updateLivePreview();
                };
                reader.readAsDataURL(file);
            } else if (thumb && fileIcon) {
                thumb.style.display = 'none';
                fileIcon.style.display = 'flex';
                fileIcon.textContent = file.name.toLowerCase().endsWith('.pdf') ? 'PDF' : 'DOC';
                if (typeof updateLivePreview === 'function') updateLivePreview();
            }
        };

        if (zone && fileInput) {
            zone.addEventListener('click', () => fileInput.click());
            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.style.borderColor = '#1D4ED8';
                zone.style.background = '#EFF6FF';
            });
            zone.addEventListener('dragleave', () => {
                zone.style.borderColor = '#CBD5E1';
                zone.style.background = '#F8FAFC';
            });
            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.style.borderColor = '#CBD5E1';
                zone.style.background = '#F8FAFC';
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    const dt = new DataTransfer();
                    dt.items.add(e.dataTransfer.files[0]);
                    fileInput.files = dt.files;
                    handleFile(e.dataTransfer.files[0]);
                }
            });
            fileInput.addEventListener('change', () => {
                if (fileInput.files && fileInput.files[0]) {
                    handleFile(fileInput.files[0]);
                }
            });
        }
        if (clearBtn && fileInput) {
            clearBtn.addEventListener('click', () => fileInput.click());
        }
    }

    if (docsContainer) {
        docsContainer.querySelectorAll('.doc-item-card').forEach(bindKycCard);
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

function renderReviewMapInto(elementId) {
    const mapEl = document.getElementById(elementId);
    if (!mapEl || typeof google === 'undefined' || !google.maps) return;
    const lat = parseFloat(document.getElementById('inputLatitude')?.value || document.getElementById('latitude')?.value) || 26.9124;
    const lng = parseFloat(document.getElementById('inputLongitude')?.value || document.getElementById('longitude')?.value) || 75.7873;
    const center = { lat, lng };

    const miniMap = new google.maps.Map(mapEl, {
        center,
        zoom: 11,
        mapTypeId: google.maps.MapTypeId.ROADMAP,
        disableDefaultUI: true,
        gestureHandling: 'cooperative',
    });

    new google.maps.Marker({
        position: center,
        map: miniMap,
        title: 'Center Hub Pin',
    });

    const polyRaw = document.getElementById('coverage_polygon_input')?.value || document.getElementById('coverage_polygon')?.value || '';
    if (polyRaw) {
        try {
            const pts = JSON.parse(polyRaw);
            if (Array.isArray(pts) && pts.length > 0) {
                const path = pts.map(p => ({
                    lat: parseFloat(p.lat !== undefined ? p.lat : p[0]),
                    lng: parseFloat(p.lng !== undefined ? p.lng : p[1]),
                })).filter(p => !isNaN(p.lat) && !isNaN(p.lng));

                if (path.length >= 3) {
                    new google.maps.Polygon({
                        paths: path,
                        strokeColor: '#DC2626',
                        strokeOpacity: 0.9,
                        strokeWeight: 2.5,
                        fillColor: '#EF4444',
                        fillOpacity: 0.18,
                        map: miniMap,
                    });
                } else if (path.length === 2) {
                    new google.maps.Polyline({
                        path,
                        strokeColor: '#DC2626',
                        strokeWeight: 2.5,
                        map: miniMap,
                    });
                }

                // Draw dotted lines from Center Pin to each boundary vertex + numbered vertex markers
                path.forEach((pt, idx) => {
                    new google.maps.Polyline({
                        path: [center, pt],
                        strokeColor: '#EF4444',
                        strokeOpacity: 0,
                        icons: [{
                            icon: { path: 'M 0,-1 0,1', strokeOpacity: 0.9, strokeWeight: 2, scale: 3 },
                            offset: '0',
                            repeat: '10px',
                        }],
                        map: miniMap,
                    });
                    new google.maps.Marker({
                        position: pt,
                        map: miniMap,
                        label: {
                            text: String(idx + 1),
                            color: '#FFFFFF',
                            fontSize: '10px',
                            fontWeight: '800',
                        },
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 9,
                            fillColor: '#1E3A8A',
                            fillOpacity: 1,
                            strokeColor: '#FFFFFF',
                            strokeWeight: 1.5,
                        },
                    });
                });

                if (path.length > 0) {
                    const bounds = new google.maps.LatLngBounds();
                    bounds.extend(center);
                    path.forEach(p => bounds.extend(p));
                    miniMap.fitBounds(bounds);
                }
            }
        } catch (_) {}
    }
}

function openFullPreviewModal() {
    const src = document.getElementById('reviewSummaryCard');
    const body = document.getElementById('fullAppPreviewBody');
    const modal = document.getElementById('fullAppPreviewBackdrop');
    if (!src || !body || !modal) return;
    const clone = src.cloneNode(true);
    const footer = clone.querySelector('.wizard-footer-actions');
    if (footer) footer.remove();
    const clonedMap = clone.querySelector('#step5ReviewMap');
    if (clonedMap) clonedMap.id = 'previewMiniMap';

    body.innerHTML = '';
    body.appendChild(clone);
    modal.style.display = 'flex';
    setTimeout(() => renderReviewMapInto('previewMiniMap'), 80);
}

function closeFullPreviewModal() {
    const modal = document.getElementById('fullAppPreviewBackdrop');
    if (modal) modal.style.display = 'none';
}
</script>
@endpush
