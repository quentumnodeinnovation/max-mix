@extends('layouts.app')

@section('title', 'Order Edit Requests')
@section('breadcrumb', 'Management / Order / Edit Requests')
@section('page_title', 'Order Edit Requests')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Requests Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Distributor Order Edit Requests</h1>
            </div>
            <div class="profile-toolbar-right">
                <form method="GET" action="{{ route('orders.edit-requests') }}" style="display:flex;gap:8px;align-items:center;">
                    <select name="status" class="form-control" style="height:34px;font-size:13px;">
                        <option value="all" {{ $reqStatus === 'all' ? 'selected' : '' }}>All Requests</option>
                        <option value="pending" {{ $reqStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ $reqStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ $reqStatus === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                    <button type="submit" class="btn btn-outline btn-sm">Filter</button>
                    <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">Order List</a>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    @if (session('success'))
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:12px 16px;border-radius:10px;font-weight:600;font-size:13.5px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Stats Row -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:14px;">
        <div class="card" style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#B45309;">Pending Requests</div>
            <div style="font-size:24px;font-weight:800;color:#D97706;margin-top:4px;">{{ $stats['pending_requests'] }}</div>
        </div>
        <div class="card" style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#047857;">Approved</div>
            <div style="font-size:24px;font-weight:800;color:#065F46;margin-top:4px;">{{ $stats['approved_requests'] }}</div>
        </div>
        <div class="card" style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 16px;">
            <div style="font-size:12px;font-weight:600;color:#B91C1C;">Rejected</div>
            <div style="font-size:24px;font-weight:800;color:#DC2626;margin-top:4px;">{{ $stats['rejected_requests'] }}</div>
        </div>
    </div>

    <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
        <h2 style="font-size:16px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Edit Requests ({{ $editRequests->total() }})</h2>

        @if ($editRequests->isEmpty())
            <div style="padding:22px;text-align:center;color:#64748B;font-size:13px;background:#F8FAFC;border-radius:10px;">
                No order edit requests found.
            </div>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#F8FAFC;border-bottom:1px solid #E2E8F0;text-align:left;color:#475569;">
                            <th style="padding:10px;">PO / Order</th>
                            <th style="padding:10px;">Distributor</th>
                            <th style="padding:10px;">Reason</th>
                            <th style="padding:10px;">Status</th>
                            <th style="padding:10px;">Requested At</th>
                            <th style="padding:10px;text-align:right;">Admin Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($editRequests as $req)
                            @php
                                $badgeBg = $req->status === 'approved' ? '#ECFDF5' : ($req->status === 'rejected' ? '#FEF2F2' : '#FFFBEB');
                                $badgeColor = $req->status === 'approved' ? '#16A34A' : ($req->status === 'rejected' ? '#DC2626' : '#D97706');
                            @endphp
                            <tr style="border-bottom:1px solid #F1F5F9;">
                                <td style="padding:10px;font-weight:700;color:#0F172A;">
                                    {{ $req->order?->order_number ?? 'N/A' }}
                                    <div style="font-size:11px;font-weight:500;color:#64748B;">
                                        {{ $req->order?->agent?->shop_name ?? '—' }}
                                    </div>
                                </td>
                                <td style="padding:10px;">
                                    {{ $req->distributor?->name ?? '—' }}
                                    <div style="font-size:11px;color:#64748B;">{{ $req->distributor?->distributor_code ?? '' }}</div>
                                </td>
                                <td style="padding:10px;max-width:320px;color:#334155;">
                                    {{ $req->reason }}
                                    @if ($req->admin_notes)
                                        <div style="font-size:11px;color:#64748B;margin-top:3px;">Admin Note: {{ $req->admin_notes }}</div>
                                    @endif
                                </td>
                                <td style="padding:10px;">
                                    <span style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:{{ $badgeBg }};color:{{ $badgeColor }};">
                                        {{ strtoupper($req->status) }}
                                    </span>
                                </td>
                                <td style="padding:10px;color:#64748B;font-size:12px;">
                                    {{ $req->created_at?->format('d M Y, h:i A') }}
                                </td>
                                <td style="padding:10px;text-align:right;white-space:nowrap;">
                                    @if ($req->order)
                                        <a href="{{ route('orders.edit', $req->order) }}" class="btn btn-primary btn-sm" style="margin-right:4px;">Edit Order</a>
                                    @endif
                                    @if ($req->status === 'pending')
                                        <form method="POST" action="{{ route('orders.edit-requests.review', $req) }}" style="display:inline;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;">Reject</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:14px;">
                {{ $editRequests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
