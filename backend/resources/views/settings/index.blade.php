@extends('layouts.app')

@php
    $activeSection = ($section ?? 'google') === 'rules' ? 'rules' : 'google';
    $pageLabel = $activeSection === 'rules' ? 'Radius & Operational Rules' : 'Google API Settings';
@endphp

@section('title', $pageLabel . ' | REDYON Enterprise')
@section('breadcrumb', 'Settings / ' . $pageLabel)
@section('page_title', $pageLabel)

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="{{ $pageLabel }} Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $pageLabel }}</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <a href="{{ route('dashboard') }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Dashboard</a>
                <button type="submit" form="settingsForm" class="btn btn-primary btn-sm" style="border-radius:2px;font-weight:700;display:inline-flex;align-items:center;gap:5px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>Save Settings</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
<style>
.set-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-top: 3px solid #2563EB;
    border-radius: 2px;
    overflow: hidden;
    max-width: 920px;
}
.set-card-head {
    padding: 16px 20px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.set-card-body {
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.set-input {
    width: 100%;
    height: 40px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    font-size: 13.5px;
    color: #0F172A;
    background: #FFFFFF;
    box-sizing: border-box;
    outline: none;
}
.set-input:focus {
    border-color: #2563EB;
}
.set-label {
    display: block;
    font-size: 12px;
    font-weight: 800;
    color: #1E293B;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 6px;
}
.set-help {
    display: block;
    font-size: 11.5px;
    color: #64748B;
    margin-top: 5px;
}
.set-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 9px;
    border-radius: 2px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
</style>

<div style="display:flex;flex-direction:column;gap:14px;">
    @if ($errors->any())
        <div style="max-width:920px;background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:12px 16px;border-radius:2px;font-size:13px;">
            <div style="font-weight:800;margin-bottom:4px;">Please fix the following:</div>
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" id="settingsForm">
        @csrf
        <input type="hidden" name="section" value="{{ $activeSection }}">

        @if ($activeSection === 'google')
            <!-- Google Maps & Places API Card -->
            <div class="set-card">
                <div class="set-card-head">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="width:38px;height:38px;border-radius:2px;border:1px solid #BFDBFE;background:#EFF6FF;color:#1D4ED8;display:grid;place-items:center;flex-shrink:0;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </div>
                        <div>
                            <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Google Maps &amp; Places API</h2>
                            <span style="font-size:12px;color:#64748B;">Live auto-suggest for shops, addresses &amp; coordinates</span>
                        </div>
                    </div>

                    @if (!empty($googleKey))
                        <span class="set-badge" style="background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;">Active</span>
                    @else
                        <span class="set-badge" style="background:#FFFBEB;color:#B45309;border:1px solid #FCD34D;">Not Configured</span>
                    @endif
                </div>

                <div class="set-card-body">
                    <div style="background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:11px 14px;font-size:12.5px;color:#475569;">
                        API key is stored securely in <code style="background:#E2E8F0;padding:1px 5px;border-radius:2px;font-size:11.5px;">app_settings</code> table — no <code style="background:#E2E8F0;padding:1px 5px;border-radius:2px;font-size:11.5px;">.env</code> edits needed.
                    </div>

                    <div>
                        <label for="google_maps_api_key" class="set-label">Google Places API Key (Places API New)</label>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <div style="position:relative;flex:1;">
                                <input type="password"
                                       id="google_maps_api_key"
                                       name="google_maps_api_key"
                                       value="{{ old('google_maps_api_key', $googleKey) }}"
                                       placeholder="AIzaSy..."
                                       autocomplete="off"
                                       spellcheck="false"
                                       class="set-input"
                                       style="font-family:monospace;padding-right:42px;">
                                <button type="button"
                                        onclick="toggleKeyVisibility()"
                                        id="toggleEyeBtn"
                                        title="Show / Hide API Key"
                                        style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:0;cursor:pointer;color:#64748B;font-size:13px;font-weight:700;">
                                    Show
                                </button>
                            </div>
                            <button type="button"
                                    id="btnLiveTest"
                                    onclick="testApiKey()"
                                    style="height:40px;padding:0 16px;border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;color:#0F172A;font-size:12.5px;font-weight:700;cursor:pointer;white-space:nowrap;">
                                Test Connection
                            </button>
                        </div>
                        <span class="set-help">Ensure Google Cloud Console has <strong>Places API (New)</strong> enabled and billing linked.</span>
                    </div>

                    <div id="testResultBox" style="display:none;padding:12px 14px;border-radius:2px;font-size:12.5px;"></div>

                    <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;cursor:pointer;">
                        <input type="checkbox"
                               id="google_places_enabled"
                               name="google_places_enabled"
                               value="1"
                               {{ $googlePlacesEnabled ? 'checked' : '' }}
                               style="width:16px;height:16px;cursor:pointer;accent-color:#2563EB;">
                        <span style="font-size:13px;font-weight:600;color:#1E293B;">Enable Live Google Places Shop Auto-Suggestions</span>
                    </label>
                </div>
            </div>
        @else
            <!-- Radius & Operational Rules Card -->
            <div class="set-card">
                <div class="set-card-head">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="width:38px;height:38px;border-radius:2px;border:1px solid #FCD34D;background:#FFFBEB;color:#B45309;display:grid;place-items:center;flex-shrink:0;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/></svg>
                        </div>
                        <div>
                            <h2 style="font-size:15.5px;font-weight:800;color:#0F172A;margin:0;">Radius &amp; Operational Rules</h2>
                            <span style="font-size:12px;color:#64748B;">Territory conflict protection distance &amp; enterprise brand parameters</span>
                        </div>
                    </div>
                </div>

                <div class="set-card-body">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:16px;">
                        <div>
                            <label for="brand_name" class="set-label">Enterprise Brand Name</label>
                            <input type="text"
                                   id="brand_name"
                                   name="brand_name"
                                   value="{{ old('brand_name', $brandName) }}"
                                   required
                                   class="set-input">
                            <span class="set-help">Used across sidebar, invoices, and welcome briefs.</span>
                        </div>

                        <div>
                            <label for="agent_min_distance_m" class="set-label">Partner Conflict Radius (Meters)</label>
                            <input type="number"
                                   id="agent_min_distance_m"
                                   name="agent_min_distance_m"
                                   value="{{ old('agent_min_distance_m', $minAgentDistance) }}"
                                   min="50"
                                   max="50000"
                                   required
                                   class="set-input">
                            <span class="set-help">Minimum gap between retail partners before conflict alert triggers (50m – 50,000m).</span>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </form>
</div>
@endsection

@push('scripts')
<script>
function toggleKeyVisibility() {
    const input = document.getElementById('google_maps_api_key');
    const btn = document.getElementById('toggleEyeBtn');
    if (!input || !btn) return;
    const isPwd = input.type === 'password';
    input.type = isPwd ? 'text' : 'password';
    btn.textContent = isPwd ? 'Hide' : 'Show';
}

async function testApiKey() {
    const input = document.getElementById('google_maps_api_key');
    const btn = document.getElementById('btnLiveTest');
    const box = document.getElementById('testResultBox');
    if (!input || !btn || !box) return;

    btn.disabled = true;
    btn.textContent = 'Testing...';
    box.style.display = 'none';

    try {
        const res = await fetch(@json(route('settings.test-google-key')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ api_key: input.value.trim() }),
        });
        const data = await res.json();
        box.style.display = 'block';
        if (res.ok && data.status === 'success') {
            box.style.background = '#ECFDF5';
            box.style.border = '1px solid #86EFAC';
            box.style.color = '#065F46';
            box.textContent = data.message || 'Google Places API key is valid and working!';
        } else {
            box.style.background = '#FEF2F2';
            box.style.border = '1px solid #FCA5A5';
            box.style.color = '#991B1B';
            box.textContent = data.message || 'Connection test failed.';
        }
    } catch (e) {
        box.style.display = 'block';
        box.style.background = '#FEF2F2';
        box.style.border = '1px solid #FCA5A5';
        box.style.color = '#991B1B';
        box.textContent = 'Network error while testing Google API key.';
    } finally {
        btn.disabled = false;
        btn.textContent = 'Test Connection';
    }
}
</script>
@endpush
