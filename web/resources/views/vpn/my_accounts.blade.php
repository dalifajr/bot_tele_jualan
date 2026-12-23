@extends('layouts.app')

@section('title', __('Akun VPN Saya'))
@section('page_subtitle', __('Kelola, Perpanjang, Config & QR Code Akun VPN Anda'))

@push('styles')
<style>
    .dropdown-menu { z-index: 1060 !important; }
    .m3-vpn-avatar {
        position: relative;
        width: 40px;
        height: 40px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: var(--bs-primary-bg-subtle);
        color: var(--bs-primary);
        font-size: 0.95rem;
    }
    .m3-sheet-action-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .m3-sheet-action-tile {
        appearance: none;
        width: 100%;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 16px;
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-low, var(--bs-body-bg));
        color: var(--on-surface, var(--bs-body-color));
        text-align: left;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.12s ease;
    }
    .m3-sheet-action-tile:active { transform: scale(0.985); }
    .m3-sheet-action-tile:hover { background: var(--surface-container, var(--bs-tertiary-bg)); }
    .m3-sheet-action-tile.is-danger {
        border-color: rgba(220, 53, 69, 0.25);
        background: rgba(220, 53, 69, 0.06);
        color: var(--bs-danger);
    }
    .m3-sheet-action-icon {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.95rem;
    }
    .m3-sheet-action-text {
        flex: 1 1 auto;
        min-width: 0;
        line-height: 1.3;
    }
    .m3-sheet-action-title {
        font-weight: 700;
        font-size: 0.88rem;
        display: block;
    }
    .m3-sheet-action-sub {
        font-size: 0.74rem;
        opacity: 0.75;
        display: block;
        margin-top: 2px;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h4 class="fw-bold text-body mb-0 d-flex align-items-center gap-2">
                <i class="fas fa-shield-halved text-primary"></i>
                <span>{{ __('Akun VPN Saya') }}</span>
            </h4>
            @if($needsLiveSync ?? false)
            <button type="button"
                    id="myVpnLiveSyncPill"
                    class="m3-sync-pill is-loading"
                    title="{{ __('Klik untuk memperbarui traffic live') }}">
                <span class="m3-inline-spinner is-xs" id="myVpnLiveSyncSpinner" aria-hidden="true"></span>
                <i class="fas fa-check-circle d-none" id="myVpnLiveSyncIcon" aria-hidden="true"></i>
                <span id="myVpnLiveSyncText">{{ __('Menyinkronkan traffic...') }}</span>
            </button>
            @endif
        </div>
        <p class="text-muted small mb-0 mt-1">{{ __('Lihat konfigurasi/QR, perpanjang, tangguhkan sementara, atau kelola akun VPN milik Anda.') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="fas fa-store"></i>
            <span>{{ __('Katalog') }}</span>
        </a>
        @if($vpnProducts->isNotEmpty())
        <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#customerCreateVpnModal">
            <i class="fas fa-plus"></i>
            <span>{{ __('Buat Akun VPN') }}</span>
        </button>
        @endif
    </div>
</div>

{{-- KPI Summary --}}
@php
    $custTrafficRangeLabel = match($trafficRange ?? 'all') {
        'today' => __('Hari Ini'),
        '7d' => __('7 Hari'),
        '30d' => __('30 Hari'),
        'month' => __('Bulan Ini'),
        default => __('Semua Waktu'),
    };
@endphp
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2 g-md-3 mb-3" data-m3-island="my-vpn-stats">
    <div class="col">
        <div class="card h-100"><div class="card-body p-3">
            <div class="text-muted small fw-semibold">{{ __('Total Akun') }}</div>
            <div class="fs-4 fw-bold text-body">{{ $stats['total'] }}</div>
        </div></div>
    </div>
    <div class="col">
        <div class="card h-100"><div class="card-body p-3">
            <div class="text-muted small fw-semibold">{{ __('Aktif') }}</div>
            <div class="fs-4 fw-bold text-success">{{ $stats['active'] }}</div>
            @if(($stats['expiring_soon'] ?? 0) > 0)
                <div class="text-warning-emphasis fw-semibold" style="font-size: 0.7rem;">
                    <i class="fas fa-clock me-0.5"></i>{{ __(':count hampir habis', ['count' => $stats['expiring_soon']]) }}
                </div>
            @endif
        </div></div>
    </div>
    <div class="col">
        <div class="card h-100"><div class="card-body p-3">
            <div class="text-muted small fw-semibold">{{ __('Disuspend') }}</div>
            <div class="fs-4 fw-bold text-warning">{{ $stats['suspended'] }}</div>
        </div></div>
    </div>
    <div class="col">
        <div class="card h-100 border-primary-subtle"><div class="card-body p-3">
            <div class="text-muted small fw-semibold d-flex align-items-center justify-content-between gap-1">
                <span class="d-inline-flex align-items-center gap-1.5">
                    <span>{{ __('Total Traffic') }}</span>
                    @if($needsLiveSync ?? false)
                        <span class="m3-inline-spinner is-xs text-primary my-vpn-live-spinner" aria-hidden="true"></span>
                    @endif
                </span>
                <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.65rem;">{{ $custTrafficRangeLabel }}</span>
            </div>
            <div class="fs-5 fw-bold text-primary {{ ($needsLiveSync ?? false) ? 'm3-traffic-syncing' : '' }}" id="myVpnTotalTrafficBytes">{{ \App\Models\VpnAccount::formatBytes((int) ($trafficSummary['total_bytes'] ?? 0)) }}</div>
            <div class="d-flex flex-wrap gap-2 mt-0.5 {{ ($needsLiveSync ?? false) ? 'm3-traffic-syncing' : '' }}" style="font-size: 0.72rem;" id="myVpnTotalTrafficSplit">
                <span class="text-info fw-semibold" title="{{ __('Upload') }}"><i class="fas fa-arrow-up me-0.5"></i><span id="myVpnTotalTrafficUp">{{ \App\Models\VpnAccount::formatBytes((int) ($trafficSummary['total_uplink'] ?? 0)) }}</span></span>
                <span class="text-success fw-semibold" title="{{ __('Download') }}"><i class="fas fa-arrow-down me-0.5"></i><span id="myVpnTotalTrafficDown">{{ \App\Models\VpnAccount::formatBytes((int) ($trafficSummary['total_downlink'] ?? 0)) }}</span></span>
            </div>
        </div></div>
    </div>
    <div class="col col-12 col-md-6 col-xl">
        <div class="card h-100"><div class="card-body p-3">
            <div class="text-muted small fw-semibold">{{ __('Saldo Dompet') }}</div>
            <div class="fs-5 fw-bold text-primary">Rp {{ number_format((int) (Auth::user()->customer_wallet_balance ?? 0), 0, ',', '.') }}</div>
        </div></div>
    </div>
</div>

@if(($stats['expired_grace'] ?? 0) > 0)
<div class="alert alert-warning border-0 mb-3 d-flex align-items-start justify-content-between flex-wrap gap-2" style="border-radius: 16px;">
    <div class="d-flex align-items-start gap-2.5 small">
        <i class="fas fa-hourglass-half fs-5 mt-0.5 text-warning-emphasis"></i>
        <div>
            <div class="fw-bold">{{ __('Ada :count Akun Kadaluarsa (Masa Tenggang 3 Hari)', ['count' => $stats['expired_grace']]) }}</div>
            <div>{{ __('Akun yang melewati jatuh tempo otomatis disuspend oleh sistem dan tidak dapat dibuka gratis. Klik tombol Perpanjang sebelum 3 hari agar akun kembali aktif dan tidak dihapus permanen.') }}</div>
        </div>
    </div>
</div>
@endif

@if($stats['admin_suspended'] > 0)
<div class="alert alert-danger border-0 mb-3 d-flex align-items-start justify-content-between flex-wrap gap-2" style="border-radius: 16px;">
    <div class="d-flex align-items-start gap-2.5 small">
        <i class="fas fa-lock fs-5 mt-0.5"></i>
        <div>
            <div class="fw-bold">{{ __('Ada :count Akun Disuspend (Admin / Sistem)', ['count' => $stats['admin_suspended']]) }}</div>
            <div>{{ __('Akun yang ditangguhkan oleh Admin atau Sistem (auto-limit) tidak dapat dibuka sendiri. Silakan hubungi Admin melalui Chat untuk meminta pembukaan akses kembali.') }}</div>
        </div>
    </div>
    @if($defaultAdminId)
    <a href="{{ route('chat.index', ['contact_id' => $defaultAdminId]) }}" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold align-self-center">
        <i class="fas fa-comments me-1"></i>{{ __('Chat Admin') }}
    </a>
    @endif
</div>
@endif

{{-- Filter Bar --}}
<div class="card mb-3">
    <div class="card-body p-3">
        <form action="{{ route('vpn.my-accounts') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="{{ __('Cari username VPN Anda...') }}">
            </div>
            <div class="col-6 col-md-2">
                <select name="protocol" class="form-select form-select-sm">
                    <option value="">{{ __('Semua Protokol') }}</option>
                    @foreach(['vmess', 'vless', 'trojan', 'shadowsocks', 'ssh'] as $p)
                        <option value="{{ $p }}" {{ request('protocol') === $p ? 'selected' : '' }}>{{ strtoupper($p) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">{{ __('Semua Status') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Aktif') }}</option>
                    <option value="expiring_soon" {{ request('status') === 'expiring_soon' ? 'selected' : '' }}>{{ __('Hampir Expired (≤ 3 Hari)') }}</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('Disuspend') }}</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>{{ __('Expired') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="traffic_range" class="form-select form-select-sm" title="{{ __('Rentang Waktu Traffic') }}">
                    <option value="all" {{ ($trafficRange ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('Traffic: Semua Waktu') }}</option>
                    <option value="today" {{ ($trafficRange ?? 'all') === 'today' ? 'selected' : '' }}>{{ __('Traffic: Hari Ini') }}</option>
                    <option value="7d" {{ ($trafficRange ?? 'all') === '7d' ? 'selected' : '' }}>{{ __('Traffic: 7 Hari Terakhir') }}</option>
                    <option value="30d" {{ ($trafficRange ?? 'all') === '30d' ? 'selected' : '' }}>{{ __('Traffic: 30 Hari Terakhir') }}</option>
                    <option value="month" {{ ($trafficRange ?? 'all') === 'month' ? 'selected' : '' }}>{{ __('Traffic: Bulan Ini') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-1.5">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill flex-grow-1 fw-semibold">{{ __('Cari') }}</button>
                @if(request()->hasAny(['search', 'protocol', 'status']) || ($trafficRange ?? 'all') !== 'all')
                    <a href="{{ route('vpn.my-accounts') }}" class="btn btn-light btn-sm rounded-pill border"><i class="fas fa-times"></i></a>
                @endif
            </div>
        </form>
    </div>
</div>

<div data-m3-island="my-vpn-accounts">
@if($accounts->isEmpty())
    <div class="card">
        <div class="card-body text-center py-5">
            <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                <i class="fas fa-shield-halved fs-3"></i>
            </div>
            <h6 class="fw-bold text-body mb-1">{{ __('Belum Ada Akun VPN') }}</h6>
            <p class="text-muted small mb-3">
                @if($vpnProducts->isNotEmpty())
                    {{ __('Buat akun VPN instan menggunakan saldo dompet atau beli paket VPN di katalog produk.') }}
                @else
                    {{ __('Akun VPN yang Anda beli dari katalog atau dibuatkan oleh Admin akan muncul otomatis di sini.') }}
                @endif
            </p>
            @if($vpnProducts->isNotEmpty())
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#customerCreateVpnModal">
                    <i class="fas fa-plus me-1"></i>{{ __('Buat Akun VPN Pertama') }}
                </button>
            @else
                <a href="{{ route('catalog.index') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">{{ __('Lihat Katalog Produk') }}</a>
            @endif
        </div>
    </div>
@else
    {{-- Desktop Table --}}
    <div class="card d-none d-lg-block">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">{{ __('Akun VPN') }}</th>
                        <th>{{ __('Server / Domain') }}</th>
                        <th>{{ __('Kuota / IP') }}</th>
                        <th>{{ __('Traffic (↑ / ↓)') }}</th>
                        <th>{{ __('Masa Aktif') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end pe-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accounts as $acc)
                    @php
                        $expiredGrace = $acc->isExpiredGraceSuspended();
                        $systemSuspended = $acc->isSystemSuspended();
                        $adminSuspended = $acc->isAdminSuspended();
                        $chatTargetId = $acc->suspended_by_user_id ?: $defaultAdminId;
                        $isExpired = $acc->expired_at && $acc->expired_at->isPast();
                        $expHl = $acc->getExpiryHighlight();
                        $quotaInfo = $acc->getQuotaUsage();
                        $accTraffic = $trafficSummary['per_account'][$acc->id] ?? ['uplink' => 0, 'downlink' => 0, 'total' => 0];
                        $statusLabel = match(true) {
                            $expiredGrace => __('Suspend Kadaluarsa'),
                            $systemSuspended => __('Disuspend Sistem'),
                            $adminSuspended => __('Disuspend Admin'),
                            $acc->status === 'suspended' => __('Ditangguhkan Mandiri'),
                            $acc->status === 'failed' => __('Gagal Provisioning'),
                            $isExpired || $acc->status === 'expired' => __('Expired'),
                            default => __('Aktif'),
                        };
                    @endphp
                    <tr>
                        <td class="ps-3">
                            <div class="fw-bold text-body font-monospace">{{ $acc->username }}</div>
                            <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.68rem;">{{ strtoupper($acc->protocol) }}</span>
                        </td>
                        <td class="small">
                            <div class="fw-semibold text-body d-flex align-items-center gap-1 flex-wrap">
                                <span>{{ $acc->vpnServer?->name ?: __('Server VPN') }}</span>
                                @if($acc->isGatewayRouted())
                                    <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.64rem;" title="{{ __('Unified Gateway Zero-Config') }}">
                                        <i class="fas fa-route me-0.5"></i>{{ __('Region Aktif') }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $acc->display_domain }}</div>
                        </td>
                        <td class="small" style="min-width: 130px;">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <span>{{ $quotaInfo['limited'] ? $acc->quota_gb . ' GB' : 'Unlimited' }}</span>
                                <span class="text-muted">{{ max(1, (int) ($acc->ip_limit ?? 1)) }} IP</span>
                            </div>
                            @if($quotaInfo['limited'])
                                <div class="progress mt-1" style="height: 6px; border-radius: 999px;" title="{{ __('Terpakai :used / :tot (:pct%)', ['used' => \App\Models\VpnAccount::formatBytes($quotaInfo['used_bytes']), 'tot' => $acc->quota_gb . ' GB', 'pct' => $quotaInfo['used_percent']]) }}">
                                    <div class="progress-bar {{ $quotaInfo['bar_class'] }}" role="progressbar" style="width: {{ $quotaInfo['remaining_percent'] }}%;"></div>
                                </div>
                                <div class="{{ $quotaInfo['text_class'] }} mt-0.5" style="font-size: 0.68rem;">
                                    {{ __('Sisa :rem', ['rem' => \App\Models\VpnAccount::formatBytes($quotaInfo['remaining_bytes'])]) }} ({{ $quotaInfo['remaining_percent'] }}%)
                                </div>
                            @endif
                        </td>
                        <td class="small {{ ($needsLiveSync ?? false) ? 'm3-traffic-syncing' : '' }}" style="min-width: 124px;" data-my-vpn-traffic-row="{{ $acc->id }}">
                            <div class="text-info fw-semibold d-flex align-items-center gap-1" style="font-size: 0.76rem;" title="{{ __('Upload') }}">
                                <i class="fas fa-arrow-up"></i>
                                <span data-my-vpn-up="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['uplink']) }}</span>
                                @if($needsLiveSync ?? false)
                                    <span class="m3-inline-spinner is-xs text-primary ms-auto my-vpn-live-spinner" aria-hidden="true"></span>
                                @endif
                            </div>
                            <div class="text-success fw-semibold d-flex align-items-center gap-1" style="font-size: 0.76rem;" title="{{ __('Download') }}">
                                <i class="fas fa-arrow-down"></i>
                                <span data-my-vpn-down="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['downlink']) }}</span>
                            </div>
                        </td>
                        <td class="small">
                            @php
                                $myExpTitle = $acc->expired_at
                                    ? __('Berlaku s/d :exp :tz • Auto-suspend: :susp :tz', [
                                        'exp' => $acc->expired_at->format('d M Y, H:i'),
                                        'susp' => $expHl['auto_suspend_at'] ? $expHl['auto_suspend_at']->format('d M Y, H:i') : '-',
                                        'tz' => $expHl['tz_abbr'] ?? 'WIB',
                                    ])
                                    : '';
                            @endphp
                            @if($expHl['level'] !== 'normal')
                                <div class="d-inline-block px-2 py-1 rounded-3 {{ $expHl['pill_class'] }}" title="{{ $myExpTitle }}">
                                    <div class="fw-bold" style="font-size: 0.78rem;">{{ $acc->expired_at ? $acc->expired_at->format('d M Y') : '-' }} <span class="fw-normal opacity-75" style="font-size: 0.66rem;">{{ $acc->expired_at ? $acc->expired_at->format('H:i') . ' ' . ($expHl['tz_abbr'] ?? 'WIB') : '' }}</span></div>
                                    <div style="font-size: 0.68rem;"><i class="fas {{ $expHl['level'] === 'warning' ? 'fa-clock' : 'fa-exclamation-triangle' }} me-1"></i>{{ $expHl['label'] }}</div>
                                </div>
                            @else
                                <div class="fw-semibold text-body" title="{{ $myExpTitle }}">{{ $acc->expired_at ? $acc->expired_at->format('d M Y') : '-' }}</div>
                                @if($acc->expired_at)
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $expHl['label'] }} · {{ $acc->expired_at->format('H:i') }} {{ $expHl['tz_abbr'] ?? 'WIB' }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if($expiredGrace)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1"><i class="fas fa-hourglass-half me-1"></i>{{ __('Suspend Kadaluarsa') }}</span>
                                @if($acc->suspended_reason)
                                    <div class="text-danger small mt-0.5" style="font-size: 0.7rem;">{{ $acc->suspended_reason }}</div>
                                @endif
                            @elseif($adminSuspended)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1"><i class="fas {{ $systemSuspended ? 'fa-shield-exclamation' : 'fa-lock' }} me-1"></i>{{ $systemSuspended ? __('Disuspend Sistem') : __('Disuspend Admin') }}</span>
                                @if($acc->suspended_reason)
                                    <div class="text-danger small mt-0.5" style="font-size: 0.7rem;">{{ $acc->suspended_reason }}</div>
                                @endif
                            @elseif($acc->status === 'suspended')
                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2.5 py-1">{{ __('Ditangguhkan Mandiri') }}</span>
                            @elseif($acc->status === 'failed')
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1">{{ __('Gagal Provisioning') }}</span>
                            @elseif($isExpired || $acc->status === 'expired')
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1">{{ __('Expired') }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1">{{ __('Aktif') }}</span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @if($expiredGrace)
                                @php $accPricing = $renewPricing[$acc->id] ?? null; @endphp
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold btn-renew-my-vpn"
                                        data-account-id="{{ $acc->id }}"
                                        data-action="{{ route('vpn.renew', $acc->id) }}"
                                        data-username="{{ $acc->username }}"
                                        data-expired-iso="{{ $acc->expired_at ? $acc->expired_at->toIso8601String() : '' }}"
                                        data-base-price="{{ (int) ($accPricing['base_price'] ?? 0) }}"
                                        data-base-days="{{ (int) ($accPricing['base_days'] ?? 30) }}"
                                        title="{{ __('Perpanjang Akun VPN') }}">
                                    <i class="fas fa-calendar-plus me-1"></i>{{ __('Perpanjang') }}
                                </button>
                            @elseif($adminSuspended)
                                <div class="d-inline-flex align-items-center justify-content-end flex-wrap gap-1.5">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold btn-open-my-vpn-devices"
                                            data-url="{{ route('vpn.devices', $acc->id) }}"
                                            data-username="{{ $acc->username }}"
                                            data-protocol="{{ strtoupper($acc->protocol) }}"
                                            data-server="{{ $acc->vpnServer?->name ?: $acc->display_domain }}"
                                            data-default-window="1440"
                                            data-suspended="1"
                                            data-chat-url="{{ $chatTargetId ? route('chat.index', ['contact_id' => $chatTargetId]) : '' }}">
                                        <i class="fas fa-shield-halved me-1"></i>{{ __('Bukti Login') }}
                                    </button>
                                    @if($chatTargetId)
                                    <a href="{{ route('chat.index', ['contact_id' => $chatTargetId]) }}" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                                        <i class="fas fa-comments me-1"></i>{{ __('Minta Buka Suspend via Chat Admin') }}
                                    </a>
                                    @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1.5">{{ __('Hubungi Admin') }}</span>
                                    @endif
                                </div>
                            @else
                                @php $accPricing = $renewPricing[$acc->id] ?? null; @endphp
                                <div class="d-inline-flex align-items-center justify-content-end gap-1.5">
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold btn-renew-my-vpn"
                                            data-account-id="{{ $acc->id }}"
                                            data-action="{{ route('vpn.renew', $acc->id) }}"
                                            data-username="{{ $acc->username }}"
                                            data-expired-iso="{{ $acc->expired_at ? $acc->expired_at->toIso8601String() : '' }}"
                                            data-base-price="{{ (int) ($accPricing['base_price'] ?? 0) }}"
                                            data-base-days="{{ (int) ($accPricing['base_days'] ?? 30) }}"
                                            title="{{ __('Perpanjang') }}">
                                        <i class="fas fa-calendar-plus me-1"></i>{{ __('Perpanjang') }}
                                    </button>
                                    {{-- Desktop Hamburger Dropdown Menu (strategy: fixed prevents table-responsive clipping) --}}
                                    <div class="dropdown d-inline-block">
                                        <button type="button"
                                                class="btn btn-sm btn-light border rounded-pill px-2.5"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy": "fixed"}'
                                                aria-expanded="false"
                                                aria-label="{{ __('Menu Aksi') }}"
                                                title="{{ __('Menu Aksi Lainnya') }}">
                                            <i class="fas fa-bars"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border py-1.5" style="border-radius: 14px; min-width: 225px; z-index: 1060;">
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-direct-my-vpn-config"
                                                        data-title="{{ strtoupper($acc->protocol) }} — {{ $acc->username }}"
                                                        data-config-url="{{ route('vpn.config', $acc->id) }}"
                                                        data-sub-url="{{ ($acc->status === 'active' && $acc->protocol !== 'ssh' && !$adminSuspended) ? ($acc->subscription_url ?? '') : '' }}"
                                                        data-payload='@json($acc->config_payload)'
                                                        data-text="{{ $acc->config_link }}">
                                                    <i class="fas fa-qrcode text-info fa-fw"></i>
                                                    <span>{{ __('Lihat Config & QR Code') }}</span>
                                                </button>
                                            </li>
                                            @if($acc->status === 'active' && $acc->protocol !== 'ssh' && !$adminSuspended && $acc->subscription_url)
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-copy-vpn-sub"
                                                        data-sub-url="{{ $acc->subscription_url }}"
                                                        title="{{ __('Auto-update jika server berpindah (v2rayNG / Nekobox / Clash)') }}">
                                                    <i class="fas fa-rss text-primary fa-fw"></i>
                                                    <span>{{ __('Salin Link Subscription') }}</span>
                                                </button>
                                            </li>
                                            @endif
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-my-vpn-devices"
                                                        data-url="{{ route('vpn.devices', $acc->id) }}"
                                                        data-username="{{ $acc->username }}"
                                                        data-protocol="{{ strtoupper($acc->protocol) }}"
                                                        data-server="{{ $acc->vpnServer?->name ?: $acc->display_domain }}"
                                                        data-default-window="60"
                                                        data-suspended="0"
                                                        data-chat-url="">
                                                    <i class="fas fa-satellite-dish text-primary fa-fw"></i>
                                                    <span>{{ __('Aktivitas & Log Login IP') }}</span>
                                                </button>
                                            </li>
                                            @if($acc->status === 'suspended')
                                            <li>
                                                <form action="{{ route('vpn.unsuspend', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_unsuspend" data-bg-title="{{ __('Mengaktifkan VPN :user', ['user' => $acc->username]) }}">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-success">
                                                        <i class="fas fa-play fa-fw"></i>
                                                        <span>{{ __('Aktifkan Kembali') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            @else
                                            <li>
                                                <form action="{{ route('vpn.suspend', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_suspend" data-bg-title="{{ __('Menangguhkan VPN :user', ['user' => $acc->username]) }}">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-warning-emphasis">
                                                        <i class="fas fa-pause text-warning fa-fw"></i>
                                                        <span>{{ __('Tangguhkan Sementara') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            @endif
                                            <li>
                                                <form action="{{ route('vpn.sync', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_sync" data-bg-title="{{ __('Sinkronisasi VPN :user', ['user' => $acc->username]) }}">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                        <i class="fas fa-rotate text-secondary fa-fw"></i>
                                                        <span>{{ __('Sync dari Server') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('vpn.destroy', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_delete" data-bg-title="{{ __('Menghapus VPN :user', ['user' => $acc->username]) }}" onsubmit="confirmAction(event, @js(__('Hapus permanen akun VPN ini? Tindakan ini tidak dapat dibatalkan.')), @js(__('Hapus Akun VPN?')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger">
                                                        <i class="fas fa-trash fa-fw"></i>
                                                        <span>{{ __('Hapus Akun Permanen') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Collapsible Compact List --}}
    <div class="d-lg-none m3-collapsible-list" id="customerVpnAccordion">
        @foreach($accounts as $acc)
        @php
            $expiredGrace = $acc->isExpiredGraceSuspended();
            $systemSuspended = $acc->isSystemSuspended();
            $adminSuspended = $acc->isAdminSuspended();
            $chatTargetId = $acc->suspended_by_user_id ?: $defaultAdminId;
            $isExpired = $acc->expired_at && $acc->expired_at->isPast();
            $expHl = $acc->getExpiryHighlight();
            $quotaInfo = $acc->getQuotaUsage();
            $accTraffic = $trafficSummary['per_account'][$acc->id] ?? ['uplink' => 0, 'downlink' => 0, 'total' => 0];
            $dotColor = match(true) {
                $adminSuspended || $acc->status === 'failed' => 'bg-danger',
                $acc->status === 'suspended' => 'bg-warning',
                $isExpired || $acc->status === 'expired' => 'bg-secondary',
                $expHl['level'] === 'critical' => 'bg-danger',
                $expHl['level'] === 'warning' => 'bg-warning',
                default => 'bg-success',
            };
            $statusLabel = match(true) {
                $expiredGrace => __('Suspend Kadaluarsa'),
                $systemSuspended => __('Disuspend Sistem'),
                $adminSuspended => __('Disuspend Admin'),
                $acc->status === 'suspended' => __('Ditangguhkan Mandiri'),
                $acc->status === 'failed' => __('Gagal Provisioning'),
                $isExpired || $acc->status === 'expired' => __('Expired'),
                default => __('Aktif'),
            };
        @endphp
        @php $accPricing = $renewPricing[$acc->id] ?? null; @endphp
        <div class="m3-collapsible-card">
            <div class="m3-compact-row">
                <button type="button" class="m3-compact-trigger collapsed" data-bs-toggle="collapse" data-bs-target="#myVpnCollapse{{ $acc->id }}" aria-expanded="false">
                    <span class="m3-vpn-avatar">
                        <i class="fas fa-shield-halved"></i>
                        <span class="m3-status-dot {{ $dotColor }}"></span>
                    </span>
                    <div class="min-w-0 flex-grow-1 text-start">
                        <div class="fw-bold text-body font-monospace text-truncate d-flex align-items-center gap-1.5" style="font-size: 0.9rem;">
                            <span class="text-truncate">{{ $acc->username }}</span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill flex-shrink-0" style="font-size: 0.62rem;">{{ strtoupper($acc->protocol) }}</span>
                            @if($expHl['level'] !== 'normal')
                                <span class="badge {{ $expHl['pill_class'] }} rounded-pill flex-shrink-0" style="font-size: 0.6rem;">{{ $expHl['label'] }}</span>
                            @endif
                        </div>
                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                            @if($expiredGrace)
                                <span class="text-danger fw-semibold"><i class="fas fa-hourglass-half me-1"></i>{{ __('Suspend Kadaluarsa') }}</span>
                            @elseif($adminSuspended)
                                <span class="text-danger fw-semibold"><i class="fas {{ $systemSuspended ? 'fa-shield-exclamation' : 'fa-lock' }} me-1"></i>{{ $systemSuspended ? __('Disuspend Sistem') : __('Disuspend Admin') }}</span>
                            @else
                                {{ $acc->display_domain }} &bull;
                                <span class="{{ $expHl['level'] !== 'normal' ? $expHl['text_class'] : '' }}">Exp: {{ $acc->expired_at ? $acc->expired_at->format('d M Y, H:i') . ' ' . ($expHl['tz_abbr'] ?? 'WIB') : '-' }}</span>
                            @endif
                        </div>
                    </div>
                    <i class="fas fa-chevron-down m3-compact-chevron"></i>
                </button>
            </div>
            <div id="myVpnCollapse{{ $acc->id }}" class="collapse" data-bs-parent="#customerVpnAccordion">
                <div class="m3-collapsible-body">
                    <div class="small mb-2.5 d-flex flex-column gap-1">
                        <div><span class="text-muted">{{ __('Server:') }}</span> <strong>{{ $acc->vpnServer?->name ?: __('Server VPN') }}</strong> @if($acc->isGatewayRouted())<span class="badge bg-success-subtle text-success rounded-pill ms-1" style="font-size: 0.62rem;"><i class="fas fa-route me-0.5"></i>{{ __('Region Aktif') }}</span>@endif <span class="font-monospace text-muted">({{ $acc->display_domain }})</span></div>
                        <div>
                            <span class="text-muted">{{ __('Limit:') }}</span> {{ $quotaInfo['limited'] ? $acc->quota_gb . ' GB' : 'Unlimited' }} &bull; {{ max(1, (int) ($acc->ip_limit ?? 1)) }} IP
                            @if($quotaInfo['limited'])
                                <div class="progress mt-1" style="height: 6px; border-radius: 999px;">
                                    <div class="progress-bar {{ $quotaInfo['bar_class'] }}" role="progressbar" style="width: {{ $quotaInfo['remaining_percent'] }}%;"></div>
                                </div>
                                <div class="{{ $quotaInfo['text_class'] }}" style="font-size: 0.7rem;">{{ __('Sisa Kuota:') }} {{ \App\Models\VpnAccount::formatBytes($quotaInfo['remaining_bytes']) }} / {{ $acc->quota_gb }} GB ({{ $quotaInfo['remaining_percent'] }}%)</div>
                            @endif
                        </div>
                        <div class="{{ ($needsLiveSync ?? false) ? 'm3-traffic-syncing' : '' }}" data-my-vpn-traffic-row="{{ $acc->id }}">
                            <span class="text-muted">{{ __('Traffic') }} ({{ $custTrafficRangeLabel }}):</span>
                            <span class="text-info fw-semibold ms-1"><i class="fas fa-arrow-up"></i> <span data-my-vpn-up="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['uplink']) }}</span></span>
                            <span class="text-success fw-semibold ms-2"><i class="fas fa-arrow-down"></i> <span data-my-vpn-down="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['downlink']) }}</span></span>
                            @if($needsLiveSync ?? false)
                                <span class="m3-inline-spinner is-xs text-primary ms-1 my-vpn-live-spinner" aria-hidden="true"></span>
                            @endif
                        </div>
                        <div><span class="text-muted">{{ __('Berakhir:') }}</span> <span class="{{ $expHl['level'] !== 'normal' ? $expHl['text_class'] : '' }}">{{ $acc->expired_at ? $acc->expired_at->format('d M Y H:i') : '-' }}</span></div>
                        @if($accPricing && ($accPricing['base_price'] ?? 0) > 0)
                        <div><span class="text-muted">{{ __('Tarif Acuan:') }}</span> <strong class="text-primary">Rp {{ number_format($accPricing['base_price'], 0, ',', '.') }} / {{ $accPricing['base_days'] }} {{ __('hari') }}</strong></div>
                        @endif
                    </div>

                    @if($expiredGrace)
                        <div class="alert alert-danger border-0 py-2 px-3 small mb-2.5" style="border-radius: 12px;">
                            <div class="fw-bold"><i class="fas fa-hourglass-half me-1"></i>{{ __('Akun Kadaluarsa (Masa Tenggang)') }}</div>
                            @if($acc->suspended_reason)
                                <div class="mt-0.5">{{ $acc->suspended_reason }}</div>
                            @endif
                            <div class="mt-1">{{ __('Akun tidak dapat dibuka secara gratis dan akan dihapus otomatis setelah 3 hari. Perpanjang sekarang untuk langsung mengaktifkan kembali akun Anda.') }}</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill w-100 fw-semibold py-2 btn-renew-my-vpn"
                                data-account-id="{{ $acc->id }}"
                                data-action="{{ route('vpn.renew', $acc->id) }}"
                                data-username="{{ $acc->username }}"
                                data-expired-iso="{{ $acc->expired_at ? $acc->expired_at->toIso8601String() : '' }}"
                                data-base-price="{{ (int) ($accPricing['base_price'] ?? 0) }}"
                                data-base-days="{{ (int) ($accPricing['base_days'] ?? 30) }}">
                            <i class="fas fa-calendar-plus me-1"></i>{{ __('Perpanjang') }}
                        </button>
                    @elseif($adminSuspended)
                        <div class="alert alert-danger border-0 py-2 px-3 small mb-2.5" style="border-radius: 12px;">
                            <div class="fw-bold"><i class="fas {{ $systemSuspended ? 'fa-shield-exclamation' : 'fa-lock' }} me-1"></i>{{ $systemSuspended ? __('Akun Disuspend Otomatis oleh Sistem') : __('Akun Disuspend oleh Admin') }}</div>
                            @if($acc->suspended_reason)
                                <div class="mt-0.5">{{ __('Alasan:') }} {{ $acc->suspended_reason }}</div>
                            @endif
                            <div class="mt-1">{{ __('Periksa bukti aktivitas login Anda atau hubungi Admin melalui Chat untuk meminta pembukaan akses kembali.') }}</div>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger rounded-pill w-100 fw-semibold py-2 btn-open-my-vpn-devices"
                                    data-url="{{ route('vpn.devices', $acc->id) }}"
                                    data-username="{{ $acc->username }}"
                                    data-protocol="{{ strtoupper($acc->protocol) }}"
                                    data-server="{{ $acc->vpnServer?->name ?: $acc->display_domain }}"
                                    data-default-window="1440"
                                    data-suspended="1"
                                    data-chat-url="{{ $chatTargetId ? route('chat.index', ['contact_id' => $chatTargetId]) : '' }}">
                                <i class="fas fa-shield-halved me-1"></i>{{ __('Lihat Bukti Login & IP') }}
                            </button>
                            @if($chatTargetId)
                            <a href="{{ route('chat.index', ['contact_id' => $chatTargetId]) }}" class="btn btn-sm btn-danger rounded-pill w-100 fw-semibold py-2">
                                <i class="fas fa-comments me-1"></i>{{ __('Minta Buka Suspend via Chat Admin') }}
                            </a>
                            @endif
                        </div>
                    @else
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary rounded-pill flex-grow-1 fw-semibold py-2 btn-renew-my-vpn"
                                    data-account-id="{{ $acc->id }}"
                                    data-action="{{ route('vpn.renew', $acc->id) }}"
                                    data-username="{{ $acc->username }}"
                                    data-expired-iso="{{ $acc->expired_at ? $acc->expired_at->toIso8601String() : '' }}"
                                    data-base-price="{{ (int) ($accPricing['base_price'] ?? 0) }}"
                                    data-base-days="{{ (int) ($accPricing['base_days'] ?? 30) }}">
                                <i class="fas fa-calendar-plus me-1"></i>{{ __('Perpanjang') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1.5 flex-shrink-0 btn-open-my-vpn-sheet"
                                    data-username="{{ $acc->username }}"
                                    data-protocol="{{ strtoupper($acc->protocol) }}"
                                    data-server="{{ $acc->vpnServer?->name ?: __('Server VPN') }}"
                                    data-status="{{ $acc->status }}"
                                    data-status-label="{{ $statusLabel }}"
                                    data-config-url="{{ route('vpn.config', $acc->id) }}"
                                    data-devices-url="{{ route('vpn.devices', $acc->id) }}"
                                    data-sub-url="{{ ($acc->status === 'active' && $acc->protocol !== 'ssh' && !$adminSuspended) ? ($acc->subscription_url ?? '') : '' }}"
                                    data-payload='@json($acc->config_payload)'
                                    data-text="{{ $acc->config_link }}"
                                    data-suspend-url="{{ route('vpn.suspend', $acc->id) }}"
                                    data-unsuspend-url="{{ route('vpn.unsuspend', $acc->id) }}"
                                    data-sync-url="{{ route('vpn.sync', $acc->id) }}"
                                    data-delete-url="{{ route('vpn.destroy', $acc->id) }}">
                                <i class="fas fa-bars"></i>
                                <span>{{ __('Menu') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    @if($accounts->hasPages())
        <div class="mt-3">{{ $accounts->links() }}</div>
    @endif
@endif
</div>

@push('modals')
{{-- M3 Action Sheet Modal for Customer VPN Account Actions --}}
<div class="modal fade" id="myVpnActionSheetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 420px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold font-monospace mb-0" id="mySheetVpnUser">-</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="mySheetVpnProto">-</span>
                    </div>
                    <div class="small text-muted mt-0.5" id="mySheetVpnMeta">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-1 pb-4">
                <div class="m3-sheet-action-list">
                    <button type="button" class="m3-sheet-action-tile" id="mySheetBtnConfig">
                        <span class="m3-sheet-action-icon bg-info-subtle text-info">
                            <i class="fas fa-qrcode"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Lihat Config & QR Code') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Salin link konfigurasi atau pindai QR Code') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <button type="button" class="m3-sheet-action-tile d-none" id="mySheetBtnCopySub">
                        <span class="m3-sheet-action-icon bg-primary-subtle text-primary">
                            <i class="fas fa-rss"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Salin Link Subscription') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Auto-update di v2rayNG / Nekobox / Clash saat server migrasi') }}</span>
                        </span>
                        <i class="fas fa-copy text-muted small"></i>
                    </button>

                    <button type="button" class="m3-sheet-action-tile" id="mySheetBtnDevices">
                        <span class="m3-sheet-action-icon bg-primary-subtle text-primary">
                            <i class="fas fa-satellite-dish"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Aktivitas & Log Login IP') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Cek perangkat terhubung, riwayat IP & status strike') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <form id="mySheetFormSuspend" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_suspend" data-bg-title="{{ __('Menangguhkan Akun VPN') }}">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-warning-subtle text-warning-emphasis">
                                <i class="fas fa-pause"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Tangguhkan Sementara') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Nonaktifkan sementara, bisa diaktifkan lagi kapan saja') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <form id="mySheetFormUnsuspend" method="POST" class="d-none m-0 no-loader" data-bg-task="true" data-bg-type="vpn_unsuspend" data-bg-title="{{ __('Mengaktifkan Akun VPN') }}">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-success-subtle text-success">
                                <i class="fas fa-play"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Aktifkan Kembali') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Pulihkan akses koneksi akun VPN Anda') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <form id="mySheetFormSync" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_sync" data-bg-title="{{ __('Sinkronisasi Akun VPN') }}">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-secondary-subtle text-secondary">
                                <i class="fas fa-rotate"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Sync dari Server') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Perbarui detail konfigurasi terbaru dari server VPN') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <form id="mySheetFormDelete" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="vpn_delete" data-bg-title="{{ __('Menghapus Akun VPN') }}" onsubmit="bootstrap.Modal.getInstance(document.getElementById('myVpnActionSheetModal'))?.hide(); confirmAction(event, @js(__('Hapus permanen akun VPN ini? Tindakan ini tidak dapat dibatalkan.')), @js(__('Hapus Akun VPN?')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="m3-sheet-action-tile is-danger">
                            <span class="m3-sheet-action-icon bg-danger-subtle text-danger">
                                <i class="fas fa-trash"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Hapus Akun Permanen') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Menghapus akun dari server dan daftar Anda') }}</span>
                            </span>
                            <i class="fas fa-chevron-right small opacity-75"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Customer Device Login & Suspension Evidence Modal (M3 Bottom Sheet on Mobile) --}}
<div class="modal fade" id="myVpnDeviceLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 22px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <div class="min-w-0">
                    <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-shield-halved text-primary" id="myDevLogModalIcon"></i>
                        <span id="myDevLogModalTitle" class="text-truncate">{{ __('Bukti Login & Aktivitas IP VPN') }}</span>
                    </h5>
                    <div class="small text-muted text-truncate" id="myDevLogModalSub">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <div class="modal-body pt-2">
                {{-- Filter Rentang & Refresh --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-1.5" role="group" aria-label="{{ __('Rentang Waktu Log') }}">
                        <button type="button" class="btn btn-sm btn-light border text-body rounded-pill px-3 fw-semibold btn-my-devlog-window" data-window="5">5 {{ __('Menit') }}</button>
                        <button type="button" class="btn btn-sm btn-light border text-body rounded-pill px-3 fw-semibold btn-my-devlog-window" data-window="60">1 {{ __('Jam') }}</button>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold btn-my-devlog-window active" data-window="1440">24 {{ __('Jam') }}</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold" id="btnRefreshMyDevLog">
                        <i class="fas fa-rotate me-1"></i>{{ __('Refresh') }}
                    </button>
                </div>

                <div id="myDevLogLoading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Mengambil bukti aktivitas login dari server VPN...') }}</div>
                </div>

                <div id="myDevLogError" class="alert alert-danger border-0 small d-none" style="border-radius: 14px;"></div>

                <div id="myDevLogContent" class="d-none">
                    {{-- Ringkasan Status Suspend (jika akun disuspend Admin / Sistem) --}}
                    <div id="myDevLogSuspendBanner" class="alert alert-danger border-0 py-2.5 px-3 small mb-3 d-none" style="border-radius: 16px;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fas fa-shield-exclamation fs-5 mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold" id="myDevLogSuspendTitle">{{ __('Akun Disuspend Sistem') }}</div>
                                <div class="mt-0.5 text-break" id="myDevLogSuspendReason">-</div>
                                <div class="mt-1 opacity-75" style="font-size: 0.74rem;" id="myDevLogSuspendMeta"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Fallback jika live log VPS sementara tidak terjangkau --}}
                    <div id="myDevLogUnavailableAlert" class="alert alert-warning border-0 py-2 px-3 small mb-3 d-none" style="border-radius: 14px;">
                        <i class="fas fa-triangle-exclamation me-1"></i><span id="myDevLogUnavailableText"></span>
                    </div>

                    {{-- 3 KPI Ringkas --}}
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="p-2.5 rounded-4 border text-center h-100" style="background: var(--surface-container-low);">
                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('Online Sekarang') }}</div>
                                <div class="fs-6 fs-md-5 fw-bold text-success m3-tabular-nums" id="myDevLogOnlineCount">0 / 1</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-4 border text-center h-100" style="background: var(--surface-container-low);">
                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('IP Terdeteksi') }}</div>
                                <div class="fs-6 fs-md-5 fw-bold text-body m3-tabular-nums" id="myDevLogRecentCount">0</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-4 border text-center h-100" style="background: var(--surface-container-low);">
                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('Strike Limit') }}</div>
                                <div class="fs-6 fs-md-5 fw-bold text-warning-emphasis m3-tabular-nums" id="myDevLogStrikeCount">0 / 4</div>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 1 (Prioritas Atas): Bukti Pelanggaran Batas IP --}}
                    <div id="myDevLogViolationsWrap" class="mb-3 d-none">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div class="small fw-bold text-danger">
                                <i class="fas fa-triangle-exclamation me-1"></i>{{ __('Bukti Pelanggaran Batas Multi-Login IP') }}
                            </div>
                            <span class="badge bg-danger-subtle text-danger rounded-pill" id="myDevLogViolationsBadge">0</span>
                        </div>
                        <div id="myDevLogViolationsList" class="d-flex flex-column gap-2" style="max-height: 240px; overflow-y: auto;"></div>
                    </div>

                    {{-- Info bila akun disuspend manual tanpa catatan auto-limit --}}
                    <div id="myDevLogNoViolationInfo" class="alert alert-secondary border-0 py-2 px-3 small mb-3 d-none" style="border-radius: 14px;">
                        <i class="fas fa-circle-info me-1"></i><span id="myDevLogNoViolationText"></span>
                    </div>

                    {{-- Hint proxy lokal ramah pelanggan (tanpa bocorkan instruksi admin VPS) --}}
                    <div id="myDevLogLoopbackHint" class="alert alert-info border-0 py-2 px-3 small mb-2.5 d-none" style="border-radius: 12px;">
                        <i class="fas fa-circle-info me-1"></i>{{ __('Sebagian koneksi tercatat melalui proxy internal server. Silakan rujuk daftar IP pada bagian Bukti Pelanggaran di atas atau hubungi Admin bila membutuhkan rincian tambahan.') }}
                    </div>

                    {{-- Bagian 2: Riwayat IP / Perangkat Terdeteksi --}}
                    <div class="small fw-bold text-body mb-2 d-flex align-items-center justify-content-between gap-2">
                        <span><i class="fas fa-network-wired text-primary me-1"></i>{{ __('Riwayat IP / Perangkat Terdeteksi') }}</span>
                        <span class="text-muted fw-normal" style="font-size: 0.74rem;" id="myDevLogWindowLabel">24 {{ __('Jam') }}</span>
                    </div>

                    <div id="myDevLogEmpty" class="p-3 rounded-4 border text-center text-muted small d-none" style="background: var(--surface-container-low);">
                        <i class="fas fa-check-circle text-success me-1"></i><span id="myDevLogEmptyText">{{ __('Tidak ada aktivitas perangkat tercatat pada rentang waktu ini.') }}</span>
                    </div>

                    <div id="myDevLogDevicesBody" class="d-none">
                        {{-- Desktop Table --}}
                        <div class="table-responsive rounded-3 border d-none d-md-block" id="myDevLogTableWrap">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="bg-body-tertiary">
                                    <tr>
                                        <th class="ps-3">{{ __('Alamat IP / Sesi') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Aktivitas') }}</th>
                                        <th>{{ __('Pertama Aktif') }}</th>
                                        <th class="pe-3">{{ __('Terakhir Aktif') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="myDevLogTableBody"></tbody>
                            </table>
                        </div>

                        {{-- Mobile Compact Device Cards (Zero Horizontal Scroll) --}}
                        <div class="d-md-none">
                            <div class="d-flex flex-column gap-2" id="myDevLogMobileList"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1 d-flex flex-wrap justify-content-between gap-2">
                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold d-none" id="btnCopyMyDevLogSummary">
                    <i class="fas fa-copy me-1"></i>{{ __('Salin Ringkasan') }}
                </button>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <a href="#" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold d-none" id="btnMyDevLogChatAdmin">
                        <i class="fas fa-comments me-1"></i>{{ __('Chat Admin') }}
                    </a>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Customer Create VPN Modal (Strictly Gated when Active VPN Products Exist) --}}
@if($vpnProducts->isNotEmpty())
<div class="modal fade" id="customerCreateVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle text-primary me-2"></i>{{ __('Buat Akun VPN Baru') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('vpn.store') }}" method="POST" id="customerCreateVpnForm" class="no-loader" data-bg-task="true" data-bg-type="vpn_create" data-bg-title="{{ __('Membuat Akun VPN Baru') }}">
                @csrf
                <div class="modal-body pt-2">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Pilih Paket VPN') }} <span class="text-danger">*</span></label>
                        <select name="product_id" id="custCreateProduct" class="form-select" required>
                            @foreach($vpnProducts as $vp)
                                @php $vpProtos = $vp->getAvailableVpnProtocols(); @endphp
                                <option value="{{ $vp->id }}"
                                        data-protocol="{{ $vpProtos[0] ?? $vp->vpn_protocol }}"
                                        data-protocols='@json($vpProtos)'
                                        data-sni-mode="{{ $vp->vpn_sni_mode ?? '3' }}"
                                        data-price="{{ max(0, (int) $vp->price) }}"
                                        data-days="{{ max(1, (int) ($vp->vpn_duration_days ?: 30)) }}"
                                        data-base-ip="{{ max(1, min(50, (int) ($vp->vpn_ip_limit ?: 1))) }}"
                                        data-max-ip="{{ $vp->getEffectiveMaxVpnIpLimit() }}"
                                        data-extra-ip-price="{{ max(0, (int) ($vp->vpn_extra_ip_price ?? 0)) }}"
                                        data-quota-gb="{{ (int) ($vp->vpn_quota_gb ?? 0) }}"
                                        data-check-url="{{ route('catalog.check-vpn-username', $vp->id) }}">
                                    {{ $vp->name }} — {{ strtoupper(implode('/', $vpProtos)) }} ({{ $vp->vpn_duration_days }} {{ __('hari') }}) — {{ $vp->formatted_price }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2.5 d-none" id="custCreateProtoWrap">
                        <label class="form-label small fw-bold">{{ __('Protokol VPN') }} <span class="text-danger">*</span></label>
                        <select name="protocol" id="custCreateProto" class="form-select"></select>
                    </div>
                    <div class="mb-2.5" id="custCreateIpWrap">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="custCreateIpLimit" class="form-label small fw-bold mb-0">{{ __('Limit Perangkat (IP)') }} <span class="text-danger">*</span></label>
                            <span id="custCreateIpBadge" class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.7rem;">{{ __('Bawaan') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="input-group input-group-sm" style="max-width: 155px;">
                                <button type="button" class="btn btn-outline-secondary fw-bold" id="btnCustIpMinus" aria-label="{{ __('Kurangi perangkat') }}">−</button>
                                <input type="number" name="vpn_ip_limit" id="custCreateIpLimit" class="form-control text-center fw-bold m3-tabular-nums" value="1" min="1" max="50" required>
                                <button type="button" class="btn btn-outline-secondary fw-bold" id="btnCustIpPlus" aria-label="{{ __('Tambah perangkat') }}">+</button>
                            </div>
                            <div class="small text-muted flex-grow-1" id="custCreateIpPriceNote" style="font-size: 0.74rem;"></div>
                        </div>
                        <small class="form-text text-muted">{{ __('Jumlah koneksi dari IP/perangkat berbeda secara bersamaan.') }}</small>
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Username VPN') }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="username" id="custCreateUsername" class="form-control font-monospace" required autocomplete="off" pattern="[a-zA-Z0-9_-]{3,24}" placeholder="nama_anda01">
                            <span class="input-group-text" id="custUsernameIndicator">
                                <i class="fas fa-user-check text-muted"></i>
                            </span>
                        </div>
                        <small id="custUsernameStatus" class="form-text text-muted">{{ __('Ketersediaan username diperiksa otomatis saat Anda mengetik.') }}</small>
                    </div>
                    <div class="mb-2.5 d-none" id="custSshPassWrap">
                        <label class="form-label small fw-bold">{{ __('Password SSH') }} <span class="text-danger">*</span></label>
                        <input type="text" name="password" id="custSshPassword" class="form-control font-monospace" minlength="3" maxlength="64" placeholder="{{ __('Minimal 3 karakter, tanpa spasi') }}">
                    </div>
                    <div class="mb-2.5" id="custSniWrap">
                        <label class="form-label small fw-bold">{{ __('Preset / Custom SNI') }}</label>
                        <select name="sni_mode" id="custCreateSniMode" class="form-select">
                            @foreach(\App\Support\VpnSniPresets::all() as $sniOpt)
                                <option value="{{ $sniOpt['key'] }}">{{ $sniOpt['label'] }}</option>
                            @endforeach
                        </select>
                        <div class="form-text small">{{ __('Pilih profil SNI sesuai kebutuhan koneksi Anda.') }}</div>
                    </div>

                    {{-- Kode Kupon (Opsional) --}}
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Kode Kupon') }} <span class="text-muted fw-normal">({{ __('Opsional') }})</span></label>
                        <input type="hidden" name="coupon_code" id="custCreateCouponHidden" value="">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-ticket-alt text-primary"></i></span>
                            <input type="text" id="custCreateCouponInput" class="form-control font-monospace text-uppercase" maxlength="64" autocomplete="off" placeholder="{{ __('Masukkan kode kupon...') }}">
                            <button type="button" class="btn btn-outline-primary fw-semibold px-3" id="btnApplyCreateCoupon">{{ __('Terapkan') }}</button>
                            <button type="button" class="btn btn-outline-danger px-2.5 d-none" id="btnClearCreateCoupon" title="{{ __('Hapus kupon') }}"><i class="fas fa-times"></i></button>
                        </div>
                        <small id="custCreateCouponFeedback" class="form-text d-none"></small>
                    </div>

                    {{-- Cost Summary + Payment Method (Wallet vs Direct QRIS) --}}
                    <div class="p-3 rounded-4 border small d-flex flex-column gap-1.5 mb-2.5" style="background: var(--surface-container-low);">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted">{{ __('Harga Paket:') }}</span>
                            <strong class="text-primary fs-6" id="custCreateCostPreview">-</strong>
                        </div>
                        <div class="d-flex align-items-center justify-content-between d-none" id="custCreateExtraIpRow">
                            <span class="text-muted"><i class="fas fa-laptop-medical me-1 text-primary"></i><span id="custCreateExtraIpLabel">{{ __('Tambahan Limit IP:') }}</span></span>
                            <strong class="text-primary" id="custCreateExtraIpCost">+Rp 0</strong>
                        </div>
                        <div class="d-flex align-items-center justify-content-between text-success d-none" id="custCreateDiscountRow">
                            <span><i class="fas fa-tag me-1"></i>{{ __('Diskon Kupon:') }}</span>
                            <strong id="custCreateDiscountPreview">-Rp 0</strong>
                        </div>
                        <div class="d-flex align-items-center justify-content-between d-none" id="custCreateFinalRow">
                            <span class="fw-semibold text-body">{{ __('Total Bayar:') }}</span>
                            <strong class="text-success fs-6" id="custCreateFinalPreview">-</strong>
                        </div>
                        <div class="d-flex align-items-center justify-content-between border-top pt-1.5 mt-0.5">
                            <span class="text-muted">{{ __('Saldo Dompet Anda:') }}</span>
                            <span class="fw-semibold text-body">Rp {{ number_format((int) (Auth::user()->customer_wallet_balance ?? 0), 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div id="custCreateFreeBanner" class="alert alert-success border-0 py-2 px-3 small d-none mb-2" style="border-radius: 12px;">
                        <i class="fas fa-gift me-1"></i><strong>{{ __('Diskon 100% Aktif!') }}</strong> {{ __('Bebas biaya tanpa pembayaran. Akun VPN langsung dibuat dan aktif seketika.') }}
                    </div>

                    <div id="custCreatePayMethodWrap" class="mb-2">
                        <label class="form-label small fw-bold mb-1.5">{{ __('Metode Pembayaran') }} <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="d-flex align-items-start gap-2 p-2.5 rounded-4 border h-100" id="custCreateWalletCard" style="cursor: pointer; background: var(--surface-container-lowest);">
                                    <input class="form-check-input mt-0.5 flex-shrink-0" type="radio" name="payment_method" id="custCreatePayWallet" value="wallet" checked>
                                    <span class="min-w-0">
                                        <span class="d-block small fw-bold text-body"><i class="fas fa-wallet text-primary me-1"></i>{{ __('Dompet Saldo') }}</span>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;" id="custCreateWalletHint">{{ __('Langsung aktif instan') }}</span>
                                    </span>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="d-flex align-items-start gap-2 p-2.5 rounded-4 border h-100" id="custCreateQrisCard" style="cursor: pointer; background: var(--surface-container-lowest);">
                                    <input class="form-check-input mt-0.5 flex-shrink-0" type="radio" name="payment_method" id="custCreatePayQris" value="qris">
                                    <span class="min-w-0">
                                        <span class="d-block small fw-bold text-body"><i class="fas fa-qrcode text-success me-1"></i>{{ __('Bayar QRIS') }}</span>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;">{{ __('Scan QRIS otomatis') }}</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div id="custCreateLowBalanceAlert" class="alert alert-info border-0 py-2 px-3 small d-none mb-0" style="border-radius: 12px;">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <span><i class="fas fa-info-circle me-1"></i>{{ __('Saldo dompet kurang untuk paket ini. Gunakan Bayar QRIS langsung atau isi saldo.') }}</span>
                            <a href="{{ route('wallet.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">{{ __('Isi Saldo') }}</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" id="btnSubmitCustCreateVpn">{{ __('Buat & Aktifkan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Customer Renew Modal with Quick-Preset (+1, +7, +30, +60) & Expiry Preview --}}
<div class="modal fade" id="customerRenewVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fas fa-calendar-plus text-primary me-2"></i>{{ __('Perpanjang Akun VPN') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="customerRenewForm" method="POST" class="no-loader" data-bg-task="true" data-bg-type="vpn_renew" data-bg-title="{{ __('Perpanjang Akun VPN') }}">
                @csrf
                <div class="modal-body pt-2">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Username') }}</label>
                        <input type="text" id="custRenewUsername" class="form-control font-monospace" readonly>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">{{ __('Tambah Durasi (Hari)') }} <span class="text-danger">*</span></label>
                        <input type="number" name="days" id="custRenewDaysInput" class="form-control mb-2" value="30" min="1" max="365" required>
                        <div class="d-flex flex-wrap gap-1.5 mb-2">
                            @foreach([1, 7, 30, 60] as $preset)
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold btn-cust-renew-preset {{ $preset === 30 ? 'active' : '' }}" data-days="{{ $preset }}">
                                +{{ $preset }} {{ __('Hari') }}
                            </button>
                            @endforeach
                        </div>

                        {{-- Kode Kupon (Opsional) --}}
                        <div class="mb-2">
                            <label class="form-label small fw-bold">{{ __('Kode Kupon') }} <span class="text-muted fw-normal">({{ __('Opsional') }})</span></label>
                            <input type="hidden" name="coupon_code" id="custRenewCouponHidden" value="">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-ticket-alt text-primary"></i></span>
                                <input type="text" id="custRenewCouponInput" class="form-control font-monospace text-uppercase" maxlength="64" autocomplete="off" placeholder="{{ __('Masukkan kode kupon...') }}">
                                <button type="button" class="btn btn-outline-primary fw-semibold px-3" id="btnApplyRenewCoupon">{{ __('Terapkan') }}</button>
                                <button type="button" class="btn btn-outline-danger px-2.5 d-none" id="btnClearRenewCoupon" title="{{ __('Hapus kupon') }}"><i class="fas fa-times"></i></button>
                            </div>
                            <small id="custRenewCouponFeedback" class="form-text d-none"></small>
                        </div>

                        <div class="p-3 rounded-4 border small d-flex flex-column gap-1.5 mb-2" style="background: var(--surface-container-low);">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="text-muted">{{ __('Estimasi Expired Baru:') }}</span>
                                <strong class="text-body" id="custRenewExpiryPreview">-</strong>
                            </div>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="text-muted">{{ __('Biaya Perpanjangan:') }}</span>
                                <strong class="text-primary fs-6" id="custRenewCostPreview">-</strong>
                            </div>
                            <div class="d-flex align-items-center justify-content-between text-success d-none" id="custRenewDiscountRow">
                                <span><i class="fas fa-tag me-1"></i>{{ __('Diskon Kupon:') }}</span>
                                <strong id="custRenewDiscountPreview">-Rp 0</strong>
                            </div>
                            <div class="d-flex align-items-center justify-content-between d-none" id="custRenewFinalRow">
                                <span class="fw-semibold text-body">{{ __('Total Bayar:') }}</span>
                                <strong class="text-success fs-6" id="custRenewFinalPreview">-</strong>
                            </div>
                            <div class="d-flex align-items-center justify-content-between border-top pt-1.5 mt-0.5">
                                <span class="text-muted">{{ __('Saldo Dompet Anda:') }}</span>
                                <span class="fw-semibold text-body">Rp {{ number_format((int) (Auth::user()->customer_wallet_balance ?? 0), 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div id="custRenewFreeBanner" class="alert alert-success border-0 py-2 px-3 small d-none mb-2" style="border-radius: 12px;">
                            <i class="fas fa-gift me-1"></i><strong>{{ __('Diskon 100% Aktif!') }}</strong> {{ __('Perpanjangan gratis tanpa pembayaran dan tanpa memotong saldo dompet.') }}
                        </div>
                        <div id="custRenewPayMethodWrap" class="mb-2.5">
                            <label class="form-label small fw-bold mb-1.5">{{ __('Metode Pembayaran') }} <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="d-flex align-items-start gap-2 p-2.5 rounded-4 border h-100" id="custRenewWalletCard" style="cursor: pointer; background: var(--surface-container-lowest);">
                                        <input class="form-check-input mt-0.5 flex-shrink-0" type="radio" name="payment_method" id="custRenewPayWallet" value="wallet" checked>
                                        <span class="min-w-0">
                                            <span class="d-block small fw-bold text-body"><i class="fas fa-wallet text-primary me-1"></i>{{ __('Dompet Saldo') }}</span>
                                            <span class="d-block text-muted" style="font-size: 0.72rem;" id="custRenewWalletHint">{{ __('Langsung aktif instan') }}</span>
                                        </span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="d-flex align-items-start gap-2 p-2.5 rounded-4 border h-100" id="custRenewQrisCard" style="cursor: pointer; background: var(--surface-container-lowest);">
                                        <input class="form-check-input mt-0.5 flex-shrink-0" type="radio" name="payment_method" id="custRenewPayQris" value="qris">
                                        <span class="min-w-0">
                                            <span class="d-block small fw-bold text-body"><i class="fas fa-qrcode text-success me-1"></i>{{ __('Bayar QRIS') }}</span>
                                            <span class="d-block text-muted" style="font-size: 0.72rem;">{{ __('Scan QRIS otomatis') }}</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="custRenewNoPriceAlert" class="alert alert-warning border-0 py-2 px-3 small d-none mb-2" style="border-radius: 12px;">
                            <div class="fw-bold"><i class="fas fa-circle-info me-1"></i>{{ __('Tarif perpanjangan belum ditetapkan Admin') }}</div>
                            <div class="mt-0.5">{{ __('Silakan hubungi Admin melalui Chat untuk memperpanjang akun VPN ini.') }}</div>
                            @if($defaultAdminId)
                            <a href="{{ route('chat.index', ['contact_id' => $defaultAdminId]) }}" class="btn btn-warning btn-sm rounded-pill mt-2 px-3 fw-semibold">
                                <i class="fas fa-comments me-1"></i>{{ __('Chat Admin') }}
                            </a>
                            @endif
                        </div>
                        <div id="custRenewLowBalanceAlert" class="alert alert-info border-0 py-2 px-3 small d-none mb-2" style="border-radius: 12px;">
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <span><i class="fas fa-info-circle me-1"></i>{{ __('Saldo dompet kurang untuk durasi ini. Gunakan QRIS atau isi saldo.') }}</span>
                                <a href="{{ route('wallet.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">{{ __('Isi Saldo') }}</a>
                            </div>
                        </div>
                        <div class="form-text small">{{ __('Biaya perpanjangan dihitung proporsional dari harga pembelian akun. Pilih Dompet Saldo untuk instan atau QRIS untuk bayar via e-wallet/bank.') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" id="btnSubmitCustRenew">{{ __('Perpanjang Sekarang') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Customer Config & QR Modal (with Lazy Auto-Fetch) --}}
<div class="modal fade" id="myVpnConfigModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold" id="myVpnConfigTitle">{{ __('Konfigurasi VPN') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="myVpnConfigLoading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Menarik detail konfigurasi dari server VPN...') }}</div>
                </div>
                <div id="myVpnConfigContent">
                    <div id="myVpnQrWrap" class="text-center mb-3 d-none">
                        <canvas id="myVpnQrCanvas" width="210" height="210" class="rounded-4 border p-2 bg-white" data-keep-white="true"></canvas>
                    </div>
                    <div id="myVpnConfigSniWrap" class="mb-3 d-none">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-sliders text-primary me-1"></i>{{ __('Preset Mode SNI / Payload') }}</label>
                        <select id="myVpnConfigSniSelect" class="form-select form-select-sm">
                            @foreach(\App\Support\VpnSniPresets::all() as $sniOpt)
                                <option value="{{ $sniOpt['key'] }}">{{ $sniOpt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="myVpnSubUrlWrap" class="mb-3 p-2.5 rounded-4 border d-none" style="background: var(--surface-container-low);">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-primary mb-0"><i class="fas fa-rss me-1"></i>{{ __('Dynamic Subscription URL (Auto-Update)') }}</label>
                        </div>
                        <div class="input-group input-group-sm">
                            <input type="text" id="myVpnSubUrlInput" class="form-control font-monospace bg-transparent" readonly>
                            <button type="button" class="btn btn-primary fw-semibold px-3" id="btnCopyMyVpnSubUrl"><i class="fas fa-copy me-1"></i>{{ __('Salin') }}</button>
                        </div>
                        <div class="form-text mt-1" style="font-size: 0.72rem;">{{ __('Tempel URL ini ke menu Subscription di v2rayNG / Nekobox / Clash agar config otomatis ter-update jika server berpindah.') }}</div>
                    </div>
                    <div id="myVpnSshStructured" class="d-none mb-3"></div>
                    <div id="myVpnLinksWrap" class="d-flex flex-column gap-2 mb-3"></div>
                    <div id="myVpnRawTextWrap">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-muted mb-0">{{ __('Detail Konfigurasi') }}</label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small fw-semibold d-none" id="btnToggleMyVpnRawText">
                                <i class="fas fa-code me-1"></i><span>{{ __('Lihat Teks Mentah') }}</span>
                            </button>
                        </div>
                        <textarea id="myVpnFullText" class="form-control font-monospace small" rows="6" readonly></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="btnRefreshMyVpnConfig" title="{{ __('Tarik Ulang dari Server') }}">
                    <i class="fas fa-rotate me-1"></i>{{ __('Refresh') }}
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-3" id="btnCopyMyVpnFull"><i class="fas fa-copy me-1"></i>{{ __('Salin Semua') }}</button>
                    <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    function escHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    // 1. Create Modal: Multi-protocol selector + SSH password toggle + Automatic Debounced Live Username Check
    const prodSelect = document.getElementById('custCreateProduct');
    const custProtoWrap = document.getElementById('custCreateProtoWrap');
    const custProtoSelect = document.getElementById('custCreateProto');
    const sshWrap = document.getElementById('custSshPassWrap');
    const sshInput = document.getElementById('custSshPassword');
    const custSniWrap = document.getElementById('custSniWrap');
    const custSniSelect = document.getElementById('custCreateSniMode');
    const custUserInput = document.getElementById('custCreateUsername');
    const custUserStatus = document.getElementById('custUsernameStatus');
    const custUserIndicator = document.getElementById('custUsernameIndicator');
    const custCreateSubmitBtn = document.getElementById('btnSubmitCustCreateVpn');

    const syncProductProtocols = () => {
        if (!prodSelect || !custProtoSelect || !custProtoWrap) return;
        const opt = prodSelect.options[prodSelect.selectedIndex];
        let protos = [];
        try {
            protos = JSON.parse(opt?.dataset?.protocols || '[]');
        } catch (e) { protos = []; }
        if (!Array.isArray(protos) || protos.length === 0) {
            protos = [opt?.dataset?.protocol || 'vmess'];
        }
        custProtoSelect.innerHTML = protos.map(p => `<option value="${escHtml(p)}">${escHtml(p.toUpperCase())}</option>`).join('');
        custProtoWrap.classList.toggle('d-none', protos.length <= 1);
    };

    const toggleSsh = () => {
        if (!prodSelect || !sshWrap) return;
        const opt = prodSelect.options[prodSelect.selectedIndex];
        const activeProto = (custProtoSelect && custProtoSelect.value) ? custProtoSelect.value : (opt?.dataset?.protocol || '');
        const isSsh = activeProto === 'ssh';
        sshWrap.classList.toggle('d-none', !isSsh);
        if (sshInput) sshInput.required = isSsh;
        if (custSniWrap) custSniWrap.classList.toggle('d-none', isSsh);
        if (!isSsh && opt && opt.dataset.sniMode && custSniSelect) {
            custSniSelect.value = opt.dataset.sniMode;
        }
    };

    let custCheckTimer = null;
    let custCheckAbort = null;
    const triggerCustUsernameCheck = () => {
        if (!custUserInput || !custUserStatus || !prodSelect) return;
        const username = custUserInput.value.trim();
        const opt = prodSelect.options[prodSelect.selectedIndex];
        clearTimeout(custCheckTimer);
        if (custCheckAbort) { custCheckAbort.abort(); custCheckAbort = null; }

        if (username.length === 0) {
            if (custCreateSubmitBtn) custCreateSubmitBtn.disabled = false;
            if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-user-check text-muted"></i>';
            custUserStatus.className = 'form-text text-muted';
            custUserStatus.textContent = '{{ __("Ketersediaan username diperiksa otomatis saat Anda mengetik.") }}';
            return;
        }
        if (!/^[a-zA-Z0-9_-]{3,24}$/.test(username)) {
            if (custCreateSubmitBtn) custCreateSubmitBtn.disabled = true;
            if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-exclamation-triangle text-warning"></i>';
            custUserStatus.className = 'form-text text-warning fw-semibold';
            custUserStatus.textContent = '{{ __("Username harus 3–24 karakter (huruf, angka, _ atau -).") }}';
            return;
        }
        if (!opt || !opt.dataset.checkUrl) return;

        if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i>';
        custUserStatus.className = 'form-text text-muted';
        custUserStatus.textContent = '{{ __("Memeriksa ke server VPN...") }}';

        custCheckTimer = setTimeout(async function () {
            custCheckAbort = new AbortController();
            try {
                const res = await fetch(opt.dataset.checkUrl + '?username=' + encodeURIComponent(username), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: custCheckAbort.signal
                });
                const data = await res.json();
                if (data.success && data.available) {
                    if (custCreateSubmitBtn) custCreateSubmitBtn.disabled = false;
                    if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-check-circle text-success"></i>';
                    custUserStatus.className = 'form-text text-success fw-semibold';
                    custUserStatus.textContent = data.message || '{{ __("Username tersedia.") }}';
                } else if (data.success && !data.available) {
                    if (custCreateSubmitBtn) custCreateSubmitBtn.disabled = true;
                    if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-times-circle text-danger"></i>';
                    custUserStatus.className = 'form-text text-danger fw-semibold';
                    custUserStatus.textContent = data.message || '{{ __("Username sudah digunakan.") }}';
                } else {
                    if (custCreateSubmitBtn) custCreateSubmitBtn.disabled = false;
                    if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-info-circle text-warning"></i>';
                    custUserStatus.className = 'form-text text-warning';
                    custUserStatus.textContent = data.message || '{{ __("Tidak dapat memverifikasi ke server saat ini.") }}';
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    if (custCreateSubmitBtn) custCreateSubmitBtn.disabled = false;
                    if (custUserIndicator) custUserIndicator.innerHTML = '<i class="fas fa-info-circle text-muted"></i>';
                    custUserStatus.className = 'form-text text-muted';
                    custUserStatus.textContent = '{{ __("Gagal memeriksa username secara otomatis.") }}';
                }
            }
        }, 450);
    };

    const custWalletBalance = {{ (int) (Auth::user()->customer_wallet_balance ?? 0) }};
    const vpnValidateCouponUrl = @js(route('vpn.validate-coupon'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

    const custCreateCostEl = document.getElementById('custCreateCostPreview');
    const custCreateIpInput = document.getElementById('custCreateIpLimit');
    const btnCustIpMinus = document.getElementById('btnCustIpMinus');
    const btnCustIpPlus = document.getElementById('btnCustIpPlus');
    const custCreateIpBadge = document.getElementById('custCreateIpBadge');
    const custCreateIpPriceNote = document.getElementById('custCreateIpPriceNote');
    const custCreateExtraIpRow = document.getElementById('custCreateExtraIpRow');
    const custCreateExtraIpLabel = document.getElementById('custCreateExtraIpLabel');
    const custCreateExtraIpCostEl = document.getElementById('custCreateExtraIpCost');
    const custCreateDiscountRow = document.getElementById('custCreateDiscountRow');
    const custCreateDiscountEl = document.getElementById('custCreateDiscountPreview');
    const custCreateFinalRow = document.getElementById('custCreateFinalRow');
    const custCreateFinalEl = document.getElementById('custCreateFinalPreview');
    const custCreateFreeBanner = document.getElementById('custCreateFreeBanner');
    const custCreateCouponHidden = document.getElementById('custCreateCouponHidden');
    const custCreateCouponInput = document.getElementById('custCreateCouponInput');
    const btnApplyCreateCoupon = document.getElementById('btnApplyCreateCoupon');
    const btnClearCreateCoupon = document.getElementById('btnClearCreateCoupon');
    const custCreateCouponFeedback = document.getElementById('custCreateCouponFeedback');
    const custCreatePayWrap = document.getElementById('custCreatePayMethodWrap');
    const custCreatePayWallet = document.getElementById('custCreatePayWallet');
    const custCreatePayQris = document.getElementById('custCreatePayQris');
    const custCreateWalletCard = document.getElementById('custCreateWalletCard');
    const custCreateQrisCard = document.getElementById('custCreateQrisCard');
    const custCreateWalletHint = document.getElementById('custCreateWalletHint');
    const custCreateLowBalAlert = document.getElementById('custCreateLowBalanceAlert');

    let createCouponState = { code: '', discount: 0 };

    const getCustIpBounds = () => {
        const opt = prodSelect ? prodSelect.options[prodSelect.selectedIndex] : null;
        const baseIp = Math.max(1, Math.min(50, parseInt(opt?.dataset?.baseIp || '1', 10) || 1));
        const maxIp = Math.max(baseIp, Math.min(50, parseInt(opt?.dataset?.maxIp || String(Math.max(baseIp, 10)), 10) || baseIp));
        const extraIpPrice = Math.max(0, parseInt(opt?.dataset?.extraIpPrice || '0', 10) || 0);
        const packagePrice = Math.max(0, parseInt(opt?.dataset?.price || '0', 10) || 0);
        return { baseIp, maxIp, extraIpPrice, packagePrice };
    };

    const clampCustIpLimit = (resetToBase = false) => {
        const { baseIp, maxIp } = getCustIpBounds();
        if (!custCreateIpInput) return baseIp;
        custCreateIpInput.min = String(baseIp);
        custCreateIpInput.max = String(maxIp);
        if (resetToBase) {
            custCreateIpInput.value = String(baseIp);
            return baseIp;
        }
        const raw = parseInt(custCreateIpInput.value || String(baseIp), 10) || baseIp;
        const clamped = Math.max(baseIp, Math.min(maxIp, raw));
        custCreateIpInput.value = String(clamped);
        return clamped;
    };

    const setCreateCouponFeedback = (msg, type = 'muted') => {
        if (!custCreateCouponFeedback) return;
        if (!msg) {
            custCreateCouponFeedback.classList.add('d-none');
            custCreateCouponFeedback.textContent = '';
            return;
        }
        custCreateCouponFeedback.classList.remove('d-none');
        custCreateCouponFeedback.className = 'form-text fw-semibold ' + (type === 'success' ? 'text-success' : (type === 'danger' ? 'text-danger' : 'text-muted'));
        custCreateCouponFeedback.textContent = msg;
    };

    const resetCreateCoupon = (clearInput = true) => {
        createCouponState = { code: '', discount: 0 };
        if (custCreateCouponHidden) custCreateCouponHidden.value = '';
        if (clearInput && custCreateCouponInput) custCreateCouponInput.value = '';
        btnClearCreateCoupon?.classList.add('d-none');
        setCreateCouponFeedback('');
        syncCreatePaymentUI(true);
    };

    const syncCreatePaymentUI = (autoSwitch = false) => {
        if (!prodSelect) return;
        const { baseIp, maxIp, extraIpPrice, packagePrice } = getCustIpBounds();
        const effectiveIp = clampCustIpLimit(false);
        const extraDevices = Math.max(0, effectiveIp - baseIp);
        const extraIpCost = extraDevices * extraIpPrice;
        const basePrice = packagePrice + extraIpCost;
        const discount = createCouponState.code ? Math.min(basePrice, Math.max(0, createCouponState.discount)) : 0;
        const finalPrice = Math.max(0, basePrice - discount);
        const isFreeByCoupon = createCouponState.code !== '' && basePrice > 0 && finalPrice === 0;

        if (btnCustIpMinus) btnCustIpMinus.disabled = effectiveIp <= baseIp;
        if (btnCustIpPlus) btnCustIpPlus.disabled = effectiveIp >= maxIp;
        if (custCreateIpInput) custCreateIpInput.readOnly = maxIp <= baseIp;

        if (custCreateIpBadge) {
            if (maxIp <= baseIp) {
                custCreateIpBadge.textContent = @js(__('Tetap')) + ': ' + baseIp + ' IP';
            } else if (extraDevices > 0) {
                custCreateIpBadge.textContent = '+' + extraDevices + ' ' + @js(__('Perangkat'));
            } else {
                custCreateIpBadge.textContent = @js(__('Bawaan')) + ' (' + baseIp + ' IP)';
            }
        }
        if (custCreateIpPriceNote) {
            if (maxIp <= baseIp) {
                custCreateIpPriceNote.textContent = @js(__('Paket ini mengunci limit perangkat di')) + ' ' + baseIp + ' IP.';
            } else if (extraIpPrice > 0) {
                custCreateIpPriceNote.textContent = '+Rp ' + extraIpPrice.toLocaleString('id-ID') + ' ' + @js(__('/ IP tambahan')) + ' (' + @js(__('maks')) + ' ' + maxIp + ' IP)';
            } else {
                custCreateIpPriceNote.textContent = @js(__('Bawaan')) + ' ' + baseIp + ' IP • ' + @js(__('maks')) + ' ' + maxIp + ' IP';
            }
        }

        if (custCreateCostEl) {
            custCreateCostEl.textContent = packagePrice > 0 ? ('Rp ' + packagePrice.toLocaleString('id-ID')) : @js(__('Gratis'));
            custCreateCostEl.classList.toggle('text-decoration-line-through', discount > 0 && extraIpCost === 0);
            custCreateCostEl.classList.toggle('text-muted', discount > 0 && extraIpCost === 0);
            custCreateCostEl.classList.toggle('text-primary', !(discount > 0 && extraIpCost === 0));
        }

        custCreateExtraIpRow?.classList.toggle('d-none', extraDevices <= 0);
        if (extraDevices > 0) {
            if (custCreateExtraIpLabel) {
                custCreateExtraIpLabel.textContent = @js(__('Tambahan Limit IP')) + ' (+' + extraDevices + ' IP):';
            }
            if (custCreateExtraIpCostEl) {
                custCreateExtraIpCostEl.textContent = extraIpCost > 0 ? ('+Rp ' + extraIpCost.toLocaleString('id-ID')) : @js(__('Gratis'));
            }
        }

        custCreateDiscountRow?.classList.toggle('d-none', discount <= 0);
        if (custCreateDiscountEl && discount > 0) {
            custCreateDiscountEl.textContent = '-Rp ' + discount.toLocaleString('id-ID');
        }

        const showFinalRow = discount > 0 || extraIpCost > 0;
        custCreateFinalRow?.classList.toggle('d-none', !showFinalRow);
        if (custCreateFinalEl && showFinalRow) {
            custCreateFinalEl.textContent = finalPrice > 0 ? ('Rp ' + finalPrice.toLocaleString('id-ID')) : @js(__('Rp 0 (Gratis)'));
        }
        custCreateFreeBanner?.classList.toggle('d-none', !isFreeByCoupon);

        const insufficient = finalPrice > 0 && custWalletBalance < finalPrice;
        if (custCreatePayWrap) custCreatePayWrap.classList.toggle('d-none', finalPrice <= 0);
        if (custCreateWalletHint) {
            custCreateWalletHint.textContent = insufficient ? @js(__('Saldo kurang')) : @js(__('Langsung aktif instan'));
            custCreateWalletHint.className = 'd-block ' + (insufficient ? 'text-danger fw-semibold' : 'text-muted');
        }
        if (autoSwitch && insufficient && custCreatePayQris) {
            custCreatePayQris.checked = true;
        } else if (autoSwitch && !insufficient && custCreatePayWallet) {
            custCreatePayWallet.checked = true;
        }
        const useQris = finalPrice > 0 && !!(custCreatePayQris && custCreatePayQris.checked);
        custCreateWalletCard?.classList.toggle('border-primary', !useQris);
        custCreateQrisCard?.classList.toggle('border-success', useQris);
        custCreateLowBalAlert?.classList.toggle('d-none', !insufficient);
        if (custCreateSubmitBtn) {
            if (isFreeByCoupon) {
                custCreateSubmitBtn.className = 'btn btn-success rounded-pill px-4 fw-semibold';
                custCreateSubmitBtn.textContent = @js(__('Klaim & Aktifkan Gratis'));
            } else {
                custCreateSubmitBtn.className = 'btn btn-primary rounded-pill px-4 fw-semibold';
                custCreateSubmitBtn.textContent = useQris ? @js(__('Bayar via QRIS')) : @js(__('Buat & Aktifkan'));
            }
        }
    };

    const applyCreateCoupon = async (silentOnEmpty = false) => {
        if (!prodSelect || !custCreateCouponInput) return;
        const code = custCreateCouponInput.value.trim().toUpperCase();
        custCreateCouponInput.value = code;
        if (!code) {
            if (!silentOnEmpty) resetCreateCoupon(false);
            return;
        }

        const origBtnHtml = btnApplyCreateCoupon?.innerHTML;
        if (btnApplyCreateCoupon) {
            btnApplyCreateCoupon.disabled = true;
            btnApplyCreateCoupon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }
        try {
            const res = await fetch(vpnValidateCouponUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    mode: 'create',
                    coupon_code: code,
                    product_id: parseInt(prodSelect.value, 10),
                    vpn_ip_limit: clampCustIpLimit(false),
                }),
            });
            const data = await res.json();
            if (data.valid) {
                createCouponState = { code: data.code || code, discount: parseInt(data.discount || '0', 10) || 0 };
                if (custCreateCouponHidden) custCreateCouponHidden.value = createCouponState.code;
                btnClearCreateCoupon?.classList.remove('d-none');
                setCreateCouponFeedback(data.message || @js(__('Kupon berhasil diterapkan.')), 'success');
                syncCreatePaymentUI(true);
            } else {
                createCouponState = { code: '', discount: 0 };
                if (custCreateCouponHidden) custCreateCouponHidden.value = '';
                btnClearCreateCoupon?.classList.remove('d-none');
                setCreateCouponFeedback(data.message || @js(__('Kupon tidak valid.')), 'danger');
                syncCreatePaymentUI(true);
            }
        } catch (e) {
            setCreateCouponFeedback(@js(__('Gagal memvalidasi kupon. Coba lagi.')), 'danger');
        } finally {
            if (btnApplyCreateCoupon) {
                btnApplyCreateCoupon.disabled = false;
                btnApplyCreateCoupon.innerHTML = origBtnHtml;
            }
        }
    };

    const handleCustIpChanged = () => {
        syncCreatePaymentUI(true);
        if (createCouponState.code) {
            applyCreateCoupon(true);
        }
    };

    btnCustIpMinus?.addEventListener('click', () => {
        const { baseIp } = getCustIpBounds();
        const cur = clampCustIpLimit(false);
        if (cur > baseIp && custCreateIpInput) {
            custCreateIpInput.value = String(cur - 1);
            handleCustIpChanged();
        }
    });
    btnCustIpPlus?.addEventListener('click', () => {
        const { maxIp } = getCustIpBounds();
        const cur = clampCustIpLimit(false);
        if (cur < maxIp && custCreateIpInput) {
            custCreateIpInput.value = String(cur + 1);
            handleCustIpChanged();
        }
    });
    custCreateIpInput?.addEventListener('input', () => {
        const { baseIp, maxIp } = getCustIpBounds();
        const raw = parseInt(custCreateIpInput.value || '0', 10);
        if (raw >= baseIp && raw <= maxIp) {
            handleCustIpChanged();
        }
    });
    custCreateIpInput?.addEventListener('blur', handleCustIpChanged);

    btnApplyCreateCoupon?.addEventListener('click', () => applyCreateCoupon(false));
    btnClearCreateCoupon?.addEventListener('click', () => resetCreateCoupon(true));
    custCreateCouponInput?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyCreateCoupon(false);
        }
    });
    document.getElementById('customerCreateVpnForm')?.addEventListener('submit', function () {
        if (custCreateCouponHidden && custCreateCouponInput && !custCreateCouponHidden.value && custCreateCouponInput.value.trim()) {
            custCreateCouponHidden.value = custCreateCouponInput.value.trim().toUpperCase();
        }
    });

    custCreatePayWallet?.addEventListener('change', () => syncCreatePaymentUI(false));
    custCreatePayQris?.addEventListener('change', () => syncCreatePaymentUI(false));

    if (prodSelect) {
        prodSelect.addEventListener('change', function () {
            syncProductProtocols();
            clampCustIpLimit(true);
            toggleSsh();
            syncCreatePaymentUI(true);
            triggerCustUsernameCheck();
            if (createCouponState.code) {
                applyCreateCoupon(true);
            }
        });
        syncProductProtocols();
        clampCustIpLimit(true);
        toggleSsh();
        syncCreatePaymentUI(true);
    }
    custProtoSelect?.addEventListener('change', function () { toggleSsh(); triggerCustUsernameCheck(); });
    custUserInput?.addEventListener('input', triggerCustUsernameCheck);

    // 2. Renew Modal with Quick Presets (+1, +7, +30, +60), Live Expiry, Live Cost, Coupon & Wallet/QRIS Payment Selector
    let custRenewAccountId = null;
    let custRenewBaseExpiry = null;
    let custRenewBasePrice = 0;
    let custRenewBaseDays = 30;
    let renewCouponState = { code: '', discount: 0 };
    let renewCouponRevalTimer = null;

    const custRenewDays = document.getElementById('custRenewDaysInput');
    const custRenewPreview = document.getElementById('custRenewExpiryPreview');
    const custRenewCostEl = document.getElementById('custRenewCostPreview');
    const custRenewDiscountRow = document.getElementById('custRenewDiscountRow');
    const custRenewDiscountEl = document.getElementById('custRenewDiscountPreview');
    const custRenewFinalRow = document.getElementById('custRenewFinalRow');
    const custRenewFinalEl = document.getElementById('custRenewFinalPreview');
    const custRenewFreeBanner = document.getElementById('custRenewFreeBanner');
    const custRenewCouponHidden = document.getElementById('custRenewCouponHidden');
    const custRenewCouponInput = document.getElementById('custRenewCouponInput');
    const btnApplyRenewCoupon = document.getElementById('btnApplyRenewCoupon');
    const btnClearRenewCoupon = document.getElementById('btnClearRenewCoupon');
    const custRenewCouponFeedback = document.getElementById('custRenewCouponFeedback');
    const custRenewPayWrap = document.getElementById('custRenewPayMethodWrap');
    const custRenewPayWallet = document.getElementById('custRenewPayWallet');
    const custRenewPayQris = document.getElementById('custRenewPayQris');
    const custRenewWalletCard = document.getElementById('custRenewWalletCard');
    const custRenewQrisCard = document.getElementById('custRenewQrisCard');
    const custRenewWalletHint = document.getElementById('custRenewWalletHint');
    const custRenewNoPriceAlert = document.getElementById('custRenewNoPriceAlert');
    const custRenewLowBalAlert = document.getElementById('custRenewLowBalanceAlert');
    const custRenewSubmitBtn = document.getElementById('btnSubmitCustRenew');

    function setRenewCouponFeedback(msg, type = 'muted') {
        if (!custRenewCouponFeedback) return;
        if (!msg) {
            custRenewCouponFeedback.classList.add('d-none');
            custRenewCouponFeedback.textContent = '';
            return;
        }
        custRenewCouponFeedback.classList.remove('d-none');
        custRenewCouponFeedback.className = 'form-text fw-semibold ' + (type === 'success' ? 'text-success' : (type === 'danger' ? 'text-danger' : 'text-muted'));
        custRenewCouponFeedback.textContent = msg;
    }

    function resetRenewCoupon(clearInput = true) {
        renewCouponState = { code: '', discount: 0 };
        if (custRenewCouponHidden) custRenewCouponHidden.value = '';
        if (clearInput && custRenewCouponInput) custRenewCouponInput.value = '';
        btnClearRenewCoupon?.classList.add('d-none');
        setRenewCouponFeedback('');
        updateCustRenewPreview(false);
    }

    function syncRenewPayCardState(effectiveCost, isFreeByCoupon) {
        if (isFreeByCoupon) {
            custRenewPayWrap?.classList.add('d-none');
            custRenewLowBalAlert?.classList.add('d-none');
            custRenewFreeBanner?.classList.remove('d-none');
            if (custRenewSubmitBtn) {
                custRenewSubmitBtn.disabled = false;
                custRenewSubmitBtn.className = 'btn btn-success rounded-pill px-4 fw-semibold';
                custRenewSubmitBtn.textContent = @js(__('Perpanjang Gratis Sekarang'));
            }
            return;
        }

        custRenewFreeBanner?.classList.add('d-none');
        custRenewPayWrap?.classList.remove('d-none');

        const insufficient = effectiveCost > custWalletBalance;
        if (custRenewPayWallet) {
            custRenewPayWallet.disabled = insufficient;
            if (insufficient && custRenewPayWallet.checked && custRenewPayQris) {
                custRenewPayQris.checked = true;
            }
        }
        if (custRenewWalletCard) {
            custRenewWalletCard.style.opacity = insufficient ? '0.6' : '1';
            custRenewWalletCard.classList.toggle('border-primary', !!(custRenewPayWallet && custRenewPayWallet.checked));
        }
        if (custRenewQrisCard) {
            custRenewQrisCard.classList.toggle('border-primary', !!(custRenewPayQris && custRenewPayQris.checked));
        }
        if (custRenewWalletHint) {
            custRenewWalletHint.textContent = insufficient ? @js(__('Saldo tidak mencukupi')) : @js(__('Langsung aktif instan'));
        }
        if (custRenewLowBalAlert) {
            custRenewLowBalAlert.classList.toggle('d-none', !insufficient);
        }
        const isQris = !!(custRenewPayQris && custRenewPayQris.checked);
        if (custRenewSubmitBtn) {
            custRenewSubmitBtn.className = 'btn btn-primary rounded-pill px-4 fw-semibold';
            custRenewSubmitBtn.disabled = (!isQris && insufficient);
            custRenewSubmitBtn.textContent = isQris ? @js(__('Bayar & Perpanjang via QRIS')) : @js(__('Perpanjang Sekarang'));
        }
    }

    function updateCustRenewPreview(triggerCouponReval = false) {
        if (!custRenewDays || !custRenewPreview) return;
        const days = Math.max(1, parseInt(custRenewDays.value || '0', 10) || 0);
        const now = new Date();
        const base = (custRenewBaseExpiry && custRenewBaseExpiry > now) ? new Date(custRenewBaseExpiry.getTime()) : now;
        base.setDate(base.getDate() + days);
        custRenewPreview.textContent = base.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

        if (custRenewBasePrice > 0 && custRenewBaseDays > 0) {
            const baseCost = Math.max(1, Math.round((custRenewBasePrice / custRenewBaseDays) * days));
            const discount = renewCouponState.code ? Math.min(baseCost, Math.max(0, renewCouponState.discount)) : 0;
            const effectiveCost = Math.max(0, baseCost - discount);
            const isFreeByCoupon = renewCouponState.code !== '' && effectiveCost === 0;

            if (custRenewCostEl) {
                custRenewCostEl.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(baseCost);
                custRenewCostEl.classList.toggle('text-decoration-line-through', discount > 0);
                custRenewCostEl.classList.toggle('text-muted', discount > 0);
                custRenewCostEl.classList.toggle('text-primary', discount <= 0);
            }
            custRenewDiscountRow?.classList.toggle('d-none', discount <= 0);
            if (custRenewDiscountEl && discount > 0) {
                custRenewDiscountEl.textContent = '-Rp ' + new Intl.NumberFormat('id-ID').format(discount);
            }
            custRenewFinalRow?.classList.toggle('d-none', discount <= 0);
            if (custRenewFinalEl && discount > 0) {
                custRenewFinalEl.textContent = effectiveCost > 0
                    ? ('Rp ' + new Intl.NumberFormat('id-ID').format(effectiveCost))
                    : @js(__('Rp 0 (Gratis)'));
            }
            if (custRenewNoPriceAlert) custRenewNoPriceAlert.classList.add('d-none');
            syncRenewPayCardState(effectiveCost, isFreeByCoupon);

            if (triggerCouponReval && renewCouponState.code) {
                clearTimeout(renewCouponRevalTimer);
                renewCouponRevalTimer = setTimeout(() => applyRenewCoupon(true), 250);
            }
        } else {
            if (custRenewCostEl) custRenewCostEl.textContent = @js(__('Belum diatur'));
            custRenewDiscountRow?.classList.add('d-none');
            custRenewFinalRow?.classList.add('d-none');
            custRenewFreeBanner?.classList.add('d-none');
            if (custRenewNoPriceAlert) custRenewNoPriceAlert.classList.remove('d-none');
            if (custRenewPayWrap) custRenewPayWrap.classList.add('d-none');
            if (custRenewLowBalAlert) custRenewLowBalAlert.classList.add('d-none');
            if (custRenewSubmitBtn) {
                custRenewSubmitBtn.disabled = true;
                custRenewSubmitBtn.className = 'btn btn-primary rounded-pill px-4 fw-semibold';
                custRenewSubmitBtn.textContent = @js(__('Perpanjang Sekarang'));
            }
        }

        document.querySelectorAll('.btn-cust-renew-preset').forEach(function (b) {
            b.classList.toggle('active', parseInt(b.dataset.days, 10) === days);
        });
    }

    async function applyRenewCoupon(silentOnEmpty = false) {
        if (!custRenewAccountId || !custRenewCouponInput) return;
        const code = custRenewCouponInput.value.trim().toUpperCase();
        custRenewCouponInput.value = code;
        if (!code) {
            if (!silentOnEmpty) resetRenewCoupon(false);
            return;
        }
        const days = Math.max(1, parseInt(custRenewDays?.value || '30', 10) || 30);

        const origBtnHtml = btnApplyRenewCoupon?.innerHTML;
        if (btnApplyRenewCoupon) {
            btnApplyRenewCoupon.disabled = true;
            btnApplyRenewCoupon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }
        try {
            const res = await fetch(vpnValidateCouponUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    mode: 'renew',
                    coupon_code: code,
                    account_id: custRenewAccountId,
                    days: days,
                }),
            });
            const data = await res.json();
            if (data.valid) {
                renewCouponState = { code: data.code || code, discount: parseInt(data.discount || '0', 10) || 0 };
                if (custRenewCouponHidden) custRenewCouponHidden.value = renewCouponState.code;
                btnClearRenewCoupon?.classList.remove('d-none');
                setRenewCouponFeedback(data.message || @js(__('Kupon berhasil diterapkan.')), 'success');
                if (parseInt(data.final_price || '0', 10) <= custWalletBalance && custRenewPayWallet) {
                    custRenewPayWallet.checked = true;
                }
                updateCustRenewPreview(false);
            } else {
                renewCouponState = { code: '', discount: 0 };
                if (custRenewCouponHidden) custRenewCouponHidden.value = '';
                btnClearRenewCoupon?.classList.remove('d-none');
                setRenewCouponFeedback(data.message || @js(__('Kupon tidak valid.')), 'danger');
                updateCustRenewPreview(false);
            }
        } catch (e) {
            setRenewCouponFeedback(@js(__('Gagal memvalidasi kupon. Coba lagi.')), 'danger');
        } finally {
            if (btnApplyRenewCoupon) {
                btnApplyRenewCoupon.disabled = false;
                btnApplyRenewCoupon.innerHTML = origBtnHtml;
            }
        }
    }

    btnApplyRenewCoupon?.addEventListener('click', () => applyRenewCoupon(false));
    btnClearRenewCoupon?.addEventListener('click', () => resetRenewCoupon(true));
    custRenewCouponInput?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyRenewCoupon(false);
        }
    });
    document.getElementById('customerRenewForm')?.addEventListener('submit', function () {
        if (custRenewCouponHidden && custRenewCouponInput && !custRenewCouponHidden.value && custRenewCouponInput.value.trim()) {
            custRenewCouponHidden.value = custRenewCouponInput.value.trim().toUpperCase();
        }
    });

    custRenewPayWallet?.addEventListener('change', () => updateCustRenewPreview(false));
    custRenewPayQris?.addEventListener('change', () => updateCustRenewPreview(false));
    custRenewDays?.addEventListener('input', () => updateCustRenewPreview(true));
    document.querySelectorAll('.btn-cust-renew-preset').forEach(function (b) {
        b.addEventListener('click', function () {
            if (custRenewDays) {
                custRenewDays.value = this.dataset.days;
                updateCustRenewPreview(true);
            }
        });
    });

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-renew-my-vpn') : null;
        if (!btn) return;
        document.getElementById('customerRenewForm').action = btn.dataset.action;
        document.getElementById('custRenewUsername').value = btn.dataset.username || '';
        custRenewAccountId = parseInt(btn.dataset.accountId || '0', 10) || null;
        custRenewBaseExpiry = btn.dataset.expiredIso ? new Date(btn.dataset.expiredIso) : null;
        custRenewBasePrice = parseInt(btn.dataset.basePrice || '0', 10) || 0;
        custRenewBaseDays = Math.max(1, parseInt(btn.dataset.baseDays || '30', 10) || 30);
        if (custRenewDays) custRenewDays.value = 30;
        if (custRenewPayWallet) custRenewPayWallet.checked = true;
        resetRenewCoupon(true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('customerRenewVpnModal')).show();
    });

    // Auto-open Renew modal when arriving from Telegram "Renew Sekarang" or Website Notification Hub (?renew=<id>)
    const autoRenewId = @json($autoRenewAccountId ?? null);
    if (autoRenewId) {
        const targetRenewBtn = document.querySelector(`.btn-renew-my-vpn[data-account-id="${autoRenewId}"]`);
        if (targetRenewBtn) {
            setTimeout(() => targetRenewBtn.click(), 220);
        }
    }

    // 3. Config & QR Viewer with Lazy Auto-Fetch + Live Preset SNI Switcher
    let currentMyConfigUrl = '';
    let activeMyConfigState = null;
    const myConfigModalEl = document.getElementById('myVpnConfigModal');
    const myConfigLoadingEl = document.getElementById('myVpnConfigLoading');
    const myConfigContentEl = document.getElementById('myVpnConfigContent');
    const myConfigSniWrap = document.getElementById('myVpnConfigSniWrap');
    const myConfigSniSelect = document.getElementById('myVpnConfigSniSelect');

    function encodeB64Utf8(str) {
        try { return btoa(unescape(encodeURIComponent(str))); } catch (e) { return btoa(str); }
    }

    const myVpnSniPresetsMap = @js(\App\Support\VpnSniPresets::jsMap());

    function buildMyXrayLinksForSni(protocol, domain, uuid, username, sniMode) {
        if (!domain || !uuid || !protocol || protocol === 'ssh') return null;
        let addr = domain, host = domain, sni = domain, label = username;
        const preset = myVpnSniPresetsMap[String(sniMode)] || myVpnSniPresetsMap['3'];
        if (preset && preset.type === 'wildcard' && preset.host) {
            addr = preset.host;
            host = preset.host + '.' + domain;
            sni = host;
            label = username + (preset.tag ? ' (' + preset.tag + ')' : '');
        } else if (preset && preset.type === 'sni_only' && preset.host) {
            sni = preset.host;
            label = username + (preset.tag ? ' (' + preset.tag + ')' : '');
        }
        const encLabel = encodeURIComponent(label);
        if (protocol === 'vmess') {
            const tlsObj = { v: '2', ps: label, add: addr, port: '443', id: uuid, aid: '0', net: 'ws', path: '/vmess', type: 'none', host: host, tls: 'tls', sni: sni, allowInsecure: true };
            const ntlsObj = { v: '2', ps: label, add: addr, port: '80', id: uuid, aid: '0', net: 'ws', path: '/vmess', type: 'none', host: host, tls: 'none' };
            const grpcObj = { v: '2', ps: label + ' gRPC', add: addr, port: '443', id: uuid, aid: '0', net: 'grpc', path: 'vmess-grpc', type: 'none', host: host, tls: 'tls', sni: sni };
            return {
                tls: 'vmess://' + encodeB64Utf8(JSON.stringify(tlsObj)),
                ntls: 'vmess://' + encodeB64Utf8(JSON.stringify(ntlsObj)),
                grpc: 'vmess://' + encodeB64Utf8(JSON.stringify(grpcObj)),
            };
        }
        if (protocol === 'vless') {
            return {
                tls: `vless://${uuid}@${addr}:443?path=/vless&security=tls&encryption=none&type=ws&host=${host}&sni=${sni}#${encLabel}`,
                ntls: `vless://${uuid}@${addr}:80?path=/vless&encryption=none&type=ws&host=${host}#${encLabel}`,
                grpc: `vless://${uuid}@${addr}:443?mode=gun&security=tls&encryption=none&type=grpc&serviceName=vless-grpc&sni=${sni}#${encLabel}`,
            };
        }
        if (protocol === 'trojan') {
            return {
                tls: `trojan://${uuid}@${addr}:443?path=/trojan-ws&security=tls&type=ws&host=${host}&sni=${sni}#${encLabel}`,
                grpc: `trojan://${uuid}@${addr}:443?mode=gun&security=tls&type=grpc&serviceName=trojan-grpc&sni=${sni}#${encLabel}`,
            };
        }
        if (protocol === 'shadowsocks') {
            const ssCred = btoa('aes-128-gcm:' + uuid);
            return {
                tls: `ss://${ssCred}@${addr}:443?path=/ss-ws&security=tls&host=${host}&type=ws&sni=${sni}#${encLabel}`,
                grpc: `ss://${ssCred}@${addr}:443?mode=gun&security=tls&type=grpc&serviceName=ss-grpc&sni=${sni}#${encLabel}`,
            };
        }
        return null;
    }

    function formatMyXrayTextForSni(payload, links, sniMode) {
        const protoUpper = String(payload.protocol || '').toUpperCase();
        const quotaText = (Number(payload.quota_gb || 0) > 0) ? (payload.quota_gb + ' GB') : 'Unlimited';
        const presetName = (myVpnSniPresetsMap[String(sniMode)] && myVpnSniPresetsMap[String(sniMode)].short_label) || 'Default SNI';
        const lines = [
            `=== ${protoUpper} ACCOUNT ===`,
            `Username : ${payload.username || '-'}`,
            `Domain   : ${payload.domain || '-'}`,
            `UUID     : ${payload.uuid || '-'}`,
            `Preset   : ${presetName}`,
            `Quota    : ${quotaText}`,
            `IP Limit : ${Math.max(1, Number(payload.ip_limit || 1))} IP`,
            `Expired  : ${payload.expired_at || '-'}`,
        ];
        if (links.tls) lines.push('', 'Link TLS (443):', links.tls);
        if (links.ntls) lines.push('', 'Link Non-TLS (80):', links.ntls);
        if (links.grpc) lines.push('', 'Link gRPC (443):', links.grpc);
        return lines.join('\n');
    }

    function parseMySshDetails(payload, fullText) {
        const text = String(fullText || '');
        const matchLine = (label) => {
            const re = new RegExp('^\\s*' + label + '\\s*:\\s*(.+)$', 'im');
            const m = text.match(re);
            return m ? m[1].trim() : '';
        };
        const sshInfo = (payload && payload.ssh_info && typeof payload.ssh_info === 'object') ? payload.ssh_info : {};
        const portsObj = (sshInfo.ports && typeof sshInfo.ports === 'object')
            ? sshInfo.ports
            : ((payload && payload.ports && typeof payload.ports === 'object') ? payload.ports : {});

        let wsPayload = sshInfo.ws_payload || '';
        if (!wsPayload) {
            const pm = text.match(/Payload\s+WS\s*:\s*\r?\n([^\r\n]+)/i);
            if (pm) wsPayload = pm[1].trim();
        }
        const host = sshInfo.host || (payload && payload.domain) || matchLine('Host') || '-';
        if (!wsPayload && host && host !== '-') {
            wsPayload = `GET / HTTP/1.1[crlf]Host: ${host}[crlf]Upgrade: websocket[crlf][crlf]`;
        }

        const slowDnsObj = (sshInfo.slowdns && typeof sshInfo.slowdns === 'object') ? sshInfo.slowdns : {};
        const slowDnsNs = String(slowDnsObj.ns_domain || matchLine('SlowDNS\\s+NS') || '').trim();
        const slowDnsNsHc = String(slowDnsObj.ns_hc_domain || matchLine('SlowDNS\\s+NS\\s+HC') || '').trim();
        const slowDnsPub = String(slowDnsObj.public_key || matchLine('SlowDNS\\s+PubKey') || '').trim();
        const slowDnsPorts = String(slowDnsObj.ports || portsObj.slowdns || matchLine('SlowDNS\\s+Port') || '53, 5300').trim();
        const hasSlowDns = Boolean(slowDnsNs && slowDnsPub);

        const ports = [
            { label: 'OpenSSH', val: String(portsObj.openssh ?? (matchLine('OpenSSH') || '22')) },
            { label: 'WS TLS', val: String(portsObj.ws_tls ?? (matchLine('WS\\s+TLS') || '443')) },
            { label: 'WS Non-TLS', val: String(portsObj.ws_ntls ?? (matchLine('WS\\s+NTLS') || '80')) },
            { label: 'Dropbear', val: String(portsObj.dropbear ?? (matchLine('Dropbear') || '109, 143')) },
            { label: 'UDP Custom', val: String(portsObj.udp_custom ?? (matchLine('UDP') || '1-65535')) },
        ];
        if (hasSlowDns) {
            ports.push({ label: 'SlowDNS', val: slowDnsPorts });
        }

        return {
            host,
            username: sshInfo.username || (payload && payload.username) || matchLine('Username') || '-',
            password: sshInfo.password || matchLine('Password') || '',
            ipLimit: (payload && payload.ip_limit) ? (payload.ip_limit + ' IP') : (matchLine('IP\\s+Limit') || ''),
            expiredAt: (payload && payload.expired_at) || matchLine('Expired') || '',
            ports,
            slowDns: hasSlowDns ? { nsDomain: slowDnsNs, nsHcDomain: slowDnsNsHc, publicKey: slowDnsPub, ports: slowDnsPorts } : null,
            wsPayload,
        };
    }

    function renderMySshStructuredCard(container, payload, fullText) {
        const d = parseMySshDetails(payload, fullText);
        const hcTls = d.password ? `${d.host}:443@${d.username}:${d.password}` : `${d.host}:443@${d.username}`;
        const hcNtls = d.password ? `${d.host}:80@${d.username}:${d.password}` : `${d.host}:80@${d.username}`;

        const metaBadges = [];
        metaBadges.push('<span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1"><i class="fas fa-terminal me-1"></i>SSH</span>');
        if (d.slowDns) metaBadges.push('<span class="badge bg-info-subtle text-info rounded-pill px-2.5 py-1"><i class="fas fa-satellite-dish me-1"></i>SlowDNS</span>');
        if (d.ipLimit) metaBadges.push(`<span class="badge bg-secondary-subtle text-body rounded-pill px-2.5 py-1"><i class="fas fa-laptop me-1"></i>${escHtml(d.ipLimit)}</span>`);
        if (d.expiredAt) metaBadges.push(`<span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1"><i class="fas fa-calendar-check me-1"></i>Exp: ${escHtml(d.expiredAt)}</span>`);

        const credRow = (label, value, isPass = false) => `
            <div class="d-flex align-items-center justify-content-between gap-2 py-2 px-3 border-bottom my-ssh-cred-row">
                <div class="min-w-0 flex-grow-1">
                    <div class="text-muted" style="font-size: 0.7rem;">${escHtml(label)}</div>
                    <div class="font-monospace fw-semibold text-body small text-break ${isPass ? 'my-ssh-pass-val' : ''}" data-raw="${escHtml(value)}" data-masked="${isPass ? '1' : '0'}">${isPass ? '••••••••' : escHtml(value)}</div>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    ${isPass ? '<button type="button" class="btn btn-sm btn-light border rounded-pill px-2 btn-my-ssh-toggle-pass" title="{{ __("Tampilkan/Sembunyikan") }}"><i class="fas fa-eye"></i></button>' : ''}
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 btn-my-ssh-copy-val" data-copy="${escHtml(value)}" title="{{ __("Salin") }}"><i class="fas fa-copy"></i></button>
                </div>
            </div>
        `;

        container.innerHTML = `
            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-2.5">${metaBadges.join('')}</div>
            <div class="rounded-4 border overflow-hidden mb-3" style="background: var(--surface-container-low);">
                ${credRow('{{ __("Host / Domain") }}', d.host)}
                ${credRow('{{ __("Username") }}', d.username)}
                ${d.password ? credRow('{{ __("Password") }}', d.password, true) : ''}
                ${credRow('{{ __("Format Cepat (WS TLS 443)") }}', hcTls)}
                ${credRow('{{ __("Format Cepat (WS Non-TLS 80)") }}', hcNtls)}
            </div>
            <div class="mb-3">
                <div class="small fw-bold text-muted mb-1.5"><i class="fas fa-plug text-primary me-1"></i>{{ __("Port Layanan") }}</div>
                <div class="row g-1.5">
                    ${d.ports.map(p => `
                        <div class="col-6 col-sm-4">
                            <div class="p-2 rounded-3 border d-flex align-items-center justify-content-between gap-1" style="background: var(--surface-container-lowest);">
                                <span class="text-muted" style="font-size: 0.72rem;">${escHtml(p.label)}</span>
                                <span class="font-monospace fw-bold text-body" style="font-size: 0.78rem;">${escHtml(p.val)}</span>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
            ${d.slowDns ? `
            <div class="rounded-4 border overflow-hidden mb-3" style="background: var(--surface-container-low);">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 border-bottom" style="background: var(--surface-container-lowest);">
                    <span class="small fw-bold text-primary"><i class="fas fa-satellite-dish me-1"></i>${d.slowDns.nsHcDomain ? '{{ __("Konfigurasi SlowDNS (DNSTT + HC v8)") }}' : '{{ __("Konfigurasi SlowDNS (DNSTT)") }}'}</span>
                    <div class="d-flex align-items-center gap-1">
                        ${d.slowDns.nsHcDomain ? '<span class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">DNSTT + HC</span>' : ''}
                        <span class="badge bg-info-subtle text-info rounded-pill px-2 py-0.5 font-monospace" style="font-size: 0.7rem;">UDP ${escHtml(d.slowDns.ports)}</span>
                    </div>
                </div>
                ${credRow(d.slowDns.nsHcDomain ? '{{ __("NS Domain (HTTP Injector / DNSTT)") }}' : '{{ __("SlowDNS (NS Domain)") }}', d.slowDns.nsDomain)}
                ${d.slowDns.nsHcDomain ? credRow('{{ __("NS HC (HTTP Custom v8)") }}', d.slowDns.nsHcDomain) : ''}
                ${credRow(d.slowDns.nsHcDomain ? '{{ __("Public Key (Bersama)") }}' : '{{ __("SlowDNS Public Key") }}', d.slowDns.publicKey)}
                <div class="py-2 px-3 text-muted" style="font-size: 0.72rem; line-height: 1.45; background: var(--surface-container-lowest);">
                    <i class="fas fa-circle-info text-primary me-1"></i><strong>{{ __("Panduan Klien:") }}</strong> ${d.slowDns.nsHcDomain
                        ? '{{ __("Gunakan NS Domain untuk HTTP Injector, Dark Tunnel, atau NPV Tunnel (Mode DNSTT → SSH), atau gunakan NS HC untuk HTTP Custom v8 (Mode SlowDNS Automatic/TXT, Resolver DoH / DNS Operator) dengan Public Key yang sama.") }}'
                        : '{{ __("Gunakan HTTP Injector, Dark Tunnel, atau NPV Tunnel (Mode DNSTT → SSH, Resolver Google/Cloudflare DoH atau DNS Operator). Untuk HTTP Custom v8, gunakan SSH WS (443/80), V2Ray, atau UDP Custom.") }}'}
                </div>
            </div>` : ''}
            ${d.wsPayload ? `
            <div class="p-2.5 rounded-4 border" style="background: var(--surface-container-low);">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5">
                    <span class="small fw-bold text-muted"><i class="fas fa-bolt text-warning me-1"></i>{{ __("Payload WebSocket (WS)") }}</span>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-0.5 small fw-semibold btn-my-ssh-copy-val" data-copy="${escHtml(d.wsPayload)}">
                        <i class="fas fa-copy me-1"></i>{{ __("Salin Payload") }}
                    </button>
                </div>
                <div class="font-monospace small p-2 rounded-3 bg-body-tertiary border text-break" style="font-size: 0.76rem; line-height: 1.45;">${escHtml(d.wsPayload)}</div>
            </div>` : ''}
        `;

        container.querySelectorAll('.my-ssh-cred-row:last-child').forEach(r => r.classList.remove('border-bottom'));

        container.querySelectorAll('.btn-my-ssh-copy-val').forEach(btn => {
            btn.addEventListener('click', function () {
                navigator.clipboard?.writeText(this.dataset.copy || '');
                const orig = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check text-success"></i>';
                setTimeout(() => { this.innerHTML = orig; }, 1400);
            });
        });

        container.querySelectorAll('.btn-my-ssh-toggle-pass').forEach(btn => {
            btn.addEventListener('click', function () {
                const row = this.closest('.my-ssh-cred-row');
                const valEl = row?.querySelector('.my-ssh-pass-val');
                if (!valEl) return;
                const masked = valEl.dataset.masked === '1';
                valEl.textContent = masked ? (valEl.dataset.raw || '') : '••••••••';
                valEl.dataset.masked = masked ? '0' : '1';
                this.innerHTML = masked ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            });
        });
    }

    const myRawTextarea = document.getElementById('myVpnFullText');
    const btnToggleMyRaw = document.getElementById('btnToggleMyVpnRawText');
    btnToggleMyRaw?.addEventListener('click', function () {
        if (!myRawTextarea) return;
        const hidden = myRawTextarea.classList.toggle('d-none');
        this.querySelector('span').textContent = hidden ? '{{ __("Lihat Teks Mentah") }}' : '{{ __("Sembunyikan Teks Mentah") }}';
    });

    function renderMyVpnConfig(title, payload, fullText, overrideSni = null) {
        document.getElementById('myVpnConfigTitle').textContent = title || 'VPN Config';
        activeMyConfigState = { title, payload, fullText };

        let linksObj = (payload && payload.links && typeof payload.links === 'object') ? payload.links : null;
        let textToShow = fullText || '';

        const isSsh = !!(
            (payload && String(payload.protocol || '').toLowerCase() === 'ssh') ||
            (payload && payload.ssh_info) ||
            /^SSH\b/i.test(String(title || '')) ||
            /===\s*SSH ACCOUNT\s*===/i.test(textToShow)
        );

        const canSwitchSni = !!(payload && payload.protocol && payload.protocol !== 'ssh' && payload.domain && payload.uuid);
        if (myConfigSniWrap && myConfigSniSelect) {
            myConfigSniWrap.classList.toggle('d-none', !canSwitchSni);
            if (canSwitchSni) {
                const chosenSni = overrideSni || String(payload.sni_mode || '3');
                myConfigSniSelect.value = Object.prototype.hasOwnProperty.call(myVpnSniPresetsMap, chosenSni) ? chosenSni : '3';
                if (overrideSni !== null) {
                    const regenerated = buildMyXrayLinksForSni(String(payload.protocol).toLowerCase(), payload.domain, payload.uuid, payload.username || '', myConfigSniSelect.value);
                    if (regenerated) {
                        linksObj = regenerated;
                        textToShow = formatMyXrayTextForSni(payload, regenerated, myConfigSniSelect.value);
                    }
                }
            }
        }

        document.getElementById('myVpnFullText').value = textToShow;

        const sshWrap = document.getElementById('myVpnSshStructured');
        const linksWrap = document.getElementById('myVpnLinksWrap');
        const qrWrap = document.getElementById('myVpnQrWrap');
        const qrCanvas = document.getElementById('myVpnQrCanvas');
        linksWrap.innerHTML = '';

        if (isSsh && sshWrap) {
            qrWrap.classList.add('d-none');
            linksWrap.classList.add('d-none');
            sshWrap.classList.remove('d-none');
            renderMySshStructuredCard(sshWrap, payload, textToShow);
            if (myRawTextarea) myRawTextarea.classList.add('d-none');
            if (btnToggleMyRaw) {
                btnToggleMyRaw.classList.remove('d-none');
                btnToggleMyRaw.querySelector('span').textContent = '{{ __("Lihat Teks Mentah") }}';
            }
            return;
        }

        if (sshWrap) {
            sshWrap.classList.add('d-none');
            sshWrap.innerHTML = '';
        }
        linksWrap.classList.remove('d-none');
        if (myRawTextarea) myRawTextarea.classList.remove('d-none');
        if (btnToggleMyRaw) btnToggleMyRaw.classList.add('d-none');

        let primaryLink = '';
        if (linksObj && typeof linksObj === 'object') {
            Object.entries(linksObj).filter(([, v]) => !!v).forEach(([key, val]) => {
                if (!primaryLink) primaryLink = val;
                const row = document.createElement('div');
                row.className = 'd-flex align-items-center gap-2 p-2 rounded-3 border';
                row.innerHTML = `
                    <span class="badge bg-primary-subtle text-primary text-uppercase">${escHtml(key)}</span>
                    <input type="text" class="form-control form-control-sm font-monospace border-0 bg-transparent p-0" value="${escHtml(val)}" readonly>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 flex-shrink-0"><i class="fas fa-copy"></i></button>
                `;
                row.querySelector('button').addEventListener('click', function () {
                    navigator.clipboard?.writeText(val);
                    this.innerHTML = '<i class="fas fa-check text-success"></i>';
                    setTimeout(() => { this.innerHTML = '<i class="fas fa-copy"></i>'; }, 1500);
                });
                linksWrap.appendChild(row);
            });
        }

        if (primaryLink && typeof window.renderLocalQrToCanvas === 'function') {
            qrWrap.classList.remove('d-none');
            window.renderLocalQrToCanvas(qrCanvas, primaryLink, 210);
        } else {
            qrWrap.classList.add('d-none');
        }
    }

    myConfigSniSelect?.addEventListener('change', function () {
        if (!activeMyConfigState || !activeMyConfigState.payload) return;
        renderMyVpnConfig(activeMyConfigState.title, activeMyConfigState.payload, activeMyConfigState.fullText, this.value);
    });

    const mySubUrlWrap = document.getElementById('myVpnSubUrlWrap');
    const mySubUrlInput = document.getElementById('myVpnSubUrlInput');
    const btnCopyMySubUrl = document.getElementById('btnCopyMyVpnSubUrl');
    let currentMySubUrl = '';

    btnCopyMySubUrl?.addEventListener('click', function () {
        const val = mySubUrlInput?.value || '';
        if (!val) return;
        navigator.clipboard?.writeText(val);
        const orig = this.innerHTML;
        this.innerHTML = '<i class="fas fa-check me-1"></i>{{ __("Tersalin!") }}';
        setTimeout(() => { this.innerHTML = orig; }, 1600);
    });

    document.addEventListener('click', function (ev) {
        const copySubBtn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-copy-vpn-sub') : null;
        if (copySubBtn) {
            const subUrl = copySubBtn.dataset.subUrl || '';
            if (!subUrl) return;
            navigator.clipboard?.writeText(subUrl);
            const span = copySubBtn.querySelector('span');
            if (span) {
                const origText = span.textContent;
                span.textContent = '{{ __("Link Subscription Tersalin!") }}';
                setTimeout(() => { span.textContent = origText; }, 1600);
            }
            return;
        }

        const cfgBtn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-direct-my-vpn-config') : null;
        if (cfgBtn) {
            let parsedPayload = null;
            try { parsedPayload = JSON.parse(cfgBtn.dataset.payload || 'null'); } catch (e) {}
            openMyVpnConfig(cfgBtn.dataset.title || 'VPN Config', parsedPayload, cfgBtn.dataset.text || '', cfgBtn.dataset.configUrl || '', false, cfgBtn.dataset.subUrl || '');
        }
    });

    async function openMyVpnConfig(title, payload, fullText, configUrl, forceRefresh = false, subUrl = null) {
        currentMyConfigUrl = configUrl || '';
        if (subUrl !== null) {
            currentMySubUrl = subUrl || '';
        }
        if (mySubUrlWrap && mySubUrlInput) {
            if (currentMySubUrl) {
                mySubUrlInput.value = currentMySubUrl;
                mySubUrlWrap.classList.remove('d-none');
            } else {
                mySubUrlInput.value = '';
                mySubUrlWrap.classList.add('d-none');
            }
        }
        document.getElementById('myVpnConfigTitle').textContent = title || 'VPN Config';
        const needsFetch = forceRefresh || (!payload && (!fullText || !fullText.trim()));

        bootstrap.Modal.getOrCreateInstance(myConfigModalEl).show();

        if (!needsFetch) {
            myConfigLoadingEl.classList.add('d-none');
            myConfigContentEl.classList.remove('d-none');
            renderMyVpnConfig(title, payload, fullText);
            return;
        }

        if (!currentMyConfigUrl) {
            myConfigLoadingEl.classList.add('d-none');
            myConfigContentEl.classList.remove('d-none');
            renderMyVpnConfig(title, payload, fullText || '{{ __("Konfigurasi belum tersedia.") }}');
            return;
        }

        myConfigLoadingEl.classList.remove('d-none');
        myConfigContentEl.classList.add('d-none');
        try {
            const url = currentMyConfigUrl + (forceRefresh ? '?refresh=1' : '');
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            myConfigLoadingEl.classList.add('d-none');
            myConfigContentEl.classList.remove('d-none');
            renderMyVpnConfig(data.title || title, data.config_payload || null, data.config_link || data.message || '');
        } catch (e) {
            myConfigLoadingEl.classList.add('d-none');
            myConfigContentEl.classList.remove('d-none');
            renderMyVpnConfig(title, null, '{{ __("Gagal menarik detail konfigurasi dari server VPN.") }}');
        }
    }

    document.getElementById('btnRefreshMyVpnConfig')?.addEventListener('click', function () {
        if (!currentMyConfigUrl) return;
        openMyVpnConfig(document.getElementById('myVpnConfigTitle').textContent, null, '', currentMyConfigUrl, true);
    });

    document.getElementById('btnCopyMyVpnFull')?.addEventListener('click', function () {
        navigator.clipboard?.writeText(document.getElementById('myVpnFullText').value);
        const orig = this.innerHTML;
        this.innerHTML = '<i class="fas fa-check text-success me-1"></i>{{ __("Tersalin!") }}';
        setTimeout(() => { this.innerHTML = orig; }, 1500);
    });

    // 4. Customer Action Sheet Modal (Hamburger Button)
    const mySheetModalEl = document.getElementById('myVpnActionSheetModal');
    let myActiveSheet = null;

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-my-vpn-sheet') : null;
        if (!btn) return;
        let parsedPayload = null;
        try { parsedPayload = JSON.parse(btn.dataset.payload || 'null'); } catch (e) {}

        myActiveSheet = {
            username: btn.dataset.username || '',
            protocol: btn.dataset.protocol || '',
            server: btn.dataset.server || '',
            status: btn.dataset.status || '',
            statusLabel: btn.dataset.statusLabel || '',
            configUrl: btn.dataset.configUrl || '',
            devicesUrl: btn.dataset.devicesUrl || '',
            subUrl: btn.dataset.subUrl || '',
            payload: parsedPayload,
            text: btn.dataset.text || '',
            suspendUrl: btn.dataset.suspendUrl || '',
            unsuspendUrl: btn.dataset.unsuspendUrl || '',
            syncUrl: btn.dataset.syncUrl || '',
            deleteUrl: btn.dataset.deleteUrl || '',
            };

            document.getElementById('mySheetVpnUser').textContent = myActiveSheet.username;
            document.getElementById('mySheetVpnProto').textContent = myActiveSheet.protocol;
            document.getElementById('mySheetVpnMeta').textContent = myActiveSheet.server + ' • ' + myActiveSheet.statusLabel;

            const isSuspended = myActiveSheet.status === 'suspended';
            const fSusp = document.getElementById('mySheetFormSuspend');
            const fUnsusp = document.getElementById('mySheetFormUnsuspend');
            fSusp.classList.toggle('d-none', isSuspended);
            fSusp.action = myActiveSheet.suspendUrl;
            fUnsusp.classList.toggle('d-none', !isSuspended);
            fUnsusp.action = myActiveSheet.unsuspendUrl;

            document.getElementById('mySheetFormSync').action = myActiveSheet.syncUrl;
            document.getElementById('mySheetFormDelete').action = myActiveSheet.deleteUrl;

            const btnSheetSub = document.getElementById('mySheetBtnCopySub');
            if (btnSheetSub) {
                btnSheetSub.classList.toggle('d-none', !myActiveSheet.subUrl);
            }

            bootstrap.Modal.getOrCreateInstance(mySheetModalEl).show();
    });

    document.getElementById('mySheetBtnCopySub')?.addEventListener('click', function () {
        if (!myActiveSheet || !myActiveSheet.subUrl) return;
        navigator.clipboard?.writeText(myActiveSheet.subUrl);
        const titleEl = this.querySelector('.m3-sheet-action-title');
        if (titleEl) {
            const orig = titleEl.textContent;
            titleEl.textContent = '{{ __("Link Subscription Tersalin!") }}';
            setTimeout(() => { titleEl.textContent = orig; }, 1600);
        }
    });

    document.getElementById('mySheetBtnConfig')?.addEventListener('click', function () {
        if (!myActiveSheet) return;
        bootstrap.Modal.getOrCreateInstance(mySheetModalEl).hide();
        openMyVpnConfig(
            myActiveSheet.protocol + ' — ' + myActiveSheet.username,
            myActiveSheet.payload,
            myActiveSheet.text,
            myActiveSheet.configUrl,
            false,
            myActiveSheet.subUrl || ''
        );
    });

    // 5. Customer VPN Device Login & Suspension Evidence Modal
    const myDevLogModalEl = document.getElementById('myVpnDeviceLogModal');
    let myActiveDevLog = {
        url: '',
        windowMinutes: 1440,
        chatUrl: '',
        lastSummaryText: '',
    };

    function formatWindowLabel(mins) {
        if (mins <= 5) return '5 {{ __("Menit Terakhir") }}';
        if (mins <= 60) return '1 {{ __("Jam Terakhir") }}';
        return '24 {{ __("Jam Terakhir") }}';
    }

    async function loadMyVpnDeviceLogs(url, windowMinutes, forceRefresh) {
        if (!url || !myDevLogModalEl) return;
        myActiveDevLog.url = url;
        myActiveDevLog.windowMinutes = windowMinutes || 60;

        document.querySelectorAll('.btn-my-devlog-window').forEach(b => {
            const isActive = parseInt(b.dataset.window, 10) === myActiveDevLog.windowMinutes;
            b.classList.toggle('active', isActive);
            b.classList.toggle('btn-primary', isActive);
            b.classList.toggle('btn-light', !isActive);
            b.classList.toggle('border', !isActive);
            b.classList.toggle('text-body', !isActive);
        });

        const loadingEl = document.getElementById('myDevLogLoading');
        const errEl = document.getElementById('myDevLogError');
        const contentEl = document.getElementById('myDevLogContent');
        const copyBtn = document.getElementById('btnCopyMyDevLogSummary');
        loadingEl.classList.remove('d-none');
        errEl.classList.add('d-none');
        contentEl.classList.add('d-none');
        if (copyBtn) copyBtn.classList.add('d-none');

        try {
            const qs = '?window_minutes=' + encodeURIComponent(myActiveDevLog.windowMinutes) + (forceRefresh ? '&refresh=1' : '');
            const res = await fetch(url + qs, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await res.json();
            loadingEl.classList.add('d-none');

            if (!res.ok || !json.success) {
                errEl.textContent = json.message || '{{ __("Gagal mengambil bukti login perangkat dari server VPN.") }}';
                errEl.classList.remove('d-none');
                return;
            }

            const acct = json.account || {};
            const data = json.data || {};
            const ipLim = parseInt(data.ip_limit || acct.ip_limit || 1, 10);

            document.getElementById('myDevLogModalTitle').textContent = (acct.is_admin_suspended ? '{{ __("Bukti Login:") }} ' : '{{ __("Aktivitas IP:") }} ') + (acct.username || '-');
            document.getElementById('myDevLogModalSub').textContent = (acct.protocol || '-') + ' • ' + (acct.server || '-') + ' • Limit ' + ipLim + ' IP';

            const iconEl = document.getElementById('myDevLogModalIcon');
            if (iconEl) {
                iconEl.className = 'fas ' + (acct.is_admin_suspended ? 'fa-shield-halved text-danger' : 'fa-satellite-dish text-primary');
            }

            // Suspension summary banner
            const suspBanner = document.getElementById('myDevLogSuspendBanner');
            if (acct.is_admin_suspended) {
                suspBanner.classList.remove('d-none');
                document.getElementById('myDevLogSuspendTitle').textContent = acct.is_system_suspended
                    ? '{{ __("Akun Disuspend Otomatis oleh Sistem") }}'
                    : '{{ __("Akun Disuspend oleh Admin") }}';
                document.getElementById('myDevLogSuspendReason').textContent = acct.suspended_reason || '{{ __("Ditangguhkan karena pelanggaran kebijakan penggunaan.") }}';
                const metaParts = [];
                if (acct.suspended_at) metaParts.push('{{ __("Waktu suspend:") }} ' + acct.suspended_at);
                metaParts.push('{{ __("Batas perangkat:") }} ' + ipLim + ' IP');
                if (acct.is_system_suspended && !acct.is_expired_grace) {
                    metaParts.push('{{ __("Auto-suspend aktif setelah terdeteksi melebihi batas IP 4x berturut-turut.") }}');
                }
                document.getElementById('myDevLogSuspendMeta').textContent = metaParts.join(' • ');
            } else {
                suspBanner.classList.add('d-none');
            }

            // Live unavailable fallback notice
            const unavailEl = document.getElementById('myDevLogUnavailableAlert');
            if (json.live_unavailable) {
                document.getElementById('myDevLogUnavailableText').textContent = json.live_message || '{{ __("Log live dari server VPN sedang tidak dapat dijangkau sementara.") }}';
                unavailEl.classList.remove('d-none');
            } else {
                unavailEl.classList.add('d-none');
            }

            // KPIs
            const onlineCount = parseInt(data.active_device_count || 0, 10);
            const onlineEl = document.getElementById('myDevLogOnlineCount');
            onlineEl.textContent = onlineCount + ' / ' + ipLim;
            onlineEl.className = 'fs-6 fs-md-5 fw-bold m3-tabular-nums ' + (onlineCount > ipLim ? 'text-danger' : 'text-success');

            document.getElementById('myDevLogRecentCount').textContent = String(data.recent_device_count || 0);
            const strikes = parseInt(data.current_strikes || 0, 10);
            const reqStrikes = parseInt(data.required_strikes || 4, 10);
            const strikeEl = document.getElementById('myDevLogStrikeCount');
            strikeEl.textContent = strikes + ' / ' + reqStrikes;
            strikeEl.className = 'fs-6 fs-md-5 fw-bold m3-tabular-nums ' + (strikes > 0 ? 'text-danger' : 'text-muted');

            // Structured violations timeline
            const parsedViolations = Array.isArray(data.parsed_violations) ? data.parsed_violations : [];
            const violWrap = document.getElementById('myDevLogViolationsWrap');
            const violList = document.getElementById('myDevLogViolationsList');
            const violBadge = document.getElementById('myDevLogViolationsBadge');
            const noViolInfo = document.getElementById('myDevLogNoViolationInfo');
            const noViolText = document.getElementById('myDevLogNoViolationText');

            if (parsedViolations.length > 0) {
                violWrap.classList.remove('d-none');
                noViolInfo.classList.add('d-none');
                if (violBadge) violBadge.textContent = String(parsedViolations.length) + ' {{ __("catatan") }}';
                violList.innerHTML = parsedViolations.map(v => {
                    if (!v.is_structured) {
                        return `<div class="p-2.5 rounded-3 border bg-body-tertiary font-monospace small text-break">${escHtml(v.raw || '-')}</div>`;
                    }
                    const ipChips = Array.isArray(v.ips) && v.ips.length > 0
                        ? v.ips.map(item => `
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill font-monospace fw-semibold px-2 py-1" style="font-size: 0.72rem;">
                                <i class="fas fa-desktop me-1 opacity-75"></i>${escHtml(item.ip || '-')}${item.hits !== null && item.hits !== undefined ? ' <span class="opacity-75">(' + escHtml(item.hits) + 'x)</span>' : ''}
                            </span>
                        `).join('')
                        : '<span class="text-muted small">-</span>';

                    const countBadge = (v.detected_ip_count !== null && v.detected_ip_count !== undefined)
                        ? `<span class="badge bg-danger text-white rounded-pill" style="font-size: 0.68rem;">${escHtml(v.detected_ip_count)} / ${escHtml(v.ip_limit || ipLim)} IP</span>`
                        : '';
                    const strikeBadge = (v.strikes !== null && v.strikes !== undefined)
                        ? `<span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" style="font-size: 0.68rem;">Strike ${escHtml(v.strikes)}/${escHtml(reqStrikes)}</span>`
                        : '';
                    const overlapBadge = (v.overlap_seconds !== null && v.overlap_seconds !== undefined && Number(v.overlap_seconds) > 0)
                        ? `<span class="badge bg-info-subtle text-info-emphasis rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-arrows-left-right me-1"></i>{{ __('Aktif Bersamaan:') }} ${escHtml(v.overlap_seconds)} {{ __('dtk') }}</span>`
                        : '';

                    return `
                        <div class="p-2.5 rounded-4 border" style="background: var(--surface-container-low); border-color: rgba(220, 53, 69, 0.25) !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-1.5 mb-2">
                                <span class="font-monospace small fw-semibold text-body">
                                    <i class="far fa-clock text-danger me-1"></i>${escHtml(v.timestamp || '-')}
                                </span>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    ${countBadge}
                                    ${overlapBadge}
                                    ${strikeBadge}
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1.5">${ipChips}</div>
                        </div>
                    `;
                }).join('');
            } else {
                violWrap.classList.add('d-none');
                violList.innerHTML = '';
                if (acct.is_admin_suspended && !json.live_unavailable) {
                    noViolInfo.classList.remove('d-none');
                    noViolText.textContent = acct.is_system_suspended
                        ? '{{ __("Catatan detail pelanggaran lama pada server mungkin sudah terotasi, namun alasan suspend tercatat di atas. Silakan hubungi Admin bila ingin verifikasi lebih lanjut.") }}'
                        : '{{ __("Akun ini ditangguhkan langsung oleh Admin (bukan dari auto-limit IP otomatis). Silakan hubungi Admin melalui Chat untuk klarifikasi.") }}';
                } else {
                    noViolInfo.classList.add('d-none');
                }
            }

            // Loopback hint
            const loopbackHint = document.getElementById('myDevLogLoopbackHint');
            if (loopbackHint) {
                loopbackHint.classList.toggle('d-none', !data.loopback_only);
            }

            // Devices list (Desktop Table + Mobile Cards)
            const windowLabelEl = document.getElementById('myDevLogWindowLabel');
            if (windowLabelEl) windowLabelEl.textContent = formatWindowLabel(myActiveDevLog.windowMinutes);

            const devices = Array.isArray(data.devices) ? data.devices : [];
            const emptyEl = document.getElementById('myDevLogEmpty');
            const emptyTextEl = document.getElementById('myDevLogEmptyText');
            const devicesBody = document.getElementById('myDevLogDevicesBody');
            const tbody = document.getElementById('myDevLogTableBody');
            const mobileList = document.getElementById('myDevLogMobileList');

            if (devices.length === 0) {
                emptyEl.classList.remove('d-none');
                if (emptyTextEl) {
                    emptyTextEl.textContent = acct.is_admin_suspended
                        ? '{{ __("Tidak ada koneksi baru pada rentang waktu ini karena akun sedang ditangguhkan.") }}'
                        : '{{ __("Belum ada aktivitas perangkat tercatat pada rentang waktu ini.") }}';
                }
                if (devicesBody) devicesBody.classList.add('d-none');
                tbody.innerHTML = '';
                if (mobileList) mobileList.innerHTML = '';
            } else {
                emptyEl.classList.add('d-none');
                if (devicesBody) devicesBody.classList.remove('d-none');
                tbody.innerHTML = devices.map(d => `
                    <tr>
                        <td class="ps-3 font-monospace fw-semibold text-body">${escHtml(d.ip || '-')}</td>
                        <td>
                            ${d.is_online
                                ? '<span class="badge bg-success-subtle text-success rounded-pill"><i class="fas fa-circle me-1" style="font-size:0.5rem;"></i>Online</span>'
                                : '<span class="badge bg-secondary-subtle text-secondary rounded-pill">Idle</span>'}
                        </td>
                        <td class="m3-tabular-nums">${escHtml(d.hits || 0)}x</td>
                        <td class="text-muted font-monospace" style="font-size:0.74rem;">${escHtml(d.first_seen || '-')}</td>
                        <td class="pe-3 text-muted font-monospace" style="font-size:0.74rem;">${escHtml(d.last_seen || '-')}</td>
                    </tr>
                `).join('');

                if (mobileList) {
                    mobileList.innerHTML = devices.map(d => `
                        <div class="p-2.5 rounded-4 border" style="background: var(--surface-container-low);">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="font-monospace fw-bold text-body small text-break">${escHtml(d.ip || '-')}</span>
                                ${d.is_online
                                    ? '<span class="badge bg-success-subtle text-success rounded-pill flex-shrink-0"><i class="fas fa-circle me-1" style="font-size:0.45rem;"></i>Online</span>'
                                    : '<span class="badge bg-secondary-subtle text-secondary rounded-pill flex-shrink-0">Idle</span>'}
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-muted" style="font-size: 0.72rem;">
                                <span>{{ __("Aktivitas:") }} <strong class="text-body">${escHtml(d.hits || 0)}x</strong></span>
                                <span class="font-monospace">{{ __("Terakhir:") }} ${escHtml(d.last_seen || '-')}</span>
                            </div>
                        </div>
                    `).join('');
                }
            }

            // Build copyable plain-text summary for customer support chat
            const lines = [
                'Akun VPN: ' + (acct.username || '-') + ' (' + (acct.protocol || '-') + ')',
                'Server: ' + (acct.server || '-') + ' | Limit: ' + ipLim + ' IP',
                'Status: ' + (acct.is_admin_suspended ? (acct.is_system_suspended ? 'Disuspend Sistem' : 'Disuspend Admin') : (acct.status || '-')),
            ];
            if (acct.suspended_reason) lines.push('Alasan: ' + acct.suspended_reason);
            if (acct.suspended_at) lines.push('Waktu Suspend: ' + acct.suspended_at);
            if (parsedViolations.length > 0) {
                lines.push('Bukti Pelanggaran Terbaru:');
                parsedViolations.slice(0, 3).forEach(v => {
                    const ipText = Array.isArray(v.ips) && v.ips.length > 0
                        ? v.ips.map(i => i.ip + (i.hits !== null ? '(' + i.hits + 'x)' : '')).join(', ')
                        : v.raw;
                    lines.push('- [' + (v.timestamp || '-') + '] ' + (v.detected_ip_count ?? '?') + '/' + (v.ip_limit || ipLim) + ' IP: ' + ipText);
                });
            }
            myActiveDevLog.lastSummaryText = lines.join('\n');
            if (copyBtn) copyBtn.classList.remove('d-none');

            contentEl.classList.remove('d-none');
        } catch (e) {
            loadingEl.classList.add('d-none');
            errEl.textContent = '{{ __("Terjadi kesalahan jaringan saat menghubungi server VPN.") }}';
            errEl.classList.remove('d-none');
        }
    }

    function openMyVpnDeviceModal(opts) {
        if (!myDevLogModalEl || !opts.url) return;
        myActiveDevLog.chatUrl = opts.chatUrl || '';
        const chatBtn = document.getElementById('btnMyDevLogChatAdmin');
        if (chatBtn) {
            if (opts.suspended && opts.chatUrl) {
                chatBtn.href = opts.chatUrl;
                chatBtn.classList.remove('d-none');
            } else {
                chatBtn.classList.add('d-none');
            }
        }
        document.getElementById('myDevLogModalTitle').textContent = (opts.suspended ? '{{ __("Bukti Login:") }} ' : '{{ __("Aktivitas IP:") }} ') + (opts.username || '');
        document.getElementById('myDevLogModalSub').textContent = (opts.protocol || '-') + ' • ' + (opts.server || '-');
        bootstrap.Modal.getOrCreateInstance(myDevLogModalEl).show();
        loadMyVpnDeviceLogs(opts.url, opts.defaultWindow || 60, false);
    }

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-my-vpn-devices') : null;
        if (!btn) return;
        openMyVpnDeviceModal({
            url: btn.dataset.url || '',
            username: btn.dataset.username || '',
            protocol: btn.dataset.protocol || '',
            server: btn.dataset.server || '',
            defaultWindow: parseInt(btn.dataset.defaultWindow || '60', 10),
            suspended: btn.dataset.suspended === '1',
            chatUrl: btn.dataset.chatUrl || '',
        });
    });

    document.getElementById('mySheetBtnDevices')?.addEventListener('click', function () {
        if (!myActiveSheet || !myActiveSheet.devicesUrl) return;
        bootstrap.Modal.getOrCreateInstance(mySheetModalEl).hide();
        openMyVpnDeviceModal({
            url: myActiveSheet.devicesUrl,
            username: myActiveSheet.username,
            protocol: myActiveSheet.protocol,
            server: myActiveSheet.server,
            defaultWindow: 60,
            suspended: false,
            chatUrl: '',
        });
    });

    document.querySelectorAll('.btn-my-devlog-window').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!myActiveDevLog.url) return;
            loadMyVpnDeviceLogs(myActiveDevLog.url, parseInt(this.dataset.window || '60', 10), false);
        });
    });

    document.getElementById('btnRefreshMyDevLog')?.addEventListener('click', function () {
        if (!myActiveDevLog.url) return;
        loadMyVpnDeviceLogs(myActiveDevLog.url, myActiveDevLog.windowMinutes, true);
    });

    document.getElementById('btnCopyMyDevLogSummary')?.addEventListener('click', function () {
        if (!myActiveDevLog.lastSummaryText) return;
        navigator.clipboard?.writeText(myActiveDevLog.lastSummaryText);
        const orig = this.innerHTML;
        this.innerHTML = '<i class="fas fa-check text-success me-1"></i>{{ __("Ringkasan Tersalin!") }}';
        setTimeout(() => { this.innerHTML = orig; }, 1600);
    });

    // Deferred Live Traffic Sync for Customer VPN (Instant Blade Shell)
    (function initCustomerVpnDeferredSync() {
        const shouldSync = @json((bool) ($needsLiveSync ?? false));
        if (!shouldSync) return;

        const liveSyncUrl = @json(route('vpn.live-sync'));
        const trafficRange = @json($trafficRange ?? 'all');
        const visibleIds = @json($accounts->pluck('id')->values()->all());
        const pill = document.getElementById('myVpnLiveSyncPill');
        const pillSpinner = document.getElementById('myVpnLiveSyncSpinner');
        const pillIcon = document.getElementById('myVpnLiveSyncIcon');
        const pillText = document.getElementById('myVpnLiveSyncText');

        function setSpinning(active) {
            document.querySelectorAll('.my-vpn-live-spinner').forEach((sp) => sp.classList.toggle('d-none', !active));
            document.querySelectorAll('[data-my-vpn-traffic-row], #myVpnTotalTrafficBytes, #myVpnTotalTrafficSplit').forEach((el) => {
                el.classList.toggle('m3-traffic-syncing', active);
            });
            if (pill) {
                pill.classList.remove('is-loading', 'is-synced', 'is-warn');
                if (active) {
                    pill.classList.add('is-loading');
                    if (pillSpinner) pillSpinner.classList.remove('d-none');
                    if (pillIcon) pillIcon.classList.add('d-none');
                    if (pillText) pillText.textContent = @json(__('Menyinkronkan traffic...'));
                }
            }
        }

        async function runLiveSync(force) {
            if (!window.M3Deferred) return;
            setSpinning(true);
            try {
                const res = await window.M3Deferred.fetchJson('my-vpn-live-sync', liveSyncUrl, {
                    method: 'POST',
                    body: { account_ids: visibleIds, traffic_range: trafficRange, force: force ? 1 : 0 },
                });
                if (!res.ok || !res.data || !res.data.success) throw new Error('Sync failed');
                const data = res.data;

                if (data.traffic_summary) {
                    const tot = document.getElementById('myVpnTotalTrafficBytes');
                    const up = document.getElementById('myVpnTotalTrafficUp');
                    const dn = document.getElementById('myVpnTotalTrafficDown');
                    if (tot && tot.textContent !== data.traffic_summary.total_bytes_fmt) {
                        tot.textContent = data.traffic_summary.total_bytes_fmt;
                        window.M3Deferred.flashUpdated(tot);
                    }
                    if (up) up.textContent = data.traffic_summary.total_uplink_fmt;
                    if (dn) dn.textContent = data.traffic_summary.total_downlink_fmt;
                }

                if (data.per_account) {
                    Object.keys(data.per_account).forEach((accId) => {
                        const row = data.per_account[accId];
                        document.querySelectorAll('[data-my-vpn-up="' + accId + '"]').forEach((el) => {
                            if (el.textContent !== row.uplink_fmt) {
                                el.textContent = row.uplink_fmt;
                                window.M3Deferred.flashUpdated(el.closest('[data-my-vpn-traffic-row]') || el);
                            }
                        });
                        document.querySelectorAll('[data-my-vpn-down="' + accId + '"]').forEach((el) => {
                            if (el.textContent !== row.downlink_fmt) {
                                el.textContent = row.downlink_fmt;
                                window.M3Deferred.flashUpdated(el.closest('[data-my-vpn-traffic-row]') || el);
                            }
                        });
                    });
                }

                setSpinning(false);
                const failed = Array.isArray(data.failed_servers) ? data.failed_servers : [];
                if (pill) {
                    if (pillSpinner) pillSpinner.classList.add('d-none');
                    if (pillIcon) {
                        pillIcon.classList.remove('d-none', 'fa-check-circle', 'fa-triangle-exclamation');
                        pillIcon.classList.add(failed.length > 0 ? 'fa-triangle-exclamation' : 'fa-check-circle');
                    }
                    pill.classList.add(failed.length > 0 ? 'is-warn' : 'is-synced');
                    if (pillText) {
                        pillText.textContent = failed.length > 0
                            ? @json(__('Sebagian server sibuk — klik ulang'))
                            : ('{{ __("Live") }} • ' + (data.synced_at || ''));
                    }
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                setSpinning(false);
                if (pill) {
                    if (pillSpinner) pillSpinner.classList.add('d-none');
                    if (pillIcon) {
                        pillIcon.classList.remove('d-none', 'fa-check-circle');
                        pillIcon.classList.add('fa-triangle-exclamation');
                    }
                    pill.classList.add('is-warn');
                    if (pillText) pillText.textContent = @json(__('Gagal sync — klik ulang'));
                }
            }
        }

        if (pill) pill.addEventListener('click', () => runLiveSync(true));
        window.requestAnimationFrame(() => runLiveSync(false));
    })();
});
</script>
@endpush
@endsection
