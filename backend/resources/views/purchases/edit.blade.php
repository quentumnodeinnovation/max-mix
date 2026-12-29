@extends('layouts.app')

@section('title', 'Edit Purchase ' . $purchase->purchase_number)
@section('breadcrumb', 'Management / Purchases / Edit')
@section('page_title', 'Edit Purchase ' . $purchase->purchase_number)

@push('styles')
<style>
.profile-sub-toolbar .btn,
.main-content .card,
.main-content .btn,
.main-content .form-control,
.main-content input,
.main-content select,
.main-content textarea,
.pur-edit-badge,
.pur-edit-thumb,
#productSearchDropdown,
#billPhotoDropzone,
#billPhotoPreviewWrap {
    border-radius: 2px !important;
}
.main-content {
    padding-top: 12px !important;
}
.pur-edit-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 2px !important;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.pur-edit-card-head {
    background: #F8FAFC;
    border-bottom: 1px solid #CBD5E1;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}
.pur-edit-card-title {
    font-size: 13px;
    font-weight: 800;
    color: #0F172A;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: flex;
    align-items: center;
    gap: 7px;
}
.pur-edit-card-body {
    padding: 16px;
}
.pur-edit-label {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.pur-edit-card .form-control {
    height: 36px;
    border: 1px solid #CBD5E1;
    border-radius: 2px !important;
    font-size: 13px;
    padding: 6px 10px;
}
.pur-edit-card textarea.form-control {
    height: auto;
    min-height: 64px;
    resize: vertical;
}
.pur-edit-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    min-width: 720px;
}
.pur-edit-table th,
.pur-edit-table td {
    border: 1px solid #CBD5E1;
    padding: 9px 10px;
    vertical-align: middle;
}
.pur-edit-table thead th {
    background: #F1F5F9;
    color: #334155;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.pur-edit-table tbody tr:hover {
    background: #F8FAFC;
}
.row-bd-collapse {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    margin-top: 0;
    transform: translateY(-4px);
    transition: max-height 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.22s ease, transform 0.24s ease, margin-top 0.24s ease;
}
.row-bd-collapse.is-open {
    opacity: 1;
    margin-top: 6px;
    transform: translateY(0);
}
.bd-toggle-arrow {
    display: inline-block;
    transition: transform 0.24s ease;
}
.bd-toggle-arrow.is-open {
    transform: rotate(180deg);
}
@keyframes purEditSpin {
    to { transform: rotate(360deg); }
}
@media (max-width: 900px) {
    .purchase-two-col { grid-template-columns: 1fr !important; }
}
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Purchase Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $purchase->purchase_number }} &bull; {{ $purchase->distributor?->name ?? 'Distributor' }}</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <form method="POST" action="{{ route('purchases.clone', $purchase) }}" style="display:inline;" onsubmit="return confirm('Clone {{ $purchase->purchase_number }} into a new draft purchase order?');">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" style="border-radius:2px;display:inline-flex;align-items:center;gap:5px;color:#475569;border-color:#CBD5E1;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        <span>Clone PO</span>
                    </button>
                </form>
                <button type="button"
                        id="editDownloadPdfBtn"
                        data-pdf-url="{{ route('purchases.pdf', $purchase) }}"
                        data-pdf-name="Purchase_{{ $purchase->purchase_number }}.pdf"
                        onclick="downloadEditPdfWithProgress(this)"
                        class="btn btn-sm"
                        style="border-radius:2px;background:#16A34A;border:1px solid #16A34A;color:#fff;font-weight:700;display:inline-flex;align-items:center;gap:5px;min-width:132px;justify-content:center;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download PDF</span>
                </button>
                <a href="{{ route('purchases.index') }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">&larr; Back to Purchases</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:10px 14px;border-radius:2px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($purchase->editRequests->isNotEmpty())
        <div class="pur-edit-card" style="border-color:#F59E0B;">
            <div class="pur-edit-card-head" style="background:#FFFBEB;border-bottom-color:#FDE68A;">
                <h2 class="pur-edit-card-title" style="color:#92400E;">Distributor Edit Requests</h2>
            </div>
            <div class="pur-edit-card-body" style="display:flex;flex-direction:column;gap:8px;">
                @foreach ($purchase->editRequests as $req)
                    <div style="background:#fff;border:1px solid #FDE68A;border-radius:2px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:13px;font-weight:700;color:#0F172A;">
                                {{ $req->distributor?->name ?? 'Distributor' }}
                                <span style="font-size:11px;color:#64748B;">({{ $req->created_at?->format('d M Y, h:i A') }})</span>
                            </div>
                            <div style="font-size:13px;color:#334155;margin-top:3px;">Reason: {{ $req->reason }}</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="pur-edit-badge" style="padding:3px 9px;border-radius:2px;font-size:10.5px;font-weight:800;background:#F1F5F9;border:1px solid #CBD5E1;">{{ strtoupper($req->status) }}</span>
                            @if ($req->status === 'pending')
                                <form method="POST" action="{{ route('purchases.edit-requests.review', $req) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-outline btn-sm" style="border-radius:2px;color:#DC2626;border-color:#FCA5A5;">Reject</button>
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

        <div class="purchase-two-col" style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:14px;align-items:stretch;">
            <!-- Left Col: Purchase Status & Billing -->
            <div class="pur-edit-card">
                <div class="pur-edit-card-head">
                    <h2 class="pur-edit-card-title">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Status &amp; Billing</span>
                    </h2>
                </div>
                <div class="pur-edit-card-body" style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:12px;">
                    <div>
                        <label class="pur-edit-label">Status</label>
                        <select name="status" id="purchaseStatusSelect" class="form-control" style="width:100%;" onchange="togglePurchaseRemark()">
                            @foreach (['pending', 'approved', 'packing', 'dispatched', 'delivered', 'hold', 'cancelled'] as $st)
                                <option value="{{ $st }}" {{ $curSt === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="pur-edit-label">Invoice / Bill Number</label>
                        <input
                            type="text"
                            name="bill_number"
                            value="{{ $purchase->bill_number }}"
                            readonly
                            placeholder="Auto-generated after approval (PUR001)"
                            class="form-control"
                            style="width:100%;background:#F1F5F9;color:#0F172A;font-weight:700;cursor:not-allowed;"
                        >
                    </div>
                    <div>
                        <label class="pur-edit-label">Discount (₹)</label>
                        <input type="number" step="0.01" min="0" name="discount_amount" value="{{ $purchase->discount_amount }}" class="form-control" style="width:100%;">
                    </div>
                    <div>
                        <label class="pur-edit-label">Shipping Charge (₹)</label>
                        <input type="number" step="0.01" min="0" name="shipping_charge" value="{{ $purchase->shipping_charge }}" class="form-control" style="width:100%;">
                    </div>
                    <div id="purchaseRemarkWrap" style="grid-column:1 / -1;display:{{ $needsRemark ? 'block' : 'none' }};">
                        <label class="pur-edit-label" style="color:#DC2626;">Status Remark (Required for Cancel / Delayed / Hold) *</label>
                        <textarea name="status_remark" id="purchaseRemarkInput" rows="2" class="form-control" style="width:100%;border-color:#FCA5A5;" {{ $needsRemark ? 'required' : '' }}>{{ old('status_remark', $purchase->status_remark) }}</textarea>
                    </div>
                    @php
                        $rawOrderNote = (string) ($purchase->notes ?? '');
                        $hasBreakdownSection = $rawOrderNote !== '' && str_contains($rawOrderNote, '[Combo & Size Breakdown]');
                        $cleanOrderNote = $hasBreakdownSection
                            ? trim(explode('[Combo & Size Breakdown]', $rawOrderNote, 2)[0] ?? '')
                            : $rawOrderNote;
                        $initialBreakdownBlock = $hasBreakdownSection
                            ? trim('[Combo & Size Breakdown]' . (explode('[Combo & Size Breakdown]', $rawOrderNote, 2)[1] ?? ''))
                            : '';
                    @endphp
                    <input type="hidden" name="combo_breakdown_notes" id="comboBreakdownNotesInput" value="{{ $initialBreakdownBlock }}">
                    <div style="grid-column:1 / -1;">
                        <label class="pur-edit-label">Notes</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Add optional order note..." style="width:100%;">{{ old('notes', $cleanOrderNote) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Col: Shipping & Bill Photo -->
            <div class="pur-edit-card">
                <div class="pur-edit-card-head">
                    <h2 class="pur-edit-card-title">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#0284C7" stroke-width="2.2"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        <span>Shipping &amp; Bill Photo</span>
                    </h2>
                </div>
                <div class="pur-edit-card-body" style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:12px;">
                    <div>
                        <label class="pur-edit-label">Courier / Transport</label>
                        <input type="text" name="courier_name" value="{{ old('courier_name', $purchase->courier_name) }}" placeholder="e.g. V-Trans, BlueDart" class="form-control" style="width:100%;">
                    </div>
                    <div>
                        <label class="pur-edit-label">L/R / Tracking Number</label>
                        <input type="text" name="lr_number" value="{{ old('lr_number', $purchase->lr_number) }}" placeholder="e.g. LR-984521" class="form-control" style="width:100%;">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label class="pur-edit-label">Expected Delivery Date</label>
                        <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $purchase->expected_delivery_date?->format('Y-m-d')) }}" class="form-control" style="width:100%;">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label class="pur-edit-label">Shipping Address</label>
                        <textarea name="shipping_address" rows="2" class="form-control" placeholder="Full delivery address, city, state, pincode..." style="width:100%;">{{ $defaultShipAddr }}</textarea>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label class="pur-edit-label">Upload Bill Photo (Optional)</label>
                        <div style="display:flex;gap:10px;align-items:stretch;">
                            <label for="billPhotoInput"
                                   id="billPhotoDropzone"
                                   style="flex:1;min-width:0;border:1px dashed #94A3B8;border-radius:2px;background:#F8FAFC;padding:9px 12px;display:flex;align-items:center;gap:10px;cursor:pointer;transition:all 0.18s ease;">
                                <div style="width:34px;height:34px;border-radius:2px;background:#E0F2FE;color:#0284C7;display:grid;place-items:center;flex-shrink:0;">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </div>
                                <div style="min-width:0;flex:1;">
                                    <div id="billPhotoFileName" style="font-size:12.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Click to choose bill image</div>
                                    <div style="font-size:11px;color:#64748B;margin-top:1px;">PNG, JPG, WEBP up to 4 MB</div>
                                </div>
                                <span class="btn btn-outline btn-sm" style="pointer-events:none;background:#fff;border-color:#CBD5E1;color:#334155;border-radius:2px;">Browse</span>
                                <input id="billPhotoInput" type="file" name="bill_photo" accept="image/*" style="display:none;" onchange="previewBillPhoto(this)">
                            </label>
                            <div id="billPhotoPreviewWrap" style="width:84px;min-height:56px;border:1px solid #CBD5E1;border-radius:2px;background:#fff;overflow:hidden;display:{{ $purchase->bill_photo_url ? 'flex' : 'none' }};align-items:center;justify-content:center;flex-shrink:0;">
                                <a id="billPhotoPreviewLink" href="{{ $purchase->bill_photo_url ?? '#' }}" target="_blank" rel="noopener" style="display:block;width:100%;height:100%;">
                                    <img id="billPhotoPreviewImg" src="{{ $purchase->bill_photo_url ?? '' }}" alt="Bill Photo Preview" style="width:84px;height:56px;object-fit:cover;display:block;">
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pur-edit-card" style="overflow:visible !important;position:relative;z-index:25;">
            <div class="pur-edit-card-head">
                <h2 class="pur-edit-card-title">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="2.2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <span>Purchase Items</span>
                </h2>
                <span id="purchaseItemsCountBadge" class="pur-edit-badge" style="font-size:11px;font-weight:800;color:#334155;background:#FFFFFF;border:1px solid #CBD5E1;padding:3px 9px;border-radius:2px;">
                    {{ $purchase->total_items }} pcs
                </span>
            </div>

            <div class="pur-edit-card-body">
            <!-- Add Item (TOP, Live Search — No Page Reload) -->
            <div style="background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:12px 14px;margin-bottom:14px;">
                <div style="font-size:11.5px;font-weight:800;color:#0F172A;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#0284C7" stroke-width="2.4"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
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
                                    style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#E2E8F0;color:#475569;width:22px;height:22px;border-radius:2px;cursor:pointer;font-size:13px;line-height:1;">&times;</button>
                        </div>
                        <div id="productSearchDropdown"
                             style="display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:50;background:#fff;border:1px solid #CBD5E1;border-radius:2px;box-shadow:0 16px 36px -8px rgba(15,23,42,0.18);max-height:220px;overflow-y:auto;"></div>
                        <div id="selectedProductHint" style="display:none;margin-top:6px;font-size:11.5px;font-weight:700;color:#0284C7;"></div>
                    </div>
                    <div style="display:flex;flex-direction:column;align-items:flex-start;">
                        <div style="display:inline-flex;align-items:center;border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;background:#FFFFFF;height:36px;">
                            <button type="button" onclick="stepNewItemQty(-1)" title="Decrease Qty" aria-label="Decrease Qty"
                                    style="width:30px;height:34px;border:0;border-right:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;font-size:15px;font-weight:800;cursor:pointer;display:grid;place-items:center;">&minus;</button>
                            <input type="number"
                                   min="1"
                                   name="new_item_qty"
                                   id="newItemQtyInput"
                                   placeholder="Qty"
                                   class="form-control"
                                   style="width:62px;height:34px;border:0;text-align:center;font-weight:700;padding:0 4px;background:#fff;"
                                   onkeydown="if(event.key==='Enter'){event.preventDefault();addCatalogItemRealtime();}"
                                   oninput="validateAllStock()">
                            <button type="button" onclick="stepNewItemQty(1)" title="Increase Qty" aria-label="Increase Qty"
                                    style="width:30px;height:34px;border:0;border-left:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;font-size:15px;font-weight:800;cursor:pointer;display:grid;place-items:center;">+</button>
                        </div>
                        <div id="newItemStockHint" style="font-size:10.5px;color:#64748B;margin-top:4px;font-weight:600;"></div>
                    </div>
                    <button type="button"
                            id="addItemRealtimeBtn"
                            onclick="addCatalogItemRealtime()"
                            class="btn btn-primary"
                            style="height:36px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;background:#0284C7;border-color:#0284C7;font-weight:700;white-space:nowrap;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Add</span>
                    </button>
                </div>
                <div id="addItemStockWarning"
                     style="display:none;margin-top:10px;padding:8px 12px;border-radius:2px;background:#FEF2F2;border:1px solid #FCA5A5;color:#B91C1C;font-size:12px;font-weight:700;"></div>
            </div>

            <div style="overflow-x:auto;">
                <table class="pur-edit-table">
                    <thead>
                        <tr>
                            <th style="text-align:left;">Product</th>
                            <th style="width:155px;text-align:left;">Unit Price</th>
                            <th style="width:165px;text-align:center;">Quantity</th>
                            <th style="width:125px;text-align:right;">Line Total</th>
                            <th style="width:62px;text-align:center;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="purchaseItemsTbody">
                        <tr id="purchaseItemsAjaxLoaderRow">
                            <td colspan="5" style="padding:28px;text-align:center;color:#64748B;font-size:13px;font-weight:600;">
                                <div style="display:inline-flex;align-items:center;gap:10px;">
                                    <span style="width:18px;height:18px;border:2px solid #CBD5E1;border-top-color:#2563EB;border-radius:50%;display:inline-block;animation:purEditSpin 0.7s linear infinite;"></span>
                                    <span>Loading purchase items...</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            </div>
        </div>

        <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;padding:12px 16px;display:flex;justify-content:flex-end;gap:10px;">
            <a href="{{ route('purchases.index') }}" class="btn btn-outline" style="border-radius:2px;font-weight:700;">Cancel</a>
            <button type="submit" id="savePurchaseBtn" class="btn btn-primary" style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
