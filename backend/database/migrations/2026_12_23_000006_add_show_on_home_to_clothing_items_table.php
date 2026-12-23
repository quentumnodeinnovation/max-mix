<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (! Schema::hasColumn('clothing_items', 'show_on_home')) {
                $table->boolean('show_on_home')->default(false)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clothing_items', function (Blueprint $table) {
            if (Schema::hasColumn('clothing_items', 'show_on_home')) {
                $table->dropColumn('show_on_home');
            }
        });
    }
};
