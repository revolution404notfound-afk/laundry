<?php

namespace App\Services;

class PreprocessingPreviewService
{
    public function build(): array
    {
        $slangMap = $this->readJsonMap((string) config('sentiment.slang_path'));
        $stopwords = $this->readLineList((string) config('sentiment.stopwords_path'));
        $positiveWords = $this->readLineList((string) config('sentiment.positive_words_path'));
        $negativeWords = $this->readLineList((string) config('sentiment.negative_words_path'));

        $original = 'Pelayanannya ramah, tapi antrean obatnya sangat lama sekali dan informasi pendaftaran kurang jelas.';
        $caseFolded = mb_strtolower($original);
        $tokenized = $this->tokenize($caseFolded);
        $normalized = array_map(fn (string $token) => $slangMap[$token] ?? $token, $tokenized);
        $stopwordRemoved = array_values(array_filter($normalized, fn (string $token) => ! in_array($token, $stopwords, true)));
        $stemmed = array_map([$this, 'stemToken'], $stopwordRemoved);

        return [
            'assetCounts' => [
                'slang' => count($slangMap),
                'stopwords' => count($stopwords),
                'positive' => count($positiveWords),
                'negative' => count($negativeWords),
            ],
            'samples' => [
                'slang' => array_slice(array_map(
                    fn (string $key, string $value) => ['from' => $key, 'to' => $value],
                    array_keys($slangMap),
                    array_values($slangMap)
                ), 0, 6),
                'stopwords' => array_slice($stopwords, 0, 8),
                'positive' => array_slice($positiveWords, 0, 8),
                'negative' => array_slice($negativeWords, 0, 8),
            ],
            'example' => [
                'original' => $original,
                'caseFolded' => $caseFolded,
                'tokenized' => $tokenized,
                'normalized' => $normalized,
                'stopwordRemoved' => $stopwordRemoved,
                'stemmed' => $stemmed,
                'counts' => [
                    'original' => count($tokenized),
                    'normalized' => count($normalized),
                    'stopwordRemoved' => count($stopwordRemoved),
                    'stemmed' => count($stemmed),
                ],
            ],
        ];
    }

    private function readJsonMap(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_filter($decoded, fn ($value) => is_string($value)) : [];
    }

    private function readLineList(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return array_values(array_filter(array_map(
            fn ($line) => trim((string) $line),
            is_array($lines) ? $lines : []
        )));
    }

    private function tokenize(string $text): array
    {
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $parts = preg_split('/\s+/u', trim($cleaned)) ?: [];

        return array_values(array_filter($parts, static fn ($part) => $part !== ''));
    }

    private function stemToken(string $token): string
    {
        foreach (['nya', 'lah', 'kah', 'pun', 'ku', 'mu'] as $suffix) {
            if (str_ends_with($token, $suffix) && strlen($token) > strlen($suffix) + 2) {
                $token = substr($token, 0, -strlen($suffix));
                break;
            }
        }

        foreach (['meng', 'men', 'mem', 'me', 'ber', 'be', 'per', 'pe', 'di', 'ke', 'se', 'ter'] as $prefix) {
            if (str_starts_with($token, $prefix) && strlen($token) > strlen($prefix) + 2) {
                $token = substr($token, strlen($prefix));
                break;
            }
        }

        return $token;
    }
}
