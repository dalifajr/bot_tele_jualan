<div data-m3-island="custom-payments-kpi">
    <div class="row g-2 g-md-3 mb-3 mb-md-4">
        {{-- KPI 1: Menunggu Bayar --}}
        <div class="col-6 col-xl-3">
            <div class="cp-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="cp-kpi-label">{{ __('Menunggu Bayar') }}</span>
                    <span class="cp-kpi-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-hourglass-half"></i>
                    </span>
                </div>
                <div>
                    <div class="cp-kpi-value fw-bold text-body">{{ number_format($stats['pending_count']) }}</div>
                    <div class="small text-muted cp-tabular text-truncate mt-1">
                        Rp {{ number_format($stats['pending_amount'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 2: Lunas Terverifikasi --}}
        <div class="col-6 col-xl-3">
            <div class="cp-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="cp-kpi-label">{{ __('Lunas') }}</span>
                    <span class="cp-kpi-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-circle-check"></i>
                    </span>
                </div>
                <div>
                    <div class="cp-kpi-value fw-bold text-success">{{ number_format($stats['paid_count']) }}</div>
                    <div class="small text-muted cp-tabular text-truncate mt-1">
                        <i class="fas fa-bolt text-primary me-1"></i>{{ number_format($stats['paid_auto_count']) }} {{ __('Auto Listener') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 3: Total Nominal Lunas --}}
        <div class="col-6 col-xl-3">
            <div class="cp-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="cp-kpi-label">{{ __('Total Masuk') }}</span>
                    <span class="cp-kpi-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-sack-dollar"></i>
                    </span>
                </div>
                <div>
                    <div class="cp-kpi-value fw-bold text-primary">Rp {{ number_format($stats['paid_amount'], 0, ',', '.') }}</div>
                    <div class="small text-muted cp-tabular text-truncate mt-1">
                        {{ __('Bulan ini:') }} Rp {{ number_format($stats['paid_month_amount'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 4: Kedaluwarsa / Batal --}}
        <div class="col-6 col-xl-3">
            <div class="cp-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="cp-kpi-label">{{ __('Expired / Batal') }}</span>
                    <span class="cp-kpi-icon bg-secondary bg-opacity-10 text-secondary">
                        <i class="fas fa-ban"></i>
                    </span>
                </div>
                <div>
                    <div class="cp-kpi-value fw-bold text-body">{{ number_format($stats['inactive_count']) }}</div>
                    <div class="small text-muted text-truncate mt-1">{{ __('Dapat diperpanjang / hapus') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
