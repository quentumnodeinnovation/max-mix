<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_and_auth_guards_work(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in to Console');
        $this->get('/register')->assertOk()->assertSee('Create an Account');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_view_dashboard(): void
    {
        $this->post('/login', [
            'email' => 'admin@redyon.com',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('appSidebar')
            ->assertSee('top-header')
            ->assertSee('app-footer')
            ->assertSee('userNavDropdown')
            ->assertSee('User Management')
            ->assertSee('User List')
            ->assertSee('New User / Distributor')
            ->assertSee('Recent Distributors');
    }

    public function test_admin_can_view_users_list_and_create_distributor(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertSee('Rahul Sharma')
            ->assertSee('RD-DIST-01');

        $this->actingAs($admin)->get('/users/create')
            ->assertOk()
            ->assertSee('Add New User')
            ->assertSee('profile-layout-grid')
            ->assertSee('Profile Preview')
            ->assertSee('Distribution Map Preview')
            ->assertSee('distributorMap')
            ->assertSee('btnMyCurrentGps')
            ->assertSee('btnZoomIn')
            ->assertSee('btnZoomOut')
            ->assertSee('btnFitCircle')
            ->assertSee('mapPlaceSearchInput')
            ->assertSee('shopSearchResults')
            ->assertSee('inputLatitude')
            ->assertSee('inputLongitude')
            ->assertSee('Distribution Location & Coverage')
            ->assertSee('Distribution PIN Code')
            ->assertSee('btnFetchPincode')
            ->assertSee('radius_km')
            ->assertSee('sideLiveName');

        $this->actingAs($admin)->post('/users', [
            'name' => 'Aman Gupta',
            'email' => 'aman@redyon.com',
            'phone' => '+91 9811122233',
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-09',
            'pincode' => '302001',
            'city' => 'Chandpole Bazar',
            'district' => 'Jaipur',
            'state' => 'Rajasthan',
            'radius_km' => '50',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'shop_name' => 'REDYON Central Hub',
            'territory_name' => 'Jaipur West',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'aman@redyon.com',
            'distributor_code' => 'RD-DIST-09',
            'pincode' => '302001',
            'city' => 'Chandpole Bazar',
            'district' => 'Jaipur',
            'state' => 'Rajasthan',
            'radius_km' => 50,
            'assigned_radius_m' => 50000,
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'role' => 'distributor',
        ]);

        $createdDistributor = User::where('email', 'aman@redyon.com')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password123', $createdDistributor->password), 'Custom password entered by user must be preserved.');
    }

    public function test_admin_can_toggle_distributor_status_and_update(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();
        $rahul = User::where('email', 'rahul@redyon.com')->firstOrFail();

        // Toggle status
        $this->actingAs($admin)->patch("/users/{$rahul->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($rahul->fresh()->is_active);

        // Edit page
        $this->actingAs($admin)->get("/users/{$rahul->id}/edit")
            ->assertOk()
            ->assertSee('Edit Rahul Sharma')
            ->assertSee('profile-layout-grid')
            ->assertSee('Profile Preview')
            ->assertSee('sideLiveName');

        // Update user
        $this->actingAs($admin)->put("/users/{$rahul->id}", [
            'name' => 'Rahul Sharma Updated',
            'email' => 'rahul@redyon.com',
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-01',
            'territory_name' => 'Jaipur Central North',
            'is_active' => '1',
        ])->assertRedirect('/users');

        $this->assertSame('Rahul Sharma Updated', $rahul->fresh()->name);
    }

    public function test_admin_can_regenerate_distributor_credentials_with_auto_or_custom_password(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();
        $rahul = User::where('email', 'rahul@redyon.com')->firstOrFail();

        // 1. Auto-generate credentials
        $response = $this->actingAs($admin)->post("/users/{$rahul->id}/regenerate-credentials");
        $response->assertRedirect('/users')
            ->assertSessionHas('generated_credentials');
        $this->assertTrue($rahul->fresh()->is_active);
        $this->assertTrue($rahul->fresh()->is_verified);

        // 2. Custom password generation
        $customResponse = $this->actingAs($admin)->post("/users/{$rahul->id}/regenerate-credentials", [
            'custom_password' => 'MyCustomPass#2026',
        ]);
        $customResponse->assertRedirect('/users')
            ->assertSessionHas('generated_credentials');

        $credentials = session('generated_credentials');
        $this->assertSame('MyCustomPass#2026', $credentials['password']);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('MyCustomPass#2026', $rahul->fresh()->password));
    }

    public function test_postal_pincode_lookup_endpoint_works(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        // 1. Invalid PIN
        $this->actingAs($admin)->getJson('/api/pincode/123')
            ->assertStatus(422)
            ->assertJsonPath('status', 'Error');

        // 2. Mock external postal service
        \Illuminate\Support\Facades\Http::fake([
            'api.postalpincode.in/pincode/302001' => \Illuminate\Support\Facades\Http::response([
                [
                    'Status' => 'Success',
                    'Message' => 'Number of pincode(s) found:2',
                    'PostOffice' => [
                        [
                            'Name' => 'Chandpole Bazar',
                            'District' => 'Jaipur',
                            'State' => 'Rajasthan',
                        ],
                        [
                            'Name' => 'M.I. Road',
                            'District' => 'Jaipur',
                            'State' => 'Rajasthan',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($admin)->getJson('/api/pincode/302001');
        $response->assertOk()
            ->assertJsonPath('status', 'Success')
            ->assertJsonPath('district', 'Jaipur')
            ->assertJsonPath('state', 'Rajasthan')
            ->assertJsonFragment(['cities' => ['Chandpole Bazar', 'M.I. Road']]);
    }

    public function test_places_and_shops_search_endpoint_works(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        // 1. Query < 2 chars
        $this->actingAs($admin)->getJson('/api/places/search?q=a')
            ->assertOk()
            ->assertJson(['places' => []]);

        // 2. Mock external Nominatim search & verify internal registered shop matching
        \Illuminate\Support\Facades\Http::fake([
            'nominatim.openstreetmap.org/search*' => \Illuminate\Support\Facades\Http::response([
                [
                    'place_id' => 9999,
                    'name' => 'Bapu Bazaar Cloth Market',
                    'class' => 'shop',
                    'type' => 'clothes',
                    'display_name' => 'Bapu Bazaar, Jaipur, Rajasthan',
                    'lat' => '26.9167',
                    'lon' => '75.8213',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($admin)->getJson('/api/places/search?q=Bapu&context=Jaipur');
        $response->assertOk()
            ->assertJsonStructure(['query', 'places'])
            ->assertJsonFragment(['name' => 'Bapu Bazaar Cloth Market']);
    }

    public function test_admin_can_update_profile(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        $this->actingAs($admin)->get('/profile')
            ->assertOk()
            ->assertSee('Profile &amp; Security', false);

        $this->actingAs($admin)->put('/profile', [
            'name' => 'Super Admin',
            'email' => 'admin@redyon.com',
            'phone' => '+91 9999900000',
        ])->assertRedirect('/profile');

        $this->assertSame('Super Admin', $admin->fresh()->name);
    }

    public function test_admin_can_upload_and_remove_avatar(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        $file = UploadedFile::fake()->image('profile_test.png', 200, 200);

        $this->actingAs($admin)->put('/profile', [
            'name' => 'Admin With Avatar',
            'email' => 'admin@redyon.com',
            'phone' => '+91 9999900000',
            'avatar' => $file,
        ])->assertRedirect('/profile');

        $admin = $admin->fresh();
        $this->assertNotNull($admin->avatar);
        $this->assertFileExists(public_path($admin->avatar));

        // Test removing avatar
        $this->actingAs($admin)->put('/profile', [
            'name' => 'Admin Without Avatar',
            'email' => 'admin@redyon.com',
            'phone' => '+91 9999900000',
            'remove_avatar' => 1,
        ])->assertRedirect('/profile');

        $admin = $admin->fresh();
        $this->assertNull($admin->avatar);
    }

    public function test_admin_users_list_supports_ajax_preload_pagination(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        // Seed 15 extra users to test pagination across pages
        for ($i = 1; $i <= 15; $i++) {
            User::create([
                'name' => "Distributor Batch $i",
                'email' => "dist_batch_{$i}@redyon.com",
                'role' => 'distributor',
                'distributor_code' => "RD-TEST-$i",
                'territory_name' => 'Test Territory',
                'password' => 'password123',
                'is_active' => true,
                'is_verified' => true,
            ]);
        }

        // Standard page view loads first 10
        $response = $this->actingAs($admin)->get('/users');
        $response->assertOk()
            ->assertSee('enterprise-table')
            ->assertSee('filterToggleBtn')
            ->assertSee('filterDrawer');

        // Ajax request returns JSON with partial HTML
        $ajaxResponse = $this->actingAs($admin)->getJson('/users?page=2');
        $ajaxResponse->assertOk()
            ->assertJsonStructure(['html', 'has_more', 'next_page', 'current_page', 'total']);

        $this->assertSame(2, $ajaxResponse->json('current_page'));
        $this->assertNotEmpty($ajaxResponse->json('html'));
    }

    public function test_admin_can_create_user_with_shop_and_documents(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        $avatar = UploadedFile::fake()->image('dist_pic.jpg', 150, 150);
        $docFile1 = UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf');
        $docFile2 = UploadedFile::fake()->image('pan_card.png', 200, 200);

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Kailash Textiles',
            'email' => 'kailash@redyon.com',
            'phone' => '+91 9822233344',
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-88',
            'territory_name' => 'Jaipur Central Hub',
            'shop_name' => 'Kailash Cloth Store',
            'shop_address' => 'Shop 10, Bapu Bazaar, Jaipur',
            'assigned_radius_m' => 600,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => '1',
            'is_verified' => '1',
            'avatar' => $avatar,
            'documents' => [
                [
                    'type' => 'aadhaar',
                    'number' => '1234 5678 9012',
                    'file' => $docFile1,
                ],
                [
                    'type' => 'pan',
                    'number' => 'ABCDE1234F',
                    'file' => $docFile2,
                ],
            ],
        ]);

        $response->assertRedirect('/users');

        $user = User::where('email', 'kailash@redyon.com')->firstOrFail();
        $this->assertSame('Kailash Cloth Store', $user->shop_name);
        $this->assertSame('Shop 10, Bapu Bazaar, Jaipur', $user->shop_address);
        $this->assertNotNull($user->avatar);
        $this->assertCount(2, $user->documents);
        $this->assertSame('aadhaar', $user->documents[0]['type']);
        $this->assertSame('pan', $user->documents[1]['type']);
    }

    public function test_pincode_lookup_returns_postal_and_geocoded_coordinates(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        // 1. Invalid pincode format returns 422
        $this->actingAs($admin)
            ->getJson('/api/pincode/123')
            ->assertStatus(422)
            ->assertJsonPath('status', 'Error');

        // 2. Valid pincode (313001 Udaipur) returns post offices, district, and geocoded coordinates
        $response = $this->actingAs($admin)->getJson('/api/pincode/313001');
        $response->assertOk()
            ->assertJsonPath('status', 'Success')
            ->assertJsonPath('pincode', '313001')
            ->assertJsonPath('district', 'Udaipur')
            ->assertJsonPath('state', 'Rajasthan');

        $data = $response->json();
        $this->assertNotEmpty($data['cities']);
        $this->assertNotNull($data['latitude']);
        $this->assertNotNull($data['longitude']);
        // Latitude should be in Udaipur region ~24.5
        $this->assertEqualsWithDelta(24.58, (float) $data['latitude'], 0.5);
        // Longitude should be in Udaipur region ~73.7
        $this->assertEqualsWithDelta(73.70, (float) $data['longitude'], 0.5);
    }

    public function test_geocode_endpoint_resolves_location_coordinates(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        // Empty query returns 422
        $this->actingAs($admin)
            ->getJson('/api/geocode')
            ->assertStatus(422);

        // Querying Udaipur resolves successfully
        $response = $this->actingAs($admin)->getJson('/api/geocode?q=Udaipur');
        $response->assertOk()
            ->assertJsonPath('status', 'Success');

        $data = $response->json();
        $this->assertNotNull($data['latitude']);
        $this->assertNotNull($data['longitude']);
        $this->assertEqualsWithDelta(24.58, (float) $data['latitude'], 0.5);
        $this->assertEqualsWithDelta(73.70, (float) $data['longitude'], 0.5);
    }

    public function test_places_search_finds_local_landmarks_like_bus_stand(): void
    {
        $admin = User::where('email', 'admin@redyon.com')->firstOrFail();

        // 1. Short query returns empty list
        $this->actingAs($admin)
            ->getJson('/api/places/search?q=a')
            ->assertOk()
            ->assertJsonPath('places', []);

        // 2. Searching "bus stand" around Udaipur coordinates resolves Udaipur bus stands
        $response = $this->actingAs($admin)->getJson('/api/places/search?q=bus+stand&lat=24.567493&lng=73.699553&district=Udaipur&city=Udaipur+City&state=Rajasthan');
        $response->assertOk();

        $data = $response->json();
        $this->assertNotEmpty($data['places']);
        // Check that at least one result contains "bus stand" or "bus station"
        $names = collect($data['places'])->pluck('name')->implode(' ');
        $this->assertMatchesRegularExpression('/bus/i', $names);
    }
}
