@forelse ($stocks as $st)
    <tr class="stock-table-row">
        <td>
            <div style="font-weight:700;color:#0F172A;">{{ $st->distributor?->name ?? '—' }}</div>
            <div style="font-size:11px;color:#64748B;">{{ $st->distributor?->distributor_code ?? '' }} {{ $st->distributor?->territory_name ? '• ' . $st->distributor->territory_name : '' }}</div>
        </td>
        <td>
            @if ($st->clothingItem?->image_url)
                <img src="{{ $st->clothingItem->image_url }}" alt="{{ $st->clothingItem?->name ?? '' }}" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #E2E8F0;display:block;">
            @else
                <div style="width:44px;height:44px;border-radius:8px;background:#F1F5F9;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#64748B;border:1px solid #E2E8F0;">SKU</div>
            @endif
        </td>
        <td>
            <div style="font-weight:700;color:#0F172A;">{{ $st->clothingItem?->name ?? 'Product' }}</div>
            <div style="font-size:11.5px;color:#64748B;">{{ $st->clothingItem?->sku ?? '' }} &bull; {{ $st->clothingItem?->size ?? '' }}</div>
        </td>
        <td style="font-weight:700;color:#0F172A;">₹{{ number_format($st->clothingItem?->wholesale_price ?? 0, 0) }}</td>
        <td>
            <span style="display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:800;background:{{ $st->quantity > 0 ? '#ECFDF5' : '#FEF2F2' }};color:{{ $st->quantity > 0 ? '#16A34A' : '#DC2626' }};">
                {{ $st->quantity }} pcs
            </span>
        </td>
        <td style="font-size:12px;color:#64748B;">{{ $st->updated_at?->format('d M Y, h:i A') }}</td>
        <td style="text-align:right;white-space:nowrap;">
            <button type="button"
                    class="btn btn-outline btn-sm"
                    onclick="openStockHistoryDrawer({ clothingItemId: {{ (int) $st->clothing_item_id }}, distributorId: {{ (int) $st->distributor_id }}, subtitle: @js(($st->distributor?->name ?? 'Distributor') . ' • ' . ($st->clothingItem?->name ?? 'Product')) })"
                    style="display:inline-flex;align-items:center;gap:5px;border-color:#BAE6FD;background:#F0F9FF;color:#0284C7;font-weight:700;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>History</span>
            </button>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" style="padding:26px;text-align:center;color:#64748B;">No distributor stock records found.</td>
    </tr>
@endforelse
