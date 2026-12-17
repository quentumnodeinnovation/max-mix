@extends('layouts.app')

@section('title', 'Banner Management | REDYON Enterprise')

@section('content')
<div class="content-container" style="max-width: 1080px; margin: 0 auto; padding: 24px 20px 48px;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span style="font-size: 26px;">🖼️</span>
                <h1 style="font-size: 24px; font-weight: 800; color: #0F172A; margin: 0; letter-spacing: -0.5px;">Dashboard Banners</h1>
                <span class="badge" style="background: #EFF6FF; color: #1D4ED8; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 6px;">Dynamic Slider</span>
            </div>
            <p style="color: #64748B; font-size: 14px; margin: 0;">Add single or multiple promotional banners here. Active banners automatically appear in the mobile app dashboard slider.</p>
        </div>
    </div>

    @if (session('status'))
        <div style="background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; font-size: 14px; font-weight: 600;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px;">
            <div style="font-weight: 700; margin-bottom: 6px;">Please correct the following errors:</div>
            <ul style="margin: 0; padding-left: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Add Multiple Banners Form -->
    <div class="card" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04); margin-bottom: 28px; overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #F1F5F9; background: linear-gradient(to right, #F8FAFC, #FFFFFF);">
            <h2 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">Add New Banner(s)</h2>
            <p style="font-size: 12.5px; color: #64748B; margin: 4px 0 0;">Select multiple images at once to upload multiple banners together, or create a text banner.</p>
        </div>

        <form method="POST" action="{{ route('settings.banners.store') }}" enctype="multipart/form-data" style="padding: 22px 24px;">
            @csrf
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Banner Image(s) (Multiple Allowed)</label>
                    <input type="file" name="images[]" multiple accept="image/png,image/jpeg,image/webp" style="width: 100%; padding: 8px 10px; border: 1.5px dashed #CBD5E1; border-radius: 10px; background: #F8FAFC; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Title (Optional)</label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Festive Offer 20% Off" style="width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13.5px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Subtitle (Optional)</label>
                    <input type="text" name="subtitle" value="{{ old('subtitle') }}" placeholder="e.g. Valid on bulk orders" style="width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13.5px;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; align-items: end;">
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Button Text (Optional)</label>
                    <input type="text" name="cta_text" value="{{ old('cta_text') }}" placeholder="e.g. Explore now" style="width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13.5px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Background Color</label>
                    <input type="color" name="bg_color" value="{{ old('bg_color', '#0F4C81') }}" style="width: 100%; height: 40px; padding: 3px; border: 1px solid #CBD5E1; border-radius: 10px; background: #FFFFFF; cursor: pointer;">
                </div>
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Sort Order</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" style="width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13.5px;">
                </div>
                <div>
                    <button type="submit" style="width: 100%; padding: 11px 18px; background: #0F172A; color: #FFFFFF; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;">
                        + Upload / Add Banner(s)
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Existing Banners List -->
    <div class="card" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #F1F5F9; display: flex; align-items: center; justify-content: space-between;">
            <h2 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">All Banners ({{ $banners->count() }})</h2>
        </div>

        @if ($banners->isEmpty())
            <div style="padding: 40px 24px; text-align: center; color: #64748B; font-size: 14px;">
                No banners added yet. Upload one or more banners above to show them in the app slider.
            </div>
        @else
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; padding: 20px 24px;">
                @foreach ($banners as $banner)
                    <div style="border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden; background: #FFFFFF; display: flex; flex-direction: column;">
                        @if ($banner->imageUrl())
                            <div style="height: 130px; background: {{ $banner->bg_color ?? '#0F4C81' }}; position: relative;">
                                <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title ?? 'Banner' }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                        @else
                            <div style="height: 130px; background: {{ $banner->bg_color ?? '#0F4C81' }}; color: #FFFFFF; padding: 16px; display: flex; flex-direction: column; justify-content: center;">
                                <div style="font-size: 16px; font-weight: 800;">{{ $banner->title ?? 'Promotional Banner' }}</div>
                                @if ($banner->subtitle)
                                    <div style="font-size: 12px; opacity: 0.85; margin-top: 4px;">{{ $banner->subtitle }}</div>
                                @endif
                            </div>
                        @endif

                        <div style="padding: 12px 14px; display: flex; flex-direction: column; gap: 8px; flex: 1;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <span style="font-size: 13px; font-weight: 700; color: #0F172A;">{{ $banner->title ?: 'Image Banner #' . $banner->id }}</span>
                                <span style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: {{ $banner->is_active ? '#DCFCE7' : '#F1F5F9' }}; color: {{ $banner->is_active ? '#166534' : '#64748B' }};">
                                    {{ $banner->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>

                            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 8px; border-top: 1px solid #F1F5F9;">
                                <form method="POST" action="{{ route('settings.banners.toggle', $banner) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" style="padding: 6px 12px; border-radius: 8px; border: 1px solid #CBD5E1; background: #F8FAFC; color: #0F172A; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        {{ $banner->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('settings.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="padding: 6px 12px; border-radius: 8px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; font-size: 12px; font-weight: 600; cursor: pointer;">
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
