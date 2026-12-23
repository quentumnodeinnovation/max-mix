<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distributor_stocks', function (Blueprint $table) {
            $table->json('stock_breakdown')->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('distributor_stocks', function (Blueprint $table) {
            $table->dropColumn('stock_breakdown');
        });
    }
};
