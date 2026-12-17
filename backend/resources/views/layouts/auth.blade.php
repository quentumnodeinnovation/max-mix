<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — REDYON Enterprise ERP</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>
    /* NAND ERP Style Enterprise Split-Screen Authentication */
    .erp-auth-body {
        min-height: 100vh;
        margin: 0;
        padding: 0;
        background-color: #0A0D17;
        font-family: -apple-system, BlinkMacSystemFont, "Inter", "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        color: #0F172A;
        box-sizing: border-box;
        overflow-x: hidden;
    }

    .erp-login-wrapper {
        display: flex;
        min-height: 100vh;
        width: 100%;
    }

    /* Left Hero Brand Side */
    .erp-hero-side {
        flex: 1.15;
        position: relative;
        background: linear-gradient(135deg, #0A0D17 0%, #15102A 40%, #1E1B4B 100%);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 56px 64px;
        overflow: hidden;
        color: #FFFFFF;
        border-right: 1px solid rgba(255, 255, 255, 0.08);
    }

    .erp-hero-mesh {
        position: absolute;
        inset: 0;
        background-image: 
            radial-gradient(circle at 20% 25%, rgba(225, 29, 72, 0.22) 0%, transparent 45%),
            radial-gradient(circle at 80% 75%, rgba(79, 70, 229, 0.25) 0%, transparent 50%),
            radial-gradient(circle at 50% 50%, rgba(147, 51, 234, 0.12) 0%, transparent 60%);
        pointer-events: none;
    }

    .erp-hero-grid-pattern {
        position: absolute;
        inset: 0;
        background-size: 36px 36px;
        background-image: 
            linear-gradient(to right, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
        pointer-events: none;
    }

    .erp-hero-content {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        height: 100%;
        justify-content: space-between;
    }

    .erp-brand-header {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 36px;
    }

    .erp-hero-brand-logo {
        height: 52px;
        max-width: 230px;
        object-fit: contain;
        filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.45));
    }

    .erp-brand-edition-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.6px;
        color: #F8FAFC;
        backdrop-filter: blur(8px);
    }

    .pulse-dot-live {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #10B981;
        box-shadow: 0 0 8px #10B981;
        animation: pulseDotLive 1.5s infinite;
    }

    @keyframes pulseDotLive {
        0% { transform: scale(0.9); opacity: 0.7; }
        50% { transform: scale(1.3); opacity: 1; }
        100% { transform: scale(0.9); opacity: 0.7; }
    }

    .erp-hero-headline-block {
        margin-bottom: 32px;
    }

    .erp-hero-headline {
        font-size: 34px;
        font-weight: 900;
        line-height: 1.25;
        letter-spacing: -0.6px;
        color: #FFFFFF;
        margin-bottom: 12px;
        max-width: 540px;
    }

    .erp-hero-headline .highlight-gradient {
        background: linear-gradient(135deg, #F43F5E 0%, #FB7185 50%, #FDA4AF 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .erp-hero-subhead {
        font-size: 14.5px;
        line-height: 1.6;
        color: #94A3B8;
        max-width: 520px;
    }

    .erp-feature-grid {
        display: flex;
        flex-direction: column;
        gap: 14px;
        margin-bottom: 36px;
        max-width: 520px;
    }

    .erp-feature-card {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px 20px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.09);
        backdrop-filter: blur(10px);
        transition: all 0.2s ease-in-out;
    }

    .erp-feature-card:hover {
        background: rgba(255, 255, 255, 0.07);
        border-color: rgba(255, 255, 255, 0.18);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
    }

    .erp-feature-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .icon-rose { background: rgba(244, 63, 94, 0.15); color: #FB7185; border: 1px solid rgba(244, 63, 94, 0.3); }
    .icon-indigo { background: rgba(99, 102, 241, 0.15); color: #A5B4FC; border: 1px solid rgba(99, 102, 241, 0.3); }
    .icon-emerald { background: rgba(16, 185, 129, 0.15); color: #6EE7B7; border: 1px solid rgba(16, 185, 129, 0.3); }

    .erp-feature-title {
        font-size: 14px;
        font-weight: 800;
        color: #FFFFFF;
        margin-bottom: 2px;
    }
    .erp-feature-desc {
        font-size: 12px;
        color: #94A3B8;
        line-height: 1.4;
    }

    .erp-hero-footer {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-top: 24px;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        font-size: 12px;
        color: #64748B;
    }
    .erp-trust-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
    }

    /* Right Form Side */
    .erp-form-side {
        flex: 0.85;
        background: #F8FAFC;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 32px;
        position: relative;
    }

    .erp-form-card {
        width: 100%;
        max-width: 430px;
        background: #FFFFFF;
        border-radius: 22px;
        padding: 38px 36px 32px;
        box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(226, 232, 240, 0.9);
    }

    .erp-form-brand-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
    }

    .erp-form-logo {
        height: 38px;
        max-width: 170px;
        object-fit: contain;
    }

    .erp-form-sys-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #EFF6FF;
        border: 1px solid #DBEAFE;
        color: #1D4ED8;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
    }

    .erp-login-title {
        font-size: 24px;
        font-weight: 900;
        color: #0F172A;
        letter-spacing: -0.4px;
        margin-bottom: 6px;
    }

    .erp-login-subtitle {
        font-size: 13px;
        color: #64748B;
        line-height: 1.5;
        margin-bottom: 24px;
    }

    /* Form Inputs */
    .erp-input-group {
        margin-bottom: 18px;
    }
    .erp-label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 7px;
    }
    .erp-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .erp-input-icon {
        position: absolute;
        left: 14px;
        width: 18px;
        height: 18px;
        color: #94A3B8;
        pointer-events: none;
    }
    .erp-input {
        width: 100%;
        padding: 12px 14px 12px 42px;
        border-radius: 12px;
        border: 1.5px solid #CBD5E1;
        background: #FFFFFF;
        color: #0F172A;
        font-size: 13.5px;
        font-weight: 600;
        outline: none;
        transition: all 0.15s ease-in-out;
        box-sizing: border-box;
    }
    .erp-input:focus {
        border-color: #E11D48;
        box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.12);
    }
    .erp-input.is-invalid {
        border-color: #DC2626;
        background: #FEF2F2;
    }

    .erp-password-toggle {
        position: absolute;
        right: 12px;
        background: none;
        border: none;
        cursor: pointer;
        padding: 4px;
        color: #64748B;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .erp-password-toggle:hover {
        color: #0F172A;
    }

    /* Submit Button */
    .btn-erp-submit {
        width: 100%;
        padding: 13px;
        border-radius: 12px;
        border: none;
        background: linear-gradient(135deg, #E11D48 0%, #BE123C 100%);
        color: #FFFFFF;
        font-size: 14.5px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.18s ease-in-out;
        box-shadow: 0 8px 20px rgba(225, 29, 72, 0.3);
        margin-top: 10px;
    }
    .btn-erp-submit:hover {
        background: linear-gradient(135deg, #BE123C 0%, #9F1239 100%);
        transform: translateY(-1.5px);
        box-shadow: 0 10px 24px rgba(225, 29, 72, 0.38);
    }
    .btn-erp-submit:active {
        transform: translateY(0);
    }

    /* Quick Fill Demo Credentials */
    .quick-creds-box {
        margin-top: 20px;
        padding: 10px 14px;
        background: #F1F5F9;
        border: 1px dashed #CBD5E1;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .btn-quick-fill {
        border: none;
        background: #0F172A;
        color: #FFFFFF;
        padding: 5px 10px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-quick-fill:hover {
        background: #E11D48;
    }

    .erp-form-footer {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        margin-top: 22px;
        font-size: 11.5px;
        color: #94A3B8;
        font-weight: 600;
    }

    /* Mobile Responsive */
    @media (max-width: 991px) {
        .erp-login-wrapper {
            flex-direction: column;
        }
        .erp-hero-side {
            padding: 36px 24px;
        }
        .erp-feature-grid, .erp-hero-footer {
            display: none;
        }
        .erp-form-side {
            padding: 32px 18px 48px;
        }
        .erp-hero-headline {
            font-size: 24px;
        }
    }
    </style>
    @stack('styles')
</head>
<body class="erp-auth-body">
    @yield('content')

    <!-- Global Modern Toast Container -->
    <div id="toastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <!-- Server Flash & Validation Notifications Payload -->
    <script id="serverNotificationPayload" type="application/json">
        {!! json_encode([
            'success' => session('success'),
            'error' => session('error'),
            'errors' => $errors->all(),
            'errorMap' => $errors->toArray()
        ]) !!}
    </script>

    <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
    @stack('scripts')
</body>
</html>
