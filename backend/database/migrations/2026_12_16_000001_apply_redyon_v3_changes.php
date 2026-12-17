<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (! Schema::hasColumn('clothing_items', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
            if (! Schema::hasColumn('clothing_items', 'forward_delivery_days')) {
                $table->unsignedInteger('forward_delivery_days')->nullable()->after('stock_type');
            }
            if (! Schema::hasColumn('clothing_items', 'forward_status')) {
                $table->string('forward_status', 40)->nullable()->after('forward_delivery_days');
            }
            if (! Schema::hasColumn('clothing_items', 'insta_link')) {
                $table->string('insta_link', 500)->nullable()->after('gallery_images');
            }
            if (! Schema::hasColumn('clothing_items', 'size_ratios')) {
                $table->json('size_ratios')->nullable()->after('size');
            }
        });

        Schema::table('partner_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_orders', 'order_type')) {
                $table->string('order_type', 20)->default('ready')->after('agent_id');
            }
            if (! Schema::hasColumn('partner_orders', 'expected_delivery_days')) {
                $table->unsignedInteger('expected_delivery_days')->nullable()->after('status_remark');
            }
            if (! Schema::hasColumn('partner_orders', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('expected_delivery_days');
            }
            if (! Schema::hasColumn('partner_orders', 'invoiced_at')) {
                $table->timestamp('invoiced_at')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('partner_orders', 'dispatched_at')) {
                $table->timestamp('dispatched_at')->nullable()->after('invoiced_at');
            }
            if (! Schema::hasColumn('partner_orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('dispatched_at');
            }
        });

        Schema::table('distributor_purchases', function (Blueprint $table) {
            if (! Schema::hasColumn('distributor_purchases', 'order_type')) {
                $table->string('order_type', 20)->default('ready')->after('distributor_id');
            }
        });

        Schema::table('stock_exchanges', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_exchanges', 'payment_details')) {
                $table->string('payment_details', 500)->nullable()->after('admin_remark');
            }
            if (! Schema::hasColumn('stock_exchanges', 'transport_details')) {
                $table->string('transport_details', 500)->nullable()->after('payment_details');
            }
            if (! Schema::hasColumn('stock_exchanges', 'dispatched_at')) {
                $table->timestamp('dispatched_at')->nullable()->after('transport_details');
            }
            if (! Schema::hasColumn('stock_exchanges', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('dispatched_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            $table->dropColumn(['description', 'forward_delivery_days', 'forward_status', 'insta_link', 'size_ratios']);
        });

        Schema::table('partner_orders', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'expected_delivery_days', 'approved_at', 'invoiced_at', 'dispatched_at', 'delivered_at']);
        });

        Schema::table('distributor_purchases', function (Blueprint $table) {
            $table->dropColumn(['order_type']);
        });

        Schema::table('stock_exchanges', function (Blueprint $table) {
            $table->dropColumn(['payment_details', 'transport_details', 'dispatched_at', 'delivered_at']);
        });
    }
};
