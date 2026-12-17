<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_orders', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 12, 2)->default(0)->after('total_items');
            }
            if (! Schema::hasColumn('partner_orders', 'discount_type')) {
                $table->string('discount_type', 20)->default('none')->after('subtotal_amount'); // none, percent, amount
            }
            if (! Schema::hasColumn('partner_orders', 'discount_value')) {
                $table->decimal('discount_value', 10, 2)->default(0)->after('discount_type');
            }
            if (! Schema::hasColumn('partner_orders', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_value');
            }
            if (! Schema::hasColumn('partner_orders', 'shipping_charge')) {
                $table->decimal('shipping_charge', 10, 2)->default(0)->after('discount_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            foreach (['subtotal_amount', 'discount_type', 'discount_value', 'discount_amount', 'shipping_charge'] as $col) {
                if (Schema::hasColumn('partner_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
