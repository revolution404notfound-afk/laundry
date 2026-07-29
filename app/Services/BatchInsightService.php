<?php

namespace App\Services;

use App\Models\Review;
use App\Models\ReviewBatch;
use Illuminate\Support\Collection;

class BatchInsightService
{
    public function build(?ReviewBatch $batch): array
    {
        if (! $batch) {
            return $this->emptyPayload();
        }

        $reviews = $batch->reviews()->get(['review_text', 'sentiment_label', 'rating', 'created_at']);
        $negativeThemes = $this->negativeThemeMap();
        $positiveThemes = $this->positiveThemeMap();

        $improvements = $this->rankThemes($reviews, 'negative', $negativeThemes);
        $appreciations = $this->rankThemes($reviews, 'positive', $positiveThemes);
        $priorityMatrix = $this->buildPriorityMatrix($improvements);
        $trend = $this->buildTrend($batch);
        $alerts = $this->buildAlerts($batch, $trend, $improvements);
        $executive = $this->buildExecutiveSummary($batch, $improvements, $appreciations, $alerts);
        $managerialSummary = $this->buildManagerialSummary($batch, $improvements, $appreciations, $trend);
        $recommendations = $this->buildRecommendations($improvements, $appreciations);
        $impactSimulation = $this->buildImpactSimulation($batch, $improvements);

        return [
            'improvements' => $improvements,
            'appreciations' => $appreciations,
            'recommendations' => $recommendations,
            'negativeSummary' => 'Masalah utama disusun dari tema yang paling sering muncul pada ulasan negatif batch ini.',
            'positiveSummary' => 'Aspek yang paling diapresiasi diambil dari tema dominan pada ulasan positif batch ini.',
            'executive' => $executive,
            'priorityMatrix' => $priorityMatrix,
            'managerialSummary' => $managerialSummary,
            'trend' => $trend,
            'impactSimulation' => $impactSimulation,
            'alerts' => $alerts,
        ];
    }

    private function emptyPayload(): array
    {
        return [
            'improvements' => [],
            'appreciations' => [],
            'recommendations' => [],
            'negativeSummary' => 'Belum ada batch terpilih untuk dianalisis.',
            'positiveSummary' => 'Belum ada batch terpilih untuk dianalisis.',
            'executive' => [
                'condition' => 'Belum ada batch',
                'condition_label' => 'Menunggu Data',
                'headline' => 'Unggah dan proses batch untuk melihat kondisi layanan secara ringkas.',
                'urgent_focus' => 'Belum ada fokus prioritas.',
                'strength_focus' => 'Belum ada kekuatan layanan yang terdeteksi.',
                'next_action' => 'Mulai dari upload dataset dan proses batch terbaru.',
            ],
            'priorityMatrix' => [],
            'managerialSummary' => [
                'overview' => 'Belum ada batch terpilih.',
                'service_focus' => 'Insight operasional akan muncul setelah hasil diproses.',
                'follow_up' => 'Sistem akan menyusun tindak lanjut dari pola ulasan yang masuk.',
            ],
            'trend' => [
                'points' => [],
                'summary' => 'Belum ada riwayat batch yang cukup untuk membentuk tren.',
                'direction' => 'stable',
            ],
            'impactSimulation' => [
                'headline' => 'Simulasi dampak belum tersedia.',
                'before_negative_share' => 0,
                'after_negative_share' => 0,
                'estimated_reviews_recovered' => 0,
            ],
            'alerts' => [],
        ];
    }

    private function negativeThemeMap(): array
    {
        return [
            'antrian' => ['antri', 'antrean', 'antrian', 'menunggu', 'lama', 'lambat'],
            'pelayanan' => ['pelayanan', 'petugas', 'admin', 'staff', 'perawat'],
            'farmasi' => ['obat', 'farmasi', 'apotik', 'resep'],
            'fasilitas' => ['ruang', 'kursi', 'toilet', 'parkir', 'fasilitas', 'bersih'],
            'komunikasi' => ['informasi', 'penjelasan', 'komunikasi', 'respon'],
        ];
    }

