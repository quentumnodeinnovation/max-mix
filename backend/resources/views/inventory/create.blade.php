@extends('layouts.app')

@section('title', 'Add New Product')
@section('breadcrumb', 'Management / Product / Add')
@section('page_title', 'Product Add')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Add Product Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Add New Product</h1>
            </div>
            <div class="profile-toolbar-right">
                <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">View Product List</a>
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
    .orn-card-body {
        padding: 20px;
    }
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
    .media-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .gallery-preview-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .gallery-thumb {
        position: relative;
        width: 70px;
        height: 70px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #CBD5E1;
        background: #F8FAFC;
    }
    .gallery-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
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

    <form method="POST" action="{{ route('inventory.products.store') }}" enctype="multipart/form-data" onsubmit="recalcSetMinQty()">
        @csrf
        <div class="orn-grid">
            <!-- LEFT: Product Basic Details -->
            <div class="orn-card">
                <div class="orn-card-header">
                    <h2 class="orn-card-title">Product Basic Details</h2>
                    <span style="font-size:11.5px;color:#64748B;">Fields marked * are required</span>
                </div>
                <div class="orn-card-body">
                    <div class="orn-form-grid">
                        <!-- 1. Item Type & Publish Status at the VERY TOP -->
                        <div class="orn-span-3" style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px;display:grid;grid-template-columns:repeat(auto-fit, minmax(190px, 1fr));gap:14px;">
                            <div>
                                <label class="orn-label">Item Type (Stock vs Forward) *</label>
                                <select name="stock_type" id="stockTypeSelect" required class="form-control" style="width:100%;" onchange="toggleForwardFields()">
                                    <option value="ready" {{ old('stock_type', 'ready') === 'ready' ? 'selected' : '' }}>Ready Stock Item</option>
                                    <option value="forward" {{ old('stock_type') === 'forward' ? 'selected' : '' }}>Forward Item (Order Without Stock)</option>
                                </select>
                            </div>
                            <div>
                                <label class="orn-label">Publish Status *</label>
                                <select name="is_active" required class="form-control" style="width:100%;">
                                    <option value="0" {{ old('is_active', '0') === '0' ? 'selected' : '' }}>Draft (Hidden in App)</option>
                                    <option value="1" {{ old('is_active', '0') === '1' ? 'selected' : '' }}>Publish (Visible in App)</option>
                                </select>
                            </div>
                            <div id="forwardDaysWrap" style="display:{{ old('stock_type') === 'forward' ? 'block' : 'none' }};">
                                <label class="orn-label">Forward Delivery Time (Days) *</label>
                                <input type="number" name="forward_delivery_days" id="forwardDaysInput" min="1" max="365" value="{{ old('forward_delivery_days', 15) }}" placeholder="e.g. 15" class="form-control" style="width:100%;">
                            </div>
                            <div id="forwardStatusWrap" style="display:{{ old('stock_type') === 'forward' ? 'block' : 'none' }};">
                                <label class="orn-label">Forward Item Status *</label>
                                <select name="forward_status" id="forwardStatusInput" class="form-control" style="width:100%;">
                                    <option value="on_production" {{ old('forward_status', 'on_production') === 'on_production' ? 'selected' : '' }}>1. ON PRODUCTION</option>
                                    <option value="on_packing" {{ old('forward_status') === 'on_packing' ? 'selected' : '' }}>2. ON PACKING</option>
                                    <option value="dispatched" {{ old('forward_status') === 'dispatched' ? 'selected' : '' }}>3. DISPATCHED</option>
                                    <option value="delivered" {{ old('forward_status') === 'delivered' ? 'selected' : '' }}>4. DELIVERED</option>
                                </select>
                            </div>
                        </div>

                        <div class="orn-span-3">
                            <label class="orn-label">Product Name * <span style="font-weight:500;color:#64748B;">(Select saved or type new)</span></label>
                            <input type="text" name="name" list="savedNamesList" value="{{ old('name') }}" required placeholder="Enter full product name (e.g. Oxford Solid Shirt)" class="form-control" style="width:100%;">
                            <datalist id="savedNamesList">
                                @foreach (($saved['names'] ?? []) as $opt)
                                    <option value="{{ $opt }}">
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="orn-label">SKU (Optional)</label>
                            <input type="text" name="sku" value="{{ old('sku') }}" autocomplete="off" placeholder="Enter SKU or leave blank" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Category *</label>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select name="category" id="productCategorySelect" required class="form-control" style="flex:1;">
                                    <option value="">Select Category</option>
                                    @foreach (($categories ?? []) as $cat)
                                        <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline btn-sm" onclick="openQuickMasterModal('category')" title="Add New Category" style="height:38px; min-width:38px; font-size:16px; font-weight:700; padding:0;">+</button>
                            </div>
                        </div>
                        <div>
                            <label class="orn-label">Style</label>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select name="style" id="productStyleSelect" class="form-control" style="flex:1;">
                                    <option value="">Select Style</option>
                                    @foreach (($styles ?? []) as $st)
                                        <option value="{{ $st }}" {{ old('style') === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline btn-sm" onclick="openQuickMasterModal('style')" title="Add New Style" style="height:38px; min-width:38px; font-size:16px; font-weight:700; padding:0;">+</button>
                            </div>
                        </div>

                        <div>
                            <label class="orn-label">Fabric</label>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select name="fabric" id="productFabricSelect" class="form-control" style="flex:1;">
                                    <option value="">Select Fabric</option>
                                    @foreach (($fabrics ?? []) as $fab)
                                        <option value="{{ $fab }}" {{ old('fabric') === $fab ? 'selected' : '' }}>{{ $fab }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline btn-sm" onclick="openQuickMasterModal('fabric')" title="Add New Fabric" style="height:38px; min-width:38px; font-size:16px; font-weight:700; padding:0;">+</button>
                            </div>
                        </div>
                        <div>
                            <label class="orn-label">Fit</label>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select name="fit" id="productFitSelect" class="form-control" style="flex:1;">
                                    <option value="">Select Fit</option>
                                    @foreach (($fits ?? []) as $ft)
                                        <option value="{{ $ft }}" {{ old('fit') === $ft ? 'selected' : '' }}>{{ $ft }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline btn-sm" onclick="openQuickMasterModal('fit')" title="Add New Fit" style="height:38px; min-width:38px; font-size:16px; font-weight:700; padding:0;">+</button>
                            </div>
                        </div>
                        <div>
                            <label class="orn-label">Insta Video &amp; Photo Link <span style="font-weight:500;color:#64748B;">(Optional)</span></label>
                            <input type="url" name="insta_link" value="{{ old('insta_link') }}" placeholder="https://www.instagram.com/..." class="form-control" style="width:100%;">
                        </div>

                        <div>
                            <label class="orn-label">Wholesale Price (₹) *</label>
                            <input type="number" step="0.01" name="wholesale_price" id="wholesalePriceInput" value="{{ old('wholesale_price') }}" required placeholder="0.00" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Distributor Margin (%) *</label>
                            <input type="number" step="0.01" min="0" id="distributorMarginInput" value="{{ old('margin_percent', 0) }}" required placeholder="e.g. 20" class="form-control" style="width:100%;">
                            <input type="hidden" name="mrp" id="calculatedMrpInput" value="{{ old('mrp', 0) }}">
                            <div style="margin-top:5px; font-size:12px; font-weight:600; color:#15803D;">
                                Final Price (with Margin): ₹<span id="calculatedMrpDisplay">0.00</span>
                            </div>
                        </div>
                        <div>
                            <label class="orn-label">Total Stock (pcs) *</label>
                            <input type="number" name="factory_stock" id="factoryStockInput" min="0" required readonly value="{{ old('factory_stock', 300) }}" class="form-control" style="width:100%;background:#F1F5F9;cursor:not-allowed;font-weight:700;color:#0F172A;">
                        </div>
                        <div>
                            <label class="orn-label">Show in App Home Page</label>
                            <select name="show_on_home" class="form-control" style="width:100%;">
                                <option value="0" {{ old('show_on_home', '0') === '0' ? 'selected' : '' }}>No</option>
                                <option value="1" {{ old('show_on_home') === '1' ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>

                        <!-- Size Ratios & Set-wise Minimum Qty (Cloneable Single-Line Rows) -->
                        <div class="orn-span-3" style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                                <label class="orn-label" style="margin:0;">Size Ratios (Add 1 or more sets) *</label>
                                <button type="button" onclick="addSizeRatioRow('')" class="btn btn-primary btn-sm" title="Clone / Add Size Ratio Row" style="height:30px;min-width:34px;font-size:16px;font-weight:700;padding:0 10px;line-height:1;">+</button>
                            </div>

                            <div style="display:grid;grid-template-columns:minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr) 34px;gap:8px;margin-bottom:6px;">
                                <label class="orn-label" style="font-size:11px;margin:0;">Size (e.g. XL M L)</label>
                                <label class="orn-label" style="font-size:11px;margin:0;">Pieces per Set *</label>
                                <label class="orn-label" style="font-size:11px;margin:0;">Minimum Qty *</label>
                                <label class="orn-label" style="font-size:11px;margin:0;">Available Sets *</label>
                                <span></span>
                            </div>

                            <div id="sizeRatiosContainer" style="display:flex;flex-direction:column;gap:8px;">
                                <div class="size-ratio-row" style="display:grid;grid-template-columns:minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr) 34px;gap:8px;align-items:center;">
                                    <input type="text" name="size_ratios[]" value="{{ old('size_ratios.0', 'M L XL') }}" placeholder="e.g. XL M L" class="form-control size-ratio-input" oninput="recalcSetMinQty()">
                                    <input type="number" min="1" name="row_pieces_per_set[]" value="{{ old('row_pieces_per_set.0', old('pieces_per_set', 6)) }}" required class="form-control row-pps-input" oninput="onRowPpsChange(this)" onchange="onRowPpsChange(this)">
                                    <input type="number" min="1" name="row_min_qty[]" value="{{ old('row_min_qty.0', old('min_qty', 6)) }}" required class="form-control row-minqty-input" oninput="recalcSetMinQty()" onchange="recalcSetMinQty()">
                                    <input type="number" min="0" name="available_sets[]" value="{{ old('available_sets.0', 50) }}" required class="form-control row-avail-sets-input" oninput="recalcSetMinQty()" onchange="recalcSetMinQty()">
                                    <span></span>
                                </div>
                            </div>
                            <input type="hidden" name="size" id="combinedSizeInput" value="{{ old('size', 'M L XL') }}">
                            <input type="hidden" name="pieces_per_set" id="piecesPerSetInput" value="{{ old('pieces_per_set', 6) }}">
                            <input type="hidden" name="min_qty" id="minQtyInput" value="{{ old('min_qty', 6) }}">
                        </div>

                        <!-- Item Detail (Long Description) -->
                        <div class="orn-span-3">
                            <label class="orn-label">Item Detail (Long Description)</label>
                            <textarea name="description" rows="4" placeholder="Enter full product specifications, wash care, stitching details, etc..." class="form-control" style="width:100%;">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <div style="margin-top:20px;padding-top:16px;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:10px;">
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-weight:700;">Save &amp; Upload Product</button>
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
                            <span>No Media Selected</span>
                        </div>
                        <input type="file" name="image" id="mediaInput" accept="image/*" class="sr-only-file">
                        <label for="mediaInput" class="custom-upload-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span>Choose Thumbnail Image</span>
                        </label>
                        <div id="mediaFileName" class="file-status-text">PNG, JPG, WEBP up to 4MB</div>
                    </div>

                    <hr style="border:none;border-top:1px solid #E2E8F0;margin:16px 0;">

                    <div>
                        <label class="orn-label">Gallery Images (Up to 15 Photos)</label>
                        <input type="file" name="gallery_images[]" id="galleryInput" accept="image/*" multiple class="sr-only-file">
                        <label for="galleryInput" class="custom-upload-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                            <span>Add Gallery Photos (Max 15)</span>
                        </label>
                        <div id="galleryFileCount" class="file-status-text">Select up to 15 photos</div>
                        <div id="galleryPreview" class="gallery-preview-grid"></div>
                    </div>

                    <hr style="border:none;border-top:1px solid #E2E8F0;margin:16px 0;">

                    @include('inventory._color_variants_section', ['existingColorVariants' => []])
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
            const nameEl = document.getElementById('mediaFileName');
            if (!file) {
                mediaPreview.innerHTML = '<span>No Media Selected</span>';
                if (nameEl) nameEl.textContent = 'PNG, JPG, WEBP up to 4MB';
                return;
            }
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
                ? galleryFiles.length + ' photo(s) selected'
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
                Array.from(this.files).forEach(f => {
                    if (galleryFiles.length < 15) {
                        galleryFiles.push(f);
                    }
                });
                syncGalleryInput();
                renderGalleryPreview();
            }
        });
    }
});

