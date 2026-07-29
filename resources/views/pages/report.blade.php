<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Sentimen Batch {{ $batch->id }}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 32px; color: #1f2937; background: #f8fafc; }
        .sheet { max-width: 1120px; margin: 0 auto; background: #fff; border: 1px solid #dbe2ea; border-radius: 18px; padding: 28px; }
        .hero { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #e2e8f0; padding-bottom: 18px; margin-bottom: 24px; }
        .hero h1 { margin: 0 0 8px; font-size: 28px; }
        .hero p { margin: 0; color: #475569; line-height: 1.7; }
        .badge { display: inline-block; padding: 8px 12px; border-radius: 999px; background: #e0f2fe; color: #0f172a; font-weight: 700; }
        .meta-grid, .summary-grid, .visual-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin: 20px 0; }
        .summary-grid { grid-template-columns: repeat(4, 1fr); }
        .card { border: 1px solid #dbe2ea; border-radius: 16px; padding: 18px; background: #fff; }
        .card h3, .section h2 { margin: 0 0 10px; }
        .card p { margin: 0; line-height: 1.7; color: #475569; }
        .metric-strong { font-size: 30px; color: #0f766e; font-weight: 800; }
        .section { margin-top: 26px; }
        .section p { line-height: 1.7; color: #475569; }
        ul { margin: 12px 0 0; padding-left: 18px; }
        li { margin-bottom: 8px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #dbe2ea; padding: 10px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; }
        .report-foot { margin-top: 26px; padding-top: 16px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 12px; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="hero">
            <div>
                <h1>Laporan Analisis Sentimen RSUD Ibnu Sina Gresik</h1>
                <p>Batch <strong>{{ $batch->title }}</strong> dengan ID <strong>#{{ $batch->id }}</strong>. Laporan ini merangkum metrik model, kondisi layanan, tema utama, rekomendasi tindakan, dan contoh ulasan terbaru.</p>
            </div>
            <div>
                <span class="badge">{{ $batch->statusLabel() }}</span>
                <p style="margin-top: 12px;">{{ $batch->statusHelperText() }}</p>
            </div>
        </div>

        <div class="meta-grid">
            <div class="card">
                <h3>Identitas Batch</h3>
                <p>Judul: <strong>{{ $batch->title }}</strong></p>
                <p>Diproses: <strong>{{ $batch->processed_at?->format('d M Y H:i') ?? '-' }}</strong></p>
                <p>Driver model: <strong>{{ $batch->model_driver ?? '-' }}</strong></p>
            </div>
            <div class="card">
                <h3>Dashboard Eksekutif</h3>
                <p><strong>Kondisi:</strong> {{ $serviceInsights['executive']['condition'] }}</p>
                <p><strong>Fokus mendesak:</strong> {{ $serviceInsights['executive']['urgent_focus'] }}</p>
                <p><strong>Kekuatan utama:</strong> {{ $serviceInsights['executive']['strength_focus'] }}</p>
            </div>
        </div>

        <div class="summary-grid">
            <div class="card">
                <h3>Total Ulasan</h3>
                <div class="metric-strong">{{ $batch->total_reviews }}</div>
            </div>
            <div class="card">
                <h3>Positif</h3>
                <div class="metric-strong">{{ $batch->positive_count }}</div>
            </div>
            <div class="card">
                <h3>Negatif</h3>
                <div class="metric-strong" style="color:#b91c1c;">{{ $batch->negative_count }}</div>
            </div>
            <div class="card">
                <h3>F1 Score</h3>
                <div class="metric-strong">{{ $batch->f1_score ? number_format($batch->f1_score * 100, 1) . '%' : '-' }}</div>
            </div>
        </div>

        <div class="visual-grid">
            <div class="card">
                <h3>Metrik Evaluasi</h3>
                <p>Accuracy: <strong>{{ $batch->accuracy_score ? number_format($batch->accuracy_score * 100, 1) . '%' : '-' }}</strong></p>
                <p>Precision: <strong>{{ $batch->precision_score ? number_format($batch->precision_score * 100, 1) . '%' : '-' }}</strong></p>
                <p>Recall: <strong>{{ $batch->recall_score ? number_format($batch->recall_score * 100, 1) . '%' : '-' }}</strong></p>
                <p>F1 Score: <strong>{{ $batch->f1_score ? number_format($batch->f1_score * 100, 1) . '%' : '-' }}</strong></p>
            </div>
            <div class="card">
                <h3>Ringkasan Manajerial</h3>
                <p>{{ $serviceInsights['managerialSummary']['overview'] }}</p>
                <p>{{ $serviceInsights['managerialSummary']['service_focus'] }}</p>
                <p>{{ $serviceInsights['managerialSummary']['follow_up'] }}</p>
            </div>
        </div>

        <div class="section">
            <h2>Masalah yang Perlu Diperbaiki</h2>
            <ul>
                @forelse ($serviceInsights['improvements'] as $item)
                    <li><strong>{{ $item['theme'] }}</strong>: {{ $item['count'] }} ulasan ({{ $item['share'] }}%)</li>
                @empty
                    <li>Belum ada tema perbaikan yang cukup dominan.</li>
                @endforelse
            </ul>
        </div>

        <div class="section">
            <h2>Aspek yang Paling Diapresiasi</h2>
            <ul>
                @forelse ($serviceInsights['appreciations'] as $item)
                    <li><strong>{{ $item['theme'] }}</strong>: {{ $item['count'] }} ulasan ({{ $item['share'] }}%)</li>
                @empty
                    <li>Belum ada tema apresiasi yang cukup dominan.</li>
                @endforelse
            </ul>
        </div>

        <div class="section">
            <h2>Peta Prioritas dan Rekomendasi</h2>
            <ul>
                @forelse ($serviceInsights['priorityMatrix'] as $item)
                    <li><strong>{{ $item['theme'] }}</strong>: {{ $item['priority'] }} dengan frekuensi {{ $item['frequency'] }} dan dampak {{ $item['impact'] }}.</li>
                @empty
                    <li>Belum ada peta prioritas yang cukup kuat untuk disusun.</li>
                @endforelse
            </ul>
            <ul>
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
            <p>{{ $serviceInsights['impactSimulation']['headline'] }}</p>
            <p>Estimasi perubahan sentimen negatif dari <strong>{{ number_format($serviceInsights['impactSimulation']['before_negative_share'], 1) }}%</strong> menjadi <strong>{{ number_format($serviceInsights['impactSimulation']['after_negative_share'], 1) }}%</strong>.</p>
            <ul>
                @forelse ($serviceInsights['alerts'] as $item)
                    <li><strong>{{ strtoupper($item['level']) }} - {{ $item['title'] }}</strong>: {{ $item['message'] }} Tindak lanjut: {{ $item['action'] }}</li>
                @empty
                    <li>Belum ada peringatan dini yang perlu ditindaklanjuti segera.</li>
                @endforelse
            </ul>
        </div>

        <div class="section">
            <h2>Contoh 10 Ulasan Terbaru</h2>
            <table>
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

        <div class="report-foot">
            Laporan ini dihasilkan otomatis oleh sistem analisis sentimen RSUD Ibnu Sina Gresik.
        </div>
    </div>
</body>
</html>
