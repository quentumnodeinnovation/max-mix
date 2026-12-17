<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            if (!Schema::hasColumn('agents', 'aadhaar_number')) {
                $table->string('aadhaar_number', 50)->nullable()->after('owner_name');
            }
            if (!Schema::hasColumn('agents', 'secondary_phone')) {
                $table->string('secondary_phone', 30)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('agents', 'address_line_2')) {
                $table->string('address_line_2', 255)->nullable()->after('address');
            }
            if (!Schema::hasColumn('agents', 'gst_number')) {
                $table->string('gst_number', 50)->nullable()->after('address_line_2');
            }
            if (!Schema::hasColumn('agents', 'pan_number')) {
                $table->string('pan_number', 50)->nullable()->after('gst_number');
            }
            if (!Schema::hasColumn('agents', 'shop_inside_photo')) {
                $table->string('shop_inside_photo', 255)->nullable()->after('shop_photo');
            }
            if (!Schema::hasColumn('agents', 'serial_number_1')) {
                $table->string('serial_number_1', 100)->nullable()->after('agent_code');
            }
            if (!Schema::hasColumn('agents', 'serial_number_2')) {
                $table->string('serial_number_2', 100)->nullable()->after('serial_number_1');
            }
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $cols = [
                'aadhaar_number',
                'secondary_phone',
                'address_line_2',
                'gst_number',
                'pan_number',
                'shop_inside_photo',
                'serial_number_1',
                'serial_number_2',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('agents', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
