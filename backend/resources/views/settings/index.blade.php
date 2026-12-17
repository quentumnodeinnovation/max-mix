@extends('layouts.app')

@section('title', 'System Settings & Plugins | REDYON Enterprise')

@section('content')
<div class="content-container" style="max-width: 1040px; margin: 0 auto; padding: 24px 20px 48px;">
    <!-- Page Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span style="font-size: 26px;">⚙️</span>
                <h1 style="font-size: 24px; font-weight: 800; color: #0F172A; margin: 0; letter-spacing: -0.5px;">System Settings & Plugins</h1>
                <span class="badge" style="background: #EEF2F6; color: #475569; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 6px;">Admin Only</span>
            </div>
            <p style="color: #64748B; font-size: 14px; margin: 0;">Configure Google Maps suggestions plugin, operational rules, and enterprise parameters.</p>
        </div>
    </div>

    @if (session('status'))
        <div style="background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; font-size: 14px; font-weight: 600;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px;">
            <div style="font-weight: 700; margin-bottom: 6px;">Please correct the following errors:</div>
            <ul style="margin: 0; padding-left: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" id="settingsForm">
        @csrf

        <!-- Plugin Card: Google Maps & Places Suggestions -->
        <div class="card" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04); margin-bottom: 28px; overflow: hidden;">
            <div style="padding: 20px 24px; border-bottom: 1px solid #F1F5F9; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; background: linear-gradient(to right, #F8FAFC, #FFFFFF);">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 10px; background: #EEF2FF; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #4F46E5;">
                        🗺️
                    </div>
                    <div>
                        <h2 style="font-size: 17px; font-weight: 800; color: #0F172A; margin: 0 0 2px 0;">Google Maps & Places Suggestion Plugin</h2>
                        <span style="font-size: 13px; color: #64748B;">Live auto-suggest for shops, addresses & coordinates in distributor onboarding</span>
                    </div>
                </div>

                <div>
                    @if (!empty($googleKey))
                        <span style="display: inline-flex; align-items: center; gap: 6px; background: #DCFCE7; color: #15803D; font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 20px; border: 1px solid #86EFAC;">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #16A34A;"></span>
                            Plugin Active (Places API New)
                        </span>
                    @else
                        <span style="display: inline-flex; align-items: center; gap: 6px; background: #FEF3C7; color: #B45309; font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 20px; border: 1px solid #FDE68A;">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #D97706;"></span>
                            Not Configured
                        </span>
                    @endif
                </div>
            </div>

            <div style="padding: 24px;">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; font-size: 13px; color: #475569; line-height: 1.5;">
                    <strong style="color: #0F172A;">💡 Key Storage Note:</strong> 
                    This API key is stored securely in the database table (<code style="background: #E2E8F0; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 12px;">app_settings</code>). 
                    You do <strong>not</strong> need to edit server <code style="background: #E2E8F0; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 12px;">.env</code> files. 
                    Changes made here take effect immediately across all distributor onboarding forms.
                </div>

                <!-- API Key Input -->
                <div style="margin-bottom: 20px;">
                    <label for="google_maps_api_key" style="display: block; font-size: 13px; font-weight: 700; color: #1E293B; margin-bottom: 8px;">
                        Google Places API Key (Places API New)
                    </label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <div style="position: relative; flex: 1;">
                            <input 
                                type="password" 
                                id="google_maps_api_key" 
                                name="google_maps_api_key" 
                                value="{{ old('google_maps_api_key', $googleKey) }}" 
                                placeholder="AIzaSy..." 
                                autocomplete="off"
                                spellcheck="false"
                                style="width: 100%; padding: 10px 42px 10px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-family: monospace; font-size: 14px; color: #0F172A; background: #FFFFFF; outline: none; transition: border-color 0.2s;"
                                onfocus="this.style.borderColor='#3B82F6'" 
                                onblur="this.style.borderColor='#CBD5E1'"
                            >
                            <button 
                                type="button" 
                                onclick="toggleKeyVisibility()" 
                                id="toggleEyeBtn" 
                                title="Show / Hide API Key"
                                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #64748B; padding: 4px;"
                            >
                                👁️
                            </button>
                        </div>
                        <button 
                            type="button" 
                            id="btnLiveTest" 
                            onclick="testApiKey()" 
                            style="background: #F1F5F9; border: 1px solid #CBD5E1; color: #1E293B; font-weight: 700; font-size: 13px; padding: 10px 16px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap; transition: all 0.2s;"
                            onmouseover="this.style.background='#E2E8F0'" 
                            onmouseout="this.style.background='#F1F5F9'"
                        >
                            <span>⚡ Test Connection</span>
                        </button>
                    </div>
                    <span style="display: block; font-size: 12px; color: #64748B; margin-top: 6px;">
                        Ensure Google Cloud Console has <strong>Places API (New)</strong> enabled and billing linked.
                    </span>
                </div>

                <!-- Live Test Results Box -->
                <div id="testResultBox" style="display: none; margin-bottom: 22px; padding: 16px; border-radius: 10px; font-size: 13px;"></div>

                <!-- Enable/Disable Switch -->
                <div style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                    <input 
                        type="checkbox" 
                        id="google_places_enabled" 
                        name="google_places_enabled" 
                        value="1" 
                        {{ $googlePlacesEnabled ? 'checked' : '' }} 
                        style="width: 18px; height: 18px; cursor: pointer; accent-color: #2563EB;"
                    >
                    <label for="google_places_enabled" style="font-size: 13px; font-weight: 600; color: #1E293B; cursor: pointer; margin: 0;">
                        Enable Live Google Places Shop Auto-Suggestions in User & Distributor Creation Wizard
                    </label>
                </div>
            </div>
        </div>

        <!-- General Operational Rules Card -->
        <div class="card" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04); margin-bottom: 28px; overflow: hidden;">
            <div style="padding: 20px 24px; border-bottom: 1px solid #F1F5F9; background: linear-gradient(to right, #F8FAFC, #FFFFFF);">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 10px; background: #FEF3C7; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #D97706;">
                        🛡️
                    </div>
                    <div>
                        <h2 style="font-size: 17px; font-weight: 800; color: #0F172A; margin: 0 0 2px 0;">Operational & Territory Rules</h2>
                        <span style="font-size: 13px; color: #64748B;">Core business parameters governing distributor and retail agent onboarding</span>
                    </div>
                </div>
            </div>

            <div style="padding: 24px; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                <div>
                    <label for="brand_name" style="display: block; font-size: 13px; font-weight: 700; color: #1E293B; margin-bottom: 8px;">
                        Enterprise Brand Name
                    </label>
                    <input 
                        type="text" 
                        id="brand_name" 
                        name="brand_name" 
                        value="{{ old('brand_name', $brandName) }}" 
                        required 
                        style="width: 100%; padding: 10px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; color: #0F172A; background: #FFFFFF; outline: none;"
                    >
                    <span style="display: block; font-size: 12px; color: #64748B; margin-top: 6px;">Used across sidebar, invoices, and distributor welcome briefs.</span>
                </div>

                <div>
                    <label for="agent_min_distance_m" style="display: block; font-size: 13px; font-weight: 700; color: #1E293B; margin-bottom: 8px;">
                        Agent Conflict Protection Distance (Meters)
                    </label>
                    <input 
                        type="number" 
                        id="agent_min_distance_m" 
                        name="agent_min_distance_m" 
                        value="{{ old('agent_min_distance_m', $minAgentDistance) }}" 
                        min="50" 
                        max="50000" 
                        step="50" 
                        required 
                        style="width: 100%; padding: 10px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; color: #0F172A; background: #FFFFFF; outline: none;"
                    >
                    <span style="display: block; font-size: 12px; color: #64748B; margin-top: 6px;">Minimum distance (e.g., 500m) required between competing retail agents.</span>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div style="display: flex; justify-content: flex-end; gap: 12px;">
            <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; padding: 11px 20px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; font-weight: 700; color: #475569; text-decoration: none; background: #FFFFFF;">
                Cancel
            </a>
            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; padding: 11px 26px; border: none; border-radius: 8px; font-size: 14px; font-weight: 700; color: #FFFFFF; background: #2563EB; cursor: pointer; box-shadow: 0 2px 6px rgba(37, 99, 235, 0.3);">
                <span>💾 Save Settings</span>
            </button>
        </div>
    </form>
