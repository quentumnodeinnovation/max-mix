@extends('layouts.app')

@section('title', 'Distributor Purchases')
@section('breadcrumb', 'Management / Order / Distributor Purchases')
@section('page_title', 'Distributor Purchases')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Purchases Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Distributor Purchases</h1>
            </div>
            <div class="profile-toolbar-right">
                <form method="GET" action="{{ route('purchases.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search PO, Bill, Distributor..." class="form-control" style="height:34px;font-size:12.5px;min-width:175px;">
                    <select name="order_type" class="filter-select" style="height:34px;font-size:12.5px;">
                        <option value="all" {{ ($orderType ?? 'all') === 'all' ? 'selected' : '' }}>All Order Types</option>
                        <option value="ready" {{ ($orderType ?? 'all') === 'ready' ? 'selected' : '' }}>Ready Stock</option>
                        <option value="forward" {{ ($orderType ?? 'all') === 'forward' ? 'selected' : '' }}>Forward Order</option>
                    </select>
                    <select name="distributor_id" class="filter-select" style="height:34px;font-size:12.5px;min-width:165px;">
                        <option value="0">All Distributors</option>
                        @foreach ($distributors as $dist)
                            <option value="{{ $dist->id }}" {{ ($distributorId ?? 0) === $dist->id ? 'selected' : '' }}>
                                {{ $dist->name }}{{ $dist->distributor_code ? ' (' . $dist->distributor_code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" title="From Date" class="form-control" style="height:34px;font-size:12px;width:132px;">
                    <span style="font-size:11.5px;color:#64748B;font-weight:700;">to</span>
                    <input type="date" name="to_date" value="{{ $toDate ?? '' }}" title="To Date" class="form-control" style="height:34px;font-size:12px;width:132px;">
                    <select name="status" class="filter-select" style="height:34px;font-size:12.5px;">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                        @foreach (['pending', 'approved', 'packing', 'dispatched', 'delivered', 'hold', 'cancelled'] as $st)
                            <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                    @if ($search || ($status && $status !== 'all') || (($orderType ?? 'all') !== 'all') || ($distributorId ?? 0) > 0 || !empty($fromDate) || !empty($toDate))
                        <a href="{{ route('purchases.index') }}" class="btn btn-outline btn-sm">Reset</a>
                    @endif
                </form>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:18px;">
    @if (session('success'))
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:12px 16px;border-radius:10px;font-weight:600;font-size:13.5px;">
            {{ session('success') }}
        </div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(170px, 1fr));gap:14px;">
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Total Purchases</div>
            <div style="font-size:22px;font-weight:800;color:#0F172A;margin-top:4px;">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Pending Approval</div>
            <div style="font-size:22px;font-weight:800;color:#D97706;margin-top:4px;">{{ number_format($stats['pending']) }}</div>
        </div>
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Approved / Active</div>
            <div style="font-size:22px;font-weight:800;color:#16A34A;margin-top:4px;">{{ number_format($stats['approved']) }}</div>
        </div>
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:14px;">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Edit Requests</div>
            <div style="font-size:22px;font-weight:800;color:#DC2626;margin-top:4px;">{{ number_format($stats['edit_requests']) }}</div>
        </div>
    </div>

    <!-- Enterprise Bordered Purchases Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:155px;">PO Number</th>
                        <th style="min-width:160px;">Distributor</th>
                        <th style="min-width:130px;">Items / Pcs</th>
                        <th style="min-width:110px;">Amount</th>
                        <th style="min-width:150px;">Status &amp; Remark</th>
                        <th style="min-width:110px;">Date</th>
                        <th style="text-align:right;min-width:185px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="purchasesTableBody">
                    @include('purchases._rows', ['purchases' => $purchases])
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar">
            <div class="table-footer-status">
                Showing <strong id="purchasesLoadedCount">{{ $purchases->count() }}</strong> of <strong>{{ $purchases->total() }}</strong> orders
            </div>

            <div class="table-preload-container" id="purchasesPreloadControls">
                <div id="purchasesPreloadSpinner" class="preload-spinner-wrap" style="display:none;">
                    <div class="preload-spinner-ring"></div>
                    <span>Preloading next 20 orders...</span>
                </div>
            </div>

            <div id="purchasesAllLoadedMsg" class="table-all-loaded-msg" style="{{ $purchases->hasMorePages() ? 'display:none;' : 'display:flex;' }}">
                <span>&bull; All {{ $purchases->total() }} orders loaded &bull;</span>
            </div>
        </div>

        <div id="purchasesScrollSentinel" style="height:10px;width:100%;"></div>
    </div>
</div>

<!-- Animated Shipping Modal -->
<div id="shippingModalBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeShippingModal();">
    <div class="action-modal-card" style="max-width:560px;" role="dialog" aria-modal="true" aria-labelledby="shipModalTitle">
        <button type="button" class="action-modal-close" onclick="closeShippingModal()" aria-label="Close shipping modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <form id="shippingModalForm" method="POST" action="">
            @csrf
            @method('PATCH')
            <div style="padding:22px 24px 16px;border-bottom:1px solid #F1F5F9;display:flex;align-items:center;gap:14px;">
                <div style="width:46px;height:46px;border-radius:14px;background:#E0F2FE;color:#0284C7;display:grid;place-items:center;flex-shrink:0;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <div>
                    <h2 id="shipModalTitle" style="margin:0;font-size:17px;font-weight:800;color:#0F172A;">Shipping &amp; Dispatch</h2>
                    <div id="shipModalSubtitle" style="font-size:12.5px;color:#64748B;margin-top:2px;">PO • Distributor</div>
                </div>
            </div>
            <div style="padding:18px 24px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div style="grid-column:1 / -1;">
                    <label style="font-size:12px;font-weight:700;color:#334155;display:block;margin-bottom:4px;">Shipping Status *</label>
                    <select name="status" id="shipStatusSelect" class="form-control" style="width:100%;" onchange="toggleShipRemark()">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="packing">Packing</option>
                        <option value="dispatched">Dispatched</option>
                        <option value="delivered">Delivered (Credit Stock)</option>
                        <option value="hold">Hold</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Courier / Transport</label>
                    <input type="text" name="courier_name" id="shipCourierInput" class="form-control" placeholder="e.g. V-Trans, BlueDart" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">L/R / Tracking No.</label>
                    <input type="text" name="lr_number" id="shipLrInput" class="form-control" placeholder="e.g. LR-984521" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Expected Delivery</label>
                    <input type="date" name="expected_delivery_date" id="shipDateInput" class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Shipping Charge (₹)</label>
                    <input type="number" step="0.01" min="0" name="shipping_charge" id="shipChargeInput" class="form-control" style="width:100%;">
                </div>
                <div style="grid-column:1 / -1;">
                    <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Shipping Address</label>
                    <textarea name="shipping_address" id="shipAddressInput" rows="2" class="form-control" placeholder="Full delivery address, city, pincode..." style="width:100%;"></textarea>
                </div>
                <div id="shipRemarkWrap" style="grid-column:1 / -1;display:none;">
                    <label style="font-size:12px;font-weight:700;color:#DC2626;display:block;margin-bottom:4px;">Status Remark (Required for Hold / Delayed) *</label>
                    <textarea name="status_remark" id="shipRemarkInput" rows="2" class="form-control" placeholder="Enter reason..." style="width:100%;border-color:#FCA5A5;"></textarea>
                </div>
            </div>
            <div style="padding:14px 24px 20px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="closeShippingModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:#0284C7;border-color:#0284C7;display:inline-flex;align-items:center;gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Update Shipping</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Animated View Purchase Modal -->
<div id="viewPurchaseModalBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeViewPurchaseModal();">
    <div class="action-modal-card" style="max-width:680px;max-height:88vh;display:flex;flex-direction:column;" role="dialog" aria-modal="true" aria-labelledby="viewModalTitle">
        <button type="button" class="action-modal-close" onclick="closeViewPurchaseModal()" aria-label="Close view modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div style="padding:20px 24px 14px;border-bottom:1px solid #F1F5F9;display:flex;align-items:center;gap:14px;flex-shrink:0;">
            <div style="width:44px;height:44px;border-radius:12px;background:#F1F5F9;color:#0F172A;display:grid;place-items:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 id="viewModalTitle" style="margin:0;font-size:17px;font-weight:800;color:#0F172A;">Purchase Details</h2>
                    <span id="viewModalStatus" style="padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;">PENDING</span>
                </div>
                <div id="viewModalMeta" style="font-size:12px;color:#64748B;margin-top:2px;">Distributor • Date</div>
            </div>
        </div>
        <div style="padding:18px 24px;overflow-y:auto;display:flex;flex-direction:column;gap:14px;">
            <div id="viewModalRemarkWrap" style="display:none;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;border-radius:10px;padding:10px 12px;font-size:12.5px;font-weight:600;"></div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(190px, 1fr));gap:10px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:12px 14px;font-size:12.5px;">
                <div><span style="color:#64748B;font-weight:600;">Bill No:</span> <strong id="viewModalBill">—</strong></div>
                <div><span style="color:#64748B;font-weight:600;">Courier:</span> <strong id="viewModalCourier">—</strong></div>
                <div><span style="color:#64748B;font-weight:600;">L/R No:</span> <strong id="viewModalLr">—</strong></div>
                <div><span style="color:#64748B;font-weight:600;">Expected Delivery:</span> <strong id="viewModalEta">—</strong></div>
                <div style="grid-column:1 / -1;"><span style="color:#64748B;font-weight:600;">Shipping Address:</span> <strong id="viewModalAddress">—</strong></div>
                <div id="viewModalNotesWrap" style="grid-column:1 / -1;display:none;"><span style="color:#64748B;font-weight:600;">Notes:</span> <span id="viewModalNotes"></span></div>
            </div>

            <div style="border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">
                <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                    <thead>
                        <tr style="background:#F8FAFC;border-bottom:1px solid #E2E8F0;text-align:left;color:#475569;">
                            <th style="padding:9px 12px;">Product</th>
                            <th style="padding:9px 12px;text-align:right;">Qty</th>
                            <th style="padding:9px 12px;text-align:right;">Rate</th>
                            <th style="padding:9px 12px;text-align:right;">Total</th>
                        </tr>
                    </thead>
                    <tbody id="viewModalItemsBody"></tbody>
                </table>
            </div>

            <div style="display:flex;justify-content:flex-end;">
                <div style="min-width:230px;display:flex;flex-direction:column;gap:5px;font-size:12.5px;">
                    <div style="display:flex;justify-content:space-between;color:#475569;"><span>Subtotal</span><span id="viewModalSubtotal">₹0</span></div>
                    <div style="display:flex;justify-content:space-between;color:#475569;"><span>Discount</span><span id="viewModalDiscount">₹0</span></div>
                    <div style="display:flex;justify-content:space-between;color:#475569;"><span>Shipping</span><span id="viewModalShipping">₹0</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;color:#0F172A;border-top:1px solid #E2E8F0;padding-top:6px;margin-top:2px;">
                        <span>Grand Total</span><span id="viewModalTotal">₹0</span>
                    </div>
                </div>
            </div>
        </div>
        <div style="padding:12px 24px 18px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;flex-wrap:wrap;">
            <form id="viewModalCloneForm" method="POST" action="#" style="display:inline;" onsubmit="return confirm('Clone this purchase order into a new draft?');">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm" style="display:inline-flex;align-items:center;gap:5px;color:#475569;border-color:#CBD5E1;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    <span>Clone</span>
                </button>
            </form>
            <a id="viewModalPdfLink" href="#" class="btn btn-outline btn-sm" style="display:none;align-items:center;gap:5px;color:#16A34A;border-color:#86EFAC;">Download PDF</a>
            <a id="viewModalEditLink" href="#" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;">Edit Purchase</a>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeViewPurchaseModal()">Close</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleShipRemark() {
    const sel = document.getElementById('shipStatusSelect');
    const wrap = document.getElementById('shipRemarkWrap');
    const input = document.getElementById('shipRemarkInput');
    if (!sel || !wrap || !input) return;
    const needs = ['hold', 'cancelled', 'delayed'].includes(sel.value);
    wrap.style.display = needs ? 'block' : 'none';
    if (needs) input.setAttribute('required', 'required');
    else input.removeAttribute('required');
}

function openShippingModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-ship') || '{}');
    const backdrop = document.getElementById('shippingModalBackdrop');
    const form = document.getElementById('shippingModalForm');
    if (!backdrop || !form) return;

    form.action = data.action_url || '';
    document.getElementById('shipModalSubtitle').textContent = (data.purchase_number || 'PO') + ' • ' + (data.distributor_name || 'Distributor');
    document.getElementById('shipStatusSelect').value = data.status || 'dispatched';
    document.getElementById('shipCourierInput').value = data.courier_name || '';
    document.getElementById('shipLrInput').value = data.lr_number || '';
    document.getElementById('shipDateInput').value = data.expected_delivery_date || '';
    document.getElementById('shipChargeInput').value = data.shipping_charge ?? 0;
    document.getElementById('shipAddressInput').value = data.shipping_address || '';
    document.getElementById('shipRemarkInput').value = data.status_remark || '';
    toggleShipRemark();

    backdrop.classList.remove('is-closing');
    backdrop.style.display = 'flex';
    requestAnimationFrame(() => backdrop.classList.add('is-active'));
}

function closeShippingModal() {
    const backdrop = document.getElementById('shippingModalBackdrop');
    if (!backdrop) return;
    backdrop.classList.remove('is-active');
    backdrop.classList.add('is-closing');
    setTimeout(() => {
        backdrop.style.display = 'none';
        backdrop.classList.remove('is-closing');
    }, 220);
}

function openViewPurchaseModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-view') || '{}');
    const backdrop = document.getElementById('viewPurchaseModalBackdrop');
    if (!backdrop) return;

    document.getElementById('viewModalTitle').textContent = data.purchase_number || 'Purchase Details';
    const stEl = document.getElementById('viewModalStatus');
    stEl.textContent = data.status || 'PENDING';
    stEl.style.background = data.status_bg || '#FEF3C7';
    stEl.style.color = data.status_color || '#B45309';

    const distBits = [data.distributor_name || '—'];
    if (data.distributor_code) distBits.push(data.distributor_code);
    if (data.distributor_phone) distBits.push(data.distributor_phone);
    distBits.push(data.date || '—');
    document.getElementById('viewModalMeta').textContent = distBits.join(' • ');

    const remarkWrap = document.getElementById('viewModalRemarkWrap');
    if (data.status_remark) {
        remarkWrap.textContent = 'Remark: ' + data.status_remark;
        remarkWrap.style.display = 'block';
    } else {
        remarkWrap.style.display = 'none';
    }

    document.getElementById('viewModalBill').textContent = data.bill_number || '—';
    document.getElementById('viewModalCourier').textContent = data.courier_name || '—';
    document.getElementById('viewModalLr').textContent = data.lr_number || '—';
    document.getElementById('viewModalEta').textContent = data.expected_delivery_date || '—';
    document.getElementById('viewModalAddress').textContent = data.shipping_address || '—';

    const notesWrap = document.getElementById('viewModalNotesWrap');
    const rawNotes = String(data.notes || '');
    const comboBreakdownLines = [];
    let cleanUserNote = rawNotes;
    if (rawNotes.includes('[Combo & Size Breakdown]')) {
        const parts = rawNotes.split('[Combo & Size Breakdown]');
        cleanUserNote = (parts[0] || '').trim();
        const bdLines = (parts[1] || '').split(/\r?\n/);
        bdLines.forEach((l) => {
            const t = l.trim();
            if (t.startsWith('•')) {
                comboBreakdownLines.push(t.replace(/^•\s*/, '').trim());
            }
        });
    }
    if (cleanUserNote) {
        document.getElementById('viewModalNotes').textContent = cleanUserNote;
        notesWrap.style.display = 'block';
    } else {
        notesWrap.style.display = 'none';
    }

    const tbody = document.getElementById('viewModalItemsBody');
    tbody.innerHTML = '';
    const items = Array.isArray(data.items) ? data.items : [];
    if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="4" style="padding:14px;text-align:center;color:#64748B;">No items found.</td></tr>';
    } else {
        items.forEach((it) => {
            const tr = document.createElement('tr');
            tr.style.borderBottom = '1px solid #F1F5F9';

            const tdName = document.createElement('td');
            tdName.style.padding = '9px 12px';
            const rowWrap = document.createElement('div');
            rowWrap.style.display = 'flex';
            rowWrap.style.alignItems = 'center';
            rowWrap.style.gap = '10px';

            const thumb = document.createElement('div');
            thumb.style.cssText = 'width:40px;height:40px;border-radius:8px;background:#F1F5F9;border:1px solid #E2E8F0;overflow:hidden;display:grid;place-items:center;flex-shrink:0;';
            if (it.image_url) {
                const img = document.createElement('img');
                img.src = it.image_url;
                img.alt = it.name || 'Product';
                img.style.cssText = 'width:40px;height:40px;object-fit:cover;display:block;';
                thumb.appendChild(img);
            } else {
                thumb.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
            }

            const textWrap = document.createElement('div');
            const strong = document.createElement('strong');
            strong.textContent = it.name || 'Item';
            textWrap.appendChild(strong);
            if (it.sku) {
                const skuDiv = document.createElement('div');
                skuDiv.style.fontSize = '11px';
                skuDiv.style.color = '#64748B';
                skuDiv.textContent = it.sku;
                textWrap.appendChild(skuDiv);
            }
            const itemNameLower = String(it.name || '').trim().toLowerCase();
            const matchedBreakdowns = comboBreakdownLines.filter((line) =>
                itemNameLower && line.toLowerCase().startsWith(itemNameLower + ' |')
            );
            if (matchedBreakdowns.length > 0) {
                const bdWrap = document.createElement('div');
                bdWrap.style.cssText = 'margin-top:5px;display:flex;flex-direction:column;gap:4px;';
                matchedBreakdowns.forEach((bd) => {
                    const segs = bd.split('|').map((s) => s.trim()).filter(Boolean);
                    const detailSegs = segs.length > 1 ? segs.slice(1) : segs;
                    const comboSeg = detailSegs[0] || '';
                    const totalSeg = detailSegs.length > 1 ? detailSegs[detailSegs.length - 1] : '';
                    const sizeSeg = detailSegs.length > 2 ? detailSegs.slice(1, detailSegs.length - 1).join(' • ') : '';

                    const card = document.createElement('div');
                    card.style.cssText = 'font-size:11px;background:#F8FAFC;border:1px solid #CBD5E1;border-radius:7px;padding:5px 8px;';

                    const topRow = document.createElement('div');
                    topRow.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:8px;';

                    const comboBadge = document.createElement('span');
                    comboBadge.style.cssText = 'font-weight:700;color:#059669;background:#ECFDF5;padding:1px 6px;border-radius:999px;';
                    comboBadge.textContent = comboSeg;
                    topRow.appendChild(comboBadge);

                    if (totalSeg) {
                        const totSpan = document.createElement('span');
                        totSpan.style.cssText = 'font-weight:800;color:#1D4ED8;';
                        totSpan.textContent = totalSeg;
                        topRow.appendChild(totSpan);
                    }
                    card.appendChild(topRow);

                    if (sizeSeg) {
                        const sizeDiv = document.createElement('div');
                        sizeDiv.style.cssText = 'margin-top:3px;font-weight:600;color:#334155;';
                        sizeDiv.textContent = sizeSeg;
                        card.appendChild(sizeDiv);
                    }
                    bdWrap.appendChild(card);
                });
                textWrap.appendChild(bdWrap);
            }

            rowWrap.appendChild(thumb);
            rowWrap.appendChild(textWrap);
            tdName.appendChild(rowWrap);

            const tdQty = document.createElement('td');
            tdQty.style.padding = '9px 12px';
            tdQty.style.textAlign = 'right';
            tdQty.textContent = String(it.qty ?? 0);

            const tdRate = document.createElement('td');
            tdRate.style.padding = '9px 12px';
            tdRate.style.textAlign = 'right';
            tdRate.textContent = '₹' + Number(it.unit_price || 0).toFixed(0);

            const tdTotal = document.createElement('td');
            tdTotal.style.padding = '9px 12px';
            tdTotal.style.textAlign = 'right';
            tdTotal.style.fontWeight = '700';
            tdTotal.textContent = '₹' + Number(it.line_total || 0).toFixed(0);

            tr.appendChild(tdName);
            tr.appendChild(tdQty);
            tr.appendChild(tdRate);
            tr.appendChild(tdTotal);
            tbody.appendChild(tr);
        });
    }

    document.getElementById('viewModalSubtotal').textContent = '₹' + Number(data.subtotal || 0).toFixed(0);
    document.getElementById('viewModalDiscount').textContent = '₹' + Number(data.discount || 0).toFixed(0);
    document.getElementById('viewModalShipping').textContent = '₹' + Number(data.shipping_charge || 0).toFixed(0);
    document.getElementById('viewModalTotal').textContent = '₹' + Number(data.total_amount || 0).toFixed(0);

    document.getElementById('viewModalEditLink').href = data.edit_url || '#';
    const cloneForm = document.getElementById('viewModalCloneForm');
    if (cloneForm) cloneForm.action = data.clone_url || '#';
    const pdfLink = document.getElementById('viewModalPdfLink');
    if (data.pdf_url) {
        pdfLink.href = data.pdf_url;
        pdfLink.style.display = 'inline-flex';
    } else {
        pdfLink.style.display = 'none';
    }

    backdrop.classList.remove('is-closing');
    backdrop.style.display = 'flex';
    requestAnimationFrame(() => backdrop.classList.add('is-active'));
}

