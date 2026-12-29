<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_exchanges', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_exchanges', 'review_history')) {
                $table->json('review_history')->nullable()->after('admin_remark');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_exchanges', function (Blueprint $table) {
            if (Schema::hasColumn('stock_exchanges', 'review_history')) {
                $table->dropColumn('review_history');
            }
        });
    }
};
