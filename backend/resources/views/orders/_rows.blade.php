@forelse ($orders as $order)
    @php
        $st = strtolower($order->status);
        if ($st === 'confirmed') $st = 'approved';
        if ($st === 'dispatch') $st = 'dispatched';
        $delayLevel = $order->computedDelayLevel();
        $stBg = match($st) {
            'delivered' => '#ECFDF5',
            'approved' => '#EFF6FF',
            'invoiced' => '#EEF2FF',
            'dispatched' => '#F0F9FF',
            'cancelled', 'delayed', 'over_delayed', 'cancel_request' => '#FEF2F2',
            'hold' => '#FFFBEB',
            default => '#FEF3C7',
        };
        $stColor = match($st) {
            'delivered' => '#16A34A',
            'approved' => '#1D4ED8',
            'invoiced' => '#4338CA',
            'dispatched' => '#0284C7',
            'cancelled', 'delayed', 'over_delayed', 'cancel_request' => '#DC2626',
            'hold' => '#D97706',
            default => '#B45309',
        };
    @endphp
    <tr class="order-table-row">
        <td style="font-weight:700;color:#0F172A;">
            {{ $order->order_number }}
            @if ($order->latestEditRequest && $order->latestEditRequest->status === 'pending')
                <div style="font-size:10.5px;color:#D97706;font-weight:700;margin-top:2px;">Edit Requested</div>
            @endif
        </td>
        <td>
            <div style="font-weight:600;color:#0F172A;">{{ $order->agent?->shop_name ?? '—' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ $order->agent?->partner_code ?? $order->agent?->agent_code ?? '' }} {{ $order->agent?->city ? '• ' . $order->agent->city : '' }}</div>
        </td>
        <td>
            {{ $order->distributor?->name ?? '—' }}
            <div style="font-size:11px;color:#64748B;">{{ $order->distributor?->distributor_code ?? '' }}</div>
        </td>
        <td>{{ $order->total_items }} pcs ({{ $order->items->count() }} SKUs)</td>
        <td style="font-weight:700;color:#0F172A;">₹{{ number_format($order->total_amount, 0) }}</td>
        @if (!empty($showProfit))
            <td style="font-weight:700;color:#065F46;">₹{{ number_format($order->computedProfit(), 0) }}</td>
        @endif
        <td>
            <span style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:{{ $stBg }};color:{{ $stColor }};">
                {{ strtoupper(str_replace('_', ' ', $st)) }}
            </span>
            @if ($delayLevel && !in_array($st, ['delayed', 'over_delayed'], true))
                <span style="display:inline-block;margin-left:4px;padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;background:#FEF2F2;color:#DC2626;">
                    {{ strtoupper(str_replace('_', ' ', $delayLevel)) }}
                </span>
            @endif
            @if ($order->status_remark)
                <div style="font-size:11px;color:#DC2626;margin-top:3px;max-width:180px;line-height:1.3;">
                    Remark: {{ $order->status_remark }}
                </div>
            @endif
        </td>
        <td style="color:#64748B;font-size:12px;">{{ $order->created_at?->format('d M Y') }}</td>
        <td style="text-align:right;white-space:nowrap;">
            @php
                $trackPayload = [
                    'order_number' => $order->order_number,
                    'shop' => $order->agent?->shop_name ?? '—',
                    'distributor' => $order->distributor?->name ?? '—',
                    'status' => $st,
                    'status_label' => ucfirst($st),
                    'status_bg' => $stBg,
                    'status_color' => $stColor,
                    'status_remark' => $order->status_remark ?? '',
                    'courier_name' => $order->courier_name ?? '',
                    'lr_number' => $order->lr_number ?? '',
                    'total_items' => (int) $order->total_items,
                    'sku_count' => $order->items->count(),
                    'total_amount' => (float) $order->total_amount,
                    'created_at' => $order->created_at?->format('d M Y, h:i A') ?? '—',
                    'approved_at' => $order->approved_at?->format('d M Y, h:i A') ?? '',
                    'updated_at' => $order->updated_at?->format('d M Y, h:i A') ?? '—',
                    'view_url' => route('orders.show', $order),
                    'edit_url' => route('orders.edit', $order),
                ];
            @endphp
            <div class="table-actions-group" style="justify-content:flex-end;">
                <button type="button"
                        class="table-action-btn"
                        title="Order Shipping / Tracking"
                        aria-label="Order Shipping / Tracking"
                        data-track='@json($trackPayload)'
                        onclick="openOrderTrackModal(this)"
                        style="background:#F0F9FF;color:#0284C7;border:1px solid #BAE6FD;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="1"/>
                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/>
                        <circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                </button>
                <a href="{{ route('orders.show', $order) }}" class="table-action-btn action-map" title="View Order" aria-label="View Order">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </a>
                <a href="{{ route('orders.edit', $order) }}" class="table-action-btn action-edit" title="Edit Order" aria-label="Edit Order">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                </a>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" style="padding:26px;text-align:center;color:#64748B;">No orders found.</td>
    </tr>
@endforelse
