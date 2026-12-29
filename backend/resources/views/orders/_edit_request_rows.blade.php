@forelse ($editRequests as $req)
    @php
        $st = strtolower((string) $req->status);
        $badgeBg = $st === 'approved' ? '#ECFDF5' : ($st === 'rejected' ? '#FEF2F2' : ($st === 'used' ? '#F1F5F9' : '#FFFBEB'));
        $badgeColor = $st === 'approved' ? '#16A34A' : ($st === 'rejected' ? '#DC2626' : ($st === 'used' ? '#475569' : '#D97706'));
        $allOrdReqs = ($req->order?->editRequests ?? collect([$req]))->sortByDesc('id')->map(fn ($r) => [
            'id' => $r->id,
            'status' => strtolower((string) $r->status),
            'reason' => (string) ($r->reason ?? ''),
            'admin_notes' => (string) ($r->admin_notes ?? ''),
            'edit_summary' => (string) ($r->edit_summary ?? ''),
            'reviewer' => $r->reviewer?->name ?? '',
            'created_at' => $r->created_at?->format('d M Y, h:i A') ?? '—',
            'reviewed_at' => $r->reviewed_at?->format('d M Y, h:i A') ?? '',
            'used_at' => $r->used_at?->format('d M Y, h:i A') ?? '',
            'expires_at' => $r->expires_at?->toIso8601String() ?? '',
        ])->values()->all();
        $historyPayload = [
            'order_number' => $req->order?->order_number ?? 'Order',
            'partner' => $req->order?->agent?->shop_name ?? '—',
            'distributor' => $req->distributor?->name ?? '—',
            'requests' => $allOrdReqs,
        ];
    @endphp
    <tr class="er-table-row">
        <td>
            <div style="font-weight:700;color:#0F172A;">{{ $req->order?->order_number ?? 'N/A' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ $req->order?->agent?->shop_name ?? '—' }}</div>
        </td>
        <td>
            <div style="font-weight:600;color:#0F172A;">{{ $req->distributor?->name ?? '—' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ $req->distributor?->distributor_code ?? '' }}</div>
        </td>
        <td>
            <span style="display:inline-block;padding:2px 8px;border-radius:2px;font-size:10.5px;font-weight:800;background:{{ $badgeBg }};color:{{ $badgeColor }};border:1px solid {{ $badgeColor }};">
                {{ strtoupper($st) }}
            </span>
            @if ($st === 'approved' && $req->expires_at)
                <div class="er-countdown" data-expires="{{ $req->expires_at->toIso8601String() }}" style="font-size:10.5px;font-weight:700;color:#B45309;margin-top:4px;"></div>
            @endif
            @if ($st === 'used' && $req->used_at)
                <div style="font-size:10.5px;color:#64748B;margin-top:3px;">Used: {{ $req->used_at->format('d M, h:i A') }}</div>
            @endif
        </td>
        <td style="color:#64748B;font-size:12px;white-space:nowrap;">
            {{ $req->created_at?->format('d M Y, h:i A') }}
        </td>
        <td style="text-align:right;white-space:nowrap;">
            <div class="table-actions-group" style="justify-content:flex-end;">
                <button type="button"
                        class="table-action-btn"
                        title="Request History &amp; Remarks"
                        aria-label="Request History"
                        data-history='@json($historyPayload)'
                        onclick="openErHistoryDrawer(this)"
                        style="background:#EEF2FF;color:#4F46E5;border:1px solid #C7D2FE;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                </button>
                @if ($req->status === 'pending')
                    <button type="button"
                            class="table-action-btn"
                            title="Approve Request"
                            aria-label="Approve Request"
                            onclick="openReviewReqModal('{{ route('orders.edit-requests.review', $req) }}', 'approve', @js($req->order?->order_number ?? 'Order'))"
                            style="background:#ECFDF5;color:#16A34A;border:1px solid #86EFAC;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </button>
                    <button type="button"
                            class="table-action-btn"
                            title="Reject Request"
                            aria-label="Reject Request"
                            onclick="openReviewReqModal('{{ route('orders.edit-requests.review', $req) }}', 'reject', @js($req->order?->order_number ?? 'Order'))"
                            style="background:#FEF2F2;color:#DC2626;border:1px solid #FCA5A5;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                @endif
                @if ($req->order)
                    <a href="{{ route('orders.edit', $req->order) }}" class="table-action-btn action-edit" title="View / Edit Order" aria-label="View / Edit Order">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </a>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="5" style="padding:26px;text-align:center;color:#64748B;">No order edit requests found.</td>
    </tr>
@endforelse
