<?php

namespace App\Services;

class SentimentExplainService
{
    private array $fallbackPositive = [
        'ramah', 'baik', 'cepat', 'nyaman', 'bersih', 'bagus', 'membantu', 'jelas', 'sopan', 'memuaskan',
    ];

    private array $fallbackNegative = [
        'lama', 'buruk', 'lambat', 'kecewa', 'marah', 'antri', 'antrean', 'antrian', 'penuh', 'mahal', 'kurang',
    ];

    private array $negationWords = [
        'tidak', 'tak', 'kurang', 'belum', 'bukan',
    ];

    public function explain(string $text, string $label): array
    {
        $positiveWords = $this->loadLexicon((string) config('sentiment.positive_words_path'), $this->fallbackPositive);
        $negativeWords = $this->loadLexicon((string) config('sentiment.negative_words_path'), $this->fallbackNegative);
        $normalized = mb_strtolower($text);
        $tokens = $this->tokenize($normalized);
        $highlights = [];

        foreach ($tokens as $index => $token) {
            $effect = null;
            $display = $token;

            if (in_array($token, $positiveWords, true)) {
                $effect = $this->isNegated($tokens, $index) ? 'negative' : 'positive';
                if ($this->isNegated($tokens, $index)) {
                    $display = ($tokens[$index - 1] ?? '').' '.$token;
                }
            } elseif (in_array($token, $negativeWords, true)) {
                $effect = $this->isNegated($tokens, $index) ? 'positive' : 'negative';
                if ($this->isNegated($tokens, $index)) {
                    $display = ($tokens[$index - 1] ?? '').' '.$token;
                }
            }

            if ($effect !== null) {
                $highlights[$display] = [
                    'text' => $display,
                    'effect' => $effect,
                    'weight' => $effect === $label ? 'mendukung hasil' : 'perlu perhatian',
                ];
            }
        }

        $highlightedHtml = e($text);

        foreach ($highlights as $item) {
            $pattern = '/\b'.preg_quote($item['text'], '/').'\b/ui';
            $replacement = '<mark class="sentiment-mark sentiment-mark--'.$item['effect'].'">'.$item['text'].'</mark>';
            $highlightedHtml = preg_replace($pattern, $replacement, $highlightedHtml, 1) ?? $highlightedHtml;
        }

        return [
            'highlights' => array_values($highlights),
            'highlighted_html' => $highlightedHtml,
        ];
    }

    private function loadLexicon(string $path, array $fallback): array
    {
        if (! is_file($path)) {
            return $fallback;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $words = array_values(array_filter(array_map(
            fn ($line) => trim((string) $line),
            is_array($lines) ? $lines : []
        )));

        return $words === [] ? $fallback : $words;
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
