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
        Schema::create('catalog_examples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('external_id');
            $table->string('reference')->nullable();
            $table->string('brand')->nullable();
            $table->string('type')->nullable();
            $table->string('name', 500);
            $table->json('summary_lines');
            $table->text('description')->nullable();
            $table->boolean('has_full_description')->default(false);
            $table->json('category_external_ids');
            $table->boolean('is_active_on_shop')->default(true);
            $table->dateTime('created_on_shop_at')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'external_id']);
            $table->index(['shop_id', 'brand', 'type']);
            $table->index(['shop_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_examples');
    }
};
