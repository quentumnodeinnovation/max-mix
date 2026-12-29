@extends('layouts.app')

@push('styles')
<style>
.profile-sharp .card,
.profile-sharp .profile-account-card,
.profile-sharp .btn,
.profile-sharp .auth-input,
.profile-sharp .form-readonly-badge-input,
.profile-sharp .badge,
.profile-sharp .card-header-icon-wrap,
.profile-sharp .profile-avatar-frame-wrap,
.profile-sharp .profile-avatar-preview-img,
.profile-sharp .profile-dummy-avatar-box,
.profile-sharp .avatar-remove-btn,
.profile-sharp .password-toggle-btn,
.profile-sharp .profile-upload-filename,
.profile-sharp .account-stat-item,
.profile-sharp .profile-meta-row {
    border-radius: 2px !important;
}
.profile-sharp .card {
    border: 1px solid #CBD5E1 !important;
    border-top: 3px solid #2563EB !important;
    box-shadow: none !important;
}
.profile-sharp .card-header {
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    padding: 14px 18px;
}
.profile-sharp .card-header-icon-wrap {
    border: 1px solid #BFDBFE;
    background: #EFF6FF;
    color: #1D4ED8;
}
.profile-sharp .auth-input {
    border: 1px solid #CBD5E1 !important;
    height: 40px;
}
.profile-sharp .auth-input:focus {
    border-color: #2563EB !important;
    box-shadow: none !important;
}
.profile-sharp .form-readonly-badge-input {
    border: 1px solid #CBD5E1;
    background: #F8FAFC;
    min-height: 40px;
}
.profile-sharp .profile-avatar-frame-wrap {
    border: 1px solid #CBD5E1 !important;
    background: #F8FAFC;
}
.profile-sharp .dummy-avatar-svg rect {
    rx: 2px !important;
}
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar profile-sharp" aria-label="Profile Page Sub-Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Profile &amp; Security</h1>
            </div>

            <div class="profile-toolbar-right">
                <a href="{{ route('dashboard') }}" class="btn btn-outline btn-sm">
                    Dashboard
                </a>
                <button type="submit" form="profileForm" class="btn btn-primary btn-sm profile-save-btn">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>Save Changes</span>
                </button>
            </div>
        </div>

        <nav class="profile-toolbar-tabs" aria-label="Profile navigation sections">
            <!-- <a href="#section-identity" class="profile-tab-link active">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                <span>Photo &amp; Identity</span>
            </a>
            <a href="#section-personal" class="profile-tab-link">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Personal Details</span>
            </a>
            <a href="#section-security" class="profile-tab-link">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Security &amp; Password</span>
            </a>
            <a href="#section-account-card" class="profile-tab-link">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                <span>Account Overview</span>
            </a> -->
        </nav>
    </section>
@endsection

