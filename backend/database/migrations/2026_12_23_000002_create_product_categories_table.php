<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed distinct categories already used by clothing_items
        if (Schema::hasTable('clothing_items')) {
            $existing = DB::table('clothing_items')
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category');

            $now = now();
            foreach ($existing as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    DB::table('product_categories')->insertOrIgnore([
                        'name' => $trimmed,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
