<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            // Off: the hub only reads the new products and keeps their data.
            $table->boolean('rewrites_sheets')->default(false)->after('is_paused');
        });

        Schema::table('tracked_products', function (Blueprint $table) {
            $table->timestamp('collected_at')->nullable()->after('last_event_at');
        });
    }

    public function down(): void
    {
        Schema::table('tracked_products', function (Blueprint $table) {
            $table->dropColumn('collected_at');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('rewrites_sheets');
        });
    }
};
