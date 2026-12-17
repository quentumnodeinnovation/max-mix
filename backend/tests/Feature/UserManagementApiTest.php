<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_users_and_distributors(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Ramesh Distributor',
            'email' => 'ramesh@example.com',
            'role' => 'distributor',
            'distributor_code' => 'RD-DIST-99',
            'territory_name' => 'Jaipur East',
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'users',
                    'stats' => ['total', 'distributors', 'admins', 'active'],
                ],
            ]);
    }

    public function test_can_create_new_distributor(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/distributors', [
            'name' => 'Sunil Gupta',
            'email' => 'sunil@redyon.com',
            'phone' => '+91 9988776655',
            'territory_name' => 'Tonk Road',
            'assigned_radius_m' => 600,
            'password' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Sunil Gupta')
            ->assertJsonPath('data.role', 'distributor')
            ->assertJsonPath('data.territory_name', 'Tonk Road');

        $this->assertDatabaseHas('users', [
            'email' => 'sunil@redyon.com',
            'role' => 'distributor',
            'territory_name' => 'Tonk Road',
        ]);
    }
}
