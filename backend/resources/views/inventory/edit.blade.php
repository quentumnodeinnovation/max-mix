@extends('layouts.app')

@section('title', 'Edit Product - ' . $item->name)
@section('breadcrumb', 'Management / Product / Edit')
@section('page_title', 'Edit Product')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Edit Product Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Edit Product: {{ $item->name }} ({{ $item->sku }})</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;">
                <a href="{{ route('inventory.products.show', $item) }}" class="btn btn-outline btn-sm">View Product</a>
                <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">&larr; Product List</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
<style>
    .orn-grid {
        display: grid;
        grid-template-columns: minmax(0, 2.2fr) minmax(290px, 1fr);
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 960px) {
        .orn-grid { grid-template-columns: 1fr; }
    }
    .orn-card {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .orn-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #E2E8F0;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .orn-card-title {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: #1D4ED8;
    }
    .orn-card-body { padding: 20px; }
    .orn-form-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 720px) {
        .orn-form-grid { grid-template-columns: 1fr; }
    }
    .orn-span-3 { grid-column: 1 / -1; }
    .orn-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 5px;
    }
    .media-preview-box {
        width: 100%;
        height: 190px;
        border: 1.5px dashed #CBD5E1;
        border-radius: 12px;
        background: #F8FAFC;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        margin-bottom: 10px;
        color: #94A3B8;
        font-size: 12.5px;
        font-weight: 600;
    }
    .media-preview-box img { width: 100%; height: 100%; object-fit: cover; }
    .gallery-preview-grid { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .gallery-thumb {
        position: relative;
        width: 72px;
        height: 72px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #CBD5E1;
        background: #F8FAFC;
    }
    .gallery-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .gallery-thumb .remove-x {
        position: absolute;
        top: 3px;
        right: 3px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: none;
        background: rgba(220, 38, 38, 0.9);
        color: #fff;
        font-size: 13px;
        line-height: 1;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sr-only-file {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
    }
    .custom-upload-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 10px 14px;
        border-radius: 10px;
        border: 1.5px dashed #93C5FD;
        background: #EFF6FF;
        color: #1D4ED8;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .custom-upload-btn:hover {
        background: #DBEAFE;
        border-color: #2563EB;
    }
    .file-status-text {
        font-size: 11.5px;
        color: #64748B;
        margin-top: 6px;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>

<div style="display:flex;flex-direction:column;gap:18px;">
    @if (session('success'))
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:12px 16px;border-radius:10px;font-weight:600;font-size:13.5px;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:10px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('inventory.products.update', $item) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="orn-grid">
            <!-- LEFT: Product Basic Details -->
            <div class="orn-card">
                <div class="orn-card-header">
                    <h2 class="orn-card-title">Product Basic Details</h2>
                    <span style="font-size:11.5px;color:#64748B;">SKU: {{ $item->sku }}</span>
                </div>
                <div class="orn-card-body">
                    <div class="orn-form-grid">
                        <div class="orn-span-3">
                            <label class="orn-label">Product Name *</label>
                            <input type="text" name="name" value="{{ old('name', $item->name) }}" required class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">SKU *</label>
                            <input type="text" name="sku" value="{{ old('sku', $item->sku) }}" required class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Category *</label>
                            <input type="text" name="category" value="{{ old('category', $item->category) }}" required class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Size / Ratio *</label>
                            <input type="text" name="size" value="{{ old('size', $item->size) }}" required class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Style</label>
                            <input type="text" name="style" value="{{ old('style', $item->style) }}" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Fabric</label>
                            <input type="text" name="fabric" value="{{ old('fabric', $item->fabric) }}" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Fit</label>
                            <input type="text" name="fit" value="{{ old('fit', $item->fit) }}" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Available Colors (Comma-separated)</label>
                            <input type="text" name="color" value="{{ old('color', $item->color) }}" placeholder="e.g. Sky Blue, Navy, Black" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Wholesale Price (₹) *</label>
                            <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $item->wholesale_price) }}" required class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">MRP (₹) *</label>
                            <input type="number" step="0.01" name="mrp" value="{{ old('mrp', $item->mrp) }}" required class="form-control" style="width:100%;">
                        </div>

                        <div>
                            <label class="orn-label">Color Selection Rule *</label>
                            <select name="color_mode" required class="form-control" style="width:100%;">
                                <option value="optional" {{ old('color_mode', $item->color_mode ?? 'optional') === 'optional' ? 'selected' : '' }}>Optional / Any Color</option>
                                <option value="all_compulsory" {{ old('color_mode', $item->color_mode ?? 'optional') === 'all_compulsory' ? 'selected' : '' }}>All Colours Compulsory</option>
                                <option value="min_colors" {{ old('color_mode', $item->color_mode ?? 'optional') === 'min_colors' ? 'selected' : '' }}>Minimum Colour Filter</option>
                            </select>
                        </div>
                        <div>
                            <label class="orn-label">Minimum Colours Count</label>
                            <input type="number" name="min_colors" min="1" value="{{ old('min_colors', $item->min_colors ?? 1) }}" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Minimum Qty (Buy + Step) *</label>
                            <input type="number" name="min_qty" min="1" required value="{{ old('min_qty', $item->min_qty ?? 1) }}" class="form-control" style="width:100%;">
                        </div>

                        <div class="orn-span-3" style="border-top:1px solid #F1F5F9;padding-top:14px;margin-top:4px;display:grid;grid-template-columns:repeat(3, minmax(0, 1fr));gap:14px;">
                            <div>
                                <label class="orn-label">Item Type (Stock vs Forward) *</label>
                                <select name="stock_type" required class="form-control" style="width:100%;">
                                    <option value="ready" {{ old('stock_type', $item->stock_type ?? 'ready') === 'ready' ? 'selected' : '' }}>Stock Item (Purchased Stock Only)</option>
                                    <option value="forward" {{ old('stock_type', $item->stock_type ?? 'ready') === 'forward' ? 'selected' : '' }}>Forward Item (Order Without Stock)</option>
                                </select>
                            </div>
                            <div>
                                <label class="orn-label">Factory Available Stock (pcs) *</label>
                                <input type="number" name="factory_stock" min="0" required value="{{ old('factory_stock', $item->factory_stock ?? 100) }}" class="form-control" style="width:100%;">
                            </div>
                            <div>
                                <label class="orn-label">Pieces per Set *</label>
                                <input type="number" name="pieces_per_set" min="1" required value="{{ old('pieces_per_set', $item->pieces_per_set ?? 24) }}" class="form-control" style="width:100%;">
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:20px;padding-top:16px;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:10px;">
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-weight:700;">Save Product Changes</button>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Product Media (Thumbnail + Gallery Preview) -->
            <div class="orn-card">
                <div class="orn-card-header" style="justify-content:center;">
                    <h2 class="orn-card-title" style="color:#0F172A;">Product Media</h2>
                </div>
                <div class="orn-card-body">
                    <div style="margin-bottom:16px;">
                        <label class="orn-label">Thumbnail / Feature Image</label>
                        <div id="mediaPreview" class="media-preview-box">
                            @if ($item->image_url)
                                <img src="{{ $item->image_url }}" alt="Thumbnail">
                            @else
                                <span>No Media Selected</span>
                            @endif
                        </div>
                        <input type="file" name="image" id="mediaInput" accept="image/*" class="sr-only-file">
                        <label for="mediaInput" class="custom-upload-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span>Change Thumbnail Image</span>
                        </label>
                        <div id="mediaFileName" class="file-status-text">PNG, JPG, WEBP up to 4MB</div>
                        @if ($item->image_url)
                            <label style="font-size:11.5px;color:#DC2626;display:inline-flex;align-items:center;gap:5px;margin-top:8px;cursor:pointer;">
                                <input type="checkbox" name="remove_thumbnail" value="1"> Remove current thumbnail
                            </label>
                        @endif
                    </div>

                    <hr style="border:none;border-top:1px solid #E2E8F0;margin:16px 0;">

                    <div>
                        <label class="orn-label">Gallery Images (Multiple)</label>
                        <input type="file" name="gallery_images[]" id="galleryInput" accept="image/*" multiple class="sr-only-file">
                        <label for="galleryInput" class="custom-upload-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                            <span>Add Gallery Photos</span>
                        </label>
                        <div id="galleryFileCount" class="file-status-text">Select one or more photos</div>
                        <div id="galleryPreview" class="gallery-preview-grid"></div>

                        @if (! empty($item->gallery_images))
                            <div style="font-size:11px;font-weight:700;color:#64748B;margin-top:12px;">Saved Gallery Photos (check to remove)</div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;">
                                @foreach ($item->gallery_images as $idx => $path)
                                    @php
                                        $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) ? $path : asset('storage/' . ltrim($path, '/'));
                                    @endphp
                                    <div style="border:1px solid #E2E8F0;border-radius:10px;padding:4px;background:#F8FAFC;text-align:center;">
                                        <img src="{{ $url }}" alt="Photo {{ $idx + 1 }}" style="width:68px;height:68px;object-fit:cover;border-radius:8px;display:block;">
                                        <label style="font-size:10.5px;color:#DC2626;display:inline-flex;align-items:center;gap:3px;margin-top:4px;cursor:pointer;">
                                            <input type="checkbox" name="remove_gallery[]" value="{{ $path }}"> Remove
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const mediaInput = document.getElementById('mediaInput');
    const mediaPreview = document.getElementById('mediaPreview');
    const galleryInput = document.getElementById('galleryInput');
    const galleryPreview = document.getElementById('galleryPreview');
    let galleryFiles = [];

    if (mediaInput) {
        mediaInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const nameEl = document.getElementById('mediaFileName');
            if (nameEl) nameEl.textContent = file.name;
            const reader = new FileReader();
            reader.onload = function (e) {
                mediaPreview.innerHTML = '<img src="' + e.target.result + '" alt="Thumbnail Preview">';
            };
            reader.readAsDataURL(file);
        });
    }

    function syncGalleryInput() {
        const dt = new DataTransfer();
        galleryFiles.forEach(f => dt.items.add(f));
        galleryInput.files = dt.files;
        const countEl = document.getElementById('galleryFileCount');
        if (countEl) {
            countEl.textContent = galleryFiles.length > 0
                ? galleryFiles.length + ' new photo(s) selected'
                : 'Select one or more photos';
        }
    }

    function renderGalleryPreview() {
        galleryPreview.innerHTML = '';
        galleryFiles.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function (e) {
                const div = document.createElement('div');
                div.className = 'gallery-thumb';
                div.innerHTML = '<img src="' + e.target.result + '" alt="Gallery">' +
                    '<button type="button" class="remove-x" title="Remove">&times;</button>';
                div.querySelector('.remove-x').addEventListener('click', function () {
                    galleryFiles.splice(index, 1);
                    syncGalleryInput();
                    renderGalleryPreview();
                });
                galleryPreview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    }

    if (galleryInput) {
        galleryInput.addEventListener('change', function () {
            if (this.files && this.files.length) {
                Array.from(this.files).forEach(f => galleryFiles.push(f));
                syncGalleryInput();
                renderGalleryPreview();
            }
        });
    }
});
</script>
@endsection