</div>

<!-- Combo / Size Quantity Adjust Modal -->
<div id="adjustVariantModalBackdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.48);z-index:10020;align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this) closeAdjustVariantModal();">
    <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;width:100%;max-width:520px;max-height:85vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.28);">
        <div style="padding:12px 16px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <h3 id="adjVarTitle" style="margin:0;font-size:14.5px;font-weight:800;color:#0F172A;">Adjust Combo / Size Quantity</h3>
                <div id="adjVarSubtitle" style="font-size:11.5px;color:#64748B;margin-top:2px;">Choose which combo or size to increase or remove</div>
            </div>
            <button type="button" onclick="closeAdjustVariantModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
        <div id="adjVarList" style="padding:14px 16px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;"></div>
        <div style="padding:12px 16px;background:#F8FAFC;border-top:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div style="font-size:12.5px;font-weight:800;color:#0F172A;">Total: <span id="adjVarTotalPcs">0</span> pcs</div>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeAdjustVariantModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
                <button type="button" onclick="applyAdjustVariantChanges()" class="btn btn-primary btn-sm" style="border-radius:2px;font-weight:700;">Apply Changes</button>
            </div>
        </div>
    </div>
</div>
<!-- Right-Side Slide-Out Product Variant Drawer (MOQ, Color/Combo, Size, Qty) -->
<div id="addVariantDrawerBackdrop"
     style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);z-index:10040;opacity:0;transition:opacity 0.22s ease;"
     onclick="if(event.target===this) closeAddVariantDrawer();">
    <aside id="addVariantDrawer"
           role="dialog"
           aria-modal="true"
           style="position:fixed;top:0;right:0;height:100vh;width:min(440px,100vw);background:#FFFFFF;border-left:1px solid #CBD5E1;box-shadow:-12px 0 40px rgba(15,23,42,0.22);display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.28s cubic-bezier(0.22,1,0.36,1);">
        <input type="hidden" id="selectedColorInput" value="">
        <input type="hidden" id="selectedSizeInput" value="">

        <!-- Drawer Header -->
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;gap:12px;flex-shrink:0;">
            <div id="drawerProdThumb" style="width:48px;height:48px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;overflow:hidden;display:grid;place-items:center;flex-shrink:0;"></div>
            <div style="min-width:0;flex:1;">
                <div id="drawerProdName" style="font-size:14.5px;font-weight:800;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Select Product</div>
                <div id="drawerProdMeta" style="font-size:11.5px;color:#64748B;margin-top:2px;">SKU • ₹0/pc</div>
            </div>
            <button type="button" onclick="closeAddVariantDrawer()" aria-label="Close drawer"
                    style="width:30px;height:30px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;font-size:18px;line-height:1;cursor:pointer;flex-shrink:0;">&times;</button>
        </div>

        <!-- Drawer Scrollable Body -->
        <div style="flex:1 1 auto;min-height:0;overflow-y:auto;padding:16px 18px;display:flex;flex-direction:column;gap:14px;">
            <div id="selectedMoqBar" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;"></div>

            <div id="selectedColorWrap" style="display:none;border:1px solid #E2E8F0;border-radius:2px;padding:12px;background:#FCFDFF;">
                <div id="selectedColorTitle" style="font-size:11px;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:8px;">Select Color</div>
                <div id="selectedColorChips" style="display:flex;flex-wrap:wrap;gap:7px;"></div>
            </div>

            <div id="selectedSizeWrap" style="display:none;border:1px solid #E2E8F0;border-radius:2px;padding:12px;background:#FCFDFF;">
                <div style="font-size:11px;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:8px;">Select Size</div>
                <div id="selectedSizeChips" style="display:flex;flex-wrap:wrap;gap:7px;"></div>
            </div>

            <div style="border:1px solid #CBD5E1;border-radius:2px;padding:12px;background:#F8FAFC;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;">
                    <span style="font-size:11px;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:0.03em;">Quantity</span>
                    <span id="drawerStockNote" style="font-size:11px;font-weight:700;color:#64748B;">Stock: —</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <div style="display:inline-flex;align-items:center;border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;background:#FFFFFF;height:38px;">
                        <button type="button" onclick="stepDrawerActiveQty(-1)" title="Decrease"
                                style="width:36px;height:36px;border:0;border-right:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;font-size:17px;font-weight:800;cursor:pointer;">&minus;</button>
                        <input type="number" id="drawerQtyInput" min="0" value="0"
                               style="width:74px;height:36px;border:0;text-align:center;font-size:14px;font-weight:800;color:#0F172A;outline:none;"
                               oninput="syncMainQtyFromDrawer()">
                        <button type="button" onclick="stepDrawerActiveQty(1)" title="Increase"
                                style="width:36px;height:36px;border:0;border-left:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;font-size:17px;font-weight:800;cursor:pointer;">+</button>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:10.5px;color:#64748B;font-weight:700;text-transform:uppercase;">Est. Amount</div>
                        <div id="drawerEstTotal" style="font-size:16px;font-weight:800;color:#0F172A;">₹0</div>
                    </div>
                </div>
                <div id="drawerWarnBox" style="display:none;margin-top:8px;padding:7px 10px;border-radius:2px;background:#FEF2F2;border:1px solid #FCA5A5;color:#B91C1C;font-size:11.5px;font-weight:700;"></div>
            </div>
        </div>

        <!-- Drawer Footer -->
        <div style="padding:12px 18px;background:#F8FAFC;border-top:1px solid #CBD5E1;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;">
            <button type="button" onclick="closeAddVariantDrawer()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
            <button type="button" id="drawerAddItemBtn" onclick="addCatalogItemRealtime()" class="btn btn-primary btn-sm"
                    style="border-radius:2px;background:#0284C7;border-color:#0284C7;font-weight:700;padding:0 18px;height:36px;">
                + Add to Order
            </button>
        </div>
    </aside>
