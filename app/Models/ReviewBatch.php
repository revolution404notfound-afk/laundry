<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReviewBatch extends Model
{
    protected $fillable = [
        'title',
        'original_filename',
        'stored_path',
        'status',
        'total_reviews',
        'positive_count',
        'negative_count',
        'neutral_count',
        'average_rating',
        'colab_job_id',
        'processing_started_at',
        'processed_at',
        'failed_at',
        'model_driver',
        'accuracy_score',
        'precision_score',
        'recall_score',
        'f1_score',
        'confusion_matrix',
        'evaluation_labels',
        'summary_notes',
        'last_error_message',
    ];

    protected function casts(): array
    {
        return [
            'processing_started_at' => 'datetime',
            'processed_at' => 'datetime',
            'failed_at' => 'datetime',
            'average_rating' => 'float',
            'accuracy_score' => 'float',
            'precision_score' => 'float',
            'recall_score' => 'float',
            'f1_score' => 'float',
            'confusion_matrix' => 'array',
            'evaluation_labels' => 'array',
        ];
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'batch_id');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'processed' => 'positive',
            'failed' => 'negative',
            'processing' => 'processing',
            default => 'uploaded',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'uploaded' => 'Siap Diproses',
            'processing' => 'Sedang Diproses',
            'processed' => 'Selesai Diproses',
            'failed' => 'Gagal Diproses',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusHelperText(): string
    {
        return match ($this->status) {
            'uploaded' => 'Dataset sudah tersimpan dan menunggu proses model.',
            'processing' => 'Batch sedang dihitung oleh model lokal atau notebook.',
            'processed' => 'Hasil sentimen dan metrik evaluasi sudah siap dibaca.',
            'failed' => 'Proses batch gagal dan perlu dicek ulang.',
            default => 'Status batch belum dikenali.',
        };
    }
}
