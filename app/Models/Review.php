<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'batch_id',
        'reviewer_name',
        'review_text',
        'rating',
        'sentiment_label',
        'confidence_score',
        'source',
        'row_number',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'float',
            'confidence_score' => 'float',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ReviewBatch::class, 'batch_id');
    }

    public function normalizedSentimentLabel(): ?string
    {
        if ($this->sentiment_label === null || $this->sentiment_label === '') {
            return null;
        }

        return in_array(strtolower((string) $this->sentiment_label), ['positive', 'positif'], true)
            ? 'positive'
            : 'negative';
    }

    public function sentimentBadgeClass(): string
    {
        return $this->normalizedSentimentLabel() ?? 'warning';
    }

    public function sentimentDisplayLabel(): string
    {
        return match ($this->normalizedSentimentLabel()) {
            'positive' => 'Positive',
            'negative' => 'Negative',
            default => 'Belum Diproses',
        };
    }
}