@section('content')
    <div class="profile-sharp">
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="profileForm" novalidate>
        @csrf
        @method('PUT')
        <input type="hidden" name="remove_avatar" id="removeAvatarInput" value="0">
        <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;">

        <div class="profile-layout-grid">
            <div class="profile-main-stack">
                <!-- Card 1: Photo & Identity -->
                <div class="card" id="section-identity">
                    <div class="card-header">
                        <div class="card-header-icon-wrap">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                <circle cx="12" cy="13" r="4"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="card-title">Profile Photo &amp; Avatar</h2>
                            <p class="card-subtitle">Upload a professional photo or avatar for your console identity.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="profile-avatar-upload-row">
                            <div class="profile-avatar-frame-wrap" id="avatarFrameWrap" title="Click or drop image to upload">
                                <!-- Live / Existing preview image -->
                                <img
                                    id="avatarPreviewImg"
                                    src="{{ $user->avatarUrl() ?: '' }}"
                                    alt="{{ $user->name }}"
                                    class="profile-avatar-preview-img"
                                    style="{{ $user->avatarUrl() ? '' : 'display:none;' }}"
                                >

                                <!-- Proper Dummy Photo SVG (displayed when no photo exists or when removed) -->
                                <div id="dummyPhotoContainer" class="profile-dummy-avatar-box" style="{{ $user->avatarUrl() ? 'display:none;' : '' }}">
                                    <svg class="dummy-avatar-svg" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="120" height="120" rx="60" fill="url(#dummyAvatarGrad)" />
                                        <defs>
                                            <linearGradient id="dummyAvatarGrad" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">
                                                <stop stop-color="#4338CA" />
                                                <stop offset="1" stop-color="#6D28D9" />
                                            </linearGradient>
                                        </defs>
                                        <circle cx="60" cy="46" r="22" fill="#FFFFFF" fill-opacity="0.95" />
                                        <path d="M26 106C26 87 41.5 75 60 75C78.5 75 94 87 94 106" fill="#FFFFFF" fill-opacity="0.95" />
                                    </svg>
                                    <span class="dummy-avatar-initials" id="dummyInitials">{{ $user->initials() }}</span>
                                </div>

                                <!-- Remove "X" button (shown only when a photo exists or preview is loaded) -->
                                <button
                                    type="button"
                                    id="removeAvatarBtn"
                                    class="avatar-remove-btn"
                                    title="Remove photo &amp; revert to default dummy photo"
                                    aria-label="Remove photo"
                                    style="{{ $user->avatarUrl() ? 'display:flex;' : 'display:none;' }}"
                                >
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                                        <line x1="18" y1="6" x2="6" y2="18"/>
                                        <line x1="6" y1="6" x2="18" y2="18"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="profile-avatar-meta">
                                <div class="profile-avatar-action-btns">
                                    <button type="button" class="btn btn-outline btn-sm" id="triggerUploadBtn">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                        <span>Upload New Photo</span>
                                    </button>
                                    <button type="button" class="btn btn-ghost btn-sm" id="resetPhotoBtn" style="{{ $user->avatarUrl() ? '' : 'display:none;' }}">
                                        <span>Reset to Default</span>
                                    </button>
                                </div>
                                <p class="profile-avatar-guidelines">
                                    Upload a square JPG, PNG, WebP or GIF. Maximum file size: <strong>2MB</strong>.<br>
                                    Your photo is displayed across the top header, sidebar, and activity logs.
                                </p>
                                <div id="avatarFileName" class="profile-upload-filename" style="display:none;"></div>
                                @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Personal Details -->
                <div class="card" id="section-personal">
                    <div class="card-header">
                        <div class="card-header-icon-wrap">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="card-title">Personal Details</h2>
                            <p class="card-subtitle">Update your official name, primary email address, and contact number.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="name" class="form-label">Full Name <span class="required-star">*</span></label>
                                <div class="input-icon-wrap">
                                    <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <input
                                        id="name"
                                        type="text"
                                        name="name"
                                        class="auth-input @error('name') is-invalid @enderror"
                                        value="{{ old('name', $user->name) }}"
                                        required
                                        placeholder="e.g. Rahul Sharma"
                                    >
                                </div>
                                @error('name') <span class="field-error">{{ $message }}</span> @enderror
                            </div>

                            <div class="form-group">
                                <label for="email" class="form-label">Email Address <span class="required-star">*</span></label>
                                <div class="input-icon-wrap">
                                    <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                                    </svg>
                                    <input
                                        id="email"
                                        type="email"
                                        name="email"
                                        class="auth-input @error('email') is-invalid @enderror"
                                        value="{{ old('email', $user->email) }}"
                                        required
                                        placeholder="name@company.com"
                                    >
                                </div>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="phone" class="form-label">Phone Number</label>
                                <div class="input-icon-wrap">
                                    <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                    </svg>
                                    <input
                                        id="phone"
                                        type="text"
                                        name="phone"
                                        class="auth-input @error('phone') is-invalid @enderror"
                                        value="{{ old('phone', $user->phone) }}"
                                        placeholder="+91 9876543210"
                                    >
                                </div>
                                @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                            </div>

                            <div class="form-group">
                                <label class="form-label">Assigned Role</label>
                                <div class="form-readonly-badge-input">
                                    <span class="badge badge-purple">{{ strtoupper($user->role) }}</span>
                                    <span class="readonly-note">Managed by System Administrators</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Security & Password -->
                <div class="card" id="section-security">
                    <div class="card-header">
                        <div class="card-header-icon-wrap">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="card-title">Security &amp; Password</h2>
                            <p class="card-subtitle">Keep your account safe by updating your password periodically.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="current_password" class="form-label">Current Password</label>
                            <div class="input-icon-wrap password-wrap">
                                <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                                <input
                                    id="current_password"
                                    type="password"
                                    name="current_password"
                                    class="auth-input has-trailing @error('current_password') is-invalid @enderror"
                                    placeholder="Enter current password to set a new password"
                                    autocomplete="current-password"
                                >
                                <button type="button" class="password-toggle" data-toggle-password="current_password" aria-label="Toggle password visibility">
                                    <svg data-eye-open width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg data-eye-closed width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>
                                    </svg>
                                </button>
                            </div>
                            @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="new_password" class="form-label">New Password</label>
                                <div class="input-icon-wrap password-wrap">
                                    <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-1V7a5 5 0 0 0-5-5z"/>
                                    </svg>
                                    <input
                                        id="new_password"
                                        type="password"
                                        name="new_password"
                                        class="auth-input has-trailing @error('new_password') is-invalid @enderror"
                                        placeholder="Minimum 6 characters"
                                        autocomplete="new-password"
                                    >
                                    <button type="button" class="password-toggle" data-toggle-password="new_password" aria-label="Toggle password visibility">
                                        <svg data-eye-open width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg data-eye-closed width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('new_password') <span class="field-error">{{ $message }}</span> @enderror
                            </div>

                            <div class="form-group">
                                <label for="new_password_confirmation" class="form-label">Confirm New Password</label>
                                <div class="input-icon-wrap password-wrap">
                                    <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                    <input
                                        id="new_password_confirmation"
                                        type="password"
                                        name="new_password_confirmation"
                                        class="auth-input has-trailing"
                                        placeholder="Re-type new password"
                                        autocomplete="new-password"
                                    >
                                    <button type="button" class="password-toggle" data-toggle-password="new_password_confirmation" aria-label="Toggle password visibility">
                                        <svg data-eye-open width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg data-eye-closed width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="profile-form-footer">
                            <button type="submit" class="btn btn-primary profile-save-btn">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                    <polyline points="17 21 17 13 7 13 7 21"/>
                                    <polyline points="7 3 7 8 15 8"/>
                                </svg>
                                <span>Save Profile Changes</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Account Summary Card -->
            <div class="profile-side-stack" id="section-account-card">
                <div class="card profile-summary-card">
                    <div class="profile-card-banner">
                        <div class="profile-card-avatar-outer">
                            <img
                                id="sideSummaryAvatarImg"
                                src="{{ $user->avatarUrl() ?: '' }}"
                                alt="{{ $user->name }}"
                                class="profile-card-avatar-img"
                                style="{{ $user->avatarUrl() ? '' : 'display:none;' }}"
                            >
                            <div id="sideSummaryDummyAvatar" class="profile-card-avatar-dummy" style="{{ $user->avatarUrl() ? 'display:none;' : '' }}">
                                <span id="sideSummaryInitials">{{ $user->initials() }}</span>
                            </div>
                            <span class="profile-status-online-dot" title="Account Status: Active"></span>
                        </div>
                    </div>

                    <div class="card-body profile-summary-body">
                        <div class="profile-summary-header">
                            <h3 class="profile-summary-name" id="summaryDisplayName">{{ $user->name }}</h3>
                            <p class="profile-summary-email" id="summaryDisplayEmail">{{ $user->email }}</p>
                            <div class="profile-summary-badges">
                                <span class="badge badge-purple">{{ strtoupper($user->role) }}</span>
                                @if ($user->is_verified)
                                    <span class="badge badge-success">Verified</span>
                                @endif
                            </div>
                        </div>

                        <div class="profile-meta-list">
                            <div class="profile-meta-item">
                                <span class="meta-label">Distributor Code</span>
                                <strong class="meta-val font-mono">{{ $user->distributor_code ?: 'N/A' }}</strong>
                            </div>
                            <div class="profile-meta-item">
                                <span class="meta-label">Territory</span>
                                <strong class="meta-val">{{ $user->territory_name ?: 'General Region' }}</strong>
                            </div>
                            <div class="profile-meta-item">
                                <span class="meta-label">Onboarded Shops</span>
                                <strong class="meta-val">{{ $user->agents_count }} shops</strong>
                            </div>
                            <div class="profile-meta-item">
                                <span class="meta-label">Tracking Routes</span>
                                <strong class="meta-val">{{ $user->tracking_sessions_count }} sessions</strong>
                            </div>
                            <div class="profile-meta-item">
                                <span class="meta-label">Last Login</span>
                                <strong class="meta-val">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Active session' }}</strong>
                            </div>
                            <div class="profile-meta-item">
                                <span class="meta-label">Security Protocol</span>
                                <strong class="meta-val" style="color:var(--success);">SSL 256-Bit &bull; Active</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const avatarInput = document.getElementById('avatarInput');
    const triggerUploadBtn = document.getElementById('triggerUploadBtn');
    const avatarFrameWrap = document.getElementById('avatarFrameWrap');
    const avatarPreviewImg = document.getElementById('avatarPreviewImg');
    const dummyPhotoContainer = document.getElementById('dummyPhotoContainer');
    const removeAvatarBtn = document.getElementById('removeAvatarBtn');
    const resetPhotoBtn = document.getElementById('resetPhotoBtn');
    const removeAvatarInput = document.getElementById('removeAvatarInput');
    const avatarFileName = document.getElementById('avatarFileName');

    const sideSummaryAvatarImg = document.getElementById('sideSummaryAvatarImg');
    const sideSummaryDummyAvatar = document.getElementById('sideSummaryDummyAvatar');

    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const summaryDisplayName = document.getElementById('summaryDisplayName');
    const summaryDisplayEmail = document.getElementById('summaryDisplayEmail');
    const dummyInitials = document.getElementById('dummyInitials');
    const sideSummaryInitials = document.getElementById('sideSummaryInitials');

    // Trigger file chooser
    const openFileChooser = () => avatarInput && avatarInput.click();
    if (triggerUploadBtn) triggerUploadBtn.addEventListener('click', openFileChooser);
    if (avatarFrameWrap) {
        avatarFrameWrap.addEventListener('click', (e) => {
            if (e.target.closest('#removeAvatarBtn')) return;
            openFileChooser();
        });
    }

    // Drag and Drop
    if (avatarFrameWrap) {
        ['dragenter', 'dragover'].forEach(eventName => {
            avatarFrameWrap.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                avatarFrameWrap.style.boxShadow = '0 0 0 3px #4338CA, 0 8px 20px rgba(67, 56, 202, 0.3)';
            });
        });
        ['dragleave', 'drop'].forEach(eventName => {
            avatarFrameWrap.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                avatarFrameWrap.style.boxShadow = '';
            });
        });
        avatarFrameWrap.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                avatarInput.files = e.dataTransfer.files;
                handleFileSelect(avatarInput.files[0]);
            }
        });
    }

    // File change handler
    const handleFileSelect = (file) => {
        if (!file) return;

        // Check if image
        if (!file.type.match('image.*')) {
            alert('Please select an image file (PNG, JPG, WebP, GIF).');
            avatarInput.value = '';
            return;
        }

        // Max 2MB
        if (file.size > 2 * 1024 * 1024) {
            alert('The selected image is larger than 2MB. Please choose a smaller image.');
            avatarInput.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            const dataUrl = e.target.result;

            // Show main preview image
            avatarPreviewImg.src = dataUrl;
            avatarPreviewImg.style.display = 'block';
            dummyPhotoContainer.style.display = 'none';

            // Show "X" remove button
            removeAvatarBtn.style.display = 'flex';
            if (resetPhotoBtn) resetPhotoBtn.style.display = 'inline-flex';

            // Reset remove flag
            removeAvatarInput.value = '0';

            // Update side card preview
            if (sideSummaryAvatarImg) {
                sideSummaryAvatarImg.src = dataUrl;
                sideSummaryAvatarImg.style.display = 'block';
            }
            if (sideSummaryDummyAvatar) {
                sideSummaryDummyAvatar.style.display = 'none';
            }

            // Display file name badge
            if (avatarFileName) {
                avatarFileName.textContent = 'Selected: ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
                avatarFileName.style.display = 'inline-flex';
            }
        };
        reader.readAsDataURL(file);
    };

    if (avatarInput) {
        avatarInput.addEventListener('change', (e) => {
            if (e.target.files && e.target.files[0]) {
                handleFileSelect(e.target.files[0]);
            }
        });
    }

    // Revert to proper dummy photo when "X" button or reset is clicked
    const clearAvatar = () => {
        if (avatarInput) avatarInput.value = '';
        if (removeAvatarInput) removeAvatarInput.value = '1';

        // Clear and hide preview image
        avatarPreviewImg.style.display = 'none';
        avatarPreviewImg.src = '';

        // Display proper dummy photo
        dummyPhotoContainer.style.display = 'flex';

        // Hide "X" button and reset button
        removeAvatarBtn.style.display = 'none';
        if (resetPhotoBtn) resetPhotoBtn.style.display = 'none';
        if (avatarFileName) avatarFileName.style.display = 'none';

        // Revert side card to dummy photo
        if (sideSummaryAvatarImg) {
            sideSummaryAvatarImg.style.display = 'none';
            sideSummaryAvatarImg.src = '';
        }
        if (sideSummaryDummyAvatar) {
            sideSummaryDummyAvatar.style.display = 'flex';
        }
    };

    if (removeAvatarBtn) removeAvatarBtn.addEventListener('click', clearAvatar);
    if (resetPhotoBtn) resetPhotoBtn.addEventListener('click', clearAvatar);

    // Live update name and initials on typing
    const computeInitials = (text) => {
        const parts = text.trim().split(/\s+/).filter(Boolean);
        let letters = '';
        for (let i = 0; i < Math.min(parts.length, 2); i++) {
            letters += parts[i].charAt(0).toUpperCase();
        }
        return letters || 'MM';
    };

    if (nameInput) {
        nameInput.addEventListener('input', () => {
            const val = nameInput.value.trim() || 'Your Name';
            if (summaryDisplayName) summaryDisplayName.textContent = val;
            const inits = computeInitials(val);
            if (dummyInitials) dummyInitials.textContent = inits;
            if (sideSummaryInitials) sideSummaryInitials.textContent = inits;
        });
    }

    if (emailInput && summaryDisplayEmail) {
        emailInput.addEventListener('input', () => {
            summaryDisplayEmail.textContent = emailInput.value.trim() || 'email@example.com';
        });
    }

    // Active tab smooth scroll & highlight
    const tabLinks = document.querySelectorAll('.profile-tab-link');
    tabLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            const targetId = link.getAttribute('href');
            if (targetId && targetId.startsWith('#')) {
                const targetEl = document.querySelector(targetId);
                if (targetEl) {
                    e.preventDefault();
                    tabLinks.forEach(l => l.classList.remove('active'));
                    link.classList.add('active');
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });
});
</script>
@endpush
