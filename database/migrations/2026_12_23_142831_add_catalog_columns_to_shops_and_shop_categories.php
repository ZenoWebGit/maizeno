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
        Schema::table('shops', function (Blueprint $table) {
            $table->dateTime('catalog_imported_at')->nullable()->after('dictionaries_synced_at');
        });

        Schema::table('shop_categories', function (Blueprint $table) {
            $table->unsignedInteger('catalog_sheets_count')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('catalog_imported_at');
        });

        Schema::table('shop_categories', function (Blueprint $table) {
            $table->dropColumn('catalog_sheets_count');
        });
    }
};
