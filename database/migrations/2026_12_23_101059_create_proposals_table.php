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
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracked_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_run_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('version');
            $table->json('fields');
            $table->json('facts')->nullable();
            $table->json('doubts')->nullable();
            $table->json('issues')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('reasons')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['tracked_product_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposals');
    }
};
