@extends('layouts.app')

@section('title', 'Dataset | Analisis Sentimen RSUD Ibnu Sina Gresik')

@section('content')
    <section class="page-hero page-hero-dataset">
        <span class="eyebrow">Dataset</span>
        <h1>Unggah file Excel, bentuk dataset ulasan, lalu proses ke sentimen positif atau negatif.</h1>
        <p>Kolom yang disarankan adalah `nama`, `ulasan`, `rating`, dan `sumber`. Setiap file disimpan sebagai batch terpisah agar mudah dilacak dari upload sampai hasil.</p>
    </section>

@if (session('status'))
        <section class="content-section">
            <div class="flash-card">{{ session('status') }}</div>
        </section>
    @endif

    <div class="page-quick-nav" data-page-quick-nav aria-label="Navigasi cepat halaman dataset">
        <a href="#dataset-upload-section" class="page-quick-nav__item is-active" data-results-target="dataset-upload-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Upload</span>
        </a>
        <a href="#dataset-filter-section" class="page-quick-nav__item" data-results-target="dataset-filter-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Filter Batch</span>
        </a>
        <a href="#dataset-active-section" class="page-quick-nav__item" data-results-target="dataset-active-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Batch Aktif</span>
        </a>
        <a href="#dataset-table-section" class="page-quick-nav__item" data-results-target="dataset-table-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Data Batch</span>
        </a>
        <a href="#dataset-history-section" class="page-quick-nav__item" data-results-target="dataset-history-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Riwayat</span>
        </a>
    </div>

    <section class="content-section" id="dataset-upload-section">
        <div class="section-heading">
            <span class="eyebrow">Upload Excel</span>
            <h2>File `.xlsx`, `.xls`, atau `.csv` akan dibaca otomatis. Jika `.xlsx` error di lokal, simpan dulu sebagai `.csv` lalu upload.</h2>
        </div>

        <div class="upload-card">
            <form action="{{ route('dataset.upload') }}" method="POST" enctype="multipart/form-data" class="upload-form">
                @csrf
                <div class="form-group">
                    <label for="title">Judul Batch</label>
                    <input id="title" type="text" name="title" placeholder="Contoh: Ulasan RSUD April 2026">
                </div>
                <div class="form-group">
                    <label for="dataset_file">File Excel</label>
                    <input id="dataset_file" type="file" name="dataset_file" accept=".xlsx,.xls,.csv" required>
                </div>
                <button type="submit" class="button button-solid">Upload dan Simpan Dataset</button>
            </form>

            <aside class="upload-note">
                <span class="mini-label">Keterangan</span>
                <p>Setelah upload, data langsung masuk ke database Laravel dan tersedia untuk notebook lokal. Jika muncul error `ZipArchive`, ekspor file Excel ke format CSV lalu upload ulang.</p>
            </aside>
        </div>
    </section>

    <section class="content-section tint-section" id="dataset-filter-section">
        <div class="filter-toolbar">
            <form action="{{ route('dataset') }}" method="GET" class="filter-form" data-async-get>
                <div class="form-group">
                    <label for="keyword">Cari batch</label>
                    <input id="keyword" type="text" name="keyword" value="{{ $filters['keyword'] }}" placeholder="Judul batch atau nama file">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Semua status</option>
                        <option value="uploaded" @selected($filters['status'] === 'uploaded')>Siap Diproses</option>
                        <option value="processing" @selected($filters['status'] === 'processing')>Sedang Diproses</option>
                        <option value="processed" @selected($filters['status'] === 'processed')>Selesai Diproses</option>
                        <option value="failed" @selected($filters['status'] === 'failed')>Gagal Diproses</option>
                    </select>
                </div>
                <div class="inline-actions">
                    <button type="submit" class="button button-solid">Terapkan Filter</button>
                    <a href="{{ route('dataset') }}" class="button button-outline">Reset</a>
                </div>
            </form>
        </div>

        <div class="stats-grid">
            <article class="stat-card">
                <span>Total Ulasan</span>
                <strong>{{ $selectedBatch?->total_reviews ?? 0 }}</strong>
                <p>Total ulasan pada batch terpilih.</p>
            </article>
            <article class="stat-card">
                <span>Positif</span>
                <strong>{{ $selectedBatch?->positive_count ?? 0 }}</strong>
                <p>Jumlah sentimen positif pada batch terpilih.</p>
            </article>
            <article class="stat-card">
                <span>Negatif</span>
                <strong>{{ $selectedBatch?->negative_count ?? 0 }}</strong>
                <p>Jumlah sentimen negatif pada batch terpilih.</p>
            </article>
            <article class="stat-card stat-card-accent">
                <span>Status Batch</span>
                <strong>{{ $selectedBatch?->statusLabel() ?? 'Belum Ada' }}</strong>
                <p>Gunakan tombol proses untuk memperbarui hasil terbaru dari model.</p>
            </article>
        </div>
    </section>

    @if ($selectedBatch)
        <section class="content-section" id="dataset-active-section">
            <div class="process-card">
                <div class="action-header">
                    <div>
                        <span class="eyebrow">Batch Aktif</span>
                        <h2>{{ $selectedBatch->title }}</h2>
                        <p class="batch-id-note">Batch ID: <strong>{{ $selectedBatch->id }}</strong></p>
                    </div>
                    <span class="badge badge-{{ $selectedBatch->statusBadgeClass() }}">{{ $selectedBatch->statusLabel() }}</span>
                </div>

                <div class="action-grid">
                    <div class="process-row">
                        <span>Status Proses</span>
                        <p>
                            Upload: {{ $selectedBatch->created_at?->format('d M Y H:i') ?? '-' }}<br>
                            Mulai proses: {{ $selectedBatch->processing_started_at?->format('d M Y H:i') ?? '-' }}<br>
                            Selesai: {{ $selectedBatch->processed_at?->format('d M Y H:i') ?? '-' }}
                        </p>
                    </div>
                    <div class="process-row">
                        <span>Aksi Batch</span>
                        <div class="inline-actions">
                            <a href="{{ route('results', ['batch' => $selectedBatch->id]) }}" class="button button-outline">Buka / Refresh Hasil</a>
                            <form action="{{ route('dataset.process-local', $selectedBatch) }}" method="POST">
                                @csrf
                                <button type="submit" class="button button-solid">Proses dengan Model Lokal</button>
                            </form>
                            <form action="{{ route('dataset.clear-results', $selectedBatch) }}" method="POST" onsubmit="return confirm('Bersihkan semua hasil sentimen dan metrik batch ini? Dataset asli tetap tersimpan.');">
                                @csrf
                                <button type="submit" class="button button-danger">Bersihkan Hasil</button>
                            </form>
                            <a href="{{ route('results', ['batch' => $selectedBatch->id]) }}" class="button button-soft">Lihat Hasil Lengkap</a>
                        </div>
                    </div>
                </div>

                @if ($selectedBatch->last_error_message)
                    <div class="flash-card flash-card-error">{{ $selectedBatch->last_error_message }}</div>
                @endif
            </div>
        </section>
    @endif

    <section class="content-section" id="dataset-table-section">
        <div class="section-heading">
            <span class="eyebrow">Data Batch Aktif</span>
            <h2>Tabel ini menampilkan baris-baris ulasan hasil upload file Excel untuk batch yang sedang dipilih.</h2>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Ulasan</th>
                        <th>Sentimen</th>
                        <th>Sumber</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($selectedBatch?->reviews ?? [] as $review)
                        <tr>
                            <td>{{ $review->row_number ?? $loop->iteration }}</td>
                            <td>{{ $review->review_text }}</td>
                            <td><span class="badge badge-{{ $review->sentimentBadgeClass() }}">{{ $review->sentimentDisplayLabel() }}</span></td>
                            <td>{{ $review->source ?? 'Upload Excel' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Belum ada dataset yang diunggah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <span class="eyebrow">Riwayat Batch</span>
            <h2>Setiap file upload tersimpan agar hasil analisis bisa ditelusuri per batch.</h2>
        </div>

        <div class="table-card" id="dataset-history-section">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Batch</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Rata-Rata Rating</th>
                        <th>Diproses</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td><strong>#{{ $batch->id }}</strong></td>
                            <td><a href="{{ route('dataset', ['batch' => $batch->id]) }}">{{ $batch->title }}</a></td>
                            <td><span class="badge badge-{{ $batch->statusBadgeClass() }}">{{ $batch->statusLabel() }}</span></td>
                            <td>{{ $batch->reviews_count ?? $batch->total_reviews }}</td>
                            <td>{{ $batch->average_rating ? number_format($batch->average_rating, 2) : '-' }}</td>
                            <td>{{ $batch->processed_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>
                                <div class="inline-actions">
                                    <form action="{{ route('dataset.process-local', $batch) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="button button-soft">Proses</button>
                                    </form>
                                    <form action="{{ route('dataset.clear-results', $batch) }}" method="POST" onsubmit="return confirm('Bersihkan semua hasil sentimen dan metrik batch ini? Dataset asli tetap tersimpan.');">
                                        @csrf
                                        <button type="submit" class="button button-danger">Bersihkan</button>
                                    </form>
                                    <a href="{{ route('results', ['batch' => $batch->id]) }}" class="button button-outline">Hasil</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">Belum ada riwayat batch.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
