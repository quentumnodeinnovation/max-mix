<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\ClothingItem;
use App\Models\DistributorPurchase;
use App\Models\DistributorStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RequestedChangesVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createDistributor(): User
    {
        return User::create([
            'name' => 'Test Distributor',
            'email' => 'dist_verify@redyon.com',
            'password' => Hash::make('password123'),
            'role' => 'distributor',
            'distributor_code' => 'DIST-V01',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'radius_km' => 50,
            'is_active' => true,
        ]);
    }

    public function test_admin_approved_conflict_visit_appears_in_become_family(): void
    {
        $dist = $this->createDistributor();

        $approvedConflictVisit = Agent::create([
            'agent_code' => 'DIST-AG-10',
            'serial_number_1' => 'DIST-AG-10',
            'serial_number_2' => 'DIST-AG-11',
            'distributor_id' => $dist->id,
            'shop_name' => 'Approved Yellow Shop',
            'owner_name' => 'Mahesh',
            'phone' => '9876543210',
            'email' => 'mahesh@example.com',
            'address' => 'Main Market',
            'city' => 'Jaipur',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'is_within_geofence' => true,
            'verification_status' => 'conflict',
            'approval_status' => 'approved',
            'status' => 'approved',
            'is_partner' => false,
        ]);

        $res = $this->actingAs($dist, 'sanctum')
            ->getJson('/api/become-family/visits');

        $res->assertOk()
            ->assertJsonPath('success', true);

        $ids = collect($res->json('data'))->pluck('id')->all();
        $this->assertContains($approvedConflictVisit->id, $ids);
    }

    public function test_partner_certificate_pdf_downloads_successfully(): void
    {
        $dist = $this->createDistributor();

        $partner = Agent::create([
            'agent_code' => 'DIST-AG-12',
            'serial_number_1' => 'DIST-AG-12',
            'partner_code' => 'RPF00012',
            'partner_type' => 'Partner',
            'distributor_id' => $dist->id,
            'shop_name' => 'Certificate Test Shop',
            'owner_name' => 'Ramesh',
            'phone' => '9876543211',
            'address' => 'Station Road',
            'city' => 'Jaipur',
            'latitude' => 26.9124,
            'longitude' => 75.7873,
            'is_partner' => true,
            'partner_added_at' => now(),
        ]);

        $token = $dist->createToken('test')->plainTextToken;

        $res = $this->get("/api/distributor/partners/{$partner->id}/certificate-pdf?token=" . urlencode($token));
        $res->assertOk();
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_stock_summary_includes_zero_quantity_out_of_stock_items(): void
    {
        $dist = $this->createDistributor();

        $item = ClothingItem::create([
            'name' => 'Zero Stock Shirt',
            'sku' => 'ZSS-001',
            'category' => 'Shirts',
            'size' => 'M,L,XL',
            'wholesale_price' => 450,
            'mrp' => 999,
            'stock_type' => 'ready',
            'min_qty' => 1,
        ]);

        DistributorStock::create([
            'distributor_id' => $dist->id,
            'clothing_item_id' => $item->id,
            'quantity' => 0,
        ]);

        $res = $this->actingAs($dist, 'sanctum')
            ->getJson('/api/stock/overview');

        $res->assertOk();
        $stocks = collect($res->json('data.distributor_stocks'));
        $zeroItem = $stocks->firstWhere('clothing_item_id', $item->id);
        $this->assertNotNull($zeroItem);
        $this->assertSame(0, (int) $zeroItem['quantity']);
    }

    public function test_purchase_three_hour_edit_and_po_download_rules(): void
    {
        $dist = $this->createDistributor();

        $item = ClothingItem::create([
            'name' => 'PO Rule Trouser',
            'sku' => 'PRT-001',
            'category' => 'Trousers',
            'size' => '30,32,34',
            'wholesale_price' => 600,
            'mrp' => 1299,
            'stock_type' => 'ready',
            'min_qty' => 1,
        ]);

        // 1. Create purchase
        $createRes = $this->actingAs($dist, 'sanctum')
            ->postJson('/api/distributor/purchases', [
                'items' => [['clothing_item_id' => $item->id, 'quantity' => 5]],
                'notes' => 'Initial note',
            ]);
        $createRes->assertStatus(201);
        $purchaseId = $createRes->json('data.id');

        // 2. Within 3 hours: Edit succeeds
        $editRes = $this->actingAs($dist, 'sanctum')
            ->putJson("/api/distributor/purchases/{$purchaseId}", [
                'items' => [['clothing_item_id' => $item->id, 'quantity' => 8]],
                'notes' => 'Edited within 3 hours',
            ]);
        $editRes->assertOk()
            ->assertJsonPath('data.total_items', 8);

        // 3. Within 3 hours while pending: PO PDF is locked (403)
        $token = $dist->createToken('test')->plainTextToken;
        $pdfEarly = $this->getJson("/api/distributor/purchases/{$purchaseId}/pdf?token=" . urlencode($token));
        $pdfEarly->assertStatus(403);

        // 4. Simulate > 3 hours elapsed
        $purchase = DistributorPurchase::findOrFail($purchaseId);
        $purchase->created_at = now()->subMinutes(185);
        $purchase->save();

        // 5. After 3 hours: Edit is locked (403)
        $editLate = $this->actingAs($dist, 'sanctum')
            ->putJson("/api/distributor/purchases/{$purchaseId}", [
                'items' => [['clothing_item_id' => $item->id, 'quantity' => 10]],
            ]);
        $editLate->assertStatus(403);

        // 6. After 3 hours: PO PDF unlocks automatically (200 %PDF)
        $pdfLate = $this->get("/api/distributor/purchases/{$purchaseId}/pdf?token=" . urlencode($token));
        $pdfLate->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfLate->getContent());
    }
}
