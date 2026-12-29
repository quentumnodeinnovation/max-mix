<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_order_items', 'stock_breakdown')) {
                $table->json('stock_breakdown')->nullable()->after('line_total');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partner_order_items', function (Blueprint $table) {
            if (Schema::hasColumn('partner_order_items', 'stock_breakdown')) {
                $table->dropColumn('stock_breakdown');
            }
        });
    }
};
