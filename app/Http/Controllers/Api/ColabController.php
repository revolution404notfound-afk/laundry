<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ReviewBatch;
use App\Services\SentimentPredictionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ColabController extends Controller
{
    private const LABEL_MAP = [
        'positive' => 'positive',
        'negative' => 'negative',
        'positif' => 'positive',
        'negatif' => 'negative',
        'neutral' => 'negative',
        'netral' => 'negative',
    ];

    public function dataset(ReviewBatch $batch, Request $request): JsonResponse
    {
        $this->ensureToken($request);

        return response()->json([
            'batch' => [
                'id' => $batch->id,
                'title' => $batch->title,
                'status' => $batch->status,
                'total_reviews' => $batch->total_reviews,
            ],
            'reviews' => $batch->reviews()
                ->orderBy('row_number')
                ->get()
                ->map(fn ($review) => [
                    'id' => $review->id,
                    'name' => $review->reviewer_name,
                    'text' => $review->review_text,
                    'stars' => $review->rating,
                    'source' => $review->source,
                    'row_number' => $review->row_number,
                ]),
        ]);
    }

    public function batches(Request $request): JsonResponse
    {
        $this->ensureToken($request);

        return response()->json([
            'batches' => ReviewBatch::query()
                ->withCount('reviews')
                ->latest()
                ->get(['id', 'title', 'status', 'total_reviews', 'processed_at']),
        ]);
    }

    public function storeResults(ReviewBatch $batch, Request $request): JsonResponse
    {
        $this->ensureToken($request);

        $validated = $request->validate([
            'summary.positive' => ['nullable', 'integer', 'min:0'],
            'summary.negative' => ['nullable', 'integer', 'min:0'],
            'summary.notes' => ['nullable', 'string'],
            'metrics.accuracy' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'metrics.precision' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'metrics.recall' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'metrics.f1' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'metrics.labels' => ['nullable', 'array'],
            'metrics.confusion_matrix' => ['nullable', 'array'],
            'driver' => ['nullable', 'string'],
            'reviews' => ['nullable', 'array'],
            'reviews.*.id' => ['required_with:reviews', 'integer', 'exists:reviews,id'],
            'reviews.*.sentiment_label' => ['required_with:reviews', 'string'],
            'reviews.*.confidence_score' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($batch, $validated) {
            foreach ($validated['reviews'] ?? [] as $reviewPayload) {
                $normalizedLabel = $this->normalizeLabel($reviewPayload['sentiment_label']);

                Review::where('batch_id', $batch->id)
                    ->where('id', $reviewPayload['id'])
                    ->update([
                        'sentiment_label' => $normalizedLabel,
                        'confidence_score' => $reviewPayload['confidence_score'] ?? null,
                    ]);
            }
        });

        $summary = $validated['summary'] ?? [];
        $metrics = $validated['metrics'] ?? [];

        if (($validated['reviews'] ?? null) !== null) {
            $positive = $batch->reviews()->where('sentiment_label', 'positive')->count();
            $negative = $batch->reviews()->where('sentiment_label', 'negative')->count();
        } else {
            $positive = $summary['positive'] ?? $batch->positive_count;
            $negative = ($summary['negative'] ?? $batch->negative_count) + ($summary['neutral'] ?? 0);
        }

        $batch->update([
            'status' => 'processed',
            'positive_count' => $positive,
            'negative_count' => $negative,
            'neutral_count' => 0,
            'model_driver' => $validated['driver'] ?? $batch->model_driver,
            'accuracy_score' => $metrics['accuracy'] ?? $batch->accuracy_score,
            'precision_score' => $metrics['precision'] ?? $batch->precision_score,
            'recall_score' => $metrics['recall'] ?? $batch->recall_score,
            'f1_score' => $metrics['f1'] ?? $batch->f1_score,
            'confusion_matrix' => $this->normalizeConfusionMatrix($metrics['confusion_matrix'] ?? $batch->confusion_matrix, $metrics['labels'] ?? $batch->evaluation_labels),
            'evaluation_labels' => $this->normalizeEvaluationLabels($metrics['labels'] ?? $batch->evaluation_labels),
            'summary_notes' => $summary['notes'] ?? $batch->summary_notes,
            'processed_at' => Carbon::now(),
            'failed_at' => null,
            'last_error_message' => null,
        ]);

        return response()->json([
            'message' => 'Hasil analisis berhasil disimpan.',
            'batch_id' => $batch->id,
        ]);
    }

    public function predict(Request $request, SentimentPredictionService $sentimentPredictionService): JsonResponse
    {
        $this->ensureToken($request);

        $validated = $request->validate([
            'text' => ['required', 'string', 'min:3'],
        ]);

        return response()->json($sentimentPredictionService->predict($validated['text']));
    }

    private function ensureToken(Request $request): void
    {
        $provided = $request->header('X-Colab-Token');
        $expected = env('COLAB_SHARED_TOKEN', 'skripsweet-colab-token');

        abort_unless($provided && hash_equals($expected, $provided), 401, 'Token integrasi tidak valid.');
    }

    private function normalizeLabel(string $label): string
    {
        $normalized = strtolower(trim($label));

        abort_unless(isset(self::LABEL_MAP[$normalized]), 422, 'Label sentimen tidak valid.');

        return self::LABEL_MAP[$normalized];
    }

    private function normalizeEvaluationLabels(?array $labels): ?array
    {
        if (! is_array($labels) || $labels === []) {
            return ['positive', 'negative'];
        }

        $normalized = [];
        foreach ($labels as $label) {
            $mapped = self::LABEL_MAP[strtolower((string) $label)] ?? null;
            if ($mapped !== null && ! in_array($mapped, $normalized, true)) {
                $normalized[] = $mapped;
            }
        }

        return $normalized === [] ? ['positive', 'negative'] : $normalized;
    }

    private function normalizeConfusionMatrix(mixed $matrix, ?array $labels): ?array
    {
        if (! is_array($matrix) || ! is_array($labels) || $matrix === [] || $labels === []) {
            return $matrix;
        }

        $binaryLabels = ['positive', 'negative'];
        $folded = [
            [0, 0],
            [0, 0],
        ];

        foreach ($matrix as $rowIndex => $row) {
            $actualLabel = self::LABEL_MAP[strtolower((string) ($labels[$rowIndex] ?? ''))] ?? null;
            if ($actualLabel === null || ! is_array($row)) {
                continue;
            }

            foreach ($row as $columnIndex => $value) {
                $predictedLabel = self::LABEL_MAP[strtolower((string) ($labels[$columnIndex] ?? ''))] ?? null;
                if ($predictedLabel === null) {
                    continue;
                }

                $actualBinaryIndex = array_search($actualLabel, $binaryLabels, true);
                $predictedBinaryIndex = array_search($predictedLabel, $binaryLabels, true);

                if ($actualBinaryIndex === false || $predictedBinaryIndex === false) {
                    continue;
                }

                $folded[$actualBinaryIndex][$predictedBinaryIndex] += (int) $value;
            }
        }

        return $folded;
    }
}
