<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->string('email', 191)->nullable()->after('phone');
            $table->string('pincode', 20)->nullable()->after('city');
            $table->string('district', 120)->nullable()->after('pincode');
            $table->string('selfie_photo', 255)->nullable()->after('shop_photo');
            $table->boolean('is_within_geofence')->default(true)->after('distance_radius_checked_m');
            $table->float('distance_from_distributor_km')->nullable()->after('is_within_geofence');
            $table->string('status', 30)->default('pending')->after('approval_status');
            $table->text('admin_remark')->nullable()->after('status');
        });

        // Initialize status based on approval_status
        DB::table('agents')->where('approval_status', 'approved')->update(['status' => 'approved']);
        DB::table('agents')->where('approval_status', 'rejected')->update(['status' => 'rejected']);
        DB::table('agents')->where('approval_status', 'pending_discussion')->update(['status' => 'pending']);
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn([
                'email',
                'pincode',
                'district',
                'selfie_photo',
                'is_within_geofence',
                'distance_from_distributor_km',
                'status',
                'admin_remark',
            ]);
        });
    }
};