function closeViewPurchaseModal() {
    const backdrop = document.getElementById('viewPurchaseModalBackdrop');
    if (!backdrop) return;
    backdrop.classList.remove('is-active');
    backdrop.classList.add('is-closing');
    setTimeout(() => {
        backdrop.style.display = 'none';
        backdrop.classList.remove('is-closing');
    }, 220);
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const shipBackdrop = document.getElementById('shippingModalBackdrop');
        if (shipBackdrop && shipBackdrop.style.display === 'flex') closeShippingModal();
        const viewBackdrop = document.getElementById('viewPurchaseModalBackdrop');
        if (viewBackdrop && viewBackdrop.style.display === 'flex') closeViewPurchaseModal();
    }
});

// Infinite scroll (20 orders per batch, matching Product List & Distributor Sales List)
document.addEventListener('DOMContentLoaded', function () {
    let purCurrentPage = {{ (int) $purchases->currentPage() }};
    let purHasMore = {{ $purchases->hasMorePages() ? 'true' : 'false' }};
    let purIsLoading = false;
    const purTbody = document.getElementById('purchasesTableBody');
    const purLoadedCount = document.getElementById('purchasesLoadedCount');
    const purSpinner = document.getElementById('purchasesPreloadSpinner');
    const purAllLoaded = document.getElementById('purchasesAllLoadedMsg');
    const purSentinel = document.getElementById('purchasesScrollSentinel');

    const loadNextPurchasesBatch = async () => {
        if (!purHasMore || purIsLoading || !purTbody) return;
        purIsLoading = true;
        if (purSpinner) purSpinner.style.display = 'inline-flex';

        const url = new URL(window.location.href);
        url.searchParams.set('page', String(purCurrentPage + 1));

        try {
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            if (!response.ok) throw new Error('Network error');
            const data = await response.json();
            if (data.html) {
                const temp = document.createElement('tbody');
                temp.innerHTML = data.html;
                Array.from(temp.querySelectorAll('tr')).forEach((row) => {
                    row.classList.add('just-loaded');
                    purTbody.appendChild(row);
                });
                purCurrentPage = data.current_page;
                purHasMore = !!data.has_more;
                if (purLoadedCount) {
                    purLoadedCount.textContent = purTbody.querySelectorAll('tr.purchase-table-row').length;
                }
                if (!purHasMore && purAllLoaded) {
                    purAllLoaded.style.display = 'flex';
                }
            }
        } catch (err) {
            console.error('Failed to preload purchases:', err);
        } finally {
            purIsLoading = false;
            if (purSpinner) purSpinner.style.display = 'none';
        }
    };

    if ('IntersectionObserver' in window && purSentinel) {
        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && purHasMore && !purIsLoading) {
                loadNextPurchasesBatch();
            }
        }, { root: null, rootMargin: '250px', threshold: 0.1 });
        observer.observe(purSentinel);
    }
});
</script>
@endpush
