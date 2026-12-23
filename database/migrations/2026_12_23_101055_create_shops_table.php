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
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('platform')->default('prestashop');
            $table->string('base_url');
            $table->string('admin_url')->nullable();
            $table->text('secret')->nullable();
            $table->unsignedInteger('language_id')->default(1);
            $table->unsignedTinyInteger('autonomy_level')->default(0);
            $table->string('spec_feature_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_paused')->default(false);
            $table->unsignedBigInteger('event_cursor')->default(0);
            $table->unsignedBigInteger('daily_token_limit')->nullable();
            $table->json('feature_dictionary')->nullable();
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamp('dictionaries_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shops');
    }
};
