<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_orders', 'status_remark')) {
                $table->text('status_remark')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            if (Schema::hasColumn('partner_orders', 'status_remark')) {
                $table->dropColumn('status_remark');
            }
        });
    }
};