function toggleForwardFields() {
    const sel = document.getElementById('stockTypeSelect');
    const isForward = sel && sel.value === 'forward';
    document.getElementById('forwardDaysWrap').style.display = isForward ? 'block' : 'none';
    document.getElementById('forwardStatusWrap').style.display = isForward ? 'block' : 'none';
}

function addSizeRatioRow(presetVal) {
    const container = document.getElementById('sizeRatiosContainer');
    const firstPps = container.querySelector('.row-pps-input')?.value || '6';
    const firstSets = container.querySelector('.row-avail-sets-input')?.value || '50';
    const row = document.createElement('div');
    row.className = 'size-ratio-row';
    row.style.cssText = 'display:grid;grid-template-columns:minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr) 34px;gap:8px;align-items:center;';
    row.innerHTML =
        '<input type="text" name="size_ratios[]" placeholder="e.g. XL M L" class="form-control size-ratio-input" oninput="recalcSetMinQty()">' +
        '<input type="number" min="1" name="row_pieces_per_set[]" value="' + firstPps + '" required class="form-control row-pps-input" oninput="onRowPpsChange(this)">' +
        '<input type="number" min="1" name="row_min_qty[]" value="' + firstPps + '" required class="form-control row-minqty-input" oninput="recalcSetMinQty()" onchange="recalcSetMinQty()">' +
        '<input type="number" min="0" name="available_sets[]" value="' + firstSets + '" required class="form-control row-avail-sets-input" oninput="recalcSetMinQty()">' +
        '<button type="button" onclick="removeSizeRatioRow(this)" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;height:36px;min-width:34px;padding:0;">&times;</button>';
    row.querySelector('.size-ratio-input').value = presetVal || '';
    container.appendChild(row);
    recalcSetMinQty();
}

