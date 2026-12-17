<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_settings(): void
    {
        $response = $this->get(route('settings.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_distributor_cannot_access_settings(): void
    {
        $distributor = User::factory()->create([
            'role' => 'distributor',
        ]);

        $response = $this->actingAs($distributor)->get(route('settings.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_view_settings_and_plugin_card(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        AppSetting::setValue('google_maps_api_key', 'AIzaSyTestKey123');

        $response = $this->actingAs($admin)->get(route('settings.index'));
        $response->assertStatus(200);
        $response->assertSee('Google Maps & Places Suggestion Plugin', false);
        $response->assertSee('AIzaSyTestKey123');
    }

    public function test_admin_can_update_settings_into_database(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post(route('settings.update'), [
            'google_maps_api_key' => 'AIzaSyNewSavedKey999',
            'google_places_enabled' => '1',
            'agent_min_distance_m' => '750',
            'brand_name' => 'REDYON TEXTILES',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('status');

        $this->assertSame('AIzaSyNewSavedKey999', AppSetting::get('google_maps_api_key'));
        $this->assertTrue(AppSetting::getBool('google_places_enabled'));
        $this->assertSame(750, AppSetting::getInt('agent_min_distance_m'));
        $this->assertSame('REDYON TEXTILES', AppSetting::get('brand_name'));
    }

    public function test_test_google_key_endpoint_returns_success_with_mock(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Http::fake([
            'https://places.googleapis.com/*' => Http::response([
                'places' => [
                    [
                        'id' => 'place_123',
                        'displayName' => ['text' => 'Royal Collection Salem'],
                        'formattedAddress' => 'Main Road, Salem, Tamil Nadu',
                        'location' => ['latitude' => 11.6643, 'longitude' => 78.1460],
                    ]
                ]
            ], 200),
        ]);

        $response = $this->actingAs($admin)->postJson(route('settings.test-google-key'), [
            'api_key' => 'AIzaSyDummyKey',
            'query' => 'royal collection salem',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'places_count' => 1,
        ]);
    }
}
