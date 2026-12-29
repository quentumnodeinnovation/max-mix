<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Display the System Settings & Plugins dashboard.
     */
    public function index(Request $request): View
    {
        $this->authorizeAdmin();

        $section = strtolower(trim((string) $request->query('section', 'google')));
        if (! in_array($section, ['google', 'rules'], true)) {
            $section = 'google';
        }

        $googleKey = AppSetting::get('google_maps_api_key', '');
        $googlePlacesEnabled = AppSetting::getBool('google_places_enabled', true);
        $minAgentDistance = AppSetting::getInt('agent_min_distance_m', 500);
        $brandName = AppSetting::get('brand_name', 'REDYON');

        return view('settings.index', compact(
            'section',
            'googleKey',
            'googlePlacesEnabled',
            'minAgentDistance',
            'brandName'
        ));
    }

    /**
     * Update settings and plugin configurations.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $section = strtolower(trim((string) $request->input('section', 'all')));

        if ($section === 'google') {
            $validated = $request->validate([
                'google_maps_api_key' => 'nullable|string|max:120',
                'google_places_enabled' => 'nullable',
            ]);
            AppSetting::setValue('google_maps_api_key', trim($validated['google_maps_api_key'] ?? ''), 'Google Places API (New) key for live shop suggestions');
            AppSetting::setValue('google_places_enabled', $request->has('google_places_enabled') ? '1' : '0', 'Enable or disable live Google Places suggestions');

            return redirect()->route('settings.index', ['section' => 'google'])
                ->with('success', 'Google API settings updated successfully.');
        }

        if ($section === 'rules') {
            $validated = $request->validate([
                'agent_min_distance_m' => 'required|integer|min:50|max:50000',
                'brand_name' => 'required|string|max:60',
            ]);
            AppSetting::setValue('agent_min_distance_m', (string) $validated['agent_min_distance_m'], 'Minimum distance in meters between retail agents');
            AppSetting::setValue('brand_name', trim($validated['brand_name']), 'Primary clothing brand name');

            return redirect()->route('settings.index', ['section' => 'rules'])
                ->with('success', 'Radius & operational rules updated successfully.');
        }

        $validated = $request->validate([
            'google_maps_api_key' => 'nullable|string|max:120',
            'google_places_enabled' => 'nullable',
            'agent_min_distance_m' => 'required|integer|min:50|max:50000',
            'brand_name' => 'required|string|max:60',
        ]);

        AppSetting::setValue('google_maps_api_key', trim($validated['google_maps_api_key'] ?? ''), 'Google Places API (New) key for live shop suggestions');
        AppSetting::setValue('google_places_enabled', $request->has('google_places_enabled') ? '1' : '0', 'Enable or disable live Google Places suggestions');
        AppSetting::setValue('agent_min_distance_m', (string) $validated['agent_min_distance_m'], 'Minimum distance in meters between retail agents');
        AppSetting::setValue('brand_name', trim($validated['brand_name']), 'Primary clothing brand name');

        return redirect()->route('settings.index')
            ->with('success', 'System Settings & Map Suggestions Plugin updated successfully.');
    }

    /**
     * Test Google Places API Key with a live query.
     */
    public function testGoogleKey(Request $request): JsonResponse
    {
        $this->authorizeAdmin();

        $apiKey = trim((string) $request->input('api_key', AppSetting::get('google_maps_api_key', '')));
        $query = trim((string) $request->input('query', 'royal collection salem'));

        if (empty($apiKey)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a Google Maps / Places API key to test.',
            ], 422);
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.location',
                ])
                ->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery' => $query,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $places = [];
                foreach ($data['places'] ?? [] as $p) {
                    $places[] = [
                        'name' => $p['displayName']['text'] ?? 'Unknown Shop',
                        'address' => $p['formattedAddress'] ?? '',
                        'lat' => $p['location']['latitude'] ?? null,
                        'lng' => $p['location']['longitude'] ?? null,
                    ];
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Connected successfully to Google Places API (New)! Found ' . count($places) . ' live shop(s).',
                    'places_count' => count($places),
                    'places' => $places,
                ]);
            }

            $errorData = $response->json();
            $errorMsg = $errorData['error']['message'] ?? 'Google API error (Status: ' . $response->status() . ')';

            return response()->json([
                'status' => 'error',
                'message' => $errorMsg,
            ], 400);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Connection failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display Banner management page under Settings.
     */
    public function banners(): View
    {
        $this->authorizeAdmin();

        $banners = Banner::orderBy('sort_order')->orderByDesc('id')->get();

        return view('settings.banners', compact('banners'));
    }

    /**
     * Store one or multiple banners.
     */
    public function storeBanner(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'nullable|string|max:120',
            'subtitle' => 'nullable|string|max:200',
            'cta_text' => 'nullable|string|max:60',
            'bg_color' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $files = $request->file('images', []);
        $title = trim((string) ($validated['title'] ?? ''));
        $subtitle = trim((string) ($validated['subtitle'] ?? ''));
        $ctaText = trim((string) ($validated['cta_text'] ?? ''));
        $bgColor = trim((string) ($validated['bg_color'] ?? '#0F4C81'));
        if ($bgColor === '') {
            $bgColor = '#0F4C81';
        }
        $sortOrder = (int) ($validated['sort_order'] ?? 0);

        if (empty($files) && $title === '') {
            return redirect()->route('settings.banners.index')
                ->withErrors(['images' => 'Please upload at least one banner image or enter a banner title.']);
        }

        $uploadDir = public_path('uploads/banners');
        if (! File::exists($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        if (! empty($files)) {
            foreach ($files as $idx => $file) {
                $ext = $file->getClientOriginalExtension() ?: 'png';
                $filename = 'banner_' . time() . '_' . $idx . '_' . uniqid() . '.' . $ext;
                $file->move($uploadDir, $filename);

                Banner::create([
                    'title' => $title !== '' ? $title : null,
                    'subtitle' => $subtitle !== '' ? $subtitle : null,
                    'cta_text' => $ctaText !== '' ? $ctaText : null,
                    'image_path' => 'uploads/banners/' . $filename,
                    'bg_color' => $bgColor,
                    'sort_order' => $sortOrder + $idx,
                    'is_active' => true,
                ]);
            }
        } else {
            Banner::create([
                'title' => $title,
                'subtitle' => $subtitle !== '' ? $subtitle : null,
                'cta_text' => $ctaText !== '' ? $ctaText : null,
                'image_path' => null,
                'bg_color' => $bgColor,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ]);
        }

        $count = ! empty($files) ? count($files) : 1;

        return redirect()->route('settings.banners.index')
            ->with('status', "✓ {$count} banner(s) added successfully! App slider will update dynamically.");
    }

    /**
     * Toggle banner active status.
     */
    public function toggleBanner(Banner $banner): RedirectResponse
    {
        $this->authorizeAdmin();

        $banner->update(['is_active' => ! $banner->is_active]);

        return redirect()->route('settings.banners.index')
            ->with('status', '✓ Banner status updated.');
    }

    /**
     * Delete a banner.
     */
    public function destroyBanner(Banner $banner): RedirectResponse
    {
        $this->authorizeAdmin();

        if (! empty($banner->image_path)) {
            $fullPath = public_path($banner->image_path);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }

        $banner->delete();

        return redirect()->route('settings.banners.index')
            ->with('status', '✓ Banner deleted.');
    }

    /**
     * Ensure the authenticated user is an administrator.
     */
    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized access to settings.');
        }
    }
}
