@extends('layouts.app')

@section('title', ucfirst($module) . ' Status Master')
@section('breadcrumb', 'Status Master / ' . ucfirst($module))
@section('page_title', ucfirst($module) . ' Status Master')

@push('styles')
<style>
    .sm-sharp,
    .sm-sharp .card,
    .sm-sharp .enterprise-table-card,
    .sm-sharp .table-wrap-bordered,
    .sm-sharp .table-action-btn,
    .action-modal-card,
    .sm-sharp .form-control,
    .sm-sharp .btn,
    .sm-sharp input,
    .sm-sharp select,
    .sm-sharp button {
        border-radius: 2px !important;
    }
    .sm-form-label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 5px;
    }
    .sm-input {
        width: 100%;
        height: 38px;
        padding: 6px 10px;
        border: 1px solid #CBD5E1;
        border-radius: 2px !important;
        background: #FFFFFF;
        font-size: 13px;
        color: #0F172A;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sm-input:focus {
        outline: none;
        border-color: #2563EB;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }
    .sm-collapse-panel {
        overflow: hidden;
        max-height: 0;
        opacity: 0;
        margin-bottom: 0;
        transform: translateY(-6px);
        pointer-events: none;
        transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
    }
    .sm-collapse-panel.is-open {
        opacity: 1;
        margin-bottom: 12px;
        transform: translateY(0);
        pointer-events: auto;
    }
    .content-area {
        padding-top: 12px !important;
    }
</style>
@endpush

@section('sub_header')
    <section class="profile-sub-toolbar sm-sharp" aria-label="Status Master Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ ucfirst($module) }} Status Master</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <button type="button"
                        id="toggleFilterBtn"
                        class="btn btn-sm {{ (($search ?? '') !== '' || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '') ? 'btn-primary' : 'btn-outline' }}"
                        onclick="toggleFilterPanel()"
                        title="Toggle Filters"
                        style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>
                <button type="button"
                        id="toggleAddStatusBtn"
                        class="btn btn-sm btn-primary"
                        onclick="toggleAddStatusForm()"
                        style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;background:#16A34A;border-color:#16A34A;">
                    <span id="toggleAddStatusIcon" style="font-size:15px;line-height:1;">{{ $errors->any() ? '−' : '+' }}</span>
                    <span>Add Status</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div class="sm-sharp" style="display:flex;flex-direction:column;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:10px 14px;border-radius:2px;font-size:13px;margin-bottom:12px;">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $hasActiveFilters = ($search ?? '') !== '' || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '';
    @endphp

    <div id="smToastContainer" style="position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;pointer-events:none;"></div>

    <!-- Collapsible Filter Bar (Toggles from Toolbar Filter Icon) -->
    <div id="statusFilterPanel"
         class="sm-collapse-panel {{ $hasActiveFilters ? 'is-open' : '' }}"
         style="{{ $hasActiveFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter Statuses</span>
                <button type="button" onclick="toggleFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route('master.statuses.index') }}" style="display:grid;grid-template-columns:minmax(200px, 2fr) minmax(140px, 1fr) minmax(140px, 1fr) auto;gap:12px;align-items:end;">
                <input type="hidden" name="module" value="{{ $module }}">
                <div>
                    <label class="sm-form-label" for="smSearch">Search by Name / Code</label>
                    <input type="text" id="smSearch" name="search" value="{{ $search ?? '' }}" placeholder="Search status label or code..." class="sm-input">
                </div>
                <div>
                    <label class="sm-form-label" for="smFromDate">From Date</label>
                    <input type="date" id="smFromDate" name="from_date" value="{{ $fromDate ?? '' }}" class="sm-input">
                </div>
                <div>
                    <label class="sm-form-label" for="smToDate">To Date</label>
                    <input type="date" id="smToDate" name="to_date" value="{{ $toDate ?? '' }}" class="sm-input">
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply Filter</span>
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('master.statuses.index', ['module' => $module]) }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Collapsible Add New Status Form (Expands/Collapses on + click) -->
    <div id="addStatusFormPanel"
         class="sm-collapse-panel {{ $errors->any() ? 'is-open' : '' }}"
         style="{{ $errors->any() ? 'max-height:700px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #16A34A;border-radius:2px;padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #F1F5F9;">
                <div>
                    <h2 style="font-size:15px;font-weight:800;color:#0F172A;margin:0;">Create New Status</h2>
                    <div style="font-size:12px;color:#64748B;margin-top:2px;">Configure label, code, badge colors, and sort order</div>
                </div>
                <button type="button" onclick="toggleAddStatusForm(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:4px 10px;">Close</button>
            </div>
            <div id="addStatusFormError" style="display:none;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:8px 12px;border-radius:2px;font-size:12.5px;margin-bottom:12px;"></div>
            <form id="addStatusForm" method="POST" action="{{ route('master.statuses.store') }}" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(165px, 1fr));gap:14px;align-items:end;">
                @csrf
                <input type="hidden" name="module" value="{{ $module }}">
                <div>
                    <label class="sm-form-label">Module *</label>
                    <input type="text" value="{{ ucfirst($module) }}" class="sm-input" readonly disabled style="background:#F1F5F9;color:#475569;font-weight:700;cursor:not-allowed;">
                </div>
                <div>
                    <label class="sm-form-label">Code (snake_case) *</label>
                    <input type="text" name="code" required placeholder="e.g. in_packing" class="sm-input">
                </div>
                <div>
                    <label class="sm-form-label">Display Label *</label>
                    <input type="text" name="label" required placeholder="e.g. In Packing" class="sm-input">
                </div>
                <div>
                    <label class="sm-form-label">Icon</label>
                    <select name="icon" class="sm-input">
                        @foreach (['clock' => 'Clock', 'verified' => 'Verified', 'truck' => 'Truck', 'check' => 'Check', 'pause' => 'Pause', 'alert' => 'Alert', 'cancel' => 'Cancel', 'swap' => 'Swap'] as $ik => $il)
                            <option value="{{ $ik }}">{{ $il }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sm-form-label">Text Color</label>
                    <input type="color" name="color" value="#1D4ED8" class="sm-input" style="padding:3px;cursor:pointer;">
                </div>
                <div>
                    <label class="sm-form-label">Badge Bg</label>
                    <input type="color" name="bg_color" value="#EFF6FF" class="sm-input" style="padding:3px;cursor:pointer;">
                </div>
                <div>
                    <label class="sm-form-label">Sort Order</label>
                    <input type="number" min="0" name="sort_order" value="10" class="sm-input">
                </div>
                <div style="display:flex;align-items:center;gap:8px;height:38px;padding:0 10px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:2px;">
                    <input type="checkbox" name="requires_remark" value="1" id="addReqRemark" style="width:15px;height:15px;cursor:pointer;">
                    <label for="addReqRemark" style="font-size:12px;font-weight:700;color:#334155;margin:0;cursor:pointer;">Remark Req.</label>
                </div>
                <div>
                    <button type="submit" id="addStatusSubmitBtn" class="btn btn-primary" style="width:100%;height:38px;font-weight:700;border-radius:2px;">Save Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Status Master Enterprise Bordered Table -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="width:90px;">Module</th>
                        <th style="min-width:130px;">Code</th>
                        <th style="min-width:170px;">Preview Badge</th>
                        <th style="width:90px;">Order</th>
                        <th style="width:120px;">Remark Req.</th>
                        <th style="width:100px;">Active</th>
                        <th style="text-align:right;min-width:140px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="statusTableBody">
                    @forelse ($statuses as $st)
                        @php
                            $editPayload = [
                                'id' => $st->id,
                                'code' => $st->code,
                                'module' => $st->module,
                                'label' => $st->label,
                                'color' => $st->color,
                                'bg_color' => $st->bg_color,
                                'icon' => $st->icon,
                                'sort_order' => $st->sort_order,
                                'requires_remark' => $st->requires_remark,
                                'url' => route('master.statuses.update', $st),
                            ];
                        @endphp
                        <tr>
                            <td><span style="font-size:11px;font-weight:800;text-transform:uppercase;color:#475569;background:#F1F5F9;padding:3px 8px;border-radius:6px;">{{ $st->module }}</span></td>
                            <td style="font-family:monospace;font-weight:700;color:#0F172A;">{{ $st->code }}</td>
                            <td>
                                <span style="display:inline-block;padding:4px 11px;border-radius:999px;font-size:11.5px;font-weight:700;background:{{ $st->bg_color }};color:{{ $st->color }};">
                                    {{ $st->label }}
                                </span>
                            </td>
                            <td style="font-weight:700;">{{ $st->sort_order }}</td>
                            <td>
                                @if ($st->requires_remark)
                                    <span style="font-size:11px;font-weight:700;color:#DC2626;background:#FEF2F2;padding:2px 8px;border-radius:999px;">Required</span>
                                @else
                                    <span style="font-size:11px;color:#94A3B8;">Optional</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('master.statuses.toggle', $st) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm" style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:{{ $st->is_active ? '#ECFDF5' : '#FEF2F2' }};color:{{ $st->is_active ? '#16A34A' : '#DC2626' }};border:1px solid {{ $st->is_active ? '#A7F3D0' : '#FECACA' }};">
                                        {{ $st->is_active ? 'Active' : 'Disabled' }}
                                    </button>
                                </form>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div class="table-actions-group" style="justify-content:flex-end;">
                                    <button type="button"
                                            class="table-action-btn action-edit"
                                            title="Edit Status"
                                            data-st='@json($editPayload)'
                                            onclick="openEditStatusModal(this)">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <form method="POST" action="{{ route('master.statuses.destroy', $st) }}" style="display:inline;" onsubmit="return confirm('Delete status {{ $st->label }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="table-action-btn action-delete" title="Delete Status">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="padding:26px;text-align:center;color:#64748B;">No statuses configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Animated Edit Status Modal -->
<div id="editStatusBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeEditStatusModal();">
    <div class="action-modal-card" style="max-width:480px;" role="dialog" aria-modal="true">
        <button type="button" class="action-modal-close" onclick="closeEditStatusModal()" aria-label="Close">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <form id="editStatusForm" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="padding:20px 24px 14px;border-bottom:1px solid #F1F5F9;">
                <h2 style="margin:0;font-size:16.5px;font-weight:800;color:#0F172A;">Edit Status</h2>
                <div id="esSubtitle" style="font-size:12px;color:#64748B;margin-top:2px;"></div>
            </div>
            <div style="padding:18px 24px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div style="grid-column:1 / -1;">
                    <label style="font-size:12px;font-weight:600;color:#475569;">Display Label *</label>
                    <input type="text" name="label" id="esLabel" required class="form-control" style="width:100%;margin-top:4px;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;">Icon</label>
                    <select name="icon" id="esIcon" class="form-control" style="width:100%;margin-top:4px;">
                        @foreach (['clock' => 'Clock', 'verified' => 'Verified', 'truck' => 'Truck', 'check' => 'Check', 'pause' => 'Pause', 'alert' => 'Alert', 'cancel' => 'Cancel', 'swap' => 'Swap'] as $ik => $il)
                            <option value="{{ $ik }}">{{ $il }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;">Sort Order</label>
                    <input type="number" min="0" name="sort_order" id="esSort" class="form-control" style="width:100%;margin-top:4px;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;">Text Color</label>
                    <input type="color" name="color" id="esColor" class="form-control" style="width:100%;height:38px;padding:3px;margin-top:4px;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#475569;">Badge Bg</label>
                    <input type="color" name="bg_color" id="esBg" class="form-control" style="width:100%;height:38px;padding:3px;margin-top:4px;">
                </div>
                <div style="grid-column:1 / -1;display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="requires_remark" value="1" id="esReqRemark">
                    <label for="esReqRemark" style="font-size:12.5px;font-weight:600;color:#334155;margin:0;cursor:pointer;">Require remark when selecting this status</label>
                </div>
            </div>
            <div style="padding:12px 24px 18px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeEditStatusModal()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Save Status</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setSmoothPanelState(panel, shouldOpen) {
    if (!panel) return;
    if (shouldOpen) {
        panel.classList.add('is-open');
        panel.style.maxHeight = panel.scrollHeight + 'px';
    } else {
        panel.style.maxHeight = panel.scrollHeight + 'px';
        requestAnimationFrame(() => {
            panel.classList.remove('is-open');
            panel.style.maxHeight = '0px';
        });
    }
}

function toggleFilterPanel(forceState) {
    const panel = document.getElementById('statusFilterPanel');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    setSmoothPanelState(panel, shouldOpen);
}

function toggleAddStatusForm(forceState) {
    const panel = document.getElementById('addStatusFormPanel');
    const icon = document.getElementById('toggleAddStatusIcon');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    setSmoothPanelState(panel, shouldOpen);
    if (icon) icon.textContent = shouldOpen ? '−' : '+';
}

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showSmToast(message, isError = false) {
    const container = document.getElementById('smToastContainer');
    if (!container || !message) return;

    const toast = document.createElement('div');
    toast.style.cssText =
        'pointer-events:auto;min-width:260px;max-width:380px;padding:12px 16px;border-radius:2px;' +
        'background:' + (isError ? '#FEF2F2' : '#0F172A') + ';' +
        'color:' + (isError ? '#991B1B' : '#FFFFFF') + ';' +
        'border-left:4px solid ' + (isError ? '#DC2626' : '#16A34A') + ';' +
        'box-shadow:0 10px 25px rgba(15,23,42,0.22);' +
        'display:flex;align-items:center;gap:10px;font-size:13px;font-weight:600;' +
        'opacity:0;transform:translateX(20px);transition:opacity 0.25s ease, transform 0.25s ease;';

    toast.innerHTML =
        '<span style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:999px;background:' + (isError ? '#FEE2E2' : '#16A34A') + ';color:' + (isError ? '#DC2626' : '#FFFFFF') + ';font-size:12px;flex-shrink:0;">' + (isError ? '!' : '✓') + '</span>' +
        '<span style="flex:1;">' + escHtml(message) + '</span>';

    container.appendChild(toast);
    requestAnimationFrame(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(0)';
    });

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        setTimeout(() => toast.remove(), 260);
    }, 3500);
}