</div>

<script>
function toggleKeyVisibility() {
    const input = document.getElementById('google_maps_api_key');
    const btn = document.getElementById('toggleEyeBtn');
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🔒';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

async function testApiKey() {
    const keyInput = document.getElementById('google_maps_api_key');
    const key = keyInput.value.trim();
    const resultBox = document.getElementById('testResultBox');
    const testBtn = document.getElementById('btnLiveTest');

    if (!key) {
        resultBox.style.display = 'block';
        resultBox.style.background = '#FEF2F2';
        resultBox.style.border = '1px solid #FECACA';
        resultBox.style.color = '#991B1B';
        resultBox.innerHTML = '<strong>⚠️ Please enter an API key to test.</strong>';
        return;
    }

    testBtn.disabled = true;
    testBtn.innerHTML = '<span>⏳ Testing Google API...</span>';
    resultBox.style.display = 'block';
    resultBox.style.background = '#F0F9FF';
    resultBox.style.border = '1px solid #BAE6FD';
    resultBox.style.color = '#0369A1';
    resultBox.innerHTML = '<span>Connecting to <code>places.googleapis.com/v1/places:searchText</code> with query <em>"royal collection salem"</em>...</span>';

    try {
        const response = await fetch("{{ route('settings.test-google-key') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                api_key: key,
                query: 'royal collection salem'
            })
        });

        const data = await response.json();

        if (response.ok && data.status === 'success') {
            resultBox.style.background = '#ECFDF5';
            resultBox.style.border = '1px solid #A7F3D0';
            resultBox.style.color = '#065F46';
            
            let placesHtml = '<ul style="margin: 8px 0 0; padding-left: 18px; font-size: 12px;">';
            (data.places || []).slice(0, 3).forEach(p => {
                placesHtml += `<li><strong>${p.name}</strong> - <span style="color:#475569;">${p.address}</span></li>`;
            });
            placesHtml += '</ul>';

            resultBox.innerHTML = `
                <div style="display: flex; align-items: center; gap: 8px; font-weight: 700;">
                    <span style="font-size: 16px;">✅</span>
                    <span>${data.message}</span>
                </div>
                ${placesHtml}
            `;
        } else {
            resultBox.style.background = '#FEF2F2';
            resultBox.style.border = '1px solid #FECACA';
            resultBox.style.color = '#991B1B';
            resultBox.innerHTML = `
                <div style="display: flex; align-items: center; gap: 8px; font-weight: 700;">
                    <span style="font-size: 16px;">❌</span>
                    <span>Connection Failed</span>
                </div>
                <div style="margin-top: 6px; font-size: 12px; font-family: monospace;">${data.message || 'Unknown error'}</div>
            `;
        }
    } catch (err) {
        resultBox.style.background = '#FEF2F2';
        resultBox.style.border = '1px solid #FECACA';
        resultBox.style.color = '#991B1B';
        resultBox.innerHTML = `<strong>Network Error:</strong> ${err.message}`;
    } finally {
        testBtn.disabled = false;
        testBtn.innerHTML = '<span>⚡ Test Connection</span>';
    }
}
</script>
@endsection
