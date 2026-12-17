<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_exchanges')) {
            Schema::create('stock_exchanges', function (Blueprint $table) {
                $table->id();
                $table->string('exchange_code', 50)->unique();
                $table->foreignId('owner_distributor_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('clothing_item_id')->constrained('clothing_items')->cascadeOnDelete();
                $table->integer('quantity');
                $table->string('wanted_item_note', 255)->nullable();
                $table->string('status', 30)->default('open'); // open, requested, completed, cancelled
                $table->foreignId('requester_distributor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('offered_clothing_item_id')->nullable()->constrained('clothing_items')->nullOnDelete();
                $table->integer('offered_quantity')->nullable();
                $table->string('request_note', 255)->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_exchanges');
    }
};
