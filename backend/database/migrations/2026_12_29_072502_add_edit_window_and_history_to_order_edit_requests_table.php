<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_edit_requests', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('reviewed_at');
            $table->timestamp('used_at')->nullable()->after('expires_at');
            $table->text('edit_summary')->nullable()->after('used_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_edit_requests', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'used_at', 'edit_summary']);
        });
    }
};
