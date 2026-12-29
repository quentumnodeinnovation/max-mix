@extends('layouts.app')

@section('title', 'Edit Partner — ' . $partner->shop_name)
@section('breadcrumb', 'Management / Partner / Edit')
@section('page_title', 'Edit Partner')

@push('styles')
<style>
    .profile-sub-toolbar .btn,
    .profile-sub-toolbar .profile-title-badge,
    .main-content .enterprise-table-card,
    .main-content .btn,
    .main-content .form-control,
    .main-content input,
    .main-content select,
    .main-content textarea,
    .main-content #partnerEditMap,
    .pm-edit-search-menu {
        border-radius: 2px !important;
    }
    .main-content {
        padding-top: 12px !important;
    }
    .pm-edit-search-menu {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.16);
        z-index: 2500;
        max-height: 240px;
        overflow-y: auto;
        display: none;
    }
    .pm-edit-search-item {
        padding: 8px 12px;
        border-bottom: 1px solid #F1F5F9;
        cursor: pointer;
        font-size: 12.5px;
    }
    .pm-edit-search-item:hover {
        background: #F8FAFC;
    }
    .pm-edit-search-item:last-child {
        border-bottom: none;
    }
    .edit-partner-grid {
        display: grid;
        grid-template-columns: minmax(380px, 1.15fr) minmax(340px, 1fr);
        gap: 18px;
        align-items: start;
    }
    .partner-edit-map-card {
        position: sticky;
        top: 80px;
    }
    @media (max-width: 980px) {
        .edit-partner-grid {
            grid-template-columns: 1fr;
        }
        .partner-edit-map-card {
            position: static;
        }
    }
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Partner Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <div class="profile-title-inline">
                    <h1 class="profile-toolbar-title">Edit: {{ $partner->shop_name }}</h1>
                    <span class="profile-title-badge">{{ $partner->partner_code ?? $partner->agent_code }}</span>
                </div>
            </div>

            <div class="profile-toolbar-right">
                <a href="{{ route('partners.index') }}" class="btn btn-outline btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="15 18 9 12 15 6"/>
                    </svg>
                    <span>All Partners</span>
                </a>
                <a href="{{ route('partners.show', $partner) }}" class="btn btn-outline btn-sm">View Profile</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $isDisabled = in_array($partner->status, ['disabled', 'blocked'], true);
    $pLat = old('latitude', $partner->latitude ?? 26.9124);
    $pLng = old('longitude', $partner->longitude ?? 75.7873);
    $dist = $partner->distributor;
    $dLat = $dist?->latitude;
    $dLng = $dist?->longitude;
    $dRadiusKm = $dist?->radius_km ?? 50;
    $dPolygon = $dist?->coverage_polygon;
