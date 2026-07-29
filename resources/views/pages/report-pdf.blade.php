<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Sentimen Batch {{ $batch->id }}</title>
    <style>
        @page { margin: 28px 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #24323d; font-size: 11px; }
        h1, h2, h3, p { margin: 0; }
        .cover { border-bottom: 2px solid #d9e4ec; padding-bottom: 14px; margin-bottom: 18px; }
        .cover h1 { font-size: 24px; margin-bottom: 8px; color: #143b36; }
        .cover p { color: #516371; line-height: 1.7; }
        .badge { display: inline-block; padding: 6px 10px; background: #e2f4f1; color: #0f766e; border-radius: 999px; font-weight: bold; }
        .meta-table { width: 100%; margin-top: 14px; border-collapse: separate; border-spacing: 0 10px; }
        .meta-cell { width: 50%; vertical-align: top; }
        .panel { border: 1px solid #d8e2ea; border-radius: 14px; padding: 14px; background: #fbfcfd; }
        .panel h3 { font-size: 13px; margin-bottom: 8px; color: #0f172a; }
        .panel p { line-height: 1.7; color: #516371; }
        .stat-grid { width: 100%; margin: 14px 0 8px; border-collapse: separate; border-spacing: 10px 0; }
        .stat { width: 25%; border: 1px solid #d8e2ea; border-radius: 14px; padding: 12px; background: #ffffff; }
        .stat-label { color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; }
        .stat-value { font-size: 22px; font-weight: bold; color: #0f766e; margin-top: 4px; }
        .stat-value.negative { color: #b91c1c; }
        .section { margin-top: 18px; }
        .section h2 { font-size: 15px; margin-bottom: 8px; color: #143b36; }
        .section p { color: #516371; line-height: 1.7; margin-bottom: 8px; }
        .list { margin: 0; padding-left: 18px; }
        .list li { margin-bottom: 6px; line-height: 1.6; }
        .dual { width: 100%; border-collapse: separate; border-spacing: 12px 0; }
        .dual-cell { width: 50%; vertical-align: top; }
        .svg-wrap { border: 1px solid #d8e2ea; border-radius: 14px; padding: 10px; background: #fff; }
        .reviews { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .reviews th, .reviews td { border: 1px solid #d8e2ea; padding: 8px; vertical-align: top; text-align: left; }
        .reviews th { background: #f4f7fa; font-size: 10px; text-transform: uppercase; }
        .foot { margin-top: 18px; padding-top: 10px; border-top: 1px solid #d8e2ea; color: #64748b; font-size: 10px; }
    </style>
</head>
<body>
    @php
        $positiveShare = $batch->total_reviews > 0 ? round(($batch->positive_count / $batch->total_reviews) * 100, 1) : 0;
        $negativeShare = $batch->total_reviews > 0 ? round(($batch->negative_count / $batch->total_reviews) * 100, 1) : 0;
        $metrics = [
            'Accuracy' => round(($batch->accuracy_score ?? 0) * 100, 1),
            'Precision' => round(($batch->precision_score ?? 0) * 100, 1),
            'Recall' => round(($batch->recall_score ?? 0) * 100, 1),
            'F1 Score' => round(($batch->f1_score ?? 0) * 100, 1),
        ];
        $trendPoints = $serviceInsights['trend']['points'] ?? [];
    @endphp

    <div class="cover">
        <h1>Laporan Analisis Sentimen RSUD Ibnu Sina Gresik</h1>
        <p>Batch <strong>{{ $batch->title }}</strong> dengan ID <strong>#{{ $batch->id }}</strong>. Dokumen ini merangkum distribusi sentimen, metrik evaluasi model, kondisi layanan, tren batch, rekomendasi tindakan, dan contoh ulasan terbaru.</p>
        <p style="margin-top: 10px;">
            <span class="badge">{{ $batch->statusLabel() }}</span>
        </p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-cell">
                <div class="panel">
                    <h3>Informasi Batch</h3>
                    <p>Judul: <strong>{{ $batch->title }}</strong></p>
                    <p>Diproses: <strong>{{ $batch->processed_at?->format('d M Y H:i') ?? '-' }}</strong></p>
                    <p>Driver model: <strong>{{ $batch->model_driver ?? '-' }}</strong></p>
                    <p>{{ $batch->statusHelperText() }}</p>
                </div>
            </td>
            <td class="meta-cell">
                <div class="panel">
                    <h3>Dashboard Eksekutif</h3>
                    <p><strong>Kondisi:</strong> {{ $serviceInsights['executive']['condition'] }}</p>
                    <p><strong>Fokus mendesak:</strong> {{ $serviceInsights['executive']['urgent_focus'] }}</p>
                    <p><strong>Kekuatan utama:</strong> {{ $serviceInsights['executive']['strength_focus'] }}</p>
                    <p><strong>Langkah selanjutnya:</strong> {{ $serviceInsights['executive']['next_action'] }}</p>
                </div>
            </td>
        </tr>
    </table>

    <table class="stat-grid">
        <tr>
            <td class="stat">
                <div class="stat-label">Total Ulasan</div>
                <div class="stat-value">{{ $batch->total_reviews }}</div>
            </td>
            <td class="stat">
                <div class="stat-label">Positif</div>
                <div class="stat-value">{{ $batch->positive_count }}</div>
            </td>
            <td class="stat">
                <div class="stat-label">Negatif</div>
                <div class="stat-value negative">{{ $batch->negative_count }}</div>
            </td>
            <td class="stat">
                <div class="stat-label">F1 Score</div>
                <div class="stat-value">{{ $batch->f1_score ? number_format($batch->f1_score * 100, 1) . '%' : '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="dual">
        <tr>
            <td class="dual-cell">
                <div class="svg-wrap">
                    <h3 style="margin-bottom: 10px;">Distribusi Sentimen</h3>
                    <svg width="260" height="160" viewBox="0 0 260 160">
                        <rect x="20" y="40" width="220" height="22" rx="11" fill="#e6eef3"/>
                        <rect x="20" y="40" width="{{ 220 * ($positiveShare / 100) }}" height="22" rx="11" fill="#0f766e"/>
                        <text x="20" y="28" font-size="11" fill="#334155">Positif {{ number_format($positiveShare, 1) }}%</text>
                        <text x="20" y="92" font-size="11" fill="#334155">Negatif {{ number_format($negativeShare, 1) }}%</text>
                        <rect x="20" y="104" width="220" height="22" rx="11" fill="#e6eef3"/>
                        <rect x="20" y="104" width="{{ 220 * ($negativeShare / 100) }}" height="22" rx="11" fill="#b91c1c"/>
                    </svg>
                </div>
            </td>
            <td class="dual-cell">
                <div class="svg-wrap">
                    <h3 style="margin-bottom: 10px;">Perbandingan Metrik</h3>
                    <svg width="260" height="180" viewBox="0 0 260 180">
                        @foreach ($metrics as $label => $value)
                            @php
                                $y = 24 + ($loop->index * 38);
                            @endphp
                            <text x="10" y="{{ $y + 9 }}" font-size="10" fill="#334155">{{ $label }}</text>
                            <rect x="84" y="{{ $y }}" width="150" height="16" rx="8" fill="#e6eef3"/>
                            <rect x="84" y="{{ $y }}" width="{{ 150 * ($value / 100) }}" height="16" rx="8" fill="#0f766e"/>
                            <text x="238" y="{{ $y + 12 }}" font-size="10" fill="#334155" text-anchor="end">{{ number_format($value, 1) }}%</text>
                        @endforeach
                    </svg>
                </div>
            </td>
        </tr>
    </table>

    <div class="section">
        <h2>Ringkasan Manajerial</h2>
        <p>{{ $serviceInsights['managerialSummary']['overview'] }}</p>
        <p>{{ $serviceInsights['managerialSummary']['service_focus'] }}</p>
        <p>{{ $serviceInsights['managerialSummary']['follow_up'] }}</p>
    </div>

    <table class="dual">
        <tr>
            <td class="dual-cell">
                <div class="section">
                    <h2>Masalah yang Perlu Diperbaiki</h2>
                    <ul class="list">
                        @forelse ($serviceInsights['improvements'] as $item)
                            <li><strong>{{ $item['theme'] }}</strong>: {{ $item['count'] }} ulasan ({{ $item['share'] }}%)</li>
                        @empty
                            <li>Belum ada tema perbaikan yang cukup dominan.</li>
                        @endforelse
                    </ul>
                </div>
            </td>
            <td class="dual-cell">
                <div class="section">
                    <h2>Aspek yang Paling Diapresiasi</h2>
                    <ul class="list">
                        @forelse ($serviceInsights['appreciations'] as $item)
                            <li><strong>{{ $item['theme'] }}</strong>: {{ $item['count'] }} ulasan ({{ $item['share'] }}%)</li>
                        @empty
                            <li>Belum ada tema apresiasi yang cukup dominan.</li>
                        @endforelse
                    </ul>
                </div>
            </td>
        </tr>
    </table>

    <div class="section">
        <h2>Peta Prioritas dan Rekomendasi</h2>
        <ul class="list">
            @forelse ($serviceInsights['priorityMatrix'] as $item)
                <li><strong>{{ $item['theme'] }}</strong>: {{ $item['priority'] }} dengan frekuensi {{ $item['frequency'] }} dan dampak {{ $item['impact'] }}.</li>
            @empty
                <li>Belum ada peta prioritas yang cukup kuat untuk disusun.</li>
            @endforelse
        </ul>
        <ul class="list" style="margin-top: 10px;">
            @forelse ($serviceInsights['recommendations'] as $item)
                <li><strong>{{ $item['theme'] }}</strong>: {{ $item['action'] }}</li>
            @empty
                <li>Belum ada rekomendasi tindakan yang dapat disusun dari batch ini.</li>
            @endforelse
        </ul>
    </div>

    <div class="section">
        <h2>Tren Waktu, Simulasi Dampak, dan Peringatan Dini</h2>
        <p>{{ $serviceInsights['trend']['summary'] }}</p>
        @if (count($trendPoints) > 0)
            <div class="svg-wrap" style="margin: 10px 0 12px;">
                <svg width="520" height="170" viewBox="0 0 520 170">
                    @foreach ($trendPoints as $index => $point)
                        @php
                            $x = 24 + ($index * 82);
                            $positiveHeight = 90 * (($point['positive_share'] ?? 0) / 100);
                            $negativeHeight = 90 * (($point['negative_share'] ?? 0) / 100);
                        @endphp
                        <rect x="{{ $x }}" y="{{ 110 - $positiveHeight }}" width="22" height="{{ $positiveHeight }}" rx="6" fill="#0f766e"/>
                        <rect x="{{ $x + 30 }}" y="{{ 110 - $negativeHeight }}" width="22" height="{{ $negativeHeight }}" rx="6" fill="#b91c1c"/>
                        <text x="{{ $x + 26 }}" y="132" font-size="9" text-anchor="middle" fill="#475569">{{ $point['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        @endif
        <p>{{ $serviceInsights['impactSimulation']['headline'] }}</p>
        <p>Estimasi perubahan sentimen negatif dari <strong>{{ number_format($serviceInsights['impactSimulation']['before_negative_share'], 1) }}%</strong> menjadi <strong>{{ number_format($serviceInsights['impactSimulation']['after_negative_share'], 1) }}%</strong>, dengan potensi pemulihan sekitar <strong>{{ $serviceInsights['impactSimulation']['estimated_reviews_recovered'] }}</strong> ulasan.</p>
        <ul class="list">
            @forelse ($serviceInsights['alerts'] as $item)
                <li><strong>{{ strtoupper($item['level']) }} - {{ $item['title'] }}</strong>: {{ $item['message'] }} Tindak lanjut: {{ $item['action'] }}</li>
            @empty
                <li>Belum ada peringatan dini yang perlu ditindaklanjuti segera.</li>
            @endforelse
        </ul>
    </div>

    <div class="section">
        <h2>Contoh 10 Ulasan Terbaru</h2>
        <table class="reviews">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Ulasan</th>
                    <th>Rating</th>
                    <th>Sentimen</th>
                    <th>Confidence</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($batch->reviews as $review)
                    <tr>
                        <td>{{ $review->reviewer_name }}</td>
                        <td>{{ $review->review_text }}</td>
                        <td>{{ $review->rating ? number_format($review->rating, 1) : '-' }}</td>
                        <td>{{ $review->sentimentDisplayLabel() }}</td>
                        <td>{{ $review->confidence_score ? number_format($review->confidence_score * 100, 0) . '%' : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="foot">
        Laporan ini dihasilkan otomatis oleh sistem analisis sentimen RSUD Ibnu Sina Gresik.
    </div>
</body>
</html>
