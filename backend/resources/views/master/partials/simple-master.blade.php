@extends('layouts.app')

@section('title', 'Product Master — ' . $singular)
@section('breadcrumb', 'Product Master / ' . $singular)
@section('page_title', $singular . ' Master')

@push('styles')
<style>
    .pm-sharp,
    .pm-sharp .card,
    .pm-sharp .enterprise-table-card,
    .pm-sharp .table-wrap-bordered,
    .pm-sharp .table-action-btn,
    .pm-sharp .form-control,
    .pm-sharp .btn,
    .pm-sharp input,
    .pm-sharp select,
    .pm-sharp button {
        border-radius: 2px !important;
    }
    .pm-form-label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 5px;
    }
    .pm-input {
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
    .pm-input:focus {
        outline: none;
        border-color: #2563EB;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }
    .pm-collapse-panel {
        overflow: hidden;
        max-height: 0;
        opacity: 0;
        margin-bottom: 0;
        transform: translateY(-6px);
        pointer-events: none;
        transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.24s ease, transform 0.28s ease, margin-bottom 0.28s ease;
    }
    .pm-collapse-panel.is-open {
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
    @php
        $hasActiveFilters = ($search ?? '') !== '' || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '';
    @endphp
    <section class="profile-sub-toolbar pm-sharp" aria-label="{{ $singular }} Master Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $singular }} Master</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <button type="button"
                        id="togglePmFilterBtn"
                        class="btn btn-sm {{ $hasActiveFilters ? 'btn-primary' : 'btn-outline' }}"
                        onclick="togglePmFilterPanel()"
                        title="Toggle Filters"
                        style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filter</span>
                </button>
                <button type="button"
                        id="toggleAddPmBtn"
                        class="btn btn-sm btn-primary"
                        onclick="toggleAddPmForm()"
                        style="border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;background:#16A34A;border-color:#16A34A;">
                    <span id="toggleAddPmIcon" style="font-size:15px;line-height:1;">{{ $errors->any() ? '−' : '+' }}</span>
                    <span>Add {{ $singular }}</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div class="pm-sharp" style="display:flex;flex-direction:column;">
    <div id="pmToastContainer" style="position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;pointer-events:none;"></div>

    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:10px 14px;border-radius:2px;font-size:13px;margin-bottom:12px;">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $hasActiveFilters = ($search ?? '') !== '' || ($fromDate ?? '') !== '' || ($toDate ?? '') !== '';
    @endphp

    <!-- Collapsible Filter Bar -->
    <div id="pmFilterPanel"
         class="pm-collapse-panel {{ $hasActiveFilters ? 'is-open' : '' }}"
         style="{{ $hasActiveFilters ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #2563EB;border-radius:2px;padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;">
                <span style="font-size:13px;font-weight:800;color:#0F172A;">Filter {{ $plural }}</span>
                <button type="button" onclick="togglePmFilterPanel(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:2px 8px;font-size:11.5px;">Close</button>
            </div>
            <form method="GET" action="{{ route($routePrefix . '.index') }}" style="display:grid;grid-template-columns:minmax(200px, 2fr) minmax(140px, 1fr) minmax(140px, 1fr) auto;gap:12px;align-items:end;">
                <div>
                    <label class="pm-form-label" for="pmSearch">Search by {{ $singular }} Name</label>
                    <input type="text" id="pmSearch" name="search" value="{{ $search ?? '' }}" placeholder="Search {{ strtolower($singular) }} name..." class="pm-input">
                </div>
                <div>
                    <label class="pm-form-label" for="pmFromDate">From Date</label>
                    <input type="date" id="pmFromDate" name="from_date" value="{{ $fromDate ?? '' }}" class="pm-input">
                </div>
                <div>
                    <label class="pm-form-label" for="pmToDate">To Date</label>
                    <input type="date" id="pmToDate" name="to_date" value="{{ $toDate ?? '' }}" class="pm-input">
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;border-radius:2px;display:inline-flex;align-items:center;gap:6px;font-weight:700;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Apply Filter</span>
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline btn-sm" style="height:38px;padding:0 12px;border-radius:2px;display:inline-flex;align-items:center;">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Collapsible Add New Form -->
    <div id="addPmFormPanel"
         class="pm-collapse-panel {{ $errors->any() ? 'is-open' : '' }}"
         style="{{ $errors->any() ? 'max-height:500px;' : '' }}">
        <div style="background:#fff;border:1px solid #CBD5E1;border-top:3px solid #16A34A;border-radius:2px;padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #F1F5F9;">
                <div>
                    <h2 style="font-size:15px;font-weight:800;color:#0F172A;margin:0;">Create New {{ $singular }}</h2>
                    <div style="font-size:12px;color:#64748B;margin-top:2px;">Active {{ strtolower($plural) }} appear in the Add / Edit Product dropdown</div>
                </div>
                <button type="button" onclick="toggleAddPmForm(false)" class="btn btn-outline btn-sm" style="border-radius:2px;padding:4px 10px;">Close</button>
            </div>
            <div id="addPmFormError" style="display:none;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:8px 12px;border-radius:2px;font-size:12.5px;margin-bottom:12px;"></div>
            <form id="addPmForm" method="POST" action="{{ route($routePrefix . '.store') }}" style="display:grid;grid-template-columns:minmax(220px, 2fr) minmax(160px, 1fr) auto;gap:14px;align-items:end;">
                @csrf
                <div>
                    <label class="pm-form-label" for="pmNameInput">{{ $singular }} Name *</label>
                    <input type="text" id="pmNameInput" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="{{ $placeholder }}" class="pm-input">
                </div>
                <div>
                    <label class="pm-form-label" for="pmStatusInput">Status</label>
                    <select id="pmStatusInput" name="is_active" class="pm-input">
                        <option value="1" selected>Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div>
                    <button type="submit" id="addPmSubmitBtn" class="btn btn-primary" style="height:38px;padding:0 20px;font-weight:700;border-radius:2px;">Save {{ $singular }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Enterprise Bordered Table -->
    <div class="enterprise-table-card" style="border-radius:2px;">
        <div class="table-wrap-bordered" style="border-radius:2px;">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>{{ $singular }} Name</th>
                        <th style="width:120px;">Status</th>
                        <th style="width:140px; text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody id="pmTableBody">
                    @forelse ($items as $index => $item)
                        <tr>
                            <td style="color:#64748B; font-size:12.5px; font-weight:600;">{{ $index + 1 }}</td>
                            <td>
                                <form method="POST" action="{{ route($routePrefix . '.update', $item) }}" style="display:flex; gap:8px; align-items:center;">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="is_active" value="{{ $item->is_active ? 1 : 0 }}">
                                    <input
                                        type="text"
                                        name="name"
                                        value="{{ $item->name }}"
                                        required
                                        maxlength="100"
                                        class="pm-input"
                                        style="height:34px; font-size:13px; max-width:260px;"
                                    >
                                    <button type="submit" class="table-action-btn action-edit" style="height:34px;width:34px;" title="Save Name" aria-label="Save Name">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                    </button>
                                </form>
                            </td>
                            <td>
                                @if ($item->is_active)
                                    <span style="display:inline-block;background:#DCFCE7; color:#15803D; padding:4px 10px; border-radius:2px; font-size:11.5px; font-weight:700;">Active</span>
                                @else
                                    <span style="display:inline-block;background:#FEE2E2; color:#B91C1C; padding:4px 10px; border-radius:2px; font-size:11.5px; font-weight:700;">Inactive</span>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div class="table-actions-group" style="justify-content:flex-end;">
                                    <form method="POST" action="{{ route($routePrefix . '.toggle', $item) }}" style="display:inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="table-action-btn action-map"
                                                title="{{ $item->is_active ? 'Deactivate' : 'Activate' }}"
                                                aria-label="{{ $item->is_active ? 'Deactivate' : 'Activate' }}">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <path d="M18.36 6.64a9 9 0 1 1-12.73 0"/>
                                                <line x1="12" y1="2" x2="12" y2="12"/>
                                            </svg>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route($routePrefix . '.destroy', $item) }}" style="display:inline;" onsubmit="return confirm('Delete {{ strtolower($singular) }} {{ $item->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="table-action-btn action-delete" title="Delete {{ $singular }}" aria-label="Delete {{ $singular }}">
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
                            <td colspan="4" style="text-align:center; padding:32px; color:#64748B;">
                                No {{ strtolower($plural) }} added yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setSmoothPmPanelState(panel, shouldOpen) {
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

function togglePmFilterPanel(forceState) {
    const panel = document.getElementById('pmFilterPanel');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    setSmoothPmPanelState(panel, shouldOpen);
}

function toggleAddPmForm(forceState) {
    const panel = document.getElementById('addPmFormPanel');
    const icon = document.getElementById('toggleAddPmIcon');
    if (!panel) return;
    const isOpen = panel.classList.contains('is-open');
    const shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    setSmoothPmPanelState(panel, shouldOpen);
    if (icon) icon.textContent = shouldOpen ? '−' : '+';
}

function escPmHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showPmToast(message, isError = false) {
    const container = document.getElementById('pmToastContainer');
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
        '<span style="flex:1;">' + escPmHtml(message) + '</span>';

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
    const addForm = document.getElementById('addPmForm');
    const errBox = document.getElementById('addPmFormError');
    const submitBtn = document.getElementById('addPmSubmitBtn');
    const tbody = document.getElementById('pmTableBody');
    const singularLabel = @json($singular);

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
                    const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : (data?.message || 'Could not save ' + singularLabel.toLowerCase() + '.');
                    if (errBox) {
                        errBox.textContent = firstErr;
                        errBox.style.display = 'block';
                        const panel = document.getElementById('addPmFormPanel');
                        if (panel && panel.classList.contains('is-open')) {
                            panel.style.maxHeight = panel.scrollHeight + 'px';
                        }
                    }
                    return;
                }

                const item = data.data;
                if (item && tbody) {
                    const emptyRow = tbody.querySelector('td[colspan="4"]')?.closest('tr');
                    if (emptyRow) emptyRow.remove();

                    const csrfToken = addForm.querySelector('input[name="_token"]')?.value || '';
                    const rowNum = tbody.querySelectorAll('tr').length + 1;
                    const isActive = !!item.is_active;

                    const tr = document.createElement('tr');
                    tr.innerHTML =
                        '<td style="color:#64748B; font-size:12.5px; font-weight:600;">' + rowNum + '</td>' +
                        '<td><form method="POST" action="' + escPmHtml(item.update_url) + '" style="display:flex; gap:8px; align-items:center;">' +
                            '<input type="hidden" name="_token" value="' + escPmHtml(csrfToken) + '">' +
                            '<input type="hidden" name="_method" value="PUT">' +
                            '<input type="hidden" name="is_active" value="' + (isActive ? '1' : '0') + '">' +
                            '<input type="text" name="name" value="' + escPmHtml(item.name) + '" required maxlength="100" class="pm-input" style="height:34px; font-size:13px; max-width:260px;">' +
                            '<button type="submit" class="table-action-btn action-edit" style="height:34px;width:34px;" title="Save Name" aria-label="Save Name">' +
                                '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>' +
                            '</button>' +
                        '</form></td>' +
                        '<td>' + (isActive
                            ? '<span style="display:inline-block;background:#DCFCE7; color:#15803D; padding:4px 10px; border-radius:2px; font-size:11.5px; font-weight:700;">Active</span>'
                            : '<span style="display:inline-block;background:#FEE2E2; color:#B91C1C; padding:4px 10px; border-radius:2px; font-size:11.5px; font-weight:700;">Inactive</span>') + '</td>' +
                        '<td style="text-align:right;white-space:nowrap;"><div class="table-actions-group" style="justify-content:flex-end;">' +
                            '<form method="POST" action="' + escPmHtml(item.toggle_url) + '" style="display:inline;">' +
                                '<input type="hidden" name="_token" value="' + escPmHtml(csrfToken) + '">' +
                                '<input type="hidden" name="_method" value="PATCH">' +
                                '<button type="submit" class="table-action-btn action-map" title="' + (isActive ? 'Deactivate' : 'Activate') + '" aria-label="' + (isActive ? 'Deactivate' : 'Activate') + '">' +
                                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>' +
                                '</button>' +
                            '</form>' +
                            '<form method="POST" action="' + escPmHtml(item.destroy_url) + '" style="display:inline;" onsubmit="return confirm(\'Delete ' + escPmHtml(singularLabel.toLowerCase()) + ' ' + escPmHtml(item.name) + '?\');">' +
                                '<input type="hidden" name="_token" value="' + escPmHtml(csrfToken) + '">' +
                                '<input type="hidden" name="_method" value="DELETE">' +
                                '<button type="submit" class="table-action-btn action-delete" title="Delete ' + escPmHtml(singularLabel) + '" aria-label="Delete ' + escPmHtml(singularLabel) + '">' +
                                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>' +
                                '</button>' +
                            '</form>' +
                        '</div></td>';

                    tbody.appendChild(tr);
                }

                addForm.reset();
                toggleAddPmForm(false);

                if (data.message) {
                    showPmToast(data.message);
                }
            } catch (err) {
                if (errBox) {
                    errBox.textContent = 'Network error while saving ' + singularLabel.toLowerCase() + '.';
                    errBox.style.display = 'block';
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save ' + singularLabel;
                }
            }
        });
    }
});
</script>
@endpush
