@extends('layouts.app')

@section('title', 'Edit Order ' . $order->order_number)
@section('breadcrumb', 'Management / Orders / Edit')
@section('page_title', 'Edit Order ' . $order->order_number)

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Order Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $order->order_number }} &bull; {{ $order->agent?->shop_name ?? 'Partner' }}</h1>
            </div>
            <div class="profile-toolbar-right">
                <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">&larr; Back to Orders</a>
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

    <!-- Edit Requests History for This Order -->
    @if ($order->editRequests->isNotEmpty())
        <div class="card" style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:14px;padding:16px;">
            <h2 style="font-size:15px;font-weight:700;color:#92400E;margin:0 0 10px 0;">Distributor Edit Requests</h2>
            <div style="display:flex;flex-direction:column;gap:8px;">
                @foreach ($order->editRequests as $req)
                    <div style="background:#fff;border:1px solid #FDE68A;border-radius:10px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:13px;font-weight:700;color:#0F172A;">
                                {{ $req->distributor?->name ?? 'Distributor' }}
                                <span style="font-size:11px;font-weight:600;color:#64748B;">({{ $req->created_at?->format('d M Y, h:i A') }})</span>
                            </div>
                            <div style="font-size:13px;color:#334155;margin-top:3px;">Reason: {{ $req->reason }}</div>
                            @if ($req->admin_notes)
                                <div style="font-size:12px;color:#64748B;margin-top:2px;">Admin Note: {{ $req->admin_notes }}</div>
                            @endif
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#F1F5F9;color:#0F172A;">
                                {{ strtoupper($req->status) }}
                            </span>
                            @if ($req->status === 'pending')
                                <form method="POST" action="{{ route('orders.edit-requests.review', $req) }}">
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

    <!-- Order Edit Form -->
    <form method="POST" action="{{ route('orders.update', $order) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:18px;">
        @csrf
        @method('PUT')

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(300px, 1fr));gap:18px;">
            <!-- Order Details & Pricing -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Order Status &amp; Pricing</h2>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Status</label>
                        @php
                            $currentSt = strtolower($order->status);
                            if ($currentSt === 'confirmed') $currentSt = 'approved';
                            if ($currentSt === 'dispatch') $currentSt = 'dispatched';
                            $needsRemark = in_array($currentSt, ['cancelled', 'delayed', 'hold'], true);
                        @endphp
                        <select name="status" id="orderStatusSelect" class="form-control" style="width:100%;margin-top:4px;" onchange="toggleStatusRemarkField()">
                            @foreach ([
                                'pending' => 'Pending',
                                'approved' => 'Approved',
                                'dispatched' => 'Dispatched',
                                'delivered' => 'Delivered',
                                'cancelled' => 'Cancelled',
                                'delayed' => 'Delayed',
                                'hold' => 'Hold',
                            ] as $val => $label)
                                <option value="{{ $val }}" {{ $currentSt === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Shipping Charge (₹)</label>
                        <input type="number" step="0.01" min="0" name="shipping_charge" value="{{ $order->shipping_charge }}" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div id="statusRemarkWrap" style="grid-column:1 / -1;display:{{ $needsRemark ? 'block' : 'none' }};">
                        <label style="font-size:12px;font-weight:700;color:#DC2626;">Status Remark (Required for Cancel / Delayed / Hold) *</label>
                        <textarea name="status_remark" id="statusRemarkInput" rows="2" placeholder="Enter reason for Cancel / Delayed / Hold..." class="form-control" style="width:100%;margin-top:4px;border-color:#FCA5A5;" {{ $needsRemark ? 'required' : '' }}>{{ old('status_remark', $order->status_remark) }}</textarea>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Discount Type</label>
                        <select name="discount_type" class="form-control" style="width:100%;margin-top:4px;">
                            <option value="none" {{ $order->discount_type === 'none' ? 'selected' : '' }}>None</option>
                            <option value="percent" {{ $order->discount_type === 'percent' ? 'selected' : '' }}>Percent (%)</option>
                            <option value="amount" {{ $order->discount_type === 'amount' ? 'selected' : '' }}>Flat Amount (₹)</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;color:#475569;">Discount Value</label>
                        <input type="number" step="0.01" min="0" name="discount_value" value="{{ $order->discount_value }}" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="font-size:12px;font-weight:600;color:#475569;">Order Notes</label>
                        <textarea name="notes" rows="2" class="form-control" style="width:100%;margin-top:4px;">{{ $order->notes }}</textarea>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label style="font-size:12px;font-weight:600;color:#475569;">Admin Review Note (for Edit Request)</label>
                        <input type="text" name="admin_notes" placeholder="e.g. Updated quantity & shipping as requested" class="form-control" style="width:100%;margin-top:4px;">
                    </div>
                </div>
            </div>

            <!-- Partner & Summary Info -->
            <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Partner &amp; Summary</h2>
                <div style="font-size:13px;color:#334155;display:flex;flex-direction:column;gap:6px;">
                    <div><strong>Shop:</strong> {{ $order->agent?->shop_name ?? '—' }} ({{ $order->agent?->partner_code ?? $order->agent?->agent_code ?? '' }})</div>
                    <div><strong>City / Phone:</strong> {{ $order->agent?->city ?? '—' }} &bull; {{ $order->agent?->phone ?? '—' }}</div>
                    <div><strong>Distributor:</strong> {{ $order->distributor?->name ?? '—' }} ({{ $order->distributor?->distributor_code ?? '' }})</div>
                    <hr style="border:none;border-top:1px solid #E2E8F0;margin:6px 0;">
                    <div><strong>Total Pieces:</strong> {{ $order->total_items }} pcs</div>
                    <div><strong>Subtotal:</strong> ₹{{ number_format($order->subtotal_amount, 2) }}</div>
                    <div><strong>Discount:</strong> - ₹{{ number_format($order->discount_amount, 2) }}</div>
                    <div><strong>Shipping:</strong> + ₹{{ number_format($order->shipping_charge, 2) }}</div>
                    <div style="font-size:16px;font-weight:800;color:#1D4ED8;margin-top:4px;">Grand Total: ₹{{ number_format($order->total_amount, 2) }}</div>
                </div>
            </div>
        </div>

        <!-- Order Items Table -->
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;overflow:visible !important;position:relative;z-index:25;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0;display:flex;align-items:center;gap:8px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="2.2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <span>Order Items (Set 0 to remove item)</span>
                </h2>
                <span id="orderItemsCountBadge" style="font-size:11.5px;font-weight:700;color:#64748B;background:#F1F5F9;padding:4px 10px;border-radius:999px;">
                    {{ $order->items->count() }} SKUs &bull; {{ $order->total_items }} pcs
                </span>
            </div>

            <!-- Add Item (TOP, Live DB Search — Real-Time Add) -->
            <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px;margin-bottom:16px;">
                <div style="font-size:12px;font-weight:800;color:#0F172A;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0284C7" stroke-width="2.4"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <span>Add Item (Type to Search)</span>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start;">
                    <div style="flex:1;min-width:250px;position:relative;">
                        <input type="hidden" name="new_item_id" id="orderNewItemId" value="">
                        <div style="position:relative;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2.2" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);pointer-events:none;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="text"
                                   id="orderProductSearch"
                                   class="form-control"
                                   autocomplete="off"
                                   placeholder="Search product name, SKU, size..."
                                   style="width:100%;padding-left:34px;padding-right:34px;background:#fff;"
                                   onfocus="onOrderCatFocus()"
                                   oninput="onOrderCatInput()">
                            <button type="button" id="orderClearProdBtn" onclick="clearOrderSelectedProd()" title="Clear selection"
                                    style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:22px;height:22px;border-radius:50%;cursor:pointer;font-size:13px;line-height:1;">&times;</button>
                        </div>
                        <div id="orderProductDropdown"
                             style="display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:55;background:#fff;border:1px solid #CBD5E1;border-radius:12px;box-shadow:0 16px 36px -8px rgba(15,23,42,0.18);max-height:220px;overflow-y:auto;"></div>
                        <div id="orderSelectedHint" style="display:none;margin-top:6px;font-size:11.5px;font-weight:700;color:#0284C7;"></div>
                    </div>
                    <div style="width:110px;">
                        <input type="number"
                               min="1"
                               name="new_item_qty"
                               id="orderNewItemQty"
                               placeholder="Qty"
                               class="form-control"
                               style="width:100%;background:#fff;"
                               onkeydown="if(event.key==='Enter'){event.preventDefault();addOrderItemRealtime();}"
                               oninput="validateOrderStock()">
                        <div id="orderStockHint" style="font-size:10.5px;color:#64748B;margin-top:4px;font-weight:600;"></div>
                    </div>
                    <button type="button"
                            id="orderAddRealtimeBtn"
                            onclick="addOrderItemRealtime()"
                            class="btn btn-primary"
                            style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#0284C7;border-color:#0284C7;font-weight:700;white-space:nowrap;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Add</span>
                    </button>
                </div>
                <div id="orderAddStockWarn"
                     style="display:none;margin-top:10px;padding:9px 12px;border-radius:9px;background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;font-size:12px;font-weight:700;"></div>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#F8FAFC;border-bottom:1px solid #E2E8F0;text-align:left;color:#475569;">
                            <th style="padding:10px;">Product</th>
                            <th style="padding:10px;">Unit Price</th>
                            <th style="padding:10px;width:140px;">Quantity</th>
                            <th style="padding:10px;text-align:right;">Line Total</th>
                        </tr>
                    </thead>
                    <tbody id="orderItemsTbody">
                        @foreach ($order->items as $item)
                            @php
                                $imgUrl = $item->clothingItem?->image_url;
                                $itemStock = (int) ($item->clothingItem?->factory_stock ?? 0);
                            @endphp
                            <tr data-order-row-id="{{ $item->id }}" style="border-bottom:1px solid #F1F5F9;">
                                <td style="padding:10px;">
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div style="width:48px;height:48px;border-radius:10px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;">
                                            @if ($imgUrl)
                                                <img src="{{ $imgUrl }}" alt="{{ $item->clothingItem?->name ?? 'Product' }}" style="width:48px;height:48px;object-fit:cover;display:block;">
                                            @else
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                            @endif
                                        </div>
                                        <div style="min-width:0;">
                                            <strong style="color:#0F172A;">{{ $item->clothingItem?->name ?? 'Product' }}</strong>
                                            <div style="font-size:11px;color:#64748B;">
                                                {{ $item->clothingItem?->sku ?? '' }}
                                                @if ($item->clothingItem?->size)
                                                    &bull; Size: {{ $item->clothingItem->size }}
                                                @endif
                                            </div>
                                            <span style="display:inline-block;margin-top:3px;font-size:10.5px;font-weight:700;padding:1px 7px;border-radius:999px;background:{{ $itemStock > 0 ? '#ECFDF5' : '#FEF2F2' }};color:{{ $itemStock > 0 ? '#16A34A' : '#DC2626' }};">
                                                Stock: {{ $itemStock }} pcs
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:10px;">
                                    <div style="display:inline-flex;align-items:center;gap:4px;">
                                        <span style="color:#64748B;font-weight:700;">₹</span>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="item_prices[{{ $item->id }}]"
                                               value="{{ number_format((float) $item->unit_price, 2, '.', '') }}"
                                               data-row-id="{{ $item->id }}"
                                               class="form-control order-item-price"
                                               style="width:110px;"
                                               oninput="recalcOrderRowTotal({{ $item->id }})">
                                    </div>
                                </td>
                                <td style="padding:10px;">
                                    <input type="number"
                                           min="0"
                                           max="{{ $itemStock }}"
                                           name="items[{{ $item->id }}]"
                                           value="{{ $item->quantity }}"
                                           data-row-id="{{ $item->id }}"
                                           data-stock="{{ $itemStock }}"
                                           data-clothing-id="{{ $item->clothing_item_id }}"
                                           class="form-control order-item-qty"
                                           style="width:96px;"
                                           oninput="recalcOrderRowTotal({{ $item->id }}); validateOrderStock()">
                                    <div class="order-row-warn" style="display:none;font-size:11px;font-weight:700;color:#DC2626;margin-top:4px;max-width:190px;"></div>
                                </td>
                                <td style="padding:10px;text-align:right;font-weight:700;" id="orderLineTotal-{{ $item->id }}">₹{{ number_format($item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Order Thumbnail & Additional Photos -->
        <style>
            .sr-only-file { position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none; }
            .custom-upload-btn {
                display:flex;align-items:center;justify-content:center;gap:8px;width:100%;
                padding:10px 14px;border-radius:10px;border:1.5px dashed #93C5FD;
                background:#EFF6FF;color:#1D4ED8;font-size:13px;font-weight:700;cursor:pointer;transition:all 0.15s ease;
            }
            .custom-upload-btn:hover { background:#DBEAFE;border-color:#2563EB; }
            .file-status-text { font-size:11.5px;color:#64748B;margin-top:6px;text-align:center; }
        </style>
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Order Thumbnail &amp; Additional Photos</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:16px;">
                <div>
                    <label style="font-size:12px;font-weight:700;color:#475569;display:block;margin-bottom:6px;">Order Thumbnail</label>
                    <input type="file" name="thumbnail" id="orderThumbInput" accept="image/*" class="sr-only-file">
                    <label for="orderThumbInput" class="custom-upload-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        <span>Choose Order Thumbnail</span>
                    </label>
                    <div id="orderThumbName" class="file-status-text">PNG, JPG, WEBP up to 4MB</div>
                    @if ($order->thumbnail_url)
                        <div style="display:flex;align-items:center;gap:12px;margin-top:10px;">
                            <img src="{{ $order->thumbnail_url }}" alt="Order Thumbnail" style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #CBD5E1;">
                            <label style="font-size:12px;color:#DC2626;display:flex;align-items:center;gap:5px;cursor:pointer;">
                                <input type="checkbox" name="remove_thumbnail" value="1"> Remove thumbnail
                            </label>
                        </div>
                    @endif
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:#475569;display:block;margin-bottom:6px;">Additional Photos (Multiple - Dispatch / Proof / Invoice)</label>
                    <input type="file" name="gallery_images[]" id="orderGalleryInput" accept="image/*" multiple class="sr-only-file">
                    <label for="orderGalleryInput" class="custom-upload-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span>Upload Order Photos</span>
                    </label>
                    <div id="orderGalleryCount" class="file-status-text">Select one or more photos</div>
                    @if (! empty($order->gallery_images))
                        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
                            @foreach ($order->gallery_images as $idx => $path)
                                @php
                                    $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) ? $path : asset('storage/' . ltrim($path, '/'));
                                @endphp
                                <div style="border:1px solid #E2E8F0;border-radius:10px;padding:5px;background:#F8FAFC;text-align:center;">
                                    <img src="{{ $url }}" alt="Order Photo {{ $idx + 1 }}" style="width:68px;height:68px;object-fit:cover;border-radius:8px;display:block;">
                                    <label style="font-size:11px;color:#DC2626;display:inline-flex;align-items:center;gap:4px;margin-top:4px;cursor:pointer;">
                                        <input type="checkbox" name="remove_gallery[]" value="{{ $path }}"> Remove
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <script>
            document.getElementById('orderThumbInput')?.addEventListener('change', function () {
                const f = this.files && this.files[0];
                if (f) document.getElementById('orderThumbName').textContent = f.name;
            });
            document.getElementById('orderGalleryInput')?.addEventListener('change', function () {
                const count = this.files ? this.files.length : 0;
                document.getElementById('orderGalleryCount').textContent = count > 0
                    ? count + ' photo(s) selected'
                    : 'Select one or more photos';
            });
        </script>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <a href="{{ route('orders.index') }}" class="btn btn-outline">Cancel</a>
            <button type="submit" id="saveOrderBtn" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const ORDER_CAT_URL = @json(route('purchases.catalog-search'));
const ORDER_ADD_ITEM_URL = @json(route('orders.items.add', $order));
const ORDER_CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
let orderSelectedProd = null;
let orderCatPage = 1;
let orderCatHasMore = true;
let orderCatLoading = false;
let orderCatInit = false;
let orderCatQuery = '';
let orderCatTimer = null;
let orderCatAbort = null;

function orderToast(type, title, message) {
    if (typeof window.showToast === 'function') window.showToast({ type, title, message });
}
function orderEsc(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
}
function orderQtyInList(clothingId) {
    let total = 0;
    document.querySelectorAll('.order-item-qty').forEach((inp) => {
        if (String(inp.dataset.clothingId) === String(clothingId)) {
            total += Math.max(0, parseInt(inp.value || '0', 10) || 0);
        }
    });
    return total;
}
function recalcOrderRowTotal(rowId) {
    const pInp = document.querySelector('.order-item-price[data-row-id="' + rowId + '"]');
    const qInp = document.querySelector('.order-item-qty[data-row-id="' + rowId + '"]');
    const cell = document.getElementById('orderLineTotal-' + rowId);
    if (!pInp || !qInp || !cell) return;
    const p = Math.max(0, parseFloat(pInp.value || '0') || 0);
    const q = Math.max(0, parseInt(qInp.value || '0', 10) || 0);
    cell.textContent = '₹' + (p * q).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function onOrderCatFocus() {
    const dd = document.getElementById('orderProductDropdown');
    if (!dd) return;
    if (!orderCatInit) fetchOrderCatalog({ reset: true, query: (document.getElementById('orderProductSearch').value || '').trim() });
    else dd.style.display = 'block';
}
function onOrderCatInput() {
    const q = (document.getElementById('orderProductSearch').value || '').trim();
    clearTimeout(orderCatTimer);
    orderCatTimer = setTimeout(() => fetchOrderCatalog({ reset: true, query: q }), 250);
}
function clearOrderSelectedProd() {
    orderSelectedProd = null;
    document.getElementById('orderNewItemId').value = '';
    document.getElementById('orderProductSearch').value = '';
    document.getElementById('orderNewItemQty').value = '';
    document.getElementById('orderClearProdBtn').style.display = 'none';
    document.getElementById('orderSelectedHint').style.display = 'none';
    document.getElementById('orderStockHint').textContent = '';
    document.getElementById('orderAddStockWarn').style.display = 'none';
    validateOrderStock();
}
function showOrderAddWarn(msg) {
    const el = document.getElementById('orderAddStockWarn');
    el.textContent = '⚠ ' + msg;
    el.style.display = 'block';
}
function validateOrderStock() {
    let hasError = false;
    document.querySelectorAll('.order-item-qty').forEach((inp) => {
        const stock = parseInt(inp.dataset.stock || '0', 10) || 0;
        const qty = Math.max(0, parseInt(inp.value || '0', 10) || 0);
        const w = inp.parentElement.querySelector('.order-row-warn');
        if (qty > stock) {
            hasError = true;
            inp.style.borderColor = '#DC2626';
            if (w) { w.textContent = '⚠ Only ' + stock + ' pcs in stock!'; w.style.display = 'block'; }
        } else {
            inp.style.borderColor = '';
            if (w) w.style.display = 'none';
        }
    });
    if (orderSelectedProd) {
        const inOrder = orderQtyInList(orderSelectedProd.id);
        const rem = Math.max(0, orderSelectedProd.stock - inOrder);
        const qInp = document.getElementById('orderNewItemQty');
        const addQty = Math.max(0, parseInt(qInp.value || '0', 10) || 0);
        document.getElementById('orderSelectedHint').textContent = 'Selected: ' + orderSelectedProd.name + ' • ₹' + Math.round(orderSelectedProd.price) + '/pc' + (inOrder > 0 ? (' • In order: ' + inOrder + ' pcs') : '');
        document.getElementById('orderSelectedHint').style.display = 'block';
        document.getElementById('orderStockHint').textContent = 'Max add: ' + rem + ' pcs';
        qInp.max = String(rem);
        if (addQty > rem) {
            hasError = true;
            qInp.style.borderColor = '#DC2626';
            showOrderAddWarn('Only ' + rem + ' more pcs available in stock for ' + orderSelectedProd.name + '.');
        } else {
            qInp.style.borderColor = '';
            document.getElementById('orderAddStockWarn').style.display = 'none';
        }
    }
    const saveBtn = document.getElementById('saveOrderBtn');
    if (saveBtn) {
        saveBtn.disabled = hasError;
        saveBtn.style.opacity = hasError ? '0.55' : '1';
    }
}
async function fetchOrderCatalog({ reset = false, query = '' } = {}) {
    const dd = document.getElementById('orderProductDropdown');
    if (!dd) return;
    if (reset) {
        if (orderCatAbort) orderCatAbort.abort();
        orderCatPage = 1; orderCatHasMore = true; orderCatQuery = query;
        dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#64748B;font-weight:600;">Loading products...</div>';
        dd.style.display = 'block';
    } else {
        if (orderCatLoading || !orderCatHasMore) return;
        const m = document.createElement('div'); m.id = 'orderCatLoadRow';
        m.style.cssText = 'padding:10px;text-align:center;font-size:12px;color:#64748B;font-weight:600;';
        m.textContent = 'Loading more...'; dd.appendChild(m);
    }
    orderCatLoading = true; orderCatInit = true; orderCatAbort = new AbortController();
    try {
        const url = new URL(ORDER_CAT_URL, window.location.origin);
        url.searchParams.set('q', orderCatQuery);
        url.searchParams.set('page', String(orderCatPage));
        url.searchParams.set('per_page', '10');
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, signal: orderCatAbort.signal });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        const loader = dd.querySelector('#orderCatLoadRow'); if (loader) loader.remove();
        if (reset) dd.innerHTML = '';
        const items = Array.isArray(data.items) ? data.items : [];
        if (reset && !items.length) {
            dd.innerHTML = '<div style="padding:12px;text-align:center;font-size:12px;color:#64748B;">No matching products found.</div>';
        } else {
            items.forEach((p) => {
                const rem = Math.max(0, p.stock - orderQtyInList(p.id));
                const oos = rem <= 0;
                const row = document.createElement('button');
                row.type = 'button';
                row.style.cssText = 'width:100%;border:0;border-bottom:1px solid #F1F5F9;background:' + (oos ? '#FEF2F2' : '#fff') + ';padding:8px 12px;display:flex;align-items:center;gap:10px;text-align:left;cursor:' + (oos ? 'not-allowed' : 'pointer') + ';';
                row.onclick = () => {
                    if (oos) { showOrderAddWarn('Out of stock for ' + p.name + '.'); return; }
                    orderSelectedProd = p;
                    document.getElementById('orderNewItemId').value = p.id;
                    document.getElementById('orderProductSearch').value = p.name + (p.sku ? ' (' + p.sku + ')' : '');
                    document.getElementById('orderClearProdBtn').style.display = 'block';
                    dd.style.display = 'none';
                    const qInp = document.getElementById('orderNewItemQty');
                    if (!qInp.value) qInp.value = 1;
                    qInp.focus();
                    validateOrderStock();
                };
                const thumb = document.createElement('div');
                thumb.style.cssText = 'width:38px;height:38px;border-radius:8px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;';
                thumb.innerHTML = p.image_url ? '<img src="' + orderEsc(p.image_url) + '" style="width:38px;height:38px;object-fit:cover;display:block;">' : '<span style="font-size:9px;color:#94A3B8;font-weight:700;">SKU</span>';
                const info = document.createElement('div');
                info.style.cssText = 'flex:1;min-width:0;';
                info.innerHTML = '<div style="font-size:12.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + orderEsc(p.name) + '</div><div style="font-size:11px;color:#64748B;">' + orderEsc([p.sku, p.size ? 'Size: ' + p.size : '', '₹' + Math.round(p.price)].filter(Boolean).join(' • ')) + '</div>';
                const badge = document.createElement('span');
                badge.style.cssText = 'font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:999px;white-space:nowrap;' + (oos ? 'background:#FEE2E2;color:#B91C1C;' : 'background:#ECFDF5;color:#16A34A;');
                badge.textContent = oos ? 'Out' : ('Stock: ' + rem);
                row.appendChild(thumb); row.appendChild(info); row.appendChild(badge);
                dd.appendChild(row);
            });
        }
        orderCatHasMore = !!data.has_more;
        orderCatPage = (data.current_page || orderCatPage) + 1;
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        dd.innerHTML = '<div style="padding:10px;text-align:center;font-size:12px;color:#DC2626;">Failed to load products.</div>';
    } finally { orderCatLoading = false; }
}
async function addOrderItemRealtime() {
    if (!orderSelectedProd) {
        orderToast('warning', 'Select Product', 'Please search and select a product first.');
        document.getElementById('orderProductSearch')?.focus();
        return;
    }
    const qty = parseInt(document.getElementById('orderNewItemQty').value || '0', 10) || 0;
    if (qty < 1) {
        orderToast('warning', 'Invalid Quantity', 'Please enter a quantity of at least 1.');
        return;
    }
    const btn = document.getElementById('orderAddRealtimeBtn');
    const orig = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span>Adding...</span>';
    try {
        const res = await fetch(ORDER_ADD_ITEM_URL, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ORDER_CSRF },
            body: JSON.stringify({ clothing_item_id: orderSelectedProd.id, quantity: qty }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            const msg = data.message || 'Could not add item.';
            showOrderAddWarn(msg); orderToast('error', 'Stock / Add Error', msg); return;
        }
        const item = data.item;
        const tbody = document.getElementById('orderItemsTbody');
        const ex = tbody.querySelector('tr[data-order-row-id="' + item.id + '"]');
        if (ex) {
            ex.querySelector('.order-item-qty').value = item.quantity;
            ex.querySelector('.order-item-price').value = Number(item.unit_price || 0).toFixed(2);
            recalcOrderRowTotal(item.id);
        } else {
            const tr = document.createElement('tr');
            tr.setAttribute('data-order-row-id', String(item.id));
            tr.style.cssText = 'border-bottom:1px solid #F1F5F9;background:#ECFDF5;transition:background 0.5s;';
            const thumb = item.image_url ? '<img src="' + orderEsc(item.image_url) + '" style="width:48px;height:48px;object-fit:cover;display:block;">' : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
            tr.innerHTML = `<td style="padding:10px;"><div style="display:flex;align-items:center;gap:12px;"><div style="width:48px;height:48px;border-radius:10px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;">${thumb}</div><div><strong style="color:#0F172A;">${orderEsc(item.name)}</strong><div style="font-size:11px;color:#64748B;">${orderEsc(item.sku)}${item.size ? ' &bull; Size: ' + orderEsc(item.size) : ''}</div><span style="display:inline-block;margin-top:3px;font-size:10.5px;font-weight:700;padding:1px 7px;border-radius:999px;background:#ECFDF5;color:#16A34A;">Stock: ${item.stock} pcs</span></div></div></td><td style="padding:10px;"><div style="display:inline-flex;align-items:center;gap:4px;"><span style="color:#64748B;font-weight:700;">₹</span><input type="number" step="0.01" min="0" name="item_prices[${item.id}]" value="${Number(item.unit_price || 0).toFixed(2)}" data-row-id="${item.id}" class="form-control order-item-price" style="width:110px;" oninput="recalcOrderRowTotal(${item.id})"></div></td><td style="padding:10px;"><input type="number" min="0" max="${item.stock}" name="items[${item.id}]" value="${item.quantity}" data-row-id="${item.id}" data-stock="${item.stock}" data-clothing-id="${item.clothing_item_id}" class="form-control order-item-qty" style="width:96px;" oninput="recalcOrderRowTotal(${item.id}); validateOrderStock()"><div class="order-row-warn" style="display:none;font-size:11px;font-weight:700;color:#DC2626;margin-top:4px;"></div></td><td style="padding:10px;text-align:right;font-weight:700;" id="orderLineTotal-${item.id}">₹${Number(item.line_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>`;
            tbody.appendChild(tr);
            setTimeout(() => { tr.style.background = ''; }, 900);
        }
        if (data.totals) {
            const badge = document.getElementById('orderItemsCountBadge');
            if (badge) badge.textContent = data.totals.sku_count + ' SKUs • ' + data.totals.total_items + ' pcs';
        }
        clearOrderSelectedProd();
        orderCatInit = false;
        orderToast('success', 'Item Added', data.message || 'Product added to order.');
    } catch (_) {
        orderToast('error', 'Network Error', 'Failed to add item.');
    } finally {
        btn.disabled = false; btn.innerHTML = orig;
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const dd = document.getElementById('orderProductDropdown');
    if (dd) {
        dd.addEventListener('scroll', () => {
            if (!orderCatLoading && orderCatHasMore && dd.scrollTop + dd.clientHeight >= dd.scrollHeight - 36) {
                fetchOrderCatalog({ reset: false, query: orderCatQuery });
            }
        });
    }
    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('orderProductSearch')?.closest('div')?.parentElement;
        if (dd && wrap && !wrap.contains(e.target)) dd.style.display = 'none';
    });
});
function toggleStatusRemarkField() {
    const sel = document.getElementById('orderStatusSelect');
    const wrap = document.getElementById('statusRemarkWrap');
    const input = document.getElementById('statusRemarkInput');
    if (!sel || !wrap || !input) return;
    const needs = ['cancelled', 'delayed', 'hold'].includes(sel.value);
    wrap.style.display = needs ? 'block' : 'none';
    if (needs) {
        input.setAttribute('required', 'required');
    } else {
        input.removeAttribute('required');
    }
}
</script>
@endpush
