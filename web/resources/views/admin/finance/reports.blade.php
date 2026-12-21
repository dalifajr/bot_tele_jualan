@extends('layouts.app')

@section('title', __('Laporan Keuangan & Laba Rugi (P&L)'))

@section('content')
@php
    $isDeferred = (bool) ($deferred ?? false);
    $exportParams = [
        'preset' => $period['preset'],
        'start_date' => $period['start']->format('Y-m-d'),
        'end_date' => $period['end']->format('Y-m-d'),
    ];
@endphp

<div class="container-fluid px-0">
    {{-- Header & Export Controls --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h4 fw-bold mb-0 d-flex align-items-center gap-2" style="color: var(--on-surface);">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 38px; height: 38px; background: var(--primary-container); color: var(--on-primary-container);">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </span>
                    <span>{{ __('Laporan Keuangan & Laba Rugi (P&L)') }}</span>
                </h1>
                <button type="button"
                        id="financeHydratePill"
                        class="m3-sync-pill {{ $isDeferred ? 'is-loading' : 'is-synced' }}"
                        title="{{ __('Klik untuk menghitung ulang laporan P&L secara live') }}">
                    <span class="m3-inline-spinner is-xs {{ $isDeferred ? '' : 'd-none' }}" id="financeHydrateSpinner" aria-hidden="true"></span>
                    <i class="fas fa-check-circle {{ $isDeferred ? 'd-none' : '' }}" id="financeHydrateIcon" aria-hidden="true"></i>
                    <span id="financeHydrateText">{{ $isDeferred ? __('Menghitung P&L...') : __('Tersinkron') }}</span>
                </button>
            </div>
            <p class="text-secondary mb-0 small">
                {{ __('Ringkasan akuntansi terpadu: Omzet Kotor, Pendapatan Bersih Platform, Komisi Seller, Fee Rekber, Arus Kas Dompet, serta Neraca Kewajiban (Liabilitas).') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a id="financeExportCsvBtn" href="{{ route('admin.finance.reports.export-csv', $exportParams) }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                <i class="fas fa-file-csv me-1"></i>{{ __('Ekspor CSV (Excel)') }}
            </a>
            <a id="financeExportPdfBtn" href="{{ route('admin.finance.reports.export-pdf', $exportParams) }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                <i class="fas fa-file-pdf me-1"></i>{{ __('Unduh Laporan PDF') }}
            </a>
        </div>
    </div>

    {{-- Period Filter Bar --}}
    <div class="card border-0 mb-4" style="border-radius: 20px; background: var(--surface-container-low); border: 1px solid var(--outline-variant) !important;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.finance.reports') }}" id="financeFilterForm" class="row g-2 align-items-end">
                <input type="hidden" name="tab" id="financeActiveTabInput" value="{{ $activeTab }}">
                <div class="col-12 col-md-auto">
                    <div class="d-flex flex-nowrap overflow-x-auto gap-1.5 pb-1" style="scrollbar-width: thin;">
                        @foreach([
                            'today' => __('Hari Ini'),
                            '7d' => __('7 Hari'),
                            '30d' => __('30 Hari'),
                            'this_month' => __('Bulan Ini'),
                            'last_month' => __('Bulan Lalu'),
                            'this_year' => __('Tahun Ini'),
                        ] as $pKey => $pLabel)
                        <a href="{{ route('admin.finance.reports', ['tab' => $activeTab, 'preset' => $pKey]) }}"
                           data-finance-soft-nav="true"
                           data-finance-preset="{{ $pKey }}"
                           class="btn btn-sm rounded-pill px-3 text-nowrap flex-shrink-0 {{ $period['preset'] === $pKey ? 'btn-primary fw-semibold' : 'btn-outline-secondary' }}">
                            {{ $pLabel }}
                        </a>
                        @endforeach
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary mb-1">{{ __('Dari Tanggal') }}</label>
                    <input type="date" name="start_date" id="financeStartDateInput" class="form-control form-control-sm" value="{{ $period['start']->format('Y-m-d') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary mb-1">{{ __('Sampai Tanggal') }}</label>
                    <input type="date" name="end_date" id="financeEndDateInput" class="form-control form-control-sm" value="{{ $period['end']->format('Y-m-d') }}">
                </div>
                <div class="col-12 col-md-auto">
                    <input type="hidden" name="preset" value="custom">
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                        <i class="fas fa-filter me-1"></i>{{ __('Terapkan Rentang') }}
                    </button>
                </div>
                <div class="col-12 col-md text-md-end small text-secondary" id="financeActivePeriodLabel">
                    <i class="far fa-calendar-check me-1"></i>{{ __('Periode Aktif') }}: <strong>{{ $period['label'] }}</strong>
                    ({{ $period['start']->format('d M Y') }} – {{ $period['end']->format('d M Y') }})
                </div>
            </form>
        </div>
    </div>

    {{-- Deferred Content Island --}}
    <div id="financeReportContentContainer" data-m3-island="admin-finance-content">
        @if(!$isDeferred && $report !== null)
            @include('admin.finance.partials.content')
        @else
            <div class="row g-3 mb-4">
                @for($k = 0; $k < 4; $k++)
                <div class="col-6 col-xl-3">
                    <div class="m3-deferred-card-loader" style="min-height: 112px;">
                        <span class="m3-inline-spinner" aria-hidden="true"></span>
                        <span class="small fw-semibold">{{ __('Menghitung metrik...') }}</span>
                    </div>
                </div>
                @endfor
            </div>
            <div class="m3-deferred-card-loader" style="min-height: 260px;">
                <span class="m3-inline-spinner is-lg" aria-hidden="true"></span>
                <div class="fw-bold text-body mt-1">{{ __('Memuat Laporan Keuangan & Laba Rugi (P&L)...') }}</div>
                <div class="small text-muted">{{ __('Mengagregasi pesanan, komisi seller, rekber, top-up dompet, dan buku besar pada periode terpilih.') }}</div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const hydrateBaseUrl = @json(route('admin.finance.reports.hydrate'));
    const shouldHydrateInitial = @json($isDeferred);
    const container = document.getElementById('financeReportContentContainer');
    const pill = document.getElementById('financeHydratePill');
    const pillSpinner = document.getElementById('financeHydrateSpinner');
    const pillIcon = document.getElementById('financeHydrateIcon');
    const pillText = document.getElementById('financeHydrateText');

    function setLoadingState(isLoading) {
        if (pill) {
            pill.classList.remove('is-loading', 'is-synced', 'is-warn');
            if (isLoading) {
                pill.classList.add('is-loading');
                if (pillSpinner) pillSpinner.classList.remove('d-none');
                if (pillIcon) pillIcon.classList.add('d-none');
                if (pillText) pillText.textContent = @json(__('Menghitung P&L...'));
            }
        }
    }

    function showContainerSpinner() {
        if (!container) return;
        container.innerHTML = `
            <div class="m3-deferred-card-loader" style="min-height: 260px;">
                <span class="m3-inline-spinner is-lg" aria-hidden="true"></span>
                <div class="fw-bold text-body mt-1">{{ __('Memuat Laporan Keuangan & Laba Rugi (P&L)...') }}</div>
                <div class="small text-muted">{{ __('Mengagregasi data pada periode & tab terpilih.') }}</div>
            </div>
        `;
    }

    async function loadFinanceData(paramsObj, pushUrl) {
        if (!window.M3Deferred || !container) return;
        setLoadingState(true);

        const qs = new URLSearchParams(paramsObj || window.location.search);
        const hydrateUrl = hydrateBaseUrl + (qs.toString() ? '?' + qs.toString() : '');

        if (pushUrl) {
            const pageUrl = @json(route('admin.finance.reports')) + (qs.toString() ? '?' + qs.toString() : '');
            try { window.history.pushState({}, '', pageUrl); } catch (e) {}
        }

        try {
            const res = await window.M3Deferred.fetchJson('admin-finance-hydrate', hydrateUrl, { method: 'GET' });
            if (!res.ok || !res.data || !res.data.success) throw new Error('Hydrate failed');
            const d = res.data;

            container.innerHTML = d.html || '';
            container.classList.remove('m3-deferred-fade-in');
            void container.offsetWidth;
            container.classList.add('m3-deferred-fade-in');
            if (typeof window.scrollActiveM3TabIntoView === 'function') {
                window.scrollActiveM3TabIntoView(container);
            }

            if (d.active_tab) {
                const tabIn = document.getElementById('financeActiveTabInput');
                if (tabIn) tabIn.value = d.active_tab;
            }
            if (d.start_date) {
                const sIn = document.getElementById('financeStartDateInput');
                if (sIn) sIn.value = d.start_date;
            }
            if (d.end_date) {
                const eIn = document.getElementById('financeEndDateInput');
                if (eIn) eIn.value = d.end_date;
            }
            if (d.period_html) {
                const pEl = document.getElementById('financeActivePeriodLabel');
                if (pEl) pEl.innerHTML = d.period_html;
            }
            if (d.export_csv_url) {
                const csvBtn = document.getElementById('financeExportCsvBtn');
                if (csvBtn) csvBtn.href = d.export_csv_url;
            }
            if (d.export_pdf_url) {
                const pdfBtn = document.getElementById('financeExportPdfBtn');
                if (pdfBtn) pdfBtn.href = d.export_pdf_url;
            }

            // Update preset button active classes
            if (d.preset) {
                document.querySelectorAll('[data-finance-preset]').forEach((btn) => {
                    const active = btn.getAttribute('data-finance-preset') === d.preset;
                    btn.classList.toggle('btn-primary', active);
                    btn.classList.toggle('fw-semibold', active);
                    btn.classList.toggle('btn-outline-secondary', !active);
                });
            }

            if (pill) {
                pill.classList.remove('is-loading', 'is-warn');
                pill.classList.add('is-synced');
                if (pillSpinner) pillSpinner.classList.add('d-none');
                if (pillIcon) {
                    pillIcon.classList.remove('d-none', 'fa-triangle-exclamation');
                    pillIcon.classList.add('fa-check-circle');
                }
                if (pillText) pillText.textContent = '{{ __("Tersinkron") }} • ' + (d.hydrated_at || '');
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (pill) {
                pill.classList.remove('is-loading', 'is-synced');
                pill.classList.add('is-warn');
                if (pillSpinner) pillSpinner.classList.add('d-none');
                if (pillIcon) {
                    pillIcon.classList.remove('d-none', 'fa-check-circle');
                    pillIcon.classList.add('fa-triangle-exclamation');
                }
                if (pillText) pillText.textContent = @json(__('Gagal memuat — klik ulang'));
            }
            container.innerHTML = `
                <div class="alert alert-warning rounded-4 d-flex align-items-center justify-content-between gap-2">
                    <span class="small">{{ __('Gagal memuat data laporan keuangan. Silakan coba lagi.') }}</span>
                    <button type="button" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold" id="financeRetryBtn">{{ __('Coba Lagi') }}</button>
                </div>
            `;
            document.getElementById('financeRetryBtn')?.addEventListener('click', () => {
                showContainerSpinner();
                loadFinanceData(null, false);
            });
        }
    }

    // Zero-reload period preset & tab navigation
    document.addEventListener('click', function (e) {
        const link = e.target.closest('[data-finance-soft-nav="true"]');
        if (!link || !link.href) return;
        e.preventDefault();
        try {
            const url = new URL(link.href, window.location.origin);
            showContainerSpinner();
            loadFinanceData(url.searchParams, true);
        } catch (err) {
            window.location.href = link.href;
        }
    });

    document.getElementById('financeFilterForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        const params = new URLSearchParams();
        for (const [k, v] of fd.entries()) {
            if (v !== null && v !== '') params.set(k, String(v));
        }
        showContainerSpinner();
        loadFinanceData(params, true);
    });

    if (pill) {
        pill.addEventListener('click', () => {
            showContainerSpinner();
            loadFinanceData(null, false);
        });
    }

    if (shouldHydrateInitial) {
        window.requestAnimationFrame(() => loadFinanceData(null, false));
    }
})();
</script>
@endpush
