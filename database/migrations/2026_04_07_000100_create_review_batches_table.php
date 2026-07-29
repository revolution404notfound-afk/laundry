<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_batches', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('status')->default('uploaded');
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('positive_count')->default(0);
            $table->unsignedInteger('negative_count')->default(0);
            $table->unsignedInteger('neutral_count')->default(0);
            $table->decimal('average_rating', 4, 2)->nullable();
            $table->string('colab_job_id')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('summary_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_batches');
    }
};
