<?php

namespace App\Http\Controllers;

use App\Models\PredictionLog;
use App\Services\SentimentPredictionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PredictionController extends Controller
{
    public function store(Request $request, SentimentPredictionService $sentimentPredictionService): RedirectResponse
    {
        $validated = $request->validate([
            'review' => ['required', 'string', 'min:3'],
        ]);

        $result = $sentimentPredictionService->predict($validated['review']);
        $label = in_array(strtolower((string) $result['label']), ['positive', 'positif'], true) ? 'positive' : 'negative';

        PredictionLog::create([
            'input_text' => $validated['review'],
            'predicted_label' => $label,
            'confidence_score' => $result['confidence'],
            'driver' => $result['driver'],
            'explanation' => $result['explanation'],
        ]);

        return redirect()
            ->route('prediction')
            ->with('prediction_result', [
                'input' => $validated['review'],
                'label' => $label,
                'confidence' => $result['confidence'],
                'driver' => $result['driver'],
                'explanation' => $result['explanation'],
                'highlights' => $result['highlights'] ?? [],
                'highlighted_html' => $result['highlighted_html'] ?? e($validated['review']),
                'cleaned_text' => $result['cleaned_text'] ?? null,
            ]);
    }
}
