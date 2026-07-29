<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewBatch;
use App\Services\ExcelReviewImportService;
use App\Services\SentimentHeuristicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatasetController extends Controller
{
    public function store(Request $request, ExcelReviewImportService $importService, SentimentHeuristicService $sentimentService): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'dataset_file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
        ]);

        $file = $request->file('dataset_file');
        $storedPath = $file->store('datasets', 'local');
        $fullPath = storage_path('app/private/'.$storedPath);

        try {
            $rows = $importService->parse($fullPath);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('dataset')
                ->with('status', $exception->getMessage());
        }

        DB::transaction(function () use ($validated, $file, $storedPath, $rows, $sentimentService): void {
            $batch = ReviewBatch::create([
                'title' => $validated['title'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'original_filename' => $file->getClientOriginalName(),
                'stored_path' => $storedPath,
                'status' => 'uploaded',
                'total_reviews' => count($rows),
                'summary_notes' => 'Batch baru diunggah dan siap diproses dalam mode sentimen biner positif-negatif.',
            ]);

            $positive = 0;
            $negative = 0;
            $ratings = [];

            foreach ($rows as $row) {
                $prediction = $sentimentService->predict($row['review_text']);
                $label = $prediction['label'];

                if ($label === 'positive') {
                    $positive++;
                } else {
                    $negative++;
                }

                if ($row['rating'] !== null) {
                    $ratings[] = $row['rating'];
                }

                Review::create([
                    'batch_id' => $batch->id,
                    'reviewer_name' => $row['reviewer_name'],
                    'review_text' => $row['review_text'],
                    'rating' => $row['rating'],
                    'source' => $row['source'],
                    'row_number' => $row['row_number'],
                    'sentiment_label' => $label,
                    'confidence_score' => $prediction['confidence'],
                ]);
            }

            $batch->update([
                'positive_count' => $positive,
                'negative_count' => $negative,
                'neutral_count' => 0,
                'average_rating' => $ratings === [] ? null : round(array_sum($ratings) / count($ratings), 2),
            ]);
        });

        return redirect()
            ->route('dataset')
            ->with('status', 'File Excel berhasil diunggah. Data awal sudah dibaca dan siap diproses oleh sistem.');
    }
}