document.addEventListener('DOMContentLoaded', function () {
    const addForm = document.getElementById('addStatusForm');
    const errBox = document.getElementById('addStatusFormError');
    const submitBtn = document.getElementById('addStatusSubmitBtn');
    const tbody = document.getElementById('statusTableBody');

    if (addForm) {
        addForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (errBox) {
                errBox.style.display = 'none';
                errBox.textContent = '';
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }

            try {
                const formData = new FormData(addForm);
                const res = await fetch(addForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : (data?.message || 'Could not save status.');
                    if (errBox) {
                        errBox.textContent = firstErr;
                        errBox.style.display = 'block';
                        const panel = document.getElementById('addStatusFormPanel');
                        if (panel && panel.classList.contains('is-open')) {
                            panel.style.maxHeight = panel.scrollHeight + 'px';
                        }
                    }
                    return;
                }

                const st = data.status;
                if (st && tbody) {
                    const emptyRow = tbody.querySelector('td[colspan="7"]')?.closest('tr');
                    if (emptyRow) emptyRow.remove();

                    const csrfToken = addForm.querySelector('input[name="_token"]')?.value || '';
                    const editPayload = JSON.stringify({
                        id: st.id,
                        code: st.code,
                        module: st.module,
                        label: st.label,
                        color: st.color,
                        bg_color: st.bg_color,
                        icon: st.icon,
                        sort_order: st.sort_order,
                        requires_remark: st.requires_remark,
                        url: st.update_url
                    });

                    const tr = document.createElement('tr');
                    tr.innerHTML =
                        '<td><span style="font-size:11px;font-weight:800;text-transform:uppercase;color:#475569;background:#F1F5F9;padding:3px 8px;border-radius:6px;">' + escHtml(st.module) + '</span></td>' +
                        '<td style="font-family:monospace;font-weight:700;color:#0F172A;">' + escHtml(st.code) + '</td>' +
                        '<td><span style="display:inline-block;padding:4px 11px;border-radius:999px;font-size:11.5px;font-weight:700;background:' + escHtml(st.bg_color) + ';color:' + escHtml(st.color) + ';">' + escHtml(st.label) + '</span></td>' +
                        '<td style="font-weight:700;">' + escHtml(st.sort_order) + '</td>' +
                        '<td>' + (st.requires_remark
                            ? '<span style="font-size:11px;font-weight:700;color:#DC2626;background:#FEF2F2;padding:2px 8px;border-radius:999px;">Required</span>'
                            : '<span style="font-size:11px;color:#94A3B8;">Optional</span>') + '</td>' +
                        '<td><form method="POST" action="' + escHtml(st.toggle_url) + '">' +
                            '<input type="hidden" name="_token" value="' + escHtml(csrfToken) + '">' +
                            '<input type="hidden" name="_method" value="PATCH">' +
                            '<button type="submit" class="btn btn-sm" style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#ECFDF5;color:#16A34A;border:1px solid #A7F3D0;">Active</button>' +
                        '</form></td>' +
                        '<td style="text-align:right;white-space:nowrap;"><div class="table-actions-group" style="justify-content:flex-end;">' +
                            '<button type="button" class="table-action-btn action-edit" title="Edit Status" onclick="openEditStatusModal(this)">' +
                                '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>' +
                            '</button>' +
                            '<form method="POST" action="' + escHtml(st.destroy_url) + '" style="display:inline;" onsubmit="return confirm(\'Delete status ' + escHtml(st.label) + '?\');">' +
                                '<input type="hidden" name="_token" value="' + escHtml(csrfToken) + '">' +
                                '<input type="hidden" name="_method" value="DELETE">' +
                                '<button type="submit" class="table-action-btn action-delete" title="Delete Status">' +
                                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>' +
                                '</button>' +
                            '</form>' +
                        '</div></td>';

                    const editBtn = tr.querySelector('.action-edit');
                    if (editBtn) editBtn.setAttribute('data-st', editPayload);
                    tbody.appendChild(tr);
                }

                addForm.reset();
                toggleAddStatusForm(false);

                if (data.message) {
                    showSmToast(data.message);
                }
            } catch (err) {
                if (errBox) {
                    errBox.textContent = 'Network error while saving status.';
                    errBox.style.display = 'block';
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Status';
                }
            }
        });
    }
});

function openEditStatusModal(btn) {
    const d = JSON.parse(btn.getAttribute('data-st') || '{}');
    document.getElementById('editStatusForm').action = d.url || '';
    document.getElementById('esSubtitle').textContent = (d.module || '').toUpperCase() + ' • ' + (d.code || '');
    document.getElementById('esLabel').value = d.label || '';
    document.getElementById('esIcon').value = d.icon || 'clock';
    document.getElementById('esSort').value = d.sort_order ?? 0;
    document.getElementById('esColor').value = d.color || '#1D4ED8';
    document.getElementById('esBg').value = d.bg_color || '#EFF6FF';
    document.getElementById('esReqRemark').checked = !!d.requires_remark;
    const bd = document.getElementById('editStatusBackdrop');
    bd.classList.remove('is-closing'); bd.style.display = 'flex';
    requestAnimationFrame(() => bd.classList.add('is-active'));
}
function closeEditStatusModal() {
    const bd = document.getElementById('editStatusBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active'); bd.classList.add('is-closing');
    setTimeout(() => { bd.style.display = 'none'; bd.classList.remove('is-closing'); }, 220);
}
</script>
@endpush
