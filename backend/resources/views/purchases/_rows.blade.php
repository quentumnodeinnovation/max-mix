@forelse ($purchases as $purchase)
    @php
        $st = strtolower($purchase->status);
        $stBg = match($st) {
            'delivered', 'approved' => '#ECFDF5',
            'packing' => '#EEF2FF',
            'dispatched' => '#F0F9FF',
            'cancelled', 'delayed' => '#FEF2F2',
            'hold' => '#FFFBEB',
            default => '#FEF3C7',
        };
        $stColor = match($st) {
            'delivered', 'approved' => '#16A34A',
            'packing' => '#4F46E5',
            'dispatched' => '#0284C7',
            'cancelled', 'delayed' => '#DC2626',
            'hold' => '#D97706',
            default => '#B45309',
        };
        $distAddrParts = array_filter([
            $purchase->distributor?->shop_address,
            $purchase->distributor?->city,
            $purchase->distributor?->district,
            $purchase->distributor?->state,
            $purchase->distributor?->pincode,
        ]);
        $defaultShipAddress = $purchase->shipping_address ?: implode(', ', $distAddrParts);
        $shipPayload = [
            'id' => $purchase->id,
            'purchase_number' => $purchase->purchase_number,
            'distributor_name' => $purchase->distributor?->name ?? 'Distributor',
            'status' => in_array($st, ['pending', 'approved', 'packing', 'dispatched', 'delivered', 'hold', 'cancelled', 'delayed'], true) ? $st : 'dispatched',
            'courier_name' => $purchase->courier_name ?? '',
            'lr_number' => $purchase->lr_number ?? '',
            'shipping_address' => $defaultShipAddress,
            'expected_delivery_date' => $purchase->expected_delivery_date?->format('Y-m-d') ?? '',
            'shipping_charge' => (float) $purchase->shipping_charge,
            'status_remark' => $purchase->status_remark ?? '',
            'action_url' => route('purchases.ship', $purchase),
        ];
        $viewPayload = [
            'purchase_number' => $purchase->purchase_number,
            'distributor_name' => $purchase->distributor?->name ?? '—',
            'distributor_code' => $purchase->distributor?->distributor_code ?? '',
            'distributor_phone' => $purchase->distributor?->phone ?? '',
            'status' => strtoupper($st),
            'status_bg' => $stBg,
            'status_color' => $stColor,
            'date' => $purchase->created_at?->format('d M Y, h:i A') ?? '—',
            'bill_number' => $purchase->bill_number ?? '',
            'courier_name' => $purchase->courier_name ?? '',
            'lr_number' => $purchase->lr_number ?? '',
            'expected_delivery_date' => $purchase->expected_delivery_date?->format('d M Y') ?? '',
            'shipping_address' => $defaultShipAddress,
            'status_remark' => $purchase->status_remark ?? '',
            'notes' => $purchase->notes ?? '',
            'total_items' => (int) $purchase->total_items,
            'subtotal' => (float) $purchase->subtotal_amount,
            'discount' => (float) $purchase->discount_amount,
            'shipping_charge' => (float) $purchase->shipping_charge,
            'total_amount' => (float) $purchase->total_amount,
            'edit_url' => route('purchases.edit', $purchase),
            'clone_url' => route('purchases.clone', $purchase),
            'pdf_url' => in_array($st, ['approved', 'packing', 'dispatched', 'delivered'], true) ? route('purchases.pdf', $purchase) : '',
            'items' => $purchase->items->map(fn ($li) => [
                'name' => $li->clothingItem?->name ?? 'Item',
                'sku' => $li->clothingItem?->sku ?? '',
                'image_url' => $li->clothingItem?->image_url ?? '',
                'qty' => (int) $li->quantity,
                'unit_price' => (float) $li->unit_price,
                'line_total' => (float) $li->line_total,
            ])->values()->all(),
        ];
    @endphp
    <tr class="purchase-table-row">
        <td style="font-weight:700;color:#0F172A;">
            {{ $purchase->purchase_number }}
            @if ($purchase->bill_number)
                <div style="font-size:11px;color:#64748B;font-weight:500;">Bill: {{ $purchase->bill_number }}</div>
            @endif
        </td>
        <td>
            <div style="font-weight:600;color:#0F172A;">{{ $purchase->distributor?->name ?? '—' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ $purchase->distributor?->distributor_code ?? '' }}</div>
        </td>
        <td>{{ $purchase->total_items }} pcs ({{ $purchase->items->count() }} SKUs)</td>
        <td style="font-weight:700;color:#0F172A;">₹{{ number_format($purchase->total_amount, 0) }}</td>
        <td>
            <span style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:{{ $stBg }};color:{{ $stColor }};">
                {{ strtoupper($st) }}
            </span>
            @if ($purchase->courier_name || $purchase->lr_number)
                <div style="font-size:11px;color:#0284C7;margin-top:3px;font-weight:600;display:flex;align-items:center;gap:4px;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span>{{ trim(($purchase->courier_name ?? '') . ($purchase->lr_number ? ' • LR: ' . $purchase->lr_number : '')) }}</span>
                </div>
            @endif
            @if ($purchase->status_remark)
                <div style="font-size:11px;color:#DC2626;margin-top:3px;">Remark: {{ $purchase->status_remark }}</div>
            @endif
        </td>
        <td style="color:#64748B;font-size:12px;">{{ $purchase->created_at?->format('d M Y') }}</td>
        <td style="text-align:right;white-space:nowrap;">
            <div class="table-actions-group" style="justify-content:flex-end;">
                <button type="button"
                        class="table-action-btn action-map"
                        title="View Purchase"
                        aria-label="View Purchase"
                        data-view='@json($viewPayload)'
                        onclick="openViewPurchaseModal(this)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <a href="{{ route('purchases.edit', $purchase) }}" class="table-action-btn action-edit" title="Edit Purchase" aria-label="Edit Purchase">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                @if ($st !== 'cancelled')
                    <button type="button"
                            class="table-action-btn"
                            title="Shipping & Dispatch"
                            aria-label="Shipping & Dispatch"
                            data-ship='@json($shipPayload)'
                            onclick="openShippingModal(this)"
                            style="background:#F0F9FF;color:#0284C7;border:1px solid #BAE6FD;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    </button>
                @endif
                <form method="POST" action="{{ route('purchases.clone', $purchase) }}" style="display:inline;" onsubmit="return confirm('Clone {{ $purchase->purchase_number }} into a new draft purchase order?');">
                    @csrf
                    <button type="submit"
                            class="table-action-btn"
                            title="Clone Purchase"
                            aria-label="Clone Purchase"
                            style="background:#F8FAFC;color:#475569;border:1px solid #CBD5E1;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    </button>
                </form>
                @if (in_array($st, ['approved', 'dispatched', 'delivered'], true))
                    <a href="{{ route('purchases.pdf', $purchase) }}"
                       class="table-action-btn"
                       title="Download PO PDF"
                       aria-label="Download PO PDF"
                       style="background:#ECFDF5;color:#16A34A;border:1px solid #A7F3D0;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    </a>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" style="padding:26px;text-align:center;color:#64748B;">No orders found.</td>
    </tr>
@endforelse
