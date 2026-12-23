@extends('layouts.app')

@section('title', 'Product Master — Fabric')
@section('page-title', 'Product Master • Fabric')

@section('content')
    <div style="display:grid; grid-template-columns:340px 1fr; gap:20px; align-items:start;">
        <!-- Add Fabric Card -->
        <div class="card" style="padding:20px;">
            <h3 style="margin:0 0 14px; font-size:15px; font-weight:700; color:#0F172A;">Add New Fabric</h3>
            <form method="POST" action="{{ route('master.fabrics.store') }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:#475569; margin-bottom:6px;">
                        Fabric Name *
                    </label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        placeholder="e.g. Oxford Cotton, Linen, Denim"
                        class="form-control"
                        style="width:100%;"
                    >
                </div>

                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:#475569; margin-bottom:6px;">
                        Status
                    </label>
                    <select name="is_active" class="form-control" style="width:100%;">
                        <option value="1" selected>Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">
                    Add Fabric
                </button>
            </form>
        </div>

        <!-- Fabric List Card -->
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:16px 20px; border-bottom:1px solid #E2E8F0; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <h3 style="margin:0; font-size:15px; font-weight:700; color:#0F172A;">Product Fabrics</h3>
                    <div style="font-size:12px; color:#64748B; margin-top:2px;">
                        Active fabrics appear in the Add / Edit Product dropdown.
                    </div>
                </div>
                <span class="badge badge-info">{{ $fabrics->count() }} Total</span>
            </div>

            <div class="table-responsive">
                <table class="data-table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>Fabric Name</th>
                            <th style="width:120px;">Status</th>
                            <th style="width:240px; text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($fabrics as $index => $fab)
                            <tr>
                                <td style="color:#64748B; font-size:12.5px;">{{ $index + 1 }}</td>
                                <td>
                                    <form method="POST" action="{{ route('master.fabrics.update', $fab) }}" style="display:flex; gap:8px; align-items:center;">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="is_active" value="{{ $fab->is_active ? 1 : 0 }}">
                                        <input
                                            type="text"
                                            name="name"
                                            value="{{ $fab->name }}"
                                            required
                                            maxlength="100"
                                            class="form-control"
                                            style="height:34px; font-size:13px; max-width:260px;"
                                        >
                                        <button type="submit" class="btn btn-outline btn-sm" title="Save name">Save</button>
                                    </form>
                                </td>
                                <td>
                                    @if ($fab->is_active)
                                        <span class="badge" style="background:#DCFCE7; color:#15803D; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">Active</span>
                                    @else
                                        <span class="badge" style="background:#FEE2E2; color:#B91C1C; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">Inactive</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    <div style="display:inline-flex; gap:6px; align-items:center;">
                                        <form method="POST" action="{{ route('master.fabrics.toggle', $fab) }}" style="display:inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                {{ $fab->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('master.fabrics.destroy', $fab) }}" style="display:inline;" onsubmit="return confirm('Delete fabric {{ $fab->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm" style="color:#DC2626; border-color:#FECACA;">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center; padding:32px; color:#64748B;">
                                    No fabrics added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
