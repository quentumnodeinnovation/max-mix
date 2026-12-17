<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('distributor_code', 40)->nullable()->unique()->after('role');
            $table->string('territory_name')->nullable()->after('distributor_code');
            $table->integer('assigned_radius_m')->nullable()->after('territory_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['distributor_code']);
            $table->dropColumn(['distributor_code', 'territory_name', 'assigned_radius_m']);
        });
    }
};