</div>

<!-- Are You Sure Delete Item Modal -->
<div id="confirmDeleteItemBackdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.48);z-index:10030;align-items:center;justify-content:center;padding:16px;" onclick="if(event.target===this) closeDeleteItemModal();">
    <div style="background:#FFFFFF;border:1px solid #CBD5E1;border-radius:2px;width:100%;max-width:420px;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.28);">
        <div style="padding:14px 18px;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <h3 style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Are you sure?</h3>
            <button type="button" onclick="closeDeleteItemModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:26px;height:26px;border-radius:2px;cursor:pointer;font-size:15px;line-height:1;">&times;</button>
        </div>
        <div style="padding:16px 18px;font-size:13px;color:#334155;line-height:1.5;">
            Do you really want to remove <strong id="confirmDeleteItemName" style="color:#0F172A;">this item</strong> from this purchase order?
            <div style="margin-top:6px;font-size:11.5px;color:#64748B;">Changes will be permanently saved after clicking <strong>Save Changes</strong>.</div>
        </div>
        <div style="padding:12px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" onclick="closeDeleteItemModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Cancel</button>
            <button type="button" onclick="confirmRemovePurchaseItem()" class="btn btn-primary btn-sm" style="border-radius:2px;background:#DC2626;border-color:#DC2626;font-weight:700;">Yes, Remove</button>
        </div>
    </div>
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

