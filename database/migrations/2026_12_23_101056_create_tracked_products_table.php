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
        Schema::create('tracked_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('external_id');
            $table->string('reference')->nullable()->index();
            $table->string('brand')->nullable()->index();
            $table->string('status')->default('detected')->index();
            $table->json('snapshot')->nullable();
            $table->string('snapshot_hash', 64)->nullable();
            $table->string('approved_fields_hash', 64)->nullable();
            $table->boolean('is_active_on_shop')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('reasons')->nullable();
            $table->boolean('needs_garment_check')->default(false);
            $table->unsignedInteger('attempt')->default(1);
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('last_event_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['shop_id', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracked_products');
    }
};
