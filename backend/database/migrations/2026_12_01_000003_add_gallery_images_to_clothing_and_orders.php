<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (! Schema::hasColumn('clothing_items', 'gallery_images')) {
                $table->json('gallery_images')->nullable()->after('image_path');
            }
        });

        Schema::table('partner_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_orders', 'thumbnail_path')) {
                $table->string('thumbnail_path')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('partner_orders', 'gallery_images')) {
                $table->json('gallery_images')->nullable()->after('thumbnail_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (Schema::hasColumn('clothing_items', 'gallery_images')) {
                $table->dropColumn('gallery_images');
            }
        });

        Schema::table('partner_orders', function (Blueprint $table) {
            foreach (['thumbnail_path', 'gallery_images'] as $col) {
                if (Schema::hasColumn('partner_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
