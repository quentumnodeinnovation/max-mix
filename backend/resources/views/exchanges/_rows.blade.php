@forelse ($exchanges as $ex)
    @php
        $st = strtolower($ex->status);
        $stBg = match($st) {
            'approved' => '#ECFDF5',
            'deal_done', 'requested' => '#EFF6FF',
            'final' => '#F3E8FF',
            'dispatched' => '#E0F2FE',
            'delivered', 'completed', 'sold' => '#DCFCE7',
            'rejected', 'cancelled', 'delayed' => '#FEF2F2',
            'hold' => '#FFFBEB',
            default => '#FEF3C7',
        };
        $stColor = match($st) {
            'approved' => '#16A34A',
            'deal_done', 'requested' => '#1D4ED8',
            'final' => '#7C3AED',
            'dispatched' => '#0284C7',
            'delivered', 'completed', 'sold' => '#065F46',
            'rejected', 'cancelled', 'delayed' => '#DC2626',
            'hold' => '#D97706',
            default => '#B45309',
        };
        $stLabel = match($st) {
            'pending' => '1. Pending',
            'approved' => '2. Approved',
            'deal_done', 'requested' => '3. Deal Done',
            'final' => '4. Final',
            'dispatched' => '5. Dispatched',
            'delivered', 'completed', 'sold' => '6. Delivered',
            default => ucfirst($st),
        };
        $items = is_array($ex->items) && ! empty($ex->items)
            ? $ex->items
            : [['name' => $ex->clothingItem?->name ?? 'Item', 'quantity' => $ex->quantity, 'sku' => $ex->clothingItem?->sku ?? '']];
        $photos = array_values(array_filter($ex->photo_urls ?? []));
        $payload = [
            'id' => $ex->id,
            'code' => $ex->exchange_code,
            'status' => $st,
            'status_label' => $stLabel,
            'status_bg' => $stBg,
            'status_color' => $stColor,
            'owner_name' => $ex->owner?->name ?? '—',
            'owner_code' => $ex->owner?->distributor_code ?? '',
            'owner_city' => $ex->owner?->city ?? '',
            'owner_phone' => $ex->owner?->phone ?? '',
            'requester_name' => $ex->requester?->name ?? '',
            'requester_city' => $ex->requester?->city ?? '',
            'offered_item' => $ex->offeredClothingItem?->name ?? '',
            'offered_qty' => (int) ($ex->offered_quantity ?? 0),
            'wanted_note' => $ex->wanted_item_note ?? '',
            'request_note' => $ex->request_note ?? '',
            'admin_remark' => $ex->admin_remark ?? '',
            'items' => $items,
            'photos' => $photos,
            'video_url' => $ex->video_url ?? '',
            'created_at' => $ex->created_at?->format('d M Y, h:i A') ?? '—',
            'completed_at' => $ex->completed_at?->format('d M Y, h:i A') ?? '',
            'review_url' => route('exchanges.review', $ex),
        ];
    @endphp
    <tr class="exchange-table-row">
        <td style="font-weight:700;color:#0F172A;">
            {{ $ex->exchange_code }}
            <div style="font-size:11px;color:#64748B;font-weight:500;">{{ $ex->created_at?->format('d M Y') }}</div>
        </td>
        <td>
            <div style="font-weight:700;color:#0F172A;">{{ $ex->owner?->name ?? '—' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ collect([$ex->owner?->distributor_code, $ex->owner?->city])->filter()->implode(' • ') }}</div>
        </td>
        <td>
            @foreach ($items as $it)
                <div style="font-weight:600;color:#0F172A;">{{ $it['name'] ?? 'Item' }} <span style="color:#1D4ED8;">({{ $it['quantity'] ?? 0 }} pcs)</span></div>
            @endforeach
            @if (! empty($photos) || $ex->video_url)
                <div style="font-size:11px;color:#0284C7;margin-top:3px;font-weight:600;">
                    {{ count($photos) }} photo(s){{ $ex->video_url ? ' • Video' : '' }}
                </div>
            @endif
        </td>
        <td>
            @if ($ex->requester)
                <div style="font-weight:700;color:#7B1FA2;">{{ $ex->requester->name }}</div>
                @if ($ex->offeredClothingItem)
                    <div style="font-size:11px;color:#475569;">Offered: {{ $ex->offeredClothingItem->name }} ({{ $ex->offered_quantity }} pcs)</div>
                @endif
            @else
                <span style="font-size:12px;color:#94A3B8;">—</span>
            @endif
        </td>
        <td>
            <span style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:{{ $stBg }};color:{{ $stColor }};">
                {{ $stLabel }}
            </span>
            @if ($ex->admin_remark)
                <div style="font-size:11px;color:#DC2626;margin-top:3px;max-width:190px;">Remark: {{ $ex->admin_remark }}</div>
            @endif
        </td>
        <td style="text-align:right;white-space:nowrap;">
            <div class="table-actions-group" style="justify-content:flex-end;">
                <button type="button"
                        class="table-action-btn action-map"
                        title="View Exchange Details"
                        aria-label="View Exchange Details"
                        data-ex='@json($payload)'
                        onclick="openViewExchangeModal(this)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <button type="button"
                        class="table-action-btn action-edit"
                        title="Review / Update Status"
                        aria-label="Review / Update Status"
                        data-ex='@json($payload)'
                        onclick="openReviewExchangeModal(this)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" style="padding:28px;text-align:center;color:#64748B;">No stock exchanges found.</td>
    </tr>
@endforelse