    private function positiveThemeMap(): array
    {
        return [
            'keramahan petugas' => ['ramah', 'baik', 'sopan', 'membantu'],
            'kecepatan layanan' => ['cepat', 'sigap', 'responsif'],
            'dokter dan tenaga medis' => ['dokter', 'perawat', 'medis'],
            'kenyamanan fasilitas' => ['nyaman', 'bersih', 'rapi'],
            'kejelasan informasi' => ['jelas', 'terarah', 'informatif'],
        ];
    }

    private function rankThemes(Collection $reviews, string $label, array $themeMap): array
    {
        $filteredReviews = $reviews->filter(fn (Review $review) => $review->normalizedSentimentLabel() === $label);
        $themeCounts = [];

        foreach ($themeMap as $theme => $keywords) {
            $count = 0;

            foreach ($filteredReviews as $review) {
                $text = strtolower((string) $review->review_text);
                foreach ($keywords as $keyword) {
                    if (str_contains($text, $keyword)) {
                        $count++;
                        break;
                    }
                }
            }

            if ($count > 0) {
                $share = $filteredReviews->count() > 0 ? round(($count / $filteredReviews->count()) * 100, 1) : 0;
                $themeCounts[] = [
                    'theme' => ucfirst($theme),
                    'count' => $count,
                    'share' => $share,
                    'impact' => $this->impactScore($theme, $share),
                ];
            }
        }

        usort($themeCounts, fn (array $left, array $right) => $right['count'] <=> $left['count']);

        return array_slice($themeCounts, 0, 3);
    }

    private function impactScore(string $theme, float $share): int
    {
        $base = match (strtolower($theme)) {
            'antrian', 'farmasi' => 5,
            'pelayanan', 'komunikasi' => 4,
            default => 3,
        };

        return min(5, max($base, (int) ceil($share / 20)));
    }

    private function buildRecommendations(array $improvements, array $appreciations): array
    {
        $recommendationMap = [
            'Antrian' => 'Evaluasi alur antrean, tambah loket aktif pada jam sibuk, dan tampilkan estimasi waktu tunggu agar pasien lebih terinformasi.',
            'Pelayanan' => 'Lakukan refresh service excellence untuk petugas front office dan perawat agar konsistensi pelayanan tetap terjaga.',
            'Farmasi' => 'Percepat alur farmasi dengan pemisahan antrean resep sederhana dan resep kompleks serta pemantauan stok obat harian.',
            'Fasilitas' => 'Prioritaskan pembenahan area tunggu, kebersihan toilet, dan kenyamanan ruang pelayanan yang paling sering disebut pasien.',
            'Komunikasi' => 'Perkuat standar komunikasi petugas agar informasi alur layanan, jadwal, dan penjelasan tindakan lebih mudah dipahami pasien.',
            'Keramahan petugas' => 'Pertahankan budaya layanan ramah sebagai kekuatan utama RSUD dan jadikan sebagai standar onboarding petugas baru.',
            'Kecepatan layanan' => 'Jaga kecepatan layanan pada unit yang sudah baik dan dokumentasikan praktik kerjanya untuk direplikasi ke unit lain.',
            'Dokter dan tenaga medis' => 'Pertahankan kualitas interaksi tenaga medis melalui supervisi mutu layanan dan umpan balik pasien secara berkala.',
            'Kenyamanan fasilitas' => 'Rawat fasilitas yang sudah diapresiasi pasien agar tetap menjadi keunggulan kompetitif RSUD.',
            'Kejelasan informasi' => 'Jadikan pola komunikasi yang jelas sebagai standar pada semua titik layanan, terutama pendaftaran dan farmasi.',
        ];

        $recommendations = [];

        foreach (array_merge($improvements, $appreciations) as $item) {
            $theme = $item['theme'];
            if (isset($recommendationMap[$theme]) && ! isset($recommendations[$theme])) {
                $recommendations[$theme] = [
                    'theme' => $theme,
                    'action' => $recommendationMap[$theme],
                ];
            }
        }

        return array_values($recommendations);
    }

