<?php

namespace App\Services;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class ExcelReviewImportService
{
    public function parse(string $filePath): array
    {
        $extension = strtolower((string) pathinfo($filePath, PATHINFO_EXTENSION));

        if (in_array($extension, ['xlsx', 'xls'], true) && ! class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive belum aktif. Untuk sementara, simpan file Excel Anda sebagai CSV lalu upload file .csv.');
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        if (count($rows) < 2) {
            throw new InvalidArgumentException('File Excel tidak berisi data ulasan.');
        }

        $headerRow = array_shift($rows);
        $headerMap = $this->mapHeaders($headerRow);

        if (! isset($headerMap['review_text'])) {
            throw new InvalidArgumentException('Kolom ulasan tidak ditemukan. Gunakan header seperti: ulasan, review, komentar, atau text.');
        }

        $parsed = [];
        $rowNumber = 2;

        foreach ($rows as $row) {
            $reviewText = trim((string) ($row[$headerMap['review_text']] ?? ''));

            if ($reviewText === '') {
                $rowNumber++;
                continue;
            }

            $parsed[] = [
                'reviewer_name' => trim((string) ($row[$headerMap['reviewer_name'] ?? ''] ?? 'Anonim')),
                'review_text' => $reviewText,
                'rating' => $this->normalizeRating($row[$headerMap['rating'] ?? ''] ?? null),
                'source' => isset($headerMap['source'])
                    ? trim((string) ($row[$headerMap['source']] ?? 'Upload Excel'))
                    : 'Upload Excel',
                'row_number' => $rowNumber,
            ];

            $rowNumber++;
        }

        if ($parsed === []) {
            throw new InvalidArgumentException('Tidak ada baris ulasan yang valid di file Excel.');
        }

        return $parsed;
    }

    private function mapHeaders(array $headerRow): array
    {
        $aliases = [
            'reviewer_name' => ['nama', 'name', 'reviewer', 'nama reviewer', 'nama pelanggan', 'pengguna', 'username'],
            'review_text' => ['ulasan', 'review', 'komentar', 'isi ulasan', 'text', 'teks'],
            'rating' => ['rating', 'rate', 'bintang', 'stars', 'nilai'],
            'source' => ['sumber', 'source', 'platform'],
        ];

        $map = [];

        foreach ($headerRow as $column => $value) {
            $normalized = strtolower(trim((string) $value));

            foreach ($aliases as $field => $possibleNames) {
                if (in_array($normalized, $possibleNames, true)) {
                    $map[$field] = $column;
                }
            }
        }

        return $map;
    }

    private function normalizeRating(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = str_replace(',', '.', (string) $value);

        if (! is_numeric($normalized)) {
            return null;
        }

        $rating = (float) $normalized;

        return max(0, min(5, $rating));
    }
}
