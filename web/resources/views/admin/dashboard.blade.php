@extends('layouts.app')

@section('title', __('Admin Dashboard'))
@section('page_subtitle', __('Ringkasan (:period)', ['period' => $periodLabel]))

@push('styles')
<style>
    .lift-hover {
        transition: transform 180ms cubic-bezier(0.2, 0, 0, 1), border-color 180ms ease;
    }
    .lift-hover:hover {
        transform: translateY(-2px);
        border-color: var(--primary) !important;
    }
    .hero-admin-banner {
        background: var(--primary-container);
        color: var(--on-primary-container);
        min-height: 200px;
        border-radius: var(--radius-lg);
        border: 1px solid var(--outline-variant);
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .hero-pattern {
        position: absolute;
        top: 0; right: 0; bottom: 0; left: 0;
        opacity: 0.08;
        background-image: radial-gradient(var(--on-primary-container) 1.5px, transparent 1.5px);
        background-size: 20px 20px;
    }
    .floating-stats-container {
        margin-top: -48px;
    }
    @media (max-width: 767.98px) {
        .floating-stats-container {
            margin-top: 1rem;
        }
    }
</style>
@endpush

@section('content')
@php
    $adminUser = Auth::user();
    $hasActiveFilter = !empty($productId) || ($period !== '24_hours');
@endphp

<!-- Hero Section (Flat Material You Tonal Surface — Aligned with Seller Dashboard) -->
<div class="position-relative mb-4">
    <div class="hero-admin-banner p-4 p-md-5 overflow-hidden position-relative">
        <div class="hero-pattern"></div>

        <div class="position-relative z-1 d-flex flex-column flex-lg-row justify-content-between align-items-start gap-3">
            <div class="flex-grow-1 min-w-0">
                <span class="badge bg-body text-primary border rounded-pill px-3 py-1.5 mb-2 text-uppercase tracking-wider fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                    <i class="fas fa-shield-halved me-1 text-primary"></i> {{ __('Admin Portal') }}
                </span>
                <h1 class="fw-bold mb-2 fs-2 fs-md-1" style="color: var(--on-primary-container);">
                    {{ __('Selamat Datang,') }} {{ $adminUser->full_name ?? $adminUser->username ?? 'Admin' }}
                </h1>
                <p class="mb-0 fs-6 opacity-85 fw-normal" style="color: var(--on-primary-container);">
                    {{ __('Ringkasan performa toko, pendapatan, komisi platform, dan operasional dalam :period.', ['period' => $periodLabel]) }}
                </p>
            </div>

            <form action="{{ route('admin.dashboard') }}" method="GET" class="row g-2 align-items-center align-self-start ms-lg-auto pt-1 w-100 w-lg-auto m-0">
                <div class="col-6 col-lg-auto px-0 pe-1 pe-lg-2">
                    <select name="product_id" class="form-select form-select-sm rounded-pill px-3 py-2 bg-body text-body fw-semibold border w-100" style="min-width: 0; max-width: 240px;" onchange="this.form.submit()" aria-label="{{ __('Filter Produk') }}">
                        <option value="">{{ __('Semua Produk') }}</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>
                                {{ $p->is_suspended ? '[Suspend] ' : '' }}{{ Str::limit($p->name, 28) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-auto px-0 ps-1 ps-lg-0">
                    <select name="period" class="form-select form-select-sm rounded-pill px-3 py-2 bg-body text-body fw-semibold border w-100" style="min-width: 0;" onchange="this.form.submit()" aria-label="{{ __('Rentang Waktu') }}">
                        <option value="24_hours" {{ $period == '24_hours' ? 'selected' : '' }}>{{ __('24 Jam Terakhir') }}</option>
                        <option value="7_days" {{ $period == '7_days' ? 'selected' : '' }}>{{ __('7 Hari Terakhir') }}</option>
                        <option value="30_days" {{ $period == '30_days' ? 'selected' : '' }}>{{ __('30 Hari Terakhir') }}</option>
                        <option value="6_months" {{ $period == '6_months' ? 'selected' : '' }}>{{ __('6 Bulan Terakhir') }}</option>
                        <option value="all_time" {{ $period == 'all_time' ? 'selected' : '' }}>{{ __('Sepanjang Waktu') }}</option>
                    </select>
                </div>
                @if($hasActiveFilter)
                <div class="col-12 col-lg-auto px-0 ps-lg-2">
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm bg-body text-body border rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center justify-content-center gap-1 w-100 w-lg-auto" title="{{ __('Reset Filter') }}">
                        <i class="fas fa-rotate-left small"></i>
                        <span>{{ __('Reset') }}</span>
                    </a>
                </div>
                @endif
            </form>
        </div>
    </div>

    <!-- Floating Primary Revenue KPI Cards (Swipeable Carousel on Mobile, 4x1 Grid on Desktop) -->
    <div class="container-fluid px-0 px-md-3 floating-stats-container">
        <div class="row g-2 g-md-3 m3-kpi-carousel-track" data-m3-kpi-track data-m3-kpi-dots="adminPrimaryKpiDots">
            <!-- 1. Total Revenue (Primary Tonal Highlight) -->
            <div class="col-6 col-lg-3 m3-kpi-slide">
                <div class="card h-100 overflow-hidden lift-hover seller-stat-card-gradient seller-stat-card-wallet">
                    <div class="card-body p-3 p-md-4 position-relative d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge bg-body text-primary border px-2.5 px-md-3 py-1 mb-2 small fw-bold text-uppercase" style="font-size: 0.68rem; border-radius: var(--radius-pill);">{{ __('Total Pendapatan') }}</span>
                            <h3 class="fw-bold mb-2 h4 h2-md m3-tabular-nums">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2" style="font-size: 0.76rem; border-top: 1px solid rgba(var(--primary-rgb), 0.2);">
                            <span class="fw-bold text-nowrap">
                                <i class="fas {{ $revenueStats['icon'] }} me-1"></i>{{ $revenueStats['formatted_percent'] }}
                            </span>
                            <a href="{{ route('admin.finance.reports') }}" class="btn btn-light btn-xs btn-sm-sm rounded-pill px-3 fw-bold flex-shrink-0" style="font-size: 0.72rem;">{{ __('Laporan') }}</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Platform Commission (Amber Tonal Highlight) -->
            <div class="col-6 col-lg-3 m3-kpi-slide">
                <div class="card h-100 overflow-hidden lift-hover seller-stat-card-gradient seller-stat-card-held">
                    <div class="card-body p-3 p-md-4 position-relative d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge bg-body text-warning-emphasis border px-2.5 px-md-3 py-1 mb-2 small fw-bold text-uppercase" style="font-size: 0.68rem; border-radius: var(--radius-pill);">{{ __('Komisi Platform') }}</span>
                            <h3 class="fw-bold mb-2 h4 h2-md m3-tabular-nums">Rp {{ number_format($platformCommission, 0, ',', '.') }}</h3>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2" style="font-size: 0.76rem; border-top: 1px solid rgba(180, 83, 9, 0.22);">
                            <span class="fw-bold text-nowrap">
                                <i class="fas {{ $commissionStats['icon'] }} me-1"></i>{{ $commissionStats['formatted_percent'] }}
                            </span>
                            <a href="{{ route('admin.withdrawals.index') }}" class="btn btn-light btn-xs btn-sm-sm rounded-pill px-3 fw-bold flex-shrink-0" style="font-size: 0.72rem;">{{ __('Payout') }}</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Admin Earnings -->
            <div class="col-6 col-lg-3 m3-kpi-slide">
                <div class="card border h-100 lift-hover overflow-hidden">
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-danger-subtle text-danger px-2.5 px-md-3 py-1 small fw-bold text-uppercase" style="font-size: 0.68rem; border-radius: var(--radius-xs);">{{ __('Pendapatan Admin') }}</span>
                                <i class="fas fa-user-shield text-danger opacity-75 flex-shrink-0"></i>
                            </div>
                            <h3 class="fw-bold text-body mb-2 h4 h2-md m3-tabular-nums">Rp {{ number_format($adminEarnings, 0, ',', '.') }}</h3>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top" style="font-size: 0.74rem;">
                            <span class="{{ $adminEarningsStats['class'] }} fw-bold text-nowrap">
                                <i class="fas {{ $adminEarningsStats['icon'] }} me-1"></i>{{ $adminEarningsStats['formatted_percent'] }}
                            </span>
                            <span class="text-muted">{{ __('vs periode lalu') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Seller Earnings -->
            <div class="col-6 col-lg-3 m3-kpi-slide">
                <div class="card border h-100 lift-hover overflow-hidden">
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-success-subtle text-success px-2.5 px-md-3 py-1 small fw-bold text-uppercase" style="font-size: 0.68rem; border-radius: var(--radius-xs);">{{ __('Pendapatan Seller') }}</span>
                                <i class="fas fa-store text-success opacity-75 flex-shrink-0"></i>
                            </div>
                            <h3 class="fw-bold text-success mb-2 h4 h2-md m3-tabular-nums">Rp {{ number_format($totalSellerEarnings, 0, ',', '.') }}</h3>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top" style="font-size: 0.74rem;">
                            <span class="{{ $sellerEarningsStats['class'] }} fw-bold text-nowrap">
                                <i class="fas {{ $sellerEarningsStats['icon'] }} me-1"></i>{{ $sellerEarningsStats['formatted_percent'] }}
                            </span>
                            <a href="{{ route('admin.sellers.index') }}" class="btn btn-xs btn-tonal rounded-pill px-3 fw-semibold flex-shrink-0" style="font-size: 0.7rem;">{{ __('Detail') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="m3-kpi-carousel-dots" id="adminPrimaryKpiDots" aria-label="{{ __('Indikator Kartu Pendapatan') }}">
            @for($d = 0; $d < 4; $d++)
                <button type="button" class="m3-kpi-dot {{ $d === 0 ? 'active' : '' }}" aria-label="{{ __('Kartu :n', ['n' => $d + 1]) }}"></button>
            @endfor
        </div>
    </div>
</div>

<!-- Secondary Operational Strip (Swipeable Carousel on Mobile, 3-Column Row on Desktop) -->
<div class="mb-4">
    <div class="row g-2.5 g-md-3 m3-kpi-carousel-track" data-m3-kpi-track data-m3-kpi-dots="adminSecondaryKpiDots">
        <!-- 5. Total Orders -->
        <div class="col-6 col-md-4 m3-kpi-slide">
            <div class="card border rounded-4 h-100 lift-hover">
                <div class="card-body p-3 p-md-3.5 d-flex align-items-center gap-3">
                    <div class="m3-metric-icon bg-success-subtle text-success flex-shrink-0">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center justify-content-between gap-1">
                            <span class="text-muted fw-semibold text-uppercase text-truncate" style="letter-spacing: 0.03em; font-size: 0.68rem;">{{ __('Total Order') }}</span>
                            <a href="{{ route('admin.orders.index') }}" class="small fw-semibold text-primary text-decoration-none text-nowrap" style="font-size: 0.74rem;">{{ __('Kelola') }} &rarr;</a>
                        </div>
                        <h4 class="fw-bold mb-0 text-body fs-5 fs-md-4 m3-tabular-nums">{{ number_format($totalOrders, 0, ',', '.') }}</h4>
                        <div class="mt-0.5" style="font-size: 0.72rem;">
                            <span class="{{ $ordersStats['class'] }} fw-bold">
                                <i class="fas {{ $ordersStats['icon'] }} me-1"></i>{{ $ordersStats['formatted_percent'] }}
                            </span>
                            <span class="text-muted">{{ __('vs periode lalu') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Total Products -->
        <div class="col-6 col-md-4 m3-kpi-slide">
            <div class="card border rounded-4 h-100 lift-hover">
                <div class="card-body p-3 p-md-3.5 d-flex align-items-center gap-3">
                    <div class="m3-metric-icon bg-info-subtle text-info flex-shrink-0">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center justify-content-between gap-1">
                            <span class="text-muted fw-semibold text-uppercase text-truncate" style="letter-spacing: 0.03em; font-size: 0.68rem;">{{ __('Total Produk') }}</span>
                            <a href="{{ route('admin.products.index') }}" class="small fw-semibold text-primary text-decoration-none text-nowrap" style="font-size: 0.74rem;">{{ __('Katalog') }} &rarr;</a>
                        </div>
                        <h4 class="fw-bold mb-0 text-body fs-5 fs-md-4 m3-tabular-nums">{{ number_format($totalProducts, 0, ',', '.') }}</h4>
                        <div class="mt-0.5" style="font-size: 0.72rem;">
                            <span class="{{ $productsStats['class'] }} fw-bold">
                                <i class="fas {{ $productsStats['icon'] }} me-1"></i>{{ $productsStats['formatted_percent'] }}
                            </span>
                            <span class="text-muted">{{ __('vs periode lalu') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Total Users -->
        <div class="col-12 col-md-4 m3-kpi-slide">
            <div class="card border rounded-4 h-100 lift-hover">
                <div class="card-body p-3 p-md-3.5 d-flex align-items-center gap-3">
                    <div class="m3-metric-icon bg-warning-subtle text-warning-emphasis flex-shrink-0">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center justify-content-between gap-1">
                            <span class="text-muted fw-semibold text-uppercase text-truncate" style="letter-spacing: 0.03em; font-size: 0.68rem;">{{ __('Total User') }}</span>
                            <a href="{{ route('admin.users.index') }}" class="small fw-semibold text-primary text-decoration-none text-nowrap" style="font-size: 0.74rem;">{{ __('Pengguna') }} &rarr;</a>
                        </div>
                        <h4 class="fw-bold mb-0 text-body fs-5 fs-md-4 m3-tabular-nums">{{ number_format($totalUsers, 0, ',', '.') }}</h4>
                        <div class="d-flex flex-wrap gap-1.5 mt-1" style="font-size: 0.72rem;">
                            <span class="badge bg-primary-subtle text-primary rounded-pill"><i class="fas fa-desktop me-1"></i>Web: {{ $webUsersCount }}</span>
                            <span class="badge bg-success-subtle text-success rounded-pill"><i class="fab fa-telegram-plane me-1"></i>TG: {{ $tgUsersCount }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="m3-kpi-carousel-dots" id="adminSecondaryKpiDots" aria-label="{{ __('Indikator Kartu Operasional') }}">
        @for($d = 0; $d < 3; $d++)
            <button type="button" class="m3-kpi-dot {{ $d === 0 ? 'active' : '' }}" aria-label="{{ __('Kartu :n', ['n' => $d + 1]) }}"></button>
        @endfor
    </div>
</div>

<!-- Charts & Operational Analytics -->
<div class="row g-4 mb-4">
    <!-- Chart: Sales Trend -->
    <div class="col-lg-8">
        <div class="card border rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1 text-body"><i class="fas fa-chart-line text-primary me-2"></i>{{ __('Tren Pendapatan Harian') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Statistik omzet penjualan dalam :period', ['period' => $periodLabel]) }}</p>
                </div>
                <div>
                    <select class="form-select form-select-sm px-3 fw-semibold rounded-pill" style="width: auto; border: 1px solid var(--outline-variant) !important; background-color: var(--surface-container-low) !important; color: var(--on-surface);" onchange="let params = new URLSearchParams(window.location.search); params.set('period', this.value); window.location.href = '{{ route('admin.dashboard') }}?' + params.toString()">
                        <option value="24_hours" {{ $period == '24_hours' ? 'selected' : '' }}>{{ __('24 Jam Terakhir') }}</option>
                        <option value="7_days" {{ $period == '7_days' ? 'selected' : '' }}>{{ __('7 Hari Terakhir') }}</option>
                        <option value="30_days" {{ $period == '30_days' ? 'selected' : '' }}>{{ __('30 Hari Terakhir') }}</option>
                        <option value="6_months" {{ $period == '6_months' ? 'selected' : '' }}>{{ __('6 Bulan Terakhir') }}</option>
                        <option value="all_time" {{ $period == 'all_time' ? 'selected' : '' }}>{{ __('Sepanjang Waktu') }}</option>
                    </select>
                </div>
            </div>
            <div class="card-body px-4 pb-4">
                <div id="salesChart" style="min-height: 350px;">
                    <!-- Skeleton Chart Loading Placeholder -->
                </div>
            </div>
        </div>
    </div>

    <!-- Chart: Order Status Distribution -->
    <div class="col-lg-4">
        <div class="card border rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold mb-1 text-body"><i class="fas fa-chart-pie text-success me-2"></i>{{ __('Rasio Status Order') }}</h5>
                <p class="text-muted small mb-0">{{ __('Persentase sukses vs batal/expired') }}</p>
            </div>
            <div class="card-body d-flex flex-column justify-content-center align-items-center px-4 pb-4">
                <div id="completionChart" style="min-height: 250px; display: flex; align-items: center; justify-content: center; width: 100%;">
                    <div class="skeleton-donut skeleton-shimmer rounded-circle" style="width: 180px; height: 180px; display: flex; align-items: center; justify-content: center; position: relative;">
                        <div class="bg-body rounded-circle" style="width: 120px; height: 120px; position: absolute; top: 30px; left: 30px;"></div>
                    </div>
                </div>
                <div class="d-flex justify-content-around w-100 mt-3 border-top pt-3">
                    <div class="text-center">
                        <span class="d-block text-muted small">{{ __('Sukses') }}</span>
                        <strong class="text-success m3-tabular-nums">{{ $totalOrders > 0 ? round(($deliveredOrders / $totalOrders) * 100) : 0 }}%</strong>
                    </div>
                    <div class="text-center">
                        <span class="d-block text-muted small">{{ __('Batal') }}</span>
                        <strong class="text-danger m3-tabular-nums">{{ $totalOrders > 0 ? round(($cancelledOrders / $totalOrders) * 100) : 0 }}%</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="card border rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0 text-body"><i class="fas fa-history text-primary me-2"></i>{{ __('Pesanan Terbaru') }}</h5>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">{{ __('Lihat Semua') }}</a>
    </div>
    <div class="card-body p-0">
        @if($recentOrders->count() > 0)
        <!-- Desktop Table View -->
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small fw-bold text-uppercase" style="letter-spacing: 0.4px;">
                        <th class="px-4 py-3 border-0">{{ __('No. Order') }}</th>
                        <th class="py-3 border-0">{{ __('Pelanggan') }}</th>
                        <th class="py-3 border-0">{{ __('Produk') }}</th>
                        <th class="py-3 border-0">{{ __('Total') }}</th>
                        <th class="py-3 border-0 text-center">{{ __('Status') }}</th>
                        <th class="py-3 border-0 text-end pe-4">{{ __('Tanggal') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentOrders as $order)
                    <tr>
                        <td class="px-4 fw-bold text-primary font-monospace">{{ $order->reference }}</td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-bold text-body">{{ $order->user->full_name ?? $order->user->username ?? 'User' }}</span>
                                <span class="small text-muted">TG: {{ $order->user->telegram_id ?: '-' }}</span>
                            </div>
                        </td>
                        <td class="fw-semibold text-body">{{ Str::limit($order->product->name ?? '-', 25) }}</td>
                        <td class="fw-bold text-body m3-tabular-nums">{{ $order->formatted_total }}</td>
                        <td class="text-center">
                            <span class="badge bg-{{ $order->status_color }}-subtle text-{{ $order->status_color }} rounded-pill px-3 py-1 fw-bold">
                                {{ $order->status_label }}
                            </span>
                        </td>
                        <td class="text-secondary small text-end pe-4">{{ $order->created_at->format('d M Y H:i') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Compact Card List View (< 768px) -->
        <div class="d-md-none p-2.5 d-flex flex-column gap-1.5">
            @foreach($recentOrders as $order)
            <div class="m3-mobile-item-card is-ultra-compact">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <span class="fw-bold font-monospace text-primary text-truncate" style="font-size: 0.78rem;">{{ $order->reference }}</span>
                    <span class="badge bg-{{ $order->status_color }}-subtle text-{{ $order->status_color }} rounded-pill px-2 py-0.5 fw-bold flex-shrink-0" style="font-size: 0.68rem;">
                        {{ $order->status_label }}
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold text-body text-truncate" style="font-size: 0.84rem;">{{ Str::limit($order->product->name ?? '-', 32) }}</div>
                        <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                            {{ $order->user->full_name ?? $order->user->username ?? 'User' }} · {{ $order->created_at->format('d M H:i') }}
                        </div>
                    </div>
                    <span class="fw-bold text-body flex-shrink-0 m3-tabular-nums" style="font-size: 0.82rem;">{{ $order->formatted_total }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-5">
            <i class="fas fa-receipt text-muted mb-3" style="font-size: 3rem;"></i>
            <p class="text-muted mb-0">{{ __('Belum ada pesanan.') }}</p>
        </div>
        @endif
    </div>
</div>

@push('scripts')
{{-- Load ApexCharts --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const chartTheme = {
            mode: isDark ? 'dark' : 'light'
        };

        // 1. Sales Trend Line/Area Chart (Google Cloud Console cm-gm2 Palette)
        const salesOptions = {
            series: [{
                name: 'Pendapatan (Rp)',
                data: @json($chartData)
            }],
            chart: {
                height: 350,
                type: 'area',
                toolbar: { show: false },
                zoom: { enabled: false },
                background: 'transparent',
                fontFamily: 'inherit'
            },
            theme: chartTheme,
            colors: [isDark ? '#8ab4f8' : '#3367d6'],
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 2 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.24,
                    opacityTo: 0.02,
                    stops: [0, 95, 100]
                }
            },
            grid: {
                borderColor: isDark ? '#3c4043' : '#dadce0',
                strokeDashArray: 3
            },
            xaxis: {
                categories: @json($chartLabels),
                tickAmount: window.innerWidth < 576 ? 5 : 8,
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: {
                    rotate: 0,
                    hideOverlappingLabels: true,
                    trim: false,
                    style: {
                        colors: isDark ? '#9aa0a6' : '#5f6368',
                        fontSize: '11px'
                    }
                }
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                decimalsInFloat: 0,
                labels: {
                    formatter: function (value) {
                        return "Rp " + Math.round(value || 0).toLocaleString('id-ID');
                    },
                    style: { colors: isDark ? '#9aa0a6' : '#5f6368' }
                }
            },
            responsive: [{
                breakpoint: 576,
                options: {
                    chart: { height: 270 },
                    xaxis: { tickAmount: 5 }
                }
            }],
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                y: {
                    formatter: function (val) {
                        return "Rp " + Math.round(val || 0).toLocaleString('id-ID');
                    }
                }
            }
        };

        const salesChart = new ApexCharts(document.querySelector("#salesChart"), salesOptions);
        salesChart.render();

        // 2. Status Distribution Donut Chart (Google Cloud Console Semantic Colors)
        const completionOptions = {
            series: [{{ $deliveredOrders }}, {{ $cancelledOrders }}],
            chart: {
                type: 'donut',
                height: 250,
                background: 'transparent',
                fontFamily: 'inherit'
            },
            labels: ['{{ __('Sukses') }}', '{{ __('Batal/Expired') }}'],
            colors: [isDark ? '#81c995' : '#0b8043', isDark ? '#f28b82' : '#d50000'],
            theme: chartTheme,
            legend: { show: false },
            dataLabels: { enabled: false },
            stroke: {
                width: 2,
                colors: [isDark ? '#28292c' : '#ffffff']
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '74%',
                        labels: {
                            show: true,
                            name: {
                                show: true,
                                color: isDark ? '#9aa0a6' : '#5f6368'
                            },
                            value: {
                                show: true,
                                color: isDark ? '#e8eaed' : '#202124',
                                formatter: function (val) {
                                    return val;
                                }
                            },
                            total: {
                                show: true,
                                label: '{{ __('Total Pesanan') }}',
                                color: isDark ? '#9aa0a6' : '#5f6368',
                                formatter: function (w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                }
                            }
                        }
                    }
                }
            }
        };

        const completionEl = document.querySelector("#completionChart");
        if (completionEl) completionEl.innerHTML = '';
        const completionChart = new ApexCharts(completionEl, completionOptions);
        completionChart.render();

        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'data-bs-theme') {
                    const newTheme = document.documentElement.getAttribute('data-bs-theme');
                    const isNewDark = newTheme === 'dark';

                    salesChart.updateOptions({
                        theme: { mode: newTheme },
                        colors: [isNewDark ? '#8ab4f8' : '#3367d6'],
                        grid: { borderColor: isNewDark ? '#3c4043' : '#dadce0' },
                        xaxis: { labels: { style: { colors: isNewDark ? '#9aa0a6' : '#5f6368' } } },
                        yaxis: { labels: { style: { colors: isNewDark ? '#9aa0a6' : '#5f6368' } } },
                        tooltip: { theme: isNewDark ? 'dark' : 'light' }
                    });

                    completionChart.updateOptions({
                        theme: { mode: newTheme },
                        colors: [isNewDark ? '#81c995' : '#0b8043', isNewDark ? '#f28b82' : '#d50000'],
                        stroke: { colors: [isNewDark ? '#28292c' : '#ffffff'] },
                        plotOptions: {
                            pie: {
                                donut: {
                                    labels: {
                                        name: { color: isNewDark ? '#9aa0a6' : '#5f6368' },
                                        value: { color: isNewDark ? '#e8eaed' : '#202124' },
                                        total: { color: isNewDark ? '#9aa0a6' : '#5f6368' }
                                    }
                                }
                            }
                        }
                    });
                }
            });
        });
        observer.observe(document.documentElement, { attributes: true });
    });
</script>
@endpush
@endsection
