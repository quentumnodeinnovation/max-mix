<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_orders', 'approval_token')) {
                $table->string('approval_token', 64)->nullable()->index()->after('notes');
            }
            if (! Schema::hasColumn('partner_orders', 'partner_approval_status')) {
                $table->string('partner_approval_status', 30)->nullable()->after('approval_token');
            }
            if (! Schema::hasColumn('partner_orders', 'partner_rejection_reason')) {
                $table->text('partner_rejection_reason')->nullable()->after('partner_approval_status');
            }
            if (! Schema::hasColumn('partner_orders', 'partner_approved_at')) {
                $table->timestamp('partner_approved_at')->nullable()->after('partner_rejection_reason');
            }
            if (! Schema::hasColumn('partner_orders', 'cancel_request_status')) {
                $table->string('cancel_request_status', 30)->nullable()->after('partner_approved_at');
            }
            if (! Schema::hasColumn('partner_orders', 'cancel_request_reason')) {
                $table->text('cancel_request_reason')->nullable()->after('cancel_request_status');
            }
            if (! Schema::hasColumn('partner_orders', 'cancel_requested_at')) {
                $table->timestamp('cancel_requested_at')->nullable()->after('cancel_request_reason');
            }
            if (! Schema::hasColumn('partner_orders', 'delivery_token')) {
                $table->string('delivery_token', 64)->nullable()->index()->after('cancel_requested_at');
            }
            if (! Schema::hasColumn('partner_orders', 'partner_delivery_status')) {
                $table->string('partner_delivery_status', 30)->nullable()->after('delivery_token');
            }
            if (! Schema::hasColumn('partner_orders', 'partner_delivery_remark')) {
                $table->text('partner_delivery_remark')->nullable()->after('partner_delivery_status');
            }
            if (! Schema::hasColumn('partner_orders', 'partner_delivered_at')) {
                $table->timestamp('partner_delivered_at')->nullable()->after('partner_delivery_remark');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partner_orders', function (Blueprint $table) {
            $cols = [
                'approval_token',
                'partner_approval_status',
                'partner_rejection_reason',
                'partner_approved_at',
                'cancel_request_status',
                'cancel_request_reason',
                'cancel_requested_at',
                'delivery_token',
                'partner_delivery_status',
                'partner_delivery_remark',
                'partner_delivered_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('partner_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
