@extends('layouts.app')

@section('title', $partner->shop_name . ' — Partner Details')
@section('breadcrumb', 'Management / Partner / View')
@section('page_title', 'Partner Profile')

@section('sub_header')
    @php
        $isDisabled = in_array($partner->status, ['disabled', 'blocked'], true);
        $isGreen = $partner->is_within_geofence && $partner->verification_status !== 'conflict';
    @endphp
    <section class="profile-sub-toolbar" aria-label="Partner Profile Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <div class="profile-title-inline">
                    <h1 class="profile-toolbar-title">{{ $partner->shop_name }}</h1>
                    <span class="profile-title-badge">{{ $partner->partner_code ?? $partner->agent_code }}</span>
                    @if ($isDisabled)
                        <span class="profile-title-badge" style="background:#FEE2E2;color:#DC2626;">Disabled</span>
                    @else
                        <span class="profile-title-badge" style="background:#DCFCE7;color:#15803D;">Active</span>
                    @endif
                </div>
            </div>

            <div class="profile-toolbar-right">
                <a href="{{ route('partners.index') }}" class="btn btn-outline btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="15 18 9 12 15 6"/>
                    </svg>
                    <span>All Partners</span>
                </a>
                <a href="{{ route('partners.edit', $partner) }}" class="btn btn-primary btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    <span>Edit</span>
                </a>

                <form method="POST" action="{{ route('partners.toggle-block', $partner) }}" style="display:inline;margin:0;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm"
                            style="background:{{ $isDisabled ? '#16A34A' : '#DC2626' }};color:#fff;border:none;">
                        @if ($isDisabled)
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Activate</span>
                        @else
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                            </svg>
                            <span>Block</span>
                        @endif
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('content')
@php
    $isDisabled = in_array($partner->status, ['disabled', 'blocked'], true);
    $isGreen = $partner->is_within_geofence && $partner->verification_status !== 'conflict';
