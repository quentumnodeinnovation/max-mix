@extends('layouts.app')

@section('title', 'Edit Partner — ' . $partner->shop_name)
@section('breadcrumb', 'Management / Partner / Edit')
@section('page_title', 'Edit Partner')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
    .blink-dot-wrap {
        position: relative;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .blink-dot-pulse {
        position: absolute;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        pointer-events: none;
    }
    .blink-dot-core {
        position: relative;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 2.5px solid #FFFFFF;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.35);
        z-index: 2;
    }
    .blink-partner .blink-dot-core { background: #16A34A; }
    .blink-partner .blink-dot-pulse {
        background: rgba(22, 163, 74, 0.55);
        animation: pulseRingGreen 1.5s infinite ease-out;
    }
    .blink-distributor .blink-dot-core { background: #0F172A; }
    .blink-distributor .blink-dot-pulse {
        background: rgba(15, 23, 42, 0.45);
        animation: pulseRingBlack 1.5s infinite ease-out;
    }
    @keyframes pulseRingGreen {
        0% { transform: scale(0.5); opacity: 1; }
        80% { transform: scale(2.3); opacity: 0; }
        100% { transform: scale(2.3); opacity: 0; }
    }
    @keyframes pulseRingBlack {
        0% { transform: scale(0.5); opacity: 1; }
        80% { transform: scale(2.3); opacity: 0; }
        100% { transform: scale(2.3); opacity: 0; }
    }
    .edit-partner-grid {
        display: grid;
        grid-template-columns: minmax(380px, 1.15fr) minmax(340px, 1fr);
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 980px) {
        .edit-partner-grid {
            grid-template-columns: 1fr;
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
<div class="page-content">
    @if ($errors->any())
        <div style="background:#FEE2E2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;margin-bottom:16px;">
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
                📋 Partner Details &amp; Business Information
            </div>
            <form method="POST" action="{{ route('partners.update', $partner) }}" style="padding:18px;">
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

                <div style="margin-top:20px;padding-top:16px;border-top:1px solid #E2E8F0;display:flex;gap:10px;">
                    <button type="submit" class="btn btn-primary">Save Partner Changes</button>
                    <a href="{{ route('partners.index') }}" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Right Side: Live Location Map with Blinking Partner & Distributor Dots -->
        <div class="enterprise-table-card" style="overflow:hidden;">
            <div style="padding:12px 16px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <span style="font-weight:800;font-size:13.5px;color:#0F172A;">📍 Google Maps — Partner &amp; Distributor</span>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <span id="distDistanceBadge" style="font-size:11.5px;font-weight:700;color:#1D4ED8;background:#EFF6FF;padding:3px 10px;border-radius:999px;">
                        {{ $dist ? $dist->name : 'No Distributor Coords' }}
                    </span>
                    <button type="button" id="focusPartnerBtn" class="btn btn-outline btn-sm" style="padding:3px 8px;font-size:11px;">Focus Partner</button>
                    @if ($dLat && $dLng)
                        <button type="button" id="focusDistBtn" class="btn btn-outline btn-sm" style="padding:3px 8px;font-size:11px;">Focus Distributor</button>
                    @endif
                </div>
            </div>

            <div id="partnerEditMap" style="height:440px;width:100%;z-index:1;"></div>

            <div style="padding:12px 16px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;flex-wrap:wrap;gap:14px;align-items:center;font-size:12px;color:#334155;">
                <div style="display:inline-flex;align-items:center;gap:6px;">
                    <span style="width:11px;height:11px;border-radius:50%;background:#16A34A;display:inline-block;box-shadow:0 0 0 3px rgba(22,163,74,0.22);"></span>
                    <strong>Partner Location</strong> (Click map to move)
                </div>
                @if ($dLat && $dLng)
                    <div style="display:inline-flex;align-items:center;gap:6px;">
                        <span style="width:11px;height:11px;border-radius:50%;background:#0F172A;display:inline-block;box-shadow:0 0 0 3px rgba(15,23,42,0.22);"></span>
                        <strong>Distributor Hub</strong> ({{ $dist->name }})
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
(function () {
    const pLat = parseFloat(@json((float) $pLat));
    const pLng = parseFloat(@json((float) $pLng));
    const dLat = @json($dLat !== null ? (float) $dLat : null);
    const dLng = @json($dLng !== null ? (float) $dLng : null);
    const dRadiusKm = @json((float) $dRadiusKm);
    const dPolygon = @json($dPolygon);

    const map = L.map('partnerEditMap').setView([pLat, pLng], 13);

    const googleRoad = L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
        subdomains: ['0', '1', '2', '3'],
        maxZoom: 20,
        attribution: '&copy; Google Maps'
    }).addTo(map);

    const googleHybrid = L.tileLayer('https://mt{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
        subdomains: ['0', '1', '2', '3'],
        maxZoom: 20,
        attribution: '&copy; Google Satellite'
    });

    L.control.layers({ 'Google Map': googleRoad, 'Satellite': googleHybrid }, null, { position: 'topright' }).addTo(map);

    const partnerIcon = L.divIcon({
        className: '',
        html: '<div class="blink-dot-wrap blink-partner"><div class="blink-dot-pulse"></div><div class="blink-dot-core"></div></div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14]
    });

    const partnerMarker = L.marker([pLat, pLng], { icon: partnerIcon, draggable: true })
        .addTo(map)
        .bindPopup('<strong>{{ addslashes($partner->shop_name) }}</strong><br>Partner Location');

    const partnerRadiusM = @json((int) ($partner->distance_radius_checked_m ?? 500));
    const partner500mCircle = L.circle([pLat, pLng], {
        radius: partnerRadiusM,
        color: '#16A34A',
        weight: 2,
        dashArray: '6, 5',
        fillColor: '#22C55E',
        fillOpacity: 0.12
    }).addTo(map);

    let connectionLine = null;

    function updateDistanceAndLine(lat, lng) {
        if (dLat !== null && dLng !== null) {
            if (connectionLine) {
                connectionLine.setLatLngs([[dLat, dLng], [lat, lng]]);
            } else {
                connectionLine = L.polyline([[dLat, dLng], [lat, lng]], {
                    color: '#2563EB',
                    weight: 2,
                    dashArray: '6, 6'
                }).addTo(map);
            }
            const distMeters = map.distance([dLat, dLng], [lat, lng]);
            const distKm = (distMeters / 1000).toFixed(2);
            const badge = document.getElementById('distDistanceBadge');
            if (badge) {
                badge.textContent = '{{ addslashes($dist?->name ?? 'Distributor') }} • ' + distKm + ' km away';
            }
        }
    }

    if (dLat !== null && dLng !== null) {
        const distIcon = L.divIcon({
            className: '',
            html: '<div class="blink-dot-wrap blink-distributor"><div class="blink-dot-pulse"></div><div class="blink-dot-core"></div></div>',
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        });

        L.marker([dLat, dLng], { icon: distIcon, zIndexOffset: 900 })
            .addTo(map)
            .bindPopup('<strong>{{ addslashes($dist?->name ?? 'Distributor') }}</strong><br>Distributor Hub');

        let territoryLayer = null;
        if (Array.isArray(dPolygon) && dPolygon.length >= 3) {
            const polyCoords = dPolygon.map(pt => [parseFloat(pt.lat), parseFloat(pt.lng)]);
            territoryLayer = L.polygon(polyCoords, {
                color: '#DC2626',
                weight: 2.5,
                fillColor: '#DC2626',
                fillOpacity: 0.15
            }).addTo(map);
        } else {
            territoryLayer = L.circle([dLat, dLng], {
                radius: dRadiusKm * 1000,
                color: '#DC2626',
                weight: 2.2,
                fillColor: '#DC2626',
                fillOpacity: 0.08
            }).addTo(map);
        }

        updateDistanceAndLine(pLat, pLng);

        // Fit initial screen to show Distributor + entire Area + Partner dot together
        const group = L.featureGroup([
            partnerMarker,
            L.marker([dLat, dLng]),
            territoryLayer
        ]);
        map.fitBounds(group.getBounds(), { padding: [28, 28] });

        const focusDistBtn = document.getElementById('focusDistBtn');
        if (focusDistBtn) {
            focusDistBtn.addEventListener('click', () => map.fitBounds(territoryLayer.getBounds(), { padding: [24, 24] }));
        }
    }

    const focusPartnerBtn = document.getElementById('focusPartnerBtn');
    if (focusPartnerBtn) {
        focusPartnerBtn.addEventListener('click', () => {
            const pos = partnerMarker.getLatLng();
            map.setView([pos.lat, pos.lng], 15);
        });
    }

    function syncInputs(lat, lng) {
        document.getElementById('partnerLatInput').value = lat.toFixed(6);
        document.getElementById('partnerLngInput').value = lng.toFixed(6);
        partner500mCircle.setLatLng([lat, lng]);
        updateDistanceAndLine(lat, lng);
    }

    partnerMarker.on('dragend', function (e) {
        const pos = e.target.getLatLng();
        syncInputs(pos.lat, pos.lng);
    });

    map.on('click', function (e) {
        partnerMarker.setLatLng(e.latlng);
        syncInputs(e.latlng.lat, e.latlng.lng);
    });
})();
</script>
@endpush
