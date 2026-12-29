@forelse ($products as $item)
    @php
        $isForward = ($item->stock_type ?? 'ready') === 'forward';
        $stBg = $item->is_active ? '#ECFDF5' : '#FEF3C7';
        $stFg = $item->is_active ? '#16A34A' : '#B45309';
    @endphp
    <tr class="product-table-row" id="prodRow-{{ $item->id }}">
        <td>
            @if ($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" style="width:46px;height:46px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;display:block;">
            @else
                <div style="width:46px;height:46px;border-radius:2px;background:#F1F5F9;display:flex;align-items:center;justify-content:center;font-size:10.5px;font-weight:700;color:#64748B;border:1px solid #CBD5E1;">SKU</div>
            @endif
        </td>
        <td>
            <div style="font-weight:700;color:#0F172A;">{{ $item->name }}</div>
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
            <div style="font-weight:700;color:#0F172A;">{{ number_format($item->factory_stock ?? 100) }} pcs</div>
            <span style="display:inline-block;margin-top:3px;padding:1px 7px;border-radius:2px;border:1px solid {{ $isForward ? '#FCD34D' : '#93C5FD' }};font-size:10px;font-weight:700;background:{{ $isForward ? '#FFFBEB' : '#EFF6FF' }};color:{{ $isForward ? '#B45309' : '#1D4ED8' }};">
                {{ $isForward ? 'Forward' : 'Ready Stock' }} &bull; {{ $item->pieces_per_set ?? 24 }}/set
            </span>
        </td>
        <td>
            <div style="position:relative;display:inline-flex;align-items:center;">
                <select
                    id="prodStatusSelect-{{ $item->id }}"
                    class="pur-status-select"
                    data-product-id="{{ $item->id }}"
                    data-url="{{ route('inventory.products.toggle-status', $item) }}"
                    data-current="{{ $item->is_active ? '1' : '0' }}"
                    onchange="handleProductStatusChange(this)"
                    style="height:28px;min-width:96px;padding:0 26px 0 9px;border-radius:2px;font-size:11.5px;font-weight:800;border:1px solid {{ $stFg }};background:{{ $stBg }};color:{{ $stFg }};cursor:pointer;outline:none;appearance:none;-webkit-appearance:none;-moz-appearance:none;"
                >
                    <option value="1" {{ $item->is_active ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ !$item->is_active ? 'selected' : '' }}>Draft</option>
                </select>
                <svg id="prodStatusChevron-{{ $item->id }}" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="{{ $stFg }}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);pointer-events:none;">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </div>
        </td>
        <td style="text-align:right;white-space:nowrap;">
            <div class="table-actions-group" style="justify-content:flex-end;">
                <button type="button"
                        class="table-action-btn"
                        title="Product History"
                        aria-label="Product History"
                        data-history-url="{{ route('inventory.products.history', $item) }}"
                        data-product-name="{{ $item->name }}"
                        onclick="openProductHistoryDrawer(this)"
                        style="background:#EEF2FF;color:#4F46E5;border:1px solid #C7D2FE;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                </button>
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
        <td colspan="7" style="padding:28px;text-align:center;color:#64748B;">No products found.</td>
    </tr>
@endforelse