const PURCHASE_ORDER_TYPE = @json(strtolower((string) ($purchase->order_type ?? 'ready')));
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
    thumb.style.cssText = 'width:40px;height:40px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;overflow:hidden;display:grid;place-items:center;flex-shrink:0;';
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
    const moqTxt = (p.min_qty && p.min_qty > 1) ? ('MOQ: ' + p.min_qty) : '';
    const setTxt = (p.pieces_per_set && p.pieces_per_set > 1) ? ('Set: ' + p.pieces_per_set + ' pcs') : '';
    const fwdDaysTxt = (p.stock_type === 'forward' && p.forward_delivery_days) ? ('Delivery: ' + p.forward_delivery_days + 'd') : '';
    const fwdStTxt = (p.stock_type === 'forward' && p.forward_status) ? String(p.forward_status).replace(/_/g, ' ').toUpperCase() : '';
    meta.textContent = [p.sku, p.size ? ('Size: ' + p.size) : '', moqTxt, setTxt, fwdDaysTxt, fwdStTxt, '₹' + Math.round(p.price)].filter(Boolean).join(' • ');
    info.appendChild(title);
    info.appendChild(meta);

    const badge = document.createElement('span');
    badge.style.cssText = 'font-size:10.5px;font-weight:700;padding:3px 8px;border-radius:2px;white-space:nowrap;' + (outOfStock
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
        if (PURCHASE_ORDER_TYPE) {
            url.searchParams.set('order_type', PURCHASE_ORDER_TYPE);
        }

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

const PURCHASE_DETAILS_URL = @json(route('purchases.details', $purchase));

async function loadPurchaseItemsAjax() {
    const tbody = document.getElementById('purchaseItemsTbody');
    const saveBtn = document.getElementById('savePurchaseBtn');
    if (!tbody) return;
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.style.opacity = '0.6';
    }

    try {
        const res = await fetch(PURCHASE_DETAILS_URL, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();

        const rawNotes = String(data.notes || '');
        const breakdownLines = [];
        if (rawNotes.includes('[Combo & Size Breakdown]')) {
            const parts = rawNotes.split('[Combo & Size Breakdown]');
            (parts[1] || '').split(/\r?\n/).forEach((ln) => {
                const t = ln.trim();
                if (t.startsWith('•')) breakdownLines.push(t.replace(/^•\s*/, '').trim());
            });
        }

        tbody.innerHTML = '';
        const items = Array.isArray(data.items) ? data.items : [];
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="5" style="padding:22px;text-align:center;color:#64748B;">No items in this purchase order.</td></tr>';
        } else {
            items.slice().reverse().forEach((it) => {
                upsertPurchaseItemRow(it);
                const itemNameLower = String(it.name || '').trim().toLowerCase();
                const matched = breakdownLines.filter((line) =>
                    itemNameLower && line.toLowerCase().startsWith(itemNameLower + ' |')
                );
                if (matched.length > 0) {
                    ensureRowBreakdownToggle(it.id, it.name || '', matched);
                }
            });
        }
        syncAllBreakdownsHiddenInput();
        updatePurchaseItemsBadge();
    } catch (err) {
        tbody.innerHTML = '<tr><td colspan="5" style="padding:20px;text-align:center;color:#DC2626;font-weight:700;">Failed to load items. <button type="button" onclick="loadPurchaseItemsAjax()" class="btn btn-outline btn-sm" style="margin-left:8px;border-radius:2px;">Retry</button></td></tr>';
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.style.opacity = '1';
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    loadPurchaseItemsAjax();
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
        tbody.prepend(existingTr);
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
    const fwdDaysBadge = (item.stock_type === 'forward' && item.forward_delivery_days)
        ? `<span class="pur-edit-badge" style="display:inline-block;margin-top:3px;margin-left:4px;font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;border:1px solid #93C5FD;background:#EFF6FF;color:#1D4ED8;">Delivery: ${escapeTextHtml(item.forward_delivery_days)} Days</span>`
        : '';
    const fwdStatusBadge = (item.stock_type === 'forward' && item.forward_status)
        ? `<span class="pur-edit-badge" style="display:inline-block;margin-top:3px;margin-left:4px;font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;border:1px solid #C7D2FE;background:#EEF2FF;color:#4338CA;">${escapeTextHtml(String(item.forward_status).replace(/_/g, ' ').toUpperCase())}</span>`
        : '';
    const maxAttr = PURCHASE_STOCK_CREDITED ? '' : `max="${item.stock}"`;

    const tr = document.createElement('tr');
    tr.setAttribute('data-item-row-id', String(item.id));
    tr.setAttribute('data-item-name', String(item.name || 'Item'));
    tr.setAttribute('data-set-step', String(Math.max(1, parseInt(item.pieces_per_set || '1', 10) || 1)));
    tr.setAttribute('data-min-qty', String(Math.max(1, parseInt(item.min_qty || '1', 10) || 1)));
    tr.setAttribute('data-has-breakdown', '0');
    tr.setAttribute('data-breakdowns', '[]');
    tr.style.borderBottom = '1px solid #F1F5F9';
    tr.style.background = '#ECFDF5';
    tr.style.transition = 'background 0.5s ease';
    tr.innerHTML = `
        <td>
            <div style="display:flex;align-items:center;gap:12px;">
                <div class="pur-edit-thumb" style="width:44px;height:44px;border-radius:2px;background:#F1F5F9;border:1px solid #CBD5E1;overflow:hidden;display:grid;place-items:center;flex-shrink:0;">
                    ${thumbHtml}
                </div>
                <div style="min-width:0;">
                    <strong style="color:#0F172A;">${escapeTextHtml(item.name)}</strong>
                    <div style="font-size:11px;color:#64748B;">${escapeTextHtml(item.sku)}${sizeText}</div>
                    <span class="pur-edit-badge" style="display:inline-block;margin-top:3px;font-size:10px;font-weight:800;padding:1px 6px;border-radius:2px;border:1px solid ${item.stock > 0 ? '#A7F3D0' : '#FCA5A5'};background:${stockBg};color:${stockColor};">
                        Stock: ${item.stock} pcs
                    </span>${fwdDaysBadge}${fwdStatusBadge}
                </div>
            </div>
        </td>
        <td>
            <div style="display:inline-flex;align-items:center;gap:4px;">
                <span style="color:#64748B;font-weight:700;">₹</span>
                <input type="number" step="0.01" min="0" name="item_prices[${item.id}]"
                       value="${Number(item.unit_price || 0).toFixed(2)}"
                       data-row-id="${item.id}" class="form-control existing-item-price"
                       style="width:110px;" oninput="recalcRowTotal(${item.id})">
            </div>
        </td>
        <td style="text-align:center;">
            <div style="display:inline-flex;align-items:center;border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;background:#FFFFFF;">
                <button type="button" onclick="stepPurchaseItemQty(${item.id}, -1)" title="Decrease quantity" aria-label="Decrease quantity"
                        style="width:30px;height:34px;border:0;border-right:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;font-size:15px;font-weight:800;cursor:pointer;display:grid;place-items:center;">&minus;</button>
                <input type="number" min="0" ${maxAttr} name="items[${item.id}]"
                       value="${item.quantity}" data-row-id="${item.id}" data-stock="${item.stock}"
                       data-item-name="${escapeTextHtml(item.name)}" data-clothing-id="${item.clothing_item_id}"
                       data-credited="${PURCHASE_STOCK_CREDITED ? '1' : '0'}"
                       class="form-control existing-item-qty"
                       style="width:62px;height:34px;border:0;text-align:center;font-weight:700;padding:0 4px;"
                       oninput="recalcRowTotal(${item.id}); validateAllStock(); updatePurchaseItemsBadge();">
                <button type="button" onclick="stepPurchaseItemQty(${item.id}, 1)" title="Increase quantity" aria-label="Increase quantity"
                        style="width:30px;height:34px;border:0;border-left:1px solid #CBD5E1;background:#F8FAFC;color:#0F172A;font-size:15px;font-weight:800;cursor:pointer;display:grid;place-items:center;">+</button>
            </div>
            <div class="row-stock-warning" style="display:none;font-size:11px;font-weight:700;color:#DC2626;margin-top:4px;text-align:left;"></div>
        </td>
        <td style="text-align:right;font-weight:800;color:#0F172A;white-space:nowrap;" id="rowLineTotal-${item.id}">
            ₹${Number(item.line_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
        </td>
        <td style="text-align:center;">
            <button type="button"
                    data-row-id="${item.id}"
                    data-item-name="${escapeTextHtml(item.name || 'Item')}"
                    onclick="removePurchaseItemRow(this.getAttribute('data-row-id'), this.getAttribute('data-item-name'))"
                    title="Remove product"
                    aria-label="Remove product"
                    style="width:32px;height:32px;border-radius:2px;border:1px solid #FCA5A5;background:#FEF2F2;color:#DC2626;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
            </button>
        </td>
    `;
    tbody.prepend(tr);
    setTimeout(() => { tr.style.background = ''; }, 900);
}

function ensureRowBreakdownToggle(rowId, itemName, lines) {
    const tr = document.querySelector('tr[data-item-row-id="' + rowId + '"]');
    if (!tr) return;
    const safeList = Array.isArray(lines) ? lines : [];
    tr.setAttribute('data-has-breakdown', safeList.length > 0 ? '1' : '0');
    tr.setAttribute('data-breakdowns', JSON.stringify(safeList));

    const textWrap = tr.querySelector('td:first-child div[style*="min-width:0"]');
    if (!textWrap) return;

    let toggleBtn = tr.querySelector('button[onclick*="toggleRowBreakdowns(' + rowId + '"]');
    if (!toggleBtn && safeList.length > 0) {
        const btnWrap = document.createElement('div');
        btnWrap.style.cssText = 'display:inline-flex;align-items:center;gap:6px;margin-top:3px;margin-left:4px;';
        btnWrap.innerHTML = '<button type="button" onclick="toggleRowBreakdowns(' + rowId + ', this)" data-count="' + safeList.length + '" style="font-size:10px;font-weight:800;padding:1px 7px;border-radius:2px;border:1px solid #93C5FD;background:#EFF6FF;color:#1D4ED8;cursor:pointer;display:inline-flex;align-items:center;gap:4px;"><span>Details (' + safeList.length + ')</span><span class="bd-toggle-arrow" style="font-size:9px;">&#9662;</span></button>';
        textWrap.appendChild(btnWrap);
        toggleBtn = btnWrap.querySelector('button');
    } else if (toggleBtn) {
        const labelSpan = toggleBtn.querySelector('span:first-child');
        if (labelSpan) labelSpan.textContent = 'Details (' + safeList.length + ')';
        toggleBtn.style.display = safeList.length > 0 ? 'inline-flex' : 'none';
    }

    let colWrap = document.getElementById('rowBreakdownsWrap-' + rowId);
    if (!colWrap && safeList.length > 0) {
        colWrap = document.createElement('div');
        colWrap.id = 'rowBreakdownsWrap-' + rowId;
        colWrap.className = 'row-bd-collapse';
        textWrap.appendChild(colWrap);
    }
    renderRowBreakdownCards(rowId, itemName || '', safeList);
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

    const selectedColor = getDrawerSelectedColorSummary();
    const selectedSize = (document.getElementById('selectedSizeInput')?.value || '').trim();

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
                selected_color: selectedColor || null,
                selected_size: selectedSize || null,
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
        if ((selectedColor || selectedSize) && data.item && data.item.id) {
            const parts = [data.item.name || 'Item'];
            parts.push(selectedColor ? ('Color: ' + selectedColor) : 'Default');
            if (selectedSize) parts.push(selectedSize + ': ' + qty);
            parts.push(qty + ' pcs');
            const newBdLine = parts.join(' | ');
            const rowTr = document.querySelector('tr[data-item-row-id="' + data.item.id + '"]');
            let existingLines = [];
            try { existingLines = JSON.parse(rowTr?.getAttribute('data-breakdowns') || '[]'); } catch (_) { existingLines = []; }
            if (!Array.isArray(existingLines)) existingLines = [];
            existingLines.push(newBdLine);
            ensureRowBreakdownToggle(data.item.id, data.item.name || '', existingLines);
            syncAllBreakdownsHiddenInput();
        }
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

function parseProductColors(raw) {
    if (!raw) return [];
    return String(raw)
        .split(/[,|]+/)
        .map((c) => c.trim())
        .filter(Boolean);
}

function parseProductSizes(raw) {
    if (!raw) return [];
    const s = String(raw).trim();
    if (!s) return [];
    const bySep = s.split(/[,|/]+/).map((x) => x.trim()).filter(Boolean);
    if (bySep.length > 1) return bySep;
    const bySpace = s.split(/\s+/).map((x) => x.trim()).filter(Boolean);
    if (bySpace.length > 1 && bySpace.every((tok) => tok.length <= 5)) return bySpace;
    return [s];
}

function stepNewItemQty(delta) {
    const qtyInput = document.getElementById('newItemQtyInput');
    if (!qtyInput) return;
    const p = selectedCatalogProduct;
    const setStep = Math.max(1, parseInt(p?.pieces_per_set || '1', 10) || 1);
    const minMoq = Math.max(1, parseInt(p?.min_qty || '1', 10) || 1);
    const effectiveMin = Math.max(minMoq, setStep);
    const cur = Math.max(0, parseInt(qtyInput.value || '0', 10) || 0);
    let next = cur === 0 ? effectiveMin : cur + (delta * setStep);
    if (next < minMoq) {
        next = minMoq;
        showPurchaseToast('warning', 'MOQ Limit', 'Minimum order quantity is ' + minMoq + ' pcs.');
    }
    if (p && !PURCHASE_STOCK_CREDITED) {
        const inPo = currentQtyInPoFor(p.id);
        const remaining = Math.max(0, (p.stock || 0) - inPo);
        if (delta > 0 && remaining > 0 && next > remaining) {
            next = remaining;
            showPurchaseToast('warning', 'Stock Limit', 'Only ' + remaining + ' pcs available in stock.');
        }
    }
    qtyInput.value = String(next);
    validateAllStock();
}

let drawerColorQtyMap = {};
let drawerActiveColorKey = '';

function getDrawerTotalQty() {
    const keys = Object.keys(drawerColorQtyMap);
    if (!keys.length) {
        return Math.max(0, parseInt(document.getElementById('newItemQtyInput')?.value || '0', 10) || 0);
    }
    return keys.reduce((sum, k) => sum + Math.max(0, parseInt(drawerColorQtyMap[k] || '0', 10) || 0), 0);
}

function getDrawerSelectedColorSummary() {
    const picked = Object.entries(drawerColorQtyMap)
        .filter(([, q]) => (parseInt(q || '0', 10) || 0) > 0)
        .map(([k, q]) => k + ': ' + q + ' pcs');
    if (picked.length > 0) return picked.join(', ');
    return (document.getElementById('selectedColorInput')?.value || '').trim();
}

function refreshDrawerColorChipBadges() {
    const cBox = document.getElementById('selectedColorChips');
    if (!cBox) return;
    cBox.querySelectorAll('button[data-color-key]').forEach((b) => {
        const key = b.getAttribute('data-color-key') || '';
        const q = Math.max(0, parseInt(drawerColorQtyMap[key] || '0', 10) || 0);
        let qBadge = b.querySelector('.clr-qty-pill');
        if (q > 0) {
            if (!qBadge) {
                qBadge = document.createElement('span');
                qBadge.className = 'clr-qty-pill';
                qBadge.style.cssText = 'margin-left:4px;padding:0 5px;border-radius:2px;background:#16A34A;color:#FFFFFF;font-size:10px;font-weight:800;';
                b.appendChild(qBadge);
            }
            qBadge.textContent = String(q);
        } else if (qBadge) {
            qBadge.remove();
        }
    });
}

function updateDrawerSummary() {
    const p = selectedCatalogProduct;
    const dQty = document.getElementById('drawerQtyInput');
    const mainQty = document.getElementById('newItemQtyInput');
    const estEl = document.getElementById('drawerEstTotal');
    const stockEl = document.getElementById('drawerStockNote');
    const warnEl = document.getElementById('drawerWarnBox');
    if (!p || !dQty || !mainQty) return;

    const hasColorMap = Object.keys(drawerColorQtyMap).length > 0 && drawerActiveColorKey !== '';
    const activeQ = hasColorMap
        ? Math.max(0, parseInt(drawerColorQtyMap[drawerActiveColorKey] || '0', 10) || 0)
        : Math.max(0, parseInt(mainQty.value || '0', 10) || 0);
    const totalQ = hasColorMap ? getDrawerTotalQty() : activeQ;

    dQty.value = String(activeQ);
    mainQty.value = String(totalQ);

    if (estEl) estEl.textContent = '₹' + Math.round((p.price || 0) * totalQ).toLocaleString('en-IN') + (hasColorMap && totalQ > 0 ? (' (' + totalQ + ' pcs)') : '');
    const inPo = currentQtyInPoFor(p.id);
    const remaining = PURCHASE_STOCK_CREDITED ? (p.stock || 0) : Math.max(0, (p.stock || 0) - inPo);
    if (stockEl) stockEl.textContent = 'Available: ' + remaining + ' pcs' + (inPo > 0 ? ' (In PO: ' + inPo + ')' : '');
    if (warnEl) {
        if (!PURCHASE_STOCK_CREDITED && totalQ > remaining) {
            warnEl.textContent = 'Only ' + remaining + ' more pcs available in stock.';
            warnEl.style.display = 'block';
        } else {
            warnEl.style.display = 'none';
        }
    }
    refreshDrawerColorChipBadges();
}

function stepDrawerActiveQty(delta) {
    const p = selectedCatalogProduct;
    if (!p) return;
    const setStep = Math.max(1, parseInt(p.pieces_per_set || '1', 10) || 1);
    const minMoq = Math.max(1, parseInt(p.min_qty || '1', 10) || 1);

    if (drawerActiveColorKey !== '' && Object.prototype.hasOwnProperty.call(drawerColorQtyMap, drawerActiveColorKey)) {
        const cur = Math.max(0, parseInt(drawerColorQtyMap[drawerActiveColorKey] || '0', 10) || 0);
        let next = cur;
        if (delta > 0) {
            next = cur === 0 ? Math.max(minMoq, setStep) : (cur + setStep);
        } else {
            next = cur - setStep;
            if (next < 0) next = 0;
        }
        drawerColorQtyMap[drawerActiveColorKey] = next;
    } else {
        stepNewItemQty(delta);
    }
    validateAllStock();
    updateDrawerSummary();
}

function syncDrawerQtyFromMain() {
    updateDrawerSummary();
}

function syncMainQtyFromDrawer() {
    const dQty = document.getElementById('drawerQtyInput');
    const mainQty = document.getElementById('newItemQtyInput');
    if (!dQty || !mainQty) return;
    const v = Math.max(0, parseInt(dQty.value || '0', 10) || 0);
    if (drawerActiveColorKey !== '' && Object.prototype.hasOwnProperty.call(drawerColorQtyMap, drawerActiveColorKey)) {
        drawerColorQtyMap[drawerActiveColorKey] = v;
    } else {
        mainQty.value = String(v);
    }
    validateAllStock();
    updateDrawerSummary();
}

function openAddVariantDrawer(p) {
    const bd = document.getElementById('addVariantDrawerBackdrop');
    const dr = document.getElementById('addVariantDrawer');
    if (!bd || !dr) return;

    const thumb = document.getElementById('drawerProdThumb');
    if (thumb) {
        thumb.innerHTML = p.image_url
            ? '<img src="' + escapeTextHtml(p.image_url) + '" alt="' + escapeTextHtml(p.name) + '" style="width:48px;height:48px;object-fit:cover;display:block;">'
            : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
    }
    const nameEl = document.getElementById('drawerProdName');
    if (nameEl) nameEl.textContent = p.name || 'Product';
    const metaEl = document.getElementById('drawerProdMeta');
    if (metaEl) metaEl.textContent = [p.sku || '', '₹' + Math.round(p.price || 0) + '/pc'].filter(Boolean).join(' • ');

    updateDrawerSummary();

    document.body.style.overflow = 'hidden';
    bd.style.display = 'block';
    requestAnimationFrame(() => {
        bd.style.opacity = '1';
        dr.style.transform = 'translateX(0)';
    });
}

function closeAddVariantDrawer() {
    const bd = document.getElementById('addVariantDrawerBackdrop');
    const dr = document.getElementById('addVariantDrawer');
    document.body.style.overflow = '';
    if (!bd || !dr) return;
    bd.style.opacity = '0';
    dr.style.transform = 'translateX(100%)';
    setTimeout(() => { bd.style.display = 'none'; }, 260);
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const bd = document.getElementById('addVariantDrawerBackdrop');
        if (bd && bd.style.display === 'block') closeAddVariantDrawer();
    }
});

