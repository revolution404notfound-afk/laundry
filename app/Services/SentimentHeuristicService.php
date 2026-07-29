<?php

namespace App\Services;

class SentimentHeuristicService
{
    private array $positiveWords = [
        'ramah', 'baik', 'cepat', 'nyaman', 'bersih', 'bagus', 'membantu', 'jelas', 'sopan', 'memuaskan',
    ];

    private array $negativeWords = [
        'lama', 'buruk', 'lambat', 'kecewa', 'marah', 'antri', 'antrean', 'penuh', 'mahal', 'kurang',
    ];

    private array $negationWords = [
        'tidak', 'tak', 'kurang', 'belum', 'bukan',
    ];

    public function predict(string $text): array
    {
        $normalized = strtolower($text);
        $tokens = $this->tokenize($normalized);
        $positiveHits = 0;
        $negativeHits = 0;

        foreach ($tokens as $index => $token) {
            if (in_array($token, $this->positiveWords, true)) {
                if ($this->isNegated($tokens, $index)) {
                    $negativeHits++;
                } else {
                    $positiveHits++;
                }
            }

            if (in_array($token, $this->negativeWords, true)) {
                if ($this->isNegated($tokens, $index)) {
                    $positiveHits++;
                } else {
                    $negativeHits++;
                }
            }
        }

        $label = 'negative';
        $explanation = 'Mode biner aktif, sehingga teks tanpa indikator dominan diarahkan ke sentimen negatif.';

        if ($positiveHits > $negativeHits) {
            $label = 'positive';
            $explanation = 'Teks mengandung lebih banyak kata bernada apresiatif.';
        } elseif ($negativeHits > $positiveHits) {
            $label = 'negative';
            $explanation = 'Teks mengandung lebih banyak kata bernada keluhan.';
        } elseif ($positiveHits > 0 || $negativeHits > 0) {
            $explanation = 'Jumlah kata positif dan negatif seimbang, sehingga mode biner memilih label negatif sebagai keputusan konservatif.';
        }

        $totalHits = max(1, $positiveHits + $negativeHits);
        $confidence = round(max($positiveHits, $negativeHits, 1) / $totalHits, 2);

        return [
            'label' => $label,
            'confidence' => $confidence,
            'driver' => 'heuristic-fallback',
            'explanation' => $explanation,
        ];
    }

    private function tokenize(string $text): array
    {
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $parts = preg_split('/\s+/u', trim($cleaned)) ?: [];

        return array_values(array_filter($parts, static fn ($part) => $part !== ''));
    }

    private function isNegated(array $tokens, int $index): bool
    {
        $previous = $tokens[$index - 1] ?? null;

        return $previous !== null && in_array($previous, $this->negationWords, true);
    }
}
