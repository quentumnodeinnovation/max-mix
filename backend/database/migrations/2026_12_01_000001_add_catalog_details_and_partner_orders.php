<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (! Schema::hasColumn('clothing_items', 'style')) {
                $table->string('style', 80)->nullable()->after('category');
            }
            if (! Schema::hasColumn('clothing_items', 'fabric')) {
                $table->string('fabric', 80)->nullable()->after('style');
            }
            if (! Schema::hasColumn('clothing_items', 'fit')) {
                $table->string('fit', 60)->nullable()->after('fabric');
            }
            if (! Schema::hasColumn('clothing_items', 'image_path')) {
                $table->string('image_path')->nullable()->after('unit');
            }
        });

        if (! Schema::hasTable('partner_orders')) {
            Schema::create('partner_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number', 50)->unique();
                $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
                $table->integer('total_items')->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('status', 30)->default('pending'); // pending, confirmed, delivered, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('partner_order_items')) {
            Schema::create('partner_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_order_id')->constrained('partner_orders')->cascadeOnDelete();
                $table->foreignId('clothing_item_id')->constrained('clothing_items')->cascadeOnDelete();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('line_total', 12, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_order_items');
        Schema::dropIfExists('partner_orders');

        Schema::table('clothing_items', function (Blueprint $table) {
            foreach (['style', 'fabric', 'fit', 'image_path'] as $col) {
                if (Schema::hasColumn('clothing_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
