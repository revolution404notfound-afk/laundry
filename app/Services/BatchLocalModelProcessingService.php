<?php

namespace App\Services;

use App\Models\Review;
use App\Models\ReviewBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class BatchLocalModelProcessingService
{
    public function __construct(
        private readonly NotebookModelPredictionService $notebookModelPredictionService,
    ) {
    }

    public function process(ReviewBatch $batch): ReviewBatch
    {
        if (! $this->notebookModelPredictionService->isAvailable()) {
            $this->markFailed($batch, 'Model notebook lokal belum tersedia. Jalankan notebook sampai file model dan vectorizer tersimpan.');
            throw new RuntimeException('Model notebook lokal belum tersedia.');
        }

        $batch->update([
            'status' => 'processing',
            'processing_started_at' => Carbon::now(),
            'failed_at' => null,
            'last_error_message' => null,
        ]);

        try {
            $reviews = $batch->reviews()
                ->orderBy('row_number')
                ->get(['id', 'review_text', 'rating']);

            $payload = [
                'reviews' => $reviews->map(fn (Review $review) => [
                    'id' => $review->id,
                    'text' => $review->review_text,
                    'rating' => $review->rating,
                ])->all(),
                'model_path' => $this->config('model_path'),
                'vectorizer_path' => $this->config('vectorizer_path'),
                'slang_path' => $this->config('slang_path'),
                'stopwords_path' => $this->config('stopwords_path'),
                'positive_words_path' => $this->config('positive_words_path'),
                'negative_words_path' => $this->config('negative_words_path'),
            ];

            $process = new Process([
                $this->config('python_binary'),
                $this->config('process_batch_script'),
            ], base_path());

            $process->setTimeout(120);
            $process->setInput(json_encode($payload, JSON_THROW_ON_ERROR));
            $process->run();

            if (! $process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            $result = json_decode($process->getOutput(), true);

            if (! is_array($result) || ! isset($result['reviews'], $result['summary'], $result['metrics'])) {
                throw new RuntimeException('Output proses batch lokal tidak valid.');
            }

            DB::transaction(function () use ($batch, $result): void {
                foreach ($result['reviews'] as $reviewPayload) {
                    Review::where('batch_id', $batch->id)
                        ->where('id', $reviewPayload['id'])
                        ->update([
                            'sentiment_label' => $reviewPayload['sentiment_label'],
                            'confidence_score' => $reviewPayload['confidence_score'] ?? null,
                        ]);
                }

                $summary = $result['summary'];
                $metrics = $result['metrics'];

                $batch->update([
                    'status' => 'processed',
                    'positive_count' => (int) ($summary['positive'] ?? 0),
                    'negative_count' => (int) ($summary['negative'] ?? 0),
                    'neutral_count' => 0,
                    'processed_at' => Carbon::now(),
                    'failed_at' => null,
                    'model_driver' => $result['driver'] ?? 'notebook-mnb-local',
                    'accuracy_score' => $metrics['accuracy'] ?? null,
                    'precision_score' => $metrics['precision'] ?? null,
                    'recall_score' => $metrics['recall'] ?? null,
                    'f1_score' => $metrics['f1'] ?? null,
                    'confusion_matrix' => $metrics['confusion_matrix'] ?? null,
                    'evaluation_labels' => $metrics['labels'] ?? null,
                    'summary_notes' => $result['summary_notes'] ?? 'Diproses dari model notebook lokal menggunakan TF-IDF + Multinomial Naive Bayes.',
                    'last_error_message' => null,
                ]);
            });

            return $batch->fresh(['reviews']);
        } catch (\Throwable $exception) {
            $this->markFailed($batch, $exception->getMessage());
            throw $exception;
        }
    }

    private function markFailed(ReviewBatch $batch, string $message): void
    {
        $batch->update([
            'status' => 'failed',
            'failed_at' => Carbon::now(),
            'last_error_message' => $message,
        ]);
    }

    private function config(string $key): string
    {
        return (string) config("sentiment.{$key}");
    }
}
