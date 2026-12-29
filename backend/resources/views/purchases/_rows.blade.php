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
        $trackPayload = [
            'purchase_number' => $purchase->purchase_number,
            'bill_number' => $purchase->bill_number ?? '',
            'distributor_name' => $purchase->distributor?->name ?? 'Distributor',
            'status' => $st,
            'status_remark' => $purchase->status_remark ?? '',
            'courier_name' => $purchase->courier_name ?? '',
            'lr_number' => $purchase->lr_number ?? '',
            'expected_delivery_date' => $purchase->expected_delivery_date?->format('d M Y') ?? '',
            'shipping_address' => $defaultShipAddress,
            'date' => $purchase->created_at?->format('d M Y, h:i A') ?? '—',
            'updated_at' => $purchase->updated_at?->format('d M Y, h:i A') ?? '',
        ];
    @endphp
    <tr class="purchase-table-row" id="purRow-{{ $purchase->id }}">
        <td style="font-weight:700;color:#0F172A;">
            {{ $purchase->purchase_number }}
            <div id="purBillWrap-{{ $purchase->id }}" style="font-size:11px;color:#64748B;font-weight:500;{{ $purchase->bill_number ? '' : 'display:none;' }}">
                Bill: <span id="purBillText-{{ $purchase->id }}">{{ $purchase->bill_number }}</span>
            </div>
        </td>
        <td>
            <div style="font-weight:600;color:#0F172A;">{{ $purchase->distributor?->name ?? '—' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ $purchase->distributor?->distributor_code ?? '' }}</div>
        </td>
        @if (($showPartnerCol ?? false) === true)
            <td>
                <span style="font-size:11px;font-weight:700;color:#64748B;background:#F1F5F9;border:1px solid #CBD5E1;border-radius:2px;padding:1px 6px;">Self Stock</span>
            </td>
        @endif
        <td>{{ $purchase->total_items }} pcs ({{ $purchase->items->count() }} SKUs)</td>
        <td style="font-weight:700;color:#0F172A;">₹{{ number_format($purchase->total_amount, 0) }}</td>
        <td>
            <div class="pur-status-select-wrap" style="position:relative;display:inline-flex;align-items:center;">
                <select
                    id="purStatusSelect-{{ $purchase->id }}"
                    class="pur-status-select"
                    data-purchase-id="{{ $purchase->id }}"
                    data-purchase-number="{{ $purchase->purchase_number }}"
                    data-action-url="{{ route('purchases.ship', $purchase) }}"
                    data-current-status="{{ $st }}"
                    data-ship='@json($shipPayload)'
                    onchange="handlePurchaseStatusChange(this)"
                    style="height:30px;min-width:118px;padding:0 28px 0 10px;border-radius:2px;font-size:11.5px;font-weight:800;border:1px solid {{ $stColor }};background:{{ $stBg }};color:{{ $stColor }};cursor:pointer;outline:none;appearance:none;-webkit-appearance:none;-moz-appearance:none;"
                >
                    @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'packing' => 'Packing', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'hold' => 'Hold', 'delayed' => 'Delayed', 'cancelled' => 'Cancelled'] as $optVal => $optLabel)
                        <option value="{{ $optVal }}" {{ $st === $optVal ? 'selected' : '' }}>{{ $optLabel }}</option>
                    @endforeach
                </select>
                <svg id="purStatusChevron-{{ $purchase->id }}" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="{{ $stColor }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;right:9px;top:50%;transform:translateY(-50%);pointer-events:none;">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </div>
            <div id="purShippingMeta-{{ $purchase->id }}" style="{{ ($purchase->courier_name || $purchase->lr_number) ? 'font-size:11px;color:#0284C7;margin-top:4px;font-weight:600;display:flex;align-items:center;gap:4px;' : 'display:none;' }}">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span id="purShippingMetaText-{{ $purchase->id }}">{{ trim(($purchase->courier_name ?? '') . ($purchase->lr_number ? ' • LR: ' . $purchase->lr_number : '')) }}</span>
            </div>
            <div id="purRemarkMeta-{{ $purchase->id }}" style="{{ $purchase->status_remark ? 'font-size:11px;color:#DC2626;margin-top:3px;font-weight:600;' : 'display:none;' }}">
                Remark: <span id="purRemarkMetaText-{{ $purchase->id }}">{{ $purchase->status_remark }}</span>
            </div>
        </td>
        <td style="color:#64748B;font-size:12px;">{{ $purchase->created_at?->format('d M Y') }}</td>
        <td style="text-align:right;white-space:nowrap;">
            <div class="table-actions-group" style="justify-content:flex-end;">
                <button type="button"
                        class="table-action-btn"
                        title="Track Order"
                        aria-label="Track Order"
                        data-track='@json($trackPayload)'
                        onclick="openTrackingModal(this)"
                        style="background:#EEF2FF;color:#4F46E5;border:1px solid #C7D2FE;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                </button>
                <button type="button"
                        class="table-action-btn action-map"
                        title="View Purchase"
                        aria-label="View Purchase"
                        data-details-url="{{ route('purchases.details', $purchase) }}"
                        data-purchase-number="{{ $purchase->purchase_number }}"
                        onclick="openViewPurchaseModal(this)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <a href="{{ route('purchases.edit', $purchase) }}" class="table-action-btn action-edit" title="Edit Purchase" aria-label="Edit Purchase">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                @if ($st !== 'cancelled')
                    <button type="button"
                            id="purShipBtn-{{ $purchase->id }}"
                            class="table-action-btn"
                            title="Shipping & Dispatch"
                            aria-label="Shipping & Dispatch"
                            data-ship='@json($shipPayload)'
                            onclick="openShippingModal(this)"
                            style="background:#F0F9FF;color:#0284C7;border:1px solid #BAE6FD;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    </button>
                @endif
                <button type="button"
                        class="table-action-btn"
                        title="Clone Purchase"
                        aria-label="Clone Purchase"
                        data-clone-url="{{ route('purchases.clone', $purchase) }}"
                        data-po-number="{{ $purchase->purchase_number }}"
                        onclick="openCloneConfirmModal(this)"
                        style="background:#F8FAFC;color:#475569;border:1px solid #CBD5E1;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                </button>
                <button type="button"
                        class="table-action-btn pur-pdf-btn"
                        title="Download PO PDF"
                        aria-label="Download PO PDF"
                        data-pdf-url="{{ route('purchases.pdf', $purchase) }}"
                        data-pdf-name="Purchase_{{ $purchase->purchase_number }}.pdf"
                        onclick="downloadPurchasePdfWithProgress(this)"
                        style="background:#ECFDF5;color:#16A34A;border:1px solid #A7F3D0;min-width:30px;padding:0 6px;font-size:10.5px;font-weight:800;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" style="padding:26px;text-align:center;color:#64748B;">No orders found.</td>
    </tr>
@endforelse
