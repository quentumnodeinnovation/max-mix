<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_exchanges', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_exchanges', 'admin_remark')) {
                $table->text('admin_remark')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_exchanges', function (Blueprint $table) {
            if (Schema::hasColumn('stock_exchanges', 'admin_remark')) {
                $table->dropColumn('admin_remark');
            }
        });
    }
};