function onRowPpsChange(ppsInput) {
    const row = ppsInput.closest('.size-ratio-row');
    const minInput = row ? row.querySelector('.row-minqty-input') : null;
    if (minInput) {
        minInput.value = Math.max(1, parseInt(ppsInput.value || '1', 10));
    }
    recalcSetMinQty();
}

function removeSizeRatioRow(btn) {
    const container = document.getElementById('sizeRatiosContainer');
    if (container.querySelectorAll('.size-ratio-row').length > 1) {
        btn.closest('.size-ratio-row').remove();
        recalcSetMinQty();
    }
}

function recalcSetMinQty() {
    const rows = Array.from(document.querySelectorAll('#sizeRatiosContainer .size-ratio-row'));
    const validSizes = [];
    let maxMinQty = 1;
    let firstPps = 6;
    let totalStock = 0;

    rows.forEach((row, idx) => {
        const sz = (row.querySelector('.size-ratio-input')?.value || '').trim();
        const pps = Math.max(1, parseInt(row.querySelector('.row-pps-input')?.value || '1', 10));
        const setsInput = row.querySelector('.row-avail-sets-input');
        const minInput = row.querySelector('.row-minqty-input');
        const sets = Math.max(0, parseInt(setsInput?.value || '0', 10));
        if (minInput && sets > 0) {
            minInput.max = String(sets);
            if (parseInt(minInput.value || '1', 10) > sets) {
                minInput.value = String(sets);
            }
        } else if (minInput) {
            minInput.removeAttribute('max');
        }
        const mq = Math.max(1, parseInt(minInput?.value || String(pps), 10));
        if (idx === 0) firstPps = pps;
        if (sz) validSizes.push(sz);
        if (mq > maxMinQty) maxMinQty = mq;
        totalStock += pps * sets;
    });

    document.getElementById('piecesPerSetInput').value = firstPps;
    document.getElementById('minQtyInput').value = maxMinQty;
    document.getElementById('combinedSizeInput').value = validSizes.join(' | ') || 'M L XL';
    const stockEl = document.getElementById('factoryStockInput');
    if (stockEl) stockEl.value = totalStock;
}
</script>
@include('inventory._quick_master_modal')
@endsection
