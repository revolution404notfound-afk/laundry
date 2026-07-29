<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionLog extends Model
{
    protected $fillable = [
        'input_text',
        'predicted_label',
        'confidence_score',
        'driver',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'confidence_score' => 'float',
        ];
    }

    public function normalizedPredictedLabel(): string
    {
        return in_array(strtolower((string) $this->predicted_label), ['positive', 'positif'], true)
            ? 'positive'
            : 'negative';
    }

    public function predictedBadgeClass(): string
    {
        return $this->normalizedPredictedLabel();
    }

    public function predictedDisplayLabel(): string
    {
        return ucfirst($this->normalizedPredictedLabel());
    }
}
