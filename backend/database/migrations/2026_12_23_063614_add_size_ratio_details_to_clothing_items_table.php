<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            $table->json('size_ratio_details')->nullable()->after('size_ratios');
        });
    }

    public function down(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            $table->dropColumn('size_ratio_details');
        });
    }
};
