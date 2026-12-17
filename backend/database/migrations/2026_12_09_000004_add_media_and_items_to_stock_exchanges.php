<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_exchanges', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_exchanges', 'items')) {
                $table->json('items')->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('stock_exchanges', 'photos')) {
                $table->json('photos')->nullable()->after('wanted_item_note');
            }
            if (! Schema::hasColumn('stock_exchanges', 'video_path')) {
                $table->string('video_path')->nullable()->after('photos');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_exchanges', function (Blueprint $table) {
            foreach (['items', 'photos', 'video_path'] as $col) {
                if (Schema::hasColumn('stock_exchanges', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