    private function buildExecutiveSummary(ReviewBatch $batch, array $improvements, array $appreciations, array $alerts): array
    {
        $negativeShare = $this->negativeShare($batch);
        $condition = match (true) {
            $negativeShare >= 55 => 'Kritis',
            $negativeShare >= 40 => 'Waspada',
            default => 'Terkendali',
        };

        $headline = match ($condition) {
            'Kritis' => 'Keluhan pasien mendominasi batch ini dan perlu respon lintas unit dengan cepat.',
            'Waspada' => 'Sentimen negatif masih menonjol dan perlu pembenahan pada beberapa titik layanan.',
            default => 'Kondisi layanan relatif terkendali dengan dominasi ulasan positif.',
        };

        return [
            'condition' => $condition,
            'condition_label' => $condition,
            'headline' => $headline,
            'urgent_focus' => $improvements[0]['theme'] ?? 'Belum ada tema prioritas',
            'strength_focus' => $appreciations[0]['theme'] ?? 'Belum ada kekuatan dominan',
            'next_action' => $alerts[0]['action'] ?? 'Lanjutkan monitoring batch berikutnya untuk menjaga konsistensi mutu layanan.',
        ];
    }

    private function buildPriorityMatrix(array $improvements): array
    {
        return collect($improvements)->map(function (array $item) {
            $frequency = match (true) {
                $item['share'] >= 50 => 'Tinggi',
                $item['share'] >= 25 => 'Sedang',
                default => 'Rendah',
            };

            $impact = match (true) {
                $item['impact'] >= 5 => 'Tinggi',
                $item['impact'] >= 4 => 'Sedang',
                default => 'Rendah',
            };

            $priority = match (true) {
                $frequency === 'Tinggi' && $impact === 'Tinggi' => 'Prioritas 1',
                $frequency !== 'Rendah' || $impact !== 'Rendah' => 'Prioritas 2',
                default => 'Prioritas 3',
            };

            return [
                'theme' => $item['theme'],
                'share' => $item['share'],
                'count' => $item['count'],
                'frequency' => $frequency,
                'impact' => $impact,
                'priority' => $priority,
            ];
        })->values()->all();
    }

    private function buildManagerialSummary(ReviewBatch $batch, array $improvements, array $appreciations, array $trend): array
    {
        $topIssue = $improvements[0]['theme'] ?? 'belum ada isu dominan';
        $topStrength = $appreciations[0]['theme'] ?? 'belum ada kekuatan dominan';
        $negativeShare = $this->negativeShare($batch);

        return [
            'overview' => "Batch {$batch->id} berisi {$batch->total_reviews} ulasan dengan proporsi sentimen negatif {$negativeShare}% dan status evaluasi {$batch->statusLabel()}.",
            'service_focus' => "Keluhan paling dominan saat ini berada pada aspek {$topIssue}, sementara apresiasi terbanyak datang dari aspek {$topStrength}.",
            'follow_up' => "Arah tindak lanjut yang disarankan adalah menjaga kekuatan pada {$topStrength} sambil memprioritaskan pembenahan cepat pada {$topIssue}. Tren terbaru saat ini bergerak {$trend['direction_label']}.",
        ];
    }

    private function buildTrend(ReviewBatch $batch): array
    {
        $batches = ReviewBatch::query()
            ->latest('id')
            ->take(6)
            ->get()
            ->sortBy('id')
            ->values();

        $points = $batches->map(function (ReviewBatch $trendBatch) {
            $negativeShare = $this->negativeShare($trendBatch);

            return [
                'id' => $trendBatch->id,
                'label' => 'Batch '.$trendBatch->id,
                'positive_share' => round(100 - $negativeShare, 1),
                'negative_share' => $negativeShare,
                'processed_at' => $trendBatch->processed_at?->format('d M H:i') ?? $trendBatch->created_at?->format('d M H:i'),
            ];
        })->all();

        $previous = $batches->count() > 1 ? $batches->get($batches->count() - 2) : null;
        $previousShare = $previous ? $this->negativeShare($previous) : $this->negativeShare($batch);
        $currentShare = $this->negativeShare($batch);
        $delta = round($currentShare - $previousShare, 1);

        $direction = match (true) {
            $delta >= 5 => 'up',
            $delta <= -5 => 'down',
            default => 'stable',
        };

        $directionLabel = match ($direction) {
            'up' => 'memburuk',
            'down' => 'membaik',
            default => 'stabil',
        };

        $summary = match ($direction) {
            'up' => "Proporsi ulasan negatif naik {$delta}% dibanding batch sebelumnya, sehingga perlu perhatian cepat.",
            'down' => 'Proporsi ulasan negatif menurun dibanding batch sebelumnya, menandakan adanya perbaikan layanan.',
            default => 'Proporsi ulasan negatif relatif stabil dibanding batch sebelumnya.',
        };

        return [
            'points' => $points,
            'summary' => $summary,
            'direction' => $direction,
            'direction_label' => $directionLabel,
            'delta' => $delta,
        ];
    }

