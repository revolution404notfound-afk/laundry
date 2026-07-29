<?php

namespace App\Services;

class SentimentPredictionService
{
    public function __construct(
        private readonly NotebookModelPredictionService $notebookModelPredictionService,
        private readonly SentimentHeuristicService $sentimentHeuristicService,
        private readonly SentimentExplainService $sentimentExplainService,
    ) {
    }

    public function predict(string $text): array
    {
        $modelResult = $this->notebookModelPredictionService->safePredict($text);

        if ($modelResult !== null) {
            return $this->withExplanation($text, $modelResult);
        }

        return $this->withExplanation($text, $this->sentimentHeuristicService->predict($text));
    }

    private function withExplanation(string $text, array $result): array
    {
        $label = in_array(strtolower((string) ($result['label'] ?? 'negative')), ['positive', 'positif'], true)
            ? 'positive'
            : 'negative';

        return array_merge($result, [
            'label' => $label,
        ], $this->sentimentExplainService->explain($text, $label));
    }
}
