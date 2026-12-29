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
        $enrichedItems = $ex->getAttribute('enriched_items');
        $items = is_array($enrichedItems) && ! empty($enrichedItems)
            ? $enrichedItems
            : (is_array($ex->items) && ! empty($ex->items)
                ? $ex->items
                : [['name' => $ex->clothingItem?->name ?? 'Item', 'quantity' => $ex->quantity, 'sku' => $ex->clothingItem?->sku ?? '', 'image_url' => $ex->clothingItem?->image_url, 'size' => $ex->clothingItem?->size ?? '', 'colors' => []]]);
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
            'csrf_token' => csrf_token(),
            'review_history' => is_array($ex->review_history) ? array_values($ex->review_history) : [],
            'offers_history' => $ex->offers->map(function ($off) {
                return [
                    'id' => $off->id,
                    'product_name' => $off->clothingItem?->name ?? 'Product',
                    'buyer_name' => $off->buyer?->name ?? 'Buyer',
                    'buyer_code' => $off->buyer?->distributor_code ?? '',
                    'selected_color' => $off->selected_color ?? '',
                    'selected_size' => $off->selected_size ?? '',
                    'quantity' => $off->quantity,
                    'listed_price' => $off->listed_price,
                    'offer_price' => $off->offer_price,
                    'final_price' => $off->final_price,
                    'status' => $off->status,
                    'reject_reason' => $off->reject_reason ?? '',
                    'messages' => $off->messages->map(fn ($m) => [
                        'sender_name' => $m->sender?->name ?? 'User',
                        'sender_role' => $m->sender_role,
                        'action_type' => $m->action_type,
                        'offer_price' => $m->offer_price,
                        'message' => $m->message ?? '',
                        'time' => $m->created_at?->format('d M Y, h:i A') ?? '',
                    ])->values()->all(),
                ];
            })->values()->all(),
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
            @php
                $firstItem = $items[0] ?? [];
                $mainImg = $firstItem['image_url'] ?? ($photos[0] ?? null);
                $totalItemsCount = count($items);
                $totalQtyAll = collect($items)->sum(fn ($x) => (int) ($x['quantity'] ?? 0));
                $previewThumbs = collect();
                foreach ($items as $it) {
                    if (! empty($it['image_url'])) $previewThumbs->push($it['image_url']);
                    foreach (($it['colors'] ?? []) as $ic) {
                        if (! empty($ic['image_url'])) $previewThumbs->push($ic['image_url']);
                    }
                }
                foreach ($photos as $ph) {
                    $previewThumbs->push($ph);
                }
                $previewThumbs = $previewThumbs->filter()->unique()->values();
                $extraThumbs = $previewThumbs->slice(1, 3)->values();
                $remainingCount = max(0, $previewThumbs->count() - 4);
                $firstPrice = (float) ($firstItem['exchange_price'] ?? 0);
                $firstSize = trim((string) ($firstItem['size'] ?? ''));
            @endphp
            <div data-ex='@json($payload)'
                 onclick="openViewExchangeModal(this)"
                 title="Click to view full item &amp; media details"
                 style="cursor:pointer;display:flex;align-items:flex-start;gap:9px;">
                @if ($mainImg)
                    <img src="{{ $mainImg }}" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;flex-shrink:0;">
                @else
                    <div style="width:44px;height:44px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;display:grid;place-items:center;font-size:9px;font-weight:800;color:#64748B;flex-shrink:0;">SKU</div>
                @endif
                <div style="min-width:0;">
                    <div style="font-weight:700;color:#0F172A;line-height:1.25;">
                        {{ $firstItem['name'] ?? 'Item' }}
                        <span style="color:#1D4ED8;font-weight:800;">({{ $totalQtyAll }} pcs)</span>
                    </div>
                    <div style="font-size:11px;color:#64748B;margin-top:2px;display:flex;flex-wrap:wrap;gap:5px;align-items:center;">
                        @if ($totalItemsCount > 1)
                            <span style="padding:1px 5px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:2px;font-size:10px;font-weight:700;color:#1D4ED8;">+{{ $totalItemsCount - 1 }} more item(s)</span>
                        @endif
                        @if ($firstPrice > 0)
                            <span style="font-weight:700;color:#15803D;">₹{{ number_format($firstPrice, 0) }}/pc</span>
                        @endif
                        @if ($firstSize !== '')
                            <span style="padding:1px 5px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;font-size:10px;font-weight:700;color:#334155;">{{ $firstSize }}</span>
                        @endif
                    </div>
                    @if ($extraThumbs->isNotEmpty() || $remainingCount > 0 || $ex->video_url)
                        <div style="display:flex;align-items:center;gap:4px;margin-top:5px;">
                            @foreach ($extraThumbs as $thumbUrl)
                                <img src="{{ $thumbUrl }}" alt="" style="width:24px;height:24px;object-fit:cover;border-radius:2px;border:1px solid #CBD5E1;">
                            @endforeach
                            @if ($remainingCount > 0)
                                <span style="display:inline-flex;align-items:center;justify-content:center;height:24px;padding:0 6px;border-radius:2px;background:#0F172A;color:#FFFFFF;font-size:10px;font-weight:800;">+{{ $remainingCount }} more</span>
                            @elseif ($previewThumbs->count() > 1 || $totalItemsCount > 1)
                                <span style="font-size:10px;font-weight:700;color:#1D4ED8;margin-left:2px;">Details &rarr;</span>
                            @endif
                            @if ($ex->video_url)
                                <span style="font-size:10px;font-weight:700;color:#0284C7;margin-left:2px;">&bull; Video</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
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
                @if ($st === 'pending')
                    <form method="POST" action="{{ route('exchanges.review', $ex) }}" style="display:inline;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="approved">
                        <button type="submit"
                                class="table-action-btn"
                                style="background:#ECFDF5;color:#16A34A;border-color:#A7F3D0;"
                                title="Approve Exchange"
                                aria-label="Approve Exchange">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        </button>
                    </form>
                    <button type="button"
                            class="table-action-btn"
                            style="background:#FEF2F2;color:#DC2626;border-color:#FECACA;"
                            title="Reject Exchange (Remark Required)"
                            aria-label="Reject Exchange"
                            data-ex='@json($payload)'
                            onclick="openRejectExchangeModal(this)">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                @endif
                <button type="button"
                        class="table-action-btn action-map"
                        title="View Exchange Details"
                        aria-label="View Exchange Details"
                        data-ex='@json($payload)'
                        onclick="openViewExchangeModal(this)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <button type="button"
                        class="table-action-btn"
                        style="background:#F3E8FF;color:#7C3AED;border-color:#DDD6FE;"
                        title="Offer Negotiation History ({{ $ex->offers->count() }})"
                        aria-label="Offer Negotiation History"
                        data-ex='@json($payload)'
                        onclick="openOfferHistoryModal(this)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </button>
                <a href="{{ route('exchanges.edit', $ex) }}"
                   class="table-action-btn action-edit"
                   title="Edit Exchange &amp; Items"
                   aria-label="Edit Exchange &amp; Items">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" style="padding:28px;text-align:center;color:#64748B;">No stock exchanges found.</td>
    </tr>
@endforelse