    private function buildImpactSimulation(ReviewBatch $batch, array $improvements): array
    {
        $beforeNegativeShare = $this->negativeShare($batch);
        $topIssue = $improvements[0] ?? null;

        if (! $topIssue) {
            return [
                'headline' => 'Belum ada tema negatif dominan untuk disimulasikan.',
                'before_negative_share' => $beforeNegativeShare,
                'after_negative_share' => $beforeNegativeShare,
                'estimated_reviews_recovered' => 0,
            ];
        }

        $recovered = (int) round($topIssue['count'] * 0.3);
        $afterNegativeCount = max(0, $batch->negative_count - $recovered);
        $afterNegativeShare = $batch->total_reviews > 0
            ? round(($afterNegativeCount / $batch->total_reviews) * 100, 1)
            : 0;

        return [
            'headline' => "Jika masalah pada tema {$topIssue['theme']} berhasil ditekan sekitar 30%, proporsi sentimen negatif diperkirakan ikut turun.",
            'before_negative_share' => $beforeNegativeShare,
            'after_negative_share' => $afterNegativeShare,
            'estimated_reviews_recovered' => $recovered,
        ];
    }

    private function buildAlerts(ReviewBatch $batch, array $trend, array $improvements): array
    {
        $alerts = [];
        $negativeShare = $this->negativeShare($batch);

        if ($negativeShare >= 50) {
            $alerts[] = [
                'level' => 'high',
                'title' => 'Lonjakan sentimen negatif',
                'message' => "Batch ini memiliki {$negativeShare}% ulasan negatif dan perlu penanganan cepat.",
                'action' => 'Fokuskan evaluasi cepat pada unit dengan keluhan terbanyak sebelum batch berikutnya diproses.',
            ];
        }

        if (($trend['direction'] ?? 'stable') === 'up') {
            $alerts[] = [
                'level' => 'medium',
                'title' => 'Tren layanan memburuk',
                'message' => $trend['summary'],
                'action' => 'Bandingkan batch saat ini dengan batch sebelumnya untuk mencari perubahan operasional yang memicu keluhan.',
            ];
        }

        if (($batch->accuracy_score ?? 1) < 0.75) {
            $alerts[] = [
                'level' => 'medium',
                'title' => 'Akurasi model perlu perhatian',
                'message' => 'Metrik akurasi model masih di bawah 75%, sehingga hasil perlu dibaca dengan lebih hati-hati.',
                'action' => 'Pertimbangkan penambahan data latih atau evaluasi ulang preprocessing model.',
            ];
        }

        if (($improvements[0]['theme'] ?? null) !== null) {
            $alerts[] = [
                'level' => 'low',
                'title' => 'Tema keluhan utama terdeteksi',
                'message' => "Tema {$improvements[0]['theme']} menjadi keluhan paling dominan pada batch ini.",
                'action' => "Susun tindak lanjut singkat untuk aspek {$improvements[0]['theme']} dan pantau perubahan pada batch selanjutnya.",
            ];
        }

        return array_slice($alerts, 0, 3);
    }

    private function negativeShare(ReviewBatch $batch): float
    {
        return $batch->total_reviews > 0
            ? round(($batch->negative_count / $batch->total_reviews) * 100, 1)
            : 0;
    }
}
