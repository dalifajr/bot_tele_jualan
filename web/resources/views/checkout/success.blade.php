@extends('layouts.app')

@section('title', __('Pembayaran'))
@section('page_subtitle', __('Selesaikan Pembayaran'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card border" style="border-radius: var(--radius-lg, 20px); border-color: var(--outline-variant) !important;">
            <div class="card-header bg-transparent border-0 text-center pt-4 pb-0">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning rounded-circle" style="width: 80px; height: 80px;">
                        <i class="fas fa-clock fs-1"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-body">{{ __('Menunggu Pembayaran') }}</h4>
                <p class="text-muted mb-0">{{ __('Selesaikan pembayaran sebelum batas waktu berakhir.') }}</p>
            </div>
            
            <div class="card-body p-3 p-sm-4">
                <div class="m3-tonal-item rounded-4 p-3 mb-4 border" style="border-color: var(--outline-variant) !important;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="text-muted">{{ __('Order Ref') }}</span>
                        <span class="fw-bold font-monospace text-body">{{ $order->order_ref }}</span>
                    </div>
                    @if($order->customer)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="text-muted">{{ __('Customer') }}</span>
                        <span class="fw-semibold text-body">
                            {{ $order->customer->full_name ?? $order->customer->username }}
                            @if($order->customer->username)
                                <small class="text-muted">(@<span>{{ $order->customer->username }}</span>)</small>
                            @endif
                        </span>
                    </div>
                    @endif
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="text-muted">{{ __('Batas Bayar') }}</span>
                        <span class="fw-bold text-danger" id="countdownTimer" data-expires="{{ $order->expires_at->toIso8601String() }}">
                            {{ $order->expires_at->format('d M Y, H:i') }} {{ \App\Support\SystemTimezone::abbr() }}
                        </span>
                    </div>
                    <hr class="border-secondary-subtle opacity-50">
                    @php
                        $displaySubtotal = ($order->subtotal > 0)
                            ? (int) $order->subtotal
                            : (int) $order->items->sum(fn($i) => $i->unit_price * $i->quantity);
                        $hasVoucher = ($order->discount_amount > 0) || !empty($order->coupon_code);
                    @endphp
                    @if($displaySubtotal > 0)
                    <div class="d-flex justify-content-between mb-1.5 small">
                        <span class="text-muted">{{ __('Subtotal') }}</span>
                        <span class="fw-semibold text-body">Rp {{ number_format($displaySubtotal, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($hasVoucher)
                    <div class="d-flex justify-content-between align-items-center mb-1.5 small gap-2">
                        <span class="text-muted d-inline-flex align-items-center flex-wrap gap-1.5">
                            <span>{{ __('Diskon Voucher') }}</span>
                            @if($order->coupon_code)
                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 font-monospace" style="font-size: 0.72rem;">
                                <i class="fas fa-tag me-1"></i>{{ $order->coupon_code }}
                            </span>
                            @endif
                        </span>
                        <span class="fw-semibold text-success text-nowrap">- Rp {{ number_format((int) $order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($order->unique_code > 0)
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">{{ __('Kode Unik') }}</span>
                        <span class="fw-semibold text-body">+ Rp {{ number_format((int) $order->unique_code, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <span class="text-muted fw-semibold">{{ __('Total Tagihan') }}</span>
                        <span class="fs-4 fw-bold text-primary">{{ $order->formatted_total }}</span>
                    </div>
                </div>

                @if($dynamicQris)
                    <div class="text-center mb-4">
                        <h6 class="fw-bold mb-3">{{ __('Scan QRIS Berikut:') }}</h6>
                        <div class="d-inline-block bg-white p-3 rounded-3 shadow-sm border mb-3" id="qrcode" data-keep-white="true"></div>
                    </div>
                @else
                    <div class="alert alert-info text-center" role="alert">
                        <i class="fas fa-info-circle mb-2 fs-4"></i><br>
                        {{ __('Silakan cek') }} <strong>{{ __('Bot Telegram') }}</strong> {{ __('Anda untuk instruksi pembayaran lengkap dan kode QRIS.') }}
                    </div>
                @endif

                @if($snapToken)
                    <div class="text-center mb-3">
                        <span class="text-muted small d-block mb-2">{{ __('— ATAU —') }}</span>
                        <div class="d-grid gap-2">
                            <button id="pay-button" class="btn btn-success rounded-pill py-2 fw-bold">
                                <i class="fas fa-credit-card me-1"></i> {{ __('Bayar Otomatis (Midtrans)') }}
                            </button>
                        </div>
                    </div>
                @endif

                <div class="d-grid gap-2 mt-4">
                    <a href="{{ route('orders.show', $order->id) }}" class="btn btn-primary rounded-pill py-2">
                        <i class="fas fa-search me-1"></i> {{ __('Cek Status Pembayaran') }}
                    </a>
                    <a href="{{ route('catalog.index') }}" class="btn btn-tonal rounded-pill py-2 fw-semibold">
                        {{ __('Kembali ke Katalog') }}
                    </a>
                    @if($order->status === 'pending_payment')
                    <form action="{{ route('orders.cancel', $order->id) }}" method="POST" class="d-grid mt-2" onsubmit="confirmAction(event, '{{ __('Yakin ingin membatalkan pesanan ini?') }}');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger rounded-pill py-2">
                            <i class="fas fa-times-circle me-1"></i> {{ __('Batalkan Pesanan') }}
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($snapToken)
<script src="{{ env('MIDTRANS_IS_PRODUCTION', false) ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ env('MIDTRANS_CLIENT_KEY') }}"></script>
<script>
    document.getElementById('pay-button').onclick = function(){
        snap.pay('{{ $snapToken }}', {
            onSuccess: function(result){
                Swal.fire({
                    icon: 'success',
                    title: '{{ __('Pembayaran Berhasil!') }}',
                    text: '{{ __('Pembayaran Anda telah sukses diverifikasi.') }}',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = "{{ route('orders.show', $order->id) }}";
                });
            },
            onPending: function(result){
                Swal.fire({
                    icon: 'info',
                    title: '{{ __('Menunggu Pembayaran') }}',
                    text: '{{ __('Silakan selesaikan pembayaran sesuai petunjuk.') }}',
                });
            },
            onError: function(result){
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('Pembayaran Gagal') }}',
                    text: '{{ __('Terjadi kesalahan saat memproses pembayaran.') }}',
                });
            },
            onClose: function(){
                Swal.fire({
                    icon: 'warning',
                    title: '{{ __('Pembayaran Dibatalkan') }}',
                    text: '{{ __('Anda menutup popup pembayaran sebelum selesai.') }}',
                });
            }
        });
    };
</script>
@endif

@if($dynamicQris)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: "{{ $dynamicQris }}",
            width: 256,
            height: 256,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.M
        });
    });

</script>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Countdown Timer
        const countdownEl = document.getElementById('countdownTimer');
        if (countdownEl) {
            const expiresAt = new Date("{{ $order->expires_at->toIso8601String() }}").getTime();
            
            const timer = setInterval(() => {
                const now = new Date().getTime();
                const distance = expiresAt - now;
                
                if (distance < 0) {
                    clearInterval(timer);
                    countdownEl.innerText = "{{ __('Waktu Habis') }}";
                    // Reload to update status server-side if needed
                    setTimeout(() => location.reload(), 2000);
                } else {
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    countdownEl.innerText = `${minutes}m ${seconds}s`;
                }
            }, 1000);
        }

        // Realtime Status Polling
        const checkStatus = () => {
            fetch("{{ route('orders.status', $order->id) }}")
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'pending_payment') {
                        // Jika status berubah (paid/delivered/cancelled dll), redirect
                        window.location.href = "{{ route('orders.show', $order->id) }}";
                    }
                })
                .catch(err => console.error("Polling error:", err));
        };

        // Poll every 5 seconds
        setInterval(checkStatus, 5000);
    });
</script>
@endpush