function renderVariantPicker(p) {
    const moqBar = document.getElementById('selectedMoqBar');
    const cWrap = document.getElementById('selectedColorWrap');
    const cTitle = document.getElementById('selectedColorTitle');
    const cBox = document.getElementById('selectedColorChips');
    const cInput = document.getElementById('selectedColorInput');
    const sWrap = document.getElementById('selectedSizeWrap');
    const sBox = document.getElementById('selectedSizeChips');
    const sInput = document.getElementById('selectedSizeInput');
    if (!cWrap || !cBox || !cInput || !sWrap || !sBox || !sInput) return;

    const minQty = Math.max(1, parseInt(p?.min_qty || '1', 10) || 1);
    const perSet = Math.max(1, parseInt(p?.pieces_per_set || '1', 10) || 1);
    const colorMode = String(p?.color_mode || 'optional');
    const minColors = parseInt(p?.min_colors || '0', 10) || 0;

    if (moqBar) {
        const badges = [];
        badges.push('<span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:2px;background:#FEF3C7;color:#B45309;border:1px solid #F59E0B;">MOQ: ' + minQty + ' pcs</span>');
        if (perSet > 1) {
            badges.push('<span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:2px;background:#EFF6FF;color:#1D4ED8;border:1px solid #93C5FD;">Set: ' + perSet + ' pcs/set (Step ±' + perSet + ')</span>');
        }
        if (p?.stock_type === 'forward' && p?.forward_delivery_days) {
            badges.push('<span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:2px;background:#FFFBEB;color:#B45309;border:1px solid #F59E0B;">Delivery: ' + escapeTextHtml(p.forward_delivery_days) + ' Days</span>');
        }
        if (p?.stock_type === 'forward' && p?.forward_status) {
            badges.push('<span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:2px;background:#EEF2FF;color:#4338CA;border:1px solid #C7D2FE;">' + escapeTextHtml(String(p.forward_status).replace(/_/g, ' ').toUpperCase()) + '</span>');
        }
        if (colorMode === 'all_compulsory') {
            badges.push('<span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:2px;background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;">All colors compulsory</span>');
        } else if (minColors > 0) {
            badges.push('<span style="font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:2px;background:#F1F5F9;color:#334155;border:1px solid #CBD5E1;">Min ' + minColors + ' color(s)</span>');
        }
        moqBar.innerHTML = badges.join('');
    }

    const variants = Array.isArray(p?.color_variants) ? p.color_variants : [];
    const groupedMap = {};
    variants.forEach((v) => {
        const g = String(v?.group || '').trim();
        if (g) {
            if (!groupedMap[g]) groupedMap[g] = [];
            groupedMap[g].push(v);
        }
    });
    const groupNames = Object.keys(groupedMap);

    const colors = variants.length > 0
        ? variants.map((v) => v.name).filter(Boolean)
        : (Array.isArray(p?.colors) && p.colors.length ? p.colors : parseProductColors(p?.color));

    let sizes = [];
    if (p?.size_ratios && typeof p.size_ratios === 'object' && !Array.isArray(p.size_ratios)) {
        sizes = Object.keys(p.size_ratios);
    } else if (Array.isArray(p?.size_ratios) && p.size_ratios.length) {
        sizes = p.size_ratios.map((x) => (typeof x === 'object' ? (x.size || x.name || '') : String(x))).filter(Boolean);
    }
    if (!sizes.length) {
        sizes = parseProductSizes(p?.size);
    }

    cBox.innerHTML = '';
    sBox.innerHTML = '';
    cInput.value = '';
    sInput.value = '';
    drawerColorQtyMap = {};
    drawerActiveColorKey = '';

    const setActiveChipStyle = (container, activeBtn) => {
        container.querySelectorAll('button').forEach((b) => {
            const isActive = b === activeBtn;
            b.style.borderColor = isActive ? '#2563EB' : '#CBD5E1';
            b.style.background = isActive ? '#EFF6FF' : '#FFFFFF';
            b.style.color = isActive ? '#1D4ED8' : '#0F172A';
            b.style.boxShadow = isActive ? '0 0 0 1px #2563EB' : 'none';
        });
    };

    if (groupNames.length > 0) {
        cWrap.style.display = 'block';
        if (cTitle) cTitle.textContent = 'Select Color Combo';
        groupNames.forEach((gName, idx) => {
            const members = groupedMap[gName];
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;color:#0F172A;font-size:11.5px;font-weight:700;cursor:pointer;';
            const swatches = document.createElement('span');
            swatches.style.cssText = 'display:inline-flex;align-items:center;gap:3px;';
            members.slice(0, 5).forEach((m) => {
                const code = String(m.code || '');
                if (/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/.test(code)) {
                    const sw = document.createElement('span');
                    sw.style.cssText = 'width:11px;height:11px;border-radius:2px;border:1px solid rgba(15,23,42,0.22);display:inline-block;background:' + code + ';';
                    swatches.appendChild(sw);
                }
            });
            if (swatches.childElementCount > 0) btn.appendChild(swatches);
            const lbl = document.createElement('span');
            lbl.textContent = gName + ' (' + members.length + ')';
            btn.appendChild(lbl);
            const comboKey = gName + ' (' + members.map((m) => m.name).join(', ') + ')';
            drawerColorQtyMap[comboKey] = 0;
            btn.setAttribute('data-color-key', comboKey);
            btn.onclick = () => {
                drawerActiveColorKey = comboKey;
                cInput.value = comboKey;
                setActiveChipStyle(cBox, btn);
                updateDrawerSummary();
            };
            cBox.appendChild(btn);
            if (idx === 0) {
                drawerActiveColorKey = comboKey;
                cInput.value = comboKey;
                setActiveChipStyle(cBox, btn);
            }
        });
    } else if (colors.length > 0) {
        cWrap.style.display = 'block';
        if (cTitle) cTitle.textContent = 'Select Color';
        colors.forEach((clr, idx) => {
            const isHex = /^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/.test(clr);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:4px 9px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;color:#0F172A;font-size:11.5px;font-weight:700;cursor:pointer;';
            if (isHex) {
                const sw = document.createElement('span');
                sw.style.cssText = 'width:14px;height:14px;border-radius:2px;border:1px solid rgba(15,23,42,0.22);display:inline-block;flex-shrink:0;background:' + clr + ';';
                btn.appendChild(sw);
                btn.title = clr;
                const lbl = document.createElement('span');
                lbl.textContent = clr;
                btn.appendChild(lbl);
            } else {
                btn.textContent = clr;
            }
            drawerColorQtyMap[clr] = 0;
            btn.setAttribute('data-color-key', clr);
            btn.onclick = () => {
                drawerActiveColorKey = clr;
                cInput.value = clr;
                setActiveChipStyle(cBox, btn);
                updateDrawerSummary();
            };
            cBox.appendChild(btn);
            if (idx === 0) {
                drawerActiveColorKey = clr;
                cInput.value = clr;
                setActiveChipStyle(cBox, btn);
            }
        });
    } else {
        cWrap.style.display = 'none';
    }

    if (sizes.length > 0) {
        sWrap.style.display = 'block';
        sizes.forEach((sz, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.style.cssText = 'min-width:38px;padding:4px 10px;border-radius:2px;border:1px solid #CBD5E1;background:#FFFFFF;color:#0F172A;font-size:11.5px;font-weight:700;cursor:pointer;';
            btn.textContent = sz;
            btn.onclick = () => {
                sInput.value = sz;
                setActiveChipStyle(sBox, btn);
            };
            sBox.appendChild(btn);
            if (idx === 0) {
                sInput.value = sz;
                setActiveChipStyle(sBox, btn);
            }
        });
    } else {
        sWrap.style.display = 'none';
    }

    openAddVariantDrawer(p);
}

