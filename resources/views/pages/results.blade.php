@extends('layouts.app')

@section('title', 'Hasil Evaluasi | Analisis Sentimen RSUD Ibnu Sina Gresik')

@section('content')
    <section class="page-hero page-hero-results">
        <span class="eyebrow">Hasil Analisis</span>
        <h1>Ringkasan hasil sentimen, metrik evaluasi model, dan tabel ulasan per batch.</h1>
        <p>Halaman ini menampilkan jumlah sentimen positif dan negatif, metrik accuracy/precision/recall/f1-score, confusion matrix, dan export hasil untuk presentasi skripsi. Jika notebook baru saja selesai dijalankan, klik tombol refresh untuk memuat ulang hasil terbaru dari Laravel.</p>
    </section>

    @if (session('status'))
        <section class="content-section">
            <div class="flash-card">{{ session('status') }}</div>
        </section>
    @endif

    <div class="page-quick-nav" data-page-quick-nav aria-label="Navigasi cepat halaman hasil">
        <a href="#results-dashboard" class="page-quick-nav__item is-active" data-results-target="results-dashboard">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Ringkasan</span>
        </a>
        <a href="#results-executive-section" class="page-quick-nav__item" data-results-target="results-executive-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Dashboard Eksekutif</span>
        </a>
        @if ($selectedBatch && $selectedBatch->confusion_matrix && $selectedBatch->evaluation_labels)
            <a href="#results-confusion-section" class="page-quick-nav__item" data-results-target="results-confusion-section">
                <span class="page-quick-nav__dot"></span>
                <span class="page-quick-nav__label">Confusion Matrix</span>
            </a>
        @endif
        <a href="#results-insight-section" class="page-quick-nav__item" data-results-target="results-insight-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Insight Layanan</span>
        </a>
        <a href="#results-priority-section" class="page-quick-nav__item" data-results-target="results-priority-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Peta Prioritas</span>
        </a>
        <a href="#results-trend-section" class="page-quick-nav__item" data-results-target="results-trend-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Tren Waktu</span>
        </a>
        <a href="#results-recommendation-section" class="page-quick-nav__item" data-results-target="results-recommendation-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Rekomendasi</span>
        </a>
        <a href="#results-simulation-section" class="page-quick-nav__item" data-results-target="results-simulation-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Simulasi Dampak</span>
        </a>
        <a href="#results-alert-section" class="page-quick-nav__item" data-results-target="results-alert-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Peringatan Dini</span>
        </a>
        <a href="#results-table-section" class="page-quick-nav__item" data-results-target="results-table-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Tabel Hasil</span>
        </a>
        <a href="#results-history-section" class="page-quick-nav__item" data-results-target="results-history-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Riwayat Batch</span>
        </a>
    </div>

    <section class="content-section accent-section" id="results-dashboard" @if($selectedBatch) data-snapshot-url="{{ route('results.snapshot', $selectedBatch) }}" @endif>
        <div class="results-layout">
            <div class="result-summary">
                <article class="score-card">
                    <span>Total Ulasan</span>
                    <strong id="results-total-reviews">{{ $selectedBatch?->total_reviews ?? 0 }}</strong>
                </article>
                <article class="score-card">
                    <span>Positif</span>
                    <strong id="results-positive-count">{{ $selectedBatch?->positive_count ?? 0 }}</strong>
                </article>
                <article class="score-card">
                    <span>Negatif</span>
                    <strong id="results-negative-count">{{ $selectedBatch?->negative_count ?? 0 }}</strong>
                </article>
                <article class="score-card">
                    <span>Accuracy</span>
                    <strong id="results-accuracy">{{ $selectedBatch?->accuracy_score ? number_format($selectedBatch->accuracy_score * 100, 1) . '%' : '-' }}</strong>
                </article>
                <article class="score-card">
                    <span>F1 Score</span>
                    <strong id="results-f1">{{ $selectedBatch?->f1_score ? number_format($selectedBatch->f1_score * 100, 1) . '%' : '-' }}</strong>
                </article>
            </div>

            <div class="matrix-card">
                <div class="matrix-header">
                    <h3>Diagram Batang Sentimen</h3>
                    <span id="results-batch-title">{{ $selectedBatch?->title ?? 'Belum ada batch' }}</span>
                </div>

                <div class="chart-card compact">
                    <div class="chart-row">
                        <div class="chart-label">
                            <strong>Positif</strong>
                            <span id="results-positive-width-text">{{ $chartData['positiveWidth'] }}%</span>
                        </div>
                        <div class="chart-bar">
                            <div class="chart-fill positive" id="results-positive-width-bar" style="width: {{ max($chartData['positiveWidth'], 4) }}%"></div>
                        </div>
                    </div>
                    <div class="chart-row">
                        <div class="chart-label">
                            <strong>Negatif</strong>
                            <span id="results-negative-width-text">{{ $chartData['negativeWidth'] }}%</span>
                        </div>
                        <div class="chart-bar">
                            <div class="chart-fill negative" id="results-negative-width-bar" style="width: {{ max($chartData['negativeWidth'], 4) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($selectedBatch)
            @php
                $metricChart = [
                    'accuracy' => round(($selectedBatch->accuracy_score ?? 0) * 100, 1),
                    'precision' => round(($selectedBatch->precision_score ?? 0) * 100, 1),
                    'recall' => round(($selectedBatch->recall_score ?? 0) * 100, 1),
                    'f1' => round(($selectedBatch->f1_score ?? 0) * 100, 1),
                ];
                $positiveShare = $chartData['positiveWidth'];
                $negativeShare = $chartData['negativeWidth'];
            @endphp

            <div class="visual-grid">
                <article class="visual-card">
                    <div class="matrix-header">
                        <h3>Ring Sentimen</h3>
                        <span>Komposisi cepat dibaca</span>
                    </div>
                    <div class="sentiment-ring-wrap">
                        <div
                            class="sentiment-ring"
                            id="results-sentiment-ring"
                            style="background: conic-gradient(#0f766e 0 {{ $positiveShare }}%, #b91c1c {{ $positiveShare }}% 100%);"
                        >
                            <div class="sentiment-ring__inner">
                                <strong id="results-ring-balance">{{ $positiveShare >= $negativeShare ? 'Positif' : 'Negatif' }}</strong>
                                <span>lebih dominan</span>
                            </div>
                        </div>
                        <div class="ring-legend">
                            <div>
                                <strong id="results-ring-positive">{{ $positiveShare }}%</strong>
                                <span>Positif</span>
                            </div>
                            <div>
                                <strong id="results-ring-negative">{{ $negativeShare }}%</strong>
                                <span>Negatif</span>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="visual-card">
                    <div class="matrix-header">
                        <h3>Diagram Metrik Model</h3>
                        <span>Perbandingan performa</span>
                    </div>
                    <div class="metric-chart" id="results-metric-chart">
                        @foreach ($metricChart as $metricLabel => $metricValue)
                            <div class="metric-chart__row">
                                <div class="metric-chart__meta">
                                    <strong>{{ strtoupper($metricLabel === 'f1' ? 'F1' : $metricLabel) }}</strong>
                                    <span class="metric-chart__value" data-metric-key="{{ $metricLabel }}">{{ $metricValue }}%</span>
                                </div>
                                <div class="metric-chart__bar">
                                    <div class="metric-chart__fill" data-metric-bar="{{ $metricLabel }}" style="width: {{ max($metricValue, 4) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>
        @endif
    </section>

    <section class="content-section" id="results-executive-section">
        <div class="section-heading">
            <span class="eyebrow">Dashboard Eksekutif</span>
            <h2>Ringkasan cepat untuk membaca kondisi layanan dan fokus tindakan utama.</h2>
            <p class="section-copy">Panel ini merangkum kondisi layanan saat ini, area yang paling mendesak, kekuatan utama RSUD, dan langkah tindak lanjut yang paling relevan.</p>
        </div>

        <div class="executive-grid">
            <article class="executive-card executive-card-highlight">
                <span class="mini-label">Kondisi Layanan</span>
                <h3 id="results-executive-condition">{{ $serviceInsights['executive']['condition'] }}</h3>
                <p id="results-executive-headline">{{ $serviceInsights['executive']['headline'] }}</p>
            </article>
            <article class="executive-card">
                <span class="mini-label">Fokus Mendesak</span>
                <h3 id="results-executive-urgent">{{ $serviceInsights['executive']['urgent_focus'] }}</h3>
                <p>Area layanan yang paling perlu perhatian cepat berdasarkan batch terpilih.</p>
            </article>
            <article class="executive-card">
                <span class="mini-label">Kekuatan Utama</span>
                <h3 id="results-executive-strength">{{ $serviceInsights['executive']['strength_focus'] }}</h3>
                <p>Aspek layanan yang paling konsisten diapresiasi pasien dan perlu dipertahankan.</p>
            </article>
            <article class="executive-card">
                <span class="mini-label">Langkah Selanjutnya</span>
                <h3>Tindak Lanjut</h3>
                <p id="results-executive-next-action">{{ $serviceInsights['executive']['next_action'] }}</p>
            </article>
        </div>

        <div class="managerial-summary-card">
            <span class="mini-label">Ringkasan Manajerial</span>
            <p id="results-managerial-overview">{{ $serviceInsights['managerialSummary']['overview'] }}</p>
            <p id="results-managerial-focus">{{ $serviceInsights['managerialSummary']['service_focus'] }}</p>
            <p id="results-managerial-follow-up">{{ $serviceInsights['managerialSummary']['follow_up'] }}</p>
        </div>
    </section>

    @if ($selectedBatch)
        <section class="content-section">
            <div class="process-card">
                <div class="action-header">
                    <div>
                        <span class="eyebrow">Batch Terpilih</span>
                        <h2 id="results-selected-title">{{ $selectedBatch->title }}</h2>
                        <p class="batch-id-note">Batch ID: <strong id="results-selected-id">{{ $selectedBatch->id }}</strong></p>
                    </div>
                    <div class="status-stack">
                        <span class="badge badge-{{ $selectedBatch->statusBadgeClass() }}" id="results-status-badge">{{ $selectedBatch->statusLabel() }}</span>
                        <small id="results-status-helper">{{ $selectedBatch->statusHelperText() }}</small>
                    </div>
                </div>

                <div class="action-grid">
                    <div class="process-row">
                        <span>Metrik Evaluasi</span>
                        <p id="results-metric-copy">
                            Precision: {{ $selectedBatch->precision_score ? number_format($selectedBatch->precision_score * 100, 1) . '%' : '-' }}<br>
                            Recall: {{ $selectedBatch->recall_score ? number_format($selectedBatch->recall_score * 100, 1) . '%' : '-' }}<br>
                            Driver: {{ $selectedBatch->model_driver ?? '-' }}
                        </p>
                    </div>
                    <div class="process-row">
                        <span>Aksi</span>
                        <div class="inline-actions">
                            <button type="button" class="button button-outline js-results-refresh">Refresh Hasil</button>
                            <form action="{{ route('dataset.process-local', $selectedBatch) }}" method="POST">
                                @csrf
                                <button type="submit" class="button button-solid">Proses Ulang Batch</button>
                            </form>
                            <form action="{{ route('dataset.clear-results', $selectedBatch) }}" method="POST" onsubmit="return confirm('Bersihkan semua hasil sentimen dan metrik batch ini? Dataset asli tetap tersimpan.');">
                                @csrf
                                <button type="submit" class="button button-danger">Bersihkan Hasil</button>
                            </form>
                            <a href="{{ route('results.export.report', $selectedBatch) }}" class="button button-solid">Export Laporan</a>
                            <a href="{{ route('results.export.pdf', $selectedBatch) }}" class="button button-solid">Download PDF</a>
                            <a href="{{ route('results.export.excel', $selectedBatch) }}" class="button button-soft">Export Excel</a>
                            <a href="{{ route('results.export.csv', $selectedBatch) }}" class="button button-outline">Export CSV</a>
                        </div>
                    </div>
                </div>

                @if ($selectedBatch->summary_notes)
                    <div class="process-row" id="results-summary-notes-row">
                        <span>Catatan Proses</span>
                        <p id="results-summary-notes">{{ $selectedBatch->summary_notes }}</p>
                    </div>
                @endif

                @if (in_array($selectedBatch->status, ['uploaded', 'processing']))
                    <div class="process-row" id="results-refresh-hint-row">
                        <span>Petunjuk Refresh</span>
                        <p>Jika Anda baru menjalankan notebook lokal dan hasil belum terlihat di halaman ini, klik tombol <strong>Refresh Hasil</strong> untuk mengambil data batch terbaru yang sudah masuk ke database Laravel.</p>
                    </div>
                @endif

                @if ($selectedBatch->last_error_message)
                    <div class="flash-card flash-card-error" id="results-last-error">{{ $selectedBatch->last_error_message }}</div>
                @endif
            </div>
        </section>

        @if ($selectedBatch->confusion_matrix && $selectedBatch->evaluation_labels)
            <section class="content-section" id="results-confusion-section">
                <div class="section-heading">
                    <span class="eyebrow">Confusion Matrix</span>
                    <h2>Matriks evaluasi model untuk batch yang sedang dipilih.</h2>
                    <p class="section-copy">Baris menunjukkan label aktual dari data, sedangkan kolom menunjukkan hasil prediksi model. Nilai diagonal menandakan prediksi yang benar dan menjadi fokus utama saat membaca performa model.</p>
                </div>

                <div class="matrix-shell">
                    <div class="matrix-card">
                        <div class="matrix-insight-bar">
                            <div class="matrix-insight-pill">
                                <strong>Benar</strong>
                                <span>Sel diagonal</span>
                            </div>
                            <div class="matrix-insight-pill muted">
                                <strong>Perlu diperhatikan</strong>
                                <span>Salah klasifikasi</span>
                            </div>
                        </div>

                        <div class="matrix-table matrix-table-binary" id="results-confusion-matrix">
                            <div class="matrix-label empty"></div>
                            @foreach ($selectedBatch->evaluation_labels as $label)
                                <div class="matrix-label">Prediksi {{ ucfirst($label) }}</div>
                            @endforeach

                            @foreach ($selectedBatch->confusion_matrix as $rowIndex => $row)
                                <div class="matrix-label">Aktual {{ ucfirst($selectedBatch->evaluation_labels[$rowIndex] ?? '-') }}</div>
                                @foreach ($row as $columnIndex => $value)
                                    <div class="matrix-cell {{ $rowIndex === $columnIndex ? 'hot' : '' }}">{{ $value }}</div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    <aside class="matrix-side-note">
                        <h3>Cara Membaca</h3>
                        <ul class="insight-list compact">
                            <li>Semakin besar angka diagonal, semakin baik model membedakan ulasan positif dan negatif.</li>
                            <li>Sel di luar diagonal menunjukkan ulasan yang masih tertukar klasifikasinya.</li>
                            <li>Gunakan confusion matrix bersama accuracy, precision, recall, dan F1 agar evaluasi lebih seimbang.</li>
                        </ul>
                    </aside>
                </div>
            </section>
        @endif
    @endif

    <section class="content-section" id="results-insight-section">
        <div class="section-heading">
            <span class="eyebrow">Insight Layanan</span>
            <h2>Ringkasan hal yang paling perlu diperbaiki dan yang paling diapresiasi dari RSUD.</h2>
            <p class="section-copy">Insight ini disusun otomatis dari tema yang paling sering muncul pada ulasan negatif dan positif di batch yang sedang dipilih.</p>
        </div>

        <div class="insight-grid" id="results-insight-grid">
            <article class="insight-card insight-card-negative">
                <span class="mini-label">Prioritas Perbaikan</span>
                <h3>Apa yang perlu segera diperbaiki</h3>
                <p id="results-negative-summary">{{ $serviceInsights['negativeSummary'] }}</p>
                <ul class="insight-list" id="results-improvements-list">
                    @forelse ($serviceInsights['improvements'] as $item)
                        <li>
                            <strong>{{ $item['theme'] }}</strong>
                            <span>{{ $item['count'] }} ulasan | {{ $item['share'] }}%</span>
                        </li>
                    @empty
                        <li>
                            <strong>Belum cukup data negatif</strong>
                            <span>Unggah dan proses batch untuk melihat tema perbaikan utama.</span>
                        </li>
                    @endforelse
                </ul>
            </article>

            <article class="insight-card insight-card-positive">
                <span class="mini-label">Apresiasi Utama</span>
                <h3>Apa yang paling disukai dari RSUD</h3>
                <p id="results-positive-summary">{{ $serviceInsights['positiveSummary'] }}</p>
                <ul class="insight-list" id="results-appreciations-list">
                    @forelse ($serviceInsights['appreciations'] as $item)
                        <li>
                            <strong>{{ $item['theme'] }}</strong>
                            <span>{{ $item['count'] }} ulasan | {{ $item['share'] }}%</span>
                        </li>
                    @empty
                        <li>
                            <strong>Belum cukup data positif</strong>
                            <span>Unggah dan proses batch untuk melihat aspek yang paling diapresiasi pasien.</span>
                        </li>
                    @endforelse
                </ul>
            </article>
        </div>
    </section>

    <section class="content-section" id="results-priority-section">
        <div class="section-heading">
            <span class="eyebrow">Peta Prioritas</span>
            <h2>Masalah yang perlu diprioritaskan berdasarkan frekuensi dan dampaknya.</h2>
            <p class="section-copy">Matriks ini membantu menentukan masalah mana yang layak ditangani lebih dulu berdasarkan seberapa sering muncul dan seberapa besar dampaknya terhadap pengalaman pasien.</p>
        </div>

        <div class="priority-grid" id="results-priority-grid">
            @forelse ($serviceInsights['priorityMatrix'] as $item)
                <article class="priority-card">
                    <span class="mini-label">{{ $item['priority'] }}</span>
                    <h3>{{ $item['theme'] }}</h3>
                    <p>{{ $item['count'] }} ulasan | {{ $item['share'] }}% dari sentimen negatif</p>
                    <div class="priority-meta">
                        <span>Frekuensi: {{ $item['frequency'] }}</span>
                        <span>Dampak: {{ $item['impact'] }}</span>
                    </div>
                </article>
            @empty
                <article class="priority-card">
                    <span class="mini-label">Belum Ada Data</span>
                    <h3>Peta prioritas belum tersedia</h3>
                    <p>Proses batch terlebih dahulu agar sistem dapat memetakan prioritas masalah layanan.</p>
                </article>
            @endforelse
        </div>
    </section>

    <section class="content-section" id="results-trend-section">
        <div class="section-heading">
            <span class="eyebrow">Tren Waktu</span>
            <h2>Perubahan proporsi sentimen pada beberapa batch terakhir.</h2>
            <p class="section-copy" id="results-trend-summary">{{ $serviceInsights['trend']['summary'] }}</p>
        </div>

        <div class="trend-card">
            <div class="trend-bars" id="results-trend-bars">
                @forelse ($serviceInsights['trend']['points'] as $point)
                    <article class="trend-bar-card">
                        <div class="trend-bar-stack">
                            <div class="trend-bar-fill positive" style="height: {{ max($point['positive_share'], 6) }}%"></div>
                            <div class="trend-bar-fill negative" style="height: {{ max($point['negative_share'], 6) }}%"></div>
                        </div>
                        <strong>{{ $point['label'] }}</strong>
                        <span>{{ $point['processed_at'] }}</span>
                    </article>
                @empty
                    <p>Belum ada data tren yang cukup untuk ditampilkan.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="content-section" id="results-recommendation-section">
        <div class="section-heading">
            <span class="eyebrow">Rekomendasi Tindakan</span>
            <h2>Saran tindakan yang bisa diprioritaskan berdasarkan temuan ulasan batch ini.</h2>
            <p class="section-copy">Rekomendasi ini membantu menjembatani hasil analisis sentimen menjadi masukan operasional yang lebih konkret untuk perbaikan layanan RSUD.</p>
        </div>

        <div class="action-recommendation-grid" id="results-recommendations-grid">
            @forelse ($serviceInsights['recommendations'] as $recommendation)
                <article class="recommendation-card">
                    <span class="mini-label">{{ $recommendation['theme'] }}</span>
                    <p>{{ $recommendation['action'] }}</p>
                </article>
            @empty
                <article class="recommendation-card">
                    <span class="mini-label">Belum Ada Rekomendasi</span>
                    <p>Unggah dan proses batch terlebih dahulu agar sistem dapat menyusun rekomendasi tindakan yang lebih relevan.</p>
                </article>
            @endforelse
        </div>
    </section>

    <section class="content-section" id="results-simulation-section">
        <div class="section-heading">
            <span class="eyebrow">Simulasi Dampak</span>
            <h2>Estimasi dampak jika masalah utama berhasil ditekan.</h2>
            <p class="section-copy" id="results-simulation-headline">{{ $serviceInsights['impactSimulation']['headline'] }}</p>
        </div>

        <div class="simulation-grid">
            <article class="simulation-card">
                <span class="mini-label">Sebelum Perbaikan</span>
                <strong id="results-simulation-before">{{ number_format($serviceInsights['impactSimulation']['before_negative_share'], 1) }}%</strong>
                <p>Proporsi sentimen negatif saat ini.</p>
            </article>
            <article class="simulation-card">
                <span class="mini-label">Setelah Simulasi</span>
                <strong id="results-simulation-after">{{ number_format($serviceInsights['impactSimulation']['after_negative_share'], 1) }}%</strong>
                <p>Estimasi proporsi negatif setelah perbaikan parsial.</p>
            </article>
            <article class="simulation-card">
                <span class="mini-label">Ulasan Terselamatkan</span>
                <strong id="results-simulation-recovered">{{ $serviceInsights['impactSimulation']['estimated_reviews_recovered'] }}</strong>
                <p>Perkiraan ulasan negatif yang bisa beralih jika isu utama ditekan.</p>
            </article>
        </div>
    </section>

    <section class="content-section" id="results-alert-section">
        <div class="section-heading">
            <span class="eyebrow">Peringatan Dini</span>
            <h2>Tanda awal yang perlu segera diperhatikan dari batch ini.</h2>
            <p class="section-copy">Sistem menandai situasi yang berpotensi perlu respon cepat, baik karena lonjakan keluhan, tren memburuk, atau kualitas model yang perlu dicermati.</p>
        </div>

        <div class="alert-grid" id="results-alert-grid">
            @forelse ($serviceInsights['alerts'] as $alert)
                <article class="alert-card alert-card-{{ $alert['level'] }}">
                    <span class="mini-label">{{ strtoupper($alert['level']) }}</span>
                    <h3>{{ $alert['title'] }}</h3>
                    <p>{{ $alert['message'] }}</p>
                    <strong>{{ $alert['action'] }}</strong>
                </article>
            @empty
                <article class="alert-card alert-card-low">
                    <span class="mini-label">INFO</span>
                    <h3>Belum ada peringatan penting</h3>
                    <p>Kondisi batch saat ini belum memunculkan alert prioritas tinggi.</p>
                    <strong>Lanjutkan monitoring rutin pada batch berikutnya.</strong>
                </article>
            @endforelse
        </div>
    </section>

    <section class="content-section" id="results-table-section">
        <div class="grid-two">
            <article class="info-card">
                <h3>Bagaimana Halaman Ini Dipakai</h3>
                <p>Setelah file Excel diunggah, sistem dapat memproses batch langsung dari model lokal atau menerima hasil dari notebook, lalu menampilkan metrik evaluasi pada batch yang sama.</p>
            </article>
            <article class="info-card">
                <h3>Data yang Ditampilkan</h3>
                <p>Tabel dan diagram menonjolkan nama, isi ulasan, rating, label sentimen, metrik model, serta export hasil sehingga cocok untuk dashboard penelitian dan demo skripsi.</p>
            </article>
        </div>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <span class="eyebrow">Tabel Hasil</span>
            <h2>Daftar 10 ulasan terbaru pada batch terpilih beserta label sentimennya.</h2>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Ulasan</th>
                        <th>Rating</th>
                        <th>Sentimen</th>
                        <th>Confidence</th>
                    </tr>
                </thead>
                <tbody id="results-table-body">
                    @forelse ($recentReviews as $review)
                        <tr>
                            <td>{{ $review->reviewer_name }}</td>
                            <td>{{ $review->review_text }}</td>
                            <td>{{ $review->rating ? number_format($review->rating, 1) : '-' }}</td>
                            <td><span class="badge badge-{{ $review->sentimentBadgeClass() }}">{{ $review->sentimentDisplayLabel() }}</span></td>
                            <td>{{ $review->confidence_score ? number_format($review->confidence_score * 100, 0) . '%' : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">Belum ada hasil analisis untuk ditampilkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="content-section" id="results-history-section">
        <div class="section-heading">
            <span class="eyebrow">Riwayat Batch</span>
            <h2>Pilih batch lain untuk melihat metrik, hasil, dan export per batch.</h2>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Batch</th>
                        <th>Status</th>
                        <th>Accuracy</th>
                        <th>Diproses</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td><strong>#{{ $batch->id }}</strong></td>
                            <td>{{ $batch->title }}</td>
                            <td><span class="badge badge-{{ $batch->statusBadgeClass() }}">{{ $batch->statusLabel() }}</span></td>
                            <td>{{ $batch->accuracy_score ? number_format($batch->accuracy_score * 100, 1) . '%' : '-' }}</td>
                            <td>{{ $batch->processed_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>
                                <div class="inline-actions">
                                    <a href="{{ route('results', ['batch' => $batch->id]) }}" class="button button-soft">Buka</a>
                                    <a href="{{ route('results.export.excel', $batch) }}" class="button button-outline">Excel</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">Belum ada batch yang tersimpan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
