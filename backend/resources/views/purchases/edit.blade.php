@extends('layouts.app')

@section('title', 'Edit Purchase ' . $purchase->purchase_number)
@section('breadcrumb', 'Management / Purchases / Edit')
@section('page_title', 'Edit Purchase ' . $purchase->purchase_number)

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Purchase Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $purchase->purchase_number }} &bull; {{ $purchase->distributor?->name ?? 'Distributor' }}</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <form method="POST" action="{{ route('purchases.clone', $purchase) }}" style="display:inline;" onsubmit="return confirm('Clone {{ $purchase->purchase_number }} into a new draft purchase order?');">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" style="display:inline-flex;align-items:center;gap:5px;color:#475569;border-color:#CBD5E1;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        <span>Clone PO</span>
                    </button>
                </form>
                @if (in_array(strtolower($purchase->status), ['approved', 'dispatched', 'delivered'], true))
                    <a href="{{ route('purchases.pdf', $purchase) }}" class="btn btn-sm" style="background:#16A34A;color:#fff;font-weight:700;display:inline-flex;align-items:center;gap:5px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Download PO PDF</span>
                    </a>
                @endif
                <a href="{{ route('purchases.index') }}" class="btn btn-outline btn-sm">&larr; Back to Purchases</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($purchase->editRequests->isNotEmpty())
        <div class="card" style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:14px;padding:16px;">
            <h2 style="font-size:15px;font-weight:700;color:#92400E;margin:0 0 10px 0;">Distributor Edit Requests</h2>
            <div style="display:flex;flex-direction:column;gap:8px;">
                @foreach ($purchase->editRequests as $req)
                    <div style="background:#fff;border:1px solid #FDE68A;border-radius:10px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:13px;font-weight:700;color:#0F172A;">
                                {{ $req->distributor?->name ?? 'Distributor' }}
                                <span style="font-size:11px;color:#64748B;">({{ $req->created_at?->format('d M Y, h:i A') }})</span>
                            </div>
                            <div style="font-size:13px;color:#334155;margin-top:3px;">Reason: {{ $req->reason }}</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#F1F5F9;">{{ strtoupper($req->status) }}</span>
                            @if ($req->status === 'pending')
                                <form method="POST" action="{{ route('purchases.edit-requests.review', $req) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;">Reject</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('purchases.update', $purchase) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:18px;">
        @csrf
        @method('PUT')

        @php
            $curSt = strtolower($purchase->status);
            $needsRemark = in_array($curSt, ['cancelled', 'delayed', 'hold'], true);
            $distAddrParts = array_filter([
                $purchase->distributor?->shop_address,
                $purchase->distributor?->city,
                $purchase->distributor?->district,
                $purchase->distributor?->state,
                $purchase->distributor?->pincode,
            ]);
            $defaultShipAddr = old('shipping_address', $purchase->shipping_address ?: implode(', ', $distAddrParts));
        @endphp

        <div class="purchase-two-col" style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:16px;align-items:stretch;">
            <!-- Left Col (col-6): Purchase Status & Billing -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;display:flex;flex-direction:column;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Status &amp; Billing</span>
                </h2>
                <div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:12px;">
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Status</label>
                        <select name="status" id="purchaseStatusSelect" class="form-control" style="width:100%;margin-top:4px;" onchange="togglePurchaseRemark()">
                            @foreach (['pending', 'approved', 'packing', 'dispatched', 'delivered', 'hold', 'cancelled'] as $st)
                                <option value="{{ $st }}" {{ $curSt === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Bill Number</label>
                        <input type="text" name="bill_number" value="{{ old('bill_number', $purchase->bill_number) }}" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Discount (₹)</label>
                        <input type="number" step="0.01" min="0" name="discount_amount" value="{{ $purchase->discount_amount }}" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Shipping Charge (₹)</label>
                        <input type="number" step="0.01" min="0" name="shipping_charge" value="{{ $purchase->shipping_charge }}" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div id="purchaseRemarkWrap" style="grid-column:1 / -1;display:{{ $needsRemark ? 'block' : 'none' }};">
                        <label style="font-size:12px;font-weight:700;color:#DC2626;">Status Remark (Required for Cancel / Delayed / Hold) *</label>
                        <textarea name="status_remark" id="purchaseRemarkInput" rows="2" class="form-control" style="width:100%;margin-top:4px;border-color:#FCA5A5;" {{ $needsRemark ? 'required' : '' }}>{{ old('status_remark', $purchase->status_remark) }}</textarea>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="font-size:12px;font-weight:600;color:#475569;">Notes</label>
                        <textarea name="notes" rows="2" class="form-control" style="width:100%;margin-top:4px;">{{ $purchase->notes }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Col (col-6): Shipping & Bill Photo -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;display:flex;flex-direction:column;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#0284C7" stroke-width="2.2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span>Shipping &amp; Bill Photo</span>
                </h2>
                <div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:12px;">
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Courier / Transport</label>
                        <input type="text" name="courier_name" value="{{ old('courier_name', $purchase->courier_name) }}" placeholder="e.g. V-Trans, BlueDart" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">L/R / Tracking Number</label>
                        <input type="text" name="lr_number" value="{{ old('lr_number', $purchase->lr_number) }}" placeholder="e.g. LR-984521" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="font-size:12px;font-weight:600;color:#475569;">Expected Delivery Date</label>
                        <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $purchase->expected_delivery_date?->format('Y-m-d')) }}" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="font-size:12px;font-weight:600;color:#475569;">Shipping Address</label>
                        <textarea name="shipping_address" rows="2" class="form-control" placeholder="Full delivery address, city, state, pincode..." style="width:100%;margin-top:4px;">{{ $defaultShipAddr }}</textarea>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="font-size:12px;font-weight:700;color:#334155;display:block;margin-bottom:6px;">Upload Bill Photo (Optional)</label>
                        <div style="display:flex;gap:10px;align-items:stretch;">
                            <label for="billPhotoInput"
                                   id="billPhotoDropzone"
                                   style="flex:1;min-width:0;border:2px dashed #CBD5E1;border-radius:12px;background:#F8FAFC;padding:12px 14px;display:flex;align-items:center;gap:10px;cursor:pointer;transition:all 0.18s ease;">
                                <div style="width:38px;height:38px;border-radius:10px;background:#E0F2FE;color:#0284C7;display:grid;place-items:center;flex-shrink:0;">
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </div>
                                <div style="min-width:0;flex:1;">
                                    <div id="billPhotoFileName" style="font-size:12.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Click to choose bill image</div>
                                    <div style="font-size:11px;color:#64748B;margin-top:1px;">PNG, JPG, WEBP up to 4 MB</div>
                                </div>
                                <span class="btn btn-outline btn-sm" style="pointer-events:none;background:#fff;border-color:#CBD5E1;color:#334155;">Browse</span>
                                <input id="billPhotoInput" type="file" name="bill_photo" accept="image/*" style="display:none;" onchange="previewBillPhoto(this)">
                            </label>
                            <div id="billPhotoPreviewWrap" style="width:92px;min-height:66px;border:1px solid #E2E8F0;border-radius:12px;background:#fff;overflow:hidden;display:{{ $purchase->bill_photo_url ? 'flex' : 'none' }};align-items:center;justify-content:center;flex-shrink:0;">
                                <a id="billPhotoPreviewLink" href="{{ $purchase->bill_photo_url ?? '#' }}" target="_blank" rel="noopener" style="display:block;width:100%;height:100%;">
                                    <img id="billPhotoPreviewImg" src="{{ $purchase->bill_photo_url ?? '' }}" alt="Bill Photo Preview" style="width:92px;height:66px;object-fit:cover;display:block;">
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <style>
            @media (max-width: 900px) {
                .purchase-two-col { grid-template-columns: 1fr !important; }
            }
        </style>

        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;overflow:visible !important;position:relative;z-index:25;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0;display:flex;align-items:center;gap:8px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="2.2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <span>Purchase Items</span>
                </h2>
                <span id="purchaseItemsCountBadge" style="font-size:11.5px;font-weight:700;color:#64748B;background:#F1F5F9;padding:4px 10px;border-radius:999px;">
                    {{ $purchase->items->count() }} SKUs &bull; {{ $purchase->total_items }} pcs
                </span>
            </div>

            <!-- Add Item (TOP, Live Search — No Page Reload) -->
            <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px;margin-bottom:16px;">
                <div style="font-size:12px;font-weight:800;color:#0F172A;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0284C7" stroke-width="2.4"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <span>Add Item (Type to Search)</span>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start;">
                    <div style="flex:1;min-width:250px;position:relative;">
                        <input type="hidden" name="new_item_id" id="newItemIdInput" value="">
                        <div style="position:relative;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2.2" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);pointer-events:none;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="text"
                                   id="productSearchInput"
                                   class="form-control"
                                   autocomplete="off"
                                   placeholder="Search product name, SKU, size..."
                                   style="width:100%;padding-left:34px;padding-right:34px;background:#fff;"
                                   onfocus="onCatalogInputFocus()"
                                   oninput="onCatalogSearchInput()">
                            <button type="button" id="clearSelectedProductBtn" onclick="clearSelectedProduct()" title="Clear selection"
                                    style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:22px;height:22px;border-radius:50%;cursor:pointer;font-size:13px;line-height:1;">&times;</button>
                        </div>
                        <div id="productSearchDropdown"
                             style="display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:50;background:#fff;border:1px solid #CBD5E1;border-radius:12px;box-shadow:0 16px 36px -8px rgba(15,23,42,0.18);max-height:220px;overflow-y:auto;"></div>
                        <div id="selectedProductHint" style="display:none;margin-top:6px;font-size:11.5px;font-weight:700;color:#0284C7;"></div>
                    </div>
                    <div style="width:110px;">
                        <input type="number"
                               min="1"
                               name="new_item_qty"
                               id="newItemQtyInput"
                               placeholder="Qty"
                               class="form-control"
                               style="width:100%;background:#fff;"
                               onkeydown="if(event.key==='Enter'){event.preventDefault();addCatalogItemRealtime();}"
                               oninput="validateAllStock()">
                        <div id="newItemStockHint" style="font-size:10.5px;color:#64748B;margin-top:4px;font-weight:600;"></div>
                    </div>
                    <button type="button"
                            id="addItemRealtimeBtn"
                            onclick="addCatalogItemRealtime()"
                            class="btn btn-primary"
                            style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#0284C7;border-color:#0284C7;font-weight:700;white-space:nowrap;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Add</span>
                    </button>
                </div>
                <div id="addItemStockWarning"
                     style="display:none;margin-top:10px;padding:9px 12px;border-radius:9px;background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;font-size:12px;font-weight:700;"></div>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#F8FAFC;border-bottom:1px solid #E2E8F0;text-align:left;">
                            <th style="padding:10px;">Product</th>
                            <th style="padding:10px;">Unit Price</th>
                            <th style="padding:10px;">Quantity (0 to remove)</th>
                            <th style="padding:10px;text-align:right;">Line Total</th>
                        </tr>
                    </thead>
                    <tbody id="purchaseItemsTbody">
                        @php
                            $comboBreakdownLines = [];
                            if (! empty($purchase->notes) && str_contains($purchase->notes, '[Combo & Size Breakdown]')) {
                                $parts = explode('[Combo & Size Breakdown]', $purchase->notes, 2);
                                $rawLines = preg_split('/\r\n|\r|\n/', trim($parts[1] ?? ''));
                                foreach ($rawLines as $rl) {
                                    $rl = trim($rl);
                                    if ($rl !== '' && str_starts_with($rl, '•')) {
                                        $comboBreakdownLines[] = ltrim(substr($rl, strlen('•')));
                                    }
                                }
                            }
                        @endphp
                        @foreach ($purchase->items as $li)
                            @php
                                $imgUrl = $li->clothingItem?->image_url;
                                $itemStock = (int) ($li->clothingItem?->factory_stock ?? 0);
                                $itemName = trim((string) ($li->clothingItem?->name ?? 'Item'));
                                $matchedBreakdowns = array_values(array_filter($comboBreakdownLines, function ($line) use ($itemName) {
                                    return $itemName !== '' && str_starts_with(strtolower($line), strtolower($itemName . ' |'));
                                }));
                            @endphp
                            <tr data-item-row-id="{{ $li->id }}" style="border-bottom:1px solid #F1F5F9;">
                                <td style="padding:10px;">
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div style="width:48px;height:48px;border-radius:10px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;">
                                            @if ($imgUrl)
                                                <img src="{{ $imgUrl }}" alt="{{ $li->clothingItem?->name ?? 'Product' }}" style="width:48px;height:48px;object-fit:cover;display:block;">
                                            @else
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                            @endif
                                        </div>
                                        <div style="min-width:0;">
                                            <strong style="color:#0F172A;">{{ $li->clothingItem?->name ?? 'Item' }}</strong>
                                            <div style="font-size:11px;color:#64748B;">
                                                {{ $li->clothingItem?->sku ?? '' }}
                                                @if ($li->clothingItem?->size)
                                                    &bull; Size: {{ $li->clothingItem->size }}
                                                @endif
                                            </div>
                                            <span style="display:inline-block;margin-top:3px;font-size:10.5px;font-weight:700;padding:1px 7px;border-radius:999px;background:{{ $itemStock > 0 ? '#ECFDF5' : '#FEF2F2' }};color:{{ $itemStock > 0 ? '#16A34A' : '#DC2626' }};">
                                                Stock: {{ $itemStock }} pcs
                                            </span>
                                            @if (! empty($matchedBreakdowns))
                                                <div style="margin-top:6px;display:flex;flex-direction:column;gap:5px;">
                                                    @foreach ($matchedBreakdowns as $bd)
                                                        @php
                                                            $bdText = trim((string) preg_replace('/^' . preg_quote($itemName, '/') . '\s*\|\s*/i', '', $bd));
                                                            $segs = array_values(array_filter(array_map('trim', explode('|', $bdText)), fn ($s) => $s !== ''));
                                                            $comboSeg = $segs[0] ?? '';
                                                            $totalSeg = count($segs) > 1 ? $segs[count($segs) - 1] : '';
                                                            $sizeSeg = count($segs) > 2 ? implode(' • ', array_slice($segs, 1, count($segs) - 2)) : '';
                                                        @endphp
                                                        <div style="font-size:11px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:8px;padding:6px 9px;">
                                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                                                <span style="font-weight:700;color:#059669;background:#ECFDF5;padding:1px 7px;border-radius:999px;">{{ $comboSeg }}</span>
                                                                @if ($totalSeg !== '')
                                                                    <span style="font-weight:800;color:#1D4ED8;">{{ $totalSeg }}</span>
                                                                @endif
                                                            </div>
                                                            @if ($sizeSeg !== '')
                                                                <div style="margin-top:4px;font-weight:600;color:#334155;">{{ $sizeSeg }}</div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:10px;">
                                    <div style="display:inline-flex;align-items:center;gap:4px;">
                                        <span style="color:#64748B;font-weight:700;">₹</span>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="item_prices[{{ $li->id }}]"
                                               value="{{ number_format((float) $li->unit_price, 2, '.', '') }}"
                                               data-row-id="{{ $li->id }}"
                                               class="form-control existing-item-price"
                                               style="width:110px;"
                                               oninput="recalcRowTotal({{ $li->id }})">
                                    </div>
                                </td>
                                <td style="padding:10px;">
                                    <input type="number"
                                           min="0"
                                           max="{{ $purchase->stock_credited ? '' : $itemStock }}"
                                           name="items[{{ $li->id }}]"
                                           value="{{ $li->quantity }}"
                                           data-row-id="{{ $li->id }}"
                                           data-stock="{{ $itemStock }}"
                                           data-item-name="{{ $li->clothingItem?->name ?? 'Item' }}"
                                           data-clothing-id="{{ $li->clothing_item_id }}"
                                           data-credited="{{ $purchase->stock_credited ? '1' : '0' }}"
                                           class="form-control existing-item-qty"
                                           style="width:96px;"
                                           oninput="recalcRowTotal({{ $li->id }}); validateAllStock()">
                                    <div class="row-stock-warning" style="display:none;font-size:11px;font-weight:700;color:#DC2626;margin-top:4px;max-width:200px;"></div>
                                </td>
                                <td style="padding:10px;text-align:right;font-weight:700;" id="rowLineTotal-{{ $li->id }}">₹{{ number_format($li->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <a href="{{ route('purchases.index') }}" class="btn btn-outline">Cancel</a>
            <button type="submit" id="savePurchaseBtn" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function togglePurchaseRemark() {
    const sel = document.getElementById('purchaseStatusSelect');
    const wrap = document.getElementById('purchaseRemarkWrap');
    const input = document.getElementById('purchaseRemarkInput');
    if (!sel || !wrap || !input) return;
    const needs = ['cancelled', 'delayed', 'hold'].includes(sel.value);
    wrap.style.display = needs ? 'block' : 'none';
    if (needs) input.setAttribute('required', 'required');
    else input.removeAttribute('required');
}

const CATALOG_SEARCH_URL = @json(route('purchases.catalog-search'));
const ADD_ITEM_URL = @json(route('purchases.items.add', $purchase));
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
const PURCHASE_STOCK_CREDITED = {{ $purchase->stock_credited ? 'true' : 'false' }};
let selectedCatalogProduct = null;
let catalogPage = 1;
let catalogHasMore = true;
let catalogLoading = false;
let catalogInitialized = false;
let catalogCurrentQuery = '';
let catalogSearchTimer = null;
let catalogFetchController = null;

function currentQtyInPoFor(clothingId) {
    let total = 0;
    document.querySelectorAll('.existing-item-qty').forEach((inp) => {
        if (String(inp.dataset.clothingId) === String(clothingId)) {
            total += Math.max(0, parseInt(inp.value || '0', 10) || 0);
        }
    });
    return total;
}

function onCatalogInputFocus() {
    const dropdown = document.getElementById('productSearchDropdown');
    if (!dropdown) return;
    if (!catalogInitialized) {
        fetchCatalogPage({ reset: true, query: (document.getElementById('productSearchInput').value || '').trim() });
    } else {
        dropdown.style.display = 'block';
    }
}

function onCatalogSearchInput() {
    const q = (document.getElementById('productSearchInput').value || '').trim();
    clearTimeout(catalogSearchTimer);
    catalogSearchTimer = setTimeout(() => {
        fetchCatalogPage({ reset: true, query: q });
    }, 250);
}

function appendCatalogStatusRow(dropdown, text, id) {
    const existing = id ? dropdown.querySelector('#' + id) : null;
    if (existing) existing.remove();
    const row = document.createElement('div');
    if (id) row.id = id;
    row.style.cssText = 'padding:11px 12px;text-align:center;font-size:12px;color:#64748B;font-weight:600;';
    row.textContent = text;
    dropdown.appendChild(row);
}

function renderCatalogItemRow(p) {
    const inPo = currentQtyInPoFor(p.id);
    const remaining = PURCHASE_STOCK_CREDITED ? p.stock : Math.max(0, p.stock - inPo);
    const outOfStock = !PURCHASE_STOCK_CREDITED && remaining <= 0;

    const item = document.createElement('button');
    item.type = 'button';
    item.style.cssText = 'width:100%;border:0;border-bottom:1px solid #F1F5F9;background:' + (outOfStock ? '#FEF2F2' : '#fff') + ';padding:9px 12px;display:flex;align-items:center;gap:10px;text-align:left;cursor:' + (outOfStock ? 'not-allowed' : 'pointer') + ';transition:background 0.12s;';
    if (!outOfStock) {
        item.onmouseenter = () => { item.style.background = '#F0F9FF'; };
        item.onmouseleave = () => { item.style.background = '#fff'; };
        item.onclick = () => selectCatalogProduct(p);
    } else {
        item.onclick = () => showAddStockWarning('Out of stock for ' + p.name + ' (' + p.sku + '). Available: ' + p.stock + ' pcs' + (inPo > 0 ? ', already in PO: ' + inPo + ' pcs.' : '.'));
    }

    const thumb = document.createElement('div');
    thumb.style.cssText = 'width:40px;height:40px;border-radius:8px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;';
    if (p.image_url) {
        const img = document.createElement('img');
        img.src = p.image_url;
        img.alt = p.name;
        img.style.cssText = 'width:40px;height:40px;object-fit:cover;display:block;';
        thumb.appendChild(img);
    } else {
        thumb.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
    }

    const info = document.createElement('div');
    info.style.cssText = 'flex:1;min-width:0;';
    const title = document.createElement('div');
    title.style.cssText = 'font-size:13px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
    title.textContent = p.name;
    const meta = document.createElement('div');
    meta.style.cssText = 'font-size:11px;color:#64748B;margin-top:1px;';
    meta.textContent = [p.sku, p.size ? ('Size: ' + p.size) : '', '₹' + Math.round(p.price)].filter(Boolean).join(' • ');
    info.appendChild(title);
    info.appendChild(meta);

    const badge = document.createElement('span');
    badge.style.cssText = 'font-size:10.5px;font-weight:700;padding:3px 8px;border-radius:999px;white-space:nowrap;' + (outOfStock
        ? 'background:#FEE2E2;color:#B91C1C;'
        : (remaining <= 10 ? 'background:#FEF3C7;color:#B45309;' : 'background:#ECFDF5;color:#16A34A;'));
    badge.textContent = outOfStock ? 'Out of Stock' : ('Stock: ' + remaining);

    item.appendChild(thumb);
    item.appendChild(info);
    item.appendChild(badge);
    return item;
}

async function fetchCatalogPage({ reset = false, query = '' } = {}) {
    const dropdown = document.getElementById('productSearchDropdown');
    if (!dropdown) return;

    if (reset) {
        if (catalogFetchController) catalogFetchController.abort();
        catalogPage = 1;
        catalogHasMore = true;
        catalogCurrentQuery = query;
        dropdown.innerHTML = '';
        appendCatalogStatusRow(dropdown, 'Loading products...', 'catalogLoadingRow');
        dropdown.style.display = 'block';
    } else {
        if (catalogLoading || !catalogHasMore) return;
        appendCatalogStatusRow(dropdown, 'Loading more...', 'catalogLoadingRow');
    }

    catalogLoading = true;
    catalogInitialized = true;
    catalogFetchController = new AbortController();

    try {
        const url = new URL(CATALOG_SEARCH_URL, window.location.origin);
        url.searchParams.set('q', catalogCurrentQuery);
        url.searchParams.set('page', String(catalogPage));
        url.searchParams.set('per_page', '10');

        const res = await fetch(url.toString(), {
            headers: { 'Accept': 'application/json' },
            signal: catalogFetchController.signal,
        });
        if (!res.ok) throw new Error('Request failed');
        const data = await res.json();

        const loader = dropdown.querySelector('#catalogLoadingRow');
        if (loader) loader.remove();
        if (reset) dropdown.innerHTML = '';

        const items = Array.isArray(data.items) ? data.items : [];
        if (reset && !items.length) {
            appendCatalogStatusRow(dropdown, 'No matching products found.', 'catalogEmptyRow');
        } else {
            items.forEach((p) => dropdown.appendChild(renderCatalogItemRow(p)));
        }

        catalogHasMore = !!data.has_more;
        catalogPage = (data.current_page || catalogPage) + 1;
        if (!catalogHasMore && (items.length || !reset)) {
            appendCatalogStatusRow(dropdown, 'All matching products loaded.', 'catalogEndRow');
        }
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        const loader = dropdown.querySelector('#catalogLoadingRow');
        if (loader) loader.remove();
        appendCatalogStatusRow(dropdown, 'Failed to load products. Try again.', 'catalogErrorRow');
    } finally {
        catalogLoading = false;
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const dropdown = document.getElementById('productSearchDropdown');
    if (dropdown) {
        dropdown.addEventListener('scroll', function () {
            if (!catalogLoading && catalogHasMore && dropdown.scrollTop + dropdown.clientHeight >= dropdown.scrollHeight - 36) {
                fetchCatalogPage({ reset: false, query: catalogCurrentQuery });
            }
        });
    }
});

function showPurchaseToast(type, title, message) {
    if (typeof window.showToast === 'function') {
        window.showToast({ type, title, message });
    }
}

function escapeTextHtml(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
}

function upsertPurchaseItemRow(item) {
    const tbody = document.getElementById('purchaseItemsTbody');
    if (!tbody || !item) return;

    const existingTr = tbody.querySelector('tr[data-item-row-id="' + item.id + '"]');
    if (existingTr) {
        const qtyInp = existingTr.querySelector('.existing-item-qty');
        const priceInp = existingTr.querySelector('.existing-item-price');
        if (qtyInp) qtyInp.value = item.quantity;
        if (priceInp) priceInp.value = Number(item.unit_price || 0).toFixed(2);
        recalcRowTotal(item.id);
        existingTr.style.transition = 'background 0.4s ease';
        existingTr.style.background = '#ECFDF5';
        setTimeout(() => { existingTr.style.background = ''; }, 900);
        return;
    }

    const stockBg = item.stock > 0 ? '#ECFDF5' : '#FEF2F2';
    const stockColor = item.stock > 0 ? '#16A34A' : '#DC2626';
    const thumbHtml = item.image_url
        ? `<img src="${escapeTextHtml(item.image_url)}" alt="${escapeTextHtml(item.name)}" style="width:48px;height:48px;object-fit:cover;display:block;">`
        : `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`;
    const sizeText = item.size ? ` &bull; Size: ${escapeTextHtml(item.size)}` : '';
    const maxAttr = PURCHASE_STOCK_CREDITED ? '' : `max="${item.stock}"`;

    const tr = document.createElement('tr');
    tr.setAttribute('data-item-row-id', String(item.id));
    tr.style.borderBottom = '1px solid #F1F5F9';
    tr.style.background = '#ECFDF5';
    tr.style.transition = 'background 0.5s ease';
    tr.innerHTML = `
        <td style="padding:10px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:48px;height:48px;border-radius:10px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;">
                    ${thumbHtml}
                </div>
                <div style="min-width:0;">
                    <strong style="color:#0F172A;">${escapeTextHtml(item.name)}</strong>
                    <div style="font-size:11px;color:#64748B;">${escapeTextHtml(item.sku)}${sizeText}</div>
                    <span style="display:inline-block;margin-top:3px;font-size:10.5px;font-weight:700;padding:1px 7px;border-radius:999px;background:${stockBg};color:${stockColor};">
                        Stock: ${item.stock} pcs
                    </span>
                </div>
            </div>
        </td>
        <td style="padding:10px;">
            <div style="display:inline-flex;align-items:center;gap:4px;">
                <span style="color:#64748B;font-weight:700;">₹</span>
                <input type="number" step="0.01" min="0" name="item_prices[${item.id}]"
                       value="${Number(item.unit_price || 0).toFixed(2)}"
                       data-row-id="${item.id}" class="form-control existing-item-price"
                       style="width:110px;" oninput="recalcRowTotal(${item.id})">
            </div>
        </td>
        <td style="padding:10px;">
            <input type="number" min="0" ${maxAttr} name="items[${item.id}]"
                   value="${item.quantity}" data-row-id="${item.id}" data-stock="${item.stock}"
                   data-item-name="${escapeTextHtml(item.name)}" data-clothing-id="${item.clothing_item_id}"
                   data-credited="${PURCHASE_STOCK_CREDITED ? '1' : '0'}"
                   class="form-control existing-item-qty" style="width:96px;"
                   oninput="recalcRowTotal(${item.id}); validateAllStock()">
            <div class="row-stock-warning" style="display:none;font-size:11px;font-weight:700;color:#DC2626;margin-top:4px;max-width:200px;"></div>
        </td>
        <td style="padding:10px;text-align:right;font-weight:700;" id="rowLineTotal-${item.id}">
            ₹${Number(item.line_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
        </td>
    `;
    tbody.appendChild(tr);
    setTimeout(() => { tr.style.background = ''; }, 900);
}

async function addCatalogItemRealtime() {
    if (!selectedCatalogProduct) {
        showPurchaseToast('warning', 'Select Product', 'Please search and select a product first.');
        document.getElementById('productSearchInput')?.focus();
        return;
    }

    const qtyInput = document.getElementById('newItemQtyInput');
    const qty = parseInt(qtyInput.value || '0', 10) || 0;
    if (qty < 1) {
        showPurchaseToast('warning', 'Invalid Quantity', 'Please enter a quantity of at least 1.');
        qtyInput.focus();
        return;
    }

    const inPo = currentQtyInPoFor(selectedCatalogProduct.id);
    const remaining = PURCHASE_STOCK_CREDITED
        ? selectedCatalogProduct.stock
        : Math.max(0, selectedCatalogProduct.stock - inPo);
    if (!PURCHASE_STOCK_CREDITED && qty > remaining) {
        const msg = 'Only ' + remaining + ' more pcs available in stock for ' + selectedCatalogProduct.name + '.';
        showAddStockWarning(msg);
        showPurchaseToast('warning', 'Stock Limit Reached', msg);
        return;
    }

    const btn = document.getElementById('addItemRealtimeBtn');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span>Adding...</span>';

    try {
        const res = await fetch(ADD_ITEM_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({
                clothing_item_id: selectedCatalogProduct.id,
                quantity: qty,
            }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            const msg = data.message || 'Could not add item.';
            showAddStockWarning(msg);
            showPurchaseToast('error', 'Stock / Add Error', msg);
            return;
        }

        upsertPurchaseItemRow(data.item);
        if (data.totals) {
            const badge = document.getElementById('purchaseItemsCountBadge');
            if (badge) {
                badge.textContent = data.totals.sku_count + ' SKUs • ' + data.totals.total_items + ' pcs';
            }
        }
        clearSelectedProduct();
        catalogInitialized = false;
        showPurchaseToast('success', 'Item Added', data.message || 'Product added successfully.');
    } catch (_) {
        showPurchaseToast('error', 'Network Error', 'Failed to add item. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function selectCatalogProduct(p) {
    selectedCatalogProduct = p;
    document.getElementById('newItemIdInput').value = p.id;
    document.getElementById('productSearchInput').value = p.name + (p.sku ? ' (' + p.sku + ')' : '');
    document.getElementById('clearSelectedProductBtn').style.display = 'block';
    document.getElementById('productSearchDropdown').style.display = 'none';

    const qtyInput = document.getElementById('newItemQtyInput');
    if (!qtyInput.value) qtyInput.value = 1;
    qtyInput.focus();
    validateAllStock();
}

function clearSelectedProduct() {
    selectedCatalogProduct = null;
    document.getElementById('newItemIdInput').value = '';
    document.getElementById('productSearchInput').value = '';
    document.getElementById('newItemQtyInput').value = '';
    document.getElementById('clearSelectedProductBtn').style.display = 'none';
    document.getElementById('selectedProductHint').style.display = 'none';
    document.getElementById('newItemStockHint').textContent = '';
    hideAddStockWarning();
    validateAllStock();
}

function showAddStockWarning(msg) {
    const warn = document.getElementById('addItemStockWarning');
    warn.textContent = '⚠ ' + msg;
    warn.style.display = 'block';
}

function hideAddStockWarning() {
    const warn = document.getElementById('addItemStockWarning');
    warn.style.display = 'none';
    warn.textContent = '';
}

function validateAllStock() {
    let hasError = false;

    // 1. Validate existing rows
    document.querySelectorAll('.existing-item-qty').forEach((inp) => {
        const credited = inp.dataset.credited === '1';
        const stock = parseInt(inp.dataset.stock || '0', 10) || 0;
        const qty = Math.max(0, parseInt(inp.value || '0', 10) || 0);
        const warnEl = inp.parentElement.querySelector('.row-stock-warning');

        if (!credited && qty > stock) {
            hasError = true;
            inp.style.borderColor = '#DC2626';
            if (warnEl) {
                warnEl.textContent = '⚠ Only ' + stock + ' pcs in stock!';
                warnEl.style.display = 'block';
            }
        } else {
            inp.style.borderColor = '';
            if (warnEl) warnEl.style.display = 'none';
        }
    });

    // 2. Validate Add Item row
    const qtyInput = document.getElementById('newItemQtyInput');
    const hint = document.getElementById('selectedProductHint');
    const stockHint = document.getElementById('newItemStockHint');
    if (selectedCatalogProduct) {
        const inPo = currentQtyInPoFor(selectedCatalogProduct.id);
        const remaining = PURCHASE_STOCK_CREDITED
            ? selectedCatalogProduct.stock
            : Math.max(0, selectedCatalogProduct.stock - inPo);
        const addQty = Math.max(0, parseInt(qtyInput.value || '0', 10) || 0);

        hint.textContent = 'Selected: ' + selectedCatalogProduct.name + ' • ₹' + Math.round(selectedCatalogProduct.price) + '/pc' + (inPo > 0 ? (' • Already in PO: ' + inPo + ' pcs') : '');
        hint.style.display = 'block';
        stockHint.textContent = 'Max add: ' + remaining + ' pcs';
        qtyInput.max = PURCHASE_STOCK_CREDITED ? '' : String(remaining);

        if (!PURCHASE_STOCK_CREDITED && addQty > remaining) {
            hasError = true;
            qtyInput.style.borderColor = '#DC2626';
            showAddStockWarning('Cannot add ' + addQty + ' pcs! Only ' + remaining + ' more pcs available in stock for ' + selectedCatalogProduct.name + ' (Total stock: ' + selectedCatalogProduct.stock + ', already in PO: ' + inPo + ').');
        } else {
            qtyInput.style.borderColor = '';
            hideAddStockWarning();
        }
    }

    const saveBtn = document.getElementById('savePurchaseBtn');
    if (saveBtn) {
        saveBtn.disabled = hasError;
        saveBtn.style.opacity = hasError ? '0.55' : '1';
        saveBtn.style.cursor = hasError ? 'not-allowed' : 'pointer';
    }
}

document.addEventListener('click', function (e) {
    const searchWrap = document.getElementById('productSearchInput')?.closest('div')?.parentElement;
    const dropdown = document.getElementById('productSearchDropdown');
    if (dropdown && searchWrap && !searchWrap.contains(e.target)) {
        dropdown.style.display = 'none';
    }
});

function recalcRowTotal(rowId) {
    const priceInp = document.querySelector('.existing-item-price[data-row-id="' + rowId + '"]');
    const qtyInp = document.querySelector('.existing-item-qty[data-row-id="' + rowId + '"]');
    const cell = document.getElementById('rowLineTotal-' + rowId);
    if (!priceInp || !qtyInp || !cell) return;
    const price = Math.max(0, parseFloat(priceInp.value || '0') || 0);
    const qty = Math.max(0, parseInt(qtyInp.value || '0', 10) || 0);
    cell.textContent = '₹' + (price * qty).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function previewBillPhoto(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    document.getElementById('billPhotoFileName').textContent = file.name;
    const reader = new FileReader();
    reader.onload = function (e) {
        const wrap = document.getElementById('billPhotoPreviewWrap');
        const img = document.getElementById('billPhotoPreviewImg');
        const link = document.getElementById('billPhotoPreviewLink');
        img.src = e.target.result;
        link.href = e.target.result;
        wrap.style.display = 'flex';
    };
    reader.readAsDataURL(file);
}
</script>
@endpush
