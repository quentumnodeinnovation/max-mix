@extends('layouts.app')

@section('title', 'Product Master — Category')
@section('page-title', 'Product Master • Category')

@section('content')
    <div style="display:grid; grid-template-columns:340px 1fr; gap:20px; align-items:start;">
        <!-- Add Category Card -->
        <div class="card" style="padding:20px;">
            <h3 style="margin:0 0 14px; font-size:15px; font-weight:700; color:#0F172A;">Add New Category</h3>
            <form method="POST" action="{{ route('master.categories.store') }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:#475569; margin-bottom:6px;">
                        Category Name *
                    </label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        placeholder="e.g. Shirts, Jeans, Kurta"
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
                    Add Category
                </button>
            </form>
        </div>

        <!-- Category List Card -->
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:16px 20px; border-bottom:1px solid #E2E8F0; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <h3 style="margin:0; font-size:15px; font-weight:700; color:#0F172A;">Product Categories</h3>
                    <div style="font-size:12px; color:#64748B; margin-top:2px;">
                        Active categories appear in the Add / Edit Product dropdown.
                    </div>
                </div>
                <span class="badge badge-info">{{ $categories->count() }} Total</span>
            </div>

            <div class="table-responsive">
                <table class="data-table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>Category Name</th>
                            <th style="width:120px;">Status</th>
                            <th style="width:240px; text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $index => $cat)
                            <tr>
                                <td style="color:#64748B; font-size:12.5px;">{{ $index + 1 }}</td>
                                <td>
                                    <form method="POST" action="{{ route('master.categories.update', $cat) }}" style="display:flex; gap:8px; align-items:center;">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="is_active" value="{{ $cat->is_active ? 1 : 0 }}">
                                        <input
                                            type="text"
                                            name="name"
                                            value="{{ $cat->name }}"
                                            required
                                            maxlength="100"
                                            class="form-control"
                                            style="height:34px; font-size:13px; max-width:260px;"
                                        >
                                        <button type="submit" class="btn btn-outline btn-sm" title="Save name">Save</button>
                                    </form>
                                </td>
                                <td>
                                    @if ($cat->is_active)
                                        <span class="badge" style="background:#DCFCE7; color:#15803D; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">Active</span>
                                    @else
                                        <span class="badge" style="background:#FEE2E2; color:#B91C1C; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">Inactive</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    <div style="display:inline-flex; gap:6px; align-items:center;">
                                        <form method="POST" action="{{ route('master.categories.toggle', $cat) }}" style="display:inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                {{ $cat->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('master.categories.destroy', $cat) }}" style="display:inline;" onsubmit="return confirm('Delete category {{ $cat->name }}?');">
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
                                    No categories added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
