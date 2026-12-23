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
        Schema::table('catalog_examples', function (Blueprint $table) {
            $table->text('summary_html')->nullable()->after('summary_lines');
            $table->text('description_html')->nullable()->after('description');
            $table->text('meta_description')->nullable()->after('description_html');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_examples', function (Blueprint $table) {
            $table->dropColumn(['summary_html', 'description_html', 'meta_description']);
        });
    }
};
