@extends('layouts.app')

@section('title', __('Tagihan Saya'))
@section('page_subtitle', __('Daftar tagihan kustom QRIS yang ditautkan ke akun Anda'))

@push('styles')
<style>
    .cb-card {
        background: var(--surface-container-lowest, #ffffff);
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 20px;
        box-shadow: none;
    }
    .cb-sub {
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 16px;
    }
    .cb-tabular {
        font-variant-numeric: tabular-nums;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-2 py-md-3">
    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-3 mb-md-4">
        <div>
            <h4 class="fw-bold mb-0">
                <i class="fas fa-file-invoice-dollar text-primary me-2"></i>{{ __('Tagihan Saya') }}
            </h4>
            <p class="small text-muted mb-0 mt-1">{{ __('Selesaikan pembayaran QRIS dengan verifikasi otomatis atau unduh struk lunas Anda.') }}</p>
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="row g-2 g-md-3 mb-3 mb-md-4">
        <div class="col-6">
            <div class="cb-card p-3 h-100">
                <div class="small text-muted fw-semibold mb-1">{{ __('Menunggu Dibayar') }}</div>
                <div class="fs-4 fw-bold text-warning-emphasis cb-tabular">{{ number_format($summary['pending_count']) }}</div>
                <div class="small text-muted cb-tabular">Rp {{ number_format($summary['pending_total'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6">
            <div class="cb-card p-3 h-100">
                <div class="small text-muted fw-semibold mb-1">{{ __('Sudah Lunas') }}</div>
                <div class="fs-4 fw-bold text-success cb-tabular">{{ number_format($summary['paid_count']) }}</div>
                <div class="small text-muted cb-tabular">Rp {{ number_format($summary['paid_total'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    <div class="cb-card p-3 p-md-4">
        {{-- Status Chips --}}
        <div class="category-scroll-container mb-3">
            @foreach([
                'all' => __('Semua'),
                'pending' => __('Menunggu Bayar'),
                'paid' => __('Lunas'),
                'expired' => __('Kedaluwarsa'),
                'cancelled' => __('Dibatalkan'),
            ] as $key => $label)
                <a href="{{ route('custom-payments.customer.index', $key === 'all' ? [] : ['status' => $key]) }}"
                   class="btn btn-sm rounded-pill px-3 fw-semibold {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($invoices->isEmpty())
            <div class="cb-sub text-center py-5 px-3">
                <div class="text-primary mb-2" style="font-size: 2rem; opacity: 0.7;"><i class="fas fa-receipt"></i></div>
                <h6 class="fw-bold mb-1">{{ __('Tidak ada tagihan') }}</h6>
                <p class="small text-muted mb-0">{{ __('Saat admin membuatkan tagihan khusus untuk akun Anda, daftarnya akan muncul otomatis di sini.') }}</p>
            </div>
        @else
            <div class="d-flex flex-column gap-2 gap-md-3">
                @foreach($invoices as $inv)
                    @php
                        $badgeClass = match($inv->status) {
                            'paid' => 'bg-success-subtle text-success border border-success-subtle',
                            'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                            'expired' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                            default => 'bg-danger-subtle text-danger border border-danger-subtle',
                        };
                        $statusLabel = match($inv->status) {
                            'paid' => __('Lunas'),
                            'pending' => __('Menunggu Bayar'),
                            'expired' => __('Kedaluwarsa'),
                            default => __('Dibatalkan'),
                        };
                    @endphp
                    <div class="cb-sub p-3 d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3">
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <span class="badge rounded-pill font-monospace bg-body-secondary text-body border" style="font-size: 0.72rem;">
                                    {{ $inv->invoice_ref }}
                                </span>
                                <span class="badge rounded-pill px-2 py-1 {{ $badgeClass }}">{{ $statusLabel }}</span>
                            </div>
                            <div class="fw-bold text-body mb-1">{{ $inv->title }}</div>
                            @if($inv->notes)
                                <div class="small text-muted mb-1" style="white-space: pre-line;">{{ \Illuminate\Support\Str::limit($inv->notes, 180) }}</div>
                            @endif
                            <div class="small text-muted cb-tabular" style="font-size: 0.76rem;">
                                @if($inv->isPaid() && $inv->paid_at)
                                    <i class="fas fa-circle-check text-success me-1"></i>{{ __('Lunas pada') }} {{ $inv->paid_at->format('d M Y, H:i') }} WIB
                                @elseif($inv->expires_at)
                                    <i class="fas fa-clock me-1"></i>{{ __('Batas bayar:') }} {{ $inv->expires_at->format('d M Y, H:i') }} WIB
                                @else
                                    <i class="fas fa-infinity me-1"></i>{{ __('Tanpa batas waktu') }}
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-row flex-md-column align-items-center align-items-md-end justify-content-between gap-2 flex-shrink-0">
                            <div class="text-start text-md-end cb-tabular">
                                <div class="small text-muted" style="font-size: 0.72rem;">{{ __('Total Bayar') }}</div>
                                <div class="fw-bold fs-5 text-primary">Rp {{ number_format($inv->total_pay, 0, ',', '.') }}</div>
                            </div>

                            <a href="{{ $inv->public_url }}"
                               class="btn btn-sm rounded-pill px-4 fw-semibold d-inline-flex align-items-center justify-content-center {{ $inv->isPending() ? 'btn-primary' : 'btn-outline-primary' }}"
                               style="min-height: 40px;">
                                @if($inv->isPending())
                                    <i class="fas fa-qrcode me-2"></i>{{ __('Bayar Sekarang') }}
                                @elseif($inv->isPaid())
                                    <i class="fas fa-receipt me-2"></i>{{ __('Lihat Struk') }}
                                @else
                                    <i class="fas fa-eye me-2"></i>{{ __('Detail') }}
                                @endif
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($invoices->hasPages())
                <div class="d-flex justify-content-center mt-4">
                    {{ $invoices->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
