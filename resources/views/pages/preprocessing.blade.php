@extends('layouts.app')

@section('title', 'Preprocessing | Analisis Sentimen RSUD Ibnu Sina Gresik')

@section('content')
    <section class="page-hero page-hero-preprocessing">
        <span class="eyebrow">Preprocessing</span>
        <h1>Tahapan pembersihan teks sebelum model Naive Bayes melakukan klasifikasi.</h1>
        <p>Penjelasan ini membantu memperkuat metodologi penelitian dan alur text mining yang dipakai sistem.</p>
    </section>

    <div class="page-quick-nav" data-page-quick-nav aria-label="Navigasi cepat halaman preprocessing">
        <a href="#preprocessing-assets-section" class="page-quick-nav__item is-active" data-results-target="preprocessing-assets-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Aset</span>
        </a>
        <a href="#preprocessing-steps-section" class="page-quick-nav__item" data-results-target="preprocessing-steps-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Tahapan</span>
        </a>
        <a href="#preprocessing-example-section" class="page-quick-nav__item" data-results-target="preprocessing-example-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Transformasi</span>
        </a>
        <a href="#preprocessing-feature-section" class="page-quick-nav__item" data-results-target="preprocessing-feature-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Representasi Fitur</span>
        </a>
        <a href="#preprocessing-lexicon-section" class="page-quick-nav__item" data-results-target="preprocessing-lexicon-section">
            <span class="page-quick-nav__dot"></span>
            <span class="page-quick-nav__label">Leksikon</span>
        </a>
    </div>

    <section class="content-section" id="preprocessing-assets-section">
        <div class="stats-grid">
            <article class="stat-card">
                <span>Kamus Slang</span>
                <strong>{{ number_format($preprocessing['assetCounts']['slang'], 0, ',', '.') }}</strong>
                <p>Pasangan slang-normalisasi yang siap dipakai pada tahap normalisasi kata.</p>
            </article>
            <article class="stat-card">
                <span>Stopwords</span>
                <strong>{{ number_format($preprocessing['assetCounts']['stopwords'], 0, ',', '.') }}</strong>
                <p>Kata umum yang dibuang agar model fokus pada kata yang lebih informatif.</p>
            </article>
            <article class="stat-card">
                <span>Leksikon Positif</span>
                <strong>{{ number_format($preprocessing['assetCounts']['positive'], 0, ',', '.') }}</strong>
                <p>Daftar kata apresiatif yang membantu pembacaan sentimen.</p>
            </article>
            <article class="stat-card">
                <span>Leksikon Negatif</span>
                <strong>{{ number_format($preprocessing['assetCounts']['negative'], 0, ',', '.') }}</strong>
                <p>Daftar kata keluhan yang mendukung identifikasi sentimen negatif.</p>
            </article>
        </div>
    </section>

    <section class="content-section" id="preprocessing-steps-section">
        <div class="timeline-grid">
            <article class="timeline-card">
                <span>01</span>
                <h3>Case Folding</h3>
                <p>Mengubah seluruh huruf menjadi lowercase agar kata memiliki bentuk yang konsisten.</p>
            </article>
            <article class="timeline-card">
                <span>02</span>
                <h3>Tokenizing</h3>
                <p>Memecah kalimat menjadi token agar setiap kata dapat diproses sebagai unit analisis.</p>
            </article>
            <article class="timeline-card">
                <span>03</span>
                <h3>Stopword Removal</h3>
                <p>Menghapus kata umum yang kurang memberikan pengaruh pada analisis sentimen.</p>
            </article>
            <article class="timeline-card">
                <span>04</span>
                <h3>Stemming</h3>
                <p>Mengubah kata ke bentuk dasar agar variasi kata dapat dipetakan dengan lebih baik.</p>
            </article>
        </div>
    </section>

    <section class="content-section accent-section" id="preprocessing-example-section">
        <div class="section-heading">
            <span class="eyebrow">Contoh Transformasi</span>
            <h2>Visual sederhana ini membantu menjelaskan proses text mining secara lebih runtut.</h2>
        </div>

        <div class="process-card">
            <div class="process-row">
                <span>Kalimat Asli</span>
                <p>{{ $preprocessing['example']['original'] }}</p>
            </div>
            <div class="process-row">
                <span>Case Folding</span>
                <p>{{ $preprocessing['example']['caseFolded'] }}</p>
            </div>
            <div class="process-row">
                <span>Tokenizing</span>
                <p>[{{ implode(', ', $preprocessing['example']['tokenized']) }}]</p>
                <small>{{ $preprocessing['example']['counts']['original'] }} token awal</small>
            </div>
            <div class="process-row">
                <span>Normalisasi Slang</span>
                <p>[{{ implode(', ', $preprocessing['example']['normalized']) }}]</p>
                <small>Kata tidak baku diseragamkan sebelum dibersihkan lebih lanjut.</small>
            </div>
            <div class="process-row">
                <span>Stopword Removal</span>
                <p>[{{ implode(', ', $preprocessing['example']['stopwordRemoved']) }}]</p>
                <small>{{ $preprocessing['example']['counts']['stopwordRemoved'] }} token tersisa setelah kata umum dibuang</small>
            </div>
            <div class="process-row">
                <span>Stemming</span>
                <p>[{{ implode(', ', $preprocessing['example']['stemmed']) }}]</p>
                <small>{{ $preprocessing['example']['counts']['stemmed'] }} token akhir siap masuk ke representasi fitur</small>
            </div>
        </div>
    </section>

    <section class="content-section">
        <div class="grid-two">
            <article class="info-card">
                <span class="mini-label">Contoh Normalisasi</span>
                <h3>Slang ke bentuk baku</h3>
                <div class="pair-list">
                    @foreach ($preprocessing['samples']['slang'] as $sample)
                        <div class="pair-item">
                            <strong>{{ $sample['from'] }}</strong>
                            <span>{{ $sample['to'] }}</span>
                        </div>
                    @endforeach
                </div>
            </article>
            <article class="info-card">
                <span class="mini-label">Contoh Stopwords</span>
                <h3>Kata umum yang dihapus</h3>
                <div class="chip-row">
                    @foreach ($preprocessing['samples']['stopwords'] as $sample)
                        <span class="tag">{{ $sample }}</span>
                    @endforeach
                </div>
            </article>
        </div>
    </section>

    <section class="content-section tint-section" id="preprocessing-feature-section">
        <div class="section-heading">
            <span class="eyebrow">Representasi Fitur</span>
            <h2>Setelah preprocessing, teks diubah menjadi representasi numerik yang siap dipelajari oleh Naive Bayes.</h2>
        </div>

        <div class="timeline-grid">
            <article class="timeline-card">
                <span>05</span>
                <h3>TF-IDF</h3>
                <p>Token hasil preprocessing diberi bobot berdasarkan seberapa penting kata tersebut pada dokumen dan keseluruhan korpus.</p>
            </article>
            <article class="timeline-card">
                <span>06</span>
                <h3>Pembentukan Label</h3>
                <p>Rating tinggi diarahkan ke sentimen positif, sedangkan rating rendah diarahkan ke sentimen negatif sesuai mode biner sistem.</p>
            </article>
            <article class="timeline-card">
                <span>07</span>
                <h3>Training Model</h3>
                <p>Vektor TF-IDF dan label dipakai untuk melatih model Multinomial Naive Bayes agar bisa mengenali pola sentimen.</p>
            </article>
            <article class="timeline-card">
                <span>08</span>
                <h3>Prediksi & Evaluasi</h3>
                <p>Model kemudian memprediksi sentimen dan dinilai memakai accuracy, precision, recall, F1-score, serta confusion matrix.</p>
            </article>
        </div>
    </section>

    <section class="content-section" id="preprocessing-lexicon-section">
        <div class="grid-two">
            <article class="info-card">
                <span class="mini-label">Leksikon Positif</span>
                <h3>Contoh kata bernada apresiatif</h3>
                <div class="chip-row">
                    @foreach ($preprocessing['samples']['positive'] as $sample)
                        <span class="tag">{{ $sample }}</span>
                    @endforeach
                </div>
            </article>
            <article class="info-card">
                <span class="mini-label">Leksikon Negatif</span>
                <h3>Contoh kata bernada keluhan</h3>
                <div class="chip-row">
                    @foreach ($preprocessing['samples']['negative'] as $sample)
                        <span class="tag">{{ $sample }}</span>
                    @endforeach
                </div>
            </article>
        </div>
    </section>
@endsection
