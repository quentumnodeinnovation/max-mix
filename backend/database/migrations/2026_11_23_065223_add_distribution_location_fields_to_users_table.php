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
        Schema::table('users', function (Blueprint $table) {
            $table->string('pincode', 10)->nullable()->after('shop_address');
            $table->string('city', 120)->nullable()->after('pincode');
            $table->string('district', 120)->nullable()->after('city');
            $table->string('state', 120)->nullable()->after('district');
            $table->decimal('radius_km', 8, 2)->nullable()->default(50.0)->after('state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pincode', 'city', 'district', 'state', 'radius_km']);
        });
    }
};

