<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class NotebookModelPredictionService
{
    public function isAvailable(): bool
    {
        return file_exists($this->config('predict_script'))
            && file_exists($this->config('model_path'))
            && file_exists($this->config('vectorizer_path'));
    }

    public function predict(string $text): array
    {
        if (! $this->isAvailable()) {
            throw new RuntimeException('Model notebook lokal belum tersedia.');
        }

        $process = new Process([
            $this->config('python_binary'),
            $this->config('predict_script'),
        ], base_path());

        $process->setTimeout(20);
        $process->setInput(json_encode([
            'text' => $text,
            'model_path' => $this->config('model_path'),
            'vectorizer_path' => $this->config('vectorizer_path'),
            'slang_path' => $this->config('slang_path'),
            'stopwords_path' => $this->config('stopwords_path'),
            'positive_words_path' => $this->config('positive_words_path'),
            'negative_words_path' => $this->config('negative_words_path'),
        ], JSON_THROW_ON_ERROR));

        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $payload = json_decode($process->getOutput(), true);

        if (! is_array($payload) || ! isset($payload['label'])) {
            throw new RuntimeException('Output model notebook tidak valid.');
        }

        return [
            'label' => $payload['label'],
            'confidence' => (float) ($payload['confidence'] ?? 0),
            'driver' => (string) ($payload['driver'] ?? 'notebook-mnb-local'),
            'explanation' => (string) ($payload['explanation'] ?? 'Prediksi memakai model notebook lokal.'),
            'cleaned_text' => (string) ($payload['cleaned_text'] ?? ''),
            'probabilities' => is_array($payload['probabilities'] ?? null) ? $payload['probabilities'] : [],
        ];
    }

    public function safePredict(string $text): ?array
    {
        try {
            return $this->predict($text);
        } catch (\Throwable $exception) {
            Log::warning('Notebook model prediction fallback triggered.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function config(string $key): string
    {
        return (string) config("sentiment.{$key}");
    }
}
