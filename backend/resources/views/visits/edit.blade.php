@extends('layouts.app')

@section('title', 'Edit Visit - ' . $visit->shop_name)
@section('breadcrumb', 'Field Operations / Distributor Visits / Edit')
@section('page_title', 'Edit Visit & Shop Details')

@section('content')
<div class="content-container" style="max-width:880px;margin:0 auto;padding-top:16px;">
    @if ($errors->any())
        <div class="alert alert-danger" style="margin-bottom:16px;background:#FEE2E2;border:1px solid #FCA5A5;color:#991B1B;padding:12px 16px;border-radius:12px;font-weight:600;">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="border-radius:20px;border:1px solid #E2E8F0;background:#FFFFFF;box-shadow:0 1px 3px rgba(0,0,0,0.05);overflow:hidden;">
        <div style="padding:20px 24px;background:#F8FAFC;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <h2 style="font-size:18px;font-weight:800;color:#0F172A;margin:0;">Edit Visit: {{ $visit->shop_name }}</h2>
                <div style="font-size:12.5px;color:#64748B;margin-top:2px;">
                    Agent Code: <strong style="font-family:monospace;color:#1E293B;">{{ $visit->agent_code }}</strong> •
                    Submitted by: <strong>{{ $visit->distributor->name ?? 'Distributor' }}</strong> ({{ $visit->created_at->format('d M Y, h:i A') }})
                </div>
            </div>
            <a href="{{ route('visits.index', ['tab' => $visit->status]) }}" class="btn btn-outline btn-sm">
                ← Back to Visits
            </a>
        </div>

        <form method="POST" action="{{ route('visits.update', $visit) }}" style="padding:24px;">
            @csrf
            @method('PUT')

            <!-- Section 1: Shop Details -->
            <div style="margin-bottom:24px;">
                <h3 style="font-size:14px;font-weight:800;color:#1E3A8A;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;display:flex;align-items:center;gap:6px;">
                    <span>🏪</span> Shop / Outlet Details
                </h3>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Shop Name *
                        </label>
                        <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $visit->shop_name) }}" required style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>

                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            City
                        </label>
                        <input type="text" name="city" class="form-control" value="{{ old('city', $visit->city) }}" style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>
                </div>

                <div style="margin-top:14px;">
                    <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                        Full Shop Address *
                    </label>
                    <textarea name="address" rows="2" class="form-control" required style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;resize:vertical;">{{ old('address', $visit->address) }}</textarea>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:14px;">
                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            District
                        </label>
                        <input type="text" name="district" class="form-control" value="{{ old('district', $visit->district) }}" style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>

                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Pincode
                        </label>
                        <input type="text" name="pincode" class="form-control" value="{{ old('pincode', $visit->pincode) }}" style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>
                </div>
            </div>

            <!-- Section 2: Agent Personal Details -->
            <div style="margin-bottom:24px;padding-top:18px;border-top:1px solid #F1F5F9;">
                <h3 style="font-size:14px;font-weight:800;color:#1E3A8A;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;display:flex;align-items:center;gap:6px;">
                    <span>👤</span> Agent / Owner Personal Details
                </h3>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Owner / Agent Name *
                        </label>
                        <input type="text" name="owner_name" class="form-control" value="{{ old('owner_name', $visit->owner_name) }}" required style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>

                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Phone Number *
                        </label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $visit->phone) }}" required style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>

                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Email (Optional)
                        </label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $visit->email) }}" style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;">
                    </div>
                </div>
            </div>

            <!-- Section 3: Geofence & Location Info -->
            <div style="margin-bottom:24px;padding:16px;border-radius:14px;background:#F8FAFC;border:1px solid #E2E8F0;">
                <div style="font-size:13px;font-weight:800;color:#0F172A;margin-bottom:8px;">
                    📍 GPS Location &amp; Geofence Verification
                </div>
                <div style="display:flex;gap:20px;flex-wrap:wrap;font-size:12.5px;color:#475569;">
                    <div>Latitude: <strong>{{ $visit->latitude }}</strong></div>
                    <div>Longitude: <strong>{{ $visit->longitude }}</strong></div>
                    <div>
                        Geofence Mark:
                        @if ($visit->is_within_geofence && $visit->verification_status !== 'conflict')
                            <strong style="color:#16A34A;">🟢 Green Mark (Inside Territory Area)</strong>
                        @else
                            <strong style="color:#D97706;">🟡 Yellow Mark (Outside Assigned Territory Area)</strong>
                        @endif
                    </div>
                    @if ($visit->distance_from_distributor_km)
                        <div>Distance from Distributor: <strong>{{ $visit->distance_from_distributor_km }} km</strong></div>
                    @endif
                </div>

                <!-- Photos Preview -->
                <div style="display:flex;gap:16px;margin-top:14px;align-items:center;">
                    @if ($visit->shop_photo_url)
                        <div>
                            <div style="font-size:11px;font-weight:700;color:#64748B;margin-bottom:4px;">Shop Photo:</div>
                            <img src="{{ $visit->shop_photo_url }}" alt="Shop Photo" style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #CBD5E1;">
                        </div>
                    @endif
                    @if ($visit->selfie_photo_url)
                        <div>
                            <div style="font-size:11px;font-weight:700;color:#64748B;margin-bottom:4px;">Selfie Photo:</div>
                            <img src="{{ $visit->selfie_photo_url }}" alt="Selfie Photo" style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #CBD5E1;">
                        </div>
                    @endif
                </div>
            </div>

            <!-- Section 4: Status & Mandatory Remark for Reject/Cancel -->
            <div style="margin-bottom:24px;padding-top:18px;border-top:1px solid #F1F5F9;">
                <h3 style="font-size:14px;font-weight:800;color:#1E3A8A;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;">
                    ⚙️ Verification Decision &amp; Admin Remark
                </h3>

                <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Status *
                        </label>
                        <select name="status" id="editStatusSelect" class="form-control" required style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;" onchange="toggleRemarkMandatory()">
                            <option value="pending" {{ old('status', $visit->status) === 'pending' ? 'selected' : '' }}>⏳ Pending Verification</option>
                            <option value="approved" {{ old('status', $visit->status) === 'approved' ? 'selected' : '' }}>✅ Approved</option>
                            <option value="rejected" {{ old('status', $visit->status) === 'rejected' ? 'selected' : '' }}>❌ Rejected</option>
                            <option value="cancelled" {{ old('status', $visit->status) === 'cancelled' ? 'selected' : '' }}>🚫 Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0F172A;margin-bottom:6px;">
                            Admin Remark <span id="remarkReqIndicator" style="color:#DC2626;display:none;">(Mandatory for Rejected/Cancelled)*</span>
                        </label>
                        <textarea
                            name="admin_remark"
                            id="editRemarkInput"
                            rows="2"
                            class="form-control"
                            placeholder="Enter remarks or reason for rejection/cancellation..."
                            style="width:100%;border:1px solid #CBD5E1;border-radius:10px;padding:9px 12px;resize:vertical;"
                        >{{ old('admin_remark', $visit->admin_remark) }}</textarea>
                    </div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:16px;border-top:1px solid #E2E8F0;">
                <a href="{{ route('visits.index', ['tab' => $visit->status]) }}" class="btn btn-outline btn-sm" style="padding:9px 16px;">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary btn-sm" style="padding:9px 20px;">
                    Save Visit Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleRemarkMandatory() {
    var status = document.getElementById('editStatusSelect').value;
    var indicator = document.getElementById('remarkReqIndicator');
    var input = document.getElementById('editRemarkInput');
    if (status === 'rejected' || status === 'cancelled') {
        indicator.style.display = 'inline';
        input.setAttribute('required', 'required');
    } else {
        indicator.style.display = 'none';
        input.removeAttribute('required');
    }
}
document.addEventListener('DOMContentLoaded', toggleRemarkMandatory);
</script>
@endsection