function selectCatalogProduct(p) {
    selectedCatalogProduct = p;
    document.getElementById('newItemIdInput').value = p.id;
    document.getElementById('productSearchInput').value = p.name + (p.sku ? ' (' + p.sku + ')' : '');
    document.getElementById('clearSelectedProductBtn').style.display = 'block';
    document.getElementById('productSearchDropdown').style.display = 'none';

    const qtyInput = document.getElementById('newItemQtyInput');
    const minMoq = Math.max(1, parseInt(p.min_qty || '1', 10) || 1);
    qtyInput.value = '0';
    qtyInput.min = String(minMoq);
    validateAllStock();

    renderVariantPicker(p);
}

function clearSelectedProduct() {
    selectedCatalogProduct = null;
    document.getElementById('newItemIdInput').value = '';
    document.getElementById('productSearchInput').value = '';
    document.getElementById('newItemQtyInput').value = '';
    document.getElementById('clearSelectedProductBtn').style.display = 'none';
    document.getElementById('selectedProductHint').style.display = 'none';
    document.getElementById('newItemStockHint').textContent = '';
    closeAddVariantDrawer();
    const cInput = document.getElementById('selectedColorInput');
    const sInput = document.getElementById('selectedSizeInput');
    if (cInput) cInput.value = '';
    if (sInput) sInput.value = '';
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

function updatePurchaseItemsBadge() {
    const badge = document.getElementById('purchaseItemsCountBadge');
    if (!badge) return;
    let skus = 0;
    let pcs = 0;
    document.querySelectorAll('#purchaseItemsTbody tr[data-item-row-id]').forEach((tr) => {
        if (tr.style.display === 'none') return;
        const qtyInp = tr.querySelector('.existing-item-qty');
        const q = Math.max(0, parseInt(qtyInp?.value || '0', 10) || 0);
        if (q > 0) {
            skus += 1;
            pcs += q;
        }
    });
    badge.textContent = skus + ' SKUs • ' + pcs + ' pcs';
}

let adjVarRowId = null;
let adjVarLines = [];
let adjVarStep = 1;

function parseBreakdownLinePcs(line) {
    const m = String(line || '').match(/(\d+)\s*pcs\s*$/i);
    return m ? (parseInt(m[1], 10) || 0) : 0;
}

function replaceBreakdownLinePcs(line, newPcs) {
    const s = String(line || '').trim();
    if (/(\d+)\s*pcs\s*$/i.test(s)) {
        return s.replace(/(\d+)\s*pcs\s*$/i, newPcs + ' pcs');
    }
    return s + ' | ' + newPcs + ' pcs';
}

function openAdjustVariantModal(rowId, mode) {
    const tr = document.querySelector('tr[data-item-row-id="' + rowId + '"]');
    if (!tr) return;
    let lines = [];
    try { lines = JSON.parse(tr.getAttribute('data-breakdowns') || '[]'); } catch (_) { lines = []; }
    if (!Array.isArray(lines) || !lines.length) return;

    adjVarRowId = rowId;
    adjVarStep = Math.max(1, parseInt(tr.getAttribute('data-set-step') || '1', 10) || 1);
    adjVarLines = lines.map((raw) => ({
        raw: String(raw),
        pcs: Math.max(0, parseBreakdownLinePcs(raw)),
    }));

    const itemName = tr.getAttribute('data-item-name') || 'Item';
    document.getElementById('adjVarTitle').textContent = 'Adjust Quantity — ' + itemName;
    document.getElementById('adjVarSubtitle').textContent = mode === 'dec'
        ? 'Choose which combo / size to reduce or remove'
        : 'Choose which combo / size to increase or adjust';

    renderAdjustVariantList();
    document.getElementById('adjustVariantModalBackdrop').style.display = 'flex';
}

function closeAdjustVariantModal() {
    document.getElementById('adjustVariantModalBackdrop').style.display = 'none';
    adjVarRowId = null;
    adjVarLines = [];
}

function renderAdjustVariantList() {
    const box = document.getElementById('adjVarList');
    const totalEl = document.getElementById('adjVarTotalPcs');
    if (!box) return;
    box.innerHTML = '';

    let total = 0;
    adjVarLines.forEach((entry, idx) => {
        total += Math.max(0, entry.pcs);
        const segs = entry.raw.split('|').map((s) => s.trim()).filter(Boolean);
        const label = segs.length > 1 ? segs.slice(1, Math.max(2, segs.length - 1)).join(' • ') : entry.raw;

        const card = document.createElement('div');
        card.style.cssText = 'border:1px solid ' + (entry.pcs <= 0 ? '#FCA5A5' : '#CBD5E1') + ';background:' + (entry.pcs <= 0 ? '#FEF2F2' : '#FFFFFF') + ';border-radius:2px;padding:9px 10px;display:flex;align-items:center;justify-content:space-between;gap:10px;';

        const info = document.createElement('div');
        info.style.cssText = 'min-width:0;flex:1;';
        const title = document.createElement('div');
        title.style.cssText = 'font-size:12px;font-weight:700;color:' + (entry.pcs <= 0 ? '#991B1B' : '#0F172A') + ';';
        title.textContent = label || entry.raw;
        info.appendChild(title);
        if (entry.pcs <= 0) {
            const sub = document.createElement('div');
            sub.style.cssText = 'font-size:10.5px;color:#DC2626;font-weight:700;margin-top:2px;';
            sub.textContent = 'Will be removed';
            info.appendChild(sub);
        }

        const ctrl = document.createElement('div');
        ctrl.style.cssText = 'display:flex;align-items:center;gap:6px;flex-shrink:0;';

        const stepWrap = document.createElement('div');
        stepWrap.style.cssText = 'display:inline-flex;align-items:center;border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;background:#FFFFFF;';

        const decBtn = document.createElement('button');
        decBtn.type = 'button';
        decBtn.textContent = '−';
        decBtn.style.cssText = 'width:28px;height:30px;border:0;border-right:1px solid #CBD5E1;background:#F8FAFC;font-weight:800;cursor:pointer;';
        decBtn.onclick = () => { adjVarLines[idx].pcs = Math.max(0, adjVarLines[idx].pcs - adjVarStep); renderAdjustVariantList(); };

        const qtyVal = document.createElement('input');
        qtyVal.type = 'number';
        qtyVal.min = '0';
        qtyVal.value = String(entry.pcs);
        qtyVal.style.cssText = 'width:52px;height:30px;border:0;text-align:center;font-weight:700;font-size:12.5px;';
        qtyVal.oninput = () => {
            adjVarLines[idx].pcs = Math.max(0, parseInt(qtyVal.value || '0', 10) || 0);
            let t = 0;
            adjVarLines.forEach((x) => { t += Math.max(0, x.pcs); });
            if (totalEl) totalEl.textContent = String(t);
        };

        const incBtn = document.createElement('button');
        incBtn.type = 'button';
        incBtn.textContent = '+';
        incBtn.style.cssText = 'width:28px;height:30px;border:0;border-left:1px solid #CBD5E1;background:#F8FAFC;font-weight:800;cursor:pointer;';
        incBtn.onclick = () => { adjVarLines[idx].pcs = Math.max(0, adjVarLines[idx].pcs + adjVarStep); renderAdjustVariantList(); };

        stepWrap.appendChild(decBtn);
        stepWrap.appendChild(qtyVal);
        stepWrap.appendChild(incBtn);

        const rmBtn = document.createElement('button');
        rmBtn.type = 'button';
        rmBtn.title = 'Remove this combo/size';
        rmBtn.textContent = '✕';
        rmBtn.style.cssText = 'width:28px;height:30px;border-radius:2px;border:1px solid #FCA5A5;background:#FEF2F2;color:#DC2626;font-weight:800;cursor:pointer;';
        rmBtn.onclick = () => { adjVarLines[idx].pcs = 0; renderAdjustVariantList(); };

        ctrl.appendChild(stepWrap);
        ctrl.appendChild(rmBtn);

        card.appendChild(info);
        card.appendChild(ctrl);
        box.appendChild(card);
    });

    if (totalEl) totalEl.textContent = String(total);
}

function syncAllBreakdownsHiddenInput() {
    const input = document.getElementById('comboBreakdownNotesInput');
    if (!input) return;
    const allLines = [];
    document.querySelectorAll('#purchaseItemsTbody tr[data-item-row-id]').forEach((tr) => {
        if (tr.style.display === 'none') return;
        let lines = [];
        try { lines = JSON.parse(tr.getAttribute('data-breakdowns') || '[]'); } catch (_) { lines = []; }
        lines.forEach((ln) => {
            const clean = String(ln || '').trim();
            if (clean) allLines.push('• ' + clean);
        });
    });
    input.value = allLines.length > 0 ? ("[Combo & Size Breakdown]\n" + allLines.join("\n")) : '';
}

function toggleRowBreakdowns(rowId, btn) {
    const wrap = document.getElementById('rowBreakdownsWrap-' + rowId);
    if (!wrap) return;
    const isOpen = wrap.classList.contains('is-open');
    const arrow = btn ? btn.querySelector('.bd-toggle-arrow') : null;
    if (isOpen) {
        wrap.style.maxHeight = wrap.scrollHeight + 'px';
        requestAnimationFrame(() => {
            wrap.classList.remove('is-open');
            wrap.style.maxHeight = '0px';
        });
        if (arrow) arrow.classList.remove('is-open');
    } else {
        wrap.classList.add('is-open');
        wrap.style.maxHeight = (wrap.scrollHeight + 16) + 'px';
        if (arrow) arrow.classList.add('is-open');
    }
}

function renderRowBreakdownCards(rowId, itemName, lines) {
    let wrap = document.getElementById('rowBreakdownsWrap-' + rowId);
    const tr = document.querySelector('tr[data-item-row-id="' + rowId + '"]');
    if (!tr) return;
    const safeList = Array.isArray(lines) ? lines : [];

    // Update toggle button count if present
    const toggleBtn = tr.querySelector('button[onclick*="toggleRowBreakdowns(' + rowId + '"]');
    if (toggleBtn) {
        const labelSpan = toggleBtn.querySelector('span:first-child');
        if (labelSpan) labelSpan.textContent = 'Details (' + safeList.length + ')';
        toggleBtn.style.display = safeList.length ? 'inline-flex' : 'none';
    }

    if (!wrap) {
        const textContainer = tr.querySelector('td:first-child div[style*="min-width:0"]');
        if (!textContainer) return;
        wrap = document.createElement('div');
        wrap.id = 'rowBreakdownsWrap-' + rowId;
        wrap.className = 'row-bd-collapse is-open';
        textContainer.appendChild(wrap);
    }
    wrap.innerHTML = '';
    if (!safeList.length) {
        wrap.classList.remove('is-open');
        wrap.style.maxHeight = '0px';
        return;
    }
    const namePrefixRe = itemName
        ? new RegExp('^' + String(itemName).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*\\|\\s*', 'i')
        : null;

    safeList.forEach((bd) => {
        const bdText = namePrefixRe ? String(bd).replace(namePrefixRe, '').trim() : String(bd).trim();
        const segs = bdText.split('|').map((s) => s.trim()).filter(Boolean);
        const comboSeg = segs[0] || '';
        const totalSeg = segs.length > 1 ? segs[segs.length - 1] : '';
        const sizeSeg = segs.length > 2 ? segs.slice(1, segs.length - 2).join(' • ') : '';

        const chip = document.createElement('div');
        chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;font-size:10.5px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:2px;padding:3px 7px;max-width:100%;';

        const cSpan = document.createElement('span');
        cSpan.style.cssText = 'font-weight:700;color:#059669;';
        cSpan.textContent = comboSeg;
        chip.appendChild(cSpan);

        if (sizeSeg) {
            const sep1 = document.createElement('span');
            sep1.style.color = '#64748B';
            sep1.textContent = '|';
            chip.appendChild(sep1);
            const szSpan = document.createElement('span');
            szSpan.style.cssText = 'font-weight:600;color:#334155;';
            szSpan.textContent = sizeSeg;
            chip.appendChild(szSpan);
        }
        if (totalSeg) {
            const sep2 = document.createElement('span');
            sep2.style.color = '#64748B';
            sep2.textContent = '|';
            chip.appendChild(sep2);
            const totSpan = document.createElement('span');
            totSpan.style.cssText = 'font-weight:800;color:#1D4ED8;';
            totSpan.textContent = totalSeg;
            chip.appendChild(totSpan);
        }
        wrap.appendChild(chip);
    });
    if (wrap.classList.contains('is-open')) {
        wrap.style.maxHeight = (wrap.scrollHeight + 16) + 'px';
    }
}

function applyAdjustVariantChanges() {
    if (adjVarRowId === null) return;
    const rowId = adjVarRowId;
    const tr = document.querySelector('tr[data-item-row-id="' + rowId + '"]');
    const qtyInp = document.querySelector('.existing-item-qty[data-row-id="' + rowId + '"]');
    if (!tr || !qtyInp) { closeAdjustVariantModal(); return; }

    const kept = [];
    let newTotal = 0;
    adjVarLines.forEach((entry) => {
        if (entry.pcs > 0) {
            kept.push(replaceBreakdownLinePcs(entry.raw, entry.pcs));
            newTotal += entry.pcs;
        }
    });

    tr.setAttribute('data-breakdowns', JSON.stringify(kept));
    tr.setAttribute('data-has-breakdown', kept.length > 0 ? '1' : '0');
    qtyInp.value = String(newTotal);

    renderRowBreakdownCards(rowId, tr.getAttribute('data-item-name') || '', kept);

    if (newTotal <= 0) {
        tr.style.display = 'none';
    }

    syncAllBreakdownsHiddenInput();
    recalcRowTotal(rowId);
    validateAllStock();
    updatePurchaseItemsBadge();
    closeAdjustVariantModal();
    showPurchaseToast('success', 'Quantity Updated', 'Updated to ' + newTotal + ' pcs. Click Save Changes to persist.');
}

function stepPurchaseItemQty(rowId, delta) {
    const tr = document.querySelector('tr[data-item-row-id="' + rowId + '"]');
    if (tr && tr.getAttribute('data-has-breakdown') === '1') {
        openAdjustVariantModal(rowId, delta < 0 ? 'dec' : 'inc');
        return;
    }
    const qtyInp = document.querySelector('.existing-item-qty[data-row-id="' + rowId + '"]');
    if (!qtyInp) return;
    const setStep = Math.max(1, parseInt(tr?.getAttribute('data-set-step') || '1', 10) || 1);
    const minMoq = Math.max(1, parseInt(tr?.getAttribute('data-min-qty') || '1', 10) || 1);
    const cur = Math.max(0, parseInt(qtyInp.value || '0', 10) || 0);
    let next = Math.max(0, cur + (delta * setStep));
    if (delta < 0 && next > 0 && next < minMoq) {
        next = minMoq;
        showPurchaseToast('warning', 'MOQ Limit', 'Minimum order quantity is ' + minMoq + ' pcs (use Delete icon to remove).');
    }
    const maxVal = qtyInp.getAttribute('max');
    if (!PURCHASE_STOCK_CREDITED && maxVal !== null && maxVal !== '' && delta > 0) {
        const maxNum = parseInt(maxVal, 10);
        if (!Number.isNaN(maxNum) && next > maxNum) {
            showPurchaseToast('warning', 'Stock Limit', 'Max available stock is ' + maxNum + ' pcs.');
            return;
        }
    }
    qtyInp.value = String(next);
    recalcRowTotal(rowId);
    validateAllStock();
    updatePurchaseItemsBadge();
}

let pendingDeleteItem = null;

function removePurchaseItemRow(rowId, itemName) {
    pendingDeleteItem = { rowId, itemName: itemName || 'this item' };
    const nameEl = document.getElementById('confirmDeleteItemName');
    if (nameEl) nameEl.textContent = pendingDeleteItem.itemName;
    const bd = document.getElementById('confirmDeleteItemBackdrop');
    if (bd) bd.style.display = 'flex';
}

function closeDeleteItemModal() {
    pendingDeleteItem = null;
    const bd = document.getElementById('confirmDeleteItemBackdrop');
    if (bd) bd.style.display = 'none';
}

function confirmRemovePurchaseItem() {
    if (!pendingDeleteItem) { closeDeleteItemModal(); return; }
    const { rowId, itemName } = pendingDeleteItem;
    const tr = document.querySelector('tr[data-item-row-id="' + rowId + '"]');
    const qtyInp = document.querySelector('.existing-item-qty[data-row-id="' + rowId + '"]');
    if (qtyInp) qtyInp.value = '0';
    if (tr) {
        tr.setAttribute('data-breakdowns', '[]');
        tr.setAttribute('data-has-breakdown', '0');
        tr.style.display = 'none';
    }
    syncAllBreakdownsHiddenInput();
    recalcRowTotal(rowId);
    validateAllStock();
    updatePurchaseItemsBadge();
    closeDeleteItemModal();
    showPurchaseToast('info', 'Item Marked for Removal', itemName + ' will be removed when you click Save Changes.');
}

function downloadEditPdfWithProgress(btn) {
    if (!btn || btn.dataset.downloading === '1') return;
    const url = btn.getAttribute('data-pdf-url') || '';
    const fileName = btn.getAttribute('data-pdf-name') || 'Purchase_Order.pdf';
    if (!url) return;

    const originalHtml = btn.innerHTML;
    btn.dataset.downloading = '1';
    btn.disabled = true;
    btn.style.cursor = 'wait';

    let fakePct = 8;
    const renderPct = (pct) => {
        const safe = Math.max(1, Math.min(100, Math.round(pct)));
        btn.textContent = 'Downloading ' + safe + '%';
    };
    renderPct(fakePct);

    const fakeTimer = setInterval(() => {
        if (fakePct < 88) {
            fakePct += (fakePct < 50 ? 11 : 5);
            renderPct(fakePct);
        }
    }, 180);

    const restore = () => {
        clearInterval(fakeTimer);
        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.disabled = false;
            btn.style.cursor = 'pointer';
            delete btn.dataset.downloading;
        }, 450);
    };

    const xhr = new XMLHttpRequest();
    xhr.open('GET', url, true);
    xhr.responseType = 'blob';
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.onprogress = function (e) {
        if (e.lengthComputable && e.total > 0) {
            clearInterval(fakeTimer);
            renderPct((e.loaded / e.total) * 100);
        }
    };

    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            clearInterval(fakeTimer);
            renderPct(100);
            const blobUrl = URL.createObjectURL(xhr.response);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 2500);
            showPurchaseToast('success', 'PDF Downloaded', fileName + ' downloaded (100%).');
        } else {
            showPurchaseToast('error', 'Download Failed', 'HTTP ' + xhr.status);
        }
        restore();
    };

    xhr.onerror = function () {
        showPurchaseToast('error', 'Network Error', 'Failed to download PDF.');
        restore();
    };

    xhr.send();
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
