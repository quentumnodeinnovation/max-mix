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
        Schema::table('partner_orders', function (Blueprint $table) {
            $table->string('courier_name', 120)->nullable()->after('dispatched_at');
            $table->string('lr_number', 120)->nullable()->after('courier_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            $table->dropColumn(['courier_name', 'lr_number']);
        });
    }
};
