<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_exchange_offers')) {
            Schema::create('stock_exchange_offers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_exchange_id')->constrained('stock_exchanges')->cascadeOnDelete();
                $table->foreignId('clothing_item_id')->nullable()->constrained('clothing_items')->nullOnDelete();
                $table->foreignId('owner_distributor_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('buyer_distributor_id')->constrained('users')->cascadeOnDelete();
                $table->string('selected_color', 100)->nullable();
                $table->string('selected_size', 60)->nullable();
                $table->integer('quantity')->default(1);
                $table->json('color_size_breakdown')->nullable();
                $table->decimal('listed_price', 10, 2)->default(0);
                $table->decimal('offer_price', 10, 2);
                $table->decimal('final_price', 10, 2)->nullable();
                $table->string('status', 30)->default('pending'); // pending, accepted, rejected
                $table->string('last_offered_by', 20)->default('buyer'); // buyer, owner
                $table->text('reject_reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stock_exchange_offer_messages')) {
            Schema::create('stock_exchange_offer_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_exchange_offer_id')->constrained('stock_exchange_offers')->cascadeOnDelete();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->string('sender_role', 20); // buyer, owner
                $table->string('action_type', 30); // offer, counter, accept, reject
                $table->decimal('offer_price', 10, 2)->nullable();
                $table->text('message')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_exchange_offer_messages');
        Schema::dropIfExists('stock_exchange_offers');
    }
};
