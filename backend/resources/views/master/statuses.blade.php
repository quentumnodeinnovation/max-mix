@extends('layouts.app')

@section('title', 'Status Master')
@section('breadcrumb', 'Master / Status Master')
@section('page_title', 'Status Master')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Status Master Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Status Master (Order / Purchase / Exchange)</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;flex-wrap:wrap;">
                @foreach ([
                    'all' => 'All (' . $counts['all'] . ')',
                    'order' => 'Order (' . $counts['order'] . ')',
                    'purchase' => 'Purchase (' . $counts['purchase'] . ')',
                    'exchange' => 'Exchange (' . $counts['exchange'] . ')',
                ] as $modKey => $modLabel)
                    <a href="{{ route('master.statuses.index', ['module' => $modKey]) }}"
                       class="btn btn-sm {{ $module === $modKey ? 'btn-primary' : 'btn-outline' }}">
                        {{ $modLabel }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:18px;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;font-size:13px;">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Add New Status Card -->
    <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
        <h2 style="font-size:15px;font-weight:800;color:#0F172A;margin:0 0 12px 0;">Add New Status</h2>
        <form method="POST" action="{{ route('master.statuses.store') }}" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:12px;align-items:end;">
            @csrf
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Module *</label>
                <select name="module" class="form-control" style="width:100%;margin-top:4px;" required>
                    <option value="order" {{ $module === 'order' ? 'selected' : '' }}>Order</option>
                    <option value="purchase" {{ $module === 'purchase' ? 'selected' : '' }}>Purchase</option>
                    <option value="exchange" {{ $module === 'exchange' ? 'selected' : '' }}>Exchange</option>
                </select>
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Code (snake_case) *</label>
                <input type="text" name="code" required placeholder="e.g. in_packing" class="form-control" style="width:100%;margin-top:4px;">
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Display Label *</label>
                <input type="text" name="label" required placeholder="e.g. In Packing" class="form-control" style="width:100%;margin-top:4px;">
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Icon</label>
                <select name="icon" class="form-control" style="width:100%;margin-top:4px;">
                    @foreach (['clock' => 'Clock', 'verified' => 'Verified', 'truck' => 'Truck', 'check' => 'Check', 'pause' => 'Pause', 'alert' => 'Alert', 'cancel' => 'Cancel', 'swap' => 'Swap'] as $ik => $il)
                        <option value="{{ $ik }}">{{ $il }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Text Color</label>
                <input type="color" name="color" value="#1D4ED8" class="form-control" style="width:100%;height:38px;padding:3px;margin-top:4px;">
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Badge Bg</label>
                <input type="color" name="bg_color" value="#EFF6FF" class="form-control" style="width:100%;height:38px;padding:3px;margin-top:4px;">
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;color:#475569;">Sort Order</label>
                <input type="number" min="0" name="sort_order" value="10" class="form-control" style="width:100%;margin-top:4px;">
            </div>
            <div style="display:flex;align-items:center;gap:6px;padding-bottom:8px;">
                <input type="checkbox" name="requires_remark" value="1" id="addReqRemark">
                <label for="addReqRemark" style="font-size:12px;font-weight:600;color:#475569;margin:0;cursor:pointer;">Remark Req.</label>
            </div>
            <div>
                <button type="submit" class="btn btn-primary" style="width:100%;font-weight:700;">+ Add Status</button>
            </div>
        </form>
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
                <tbody>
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
