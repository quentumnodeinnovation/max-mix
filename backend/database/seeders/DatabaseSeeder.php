<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Categories
        $catSignature = Category::create([
            'name' => 'Signature Blends',
            'slug' => 'signature-blends',
            'icon' => 'local_fire_department',
            'description' => 'Our master mixologists special crafted beverages'
        ]);

        $catProtein = Category::create([
            'name' => 'Protein & Fitness',
            'slug' => 'protein-fitness',
            'icon' => 'fitness_center',
            'description' => 'High protein recovery mixes for active lifestyles'
        ]);

        $catMocktails = Category::create([
            'name' => 'Sparkling Mocktails',
            'slug' => 'sparkling-mocktails',
            'icon' => 'local_bar',
            'description' => 'Fizzy, fruity, and refreshingly zero-proof'
        ]);

        $catBowls = Category::create([
            'name' => 'Superfood Mix Bowls',
            'slug' => 'superfood-mix-bowls',
            'icon' => 'rice_bowl',
            'description' => 'Nutrient dense grain and acai smoothie bowls'
        ]);

        // 2. Products
        Product::create([
            'category_id' => $catSignature->id,
            'name' => 'Berry Max Explosion',
            'slug' => 'berry-max-explosion',
            'description' => 'Wild strawberries, blueberries, blackberries blended with chilled almond milk and honey.',
            'price' => 299.00,
            'image' => 'https://images.unsplash.com/photo-1553530666-ba11a7da3888?w=500&auto=format&fit=crop',
            'rating' => 4.9,
            'calories' => 210,
            'is_featured' => true,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catSignature->id,
            'name' => 'Tropical Mango Sunset',
            'slug' => 'tropical-mango-sunset',
            'description' => 'Fresh Alphonso mango, passion fruit puree, and organic coconut water with a hint of mint.',
            'price' => 279.00,
            'image' => 'https://images.unsplash.com/photo-1623065422902-30a2d299bbe4?w=500&auto=format&fit=crop',
            'rating' => 4.8,
            'calories' => 190,
            'is_featured' => true,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catProtein->id,
            'name' => 'Choco Beast Whey Shake',
            'slug' => 'choco-beast-whey-shake',
            'description' => '32g premium whey isolate, Belgian dark cocoa, peanut butter, and sliced bananas in oat milk.',
            'price' => 349.00,
            'image' => 'https://images.unsplash.com/photo-1579954115545-a95591f28bfc?w=500&auto=format&fit=crop',
            'rating' => 4.95,
            'calories' => 420,
            'is_featured' => true,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catProtein->id,
            'name' => 'Green Power Matcha Mix',
            'slug' => 'green-power-matcha-mix',
            'description' => 'Ceremonial Uji matcha, baby spinach, vanilla plant protein, and chia seeds.',
            'price' => 329.00,
            'image' => 'https://images.unsplash.com/photo-1536256263959-770b48d82b0a?w=500&auto=format&fit=crop',
            'rating' => 4.7,
            'calories' => 260,
            'is_featured' => false,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catMocktails->id,
            'name' => 'Electric Blue Mojito',
            'slug' => 'electric-blue-mojito',
            'description' => 'Blue curacao citrus notes, crushed garden mint, fresh lime juice, topped with sparkling club soda.',
            'price' => 249.00,
            'image' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=500&auto=format&fit=crop',
            'rating' => 4.85,
            'calories' => 120,
            'is_featured' => true,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catBowls->id,
            'name' => 'Max Acai Super Bowl',
            'slug' => 'max-acai-super-bowl',
            'description' => 'Organic Brazilian acai puree base, topped with crispy granola, blueberries, kiwi, and chia seeds.',
            'price' => 379.00,
            'image' => 'https://images.unsplash.com/photo-1590080875515-8a3a8dc5735e?w=500&auto=format&fit=crop',
            'rating' => 4.9,
            'calories' => 380,
            'is_featured' => true,
            'is_available' => true,
        ]);

        // 3. Ingredients for Custom Mix Studio
        // Bases
        Ingredient::create(['name' => 'Almond Milk Base', 'type' => 'base', 'price' => 40.00, 'icon' => 'opacity']);
        Ingredient::create(['name' => 'Coconut Water Base', 'type' => 'base', 'price' => 35.00, 'icon' => 'water_drop']);
        Ingredient::create(['name' => 'Greek Yogurt Base', 'type' => 'base', 'price' => 50.00, 'icon' => 'breakfast_dining']);
        Ingredient::create(['name' => 'Oat Milk Base', 'type' => 'base', 'price' => 45.00, 'icon' => 'grain']);
        Ingredient::create(['name' => 'Sparkling Club Soda', 'type' => 'base', 'price' => 30.00, 'icon' => 'bubble_chart']);

        // Mixers / Flavors
        Ingredient::create(['name' => 'Wild Strawberry Puree', 'type' => 'mixer', 'price' => 50.00, 'icon' => 'favorite']);
        Ingredient::create(['name' => 'Alphonso Mango Pulp', 'type' => 'mixer', 'price' => 45.00, 'icon' => 'eco']);
        Ingredient::create(['name' => 'Belgian Dark Cocoa', 'type' => 'mixer', 'price' => 60.00, 'icon' => 'cookie']);
        Ingredient::create(['name' => 'Japanese Matcha Green Tea', 'type' => 'mixer', 'price' => 65.00, 'icon' => 'local_florist']);
        Ingredient::create(['name' => 'Passion Fruit Drizzle', 'type' => 'mixer', 'price' => 45.00, 'icon' => 'wb_sunny']);

        // Boosters
        Ingredient::create(['name' => 'Whey Protein Isolate (25g)', 'type' => 'booster', 'price' => 80.00, 'icon' => 'fitness_center']);
        Ingredient::create(['name' => 'Organic Chia Seeds', 'type' => 'booster', 'price' => 30.00, 'icon' => 'grass']);
        Ingredient::create(['name' => 'Peanut Butter Scoop', 'type' => 'booster', 'price' => 35.00, 'icon' => 'lunch_dining']);
        Ingredient::create(['name' => 'BCAA Energy Boost', 'type' => 'booster', 'price' => 60.00, 'icon' => 'bolt']);

        // Toppings
        Ingredient::create(['name' => 'Crunchy Honey Granola', 'type' => 'topping', 'price' => 30.00, 'icon' => 'grain']);
        Ingredient::create(['name' => 'Chewy Boba Tapioca Pearls', 'type' => 'topping', 'price' => 40.00, 'icon' => 'lens']);
        Ingredient::create(['name' => 'Toasted Coconut Flakes', 'type' => 'topping', 'price' => 25.00, 'icon' => 'flare']);
        Ingredient::create(['name' => 'Fresh Mint Leaves', 'type' => 'topping', 'price' => 15.00, 'icon' => 'spa']);

        // Sweetness Levels
        Ingredient::create(['name' => 'Zero Sugar (Stevia)', 'type' => 'sweetness', 'price' => 0.00, 'icon' => 'check']);
        Ingredient::create(['name' => 'Organic Honey', 'type' => 'sweetness', 'price' => 20.00, 'icon' => 'hive']);
        Ingredient::create(['name' => '50% Mild Sweetness', 'type' => 'sweetness', 'price' => 0.00, 'icon' => 'star_half']);
        Ingredient::create(['name' => '100% Full Sweetness', 'type' => 'sweetness', 'price' => 0.00, 'icon' => 'star']);

        // Sample Order
        $order = Order::create([
            'order_number' => 'MM-INIT01',
            'customer_name' => 'Alex Johnson',
            'customer_phone' => '+91 9876543210',
            'delivery_address' => 'Flat 402, Sunshine Heights, Tech Park Road',
            'total_amount' => 548.00,
            'status' => 'blending',
            'payment_method' => 'UPI / Online',
            'notes' => 'Please add extra ice!'
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Berry Max Explosion',
            'quantity' => 1,
            'price' => 299.00,
            'customizations' => ['ice' => 'extra', 'sweetness' => 'Stevia']
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Electric Blue Mojito',
            'quantity' => 1,
            'price' => 249.00,
            'customizations' => ['ice' => 'regular']
        ]);
    }
}
