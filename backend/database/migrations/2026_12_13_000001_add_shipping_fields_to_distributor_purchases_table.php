<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distributor_purchases', function (Blueprint $table) {
            if (! Schema::hasColumn('distributor_purchases', 'shipping_address')) {
                $table->text('shipping_address')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('distributor_purchases', 'courier_name')) {
                $table->string('courier_name', 120)->nullable()->after('shipping_address');
            }
            if (! Schema::hasColumn('distributor_purchases', 'lr_number')) {
                $table->string('lr_number', 120)->nullable()->after('courier_name');
            }
            if (! Schema::hasColumn('distributor_purchases', 'expected_delivery_date')) {
                $table->date('expected_delivery_date')->nullable()->after('lr_number');
            }
            if (! Schema::hasColumn('distributor_purchases', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('distributor_purchases', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('distributor_purchases', function (Blueprint $table) {
            foreach (['shipping_address', 'courier_name', 'lr_number', 'expected_delivery_date', 'shipped_at', 'delivered_at'] as $col) {
                if (Schema::hasColumn('distributor_purchases', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
