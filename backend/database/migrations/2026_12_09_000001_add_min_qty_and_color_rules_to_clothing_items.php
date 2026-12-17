<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (! Schema::hasColumn('clothing_items', 'min_qty')) {
                $table->integer('min_qty')->default(1)->after('pieces_per_set');
            }
            if (! Schema::hasColumn('clothing_items', 'colors')) {
                $table->json('colors')->nullable()->after('color');
            }
            if (! Schema::hasColumn('clothing_items', 'color_mode')) {
                $table->string('color_mode', 30)->default('optional')->after('colors');
            }
            if (! Schema::hasColumn('clothing_items', 'min_colors')) {
                $table->integer('min_colors')->default(1)->after('color_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            foreach (['min_qty', 'colors', 'color_mode', 'min_colors'] as $col) {
                if (Schema::hasColumn('clothing_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
