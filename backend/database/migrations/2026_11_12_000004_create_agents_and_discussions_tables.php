<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('agent_code', 40)->unique();
            $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tracking_session_id')->nullable()->constrained('tracking_sessions')->nullOnDelete();
            $table->string('shop_name');
            $table->string('owner_name');
            $table->string('phone', 30);
            $table->text('address');
            $table->string('city', 120)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('shop_photo')->nullable();
            $table->integer('distance_radius_checked_m')->default(500);
            $table->foreignId('nearest_conflict_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->float('nearest_conflict_distance_m')->nullable();
            $table->enum('verification_status', ['verified', 'conflict', 'rejected'])->default('verified');
            $table->enum('approval_status', ['approved', 'pending_discussion', 'rejected'])->default('approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['distributor_id', 'approval_status']);
            $table->index(['verification_status', 'approval_status']);
        });

        Schema::create('agent_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->index(['agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_discussions');
        Schema::dropIfExists('agents');
    }
};
