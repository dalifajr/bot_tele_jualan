@extends('layouts.app')

@section('no_sidebar', true)
@section('no_bottom_nav', true)
@section('title', $invoice->title . ' — ' . __('Pembayaran Tagihan'))

@push('styles')
<style>
    .cp-pay-shell {
        max-width: 540px;
        margin: 0 auto;
        padding: 0.75rem 0 2.5rem;
    }
    .cp-pay-card {
        background: var(--surface-container-lowest, #ffffff);
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 24px;
        box-shadow: none;
        overflow: hidden;
    }
    .cp-pay-sub {
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 18px;
    }
    .cp-tabular {
        font-variant-numeric: tabular-nums;
    }
    .cp-amount-hero {
        font-size: clamp(1.75rem, 6vw, 2.35rem);
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }
    .cp-qr-stage {
        background: #ffffff;
        border-radius: 20px;
        padding: 16px;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        border: 1px solid rgba(0, 0, 0, 0.08);
    }
    .cp-pulse-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: var(--primary);
        display: inline-block;
        animation: cpPulse 1.5s infinite ease-in-out;
    }
    @keyframes cpPulse {
        0%, 100% { transform: scale(0.9); opacity: 0.45; }
        50% { transform: scale(1.2); opacity: 1; }
    }
    .cp-qr-caption {
        color: #1e293b !important;
    }
    .cp-qr-subcaption {
        color: #475569 !important;
    }
    .cp-paid-badge-circle {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
    }
    @media print {
        .navbar, .cp-no-print, #pageLoader, .m3-toast-container {
            display: none !important;
        }
        body {
            padding-top: 0 !important;
            background: #ffffff !important;
        }
        .cp-pay-card {
            border: 1px solid #d0d0d0 !important;
            border-radius: 12px !important;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="cp-pay-shell">
        {{-- Top Store Header Strip --}}
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3 px-1 cp-no-print">
            <a href="{{ route('dashboard') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                @include('partials.brand-logo', ['style' => 'width: 34px; height: 34px;'])
                <div class="lh-sm">
                    <div class="fw-bold text-body" style="font-size: 0.95rem;">{{ config('app.name', "dzulfikrialifajri's store") }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ __('Tagihan Pembayaran Resmi') }}</div>
                </div>
            </a>

            @auth
                <a href="{{ route('custom-payments.customer.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="fas fa-arrow-left me-1"></i>{{ __('Tagihan Saya') }}
                </a>
            @endauth
        </div>

        <div class="cp-pay-card">
            {{-- Invoice Header --}}
            <div class="p-3 p-sm-4 border-bottom">
                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                    <span class="badge rounded-pill font-monospace bg-body-secondary text-body border px-2 py-1" style="font-size: 0.74rem;">
                        {{ $invoice->invoice_ref }}
                    </span>

                    <span id="cpPublicStatusPill" class="badge rounded-pill px-3 py-1 fw-semibold
                        @if($invoice->isPaid()) bg-success-subtle text-success border border-success-subtle
                        @elseif($invoice->isPending()) bg-warning-subtle text-warning-emphasis border border-warning-subtle
                        @elseif($invoice->isExpired()) bg-secondary-subtle text-secondary border border-secondary-subtle
                        @else bg-danger-subtle text-danger border border-danger-subtle
                        @endif">
                        @if($invoice->isPaid())
                            <i class="fas fa-circle-check me-1"></i>{{ __('Lunas') }}
                        @elseif($invoice->isPending())
                            <i class="fas fa-clock me-1"></i>{{ __('Menunggu Pembayaran') }}
                        @elseif($invoice->isExpired())
                            <i class="fas fa-hourglass-end me-1"></i>{{ __('Kedaluwarsa') }}
                        @else
                            <i class="fas fa-ban me-1"></i>{{ __('Dibatalkan') }}
                        @endif
                    </span>
                </div>

                <h5 class="fw-bold text-body mb-1" style="line-height: 1.35;">{{ $invoice->title }}</h5>

                @if($recipientLabel)
                    <div class="small text-muted">
                        <i class="fas fa-user me-1"></i>{{ __('Ditagihkan kepada:') }} <strong class="text-body">{{ $recipientLabel }}</strong>
                    </div>
                @endif

                @if($invoice->notes)
                    <div class="cp-pay-sub p-3 mt-3 small">
                        <div class="fw-semibold text-muted mb-1" style="font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.04em;">
                            <i class="fas fa-note-sticky me-1 text-primary"></i>{{ __('Catatan Transaksi') }}
                        </div>
                        <div class="text-body" style="white-space: pre-line;">{{ $invoice->notes }}</div>
                    </div>
                @endif
            </div>

            {{-- =========================================================== --}}
            {{-- STATE 1: PENDING (QRIS + EXACT AMOUNT + LIVE POLLING)       --}}
            {{-- =========================================================== --}}
            <div id="cpPendingSection" class="p-3 p-sm-4 {{ $invoice->isPending() ? '' : 'd-none' }}">
                {{-- Countdown Strip --}}
                <div class="d-flex align-items-center justify-content-between gap-2 cp-pay-sub px-3 py-2 mb-3 small">
                    <span class="text-muted"><i class="fas fa-stopwatch me-1 text-primary"></i>{{ __('Batas Waktu') }}</span>
                    @if($invoice->expires_at)
                        <span class="fw-bold cp-tabular text-warning-emphasis" id="cpCountdownText">
                            {{ $invoice->expires_at->format('d M Y, H:i') }} WIB
                        </span>
                    @else
                        <span class="fw-semibold text-success">{{ __('Tanpa Batas Waktu') }}</span>
                    @endif
                </div>

                {{-- Exact Nominal Highlight --}}
                <div class="cp-pay-sub p-3 text-center mb-3">
                    <div class="small text-muted mb-1">{{ __('Total yang Harus Dibayar (Exact)') }}</div>
                    <div class="cp-amount-hero text-primary cp-tabular mb-2">
                        Rp {{ number_format($invoice->total_pay, 0, ',', '.') }}
                    </div>

                    @if($invoice->unique_code > 0)
                        <div class="small text-muted cp-tabular mb-2">
                            {{ __('Nominal Pokok') }} Rp {{ number_format($invoice->amount, 0, ',', '.') }}
                            + <span class="badge rounded-pill bg-primary-subtle text-primary">{{ __('Kode Unik') }} +{{ $invoice->unique_code }}</span>
                        </div>
                        <div class="small text-warning-emphasis mb-2" style="font-size: 0.76rem;">
                            <i class="fas fa-circle-info me-1"></i>{{ __('Pastikan nominal pembayaran tepat hingga 3 digit terakhir agar terverifikasi otomatis.') }}
                        </div>
                    @endif

                    <button type="button"
                            id="cpCopyAmountBtn"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"
                            style="min-height: 36px;">
                        <i class="fas fa-copy me-1"></i>{{ __('Salin Nominal') }} ({{ $invoice->total_pay }})
                    </button>
                </div>

                {{-- QRIS Dynamic Canvas --}}
                @if(!empty($qris['configured']) && !empty($qris['dynamic_payload']))
                    <div class="text-center mb-3">
                        <div class="cp-qr-stage mx-auto" data-keep-white="true">
                            <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                                <span class="badge rounded-pill bg-dark text-white px-3 py-1" style="font-size: 0.72rem; letter-spacing: 0.08em;">QRIS</span>
                                <span class="small fw-semibold cp-qr-caption">{{ __('Scan Semua E-Wallet & M-Banking') }}</span>
                            </div>
                            <canvas id="publicQrisCanvas" width="260" height="260" style="max-width: 100%; height: auto;"></canvas>
                            <div class="small cp-qr-subcaption mt-2" style="font-size: 0.73rem;">
                                DANA • GoPay • OVO • ShopeePay • BCA • BRI • Mandiri • SeaBank
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                            <button type="button" id="cpDownloadPublicQrBtn" class="btn btn-primary rounded-pill px-4 fw-semibold" style="min-height: 44px;">
                                <i class="fas fa-download me-2"></i>{{ __('Unduh QRIS (PNG)') }}
                            </button>
                            <button type="button" id="cpCheckNowBtn" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" style="min-height: 44px;">
                                <i class="fas fa-rotate me-1"></i>{{ __('Cek Status') }}
                            </button>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning rounded-4 small mb-3">
                        <i class="fas fa-triangle-exclamation me-1"></i>
                        {{ __('QRIS dinamis belum aktif pada toko ini. Silakan hubungi admin atau gunakan instruksi transfer di bawah.') }}
                    </div>
                @endif

                @if(!empty($qris['bank_info']))
                    <div class="cp-pay-sub p-3 small mb-3">
                        <div class="fw-semibold text-muted mb-1"><i class="fas fa-building-columns me-1 text-primary"></i>{{ __('Alternatif Transfer Manual') }}</div>
                        <div style="white-space: pre-line;">{{ $qris['bank_info'] }}</div>
                    </div>
                @endif

                {{-- Live Monitoring Bar --}}
                <div class="d-flex align-items-center justify-content-center gap-2 small text-muted pt-2 border-top">
                    <span class="cp-pulse-dot"></span>
                    <span id="cpLivePollLabel">{{ __('Memantau pembayaran otomatis secara real-time...') }}</span>
                </div>
            </div>

            {{-- =========================================================== --}}
            {{-- STATE 2: PAID RECEIPT (STRUK PEMBAYARAN LUNAS)              --}}
            {{-- =========================================================== --}}
            <div id="cpPaidSection" class="p-3 p-sm-4 {{ $invoice->isPaid() ? '' : 'd-none' }}">
                <div class="text-center mb-3">
                    <div class="cp-paid-badge-circle bg-success-subtle text-success mb-2">
                        <i class="fas fa-check"></i>
                    </div>
                    <h5 class="fw-bold text-success mb-1">{{ __('Pembayaran Berhasil & Lunas!') }}</h5>
                    <p class="small text-muted mb-0">{{ __('Terima kasih, pembayaran Anda telah diverifikasi oleh sistem.') }}</p>
                </div>

                <div class="cp-pay-sub p-3 mb-3 small">
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="text-muted">{{ __('No. Invoice') }}</span>
                        <strong class="font-monospace">{{ $invoice->invoice_ref }}</strong>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="text-muted">{{ __('Judul Transaksi') }}</span>
                        <strong class="text-end">{{ $invoice->title }}</strong>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="text-muted">{{ __('Nominal Pokok') }}</span>
                        <span class="cp-tabular">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</span>
                    </div>
                    @if($invoice->unique_code > 0)
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                            <span class="text-muted">{{ __('Kode Unik') }}</span>
                            <span class="cp-tabular">+{{ $invoice->unique_code }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="text-muted fw-semibold">{{ __('Total Dibayar') }}</span>
                        <strong class="text-success cp-tabular fs-6">Rp {{ number_format($invoice->total_pay, 0, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="text-muted">{{ __('Waktu Lunas') }}</span>
                        <strong class="cp-tabular" id="cpPaidAtValue">
                            {{ $invoice->paid_at ? ($invoice->paid_at->format('d M Y, H:i') . ' WIB') : '-' }}
                        </strong>
                    </div>
                    <div class="d-flex justify-content-between gap-2 pt-2">
                        <span class="text-muted">{{ __('Metode Verifikasi') }}</span>
                        <span class="badge rounded-pill bg-success-subtle text-success" id="cpPaidSourceValue">
                            {{ $invoice->verified_source_label }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-center cp-no-print">
                    <button type="button" id="cpPrintReceiptBtn" class="btn btn-primary rounded-pill px-4 fw-semibold" style="min-height: 44px;">
                        <i class="fas fa-print me-2"></i>{{ __('Cetak / Simpan Struk') }}
                    </button>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold d-inline-flex align-items-center" style="min-height: 44px;">
                        <i class="fas fa-store me-2"></i>{{ __('Kunjungi Toko') }}
                    </a>
                </div>
            </div>

            {{-- =========================================================== --}}
            {{-- STATE 3: EXPIRED / CANCELLED                                --}}
            {{-- =========================================================== --}}
            <div id="cpInactiveSection" class="p-4 text-center {{ ($invoice->isExpired() || $invoice->isCancelled()) ? '' : 'd-none' }}">
                <div class="cp-paid-badge-circle bg-secondary-subtle text-secondary mb-3">
                    <i class="fas {{ $invoice->isCancelled() ? 'fa-ban' : 'fa-hourglass-end' }}" id="cpInactiveIcon"></i>
                </div>
                <h5 class="fw-bold mb-1" id="cpInactiveHeading">
                    {{ $invoice->isCancelled() ? __('Tagihan Telah Dibatalkan') : __('Tagihan Telah Kedaluwarsa') }}
                </h5>
                <p class="small text-muted mb-3" id="cpInactiveDesc">
                    {{ $invoice->isCancelled()
                        ? __('Tagihan ini telah dibatalkan oleh admin. Mohon tidak melakukan transfer ke kode QRIS sebelumnya.')
                        : __('Batas waktu pembayaran telah berakhir. Mohon hubungi admin untuk memperpanjang masa berlaku tagihan ini.') }}
                </p>
                <a href="{{ route('dashboard') }}" class="btn btn-outline-primary rounded-pill px-4 fw-semibold cp-no-print">
                    <i class="fas fa-home me-1"></i>{{ __('Ke Beranda Toko') }}
                </a>
            </div>
        </div>

        <div class="text-center small text-muted mt-3 cp-no-print" style="font-size: 0.74rem;">
            <i class="fas fa-shield-halved me-1 text-success"></i>{{ __('Pembayaran aman & terverifikasi otomatis oleh') }} {{ config('app.name') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const initialStatus = @json($invoice->status);
    const invoiceRef = @json($invoice->invoice_ref);
    const exactAmount = @json((string) $invoice->total_pay);
    const qrisPayload = @json($qris['dynamic_payload'] ?? null);
    const statusUrl = @json(route('custom-payments.public.status', $invoice->public_token));
    let remainingSeconds = @json($remainingSeconds);

    function showToast(msg, icon = 'success') {
        if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
            window.M3TaskHub.showToast(msg, icon === 'error' ? 'error' : 'success');
            return;
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon, title: msg, showConfirmButton: false, timer: 2500 });
        }
    }

    // 1. Render Local QRIS Canvas
    const qrCanvas = document.getElementById('publicQrisCanvas');
    if (qrCanvas && qrisPayload && typeof window.renderLocalQrToCanvas === 'function') {
        window.renderLocalQrToCanvas(qrCanvas, qrisPayload, 260).catch(() => {});
    }

    // 2. Download QRIS PNG
    document.getElementById('cpDownloadPublicQrBtn')?.addEventListener('click', () => {
        if (!qrCanvas) return;
        const link = document.createElement('a');
        link.href = qrCanvas.toDataURL('image/png');
        link.download = 'QRIS-' + invoiceRef + '.png';
        link.click();
        showToast(@json(__('Gambar QRIS berhasil diunduh!')));
    });

    // 3. Copy Exact Amount
    document.getElementById('cpCopyAmountBtn')?.addEventListener('click', async () => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(exactAmount);
            } else {
                const ta = document.createElement('textarea');
                ta.value = exactAmount;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            showToast(@json(__('Nominal tepat berhasil disalin: ')) + 'Rp ' + Number(exactAmount).toLocaleString('id-ID'));
        } catch (e) {
            showToast(@json(__('Gagal menyalin nominal.')), 'error');
        }
    });

    // 4. Print Receipt
    document.getElementById('cpPrintReceiptBtn')?.addEventListener('click', () => window.print());

    // 5. Live Countdown & Auto-Paid Polling
    let currentStatus = initialStatus;
    let pollTimer = null;
    let countdownTimer = null;

    function formatDuration(sec) {
        const s = Math.max(0, Math.floor(sec));
        const d = Math.floor(s / 86400);
        const h = Math.floor((s % 86400) / 3600);
        const m = Math.floor((s % 3600) / 60);
        const r = s % 60;
        const pad = (n) => String(n).padStart(2, '0');
        if (d > 0) return d + 'h ' + pad(h) + ':' + pad(m) + ':' + pad(r);
        return pad(h) + ':' + pad(m) + ':' + pad(r);
    }

    function applyStatusTransition(data) {
        if (!data || !data.status) return;
        currentStatus = data.status;

        const pill = document.getElementById('cpPublicStatusPill');
        const pendingSec = document.getElementById('cpPendingSection');
        const paidSec = document.getElementById('cpPaidSection');
        const inactiveSec = document.getElementById('cpInactiveSection');

        if (currentStatus === 'paid') {
            stopTimers();
            pendingSec?.classList.add('d-none');
            inactiveSec?.classList.add('d-none');
            paidSec?.classList.remove('d-none');

            if (pill) {
                pill.className = 'badge rounded-pill px-3 py-1 fw-semibold bg-success-subtle text-success border border-success-subtle';
                pill.innerHTML = '<i class="fas fa-circle-check me-1"></i>{{ __("Lunas") }}';
            }
            if (data.paid_at_formatted) {
                const el = document.getElementById('cpPaidAtValue');
                if (el) el.textContent = data.paid_at_formatted;
            }
            if (data.verified_source_label) {
                const el = document.getElementById('cpPaidSourceValue');
                if (el) el.textContent = data.verified_source_label;
            }
            showToast(@json(__('Pembayaran diterima! Tagihan resmi LUNAS.')), 'success');
        } else if (currentStatus === 'expired' || currentStatus === 'cancelled') {
            stopTimers();
            pendingSec?.classList.add('d-none');
            paidSec?.classList.add('d-none');
            inactiveSec?.classList.remove('d-none');

            const isCancelled = currentStatus === 'cancelled';
            if (pill) {
                pill.className = isCancelled
                    ? 'badge rounded-pill px-3 py-1 fw-semibold bg-danger-subtle text-danger border border-danger-subtle'
                    : 'badge rounded-pill px-3 py-1 fw-semibold bg-secondary-subtle text-secondary border border-secondary-subtle';
                pill.innerHTML = isCancelled
                    ? '<i class="fas fa-ban me-1"></i>{{ __("Dibatalkan") }}'
                    : '<i class="fas fa-hourglass-end me-1"></i>{{ __("Kedaluwarsa") }}';
            }
            const h = document.getElementById('cpInactiveHeading');
            if (h) h.textContent = isCancelled ? @json(__('Tagihan Telah Dibatalkan')) : @json(__('Tagihan Telah Kedaluwarsa'));
        } else if (typeof data.remaining_seconds === 'number') {
            remainingSeconds = data.remaining_seconds;
        }
    }

    function stopTimers() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        if (countdownTimer) { clearInterval(countdownTimer); countdownTimer = null; }
    }

    async function checkStatus(manual = false) {
        if (currentStatus !== 'pending') return;
        const btn = document.getElementById('cpCheckNowBtn');
        if (manual && btn) btn.disabled = true;

        try {
            const res = await fetch(statusUrl, {
                headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.status !== 'pending') {
                applyStatusTransition(data);
            } else if (manual) {
                showToast(@json(__('Pembayaran belum terdeteksi. Coba beberapa detik lagi setelah transfer.')), 'info');
            }
        } catch (err) {
            // Silently retry next tick
        } finally {
            if (manual && btn) btn.disabled = false;
        }
    }

    document.getElementById('cpCheckNowBtn')?.addEventListener('click', () => checkStatus(true));

    if (currentStatus === 'pending') {
        const cdEl = document.getElementById('cpCountdownText');
        if (typeof remainingSeconds === 'number' && cdEl) {
            cdEl.textContent = formatDuration(remainingSeconds);
            countdownTimer = setInterval(() => {
                remainingSeconds = Math.max(0, remainingSeconds - 1);
                cdEl.textContent = formatDuration(remainingSeconds);
                if (remainingSeconds === 0) {
                    checkStatus(false);
                }
            }, 1000);
        }
        pollTimer = setInterval(() => checkStatus(false), 5000);
    }
})();
</script>
@endpush
