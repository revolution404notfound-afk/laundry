@extends('layouts.app')

@section('title', 'Beranda | Analisis Sentimen RSUD Ibnu Sina Gresik')

@section('content')
    <section class="hero-section">
        <div class="hero-copy">
            <span class="eyebrow">Sistem Analisis Sentimen Berbasis Laravel</span>
            <h1>Memetakan opini masyarakat terhadap layanan RSUD Ibnu Sina Gresik dengan Naive Bayes.</h1>
            <p>
                Website ini dirancang untuk menerima file Excel, menyusun dataset ulasan, memproses analisis sentimen,
                lalu menampilkan kembali hasil berupa nama, ulasan, rating, statistik positif-negatif, dan diagram yang siap dipakai untuk demo skripsi.
            </p>

            <div class="hero-actions">
                <a href="{{ route('dataset') }}" class="button button-solid">Upload Dataset Excel</a>
                <a href="{{ route('prediction') }}" class="button button-soft">Uji Prediksi Real-Time</a>
            </div>

            <div class="hero-metrics">
                <article>
                    <strong>{{ number_format($totalReviews, 0, ',', '.') }}</strong>
                    <span>Total Ulasan Tersimpan</span>
                </article>
                <article>
                    <strong>{{ number_format($totalBatches, 0, ',', '.') }}</strong>
                    <span>Batch Upload Excel</span>
                </article>
                <article>
                    <strong>{{ number_format($predictionCount, 0, ',', '.') }}</strong>
                    <span>Riwayat Uji Prediksi</span>
                </article>
            </div>
        </div>

        <div class="hero-panel">
            <div class="panel-card panel-card-primary">
                <div class="panel-heading">
                    <span>Status Sistem</span>
                    <strong>{{ $latestBatch ? ucfirst($latestBatch->status) : 'Siap Digunakan' }}</strong>
                </div>
                <ul class="status-list">
                    <li>
                        <span>Upload File Excel</span>
                        <strong>Aktif</strong>
                    </li>
                    <li>
                        <span>Integrasi API Dataset</span>
                        <strong>Siap</strong>
                    </li>
                    <li>
                        <span>Prediksi Uji Coba</span>
                        <strong>Aktif</strong>
                    </li>
                </ul>
            </div>

            <div class="panel-card panel-card-glass">
                <span class="mini-label">Batch Terbaru</span>
                @if ($latestBatch)
                    <h3>{{ $latestBatch->title }} berisi {{ number_format($latestBatch->total_reviews, 0, ',', '.') }} ulasan.</h3>
                    <p>{{ $latestBatch->summary_notes ?: 'Batch ini siap diproses untuk klasifikasi sentimen final.' }}</p>
                @else
                    <h3>Sistem siap menerima dataset pertama Anda.</h3>
                    <p>Unggah file Excel dari halaman dataset untuk mulai mengisi dashboard dan menyiapkan alur analisis sentimen.</p>
                @endif
            </div>
        </div>
    </section>

    <section class="content-section tint-section">
        <div class="section-heading">
            <span class="eyebrow">Ringkasan Eksekutif</span>
            <h2>Batch terbaru diringkas menjadi kondisi layanan, fokus perbaikan, dan kekuatan utama.</h2>
        </div>

        <div class="executive-grid">
            <article class="executive-card executive-card-highlight">
                <span class="mini-label">Kondisi Terkini</span>
                <h3>{{ $homeInsights['executive']['condition'] }}</h3>
                <p>{{ $homeInsights['executive']['headline'] }}</p>
            </article>
            <article class="executive-card">
                <span class="mini-label">Fokus Mendesak</span>
                <h3>{{ $homeInsights['executive']['urgent_focus'] }}</h3>
                <p>Masalah yang paling perlu ditangani lebih dulu berdasarkan batch terakhir.</p>
            </article>
            <article class="executive-card">
                <span class="mini-label">Kekuatan Layanan</span>
                <h3>{{ $homeInsights['executive']['strength_focus'] }}</h3>
                <p>Aspek yang paling banyak diapresiasi dan perlu dipertahankan konsistensinya.</p>
            </article>
            <article class="executive-card">
                <span class="mini-label">Aksi Berikutnya</span>
                <h3>Tindak Lanjut</h3>
                <p>{{ $homeInsights['executive']['next_action'] }}</p>
            </article>
        </div>
    </section>

    <section class="content-section accent-section">
        <div class="section-heading">
            <span class="eyebrow">Diagram Sentimen</span>
            <h2>Grafik ini menampilkan distribusi dua kelas sentimen yang aktif di sistem.</h2>
        </div>

        <div class="chart-card">
            <div class="chart-row">
                <div class="chart-label">
                    <strong>Positif</strong>
                    <span>{{ $chartData['positive'] }} ulasan</span>
                </div>
                <div class="chart-bar">
                    <div class="chart-fill positive" style="width: {{ max($chartData['positiveWidth'], 4) }}%"></div>
                </div>
            </div>
            <div class="chart-row">
                <div class="chart-label">
                    <strong>Negatif</strong>
                    <span>{{ $chartData['negative'] }} ulasan</span>
                </div>
                <div class="chart-bar">
                    <div class="chart-fill negative" style="width: {{ max($chartData['negativeWidth'], 4) }}%"></div>
                </div>
            </div>
        </div>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <span class="eyebrow">Preview Insight</span>
            <h2>Cuplikan tema utama dari batch terakhir agar pengunjung langsung menangkap inti analisis.</h2>
        </div>

        <div class="insight-grid">
            <article class="insight-card insight-card-negative">
                <span class="mini-label">Masalah Utama</span>
                <h3>Yang paling perlu dibenahi</h3>
                <ul class="insight-list">
                    @forelse ($homeInsights['improvements'] as $item)
                        <li>
                            <strong>{{ $item['theme'] }}</strong>
                            <span>{{ $item['count'] }} ulasan | {{ $item['share'] }}%</span>
                        </li>
                    @empty
                        <li>
                            <strong>Belum ada insight negatif</strong>
                            <span>Unggah dan proses batch untuk menampilkan tema perbaikan.</span>
                        </li>
                    @endforelse
                </ul>
            </article>

            <article class="insight-card insight-card-positive">
                <span class="mini-label">Apresiasi Utama</span>
                <h3>Yang paling diapresiasi pasien</h3>
                <ul class="insight-list">
                    @forelse ($homeInsights['appreciations'] as $item)
                        <li>
                            <strong>{{ $item['theme'] }}</strong>
                            <span>{{ $item['count'] }} ulasan | {{ $item['share'] }}%</span>
                        </li>
                    @empty
                        <li>
                            <strong>Belum ada insight positif</strong>
                            <span>Proses batch agar kekuatan layanan bisa ditampilkan.</span>
                        </li>
                    @endforelse
                </ul>
            </article>
        </div>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <span class="eyebrow">Preview Data</span>
            <h2>Baris ulasan terbaru ditampilkan agar Anda bisa mengecek isi data sebelum dan sesudah diproses sistem.</h2>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Ulasan</th>
                        <th>Rating</th>
                        <th>Sentimen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentReviews as $review)
                        <tr>
                            <td>{{ $review->reviewer_name }}</td>
                            <td>{{ $review->review_text }}</td>
                            <td>{{ $review->rating ? number_format($review->rating, 1) : '-' }}</td>
                            <td><span class="badge badge-{{ $review->sentimentBadgeClass() }}">{{ $review->sentimentDisplayLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Belum ada data. Unggah file Excel dari halaman dataset.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
