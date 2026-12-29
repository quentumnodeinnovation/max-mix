@extends('layouts.app')

@section('title', 'Edit Exchange ' . $exchange->exchange_code)
@section('breadcrumb', 'Management / Stock Exchange / Edit')
@section('page_title', 'Edit Exchange ' . $exchange->exchange_code)

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Exchange Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Edit Exchange {{ $exchange->exchange_code }}</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;">
                <a href="{{ route('exchanges.index') }}" class="btn btn-outline btn-sm">&larr; Back to Exchanges</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="max-width:1180px;margin:0 auto;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 14px;border-radius:12px;margin-bottom:16px;font-size:13px;">
            <strong>Please fix the following errors:</strong>
            <ul style="margin:6px 0 0 18px;padding:0;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('exchanges.update', $exchange) }}">
        @csrf
        @method('PUT')

        <style>
            .ex-edit-grid { display: grid; grid-template-columns: 360px 1fr; gap: 18px; align-items: start; }
            @media (max-width: 900px) { .ex-edit-grid { grid-template-columns: 1fr; } }
            .ex-edit-table { width: 100%; border-collapse: collapse; font-size: 13px; border: 1px solid #E2E8F0; }
            .ex-edit-table th, .ex-edit-table td { border: 1px solid #E2E8F0; padding: 10px 12px; }
            .ex-edit-table th { background: #F8FAFC; color: #475569; font-size: 11.5px; text-transform: uppercase; text-align: left; }
        </style>

        <div class="ex-edit-grid">
            <!-- Left Column: Read-Only Distributor Details + Status & Remark -->
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                        <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0;">Distributor Details</h2>
                        <span style="font-size:11px;font-weight:700;color:#64748B;background:#F1F5F9;padding:3px 9px;border-radius:999px;">Read-Only</span>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:9px;font-size:13px;color:#334155;">
                        <div><strong>Exchange Code:</strong> {{ $exchange->exchange_code }}</div>
                        <div><strong>Owner Distributor:</strong> {{ $exchange->owner?->name ?? '—' }} ({{ $exchange->owner?->distributor_code ?? '' }})</div>
                        <div><strong>City:</strong> {{ $exchange->owner?->city ?? '—' }}</div>
                        <div><strong>Phone:</strong> {{ $exchange->owner?->phone ?? '—' }}</div>
                        <div><strong>Created Date:</strong> {{ $exchange->created_at?->format('d M Y, h:i A') ?? '—' }}</div>
                    </div>
                </div>

                <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
                    <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Status &amp; Admin Remark</h2>
                    <div style="margin-bottom:12px;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">Status *</label>
                        <select name="status" id="editExStatus" onchange="toggleEditExRemark()" style="width:100%;padding:9px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;font-weight:600;">
                            @php $curSt = old('status', strtolower((string) $exchange->status)); @endphp
                            @foreach ([
                                'pending' => 'Pending',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                            ] as $val => $lbl)
                                <option value="{{ $val }}" {{ $curSt === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">Wanted Item Note</label>
                        <input type="text" name="wanted_item_note" value="{{ old('wanted_item_note', $exchange->wanted_item_note) }}" placeholder="Optional wanted item note..." style="width:100%;padding:9px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                    </div>
                    <div>
                        <label id="editExRemarkLbl" style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">Admin Remark (Visible to Distributor)</label>
                        <textarea name="admin_remark" id="editExRemarkInp" rows="3" placeholder="Enter reason / remark (Mandatory if Rejected)..." style="width:100%;padding:9px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">{{ old('admin_remark', $exchange->admin_remark) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Column: Editable Listed Stock Items -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Edit</h2>
                <div style="overflow-x:auto;">
                    <table class="ex-edit-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price (₹)</th>
                                <th>Qty</th>
                                <th style="text-align:center;width:72px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $idx => $it)
                                <tr id="ex-item-row-{{ $idx }}">
                                    <td>
                                        <div style="font-weight:700;color:#0F172A;">{{ $it['name'] ?? 'Item' }}</div>
                                        @if (!empty($it['sku']))
                                            <div style="font-size:11px;color:#64748B;">{{ $it['sku'] }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="item_price[{{ $idx }}]" value="{{ old("item_price.$idx", $it['exchange_price'] ?? 0) }}" style="width:110px;padding:7px 9px;border:1px solid #CBD5E1;border-radius:8px;font-size:13px;">
                                    </td>
                                    <td>
                                        <input type="number" min="0" id="ex-qty-{{ $idx }}" name="item_qty[{{ $idx }}]" value="{{ old("item_qty.$idx", $it['quantity'] ?? 0) }}" style="width:85px;padding:7px 9px;border:1px solid #CBD5E1;border-radius:8px;font-size:13px;font-weight:700;">
                                    </td>
                                    <td style="text-align:center;">
                                        <button type="button" title="Delete Item" aria-label="Delete Item" onclick="document.getElementById('ex-qty-{{ $idx }}').value=0;document.getElementById('ex-item-row-{{ $idx }}').style.opacity='0.45';" style="background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;border-radius:8px;width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px;padding-top:14px;border-top:1px solid #E2E8F0;">
                    <a href="{{ route('exchanges.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary" style="font-weight:700;">Save Changes</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleEditExRemark() {
    const st = document.getElementById('editExStatus').value;
    const req = st === 'rejected';
    const inp = document.getElementById('editExRemarkInp');
    const lbl = document.getElementById('editExRemarkLbl');
    if (req) {
        inp.setAttribute('required', 'required');
        lbl.textContent = 'Admin Remark (Required & Visible to Distributor) *';
        lbl.style.color = '#DC2626';
    } else {
        inp.removeAttribute('required');
        lbl.textContent = 'Admin Remark (Visible to Distributor)';
        lbl.style.color = '#475569';
    }
}
document.addEventListener('DOMContentLoaded', toggleEditExRemark);
</script>
@endsection
