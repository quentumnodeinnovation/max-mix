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

    <form method="POST" action="{{ route('inventory.products.store') }}" enctype="multipart/form-data">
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
                        <!-- 1. Item Type at the VERY TOP -->
                        <div class="orn-span-3" style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px;display:grid;grid-template-columns:repeat(auto-fit, minmax(190px, 1fr));gap:14px;">
                            <div>
                                <label class="orn-label">Item Type (Stock vs Forward) *</label>
                                <select name="stock_type" id="stockTypeSelect" required class="form-control" style="width:100%;" onchange="toggleForwardFields()">
                                    <option value="ready" {{ old('stock_type', 'ready') === 'ready' ? 'selected' : '' }}>Ready Stock Item</option>
                                    <option value="forward" {{ old('stock_type') === 'forward' ? 'selected' : '' }}>Forward Item (Order Without Stock)</option>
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
                            <label class="orn-label">SKU *</label>
                            <input type="text" name="sku" list="savedSkusList" value="{{ old('sku') }}" required placeholder="e.g. RDY-SH-101" class="form-control" style="width:100%;">
                            <datalist id="savedSkusList">
                                @foreach (($saved['skus'] ?? []) as $opt)
                                    <option value="{{ $opt }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="orn-label">Category *</label>
                            <input type="text" name="category" list="savedCategoriesList" value="{{ old('category') }}" required placeholder="e.g. Shirts, Jeans" class="form-control" style="width:100%;">
                            <datalist id="savedCategoriesList">
                                @foreach (($saved['categories'] ?? []) as $opt)
                                    <option value="{{ $opt }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="orn-label">Style</label>
                            <input type="text" name="style" list="savedStylesList" value="{{ old('style') }}" placeholder="e.g. Full Sleeve, Polo" class="form-control" style="width:100%;">
                            <datalist id="savedStylesList">
                                @foreach (($saved['styles'] ?? []) as $opt)
                                    <option value="{{ $opt }}">
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="orn-label">Fabric <span style="font-weight:500;color:#64748B;">(Saved / Type)</span></label>
                            <input type="text" name="fabric" id="fabricInput" list="savedFabricsList" value="{{ old('fabric') }}" placeholder="e.g. Oxford Cotton" class="form-control" style="width:100%;">
                            <datalist id="savedFabricsList">
                                @foreach (($saved['fabrics'] ?? []) as $opt)
                                    <option value="{{ $opt }}">
                                @endforeach
                            </datalist>
                            @if (!empty($saved['fabrics']))
                                <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:5px;">
                                    @foreach (array_slice($saved['fabrics'], 0, 5) as $fab)
                                        <button type="button" onclick="document.getElementById('fabricInput').value='{{ addslashes($fab) }}'" style="border:1px solid #CBD5E1;background:#F8FAFC;color:#334155;font-size:10.5px;font-weight:600;padding:2px 7px;border-radius:999px;cursor:pointer;">{{ $fab }}</button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div>
                            <label class="orn-label">Fit</label>
                            <input type="text" name="fit" list="savedFitsList" value="{{ old('fit') }}" placeholder="e.g. Slim Fit, Regular" class="form-control" style="width:100%;">
                            <datalist id="savedFitsList">
                                @foreach (($saved['fits'] ?? []) as $opt)
                                    <option value="{{ $opt }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="orn-label">Insta Video &amp; Photo Link <span style="font-weight:500;color:#64748B;">(Optional)</span></label>
                            <input type="url" name="insta_link" value="{{ old('insta_link') }}" placeholder="https://www.instagram.com/..." class="form-control" style="width:100%;">
                        </div>

                        <div>
                            <label class="orn-label">Wholesale Price (₹) *</label>
                            <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price') }}" required placeholder="0.00" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">MRP (₹) *</label>
                            <input type="number" step="0.01" name="mrp" value="{{ old('mrp') }}" required placeholder="0.00" class="form-control" style="width:100%;">
                        </div>
                        <div>
                            <label class="orn-label">Factory Available Stock (pcs) *</label>
                            <input type="number" name="factory_stock" min="0" required value="{{ old('factory_stock', 500) }}" class="form-control" style="width:100%;">
                        </div>

                        <!-- Multiple Size Ratios & Set-wise Minimum Qty -->
                        <div class="orn-span-3" style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                                <label class="orn-label" style="margin:0;">Size Ratios (Add 1 or more sets) *</label>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <button type="button" onclick="addSizeRatioRow('M L XL')" class="btn btn-outline btn-sm" style="font-size:11px;padding:3px 9px;">+ M L XL</button>
                                    <button type="button" onclick="addSizeRatioRow('S M L XL')" class="btn btn-outline btn-sm" style="font-size:11px;padding:3px 9px;">+ S M L XL</button>
                                    <button type="button" onclick="addSizeRatioRow('M L XL XXL')" class="btn btn-outline btn-sm" style="font-size:11px;padding:3px 9px;">+ M L XL XXL</button>
                                    <button type="button" onclick="addSizeRatioRow('')" class="btn btn-primary btn-sm" style="font-size:11px;padding:3px 9px;">+ Custom Ratio</button>
                                </div>
                            </div>
                            <div id="sizeRatiosContainer" style="display:flex;flex-direction:column;gap:8px;">
                                <div class="size-ratio-row" style="display:flex;gap:8px;align-items:center;">
                                    <input type="text" name="size_ratios[]" value="{{ old('size_ratios.0', 'M L XL') }}" placeholder="e.g. M L XL" class="form-control size-ratio-input" style="flex:1;" oninput="recalcSetMinQty()">
                                    <button type="button" onclick="removeSizeRatioRow(this)" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;">&times;</button>
                                </div>
                            </div>
                            <input type="hidden" name="size" id="combinedSizeInput" value="{{ old('size', 'M L XL') }}">

                            <div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:14px;margin-top:12px;">
                                <div>
                                    <label class="orn-label">Pieces per Set *</label>
                                    <input type="number" name="pieces_per_set" id="piecesPerSetInput" min="1" required value="{{ old('pieces_per_set', 6) }}" class="form-control" style="width:100%;" oninput="recalcSetMinQty()">
                                </div>
                                <div>
                                    <label class="orn-label">Minimum Qty (Set-wise Auto) *</label>
                                    <input type="number" name="min_qty" id="minQtyInput" min="1" required value="{{ old('min_qty', 6) }}" class="form-control" style="width:100%;">
                                </div>
                            </div>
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
    const row = document.createElement('div');
    row.className = 'size-ratio-row';
    row.style.cssText = 'display:flex;gap:8px;align-items:center;';
    row.innerHTML = '<input type="text" name="size_ratios[]" placeholder="e.g. S M L XL" class="form-control size-ratio-input" style="flex:1;" oninput="recalcSetMinQty()">' +
        '<button type="button" onclick="removeSizeRatioRow(this)" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;">&times;</button>';
    row.querySelector('input').value = presetVal || '';
    container.appendChild(row);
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
    const inputs = Array.from(document.querySelectorAll('.size-ratio-input'));
    const valid = inputs.map(i => i.value.trim()).filter(Boolean);
    const setsCount = Math.max(1, valid.length);
    const pps = Math.max(1, parseInt(document.getElementById('piecesPerSetInput').value || '1', 10));
    document.getElementById('minQtyInput').value = setsCount * pps;
    document.getElementById('combinedSizeInput').value = valid.join(' | ') || 'M L XL';
}
</script>
@endsection
