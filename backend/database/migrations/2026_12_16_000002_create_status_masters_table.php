<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('status_masters')) {
            Schema::create('status_masters', function (Blueprint $table) {
                $table->id();
                $table->string('module', 32)->index(); // order, purchase, exchange
                $table->string('code', 40);
                $table->string('label', 80);
                $table->string('color', 16)->default('#B45309');
                $table->string('bg_color', 16)->default('#FEF3C7');
                $table->string('icon', 40)->default('clock');
                $table->boolean('requires_remark')->default(false);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['module', 'code']);
            });
        }

        $now = now();
        $defaults = [
            // Order statuses
            ['order', 'pending', 'Pending', '#B45309', '#FEF3C7', 'clock', false, 1],
            ['order', 'approved', 'Approved', '#1D4ED8', '#EFF6FF', 'verified', false, 2],
            ['order', 'dispatched', 'Dispatched', '#0284C7', '#F0F9FF', 'truck', false, 3],
            ['order', 'delivered', 'Delivered', '#16A34A', '#ECFDF5', 'check', false, 4],
            ['order', 'hold', 'Hold', '#D97706', '#FFFBEB', 'pause', true, 5],
            ['order', 'delayed', 'Delayed', '#DC2626', '#FEF2F2', 'alert', true, 6],
            ['order', 'cancelled', 'Cancelled', '#DC2626', '#FEF2F2', 'cancel', true, 7],

            // Purchase statuses
            ['purchase', 'pending', 'Pending', '#B45309', '#FEF3C7', 'clock', false, 1],
            ['purchase', 'approved', 'Approved', '#1D4ED8', '#EFF6FF', 'verified', false, 2],
            ['purchase', 'dispatched', 'Dispatched', '#0284C7', '#F0F9FF', 'truck', false, 3],
            ['purchase', 'delivered', 'Delivered', '#16A34A', '#ECFDF5', 'check', false, 4],
            ['purchase', 'hold', 'Hold', '#D97706', '#FFFBEB', 'pause', true, 5],
            ['purchase', 'delayed', 'Delayed', '#DC2626', '#FEF2F2', 'alert', true, 6],
            ['purchase', 'cancelled', 'Cancelled', '#DC2626', '#FEF2F2', 'cancel', true, 7],

            // Exchange statuses
            ['exchange', 'pending', 'Pending for Exchange', '#B45309', '#FEF3C7', 'clock', false, 1],
            ['exchange', 'approved', 'Exchange Available', '#16A34A', '#ECFDF5', 'verified', false, 2],
            ['exchange', 'requested', 'Exchange Requested', '#7B1FA2', '#F3E8FF', 'swap', false, 3],
            ['exchange', 'delivered', 'Completed', '#1D4ED8', '#EFF6FF', 'check', false, 4],
            ['exchange', 'hold', 'Hold', '#D97706', '#FFFBEB', 'pause', true, 5],
            ['exchange', 'delayed', 'Delayed', '#DC2626', '#FEF2F2', 'alert', true, 6],
            ['exchange', 'rejected', 'Rejected', '#DC2626', '#FEF2F2', 'cancel', true, 7],
            ['exchange', 'cancelled', 'Cancelled', '#DC2626', '#FEF2F2', 'cancel', true, 8],
        ];

        foreach ($defaults as [$module, $code, $label, $color, $bg, $icon, $reqRemark, $sort]) {
            DB::table('status_masters')->updateOrInsert(
                ['module' => $module, 'code' => $code],
                [
                    'label' => $label,
                    'color' => $color,
                    'bg_color' => $bg,
                    'icon' => $icon,
                    'requires_remark' => $reqRemark,
                    'sort_order' => $sort,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('status_masters');
    }
};