@endphp
<div class="page-content">
    @if (session('success'))
        <div style="background:#DCFCE7;border:1px solid #86EFAC;color:#166534;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-weight:600;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Top KPI Cards -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;margin-bottom:18px;">
        <div class="enterprise-table-card" style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-size:11.5px;font-weight:700;color:#64748B;text-transform:uppercase;letter-spacing:0.4px;">Partner ID</div>
                <div style="font-size:20px;font-weight:800;color:#1D4ED8;margin-top:4px;">{{ $partner->partner_code ?? $partner->agent_code }}</div>
                <div style="font-size:11px;color:#64748B;margin-top:2px;">Visit: {{ $partner->agent_code }}</div>
            </div>
            <div style="width:42px;height:42px;border-radius:12px;background:#EFF6FF;color:#1D4ED8;display:flex;align-items:center;justify-content:center;font-size:19px;">🪪</div>
        </div>

        <div class="enterprise-table-card" style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-size:11.5px;font-weight:700;color:#64748B;text-transform:uppercase;letter-spacing:0.4px;">Distributor</div>
                <div style="font-size:16px;font-weight:800;color:#0F172A;margin-top:4px;">{{ $partner->distributor->name ?? 'N/A' }}</div>
                <div style="font-size:11.5px;color:#64748B;margin-top:2px;">{{ $partner->distributor->distributor_code ?? '—' }}</div>
            </div>
            <div style="width:42px;height:42px;border-radius:12px;background:#F5F3FF;color:#6D28D9;display:flex;align-items:center;justify-content:center;font-size:19px;">🚚</div>
        </div>

        <div class="enterprise-table-card" style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-size:11.5px;font-weight:700;color:#64748B;text-transform:uppercase;letter-spacing:0.4px;">Partner Type</div>
                <div style="font-size:17px;font-weight:800;color:#0F172A;margin-top:4px;">{{ $partner->partner_type ?? 'Partner' }}</div>
                <div style="font-size:11px;color:#64748B;margin-top:2px;">Added {{ optional($partner->partner_added_at ?? $partner->created_at)->format('d M Y') }}</div>
            </div>
            <div style="width:42px;height:42px;border-radius:12px;background:#F0FDF4;color:#16A34A;display:flex;align-items:center;justify-content:center;font-size:19px;">🏪</div>
        </div>

        <div class="enterprise-table-card" style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-size:11.5px;font-weight:700;color:#64748B;text-transform:uppercase;letter-spacing:0.4px;">Visit Verification</div>
                <div style="font-size:16px;font-weight:800;color:{{ $isGreen ? '#15803D' : '#B45309' }};margin-top:4px;">
                    {{ $isGreen ? 'Green (Redyon)' : 'Yellow (Admin Approved)' }}
                </div>
                <div style="font-size:11px;color:#64748B;margin-top:2px;">Radius checked: {{ $partner->distance_radius_checked_m ?? 500 }}m</div>
            </div>
            <div style="width:42px;height:42px;border-radius:12px;background:{{ $isGreen ? '#DCFCE7' : '#FEF3C7' }};color:{{ $isGreen ? '#15803D' : '#B45309' }};display:flex;align-items:center;justify-content:center;font-size:19px;">
                {{ $isGreen ? '✓' : '★' }}
            </div>
        </div>
    </div>

    <!-- 2-Column Detail Grid -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:18px;align-items:start;">
        <!-- Left Column: Business + Address + Stock -->
        <div style="display:flex;flex-direction:column;gap:18px;">
            <div class="enterprise-table-card" style="overflow:hidden;">
                <div style="padding:13px 18px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-weight:800;font-size:13.5px;color:#0F172A;display:flex;align-items:center;gap:8px;">
                    <span>📋</span> Business &amp; Contact Information
                </div>
                <table class="enterprise-table" style="margin:0;">
                    <tbody>
                        <tr><td style="width:165px;color:#64748B;font-weight:600;">Shop Name</td><td style="font-weight:700;color:#0F172A;">{{ $partner->shop_name }}</td></tr>
                        <tr><td style="color:#64748B;font-weight:600;">Owner Name</td><td style="font-weight:600;color:#0F172A;">{{ $partner->owner_name }}</td></tr>
                        <tr><td style="color:#64748B;font-weight:600;">Mobile Number</td><td><a href="tel:{{ $partner->phone }}" style="color:#1D4ED8;font-weight:700;text-decoration:none;">📞 {{ $partner->phone }}</a></td></tr>
                        @if ($partner->secondary_phone)
                            <tr><td style="color:#64748B;font-weight:600;">Alternate Phone</td><td>{{ $partner->secondary_phone }}</td></tr>
                        @endif
                        <tr><td style="color:#64748B;font-weight:600;">GST Number</td><td style="font-family:monospace;font-weight:700;">{{ $partner->gst_number ?? 'Not Provided' }}</td></tr>
                        @if ($partner->pan_number)
                            <tr><td style="color:#64748B;font-weight:600;">PAN Number</td><td style="font-family:monospace;font-weight:700;">{{ $partner->pan_number }}</td></tr>
                        @endif
                        @if ($partner->aadhaar_number)
                            <tr><td style="color:#64748B;font-weight:600;">Aadhaar Number</td><td style="font-family:monospace;">{{ $partner->aadhaar_number }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <div class="enterprise-table-card" style="overflow:hidden;">
                <div style="padding:13px 18px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-weight:800;font-size:13.5px;color:#0F172A;display:flex;align-items:center;justify-content:space-between;">
                    <span>📍 Address &amp; Coordinates</span>
                    @if ($partner->latitude && $partner->longitude)
                        <a href="https://maps.google.com/?q={{ $partner->latitude }},{{ $partner->longitude }}" target="_blank" rel="noopener"
                           style="font-size:11.5px;font-weight:700;color:#1D4ED8;text-decoration:none;">
                            Open in Google Maps &rarr;
                        </a>
                    @endif
                </div>
                <table class="enterprise-table" style="margin:0;">
                    <tbody>
                        <tr><td style="width:165px;color:#64748B;font-weight:600;">Address</td><td style="color:#0F172A;">{{ $partner->address }}</td></tr>
                        @if ($partner->address_line_2)
                            <tr><td style="color:#64748B;font-weight:600;">Address Line 2</td><td>{{ $partner->address_line_2 }}</td></tr>
                        @endif
                        <tr><td style="color:#64748B;font-weight:600;">City / District</td><td>{{ $partner->city ?? '—' }}{{ $partner->district ? ', ' . $partner->district : '' }}</td></tr>
                        <tr><td style="color:#64748B;font-weight:600;">State / Pincode</td><td>{{ $partner->state ?? '—' }}{{ $partner->pincode ? ' - ' . $partner->pincode : '' }}</td></tr>
                        <tr><td style="color:#64748B;font-weight:600;">GPS Coordinates</td><td style="font-family:monospace;font-size:12px;">{{ $partner->latitude }}, {{ $partner->longitude }}</td></tr>
                    </tbody>
                </table>
            </div>

            @if ($partner->stocks->isNotEmpty())
                <div class="enterprise-table-card" style="overflow:hidden;">
                    <div style="padding:13px 18px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-weight:800;font-size:13.5px;color:#0F172A;">
                        📦 Partner Stock Held
                    </div>
                    <table class="enterprise-table" style="margin:0;">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th style="text-align:right;">Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($partner->stocks as $st)
                                <tr>
                                    <td style="font-weight:600;">{{ $st->clothingItem->name ?? 'Item #' . $st->clothing_item_id }}</td>
                                    <td style="text-align:right;font-weight:800;color:#1D4ED8;">{{ $st->quantity }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Right Column: Photos + Activity Timeline -->
        <div style="display:flex;flex-direction:column;gap:18px;">
            <div class="enterprise-table-card" style="overflow:hidden;">
                <div style="padding:13px 18px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-weight:800;font-size:13.5px;color:#0F172A;">
                    📷 Verification Photos
                </div>
                <div style="padding:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;">
                    @php
                        $photos = [
                            ['label' => 'Shop Outside', 'url' => $partner->shop_photo_url],
                            ['label' => 'Shop Inside', 'url' => $partner->shop_inside_photo_url],
                            ['label' => 'Owner / Selfie', 'url' => $partner->selfie_photo_url],
                        ];
                    @endphp
                    @foreach ($photos as $ph)
                        <div style="border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;background:#F8FAFC;text-align:center;">
                            @if ($ph['url'])
                                <a href="{{ $ph['url'] }}" target="_blank" rel="noopener">
                                    <img src="{{ $ph['url'] }}" alt="{{ $ph['label'] }}" style="width:100%;height:110px;object-fit:cover;display:block;">
                                </a>
                            @else
                                <div style="height:110px;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:12px;">No Photo</div>
                            @endif
                            <div style="padding:6px;font-size:11px;font-weight:700;color:#334155;border-top:1px solid #E2E8F0;">{{ $ph['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="enterprise-table-card" style="overflow:hidden;">
                <div style="padding:13px 18px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-weight:800;font-size:13.5px;color:#0F172A;">
                    🕒 Activity, Visit Logs &amp; Feedback
                </div>
                <div style="padding:16px;display:flex;flex-direction:column;gap:10px;max-height:420px;overflow-y:auto;">
                    @forelse ($partner->discussions->sortByDesc('created_at') as $note)
                        <div style="background:{{ $note->is_system ? '#F8FAFC' : '#EFF6FF' }};border:1px solid {{ $note->is_system ? '#E2E8F0' : '#BFDBFE' }};padding:11px 14px;border-radius:10px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <span style="font-size:12px;font-weight:800;color:#0F172A;">{{ $note->user->name ?? 'System' }}</span>
                                <span style="font-size:11px;color:#64748B;">{{ $note->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <div style="font-size:13px;color:#334155;line-height:1.45;">{{ $note->message }}</div>
                        </div>
                    @empty
                        <div style="text-align:center;padding:24px;color:#64748B;font-size:12.5px;">
                            No activity notes recorded yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
