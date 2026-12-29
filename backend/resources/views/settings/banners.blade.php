@extends('layouts.app')

@section('title', 'Banner Management | REDYON Enterprise')
@section('breadcrumb', 'Settings / Banners')
@section('page_title', 'Dashboard Banners')

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="Banners Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">Dashboard Banners <span style="font-size:13px;font-weight:600;color:#64748B;">({{ $banners->count() }})</span></h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;align-items:center;">
                <a href="{{ route('settings.index', ['section' => 'google']) }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Google API</a>
                <a href="{{ route('settings.index', ['section' => 'rules']) }}" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Radius &amp; Rules</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
<style>
.bn-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-top: 3px solid #2563EB;
    border-radius: 2px;
    overflow: hidden;
}
.bn-card-head {
    padding: 14px 18px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.bn-label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 6px;
}
.bn-input {
    width: 100%;
    height: 40px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 2px;
    font-size: 13px;
    color: #0F172A;
    background: #FFFFFF;
    box-sizing: border-box;
    outline: none;
}
.bn-input:focus {
    border-color: #2563EB;
}
.bn-badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 2px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
</style>

<div style="display:flex;flex-direction:column;gap:16px;">
    @if ($errors->any())
        <div style="background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:12px 16px;border-radius:2px;font-size:13px;">
            <div style="font-weight:800;margin-bottom:4px;">Please fix the following:</div>
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Add Multiple Banners Form -->
    <div class="bn-card">
        <div class="bn-card-head">
            <div>
                <h2 style="font-size:15px;font-weight:800;color:#0F172A;margin:0;">Add New Banner(s)</h2>
                <div style="font-size:11.5px;color:#64748B;margin-top:2px;">Select multiple images at once or create a text banner for the mobile app slider.</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:minmax(0,1.4fr) minmax(290px,1fr);gap:18px;padding:18px;align-items:start;" class="bn-form-grid">
            <form method="POST" action="{{ route('settings.banners.store') }}" enctype="multipart/form-data" style="margin:0;">
                @csrf
                <div style="margin-bottom:14px;">
                    <label class="bn-label">Banner Image(s) (Multiple)</label>
                    <input type="file" id="bnImagesInput" name="images[]" multiple accept="image/png,image/jpeg,image/webp" style="display:none;">
                    <div id="bnDropZone"
                         onclick="document.getElementById('bnImagesInput').click();"
                         style="border:1.5px dashed #94A3B8;border-radius:2px;background:#F8FAFC;padding:16px 14px;text-align:center;cursor:pointer;transition:all 0.15s ease;">
                        <div style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:2px;background:#EFF6FF;border:1px solid #BFDBFE;color:#1D4ED8;margin-bottom:6px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        </div>
                        <div style="font-size:12.5px;font-weight:700;color:#0F172A;">Drag &amp; drop banner images here, or <span style="color:#1D4ED8;text-decoration:underline;">browse</span></div>
                        <div style="font-size:11px;color:#64748B;margin-top:2px;">PNG, JPG or WebP &bull; Multiple images supported</div>
                    </div>
                    <div id="bnSelectedThumbs" style="display:none;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:14px;margin-bottom:14px;">
                    <div>
                        <label class="bn-label">Title (Optional)</label>
                        <input type="text" id="bnTitleInput" name="title" value="{{ old('title') }}" placeholder="e.g. Festive Offer 20% Off" class="bn-input">
                    </div>
                    <div>
                        <label class="bn-label">Subtitle (Optional)</label>
                        <input type="text" id="bnSubtitleInput" name="subtitle" value="{{ old('subtitle') }}" placeholder="e.g. Valid on bulk orders" class="bn-input">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(140px, 1fr));gap:14px;align-items:end;">
                    <div>
                        <label class="bn-label">Button Text (Optional)</label>
                        <input type="text" id="bnCtaInput" name="cta_text" value="{{ old('cta_text') }}" placeholder="e.g. Explore now" class="bn-input">
                    </div>
                    <div>
                        <label class="bn-label">Background Color</label>
                        <input type="color" id="bnBgInput" name="bg_color" value="{{ old('bg_color', '#0F4C81') }}"
                               style="width:100%;height:40px;padding:3px;border:1px solid #CBD5E1;border-radius:2px;background:#FFFFFF;cursor:pointer;box-sizing:border-box;">
                    </div>
                    <div>
                        <label class="bn-label">Sort Order</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="bn-input">
                    </div>
                    <div>
                        <button type="submit" style="width:100%;height:40px;background:#0F172A;color:#FFFFFF;border:0;border-radius:2px;font-size:13px;font-weight:700;cursor:pointer;">
                            + Upload Banner(s)
                        </button>
                    </div>
                </div>
            </form>

            <!-- Live Mobile Phone Home Screen Preview -->
            <div style="border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;padding:12px;display:flex;flex-direction:column;align-items:center;">
                <div style="width:100%;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <span style="font-size:10.5px;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:0.4px;">Live App Home Preview</span>
                    <span id="bnPreviewImgCount" style="font-size:10px;font-weight:700;color:#1D4ED8;background:#EFF6FF;border:1px solid #BFDBFE;padding:1px 6px;border-radius:2px;">No Image</span>
                </div>

                <!-- Phone Mockup Frame -->
                <div style="width:268px;background:#0F172A;border-radius:28px;padding:9px;box-shadow:0 16px 36px rgba(15,23,42,0.22);">
                    <div style="background:#F8FAFC;border-radius:20px;overflow:hidden;display:flex;flex-direction:column;">
                        <!-- Status Bar + Notch -->
                        <div style="background:#FFFFFF;padding:7px 14px 4px;display:flex;justify-content:space-between;align-items:center;font-size:9px;font-weight:800;color:#0F172A;">
                            <span>9:41</span>
                            <div style="width:52px;height:11px;border-radius:99px;background:#0F172A;"></div>
                            <span style="letter-spacing:1px;">•••</span>
                        </div>

                        <!-- App Header -->
                        <div style="background:#FFFFFF;padding:6px 12px 9px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #F1F5F9;">
                            <div>
                                <div style="font-size:11.5px;font-weight:900;color:#0F172A;letter-spacing:0.3px;">REDYON</div>
                                <div style="font-size:8.5px;color:#64748B;font-weight:600;">Good Morning, Distributor</div>
                            </div>
                            <div style="width:24px;height:24px;border-radius:99px;background:#EFF6FF;color:#1D4ED8;display:grid;place-items:center;font-size:9px;font-weight:800;">RD</div>
                        </div>

                        <!-- Home Body -->
                        <div style="padding:10px;display:flex;flex-direction:column;gap:9px;">
                            <!-- Live Updating Banner Slider -->
                            <div>
                                <div id="bnPreviewCard" style="position:relative;height:106px;border-radius:12px;overflow:hidden;background:linear-gradient(135deg, #0F4C81 0%, rgba(15,76,129,0.78) 100%);display:flex;flex-direction:column;justify-content:center;padding:10px 12px;color:#FFFFFF;">
                                    <img id="bnPreviewImg" src="" alt="" style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                                    <div id="bnPreviewOverlay" style="position:absolute;inset:0;background:linear-gradient(90deg, rgba(0,0,0,0.55) 0%, rgba(0,0,0,0.15) 100%);display:none;"></div>
                                    <div id="bnPreviewTextWrap" style="position:relative;z-index:2;max-width:82%;">
                                        <div id="bnPreviewTitle" style="font-size:12px;font-weight:800;line-height:1.18;color:#FFFFFF;">Festive Offer 20% Off</div>
                                        <div id="bnPreviewSubtitle" style="font-size:9px;color:rgba(255,255,255,0.92);margin-top:2px;line-height:1.2;">Valid on bulk orders</div>
                                        <span id="bnPreviewCta" style="display:inline-block;margin-top:6px;padding:3px 8px;border-radius:999px;background:#FFFFFF;color:#0F172A;font-size:8.5px;font-weight:800;">Explore now</span>
                                    </div>
                                </div>
                                <div style="display:flex;justify-content:center;gap:4px;margin-top:6px;">
                                    <span style="width:12px;height:3px;border-radius:99px;background:#0F172A;"></span>
                                    <span style="width:4px;height:3px;border-radius:99px;background:#CBD5E1;"></span>
                                    <span style="width:4px;height:3px;border-radius:99px;background:#CBD5E1;"></span>
                                </div>
                            </div>

                            <!-- Mock Summary Cards -->
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;">
                                <div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:8px;padding:7px 8px;">
                                    <div style="font-size:7.5px;color:#64748B;font-weight:700;">Purchase Summary</div>
                                    <div style="font-size:11px;color:#0F172A;font-weight:800;margin-top:2px;">₹1,41,700</div>
                                </div>
                                <div style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:8px;padding:7px 8px;">
                                    <div style="font-size:7.5px;color:#64748B;font-weight:700;">Stock Summary</div>
                                    <div style="font-size:11px;color:#1D4ED8;font-weight:800;margin-top:2px;">337 pcs</div>
                                </div>
                            </div>

                            <!-- Mock Quick Action Grid -->
                            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;">
                                <div style="text-align:center;">
                                    <div style="height:28px;border-radius:7px;background:#EFF6FF;border:1px solid #DBEAFE;margin:0 auto;"></div>
                                    <div style="font-size:7px;color:#475569;font-weight:700;margin-top:2px;">Order</div>
                                </div>
                                <div style="text-align:center;">
                                    <div style="height:28px;border-radius:7px;background:#ECFDF5;border:1px solid #A7F3D0;margin:0 auto;"></div>
                                    <div style="font-size:7px;color:#475569;font-weight:700;margin-top:2px;">Stock</div>
                                </div>
                                <div style="text-align:center;">
                                    <div style="height:28px;border-radius:7px;background:#FFFBEB;border:1px solid #FDE68A;margin:0 auto;"></div>
                                    <div style="font-size:7px;color:#475569;font-weight:700;margin-top:2px;">Exchange</div>
                                </div>
                                <div style="text-align:center;">
                                    <div style="height:28px;border-radius:7px;background:#F3E8FF;border:1px solid #DDD6FE;margin:0 auto;"></div>
                                    <div style="font-size:7px;color:#475569;font-weight:700;margin-top:2px;">Partners</div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Navigation Bar -->
                        <div style="background:#FFFFFF;border-top:1px solid #E2E8F0;padding:7px 10px 8px;display:grid;grid-template-columns:repeat(4,1fr);text-align:center;font-size:7.5px;font-weight:700;color:#64748B;">
                            <span style="color:#1D4ED8;font-weight:800;">Home</span>
                            <span>Catalog</span>
                            <span>Orders</span>
                            <span>Profile</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <style>@media(max-width:960px){.bn-form-grid{grid-template-columns:1fr !important;}}</style>
    </div>

    <!-- Existing Banners Grid -->
    <div class="bn-card">
        <div class="bn-card-head">
            <h2 style="font-size:15px;font-weight:800;color:#0F172A;margin:0;">All Banners ({{ $banners->count() }})</h2>
        </div>

        @if ($banners->isEmpty())
            <div style="padding:36px 20px;text-align:center;color:#64748B;font-size:13px;">
                No banners added yet. Upload one or more banners above to display in the app slider.
            </div>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));gap:14px;padding:18px;">
                @foreach ($banners as $banner)
                    <div style="border:1px solid #CBD5E1;border-radius:2px;overflow:hidden;background:#FFFFFF;display:flex;flex-direction:column;">
                        @if ($banner->imageUrl())
                            <div style="height:130px;background:{{ $banner->bg_color ?? '#0F4C81' }};border-bottom:1px solid #E2E8F0;">
                                <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title ?? 'Banner' }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                            </div>
                        @else
                            <div style="height:130px;background:{{ $banner->bg_color ?? '#0F4C81' }};color:#FFFFFF;padding:14px;display:flex;flex-direction:column;justify-content:center;border-bottom:1px solid #E2E8F0;">
                                <div style="font-size:15px;font-weight:800;">{{ $banner->title ?? 'Promotional Banner' }}</div>
                                @if ($banner->subtitle)
                                    <div style="font-size:11.5px;opacity:0.9;margin-top:4px;">{{ $banner->subtitle }}</div>
                                @endif
                            </div>
                        @endif

                        <div style="padding:10px 12px;display:flex;flex-direction:column;gap:8px;flex:1;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="font-size:12.5px;font-weight:700;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $banner->title ?: 'Image Banner #' . $banner->id }}</span>
                                <span class="bn-badge" style="background:{{ $banner->is_active ? '#ECFDF5' : '#F1F5F9' }};color:{{ $banner->is_active ? '#15803D' : '#64748B' }};border:1px solid {{ $banner->is_active ? '#86EFAC' : '#CBD5E1' }};">
                                    {{ $banner->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>

                            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:8px;border-top:1px solid #E2E8F0;">
                                <form method="POST" action="{{ route('settings.banners.toggle', $banner) }}" style="margin:0;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" style="height:28px;padding:0 10px;border:1px solid #CBD5E1;border-radius:2px;background:#F8FAFC;color:#0F172A;font-size:11.5px;font-weight:700;cursor:pointer;">
                                        {{ $banner->is_active ? 'Set Inactive' : 'Set Active' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('settings.banners.destroy', $banner) }}" style="margin:0;" onsubmit="return confirm('Delete this banner?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="height:28px;padding:0 10px;border:1px solid #FCA5A5;border-radius:2px;background:#FEF2F2;color:#B91C1C;font-size:11.5px;font-weight:700;cursor:pointer;">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const imgInput = document.getElementById('bnImagesInput');
    const titleInput = document.getElementById('bnTitleInput');
    const subInput = document.getElementById('bnSubtitleInput');
    const ctaInput = document.getElementById('bnCtaInput');
    const bgInput = document.getElementById('bnBgInput');

    const card = document.getElementById('bnPreviewCard');
    const imgEl = document.getElementById('bnPreviewImg');
    const overlay = document.getElementById('bnPreviewOverlay');
    const imgCount = document.getElementById('bnPreviewImgCount');
    const titleEl = document.getElementById('bnPreviewTitle');
    const subEl = document.getElementById('bnPreviewSubtitle');
    const ctaEl = document.getElementById('bnPreviewCta');

    function syncPreview() {
        const t = titleInput ? titleInput.value.trim() : '';
        const s = subInput ? subInput.value.trim() : '';
        const c = ctaInput ? ctaInput.value.trim() : '';
        const bg = bgInput ? bgInput.value : '#0F4C81';
        const hasImg = imgEl && imgEl.style.display === 'block';
        const hasText = Boolean(t || s || c);

        if (card) {
            card.style.background = `linear-gradient(135deg, ${bg} 0%, ${bg}C7 100%)`;
        }
        if (overlay) {
            overlay.style.display = (hasImg && (hasText || !hasImg)) ? 'block' : 'none';
        }
        if (titleEl) {
            titleEl.textContent = t || 'Festive Offer 20% Off';
            titleEl.style.display = (t || !hasImg) ? 'block' : 'none';
        }
        if (subEl) {
            subEl.textContent = s || 'Valid on bulk orders';
            subEl.style.display = (s || !hasImg) ? 'block' : 'none';
        }
        if (ctaEl) {
            ctaEl.textContent = c || 'Explore now';
            ctaEl.style.display = (c || !hasImg) ? 'inline-block' : 'none';
        }
    }

    const dropZone = document.getElementById('bnDropZone');
    const thumbsWrap = document.getElementById('bnSelectedThumbs');

    function handleFilesUpdate(files) {
        if (files && files.length > 0) {
            const url = URL.createObjectURL(files[0]);
            imgEl.src = url;
            imgEl.style.display = 'block';
            imgCount.textContent = files.length + (files.length === 1 ? ' Image' : ' Images');
            if (thumbsWrap) {
                thumbsWrap.style.display = 'flex';
                thumbsWrap.innerHTML = '';
                Array.from(files).forEach((f) => {
                    const chip = document.createElement('div');
                    chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:3px 7px 3px 3px;border:1px solid #CBD5E1;border-radius:2px;background:#FFFFFF;font-size:11px;font-weight:600;color:#0F172A;';
                    const tUrl = URL.createObjectURL(f);
                    chip.innerHTML = '<img src="' + tUrl + '" style="width:28px;height:22px;object-fit:cover;border-radius:2px;">' +
                        '<span style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + f.name + '</span>';
                    thumbsWrap.appendChild(chip);
                });
            }
        } else {
            imgEl.src = '';
            imgEl.style.display = 'none';
            overlay.style.display = 'none';
            imgCount.textContent = 'No Image';
            if (thumbsWrap) {
                thumbsWrap.style.display = 'none';
                thumbsWrap.innerHTML = '';
            }
        }
        syncPreview();
    }

    if (imgInput) {
        imgInput.addEventListener('change', () => handleFilesUpdate(imgInput.files));
    }

    if (dropZone && imgInput) {
        ['dragenter', 'dragover'].forEach((ev) => {
            dropZone.addEventListener(ev, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.style.borderColor = '#2563EB';
                dropZone.style.background = '#EFF6FF';
            });
        });
        ['dragleave', 'drop'].forEach((ev) => {
            dropZone.addEventListener(ev, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.style.borderColor = '#94A3B8';
                dropZone.style.background = '#F8FAFC';
            });
        });
        dropZone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                imgInput.files = e.dataTransfer.files;
                handleFilesUpdate(imgInput.files);
            }
        });
    }

    [titleInput, subInput, ctaInput, bgInput].forEach((el) => {
        if (el) el.addEventListener('input', syncPreview);
    });
    syncPreview();
})();
</script>
@endpush
