<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_exchange_offers', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_exchange_offers', 'order_status')) {
                $table->string('order_status', 30)->nullable()->after('status');
            }
            if (! Schema::hasColumn('stock_exchange_offers', 'delivery_address')) {
                $table->text('delivery_address')->nullable()->after('order_status');
            }
            if (! Schema::hasColumn('stock_exchange_offers', 'lr_number')) {
                $table->string('lr_number', 120)->nullable()->after('delivery_address');
            }
            if (! Schema::hasColumn('stock_exchange_offers', 'dispatched_at')) {
                $table->timestamp('dispatched_at')->nullable()->after('lr_number');
            }
            if (! Schema::hasColumn('stock_exchange_offers', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('dispatched_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_exchange_offers', function (Blueprint $table) {
            $table->dropColumn(['order_status', 'delivery_address', 'lr_number', 'dispatched_at', 'delivered_at']);
        });
    }
};
