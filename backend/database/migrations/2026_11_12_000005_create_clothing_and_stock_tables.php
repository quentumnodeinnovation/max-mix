<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clothing_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 60)->unique();
            $table->string('name');
            $table->string('category', 80);
            $table->string('size', 30)->default('Free');
            $table->string('color', 60)->nullable();
            $table->decimal('wholesale_price', 10, 2);
            $table->decimal('mrp', 10, 2);
            $table->string('unit', 20)->default('pcs');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('distributor_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('clothing_item_id')->constrained('clothing_items')->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->unique(['distributor_id', 'clothing_item_id']);
        });

        Schema::create('agent_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('clothing_item_id')->constrained('clothing_items')->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->unique(['agent_id', 'clothing_item_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clothing_item_id')->constrained('clothing_items')->cascadeOnDelete();
            $table->enum('from_type', ['warehouse', 'distributor', 'agent']);
            $table->unsignedBigInteger('from_id')->nullable();
            $table->enum('to_type', ['distributor', 'agent', 'sold']);
            $table->unsignedBigInteger('to_id')->nullable();
            $table->integer('quantity');
            $table->foreignId('performed_by')->constrained('users')->cascadeOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['from_type', 'from_id']);
            $table->index(['to_type', 'to_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('agent_stocks');
        Schema::dropIfExists('distributor_stocks');
        Schema::dropIfExists('clothing_items');
    }
};
