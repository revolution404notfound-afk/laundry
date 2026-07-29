<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('review_batches')->cascadeOnDelete();
            $table->string('reviewer_name')->default('Anonim');
            $table->text('review_text');
            $table->decimal('rating', 3, 1)->nullable();
            $table->string('sentiment_label')->nullable();
            $table->decimal('confidence_score', 4, 2)->nullable();
            $table->string('source')->nullable();
            $table->unsignedInteger('row_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
