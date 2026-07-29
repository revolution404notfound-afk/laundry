@extends('layouts.app')

@section('title', 'Prediksi Sentimen | Analisis Sentimen RSUD Ibnu Sina Gresik')

@section('content')
    <section class="page-hero page-hero-prediction">
        <span class="eyebrow">Prediksi Sentimen</span>
        <h1>Masukkan ulasan baru untuk menguji apakah teks cenderung positif atau negatif.</h1>
        <p>Halaman ini memakai model notebook lokal jika file model tersedia, lalu otomatis fallback ke heuristik biner jika model belum siap.</p>
    </section>

    <section class="content-section">
        <div class="prediction-shell">
            <form class="prediction-form" action="{{ route('prediction.store') }}" method="POST">
                @csrf
                <label for="review">Masukkan ulasan pelayanan</label>
                <textarea id="review" name="review" rows="6" placeholder="Contoh: Pelayanannya ramah, dokter menjelaskan dengan baik, tetapi antrean farmasi cukup lama.">{{ old('review', $predictionResult['input'] ?? '') }}</textarea>
                <div class="form-actions">
                    <button type="submit" class="button button-solid">Analisis Sekarang</button>
                    <button type="reset" class="button button-soft">Bersihkan</button>
                </div>
            </form>

            <aside class="prediction-result">
                <span class="mini-label">Hasil Prediksi</span>
                <h3>Sentimen: {{ ucfirst($predictionResult['label'] ?? 'negative') }}</h3>
                <p>{{ $predictionResult['explanation'] ?? 'Masukkan ulasan lalu tekan Analisis Sekarang untuk melihat hasil prediksi.' }}</p>
                @if (! empty($predictionResult['cleaned_text']))
                    <p><strong>Preprocessing:</strong> {{ $predictionResult['cleaned_text'] }}</p>
                @else
                    <p><strong>Preprocessing:</strong> Belum ada hasil preprocessing.</p>
                @endif
                <div class="tag-row">
                    <span class="tag">Confidence {{ number_format(($predictionResult['confidence'] ?? 0) * 100, 0) }}%</span>
                    <span class="tag">Driver {{ $predictionResult['driver'] ?? 'heuristic-fallback' }}</span>
                    <span class="tag">Model Lokal Siap Pakai</span>
                </div>
                <div class="prediction-live-preview">
                    <span class="mini-label">Highlight Kata Pengaruh</span>
                    <p class="prediction-highlighted-text">{!! $predictionResult['highlighted_html'] ?? 'Jalankan analisis untuk melihat kata yang mendorong hasil sentimen.' !!}</p>
                </div>
                <div class="chip-row">
                    @forelse (($predictionResult['highlights'] ?? []) as $highlight)
                        <span class="tag tag-{{ $highlight['effect'] }}">{{ $highlight['text'] }} | {{ $highlight['weight'] }}</span>
                    @empty
                        <span class="tag">Belum ada kata dominan</span>
                    @endforelse
                </div>
            </aside>
        </div>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <span class="eyebrow">Riwayat Uji Coba</span>
            <h2>Setiap pengujian tersimpan sehingga mudah ditunjukkan saat demo atau validasi sistem.</h2>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Input</th>
                        <th>Label</th>
                        <th>Confidence</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPredictions as $log)
                        <tr>
                            <td>{{ $log->input_text }}</td>
                            <td><span class="badge badge-{{ $log->predictedBadgeClass() }}">{{ $log->predictedDisplayLabel() }}</span></td>
                            <td>{{ number_format($log->confidence_score * 100, 0) }}%</td>
                            <td>{{ $log->created_at->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Belum ada riwayat prediksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
