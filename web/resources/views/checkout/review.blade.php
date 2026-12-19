@extends('layouts.app')

@section('title', __('Review & Pembayaran'))
@section('page_subtitle', __('Review Pesanan'))

@push('styles')
<style>
    .lift-hover {
        transition: border-color 180ms cubic-bezier(0.2, 0, 0, 1), background-color 180ms cubic-bezier(0.2, 0, 0, 1);
    }
    .lift-hover:hover {
        border-color: var(--primary) !important;
    }
    .btn-buy-now {
        transition: all 200ms cubic-bezier(0.2, 0, 0, 1);
        position: relative;
    }
    .btn-buy-now:active:not(:disabled) {
        transform: scale(0.98);
    }
    .btn-buy-now.is-loading {
        opacity: 0.88;
        cursor: not-allowed !important;
        pointer-events: none;
    }
</style>
@endpush

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('catalog.show', $product->id) }}" class="btn btn-light rounded-circle shadow-sm border d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" title="{{ __('Kembali ke Detail Produk') }}">
            <i class="fas fa-arrow-left text-body"></i>
        </a>
        <div>
            <h4 class="fw-bold m-0 text-body" style="font-size: 1.25rem;">{{ __('Review & Pembayaran') }}</h4>
            <small class="text-muted" style="font-size: 0.8rem;">{{ __('Periksa rincian pesanan Anda sebelum menyelesaikan transaksi') }}</small>
        </div>
    </div>
</div>

