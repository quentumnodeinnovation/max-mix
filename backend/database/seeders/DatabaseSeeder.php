<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\AgentDiscussion;
use App\Models\AgentStock;
use App\Models\AppSetting;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\TrackingPoint;
use App\Models\TrackingSession;
use App\Models\User;
use App\Services\GeoDistanceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Global Territory & App Settings
        AppSetting::updateOrCreate(
            ['key' => 'agent_min_distance_m'],
            [
                'value' => '500',
                'description' => 'Minimum distance in meters required between two REDYON retail agents/shops.',
            ]
        );

        AppSetting::updateOrCreate(
            ['key' => 'brand_name'],
            [
                'value' => 'REDYON',
                'description' => 'Primary clothing brand name displayed in backend and distributor app.',
            ]
        );

        // 2. Users: Admin + Distributors
        $admin = User::updateOrCreate(
            ['email' => 'admin@redyon.com'],
            [
                'name' => 'REDYON Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'distributor_code' => null,
                'territory_name' => 'Headquarters',
                'phone' => '+91 9800000001',
                'is_active' => true,
                'is_verified' => true,
                'verified_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $rahul = User::updateOrCreate(
            ['email' => 'rahul@redyon.com'],
            [
                'name' => 'Rahul Sharma',
                'password' => Hash::make('password123'),
                'role' => 'distributor',
                'distributor_code' => 'RD-DIST-01',
                'territory_name' => 'Jaipur Central',
                'assigned_radius_m' => 500,
                'phone' => '+91 9876500101',
                'is_active' => true,
                'is_verified' => true,
                'verified_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $vikram = User::updateOrCreate(
            ['email' => 'vikram@redyon.com'],
            [
                'name' => 'Vikram Rathore',
                'password' => Hash::make('password123'),
                'role' => 'distributor',
                'distributor_code' => 'RD-DIST-02',
                'territory_name' => 'Jaipur South',
                'assigned_radius_m' => 500,
                'phone' => '+91 9876500102',
                'is_active' => true,
                'is_verified' => true,
                'verified_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        // 3. Clothing Catalog SKUs
        $clothingSpecs = [
            [
                'sku' => 'MM-TEE-BLK-L',
                'name' => 'Max Oversized Drop-Shoulder Tee',
                'category' => 'T-Shirts',
                'size' => 'L',
                'color' => 'Jet Black',
                'wholesale_price' => 420.00,
                'mrp' => 899.00,
            ],
            [
                'sku' => 'MM-TEE-PLM-M',
                'name' => 'Max Core Crewneck Tee',
                'category' => 'T-Shirts',
                'size' => 'M',
                'color' => 'Royal Plum',
                'wholesale_price' => 360.00,
                'mrp' => 799.00,
            ],
            [
                'sku' => 'MM-HOD-AMB-XL',
                'name' => 'Max Heavyweight Fleece Hoodie',
                'category' => 'Hoodies',
                'size' => 'XL',
                'color' => 'Sunset Amber',
                'wholesale_price' => 950.00,
                'mrp' => 1999.00,
            ],
            [
                'sku' => 'MM-DNM-IND-32',
                'name' => 'Max Tapered Selvedge Denim',
                'category' => 'Denim & Jeans',
                'size' => '32',
                'color' => 'Raw Indigo',
                'wholesale_price' => 1150.00,
                'mrp' => 2499.00,
            ],
            [
                'sku' => 'MM-JKT-CHR-L',
                'name' => 'Max Street Bomber Jacket',
                'category' => 'Jackets',
                'size' => 'L',
                'color' => 'Charcoal',
                'wholesale_price' => 1450.00,
                'mrp' => 3199.00,
            ],
            [
                'sku' => 'MM-TRK-OLV-M',
                'name' => 'Max Relaxed Cargo Trackpant',
                'category' => 'Bottomwear',
                'size' => 'M',
                'color' => 'Olive Green',
                'wholesale_price' => 680.00,
                'mrp' => 1499.00,
            ],
        ];

        $items = [];
        foreach ($clothingSpecs as $spec) {
            $items[$spec['sku']] = ClothingItem::updateOrCreate(
                ['sku' => $spec['sku']],
                $spec + ['unit' => 'pcs', 'is_active' => true]
            );
        }

        // 4. Field Visit / Route Tracking Session for Rahul
        $geo = app(GeoDistanceService::class);
        $routeCoords = [
            [26.9025, 75.7760],
            [26.9052, 75.7798],
            [26.9084, 75.7832],
            [26.9124, 75.7873], // Near Urban Threadz
            [26.9138, 75.7885], // Near Metro Street Wear (Yellow Conflict)
            [26.9175, 75.7938],
            [26.9210, 75.7995], // Near Style Loft
        ];

        $session = TrackingSession::firstOrCreate(
            [
                'distributor_id' => $rahul->id,
                'notes' => 'MI Road & C-Scheme Morning Field Survey',
            ],
            [
                'status' => 'completed',
                'started_at' => now()->subHours(4),
                'ended_at' => now()->subHours(2),
                'start_lat' => $routeCoords[0][0],
                'start_lng' => $routeCoords[0][1],
                'end_lat' => $routeCoords[count($routeCoords) - 1][0],
                'end_lng' => $routeCoords[count($routeCoords) - 1][1],
                'total_distance_km' => 0,
            ]
        );

        if ($session->points()->count() === 0) {
            foreach ($routeCoords as $idx => $coord) {
                TrackingPoint::create([
                    'tracking_session_id' => $session->id,
                    'latitude' => $coord[0],
                    'longitude' => $coord[1],
                    'accuracy_m' => 8.5,
                    'recorded_at' => now()->subHours(4)->addMinutes($idx * 15),
                ]);
            }
            $session->update([
                'total_distance_km' => $geo->calculatePathDistanceKm($session->points()->get()),
            ]);
        }

        // 5. Agents (Shops): 2 Green Verified & Approved + 1 Yellow Conflict Pending Discussion
        $urbanThreadz = Agent::updateOrCreate(
            ['agent_code' => 'AGT-1001'],
            [
                'distributor_id' => $rahul->id,
                'tracking_session_id' => $session->id,
                'shop_name' => 'Urban Threadz Apparel',
                'owner_name' => 'Suresh Agarwal',
                'phone' => '+91 9829011223',
                'address' => 'Shop 14, MI Road Fashion Plaza',
                'city' => 'Jaipur',
                'latitude' => 26.9124,
                'longitude' => 75.7873,
                'shop_photo' => 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=700&auto=format&fit=crop',
                'distance_radius_checked_m' => 500,
                'nearest_conflict_agent_id' => null,
                'nearest_conflict_distance_m' => null,
                'verification_status' => 'verified',
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subHours(3),
            ]
        );

        $styleLoft = Agent::updateOrCreate(
            ['agent_code' => 'AGT-1002'],
            [
                'distributor_id' => $rahul->id,
                'tracking_session_id' => $session->id,
                'shop_name' => 'Style Loft Menswear',
                'owner_name' => 'Deepak Meena',
                'phone' => '+91 9829044556',
                'address' => 'Plot 28, C-Scheme Central Market',
                'city' => 'Jaipur',
                'latitude' => 26.9210,
                'longitude' => 75.7995,
                'shop_photo' => 'https://images.unsplash.com/photo-1567401893414-76b7b1e5a7a5?w=700&auto=format&fit=crop',
                'distance_radius_checked_m' => 500,
                'nearest_conflict_agent_id' => null,
                'nearest_conflict_distance_m' => null,
                'verification_status' => 'verified',
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subHours(2),
            ]
        );

        $conflictDist = $geo->haversineMeters(26.9138, 75.7885, 26.9124, 75.7873);
        $metroStreet = Agent::updateOrCreate(
            ['agent_code' => 'AGT-1003'],
            [
                'distributor_id' => $rahul->id,
                'tracking_session_id' => $session->id,
                'shop_name' => 'Metro Street Wear',
                'owner_name' => 'Karan Bansal',
                'phone' => '+91 9829077889',
                'address' => 'Ground Floor, Panch Batti Crossing',
                'city' => 'Jaipur',
                'latitude' => 26.9138,
                'longitude' => 75.7885,
                'shop_photo' => 'https://images.unsplash.com/photo-1555529669-e69e7aa0ba9a?w=700&auto=format&fit=crop',
                'distance_radius_checked_m' => 500,
                'nearest_conflict_agent_id' => $urbanThreadz->id,
                'nearest_conflict_distance_m' => round($conflictDist, 1),
                'verification_status' => 'conflict',
                'approval_status' => 'pending_discussion',
                'approved_by' => null,
                'approved_at' => null,
            ]
        );

        if ($metroStreet->discussions()->count() === 0) {
            AgentDiscussion::create([
                'agent_id' => $metroStreet->id,
                'user_id' => $rahul->id,
                'is_system' => true,
                'message' => 'Yellow Flag: Nearest existing shop "Urban Threadz Apparel" is ' . round($conflictDist) . 'm away (Minimum required: 500m). Backend discussion opened.',
            ]);
            AgentDiscussion::create([
                'agent_id' => $metroStreet->id,
                'user_id' => $rahul->id,
                'is_system' => false,
                'message' => 'Sir, Metro Street Wear focuses on women & youth streetwear and is across the main crossing. High footfall spot.',
            ]);
            AgentDiscussion::create([
                'agent_id' => $metroStreet->id,
                'user_id' => $admin->id,
                'is_system' => false,
                'message' => 'Noted Rahul. Let us confirm with Urban Threadz if hoodie exclusivity overlaps before approving.',
            ]);
        }

        // 6. Stock ("Kiske Pass Kitna Mal Hai")
        if (StockMovement::count() === 0) {
            $rahulInitial = [
                'MM-TEE-BLK-L' => 120,
                'MM-TEE-PLM-M' => 95,
                'MM-HOD-AMB-XL' => 60,
                'MM-DNM-IND-32' => 45,
                'MM-JKT-CHR-L' => 30,
                'MM-TRK-OLV-M' => 75,
            ];

            foreach ($rahulInitial as $sku => $qty) {
                DistributorStock::updateOrCreate(
                    ['distributor_id' => $rahul->id, 'clothing_item_id' => $items[$sku]->id],
                    ['quantity' => $qty]
                );
                StockMovement::create([
                    'clothing_item_id' => $items[$sku]->id,
                    'from_type' => 'warehouse',
                    'from_id' => null,
                    'to_type' => 'distributor',
                    'to_id' => $rahul->id,
                    'quantity' => $qty,
                    'performed_by' => $admin->id,
                    'notes' => 'Opening Jaipur Central dispatch',
                ]);
            }

            $vikramInitial = [
                'MM-TEE-BLK-L' => 80,
                'MM-HOD-AMB-XL' => 40,
                'MM-DNM-IND-32' => 35,
            ];
            foreach ($vikramInitial as $sku => $qty) {
                DistributorStock::updateOrCreate(
                    ['distributor_id' => $vikram->id, 'clothing_item_id' => $items[$sku]->id],
                    ['quantity' => $qty]
                );
                StockMovement::create([
                    'clothing_item_id' => $items[$sku]->id,
                    'from_type' => 'warehouse',
                    'from_id' => null,
                    'to_type' => 'distributor',
                    'to_id' => $vikram->id,
                    'quantity' => $qty,
                    'performed_by' => $admin->id,
                    'notes' => 'Opening Jaipur South dispatch',
                ]);
            }

            // Allocate initial stock to Urban Threadz & Style Loft
            $allocations = [
                [$urbanThreadz, 'MM-TEE-BLK-L', 25],
                [$urbanThreadz, 'MM-HOD-AMB-XL', 15],
                [$urbanThreadz, 'MM-DNM-IND-32', 12],
                [$styleLoft, 'MM-TEE-PLM-M', 20],
                [$styleLoft, 'MM-JKT-CHR-L', 10],
                [$styleLoft, 'MM-TRK-OLV-M', 18],
            ];

            foreach ($allocations as [$agent, $sku, $qty]) {
                $item = $items[$sku];
                DistributorStock::where('distributor_id', $rahul->id)
                    ->where('clothing_item_id', $item->id)
                    ->decrement('quantity', $qty);

                AgentStock::updateOrCreate(
                    ['agent_id' => $agent->id, 'clothing_item_id' => $item->id],
                    ['quantity' => $qty]
                );

                StockMovement::create([
                    'clothing_item_id' => $item->id,
                    'from_type' => 'distributor',
                    'from_id' => $rahul->id,
                    'to_type' => 'agent',
                    'to_id' => $agent->id,
                    'quantity' => $qty,
                    'performed_by' => $rahul->id,
                    'notes' => "Initial clothing stock allocated to {$agent->shop_name}",
                ]);
            }
        }

        // 7. Sample Distributor Orders (Paid/Delivered & Pending)
        $sampleOrders = [
            [
                'order_number' => 'MM-ORD-1001',
                'user_id' => $rahul->id,
                'customer_name' => 'Urban Threadz Apparel',
                'customer_phone' => '+91 9829011223',
                'delivery_address' => 'Shop 14, MI Road, Jaipur',
                'total_amount' => 24750.00,
                'status' => 'delivered',
                'payment_method' => 'UPI Paid',
                'notes' => 'Tees + Hoodies wholesale lot',
            ],
            [
                'order_number' => 'MM-ORD-1002',
                'user_id' => $rahul->id,
                'customer_name' => 'Style Loft Boutique',
                'customer_phone' => '+91 9829044556',
                'delivery_address' => 'Plot 21, Bapu Nagar, Jaipur',
                'total_amount' => 18640.00,
                'status' => 'delivered',
                'payment_method' => 'Bank NEFT Paid',
                'notes' => 'Bomber Jackets + Trackpants',
            ],
            [
                'order_number' => 'MM-ORD-1003',
                'user_id' => $rahul->id,
                'customer_name' => 'Urban Threadz Apparel',
                'customer_phone' => '+91 9829011223',
                'delivery_address' => 'Shop 14, MI Road, Jaipur',
                'total_amount' => 13800.00,
                'status' => 'delivered',
                'payment_method' => 'Cash Settled',
                'notes' => 'Selvedge Denim restock',
            ],
            [
                'order_number' => 'MM-ORD-1004',
                'user_id' => $rahul->id,
                'customer_name' => 'Metro Street Wear',
                'customer_phone' => '+91 9829077889',
                'delivery_address' => 'Ground Floor, Panch Batti Crossing, Jaipur',
                'total_amount' => 16200.00,
                'status' => 'out_for_delivery',
                'payment_method' => 'Credit / COD',
                'notes' => 'Pending payment after shop verification',
            ],
            [
                'order_number' => 'MM-ORD-1005',
                'user_id' => $rahul->id,
                'customer_name' => 'Style Loft Boutique',
                'customer_phone' => '+91 9829044556',
                'delivery_address' => 'Plot 21, Bapu Nagar, Jaipur',
                'total_amount' => 9450.00,
                'status' => 'received',
                'payment_method' => '7-Day Credit',
                'notes' => 'Fresh drop-shoulder tee booking',
            ],
            [
                'order_number' => 'MM-ORD-1006',
                'user_id' => $vikram->id,
                'customer_name' => 'Pink City Outfitters',
                'customer_phone' => '+91 9829088990',
                'delivery_address' => 'Malviya Nagar, Jaipur South',
                'total_amount' => 21400.00,
                'status' => 'delivered',
                'payment_method' => 'UPI Paid',
                'notes' => 'Winter hoodie dispatch',
            ],
            [
                'order_number' => 'MM-ORD-1007',
                'user_id' => $vikram->id,
                'customer_name' => 'Hawa Mahal Cloth House',
                'customer_phone' => '+91 9829033445',
                'delivery_address' => 'Johari Bazar, Jaipur',
                'total_amount' => 11850.00,
                'status' => 'blending',
                'payment_method' => 'COD Pending',
                'notes' => 'Packing in progress',
            ],
        ];

        foreach ($sampleOrders as $orderSpec) {
            Order::updateOrCreate(
                ['order_number' => $orderSpec['order_number']],
                $orderSpec
            );
        }
    }
}
