<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (! Schema::hasColumn('clothing_items', 'stock_type')) {
                $table->string('stock_type', 30)->default('ready')->after('unit');
            }
            if (! Schema::hasColumn('clothing_items', 'factory_stock')) {
                $table->integer('factory_stock')->default(100)->after('stock_type');
            }
            if (! Schema::hasColumn('clothing_items', 'pieces_per_set')) {
                $table->integer('pieces_per_set')->default(24)->after('factory_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            foreach (['stock_type', 'factory_stock', 'pieces_per_set'] as $col) {
                if (Schema::hasColumn('clothing_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
