<?php

namespace App\Http\Controllers;

use App\Models\PredictionLog;
use App\Models\Review;
use App\Models\ReviewBatch;
use App\Services\BatchInsightService;
use App\Services\PreprocessingPreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function __construct(
        private readonly BatchInsightService $batchInsightService,
        private readonly PreprocessingPreviewService $preprocessingPreviewService,
    ) {
    }

    public function home(): View
    {
        $latestBatch = ReviewBatch::latest()->with('reviews')->first();

        return view('pages.home', [
            'latestBatch' => $latestBatch,
            'totalBatches' => ReviewBatch::count(),
            'totalReviews' => Review::count(),
            'predictionCount' => PredictionLog::count(),
            'chartData' => $this->buildChartData($latestBatch),
            'recentReviews' => Review::latest()->take(4)->get(),
            'homeInsights' => $this->batchInsightService->build($latestBatch),
        ]);
    }

    public function dataset(Request $request): View
    {
        $batchQuery = ReviewBatch::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $keyword = trim((string) $request->string('keyword'));
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('title', 'like', "%{$keyword}%")
                        ->orWhere('original_filename', 'like', "%{$keyword}%");
                });
            });

        $selectedBatch = (clone $batchQuery)
            ->with(['reviews' => fn ($query) => $query->orderBy('row_number')->take(10)])
            ->when($request->integer('batch'), fn ($query, $batchId) => $query->whereKey($batchId))
            ->latest()
            ->first();

        return view('pages.dataset', [
            'latestBatch' => $selectedBatch,
            'selectedBatch' => $selectedBatch,
            'batches' => $batchQuery->withCount('reviews')->latest()->take(15)->get(),
            'filters' => [
                'status' => (string) $request->string('status'),
                'keyword' => (string) $request->string('keyword'),
            ],
        ]);
    }

    public function preprocessing(): View
    {
        return view('pages.preprocessing', [
            'preprocessing' => $this->preprocessingPreviewService->build(),
        ]);
    }

    public function results(Request $request): View
    {
        $selectedBatch = ReviewBatch::query()
            ->with(['reviews' => fn ($query) => $query->orderByDesc('created_at')->take(10)])
            ->when($request->integer('batch'), fn ($query, $batchId) => $query->whereKey($batchId))
            ->latest()
            ->first();

        return view('pages.results', [
            'latestBatch' => $selectedBatch,
            'selectedBatch' => $selectedBatch,
            'chartData' => $this->buildChartData($selectedBatch),
            'recentReviews' => $selectedBatch?->reviews ?? collect(),
            'batches' => ReviewBatch::latest()->take(10)->get(),
            'serviceInsights' => $this->batchInsightService->build($selectedBatch),
        ]);
    }

    public function prediction(): View
    {
        return view('pages.prediction', [
            'predictionResult' => session('prediction_result'),
            'recentPredictions' => PredictionLog::latest()->take(6)->get(),
        ]);
    }

    public function resultsSnapshot(ReviewBatch $batch): JsonResponse
    {
        $batch->load(['reviews' => fn ($query) => $query->orderByDesc('created_at')->take(10)]);

        return response()->json([
            'batch' => [
                'id' => $batch->id,
                'title' => $batch->title,
                'status' => $batch->status,
                'status_label' => $batch->statusLabel(),
                'status_badge_class' => $batch->statusBadgeClass(),
                'total_reviews' => $batch->total_reviews,
                'positive_count' => $batch->positive_count,
                'negative_count' => $batch->negative_count,
                'accuracy_score' => $batch->accuracy_score,
                'precision_score' => $batch->precision_score,
                'recall_score' => $batch->recall_score,
                'f1_score' => $batch->f1_score,
                'model_driver' => $batch->model_driver,
                'summary_notes' => $batch->summary_notes,
                'last_error_message' => $batch->last_error_message,
                'processed_at' => $batch->processed_at?->format('d M Y H:i'),
                'status_helper_text' => $batch->statusHelperText(),
                'confusion_matrix' => $batch->confusion_matrix,
                'evaluation_labels' => $batch->evaluation_labels,
            ],
            'chart' => $this->buildChartData($batch),
            'insights' => $this->batchInsightService->build($batch),
            'reviews' => $batch->reviews->map(fn (Review $review) => [
                'reviewer_name' => $review->reviewer_name,
                'review_text' => $review->review_text,
                'rating' => $review->rating,
                'confidence_score' => $review->confidence_score,
                'sentiment_label' => $review->normalizedSentimentLabel(),
                'sentiment_badge_class' => $review->sentimentBadgeClass(),
                'sentiment_display_label' => $review->sentimentDisplayLabel(),
            ])->values(),
        ]);
    }

    private function buildChartData(?ReviewBatch $batch): array
    {
        if (! $batch) {
            return [
                'positive' => 0,
                'negative' => 0,
                'positiveWidth' => 0,
                'negativeWidth' => 0,
            ];
        }

        $total = max(1, $batch->positive_count + $batch->negative_count);

        return [
            'positive' => $batch->positive_count,
            'negative' => $batch->negative_count,
            'positiveWidth' => round(($batch->positive_count / $total) * 100, 1),
            'negativeWidth' => round(($batch->negative_count / $total) * 100, 1),
        ];
    }
}
