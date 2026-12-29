<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('distributor_purchases', function (Blueprint $table) {
            $table->boolean('factory_stock_deducted')->default(false)->after('stock_credited');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distributor_purchases', function (Blueprint $table) {
            $table->dropColumn('factory_stock_deducted');
        });
    }
};
