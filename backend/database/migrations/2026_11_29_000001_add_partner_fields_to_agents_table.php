<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->boolean('is_partner')->default(false)->after('status');
            $table->string('partner_code')->nullable()->unique()->after('is_partner');
            $table->string('partner_type')->nullable()->default('Partner')->after('partner_code');
            $table->timestamp('partner_added_at')->nullable()->after('partner_type');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn(['is_partner', 'partner_code', 'partner_type', 'partner_added_at']);
        });
    }
};
