@forelse ($products as $item)
    <tr class="product-table-row">
        <td>
            @if ($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #E2E8F0;display:block;">
            @else
                <div style="width:48px;height:48px;border-radius:8px;background:#F1F5F9;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#64748B;border:1px solid #E2E8F0;">SKU</div>
            @endif
        </td>
        <td>
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <span style="font-weight:700;color:#0F172A;">{{ $item->name }}</span>
                <span style="padding:1px 7px;border-radius:999px;font-size:10px;font-weight:700;background:{{ $item->is_active ? '#ECFDF5' : '#FEF3C7' }};color:{{ $item->is_active ? '#059669' : '#B45309' }};">
                    {{ $item->is_active ? 'Published' : 'Draft' }}
                </span>
            </div>
            <div style="font-size:11.5px;color:#64748B;">{{ $item->sku }} &bull; Size: {{ $item->size }}</div>
        </td>
        <td style="color:#334155;">
            <div style="font-weight:600;">{{ $item->category }}</div>
            @if ($item->style || $item->fabric)
                <div style="font-size:11.5px;color:#64748B;">{{ collect([$item->style, $item->fabric, $item->fit])->filter()->implode(' • ') }}</div>
            @endif
        </td>
        <td>
            <div style="font-weight:700;color:#0F172A;">₹{{ number_format($item->wholesale_price, 0) }}</div>
            <div style="font-size:11px;color:#64748B;">MRP ₹{{ number_format($item->mrp, 0) }}</div>
        </td>
        <td>
            @php
                $isForward = ($item->stock_type ?? 'ready') === 'forward';
            @endphp
            <div style="font-weight:700;color:#0F172A;">{{ number_format($item->factory_stock ?? 100) }} pcs</div>
            <span style="display:inline-block;margin-top:3px;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:{{ $isForward ? '#FFFBEB' : '#EFF6FF' }};color:{{ $isForward ? '#D97706' : '#1D4ED8' }};">
                {{ $isForward ? 'Forward' : 'Ready Stock' }} &bull; {{ $item->pieces_per_set ?? 24 }}/set
            </span>
        </td>
        <td style="text-align:right;white-space:nowrap;">
            <div class="table-actions-group" style="justify-content:flex-end;">
                <a href="{{ route('inventory.products.show', $item) }}" class="table-action-btn action-map" title="View Product" aria-label="View Product">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </a>
                <a href="{{ route('inventory.products.edit', $item) }}" class="table-action-btn action-edit" title="Edit Product" aria-label="Edit Product">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                </a>
                <form method="POST" action="{{ route('inventory.products.destroy', $item) }}" style="display:inline;" onsubmit="return confirm('Remove this product?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="table-action-btn action-delete" title="Remove Product" aria-label="Remove Product">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </form>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" style="padding:28px;text-align:center;color:#64748B;">No products found.</td>
    </tr>
@endforelse
