@extends('layouts.app')

@section('title', __('Custom Payment'))
@section('page_subtitle', __('Buat tagihan QRIS dengan nominal, judul & catatan khusus — tautkan ke customer website atau bagikan link publik'))

@push('styles')
<style>
    .cp-card {
        background: var(--surface-container-lowest, #ffffff);
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 20px;
        box-shadow: none;
    }
    .cp-sub-surface {
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0);
    }
    .cp-tabular {
        font-variant-numeric: tabular-nums;
    }
    .cp-kpi-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--on-surface-variant, #49454f);
    }
    .cp-kpi-value {
        font-variant-numeric: tabular-nums;
        font-size: clamp(1.05rem, 2.5vw, 1.4rem);
        line-height: 1.2;
        letter-spacing: -0.01em;
    }
    .cp-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .cp-table thead th {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--on-surface-variant, #49454f);
        border-bottom: 1px solid var(--outline-variant, #cac4d0);
        padding-top: 0.65rem;
        padding-bottom: 0.65rem;
        background: transparent;
    }
    .cp-table tbody td {
        border-bottom: 1px solid var(--outline-variant, #cac4d0);
        padding-top: 0.85rem;
        padding-bottom: 0.85rem;
    }
    .cp-table tbody tr:last-child td {
        border-bottom: none;
    }
    @media (min-width: 1200px) {
        .cp-table-wrap {
            overflow: visible !important;
            overflow-x: visible !important;
        }
    }
    .cp-avatar-dot {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        flex-shrink: 0;
    }
    .cp-mobile-item {
        background: var(--surface-container-low, #f7f4fb);
        border: 1px solid var(--outline-variant, #cac4d0);
    }
    .cp-segment {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        padding: 4px;
        border-radius: 9999px;
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0);
    }
    .cp-segment-btn {
        border: none;
        border-radius: 9999px;
        padding: 9px 12px;
        font-size: 0.82rem;
        font-weight: 600;
        background: transparent;
        color: var(--on-surface-variant, #49454f);
        transition: background-color 0.18s ease, color 0.18s ease;
        min-height: 40px;
    }
    .cp-segment-btn.active {
        background: var(--primary);
        color: var(--on-primary, #ffffff);
    }
    .cp-customer-results {
        max-height: 210px;
        overflow-y: auto;
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 14px;
        background: var(--surface-container-lowest, #ffffff);
    }
    .cp-customer-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        text-align: left;
        border: none;
        background: transparent;
        padding: 10px 12px;
        border-bottom: 1px solid var(--outline-variant, #cac4d0);
        color: var(--on-surface);
        transition: background-color 0.14s ease;
    }
    .cp-customer-option:last-child {
        border-bottom: none;
    }
    .cp-customer-option:hover {
        background: var(--surface-container-low, #f3edf7);
    }
    .cp-qr-box {
        background: #ffffff;
        color: #1e293b;
        border-radius: 18px;
        padding: 14px;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        border: 1px solid rgba(0, 0, 0, 0.08);
    }
    .cp-qr-caption {
        color: #1e293b !important;
    }
    .cp-chip-preset {
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 5px 12px;
        min-height: 34px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-2 py-md-3">
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3 mb-3 mb-md-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h4 class="fw-bold mb-0">
                    <i class="fas fa-money-check-dollar text-primary me-2"></i>{{ __('Custom Payment') }}
                </h4>
                @if($qrisConfigured)
                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">
                        <i class="fas fa-qrcode me-1"></i>{{ __('QRIS Dinamis Aktif') }}
                    </span>
                @else
                    <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">
                        <i class="fas fa-triangle-exclamation me-1"></i>{{ __('QRIS Belum Diatur') }}
                    </span>
                @endif
                @if($listenerSecretConfigured)
                    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="fas fa-bolt me-1"></i>{{ __('Webhook Listener Siap') }}
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0 mt-1">
                {{ __('Tagih customer website secara langsung atau salin link pembayaran QRIS untuk pembeli yang belum mendaftar.') }}
            </p>
        </div>

        <div class="d-flex gap-2">
            <button type="button"
                    class="btn btn-primary rounded-pill px-4 fw-semibold d-inline-flex align-items-center justify-content-center gap-2"
                    style="min-height: 44px;"
                    data-bs-toggle="modal"
                    data-bs-target="#createCustomPaymentModal">
                <i class="fas fa-plus"></i>
                <span>{{ __('Buat Tagihan Baru') }}</span>
            </button>
        </div>
    </div>

    @if(!$qrisConfigured)
        <div class="alert alert-warning rounded-4 d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-3">
            <div class="small">
                <i class="fas fa-triangle-exclamation me-1"></i>
                <strong>{{ __('Payload QRIS statis belum dikonfigurasi.') }}</strong>
                {{ __('Tagihan tetap bisa dibuat, namun QRIS dinamis baru akan muncul setelah Anda mengunggah QRIS di Konfigurasi Sistem.') }}
            </div>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold flex-shrink-0">
                {{ __('Atur QRIS') }}
            </a>
        </div>
    @endif

    {{-- KPI Island --}}
    @include('admin.custom_payments.partials.kpi')

    {{-- Invoice List Island --}}
    @include('admin.custom_payments.partials.list')
</div>

{{-- ===================================================================== --}}
{{-- MODAL: BUAT TAGIHAN CUSTOM PAYMENT BARU + POST-CREATE QRIS SHARE      --}}
{{-- ===================================================================== --}}
<div class="modal fade m3-sheet-modal" id="createCustomPaymentModal" tabindex="-1" aria-labelledby="createCustomPaymentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0">
            <div class="m3-sheet-handle d-md-none" aria-hidden="true"></div>
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="createCustomPaymentLabel">
                        <i class="fas fa-file-invoice-dollar text-primary me-2"></i>{{ __('Buat Tagihan Custom Payment') }}
                    </h5>
                    <div class="small text-muted">{{ __('Terintegrasi otomatis dengan QRIS Dinamis & Webhook Listener') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>

            {{-- STEP 1: FORM CREATE --}}
            <form id="createCustomPaymentForm" method="POST" action="{{ route('admin.custom-payments.store') }}">
                @csrf
                <div class="modal-body px-4 py-3">
                    <div id="cpFormErrorAlert" class="alert alert-danger rounded-3 small d-none mb-3"></div>

                    {{-- Mode Penagihan Segmented Control --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold small mb-2">{{ __('Target Penagihan') }}</label>
                        <input type="hidden" name="target_mode" id="cpTargetModeInput" value="customer">
                        <div class="cp-segment" role="tablist">
                            <button type="button" class="cp-segment-btn active" data-cp-mode-btn="customer">
                                <i class="fas fa-user-check me-1"></i>{{ __('Customer Website') }}
                            </button>
                            <button type="button" class="cp-segment-btn" data-cp-mode-btn="guest">
                                <i class="fas fa-link me-1"></i>{{ __('Link Publik (Guest)') }}
                            </button>
                        </div>
                    </div>

                    {{-- Panel A: Customer Website Selector --}}
                    <div id="cpCustomerPanel" class="mb-3">
                        <label class="form-label fw-semibold small">{{ __('Pilih Customer Website') }} <span class="text-danger">*</span></label>
                        <input type="hidden" name="customer_id" id="cpCustomerIdInput" value="">

                        <div id="cpSelectedCustomerBox" class="d-none cp-sub-surface rounded-4 p-2 px-3 mb-2">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-truncate" id="cpSelectedCustomerName">-</div>
                                    <div class="text-muted" style="font-size: 0.74rem;" id="cpSelectedCustomerMeta">-</div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1 flex-shrink-0" id="cpClearCustomerBtn">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>

                        <div id="cpCustomerSearchWrap">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent"><i class="fas fa-search text-muted"></i></span>
                                <input type="text"
                                       id="cpCustomerSearchInput"
                                       class="form-control"
                                       autocomplete="off"
                                       placeholder="{{ __('Ketik nama, username, email, atau Telegram ID customer...') }}">
                            </div>
                            <div id="cpCustomerResults" class="cp-customer-results mt-2 d-none"></div>
                        </div>

                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="cpNotifyCustomer" name="notify_customer" value="1" checked>
                            <label class="form-check-label small" for="cpNotifyCustomer">
                                {{ __('Kirim notifikasi Web & Telegram (beserta gambar QRIS) ke customer secara otomatis') }}
                            </label>
                        </div>
                    </div>

                    {{-- Panel B: Guest / Non-Member Optional Metadata --}}
                    <div id="cpGuestPanel" class="mb-3 d-none">
                        <div class="cp-sub-surface rounded-4 p-3">
                            <div class="small text-muted mb-2">
                                <i class="fas fa-globe text-primary me-1"></i>
                                {{ __('Pembeli tidak perlu login atau mendaftar. Cukup salin link tagihan setelah dibuat dan kirimkan via WhatsApp/Telegram.') }}
                            </div>
                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">{{ __('Nama Penerima (Opsional)') }}</label>
                                    <input type="text" name="recipient_name" id="cpRecipientName" class="form-control form-control-sm" maxlength="120" placeholder="{{ __('Misal: Budi / Klien WA') }}">
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">{{ __('Kontak WA / Telegram (Opsional)') }}</label>
                                    <input type="text" name="recipient_contact" id="cpRecipientContact" class="form-control form-control-sm" maxlength="120" placeholder="{{ __('Hanya tampil di panel admin') }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Judul & Nominal --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-7">
                            <label class="form-label fw-semibold small" for="cpTitleInput">{{ __('Judul Transaksi') }} <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="cpTitleInput"
                                   name="title"
                                   class="form-control"
                                   required
                                   minlength="3"
                                   maxlength="160"
                                   placeholder="{{ __('Contoh: Jasa Setup VPS SlowDNS + Domain') }}">
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label fw-semibold small" for="cpAmountInput">{{ __('Nominal Pokok (Rp)') }} <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text fw-semibold">Rp</span>
                                <input type="number"
                                       id="cpAmountInput"
                                       name="amount"
                                       class="form-control cp-tabular fw-bold"
                                       required
                                       min="1000"
                                       max="100000000"
                                       step="1"
                                       placeholder="50000">
                            </div>
                        </div>
                    </div>

                    {{-- Preset Nominal Chips --}}
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach([10000 => '10rb', 25000 => '25rb', 50000 => '50rb', 100000 => '100rb', 250000 => '250rb', 500000 => '500rb'] as $val => $lbl)
                            <button type="button" class="btn btn-outline-secondary cp-chip-preset" data-cp-amount-preset="{{ $val }}">
                                Rp {{ $lbl }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Masa Berlaku & Kode Unik --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small" for="cpExpirySelect">{{ __('Masa Berlaku Tagihan') }}</label>
                            <select name="expiry_minutes" id="cpExpirySelect" class="form-select">
                                <option value="30">{{ __('30 Menit') }}</option>
                                <option value="60">{{ __('1 Jam') }}</option>
                                <option value="360">{{ __('6 Jam') }}</option>
                                <option value="1440" selected>{{ __('24 Jam (Direkomendasikan)') }}</option>
                                <option value="4320">{{ __('3 Hari') }}</option>
                                <option value="10080">{{ __('7 Hari') }}</option>
                                <option value="0">{{ __('Tanpa Batas Waktu') }}</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 d-flex align-items-end">
                            <div class="cp-sub-surface rounded-4 p-2 px-3 w-100">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="cpUseUniqueCode" name="use_unique_code" value="1" checked>
                                    <label class="form-check-label small fw-semibold" for="cpUseUniqueCode">
                                        {{ __('Kode Unik Otomatis (+1–999)') }}
                                    </label>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    {{ __('Disarankan AKTIF agar Android Listener verifikasi otomatis tanpa bentrok.') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Catatan Transaksi --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="cpNotesInput">{{ __('Catatan Transaksi (Tampil ke Pembayar)') }}</label>
                        <textarea id="cpNotesInput"
                                  name="notes"
                                  rows="2"
                                  maxlength="2000"
                                  class="form-control"
                                  placeholder="{{ __('Rincian layanan, keterangan paket, atau instruksi untuk pembayar...') }}"></textarea>
                    </div>

                    {{-- Catatan Internal Admin --}}
                    <div>
                        <a class="small text-decoration-none fw-semibold text-muted" data-bs-toggle="collapse" href="#cpAdminNotesCollapse" role="button" aria-expanded="false">
                            <i class="fas fa-lock me-1"></i>{{ __('Tambah Catatan Internal Admin (opsional, tersembunyi dari pembayar)') }}
                        </a>
                        <div class="collapse mt-2" id="cpAdminNotesCollapse">
                            <textarea name="admin_notes"
                                      id="cpAdminNotesInput"
                                      rows="2"
                                      maxlength="1000"
                                      class="form-control form-control-sm"
                                      placeholder="{{ __('Catatan pribadi admin, tidak pernah tampil di halaman /pay/{token}...') }}"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" id="cpSubmitBtn" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-qrcode me-1"></i>{{ __('Buat Tagihan & QRIS') }}
                    </button>
                </div>
            </form>

            {{-- STEP 2: POST-CREATE READY TO SHARE --}}
            <div id="cpCreatedSuccessPanel" class="d-none">
                <div class="modal-body px-4 py-4 text-center">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mb-2" style="width: 48px; height: 48px; font-size: 1.35rem;">
                        <i class="fas fa-check"></i>
                    </div>
                    <h5 class="fw-bold mb-1">{{ __('Tagihan Siap Dibagikan!') }}</h5>
                    <div class="small text-muted mb-3">
                        <span class="font-monospace fw-semibold" id="cpSuccessRef">-</span> • <span id="cpSuccessTitle">-</span>
                    </div>

                    <div class="cp-sub-surface rounded-4 p-3 mb-3">
                        <div class="small text-muted">{{ __('Total Bayar Tepat') }}</div>
                        <div class="fs-3 fw-bold text-primary cp-tabular" id="cpSuccessTotal">Rp 0</div>
                        <div class="small text-muted cp-tabular" id="cpSuccessBreakdown">-</div>
                    </div>

                    <div id="cpSuccessQrWrap" class="mb-3 d-none">
                        <div class="cp-qr-box mx-auto" data-keep-white="true">
                            <canvas id="cpSuccessQrCanvas" width="220" height="220"></canvas>
                            <div class="small fw-semibold cp-qr-caption mt-2">QRIS Dinamis</div>
                        </div>
                    </div>

                    <div class="input-group mb-3">
                        <input type="text" id="cpSuccessLinkInput" class="form-control font-monospace small" readonly>
                        <button type="button" class="btn btn-primary fw-semibold" id="cpSuccessCopyLinkBtn">
                            <i class="fas fa-copy me-1"></i>{{ __('Salin Link') }}
                        </button>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" id="cpSuccessCopyMsgBtn">
                            <i class="fab fa-whatsapp me-1"></i>{{ __('Salin Pesan WA/Tele') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold d-none" id="cpSuccessDownloadQrBtn">
                            <i class="fas fa-download me-1"></i>{{ __('Unduh QRIS PNG') }}
                        </button>
                        <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold" id="cpSuccessOpenLinkBtn">
                            <i class="fas fa-arrow-up-right-from-square me-1"></i>{{ __('Buka Halaman Bayar') }}
                        </a>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-semibold" id="cpCreateAnotherBtn">
                        <i class="fas fa-plus me-1"></i>{{ __('Buat Tagihan Lagi') }}
                    </button>
                    <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">
                        {{ __('Selesai') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: DETAIL & PREVIEW QRIS TAGIHAN                                  --}}
{{-- ===================================================================== --}}
<div class="modal fade m3-sheet-modal" id="detailCustomPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="m3-sheet-handle d-md-none" aria-hidden="true"></div>
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="cpDetailTitle">{{ __('Detail Tagihan') }}</h6>
                    <div class="small text-muted font-monospace" id="cpDetailRef">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <div class="modal-body px-4 py-3" id="cpDetailBody">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary me-2"></div>{{ __('Memuat detail...') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: PERPANJANG MASA BERLAKU                                        --}}
{{-- ===================================================================== --}}
<div class="modal fade m3-sheet-modal" id="extendCustomPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0">
            <div class="m3-sheet-handle d-md-none" aria-hidden="true"></div>
            <form id="extendCustomPaymentForm" method="POST" action="#" data-m3-soft-form="true">
                @csrf
                <div class="modal-header border-bottom px-4 py-3">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-clock-rotate-left text-primary me-1"></i>{{ __('Perpanjang Tagihan') }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="small text-muted mb-2">
                        {{ __('Invoice:') }} <strong class="font-monospace" id="cpExtendRef">-</strong>
                    </div>
                    <label class="form-label small fw-semibold">{{ __('Masa Berlaku Baru') }}</label>
                    <select name="expiry_minutes" class="form-select">
                        <option value="60">{{ __('+1 Jam dari sekarang') }}</option>
                        <option value="360">{{ __('+6 Jam dari sekarang') }}</option>
                        <option value="1440" selected>{{ __('+24 Jam dari sekarang') }}</option>
                        <option value="4320">{{ __('+3 Hari dari sekarang') }}</option>
                        <option value="10080">{{ __('+7 Hari dari sekarang') }}</option>
                        <option value="0">{{ __('Tanpa Batas Waktu') }}</option>
                    </select>
                    <div class="small text-muted mt-2" style="font-size: 0.74rem;">
                        {{ __('Link publik tetap sama. Jika nominal lama bentrok dengan transaksi lain, kode unik baru akan dialokasikan otomatis.') }}
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-2 d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">{{ __('Perpanjang') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const customersSearchUrl = @json(route('admin.custom-payments.customers'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());

    function showToast(message, type = 'success') {
        if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
            window.M3TaskHub.showToast(message, type);
            return;
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'error' ? 'error' : 'success',
                title: message,
                showConfirmButton: false,
                timer: 2600
            });
        }
    }

    async function copyToClipboard(text, successMsg) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            showToast(successMsg || @json(__('Link tagihan berhasil disalin!')), 'success');
        } catch (err) {
            showToast(@json(__('Gagal menyalin ke clipboard.')), 'error');
        }
    }

    async function refreshIslands(targetUrl) {
        const url = targetUrl || window.location.href;
        if (window.M3TaskHub && typeof window.M3TaskHub.refreshIslands === 'function') {
            await window.M3TaskHub.refreshIslands(['custom-payments-kpi', 'custom-payments-list'], url);
            return;
        }
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) return;
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        ['custom-payments-kpi', 'custom-payments-list'].forEach((name) => {
            const incoming = doc.querySelector('[data-m3-island="' + name + '"]');
            const current = document.querySelector('[data-m3-island="' + name + '"]');
            if (incoming && current) {
                current.innerHTML = incoming.innerHTML;
            }
        });
    }

    // Soft filter / chip / pagination navigation (zero-reload)
    async function softNavigate(url) {
        try {
            if (url !== window.location.href) {
                window.history.pushState({}, '', url);
            }
            await refreshIslands(url);
        } catch (err) {
            window.location.href = url;
        }
    }

    document.addEventListener('click', function (e) {
        const copyBtn = e.target.closest('[data-cp-copy]');
        if (copyBtn) {
            e.preventDefault();
            copyToClipboard(copyBtn.getAttribute('data-cp-copy'), copyBtn.getAttribute('data-cp-copy-label'));
            return;
        }

        const softLink = e.target.closest('[data-cp-soft-nav="true"], [data-cp-soft-pagination] a.page-link');
        if (softLink && softLink.href) {
            e.preventDefault();
            softNavigate(softLink.href);
            return;
        }

        const extendBtn = e.target.closest('[data-cp-extend-url]');
        if (extendBtn) {
            e.preventDefault();
            const form = document.getElementById('extendCustomPaymentForm');
            const refEl = document.getElementById('cpExtendRef');
            if (form) form.action = extendBtn.getAttribute('data-cp-extend-url');
            if (refEl) refEl.textContent = extendBtn.getAttribute('data-cp-extend-ref') || '-';
            const modalEl = document.getElementById('extendCustomPaymentModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
            return;
        }

        const detailBtn = e.target.closest('[data-cp-detail-url]');
        if (detailBtn) {
            e.preventDefault();
            openDetailModal(detailBtn.getAttribute('data-cp-detail-url'));
            return;
        }

        const presetBtn = e.target.closest('[data-cp-amount-preset]');
        if (presetBtn) {
            const amtInput = document.getElementById('cpAmountInput');
            if (amtInput) {
                amtInput.value = presetBtn.getAttribute('data-cp-amount-preset');
                amtInput.focus();
            }
            return;
        }

        const modeBtn = e.target.closest('[data-cp-mode-btn]');
        if (modeBtn) {
            setTargetMode(modeBtn.getAttribute('data-cp-mode-btn'));
        }
    });

    document.addEventListener('submit', function (e) {
        const filterForm = e.target.closest('[data-cp-filter-form]');
        if (filterForm) {
            e.preventDefault();
            const params = new URLSearchParams(new FormData(filterForm));
            for (const [k, v] of [...params.entries()]) {
                if (!v || v === 'all') params.delete(k);
            }
            const qs = params.toString();
            softNavigate(filterForm.action + (qs ? '?' + qs : ''));
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.matches('[data-cp-auto-submit]')) {
            const filterForm = e.target.closest('[data-cp-filter-form]');
            if (filterForm) filterForm.requestSubmit();
        }
    });

    // Mode toggle inside Create Modal
    function setTargetMode(mode) {
        const isGuest = mode === 'guest';
        const modeInput = document.getElementById('cpTargetModeInput');
        if (modeInput) modeInput.value = isGuest ? 'guest' : 'customer';

        document.querySelectorAll('[data-cp-mode-btn]').forEach((b) => {
            b.classList.toggle('active', b.getAttribute('data-cp-mode-btn') === (isGuest ? 'guest' : 'customer'));
        });

        document.getElementById('cpCustomerPanel')?.classList.toggle('d-none', isGuest);
        document.getElementById('cpGuestPanel')?.classList.toggle('d-none', !isGuest);
    }

    // Customer live search
    const searchInput = document.getElementById('cpCustomerSearchInput');
    const resultsBox = document.getElementById('cpCustomerResults');
    const customerIdInput = document.getElementById('cpCustomerIdInput');
    const selectedBox = document.getElementById('cpSelectedCustomerBox');
    const searchWrap = document.getElementById('cpCustomerSearchWrap');
    let searchTimer = null;

    async function fetchCustomers(q) {
        if (!resultsBox) return;
        resultsBox.classList.remove('d-none');
        resultsBox.innerHTML = '<div class="p-3 small text-muted text-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __("Mencari customer...") }}</div>';

        try {
            const res = await fetch(customersSearchUrl + '?q=' + encodeURIComponent(q || ''), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            if (!items.length) {
                resultsBox.innerHTML = '<div class="p-3 small text-muted text-center">{{ __("Customer tidak ditemukan.") }}</div>';
                return;
            }
            resultsBox.innerHTML = '';
            items.forEach((u) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cp-customer-option';
                const left = document.createElement('div');
                left.className = 'min-w-0';
                const nm = document.createElement('div');
                nm.className = 'fw-semibold small text-truncate';
                nm.textContent = u.name + (u.username ? ' (@' + u.username + ')' : '');
                const mt = document.createElement('div');
                mt.className = 'text-muted';
                mt.style.fontSize = '0.73rem';
                mt.textContent = (u.email || ('ID #' + u.id)) + ' • ' + String(u.role || 'customer').toUpperCase();
                left.appendChild(nm);
                left.appendChild(mt);

                const badge = document.createElement('span');
                badge.className = 'badge rounded-pill flex-shrink-0 ' + (u.has_telegram ? 'bg-info-subtle text-info-emphasis' : 'bg-secondary-subtle text-secondary');
                badge.style.fontSize = '0.68rem';
                badge.textContent = u.has_telegram ? 'Telegram' : 'Web';

                btn.appendChild(left);
                btn.appendChild(badge);
                btn.addEventListener('click', () => selectCustomer(u));
                resultsBox.appendChild(btn);
            });
        } catch (err) {
            resultsBox.innerHTML = '<div class="p-3 small text-danger text-center">{{ __("Gagal memuat daftar customer.") }}</div>';
        }
    }

    function selectCustomer(u) {
        if (customerIdInput) customerIdInput.value = String(u.id);
        document.getElementById('cpSelectedCustomerName').textContent = u.name + (u.username ? ' (@' + u.username + ')' : '');
        document.getElementById('cpSelectedCustomerMeta').textContent = (u.email || ('User #' + u.id)) + (u.has_telegram ? ' • Telegram terhubung (auto kirim QRIS)' : ' • Notifikasi Web');
        selectedBox?.classList.remove('d-none');
        searchWrap?.classList.add('d-none');
        resultsBox?.classList.add('d-none');
    }

    function clearSelectedCustomer() {
        if (customerIdInput) customerIdInput.value = '';
        selectedBox?.classList.add('d-none');
        searchWrap?.classList.remove('d-none');
        if (searchInput) searchInput.value = '';
    }

    document.getElementById('cpClearCustomerBtn')?.addEventListener('click', clearSelectedCustomer);

    if (searchInput) {
        searchInput.addEventListener('focus', () => {
            if (resultsBox && resultsBox.classList.contains('d-none')) {
                fetchCustomers(searchInput.value.trim());
            }
        });
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => fetchCustomers(searchInput.value.trim()), 240);
        });
    }

    // Create Invoice AJAX Submit -> Instant QRIS Share Panel
    const createForm = document.getElementById('createCustomPaymentForm');
    const successPanel = document.getElementById('cpCreatedSuccessPanel');
    const formErrAlert = document.getElementById('cpFormErrorAlert');
    let lastCreatedInvoice = null;

    function resetCreateModal() {
        createForm?.reset();
        clearSelectedCustomer();
        setTargetMode('customer');
        formErrAlert?.classList.add('d-none');
        createForm?.classList.remove('d-none');
        successPanel?.classList.add('d-none');
    }

    document.getElementById('createCustomPaymentModal')?.addEventListener('hidden.bs.modal', resetCreateModal);
    document.getElementById('cpCreateAnotherBtn')?.addEventListener('click', resetCreateModal);

    if (createForm) {
        createForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            formErrAlert?.classList.add('d-none');

            const submitBtn = document.getElementById('cpSubmitBtn');
            const origHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>{{ __("Membuat...") }}';
            }

            try {
                const formData = new FormData(createForm);
                if (!document.getElementById('cpUseUniqueCode')?.checked) {
                    formData.set('use_unique_code', '0');
                }
                if (!document.getElementById('cpNotifyCustomer')?.checked) {
                    formData.set('notify_customer', '0');
                }

                const res = await fetch(createForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.status !== 'ok') {
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat()[0] : @json(__('Gagal membuat tagihan.')));
                    if (formErrAlert) {
                        formErrAlert.textContent = msg;
                        formErrAlert.classList.remove('d-none');
                    }
                    return;
                }

                lastCreatedInvoice = data.invoice;
                showToast(data.message || @json(__('Tagihan berhasil dibuat!')), 'success');
                renderCreatedSuccess(lastCreatedInvoice);
                refreshIslands();
            } catch (err) {
                if (formErrAlert) {
                    formErrAlert.textContent = @json(__('Terjadi gangguan jaringan saat membuat tagihan.'));
                    formErrAlert.classList.remove('d-none');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                }
            }
        });
    }

    function renderCreatedSuccess(inv) {
        if (!inv) return;
        createForm?.classList.add('d-none');
        successPanel?.classList.remove('d-none');

        document.getElementById('cpSuccessRef').textContent = inv.invoice_ref;
        document.getElementById('cpSuccessTitle').textContent = inv.title;
        document.getElementById('cpSuccessTotal').textContent = inv.total_pay_formatted;
        document.getElementById('cpSuccessBreakdown').textContent = inv.unique_code > 0
            ? (inv.amount_formatted + ' + Kode Unik ' + inv.unique_code + ' • ' + inv.expires_at_formatted)
            : (inv.amount_formatted + ' (Nominal Persis) • ' + inv.expires_at_formatted);

        const linkInput = document.getElementById('cpSuccessLinkInput');
        if (linkInput) linkInput.value = inv.public_url;
        const openLink = document.getElementById('cpSuccessOpenLinkBtn');
        if (openLink) openLink.href = inv.public_url;

        const qrWrap = document.getElementById('cpSuccessQrWrap');
        const dlBtn = document.getElementById('cpSuccessDownloadQrBtn');
        const canvas = document.getElementById('cpSuccessQrCanvas');

        if (inv.qris_configured && inv.qris_payload && canvas && typeof window.renderLocalQrToCanvas === 'function') {
            qrWrap?.classList.remove('d-none');
            dlBtn?.classList.remove('d-none');
            window.renderLocalQrToCanvas(canvas, inv.qris_payload, 220).catch(() => {
                qrWrap?.classList.add('d-none');
                dlBtn?.classList.add('d-none');
            });
        } else {
            qrWrap?.classList.add('d-none');
            dlBtn?.classList.add('d-none');
        }
    }

    document.getElementById('cpSuccessCopyLinkBtn')?.addEventListener('click', () => {
        if (lastCreatedInvoice) copyToClipboard(lastCreatedInvoice.public_url, @json(__('Link tagihan disalin!')));
    });
    document.getElementById('cpSuccessCopyMsgBtn')?.addEventListener('click', () => {
        if (lastCreatedInvoice) copyToClipboard(lastCreatedInvoice.share_message, @json(__('Template pesan WA/Telegram disalin!')));
    });
    document.getElementById('cpSuccessDownloadQrBtn')?.addEventListener('click', () => {
        const canvas = document.getElementById('cpSuccessQrCanvas');
        if (!canvas || !lastCreatedInvoice) return;
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = 'QRIS-' + lastCreatedInvoice.invoice_ref + '.png';
        a.click();
    });

    // Detail & Preview QRIS Modal
    async function openDetailModal(url) {
        const modalEl = document.getElementById('detailCustomPaymentModal');
        const bodyEl = document.getElementById('cpDetailBody');
        const titleEl = document.getElementById('cpDetailTitle');
        const refEl = document.getElementById('cpDetailRef');
        if (!modalEl || !bodyEl) return;

        titleEl.textContent = @json(__('Detail Tagihan'));
        refEl.textContent = '...';
        bodyEl.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>{{ __("Memuat detail...") }}</div>';

        if (window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            const inv = data.invoice;
            if (!res.ok || !inv) throw new Error('Not found');

            titleEl.textContent = inv.title;
            refEl.textContent = inv.invoice_ref;

            const esc = (s) => {
                const d = document.createElement('div');
                d.textContent = s == null ? '' : String(s);
                return d.innerHTML;
            };

            let html = '';
            html += '<div class="cp-sub-surface rounded-4 p-3 mb-3 text-center">';
            html += '<div class="small text-muted">{{ __("Total Bayar Exact") }}</div>';
            html += '<div class="fs-3 fw-bold text-primary cp-tabular">' + esc(inv.total_pay_formatted) + '</div>';
            html += '<div class="small text-muted cp-tabular">' + (inv.unique_code > 0 ? (esc(inv.amount_formatted) + ' + Kode Unik ' + inv.unique_code) : '{{ __("Nominal Persis") }}') + '</div>';
            html += '</div>';

            if (inv.status === 'pending' && inv.qris_configured && inv.qris_payload) {
                html += '<div class="text-center mb-3">';
                html += '<div class="cp-qr-box mx-auto" data-keep-white="true"><canvas id="cpDetailQrCanvas" width="220" height="220"></canvas><div class="small fw-semibold cp-qr-caption mt-2">QRIS Dinamis</div></div>';
                html += '<div class="mt-2"><button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="cpDetailDownloadQr"><i class="fas fa-download me-1"></i>{{ __("Unduh QRIS PNG") }}</button></div>';
                html += '</div>';
            }

            html += '<div class="small d-flex flex-column gap-2 mb-3">';
            html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Status") }}</span><strong class="text-uppercase">' + esc(inv.status) + '</strong></div>';
            html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Penerima") }}</span><strong>' + esc(inv.recipient_display) + (inv.is_guest ? ' (Guest)' : ' (Member)') + '</strong></div>';
            if (inv.recipient_contact) {
                html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Kontak") }}</span><span>' + esc(inv.recipient_contact) + '</span></div>';
            }
            html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Dibuat") }}</span><span>' + esc(inv.created_at_formatted) + '</span></div>';
            html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Batas Bayar") }}</span><span>' + esc(inv.expires_at_formatted) + '</span></div>';
            if (inv.paid_at_formatted) {
                html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Lunas Pada") }}</span><strong class="text-success">' + esc(inv.paid_at_formatted) + '</strong></div>';
                html += '<div class="d-flex justify-content-between gap-2"><span class="text-muted">{{ __("Verifikasi") }}</span><span>' + esc(inv.verified_source_label) + '</span></div>';
            }
            html += '</div>';

            if (inv.notes) {
                html += '<div class="cp-sub-surface rounded-3 p-2 px-3 small mb-2"><div class="text-muted fw-semibold mb-1">{{ __("Catatan Pembayar:") }}</div><div style="white-space: pre-line;">' + esc(inv.notes) + '</div></div>';
            }
            if (inv.admin_notes) {
                html += '<div class="bg-warning-subtle rounded-3 p-2 px-3 small mb-2"><div class="fw-semibold mb-1"><i class="fas fa-lock me-1"></i>{{ __("Catatan Internal Admin:") }}</div><div style="white-space: pre-line;">' + esc(inv.admin_notes) + '</div></div>';
            }
            if (inv.listener_payload) {
                html += '<div class="bg-body-secondary rounded-3 p-2 px-3 small mb-3 font-monospace" style="font-size: 0.72rem; word-break: break-word;">' + esc(inv.listener_payload) + '</div>';
            }

            html += '<div class="d-flex flex-wrap gap-2 mt-3">';
            html += '<button type="button" class="btn btn-sm btn-primary rounded-pill flex-grow-1 fw-semibold" id="cpDetailCopyLink"><i class="fas fa-link me-1"></i>{{ __("Salin Link") }}</button>';
            html += '<button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-semibold" id="cpDetailCopyMsg"><i class="fab fa-whatsapp me-1"></i>{{ __("Salin Pesan") }}</button>';
            html += '<a href="' + esc(inv.public_url) + '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fas fa-arrow-up-right-from-square"></i></a>';
            html += '</div>';

            bodyEl.innerHTML = html;

            document.getElementById('cpDetailCopyLink')?.addEventListener('click', () => copyToClipboard(inv.public_url, @json(__('Link tagihan disalin!'))));
            document.getElementById('cpDetailCopyMsg')?.addEventListener('click', () => copyToClipboard(inv.share_message, @json(__('Template pesan WA/Telegram disalin!'))));

            const qrCanvas = document.getElementById('cpDetailQrCanvas');
            if (qrCanvas && inv.qris_payload && typeof window.renderLocalQrToCanvas === 'function') {
                window.renderLocalQrToCanvas(qrCanvas, inv.qris_payload, 220).catch(() => {});
                document.getElementById('cpDetailDownloadQr')?.addEventListener('click', () => {
                    const a = document.createElement('a');
                    a.href = qrCanvas.toDataURL('image/png');
                    a.download = 'QRIS-' + inv.invoice_ref + '.png';
                    a.click();
                });
            }
        } catch (err) {
            bodyEl.innerHTML = '<div class="alert alert-danger small mb-0">{{ __("Gagal memuat detail tagihan.") }}</div>';
        }
    }
})();
</script>
@endpush
