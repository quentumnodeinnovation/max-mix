<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('distributor_purchases')) {
            Schema::create('distributor_purchases', function (Blueprint $table) {
                $table->id();
                $table->string('purchase_number', 50)->unique();
                $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
                $table->integer('total_items')->default(0);
                $table->decimal('subtotal_amount', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('shipping_charge', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('status', 30)->default('pending');
                $table->text('status_remark')->nullable();
                $table->text('notes')->nullable();
                $table->string('bill_number', 80)->nullable();
                $table->string('bill_photo_path')->nullable();
                $table->boolean('stock_credited')->default(false);
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('distributor_purchase_items')) {
            Schema::create('distributor_purchase_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('distributor_purchase_id')->constrained('distributor_purchases')->cascadeOnDelete();
                $table->foreignId('clothing_item_id')->constrained('clothing_items')->cascadeOnDelete();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('line_total', 12, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_edit_requests')) {
            Schema::create('purchase_edit_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('distributor_purchase_id')->constrained('distributor_purchases')->cascadeOnDelete();
                $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
                $table->text('reason');
                $table->string('status', 20)->default('pending');
                $table->text('admin_notes')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_edit_requests');
        Schema::dropIfExists('distributor_purchase_items');
        Schema::dropIfExists('distributor_purchases');
    }
};
