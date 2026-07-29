<?php

namespace App\Http\Controllers;

use App\Models\ReviewBatch;
use App\Services\BatchLocalModelProcessingService;
use App\Services\BatchInsightService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BatchActionController extends Controller
{
    public function __construct(
        private readonly BatchInsightService $batchInsightService,
    ) {
    }

    public function processLocal(ReviewBatch $batch, BatchLocalModelProcessingService $batchLocalModelProcessingService)
    {
        try {
            $batchLocalModelProcessingService->process($batch);

            return redirect()
                ->route('results', ['batch' => $batch->id])
                ->with('status', "Batch {$batch->title} berhasil diproses dengan model lokal.");
        } catch (\Throwable $exception) {
            return redirect()
                ->route('dataset', ['batch' => $batch->id])
                ->with('status', "Proses batch gagal: {$exception->getMessage()}");
        }
    }

    public function clearResults(ReviewBatch $batch)
    {
        DB::transaction(function () use ($batch): void {
            $batch->reviews()->update([
                'sentiment_label' => null,
                'confidence_score' => null,
            ]);

            $batch->update([
                'status' => 'uploaded',
                'positive_count' => 0,
                'negative_count' => 0,
                'neutral_count' => 0,
                'processing_started_at' => null,
                'processed_at' => null,
                'failed_at' => null,
                'model_driver' => null,
                'accuracy_score' => null,
                'precision_score' => null,
                'recall_score' => null,
                'f1_score' => null,
                'confusion_matrix' => null,
                'evaluation_labels' => null,
                'summary_notes' => 'Hasil batch dibersihkan. Dataset tetap tersimpan dan siap diproses ulang.',
                'last_error_message' => null,
            ]);
        });

        return redirect()
            ->route('results', ['batch' => $batch->id])
            ->with('status', "Hasil batch {$batch->title} berhasil dibersihkan.");
    }

    public function exportExcel(ReviewBatch $batch): StreamedResponse
    {
        $batch->load('reviews');
        $insights = $this->batchInsightService->build($batch);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Sentimen');

        $sheet->fromArray([
            ['LAPORAN ANALISIS SENTIMEN RSUD IBNU SINA GRESIK'],
            [],
            ['Judul Batch', $batch->title],
            ['Status', $batch->statusLabel()],
            ['Keterangan Status', $batch->statusHelperText()],
            ['Driver Model', $batch->model_driver ?? '-'],
            ['Accuracy', $batch->accuracy_score ?? '-'],
            ['Precision', $batch->precision_score ?? '-'],
            ['Recall', $batch->recall_score ?? '-'],
            ['F1 Score', $batch->f1_score ?? '-'],
            ['Positif', $batch->positive_count],
            ['Negatif', $batch->negative_count],
            ['Kondisi Layanan', $insights['executive']['condition']],
            ['Fokus Mendesak', $insights['executive']['urgent_focus']],
            ['Kekuatan Utama', $insights['executive']['strength_focus']],
            ['Tren Waktu', $insights['trend']['summary']],
            ['Simulasi Dampak', $insights['impactSimulation']['headline']],
            ['Alert Dini', implode(' || ', array_map(fn (array $item) => "{$item['title']}: {$item['action']}", $insights['alerts'])) ?: '-'],
            [],
            ['Tema Perbaikan Utama', implode(' | ', array_map(fn (array $item) => "{$item['theme']} ({$item['count']})", $insights['improvements'])) ?: '-'],
            ['Tema Apresiasi Utama', implode(' | ', array_map(fn (array $item) => "{$item['theme']} ({$item['count']})", $insights['appreciations'])) ?: '-'],
            ['Peta Prioritas', implode(' || ', array_map(fn (array $item) => "{$item['theme']} - {$item['priority']} ({$item['frequency']}/{$item['impact']})", $insights['priorityMatrix'])) ?: '-'],
            ['Rekomendasi Tindakan', implode(' || ', array_map(fn (array $item) => "{$item['theme']}: {$item['action']}", $insights['recommendations'])) ?: '-'],
            [],
            ['No', 'Nama', 'Ulasan', 'Rating', 'Sentimen', 'Confidence', 'Sumber'],
        ], null, 'A1');

        $row = 24;
        foreach ($batch->reviews as $review) {
            $sheet->fromArray([[
                $review->row_number ?? $review->id,
                $review->reviewer_name,
                $review->review_text,
                $review->rating,
                $review->sentiment_label,
                $review->confidence_score,
                $review->source,
            ]], null, "A{$row}");
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'laporan-sentimen-batch-'.$batch->id.'.xlsx';

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportCsv(ReviewBatch $batch): StreamedResponse
    {
        $batch->load('reviews');

        return response()->streamDownload(function () use ($batch): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Batch', $batch->title]);
            fputcsv($handle, ['Status', $batch->statusLabel()]);
            fputcsv($handle, ['Driver Model', $batch->model_driver ?? '-']);
            fputcsv($handle, ['Accuracy', $batch->accuracy_score ?? '-']);
            fputcsv($handle, ['Precision', $batch->precision_score ?? '-']);
            fputcsv($handle, ['Recall', $batch->recall_score ?? '-']);
            fputcsv($handle, ['F1 Score', $batch->f1_score ?? '-']);
            fputcsv($handle, []);
            fputcsv($handle, ['No', 'Nama', 'Ulasan', 'Rating', 'Sentimen', 'Confidence', 'Sumber']);

            foreach ($batch->reviews as $review) {
                fputcsv($handle, [
                    $review->row_number ?? $review->id,
                    $review->reviewer_name,
                    $review->review_text,
                    $review->rating,
                    $review->sentiment_label,
                    $review->confidence_score,
                    $review->source,
                ]);
            }

            fclose($handle);
        }, 'hasil-sentimen-batch-'.$batch->id.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportReport(ReviewBatch $batch)
    {
        $batch->load(['reviews' => fn ($query) => $query->orderByDesc('created_at')->take(10)]);

        return response()->view('pages.report', [
            'batch' => $batch,
            'serviceInsights' => $this->batchInsightService->build($batch),
        ])->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function exportPdf(ReviewBatch $batch)
    {
        $batch->load(['reviews' => fn ($query) => $query->orderByDesc('created_at')->take(10)]);
        $serviceInsights = $this->batchInsightService->build($batch);

        $pdf = Pdf::loadView('pages.report-pdf', [
            'batch' => $batch,
            'serviceInsights' => $serviceInsights,
        ])->setPaper('a4');

        return $pdf->download('laporan-sentimen-batch-'.$batch->id.'.pdf');
    }
}
