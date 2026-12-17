@extends('layouts.auth')

@section('title', 'Sign In — REDYON Enterprise ERP')

@section('content')
<div class="erp-login-wrapper">
    <!-- Left Hero Banner: Big Brand Showcase with Proper REDYON Logo -->
    <div class="erp-hero-side">
        <div class="erp-hero-mesh"></div>
        <div class="erp-hero-grid-pattern"></div>

        <div class="erp-hero-content">
            <!-- Proper Large REDYON Logo at Top-Left of Hero -->
            <div class="erp-brand-header">
                <img src="{{ asset('images/redyon_logo_clean_white.png') }}" alt="REDYON - ALWAYS READY, STAY ON" class="erp-hero-brand-logo" style="height:36px;max-width:240px;object-fit:contain;" />
                <div class="erp-brand-edition-pill">
                    <span class="pulse-dot-live"></span>
                    <span>ENTERPRISE ERP v2.0</span>
                </div>
            </div>

            <!-- Hero Main Headlines -->
            <div class="erp-hero-headline-block">
                <h2 class="erp-hero-headline">
                    Intelligent <span class="highlight-gradient">Distribution &amp; Field Force</span> ERP Platform
                </h2>
                <p class="erp-hero-subhead">
                    Centralized command &amp; control for distributor operations, live GPS geofence auditing, agent retail onboarding, and automated supply chain dispatch.
                </p>
            </div>

            <!-- Visual Feature / Metric Cards (Glassmorphism) -->
            <div class="erp-feature-grid">
                <div class="erp-feature-card">
                    <div class="erp-feature-icon-wrap icon-rose">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/>
                            <line x1="8" y1="2" x2="8" y2="18"/>
                            <line x1="16" y1="6" x2="16" y2="22"/>
                        </svg>
                    </div>
                    <div>
                        <div class="erp-feature-title">Live Geofence Boundary Engine</div>
                        <div class="erp-feature-desc">Automated distributor radius boundary check &amp; 500m proximity spacing conflict detection</div>
                    </div>
                </div>

                <div class="erp-feature-card">
                    <div class="erp-feature-icon-wrap icon-emerald">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <polyline points="9 12 11 14 15 10"/>
                        </svg>
                    </div>
                    <div>
                        <div class="erp-feature-title">Verified Agent &amp; Shop Onboarding</div>
                        <div class="erp-feature-desc">Real-time geotagged selfies, storefront photo verification, and inline status approvals</div>
                    </div>
                </div>

                <div class="erp-feature-card">
                    <div class="erp-feature-icon-wrap icon-indigo">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                        </svg>
                    </div>
                    <div>
                        <div class="erp-feature-title">End-to-End Stock &amp; Order Flow</div>
                        <div class="erp-feature-desc">Multi-tier warehouse inventory allocation, distributor dispatch, and retail store sales audit</div>
                    </div>
                </div>
            </div>

            <!-- Hero Footer Trust Badges -->
            <div class="erp-hero-footer">
                <div class="erp-trust-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <span>256-Bit SSL Encrypted</span>
                </div>
                <span>&bull;</span>
                <div class="erp-trust-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>99.9% Uptime SLA</span>
                </div>
                <span>&bull;</span>
                <div class="erp-trust-item">
                    <span>Always Ready, Stay On</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side: Clean Enterprise Login Form -->
    <div class="erp-form-side">
        <div class="erp-form-card">
            <!-- Form Header with Brand & System Badge -->
            <div class="erp-form-header">
                <div class="erp-form-brand-row">
                    <img src="{{ asset('images/redyon_logo_clean_dark.png') }}" alt="REDYON" class="erp-form-logo" style="height:32px;max-width:180px;object-fit:contain;" />
                    <span class="erp-form-sys-badge">Admin Portal</span>
                </div>
                <h1 class="erp-login-title">Sign in to Console</h1>
                <p class="erp-login-subtitle">
                    Enter your authorized administrative credentials to manage field distributors, live visits, and operations.
                </p>
            </div>

            <!-- Flash Session Alerts -->
            @if (session('success'))
                <div style="margin-bottom:18px;background:#DCFCE7;border:1px solid #86EFAC;color:#166534;padding:12px 14px;border-radius:12px;font-size:13px;font-weight:700;">
                    ✓ {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div style="margin-bottom:18px;background:#FEE2E2;border:1px solid #FCA5A5;color:#991B1B;padding:12px 14px;border-radius:12px;font-size:13px;font-weight:700;">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ route('login.submit') }}" novalidate id="erpLoginForm">
                @csrf

                <!-- Email Input Group -->
                <div class="erp-input-group">
                    <label for="email" class="erp-label">Administrator Email</label>
                    <div class="erp-input-wrap">
                        <svg class="erp-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                        </svg>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            class="erp-input @error('email') is-invalid @enderror"
                            value="{{ old('email', 'admin@redyon.com') }}"
                            placeholder="admin@redyon.com"
                            required
                            autofocus
                            autocomplete="email"
                        />
                    </div>
                    @error('email')
                        <div style="color:#DC2626;font-size:12px;font-weight:600;margin-top:4px;">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Password Input Group -->
                <div class="erp-input-group">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
                        <label for="password" class="erp-label" style="margin-bottom:0;">Password</label>
                    </div>
                    <div class="erp-input-wrap">
                        <svg class="erp-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="erp-input @error('password') is-invalid @enderror"
                            value="password123"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                            style="padding-right:42px;"
                        />
                        <button type="button" class="erp-password-toggle" onclick="togglePasswordVisibility()" aria-label="Toggle password visibility">
                            <svg id="eyeOpenIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="eyeClosedIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                <line x1="2" y1="2" x2="22" y2="22"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <div style="color:#DC2626;font-size:12px;font-weight:600;margin-top:4px;">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-erp-submit" id="loginSubmitBtn">
                    <span>Sign In to ERP Portal</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </button>
            </form>

            <!-- Fast Fill / One-Click Demo Credentials Pill -->
            <div class="quick-creds-box">
                <span style="font-size:11.5px;color:#475569;font-weight:700;">Demo Admin:</span>
                <button type="button" class="btn-quick-fill" onclick="fillAdminCredentials('admin@redyon.com', 'password123')">
                    ⚡ Fill: <strong>admin@redyon.com</strong>
                </button>
            </div>

            <!-- Form Footer -->
            <div class="erp-form-footer">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <span>Authorized Access Only &bull; Monitored Enterprise Session</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function togglePasswordVisibility() {
    var pwdInput = document.getElementById('password');
    var eyeOpen = document.getElementById('eyeOpenIcon');
    var eyeClosed = document.getElementById('eyeClosedIcon');
    if (pwdInput.type === 'password') {
        pwdInput.type = 'text';
        eyeOpen.style.display = 'none';
        eyeClosed.style.display = 'block';
    } else {
        pwdInput.type = 'password';
        eyeOpen.style.display = 'block';
        eyeClosed.style.display = 'none';
    }
}

function fillAdminCredentials(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
    if (window.toastSuccess) {
        window.toastSuccess('Admin credentials filled!');
    }
}
</script>
@endpush
