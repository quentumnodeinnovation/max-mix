<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DistributorVisitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_distributor_can_submit_visit_with_photos_and_geofence(): void
    {
        Storage::fake('public');

        $distributor = User::factory()->create([
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-01',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'radius_km' => 50,
        ]);

        $shopPhoto = UploadedFile::fake()->image('shop.jpg');
        $selfiePhoto = UploadedFile::fake()->image('selfie.jpg');

        $response = $this->actingAs($distributor, 'sanctum')->postJson('/api/distributor/visits', [
            'shop_name' => 'Royal Garments',
            'owner_name' => 'Suresh Verma',
            'phone' => '+91 9829012345',
            'email' => 'suresh@royalgarments.in',
            'address' => 'Shop 12, Johari Bazar',
            'city' => 'Jaipur',
            'district' => 'Jaipur',
            'pincode' => '302003',
            'latitude' => 26.9200, // ~1 km from distributor center
            'longitude' => 75.7900,
            'shop_photo' => $shopPhoto,
            'selfie_photo' => $selfiePhoto,
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'status' => 'approved',
            'geofence_status' => 'green',
            'is_within_geofence' => true,
        ]);

        $this->assertDatabaseHas('agents', [
            'shop_name' => 'Royal Garments',
            'owner_name' => 'Suresh Verma',
            'phone' => '+91 9829012345',
            'email' => 'suresh@royalgarments.in',
            'pincode' => '302003',
            'status' => 'approved',
            'is_within_geofence' => true,
        ]);

        $agent = Agent::where('shop_name', 'Royal Garments')->first();
        $this->assertNotNull($agent->shop_photo);
        $this->assertNotNull($agent->selfie_photo);
        $this->assertEquals('DIST-AG-01', $agent->agent_code);
        $this->assertEquals('DIST-AG-01', $agent->serial_number_1);
        $this->assertEquals('DIST-AG-02', $agent->serial_number_2);
        Storage::disk('public')->assertExists($agent->shop_photo);
        Storage::disk('public')->assertExists($agent->selfie_photo);
    }

    public function test_visit_outside_territory_marked_yellow(): void
    {
        $distributor = User::factory()->create([
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-02',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'radius_km' => 10,
        ]);

        // Coordinates ~ 150 km away in Ajmer/Pushkar
        $response = $this->actingAs($distributor, 'sanctum')->postJson('/api/distributor/visits', [
            'shop_name' => 'Ajmer Outstation Textiles',
            'owner_name' => 'Kailash Chand',
            'phone' => '+91 9829099999',
            'address' => 'Dargah Bazar',
            'city' => 'Ajmer',
            'latitude' => 26.4499,
            'longitude' => 74.6399,
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'status' => 'pending',
            'geofence_status' => 'yellow',
            'is_within_geofence' => false,
        ]);

        $this->assertDatabaseHas('agents', [
            'shop_name' => 'Ajmer Outstation Textiles',
            'status' => 'pending',
            'is_within_geofence' => false,
        ]);
    }

    public function test_admin_portal_visits_and_mandatory_remark_on_rejection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $distributor = User::factory()->create(['role' => 'distributor']);

        $visit = Agent::create([
            'agent_code' => 'AGT-TEST01',
            'distributor_id' => $distributor->id,
            'shop_name' => 'Test Shop Jaipur',
            'owner_name' => 'Manish Gupta',
            'phone' => '+91 9999999999',
            'address' => 'MI Road',
            'city' => 'Jaipur',
            'latitude' => 26.9150,
            'longitude' => 75.7890,
            'status' => 'pending',
            'is_within_geofence' => true,
        ]);

        // 1. Visit displays in admin list
        $viewResponse = $this->actingAs($admin)->get('/visits?tab=pending');
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Test Shop Jaipur');
        $viewResponse->assertSee('Pending Visits');

        // 2. Rejecting without remark fails
        $rejectNoRemark = $this->actingAs($admin)->patch("/visits/{$visit->id}/status", [
            'status' => 'rejected',
            'admin_remark' => '',
        ]);
        $rejectNoRemark->assertSessionHas('error');
        $this->assertEquals('pending', $visit->fresh()->status);

        // 3. Rejecting with mandatory remark succeeds
        $rejectWithRemark = $this->actingAs($admin)->patch("/visits/{$visit->id}/status", [
            'status' => 'rejected',
            'admin_remark' => 'Shop coordinates outside assigned route sector.',
        ]);
        $rejectWithRemark->assertSessionHas('success');
        $this->assertEquals('rejected', $visit->fresh()->status);
        $this->assertEquals('Shop coordinates outside assigned route sector.', $visit->fresh()->admin_remark);

        // 4. Cancelling with mandatory remark succeeds
        $cancelWithRemark = $this->actingAs($admin)->patch("/visits/{$visit->id}/status", [
            'status' => 'cancelled',
            'admin_remark' => 'Cancelled per distributor phone request.',
        ]);
        $cancelWithRemark->assertSessionHas('success');
        $this->assertEquals('cancelled', $visit->fresh()->status);
        $this->assertEquals('Cancelled per distributor phone request.', $visit->fresh()->admin_remark);

        // 5. Approving visit succeeds
        $approve = $this->actingAs($admin)->patch("/visits/{$visit->id}/status", [
            'status' => 'approved',
        ]);
        $approve->assertSessionHas('success');
        $this->assertEquals('approved', $visit->fresh()->status);
    }

    public function test_admin_can_fetch_distributor_visits_map_with_colored_dots(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $distributor = User::factory()->create([
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-05',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'radius_km' => 50,
        ]);

        // Create visits in each status
        Agent::create([
            'distributor_id' => $distributor->id,
            'shop_name' => 'Green Shop Approved',
            'agent_code' => 'AGT-GRN1',
            'owner_name' => 'Mohan Lal',
            'phone' => '+91 9829011111',
            'address' => 'MI Road',
            'latitude' => 26.9150,
            'longitude' => 75.7900,
            'status' => 'approved',
        ]);

        Agent::create([
            'distributor_id' => $distributor->id,
            'shop_name' => 'Yellow Shop Pending',
            'agent_code' => 'AGT-YEL1',
            'owner_name' => 'Radhe Shyam',
            'phone' => '+91 9829022222',
            'address' => 'Tonk Road',
            'latitude' => 26.9200,
            'longitude' => 75.8000,
            'status' => 'pending',
        ]);

        Agent::create([
            'distributor_id' => $distributor->id,
            'shop_name' => 'Red Shop Rejected',
            'agent_code' => 'AGT-RED1',
            'owner_name' => 'Kailash Chand',
            'phone' => '+91 9829033333',
            'address' => 'Ajmer Road',
            'latitude' => 26.9300,
            'longitude' => 75.8100,
            'status' => 'rejected',
            'admin_remark' => 'Beyond boundaries',
        ]);

        Agent::create([
            'distributor_id' => $distributor->id,
            'shop_name' => 'Red Shop Cancelled',
            'agent_code' => 'AGT-RED2',
            'owner_name' => 'Gopal Das',
            'phone' => '+91 9829044444',
            'address' => 'Delhi Highway',
            'latitude' => 26.9400,
            'longitude' => 75.8200,
            'status' => 'cancelled',
            'admin_remark' => 'Cancelled by distributor request',
        ]);

        $response = $this->actingAs($admin)->getJson("/users/{$distributor->id}/visits-map");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'user' => [
                'id' => $distributor->id,
                'distributor_code' => 'RD-DIST-05',
            ],
            'counts' => [
                'total' => 4,
                'approved' => 1,
                'pending' => 1,
                'cancelled_or_rejected' => 2,
            ],
        ]);

        $data = $response->json();
        $this->assertCount(4, $data['visits']);

        // Verify color mapping
        $visits = collect($data['visits']);
        $this->assertEquals('green', $visits->firstWhere('status', 'approved')['dot_color']);
        $this->assertEquals('yellow', $visits->firstWhere('status', 'pending')['dot_color']);
        $this->assertEquals('red', $visits->firstWhere('status', 'rejected')['dot_color']);
        $this->assertEquals('red', $visits->firstWhere('status', 'cancelled')['dot_color']);
    }

    public function test_sequential_dist_ag_agent_codes_are_unique_and_increment(): void
    {
        $distributor = User::factory()->create([
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-01',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'radius_km' => 50,
        ]);

        $res1 = $this->actingAs($distributor, 'sanctum')->postJson('/api/distributor/visits', [
            'shop_name' => 'First Retailer',
            'owner_name' => 'Owner One',
            'phone' => '+91 9800000001',
            'address' => 'Market 1',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
        ]);
        $res1->assertStatus(201);
        $agent1 = Agent::where('shop_name', 'First Retailer')->first();
        $this->assertEquals('DIST-AG-01', $agent1->agent_code);
        $this->assertEquals('DIST-AG-01', $agent1->serial_number_1);
        $this->assertEquals('DIST-AG-02', $agent1->serial_number_2);

        $res2 = $this->actingAs($distributor, 'sanctum')->postJson('/api/distributor/visits', [
            'shop_name' => 'Second Retailer',
            'owner_name' => 'Owner Two',
            'phone' => '+91 9800000002',
            'address' => 'Market 2',
            'latitude' => 26.9200,
            'longitude' => 75.7900,
        ]);
        $res2->assertStatus(201);
        $agent2 = Agent::where('shop_name', 'Second Retailer')->first();
        $this->assertEquals('DIST-AG-02', $agent2->agent_code);
        $this->assertEquals('DIST-AG-02', $agent2->serial_number_1);
        $this->assertEquals('DIST-AG-03', $agent2->serial_number_2);

        // Verify uniqueness
        $this->assertNotEquals($agent1->agent_code, $agent2->agent_code);
        $this->assertEquals(2, Agent::where('agent_code', 'LIKE', 'DIST-AG-%')->count());
    }
}
