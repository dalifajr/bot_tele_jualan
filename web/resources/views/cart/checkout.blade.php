@extends('layouts.app')

@section('title', __('Review Pembelian'))
@section('page_subtitle', __('Checkout'))

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('cart.index') }}" class="btn btn-tonal rounded-circle border d-inline-flex align-items-center justify-content-center p-0" style="width: 38px; height: 38px;" title="{{ __('Kembali ke Keranjang') }}">
            <i class="fas fa-arrow-left text-body"></i>
        </a>
        <div>
            <h5 class="fw-bold m-0 text-body" style="font-size: 1.15rem;">{{ __('Review & Pembayaran') }}</h5>
            <small class="text-muted" style="font-size: 0.75rem;">{{ __('Periksa kembali rincian pesanan sebelum checkout') }}</small>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Ordered Items Review --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4 d-none d-md-block"><i class="fas fa-receipt text-primary me-2"></i>{{ __('Review Pembelian') }}</h5>
                
                {{-- Desktop Table View --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table align-middle border-0 mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th scope="col" class="border-0 pb-3" style="width: 60%;">{{ __('PRODUK') }}</th>
                                <th scope="col" class="border-0 pb-3 text-center" style="width: 15%;">{{ __('JUMLAH') }}</th>
                                <th scope="col" class="border-0 pb-3 text-end" style="width: 25%;">{{ __('SUBTOTAL') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cartItems as $item)
                            @if($item->product)
                            <tr>
                                <td class="border-secondary-subtle py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="d-flex align-items-center justify-content-center bg-body-tertiary rounded-3 text-primary" style="width: 46px; height: 46px; border: 1px solid var(--outline-variant);">
                                            <i class="fas fa-box-open fs-5"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0">{{ $item->product->name }}</h6>
                                            <div class="d-flex flex-wrap align-items-center gap-1.5 mt-0.5">
                                                <small class="text-muted">{{ $item->product->formatted_price }} / {{ __('unit') }}</small>
                                                @if($item->product->creator)
                                                <span class="badge bg-secondary-subtle text-body rounded-pill" style="font-size: 0.66rem;">
                                                    <i class="fas fa-store text-primary me-1"></i>{{ $item->product->creator->display_name }}
                                                </span>
                                                @endif
                                            </div>
                                            @if($item->vcc_services && count($item->vcc_services) > 0)
                                                @php $groupedServices = array_count_values($item->vcc_services); @endphp
                                                <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                                    <span class="badge bg-primary-subtle text-primary fw-bold" style="font-size: 0.68rem;">
                                                        <i class="fas fa-credit-card me-1"></i>VCC
                                                    </span>
                                                    @foreach($groupedServices as $srvName => $srvQty)
                                                        <span class="badge bg-secondary-subtle text-body" style="font-size: 0.65rem;">
                                                            {{ $srvName }}@if($srvQty > 1) ({{ $srvQty }})@endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="border-secondary-subtle py-3 text-center fw-bold text-body">
                                    {{ $item->quantity }}
                                </td>
                                <td class="border-secondary-subtle py-3 text-end fw-bold">
                                    Rp {{ number_format($item->product->price * $item->quantity, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Items Review Cards --}}
                <div class="d-md-none">
                    @foreach($cartItems as $item)
                    @if($item->product)
                    <div class="d-flex align-items-center justify-content-between py-2.5 border-bottom">
                        <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-center bg-body-tertiary rounded-3 text-primary flex-shrink-0" style="width: 40px; height: 40px; border: 1px solid var(--outline-variant);">
                                <i class="fas fa-box-open fs-6"></i>
                            </div>
                            <div class="overflow-hidden">
                                <h6 class="fw-bold mb-0 text-truncate" style="font-size: 0.85rem;">{{ $item->product->name }}</h6>
                                <small class="text-muted" style="font-size: 0.72rem;">{{ $item->quantity }} × {{ $item->product->formatted_price }}</small>
                                @if($item->vcc_services && count($item->vcc_services) > 0)
                                    @php $groupedServices = array_count_values($item->vcc_services); @endphp
                                    <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                        <span class="badge bg-primary-subtle text-primary fw-bold" style="font-size: 0.65rem;">
                                            <i class="fas fa-credit-card me-1"></i>VCC
                                        </span>
                                        @foreach($groupedServices as $srvName => $srvQty)
                                            <span class="badge bg-secondary-subtle text-body" style="font-size: 0.62rem;">
                                                {{ $srvName }}@if($srvQty > 1) ({{ $srvQty }})@endif
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                        <span class="fw-bold text-body ms-2" style="font-size: 0.88rem;">Rp {{ number_format($item->product->price * $item->quantity, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Coupon/Promo Code Card --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-2"><i class="fas fa-ticket-alt text-primary me-2"></i>{{ __('Gunakan Kode Promo / Kupon') }}</h5>
                <p class="text-muted small mb-3">{{ __('Masukkan kode kupon diskon Anda untuk mendapatkan potongan harga spesial.') }}</p>
                
                <form action="{{ route('cart.checkout') }}" method="GET" class="row g-2 align-items-center">
                    <div class="col-sm-8 col-md-9">
                        <input type="text" name="coupon_code" class="form-control form-control-lg font-monospace text-uppercase" placeholder="{{ __('KODEPROMO') }}" value="{{ $couponCode }}" style="border-radius: 10px;">
                    </div>
                    <div class="col-sm-4 col-md-3 d-grid">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill">
                            <i class="fas fa-check-circle me-1"></i> {{ __('Terapkan') }}
                        </button>
                    </div>
                </form>

                @if($couponCode)
                    <div class="mt-3">
                        @if($coupon && !$couponError)
                            <div class="alert alert-success border-0 d-flex align-items-center gap-2 mb-0" style="border-radius: 12px;">
                                <i class="fas fa-check-circle fs-5"></i>
                                <div>
                                    {{ __('Kupon') }} <strong>{{ $coupon->code }}</strong> {{ __('berhasil diterapkan! Potongan harga sebesar') }} 
                                    <strong>
                                        @if($coupon->type === 'percent')
                                            {{ $coupon->value }}% (Rp {{ number_format($discount, 0, ',', '.') }})
                                        @else
                                            Rp {{ number_format($discount, 0, ',', '.') }}
                                        @endif
                                    </strong>.
                                </div>
                            </div>
                        @else
                            <div class="alert alert-danger border-0 d-flex align-items-center gap-2 mb-0" style="border-radius: 12px;">
                                <i class="fas fa-exclamation-circle fs-5"></i>
                                <div>{{ $couponError ?: __('Kupon tidak valid.') }}</div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Price Summary and Checkout Form --}}
        <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4">{{ __('Total Pembayaran') }}</h5>
                
                <div class="d-flex justify-content-between mb-2 text-muted small">
                    <span>{{ __('Subtotal') }}</span>
                    <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>

                @if($discount > 0)
                <div class="d-flex justify-content-between mb-2 text-success small">
                    <span>{{ __('Diskon Kupon') }}</span>
                    <span>-Rp {{ number_format($discount, 0, ',', '.') }}</span>
                </div>
                @endif

                <div class="d-flex justify-content-between mb-3 text-muted small">
                    <span>{{ __('Kode Unik Pembayaran') }}</span>
                    <span>{{ $total == 0 ? __('Rp 0 (Gratis)') : '+Rp ' . number_format($uniqueCode, 0, ',', '.') }}</span>
                </div>
                
                <hr class="my-3">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-bold">{{ __('Total Pembayaran') }}</span>
                    <span class="fs-4 fw-bold text-{{ $total == 0 ? 'success' : 'primary' }}">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>

                @if($total > 0)
                <div class="alert alert-warning border-0 rounded-3 mb-4 small p-2" role="alert">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    {{ __('Kode unik pembayaran digunakan untuk verifikasi otomatis. Pastikan transfer dalam nominal yang tepat.') }}
                </div>
                @endif

                <form action="{{ route('cart.process') }}" method="POST" id="formProcessCheckout">
                    @csrf
                    @if($coupon && !$couponError)
                        <input type="hidden" name="coupon_code" value="{{ $coupon->code }}">
                    @endif

                    @php
                        $cartWalletBal = (int) (Auth::user()->customer_wallet_balance ?? 0);
                        $cartWalletNeed = max(0, (int) $subtotal - (int) $discount);
                        $cartWalletEligible = isset($walletEligibility) ? (bool) ($walletEligibility['eligible'] ?? true) : true;
                        $cartWalletRuleLabel = isset($walletEligibility) ? (string) ($walletEligibility['short_label'] ?? '') : '';
                        $canCartWallet = $cartWalletEligible && $cartWalletBal >= $cartWalletNeed && $cartWalletNeed > 0;
                    @endphp
                    @if($total == 0)
                        <div class="p-3 rounded-4 border border-success bg-success-subtle mb-3 text-success-emphasis">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="fas fa-gift fs-5 text-success"></i>
                                <span class="fw-bold small">{{ __('Pesanan Bebas Biaya (Diskon 100%)') }}</span>
                            </div>
                            <p class="mb-0 small" style="font-size: 0.78rem;">
                                {{ __('Kupon memotong seluruh biaya pesanan keranjang. Pesanan akan langsung diproses dan dikirim seketika tanpa pembayaran.') }}
                            </p>
                        </div>
                    @else
                        <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-body"><i class="fas fa-wallet text-primary me-1.5"></i>{{ __('Metode Pembayaran') }}</span>
                                <a href="{{ route('wallet.index') }}" class="small text-decoration-none fw-semibold">{{ __('Isi Saldo') }}</a>
                            </div>
                            <div class="form-check mb-1.5">
                                <input class="form-check-input" type="radio" name="payment_method" id="cartPayTransfer" value="transfer" checked>
                                <label class="form-check-label small fw-semibold text-body" for="cartPayTransfer">{{ __('QRIS / Transfer Otomatis') }}</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="cartPayWallet" value="wallet" {{ $canCartWallet ? '' : 'disabled' }}>
                                <label class="form-check-label small fw-semibold {{ $canCartWallet ? 'text-primary' : 'text-muted' }}" for="cartPayWallet">
                                    {{ __('Dompet Saldo Instan (1-Klik)') }}
                                    <span class="d-block fw-normal" style="font-size: 0.72rem;">
                                        {{ __('Saldo Anda: Rp :bal', ['bal' => number_format($cartWalletBal, 0, ',', '.')]) }}
                                        @if(!$cartWalletEligible)
                                            · <span class="text-warning-emphasis fw-semibold">{{ __('Keranjang memuat produk non-saldo') }}{{ $cartWalletRuleLabel ? ' (' . $cartWalletRuleLabel . ')' : '' }}</span>
                                        @elseif($canCartWallet)
                                            · {{ __('Tanpa kode unik') }}
                                        @else
                                            · {{ __('Saldo belum cukup') }}
                                        @endif
                                    </span>
                                </label>
                            </div>
                        </div>
                    @endif
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-{{ $total == 0 ? 'success' : 'primary' }} rounded-pill py-3 fw-bold btn-lg d-none d-lg-block">
                            <i class="fas {{ $total == 0 ? 'fa-gift' : 'fa-check-double' }} me-2"></i>{{ $total == 0 ? __('Klaim & Proses Sekarang (Gratis)') : __('Buat Pesanan Sekarang') }}
                        </button>
                        <a href="{{ route('cart.index') }}" class="btn btn-tonal text-primary rounded-pill py-2">
                            {{ __('Kembali ke Keranjang') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('mobile_bottom_action_bar')
{{-- Mobile Sticky Bottom Bar for Checkout (Stacked cleanly above Bottom Nav) --}}
<div class="mobile-sticky-action-bar d-lg-none">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div>
            <span class="text-muted d-block" style="font-size: 0.68rem; line-height: 1;">{{ __('Total Bayar') }}</span>
            <span class="fw-bold text-{{ $total == 0 ? 'success' : 'primary' }}" style="font-size: 1.15rem;">Rp {{ number_format($total, 0, ',', '.') }}</span>
        </div>
        <button type="button" class="btn btn-{{ $total == 0 ? 'success' : 'primary' }} rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-2" onclick="document.getElementById('formProcessCheckout').requestSubmit()" style="font-size: 0.85rem;">
            <i class="fas {{ $total == 0 ? 'fa-gift' : 'fa-check-double' }}"></i> {{ $total == 0 ? __('Klaim Gratis') : __('Buat Pesanan') }}
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('formProcessCheckout').addEventListener('submit', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: '{{ __('Buat Pesanan') }}',
            text: '{{ __('Apakah Anda yakin ingin memproses pesanan ini? Batas waktu pembayaran adalah 15 menit setelah pesanan dibuat.') }}',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: '{{ __('Konfirmasi') }}',
            cancelButtonText: '{{ __('Batal') }}',
            reverseButtons: false,
            focusConfirm: false,
            allowOutsideClick: true,
            allowEscapeKey: true
        }).then((result) => {
            if (result.isConfirmed) {
                const pageLoader = document.getElementById('pageLoader');
                if (pageLoader) {
                    pageLoader.classList.remove('fade-out');
                }
                if (typeof startTopLoadingBar === 'function') {
                    startTopLoadingBar();
                }
                this.submit();
            }
        });
    });
</script>
@endpush
