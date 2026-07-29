<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Analisis Sentimen RSUD Ibnu Sina Gresik')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Fraunces:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sentimen-rsud.css') }}">
</head>
<body>
    <div class="page-transition-overlay" aria-hidden="true"></div>
    <div class="page-shell">
        <header class="site-header">
            <a href="{{ route('home') }}" class="brand-mark">
                <span class="brand-icon">RS</span>
                <span class="brand-copy">
                    <strong>SentimenCare</strong>
                    <small>RSUD Ibnu Sina Gresik</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="site-nav" id="site-nav">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ route('dataset') }}" class="{{ request()->routeIs('dataset*') ? 'is-active' : '' }}">Dataset</a>
                <a href="{{ route('preprocessing') }}" class="{{ request()->routeIs('preprocessing') ? 'is-active' : '' }}">Preprocessing</a>
                <a href="{{ route('results') }}" class="{{ request()->routeIs('results*') ? 'is-active' : '' }}">Hasil</a>
                <a href="{{ route('prediction') }}" class="{{ request()->routeIs('prediction*') ? 'is-active' : '' }}">Prediksi</a>
            </nav>

            <a href="{{ route('prediction') }}" class="button button-outline header-cta">Coba Prediksi</a>
        </header>

        <main class="page-content" id="page-content">
            @yield('content')
        </main>
    </div>
    <script>
        (() => {
            document.documentElement.classList.add('page-is-ready');

            const overlay = document.querySelector('.page-transition-overlay');
            const pageContent = document.getElementById('page-content');
            const navToggle = document.querySelector('.nav-toggle');
            const siteNav = document.getElementById('site-nav');
            let isNavigating = false;

            const closeMobileNav = () => {
                navToggle?.setAttribute('aria-expanded', 'false');
                siteNav?.classList.remove('is-open');
            };

            navToggle?.addEventListener('click', () => {
                const expanded = navToggle.getAttribute('aria-expanded') === 'true';
                navToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                siteNav?.classList.toggle('is-open', !expanded);
            });

            const updateActiveNav = (pathname) => {
                document.querySelectorAll('.site-nav a').forEach((link) => {
                    const linkUrl = new URL(link.href, window.location.origin);
                    const isHome = pathname === '/' && linkUrl.pathname === '/';
                    const isMatch = isHome || (pathname !== '/' && linkUrl.pathname !== '/' && pathname.startsWith(linkUrl.pathname));
                    link.classList.toggle('is-active', isMatch);
                });
            };

            const formatPercent = (value, digits = 1) => value === null || value === undefined ? '-' : `${(Number(value) * 100).toFixed(digits)}%`;
            const formatRating = (value) => value === null || value === undefined ? '-' : Number(value).toFixed(1);
            const formatConfidence = (value) => value === null || value === undefined ? '-' : `${Math.round(Number(value) * 100)}%`;

            const initResultsRefresh = () => {
                const refreshButton = document.querySelector('.js-results-refresh');
                const resultsDashboard = document.getElementById('results-dashboard');

                if (!refreshButton || !resultsDashboard?.dataset.snapshotUrl || refreshButton.dataset.bound === 'true') {
                    return;
                }

                refreshButton.dataset.bound = 'true';
                refreshButton.addEventListener('click', async () => {
                    const snapshotUrl = resultsDashboard.dataset.snapshotUrl;
                    refreshButton.disabled = true;
                    refreshButton.classList.add('is-loading');
                    resultsDashboard.classList.add('is-refreshing');

                    try {
                        const response = await fetch(snapshotUrl, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                        });

                        if (!response.ok) {
                            throw new Error('Gagal mengambil hasil batch terbaru.');
                        }

                        const payload = await response.json();
                        const batch = payload.batch;
                        const chart = payload.chart;
                        const reviews = payload.reviews ?? [];

                        const setText = (selector, value) => {
                            const node = document.querySelector(selector);
                            if (node) node.textContent = value;
                        };

                        const buildInsightList = (items, emptyTitle, emptyText) => {
                            if (!Array.isArray(items) || items.length === 0) {
                                return `<li><strong>${emptyTitle}</strong><span>${emptyText}</span></li>`;
                            }

                            return items.map((item) => `
                                <li>
                                    <strong>${item.theme}</strong>
                                    <span>${item.count} ulasan | ${item.share}%</span>
                                </li>
                            `).join('');
                        };

                        const buildCardList = (items, emptyMarkup, renderer) => {
                            if (!Array.isArray(items) || items.length === 0) {
                                return emptyMarkup;
                            }

                            return items.map(renderer).join('');
                        };

                        setText('#results-total-reviews', batch.total_reviews ?? 0);
                        setText('#results-positive-count', batch.positive_count ?? 0);
                        setText('#results-negative-count', batch.negative_count ?? 0);
                        setText('#results-accuracy', formatPercent(batch.accuracy_score));
                        setText('#results-f1', formatPercent(batch.f1_score));
                        setText('#results-batch-title', batch.title ?? 'Belum ada batch');
                        setText('#results-selected-title', batch.title ?? 'Belum ada batch');
                        setText('#results-selected-id', batch.id ?? '-');
                        setText('#results-positive-width-text', `${chart.positiveWidth ?? 0}%`);
                        setText('#results-negative-width-text', `${chart.negativeWidth ?? 0}%`);
                        setText('#results-ring-positive', `${chart.positiveWidth ?? 0}%`);
                        setText('#results-ring-negative', `${chart.negativeWidth ?? 0}%`);
                        setText('#results-ring-balance', Number(chart.positiveWidth ?? 0) >= Number(chart.negativeWidth ?? 0) ? 'Positif' : 'Negatif');
                        setText('#results-negative-summary', payload.insights?.negativeSummary ?? '');
                        setText('#results-positive-summary', payload.insights?.positiveSummary ?? '');
                        setText('#results-status-helper', batch.status_helper_text ?? '');
                        setText('#results-executive-condition', payload.insights?.executive?.condition ?? '-');
                        setText('#results-executive-headline', payload.insights?.executive?.headline ?? '');
                        setText('#results-executive-urgent', payload.insights?.executive?.urgent_focus ?? '');
                        setText('#results-executive-strength', payload.insights?.executive?.strength_focus ?? '');
                        setText('#results-executive-next-action', payload.insights?.executive?.next_action ?? '');
                        setText('#results-managerial-overview', payload.insights?.managerialSummary?.overview ?? '');
                        setText('#results-managerial-focus', payload.insights?.managerialSummary?.service_focus ?? '');
                        setText('#results-managerial-follow-up', payload.insights?.managerialSummary?.follow_up ?? '');
                        setText('#results-trend-summary', payload.insights?.trend?.summary ?? '');
                        setText('#results-simulation-headline', payload.insights?.impactSimulation?.headline ?? '');
                        setText('#results-simulation-before', `${Number(payload.insights?.impactSimulation?.before_negative_share ?? 0).toFixed(1)}%`);
                        setText('#results-simulation-after', `${Number(payload.insights?.impactSimulation?.after_negative_share ?? 0).toFixed(1)}%`);
                        setText('#results-simulation-recovered', payload.insights?.impactSimulation?.estimated_reviews_recovered ?? 0);

                        const positiveBar = document.getElementById('results-positive-width-bar');
                        const negativeBar = document.getElementById('results-negative-width-bar');
                        if (positiveBar) positiveBar.style.width = `${Math.max(Number(chart.positiveWidth ?? 0), 4)}%`;
                        if (negativeBar) negativeBar.style.width = `${Math.max(Number(chart.negativeWidth ?? 0), 4)}%`;

                        const sentimentRing = document.getElementById('results-sentiment-ring');
                        if (sentimentRing) {
                            const positiveWidth = Number(chart.positiveWidth ?? 0);
                            sentimentRing.style.background = `conic-gradient(#0f766e 0 ${positiveWidth}%, #b91c1c ${positiveWidth}% 100%)`;
                        }

                        const statusBadge = document.getElementById('results-status-badge');
                        if (statusBadge) {
                            statusBadge.textContent = batch.status_label ?? 'Uploaded';
                            statusBadge.className = `badge badge-${batch.status_badge_class ?? 'warning'}`;
                        }

                        const metricCopy = document.getElementById('results-metric-copy');
                        if (metricCopy) {
                            metricCopy.innerHTML = `Precision: ${formatPercent(batch.precision_score)}<br>Recall: ${formatPercent(batch.recall_score)}<br>Driver: ${batch.model_driver ?? '-'}`;
                        }

                        ['accuracy', 'precision', 'recall', 'f1'].forEach((metricKey) => {
                            const rawValue = Number(batch[`${metricKey}_score`] ?? 0) * 100;
                            const valueNode = document.querySelector(`[data-metric-key="${metricKey}"]`);
                            const barNode = document.querySelector(`[data-metric-bar="${metricKey}"]`);
                            if (valueNode) valueNode.textContent = `${rawValue.toFixed(1)}%`;
                            if (barNode) barNode.style.width = `${Math.max(rawValue, 4)}%`;
                        });

                        const notesRow = document.getElementById('results-summary-notes-row');
                        const notesValue = document.getElementById('results-summary-notes');
                        if (notesRow && notesValue) {
                            if (batch.summary_notes) {
                                notesRow.hidden = false;
                                notesValue.textContent = batch.summary_notes;
                            } else {
                                notesRow.hidden = true;
                            }
                        }

                        const errorNode = document.getElementById('results-last-error');
                        if (errorNode) {
                            if (batch.last_error_message) {
                                errorNode.hidden = false;
                                errorNode.textContent = batch.last_error_message;
                            } else {
                                errorNode.hidden = true;
                            }
                        }

                        const tableBody = document.getElementById('results-table-body');
                        if (tableBody) {
                            if (reviews.length === 0) {
                                tableBody.innerHTML = '<tr><td colspan="5">Belum ada hasil analisis untuk ditampilkan.</td></tr>';
                            } else {
                                tableBody.innerHTML = reviews.map((review) => `
                                    <tr>
                                        <td>${review.reviewer_name ?? '-'}</td>
                                        <td>${review.review_text ?? '-'}</td>
                                        <td>${formatRating(review.rating)}</td>
                                        <td><span class="badge badge-${review.sentiment_badge_class ?? 'warning'}">${review.sentiment_display_label ?? 'Belum Diproses'}</span></td>
                                        <td>${formatConfidence(review.confidence_score)}</td>
                                    </tr>
                                `).join('');
                            }
                        }

                        const improvementsList = document.getElementById('results-improvements-list');
                        if (improvementsList) {
                            improvementsList.innerHTML = buildInsightList(
                                payload.insights?.improvements ?? [],
                                'Belum cukup data negatif',
                                'Unggah dan proses batch untuk melihat tema perbaikan utama.',
                            );
                        }

                        const appreciationsList = document.getElementById('results-appreciations-list');
                        if (appreciationsList) {
                            appreciationsList.innerHTML = buildInsightList(
                                payload.insights?.appreciations ?? [],
                                'Belum cukup data positif',
                                'Unggah dan proses batch untuk melihat aspek yang paling diapresiasi pasien.',
                            );
                        }

                        const recommendationsGrid = document.getElementById('results-recommendations-grid');
                        if (recommendationsGrid) {
                            const recommendations = payload.insights?.recommendations ?? [];
                            recommendationsGrid.innerHTML = buildCardList(
                                recommendations,
                                `<article class="recommendation-card"><span class="mini-label">Belum Ada Rekomendasi</span><p>Unggah dan proses batch terlebih dahulu agar sistem dapat menyusun rekomendasi tindakan yang lebih relevan.</p></article>`,
                                (item) => `
                                    <article class="recommendation-card">
                                        <span class="mini-label">${item.theme}</span>
                                        <p>${item.action}</p>
                                    </article>
                                `,
                            );
                        }

                        const priorityGrid = document.getElementById('results-priority-grid');
                        if (priorityGrid) {
                            const priorities = payload.insights?.priorityMatrix ?? [];
                            priorityGrid.innerHTML = buildCardList(
                                priorities,
                                `<article class="priority-card"><span class="mini-label">Belum Ada Data</span><h3>Peta prioritas belum tersedia</h3><p>Proses batch terlebih dahulu agar sistem dapat memetakan prioritas masalah layanan.</p></article>`,
                                (item) => `
                                    <article class="priority-card">
                                        <span class="mini-label">${item.priority}</span>
                                        <h3>${item.theme}</h3>
                                        <p>${item.count} ulasan | ${item.share}% dari sentimen negatif</p>
                                        <div class="priority-meta">
                                            <span>Frekuensi: ${item.frequency}</span>
                                            <span>Dampak: ${item.impact}</span>
                                        </div>
                                    </article>
                                `,
                            );
                        }

                        const trendBars = document.getElementById('results-trend-bars');
                        if (trendBars) {
                            const points = payload.insights?.trend?.points ?? [];
                            trendBars.innerHTML = buildCardList(
                                points,
                                '<p>Belum ada data tren yang cukup untuk ditampilkan.</p>',
                                (item) => `
                                    <article class="trend-bar-card">
                                        <div class="trend-bar-stack">
                                            <div class="trend-bar-fill positive" style="height: ${Math.max(Number(item.positive_share ?? 0), 6)}%"></div>
                                            <div class="trend-bar-fill negative" style="height: ${Math.max(Number(item.negative_share ?? 0), 6)}%"></div>
                                        </div>
                                        <strong>${item.label}</strong>
                                        <span>${item.processed_at ?? ''}</span>
                                    </article>
                                `,
                            );
                        }

                        const alertGrid = document.getElementById('results-alert-grid');
                        if (alertGrid) {
                            const alerts = payload.insights?.alerts ?? [];
                            alertGrid.innerHTML = buildCardList(
                                alerts,
                                `<article class="alert-card alert-card-low"><span class="mini-label">INFO</span><h3>Belum ada peringatan penting</h3><p>Kondisi batch saat ini belum memunculkan alert prioritas tinggi.</p><strong>Lanjutkan monitoring rutin pada batch berikutnya.</strong></article>`,
                                (item) => `
                                    <article class="alert-card alert-card-${item.level}">
                                        <span class="mini-label">${String(item.level ?? '').toUpperCase()}</span>
                                        <h3>${item.title}</h3>
                                        <p>${item.message}</p>
                                        <strong>${item.action}</strong>
                                    </article>
                                `,
                            );
                        }

                        const matrixNode = document.getElementById('results-confusion-matrix');
                        if (matrixNode && Array.isArray(batch.confusion_matrix) && Array.isArray(batch.evaluation_labels)) {
                            const header = ['<div class="matrix-label empty"></div>']
                                .concat(batch.evaluation_labels.map((label) => `<div class="matrix-label">Prediksi ${label.charAt(0).toUpperCase() + label.slice(1)}</div>`))
                                .join('');

                            const rows = batch.confusion_matrix.map((row, rowIndex) => {
                                const actualLabel = batch.evaluation_labels[rowIndex] ?? '-';
                                const rowCells = row.map((value, columnIndex) => `<div class="matrix-cell ${rowIndex === columnIndex ? 'hot' : ''}">${value}</div>`).join('');
                                return `<div class="matrix-label">Aktual ${actualLabel.charAt(0).toUpperCase() + actualLabel.slice(1)}</div>${rowCells}`;
                            }).join('');

                            matrixNode.innerHTML = header + rows;
                        }
                    } catch (error) {
                        window.alert(error.message || 'Refresh hasil gagal.');
                    } finally {
                        refreshButton.disabled = false;
                        refreshButton.classList.remove('is-loading');
                        resultsDashboard.classList.remove('is-refreshing');
                    }
                });
            };

            const initPageQuickNav = () => {
                const quickNav = document.querySelector('[data-page-quick-nav]');
                if (!quickNav) {
                    return;
                }

                const items = Array.from(quickNav.querySelectorAll('[data-results-target]'));
                const sections = items
                    .map((item) => ({
                        item,
                        section: document.getElementById(item.dataset.resultsTarget),
                    }))
                    .filter((entry) => entry.section);

                if (sections.length === 0) {
                    quickNav.hidden = true;
                    return;
                }

                quickNav.hidden = false;

                items.forEach((item) => {
                    if (item.dataset.bound === 'true') {
                        return;
                    }

                    item.dataset.bound = 'true';
                    item.addEventListener('click', (event) => {
                        const targetId = item.dataset.resultsTarget;
                        const targetSection = document.getElementById(targetId);
                        if (!targetSection) {
                            return;
                        }

                        event.preventDefault();
                        targetSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start',
                        });
                    });
                });

                const syncActiveSection = () => {
                    const offset = window.innerHeight * 0.24;
                    let active = sections[0];

                    sections.forEach((entry) => {
                        const rect = entry.section.getBoundingClientRect();
                        if (rect.top - offset <= 0) {
                            active = entry;
                        }
                    });

                    items.forEach((item) => item.classList.toggle('is-active', item === active.item));
                };

                syncActiveSection();
                if (quickNav.dataset.scrollBound !== 'true') {
                    quickNav.dataset.scrollBound = 'true';
                    window.addEventListener('scroll', syncActiveSection, { passive: true });
                }
            };

            const initAsyncGetForms = () => {
                document.querySelectorAll('form[data-async-get]').forEach((form) => {
                    if (form.dataset.bound === 'true') {
                        return;
                    }

                    form.dataset.bound = 'true';
                    form.addEventListener('submit', (event) => {
                        event.preventDefault();
                        const action = form.getAttribute('action') || window.location.href;
                        const url = new URL(action, window.location.origin);
                        const params = new URLSearchParams(new FormData(form));

                        params.forEach((value, key) => {
                            if (String(value).trim() === '') {
                                params.delete(key);
                            }
                        });

                        url.search = params.toString();
                        navigateTo(url.toString(), true);
                    });
                });
            };

            const hydratePage = () => {
                closeMobileNav();
                initResultsRefresh();
                initPageQuickNav();
                initAsyncGetForms();
                updateActiveNav(window.location.pathname);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            };

            const navigateTo = async (targetUrl, pushState = true) => {
                if (isNavigating || !pageContent) return;

                isNavigating = true;
                closeMobileNav();
                overlay?.classList.add('is-visible');
                pageContent.classList.add('is-switching');

                try {
                    const response = await fetch(targetUrl, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html',
                        },
                    });

                    if (!response.ok) {
                        window.location.href = targetUrl;
                        return;
                    }

                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const nextContent = doc.querySelector('#page-content');

                    if (!nextContent) {
                        window.location.href = targetUrl;
                        return;
                    }

                    await new Promise((resolve) => window.setTimeout(resolve, 140));
                    pageContent.innerHTML = nextContent.innerHTML;
                    document.title = doc.title;

                    if (pushState) {
                        window.history.pushState({}, '', targetUrl);
                    }

                    pageContent.classList.remove('is-switching');
                    pageContent.classList.add('is-entering');
                    window.setTimeout(() => pageContent.classList.remove('is-entering'), 260);
                    hydratePage();
                } catch (_error) {
                    window.location.href = targetUrl;
                } finally {
                    overlay?.classList.remove('is-visible');
                    isNavigating = false;
                }
            };

            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[href]');
                if (!link) return;

                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || link.target === '_blank' || link.hasAttribute('download') || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                const targetUrl = new URL(href, window.location.origin);
                if (targetUrl.origin !== window.location.origin) {
                    return;
                }

                const isNavigationTarget = link.closest('.site-nav') || link.closest('.header-cta');
                if (!isNavigationTarget) {
                    return;
                }

                if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
                    event.preventDefault();
                    closeMobileNav();
                    return;
                }

                event.preventDefault();
                navigateTo(targetUrl.toString(), true);
            });

            window.addEventListener('popstate', () => {
                navigateTo(window.location.href, false);
            });

            hydratePage();
        })();
    </script>
</body>
</html>
