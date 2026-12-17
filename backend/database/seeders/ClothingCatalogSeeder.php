<?php

namespace Database\Seeders;

use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClothingCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['sku' => 'RDY-SH-101', 'name' => 'Oxford Solid Shirt', 'category' => 'Shirts', 'style' => 'Full Sleeve', 'fabric' => 'Oxford Cotton', 'fit' => 'Slim Fit', 'size' => 'M, L, XL', 'color' => 'Sky Blue', 'wholesale_price' => 650, 'mrp' => 1299],
            ['sku' => 'RDY-SH-102', 'name' => 'Classic Check Shirt', 'category' => 'Shirts', 'style' => 'Full Sleeve', 'fabric' => '100% Cotton', 'fit' => 'Regular Fit', 'size' => 'M, L, XL', 'color' => 'Cream Check', 'wholesale_price' => 680, 'mrp' => 1399],
            ['sku' => 'RDY-SH-103', 'name' => 'Printed Casual Shirt', 'category' => 'Shirts', 'style' => 'Half Sleeve', 'fabric' => 'PC Cotton', 'fit' => 'Regular Fit', 'size' => 'S, M, L, XL', 'color' => 'Coral Pink', 'wholesale_price' => 720, 'mrp' => 1499],
            ['sku' => 'RDY-SH-104', 'name' => 'Navy Stripe Formal Shirt', 'category' => 'Shirts', 'style' => 'Full Sleeve', 'fabric' => 'Cotton Satin', 'fit' => 'Slim Fit', 'size' => 'M, L, XL, XXL', 'color' => 'Navy Stripe', 'wholesale_price' => 700, 'mrp' => 1449],
            ['sku' => 'RDY-SH-105', 'name' => 'Linen Mandarin Collar Shirt', 'category' => 'Shirts', 'style' => 'Mandarin', 'fabric' => 'Cotton Linen', 'fit' => 'Relaxed Fit', 'size' => 'M, L, XL', 'color' => 'White', 'wholesale_price' => 790, 'mrp' => 1599],
            ['sku' => 'RDY-SH-106', 'name' => 'Denim Washed Overshirt', 'category' => 'Shirts', 'style' => 'Full Sleeve', 'fabric' => 'Chambray Denim', 'fit' => 'Regular Fit', 'size' => 'M, L, XL', 'color' => 'Indigo', 'wholesale_price' => 840, 'mrp' => 1699],
            ['sku' => 'RDY-TS-201', 'name' => 'Combed Crew Neck Tee', 'category' => 'T-Shirts', 'style' => 'Round Neck', 'fabric' => 'Bio-Wash Cotton', 'fit' => 'Regular Fit', 'size' => 'S, M, L, XL', 'color' => 'Jet Black', 'wholesale_price' => 320, 'mrp' => 699],
            ['sku' => 'RDY-TS-202', 'name' => 'Classic Pique Polo T-Shirt', 'category' => 'T-Shirts', 'style' => 'Polo', 'fabric' => 'Matty Pique', 'fit' => 'Slim Fit', 'size' => 'M, L, XL, XXL', 'color' => 'Royal Blue', 'wholesale_price' => 450, 'mrp' => 999],
            ['sku' => 'RDY-TS-203', 'name' => 'Oversized Drop Shoulder Tee', 'category' => 'T-Shirts', 'style' => 'Oversized', 'fabric' => 'Heavy Jersey 240GSM', 'fit' => 'Loose Fit', 'size' => 'M, L, XL', 'color' => 'Sage Green', 'wholesale_price' => 490, 'mrp' => 1099],
            ['sku' => 'RDY-TS-204', 'name' => 'Henley Half Placket Tee', 'category' => 'T-Shirts', 'style' => 'Henley', 'fabric' => 'Slub Cotton', 'fit' => 'Slim Fit', 'size' => 'M, L, XL', 'color' => 'Charcoal', 'wholesale_price' => 410, 'mrp' => 899],
            ['sku' => 'RDY-TS-205', 'name' => 'Tipped Collar Sport Polo', 'category' => 'T-Shirts', 'style' => 'Polo', 'fabric' => 'Honeycomb Cotton', 'fit' => 'Regular Fit', 'size' => 'S, M, L, XL', 'color' => 'Maroon', 'wholesale_price' => 470, 'mrp' => 999],
            ['sku' => 'RDY-JN-301', 'name' => 'Stretch Tapered Indigo Jeans', 'category' => 'Jeans', 'style' => '5-Pocket', 'fabric' => 'Stretch Denim', 'fit' => 'Slim Tapered', 'size' => '30, 32, 34, 36', 'color' => 'Dark Indigo', 'wholesale_price' => 920, 'mrp' => 1999],
            ['sku' => 'RDY-JN-302', 'name' => 'Ice Wash Straight Jeans', 'category' => 'Jeans', 'style' => '5-Pocket', 'fabric' => '12oz Cotton Denim', 'fit' => 'Straight Fit', 'size' => '30, 32, 34, 36', 'color' => 'Ice Blue', 'wholesale_price' => 890, 'mrp' => 1899],
            ['sku' => 'RDY-JN-303', 'name' => 'Jet Black Ankle Denim', 'category' => 'Jeans', 'style' => 'Ankle Length', 'fabric' => 'Lycra Denim', 'fit' => 'Skinny Fit', 'size' => '28, 30, 32, 34', 'color' => 'Carbon Black', 'wholesale_price' => 950, 'mrp' => 2099],
            ['sku' => 'RDY-JN-304', 'name' => 'Mid-Wash Whiskered Jeans', 'category' => 'Jeans', 'style' => 'Distressed', 'fabric' => 'Stretch Denim', 'fit' => 'Slim Fit', 'size' => '30, 32, 34, 36', 'color' => 'Mid Blue', 'wholesale_price' => 980, 'mrp' => 2199],
            ['sku' => 'RDY-TR-401', 'name' => 'Stretch Twill Chinos', 'category' => 'Trousers', 'style' => 'Flat Front', 'fabric' => 'Cotton Twill', 'fit' => 'Slim Fit', 'size' => '30, 32, 34, 36', 'color' => 'Khaki Beige', 'wholesale_price' => 760, 'mrp' => 1599],
            ['sku' => 'RDY-TR-402', 'name' => 'Formal Pleated Trouser', 'category' => 'Trousers', 'style' => 'Formal', 'fabric' => 'Poly Viscose', 'fit' => 'Regular Fit', 'size' => '30, 32, 34, 36, 38', 'color' => 'Charcoal Grey', 'wholesale_price' => 820, 'mrp' => 1699],
            ['sku' => 'RDY-TR-403', 'name' => 'Cargo Multi-Pocket Pant', 'category' => 'Trousers', 'style' => 'Cargo', 'fabric' => 'Ripstop Cotton', 'fit' => 'Relaxed Fit', 'size' => '30, 32, 34, 36', 'color' => 'Olive Green', 'wholesale_price' => 880, 'mrp' => 1799],
            ['sku' => 'RDY-TR-404', 'name' => 'Drawstring Track Jogger', 'category' => 'Trousers', 'style' => 'Jogger', 'fabric' => 'French Terry', 'fit' => 'Tapered Fit', 'size' => 'M, L, XL', 'color' => 'Slate Grey', 'wholesale_price' => 580, 'mrp' => 1199],
            ['sku' => 'RDY-JK-501', 'name' => 'Classic Bomber Jacket', 'category' => 'Jackets', 'style' => 'Bomber', 'fabric' => 'Nylon Twill', 'fit' => 'Regular Fit', 'size' => 'M, L, XL', 'color' => 'Olive', 'wholesale_price' => 1250, 'mrp' => 2599],
            ['sku' => 'RDY-JK-502', 'name' => 'Fleece Zipper Hoodie', 'category' => 'Jackets', 'style' => 'Hoodie', 'fabric' => '320GSM Cotton Fleece', 'fit' => 'Regular Fit', 'size' => 'M, L, XL, XXL', 'color' => 'Heather Grey', 'wholesale_price' => 860, 'mrp' => 1799],
            ['sku' => 'RDY-JK-503', 'name' => 'Trucker Denim Jacket', 'category' => 'Jackets', 'style' => 'Trucker', 'fabric' => 'Rigid Denim', 'fit' => 'Regular Fit', 'size' => 'M, L, XL', 'color' => 'Classic Blue', 'wholesale_price' => 1320, 'mrp' => 2799],
            ['sku' => 'RDY-ET-601', 'name' => 'Festive Cotton Kurta', 'category' => 'Ethnic', 'style' => 'Straight Kurta', 'fabric' => 'Slub Cotton', 'fit' => 'Regular Fit', 'size' => 'M, L, XL, XXL', 'color' => 'Mustard Gold', 'wholesale_price' => 690, 'mrp' => 1499],
            ['sku' => 'RDY-ET-602', 'name' => 'Short Linen Pathani Kurta', 'category' => 'Ethnic', 'style' => 'Short Kurta', 'fabric' => 'Linen Blend', 'fit' => 'Relaxed Fit', 'size' => 'M, L, XL', 'color' => 'Ivory White', 'wholesale_price' => 640, 'mrp' => 1349],
        ];

        $distributors = User::where('role', 'distributor')->get();

        foreach ($products as $index => $data) {
            $sku = $data['sku'];
            $item = ClothingItem::updateOrCreate(
                ['sku' => $sku],
                array_merge($data, [
                    'unit' => 'pcs',
                    'image_path' => "products/{$sku}.png",
                    'gallery_images' => ["products/gallery/{$sku}-1.png"],
                    'is_active' => true,
                ])
            );

            $qty = 45 + (($index * 7) % 60);
            foreach ($distributors as $dist) {
                DistributorStock::updateOrCreate(
                    ['distributor_id' => $dist->id, 'clothing_item_id' => $item->id],
                    ['quantity' => $qty]
                );
            }
        }
    }
}
