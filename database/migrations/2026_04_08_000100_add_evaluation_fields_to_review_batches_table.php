<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_batches', function (Blueprint $table) {
            $table->timestamp('processing_started_at')->nullable()->after('colab_job_id');
            $table->timestamp('failed_at')->nullable()->after('processed_at');
            $table->string('model_driver')->nullable()->after('failed_at');
            $table->decimal('accuracy_score', 6, 4)->nullable()->after('model_driver');
            $table->decimal('precision_score', 6, 4)->nullable()->after('accuracy_score');
            $table->decimal('recall_score', 6, 4)->nullable()->after('precision_score');
            $table->decimal('f1_score', 6, 4)->nullable()->after('recall_score');
            $table->json('confusion_matrix')->nullable()->after('f1_score');
            $table->json('evaluation_labels')->nullable()->after('confusion_matrix');
            $table->text('last_error_message')->nullable()->after('summary_notes');
        });
    }

    public function down(): void
    {
        Schema::table('review_batches', function (Blueprint $table) {
            $table->dropColumn([
                'processing_started_at',
                'failed_at',
                'model_driver',
                'accuracy_score',
                'precision_score',
                'recall_score',
                'f1_score',
                'confusion_matrix',
                'evaluation_labels',
                'last_error_message',
            ]);
        });
    }
};
