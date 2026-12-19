@extends('layouts.app')

@section('title', __('Top-Up & Injeksi Saldo Dompet'))
@section('page_subtitle', __('Verifikasi top-up QRIS, injeksi saldo, serta aturan penggunaan saldo global & per-user'))

@push('styles')
<style>
    .wallet-mode-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        border-radius: 14px;
        border: 1.5px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-low, var(--bs-body-bg));
        cursor: pointer;
        transition: border-color 160ms ease, background-color 160ms ease;
    }
    .wallet-mode-card:has(input:checked) {
        border-color: var(--primary);
        background: rgba(var(--primary-rgb, 101, 85, 143), 0.08);
    }
    .wallet-mode-card input[type="radio"] {
        margin-top: 3px;
        flex-shrink: 0;
        border-radius: 50% !important;
    }
    .wallet-switch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-low, var(--bs-body-bg));
    }
    .wallet-switch-row .form-check.form-switch {
        padding-left: 0;
        margin: 0;
        min-height: auto;
        display: flex;
        align-items: center;
    }
    .wallet-switch-row .form-check-input {
        margin-left: 0 !important;
        float: none !important;
        flex-shrink: 0;
        cursor: pointer;
    }
    .wallet-nav-tabs {
        display: inline-flex;
        gap: 6px;
        padding: 5px;
        border-radius: 999px;
        background: var(--surface-container, var(--bs-tertiary-bg));
        border: 1px solid var(--outline-variant, var(--bs-border-color));
    }
    .wallet-nav-tabs .nav-link {
        border: none;
        border-radius: 999px;
        padding: 8px 18px;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--on-surface-variant, var(--bs-secondary-color));
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        transition: background-color 180ms ease, color 180ms ease;
    }
    .wallet-nav-tabs .nav-link.active {
        background: var(--primary);
        color: var(--on-primary, #ffffff);
    }
    .wallet-nav-tabs .nav-link:not(.active):hover {
        color: var(--on-surface, var(--bs-body-color));
        background: var(--surface-container-high, rgba(127, 127, 127, 0.1));
    }
</style>
@endpush

@section('content')
{{-- Unified Responsive M3 Page Header (Desktop & Mobile) --}}
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2.5 mb-3">
    <div>
        <h4 class="fw-bold text-body mb-0.5 d-flex align-items-center gap-2">
            <i class="fas fa-coins text-primary"></i>
            <span>{{ __('Top-Up & Injeksi Saldo Dompet') }}</span>
        </h4>
        <p class="small text-secondary mb-0">{{ __('Verifikasi top-up QRIS, injeksi saldo, serta aturan penggunaan saldo global & per-user') }}</p>
    </div>
    <div class="d-flex gap-2 flex-shrink-0">
        <button type="button" class="btn btn-primary rounded-pill flex-grow-1 flex-md-grow-0 fw-semibold px-3.5 py-2" data-bs-toggle="modal" data-bs-target="#injectWalletModal">
            <i class="fas fa-bolt me-1.5"></i>{{ __('Injeksi / Potong Saldo') }}
        </button>
        <button type="button" class="btn btn-tonal rounded-pill fw-semibold px-3 py-2 btn-open-new-user-rule" id="btnOpenNewUserRuleTop" data-bs-toggle="modal" data-bs-target="#userSpendRuleModal">
            <i class="fas fa-user-shield me-1"></i>{{ __('Rules User') }}
        </button>
    </div>
</div>

{{-- 4 KPI Metric Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-3.5">
                <small class="text-secondary fw-semibold">{{ __('Menunggu QRIS') }}</small>
                <div class="fs-3 fw-bold text-warning mt-1 m3-tabular-nums">{{ $pendingCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-3.5">
                <small class="text-secondary fw-semibold">{{ __('Kedaluwarsa') }}</small>
                <div class="fs-3 fw-bold text-danger mt-1 m3-tabular-nums">{{ $expiredCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-3.5">
                <small class="text-secondary fw-semibold">{{ __('Total Saldo Pelanggan') }}</small>
                <div class="fs-4 fw-bold text-primary mt-1 m3-tabular-nums">Rp {{ number_format($totalCustomerBalance, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-3.5">
                <small class="text-secondary fw-semibold">{{ __('Total Top-Up Terkonfirmasi') }}</small>
                <div class="fs-4 fw-bold text-success mt-1 m3-tabular-nums">Rp {{ number_format($totalPaidTopup, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

{{-- M3 Pill Navigation Tabs --}}
@php
    $tab = $activeTab ?? 'topups';
    $curMode = $spendPolicy['mode'] ?? 'all';
    $selectedProdIds = $spendPolicy['product_ids'] ?? [];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="m3-scroll-pills">
        <ul class="nav wallet-nav-tabs" id="adminWalletTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $tab === 'topups' ? 'active' : '' }}" id="tab-topups-btn" data-bs-toggle="tab" data-bs-target="#pane-topups" type="button" role="tab" aria-selected="{{ $tab === 'topups' ? 'true' : 'false' }}">
                    <i class="fas fa-coins"></i>
                    <span>{{ __('Permintaan Top-Up') }}</span>
                    @if($pendingCount > 0)
                        <span class="badge rounded-pill {{ $tab === 'topups' ? 'bg-white text-primary' : 'bg-warning text-dark' }}">{{ $pendingCount }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $tab === 'global_rules' ? 'active' : '' }}" id="tab-global-rules-btn" data-bs-toggle="tab" data-bs-target="#pane-global-rules" type="button" role="tab" aria-selected="{{ $tab === 'global_rules' ? 'true' : 'false' }}">
                    <i class="fas fa-shield-halved"></i>
                    <span>{{ __('Aturan Saldo Global') }}</span>
                    @if(!empty($spendSummary['restricted']))
                        <span class="badge rounded-pill {{ $tab === 'global_rules' ? 'bg-white text-primary' : 'bg-warning-subtle text-warning' }}">{{ __('Aktif') }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $tab === 'user_rules' ? 'active' : '' }}" id="tab-user-rules-btn" data-bs-toggle="tab" data-bs-target="#pane-user-rules" type="button" role="tab" aria-selected="{{ $tab === 'user_rules' ? 'true' : 'false' }}">
                    <i class="fas fa-user-lock"></i>
                    <span>{{ __('Aturan Per-User') }}</span>
                    <span class="badge rounded-pill {{ $tab === 'user_rules' ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">{{ $usersWithCustomRules->count() }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="small text-secondary d-none d-lg-flex align-items-center gap-2">
        <span>{{ __('Kebijakan Global:') }}</span>
        <span class="badge rounded-pill {{ !empty($spendSummary['restricted']) ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }} px-2.5 py-1">
            {{ $spendSummary['short_label'] ?? __('Semua produk') }}
        </span>
    </div>
</div>

<div class="tab-content" id="adminWalletTabContent">
    {{-- ============================================================== --}}
    {{-- TAB 1: DAFTAR PERMINTAAN TOP-UP & RIWAYAT INJEKSI (FULL-WIDTH) --}}
    {{-- ============================================================== --}}
    <div class="tab-pane fade {{ $tab === 'topups' ? 'show active' : '' }}" id="pane-topups" role="tabpanel" data-m3-island="admin-wallet-topups">
        <div class="card border-0 rounded-4 shadow-sm mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="fw-bold mb-0 text-body"><i class="fas fa-coins text-primary me-1.5"></i>{{ __('Daftar Permintaan Top-Up Saldo') }}</h5>
                    <form action="{{ route('admin.wallet.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center w-100 w-md-auto">
                        <input type="hidden" name="tab" value="topups">
                        <select name="status" class="form-select form-select-sm flex-grow-1 flex-md-grow-0" style="min-width: 145px; width: auto;" onchange="this.form.submit()">
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>{{ __('Semua Status') }}</option>
                            <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>{{ __('Menunggu') }}</option>
                            <option value="expired" {{ $statusFilter === 'expired' ? 'selected' : '' }}>{{ __('Kedaluwarsa') }}</option>
                            <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>{{ __('Terkonfirmasi') }}</option>
                            <option value="cancelled" {{ $statusFilter === 'cancelled' ? 'selected' : '' }}>{{ __('Dibatalkan') }}</option>
                        </select>
                        <div class="d-flex gap-1.5 flex-grow-1 flex-md-grow-0">
                            <input type="text" name="search" class="form-control form-control-sm flex-grow-1" style="min-width: 170px;" placeholder="{{ __('Cari ref / username...') }}" value="{{ $search }}">
                            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 flex-shrink-0">{{ __('Filter') }}</button>
                        </div>
                    </form>
                </div>

                {{-- Desktop Table View --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="small text-muted">
                                <th>{{ __('Referensi') }}</th>
                                <th>{{ __('Pelanggan') }}</th>
                                <th class="text-end">{{ __('Saldo / Transfer') }}</th>
                                <th>{{ __('Status & Sumber') }}</th>
                                <th class="text-end">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topups as $topup)
                                <tr>
                                    <td>
                                        <div class="fw-bold font-monospace small text-body">{{ $topup->topup_ref }}</div>
                                        <small class="text-muted">{{ $topup->created_at->format('d M Y H:i') }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small text-body">{{ $topup->user->full_name ?? $topup->user->username ?? ('User #' . $topup->user_id) }}</div>
                                        <small class="text-muted">{{ '@' . ($topup->user->username ?? '-') }}</small>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="fw-semibold small text-body m3-tabular-nums">Rp {{ number_format($topup->amount, 0, ',', '.') }}</div>
                                        <small class="fw-bold text-primary m3-tabular-nums">{{ __('Bayar:') }} Rp {{ number_format($topup->total_pay, 0, ',', '.') }}</small>
                                    </td>
                                    <td>
                                        @if($topup->status === 'paid')
                                            <span class="badge bg-primary-subtle text-primary rounded-pill">{{ __('Terkonfirmasi') }}</span>
                                            @if($topup->verified_source)
                                                <div class="small text-muted mt-0.5 font-monospace" style="font-size: 0.68rem;">{{ $topup->verified_source }}</div>
                                            @endif
                                            @if($topup->admin_note)
                                                <div class="small text-secondary" style="font-size: 0.72rem;">{{ $topup->admin_note }}</div>
                                            @endif
                                        @elseif($topup->status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning rounded-pill">{{ __('Menunggu') }}</span>
                                        @elseif($topup->status === 'expired')
                                            <span class="badge bg-danger-subtle text-danger rounded-pill">{{ __('Kedaluwarsa') }}</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill">{{ __('Dibatalkan') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if($topup->status === 'pending')
                                            <div class="d-inline-flex gap-1">
                                                <button type="button"
                                                        class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold btn-open-manual-confirm"
                                                        data-action="{{ route('admin.wallet.topup.confirm', $topup->id) }}"
                                                        data-ref="{{ $topup->topup_ref }}"
                                                        data-user="{{ $topup->user->username ?? $topup->user->full_name ?? ('User #' . $topup->user_id) }}"
                                                        data-amount="Rp {{ number_format($topup->amount, 0, ',', '.') }}"
                                                        data-total="Rp {{ number_format($topup->total_pay, 0, ',', '.') }}">
                                                    <i class="fas fa-check me-1"></i>{{ __('Konfirmasi Manual') }}
                                                </button>
                                                <form action="{{ route('admin.wallet.topup.reject', $topup->id) }}" method="POST" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="{{ __('Batalkan') }}">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif($topup->status === 'paid')
                                            <span class="text-muted small"><i class="fas fa-check-double text-primary"></i></span>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4 small">{{ __('Belum ada permintaan top-up saldo.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Collapsible Compact List (< 768px) --}}
                <div class="d-md-none m3-collapsible-list" id="adminTopupAccordion">
                    @forelse($topups as $topup)
                        <div class="m3-mobile-item-card m3-collapsible-card">
                            <div class="m3-compact-row">
                                <button type="button"
                                        class="m3-compact-trigger"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#adminTopupCollapse-{{ $topup->id }}"
                                        aria-expanded="false"
                                        aria-controls="adminTopupCollapse-{{ $topup->id }}">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-bold font-monospace text-body text-truncate" style="font-size: 0.82rem;">{{ $topup->topup_ref }}</div>
                                        <div class="text-secondary text-truncate" style="font-size: 0.73rem;">
                                            {{ $topup->user->full_name ?? $topup->user->username ?? ('User #' . $topup->user_id) }} · {{ $topup->created_at->format('d M, H:i') }}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <div class="text-end">
                                            <div class="fw-bold text-primary m3-tabular-nums" style="font-size: 0.8rem;">Rp {{ number_format($topup->amount, 0, ',', '.') }}</div>
                                            @if($topup->status === 'paid')
                                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0" style="font-size: 0.64rem;">{{ __('Terkonfirmasi') }}</span>
                                            @elseif($topup->status === 'pending')
                                                <span class="badge bg-warning-subtle text-warning rounded-pill px-2 py-0" style="font-size: 0.64rem;">{{ __('Menunggu') }}</span>
                                            @elseif($topup->status === 'expired')
                                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-0" style="font-size: 0.64rem;">{{ __('Kedaluwarsa') }}</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-0" style="font-size: 0.64rem;">{{ __('Dibatalkan') }}</span>
                                            @endif
                                        </div>
                                        <i class="fas fa-chevron-down m3-compact-chevron"></i>
                                    </div>
                                </button>
                            </div>

                            <div class="collapse" id="adminTopupCollapse-{{ $topup->id }}" data-bs-parent="#adminTopupAccordion">
                                <div class="m3-collapsible-body">
                                    <div class="small text-secondary mb-2">
                                        <div>{{ __('User:') }} <strong class="text-body">{{ $topup->user->full_name ?? $topup->user->username ?? ('User #' . $topup->user_id) }}</strong> <span class="font-monospace">({{ '@' . ($topup->user->username ?? '-') }})</span></div>
                                        <div class="d-flex justify-content-between mt-1">
                                            <span>{{ __('Bayar QRIS:') }} <strong class="text-primary m3-tabular-nums">Rp {{ number_format($topup->total_pay, 0, ',', '.') }}</strong></span>
                                            <span>{{ $topup->created_at->format('d M Y, H:i') }}</span>
                                        </div>
                                    </div>

                                    @if($topup->status === 'pending')
                                        <div class="d-flex gap-1.5">
                                            <button type="button"
                                                    class="btn btn-sm btn-primary m3-compact-action-btn flex-grow-1 btn-open-manual-confirm px-2.5"
                                                    data-action="{{ route('admin.wallet.topup.confirm', $topup->id) }}"
                                                    data-ref="{{ $topup->topup_ref }}"
                                                    data-user="{{ $topup->user->username ?? $topup->user->full_name ?? ('User #' . $topup->user_id) }}"
                                                    data-amount="Rp {{ number_format($topup->amount, 0, ',', '.') }}"
                                                    data-total="Rp {{ number_format($topup->total_pay, 0, ',', '.') }}">
                                                <i class="fas fa-check"></i><span>{{ __('Konfirmasi Manual') }}</span>
                                            </button>
                                            <form action="{{ route('admin.wallet.topup.reject', $topup->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger m3-compact-action-btn px-3" title="{{ __('Batalkan') }}">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @elseif($topup->verified_source || $topup->admin_note)
                                        <div class="small text-secondary">
                                            @if($topup->verified_source)
                                                <span class="badge bg-secondary-subtle text-body font-monospace">{{ $topup->verified_source }}</span>
                                            @endif
                                            @if($topup->admin_note)
                                                <span class="ms-1">{{ $topup->admin_note }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 small">{{ __('Belum ada permintaan top-up saldo.') }}</div>
                    @endforelse
                </div>

                @if($topups->hasPages())
                    <div class="mt-3">{{ $topups->links() }}</div>
                @endif
            </div>
        </div>

        {{-- Riwayat Injeksi & Penyesuaian Saldo Admin --}}
        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-body">
                        <i class="fas fa-clock-rotate-left text-primary me-1.5"></i>{{ __('Riwayat Injeksi & Penyesuaian Saldo Terbaru') }}
                    </h6>
                    <button type="button" class="btn btn-sm btn-tonal rounded-pill px-3 fw-semibold d-none d-md-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#injectWalletModal">
                        <i class="fas fa-bolt text-primary"></i><span>{{ __('Injeksi / Potong Saldo') }}</span>
                    </button>
                </div>

                {{-- Desktop Table --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="small text-muted">
                                <th>{{ __('Waktu') }}</th>
                                <th>{{ __('User') }}</th>
                                <th>{{ __('Keterangan') }}</th>
                                <th class="text-end">{{ __('Nominal') }}</th>
                                <th class="text-end">{{ __('Saldo Akhir') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentAdjustments as $adj)
                                <tr>
                                    <td class="small text-secondary text-nowrap">{{ $adj->created_at->format('d M Y H:i') }}</td>
                                    <td class="small fw-semibold text-body">
                                        {{ $adj->user->full_name ?? $adj->user->username ?? ('User #' . $adj->user_id) }}
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ '@' . ($adj->user->username ?? '-') }}</div>
                                    </td>
                                    <td class="small">
                                        <div class="text-body">{{ $adj->description ?: '-' }}</div>
                                        @if($adj->reference)
                                            <span class="font-monospace text-muted" style="font-size: 0.68rem;">{{ $adj->reference }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold small text-nowrap m3-tabular-nums {{ $adj->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                        {{ $adj->type === 'credit' ? '+' : '-' }}Rp {{ number_format($adj->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end small fw-semibold text-body text-nowrap m3-tabular-nums">
                                        Rp {{ number_format($adj->balance_after, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3 small">{{ __('Belum ada riwayat injeksi saldo admin.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Collapsible Compact List for Adjustments --}}
                <div class="d-md-none m3-collapsible-list" id="adminAdjAccordion">
                    @forelse($recentAdjustments as $adj)
                        <div class="m3-mobile-item-card m3-collapsible-card">
                            <div class="m3-compact-row">
                                <button type="button"
                                        class="m3-compact-trigger"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#adminAdjCollapse-{{ $adj->id }}"
                                        aria-expanded="false"
                                        aria-controls="adminAdjCollapse-{{ $adj->id }}">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-bold text-body text-truncate" style="font-size: 0.84rem;">
                                            {{ $adj->user->full_name ?? $adj->user->username ?? ('User #' . $adj->user_id) }}
                                        </div>
                                        <div class="text-secondary text-truncate" style="font-size: 0.72rem;">
                                            {{ $adj->created_at->format('d M Y H:i') }} · {{ __('Saldo:') }} <span class="m3-tabular-nums">Rp {{ number_format($adj->balance_after, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <span class="fw-bold m3-tabular-nums {{ $adj->type === 'credit' ? 'text-success' : 'text-danger' }}" style="font-size: 0.8rem;">
                                            {{ $adj->type === 'credit' ? '+' : '-' }}Rp {{ number_format($adj->amount, 0, ',', '.') }}
                                        </span>
                                        <i class="fas fa-chevron-down m3-compact-chevron"></i>
                                    </div>
                                </button>
                            </div>
                            <div class="collapse" id="adminAdjCollapse-{{ $adj->id }}" data-bs-parent="#adminAdjAccordion">
                                <div class="m3-collapsible-body small text-secondary">
                                    <div class="mb-1"><strong class="text-body">{{ '@' . ($adj->user->username ?? '-') }}</strong></div>
                                    <div class="text-body">{{ $adj->description ?: '-' }}</div>
                                    @if($adj->reference)
                                        <div class="font-monospace text-muted mt-1" style="font-size: 0.7rem;">{{ $adj->reference }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-3 small">{{ __('Belum ada riwayat injeksi saldo admin.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- TAB 2: ATURAN PENGGUNAAN SALDO GLOBAL (SPACIOUS 2-COLUMN)      --}}
    {{-- ============================================================== --}}
    <div class="tab-pane fade {{ $tab === 'global_rules' ? 'show active' : '' }}" id="pane-global-rules" role="tabpanel">
        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-body mb-1">
                            <i class="fas fa-shield-halved text-primary me-1.5"></i>{{ __('Aturan Penggunaan Saldo Dompet (Global)') }}
                        </h5>
                        <p class="small text-secondary mb-0">
                            {{ __('Berlaku untuk seluruh pelanggan secara default. Anda tetap dapat memberi pengecualian khusus pada tab Aturan Per-User.') }}
                        </p>
                    </div>
                    <span class="badge rounded-pill px-3 py-1.5 {{ !empty($spendSummary['restricted']) ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }}">
                        {{ $spendSummary['short_label'] ?? __('Semua produk') }}
                    </span>
                </div>

                <form action="{{ route('admin.wallet.spend-rules.update') }}" method="POST" id="walletSpendRulesForm">
                    @csrf
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="d-flex flex-column gap-2.5 mb-3">
                                <label class="wallet-mode-card">
                                    <input type="radio" name="mode" value="all" class="form-check-input wallet-rule-mode-radio" {{ $curMode === 'all' ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-bold text-body small">{{ __('Semua Produk (Bebas)') }}</div>
                                        <div class="text-secondary" style="font-size: 0.78rem;">{{ __('Saldo dapat digunakan untuk membeli seluruh produk di katalog tanpa pembatasan.') }}</div>
                                    </div>
                                </label>

                                <label class="wallet-mode-card">
                                    <input type="radio" name="mode" value="vpn_only" class="form-check-input wallet-rule-mode-radio" {{ $curMode === 'vpn_only' ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-bold text-body small">{{ __('Khusus Produk VPN Saja') }}</div>
                                        <div class="text-secondary" style="font-size: 0.78rem;">{{ __('Saldo hanya bisa dipakai beli/perpanjang produk VPN. Produk non-VPN wajib menggunakan QRIS.') }}</div>
                                    </div>
                                </label>

                                <label class="wallet-mode-card">
                                    <input type="radio" name="mode" value="selected_products" class="form-check-input wallet-rule-mode-radio" {{ $curMode === 'selected_products' ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-bold text-body small">{{ __('Produk & Kategori Pilihan') }}</div>
                                        <div class="text-secondary" style="font-size: 0.78rem;">{{ __('Pilih kombinasi kategori (VPN / VCC) dan/atau produk spesifik yang boleh dibeli dengan saldo.') }}</div>
                                    </div>
                                </label>
                            </div>

                            <div id="walletSelectedProductsBox" class="p-3 rounded-4 border {{ $curMode === 'selected_products' ? '' : 'd-none' }}" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                                <div class="small fw-bold text-body mb-2">{{ __('Kategori Otomatis') }}</div>
                                <div class="d-flex flex-column gap-2 mb-3">
                                    <div class="wallet-switch-row" style="background: var(--surface-container-lowest);">
                                        <label class="small fw-semibold text-body mb-0" for="ruleAllowVpn">{{ __('Izinkan Semua Produk VPN') }}</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="ruleAllowVpn" name="allow_vpn" value="1" {{ !empty($spendPolicy['allow_vpn']) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                    <div class="wallet-switch-row" style="background: var(--surface-container-lowest);">
                                        <label class="small fw-semibold text-body mb-0" for="ruleAllowVcc">{{ __('Izinkan Semua Produk VCC') }}</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="ruleAllowVcc" name="allow_vcc" value="1" {{ !empty($spendPolicy['allow_vcc']) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div class="small fw-bold text-body mb-2">{{ __('Produk Spesifik Tambahan') }}</div>
                                <div class="overflow-y-auto border rounded-3 p-2.5 d-flex flex-column gap-1.5" style="max-height: 220px; background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                                    @forelse($allProducts ?? [] as $prod)
                                        <label class="d-flex align-items-center gap-2 small mb-0 py-0.5 cursor-pointer">
                                            <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="product_ids[]" value="{{ $prod->id }}" {{ in_array((int) $prod->id, $selectedProdIds, true) ? 'checked' : '' }}>
                                            <span class="text-body text-truncate flex-grow-1">{{ $prod->name }}</span>
                                            @if($prod->is_vpn)
                                                <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.64rem;">VPN</span>
                                            @elseif($prod->is_vcc)
                                                <span class="badge bg-info-subtle text-info rounded-pill" style="font-size: 0.64rem;">VCC</span>
                                            @endif
                                        </label>
                                    @empty
                                        <span class="text-muted small">{{ __('Belum ada produk.') }}</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div id="walletRestrictionExtraBox" class="d-flex flex-column gap-3 mb-3 {{ $curMode === 'all' ? 'd-none' : '' }}">
                                <div class="wallet-switch-row">
                                    <div>
                                        <label class="small fw-bold text-body d-block mb-0" for="ruleApplyResellerApi">{{ __('Terapkan pada Reseller API (H2H)') }}</label>
                                        <small class="text-secondary" style="font-size: 0.72rem;">{{ __('Jika nonaktif, transaksi H2H API tidak terkena pembatasan global ini.') }}</small>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="ruleApplyResellerApi" name="apply_reseller_api" value="1" {{ !empty($spendPolicy['apply_reseller_api']) ? 'checked' : '' }}>
                                    </div>
                                </div>

                                <div>
                                    <label class="form-label small fw-bold text-body mb-1">{{ __('Catatan Info untuk Pelanggan (Opsional)') }}</label>
                                    <textarea name="custom_notice" rows="3" class="form-control form-control-sm" maxlength="400" placeholder="{{ __('Kosongkan untuk memakai pesan otomatis sistem di halaman Dompet Saldo pelanggan...') }}">{{ $spendPolicy['custom_notice'] ?? '' }}</textarea>
                                    <small class="text-muted" style="font-size: 0.72rem;">{{ __('Ditampilkan di halaman Dompet Saldo sebelum pelanggan melakukan Top-Up QRIS.') }}</small>
                                </div>
                            </div>

                            <div class="p-3 rounded-4 border mb-3 small" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                                <div class="fw-bold text-body mb-1"><i class="fas fa-circle-info text-primary me-1.5"></i>{{ __('Cara Kerja Prioritas Rules') }}</div>
                                <div class="text-secondary lh-sm" style="font-size: 0.76rem;">
                                    {{ __('Jika seorang user memiliki konfigurasi khusus di tab Aturan Per-User, aturan milik user tersebut akan mengesampingkan (override) aturan global ini.') }}
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold py-2.5">
                                <i class="fas fa-save me-1.5"></i>{{ __('Simpan Aturan Global') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- TAB 3: ATURAN PENGGUNAAN SALDO PER-USER (OVERRIDE PER AKUN)    --}}
    {{-- ============================================================== --}}
    <div class="tab-pane fade {{ $tab === 'user_rules' ? 'show active' : '' }}" id="pane-user-rules" role="tabpanel">
        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-body mb-1">
                            <i class="fas fa-user-lock text-primary me-1.5"></i>{{ __('Aturan Penggunaan Saldo Per-User') }}
                        </h5>
                        <p class="small text-secondary mb-0">
                            {{ __('Berikan pengecualian khusus (mis. akses penuh untuk VIP/Reseller meski global khusus VPN, atau pembatasan produk khusus untuk user tertentu).') }}
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3.5 py-2 fw-semibold btn-open-new-user-rule" data-bs-toggle="modal" data-bs-target="#userSpendRuleModal">
                        <i class="fas fa-plus me-1"></i>{{ __('Tambah / Edit Rules User') }}
                    </button>
                </div>

                @if($usersWithCustomRules->isEmpty())
                    <div class="text-center py-5 px-3 border rounded-4" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background: var(--primary-container); color: var(--on-primary-container);">
                            <i class="fas fa-users-gear fs-4"></i>
                        </div>
                        <h6 class="fw-bold text-body mb-1">{{ __('Belum Ada Aturan Khusus Per-User') }}</h6>
                        <p class="small text-secondary mb-3" style="max-width: 440px; margin: 0 auto;">
                            {{ __('Saat ini semua pengguna mengikuti Aturan Saldo Global (:rule). Klik tombol di bawah untuk menetapkan aturan khusus bagi user tertentu.', ['rule' => $spendSummary['short_label'] ?? __('Semua produk')]) }}
                        </p>
                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold btn-open-new-user-rule" data-bs-toggle="modal" data-bs-target="#userSpendRuleModal">
                            <i class="fas fa-user-shield me-1.5"></i>{{ __('Atur Rules User Pertama') }}
                        </button>
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr class="small text-muted">
                                    <th>{{ __('Pengguna') }}</th>
                                    <th class="text-end">{{ __('Saldo Dompet') }}</th>
                                    <th>{{ __('Aturan Khusus Aktif') }}</th>
                                    <th class="text-end">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($usersWithCustomRules as $uRule)
                                    @php
                                        $uSummary = $uRule->effective_spend_summary ?? ['restricted' => false, 'short_label' => __('Semua produk')];
                                        $uRulePayload = [
                                            'user_id' => $uRule->id,
                                            'mode' => $uRule->wallet_spend_rules['mode'] ?? 'all',
                                            'allow_vpn' => !empty($uRule->wallet_spend_rules['allow_vpn']),
                                            'allow_vcc' => !empty($uRule->wallet_spend_rules['allow_vcc']),
                                            'product_ids' => $uRule->wallet_spend_rules['product_ids'] ?? [],
                                            'apply_reseller_api' => !empty($uRule->wallet_spend_rules['apply_reseller_api']),
                                            'custom_notice' => $uRule->wallet_spend_rules['custom_notice'] ?? '',
                                        ];
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-bold small text-body">{{ $uRule->full_name ?: $uRule->username }}</div>
                                            <small class="text-muted">{{ '@' . ($uRule->username ?? '-') }} · <span class="text-capitalize">{{ $uRule->role }}</span></small>
                                        </td>
                                        <td class="text-end fw-bold small text-primary m3-tabular-nums text-nowrap">
                                            Rp {{ number_format((int) ($uRule->customer_wallet_balance ?? 0), 0, ',', '.') }}
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill {{ !empty($uSummary['restricted']) ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }} px-2.5 py-1">
                                                {{ $uSummary['short_label'] }}
                                            </span>
                                            @if(!empty($uRule->wallet_spend_rules['custom_notice']))
                                                <div class="small text-secondary mt-1" style="font-size: 0.72rem;">{{ Str::limit($uRule->wallet_spend_rules['custom_notice'], 70) }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex gap-1.5">
                                                <button type="button"
                                                        class="btn btn-sm btn-tonal rounded-pill px-3 fw-semibold btn-edit-user-rule"
                                                        data-rule='@json($uRulePayload)'>
                                                    <i class="fas fa-pen me-1"></i>{{ __('Ubah') }}
                                                </button>
                                                <form action="{{ route('admin.wallet.user-spend-rules.reset', $uRule->id) }}" method="POST" class="m-0" onsubmit="confirmAction(event, '{{ __('Reset aturan user ini agar kembali mengikuti Aturan Global?') }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                        <i class="fas fa-rotate-left me-1"></i>{{ __('Reset') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile List --}}
                    <div class="d-md-none d-flex flex-column gap-2.5">
                        @foreach($usersWithCustomRules as $uRule)
                            @php
                                $uSummary = $uRule->effective_spend_summary ?? ['restricted' => false, 'short_label' => __('Semua produk')];
                                $uRulePayload = [
                                    'user_id' => $uRule->id,
                                    'mode' => $uRule->wallet_spend_rules['mode'] ?? 'all',
                                    'allow_vpn' => !empty($uRule->wallet_spend_rules['allow_vpn']),
                                    'allow_vcc' => !empty($uRule->wallet_spend_rules['allow_vcc']),
                                    'product_ids' => $uRule->wallet_spend_rules['product_ids'] ?? [],
                                    'apply_reseller_api' => !empty($uRule->wallet_spend_rules['apply_reseller_api']),
                                    'custom_notice' => $uRule->wallet_spend_rules['custom_notice'] ?? '',
                                ];
                            @endphp
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div class="min-w-0">
                                        <div class="fw-bold text-body small text-truncate">{{ $uRule->full_name ?: $uRule->username }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ '@' . ($uRule->username ?? '-') }} · Rp {{ number_format((int) ($uRule->customer_wallet_balance ?? 0), 0, ',', '.') }}</div>
                                    </div>
                                    <span class="badge rounded-pill {{ !empty($uSummary['restricted']) ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }} flex-shrink-0" style="font-size: 0.68rem;">
                                        {{ $uSummary['short_label'] }}
                                    </span>
                                </div>
                                <div class="d-flex gap-1.5">
                                    <button type="button" class="btn btn-sm btn-tonal rounded-pill flex-grow-1 fw-semibold btn-edit-user-rule" data-rule='@json($uRulePayload)'>
                                        <i class="fas fa-pen me-1"></i>{{ __('Ubah Rules') }}
                                    </button>
                                    <form action="{{ route('admin.wallet.user-spend-rules.reset', $uRule->id) }}" method="POST" class="m-0" onsubmit="confirmAction(event, '{{ __('Reset aturan user ini agar kembali mengikuti Aturan Global?') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="{{ __('Reset ke Global') }}">
                                            <i class="fas fa-rotate-left"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Modal Injeksi / Potong Saldo ke User (Desktop & Mobile) --}}
<div class="modal fade" id="injectWalletModal" tabindex="-1" aria-labelledby="injectWalletModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="injectWalletModalLabel">
                    <i class="fas fa-bolt text-primary me-1.5"></i>{{ __('Injeksi / Potong Saldo User') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-secondary mb-3">
                    {{ __('Tambahkan (injeksi) atau koreksi/potong saldo dompet belanja user secara instan.') }}
                </p>
                @include('admin.wallet.partials.inject_form', ['idPrefix' => 'modal'])
            </div>
        </div>
    </div>
</div>

{{-- Modal Atur Rules Saldo Per-User --}}
<div class="modal fade" id="userSpendRuleModal" tabindex="-1" aria-labelledby="userSpendRuleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="userSpendRuleModalLabel">
                    <i class="fas fa-user-shield text-primary me-1.5"></i>{{ __('Konfigurasi Aturan Saldo Per-User') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <form action="{{ route('admin.wallet.user-spend-rules.update') }}" method="POST" id="userSpendRuleForm">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-body mb-1">{{ __('Pilih Pengguna') }} <span class="text-danger">*</span></label>
                        <input type="text" id="userRuleSearchInput" class="form-control form-control-sm mb-2" placeholder="{{ __('Cari nama, @username, atau email...') }}">
                        <select name="user_id" id="userRuleUserSelect" class="form-select form-select-sm" required>
                            <option value="">{{ __('-- Pilih Akun User --') }}</option>
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}"
                                        data-search="{{ strtolower(($cust->full_name ?? '') . ' ' . ($cust->username ?? '') . ' ' . ($cust->email ?? '')) }}">
                                    {{ $cust->full_name ?: $cust->username }} ({{ '@' . ($cust->username ?? '-') }}) — Rp {{ number_format((int) ($cust->customer_wallet_balance ?? 0), 0, ',', '.') }}{{ !empty($cust->wallet_spend_rules['mode']) ? ' [Custom]' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-body mb-1.5">{{ __('Aturan Penggunaan Saldo untuk User Ini') }}</label>
                        <div class="d-flex flex-column gap-2">
                            <label class="wallet-mode-card py-2.5">
                                <input type="radio" name="mode" value="all" class="form-check-input user-rule-mode-radio" checked>
                                <span class="small">
                                    <strong class="d-block text-body">{{ __('Semua Produk (Bebas / Pengecualian VIP)') }}</strong>
                                    <span class="text-secondary" style="font-size: 0.74rem;">{{ __('User ini boleh membeli semua produk pakai saldo, meski aturan global membatasi.') }}</span>
                                </span>
                            </label>
                            <label class="wallet-mode-card py-2.5">
                                <input type="radio" name="mode" value="vpn_only" class="form-check-input user-rule-mode-radio">
                                <span class="small">
                                    <strong class="d-block text-body">{{ __('Khusus Produk VPN Saja') }}</strong>
                                    <span class="text-secondary" style="font-size: 0.74rem;">{{ __('Saldo user ini hanya berlaku untuk pembelian & perpanjangan VPN.') }}</span>
                                </span>
                            </label>
                            <label class="wallet-mode-card py-2.5">
                                <input type="radio" name="mode" value="selected_products" class="form-check-input user-rule-mode-radio">
                                <span class="small">
                                    <strong class="d-block text-body">{{ __('Produk & Kategori Pilihan') }}</strong>
                                    <span class="text-secondary" style="font-size: 0.74rem;">{{ __('Tentukan kategori dan/atau produk spesifik yang diizinkan untuk user ini.') }}</span>
                                </span>
                            </label>
                            <label class="wallet-mode-card py-2.5">
                                <input type="radio" name="mode" value="inherit" class="form-check-input user-rule-mode-radio">
                                <span class="small">
                                    <strong class="d-block text-body">{{ __('Ikuti Aturan Global (Reset Override)') }}</strong>
                                    <span class="text-secondary" style="font-size: 0.74rem;">{{ __('Hapus pengaturan khusus dan ikuti aturan global (:rule).', ['rule' => $spendSummary['short_label'] ?? __('Semua produk')]) }}</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div id="userRuleSelectedProductsBox" class="p-3 rounded-4 border mb-3 d-none" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                        <div class="d-flex flex-column gap-2 mb-2.5">
                            <div class="wallet-switch-row" style="background: var(--surface-container-lowest);">
                                <label class="small fw-semibold text-body mb-0" for="userRuleAllowVpn">{{ __('Izinkan Semua Produk VPN') }}</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="userRuleAllowVpn" name="allow_vpn" value="1" checked>
                                </div>
                            </div>
                            <div class="wallet-switch-row" style="background: var(--surface-container-lowest);">
                                <label class="small fw-semibold text-body mb-0" for="userRuleAllowVcc">{{ __('Izinkan Semua Produk VCC') }}</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="userRuleAllowVcc" name="allow_vcc" value="1">
                                </div>
                            </div>
                        </div>

                        <div class="small fw-bold text-body mb-1.5">{{ __('Produk Spesifik Tambahan') }}</div>
                        <div class="overflow-y-auto border rounded-3 p-2 d-flex flex-column gap-1" style="max-height: 160px; background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                            @foreach($allProducts ?? [] as $prod)
                                <label class="d-flex align-items-center gap-2 small mb-0 py-0.5 cursor-pointer">
                                    <input class="form-check-input m-0 flex-shrink-0 user-rule-product-cb" type="checkbox" name="product_ids[]" value="{{ $prod->id }}">
                                    <span class="text-body text-truncate flex-grow-1">{{ $prod->name }}</span>
                                    @if($prod->is_vpn)
                                        <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.62rem;">VPN</span>
                                    @elseif($prod->is_vcc)
                                        <span class="badge bg-info-subtle text-info rounded-pill" style="font-size: 0.62rem;">VCC</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div id="userRuleExtraBox" class="d-flex flex-column gap-2.5">
                        <div class="wallet-switch-row">
                            <label class="small fw-semibold text-body mb-0" for="userRuleApplyResellerApi">{{ __('Terapkan juga pada Reseller API (H2H)') }}</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="userRuleApplyResellerApi" name="apply_reseller_api" value="1">
                            </div>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold text-secondary mb-1">{{ __('Catatan Khusus untuk User Ini (Opsional)') }}</label>
                            <input type="text" name="custom_notice" id="userRuleCustomNotice" class="form-control form-control-sm" maxlength="400" placeholder="{{ __('Kosongkan untuk memakai pesan otomatis...') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-tonal rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="fas fa-save me-1"></i>{{ __('Simpan Rules User') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Manual Top-Up (Khusus Status Menunggu) --}}
<div class="modal fade" id="manualConfirmTopupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-check-circle text-primary me-1.5"></i>{{ __('Konfirmasi Manual Top-Up') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <form method="POST" id="manualConfirmTopupForm">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 rounded-4 border mb-3 small" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">{{ __('Referensi') }}</span>
                            <strong class="font-monospace text-body" id="mcRef">-</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">{{ __('Pelanggan') }}</span>
                            <strong class="text-body" id="mcUser">-</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">{{ __('Nominal Saldo Masuk') }}</span>
                            <strong class="text-primary m3-tabular-nums" id="mcAmount">-</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">{{ __('Total Bayar QRIS') }}</span>
                            <strong class="text-body m3-tabular-nums" id="mcTotal">-</strong>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-muted">{{ __('Catatan Admin (Opsional)') }}</label>
                        <input type="text" name="admin_note" class="form-control" placeholder="{{ __('Misal: Dana QRIS masuk manual / webhook tertunda') }}">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-tonal rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="fas fa-check me-1"></i>{{ __('Setujui & Tambah Saldo') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Modal Konfirmasi Manual Top-Up Pending
    const modalEl = document.getElementById('manualConfirmTopupModal');
    const form = document.getElementById('manualConfirmTopupForm');
    const refEl = document.getElementById('mcRef');
    const userEl = document.getElementById('mcUser');
    const amountEl = document.getElementById('mcAmount');
    const totalEl = document.getElementById('mcTotal');

    document.querySelectorAll('.btn-open-manual-confirm').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!modalEl || !form) return;
            form.action = this.dataset.action;
            if (refEl) refEl.textContent = this.dataset.ref;
            if (userEl) userEl.textContent = this.dataset.user;
            if (amountEl) amountEl.textContent = this.dataset.amount;
            if (totalEl) totalEl.textContent = this.dataset.total;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });

    // 2. Setup handler untuk form injeksi saldo
    document.querySelectorAll('.admin-inject-form').forEach(injectForm => {
        const amountInput = injectForm.querySelector('.inject-amount-input');
        injectForm.querySelectorAll('.btn-inject-preset').forEach(btn => {
            btn.addEventListener('click', function() {
                if (amountInput) amountInput.value = this.dataset.amount;
            });
        });

        const actionRadios = injectForm.querySelectorAll('.inject-action-radio');
        const submitBtn = injectForm.querySelector('.inject-submit-btn');
        const syncActionBtn = () => {
            if (!submitBtn) return;
            const debitRadio = injectForm.querySelector('.inject-action-radio[value="debit"]');
            if (debitRadio && debitRadio.checked) {
                submitBtn.className = 'btn btn-danger w-100 rounded-pill fw-bold inject-submit-btn py-2.5 d-inline-flex align-items-center justify-content-center gap-2';
                submitBtn.innerHTML = '<i class="fas fa-minus-circle"></i><span class="inject-submit-text">{{ __("Potong Saldo Sekarang") }}</span>';
            } else {
                submitBtn.className = 'btn btn-primary w-100 rounded-pill fw-bold inject-submit-btn py-2.5 d-inline-flex align-items-center justify-content-center gap-2';
                submitBtn.innerHTML = '<i class="fas fa-bolt"></i><span class="inject-submit-text">{{ __("Injeksi Saldo Sekarang") }}</span>';
            }
        };
        actionRadios.forEach(r => r.addEventListener('change', syncActionBtn));

        const filterInput = injectForm.querySelector('.inject-user-filter');
        const userSelect = injectForm.querySelector('.inject-user-select');
        const balWrap = injectForm.querySelector('.inject-selected-balance-wrap');
        const balText = injectForm.querySelector('.inject-selected-balance');

        if (userSelect) {
            const allOptions = Array.from(userSelect.options);
            if (filterInput) {
                filterInput.addEventListener('input', function() {
                    const q = this.value.trim().toLowerCase();
                    allOptions.forEach((opt, idx) => {
                        if (idx === 0) return;
                        const hay = opt.dataset.search || opt.textContent.toLowerCase();
                        opt.hidden = q !== '' && !hay.includes(q);
                    });
                });
            }

            userSelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value && balWrap && balText) {
                    const bal = Number(opt.dataset.balance || 0);
                    balText.textContent = 'Rp ' + bal.toLocaleString('id-ID');
                    balWrap.classList.remove('d-none');
                } else if (balWrap) {
                    balWrap.classList.add('d-none');
                }
            });
        }
    });

    // 3. Toggle dynamic visibility for Global Wallet Spend Rules
    const modeRadios = document.querySelectorAll('.wallet-rule-mode-radio');
    const selectedBox = document.getElementById('walletSelectedProductsBox');
    const extraBox = document.getElementById('walletRestrictionExtraBox');
    const syncSpendRuleBoxes = () => {
        const checked = document.querySelector('.wallet-rule-mode-radio:checked');
        const mode = checked ? checked.value : 'all';
        if (selectedBox) selectedBox.classList.toggle('d-none', mode !== 'selected_products');
        if (extraBox) extraBox.classList.toggle('d-none', mode === 'all');
    };
    modeRadios.forEach(r => r.addEventListener('change', syncSpendRuleBoxes));
    syncSpendRuleBoxes();

    // 4. Per-User Spend Rules Modal Logic
    const userRuleModalEl = document.getElementById('userSpendRuleModal');
    const userRuleSearchInput = document.getElementById('userRuleSearchInput');
    const userRuleUserSelect = document.getElementById('userRuleUserSelect');
    const userRuleSelectedBox = document.getElementById('userRuleSelectedProductsBox');
    const userRuleExtraBox = document.getElementById('userRuleExtraBox');
    const userRuleModeRadios = document.querySelectorAll('.user-rule-mode-radio');

    const syncUserRuleBoxes = () => {
        const checked = document.querySelector('.user-rule-mode-radio:checked');
        const mode = checked ? checked.value : 'all';
        if (userRuleSelectedBox) userRuleSelectedBox.classList.toggle('d-none', mode !== 'selected_products');
        if (userRuleExtraBox) userRuleExtraBox.classList.toggle('d-none', mode === 'inherit' || mode === 'all');
    };
    userRuleModeRadios.forEach(r => r.addEventListener('change', syncUserRuleBoxes));
    syncUserRuleBoxes();

    if (userRuleSearchInput && userRuleUserSelect) {
        const userRuleOpts = Array.from(userRuleUserSelect.options);
        userRuleSearchInput.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            userRuleOpts.forEach((opt, idx) => {
                if (idx === 0) return;
                const hay = opt.dataset.search || opt.textContent.toLowerCase();
                opt.hidden = q !== '' && !hay.includes(q);
            });
        });
    }

    const populateUserRuleModal = (data) => {
        if (!userRuleUserSelect) return;
        userRuleUserSelect.value = data ? String(data.user_id || '') : '';
        const mode = data ? (data.mode || 'all') : 'all';
        userRuleModeRadios.forEach(r => { r.checked = (r.value === mode); });

        const allowVpn = document.getElementById('userRuleAllowVpn');
        const allowVcc = document.getElementById('userRuleAllowVcc');
        const applyH2h = document.getElementById('userRuleApplyResellerApi');
        const customNotice = document.getElementById('userRuleCustomNotice');
        if (allowVpn) allowVpn.checked = data ? !!data.allow_vpn : true;
        if (allowVcc) allowVcc.checked = data ? !!data.allow_vcc : false;
        if (applyH2h) applyH2h.checked = data ? !!data.apply_reseller_api : false;
        if (customNotice) customNotice.value = data ? (data.custom_notice || '') : '';

        const selectedIds = new Set((data && Array.isArray(data.product_ids) ? data.product_ids : []).map(Number));
        document.querySelectorAll('.user-rule-product-cb').forEach(cb => {
            cb.checked = selectedIds.has(Number(cb.value));
        });
        syncUserRuleBoxes();
    };

    document.querySelectorAll('.btn-open-new-user-rule, #btnOpenNewUserRuleTop').forEach(btn => {
        btn.addEventListener('click', () => populateUserRuleModal(null));
    });

    document.querySelectorAll('.btn-edit-user-rule').forEach(btn => {
        btn.addEventListener('click', function() {
            try {
                const payload = JSON.parse(this.dataset.rule || '{}');
                populateUserRuleModal(payload);
                if (userRuleModalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(userRuleModalEl).show();
                }
            } catch (e) {}
        });
    });

    @if($errors->hasAny(['amount', 'action_type', 'note']))
        const injModal = document.getElementById('injectWalletModal');
        if (injModal && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(injModal).show();
        }
    @endif
});
</script>
@endsection
