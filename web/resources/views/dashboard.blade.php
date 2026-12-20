@extends('layouts.app')

@section('title', __('Dashboard'))
@section('page_subtitle', __('Ruang Belanja Anda'))
@section('meta_description', __('Dashboard akun Anda — jelajahi katalog produk digital dan pantau pesanan Anda'))

@section('content')
<div class="d-flex flex-column gap-4">
    {{-- Row 1: Greeting Hero Banner --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="m3-dash-hero py-2">
                <div class="m3-dash-overline">{{ __('RUANG BELANJA ANDA') }}</div>
                <h1 class="m3-dash-headline">
                    {{ __('Halo,') }}<br>
                    <span>{{ Auth::check() ? (Auth::user()->username ?: (Auth::user()->full_name ?: __('Pelanggan'))) : __('Pengunjung') }}</span>
                </h1>
                <p class="m3-dash-subtitle">
                    {{ __('Semua kebutuhan digital, dalam satu tempat.') }}
                </p>
                <div>
                    <a href="{{ route('catalog.index') }}" class="btn btn-primary rounded-pill px-4 py-2.5 d-inline-flex align-items-center gap-2 fw-semibold" style="font-size: 0.92rem;">
                        <i class="fas fa-store"></i>
                        <span>{{ __('Jelajahi katalog') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Unified Metric Cards (Total Belanja + 3 Metric Cards) --}}
    <div class="row g-3">
        {{-- Card 1: Total Belanja --}}
        <div class="col-xl-3 col-md-6 col-6">
            <a href="{{ Auth::check() ? route('orders.index', ['status' => 'delivered']) : route('login') }}" @guest data-guest-modal="true" data-feature-name="{{ __('total belanja') }}" @endguest class="m3-dash-metric-card">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="text-secondary small fw-medium text-truncate">{{ __('Total belanja') }}</span>
                    <i class="far fa-credit-card text-primary opacity-75 flex-shrink-0"></i>
                </div>
                <div class="d-flex align-items-baseline justify-content-between gap-2 mt-3">
                    <div class="m3-dash-metric-val m3-tabular-nums min-w-0 text-truncate" style="font-size: clamp(0.95rem, 3.6vw, 1.2rem);">Rp {{ number_format($totalSpent ?? 0, 0, ',', '.') }}</div>
                    <i class="fas fa-arrow-right text-secondary small flex-shrink-0"></i>
                </div>
            </a>
        </div>

        {{-- Card 2: Total Pesanan --}}
        <div class="col-xl-3 col-md-6 col-6">
            <a href="{{ Auth::check() ? route('orders.index') : route('login') }}" @guest data-guest-modal="true" data-feature-name="{{ __('riwayat pesanan') }}" @endguest class="m3-dash-metric-card">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="text-secondary small fw-medium text-truncate">{{ __('Total pesanan') }}</span>
                    <i class="fas fa-shopping-bag text-primary opacity-75 flex-shrink-0"></i>
                </div>
                <div class="d-flex align-items-baseline justify-content-between gap-2 mt-3">
                    <div class="m3-dash-metric-val m3-tabular-nums">{{ $totalOrders ?? 0 }}</div>
                    <i class="fas fa-arrow-right text-secondary small flex-shrink-0"></i>
                </div>
            </a>
        </div>

        {{-- Card 3: Selesai --}}
        <div class="col-xl-3 col-md-6 col-6">
            <a href="{{ Auth::check() ? route('orders.index', ['status' => 'delivered']) : route('login') }}" @guest data-guest-modal="true" data-feature-name="{{ __('pesanan selesai') }}" @endguest class="m3-dash-metric-card">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="text-secondary small fw-medium text-truncate">{{ __('Selesai') }}</span>
                    <i class="fas fa-check-circle text-success opacity-75 flex-shrink-0"></i>
                </div>
                <div class="d-flex align-items-baseline justify-content-between gap-2 mt-3">
                    <div class="m3-dash-metric-val m3-tabular-nums">{{ $completedOrders ?? 0 }}</div>
                    <i class="fas fa-arrow-right text-secondary small flex-shrink-0"></i>
                </div>
            </a>
        </div>

        {{-- Card 4: Menunggu --}}
        <div class="col-xl-3 col-md-6 col-6">
            <a href="{{ Auth::check() ? route('orders.index', ['status' => 'pending_payment']) : route('login') }}" @guest data-guest-modal="true" data-feature-name="{{ __('pesanan menunggu') }}" @endguest class="m3-dash-metric-card">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="text-secondary small fw-medium text-truncate">{{ __('Menunggu') }}</span>
                    <i class="far fa-clock text-danger opacity-75 flex-shrink-0"></i>
                </div>
                <div class="d-flex align-items-baseline justify-content-between gap-2 mt-3">
                    <div class="m3-dash-metric-val m3-tabular-nums">{{ $pendingOrders ?? 0 }}</div>
                    <i class="fas fa-arrow-right text-secondary small flex-shrink-0"></i>
                </div>
            </a>
        </div>
    </div>

    {{-- Row 3: Promo & Info Terkini Carousel (Di Bawah 4 Card Info dengan Foto di Kiri & Gradien Halus Lebar) --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="m3-section-title mb-0">
                        {{ __('Promo & info terkini') }}
                    </h2>
                </div>
                <div class="d-flex align-items-center gap-1.5">
                    <button type="button" id="promoScrollPrev" class="btn btn-sm btn-icon rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 40px; height: 40px; background: var(--surface-container-high); border: 1px solid var(--outline-variant); color: var(--on-surface);" aria-label="{{ __('Geser ke kiri') }}" title="{{ __('Sebelumnya') }}">
                        <i class="fas fa-chevron-left" style="font-size: 0.78rem;"></i>
                    </button>
                    <button type="button" id="promoScrollNext" class="btn btn-sm btn-icon rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 40px; height: 40px; background: var(--surface-container-high); border: 1px solid var(--outline-variant); color: var(--on-surface);" aria-label="{{ __('Geser ke kanan') }}" title="{{ __('Berikutnya') }}">
                        <i class="fas fa-chevron-right" style="font-size: 0.78rem;"></i>
                    </button>
                </div>
            </div>

            <div class="m3-promo-carousel-container">
                <div class="m3-promo-track" id="promoTrack">
                    @forelse($promos ?? [] as $promo)
                    <div class="m3-promo-card" style="background: {{ $promo->gradient_style }};">
                        @if($promo->image)
                            <div class="m3-promo-img-right">
                                <img src="{{ $promo->image_url }}" alt="{{ __($promo->title) }}" loading="lazy">
                                <div class="m3-promo-gradient-mask-right" style="background: linear-gradient(to left, rgba({{ $promo->theme_rgb }}, 0.04) 0%, rgba({{ $promo->theme_rgb }}, 0.35) 45%, rgba({{ $promo->theme_rgb }}, 0.8) 75%, var(--surface-container) 98%);"></div>
                            </div>
                        @endif
                        <div class="m3-promo-content">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge rounded-pill fw-bold" style="background: {{ $promo->badge_color }}; color: #ffffff; font-size: 0.72rem; letter-spacing: 0.03em;">{{ __($promo->badge_text ?: 'INFO') }}</span>
                                    <i class="{{ $promo->icon }} text-primary opacity-50 fs-5"></i>
                                </div>
                                <h3 class="fw-bold text-body mb-1 promo-title-overlap" style="font-size: 1.05rem; line-height: 1.35;">{{ __($promo->title) }}</h3>
                                <p class="text-secondary small mb-3 promo-desc-overlap" style="font-size: 0.825rem; line-height: 1.45;">{{ __($promo->description) }}</p>
                            </div>
                            <div>
                                <a href="{{ $promo->button_url }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.8125rem;">
                                    <span>{{ __($promo->button_text) }}</span>
                                    <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="m3-promo-card" style="background: linear-gradient(135deg, rgba(11, 87, 208, 0.08), var(--surface-container));">
                        <div class="m3-promo-content">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge rounded-pill fw-bold" style="background: var(--primary); color: #ffffff; font-size: 0.72rem; letter-spacing: 0.03em;">{{ __('PROMO SPESIAL') }}</span>
                                    <i class="fas fa-tags text-primary opacity-50 fs-5"></i>
                                </div>
                                <h3 class="fw-bold text-body mb-1 promo-title-overlap" style="font-size: 1.05rem; line-height: 1.35;">{{ __('Diskon Lisensi s/d 30%') }}</h3>
                                <p class="text-secondary small mb-3 promo-desc-overlap" style="font-size: 0.825rem; line-height: 1.45;">{{ __('Gunakan kupon promo spesial saat checkout untuk menikmati potongan harga langsung produk digital.') }}</p>
                            </div>
                            <div>
                                <a href="{{ route('catalog.index') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.8125rem;">
                                    <span>{{ __('Klaim promo') }}</span>
                                    <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    @endforelse
                </div>

                {{-- Dots Navigation Indicators --}}
                <div class="d-flex justify-content-center align-items-center gap-1.5 mt-2" id="promoDots">
                    @forelse($promos ?? [] as $promoIdx => $p)
                        <span class="m3-promo-dot {{ $loop->first ? 'active' : '' }}" data-index="{{ $promoIdx }}"></span>
                    @empty
                        <span class="m3-promo-dot active" data-index="0"></span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Row 4: Pesanan Terbaru (Full Width Section) --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="m3-section-title mb-0">
                    {{ __('Pesanan terbaru') }}
                </h2>
                <a href="{{ route('orders.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('riwayat pesanan') }}" @endguest class="text-decoration-none small fw-semibold text-primary">
                    {{ __('Lihat semua') }}
                </a>
            </div>

            @guest
                <div class="m3-order-row-card p-4 text-center d-flex flex-column align-items-center justify-content-center">
                    <div class="m3-cloud-icon mb-3" style="width: 52px; height: 52px; font-size: 1.35rem;">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h6 class="fw-bold mb-1">{{ __('Masuk untuk Melihat Riwayat Pesanan') }}</h6>
                    <p class="text-secondary small mb-3" style="max-width: 400px;">
                        {{ __('Silakan masuk dengan akun Anda untuk memantau status transaksi dan mengakses produk digital yang Anda beli.') }}
                    </p>
                    <a href="{{ route('login') }}" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">
                        {{ __('Masuk Sekarang') }}
                    </a>
                </div>
            @else
                @if(isset($recentOrders) && count($recentOrders) > 0)
                    @foreach($recentOrders as $order)
                        @php
                            $statusMap = [
                                'pending_payment' => [__('Menunggu'), 'bg-warning-subtle text-warning-emphasis'],
                                'paid' => [__('Dibayar'), 'bg-primary-subtle text-primary'],
                                'delivered' => [__('Selesai'), 'bg-success-subtle text-success'],
                                'cancelled' => [__('Dibatalkan'), 'bg-danger-subtle text-danger'],
                                'expired' => [__('Kedaluwarsa'), 'bg-secondary-subtle text-secondary'],
                            ];
                            [$label, $badgeClass] = $statusMap[$order->status] ?? [$order->status, 'bg-secondary-subtle text-secondary'];
                        @endphp
                        <a href="{{ route('orders.show', $order->id) }}" class="m3-order-row-card">
                            <div class="d-flex flex-column min-w-0 flex-grow-1 pe-2">
                                <span class="fw-bold text-body text-truncate" style="font-size: 0.92rem; line-height: 1.3;">
                                    {{ Str::limit($order->product->name ?? '-', 45) }}
                                </span>
                                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1">
                                    <span class="text-secondary font-monospace" style="font-size: 0.75rem;">{{ $order->reference }}</span>
                                    <span class="text-secondary small">&bull;</span>
                                    <span class="text-secondary small" style="font-size: 0.75rem;">{{ $order->created_at->format('d M Y') }}</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 gap-sm-3 ms-auto text-end flex-shrink-0">
                                <span class="fw-bold text-body text-nowrap m3-tabular-nums" style="font-size: 0.92rem;">
                                    Rp {{ number_format($order->total_price ?? 0, 0, ',', '.') }}
                                </span>
                                <span class="badge rounded-pill px-2.5 px-sm-3 py-1.5 fw-semibold text-nowrap flex-shrink-0 {{ $badgeClass }}" style="font-size: 0.72rem;">
                                    {{ $label }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                @else
                    <div class="m3-order-row-card p-4 text-center d-flex flex-column align-items-center justify-content-center">
                        <i class="fas fa-box-open text-secondary mb-2" style="font-size: 2rem;"></i>
                        <div class="fw-bold text-body mb-1">{{ __('Belum Ada Pesanan') }}</div>
                        <p class="text-secondary small mb-3">{{ __('Mulai belanja produk digital pilihan Anda dari katalog kami.') }}</p>
                        <a href="{{ route('catalog.index') }}" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">
                            {{ __('Mulai Belanja') }}
                        </a>
                    </div>
                @endif
            @endguest
        </div>
    </div>

    {{-- Row 4: Complaint Support Banner (Full Width Bottom - Figma M3 Style, WCAG AA Light & Dark) --}}
    <div class="m3-complaint-banner">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.15rem; background: var(--primary); color: var(--on-primary);">
                <i class="fas fa-headset"></i>
            </div>
            <div class="d-flex flex-column min-w-0">
                <span class="fw-bold" style="font-size: 1rem;">{{ __('Ada kendala dengan pesanan Anda?') }}</span>
                <span class="small opacity-85">{{ __('Buka Kelola Komplain untuk bantuan transaksi atau garansi produk.') }}</span>
            </div>
        </div>
        <div class="flex-shrink-0">
            <a href="{{ Auth::check() ? route('customer.complaints.index') : route('login') }}" @guest data-guest-modal="true" data-feature-name="{{ __('kelola komplain') }}" @endguest class="btn btn-primary rounded-pill px-4 py-2 fw-bold d-inline-flex align-items-center gap-2" style="font-size: 0.875rem;">
                <i class="fas fa-headset"></i>
                <span>{{ __('Kelola komplain') }}</span>
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const track = document.getElementById('promoTrack');
    const prevBtn = document.getElementById('promoScrollPrev');
    const nextBtn = document.getElementById('promoScrollNext');
    const dots = document.querySelectorAll('#promoDots .m3-promo-dot');

    if (!track) return;

    function getCardWidth() {
        const firstCard = track.querySelector('.m3-promo-card');
        return firstCard ? firstCard.offsetWidth + 16 : 380;
    }

    function updateDots() {
        const cardW = getCardWidth();
        const activeIdx = Math.round(track.scrollLeft / cardW);
        dots.forEach((dot, idx) => {
            if (idx === activeIdx) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            track.scrollBy({ left: -getCardWidth(), behavior: 'smooth' });
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            track.scrollBy({ left: getCardWidth(), behavior: 'smooth' });
        });
    }

    dots.forEach((dot, idx) => {
        dot.addEventListener('click', function () {
            const cardW = getCardWidth();
            track.scrollTo({ left: idx * cardW, behavior: 'smooth' });
        });
    });

    track.addEventListener('scroll', updateDots, { passive: true });
});
</script>
@endpush