@endphp
<div class="page-content" style="padding-top:0;">
    @if ($errors->any())
        <div style="background:#FEE2E2;border:1px solid #FECACA;color:#991B1B;padding:10px 14px;border-radius:2px;margin-bottom:14px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="edit-partner-grid">
        <!-- Left Side: Full Partner Details Form -->
        <div class="enterprise-table-card" style="overflow:hidden;">
            <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-weight:800;font-size:13.5px;color:#0F172A;">
                Partner Details &amp; Business Information
            </div>
            <form id="partnerEditForm" method="POST" action="{{ route('partners.update', $partner) }}" style="padding:18px;">
                @csrf
                @method('PUT')
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Shop Name *</label>
                        <input type="text" name="shop_name" value="{{ old('shop_name', $partner->shop_name) }}" required class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Owner Name *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name', $partner->owner_name) }}" required class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Mobile Number *</label>
                        <input type="text" name="phone" value="{{ old('phone', $partner->phone) }}" required class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Alternate Phone</label>
                        <input type="text" name="secondary_phone" value="{{ old('secondary_phone', $partner->secondary_phone) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Partner Type</label>
                        <select name="partner_type" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                            @foreach (['Partner', 'Dealer', 'Sub-Distributor'] as $pt)
                                <option value="{{ $pt }}" {{ old('partner_type', $partner->partner_type ?? 'Partner') === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Account Status *</label>
                        <select name="status" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                            <option value="approved" {{ !$isDisabled ? 'selected' : '' }}>Active</option>
                            <option value="disabled" {{ $isDisabled ? 'selected' : '' }}>Disabled / Blocked</option>
                        </select>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Address Line 1 *</label>
                        <input type="text" name="address" value="{{ old('address', $partner->address) }}" required class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Address Line 2</label>
                        <input type="text" name="address_line_2" value="{{ old('address_line_2', $partner->address_line_2) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">City</label>
                        <input type="text" name="city" value="{{ old('city', $partner->city) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">District</label>
                        <input type="text" name="district" value="{{ old('district', $partner->district) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">State</label>
                        <input type="text" name="state" value="{{ old('state', $partner->state) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Pincode</label>
                        <input type="text" name="pincode" value="{{ old('pincode', $partner->pincode) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">GST Number</label>
                        <input type="text" name="gst_number" value="{{ old('gst_number', $partner->gst_number) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">PAN Number</label>
                        <input type="text" name="pan_number" value="{{ old('pan_number', $partner->pan_number) }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Latitude (Synced with Map)</label>
                        <input type="number" step="any" id="partnerLatInput" name="latitude" value="{{ $pLat }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;font-family:monospace;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Longitude (Synced with Map)</label>
                        <input type="number" step="any" id="partnerLngInput" name="longitude" value="{{ $pLng }}" class="form-control" style="width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;font-family:monospace;">
                    </div>
                </div>

            </form>
        </div>

        <!-- Right Side: Genuine Google Map with Search -->
        <div class="enterprise-table-card partner-edit-map-card" style="overflow:visible;">
            <div style="padding:10px 12px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;position:relative;z-index:20;">
                <input
                    type="search"
                    id="partnerMapSearchInput"
                    autocomplete="new-password"
                    class="form-control"
                    placeholder="Search shop, market, landmark or city to move partner dot..."
                    style="width:100%;height:38px;padding:6px 10px;border:1px solid #CBD5E1;font-size:13px;background:#FFFFFF;"
                >
                <div id="partnerMapSearchResults" class="pm-edit-search-menu"></div>
            </div>

            <div id="partnerEditMap" style="height:460px;width:100%;z-index:1;"></div>

            <div style="padding:10px 14px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;flex-wrap:wrap;gap:14px;align-items:center;font-size:12px;color:#334155;">
                <div style="display:inline-flex;align-items:center;gap:6px;">
                    <span style="width:11px;height:11px;border-radius:50%;background:#16A34A;display:inline-block;box-shadow:0 0 0 3px rgba(22,163,74,0.22);"></span>
                    <strong>Partner Location</strong> (Search, click map, or drag dot)
                </div>
                @if ($dLat && $dLng)
                    <div style="display:inline-flex;align-items:center;gap:6px;">
                        <span style="width:11px;height:11px;border-radius:50%;background:#0F172A;display:inline-block;box-shadow:0 0 0 3px rgba(15,23,42,0.22);"></span>
                        <strong>Distributor Hub</strong> ({{ $dist->name }})
                    </div>
                @endif
            </div>

            <div style="padding:12px 14px;background:#FFFFFF;border-top:1px solid #E2E8F0;display:flex;gap:10px;justify-content:flex-end;">
                <a href="{{ route('partners.index') }}" class="btn btn-outline" style="flex:1;justify-content:center;text-align:center;">Cancel</a>
                <button type="submit" form="partnerEditForm" class="btn btn-primary" style="flex:1.4;justify-content:center;">Save Partner Changes</button>
            </div>
        </div>
    </div>
</div>
@endsection

@php
    $googleMapsKey = \App\Models\AppSetting::get('google_maps_api_key') ?: (config('services.google.maps_api_key') ?: env('GOOGLE_MAPS_API_KEY', ''));
@endphp

@push('scripts')
<script>
window.initPartnerEditGoogleMap = function () {
    const pLat = parseFloat(@json((float) $pLat));
    const pLng = parseFloat(@json((float) $pLng));
    const dLat = @json($dLat !== null ? (float) $dLat : null);
    const dLng = @json($dLng !== null ? (float) $dLng : null);
    const dRadiusKm = @json((float) $dRadiusKm);
    const dPolygon = @json($dPolygon);
    const partnerRadiusM = @json((int) ($partner->distance_radius_checked_m ?? 500));

    const mapEl = document.getElementById('partnerEditMap');
    if (!mapEl || !window.google || !window.google.maps) return;

    const partnerPos = { lat: pLat, lng: pLng };
    const map = new google.maps.Map(mapEl, {
        center: partnerPos,
        zoom: 14,
        gestureHandling: 'greedy',
        mapTypeControl: true,
        streetViewControl: false,
        fullscreenControl: true,
    });

    const partnerMarker = new google.maps.Marker({
        position: partnerPos,
        map: map,
        draggable: true,
        title: @json($partner->shop_name),
        icon: {
            path: google.maps.SymbolPath.CIRCLE,
            scale: 9,
            fillColor: '#16A34A',
            fillOpacity: 1,
            strokeColor: '#FFFFFF',
            strokeWeight: 2.5,
        },
        zIndex: 1000,
    });

    const partnerCircle = new google.maps.Circle({
        map: map,
        center: partnerPos,
        radius: partnerRadiusM,
        strokeColor: '#16A34A',
        strokeOpacity: 0.85,
        strokeWeight: 2,
        fillColor: '#22C55E',
        fillOpacity: 0.14,
        clickable: false,
    });

    let connectionLine = null;

    function updateConnectionLine(lat, lng) {
        if (dLat === null || dLng === null) return;
        const path = [{ lat: dLat, lng: dLng }, { lat: lat, lng: lng }];
        if (connectionLine) {
            connectionLine.setPath(path);
        } else {
            connectionLine = new google.maps.Polyline({
                path: path,
                map: map,
                strokeColor: '#2563EB',
                strokeOpacity: 0.85,
                strokeWeight: 2,
                clickable: false,
            });
        }
    }

    if (dLat !== null && dLng !== null) {
        const distPos = { lat: dLat, lng: dLng };
        new google.maps.Marker({
            position: distPos,
            map: map,
            title: @json($dist?->name ?? 'Distributor'),
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 8,
                fillColor: '#0F172A',
                fillOpacity: 1,
                strokeColor: '#FFFFFF',
                strokeWeight: 2.5,
            },
            zIndex: 900,
        });

        const bounds = new google.maps.LatLngBounds();
        bounds.extend(partnerPos);
        bounds.extend(distPos);

        if (Array.isArray(dPolygon) && dPolygon.length >= 3) {
            const polyCoords = dPolygon
                .map(pt => ({ lat: parseFloat(pt.lat), lng: parseFloat(pt.lng) }))
                .filter(pt => !isNaN(pt.lat) && !isNaN(pt.lng));
            if (polyCoords.length >= 3) {
                new google.maps.Polygon({
                    paths: polyCoords,
                    map: map,
                    strokeColor: '#DC2626',
                    strokeOpacity: 0.9,
                    strokeWeight: 2.2,
                    fillColor: '#EF4444',
                    fillOpacity: 0.14,
                    clickable: false,
                });
                polyCoords.forEach(pt => bounds.extend(pt));
            }
        } else if (dRadiusKm > 0) {
            const distCircle = new google.maps.Circle({
                map: map,
                center: distPos,
                radius: dRadiusKm * 1000,
                strokeColor: '#DC2626',
                strokeOpacity: 0.85,
                strokeWeight: 2,
                fillColor: '#EF4444',
                fillOpacity: 0.08,
                clickable: false,
            });
            if (distCircle.getBounds()) bounds.union(distCircle.getBounds());
        }

        updateConnectionLine(pLat, pLng);
        map.fitBounds(bounds);
    }

    let bounceTimer = null;

    function triggerMarkerBounce() {
        clearTimeout(bounceTimer);
        partnerMarker.setAnimation(google.maps.Animation.BOUNCE);
        bounceTimer = setTimeout(() => {
            partnerMarker.setAnimation(null);
        }, 1400);
    }

    function movePartnerDot(lat, lng) {
        const pos = { lat: Number(lat), lng: Number(lng) };
        partnerMarker.setPosition(pos);
        partnerCircle.setCenter(pos);
        document.getElementById('partnerLatInput').value = pos.lat.toFixed(6);
        document.getElementById('partnerLngInput').value = pos.lng.toFixed(6);
        updateConnectionLine(pos.lat, pos.lng);
        triggerMarkerBounce();

        // Only zoom out / fit bounds if the moved dot is outside the currently visible map screen
        const currentBounds = map.getBounds();
        if (currentBounds && !currentBounds.contains(pos)) {
            const expanded = new google.maps.LatLngBounds();
            expanded.union(currentBounds);
            expanded.extend(pos);
            map.fitBounds(expanded);
        }
    }

    partnerMarker.addListener('dragend', function (e) {
        movePartnerDot(e.latLng.lat(), e.latLng.lng(), false);
    });

    map.addListener('click', function (e) {
        movePartnerDot(e.latLng.lat(), e.latLng.lng(), false);
    });

    // Search Bar above Map (Google Places via /api/places/search)
    const searchInput = document.getElementById('partnerMapSearchInput');
    const resultsMenu = document.getElementById('partnerMapSearchResults');
    let searchTimer = null;

    function escMapHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    if (searchInput && resultsMenu) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim();
            clearTimeout(searchTimer);
            if (q.length < 2) {
                resultsMenu.style.display = 'none';
                resultsMenu.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(async () => {
                try {
                    const res = await fetch('/api/places/search?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    const places = Array.isArray(data.places) ? data.places : [];
                    if (places.length === 0) {
                        resultsMenu.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:#64748B;">No matching location found.</div>';
                        resultsMenu.style.display = 'block';
                        return;
                    }
                    resultsMenu.innerHTML = places
                        .filter(p => p.latitude && p.longitude)
                        .map((p) => (
                            '<div class="pm-edit-search-item" data-lat="' + p.latitude + '" data-lng="' + p.longitude + '" data-name="' + escMapHtml(p.name) + '">' +
                                '<div style="font-weight:700;color:#0F172A;">' + escMapHtml(p.name) + '</div>' +
                                (p.address ? '<div style="font-size:11px;color:#64748B;margin-top:2px;">' + escMapHtml(p.address) + '</div>' : '') +
                            '</div>'
                        )).join('');
                    resultsMenu.style.display = 'block';
                } catch (_) {}
            }, 250);
        });

        resultsMenu.addEventListener('click', function (e) {
            const item = e.target.closest('.pm-edit-search-item');
            if (!item) return;
            const lat = parseFloat(item.getAttribute('data-lat'));
            const lng = parseFloat(item.getAttribute('data-lng'));
            const name = item.getAttribute('data-name') || '';
            if (!isNaN(lat) && !isNaN(lng)) {
                movePartnerDot(lat, lng, true);
                searchInput.value = name;
            }
            resultsMenu.style.display = 'none';
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#partnerMapSearchInput') && !e.target.closest('#partnerMapSearchResults')) {
                resultsMenu.style.display = 'none';
            }
        });
    }
};
</script>
@if ($googleMapsKey)
    <script async defer src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($googleMapsKey) }}&libraries=places&callback=initPartnerEditGoogleMap"></script>
@endif
@endpush