<div class="row g-4 mb-5 pb-4">
    {{-- Left Column: Product Summary & Coupon Form --}}
    <div class="col-lg-8">
        {{-- Product Card --}}
        <div class="card border-0 shadow-sm mb-4 rounded-4 overflow-hidden">
            <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-body d-flex align-items-center gap-2">
                    <i class="fas fa-box-open text-primary"></i>
                    <span>{{ __('Rincian Produk') }}</span>
                </h5>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                    {{ __('Beli Langsung') }}
                </span>
            </div>

            <div class="card-body p-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-3 rounded-4 bg-body-tertiary border mb-3">
                    <div class="d-flex align-items-center gap-3">
                        @if($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded-3 object-fit-cover shadow-sm" style="width: 58px; height: 58px;">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 shadow-sm" style="width: 58px; height: 58px;">
                                <i class="fas fa-cubes fs-4"></i>
                            </div>
                        @endif
                        <div>
                            <h6 class="fw-bold mb-1 text-body">{{ $product->name }}</h6>
                            <div class="text-muted small">
                                <span class="fw-semibold text-primary">Rp {{ number_format($effectiveUnitPrice ?? $product->price, 0, ',', '.') }}</span> / {{ __('unit') }}
                            </div>
                            @if($product->is_vcc && !empty($vccServices))
                            @php $groupedServices = array_count_values($vccServices); @endphp
                            <div class="mt-2">
                                <span class="badge bg-primary-subtle text-primary fw-bold mb-1" style="font-size: 0.72rem;">
                                    <i class="fas fa-credit-card me-1"></i>{{ __('Layanan VCC') }} ({{ count($vccServices) }} {{ __('Unit') }}):
                                </span>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($groupedServices as $srvName => $srvQty)
                                        <span class="badge m3-subcard text-body fw-semibold px-2 py-1" style="font-size: 0.72rem;">
                                            {{ $srvName }} @if($srvQty > 1)<strong class="text-primary">&times;{{ $srvQty }}</strong>@endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between justify-content-sm-end gap-3 pt-2 pt-sm-0 border-top border-sm-0">
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2 fw-bold">
                            {{ $quantity }} {{ __('Unit') }}
                        </span>
                        <div class="text-end">
                            <span class="text-muted small d-block" style="font-size: 0.72rem;">{{ __('Subtotal Item') }}</span>
                            <span class="fw-bold text-body fs-6">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- VPN Configurations Preview (If applicable) --}}
                @if($product->is_vpn)
                <div class="bg-primary-subtle p-3.5 rounded-4 border border-primary-subtle mb-3">
                    <div class="d-flex align-items-center gap-2 mb-2 text-primary fw-bold">
                        <i class="fas fa-shield-halved"></i>
                        <span>{{ __('Konfigurasi Akun VPN') }}</span>
                    </div>
                    @php
                        $sniPresetLabel = \App\Support\VpnSniPresets::shortLabel((string) ($vpnSniMode ?? ($product->vpn_sni_mode ?? '3')));
                    @endphp
                    <div class="row g-2 small">
                        <div class="col-6 col-sm-3">
                            <div class="bg-body rounded-3 p-2 border border-primary-subtle">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ __('Protokol') }}</span>
                                <strong class="text-primary">{{ strtoupper($vpnProtocol ?? $product->vpn_protocol ?? 'VMESS') }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="bg-body rounded-3 p-2 border border-primary-subtle">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ __('Username') }}</span>
                                <strong class="text-body font-monospace">{{ $vpnUsername ?: '-' }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="bg-body rounded-3 p-2 border border-primary-subtle">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ __('Masa Aktif') }}</span>
                                <strong class="text-body">{{ $vpnDays ?? $product->vpn_duration_days }} {{ __('Hari') }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="bg-body rounded-3 p-2 border border-primary-subtle">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ __('Limit Perangkat (IP)') }}</span>
                                <strong class="text-body">
                                    {{ $vpnIpLimit ?? max(1, (int) ($product->vpn_ip_limit ?? 1)) }} IP
                                    @if(($vpnExtraDevices ?? 0) > 0)
                                        <span class="text-primary small">(+{{ $vpnExtraDevices }})</span>
                                    @endif
                                </strong>
                            </div>
                        </div>
                        @if(($vpnProtocol ?? $product->vpn_protocol) !== 'ssh')
                        <div class="col-6 col-sm-6">
                            <div class="bg-body rounded-3 p-2 border border-primary-subtle">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ __('Preset SNI') }}</span>
                                <strong class="text-body">{{ $sniPresetLabel }}</strong>
                            </div>
                        </div>
                        @endif
                        @if(isset($vpnServerObj) && $vpnServerObj)
                        <div class="col-6 col-sm-6">
                            <div class="bg-body rounded-3 p-2 border border-primary-subtle">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ __('Server') }}</span>
                                <strong class="text-body">{{ $vpnServerObj->name }}</strong>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Guarantee / Service Feature Badges --}}
                <div class="row g-2 pt-2">
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 text-muted small">
                            <i class="fas fa-bolt text-warning"></i>
                            <span>{{ __('Pengiriman Otomatis') }}</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 text-muted small">
                            <i class="fas fa-shield-alt text-success"></i>
                            <span>{{ __('Garansi Transaksi') }}</span>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="d-flex align-items-center gap-2 text-muted small">
                            <i class="fas fa-headset text-primary"></i>
                            <span>{{ __('Bantuan Tim CS') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Coupon / Promo Code Card --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-2 text-body d-flex align-items-center gap-2">
                    <i class="fas fa-ticket text-primary"></i>
                    <span>{{ __('Gunakan Kode Promo / Kupon') }}</span>
                </h5>
                <p class="text-muted small mb-3">{{ __('Masukkan kode kupon diskon Anda untuk mendapatkan potongan harga.') }}</p>

                <form action="{{ route('checkout.review', $product->id) }}" method="GET" class="row g-2 align-items-center">
                    <input type="hidden" name="quantity" value="{{ $quantity }}">
                    @if($vpnUsername)<input type="hidden" name="vpn_username" value="{{ $vpnUsername }}">@endif
                    @if($vpnPassword)<input type="hidden" name="vpn_password" value="{{ $vpnPassword }}">@endif
                    @if($product->is_vpn && isset($vpnProtocol))<input type="hidden" name="vpn_protocol" value="{{ $vpnProtocol }}">@endif
                    @if($product->is_vpn && isset($vpnDays))<input type="hidden" name="vpn_days" value="{{ $vpnDays }}">@endif
                    @if($product->is_vpn && isset($vpnIpLimit))<input type="hidden" name="vpn_ip_limit" value="{{ $vpnIpLimit }}">@endif
                    @if($product->is_vpn && !empty($vpnServerId))<input type="hidden" name="vpn_server_id" value="{{ $vpnServerId }}">@endif
                    @if($product->is_vpn && isset($vpnSniMode))<input type="hidden" name="vpn_sni_mode" value="{{ $vpnSniMode }}">@endif
                    @if($product->is_vcc && !empty($vccServices))
                        @foreach($vccServices as $srv)
                            <input type="hidden" name="vcc_services[]" value="{{ $srv }}">
                        @endforeach
                    @endif

                    <div class="col-sm-8 col-md-9">
                        <input type="text" name="coupon_code" class="form-control form-control-lg font-monospace text-uppercase rounded-3" placeholder="{{ __('CONTOH: DISKON10') }}" value="{{ $couponCode }}">
                    </div>
                    <div class="col-sm-4 col-md-3 d-grid">
                        <button type="submit" class="btn btn-outline-primary btn-lg rounded-pill fw-bold">
                            <i class="fas fa-check-circle me-1"></i> {{ __('Terapkan') }}
                        </button>
                    </div>
                </form>

                @if($coupon && $discount > 0)
                    <div class="alert alert-success d-flex align-items-center gap-2 rounded-3 mt-3 mb-0 py-2.5 px-3">
                        <i class="fas fa-check-circle fs-5 flex-shrink-0"></i>
                        <div class="small">
                            <strong>{{ __('Kupon Berhasil Diterapkan!') }}</strong> {{ __('Potongan harga sebesar') }} <strong>Rp {{ number_format($discount, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                @elseif($couponError)
                    <div class="alert alert-danger d-flex align-items-center gap-2 rounded-3 mt-3 mb-0 py-2.5 px-3">
                        <i class="fas fa-exclamation-circle fs-5 flex-shrink-0"></i>
                        <div class="small">{{ $couponError }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right Column: Payment Summary Card (Sticky) --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 85px; z-index: 10;">
            <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold m-0 text-body d-flex align-items-center gap-2">
                    <i class="fas fa-receipt text-primary"></i>
                    <span>{{ __('Ringkasan Pembayaran') }}</span>
                </h5>
            </div>

            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-2 text-muted small">
                    <span>{{ __('Subtotal (:qty unit)', ['qty' => $quantity]) }}</span>
                    <span class="fw-semibold text-body">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>

                @if($discount > 0)
                <div class="d-flex justify-content-between align-items-center mb-2 text-success small">
                    <span><i class="fas fa-tag me-1"></i>{{ __('Diskon Kupon') }}</span>
                    <span class="fw-bold">-Rp {{ number_format($discount, 0, ',', '.') }}</span>
                </div>
                @endif

                <div class="d-flex justify-content-between align-items-center mb-3 text-muted small">
                    <span>
                        {{ __('Kode Unik') }} 
                        <i class="fas fa-circle-question text-secondary ms-0.5" title="{{ __('Kode unik untuk mempermudah verifikasi pembayaran otomatis') }}"></i>
                    </span>
                    <span class="fw-semibold text-body">{{ $totalAmount == 0 ? __('Rp 0 (Gratis)') : '+Rp ' . $uniqueCode }}</span>
                </div>

                <hr class="my-3 opacity-25">

                <div class="d-flex justify-content-between align-items-baseline mb-4">
                    <div>
                        <span class="text-secondary fw-semibold small d-block">{{ __('Total Pembayaran') }}</span>
                        @if($totalAmount == 0)
                            <small class="text-success fw-semibold" style="font-size: 0.72rem;">{{ __('Bebas biaya (Diskon 100%)') }}</small>
                        @else
                            <small class="text-muted" style="font-size: 0.7rem;">{{ __('Sudah termasuk kode unik') }}</small>
                        @endif
                    </div>
                    <span class="fw-bold text-{{ $totalAmount == 0 ? 'success' : 'primary' }} fs-4">
                        Rp {{ number_format($totalAmount, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Final Process Order Form --}}
                <form action="{{ route('checkout.store', $product->id) }}" method="POST" id="finalCheckoutForm" class="{{ $product->is_vpn ? 'no-loader' : '' }}" @if($product->is_vpn) data-bg-task="true" data-bg-manual="true" data-bg-type="checkout_vpn" data-bg-title="{{ __('Menyiapkan Akun VPN :user', ['user' => $vpnUsername ?: $product->name]) }}" @endif>
                    @csrf
                    <input type="hidden" name="quantity" value="{{ $quantity }}">
                    @if($couponCode && $discount > 0)<input type="hidden" name="coupon_code" value="{{ $couponCode }}">@endif
                    @if($vpnUsername)<input type="hidden" name="vpn_username" value="{{ $vpnUsername }}">@endif
                    @if($vpnPassword)<input type="hidden" name="vpn_password" value="{{ $vpnPassword }}">@endif
                    @if($product->is_vpn && isset($vpnProtocol))<input type="hidden" name="vpn_protocol" value="{{ $vpnProtocol }}">@endif
                    @if($product->is_vpn && isset($vpnDays))<input type="hidden" name="vpn_days" value="{{ $vpnDays }}">@endif
                    @if($product->is_vpn && isset($vpnIpLimit))<input type="hidden" name="vpn_ip_limit" value="{{ $vpnIpLimit }}">@endif
                    @if($product->is_vpn && !empty($vpnServerId))<input type="hidden" name="vpn_server_id" value="{{ $vpnServerId }}">@endif
                    @if($product->is_vpn && isset($vpnSniMode))<input type="hidden" name="vpn_sni_mode" value="{{ $vpnSniMode }}">@endif
                    @if($product->is_vcc && !empty($vccServices))
                        @foreach($vccServices as $srv)
                            <input type="hidden" name="vcc_services[]" value="{{ $srv }}">
                        @endforeach
                    @endif

                    @php
                        $walletBalance = (int) (Auth::user()->customer_wallet_balance ?? 0);
                        $walletExactTotal = max(0, (int) $subtotal - (int) $discount);
                        $walletEligible = isset($walletEligibility) ? (bool) ($walletEligibility['eligible'] ?? true) : true;
                        $walletIneligibleLabel = isset($walletEligibility) ? (string) ($walletEligibility['short_label'] ?? '') : '';
                        $canPayWithWallet = $walletEligible && $walletBalance >= $walletExactTotal && $walletExactTotal > 0;
                    @endphp
                    @if($totalAmount == 0)
                        <div class="p-3 rounded-4 border border-success bg-success-subtle mb-3 text-success-emphasis">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="fas fa-gift fs-5 text-success"></i>
                                <span class="fw-bold small">{{ __('Pesanan Bebas Biaya (Diskon 100%)') }}</span>
                            </div>
                            <p class="mb-0 small" style="font-size: 0.78rem;">
                                {{ __('Kupon memotong seluruh biaya pesanan. Anda tidak perlu membayar atau mentransfer apapun, pesanan akan langsung diproses dan dikirim seketika.') }}
                            </p>
                        </div>
                    @else
                        <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-body"><i class="fas fa-wallet text-primary me-1.5"></i>{{ __('Metode Pembayaran') }}</span>
                                <a href="{{ route('wallet.index') }}" class="small text-decoration-none fw-semibold">{{ __('Isi Saldo') }}</a>
                            </div>
                            <div class="form-check mb-1.5">
                                <input class="form-check-input" type="radio" name="payment_method" id="payMethodTransfer" value="transfer" checked>
                                <label class="form-check-label small fw-semibold text-body" for="payMethodTransfer">
                                    {{ __('QRIS / Transfer Otomatis') }}
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payMethodWallet" value="wallet" {{ $canPayWithWallet ? '' : 'disabled' }}>
                                <label class="form-check-label small fw-semibold {{ $canPayWithWallet ? 'text-primary' : 'text-muted' }}" for="payMethodWallet">
                                    {{ __('Dompet Saldo Instan (1-Klik)') }}
                                    <span class="d-block fw-normal" style="font-size: 0.72rem;">
                                        {{ __('Saldo Anda: Rp :bal', ['bal' => number_format($walletBalance, 0, ',', '.')]) }}
                                        @if(!$walletEligible)
                                            · <span class="text-warning-emphasis fw-semibold">{{ __('Tidak berlaku untuk produk ini') }}{{ $walletIneligibleLabel ? ' (' . $walletIneligibleLabel . ')' : '' }}</span>
                                        @elseif($canPayWithWallet)
                                            · {{ __('Tanpa kode unik') }}
                                        @else
                                            · {{ __('Saldo belum cukup') }}
                                        @endif
                                    </span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <button type="submit" id="btnConfirmPay" class="btn btn-{{ $totalAmount == 0 ? 'success' : 'primary' }} btn-lg w-100 rounded-pill fw-bold py-3 d-none d-lg-flex align-items-center justify-content-center gap-2 btn-buy-now">
                        <i class="fas {{ $totalAmount == 0 ? 'fa-gift' : 'fa-lock' }} btn-buy-icon"></i>
                        <span class="btn-buy-text">{{ $totalAmount == 0 ? __('Klaim & Proses Sekarang (Gratis)') : __('Konfirmasi & Bayar Sekarang') }}</span>
                    </button>
                </form>

                <div class="mt-3 text-center">
                    <a href="{{ route('catalog.show', $product->id) }}" class="text-decoration-none text-muted small hover-primary">
                        <i class="fas fa-arrow-left me-1"></i>{{ __('Ubah Pilihan Pembelian') }}
                    </a>
                </div>

                <div class="p-3 bg-body-tertiary border rounded-4 mt-4 text-center">
                    <div class="d-flex justify-content-center align-items-center gap-2 text-success small fw-semibold mb-1">
                        <i class="fas fa-shield-check"></i> {{ __('Transaksi Aman & Terverifikasi') }}
                    </div>
                    <p class="text-muted mb-0" style="font-size: 0.72rem; line-height: 1.4;">
                        {{ __('Metode pembayaran QRIS instan & transfer otomatis tersedia di langkah selanjutnya.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const finalForm = document.getElementById('finalCheckoutForm');
        const btnDesktopPay = document.getElementById('btnConfirmPay');
        const btnMobilePay = document.getElementById('btnMobilePayNow');
        let isSubmittingPayment = false;

        function setPayNowLoadingState(loading) {
            isSubmittingPayment = loading;
            const payButtons = [btnDesktopPay, btnMobilePay].filter(Boolean);

            payButtons.forEach(btn => {
                if (loading) {
                    btn.disabled = true;
                    btn.classList.add('is-loading');
                    btn.setAttribute('aria-busy', 'true');
                    const icon = btn.querySelector('.btn-buy-icon');
                    const text = btn.querySelector('.btn-buy-text');
                    if (icon) {
                        icon.className = 'spinner-border spinner-border-sm me-1';
                        icon.setAttribute('role', 'status');
                        icon.setAttribute('aria-hidden', 'true');
                    }
                    if (text) {
                        text.textContent = "{{ __('Menyiapkan Pembayaran...') }}";
                    }
                } else {
                    btn.disabled = false;
                    btn.classList.remove('is-loading');
                    btn.removeAttribute('aria-busy');
                    const icon = btn.querySelector('.btn-buy-icon');
                    const text = btn.querySelector('.btn-buy-text');
                    if (icon) {
                        icon.className = 'fas fa-lock btn-buy-icon';
                    }
                    if (text) {
                        text.textContent = btn === btnMobilePay ? "{{ __('Bayar Sekarang') }}" : "{{ __('Konfirmasi & Bayar Sekarang') }}";
                    }
                }
            });
        }

        const isVpnCheckout = @json((bool) $product->is_vpn);
        const isFreeOrder = @json((int) $totalAmount === 0);
        const vpnBgTaskTitle = @json(__('Menyiapkan Akun VPN :user', ['user' => $vpnUsername ?: $product->name]));

        if (finalForm) {
            finalForm.addEventListener('submit', function(e) {
                if (isSubmittingPayment) {
                    e.preventDefault();
                    return false;
                }

                if (!finalForm.checkValidity()) {
                    return;
                }

                const walletRadio = document.getElementById('payMethodWallet');
                const isInstantVpn = isVpnCheckout && (isFreeOrder || Boolean(walletRadio && walletRadio.checked));

                if (isInstantVpn && window.M3TaskHub && typeof window.M3TaskHub.submitForm === 'function') {
                    e.preventDefault();
                    setPayNowLoadingState(true);
                    window.M3TaskHub.submitForm(finalForm, {
                        title: vpnBgTaskTitle,
                        message: "{{ __('Memproses pembayaran & membuat akun di server VPN...') }}",
                        onError: function () {
                            setPayNowLoadingState(false);
                        }
                    });
                    return false;
                }

                setPayNowLoadingState(true);
            });
        }

        if (btnMobilePay && finalForm) {
            btnMobilePay.addEventListener('click', function(e) {
                e.preventDefault();
                if (isSubmittingPayment) return;

                if (finalForm.reportValidity()) {
                    if (typeof finalForm.requestSubmit === 'function') {
                        finalForm.requestSubmit();
                    } else {
                        setPayNowLoadingState(true);
                        finalForm.submit();
                    }
                } else {
                    finalForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    });
</script>
@endpush
@endsection

@section('mobile_bottom_action_bar')
{{-- Mobile Sticky Action Bar for Checkout Review (Directly attached above Mobile Bottom Nav) --}}
<div class="mobile-sticky-action-bar d-lg-none">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div>
            <span class="text-muted d-block" style="font-size: 0.68rem; line-height: 1.1;">{{ __('Total Pembayaran') }}</span>
            <span class="fw-bold text-{{ $totalAmount == 0 ? 'success' : 'primary' }}" style="font-size: 1.15rem;">Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
        </div>
        <button type="button" id="btnMobilePayNow" class="btn btn-{{ $totalAmount == 0 ? 'success' : 'primary' }} rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-2 lift-hover btn-buy-now" style="height: 44px; font-size: 0.88rem;">
            <i class="fas {{ $totalAmount == 0 ? 'fa-gift' : 'fa-lock' }} small btn-buy-icon"></i>
            <span class="btn-buy-text">{{ $totalAmount == 0 ? __('Klaim Gratis') : __('Bayar Sekarang') }}</span>
        </button>
    </div>
</div>
@endsection
