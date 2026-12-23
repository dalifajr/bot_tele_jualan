@extends('layouts.app')

@section('title', __('Kelola VPN'))
@section('page_subtitle', __('Manajemen Akun VPN & Koneksi Multi-Server REST API'))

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

    /* === Tab 3: Live Traffic Activity Monitor (Flat Material You / M3) === */
    @media (max-width: 767.98px) {
        #adminVpnMainTabs {
            flex-wrap: nowrap !important;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            justify-content: flex-start !important;
        }
        #adminVpnMainTabs::-webkit-scrollbar { display: none; }
        #adminVpnMainTabs .nav-item { flex: 0 0 auto; }
        #adminVpnMainTabs .nav-link {
            white-space: nowrap;
            min-height: 44px;
            padding-inline: 14px;
            font-size: 0.84rem;
        }
    }
    .m3-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
        background: var(--bs-success);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.55);
        animation: m3LivePulse 2s infinite;
    }
    .m3-live-dot.is-idle {
        background: var(--bs-secondary);
        animation: none;
        opacity: 0.55;
    }
    @keyframes m3LivePulse {
        0% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.5); }
        70% { box-shadow: 0 0 0 6px rgba(25, 135, 84, 0); }
        100% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
    }
    .m3-activity-cat-strip {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 2px;
    }
    .m3-activity-cat-strip::-webkit-scrollbar { display: none; }
    @media (min-width: 992px) {
        .m3-activity-cat-strip { flex-wrap: wrap; overflow-x: visible; }
    }
    .m3-activity-cat-chip {
        appearance: none;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-low, var(--bs-body-bg));
        color: var(--on-surface-variant, var(--bs-secondary-color));
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .m3-activity-cat-chip:hover {
        background: var(--surface-container, var(--bs-tertiary-bg));
        color: var(--on-surface, var(--bs-body-color));
    }
    .m3-activity-cat-chip.is-active {
        background: var(--bs-primary-bg-subtle);
        color: var(--bs-primary-text-emphasis);
        border-color: var(--bs-primary-border-subtle);
    }
    .m3-activity-app-grid {
        display: flex;
        flex-wrap: nowrap;
        gap: 8px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 2px;
    }
    .m3-activity-app-grid::-webkit-scrollbar { display: none; }
    @media (min-width: 768px) {
        .m3-activity-app-grid { flex-wrap: wrap; overflow-x: visible; }
    }
    .m3-activity-app-chip {
        appearance: none;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 14px;
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-low, var(--bs-body-bg));
        color: var(--on-surface, var(--bs-body-color));
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
    }
    .m3-activity-app-chip:hover {
        background: var(--surface-container, var(--bs-tertiary-bg));
    }
    .m3-activity-app-chip:active { transform: scale(0.98); }
    .m3-activity-app-chip.is-active {
        background: var(--bs-primary);
        color: #fff;
        border-color: var(--bs-primary);
    }
    .m3-activity-app-chip.is-active .m3-app-chip-meta {
        background: rgba(255, 255, 255, 0.22);
        color: #fff;
    }
    .m3-app-chip-meta {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 999px;
        background: var(--surface-container-high, var(--bs-tertiary-bg));
        color: var(--on-surface-variant, var(--bs-secondary-color));
    }
    .m3-activity-segmented {
        display: inline-flex;
        padding: 4px;
        border-radius: 999px;
        background: var(--surface-container, var(--bs-tertiary-bg));
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        gap: 4px;
    }
    .m3-activity-seg-btn {
        appearance: none;
        border: none;
        background: transparent;
        color: var(--on-surface-variant, var(--bs-secondary-color));
        font-size: 0.8rem;
        font-weight: 600;
        padding: 7px 14px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .m3-activity-seg-btn.is-active {
        background: var(--surface-container-lowest, var(--bs-body-bg));
        color: var(--bs-primary);
        border: 1px solid var(--outline-variant, var(--bs-border-color));
    }
    .m3-tone-purple {
        background: rgba(111, 66, 193, 0.13) !important;
        color: #6f42c1 !important;
    }
    [data-bs-theme="dark"] .m3-tone-purple {
        background: rgba(169, 132, 245, 0.2) !important;
        color: #d2b6ff !important;
    }
    .m3-tone-dark {
        background: rgba(33, 37, 41, 0.1) !important;
        color: var(--on-surface, var(--bs-body-color)) !important;
    }
    [data-bs-theme="dark"] .m3-tone-dark {
        background: rgba(255, 255, 255, 0.14) !important;
        color: #f1f5f9 !important;
    }
    .m3-activity-host {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.78rem;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    .m3-activity-user-card,
    .m3-activity-stream-card {
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        border-radius: 16px;
        background: var(--surface-container-lowest, var(--bs-body-bg));
        padding: 12px 14px;
    }
</style>
@endpush

@section('content')
@php
    $currentVpnTab = in_array(($activeTab ?? 'accounts'), ['accounts', 'servers', 'activity', 'sni-templates'], true) ? $activeTab : 'accounts';
    $isAccountsTab = $currentVpnTab === 'accounts';
    $isServerTab = $currentVpnTab === 'servers';
    $isActivityTab = $currentVpnTab === 'activity';
    $isSniTab = $currentVpnTab === 'sni-templates';
    $apiServersList = $servers->where('driver', \App\Models\VpnServer::DRIVER_VPNXRAY_API)->values();
    $sniPresetsList = isset($sniPresets) ? collect($sniPresets) : collect(\App\Support\VpnSniPresets::all(true))->values();
    $movableServersCount = $servers->where('is_active', true)->count();
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h4 class="fw-bold text-body mb-0 d-flex align-items-center gap-2">
                <i class="fas fa-network-wired text-primary"></i>
                <span>{{ __('Kelola VPN') }}</span>
            </h4>
            @if($needsLiveSync ?? false)
            <button type="button"
                    id="adminVpnLiveSyncPill"
                    class="m3-sync-pill is-synced"
                    title="{{ __('Klik untuk menyinkronkan ulang traffic & status live dari server VPS') }}">
                <span class="m3-inline-spinner is-xs d-none" id="adminVpnLiveSyncSpinner" aria-hidden="true"></span>
                <i class="fas fa-check-circle" id="adminVpnLiveSyncIcon" aria-hidden="true"></i>
                <span id="adminVpnLiveSyncText">{{ $lastSyncedAt ? __('Live') . ' • ' . $lastSyncedAt : __('Live Sync') }}</span>
            </button>
            @endif
        </div>
        <p class="text-muted small mb-0 mt-1">{{ __('Kelola seluruh akun VPN, tagihan manual, dan koneksi multi-server REST API vpnxray-main dalam satu halaman.') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        {{-- Contextual actions for Accounts Tab --}}
        <div id="vpnHeaderActionsAccounts" class="d-flex flex-wrap gap-2 {{ $isAccountsTab ? '' : 'd-none' }}">
            @if($servers->where('driver', 'vpnxray_api')->isNotEmpty())
            <form action="{{ route('admin.vpn-accounts.sync-traffic') }}" method="POST" class="d-inline m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_sync_traffic" data-bg-title="{{ __('Sinkronisasi Traffic VPN') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5" title="{{ __('Perbarui statistik Upload & Download dari server VPN') }}">
                    <i class="fas fa-chart-line"></i>
                    <span>{{ __('Refresh Traffic') }}</span>
                </button>
            </form>
            <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#syncServerModal">
                <i class="fas fa-rotate"></i>
                <span>{{ __('Sync Panel') }}</span>
            </button>
            @endif
            <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#adminCreateVpnModal">
                <i class="fas fa-plus"></i>
                <span>{{ __('Buat Akun Manual') }}</span>
            </button>
        </div>
        {{-- Contextual actions for Servers Tab --}}
        <div id="vpnHeaderActionsServers" class="d-flex flex-wrap gap-2 {{ $isServerTab ? '' : 'd-none' }}">
            <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addVpnServerModal">
                <i class="fas fa-plus"></i>
                <span>{{ __('Tambah Server') }}</span>
            </button>
        </div>
        {{-- Contextual actions for Live Traffic Activity Tab --}}
        <div id="vpnHeaderActionsActivity" class="d-flex flex-wrap gap-2 {{ $isActivityTab ? '' : 'd-none' }}">
            <button type="button" id="btnActivityAutoRefresh" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-2" aria-pressed="false" title="{{ __('Otomatis perbarui data setiap 10 detik saat tab ini aktif') }}">
                <span class="m3-live-dot is-idle" id="activityAutoDot" aria-hidden="true"></span>
                <span id="activityAutoLabel">{{ __('Live 10d: Off') }}</span>
            </button>
            <button type="button" id="btnActivityRefreshNow" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="fas fa-rotate" id="activityRefreshIcon"></i>
                <span>{{ __('Refresh Live') }}</span>
            </button>
        </div>
        {{-- Contextual actions for SNI Templates Tab --}}
        <div id="vpnHeaderActionsSniTemplates" class="d-flex flex-wrap gap-2 {{ $isSniTab ? '' : 'd-none' }}">
            <button type="button" id="btnOpenCreateSniPreset" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="fas fa-plus"></i>
                <span>{{ __('Tambah Template SNI') }}</span>
            </button>
        </div>
    </div>
</div>

{{-- Unified 4-Tab Navigation Pill Bar (Flat Material You) --}}
<div class="card mb-3">
    <div class="card-body p-2">
        <ul class="nav nav-pills nav-fill gap-2" id="adminVpnMainTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-semibold d-flex align-items-center justify-content-center gap-2 {{ $isAccountsTab ? 'active' : '' }}"
                        id="tab-vpn-accounts-btn"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-vpn-accounts"
                        data-vpn-tab="accounts"
                        type="button"
                        role="tab"
                        aria-controls="pane-vpn-accounts"
                        aria-selected="{{ $isAccountsTab ? 'true' : 'false' }}">
                    <i class="fas fa-users-gear"></i>
                    <span>{{ __('Akun VPN') }}</span>
                    <span class="badge rounded-pill {{ $isAccountsTab ? 'bg-body text-primary border' : 'bg-primary-subtle text-primary' }}">{{ $stats['total'] }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-semibold d-flex align-items-center justify-content-center gap-2 {{ $isServerTab ? 'active' : '' }}"
                        id="tab-vpn-servers-btn"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-vpn-servers"
                        data-vpn-tab="servers"
                        type="button"
                        role="tab"
                        aria-controls="pane-vpn-servers"
                        aria-selected="{{ $isServerTab ? 'true' : 'false' }}">
                    <i class="fas fa-server"></i>
                    <span>{{ __('Server VPN') }}</span>
                    <span class="badge rounded-pill {{ $isServerTab ? 'bg-body text-primary border' : 'bg-primary-subtle text-primary' }}">{{ $serverStats['total'] }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-semibold d-flex align-items-center justify-content-center gap-2 {{ $isActivityTab ? 'active' : '' }}"
                        id="tab-vpn-activity-btn"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-vpn-activity"
                        data-vpn-tab="activity"
                        type="button"
                        role="tab"
                        aria-controls="pane-vpn-activity"
                        aria-selected="{{ $isActivityTab ? 'true' : 'false' }}">
                    <i class="fas fa-tower-broadcast"></i>
                    <span class="d-none d-sm-inline">{{ __('Aktivitas Traffic') }}</span>
                    <span class="d-inline d-sm-none">{{ __('Aktivitas') }}</span>
                    <span class="badge rounded-pill {{ $isActivityTab ? 'bg-body text-primary border' : 'bg-primary-subtle text-primary' }}" id="tabVpnActivityBadge">{{ __('Live') }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-semibold d-flex align-items-center justify-content-center gap-2 {{ $isSniTab ? 'active' : '' }}"
                        id="tab-vpn-sni-btn"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-vpn-sni-templates"
                        data-vpn-tab="sni-templates"
                        type="button"
                        role="tab"
                        aria-controls="pane-vpn-sni-templates"
                        aria-selected="{{ $isSniTab ? 'true' : 'false' }}">
                    <i class="fas fa-wand-magic-sparkles"></i>
                    <span>{{ __('Template SNI') }}</span>
                    <span class="badge rounded-pill {{ $isSniTab ? 'bg-body text-primary border' : 'bg-primary-subtle text-primary' }}">{{ $sniPresetsList->count() }}</span>
                </button>
            </li>
        </ul>
    </div>
</div>

<div class="tab-content" id="adminVpnMainTabsContent">
    {{-- ===================================================================== --}}
    {{-- TAB 1: AKUN VPN                                                       --}}
    {{-- ===================================================================== --}}
    <div class="tab-pane fade {{ $isAccountsTab ? 'show active' : '' }}" id="pane-vpn-accounts" role="tabpanel" aria-labelledby="tab-vpn-accounts-btn">
        {{-- KPI Summary --}}
        @php
            $normalizedRange = ($trafficRange ?? 'all') === '1d' ? 'today' : ($trafficRange ?? 'all');
            $trafficRangeLabel = match($normalizedRange) {
                'today' => __('1 Hari'),
                '7d' => __('7 Hari'),
                '30d' => __('30 Hari'),
                'month' => __('Bulan Ini'),
                default => __('All Time'),
            };
            $quickTrafficRanges = [
                'today' => __('1 Hari'),
                '7d' => __('7 Hari'),
                '30d' => __('30 Hari'),
                'all' => __('All Time'),
            ];
        @endphp
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2 g-md-3 mb-3" data-m3-island="admin-vpn-stats">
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
                </div></div>
            </div>
            <div class="col">
                <a href="{{ route('admin.vpn-accounts.index', ['tab' => 'accounts', 'status' => 'expiring_soon', 'traffic_range' => $trafficRange ?? 'all']) }}" class="text-decoration-none">
                    <div class="card h-100 {{ ($stats['expiring_soon'] ?? 0) > 0 ? 'border-warning' : '' }}"><div class="card-body p-3">
                        <div class="text-muted small fw-semibold d-flex align-items-center justify-content-between">
                            <span>{{ __('Hampir Expired') }}</span>
                            <i class="fas fa-clock text-warning"></i>
                        </div>
                        <div class="fs-4 fw-bold {{ ($stats['expiring_soon'] ?? 0) > 0 ? 'text-warning-emphasis' : 'text-body' }}">{{ $stats['expiring_soon'] ?? 0 }}</div>
                        <div class="text-muted" style="font-size: 0.7rem;">{{ __('≤ 3 hari lagi') }}</div>
                    </div></div>
                </a>
            </div>
            <div class="col">
                <div class="card h-100"><div class="card-body p-3">
                    <div class="text-muted small fw-semibold">{{ __('Suspend / Gagal') }}</div>
                    <div class="fs-4 fw-bold text-warning">{{ $stats['suspended'] }} <span class="fs-6 text-danger fw-semibold">/ {{ $stats['failed'] }}</span></div>
                    @if(($stats['expired_grace'] ?? 0) > 0)
                        <a href="{{ route('admin.vpn-accounts.index', ['tab' => 'accounts', 'status' => 'expired_grace', 'traffic_range' => $trafficRange ?? 'all']) }}" class="text-danger fw-semibold text-decoration-none d-inline-block" style="font-size: 0.7rem;">
                            <i class="fas fa-hourglass-half me-0.5"></i>{{ __(':count masa tenggang', ['count' => $stats['expired_grace']]) }}
                        </a>
                    @endif
                </div></div>
            </div>
            <div class="col col-12 col-md-6 col-xl">
                <div class="card h-100 border-primary-subtle" id="adminVpnTotalTrafficCard" data-traffic-range="{{ $normalizedRange }}"><div class="card-body p-3">
                    <div class="text-muted small fw-semibold d-flex align-items-center justify-content-between gap-1">
                        <span class="d-inline-flex align-items-center gap-1.5">
                            <span>{{ __('Total Traffic') }}</span>
                            <span class="m3-inline-spinner is-xs text-primary vpn-live-spinner d-none" aria-hidden="true" title="{{ __('Memuat traffic terbaru...') }}"></span>
                        </span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="adminVpnTotalTrafficBadge" style="font-size: 0.65rem;">{{ $trafficRangeLabel }}</span>
                    </div>
                    <div class="fs-5 fw-bold text-primary" id="adminVpnTotalTrafficBytes">{{ \App\Models\VpnAccount::formatBytes((int) ($trafficSummary['total_bytes'] ?? 0)) }}</div>
                    <div class="d-flex flex-wrap gap-2 mt-0.5" style="font-size: 0.72rem;" id="adminVpnTotalTrafficSplit">
                        <span class="text-info fw-semibold" title="{{ __('Total Upload') }}"><i class="fas fa-arrow-up me-0.5"></i><span id="adminVpnTotalTrafficUp">{{ \App\Models\VpnAccount::formatBytes((int) ($trafficSummary['total_uplink'] ?? 0)) }}</span></span>
                        <span class="text-success fw-semibold" title="{{ __('Total Download') }}"><i class="fas fa-arrow-down me-0.5"></i><span id="adminVpnTotalTrafficDown">{{ \App\Models\VpnAccount::formatBytes((int) ($trafficSummary['total_downlink'] ?? 0)) }}</span></span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-2" role="group" aria-label="{{ __('Filter cepat traffic') }}">
                        @foreach($quickTrafficRanges as $rKey => $rLabel)
                            @php
                                $isActiveRange = $normalizedRange === $rKey;
                                $rangeUrl = request()->fullUrlWithQuery(['tab' => 'accounts', 'traffic_range' => $rKey, 'page' => 1]);
                            @endphp
                            <button type="button"
                                    class="btn btn-sm rounded-pill px-2 py-0.5 fw-semibold btn-vpn-quick-traffic {{ $isActiveRange ? 'btn-primary' : 'btn-light border text-muted' }}"
                                    style="font-size: 0.66rem;"
                                    data-range="{{ $rKey }}"
                                    data-url="{{ $rangeUrl }}"
                                    aria-pressed="{{ $isActiveRange ? 'true' : 'false' }}">
                                {{ $rLabel }}
                            </button>
                        @endforeach
                    </div>
                </div></div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-3">
            <div class="card-body p-3">
                <form action="{{ route('admin.vpn-accounts.index') }}" method="GET" class="row g-2 align-items-center">
                    <input type="hidden" name="tab" value="accounts">
                    <div class="col-12 col-md-3">
                        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="{{ __('Cari username, pemilik, atau ref order...') }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="server_id" class="form-select form-select-sm">
                            <option value="">{{ __('Semua Server') }}</option>
                            @foreach($servers as $srv)
                                <option value="{{ $srv->id }}" {{ (string) request('server_id') === (string) $srv->id ? 'selected' : '' }}>{{ $srv->name }}</option>
                            @endforeach
                        </select>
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
                            <option value="expired_grace" {{ request('status') === 'expired_grace' ? 'selected' : '' }}>{{ __('Suspend Kadaluarsa (3 Hari)') }}</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('Disuspend') }}</option>
                            <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>{{ __('Expired') }}</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>{{ __('Gagal') }}</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="traffic_range" id="adminVpnTrafficRangeSelect" class="form-select form-select-sm" title="{{ __('Rentang Waktu Traffic') }}">
                            <option value="all" {{ $normalizedRange === 'all' ? 'selected' : '' }}>{{ __('Traffic: All Time') }}</option>
                            <option value="today" {{ $normalizedRange === 'today' ? 'selected' : '' }}>{{ __('Traffic: 1 Hari') }}</option>
                            <option value="7d" {{ $normalizedRange === '7d' ? 'selected' : '' }}>{{ __('Traffic: 7 Hari') }}</option>
                            <option value="30d" {{ $normalizedRange === '30d' ? 'selected' : '' }}>{{ __('Traffic: 30 Hari') }}</option>
                            <option value="month" {{ $normalizedRange === 'month' ? 'selected' : '' }}>{{ __('Traffic: Bulan Ini') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-1 d-flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill flex-grow-1 fw-semibold">{{ __('Filter') }}</button>
                        @if(request()->hasAny(['search', 'server_id', 'protocol', 'status']) || ($trafficRange ?? 'all') !== 'all')
                            <a href="{{ route('admin.vpn-accounts.index', ['tab' => 'accounts']) }}" class="btn btn-light btn-sm rounded-pill border"><i class="fas fa-times"></i></a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div data-m3-island="admin-vpn-accounts">
        @if($accounts->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-network-wired fs-1 text-muted opacity-50 mb-3"></i>
                    <h6 class="fw-bold text-body mb-1">{{ __('Belum Ada Akun VPN') }}</h6>
                    <p class="text-muted small mb-0">{{ __('Akun VPN yang dibuat otomatis dari pesanan, sinkronisasi panel, atau dibuat manual akan muncul di sini.') }}</p>
                </div>
            </div>
        @else
            @php
                $protectedRelaySet = array_flip(array_map('strtolower', (array) ($protectedRelayUuids ?? [])));
            @endphp
            {{-- Desktop Table --}}
            <div class="card d-none d-lg-block">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3" style="width: 38px;">
                                    <input type="checkbox" class="form-check-input m-0" id="vpnSelectAllDesktop" title="{{ __('Pilih semua akun di halaman ini') }}" aria-label="{{ __('Pilih semua akun') }}">
                                </th>
                                <th>{{ __('Username & Protokol') }}</th>
                                <th>{{ __('Pemilik') }}</th>
                                <th>{{ __('Server') }}</th>
                                <th class="text-center text-nowrap">{{ __('Gateway') }}</th>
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
                                $isExpired = $acc->expired_at && $acc->expired_at->isPast();
                                $isFailedOrProv = in_array($acc->status, ['failed', 'provisioning']);
                                $isRelayProtected = !empty($acc->uuid) && isset($protectedRelaySet[strtolower((string) $acc->uuid)]);
                                $isBulkEligible = !$isFailedOrProv && !$isRelayProtected;
                                $isGwEligible = $acc->isGatewayRouted() || (!empty($gatewaySummary['enabled']) && !empty($gatewaySummary['primary']) && $acc->protocol !== 'ssh' && (int) $acc->vpn_server_id === (int) $gatewaySummary['primary']->id);
                                $gwEligibleId = $acc->gateway_server_id ?? ($isGwEligible ? ($gatewaySummary['primary']->id ?? '') : '');
                                $expHl = $acc->getExpiryHighlight();
                                $quotaInfo = $acc->getQuotaUsage();
                                $accTraffic = $trafficSummary['per_account'][$acc->id] ?? ['uplink' => 0, 'downlink' => 0, 'total' => 0];
                                $badge = match(true) {
                                    $acc->status === 'failed' => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Gagal')],
                                    $acc->status === 'provisioning' => ['bg' => 'info-subtle', 'text' => 'info', 'label' => __('Provisioning')],
                                    $acc->isExpiredGraceSuspended() => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Suspend Kadaluarsa')],
                                    $acc->isSystemSuspended() => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Suspend Sistem')],
                                    $acc->isAdminSuspended() => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Suspend Admin')],
                                    $acc->status === 'suspended' => ['bg' => 'warning-subtle', 'text' => 'warning-emphasis', 'label' => __('Suspend User')],
                                    $isExpired || $acc->status === 'expired' => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => __('Expired')],
                                    default => ['bg' => 'success-subtle', 'text' => 'success', 'label' => __('Aktif')],
                                };
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    @if($isBulkEligible)
                                        <input type="checkbox"
                                               class="form-check-input m-0 vpn-bulk-chk"
                                               value="{{ $acc->id }}"
                                               data-username="{{ $acc->username }}"
                                               data-protocol="{{ strtoupper($acc->protocol) }}"
                                               data-server-id="{{ $acc->vpn_server_id }}"
                                               data-gateway-routed="{{ $isGwEligible ? '1' : '0' }}"
                                               data-gateway-id="{{ $gwEligibleId }}"
                                               data-status="{{ $acc->status }}"
                                               aria-label="{{ __('Pilih :u', ['u' => $acc->username]) }}">
                                    @else
                                        <input type="checkbox"
                                               class="form-check-input m-0"
                                               disabled
                                               title="{{ $isRelayProtected ? __('Akun Relay Exit Node dilindungi dari pemindahan massal') : __('Akun gagal/provisioning tidak dapat dipindahkan') }}">
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-body font-monospace d-flex align-items-center gap-1 flex-wrap">
                                        <span>{{ $acc->username }}</span>
                                        @if($isRelayProtected)
                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" style="font-size: 0.62rem;" title="{{ __('Akun Relay Exit Node — otomatis dilindungi saat pindah/migrasi massal') }}">
                                                <i class="fas fa-shield-halved me-0.5"></i>Relay
                                            </span>
                                        @endif
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.68rem;">{{ strtoupper($acc->protocol) }}</span>
                                    @if($acc->external_ref)
                                        <small class="text-muted ms-1 font-monospace">{{ $acc->external_ref }}</small>
                                    @endif
                                </td>
                                <td class="small">
                                    <div class="fw-semibold text-body">{{ $acc->user?->full_name ?: $acc->user?->username ?: '-' }}</div>
                                    @if($acc->order)
                                        <a href="{{ route('admin.orders.show', $acc->order_id) }}" class="text-decoration-none font-monospace" style="font-size: 0.72rem;">{{ $acc->order->order_ref }}</a>
                                    @endif
                                </td>
                                <td class="small">
                                    <div class="fw-semibold text-body">{{ $acc->vpnServer?->name ?: __('Legacy/Default') }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $acc->display_domain }}</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($isRelayProtected)
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1" style="font-size: 0.68rem;" title="{{ __('Akun Relay Exit Node (dilindungi dari pindah/suspend/hapus massal)') }}">
                                            <i class="fas fa-shield-halved me-1"></i>{{ __('Relay') }}
                                        </span>
                                    @elseif($acc->isGatewayRouted())
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 0.68rem;" title="{{ __('Unified Gateway via :gw (Zero-Config Switch siap)', ['gw' => $acc->gatewayServer?->name ?: 'Gateway']) }}">
                                            <i class="fas fa-circle-check me-1"></i>{{ __('OK') }}
                                        </span>
                                    @elseif($isGwEligible)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 0.68rem;" title="{{ __('Berada di Gateway Utama — siap Zero-Config Switch') }}">
                                            <i class="fas fa-circle-check me-1"></i>{{ __('OK') }}
                                        </span>
                                    @else
                                        <span class="text-muted small" title="{{ $acc->protocol === 'ssh' ? __('SSH manual per-server') : __('Non-Gateway / Standalone') }}">—</span>
                                    @endif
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
                                <td class="small" style="min-width: 124px;" data-vpn-traffic-row="{{ $acc->id }}">
                                    <div class="text-info fw-semibold d-flex align-items-center gap-1" style="font-size: 0.76rem;" title="{{ __('Upload') }}">
                                        <i class="fas fa-arrow-up"></i>
                                        <span data-vpn-up="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['uplink']) }}</span>
                                        <span class="m3-inline-spinner is-xs text-primary ms-auto vpn-live-spinner d-none" aria-hidden="true"></span>
                                    </div>
                                    <div class="text-success fw-semibold d-flex align-items-center gap-1" style="font-size: 0.76rem;" title="{{ __('Download') }}">
                                        <i class="fas fa-arrow-down"></i>
                                        <span data-vpn-down="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['downlink']) }}</span>
                                    </div>
                                </td>
                                <td class="small">
                                    @php
                                        $expTitle = $acc->expired_at
                                            ? __('Berlaku s/d :exp :tz • Auto-suspend: :susp :tz', [
                                                'exp' => $acc->expired_at->format('d M Y, H:i'),
                                                'susp' => $expHl['auto_suspend_at'] ? $expHl['auto_suspend_at']->format('d M Y, H:i') : '-',
                                                'tz' => $expHl['tz_abbr'] ?? 'WIB',
                                            ])
                                            : '';
                                    @endphp
                                    @if($expHl['level'] !== 'normal')
                                        <div class="d-inline-block px-2 py-1 rounded-3 {{ $expHl['pill_class'] }}" title="{{ $expTitle }}">
                                            <div class="fw-bold" style="font-size: 0.78rem;">{{ $acc->expired_at ? $acc->expired_at->format('d M Y') : '-' }} <span class="fw-normal opacity-75" style="font-size: 0.66rem;">{{ $acc->expired_at ? $acc->expired_at->format('H:i') . ' ' . ($expHl['tz_abbr'] ?? 'WIB') : '' }}</span></div>
                                            <div style="font-size: 0.68rem;"><i class="fas {{ $expHl['level'] === 'warning' ? 'fa-clock' : 'fa-exclamation-triangle' }} me-1"></i>{{ $expHl['label'] }}</div>
                                        </div>
                                    @else
                                        <div class="fw-semibold text-body" title="{{ $expTitle }}">{{ $acc->expired_at ? $acc->expired_at->format('d M Y') : '-' }}</div>
                                        @if($acc->expired_at)
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $expHl['label'] }} · {{ $acc->expired_at->format('H:i') }} {{ $expHl['tz_abbr'] ?? 'WIB' }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $badge['bg'] }} text-{{ $badge['text'] }} rounded-pill px-2.5 py-1">{{ $badge['label'] }}</span>
                                    @if($acc->suspended_reason && $acc->status === 'suspended')
                                        <div class="text-muted text-truncate" style="max-width: 150px; font-size: 0.7rem;" title="{{ $acc->suspended_reason }}">{{ $acc->suspended_reason }}</div>
                                    @endif
                                    @if($acc->last_error && $acc->status === 'failed')
                                        <div class="text-danger text-truncate" style="max-width: 150px; font-size: 0.7rem;" title="{{ $acc->last_error }}">{{ $acc->last_error }}</div>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-1.5">
                                        @if($isFailedOrProv)
                                            <form action="{{ route('admin.vpn-accounts.retry', $acc->id) }}" method="POST" class="d-inline no-loader" data-bg-task="true" data-bg-type="admin_vpn_retry" data-bg-title="{{ __('Provisioning Ulang :user', ['user' => $acc->username]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning rounded-pill px-2.5 fw-semibold" title="{{ __('Retry Provisioning') }}">
                                                    <i class="fas fa-redo me-1"></i>{{ __('Retry') }}
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold btn-open-edit-vpn"
                                                    data-action="{{ route('admin.vpn-accounts.update-info', $acc->id) }}"
                                                    data-username="{{ $acc->username }}"
                                                    data-protocol="{{ strtolower($acc->protocol) }}"
                                                    data-status="{{ $acc->status }}"
                                                    data-quota="{{ $acc->quota_gb ?? 0 }}"
                                                    data-ip="{{ max(1, (int) ($acc->ip_limit ?? 1)) }}"
                                                    data-purchase-price="{{ (int) ($acc->purchase_price ?? 0) }}"
                                                    data-expired-iso="{{ $acc->expired_at ? $acc->expired_at->toIso8601String() : '' }}"
                                                    data-expired-ymd="{{ $acc->expired_at ? $acc->expired_at->format('Y-m-d') : '' }}"
                                                    data-expired-label="{{ $acc->expired_at ? $acc->expired_at->format('d M Y') : '-' }}"
                                                    title="{{ __('Ubah Info Akun VPN') }}">
                                                <i class="fas fa-sliders me-1"></i>{{ __('Ubah Info') }}
                                            </button>
                                        @endif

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
                                                            class="dropdown-item py-2 d-flex align-items-center gap-2 btn-direct-vpn-config"
                                                            data-title="{{ strtoupper($acc->protocol) }} — {{ $acc->username }}"
                                                            data-config-url="{{ route('admin.vpn-accounts.config', $acc->id) }}"
                                                            data-payload='@json($acc->config_payload)'
                                                            data-text="{{ $acc->config_link }}">
                                                        <i class="fas fa-qrcode text-info fa-fw"></i>
                                                        <span>{{ __('Lihat Config & QR Code') }}</span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-vpn-transfer"
                                                            data-action="{{ route('admin.vpn-accounts.transfer-owner', $acc->id) }}"
                                                            data-username="{{ $acc->username }}"
                                                            data-protocol="{{ strtoupper($acc->protocol) }}"
                                                            data-server="{{ $acc->vpnServer?->name ?: __('Default') }}"
                                                            data-owner-id="{{ $acc->user_id }}"
                                                            data-owner-name="{{ $acc->user ? ($acc->user->full_name ?: $acc->user->username) : __('Tidak ada') }}"
                                                            data-owner-username="{{ $acc->user?->username ?? '' }}">
                                                        <i class="fas fa-user-pen text-info fa-fw"></i>
                                                        <span>{{ __('Ubah Pemilik') }}</span>
                                                    </button>
                                                </li>
                                                @if(!$isFailedOrProv && $movableServersCount >= 2)
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-move-vpn-server"
                                                            data-action="{{ route('admin.vpn-accounts.move-server', $acc->id) }}"
                                                            data-username="{{ $acc->username }}"
                                                            data-protocol="{{ strtoupper($acc->protocol) }}"
                                                            data-server="{{ $acc->vpnServer?->name ?: __('Default') }}"
                                                            data-server-id="{{ $acc->vpn_server_id }}"
                                                            data-gateway-routed="{{ ($acc->isGatewayRouted() || (!empty($gatewaySummary['enabled']) && !empty($gatewaySummary['primary']) && $acc->protocol !== 'ssh' && (int) $acc->vpn_server_id === (int) $gatewaySummary['primary']->id)) ? '1' : '0' }}"
                                                            data-gateway-id="{{ $acc->gateway_server_id ?? ((!empty($gatewaySummary['enabled']) && !empty($gatewaySummary['primary']) && $acc->protocol !== 'ssh' && (int) $acc->vpn_server_id === (int) $gatewaySummary['primary']->id) ? $gatewaySummary['primary']->id : '') }}"
                                                            data-owner-name="{{ $acc->user ? ($acc->user->full_name ?: $acc->user->username) : __('Tidak ada') }}"
                                                            data-expired-label="{{ $acc->expired_at ? $acc->expired_at->format('d M Y, H:i') . ' ' . ($expHl['tz_abbr'] ?? 'WIB') : '-' }}">
                                                        <i class="fas fa-right-left text-primary fa-fw"></i>
                                                        <span>{{ __('Pindah Server') }}</span>
                                                    </button>
                                                </li>
                                                @endif
                                                @if(!$isFailedOrProv)
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-vpn-devices"
                                                            data-url="{{ route('admin.vpn-accounts.devices', $acc->id) }}"
                                                            data-username="{{ $acc->username }}"
                                                            data-protocol="{{ strtoupper($acc->protocol) }}">
                                                        <i class="fas fa-satellite-dish text-primary fa-fw"></i>
                                                        <span>{{ __('Pantau Log Device') }}</span>
                                                    </button>
                                                </li>
                                                @if(strtolower((string) $acc->protocol) !== 'ssh')
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-vpn-activity"
                                                            data-username="{{ $acc->username }}"
                                                            data-server-id="{{ $acc->vpn_server_id }}">
                                                        <i class="fas fa-globe text-info fa-fw"></i>
                                                        <span>{{ __('Pantau Situs / App') }}</span>
                                                    </button>
                                                </li>
                                                @endif
                                                @if($acc->user)
                                                <li>
                                                    <form action="{{ route('admin.vpn-accounts.notify-expiring', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_notify" data-bg-title="{{ __('Kirim Pengingat :user', ['user' => $acc->username]) }}" data-bg-reload="false">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-warning-emphasis">
                                                            <i class="fas fa-bell text-warning fa-fw"></i>
                                                            <span>{{ __('Kirim Pengingat Expired') }}</span>
                                                        </button>
                                                    </form>
                                                </li>
                                                @endif
                                                @endif
                                                @if(!$isFailedOrProv)
                                                    @if($acc->status === 'suspended')
                                                    <li>
                                                        <form action="{{ route('admin.vpn-accounts.unsuspend', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_unsuspend" data-bg-title="{{ __('Mengaktifkan VPN :user', ['user' => $acc->username]) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-success">
                                                                <i class="fas fa-play fa-fw"></i>
                                                                <span>{{ __('Aktifkan Kembali') }}</span>
                                                            </button>
                                                        </form>
                                                    </li>
                                                    @else
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item py-2 d-flex align-items-center gap-2 text-warning-emphasis btn-direct-vpn-suspend"
                                                                data-action="{{ route('admin.vpn-accounts.suspend', $acc->id) }}"
                                                                data-username="{{ $acc->username }}">
                                                            <i class="fas fa-ban text-warning fa-fw"></i>
                                                            <span>{{ __('Suspend (Kunci Admin)') }}</span>
                                                        </button>
                                                    </li>
                                                    @endif
                                                    <li>
                                                        <form action="{{ route('admin.vpn-accounts.sync', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_sync" data-bg-title="{{ __('Sinkronisasi VPN :user', ['user' => $acc->username]) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                                <i class="fas fa-rotate text-secondary fa-fw"></i>
                                                                <span>{{ __('Sync dari Panel VPN') }}</span>
                                                            </button>
                                                        </form>
                                                    </li>
                                                @else
                                                    <li>
                                                        <form action="{{ route('admin.vpn-accounts.retry', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_retry" data-bg-title="{{ __('Provisioning Ulang :user', ['user' => $acc->username]) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-warning-emphasis">
                                                                <i class="fas fa-redo text-warning fa-fw"></i>
                                                                <span>{{ __('Retry Provisioning') }}</span>
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <form action="{{ route('admin.vpn-accounts.destroy', $acc->id) }}" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_delete" data-bg-title="{{ __('Menghapus VPN :user', ['user' => $acc->username]) }}" onsubmit="confirmAction(event, @js(__('Hapus permanen akun VPN ini dari server VPS & database?')), @js(__('Hapus Akun VPN?')))">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger">
                                                            <i class="fas fa-trash fa-fw"></i>
                                                            <span>{{ __('Hapus Permanen') }}</span>
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Select-All Bar --}}
            <div class="d-lg-none d-flex align-items-center justify-content-between px-1 mb-2">
                <label class="d-inline-flex align-items-center gap-2 small fw-semibold text-muted mb-0" style="cursor: pointer;">
                    <input type="checkbox" class="form-check-input m-0" id="vpnSelectAllMobile">
                    <span>{{ __('Pilih semua akun di halaman ini') }}</span>
                </label>
                <span class="small text-muted" id="vpnMobileSelectedHint"></span>
            </div>

            {{-- Mobile Collapsible Compact List --}}
            <div class="d-lg-none m3-collapsible-list" id="adminVpnAccountsAccordion">
                @foreach($accounts as $acc)
                @php
                    $isExpired = $acc->expired_at && $acc->expired_at->isPast();
                    $isFailedOrProv = in_array($acc->status, ['failed', 'provisioning']);
                    $isRelayProtected = !empty($acc->uuid) && isset($protectedRelaySet[strtolower((string) $acc->uuid)]);
                    $isBulkEligible = !$isFailedOrProv && !$isRelayProtected;
                    $isGwEligible = $acc->isGatewayRouted() || (!empty($gatewaySummary['enabled']) && !empty($gatewaySummary['primary']) && $acc->protocol !== 'ssh' && (int) $acc->vpn_server_id === (int) $gatewaySummary['primary']->id);
                    $gwEligibleId = $acc->gateway_server_id ?? ($isGwEligible ? ($gatewaySummary['primary']->id ?? '') : '');
                    $expHl = $acc->getExpiryHighlight();
                    $quotaInfo = $acc->getQuotaUsage();
                    $accTraffic = $trafficSummary['per_account'][$acc->id] ?? ['uplink' => 0, 'downlink' => 0, 'total' => 0];
                    $dotColor = match(true) {
                        $acc->status === 'failed' => 'bg-danger',
                        $acc->status === 'suspended' => 'bg-warning',
                        $isExpired || $acc->status === 'expired' => 'bg-secondary',
                        $expHl['level'] === 'critical' => 'bg-danger',
                        $expHl['level'] === 'warning' => 'bg-warning',
                        default => 'bg-success',
                    };
                    $statusLabel = match(true) {
                        $acc->status === 'failed' => __('Gagal'),
                        $acc->status === 'provisioning' => __('Provisioning'),
                        $acc->isExpiredGraceSuspended() => __('Suspend Kadaluarsa'),
                        $acc->isSystemSuspended() => __('Suspend Sistem'),
                        $acc->isAdminSuspended() => __('Suspend Admin'),
                        $acc->status === 'suspended' => __('Suspend User'),
                        $isExpired || $acc->status === 'expired' => __('Expired'),
                        default => __('Aktif'),
                    };
                @endphp
                <div class="m3-collapsible-card">
                    <div class="m3-compact-row">
                        <div class="d-flex align-items-center justify-content-center flex-shrink-0 ps-2" style="width: 36px;">
                            @if($isBulkEligible)
                                <input type="checkbox"
                                       class="form-check-input m-0 vpn-bulk-chk"
                                       value="{{ $acc->id }}"
                                       data-username="{{ $acc->username }}"
                                       data-protocol="{{ strtoupper($acc->protocol) }}"
                                       data-server-id="{{ $acc->vpn_server_id }}"
                                       data-gateway-routed="{{ $isGwEligible ? '1' : '0' }}"
                                       data-gateway-id="{{ $gwEligibleId }}"
                                       data-status="{{ $acc->status }}"
                                       aria-label="{{ __('Pilih :u', ['u' => $acc->username]) }}">
                            @else
                                <input type="checkbox" class="form-check-input m-0" disabled title="{{ $isRelayProtected ? __('Akun Relay dilindungi') : __('Tidak dapat dipilih') }}">
                            @endif
                        </div>
                        <button type="button" class="m3-compact-trigger collapsed" data-bs-toggle="collapse" data-bs-target="#adminVpnCollapse{{ $acc->id }}" aria-expanded="false">
                            <span class="m3-vpn-avatar">
                                <i class="fas fa-network-wired"></i>
                                <span class="m3-status-dot {{ $dotColor }}"></span>
                            </span>
                            <div class="min-w-0 flex-grow-1 text-start">
                                <div class="fw-bold text-body font-monospace text-truncate d-flex align-items-center gap-1.5" style="font-size: 0.9rem;">
                                    <span class="text-truncate">{{ $acc->username }}</span>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill flex-shrink-0" style="font-size: 0.62rem;">{{ strtoupper($acc->protocol) }}</span>
                                    @if($isRelayProtected)
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill flex-shrink-0" style="font-size: 0.6rem;"><i class="fas fa-shield-halved me-0.5"></i>Relay</span>
                                    @endif
                                    @if($expHl['level'] !== 'normal')
                                        <span class="badge {{ $expHl['pill_class'] }} rounded-pill flex-shrink-0" style="font-size: 0.6rem;">{{ $expHl['label'] }}</span>
                                    @endif
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    {{ $acc->user?->full_name ?: $acc->user?->username ?: '-' }} &bull;
                                    <span class="{{ $expHl['level'] !== 'normal' ? $expHl['text_class'] : '' }}">Exp: {{ $acc->expired_at ? $acc->expired_at->format('d M Y, H:i') . ' ' . ($expHl['tz_abbr'] ?? 'WIB') : '-' }}</span>
                                </div>
                            </div>
                            <i class="fas fa-chevron-down m3-compact-chevron"></i>
                        </button>
                    </div>
                    <div id="adminVpnCollapse{{ $acc->id }}" class="collapse" data-bs-parent="#adminVpnAccountsAccordion">
                        <div class="m3-collapsible-body">
                            <div class="small mb-2.5 d-flex flex-column gap-1">
                                <div><span class="text-muted">{{ __('Server:') }}</span> <strong>{{ $acc->vpnServer?->name ?: __('Default') }}</strong> <span class="font-monospace text-muted">({{ $acc->display_domain }})</span></div>
                                <div>
                                    <span class="text-muted">{{ __('Gateway:') }}</span>
                                    @if($isRelayProtected)
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-0.5" style="font-size: 0.65rem;"><i class="fas fa-shield-halved me-0.5"></i>{{ __('Relay') }}</span>
                                    @elseif($acc->isGatewayRouted() || $isGwEligible)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5" style="font-size: 0.65rem;"><i class="fas fa-circle-check me-0.5"></i>{{ __('OK') }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                                @if($acc->expired_at && $expHl['auto_suspend_at'])
                                    <div><span class="text-muted">{{ __('Auto-Suspend:') }}</span> <span class="fw-semibold">{{ $expHl['auto_suspend_at']->format('d M Y, H:i') }} {{ $expHl['tz_abbr'] ?? 'WIB' }}</span></div>
                                @endif
                                <div>
                                    <span class="text-muted">{{ __('Limit:') }}</span> {{ $quotaInfo['limited'] ? $acc->quota_gb . ' GB' : 'Unlimited' }} &bull; {{ max(1, (int) ($acc->ip_limit ?? 1)) }} IP
                                    @if($quotaInfo['limited'])
                                        <div class="progress mt-1" style="height: 6px; border-radius: 999px;">
                                            <div class="progress-bar {{ $quotaInfo['bar_class'] }}" role="progressbar" style="width: {{ $quotaInfo['remaining_percent'] }}%;"></div>
                                        </div>
                                        <div class="{{ $quotaInfo['text_class'] }}" style="font-size: 0.7rem;">{{ __('Sisa Kuota:') }} {{ \App\Models\VpnAccount::formatBytes($quotaInfo['remaining_bytes']) }} / {{ $acc->quota_gb }} GB ({{ $quotaInfo['remaining_percent'] }}%)</div>
                                    @endif
                                </div>
                                <div data-vpn-traffic-row="{{ $acc->id }}">
                                    <span class="text-muted">{{ __('Traffic') }} ({{ $trafficRangeLabel }}):</span>
                                    <span class="text-info fw-semibold ms-1"><i class="fas fa-arrow-up"></i> <span data-vpn-up="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['uplink']) }}</span></span>
                                    <span class="text-success fw-semibold ms-2"><i class="fas fa-arrow-down"></i> <span data-vpn-down="{{ $acc->id }}">{{ \App\Models\VpnAccount::formatBytes((int) $accTraffic['downlink']) }}</span></span>
                                    <span class="m3-inline-spinner is-xs text-primary ms-1 vpn-live-spinner d-none" aria-hidden="true"></span>
                                </div>
                                @if($acc->isSystemSuspended())
                                    <div class="text-danger fw-semibold mt-1"><i class="fas fa-shield-exclamation me-1"></i>{{ __('Disuspend Sistem:') }} {{ $acc->suspended_reason }}</div>
                                @elseif($acc->isAdminSuspended())
                                    <div class="text-danger fw-semibold mt-1"><i class="fas fa-lock me-1"></i>{{ __('Disuspend Admin:') }} {{ $acc->suspended_reason }}</div>
                                @elseif($acc->status === 'failed' && $acc->last_error)
                                    <div class="text-danger mt-1"><i class="fas fa-triangle-exclamation me-1"></i>{{ $acc->last_error }}</div>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @if($isFailedOrProv)
                                    <form action="{{ route('admin.vpn-accounts.retry', $acc->id) }}" method="POST" class="flex-grow-1 m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-warning rounded-pill w-100 fw-semibold py-2"><i class="fas fa-redo me-1"></i>{{ __('Retry Provisioning') }}</button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-primary rounded-pill flex-grow-1 fw-semibold py-2 btn-open-edit-vpn"
                                            data-action="{{ route('admin.vpn-accounts.update-info', $acc->id) }}"
                                            data-username="{{ $acc->username }}"
                                            data-protocol="{{ strtolower($acc->protocol) }}"
                                            data-status="{{ $acc->status }}"
                                            data-quota="{{ $acc->quota_gb ?? 0 }}"
                                            data-ip="{{ max(1, (int) ($acc->ip_limit ?? 1)) }}"
                                            data-purchase-price="{{ (int) ($acc->purchase_price ?? 0) }}"
                                            data-expired-iso="{{ $acc->expired_at ? $acc->expired_at->toIso8601String() : '' }}"
                                            data-expired-ymd="{{ $acc->expired_at ? $acc->expired_at->format('Y-m-d') : '' }}"
                                            data-expired-label="{{ $acc->expired_at ? $acc->expired_at->format('d M Y') : '-' }}">
                                        <i class="fas fa-sliders me-1"></i>{{ __('Ubah Info') }}
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1.5 flex-shrink-0 btn-open-admin-vpn-sheet"
                                        data-id="{{ $acc->id }}"
                                        data-username="{{ $acc->username }}"
                                        data-protocol="{{ strtoupper($acc->protocol) }}"
                                        data-server="{{ $acc->vpnServer?->name ?: __('Legacy/Default') }}"
                                        data-server-id="{{ $acc->vpn_server_id }}"
                                        data-status="{{ $acc->status }}"
                                        data-status-label="{{ $statusLabel }}"
                                        data-config-url="{{ route('admin.vpn-accounts.config', $acc->id) }}"
                                        data-devices-url="{{ route('admin.vpn-accounts.devices', $acc->id) }}"
                                        data-transfer-url="{{ route('admin.vpn-accounts.transfer-owner', $acc->id) }}"
                                        data-move-url="{{ $movableServersCount >= 2 ? route('admin.vpn-accounts.move-server', $acc->id) : '' }}"
                                        data-gateway-routed="{{ ($acc->isGatewayRouted() || (!empty($gatewaySummary['enabled']) && !empty($gatewaySummary['primary']) && $acc->protocol !== 'ssh' && (int) $acc->vpn_server_id === (int) $gatewaySummary['primary']->id)) ? '1' : '0' }}"
                                        data-gateway-id="{{ $acc->gateway_server_id ?? ((!empty($gatewaySummary['enabled']) && !empty($gatewaySummary['primary']) && $acc->protocol !== 'ssh' && (int) $acc->vpn_server_id === (int) $gatewaySummary['primary']->id) ? $gatewaySummary['primary']->id : '') }}"
                                        data-expired-label="{{ $acc->expired_at ? $acc->expired_at->format('d M Y, H:i') . ' ' . ($expHl['tz_abbr'] ?? 'WIB') : '-' }}"
                                        data-owner-id="{{ $acc->user_id }}"
                                        data-owner-name="{{ $acc->user ? ($acc->user->full_name ?: $acc->user->username) : __('Tidak ada') }}"
                                        data-owner-username="{{ $acc->user?->username ?? '' }}"
                                        data-notify-url="{{ $acc->user ? route('admin.vpn-accounts.notify-expiring', $acc->id) : '' }}"
                                        data-payload='@json($acc->config_payload)'
                                        data-text="{{ $acc->config_link }}"
                                        data-suspend-url="{{ route('admin.vpn-accounts.suspend', $acc->id) }}"
                                        data-unsuspend-url="{{ route('admin.vpn-accounts.unsuspend', $acc->id) }}"
                                        data-sync-url="{{ route('admin.vpn-accounts.sync', $acc->id) }}"
                                        data-retry-url="{{ route('admin.vpn-accounts.retry', $acc->id) }}"
                                        data-delete-url="{{ route('admin.vpn-accounts.destroy', $acc->id) }}">
                                    <i class="fas fa-bars"></i>
                                    <span>{{ __('Menu') }}</span>
                                </button>
                            </div>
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
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: SERVER VPN                                                     --}}
    {{-- ===================================================================== --}}
    <div class="tab-pane fade {{ $isServerTab ? 'show active' : '' }}" id="pane-vpn-servers" role="tabpanel" aria-labelledby="tab-vpn-servers-btn">
        {{-- KPI Cards --}}
        <div class="row g-2 g-md-3 mb-3" data-m3-island="admin-vpn-server-stats">
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body p-3">
                    <div class="text-muted small fw-semibold">{{ __('Total Server') }}</div>
                    <div class="fs-4 fw-bold text-body">{{ $serverStats['total'] }}</div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body p-3">
                    <div class="text-muted small fw-semibold">{{ __('Server Aktif') }}</div>
                    <div class="fs-4 fw-bold text-success">{{ $serverStats['active'] }}</div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body p-3">
                    <div class="text-muted small fw-semibold">{{ __('Mode REST API') }}</div>
                    <div class="fs-4 fw-bold text-primary">{{ $serverStats['api_driver'] }}</div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body p-3">
                    <div class="text-muted small fw-semibold">{{ __('Status Online') }}</div>
                    <div class="fs-4 fw-bold text-info">{{ $serverStats['online'] }}</div>
                </div></div>
            </div>
        </div>

        {{-- Unified Single-Domain Multi-Region Gateway Card --}}
        @php
            $gwEnabled = !empty($gatewaySummary['enabled']);
            $gwDomain = $gatewaySummary['domain'] ?? \App\Services\Vpn\VpnGatewayService::DEFAULT_DOMAIN;
            $gwPrimary = $gatewaySummary['primary'] ?? null;
            $gwStandby = $gatewaySummary['standby'] ?? null;
            $gwExitCount = isset($gatewaySummary['exit_nodes']) ? $gatewaySummary['exit_nodes']->count() : 0;
            $gwRoutedCount = (int) ($gatewaySummary['routed_accounts_count'] ?? 0);
            $apiServerCandidates = $servers->filter(fn ($s) => $s->isApiDriver());
        @endphp
        <div class="card mb-3 border" style="border-radius: 20px; background: var(--surface-container-low);">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <div class="d-flex align-items-start gap-2.5">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle {{ $gwEnabled ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} flex-shrink-0" style="width: 40px; height: 40px;">
                            <i class="fas fa-route"></i>
                        </span>
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-1.5">
                                <h6 class="fw-bold mb-0 text-body">{{ __('Unified Single-Domain Gateway') }}</h6>
                                @if($gwEnabled)
                                    <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;">{{ __('Aktif') }} &bull; {{ $gwDomain }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.68rem;">{{ __('Nonaktif') }}</span>
                                @endif
                                <span class="badge bg-info-subtle text-info-emphasis rounded-pill" style="font-size: 0.68rem;">{{ __('Xray Zero-Config · SSH Manual') }}</span>
                            </div>
                            <div class="small text-muted mt-0.5">
                                {{ __('Semua akun Xray (VLESS/VMess/Trojan/SS) memakai 1 domain (:dom + wildcard), user tetap bebas pilih region ID/SG/AU, dan pindah server tidak mengubah config pelanggan.', ['dom' => $gwDomain]) }}
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <span class="badge bg-body-secondary text-body rounded-pill px-2.5 py-1.5 small fw-semibold">
                            {{ $gwExitCount }} {{ __('Exit Node') }} &bull; {{ $gwRoutedCount }} {{ __('Akun Gateway') }}
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold" id="btnCheckGatewayStatus" data-url="{{ route('admin.vpn-servers.gateway.status') }}">
                            <i class="fas fa-tower-broadcast me-1"></i>{{ __('Cek Status Relay') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" id="btnSyncGatewayRoutes" data-url="{{ route('admin.vpn-servers.gateway.sync') }}">
                            <i class="fas fa-rotate me-1"></i>{{ __('Sync Routing Gateway') }}
                        </button>
                    </div>
                </div>

                <form action="{{ route('admin.vpn-servers.gateway.settings') }}" method="POST" class="row g-2.5 align-items-end">
                    @csrf
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-bold mb-1">{{ __('Unified Domain') }}</label>
                        <input type="text" name="unified_gateway_domain" class="form-control form-control-sm font-monospace" value="{{ $gwDomain }}" placeholder="dev.serverope.tech" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-bold mb-1">{{ __('Gateway Utama (Direct Egress)') }}</label>
                        <select name="primary_gateway_server_id" class="form-select form-select-sm">
                            <option value="">{{ __('-- Pilih Gateway Utama --') }}</option>
                            @foreach($apiServerCandidates as $srvOpt)
                                <option value="{{ $srvOpt->id }}" {{ $gwPrimary && $gwPrimary->id === $srvOpt->id ? 'selected' : '' }}>
                                    {{ $srvOpt->name }} ({{ $srvOpt->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-bold mb-1">{{ __('Standby Failover Gateway') }}</label>
                        <select name="standby_gateway_server_id" class="form-select form-select-sm">
                            <option value="">{{ __('-- Opsional --') }}</option>
                            @foreach($apiServerCandidates as $srvOpt)
                                <option value="{{ $srvOpt->id }}" {{ $gwStandby && $gwStandby->id === $srvOpt->id ? 'selected' : '' }}>
                                    {{ $srvOpt->name }} ({{ $srvOpt->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="unified_gateway_enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="unifiedGatewayEnabledSwitch" name="unified_gateway_enabled" value="1" {{ $gwEnabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="unifiedGatewayEnabledSwitch">{{ __('Aktifkan') }}</label>
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                            <i class="fas fa-save me-1"></i>{{ __('Simpan') }}
                        </button>
                    </div>
                </form>

                <div id="gatewayLiveStatusBox" class="d-none mt-3 p-2.5 rounded-4 border small" style="background: var(--surface-container-lowest);"></div>
            </div>
        </div>

        {{-- Quick Integration Guide --}}
        <div class="alert alert-info border-0 mb-3 d-flex align-items-start gap-2.5" style="border-radius: 16px;">
            <i class="fas fa-shield-halved fs-5 mt-0.5 text-info"></i>
            <div class="small">
                <div class="fw-bold mb-1">{{ __('Panduan Koneksi Panel vpnxray-main') }}</div>
                <div>{{ __('Buka panel vpnxray-main → Admin → Pengaturan Sistem → kartu External REST API → klik Generate API Token & HMAC Secret, lalu masukkan Base URL, Token, dan HMAC Secret tersebut saat menambah server di sini.') }}</div>
            </div>
        </div>

        <div data-m3-island="admin-vpn-servers">
        @if($servers->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="fas fa-server fs-3"></i>
                    </div>
                    <h6 class="fw-bold text-body mb-1">{{ __('Belum Ada Server VPN Terdaftar') }}</h6>
                    <p class="text-muted small mb-3">{{ __('Tambahkan minimal satu server vpnxray-main (REST API) atau Legacy SSH agar produk VPN otomatis terhubung.') }}</p>
                    <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#addVpnServerModal">
                        <i class="fas fa-plus me-1"></i>{{ __('Tambah Server Pertama') }}
                    </button>
                </div>
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="card d-none d-lg-block">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">{{ __('Server') }}</th>
                                <th>{{ __('Driver') }}</th>
                                <th>{{ __('Endpoint') }}</th>
                                <th>{{ __('Produk / Akun') }}</th>
                                <th>{{ __('Status Ping') }}</th>
                                <th class="text-end pe-3">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($servers as $server)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-body d-flex align-items-center gap-1.5 flex-wrap">
                                        <span>{{ $server->name }}</span>
                                        @if($server->is_default)
                                            <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.68rem;">{{ __('Default') }}</span>
                                        @endif
                                        @if($server->isGatewayPrimary())
                                            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-route me-0.5"></i>{{ __('Gateway Utama') }}</span>
                                        @elseif($server->isGatewayStandby())
                                            <span class="badge bg-info-subtle text-info-emphasis rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-shield-halved me-0.5"></i>{{ __('Standby') }}@if($server->hasRelayConfig()) &bull; {{ $server->resolvedRelayTag() }}@endif</span>
                                        @elseif($server->isExitNode())
                                            @if($server->hasRelayConfig())
                                                <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-right-from-bracket me-0.5"></i>Exit: {{ $server->resolvedRelayTag() }}</span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-triangle-exclamation me-0.5"></i>{{ __('Exit (Relay belum diset)') }}</span>
                                            @endif
                                        @endif
                                        @if(!$server->is_active)
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.68rem;">{{ __('Nonaktif') }}</span>
                                        @endif
                                        @if($server->is_failed_over)
                                            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.68rem;" title="{{ __('Failover aktif sejak') }} {{ $server->failed_over_at?->format('d M H:i') }}">
                                                <i class="fas fa-route me-0.5"></i>{{ __('FAILOVER AKTIF') }} &rarr; {{ $server->failedOverToServer?->name ?: __('Fallback') }}
                                            </span>
                                        @endif
                                    </div>
                                    <small class="text-muted font-monospace d-block">{{ $server->code }} @if($server->region) &bull; {{ $server->region }} @endif @if($server->public_ip) &bull; {{ $server->public_ip }} @endif</small>
                                    @if($server->fallbackServer || $server->hasCloudflareConfig())
                                        <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1" style="font-size: 0.7rem;">
                                            @if($server->fallbackServer)
                                                <span class="badge bg-info-subtle text-info-emphasis rounded-pill">
                                                    <i class="fas fa-shield-alt me-0.5"></i>Fallback: {{ $server->fallbackServer->code }} ({{ $server->failover_mode }})
                                                </span>
                                            @endif
                                            @if($server->hasCloudflareConfig())
                                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                                    <i class="fas fa-cloud me-0.5"></i>CF DNS ({{ count((array) $server->cf_dns_records) }})
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($server->isApiDriver())
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1"><i class="fas fa-bolt me-1"></i>REST API v1</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2.5 py-1"><i class="fas fa-terminal me-1"></i>Legacy SSH</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="small font-monospace text-body text-truncate" style="max-width: 240px;" title="{{ $server->display_endpoint }}">{{ $server->display_endpoint }}</div>
                                    <small class="text-muted">Timeout: {{ $server->timeout_seconds }}s @if($server->isApiDriver()) &bull; SSL: {{ $server->verify_ssl ? 'On' : 'Off' }} @endif</small>
                                </td>
                                <td class="small">
                                    <div><span class="fw-semibold text-body">{{ $server->products_count }}</span> {{ __('produk') }}</div>
                                    <div class="text-muted"><span class="fw-semibold text-body">{{ $server->vpn_accounts_count }}</span> {{ __('akun') }}</div>
                                </td>
                                <td>
                                    @if($server->last_status === 'online')
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1">
                                            <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>Online ({{ $server->last_ping_ms ? number_format($server->last_ping_ms, 0) . ' ms' : '-' }})
                                        </span>
                                    @elseif($server->last_status === 'offline')
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1" title="{{ $server->last_error }}">
                                            <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>Offline
                                            @if(($server->consecutive_failures ?? 0) > 0)
                                                ({{ $server->consecutive_failures }}/{{ $server->failover_threshold ?: 3 }})
                                            @endif
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1">{{ __('Belum diuji') }}</span>
                                    @endif
                                    @if($server->last_ping_at)
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ $server->last_ping_at->diffForHumans() }}</div>
                                    @endif
                                    @if($server->last_status === 'offline' && $server->last_error)
                                        <div class="text-danger text-truncate mt-0.5" style="max-width: 220px; font-size: 0.7rem;" title="{{ $server->last_error }}">
                                            <i class="fas fa-circle-exclamation me-0.5"></i>{{ $server->last_error }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    @php
                                        $matchedLic = $serverLicenses[$server->id] ?? null;
                                        $licTargetDisplay = $matchedLic
                                            ? ($matchedLic->push_domain ?: ($matchedLic->allowed_ip ?: ($matchedLic->last_ip ?: $server->name)))
                                            : $server->name;
                                    @endphp
                                    <div class="dropdown px-action-dropdown d-inline-block">
                                        <button type="button"
                                                class="btn btn-sm btn-light border rounded-pill px-2.5"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                aria-expanded="false"
                                                title="{{ __('Menu Aksi Server VPN') }}">
                                            <i class="fas fa-bars"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border rounded-4 py-1.5">
                                            @if($server->isApiDriver())
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-recovery-link-server" data-url="{{ route('admin.vpn-servers.recovery-link', $server->id) }}" data-name="{{ $server->name }}">
                                                    <i class="fas fa-key text-success fa-fw"></i>
                                                    <span>{{ __('Panel Admin (15m)') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-pure-api-server" data-status-url="{{ route('admin.vpn-servers.pure-api.status', $server->id) }}" data-update-url="{{ route('admin.vpn-servers.pure-api.update', $server->id) }}" data-recovery-url="{{ route('admin.vpn-servers.recovery-link', $server->id) }}" data-name="{{ $server->name }}">
                                                    <i class="fas fa-shield-halved text-warning fa-fw"></i>
                                                    <span>{{ __('Kontrol Pure API') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-ssh-banner-server" data-show-url="{{ route('admin.vpn-servers.ssh-banner.show', $server->id) }}" data-update-url="{{ route('admin.vpn-servers.ssh-banner.update', $server->id) }}" data-name="{{ $server->name }}">
                                                    <i class="fas fa-terminal text-primary fa-fw"></i>
                                                    <span>{{ __('Banner SSH') }}</span>
                                                </button>
                                            </li>
                                            @endif
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-ping-server" data-url="{{ route('admin.vpn-servers.ping', $server->id) }}" data-name="{{ $server->name }}">
                                                    <i class="fas fa-heartbeat text-info fa-fw"></i>
                                                    <span>{{ __('Test Ping Server') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-diagnose-server" data-url="{{ route('admin.vpn-servers.diagnose', $server->id) }}" data-name="{{ $server->name }}">
                                                    <i class="fas fa-stethoscope text-primary fa-fw"></i>
                                                    <span>{{ __('Diagnostik 5-Tahap') }}</span>
                                                </button>
                                            </li>
                                            @if($server->hasCloudflareConfig())
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-test-cf-server" data-url="{{ route('admin.vpn-servers.test-cloudflare', $server->id) }}" data-name="{{ $server->name }}">
                                                    <i class="fas fa-cloud text-warning fa-fw"></i>
                                                    <span>{{ __('Test Cloudflare DNS') }}</span>
                                                </button>
                                            </li>
                                            @endif

                                            @if($matchedLic)
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-px-remote-update"
                                                        data-update-url="{{ route('admin.panel-licenses.remote-update', $matchedLic->id) }}"
                                                        data-label="{{ $server->name }}"
                                                        data-target="{{ $licTargetDisplay }}">
                                                    <i class="fas fa-cloud-arrow-down text-primary fa-fw"></i>
                                                    <span>{{ __('Update PanelXray (Live Log)') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-px-web-term"
                                                        data-open-url="{{ route('admin.panel-licenses.web-term.open', $matchedLic->id) }}"
                                                        data-full-url="{{ route('admin.panel-licenses.web-term.page', $matchedLic->id) }}"
                                                        data-grant-url="{{ route('admin.panel-licenses.ssh-support.grant', $matchedLic->id) }}"
                                                        data-revoke-url="{{ route('admin.panel-licenses.ssh-support.revoke', $matchedLic->id) }}"
                                                        data-label="{{ $server->name }}"
                                                        data-target="{{ $licTargetDisplay }}">
                                                    <i class="fas fa-terminal text-success fa-fw"></i>
                                                    <span>{{ __('Terminal SSH Web (Live)') }}</span>
                                                </button>
                                            </li>
                                            @endif

                                            @if($server->is_failed_over || $server->fallback_server_id || $servers->count() > 1)
                                            <li><hr class="dropdown-divider my-1"></li>
                                            @endif

                                            @if($server->is_failed_over)
                                            <li>
                                                <form action="{{ route('admin.vpn-servers.failback', $server->id) }}" method="POST" class="m-0" onsubmit="confirmAction(event, @js(__('Kembalikan trafik & DNS Cloudflare ke server :name? Pastikan server sudah Online.', ['name' => $server->name])), @js(__('Konfirmasi Failback')))">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-success fw-semibold">
                                                        <i class="fas fa-undo fa-fw"></i>
                                                        <span>{{ __('Failback ke Server Asal') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            @elseif($server->fallback_server_id)
                                            <li>
                                                <form action="{{ route('admin.vpn-servers.failover', $server->id) }}" method="POST" class="m-0" onsubmit="confirmAction(event, @js(__('Jalankan Failover sekarang dari :src ke :dst? Akun aktif akan dibuatkan di server fallback dengan UUID sama dan DNS Cloudflare (jika ada) akan dialihkan.', ['src' => $server->name, 'dst' => $server->fallbackServer?->name ?: 'Fallback'])), @js(__('Konfirmasi Failover')))">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger fw-semibold">
                                                        <i class="fas fa-route fa-fw"></i>
                                                        <span>{{ __('Jalankan Failover') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            @endif
                                            @if($servers->count() > 1)
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-migrate-server"
                                                        data-action="{{ route('admin.vpn-servers.migrate-accounts', $server->id) }}"
                                                        data-server-id="{{ $server->id }}"
                                                        data-server-name="{{ $server->name }}"
                                                        data-server-code="{{ $server->code }}"
                                                        data-accounts-count="{{ $server->vpn_accounts_count }}"
                                                        data-has-cf="{{ $server->hasCloudflareConfig() ? '1' : '0' }}">
                                                    <i class="fas fa-truck-moving text-secondary fa-fw"></i>
                                                    <span>{{ __('Migrasi Massal Akun') }}</span>
                                                </button>
                                            </li>
                                            @endif

                                            <li><hr class="dropdown-divider my-1"></li>

                                            @if(!$server->is_default)
                                            <li>
                                                <form action="{{ route('admin.vpn-servers.default', $server->id) }}" method="POST" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                        <i class="fas fa-star text-primary fa-fw"></i>
                                                        <span>{{ __('Jadikan Server Default') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            @endif
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-open-relay-config"
                                                        data-action="{{ route('admin.vpn-servers.relay-config', $server->id) }}"
                                                        data-name="{{ $server->name }}"
                                                        data-code="{{ $server->code }}"
                                                        data-role="{{ $server->gateway_role ?: 'standalone' }}"
                                                        data-tag="{{ $server->resolvedRelayTag() }}"
                                                        data-protocol="{{ $server->relay_protocol ?: 'vless' }}"
                                                        data-host="{{ $server->resolvedRelayHost() }}"
                                                        data-port="{{ $server->relay_port ?: 443 }}"
                                                        data-network="{{ $server->relay_network ?: 'ws' }}"
                                                        data-path="{{ $server->relay_path ?: '' }}"
                                                        data-sni="{{ $server->relay_sni ?: '' }}"
                                                        data-allow-insecure="{{ $server->relay_allow_insecure ? '1' : '0' }}"
                                                        data-has-uuid="{{ !empty($server->relay_uuid) ? '1' : '0' }}">
                                                    <i class="fas fa-route text-success fa-fw"></i>
                                                    <span>{{ __('Peran Gateway & Relay') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#editVpnServerModal{{ $server->id }}">
                                                    <i class="fas fa-pen text-secondary fa-fw"></i>
                                                    <span>{{ __('Edit Pengaturan Server') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <form action="{{ route('admin.vpn-servers.destroy', $server->id) }}" method="POST" class="m-0" onsubmit="confirmAction(event, @js(__('Hapus server VPN ini? Akun lokal tetap tersimpan namun tidak lagi terhubung ke server ini.')), @js(__('Hapus Server VPN?')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger">
                                                        <i class="fas fa-trash fa-fw"></i>
                                                        <span>{{ __('Hapus Server') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Collapsible Compact List --}}
            <div class="d-lg-none m3-collapsible-list" id="adminVpnServersAccordion">
                @foreach($servers as $server)
                @php
                    $dotClass = match($server->last_status) {
                        'online' => 'bg-success',
                        'offline' => 'bg-danger',
                        default => 'bg-secondary',
                    };
                @endphp
                <div class="m3-collapsible-card">
                    <div class="m3-compact-row">
                        <button type="button" class="m3-compact-trigger collapsed" data-bs-toggle="collapse" data-bs-target="#srvCollapse{{ $server->id }}" aria-expanded="false">
                            <span class="m3-status-dot {{ $dotClass }}"></span>
                            <div class="min-w-0 flex-grow-1 text-start">
                                <div class="fw-bold text-body text-truncate" style="font-size: 0.9rem;">
                                    {{ $server->name }}
                                    @if($server->is_default)
                                        <span class="badge bg-primary-subtle text-primary ms-1" style="font-size: 0.64rem;">Default</span>
                                    @endif
                                    @if($server->isGatewayPrimary())
                                        <span class="badge bg-success-subtle text-success ms-1" style="font-size: 0.62rem;">Gateway</span>
                                    @elseif($server->isGatewayStandby())
                                        <span class="badge bg-info-subtle text-info-emphasis ms-1" style="font-size: 0.62rem;">Standby</span>
                                    @elseif($server->isExitNode())
                                        <span class="badge {{ $server->hasRelayConfig() ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} ms-1" style="font-size: 0.62rem;">{{ $server->hasRelayConfig() ? $server->resolvedRelayTag() : 'Exit' }}</span>
                                    @endif
                                    @if($server->is_failed_over)
                                        <span class="badge bg-warning text-dark ms-1" style="font-size: 0.62rem;">FAILOVER</span>
                                    @endif
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    {{ $server->isApiDriver() ? 'REST API v1' : 'Legacy SSH' }} &bull; {{ $server->vpn_accounts_count }} {{ __('akun') }}
                                </div>
                            </div>
                            <i class="fas fa-chevron-down m3-compact-chevron"></i>
                        </button>
                        <button type="button" class="m3-compact-action-btn btn-ping-server" data-url="{{ route('admin.vpn-servers.ping', $server->id) }}" data-name="{{ $server->name }}" title="{{ __('Test Koneksi') }}">
                            <i class="fas fa-heartbeat text-info"></i>
                        </button>
                    </div>
                    <div id="srvCollapse{{ $server->id }}" class="collapse" data-bs-parent="#adminVpnServersAccordion">
                        <div class="m3-collapsible-body">
                            <div class="small mb-2">
                                <div class="text-muted">{{ __('Endpoint:') }} <span class="font-monospace text-body text-break">{{ $server->display_endpoint }}</span></div>
                                <div class="text-muted">{{ __('Kode / Region:') }} <span class="text-body">{{ $server->code }} {{ $server->region ? '('.$server->region.')' : '' }}</span></div>
                                @if($server->public_ip)
                                    <div class="text-muted">{{ __('Public IP:') }} <span class="font-monospace text-body">{{ $server->public_ip }}</span></div>
                                @endif
                                @if($server->fallbackServer)
                                    <div class="text-muted">{{ __('Fallback:') }} <span class="text-body fw-semibold">{{ $server->fallbackServer->name }}</span> <span class="badge bg-info-subtle text-info-emphasis rounded-pill">{{ $server->failover_mode }}</span></div>
                                @endif
                                @if($server->is_failed_over)
                                    <div class="text-warning-emphasis fw-semibold mt-1"><i class="fas fa-route me-1"></i>{{ __('FAILOVER AKTIF') }} &rarr; {{ $server->failedOverToServer?->name ?: __('Fallback') }}</div>
                                @endif
                                @if($server->last_error)
                                    <div class="text-danger mt-1"><i class="fas fa-exclamation-circle me-1"></i>{{ $server->last_error }}</div>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-1.5">
                                @if($server->isApiDriver())
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 btn-recovery-link-server" data-url="{{ route('admin.vpn-servers.recovery-link', $server->id) }}" data-name="{{ $server->name }}">
                                    <i class="fas fa-key me-1"></i>{{ __('Panel Admin (15m)') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill flex-grow-1 btn-pure-api-server" data-status-url="{{ route('admin.vpn-servers.pure-api.status', $server->id) }}" data-update-url="{{ route('admin.vpn-servers.pure-api.update', $server->id) }}" data-recovery-url="{{ route('admin.vpn-servers.recovery-link', $server->id) }}" data-name="{{ $server->name }}">
                                    <i class="fas fa-shield-halved me-1"></i>{{ __('Pure API') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 btn-ssh-banner-server" data-show-url="{{ route('admin.vpn-servers.ssh-banner.show', $server->id) }}" data-update-url="{{ route('admin.vpn-servers.ssh-banner.update', $server->id) }}" data-name="{{ $server->name }}">
                                    <i class="fas fa-terminal me-1"></i>{{ __('Banner SSH') }}
                                </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-info rounded-pill flex-grow-1 btn-diagnose-server" data-url="{{ route('admin.vpn-servers.diagnose', $server->id) }}" data-name="{{ $server->name }}">
                                    <i class="fas fa-stethoscope me-1"></i>{{ __('Diagnostik') }}
                                </button>
                                @php $mMatchedLic = $serverLicenses[$server->id] ?? null; @endphp
                                @if($mMatchedLic)
                                @php $mTargetDisp = $mMatchedLic->push_domain ?: ($mMatchedLic->allowed_ip ?: ($mMatchedLic->last_ip ?: $server->name)); @endphp
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 btn-px-remote-update" data-update-url="{{ route('admin.panel-licenses.remote-update', $mMatchedLic->id) }}" data-label="{{ $server->name }}" data-target="{{ $mTargetDisp }}">
                                    <i class="fas fa-cloud-arrow-down me-1"></i>{{ __('Update Live') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-pill flex-grow-1 btn-px-web-term" data-open-url="{{ route('admin.panel-licenses.web-term.open', $mMatchedLic->id) }}" data-full-url="{{ route('admin.panel-licenses.web-term.page', $mMatchedLic->id) }}" data-grant-url="{{ route('admin.panel-licenses.ssh-support.grant', $mMatchedLic->id) }}" data-revoke-url="{{ route('admin.panel-licenses.ssh-support.revoke', $mMatchedLic->id) }}" data-label="{{ $server->name }}" data-target="{{ $mTargetDisp }}">
                                    <i class="fas fa-terminal me-1"></i>{{ __('Terminal Web') }}
                                </button>
                                @endif
                                @if($server->hasCloudflareConfig())
                                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill flex-grow-1 btn-test-cf-server" data-url="{{ route('admin.vpn-servers.test-cloudflare', $server->id) }}" data-name="{{ $server->name }}">
                                    <i class="fas fa-cloud me-1"></i>{{ __('Test CF') }}
                                </button>
                                @endif
                                @if($server->is_failed_over)
                                <form action="{{ route('admin.vpn-servers.failback', $server->id) }}" method="POST" class="flex-grow-1" onsubmit="confirmAction(event, @js(__('Kembalikan trafik & DNS Cloudflare ke server :name?', ['name' => $server->name])), @js(__('Konfirmasi Failback')))">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill w-100 fw-semibold">
                                        <i class="fas fa-undo me-1"></i>{{ __('Failback') }}
                                    </button>
                                </form>
                                @elseif($server->fallback_server_id)
                                <form action="{{ route('admin.vpn-servers.failover', $server->id) }}" method="POST" class="flex-grow-1" onsubmit="confirmAction(event, @js(__('Jalankan Failover sekarang dari :src ke :dst?', ['src' => $server->name, 'dst' => $server->fallbackServer?->name ?: 'Fallback'])), @js(__('Konfirmasi Failover')))">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill w-100 fw-semibold">
                                        <i class="fas fa-route me-1"></i>{{ __('Failover') }}
                                    </button>
                                </form>
                                @endif
                                @if($servers->count() > 1)
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill flex-grow-1 btn-open-migrate-server"
                                        data-action="{{ route('admin.vpn-servers.migrate-accounts', $server->id) }}"
                                        data-server-id="{{ $server->id }}"
                                        data-server-name="{{ $server->name }}"
                                        data-server-code="{{ $server->code }}"
                                        data-accounts-count="{{ $server->vpn_accounts_count }}"
                                        data-has-cf="{{ $server->hasCloudflareConfig() ? '1' : '0' }}">
                                    <i class="fas fa-truck-moving me-1"></i>{{ __('Migrasi Massal') }}
                                </button>
                                @endif
                                <button type="button"
                                        class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 btn-open-relay-config"
                                        data-action="{{ route('admin.vpn-servers.relay-config', $server->id) }}"
                                        data-name="{{ $server->name }}"
                                        data-code="{{ $server->code }}"
                                        data-role="{{ $server->gateway_role ?: 'standalone' }}"
                                        data-tag="{{ $server->resolvedRelayTag() }}"
                                        data-protocol="{{ $server->relay_protocol ?: 'vless' }}"
                                        data-host="{{ $server->resolvedRelayHost() }}"
                                        data-port="{{ $server->relay_port ?: 443 }}"
                                        data-network="{{ $server->relay_network ?: 'ws' }}"
                                        data-path="{{ $server->relay_path ?: '' }}"
                                        data-sni="{{ $server->relay_sni ?: '' }}"
                                        data-allow-insecure="{{ $server->relay_allow_insecure ? '1' : '0' }}"
                                        data-has-uuid="{{ !empty($server->relay_uuid) ? '1' : '0' }}">
                                    <i class="fas fa-route me-1"></i>{{ __('Gateway/Relay') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1" data-bs-toggle="modal" data-bs-target="#editVpnServerModal{{ $server->id }}">
                                    <i class="fas fa-pen me-1"></i>{{ __('Edit') }}
                                </button>
                                @if(!$server->is_default)
                                <form action="{{ route('admin.vpn-servers.default', $server->id) }}" method="POST" class="flex-grow-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill w-100">
                                        <i class="fas fa-star me-1"></i>{{ __('Default') }}
                                    </button>
                                </form>
                                @endif
                                <form action="{{ route('admin.vpn-servers.destroy', $server->id) }}" method="POST" onsubmit="confirmAction(event, @js(__('Hapus server VPN ini?')), @js(__('Hapus Server VPN?')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 3: AKTIVITAS TRAFFIC LIVE (SITUS & APLIKASI USER XRAY)            --}}
    {{-- ===================================================================== --}}
    <div class="tab-pane fade {{ $isActivityTab ? 'show active' : '' }}" id="pane-vpn-activity" role="tabpanel" aria-labelledby="tab-vpn-activity-btn">
        {{-- KPI Summary Strip (Desktop 4-Col Grid / Mobile M3 Swipeable Carousel) --}}
        <div class="m3-kpi-carousel mb-3" data-m3-carousel="vpn-activity-kpi">
            <div class="row g-2 g-md-3 m3-kpi-carousel-track">
                <div class="col-6 col-xl-3 m3-kpi-carousel-slide">
                    <div class="card h-100">
                        <div class="card-body py-3 px-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-semibold">{{ __('User Xray Aktif') }}</span>
                                <span class="m3-live-dot" id="actKpiLiveDot" aria-hidden="true"></span>
                            </div>
                            <div class="fs-4 fw-bold text-body m3-tabular-nums" id="actKpiUsers">-</div>
                            <div class="small text-muted mt-1" id="actKpiUsersSub">{{ __('Memuat data live...') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3 m3-kpi-carousel-slide">
                    <div class="card h-100">
                        <div class="card-body py-3 px-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-semibold">{{ __('Aplikasi Terpopuler') }}</span>
                                <i class="fas fa-fire text-warning" id="actKpiTopAppIcon"></i>
                            </div>
                            <div class="fs-5 fw-bold text-body text-truncate" id="actKpiTopApp">-</div>
                            <div class="small text-muted mt-1" id="actKpiTopAppSub">{{ __('Dalam rentang terpilih') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3 m3-kpi-carousel-slide">
                    <div class="card h-100">
                        <div class="card-body py-3 px-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-semibold">{{ __('Total Koneksi') }}</span>
                                <i class="fas fa-arrows-left-right text-primary"></i>
                            </div>
                            <div class="fs-4 fw-bold text-body m3-tabular-nums" id="actKpiConnections">-</div>
                            <div class="small text-muted mt-1" id="actKpiConnectionsSub">{{ __('Domain & tujuan unik') }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3 m3-kpi-carousel-slide">
                    <div class="card h-100">
                        <div class="card-body py-3 px-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-semibold">{{ __('Koneksi Diblokir') }}</span>
                                <i class="fas fa-shield-halved text-danger"></i>
                            </div>
                            <div class="fs-4 fw-bold text-danger m3-tabular-nums" id="actKpiBlocked">-</div>
                            <div class="small text-muted mt-1" id="actKpiBlockedSub">{{ __('Iklan / Torrent / Private IP') }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="m3-kpi-carousel-dots d-md-none" aria-hidden="true"></div>
        </div>

        {{-- Server Warnings & Protocol Disclosure --}}
        <div id="vpnActivityWarnings" class="d-flex flex-column gap-2 mb-3 d-none"></div>

        <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 rounded-4 small">
            <div class="d-flex align-items-center gap-2 text-body-secondary">
                <i class="fas fa-circle-info text-primary flex-shrink-0"></i>
                <span>{{ __('Menampilkan situs & aplikasi dari Xray Access Log (VLESS, VMess, Trojan, Shadowsocks). Koneksi SSH Tunnel terenkripsi langsung ke daemon SSH sehingga hanya IP login yang tercatat di Pantau Log Device.') }}</span>
            </div>
            <div class="d-flex align-items-center gap-2 text-muted text-nowrap ms-auto">
                <span id="actNoiseMeta" class="d-none"></span>
                <span><i class="far fa-clock me-1"></i><span id="actLastUpdated">-</span></span>
            </div>
        </div>

        {{-- Filter & Control Card --}}
        <div class="card mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-6 col-lg-3">
                        <select id="actFilterServer" class="form-select form-select-sm rounded-pill">
                            <option value="">{{ __('Semua Server PanelXray') }} ({{ $apiServersList->count() }})</option>
                            @foreach($apiServersList as $srv)
                                <option value="{{ $srv->id }}" @selected(($activityInitialServer ?? null) === $srv->id)>{{ $srv->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2">
                        <select id="actFilterWindow" class="form-select form-select-sm rounded-pill">
                            <option value="5">{{ __('5 Menit Terakhir') }}</option>
                            <option value="15" selected>{{ __('15 Menit Terakhir') }}</option>
                            <option value="30">{{ __('30 Menit Terakhir') }}</option>
                            <option value="60">{{ __('1 Jam Terakhir') }}</option>
                            <option value="120">{{ __('2 Jam Terakhir') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-lg-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 rounded-start-pill"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="actFilterSearch" class="form-control border-start-0 rounded-end-pill" placeholder="{{ __('Cari username, pemilik, situs, atau aplikasi...') }}">
                        </div>
                    </div>
                    <div class="col-12 col-lg-3 d-flex align-items-center justify-content-lg-end gap-2">
                        <div class="form-check form-switch m-0 d-inline-flex align-items-center gap-2">
                            <input class="form-check-input m-0" type="checkbox" role="switch" id="actFilterHideNoise" checked>
                            <label class="form-check-label small fw-semibold text-body-secondary" for="actFilterHideNoise">{{ __('Sembunyikan DNS/Sistem') }}</label>
                        </div>
                    </div>
                </div>

                {{-- Active Username Filter Pill (when jumping from Tab 1 or clicking a user) --}}
                <div id="actActiveUserFilterBar" class="d-none mt-2 pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                    <span class="small text-muted">{{ __('Filter akun spesifik:') }}</span>
                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2 d-inline-flex align-items-center gap-2">
                        <i class="fas fa-user"></i>
                        <span id="actActiveUserLabel"></span>
                        <button type="button" id="btnClearActUserFilter" class="btn-close" style="font-size: 0.62rem;" aria-label="{{ __('Hapus filter user') }}"></button>
                    </span>
                </div>

                {{-- Category Filter Chips (Horizontal scroll on Mobile, Wrap on Desktop) --}}
                <div class="m3-activity-cat-strip mt-3" id="actCategoryStrip" role="group" aria-label="{{ __('Filter kategori aplikasi') }}">
                    <button type="button" class="m3-activity-cat-chip is-active" data-cat="all">
                        <i class="fas fa-layer-group"></i>
                        <span>{{ __('Semua') }}</span>
                    </button>
                    @foreach(($activityCategories ?? []) as $cat)
                        <button type="button" class="m3-activity-cat-chip" data-cat="{{ $cat['key'] }}">
                            <i class="{{ $cat['icon'] }}"></i>
                            <span>{{ $cat['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Section 1: Top Aplikasi & Situs Sedang Diakses (Interactive Filter Chips) --}}
        <div class="card mb-3 d-none" id="actTopAppsCard">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-chart-pie text-primary"></i>
                        <h6 class="fw-bold mb-0">{{ __('Top Aplikasi & Situs Sedang Diakses') }}</h6>
                    </div>
                    <button type="button" id="btnClearActAppFilter" class="btn btn-link btn-sm text-decoration-none p-0 d-none">
                        <i class="fas fa-times-circle me-1"></i>{{ __('Reset Filter Aplikasi') }}
                    </button>
                </div>
                <div class="m3-activity-app-grid" id="actTopAppsList"></div>
            </div>
        </div>

        {{-- Section 2: Main Data Card with Segmented View Switch --}}
        <div class="card">
            <div class="card-header bg-transparent py-3 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="m3-activity-segmented" role="tablist" aria-label="{{ __('Mode tampilan aktivitas') }}">
                    <button type="button" class="m3-activity-seg-btn is-active" id="actSegBtnUsers" data-view="users" role="tab" aria-selected="true">
                        <i class="fas fa-users"></i>
                        <span>{{ __('Per User Aktif') }}</span>
                        <span class="badge rounded-pill bg-primary-subtle text-primary" id="actCountUsers">0</span>
                    </button>
                    <button type="button" class="m3-activity-seg-btn" id="actSegBtnStream" data-view="stream" role="tab" aria-selected="false">
                        <i class="fas fa-wave-square"></i>
                        <span>{{ __('Live Stream') }}</span>
                        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis" id="actCountStream">0</span>
                    </button>
                </div>
                <span class="small text-muted" id="actViewHint">{{ __('Klik baris atau aplikasi untuk melihat detail koneksi user') }}</span>
            </div>

            <div class="card-body p-0">
                {{-- Loading Skeleton --}}
                <div id="actLoadingState" class="p-4 text-center">
                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Menarik data aktivitas Xray dari server PanelXray...') }}</div>
                </div>

                {{-- Empty State --}}
                <div id="actEmptyState" class="p-5 text-center d-none">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mb-3" style="width: 56px; height: 56px;">
                        <i class="fas fa-tower-broadcast fs-4"></i>
                    </div>
                    <h6 class="fw-bold mb-1" id="actEmptyTitle">{{ __('Belum Ada Aktivitas Traffic Xray') }}</h6>
                    <p class="small text-muted mb-3 mx-auto" style="max-width: 440px;" id="actEmptyDesc">{{ __('Belum ada koneksi Xray tercatat dalam rentang waktu ini, atau tidak ada data yang cocok dengan filter aktif.') }}</p>
                    <button type="button" id="btnActResetAllFilters" class="btn btn-outline-primary btn-sm rounded-pill px-3 d-none">
                        <i class="fas fa-rotate-left me-1"></i>{{ __('Reset Semua Filter') }}
                    </button>
                </div>

                {{-- Mode 1: Per User Aktif ("Siapa Buka Apa") --}}
                <div id="actViewUsers" class="d-none">
                    {{-- Desktop Table --}}
                    <div class="table-responsive d-none d-lg-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">{{ __('User VPN & Pemilik') }}</th>
                                    <th>{{ __('Server & Protokol') }}</th>
                                    <th>{{ __('Aplikasi & Situs Sedang Dibuka') }}</th>
                                    <th class="text-end">{{ __('Koneksi & Terakhir Aktif') }}</th>
                                    <th class="text-end pe-3">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody id="actUsersTableBody"></tbody>
                        </table>
                    </div>
                    {{-- Mobile M3 Collapsible Cards --}}
                    <div class="d-lg-none p-3 d-flex flex-column gap-2" id="actUsersMobileList"></div>
                </div>

                {{-- Mode 2: Live Stream Koneksi Terbaru --}}
                <div id="actViewStream" class="d-none">
                    {{-- Desktop Table --}}
                    <div class="table-responsive d-none d-lg-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">{{ __('Waktu') }}</th>
                                    <th>{{ __('User VPN') }}</th>
                                    <th>{{ __('Server') }}</th>
                                    <th>{{ __('Aplikasi & Kategori') }}</th>
                                    <th>{{ __('Domain / Tujuan') }}</th>
                                    <th class="text-end pe-3">{{ __('Rute') }}</th>
                                </tr>
                            </thead>
                            <tbody id="actStreamTableBody"></tbody>
                        </table>
                    </div>
                    {{-- Mobile Compact Feed Cards --}}
                    <div class="d-lg-none p-3 d-flex flex-column gap-2" id="actStreamMobileList"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 4: TEMPLATE SNI / BUG HOST VPN (ADMIN CRUD)                       --}}
    {{-- ===================================================================== --}}
    <div class="tab-pane fade {{ $isSniTab ? 'show active' : '' }}" id="pane-vpn-sni-templates" role="tabpanel" aria-labelledby="tab-vpn-sni-btn">
        @php
            $activeSniCount = $sniPresetsList->where('is_active', true)->count();
        @endphp

        <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 py-2.5 px-3 mb-3 rounded-4 small">
            <div class="d-flex align-items-center gap-2 text-body-secondary">
                <i class="fas fa-wand-magic-sparkles text-primary flex-shrink-0"></i>
                <span>{{ __('Kelola daftar template SNI / Bug Host (seperti TikTok, Zoom, Iflix, atau custom). Perubahan otomatis berlaku pada form Checkout, Detail Pesanan, Akun VPN Saya, dan Modal Config & QR.') }}</span>
            </div>
            <div class="d-flex align-items-center gap-2 ms-auto text-nowrap">
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-2.5 py-1">{{ $activeSniCount }} {{ __('Aktif') }}</span>
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis px-2.5 py-1">{{ $sniPresetsList->count() }} {{ __('Total') }}</span>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                {{-- Desktop Table --}}
                <div class="table-responsive d-none d-lg-block">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">{{ __('Template & Key') }}</th>
                                <th>{{ __('Mode SNI') }}</th>
                                <th>{{ __('Bug Host / Entry Config') }}</th>
                                <th>{{ __('Preview Routing') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end pe-3">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sniPresetsList as $preset)
                            @php
                                $pType = (string) ($preset['type'] ?? 'wildcard');
                                $pHost = $preset['host'] ?? null;
                                $pIsSys = !empty($preset['is_system']);
                                $pIsAct = !empty($preset['is_active']);
                                $pId = $preset['id'] ?? null;
                                $typeBadge = match($pType) {
                                    'default' => ['bg' => 'secondary-subtle', 'text' => 'secondary-emphasis', 'label' => __('Default')],
                                    'sni_only' => ['bg' => 'info-subtle', 'text' => 'info-emphasis', 'label' => __('SNI Only')],
                                    default => ['bg' => 'primary-subtle', 'text' => 'primary-emphasis', 'label' => __('Wildcard')],
                                };
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-body d-flex align-items-center gap-1.5 flex-wrap">
                                        <span>{{ $preset['short_label'] }}</span>
                                        @if($pIsSys)
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.64rem;">{{ __('Sistem') }}</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted d-flex align-items-center gap-2">
                                        <span class="font-monospace">key: {{ $preset['key'] }}</span>
                                        @if(!empty($preset['tag']))
                                            <span>&bull; Tag: <strong>{{ $preset['tag'] }}</strong></span>
                                        @endif
                                        <span>&bull; #{{ $preset['sort_order'] ?? 0 }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill bg-{{ $typeBadge['bg'] }} text-{{ $typeBadge['text'] }} px-2.5 py-1">{{ $typeBadge['label'] }}</span>
                                </td>
                                <td>
                                    @if($pHost)
                                        <code class="small px-2 py-1 rounded-3 bg-body-tertiary text-body border">{{ $pHost }}</code>
                                    @else
                                        <span class="small text-muted fst-italic">{{ __('Domain server asli') }}</span>
                                    @endif
                                </td>
                                <td class="small text-muted font-monospace" style="font-size: 0.72rem;">
                                    @if($pType === 'wildcard' && $pHost)
                                        <div>Addr: <span class="text-body">{{ $pHost }}</span></div>
                                        <div>SNI: <span class="text-body">{{ $pHost }}.server.tld</span></div>
                                    @elseif($pType === 'sni_only' && $pHost)
                                        <div>Addr: <span class="text-body">server.tld</span></div>
                                        <div>SNI: <span class="text-body">{{ $pHost }}</span></div>
                                    @else
                                        <div>Addr/SNI: <span class="text-body">server.tld</span></div>
                                    @endif
                                </td>
                                <td>
                                    @if($pIsAct)
                                        <span class="badge rounded-pill bg-success-subtle text-success px-2.5 py-1">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary px-2.5 py-1">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @if($pId)
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold btn-open-edit-sni-preset"
                                                data-action="{{ route('admin.vpn-accounts.sni-presets.update', $pId) }}"
                                                data-name="{{ $preset['name'] }}"
                                                data-tag="{{ $preset['tag'] }}"
                                                data-type="{{ $pType }}"
                                                data-host="{{ $pHost ?? '' }}"
                                                data-description="{{ $preset['description'] ?? '' }}"
                                                data-sort-order="{{ $preset['sort_order'] ?? 10 }}"
                                                data-is-active="{{ $pIsAct ? '1' : '0' }}"
                                                data-is-system="{{ $pIsSys ? '1' : '0' }}">
                                            <i class="fas fa-pen me-1"></i>{{ __('Edit') }}
                                        </button>
                                        @if(!$pIsSys)
                                            <form action="{{ route('admin.vpn-accounts.sni-presets.toggle', $pId) }}" method="POST" class="d-inline m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" title="{{ $pIsAct ? __('Nonaktifkan') : __('Aktifkan') }}">
                                                    <i class="fas {{ $pIsAct ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.vpn-accounts.sni-presets.destroy', $pId) }}" method="POST" class="d-inline m-0" onsubmit="confirmAction(event, @js(__('Hapus template SNI ini? Akun lama yang memakai template ini akan fallback aman ke Default SNI.')), @js(__('Hapus Template SNI?')))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="{{ __('Hapus Template') }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile M3 Cards --}}
                <div class="d-lg-none p-3 d-flex flex-column gap-2.5">
                    @foreach($sniPresetsList as $preset)
                    @php
                        $pType = (string) ($preset['type'] ?? 'wildcard');
                        $pHost = $preset['host'] ?? null;
                        $pIsSys = !empty($preset['is_system']);
                        $pIsAct = !empty($preset['is_active']);
                        $pId = $preset['id'] ?? null;
                        $typeBadge = match($pType) {
                            'default' => ['bg' => 'secondary-subtle', 'text' => 'secondary-emphasis', 'label' => __('Default')],
                            'sni_only' => ['bg' => 'info-subtle', 'text' => 'info-emphasis', 'label' => __('SNI Only')],
                            default => ['bg' => 'primary-subtle', 'text' => 'primary-emphasis', 'label' => __('Wildcard')],
                        };
                    @endphp
                    <div class="m3-activity-user-card">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-1.5">
                            <div class="min-w-0">
                                <div class="fw-bold text-body d-flex align-items-center gap-1.5 flex-wrap">
                                    <span>{{ $preset['short_label'] }}</span>
                                    @if($pIsSys)
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.62rem;">{{ __('Sistem') }}</span>
                                    @endif
                                </div>
                                <div class="small text-muted font-monospace mt-0.5">key: {{ $preset['key'] }} &bull; #{{ $preset['sort_order'] ?? 0 }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="badge rounded-pill bg-{{ $typeBadge['bg'] }} text-{{ $typeBadge['text'] }}" style="font-size: 0.68rem;">{{ $typeBadge['label'] }}</span>
                                <span class="badge rounded-pill {{ $pIsAct ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.68rem;">{{ $pIsAct ? __('Aktif') : __('Nonaktif') }}</span>
                            </div>
                        </div>
                        <div class="p-2 rounded-3 bg-body-tertiary border mb-2 m3-activity-host">
                            @if($pHost)
                                <div class="text-body fw-semibold">{{ $pHost }}</div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    {{ $pType === 'wildcard' ? ('SNI: ' . $pHost . '.server.tld') : ('Addr: server.tld • SNI: ' . $pHost) }}
                                </div>
                            @else
                                <span class="text-muted fst-italic">{{ __('Domain server asli (tanpa bug host)') }}</span>
                            @endif
                        </div>
                        @if($pId)
                        <div class="d-flex align-items-center gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 fw-semibold btn-open-edit-sni-preset"
                                    data-action="{{ route('admin.vpn-accounts.sni-presets.update', $pId) }}"
                                    data-name="{{ $preset['name'] }}"
                                    data-tag="{{ $preset['tag'] }}"
                                    data-type="{{ $pType }}"
                                    data-host="{{ $pHost ?? '' }}"
                                    data-description="{{ $preset['description'] ?? '' }}"
                                    data-sort-order="{{ $preset['sort_order'] ?? 10 }}"
                                    data-is-active="{{ $pIsAct ? '1' : '0' }}"
                                    data-is-system="{{ $pIsSys ? '1' : '0' }}">
                                <i class="fas fa-pen me-1"></i>{{ __('Edit Template') }}
                            </button>
                            @if(!$pIsSys)
                                <form action="{{ route('admin.vpn-accounts.sni-presets.toggle', $pId) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="{{ $pIsAct ? __('Nonaktifkan') : __('Aktifkan') }}">
                                        <i class="fas {{ $pIsAct ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.vpn-accounts.sni-presets.destroy', $pId) }}" method="POST" class="m-0" onsubmit="confirmAction(event, @js(__('Hapus template SNI ini?')), @js(__('Hapus Template SNI?')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="{{ __('Hapus') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@push('modals')
@include('admin.panel_licenses.partials.remote_ops_modals')
{{-- ===================================================================== --}}
{{-- M3 ACTION SHEET MODAL FOR ADMIN VPN ACCOUNT ROW ACTIONS               --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="adminVpnActionSheetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 420px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold font-monospace mb-0" id="sheetAdminVpnUser">-</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="sheetAdminVpnProto">-</span>
                    </div>
                    <div class="small text-muted mt-0.5" id="sheetAdminVpnMeta">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-1 pb-4">
                <div class="m3-sheet-action-list">
                    <button type="button" class="m3-sheet-action-tile" id="sheetBtnViewConfig">
                        <span class="m3-sheet-action-icon bg-info-subtle text-info">
                            <i class="fas fa-qrcode"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Lihat Config & QR Code') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Otomatis menarik detail konfigurasi jika belum tersimpan') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <button type="button" class="m3-sheet-action-tile" id="sheetBtnDevices">
                        <span class="m3-sheet-action-icon bg-primary-subtle text-primary">
                            <i class="fas fa-satellite-dish"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Pantau Log Device') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Lihat IP aktif, riwayat koneksi & status strike limit') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <button type="button" class="m3-sheet-action-tile" id="sheetBtnActivity">
                        <span class="m3-sheet-action-icon bg-info-subtle text-info">
                            <i class="fas fa-globe"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Pantau Situs / App') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Lihat situs & aplikasi live yang sedang dibuka user Xray') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <button type="button" class="m3-sheet-action-tile" id="sheetBtnTransferOwner">
                        <span class="m3-sheet-action-icon bg-info-subtle text-info">
                            <i class="fas fa-user-pen"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Ubah Pemilik') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Pindahkan kepemilikan akun VPN ke user website lain') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <button type="button" class="m3-sheet-action-tile" id="sheetBtnMoveServer">
                        <span class="m3-sheet-action-icon bg-primary-subtle text-primary">
                            <i class="fas fa-right-left"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Pindah Server') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Pindahkan akun ke server VPS lain & beri tahu pelanggan') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <form id="sheetFormNotify" method="POST" class="d-none m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_notify" data-bg-title="{{ __('Kirim Pengingat Expired') }}" data-bg-reload="false">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-warning-subtle text-warning-emphasis">
                                <i class="fas fa-bell"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Kirim Pengingat Expired') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Kirim notifikasi Telegram (Renew) & Notification Hub') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <button type="button" class="m3-sheet-action-tile" id="sheetBtnSuspend">
                        <span class="m3-sheet-action-icon bg-warning-subtle text-warning-emphasis">
                            <i class="fas fa-ban"></i>
                        </span>
                        <span class="m3-sheet-action-text">
                            <span class="m3-sheet-action-title">{{ __('Suspend Akun (Kunci Admin)') }}</span>
                            <span class="m3-sheet-action-sub">{{ __('Pelanggan tidak dapat membuka suspend sendiri') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted small"></i>
                    </button>

                    <form id="sheetFormUnsuspend" method="POST" class="d-none m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_unsuspend" data-bg-title="{{ __('Mengaktifkan Akun VPN') }}">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-success-subtle text-success">
                                <i class="fas fa-play"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Aktifkan Kembali (Buka Suspend)') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Pulihkan akses akun VPN pada server') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <form id="sheetFormSync" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_sync" data-bg-title="{{ __('Sinkronisasi Akun VPN') }}">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-secondary-subtle text-secondary">
                                <i class="fas fa-rotate"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Sync dari Panel VPN') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Perbarui masa aktif, kuota & link konfigurasi terbaru') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <form id="sheetFormRetry" method="POST" class="d-none m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_retry" data-bg-title="{{ __('Provisioning Ulang Akun VPN') }}">
                        @csrf
                        <button type="submit" class="m3-sheet-action-tile">
                            <span class="m3-sheet-action-icon bg-warning-subtle text-warning-emphasis">
                                <i class="fas fa-redo"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Retry Provisioning') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Ulangi pembuatan akun pada server panel VPN') }}</span>
                            </span>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </button>
                    </form>

                    <form id="sheetFormDelete" method="POST" class="m-0 no-loader" data-bg-task="true" data-bg-type="admin_vpn_delete" data-bg-title="{{ __('Menghapus Akun VPN') }}" onsubmit="bootstrap.Modal.getInstance(document.getElementById('adminVpnActionSheetModal'))?.hide(); confirmAction(event, @js(__('Hapus permanen akun VPN ini dari server VPS & database?')), @js(__('Hapus Akun VPN?')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="m3-sheet-action-tile is-danger">
                            <span class="m3-sheet-action-icon bg-danger-subtle text-danger">
                                <i class="fas fa-trash"></i>
                            </span>
                            <span class="m3-sheet-action-text">
                                <span class="m3-sheet-action-title">{{ __('Hapus Permanen') }}</span>
                                <span class="m3-sheet-action-sub">{{ __('Menghapus akun dari VPS dan database lokal') }}</span>
                            </span>
                            <i class="fas fa-chevron-right small opacity-75"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- ADMIN DEVICE ACTIVITY LOG MODAL (LAZY AJAX ON-DEMAND)                 --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="adminVpnDeviceLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 22px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-satellite-dish text-primary"></i>
                        <span id="devLogModalTitle">{{ __('Log Device VPN') }}</span>
                    </h5>
                    <div class="small text-muted" id="devLogModalSub">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-1.5" role="group" aria-label="{{ __('Rentang Log') }}">
                        <button type="button" class="btn btn-sm btn-light border text-body rounded-pill px-3 fw-semibold btn-devlog-window" data-window="5">5 {{ __('Menit') }}</button>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold btn-devlog-window active" data-window="60">1 {{ __('Jam') }}</button>
                        <button type="button" class="btn btn-sm btn-light border text-body rounded-pill px-3 fw-semibold btn-devlog-window" data-window="1440">24 {{ __('Jam') }}</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold" id="btnRefreshDevLog">
                        <i class="fas fa-rotate me-1"></i>{{ __('Refresh') }}
                    </button>
                </div>

                <div id="devLogLoading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Membaca log perangkat dari server VPN...') }}</div>
                </div>

                <div id="devLogError" class="alert alert-danger border-0 small d-none" style="border-radius: 14px;"></div>

                <div id="devLogContent" class="d-none">
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="p-2.5 rounded-4 border text-center" style="background: var(--surface-container-low);">
                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('Online Sekarang') }}</div>
                                <div class="fs-5 fw-bold text-success" id="devLogOnlineCount">0 / 1</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-4 border text-center" style="background: var(--surface-container-low);">
                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('IP Terdeteksi') }}</div>
                                <div class="fs-5 fw-bold text-body" id="devLogRecentCount">0</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-4 border text-center" style="background: var(--surface-container-low);">
                                <div class="text-muted" style="font-size: 0.7rem;">{{ __('Strike Limit') }}</div>
                                <div class="fs-5 fw-bold text-warning-emphasis" id="devLogStrikeCount">0 / 4</div>
                            </div>
                        </div>
                    </div>

                    <div id="devLogLoopbackHint" class="alert alert-warning border-0 py-2 px-3 small mb-2.5 d-none" style="border-radius: 12px;">
                        <i class="fas fa-circle-info me-1"></i>{{ __('Server mencatat koneksi dari proxy lokal (127.0.0.1). Jalankan cek-update terbaru di VPS VPN lalu reconnect 1x dari perangkat agar IP publik asli tercatat dari Nginx ke Xray.') }}
                    </div>

                    <div id="devLogEmpty" class="text-center text-muted small py-3 d-none">
                        <i class="fas fa-check-circle text-success me-1"></i>{{ __('Belum ada aktivitas perangkat tercatat pada rentang waktu ini.') }}
                    </div>

                    <div class="table-responsive rounded-3 border mb-3 d-none" id="devLogTableWrap">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="bg-body-tertiary">
                                <tr>
                                    <th class="ps-3">{{ __('IP / Sesi') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Sumber') }}</th>
                                    <th>{{ __('Aktivitas') }}</th>
                                    <th class="pe-3">{{ __('Terakhir Aktif') }}</th>
                                </tr>
                            </thead>
                            <tbody id="devLogTableBody"></tbody>
                        </table>
                    </div>

                    <div id="devLogViolationsWrap" class="d-none">
                        <div class="small fw-bold text-danger mb-1.5"><i class="fas fa-triangle-exclamation me-1"></i>{{ __('Riwayat Pelanggaran Limit IP (log-limit.txt)') }}</div>
                        <div id="devLogViolationsList" class="p-2.5 rounded-3 border bg-body-tertiary font-monospace" style="font-size: 0.72rem; max-height: 150px; overflow-y: auto;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- ADMIN TRANSFER VPN ACCOUNT OWNERSHIP MODAL                            --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="adminVpnTransferOwnerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 22px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-user-pen text-info"></i>
                        <span>{{ __('Ubah Pemilik Akun VPN') }}</span>
                    </h5>
                    <div class="small text-muted" id="transferVpnSub">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="adminVpnTransferOwnerForm" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_transfer" data-bg-title="{{ __('Memindahkan Pemilik Akun VPN') }}">
                @csrf
                <input type="hidden" name="target_user_id" id="transferTargetUserId" value="">
                <div class="modal-body pt-2">
                    <div class="p-2.5 rounded-4 border mb-3 d-flex align-items-center justify-content-between gap-2" style="background: var(--surface-container-low);">
                        <div class="min-w-0">
                            <div class="text-muted" style="font-size: 0.72rem;">{{ __('Pemilik Saat Ini') }}</div>
                            <div class="fw-bold text-body small text-truncate" id="transferCurrentOwnerName">-</div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill font-monospace flex-shrink-0" id="transferVpnUserBadge">-</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-body mb-1.5">
                            <i class="fas fa-user-check text-success me-1"></i>{{ __('Pilih Pemilik Baru (User Website)') }} <span class="text-danger">*</span>
                        </label>

                        <div id="transferSelectedUserChip" class="alert alert-success border d-none align-items-center justify-content-between p-2 mb-2" style="border-radius: 12px;">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="min-w-0">
                                    <strong class="d-block text-body small text-truncate" id="transferSelectedUserName">-</strong>
                                    <span class="text-muted d-block text-truncate" style="font-size: 0.72rem;" id="transferSelectedUserDetail">-</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill flex-shrink-0" id="btnClearTransferUser" style="font-size: 0.72rem;">
                                <i class="fas fa-times me-1"></i>{{ __('Ganti') }}
                            </button>
                        </div>

                        <div id="transferUserSearchWrap">
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text bg-body-tertiary border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" id="transferUserSearchInput" class="form-control border-start-0" placeholder="{{ __('Cari nama, @username, email, atau Telegram ID...') }}" autocomplete="off">
                            </div>
                            <div id="transferUserSearchResults" class="bg-body-tertiary border rounded-3 p-1 overflow-auto" style="max-height: 190px;">
                                @forelse($customers as $c)
                                    <div class="transfer-user-item d-flex align-items-center justify-content-between p-2 rounded-2"
                                         style="cursor: pointer;"
                                         data-id="{{ $c->id }}"
                                         data-name="{{ $c->full_name ?: $c->username }}"
                                         data-username="{{ $c->username }}"
                                         data-tg="{{ $c->telegram_id ?: '-' }}">
                                        <div class="min-w-0">
                                            <div class="small fw-semibold text-body text-truncate">{{ $c->full_name ?: $c->username }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                                                @if($c->username) @<span>{{ $c->username }}</span> @endif
                                                @if($c->telegram_id) &bull; TG: <code>{{ $c->telegram_id }}</code> @endif
                                            </div>
                                        </div>
                                        <span class="badge bg-secondary-subtle text-body rounded-pill flex-shrink-0 transfer-role-badge" style="font-size: 0.65rem;">{{ ucfirst($c->role) }}</span>
                                    </div>
                                @empty
                                    <div class="p-2 text-center text-muted small">{{ __('Ketik untuk mencari user...') }}</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-body mb-1">{{ __('Catatan Audit (Opsional)') }}</label>
                        <input type="text" name="note" id="transferOwnerNote" class="form-control form-control-sm" maxlength="255" placeholder="{{ __('Contoh: Dipindahkan atas permintaan pelanggan') }}">
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="notify_new_owner" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="transferNotifyNewOwner" name="notify_new_owner" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="transferNotifyNewOwner">{{ __('Kirim notifikasi ke Notification Hub pemilik baru') }}</label>
                    </div>

                    <div class="alert alert-info border-0 py-2 px-3 small mb-0" style="border-radius: 12px;">
                        <i class="fas fa-shield-halved me-1"></i>{{ __('Koneksi VPN tidak akan terputus. Setelah dipindahkan, akun langsung muncul di menu Akun VPN Saya milik pemilik baru dan tidak lagi tampil pada pemilik lama.') }}
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" id="btnSubmitTransferOwner" disabled>
                        <i class="fas fa-right-left me-1"></i>{{ __('Pindahkan Kepemilikan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- CREATE MANUAL VPN ACCOUNT MODAL (WITH CUSTOMER PICKER & BILLING MODE) --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="adminCreateVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle text-primary me-2"></i>{{ __('Buat Akun VPN Manual') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.vpn-accounts.store') }}" method="POST" id="adminCreateVpnForm" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_create" data-bg-title="{{ __('Membuat Akun VPN Manual') }}">
                @csrf
                <input type="hidden" name="customer_id" id="vpnCreateCustomerId" value="">
                <div class="modal-body pt-2">
                    {{-- 1. Pemilik Akun (Customer Picker with Live Search) --}}
                    <div class="mb-3 p-3 rounded-4 border" style="background: var(--surface-container-low);">
                        <label class="form-label small fw-bold text-body d-block mb-2">
                            <i class="fas fa-user-tag text-primary me-1"></i>{{ __('Pemilik Akun VPN') }}
                        </label>
                        <div class="d-flex flex-wrap gap-3 mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="assign_target" id="vpnAssignSelf" value="self" checked>
                                <label class="form-check-label small fw-semibold" for="vpnAssignSelf" style="cursor: pointer;">
                                    <i class="fas fa-user-shield text-muted me-1"></i>{{ __('Saya Sendiri (Admin)') }}
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="assign_target" id="vpnAssignCustomer" value="customer">
                                <label class="form-check-label small fw-semibold" for="vpnAssignCustomer" style="cursor: pointer;">
                                    <i class="fas fa-user-check text-success me-1"></i>{{ __('Tugaskan ke Customer Tertentu') }}
                                </label>
                            </div>
                        </div>

                        <div id="vpnCustomerPickerBox" class="d-none mt-2 pt-2 border-top">
                            {{-- Selected Customer Chip --}}
                            <div id="vpnSelectedCustomerChip" class="alert alert-success border d-none align-items-center justify-content-between p-2 mb-2" style="border-radius: 12px;">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <strong class="d-block text-body small text-truncate" id="vpnSelectedCustName">-</strong>
                                        <span class="text-muted d-block text-truncate" style="font-size: 0.72rem;" id="vpnSelectedCustDetail">-</span>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill flex-shrink-0" id="btnClearVpnCustomer" style="font-size: 0.72rem;">
                                    <i class="fas fa-times me-1"></i>{{ __('Ganti') }}
                                </button>
                            </div>

                            <div id="vpnCustomerSearchWrap">
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="vpnCustomerSearchInput" class="form-control border-start-0" placeholder="{{ __('Cari nama, @username, email, atau Telegram ID...') }}" autocomplete="off">
                                </div>
                                <div id="vpnCustomerSearchResults" class="bg-body-tertiary border rounded-3 p-1 overflow-auto" style="max-height: 160px;">
                                    @forelse($customers as $c)
                                        <div class="vpn-cust-item d-flex align-items-center justify-content-between p-2 rounded-2"
                                             style="cursor: pointer;"
                                             data-id="{{ $c->id }}"
                                             data-name="{{ $c->full_name ?: $c->username }}"
                                             data-username="{{ $c->username }}"
                                             data-tg="{{ $c->telegram_id ?: '-' }}">
                                            <div class="min-w-0">
                                                <div class="small fw-semibold text-body text-truncate">{{ $c->full_name ?: $c->username }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                                                    @if($c->username) @<span>{{ $c->username }}</span> @endif
                                                    @if($c->telegram_id) &bull; TG: <code>{{ $c->telegram_id }}</code> @endif
                                                </div>
                                            </div>
                                            <span class="badge bg-secondary-subtle text-body rounded-pill flex-shrink-0" style="font-size: 0.65rem;">{{ ucfirst($c->role) }}</span>
                                        </div>
                                    @empty
                                        <div class="p-2 text-center text-muted small">{{ __('Ketik untuk mencari customer...') }}</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Optional VPN Product Template --}}
                    @if($vpnProducts->isNotEmpty())
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Template Paket VPN (Opsional)') }}</label>
                        <select name="product_id" id="adminCreateTemplate" class="form-select form-select-sm">
                            <option value="">{{ __('-- Kustom Manual (Isi Sendiri) --') }}</option>
                            @foreach($vpnProducts as $vp)
                                @php $vpProtos = $vp->getAvailableVpnProtocols(); @endphp
                                <option value="{{ $vp->id }}"
                                        data-protocol="{{ $vpProtos[0] ?? $vp->vpn_protocol }}"
                                        data-server-id="{{ $vp->vpn_server_id }}"
                                        data-days="{{ $vp->vpn_duration_days ?: 30 }}"
                                        data-quota="{{ $vp->vpn_quota_gb ?? 0 }}"
                                        data-ip="{{ max(1, (int) ($vp->vpn_ip_limit ?? 2)) }}"
                                        data-sni-mode="{{ $vp->vpn_sni_mode ?? '3' }}"
                                        data-price="{{ (int) $vp->price }}">
                                    {{ $vp->name }} — {{ strtoupper(implode('/', $vpProtos)) }} ({{ $vp->vpn_duration_days }} {{ __('hari') }}) — {{ $vp->formatted_price }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    {{-- 3. Server, Protocol, Duration --}}
                    <div class="row g-2 mb-2.5">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">{{ __('Server VPN') }}</label>
                            <select name="vpn_server_id" id="adminCreateServer" class="form-select">
                                <option value="">{{ __('Gunakan Server Default') }}</option>
                                @foreach($servers as $srv)
                                    <option value="{{ $srv->id }}">{{ $srv->name }} ({{ $srv->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-bold">{{ __('Protokol') }} <span class="text-danger">*</span></label>
                            <select name="protocol" id="adminCreateProto" class="form-select" required>
                                <option value="vmess">VMESS</option>
                                <option value="vless">VLESS</option>
                                <option value="trojan">TROJAN</option>
                                <option value="shadowsocks">SHADOWSOCKS</option>
                                <option value="ssh">SSH</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">{{ __('Masa Aktif (Hari)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="days" id="adminCreateDays" class="form-control" value="30" min="1" max="365" required>
                        </div>
                    </div>

                    {{-- 4. Username with Automatic Live Debounced AJAX Check --}}
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Username VPN') }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="username" id="adminCreateUsername" class="form-control font-monospace" required pattern="[a-zA-Z0-9_-]{3,24}" placeholder="user_sg01" autocomplete="off">
                            <span class="input-group-text bg-body-tertiary" id="adminCreateUserIndicator">
                                <i class="fas fa-user-check text-muted"></i>
                            </span>
                        </div>
                        <div id="adminCreateUserStatus" class="form-text small text-muted">{{ __('Ketersediaan username diperiksa otomatis saat Anda mengetik.') }}</div>
                    </div>

                    <div class="mb-2.5 d-none" id="adminCreateSshPassWrap">
                        <label class="form-label small fw-bold">{{ __('Password SSH') }} <span class="text-danger">*</span></label>
                        <input type="text" name="password" id="adminCreateSshPass" class="form-control font-monospace" minlength="3" maxlength="64" placeholder="{{ __('Minimal 3 karakter, tanpa spasi') }}">
                    </div>

                    <div class="mb-2.5" id="adminCreateSniWrap">
                        <label class="form-label small fw-bold">{{ __('Preset / Custom SNI') }}</label>
                        <select name="sni_mode" id="adminCreateSniMode" class="form-select">
                            @foreach(\App\Support\VpnSniPresets::all() as $sniOpt)
                                <option value="{{ $sniOpt['key'] }}" {{ $sniOpt['key'] === '3' ? 'selected' : '' }}>{{ $sniOpt['label'] }}</option>
                            @endforeach
                        </select>
                        <div class="form-text small">{{ __('Pilih profil SNI untuk konfigurasi koneksi Xray (sama seperti panel vpnxray-main).') }}</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">{{ __('Kuota (GB, 0=Unli)') }}</label>
                            <input type="number" name="quota_gb" id="adminCreateQuota" class="form-control" value="0" min="0" max="10000">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">{{ __('Limit IP') }}</label>
                            <input type="number" name="ip_limit" id="adminCreateIp" class="form-control" value="2" min="1" max="50">
                        </div>
                    </div>

                    {{-- 5. Toggle Status Pembayaran (Sudah Terbayar vs Kirim Tagihan Billing) --}}
                    <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0 mb-0">
                            <label class="form-check-label pe-3" for="adminCreateIsPaid" style="cursor: pointer;">
                                <span class="fw-bold small text-body d-block" id="adminPaidToggleTitle">
                                    <i class="fas fa-check-circle text-success me-1"></i>{{ __('Status: Sudah Terbayar (Langsung Aktif)') }}
                                </span>
                                <span class="text-muted d-block" style="font-size: 0.74rem;" id="adminPaidToggleHint">
                                    {{ __('Akun langsung dibuat di server VPN dan muncul pada menu Akun VPN Saya milik pemilik terpilih.') }}
                                </span>
                            </label>
                            <input type="hidden" name="is_paid" value="0">
                            <input class="form-check-input fs-5 m-0 flex-shrink-0" type="checkbox" role="switch" name="is_paid" value="1" id="adminCreateIsPaid" checked style="cursor: pointer;">
                        </div>

                        <div id="adminPaidPriceWrap" class="mt-3 pt-3 border-top">
                            <label class="form-label small fw-bold text-body mb-1">
                                {{ __('Harga Acuan Perpanjangan (Rp, Opsional)') }}
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">Rp</span>
                                <input type="number" name="purchase_price" id="adminPurchasePrice" class="form-control" min="0" max="100000000" placeholder="15000">
                            </div>
                            <div class="form-text small text-muted mt-1">
                                {{ __('Dipakai sebagai acuan harga saat customer melakukan perpanjangan mandiri di menu Akun VPN Saya.') }}
                            </div>
                        </div>

                        <div id="adminBillingAmountWrap" class="d-none mt-3 pt-3 border-top">
                            <label class="form-label small fw-bold text-body mb-1">
                                {{ __('Nominal Tagihan (Rp)') }} <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">Rp</span>
                                <input type="number" name="billing_amount" id="adminBillingAmount" class="form-control" min="1000" max="100000000" placeholder="15000">
                            </div>
                            <div class="form-text small text-primary mt-1">
                                <i class="fas fa-receipt me-1"></i>{{ __('Pesanan berstatus Menunggu Pembayaran (QRIS + notifikasi) akan dikirim ke customer. Begitu lunas, akun VPN otomatis di-provision dan aktif.') }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" id="btnSubmitAdminCreateVpn">
                        <i class="fas fa-plus me-1"></i><span>{{ __('Buat Akun Sekarang') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- EDIT VPN ACCOUNT INFO MODAL (EXPIRY MODE + LIMIT IP + QUOTA + SSH)    --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="adminEditVpnInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 22px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fas fa-sliders text-primary me-2"></i>{{ __('Ubah Info Akun VPN') }}</h5>
                    <div class="small text-muted" id="editVpnModalSub">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="adminEditVpnInfoForm" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_update_info" data-bg-title="{{ __('Memperbarui Info Akun VPN') }}">
                @csrf
                <input type="hidden" name="expiry_mode" id="editVpnExpiryMode" value="keep">
                <div class="modal-body pt-2">
                    <div class="p-2.5 rounded-4 border mb-3 d-flex align-items-center justify-content-between gap-2" style="background: var(--surface-container-low);">
                        <div class="min-w-0">
                            <div class="text-muted" style="font-size: 0.72rem;">{{ __('Username Akun') }}</div>
                            <div class="fw-bold text-body font-monospace" id="editVpnUsernameDisplay">-</div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <span class="badge bg-primary-subtle text-primary rounded-pill text-uppercase" id="editVpnProtoBadge">-</span>
                            <div class="text-muted mt-0.5" style="font-size: 0.7rem;">Exp: <strong class="text-body" id="editVpnCurrentExpLabel">-</strong></div>
                        </div>
                    </div>

                    {{-- Pengaturan Masa Aktif (4 Mode) --}}
                    <div class="mb-3">
                        <label class="form-label small fw-bold d-block mb-1.5">{{ __('Pengaturan Masa Aktif') }}</label>
                        <div class="row g-1.5 mb-2" role="group" aria-label="{{ __('Mode Masa Aktif') }}">
                            <div class="col-6 col-sm-3">
                                <button type="button" class="btn btn-sm btn-primary rounded-pill w-100 fw-semibold btn-edit-vpn-mode active" data-mode="keep">{{ __('Tetap') }}</button>
                            </div>
                            <div class="col-6 col-sm-3">
                                <button type="button" class="btn btn-sm btn-light border text-body rounded-pill w-100 fw-semibold btn-edit-vpn-mode" data-mode="add"><i class="fas fa-plus me-1 text-success"></i>{{ __('Tambah') }}</button>
                            </div>
                            <div class="col-6 col-sm-3">
                                <button type="button" class="btn btn-sm btn-light border text-body rounded-pill w-100 fw-semibold btn-edit-vpn-mode" data-mode="reduce"><i class="fas fa-minus me-1 text-danger"></i>{{ __('Kurangi') }}</button>
                            </div>
                            <div class="col-6 col-sm-3">
                                <button type="button" class="btn btn-sm btn-light border text-body rounded-pill w-100 fw-semibold btn-edit-vpn-mode" data-mode="set_date"><i class="fas fa-calendar-day me-1 text-primary"></i>{{ __('Tanggal') }}</button>
                            </div>
                        </div>

                        <div id="editVpnDaysWrap" class="d-none">
                            <label class="form-label small fw-semibold mb-1" id="editVpnDaysLabel">{{ __('Jumlah Hari') }}</label>
                            <input type="number" name="days" id="editVpnDaysInput" class="form-control mb-2" value="30" min="0" max="365">
                            <div id="editVpnAddPresets" class="d-flex flex-wrap gap-1.5">
                                @foreach([1, 7, 30, 60] as $preset)
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold btn-edit-vpn-preset" data-days="{{ $preset }}">+{{ $preset }} {{ __('Hari') }}</button>
                                @endforeach
                            </div>
                            <div id="editVpnReducePresets" class="d-flex flex-wrap gap-1.5 d-none">
                                @foreach([1, 3, 7, 14, 30] as $preset)
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold btn-edit-vpn-preset" data-days="{{ $preset }}">-{{ $preset }} {{ __('Hari') }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div id="editVpnDateWrap" class="d-none">
                            <label class="form-label small fw-semibold mb-1">{{ __('Tanggal Expired Baru') }}</label>
                            <input type="date" name="expired_at" id="editVpnDateInput" class="form-control">
                        </div>

                        <div class="mt-2 p-2.5 rounded-3 border small d-flex align-items-center justify-content-between" style="background: var(--surface-container-low);">
                            <span class="text-muted">{{ __('Estimasi Expired Baru:') }}</span>
                            <strong class="text-primary" id="editVpnExpiryPreview">-</strong>
                        </div>
                    </div>

                    {{-- Limit IP & Kuota --}}
                    <div class="row g-2 mb-2.5">
                        <div class="col-6" id="editVpnQuotaWrap">
                            <label class="form-label small fw-bold">{{ __('Kuota (GB, 0=Unli)') }}</label>
                            <input type="number" name="quota_gb" id="editVpnQuotaInput" class="form-control" min="0" max="10000">
                        </div>
                        <div class="col-6" id="editVpnIpCol">
                            <label class="form-label small fw-bold">{{ __('Limit IP / Device') }}</label>
                            <input type="number" name="ip_limit" id="editVpnIpInput" class="form-control" min="1" max="50">
                        </div>
                    </div>

                    {{-- Password SSH Baru (Khusus SSH) --}}
                    <div class="mb-2.5 d-none" id="editVpnSshPassWrap">
                        <label class="form-label small fw-bold">{{ __('Password SSH Baru (Opsional)') }}</label>
                        <input type="text" name="password" id="editVpnSshPassInput" class="form-control font-monospace" minlength="3" maxlength="64" placeholder="{{ __('Kosongkan jika tidak ingin mengganti password') }}" autocomplete="off">
                    </div>

                    {{-- Harga Acuan Perpanjangan --}}
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Harga Acuan Perpanjangan (Rp, Opsional)') }}</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">Rp</span>
                            <input type="number" name="purchase_price" id="editVpnPriceInput" class="form-control" min="0" max="100000000" placeholder="{{ __('Biarkan kosong untuk ikut tarif default') }}">
                        </div>
                    </div>

                    {{-- Toggle Aktifkan Kembali jika Suspended --}}
                    <div id="editVpnReactivateWrap" class="p-2.5 rounded-4 border mt-2 d-none" style="background: var(--surface-container-low);">
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="reactivate" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="reactivate" value="1" id="editVpnReactivateCheck">
                            <label class="form-check-label small fw-semibold" for="editVpnReactivateCheck">
                                <i class="fas fa-play text-success me-1"></i>{{ __('Aktifkan kembali akun & reset strike limit') }}
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-check me-1"></i>{{ __('Simpan Perubahan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Suspend Modal (Admin Lock) --}}
<div class="modal fade" id="adminSuspendVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold text-warning-emphasis"><i class="fas fa-ban me-2"></i>{{ __('Suspend Akun VPN (Kunci Admin)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="adminSuspendForm" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_suspend" data-bg-title="{{ __('Menangguhkan Akun VPN') }}">
                @csrf
                <div class="modal-body pt-2">
                    <div class="alert alert-warning border-0 small mb-3" style="border-radius: 14px;">
                        <i class="fas fa-lock me-1"></i>{{ __('Akun yang disuspend oleh Admin tidak dapat diaktifkan kembali oleh pelanggan sendiri. Pelanggan wajib menghubungi Admin via Chat untuk membuka suspend.') }}
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">{{ __('Username') }}</label>
                        <input type="text" id="suspendModalUsername" class="form-control font-monospace" readonly>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">{{ __('Alasan Suspend (Ditampilkan ke Pelanggan)') }}</label>
                        <input type="text" name="reason" class="form-control" placeholder="{{ __('Contoh: Pelanggaran batas multi-login / penyalahgunaan') }}" maxlength="120">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-semibold">{{ __('Suspend Sekarang') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Sync Server Modal --}}
<div class="modal fade" id="syncServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fas fa-rotate text-primary me-2"></i>{{ __('Sync Akun dari Panel vpnxray-main') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.vpn-accounts.sync-server') }}" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_sync_server" data-bg-title="{{ __('Sinkronisasi Server VPN') }}">
                @csrf
                <div class="modal-body pt-2">
                    <p class="small text-muted mb-3">{{ __('Tarik seluruh daftar akun beserta detail konfigurasinya dari panel vpnxray-main untuk memperbarui status, masa aktif, kuota, dan mengimpor akun yang belum tercatat di website jualan.') }}</p>
                    <label class="form-label small fw-bold">{{ __('Pilih Server VPN (REST API)') }}</label>
                    <select name="vpn_server_id" class="form-select" required>
                        @foreach($servers->where('driver', 'vpnxray_api') as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->name }} ({{ $srv->display_endpoint }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">{{ __('Mulai Sync') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Config & QR Modal (with Lazy Auto-Fetch) --}}
<div class="modal fade" id="vpnConfigViewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold" id="vpnConfigViewerTitle">{{ __('Konfigurasi VPN') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="vpnConfigLoading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Menarik detail konfigurasi langsung dari panel VPN...') }}</div>
                </div>
                <div id="vpnConfigBodyContent">
                    <div id="vpnQrContainer" class="text-center mb-3 d-none">
                        <canvas id="vpnConfigQrCanvas" width="210" height="210" class="rounded-4 border p-2 bg-white" data-keep-white="true"></canvas>
                    </div>
                    <div id="vpnConfigSniWrap" class="mb-3 d-none">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-sliders text-primary me-1"></i>{{ __('Preset Mode SNI / Payload') }}</label>
                        <select id="vpnConfigSniSelect" class="form-select form-select-sm">
                            @foreach(\App\Support\VpnSniPresets::all() as $sniOpt)
                                <option value="{{ $sniOpt['key'] }}">{{ $sniOpt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="vpnSshStructured" class="d-none mb-3"></div>
                    <div id="vpnLinksContainer" class="d-flex flex-column gap-2 mb-3"></div>
                    <div id="vpnRawTextWrap">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-muted mb-0" id="vpnRawTextLabel">{{ __('Teks Konfigurasi Lengkap') }}</label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small fw-semibold d-none" id="btnToggleVpnRawText">
                                <i class="fas fa-code me-1"></i><span>{{ __('Lihat Teks Mentah') }}</span>
                            </button>
                        </div>
                        <textarea id="vpnConfigFullText" class="form-control font-monospace small" rows="6" readonly></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="btnRefreshVpnConfig" title="{{ __('Tarik Ulang dari Panel') }}">
                    <i class="fas fa-rotate me-1"></i>{{ __('Refresh') }}
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-3" id="btnCopyFullVpnConfig"><i class="fas fa-copy me-1"></i>{{ __('Salin Semua') }}</button>
                    <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- SERVER VPN MODALS (ADD, EDIT, 5-STAGE DIAGNOSTIC)                     --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="addVpnServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fas fa-server text-primary me-2"></i>{{ __('Tambah Server VPN Baru') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.vpn-servers.store') }}" method="POST">
                @csrf
                <div class="modal-body pt-2">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('Nama Server') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="Singapore SG-01">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">{{ __('Kode Unik') }} <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace" required placeholder="sg-01" pattern="[a-zA-Z0-9_-]+">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">{{ __('Region') }}</label>
                            <input type="text" name="region" class="form-control" placeholder="SG / ID / JP">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('Driver Koneksi') }} <span class="text-danger">*</span></label>
                            <select name="driver" class="form-select vpn-driver-select" data-target="add" required>
                                <option value="vpnxray_api" selected>{{ __('REST API vpnxray-main (Direkomendasikan)') }}</option>
                                <option value="legacy_ssh">{{ __('Legacy SSH Root (Fallback VPS Lama)') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">{{ __('Timeout (Detik)') }}</label>
                            <input type="number" name="timeout_seconds" class="form-control" value="15" min="3" max="60">
                        </div>
                        <div class="col-md-3 d-flex align-items-end gap-3 pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addSrvActive" checked>
                                <label class="form-check-label small fw-semibold" for="addSrvActive">{{ __('Aktif') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addSrvDefault">
                                <label class="form-check-label small fw-semibold" for="addSrvDefault">{{ __('Default') }}</label>
                            </div>
                        </div>

                        <div class="col-12 vpn-api-fields-add">
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                                <div class="fw-bold small text-primary mb-2"><i class="fas fa-plug me-1"></i>{{ __('Kredensial REST API vpnxray-main') }}</div>
                                <div class="mb-2.5">
                                    <label class="form-label small fw-semibold">{{ __('Base URL Panel vpnxray-main') }} <span class="text-danger">*</span></label>
                                    <input type="url" name="base_url" class="form-control font-monospace" placeholder="https://panel-sg1.domainanda.com">
                                    <div class="form-text small">{{ __('Otomatis diarahkan ke /api/v1/vpn jika belum disertakan.') }}</div>
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">{{ __('Bearer API Token') }} <span class="text-danger">*</span></label>
                                        <input type="password" name="api_token" class="form-control font-monospace" autocomplete="new-password" placeholder="vpnx_...">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">{{ __('HMAC-SHA256 Secret') }} <span class="text-danger">*</span></label>
                                        <input type="password" name="hmac_secret" class="form-control font-monospace" autocomplete="new-password" placeholder="64-char hex secret">
                                    </div>
                                </div>
                                <div class="form-check form-switch mt-2.5">
                                    <input class="form-check-input" type="checkbox" name="verify_ssl" value="1" id="addVerifySsl" checked>
                                    <label class="form-check-label small" for="addVerifySsl">{{ __('Verifikasi Sertifikat SSL (HTTPS)') }}</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 vpn-ssh-fields-add d-none">
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                                <div class="fw-bold small text-warning-emphasis mb-2"><i class="fas fa-terminal me-1"></i>{{ __('Kredensial Legacy SSH') }}</div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">{{ __('Host / IP VPS') }}</label>
                                        <input type="text" name="ssh_host" class="form-control font-monospace" placeholder="103.x.x.x">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ __('Port SSH') }}</label>
                                        <input type="number" name="ssh_port" class="form-control" value="22">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ __('Username') }}</label>
                                        <input type="text" name="ssh_username" class="form-control" value="root">
                                    </div>
                                </div>
                                <label class="form-label small fw-semibold">{{ __('Private Key (PEM/OpenSSH)') }}</label>
                                <textarea name="ssh_private_key" class="form-control font-monospace small" rows="4" placeholder="-----BEGIN OPENSSH PRIVATE KEY-----"></textarea>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                                <div class="fw-bold small text-body mb-2"><i class="fas fa-route text-primary me-1"></i>{{ __('High-Availability Failover & Cloudflare DNS (Opsional)') }}</div>
                                <div class="row g-2.5 mb-2.5">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('IP Publik VPS (IPv4)') }}</label>
                                        <input type="text" name="public_ip" class="form-control font-monospace" placeholder="45.118.135.240">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Server Fallback (Cadangan)') }}</label>
                                        <select name="fallback_server_id" class="form-select">
                                            <option value="">{{ __('-- Tanpa Fallback --') }}</option>
                                            @foreach($servers as $fbOpt)
                                                <option value="{{ $fbOpt->id }}">{{ $fbOpt->name }} ({{ $fbOpt->code }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Mode Failover') }}</label>
                                        <select name="failover_mode" class="form-select">
                                            <option value="manual" selected>{{ __('Manual (Alert Saja)') }}</option>
                                            <option value="auto_checkout">{{ __('Auto Checkout Fallback') }}</option>
                                            <option value="auto_full">{{ __('Auto Full (Checkout + Sync + CF DNS)') }}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2.5 mb-2.5">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ __('Threshold Gagal') }}</label>
                                        <input type="number" name="failover_threshold" class="form-control" value="3" min="1" max="20">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold">{{ __('Cloudflare API Token (Zone:DNS:Edit)') }}</label>
                                        <input type="password" name="cf_api_token" class="form-control font-monospace" autocomplete="new-password" placeholder="Opsional — khusus domain server ini">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Cloudflare Zone ID') }}</label>
                                        <input type="text" name="cf_zone_id" class="form-control font-monospace" placeholder="32-char Zone ID">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">{{ __('Daftar A Record Cloudflare (1 per baris / koma)') }}</label>
                                    <textarea name="cf_dns_records_text" class="form-control font-monospace small" rows="2" placeholder="ini.belajaridn.us.ci&#10;fallback.belajaridn.us.ci"></textarea>
                                    <div class="form-text small">{{ __('Mendukung lintas domain/akun Cloudflare. Untuk failover lintas domain tanpa ganti config pelanggan, atur Cloudflare SSL/TLS mode ke Full (bukan Full Strict).') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">{{ __('Simpan Server') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($servers as $server)
<div class="modal fade" id="editVpnServerModal{{ $server->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fas fa-pen text-primary me-2"></i>{{ __('Edit Server:') }} {{ $server->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.vpn-servers.update', $server->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body pt-2">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('Nama Server') }}</label>
                            <input type="text" name="name" class="form-control" required value="{{ $server->name }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">{{ __('Kode Unik') }}</label>
                            <input type="text" name="code" class="form-control font-monospace" required value="{{ $server->code }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">{{ __('Region') }}</label>
                            <input type="text" name="region" class="form-control" value="{{ $server->region }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('Driver Koneksi') }}</label>
                            <select name="driver" class="form-select vpn-driver-select" data-target="edit{{ $server->id }}" required>
                                <option value="vpnxray_api" {{ $server->driver === 'vpnxray_api' ? 'selected' : '' }}>{{ __('REST API vpnxray-main') }}</option>
                                <option value="legacy_ssh" {{ $server->driver === 'legacy_ssh' ? 'selected' : '' }}>{{ __('Legacy SSH') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">{{ __('Timeout (Detik)') }}</label>
                            <input type="number" name="timeout_seconds" class="form-control" value="{{ $server->timeout_seconds }}" min="3" max="60">
                        </div>
                        <div class="col-md-3 d-flex align-items-end gap-3 pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editSrvActive{{ $server->id }}" {{ $server->is_active ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="editSrvActive{{ $server->id }}">{{ __('Aktif') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="editSrvDefault{{ $server->id }}" {{ $server->is_default ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="editSrvDefault{{ $server->id }}">{{ __('Default') }}</label>
                            </div>
                        </div>

                        <div class="col-12 vpn-api-fields-edit{{ $server->id }} {{ $server->isApiDriver() ? '' : 'd-none' }}">
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                                <div class="mb-2.5">
                                    <label class="form-label small fw-semibold">{{ __('Base URL Panel vpnxray-main') }}</label>
                                    <input type="url" name="base_url" class="form-control font-monospace" value="{{ $server->base_url }}">
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">{{ __('Bearer API Token Baru (Kosongkan jika tetap)') }}</label>
                                        <input type="password" name="api_token" class="form-control font-monospace" autocomplete="new-password" placeholder="••••••••••••">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">{{ __('HMAC Secret Baru (Kosongkan jika tetap)') }}</label>
                                        <input type="password" name="hmac_secret" class="form-control font-monospace" autocomplete="new-password" placeholder="••••••••••••">
                                    </div>
                                </div>
                                <div class="form-check form-switch mt-2.5">
                                    <input class="form-check-input" type="checkbox" name="verify_ssl" value="1" id="editVerifySsl{{ $server->id }}" {{ $server->verify_ssl ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="editVerifySsl{{ $server->id }}">{{ __('Verifikasi Sertifikat SSL (HTTPS)') }}</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 vpn-ssh-fields-edit{{ $server->id }} {{ $server->isApiDriver() ? 'd-none' : '' }}">
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">{{ __('Host / IP VPS') }}</label>
                                        <input type="text" name="ssh_host" class="form-control font-monospace" value="{{ $server->ssh_host }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ __('Port SSH') }}</label>
                                        <input type="number" name="ssh_port" class="form-control" value="{{ $server->ssh_port ?: 22 }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ __('Username') }}</label>
                                        <input type="text" name="ssh_username" class="form-control" value="{{ $server->ssh_username ?: 'root' }}">
                                    </div>
                                </div>
                                <label class="form-label small fw-semibold">{{ __('Private Key Baru (Kosongkan jika tetap)') }}</label>
                                <textarea name="ssh_private_key" class="form-control font-monospace small" rows="3" placeholder="Kosongkan jika tidak mengubah key"></textarea>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-4 border" style="background: var(--surface-container-low);">
                                <div class="fw-bold small text-body mb-2"><i class="fas fa-route text-primary me-1"></i>{{ __('High-Availability Failover & Cloudflare DNS (Opsional)') }}</div>
                                <div class="row g-2.5 mb-2.5">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('IP Publik VPS (IPv4)') }}</label>
                                        <input type="text" name="public_ip" class="form-control font-monospace" value="{{ $server->public_ip }}" placeholder="45.118.135.240">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Server Fallback (Cadangan)') }}</label>
                                        <select name="fallback_server_id" class="form-select">
                                            <option value="">{{ __('-- Tanpa Fallback --') }}</option>
                                            @foreach($servers as $fbOpt)
                                                @if($fbOpt->id !== $server->id)
                                                <option value="{{ $fbOpt->id }}" {{ (int) $server->fallback_server_id === (int) $fbOpt->id ? 'selected' : '' }}>{{ $fbOpt->name }} ({{ $fbOpt->code }})</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Mode Failover') }}</label>
                                        <select name="failover_mode" class="form-select">
                                            <option value="manual" {{ ($server->failover_mode ?: 'manual') === 'manual' ? 'selected' : '' }}>{{ __('Manual (Alert Saja)') }}</option>
                                            <option value="auto_checkout" {{ $server->failover_mode === 'auto_checkout' ? 'selected' : '' }}>{{ __('Auto Checkout Fallback') }}</option>
                                            <option value="auto_full" {{ $server->failover_mode === 'auto_full' ? 'selected' : '' }}>{{ __('Auto Full (Checkout + Sync + CF DNS)') }}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2.5 mb-2.5">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ __('Threshold Gagal') }}</label>
                                        <input type="number" name="failover_threshold" class="form-control" value="{{ $server->failover_threshold ?: 3 }}" min="1" max="20">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold">{{ __('Cloudflare API Token Baru') }}</label>
                                        <input type="password" name="cf_api_token" class="form-control font-monospace" autocomplete="new-password" placeholder="{{ $server->cf_api_token ? '•••••••••••• (tersimpan)' : 'Opsional — Zone:DNS:Edit' }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Cloudflare Zone ID') }}</label>
                                        <input type="text" name="cf_zone_id" class="form-control font-monospace" value="{{ $server->cf_zone_id }}" placeholder="32-char Zone ID">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">{{ __('Daftar A Record Cloudflare (1 per baris / koma)') }}</label>
                                    <textarea name="cf_dns_records_text" class="form-control font-monospace small" rows="2" placeholder="ini.belajaridn.us.ci&#10;fallback.belajaridn.us.ci">{{ is_array($server->cf_dns_records) ? implode("\n", $server->cf_dns_records) : '' }}</textarea>
                                    <div class="form-text small">{{ __('Mendukung lintas domain/akun Cloudflare. Untuk failover lintas domain tanpa ganti config pelanggan, atur Cloudflare SSL/TLS mode ke Full (bukan Full Strict).') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">{{ __('Simpan Perubahan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

{{-- Deep 5-Stage Diagnostic Modal --}}
<div class="modal fade" id="vpnDiagnoseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="fas fa-stethoscope text-primary"></i>
                    <span id="vpnDiagTitle">{{ __('Diagnostik Koneksi Server VPN') }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="vpnDiagLoading" class="text-center py-4">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Menjalankan diagnostik 5-tahap (DNS, TCP, HTTP/2 vs HTTP/1.1, SSL, Clock Skew, Auth & Health)...') }}</div>
                </div>
                <div id="vpnDiagContent" class="d-none">
                    <div id="vpnDiagHeadline" class="alert border-0 small mb-3" style="border-radius: 14px;"></div>
                    <div id="vpnDiagSteps" class="d-flex flex-column gap-2 mb-3"></div>
                    <div id="vpnDiagRecsWrap" class="d-none p-3 rounded-4 border" style="background: var(--surface-container-low);">
                        <div class="fw-bold small text-body mb-1"><i class="fas fa-lightbulb text-warning me-1"></i>{{ __('Rekomendasi Perbaikan') }}</div>
                        <ul id="vpnDiagRecs" class="small mb-0 ps-3"></ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3 d-none" id="btnCopyVpnDiag"><i class="fas fa-copy me-1"></i>{{ __('Salin Laporan') }}</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Remote Pure API & Emergency Recovery Modal --}}
<div class="modal fade" id="vpnPureApiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="fas fa-shield-halved text-warning"></i>
                    <span id="vpnPureApiTitle">{{ __('Kontrol Pure API Server') }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="vpnPureApiLoading" class="text-center py-4">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Mengambil status Pure API dari panel VPN...') }}</div>
                </div>
                <div id="vpnPureApiError" class="alert alert-danger border-0 small d-none" style="border-radius: 14px;"></div>
                <div id="vpnPureApiContent" class="d-none">
                    <div id="vpnPureApiHardLockWarn" class="alert alert-warning border-0 small d-none mb-3" style="border-radius: 14px;">
                        <i class="fas fa-lock me-1"></i>{{ __('Server ini mengaktifkan PURE_API_BLOCK_ALL_WEB=true di file .env. Link login darurat tidak dapat membuka halaman web sampai nilai tersebut diubah via SSH.') }}
                    </div>

                    <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container-low);">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <div class="fw-bold small text-body">{{ __('Mode Pure API + Auto-Redirect') }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ __('Alihkan pengunjung panel VPN ke website toko; REST API & Admin Recovery tetap aktif.') }}</div>
                            </div>
                            <div class="form-check form-switch m-0 flex-shrink-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="pureApiToggleEnabled" style="width: 2.8em; height: 1.45em; cursor: pointer;">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="pureApiRedirectUrl" class="form-label small fw-bold">{{ __('URL Tujuan Redirect') }}</label>
                        <input type="url" id="pureApiRedirectUrl" class="form-control" placeholder="https://belajaridn.id" maxlength="500">
                        <div class="form-text small">{{ __('URL tujuan saat pengunjung publik mengakses domain panel VPN.') }}</div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-2 p-2.5 rounded-3 border mb-3" style="background: var(--surface-container-lowest);">
                        <div class="small text-muted">
                            <i class="fas fa-key me-1 text-success"></i>{{ __('Admin Key:') }}
                            <span id="pureApiAdminKeyPreview" class="font-monospace fw-semibold text-body">-</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="btnModalRecoveryLink">
                            <i class="fas fa-arrow-up-right-from-square me-1"></i>{{ __('Link Login (15m)') }}
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 d-none" id="btnSavePureApi">
                    <i class="fas fa-save me-1"></i>{{ __('Simpan Pengaturan') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Remote SSH Banner Editor Modal (OpenSSH & Dropbear via REST API + HTML Styling Toolbar) --}}
<div class="modal fade" id="vpnSshBannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="fas fa-terminal text-primary"></i>
                    <span id="vpnSshBannerTitle">{{ __('Banner SSH Server') }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="vpnSshBannerLoading" class="text-center py-4">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted">{{ __('Mengambil banner SSH dari VPS via REST API...') }}</div>
                </div>
                <div id="vpnSshBannerError" class="alert alert-danger border-0 small d-none" style="border-radius: 14px;"></div>
                <div id="vpnSshBannerBody" class="d-none">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2.5 rounded-4 border mb-3" style="background: var(--surface-container-low);">
                        <div class="d-flex align-items-center gap-2">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="sshBannerToggleEnabled" style="width: 2.6em; height: 1.35em; cursor: pointer;">
                            </div>
                            <div>
                                <div class="fw-bold small text-body">{{ __('Aktifkan Banner SSH') }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ __('Sinkron otomatis ke OpenSSH & Dropbear (/etc/kyt.txt).') }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <span id="sshBannerSshdBadge" class="badge bg-secondary-subtle text-body rounded-pill" style="font-size: 0.68rem;">OpenSSH: -</span>
                            <span id="sshBannerDropbearBadge" class="badge bg-secondary-subtle text-body rounded-pill" style="font-size: 0.68rem;">Dropbear: -</span>
                            <span id="sshBannerBytesBadge" class="badge bg-info-subtle text-info rounded-pill font-monospace" style="font-size: 0.68rem;">0 / 8192 B</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <span class="small fw-bold text-muted"><i class="fas fa-highlighter text-primary me-1"></i>{{ __('Blok teks lalu klik tombol styling (otomatis tag HTML):') }}</span>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5" style="font-size: 0.74rem;" id="btnBannerPresetHtml"><i class="fas fa-wand-magic-sparkles me-1"></i>{{ __('Preset HTML') }}</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5" style="font-size: 0.74rem;" id="btnBannerPresetPlain"><i class="fas fa-align-left me-1"></i>{{ __('Preset Polos') }}</button>
                        </div>
                    </div>

                    {{-- HTML Styling Toolbar (Android Html.fromHtml compatible: HTTP Custom & HTTP Injector) --}}
                    <div class="d-flex flex-wrap align-items-center gap-1 p-2 border rounded-top-4" style="background: var(--surface-container-lowest);">
                        <button type="button" class="btn btn-sm btn-light border fw-bold px-2 ssh-bnr-tag-btn" data-open="<b>" data-close="</b>" data-placeholder="Teks Tebal" title="{{ __('Tebal (Bold)') }}">B</button>
                        <button type="button" class="btn btn-sm btn-light border fst-italic px-2 ssh-bnr-tag-btn" data-open="<i>" data-close="</i>" data-placeholder="Teks Miring" title="{{ __('Miring (Italic)') }}">I</button>
                        <button type="button" class="btn btn-sm btn-light border text-decoration-underline px-2 ssh-bnr-tag-btn" data-open="<u>" data-close="</u>" data-placeholder="Garis Bawah" title="{{ __('Garis Bawah (Underline)') }}">U</button>
                        <button type="button" class="btn btn-sm btn-light border px-2 ssh-bnr-tag-btn" data-open="<big>" data-close="</big>" data-placeholder="Teks Besar" title="{{ __('Perbesar Teks (<big>)') }}">A+</button>
                        <button type="button" class="btn btn-sm btn-light border px-2 ssh-bnr-tag-btn" data-open="<small>" data-close="</small>" data-placeholder="Teks Kecil" title="{{ __('Perkecil Teks (<small>)') }}">A-</button>
                        <span class="vr mx-1"></span>
                        <button type="button" class="btn btn-sm border p-0 rounded-circle ssh-bnr-color-btn" data-color="#22C55E" style="width: 24px; height: 24px; background: #22C55E;" title="{{ __('Hijau') }}"></button>
                        <button type="button" class="btn btn-sm border p-0 rounded-circle ssh-bnr-color-btn" data-color="#FACC15" style="width: 24px; height: 24px; background: #FACC15;" title="{{ __('Kuning / Emas') }}"></button>
                        <button type="button" class="btn btn-sm border p-0 rounded-circle ssh-bnr-color-btn" data-color="#38BDF8" style="width: 24px; height: 24px; background: #38BDF8;" title="{{ __('Biru Cyan') }}"></button>
                        <button type="button" class="btn btn-sm border p-0 rounded-circle ssh-bnr-color-btn" data-color="#EF4444" style="width: 24px; height: 24px; background: #EF4444;" title="{{ __('Merah') }}"></button>
                        <button type="button" class="btn btn-sm border p-0 rounded-circle ssh-bnr-color-btn" data-color="#C084FC" style="width: 24px; height: 24px; background: #C084FC;" title="{{ __('Ungu') }}"></button>
                        <button type="button" class="btn btn-sm border p-0 rounded-circle ssh-bnr-color-btn" data-color="#FFFFFF" style="width: 24px; height: 24px; background: #FFFFFF;" title="{{ __('Putih') }}"></button>
                        <input type="color" id="sshBannerColorPicker" class="form-control form-control-color form-control-sm p-0 border" style="width: 30px; height: 26px; cursor: pointer;" value="#22C55E" title="{{ __('Pilih Warna Kustom') }}">
                        <button type="button" class="btn btn-sm btn-light border px-2" id="btnApplyBannerPickerColor" title="{{ __('Terapkan Warna dari Picker ke Teks yang Diblok') }}"><i class="fas fa-palette me-1"></i>{{ __('Warna') }}</button>
                        <span class="vr mx-1"></span>
                        <button type="button" class="btn btn-sm btn-light border px-2" id="btnBannerInsertBr" title="{{ __('Sisipkan Baris Baru (<br>)') }}">&lt;br&gt;</button>
                        <button type="button" class="btn btn-sm btn-light border px-2" id="btnBannerInsertSep" title="{{ __('Sisipkan Garis Pemisah') }}">━━</button>
                        <button type="button" class="btn btn-sm btn-outline-danger px-2 ms-auto" id="btnBannerStripHtml" title="{{ __('Hapus Tag HTML dari Teks Terblok / Semua') }}"><i class="fas fa-eraser me-1"></i>{{ __('Hapus Tag') }}</button>
                    </div>

                    <textarea id="sshBannerTextarea" rows="7" maxlength="8192" class="form-control font-monospace border-top-0 rounded-top-0 rounded-bottom-4 mb-3" style="font-size: 0.83rem;" placeholder="{{ __('Tulis teks banner SSH, lalu blok teks dan tekan tombol styling di atas...') }}"></textarea>

                    <div class="rounded-4 border overflow-hidden mb-3" style="background: #0f172a; color: #e2e8f0;">
                        <div class="px-3 py-1.5 d-flex align-items-center justify-content-between border-bottom border-secondary" style="background: #020617; color: #94a3b8; font-size: 0.74rem;">
                            <span><i class="fas fa-mobile-screen-button me-1"></i>{{ __('Live Preview (Tampilan Log HTTP Custom / HTTP Injector)') }}</span>
                            <span class="font-monospace">Html.fromHtml</span>
                        </div>
                        <div id="sshBannerPreview" class="p-3 font-monospace small" style="white-space: pre-wrap; word-break: break-word; line-height: 1.45; min-height: 110px; max-height: 220px; overflow-y: auto;"></div>
                    </div>

                    <div class="p-2.5 rounded-4 border d-flex align-items-center justify-content-between gap-2" style="background: var(--surface-container-low);">
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" id="sshBannerApplyAll" style="cursor: pointer;">
                            <label class="form-check-label small fw-semibold text-body" for="sshBannerApplyAll" style="cursor: pointer;">
                                {{ __('Terapkan juga ke semua server VPN aktif lainnya (Bulk Sync)') }}
                            </label>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.68rem;">REST API</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 d-none" id="btnSaveSshBanner">
                    <i class="fas fa-save me-1"></i>{{ __('Simpan Banner SSH') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- 1-Click Mass Migration / Disaster Recovery Modal --}}
<div class="modal fade" id="vpnMigrateAccountsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="fas fa-truck-moving text-primary"></i>
                    <span>{{ __('Migrasi Massal Akun VPN') }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="vpnMigrateAccountsForm" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_migrate" data-bg-title="{{ __('Migrasi Massal Akun VPN') }}">
                @csrf
                <div class="modal-body pt-2">
                    <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container-low);">
                        <div class="small text-muted">{{ __('Server Sumber:') }}</div>
                        <div class="fw-bold text-body" id="migrateSourceServerLabel">-</div>
                        <div class="small text-muted mt-1">{{ __('Semua akun aktif pada server ini akan dibuat ulang di server tujuan dengan UUID, password, kuota, limit IP, dan sisa masa aktif yang sama persis.') }}</div>
                    </div>

                    <div class="mb-3">
                        <label for="migrateTargetServerSelect" class="form-label small fw-bold">{{ __('Server Tujuan (Pengganti / Sehat)') }} <span class="text-danger">*</span></label>
                        <select name="target_server_id" id="migrateTargetServerSelect" class="form-select" required>
                            @foreach($servers as $migOpt)
                                <option value="{{ $migOpt->id }}">{{ $migOpt->name }} ({{ $migOpt->code }}){{ $migOpt->last_status === 'online' ? ' — Online' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="migrateScopeSelect" class="form-label small fw-bold">{{ __('Cakupan Akun yang Dimigrasi') }}</label>
                        <select name="migration_scope" id="migrateScopeSelect" class="form-select">
                            <option value="all" selected>{{ __('Semua Akun Aktif — Xray Gateway (Zero-Config) + SSH & Standalone (Fisik)') }}</option>
                            <option value="xray_gateway_only">{{ __('Hanya Akun Xray Gateway (Zero-Config — Lewati SSH & Standalone)') }}</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mb-2" id="migrateSwitchDnsWrap">
                        <input type="hidden" name="switch_dns" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="migrateSwitchDns" name="switch_dns" value="1">
                        <label class="form-check-label small fw-semibold" for="migrateSwitchDns">{{ __('Alihkan A Record Cloudflare DNS server asal ke IP server tujuan') }}</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="notify_customers" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="migrateNotifyCustomers" name="notify_customers" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="migrateNotifyCustomers">{{ __('Beritahu pelanggan terdampak via Notification Hub & Telegram') }}</label>
                    </div>

                    <div class="alert alert-info border-0 py-2 px-3 small mb-0" style="border-radius: 12px;">
                        <i class="fas fa-shield-halved me-1"></i>{{ __('Akun Xray Gateway berpindah instan secara Zero-Config (tanpa ganti config), sedangkan akun SSH & Standalone dipindahkan fisik dengan notifikasi pembaruan konfigurasi. Akun Relay infrastruktur (relay_gw_*) otomatis dilindungi & dilewati.') }}
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-truck-moving me-1"></i>{{ __('Mulai Migrasi Sekarang') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- M3 FLOATING BULK ACTION BAR (TAB 1 PILIH BANYAK AKUN VPN)             --}}
{{-- ===================================================================== --}}
<div id="vpnBulkActionBar"
     class="d-none position-fixed start-50 translate-middle-x px-3 py-2.5 border d-flex flex-wrap align-items-center justify-content-between gap-2"
     style="z-index: 1035; bottom: 82px; max-width: calc(100vw - 24px); width: min(720px, calc(100vw - 24px)); border-radius: 20px; background: var(--surface-container-highest); border-color: var(--outline-variant) !important;">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <span class="badge bg-primary rounded-pill px-2.5 py-1.5 fw-bold" id="vpnBulkCountBadge">0</span>
        <div class="small min-w-0">
            <div class="fw-bold text-body text-truncate">{{ __('Akun VPN Terpilih') }}</div>
            <div class="text-muted text-truncate" id="vpnBulkBreakdownText" style="font-size: 0.72rem;">-</div>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-1.5 ms-auto">
        <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 fw-semibold" id="btnCancelBulkVpn" title="{{ __('Batalkan semua pilihan lintas halaman') }}">
            {{ __('Batal') }}
        </button>
        <button type="button" class="btn btn-sm btn-warning rounded-pill px-2.5 fw-semibold text-dark" id="btnOpenBulkSuspendModal">
            <i class="fas fa-ban me-1"></i>{{ __('Suspend') }}
        </button>
        <button type="button" class="btn btn-sm btn-danger rounded-pill px-2.5 fw-semibold" id="btnOpenBulkDeleteModal">
            <i class="fas fa-trash me-1"></i>{{ __('Hapus') }}
        </button>
        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" id="btnOpenBulkMoveModal">
            <i class="fas fa-right-left me-1"></i>{{ __('Pindah') }}
        </button>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: SUSPEND MASSAL AKUN TERPILIH (ADMIN ONLY)                      --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="bulkSuspendVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 460px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis" style="width: 36px; height: 36px;">
                        <i class="fas fa-ban"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">{{ __('Suspend Massal Akun VPN') }}</h5>
                        <div class="small text-muted" id="bulkSuspendSubtitle">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bulkSuspendVpnForm" action="{{ route('admin.vpn-accounts.bulk-suspend') }}" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_bulk_suspend" data-bg-title="{{ __('Suspend Massal Akun VPN') }}">
                @csrf
                <div id="bulkSuspendHiddenInputs"></div>
                <div class="modal-body pt-1 pb-2">
                    <div class="alert alert-warning border-0 py-2 px-3 small mb-3" style="border-radius: 12px;">
                        <i class="fas fa-shield-halved me-1"></i><span id="bulkSuspendInfoText">{{ __('Akun terpilih akan dikunci Admin (pelanggan tidak dapat membuka suspend mandiri). Akun Relay otomatis dilindungi.') }}</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ __('Alasan Suspend (Opsional)') }}</label>
                        <input type="text" name="reason" id="bulkSuspendReason" class="form-control" maxlength="200" placeholder="{{ __('Misal: Maintenance / Pelanggaran TOS') }}">
                    </div>
                    <div class="d-flex align-items-center gap-2.5 mb-1">
                        <input type="hidden" name="notify_customer" value="0">
                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                            <input class="form-check-input m-0" type="checkbox" role="switch" id="bulkSuspendNotify" name="notify_customer" value="1" checked>
                        </div>
                        <label class="form-check-label small fw-semibold mb-0" for="bulkSuspendNotify">{{ __('Beritahu pelanggan via Notification Hub & Telegram') }}</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-warning text-dark rounded-pill px-4 fw-semibold">
                        <i class="fas fa-ban me-1"></i>{{ __('Suspend Terpilih') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: HAPUS MASSAL AKUN TERPILIH (ADMIN ONLY)                        --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="bulkDeleteVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 460px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 36px; height: 36px;">
                        <i class="fas fa-trash"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">{{ __('Hapus Permanen Massal') }}</h5>
                        <div class="small text-muted" id="bulkDeleteSubtitle">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bulkDeleteVpnForm" action="{{ route('admin.vpn-accounts.bulk-delete') }}" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_bulk_delete" data-bg-title="{{ __('Hapus Massal Akun VPN') }}">
                @csrf
                <div id="bulkDeleteHiddenInputs"></div>
                <div class="modal-body pt-1 pb-2">
                    <div class="alert alert-danger border-0 py-2.5 px-3 small mb-2" style="border-radius: 12px;">
                        <div class="fw-bold mb-0.5"><i class="fas fa-triangle-exclamation me-1"></i>{{ __('Tindakan tidak dapat dibatalkan!') }}</div>
                        <div id="bulkDeleteInfoText">{{ __('Akun terpilih akan dihapus permanen dari VPS dan database lokal. Routing Gateway disinkronkan 1 kali otomatis di akhir, dan akun Relay infrastruktur tetap dilindungi.') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">
                        <i class="fas fa-trash me-1"></i>{{ __('Hapus Permanen') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: PINDAH MASSAL AKUN TERPILIH (HYBRID ZERO-CONFIG + SSH)         --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="bulkMoveVpnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 500px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 36px; height: 36px;">
                        <i class="fas fa-right-left"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">{{ __('Pindah Massal Akun Terpilih') }}</h5>
                        <div class="small text-muted" id="bulkMoveSubtitle">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bulkMoveVpnForm" action="{{ route('admin.vpn-accounts.bulk-move-server') }}" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_bulk_move" data-bg-title="{{ __('Pindah Massal Akun VPN') }}">
                @csrf
                <div id="bulkMoveHiddenInputs"></div>
                <div class="modal-body pt-1 pb-2">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ __('Pilih Server Tujuan') }} <span class="text-danger">*</span></label>
                        <select name="target_server_id" id="bulkMoveTargetServer" class="form-select" required>
                            <option value="">{{ __('-- Pilih Server Tujuan --') }}</option>
                            @foreach($servers->where('is_active', true) as $srvOpt)
                                <option value="{{ $srvOpt->id }}"
                                        data-relay-ready="{{ ($srvOpt->isGatewayPrimary() || $srvOpt->hasRelayConfig()) ? '1' : '0' }}"
                                        data-is-primary="{{ $srvOpt->isGatewayPrimary() ? '1' : '0' }}">
                                    {{ $srvOpt->name }} ({{ $srvOpt->code }}){{ $srvOpt->last_status === 'online' ? ' — Online' : '' }}{{ $srvOpt->hasRelayConfig() ? ' • Relay Ready' : ($srvOpt->isGatewayPrimary() ? ' • Gateway Utama' : '') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="bulkMoveZeroConfigAlert" class="alert alert-success border-0 py-2 px-3 small mb-2 d-none" style="border-radius: 12px;">
                        <i class="fas fa-bolt me-1"></i><span id="bulkMoveZeroConfigText"></span>
                    </div>

                    <div id="bulkMovePhysicalAlert" class="alert alert-warning border-0 py-2 px-3 small mb-2 d-none" style="border-radius: 12px;">
                        <i class="fas fa-triangle-exclamation me-1"></i><span id="bulkMovePhysicalText"></span>
                    </div>

                    <div id="bulkMoveSameServerNote" class="small text-muted mb-2 d-none"></div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ __('Catatan / Alasan Pemindahan (Opsional)') }}</label>
                        <input type="text" name="reason" id="bulkMoveReason" class="form-control" maxlength="200" placeholder="{{ __('Misal: Optimasi server / Maintenance berkala') }}">
                    </div>

                    <div class="d-flex align-items-center gap-2.5 mb-2" id="bulkMoveDeleteSourceWrap">
                        <input type="hidden" name="delete_from_source" value="0">
                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                            <input class="form-check-input m-0" type="checkbox" role="switch" id="bulkMoveDeleteSource" name="delete_from_source" value="1" checked>
                        </div>
                        <label class="form-check-label small fw-semibold mb-0" for="bulkMoveDeleteSource">{{ __('Hapus akun SSH/Standalone dari server asal setelah berhasil dipindahkan') }}</label>
                    </div>

                    <div class="d-flex align-items-center gap-2.5 mb-2">
                        <input type="hidden" name="notify_customer" value="0">
                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                            <input class="form-check-input m-0" type="checkbox" role="switch" id="bulkMoveNotifyCustomer" name="notify_customer" value="1" checked>
                        </div>
                        <label class="form-check-label small fw-semibold mb-0" for="bulkMoveNotifyCustomer">{{ __('Beritahu pelanggan via Notification Hub & Telegram (Zero-Config untuk Xray Gateway, info update config untuk SSH/Standalone)') }}</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" id="bulkMoveSubmitBtn">
                        <i class="fas fa-right-left me-1"></i>{{ __('Pindahkan Akun Terpilih') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: PINDAH SERVER AKUN VPN (PER-AKUN — ADMIN ONLY)                 --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="moveVpnAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 480px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 36px; height: 36px;">
                        <i class="fas fa-right-left"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">{{ __('Pindah Server Akun VPN') }}</h5>
                        <div class="small text-muted" id="moveVpnSub">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="moveVpnAccountForm" method="POST" class="no-loader" data-bg-task="true" data-bg-type="admin_vpn_move_server" data-bg-title="{{ __('Memindahkan Server Akun VPN') }}">
                @csrf
                <div class="modal-body pt-1 pb-2">
                    <div class="p-3 rounded-4 border mb-3 small" style="background: var(--surface-container-low);">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="text-muted">{{ __('Server Asal:') }}</span>
                            <strong id="moveVpnSourceServer">-</strong>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="text-muted">{{ __('Pemilik Akun:') }}</span>
                            <strong id="moveVpnOwnerName">-</strong>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="text-muted">{{ __('Masa Aktif:') }}</span>
                            <strong id="moveVpnExpiry">-</strong>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ __('Pilih Server Tujuan') }}</label>
                        <select name="target_server_id" id="moveVpnTargetServer" class="form-select" required>
                            <option value="">{{ __('-- Pilih Server Tujuan --') }}</option>
                            @foreach($servers->where('is_active', true) as $srvOpt)
                                <option value="{{ $srvOpt->id }}"
                                        data-relay-ready="{{ ($srvOpt->isGatewayPrimary() || $srvOpt->hasRelayConfig()) ? '1' : '0' }}"
                                        data-is-primary="{{ $srvOpt->isGatewayPrimary() ? '1' : '0' }}">
                                    {{ $srvOpt->name }} ({{ $srvOpt->code }}){{ $srvOpt->last_status === 'online' ? ' — Online' : '' }}{{ $srvOpt->hasRelayConfig() ? ' • Relay Ready' : ($srvOpt->isGatewayPrimary() ? ' • Gateway Utama' : '') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="moveVpnZeroConfigBadge" class="alert alert-success border-0 py-2 px-3 small mb-3 d-none" style="border-radius: 12px;">
                        <div class="fw-bold mb-0.5"><i class="fas fa-bolt me-1"></i>{{ __('Zero-Config Switch Aktif') }}</div>
                        <div>{{ __('Rute server akun ini akan dialihkan otomatis di Gateway dalam < 1 detik. Domain & konfigurasi di HP pelanggan TIDAK berubah sama sekali.') }}</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ __('Catatan / Alasan Pemindahan (Opsional)') }}</label>
                        <input type="text" name="reason" id="moveVpnReason" class="form-control" maxlength="200" placeholder="{{ __('Misal: Maintenance server lama / Optimasi rute') }}">
                    </div>

                    <div class="form-check form-switch mb-2" id="moveVpnDeleteSourceWrap">
                        <input type="hidden" name="delete_from_source" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="moveVpnDeleteSource" name="delete_from_source" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="moveVpnDeleteSource">{{ __('Hapus akun dari server asal setelah berhasil dipindahkan') }}</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="notify_customer" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="moveVpnNotifyCustomer" name="notify_customer" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="moveVpnNotifyCustomer" id="moveVpnNotifyLabel">{{ __('Beritahu pelanggan via Notification Hub & Telegram (info konfigurasi baru)') }}</label>
                    </div>

                    <div class="alert alert-info border-0 py-2 px-3 small mb-0" id="moveVpnStandardInfo" style="border-radius: 12px;">
                        <i class="fas fa-circle-info me-1"></i>{{ __('UUID/password, kuota, limit IP, dan sisa masa aktif akan dipertahankan. Domain & konfigurasi akun akan diperbarui otomatis sesuai server tujuan.') }}
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-right-left me-1"></i>{{ __('Pindahkan Sekarang') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: KONFIGURASI PERAN GATEWAY & RELAY EXIT NODE (ADMIN ONLY)       --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="relayConfigModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 520px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 36px; height: 36px;">
                        <i class="fas fa-route"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">{{ __('Peran Gateway & Relay Exit Node') }}</h5>
                        <div class="small text-muted" id="relayModalSub">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="relayConfigForm" method="POST">
                @csrf
                <div class="modal-body pt-1 pb-2">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ __('Peran Server dalam Topologi Gateway') }}</label>
                        <select name="gateway_role" id="relayRoleSelect" class="form-select" required>
                            <option value="standalone">{{ __('Standalone (Server Mandiri / Non-Gateway)') }}</option>
                            <option value="gateway_primary">{{ __('Gateway Utama (dev.serverope.tech — Direct Egress)') }}</option>
                            <option value="gateway_standby">{{ __('Standby Failover Gateway + Exit Node Relay') }}</option>
                            <option value="exit_node">{{ __('Exit Node (Penerima Trafik Relay dari Gateway)') }}</option>
                        </select>
                    </div>

                    <div id="relayOutboundFields">
                        <div class="alert alert-info border-0 py-2 px-3 small mb-3" style="border-radius: 12px;">
                            <i class="fas fa-circle-info me-1"></i>{{ __('Buat 1 akun VLESS/VMess/Trojan khusus di server Exit Node ini (mis. username relay_gw), lalu masukkan UUID & detailnya agar Gateway Utama bisa meneruskan trafik user ke region ini.') }}
                        </div>

                        <div class="row g-2.5 mb-2.5">
                            <div class="col-6">
                                <label class="form-label small fw-bold">{{ __('Tag Outbound') }}</label>
                                <input type="text" name="relay_outbound_tag" id="relayTagInput" class="form-control form-control-sm font-monospace" placeholder="relay_sg1" pattern="relay_[a-zA-Z0-9_-]{1,32}">
                            </div>
                            <div class="col-3">
                                <label class="form-label small fw-bold">{{ __('Protokol') }}</label>
                                <select name="relay_protocol" id="relayProtoSelect" class="form-select form-select-sm">
                                    <option value="vless">VLESS</option>
                                    <option value="vmess">VMess</option>
                                    <option value="trojan">Trojan</option>
                                </select>
                            </div>
                            <div class="col-3">
                                <label class="form-label small fw-bold">{{ __('Transport') }}</label>
                                <select name="relay_network" id="relayNetSelect" class="form-select form-select-sm">
                                    <option value="ws">WS</option>
                                    <option value="grpc">gRPC</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2.5 mb-2.5">
                            <div class="col-8">
                                <label class="form-label small fw-bold">{{ __('Host / Domain Exit Node') }}</label>
                                <input type="text" name="relay_host" id="relayHostInput" class="form-control form-control-sm font-monospace" placeholder="ini.belajaridn.us.ci">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold">{{ __('Port TLS') }}</label>
                                <input type="number" name="relay_port" id="relayPortInput" class="form-control form-control-sm" value="443" min="1" max="65535">
                            </div>
                        </div>

                        <div class="mb-2.5">
                            <label class="form-label small fw-bold d-flex align-items-center justify-content-between">
                                <span>{{ __('UUID / Password Akun Relay') }}</span>
                                <span id="relayUuidSavedBadge" class="badge bg-success-subtle text-success rounded-pill d-none" style="font-size: 0.65rem;">{{ __('Tersimpan (kosongkan jika tidak ganti)') }}</span>
                            </label>
                            <input type="text" name="relay_uuid" id="relayUuidInput" class="form-control form-control-sm font-monospace" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" autocomplete="off">
                        </div>

                        <div class="row g-2.5 mb-2.5">
                            <div class="col-6">
                                <label class="form-label small fw-bold">{{ __('Path / ServiceName') }}</label>
                                <input type="text" name="relay_path" id="relayPathInput" class="form-control form-control-sm font-monospace" placeholder="/vless atau vless-grpc">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">{{ __('SNI (Opsional)') }}</label>
                                <input type="text" name="relay_sni" id="relaySniInput" class="form-control form-control-sm font-monospace" placeholder="Sama dengan Host">
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2.5 mt-2 mb-1">
                            <input type="hidden" name="relay_allow_insecure" value="0">
                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                <input class="form-check-input m-0" type="checkbox" role="switch" id="relayAllowInsecureInput" name="relay_allow_insecure" value="1">
                            </div>
                            <label class="form-check-label small mb-0" for="relayAllowInsecureInput">{{ __('Izinkan Sertifikat Self-Signed (allowInsecure)') }}</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i>{{ __('Simpan Peran & Relay') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL: TAMBAH / EDIT TEMPLATE SNI (ADMIN ONLY)                        --}}
{{-- ===================================================================== --}}
<div class="modal fade" id="sniPresetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 500px;">
        <div class="modal-content border-0" style="border-radius: 24px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 36px; height: 36px;">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="sniPresetModalTitle">{{ __('Tambah Template SNI') }}</h5>
                        <div class="small text-muted">{{ __('Entry bug host / SNI untuk konfigurasi VPN Xray') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="sniPresetForm" method="POST" action="{{ route('admin.vpn-accounts.sni-presets.store') }}">
                @csrf
                <input type="hidden" name="_method" id="sniPresetMethod" value="POST">
                <div class="modal-body pt-1 pb-2">
                    <div class="row g-2.5 mb-2.5">
                        <div class="col-7">
                            <label class="form-label small fw-bold">{{ __('Nama Template') }}</label>
                            <input type="text" name="name" id="sniPresetName" class="form-control" required maxlength="80" placeholder="{{ __('Misal: TikTok / Zoom / Vidio') }}">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold">{{ __('Tag Label Config') }}</label>
                            <input type="text" name="tag" id="sniPresetTag" class="form-control" maxlength="40" placeholder="{{ __('Misal: TikTok') }}">
                        </div>
                    </div>

                    <div id="sniPresetCustomFields">
                        <div class="row g-2.5 mb-2.5">
                            <div class="col-5">
                                <label class="form-label small fw-bold">{{ __('Mode SNI') }}</label>
                                <select name="type" id="sniPresetType" class="form-select">
                                    <option value="wildcard">{{ __('Wildcard (Addr + Host.Domain)') }}</option>
                                    <option value="sni_only">{{ __('SNI Only (Server Addr + Bug SNI)') }}</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label small fw-bold">{{ __('Bug Host / Domain') }}</label>
                                <input type="text" name="host" id="sniPresetHost" class="form-control font-monospace" maxlength="180" placeholder="api24-normal-alisg.tiktokv.com">
                            </div>
                        </div>
                    </div>

                    <div class="row g-2.5 mb-2.5">
                        <div class="col-8">
                            <label class="form-label small fw-bold">{{ __('Keterangan (Opsional)') }}</label>
                            <input type="text" name="description" id="sniPresetDesc" class="form-control" maxlength="255" placeholder="{{ __('Catatan operator / paket kuota') }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">{{ __('Urutan') }}</label>
                            <input type="number" name="sort_order" id="sniPresetSort" class="form-control" min="1" max="9999" value="70">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3" id="sniPresetActiveWrap">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="sniPresetActive" name="is_active" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="sniPresetActive">{{ __('Tampilkan template ini di Checkout & menu Akun VPN') }}</label>
                    </div>

                    {{-- Live Routing Preview Box --}}
                    <div class="p-3 rounded-4 border small" style="background: var(--surface-container-low);">
                        <div class="fw-bold text-primary mb-1.5 d-flex align-items-center gap-1.5">
                            <i class="fas fa-eye"></i>
                            <span>{{ __('Live Preview Config Xray') }}</span>
                        </div>
                        <div class="font-monospace d-flex flex-column gap-1" style="font-size: 0.74rem;">
                            <div><span class="text-muted">Address :</span> <strong class="text-body" id="sniPrevAddr">-</strong></div>
                            <div><span class="text-muted">Host/SNI:</span> <strong class="text-body" id="sniPrevSni">-</strong></div>
                            <div><span class="text-muted">Remark  :</span> <strong class="text-body" id="sniPrevRemark">-</strong></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i><span id="sniPresetSubmitLabel">{{ __('Simpan Template') }}</span>
                    </button>
                </div>
            </form>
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

    // =========================================================================
    // 1. UNIFIED TAB SYNC (Header Buttons + URL Query Param + Lazy Activity Tab)
    // =========================================================================
    const hdrAcc = document.getElementById('vpnHeaderActionsAccounts');
    const hdrSrv = document.getElementById('vpnHeaderActionsServers');
    const hdrAct = document.getElementById('vpnHeaderActionsActivity');
    const hdrSni = document.getElementById('vpnHeaderActionsSniTemplates');
    let onActivityTabActivated = null;
    let onActivityTabDeactivated = null;

    document.querySelectorAll('#adminVpnMainTabs [data-vpn-tab]').forEach(function (tabBtn) {
        tabBtn.addEventListener('shown.bs.tab', function () {
            const tab = this.dataset.vpnTab;
            if (hdrAcc) hdrAcc.classList.toggle('d-none', tab !== 'accounts');
            if (hdrSrv) hdrSrv.classList.toggle('d-none', tab !== 'servers');
            if (hdrAct) hdrAct.classList.toggle('d-none', tab !== 'activity');
            if (hdrSni) hdrSni.classList.toggle('d-none', tab !== 'sni-templates');

            if (typeof this.scrollIntoView === 'function') {
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }

            // Update badge contrast on pills
            document.querySelectorAll('#adminVpnMainTabs [data-vpn-tab]').forEach(function (b) {
                const badge = b.querySelector('.badge');
                if (!badge) return;
                const active = b.classList.contains('active');
                badge.className = 'badge rounded-pill ' + (active ? 'bg-body text-primary border' : 'bg-primary-subtle text-primary');
            });

            if (window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState(null, '', url.toString());
            }

            if (tab === 'activity') {
                if (typeof onActivityTabActivated === 'function') onActivityTabActivated();
            } else {
                if (typeof onActivityTabDeactivated === 'function') onActivityTabDeactivated();
            }
        });
    });

    // =========================================================================
    // 2. CONFIG & QR VIEWER WITH LAZY AUTO-FETCH + LIVE PRESET SNI SWITCHER
    // =========================================================================
    let currentConfigUrl = '';
    let activeConfigState = null;
    const configModalEl = document.getElementById('vpnConfigViewerModal');
    const configLoadingEl = document.getElementById('vpnConfigLoading');
    const configBodyEl = document.getElementById('vpnConfigBodyContent');
    const configSniWrap = document.getElementById('vpnConfigSniWrap');
    const configSniSelect = document.getElementById('vpnConfigSniSelect');

    function encodeB64Utf8(str) {
        try { return btoa(unescape(encodeURIComponent(str))); } catch (e) { return btoa(str); }
    }

    const adminVpnSniPresetsMap = @js(\App\Support\VpnSniPresets::jsMap());

    function buildXrayLinksForSni(protocol, domain, uuid, username, sniMode) {
        if (!domain || !uuid || !protocol || protocol === 'ssh') return null;
        let addr = domain, host = domain, sni = domain, label = username;
        const preset = adminVpnSniPresetsMap[String(sniMode)] || adminVpnSniPresetsMap['3'];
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

    function formatXrayTextForSni(payload, links, sniMode) {
        const protoUpper = String(payload.protocol || '').toUpperCase();
        const quotaText = (Number(payload.quota_gb || 0) > 0) ? (payload.quota_gb + ' GB') : 'Unlimited';
        const presetName = (adminVpnSniPresetsMap[String(sniMode)] && adminVpnSniPresetsMap[String(sniMode)].short_label) || 'Default SNI';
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

    function parseSshDetails(payload, fullText) {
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

    function renderSshStructuredCard(container, payload, fullText) {
        const d = parseSshDetails(payload, fullText);
        const hcTls = d.password ? `${d.host}:443@${d.username}:${d.password}` : `${d.host}:443@${d.username}`;
        const hcNtls = d.password ? `${d.host}:80@${d.username}:${d.password}` : `${d.host}:80@${d.username}`;

        const metaBadges = [];
        metaBadges.push('<span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1"><i class="fas fa-terminal me-1"></i>SSH</span>');
        if (d.slowDns) metaBadges.push('<span class="badge bg-info-subtle text-info rounded-pill px-2.5 py-1"><i class="fas fa-satellite-dish me-1"></i>SlowDNS</span>');
        if (d.ipLimit) metaBadges.push(`<span class="badge bg-secondary-subtle text-body rounded-pill px-2.5 py-1"><i class="fas fa-laptop me-1"></i>${escHtml(d.ipLimit)}</span>`);
        if (d.expiredAt) metaBadges.push(`<span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1"><i class="fas fa-calendar-check me-1"></i>Exp: ${escHtml(d.expiredAt)}</span>`);

        const credRow = (label, value, isPass = false) => `
            <div class="d-flex align-items-center justify-content-between gap-2 py-2 px-3 border-bottom ssh-cred-row">
                <div class="min-w-0 flex-grow-1">
                    <div class="text-muted" style="font-size: 0.7rem;">${escHtml(label)}</div>
                    <div class="font-monospace fw-semibold text-body small text-break ${isPass ? 'ssh-pass-val' : ''}" data-raw="${escHtml(value)}" data-masked="${isPass ? '1' : '0'}">${isPass ? '••••••••' : escHtml(value)}</div>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    ${isPass ? '<button type="button" class="btn btn-sm btn-light border rounded-pill px-2 btn-ssh-toggle-pass" title="{{ __("Tampilkan/Sembunyikan") }}"><i class="fas fa-eye"></i></button>' : ''}
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 btn-ssh-copy-val" data-copy="${escHtml(value)}" title="{{ __("Salin") }}"><i class="fas fa-copy"></i></button>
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
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-0.5 small fw-semibold btn-ssh-copy-val" data-copy="${escHtml(d.wsPayload)}">
                        <i class="fas fa-copy me-1"></i>{{ __("Salin Payload") }}
                    </button>
                </div>
                <div class="font-monospace small p-2 rounded-3 bg-body-tertiary border text-break" style="font-size: 0.76rem; line-height: 1.45;">${escHtml(d.wsPayload)}</div>
            </div>` : ''}
        `;

        container.querySelectorAll('.ssh-cred-row:last-child').forEach(r => r.classList.remove('border-bottom'));

        container.querySelectorAll('.btn-ssh-copy-val').forEach(btn => {
            btn.addEventListener('click', function () {
                navigator.clipboard?.writeText(this.dataset.copy || '');
                const orig = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check text-success"></i>';
                setTimeout(() => { this.innerHTML = orig; }, 1400);
            });
        });

        container.querySelectorAll('.btn-ssh-toggle-pass').forEach(btn => {
            btn.addEventListener('click', function () {
                const row = this.closest('.ssh-cred-row');
                const valEl = row?.querySelector('.ssh-pass-val');
                if (!valEl) return;
                const masked = valEl.dataset.masked === '1';
                valEl.textContent = masked ? (valEl.dataset.raw || '') : '••••••••';
                valEl.dataset.masked = masked ? '0' : '1';
                this.innerHTML = masked ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            });
        });
    }

    const vpnRawTextarea = document.getElementById('vpnConfigFullText');
    const btnToggleVpnRaw = document.getElementById('btnToggleVpnRawText');
    btnToggleVpnRaw?.addEventListener('click', function () {
        if (!vpnRawTextarea) return;
        const hidden = vpnRawTextarea.classList.toggle('d-none');
        this.querySelector('span').textContent = hidden ? '{{ __("Lihat Teks Mentah") }}' : '{{ __("Sembunyikan Teks Mentah") }}';
    });

    function renderVpnConfigPayload(title, payload, fullText, overrideSni = null) {
        document.getElementById('vpnConfigViewerTitle').textContent = title || 'VPN Config';
        activeConfigState = { title, payload, fullText };

        let linksObj = (payload && payload.links && typeof payload.links === 'object') ? payload.links : null;
        let textToShow = fullText || '';

        const isSsh = !!(
            (payload && String(payload.protocol || '').toLowerCase() === 'ssh') ||
            (payload && payload.ssh_info) ||
            /^SSH\b/i.test(String(title || '')) ||
            /===\s*SSH ACCOUNT\s*===/i.test(textToShow)
        );

        const canSwitchSni = !!(payload && payload.protocol && payload.protocol !== 'ssh' && payload.domain && payload.uuid);
        if (configSniWrap && configSniSelect) {
            configSniWrap.classList.toggle('d-none', !canSwitchSni);
            if (canSwitchSni) {
                const chosenSni = overrideSni || String(payload.sni_mode || '3');
                configSniSelect.value = Object.prototype.hasOwnProperty.call(adminVpnSniPresetsMap, chosenSni) ? chosenSni : '3';
                if (overrideSni !== null) {
                    const regenerated = buildXrayLinksForSni(String(payload.protocol).toLowerCase(), payload.domain, payload.uuid, payload.username || '', configSniSelect.value);
                    if (regenerated) {
                        linksObj = regenerated;
                        textToShow = formatXrayTextForSni(payload, regenerated, configSniSelect.value);
                    }
                }
            }
        }

        document.getElementById('vpnConfigFullText').value = textToShow;

        const sshWrap = document.getElementById('vpnSshStructured');
        const linksWrap = document.getElementById('vpnLinksContainer');
        const qrWrap = document.getElementById('vpnQrContainer');
        const qrCanvas = document.getElementById('vpnConfigQrCanvas');
        linksWrap.innerHTML = '';

        if (isSsh && sshWrap) {
            qrWrap.classList.add('d-none');
            linksWrap.classList.add('d-none');
            sshWrap.classList.remove('d-none');
            renderSshStructuredCard(sshWrap, payload, textToShow);
            if (vpnRawTextarea) vpnRawTextarea.classList.add('d-none');
            if (btnToggleVpnRaw) {
                btnToggleVpnRaw.classList.remove('d-none');
                btnToggleVpnRaw.querySelector('span').textContent = '{{ __("Lihat Teks Mentah") }}';
            }
            return;
        }

        if (sshWrap) {
            sshWrap.classList.add('d-none');
            sshWrap.innerHTML = '';
        }
        linksWrap.classList.remove('d-none');
        if (vpnRawTextarea) vpnRawTextarea.classList.remove('d-none');
        if (btnToggleVpnRaw) btnToggleVpnRaw.classList.add('d-none');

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

    configSniSelect?.addEventListener('change', function () {
        if (!activeConfigState || !activeConfigState.payload) return;
        renderVpnConfigPayload(activeConfigState.title, activeConfigState.payload, activeConfigState.fullText, this.value);
    });

    async function openVpnConfigModal(title, payload, fullText, configUrl, forceRefresh = false) {
        currentConfigUrl = configUrl || '';
        document.getElementById('vpnConfigViewerTitle').textContent = title || 'VPN Config';
        const needsFetch = forceRefresh || (!payload && (!fullText || !fullText.trim()));

        bootstrap.Modal.getOrCreateInstance(configModalEl).show();

        if (!needsFetch) {
            configLoadingEl.classList.add('d-none');
            configBodyEl.classList.remove('d-none');
            renderVpnConfigPayload(title, payload, fullText);
            return;
        }

        if (!currentConfigUrl) {
            configLoadingEl.classList.add('d-none');
            configBodyEl.classList.remove('d-none');
            renderVpnConfigPayload(title, payload, fullText || '{{ __("Konfigurasi belum tersedia.") }}');
            return;
        }

        configLoadingEl.classList.remove('d-none');
        configBodyEl.classList.add('d-none');
        try {
            const url = currentConfigUrl + (forceRefresh ? '?refresh=1' : '');
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            configLoadingEl.classList.add('d-none');
            configBodyEl.classList.remove('d-none');
            renderVpnConfigPayload(data.title || title, data.config_payload || null, data.config_link || '');
        } catch (e) {
            configLoadingEl.classList.add('d-none');
            configBodyEl.classList.remove('d-none');
            renderVpnConfigPayload(title, null, '{{ __("Gagal menarik detail konfigurasi dari panel VPN.") }}');
        }
    }

    const btnRefreshCfg = document.getElementById('btnRefreshVpnConfig');
    if (btnRefreshCfg) {
        btnRefreshCfg.addEventListener('click', function () {
            if (!currentConfigUrl) return;
            openVpnConfigModal(document.getElementById('vpnConfigViewerTitle').textContent, null, '', currentConfigUrl, true);
        });
    }

    const copyAllBtn = document.getElementById('btnCopyFullVpnConfig');
    if (copyAllBtn) {
        copyAllBtn.addEventListener('click', function () {
            navigator.clipboard?.writeText(document.getElementById('vpnConfigFullText').value);
            const orig = this.innerHTML;
            this.innerHTML = '<i class="fas fa-check text-success me-1"></i>{{ __("Tersalin!") }}';
            setTimeout(() => { this.innerHTML = orig; }, 1600);
        });
    }

    // Delegated row click handlers (survive zero-reload partial DOM island refreshes)
    document.addEventListener('click', function (ev) {
        const target = ev.target && typeof ev.target.closest === 'function' ? ev.target : null;
        if (!target) return;

        const cfgBtn = target.closest('.btn-direct-vpn-config');
        if (cfgBtn) {
            let parsedPayload = null;
            try { parsedPayload = JSON.parse(cfgBtn.dataset.payload || 'null'); } catch (e) {}
            openVpnConfigModal(cfgBtn.dataset.title || 'VPN Config', parsedPayload, cfgBtn.dataset.text || '', cfgBtn.dataset.configUrl || '', false);
            return;
        }

        const suspBtn = target.closest('.btn-direct-vpn-suspend');
        if (suspBtn) {
            document.getElementById('adminSuspendForm').action = suspBtn.dataset.action || '';
            document.getElementById('suspendModalUsername').value = suspBtn.dataset.username || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('adminSuspendVpnModal')).show();
        }
    });

    // =========================================================================
    // 3. ADMIN ACTION SHEET MODAL (SMARTPHONE / MOBILE ONLY)
    // =========================================================================
    const sheetModalEl = document.getElementById('adminVpnActionSheetModal');
    let activeSheetData = null;

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-admin-vpn-sheet') : null;
        if (!btn) return;
        let parsedPayload = null;
        try { parsedPayload = JSON.parse(btn.dataset.payload || 'null'); } catch (e) {}

        activeSheetData = {
            username: btn.dataset.username || '',
            protocol: btn.dataset.protocol || '',
            server: btn.dataset.server || '',
            serverId: btn.dataset.serverId || '',
            status: btn.dataset.status || '',
            statusLabel: btn.dataset.statusLabel || '',
            configUrl: btn.dataset.configUrl || '',
            devicesUrl: btn.dataset.devicesUrl || '',
            transferUrl: btn.dataset.transferUrl || '',
            moveUrl: btn.dataset.moveUrl || '',
            gatewayRouted: btn.dataset.gatewayRouted === '1',
            gatewayId: btn.dataset.gatewayId || '',
            expiredLabel: btn.dataset.expiredLabel || '-',
            ownerId: btn.dataset.ownerId || '',
            ownerName: btn.dataset.ownerName || '-',
            ownerUsername: btn.dataset.ownerUsername || '',
            notifyUrl: btn.dataset.notifyUrl || '',
            payload: parsedPayload,
            text: btn.dataset.text || '',
            suspendUrl: btn.dataset.suspendUrl || '',
            unsuspendUrl: btn.dataset.unsuspendUrl || '',
            syncUrl: btn.dataset.syncUrl || '',
            retryUrl: btn.dataset.retryUrl || '',
            deleteUrl: btn.dataset.deleteUrl || '',
        };

        document.getElementById('sheetAdminVpnUser').textContent = activeSheetData.username;
        document.getElementById('sheetAdminVpnProto').textContent = activeSheetData.protocol;
        document.getElementById('sheetAdminVpnMeta').textContent = activeSheetData.server + ' • ' + activeSheetData.statusLabel;

        const isFailed = activeSheetData.status === 'failed' || activeSheetData.status === 'provisioning';
        const isSuspended = activeSheetData.status === 'suspended';
        const isSshProto = (activeSheetData.protocol || '').toLowerCase() === 'ssh';

        document.getElementById('sheetBtnDevices')?.classList.toggle('d-none', isFailed || !activeSheetData.devicesUrl);
        document.getElementById('sheetBtnActivity')?.classList.toggle('d-none', isFailed || isSshProto || !activeSheetData.username);
        document.getElementById('sheetBtnMoveServer')?.classList.toggle('d-none', isFailed || !activeSheetData.moveUrl);
        const fNotify = document.getElementById('sheetFormNotify');
        if (fNotify) {
            fNotify.classList.toggle('d-none', isFailed || !activeSheetData.notifyUrl);
            fNotify.action = activeSheetData.notifyUrl;
        }

        document.getElementById('sheetBtnSuspend').classList.toggle('d-none', isFailed || isSuspended);
        const fUnsusp = document.getElementById('sheetFormUnsuspend');
        fUnsusp.classList.toggle('d-none', isFailed || !isSuspended);
        fUnsusp.action = activeSheetData.unsuspendUrl;

        const fSync = document.getElementById('sheetFormSync');
        fSync.classList.toggle('d-none', isFailed);
        fSync.action = activeSheetData.syncUrl;

        const fRetry = document.getElementById('sheetFormRetry');
        fRetry.classList.toggle('d-none', !isFailed);
        fRetry.action = activeSheetData.retryUrl;

        document.getElementById('sheetFormDelete').action = activeSheetData.deleteUrl;

        bootstrap.Modal.getOrCreateInstance(sheetModalEl).show();
    });

    document.getElementById('sheetBtnViewConfig')?.addEventListener('click', function () {
        if (!activeSheetData) return;
        bootstrap.Modal.getOrCreateInstance(sheetModalEl).hide();
        openVpnConfigModal(
            activeSheetData.protocol + ' — ' + activeSheetData.username,
            activeSheetData.payload,
            activeSheetData.text,
            activeSheetData.configUrl,
            false
        );
    });

    document.getElementById('sheetBtnSuspend')?.addEventListener('click', function () {
        if (!activeSheetData) return;
        bootstrap.Modal.getOrCreateInstance(sheetModalEl).hide();
        document.getElementById('adminSuspendForm').action = activeSheetData.suspendUrl;
        document.getElementById('suspendModalUsername').value = activeSheetData.username;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('adminSuspendVpnModal')).show();
    });

    // =========================================================================
    // 4. EDIT VPN ACCOUNT INFO MODAL (TETAP / TAMBAH / KURANGI / TANGGAL + LIMIT)
    // =========================================================================
    let editVpnBaseExpiryDate = null;
    let editVpnBaseExpiredLabel = '-';
    const editVpnForm = document.getElementById('adminEditVpnInfoForm');
    const editVpnModeInput = document.getElementById('editVpnExpiryMode');
    const editVpnDaysWrap = document.getElementById('editVpnDaysWrap');
    const editVpnDaysLabel = document.getElementById('editVpnDaysLabel');
    const editVpnDaysInput = document.getElementById('editVpnDaysInput');
    const editVpnAddPresets = document.getElementById('editVpnAddPresets');
    const editVpnReducePresets = document.getElementById('editVpnReducePresets');
    const editVpnDateWrap = document.getElementById('editVpnDateWrap');
    const editVpnDateInput = document.getElementById('editVpnDateInput');
    const editVpnPreviewEl = document.getElementById('editVpnExpiryPreview');
    const editVpnReactivateWrap = document.getElementById('editVpnReactivateWrap');
    const editVpnReactivateCheck = document.getElementById('editVpnReactivateCheck');

    function formatIdShortDate(dt) {
        if (!dt || isNaN(dt.getTime())) return '-';
        return dt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function updateEditVpnPreview() {
        if (!editVpnPreviewEl) return;
        const mode = editVpnModeInput ? editVpnModeInput.value : 'keep';
        const now = new Date();

        if (mode === 'keep') {
            editVpnPreviewEl.textContent = editVpnBaseExpiredLabel + ' ({{ __("Tidak berubah") }})';
            return;
        }
        if (mode === 'set_date') {
            const raw = editVpnDateInput ? editVpnDateInput.value : '';
            if (!raw) {
                editVpnPreviewEl.textContent = '-';
                return;
            }
            const parsed = new Date(raw + 'T23:59:59');
            editVpnPreviewEl.textContent = formatIdShortDate(parsed);
            return;
        }

        const days = Math.max(0, parseInt(editVpnDaysInput?.value || '0', 10) || 0);
        if (days < 1) {
            editVpnPreviewEl.textContent = editVpnBaseExpiredLabel;
            return;
        }

        if (mode === 'add') {
            const base = (editVpnBaseExpiryDate && editVpnBaseExpiryDate > now) ? new Date(editVpnBaseExpiryDate.getTime()) : new Date(now.getTime());
            base.setDate(base.getDate() + days);
            editVpnPreviewEl.textContent = formatIdShortDate(base);
        } else if (mode === 'reduce') {
            const base = editVpnBaseExpiryDate ? new Date(editVpnBaseExpiryDate.getTime()) : new Date(now.getTime());
            base.setDate(base.getDate() - days);
            if (base < now) {
                editVpnPreviewEl.textContent = formatIdShortDate(now) + ' ({{ __("Hari ini") }})';
            } else {
                editVpnPreviewEl.textContent = formatIdShortDate(base);
            }
        }
    }

    function setEditVpnMode(mode) {
        if (editVpnModeInput) editVpnModeInput.value = mode;
        document.querySelectorAll('.btn-edit-vpn-mode').forEach(function (b) {
            const isActive = b.dataset.mode === mode;
            b.classList.toggle('active', isActive);
            b.classList.toggle('btn-primary', isActive);
            b.classList.toggle('btn-light', !isActive);
            b.classList.toggle('border', !isActive);
            b.classList.toggle('text-body', !isActive);
        });

        const isDaysMode = mode === 'add' || mode === 'reduce';
        editVpnDaysWrap?.classList.toggle('d-none', !isDaysMode);
        editVpnDateWrap?.classList.toggle('d-none', mode !== 'set_date');
        editVpnAddPresets?.classList.toggle('d-none', mode !== 'add');
        editVpnReducePresets?.classList.toggle('d-none', mode !== 'reduce');

        if (editVpnDaysInput) {
            editVpnDaysInput.required = isDaysMode;
            editVpnDaysInput.min = isDaysMode ? '1' : '0';
            if (isDaysMode && (!editVpnDaysInput.value || parseInt(editVpnDaysInput.value, 10) < 1)) {
                editVpnDaysInput.value = mode === 'add' ? '30' : '7';
            }
        }
        if (editVpnDaysLabel) {
            editVpnDaysLabel.textContent = mode === 'reduce' ? '{{ __("Kurangi Masa Aktif (Hari)") }}' : '{{ __("Tambah Masa Aktif (Hari)") }}';
        }
        if (editVpnDateInput) {
            editVpnDateInput.required = mode === 'set_date';
        }

        if (mode === 'add' && editVpnReactivateWrap && !editVpnReactivateWrap.classList.contains('d-none') && editVpnReactivateCheck) {
            editVpnReactivateCheck.checked = true;
        }
        updateEditVpnPreview();
    }

    document.querySelectorAll('.btn-edit-vpn-mode').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setEditVpnMode(this.dataset.mode || 'keep');
        });
    });

    document.querySelectorAll('.btn-edit-vpn-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (editVpnDaysInput) {
                editVpnDaysInput.value = this.dataset.days;
                updateEditVpnPreview();
            }
        });
    });

    editVpnDaysInput?.addEventListener('input', updateEditVpnPreview);
    editVpnDateInput?.addEventListener('change', updateEditVpnPreview);

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-edit-vpn') : null;
        if (!btn || !editVpnForm) return;
        const proto = (btn.dataset.protocol || '').toLowerCase();
        const isSsh = proto === 'ssh';
        const isSuspended = (btn.dataset.status || '') === 'suspended';

        editVpnForm.action = btn.dataset.action || '';
        document.getElementById('editVpnUsernameDisplay').textContent = btn.dataset.username || '-';
        document.getElementById('editVpnProtoBadge').textContent = proto.toUpperCase() || '-';
        document.getElementById('editVpnModalSub').textContent = '{{ __("Sesuaikan masa aktif, limit perangkat, kuota, dan pengaturan akun.") }}';
        editVpnBaseExpiredLabel = btn.dataset.expiredLabel || '-';
        document.getElementById('editVpnCurrentExpLabel').textContent = editVpnBaseExpiredLabel;
        editVpnBaseExpiryDate = btn.dataset.expiredIso ? new Date(btn.dataset.expiredIso) : null;

        if (editVpnDateInput) {
            editVpnDateInput.value = btn.dataset.expiredYmd || '';
        }
        const quotaWrap = document.getElementById('editVpnQuotaWrap');
        const ipCol = document.getElementById('editVpnIpCol');
        const quotaInput = document.getElementById('editVpnQuotaInput');
        if (quotaWrap) quotaWrap.classList.toggle('d-none', isSsh);
        if (ipCol) ipCol.className = isSsh ? 'col-12' : 'col-6';
        if (quotaInput) quotaInput.value = btn.dataset.quota || 0;

        const ipInput = document.getElementById('editVpnIpInput');
        if (ipInput) ipInput.value = btn.dataset.ip || 1;

        const sshWrap = document.getElementById('editVpnSshPassWrap');
        const sshInput = document.getElementById('editVpnSshPassInput');
        if (sshWrap) sshWrap.classList.toggle('d-none', !isSsh);
        if (sshInput) sshInput.value = '';

        const priceInput = document.getElementById('editVpnPriceInput');
        if (priceInput) {
            const pv = parseInt(btn.dataset.purchasePrice || '0', 10) || 0;
            priceInput.value = pv > 0 ? pv : '';
        }

        if (editVpnReactivateWrap && editVpnReactivateCheck) {
            editVpnReactivateWrap.classList.toggle('d-none', !isSuspended);
            editVpnReactivateCheck.checked = false;
        }

        setEditVpnMode('keep');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('adminEditVpnInfoModal')).show();
    });

    // =========================================================================
    // 5. CREATE MANUAL MODAL: CUSTOMER PICKER + TEMPLATE + BILLING + LIVE CHECK
    // =========================================================================
    const assignSelfRadio = document.getElementById('vpnAssignSelf');
    const assignCustRadio = document.getElementById('vpnAssignCustomer');
    const custPickerBox = document.getElementById('vpnCustomerPickerBox');
    const custIdInput = document.getElementById('vpnCreateCustomerId');
    const custChip = document.getElementById('vpnSelectedCustomerChip');
    const custSearchWrap = document.getElementById('vpnCustomerSearchWrap');
    const custSearchInput = document.getElementById('vpnCustomerSearchInput');
    const custResultsBox = document.getElementById('vpnCustomerSearchResults');

    function toggleVpnCustomerBox() {
        const show = assignCustRadio && assignCustRadio.checked;
        if (custPickerBox) custPickerBox.classList.toggle('d-none', !show);
        if (!show && custIdInput) custIdInput.value = '';
    }
    assignSelfRadio?.addEventListener('change', toggleVpnCustomerBox);
    assignCustRadio?.addEventListener('change', toggleVpnCustomerBox);

    function selectVpnCustomer(id, name, username, tg) {
        if (custIdInput) custIdInput.value = id;
        document.getElementById('vpnSelectedCustName').textContent = name;
        document.getElementById('vpnSelectedCustDetail').textContent = (username ? '@' + username : '') + (tg && tg !== '-' ? ' • TG: ' + tg : '');
        custChip.classList.remove('d-none');
        custChip.classList.add('d-flex');
        custSearchWrap.classList.add('d-none');
    }

    function bindCustomerItemClicks() {
        custResultsBox?.querySelectorAll('.vpn-cust-item').forEach(function (item) {
            item.addEventListener('click', function () {
                selectVpnCustomer(this.dataset.id, this.dataset.name, this.dataset.username, this.dataset.tg);
            });
        });
    }
    bindCustomerItemClicks();

    document.getElementById('btnClearVpnCustomer')?.addEventListener('click', function () {
        if (custIdInput) custIdInput.value = '';
        custChip.classList.add('d-none');
        custChip.classList.remove('d-flex');
        custSearchWrap.classList.remove('d-none');
        custSearchInput?.focus();
    });

    let custSearchTimer = null;
    custSearchInput?.addEventListener('input', function () {
        const q = this.value.trim();
        clearTimeout(custSearchTimer);
        custSearchTimer = setTimeout(async function () {
            try {
                const res = await fetch("{{ route('admin.stock.search-customers') }}?q=" + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const list = await res.json();
                if (!Array.isArray(list) || list.length === 0) {
                    custResultsBox.innerHTML = '<div class="p-2 text-center text-muted small">{{ __("Customer tidak ditemukan.") }}</div>';
                    return;
                }
                custResultsBox.innerHTML = list.map(function (c) {
                    const displayName = c.full_name || c.username || ('User #' + c.id);
                    const sub = (c.username ? '@' + c.username : '') + (c.telegram_id ? ' • TG: ' + c.telegram_id : '');
                    return `<div class="vpn-cust-item d-flex align-items-center justify-content-between p-2 rounded-2" style="cursor:pointer;"
                                 data-id="${c.id}" data-name="${escHtml(displayName)}" data-username="${escHtml(c.username || '')}" data-tg="${escHtml(c.telegram_id || '-')}">
                                <div class="min-w-0">
                                    <div class="small fw-semibold text-body text-truncate">${escHtml(displayName)}</div>
                                    <div class="text-muted text-truncate" style="font-size:0.7rem;">${escHtml(sub)}</div>
                                </div>
                                <span class="badge bg-secondary-subtle text-body rounded-pill flex-shrink-0" style="font-size:0.65rem;">${escHtml(c.role || 'customer')}</span>
                            </div>`;
                }).join('');
                bindCustomerItemClicks();
            } catch (e) {}
        }, 250);
    });

    // Template product autofill
    const tplSelect = document.getElementById('adminCreateTemplate');
    const protoSelect = document.getElementById('adminCreateProto');
    const serverSelect = document.getElementById('adminCreateServer');
    const passWrap = document.getElementById('adminCreateSshPassWrap');
    const passInput = document.getElementById('adminCreateSshPass');
    const sniWrap = document.getElementById('adminCreateSniWrap');
    const sniSelect = document.getElementById('adminCreateSniMode');

    function syncSshPasswordVisibility() {
        const isSsh = protoSelect && protoSelect.value === 'ssh';
        if (passWrap) passWrap.classList.toggle('d-none', !isSsh);
        if (passInput) passInput.required = isSsh;
        if (sniWrap) sniWrap.classList.toggle('d-none', isSsh);
    }

    if (tplSelect) {
        tplSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            if (opt.dataset.protocol && protoSelect) protoSelect.value = opt.dataset.protocol;
            if (opt.dataset.serverId && serverSelect) serverSelect.value = opt.dataset.serverId;
            if (opt.dataset.days) document.getElementById('adminCreateDays').value = opt.dataset.days;
            if (opt.dataset.quota !== undefined) document.getElementById('adminCreateQuota').value = opt.dataset.quota;
            if (opt.dataset.ip) document.getElementById('adminCreateIp').value = opt.dataset.ip;
            if (opt.dataset.sniMode && sniSelect) sniSelect.value = opt.dataset.sniMode;
            if (opt.dataset.price && parseInt(opt.dataset.price, 10) > 0) {
                document.getElementById('adminBillingAmount').value = opt.dataset.price;
                const paidPriceEl = document.getElementById('adminPurchasePrice');
                if (paidPriceEl) paidPriceEl.value = opt.dataset.price;
            }
            syncSshPasswordVisibility();
            triggerAdminUsernameCheck();
        });
    }

    // Paid vs Billing toggle
    const isPaidToggle = document.getElementById('adminCreateIsPaid');
    const paidPriceWrap = document.getElementById('adminPaidPriceWrap');
    const billingWrap = document.getElementById('adminBillingAmountWrap');
    const billingInput = document.getElementById('adminBillingAmount');
    const paidTitle = document.getElementById('adminPaidToggleTitle');
    const paidHint = document.getElementById('adminPaidToggleHint');
    const submitCreateBtn = document.getElementById('btnSubmitAdminCreateVpn');

    function syncPaidToggleUI() {
        const paid = !isPaidToggle || isPaidToggle.checked;
        if (paidPriceWrap) paidPriceWrap.classList.toggle('d-none', !paid);
        if (billingWrap) billingWrap.classList.toggle('d-none', paid);
        if (billingInput) billingInput.required = !paid;
        if (paidTitle) {
            paidTitle.innerHTML = paid
                ? '<i class="fas fa-check-circle text-success me-1"></i>{{ __("Status: Sudah Terbayar (Langsung Aktif)") }}'
                : '<i class="fas fa-file-invoice-dollar text-warning me-1"></i>{{ __("Status: Belum Terbayar (Kirim Billing / Tagihan)") }}';
        }
        if (paidHint) {
            paidHint.textContent = paid
                ? @js(__('Akun langsung dibuat di server VPN dan muncul pada menu Akun VPN Saya milik pemilik terpilih.'))
                : @js(__('Membuat tagihan pembayaran (QRIS) untuk customer. Akun VPN otomatis dibuat begitu pembayaran diterima.'));
        }
        if (submitCreateBtn) {
            submitCreateBtn.querySelector('span').textContent = paid ? @js(__('Buat Akun Sekarang')) : @js(__('Buat & Kirim Tagihan'));
        }
    }
    isPaidToggle?.addEventListener('change', syncPaidToggleUI);
    syncPaidToggleUI();

    // Automatic Debounced Live AJAX Username Check (450ms + AbortController)
    const adminUserInput = document.getElementById('adminCreateUsername');
    const adminUserStatus = document.getElementById('adminCreateUserStatus');
    const adminUserIndicator = document.getElementById('adminCreateUserIndicator');
    let adminUserCheckTimer = null;
    let adminUserAbortCtrl = null;
    let adminUsernameBlocked = false;

    function updateSubmitLock() {
        if (submitCreateBtn) submitCreateBtn.disabled = adminUsernameBlocked;
    }

    function triggerAdminUsernameCheck() {
        if (!adminUserInput || !adminUserStatus) return;
        const username = adminUserInput.value.trim();
        clearTimeout(adminUserCheckTimer);
        if (adminUserAbortCtrl) { adminUserAbortCtrl.abort(); adminUserAbortCtrl = null; }

        if (username.length === 0) {
            adminUsernameBlocked = false;
            adminUserIndicator.innerHTML = '<i class="fas fa-user-check text-muted"></i>';
            adminUserStatus.className = 'form-text small text-muted';
            adminUserStatus.textContent = '{{ __("Ketersediaan username diperiksa otomatis saat Anda mengetik.") }}';
            updateSubmitLock();
            return;
        }
        if (!/^[a-zA-Z0-9_-]{3,24}$/.test(username)) {
            adminUsernameBlocked = true;
            adminUserIndicator.innerHTML = '<i class="fas fa-exclamation-triangle text-warning"></i>';
            adminUserStatus.className = 'form-text small text-warning fw-semibold';
            adminUserStatus.textContent = '{{ __("Username harus 3–24 karakter (huruf, angka, _ atau -).") }}';
            updateSubmitLock();
            return;
        }

        adminUserIndicator.innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i>';
        adminUserStatus.className = 'form-text small text-muted';
        adminUserStatus.textContent = '{{ __("Memeriksa ketersediaan username di server VPN...") }}';

        adminUserCheckTimer = setTimeout(async function () {
            adminUserAbortCtrl = new AbortController();
            const proto = protoSelect ? protoSelect.value : 'vmess';
            const srvId = serverSelect ? serverSelect.value : '';
            const url = "{{ route('admin.vpn-accounts.check-username') }}?username=" + encodeURIComponent(username)
                + "&protocol=" + encodeURIComponent(proto)
                + (srvId ? "&server_id=" + encodeURIComponent(srvId) : "");
            try {
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: adminUserAbortCtrl.signal
                });
                const data = await res.json();
                if (data.success && data.available) {
                    adminUsernameBlocked = false;
                    adminUserIndicator.innerHTML = '<i class="fas fa-check-circle text-success"></i>';
                    adminUserStatus.className = 'form-text small text-success fw-semibold';
                    adminUserStatus.textContent = data.message || '{{ __("Username tersedia.") }}';
                } else if (data.success && !data.available) {
                    adminUsernameBlocked = true;
                    adminUserIndicator.innerHTML = '<i class="fas fa-times-circle text-danger"></i>';
                    adminUserStatus.className = 'form-text small text-danger fw-semibold';
                    adminUserStatus.textContent = data.message || '{{ __("Username sudah terpakai di server VPN.") }}';
                } else {
                    adminUsernameBlocked = false;
                    adminUserIndicator.innerHTML = '<i class="fas fa-info-circle text-warning"></i>';
                    adminUserStatus.className = 'form-text small text-warning';
                    adminUserStatus.textContent = data.message || '{{ __("Tidak dapat memverifikasi ke server saat ini.") }}';
                }
                updateSubmitLock();
            } catch (e) {
                if (e.name !== 'AbortError') {
                    adminUsernameBlocked = false;
                    adminUserIndicator.innerHTML = '<i class="fas fa-info-circle text-muted"></i>';
                    adminUserStatus.className = 'form-text small text-muted';
                    adminUserStatus.textContent = '{{ __("Gagal mengecek otomatis; validasi tetap berjalan saat simpan.") }}';
                    updateSubmitLock();
                }
            }
        }, 450);
    }

    adminUserInput?.addEventListener('input', triggerAdminUsernameCheck);
    protoSelect?.addEventListener('change', function () { syncSshPasswordVisibility(); triggerAdminUsernameCheck(); });
    serverSelect?.addEventListener('change', triggerAdminUsernameCheck);
    syncSshPasswordVisibility();

    document.getElementById('adminCreateVpnForm')?.addEventListener('submit', function (e) {
        if (assignCustRadio && assignCustRadio.checked && (!custIdInput || !custIdInput.value)) {
            e.preventDefault();
            if (typeof window.m3Notify === 'function') {
                window.m3Notify('{{ __("Silakan pilih customer tujuan terlebih dahulu.") }}', 'warning');
            }
        }
    });

    // =========================================================================
    // 6. SERVER TAB: DRIVER TOGGLE, PING TEST & 5-STAGE DIAGNOSTIC
    // =========================================================================
    document.querySelectorAll('.vpn-driver-select').forEach(function (select) {
        select.addEventListener('change', function () {
            const target = this.dataset.target;
            const isApi = this.value === 'vpnxray_api';
            const apiBox = document.querySelector('.vpn-api-fields-' + target);
            const sshBox = document.querySelector('.vpn-ssh-fields-' + target);
            if (apiBox) apiBox.classList.toggle('d-none', !isApi);
            if (sshBox) sshBox.classList.toggle('d-none', isApi);
        });
    });

    document.addEventListener('click', async function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-ping-server') : null;
        if (!btn) return;
        const url = btn.dataset.url;
        const name = btn.dataset.name || 'Server VPN';
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const msg = data.message || (data.ok ? '{{ __("Server VPN merespons normal.") }}' : '{{ __("Tidak ada respons detail dari server.") }}');
            if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
                window.M3TaskHub.showToast({
                    type: data.ok ? 'success' : 'error',
                    title: data.ok ? (name + ' Online') : (name + ' Offline'),
                    message: msg,
                });
                window.M3TaskHub.refreshPageRegions();
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: data.ok ? 'success' : 'error',
                    title: data.ok ? (name + ' Online') : (name + ' Offline'),
                    html: '<div class="small text-break">' + escHtml(msg) + '</div>',
                    showCancelButton: false,
                    showDenyButton: false,
                    confirmButtonText: 'OK'
                });
            }
        } catch (e) {
            if (window.M3TaskHub) {
                window.M3TaskHub.showToast({ type: 'error', title: name, message: '{{ __("Gagal menguji koneksi ke server VPN.") }}' });
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    });

    let lastDiagReportText = '';
    document.addEventListener('click', async function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-diagnose-server') : null;
        if (!btn) return;
        const url = btn.dataset.url;
        const name = btn.dataset.name || 'Server VPN';
        const modalEl = document.getElementById('vpnDiagnoseModal');
        const loadingEl = document.getElementById('vpnDiagLoading');
        const contentEl = document.getElementById('vpnDiagContent');
        const headlineEl = document.getElementById('vpnDiagHeadline');
        const stepsEl = document.getElementById('vpnDiagSteps');
        const recsWrap = document.getElementById('vpnDiagRecsWrap');
        const recsEl = document.getElementById('vpnDiagRecs');
        const copyBtn = document.getElementById('btnCopyVpnDiag');

            document.getElementById('vpnDiagTitle').textContent = '{{ __("Diagnostik:") }} ' + name;
            loadingEl.classList.remove('d-none');
            contentEl.classList.add('d-none');
            copyBtn.classList.add('d-none');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const report = await res.json();
                loadingEl.classList.add('d-none');
                contentEl.classList.remove('d-none');
                copyBtn.classList.remove('d-none');

                headlineEl.className = 'alert border-0 small mb-3 ' + (report.ok ? 'alert-success' : 'alert-danger');
                headlineEl.innerHTML = '<div class="fw-bold">' + (report.ok ? 'ONLINE' : 'OFFLINE') + ' — ' + escHtml(report.endpoint || '') + '</div><div>' + escHtml(report.headline || '') + '</div>';

                stepsEl.innerHTML = '';
                const plainLines = ['=== VPN DIAGNOSTIC: ' + name + ' (' + (report.endpoint || '') + ') ===', 'Result: ' + (report.ok ? 'ONLINE' : 'OFFLINE') + ' — ' + (report.headline || '')];
                (report.steps || []).forEach(function (st) {
                    const badgeCls = st.status === 'ok' ? 'bg-success-subtle text-success' : (st.status === 'warn' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
                    const iconCls = st.status === 'ok' ? 'fa-check-circle' : (st.status === 'warn' ? 'fa-triangle-exclamation' : 'fa-times-circle');
                    const msLabel = (st.latency_ms !== null && st.latency_ms !== undefined) ? (' <span class="text-muted">(' + st.latency_ms + ' ms)</span>') : '';
                    const card = document.createElement('div');
                    card.className = 'p-2.5 rounded-3 border';
                    card.innerHTML = `
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <div class="fw-bold small text-body">${escHtml(st.title)}${msLabel}</div>
                            <span class="badge ${badgeCls} rounded-pill px-2 py-0.5 text-uppercase" style="font-size:0.68rem;"><i class="fas ${iconCls} me-1"></i>${escHtml(st.status)}</span>
                        </div>
                        <div class="small text-secondary text-break">${escHtml(st.detail)}</div>
                        ${st.hint ? '<div class="small text-primary mt-1"><i class="fas fa-arrow-right me-1"></i>' + escHtml(st.hint) + '</div>' : ''}
                    `;
                    stepsEl.appendChild(card);
                    plainLines.push('[' + String(st.status || '').toUpperCase() + '] ' + st.title + ': ' + st.detail + (st.hint ? ' | Hint: ' + st.hint : ''));
                });

                const recs = report.recommendations || [];
                if (recs.length > 0) {
                    recsWrap.classList.remove('d-none');
                    recsEl.innerHTML = recs.map(r => '<li>' + escHtml(r) + '</li>').join('');
                    plainLines.push('Recommendations:', ...recs.map(r => '- ' + r));
                } else {
                    recsWrap.classList.add('d-none');
                }
                lastDiagReportText = plainLines.join('\n');
            } catch (e) {
                loadingEl.classList.add('d-none');
                contentEl.classList.remove('d-none');
                headlineEl.className = 'alert alert-danger border-0 small mb-0';
                headlineEl.textContent = '{{ __("Gagal menjalankan diagnostik ke server.") }}';
                stepsEl.innerHTML = '';
                recsWrap.classList.add('d-none');
            }
    });

    document.getElementById('btnCopyVpnDiag')?.addEventListener('click', function () {
        navigator.clipboard?.writeText(lastDiagReportText);
        const orig = this.innerHTML;
        this.innerHTML = '<i class="fas fa-check text-success me-1"></i>{{ __("Tersalin!") }}';
        setTimeout(() => { this.innerHTML = orig; }, 1500);
    });

    // =========================================================================
    // 6B. REMOTE PURE API CONTROL & ONE-TIME ADMIN RECOVERY LINK
    // =========================================================================
    async function requestAdminRecoveryLink(url, serverName, triggerBtn) {
        if (!url) return;
        const origHtml = triggerBtn ? triggerBtn.innerHTML : '';
        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ ttl_minutes: 15 })
            });
            const json = await res.json();
            if (!res.ok || !json.success || !json.data?.login_url) {
                const errMsg = json.message || '{{ __("Gagal membuat link recovery panel admin.") }}';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: serverName + ' — {{ __("Gagal") }}',
                        html: '<div class="small text-break">' + escHtml(errMsg) + '</div>',
                        showCancelButton: false,
                        showDenyButton: false,
                        confirmButtonText: 'OK'
                    });
                } else if (typeof window.m3Notify === 'function') {
                    window.m3Notify(errMsg, 'error');
                }
                return;
            }

            const loginUrl = json.data.login_url;
            const ttlMin = Math.max(1, Math.round((json.data.expires_in_seconds || 900) / 60));

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '{{ __("Link Panel Admin Siap") }}',
                    html: `
                        <div class="small text-muted mb-2">${escHtml(serverName)} — {{ __("Link berlaku") }} <strong>${ttlMin} {{ __("menit") }}</strong> &amp; <strong>{{ __("hanya 1x pakai") }}</strong>.</div>
                        <div class="p-2 rounded-3 border bg-body-tertiary font-monospace small text-break mb-3" style="user-select: all;">${escHtml(loginUrl)}</div>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="${escHtml(loginUrl)}" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm rounded-pill px-3">
                                <i class="fas fa-arrow-up-right-from-square me-1"></i>{{ __("Buka Panel Admin") }}
                            </a>
                            <button type="button" id="swalCopyRecoveryUrl" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                <i class="fas fa-copy me-1"></i>{{ __("Salin Link") }}
                            </button>
                        </div>
                    `,
                    showConfirmButton: true,
                    showCancelButton: false,
                    showDenyButton: false,
                    confirmButtonText: '{{ __("Tutup") }}',
                    didOpen: () => {
                        const copyBtn = document.getElementById('swalCopyRecoveryUrl');
                        copyBtn?.addEventListener('click', () => {
                            navigator.clipboard?.writeText(loginUrl);
                            copyBtn.innerHTML = '<i class="fas fa-check text-success me-1"></i>{{ __("Tersalin!") }}';
                            setTimeout(() => {
                                copyBtn.innerHTML = '<i class="fas fa-copy me-1"></i>{{ __("Salin Link") }}';
                            }, 1500);
                        });
                    }
                });
            } else {
                window.open(loginUrl, '_blank', 'noopener,noreferrer');
            }
        } catch (e) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: '<div class="small">{{ __("Tidak dapat menghubungi server untuk membuat link recovery.") }}</div>',
                    showCancelButton: false,
                    showDenyButton: false,
                    confirmButtonText: 'OK'
                });
            }
        } finally {
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.innerHTML = origHtml;
            }
        }
    }

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-recovery-link-server') : null;
        if (!btn) return;
        requestAdminRecoveryLink(btn.dataset.url, btn.dataset.name || 'Server VPN', btn);
    });

    let activePureApiState = { updateUrl: '', recoveryUrl: '', serverName: '' };
    const pureApiModalEl = document.getElementById('vpnPureApiModal');

    document.addEventListener('click', async function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-pure-api-server') : null;
        if (!btn || !pureApiModalEl) return;
        const statusUrl = btn.dataset.statusUrl || '';
        activePureApiState = {
            updateUrl: btn.dataset.updateUrl || '',
            recoveryUrl: btn.dataset.recoveryUrl || '',
            serverName: btn.dataset.name || 'Server VPN'
        };

        const loadingEl = document.getElementById('vpnPureApiLoading');
            const errEl = document.getElementById('vpnPureApiError');
            const contentEl = document.getElementById('vpnPureApiContent');
            const saveBtn = document.getElementById('btnSavePureApi');
            const hardLockWarn = document.getElementById('vpnPureApiHardLockWarn');

            document.getElementById('vpnPureApiTitle').textContent = '{{ __("Pure API:") }} ' + activePureApiState.serverName;
            loadingEl.classList.remove('d-none');
            errEl.classList.add('d-none');
            contentEl.classList.add('d-none');
            saveBtn.classList.add('d-none');
            hardLockWarn.classList.add('d-none');

            bootstrap.Modal.getOrCreateInstance(pureApiModalEl).show();

            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                loadingEl.classList.add('d-none');

                if (!res.ok || !json.success) {
                    errEl.textContent = json.message || '{{ __("Gagal memuat status Pure API. Pastikan panel vpnxray-main sudah diperbarui.") }}';
                    errEl.classList.remove('d-none');
                    return;
                }

                const data = json.data || {};
                document.getElementById('pureApiToggleEnabled').checked = Boolean(data.enabled);
                document.getElementById('pureApiRedirectUrl').value = data.redirect_url || 'https://belajaridn.id';
                document.getElementById('pureApiAdminKeyPreview').textContent = data.has_admin_key ? (data.admin_key_preview || 'Aktif') : '{{ __("Belum diatur (otomatis saat aktif)") }}';
                hardLockWarn.classList.toggle('d-none', !data.block_all_web);

                contentEl.classList.remove('d-none');
                saveBtn.classList.remove('d-none');
            } catch (e) {
                loadingEl.classList.add('d-none');
                errEl.textContent = '{{ __("Gagal menghubungi server VPN untuk membaca status Pure API.") }}';
                errEl.classList.remove('d-none');
            }
    });

    document.getElementById('btnSavePureApi')?.addEventListener('click', async function () {
        if (!activePureApiState.updateUrl) return;
        const enabled = document.getElementById('pureApiToggleEnabled').checked;
        const redirectUrl = (document.getElementById('pureApiRedirectUrl').value || '').trim();
        const errEl = document.getElementById('vpnPureApiError');
        errEl.classList.add('d-none');

        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>{{ __("Menyimpan...") }}';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(activePureApiState.updateUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    enabled: enabled,
                    redirect_url: redirectUrl || null
                })
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                errEl.textContent = json.message || '{{ __("Gagal menyimpan pengaturan Pure API.") }}';
                errEl.classList.remove('d-none');
                return;
            }

            if (json.data?.admin_key_preview) {
                document.getElementById('pureApiAdminKeyPreview').textContent = json.data.admin_key_preview;
            }
            bootstrap.Modal.getOrCreateInstance(pureApiModalEl).hide();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: activePureApiState.serverName,
                    html: '<div class="small text-break">' + escHtml(json.message || '{{ __("Pengaturan Pure API diperbarui.") }}') + '</div>',
                    showCancelButton: false,
                    showDenyButton: false,
                    confirmButtonText: 'OK'
                });
            }
        } catch (e) {
            errEl.textContent = '{{ __("Terjadi kesalahan jaringan saat menyimpan Pure API.") }}';
            errEl.classList.remove('d-none');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    document.getElementById('btnModalRecoveryLink')?.addEventListener('click', function () {
        if (!activePureApiState.recoveryUrl) return;
        requestAdminRecoveryLink(activePureApiState.recoveryUrl, activePureApiState.serverName, this);
    });

    // =========================================================================
    // 6C. REMOTE SSH BANNER EDITOR (HTML STYLING TOOLBAR + LIVE PREVIEW + BULK)
    // =========================================================================
    const sshBannerModalEl = document.getElementById('vpnSshBannerModal');
    const sshBannerTa = document.getElementById('sshBannerTextarea');
    const sshBannerPreview = document.getElementById('sshBannerPreview');
    const sshBannerBytesBadge = document.getElementById('sshBannerBytesBadge');
    const sshBannerColorPicker = document.getElementById('sshBannerColorPicker');
    let activeSshBannerState = { updateUrl: '', serverName: '', maxBytes: 8192 };
    let sshBannerSel = { start: 0, end: 0 };

    function captureSshBannerSelection() {
        if (!sshBannerTa) return;
        sshBannerSel = {
            start: sshBannerTa.selectionStart ?? sshBannerTa.value.length,
            end: sshBannerTa.selectionEnd ?? sshBannerTa.value.length,
        };
    }

    function sanitizeSshBannerPreviewHtml(raw) {
        const doc = new DOMParser().parseFromString('<div>' + String(raw || '') + '</div>', 'text/html');
        const allowed = new Set(['B', 'STRONG', 'I', 'EM', 'U', 'BIG', 'SMALL', 'BR', 'FONT', 'CENTER', 'P']);
        function walk(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                return node.textContent
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return '';
            const tag = node.tagName.toUpperCase();
            let inner = '';
            node.childNodes.forEach(ch => { inner += walk(ch); });
            if (!allowed.has(tag)) return inner;
            if (tag === 'BR') return '<br>';
            if (tag === 'FONT') {
                const col = (node.getAttribute('color') || '').trim();
                const safeCol = /^(#[0-9a-fA-F]{3,6}|[a-zA-Z]{3,20})$/.test(col) ? col : '';
                return safeCol ? `<span style="color:${safeCol}">${inner}</span>` : `<span>${inner}</span>`;
            }
            if (tag === 'CENTER') return `<div style="text-align:center">${inner}</div>`;
            const low = tag.toLowerCase();
            return `<${low}>${inner}</${low}>`;
        }
        return walk(doc.body.firstChild || doc.body);
    }

    function refreshSshBannerPreview() {
        if (!sshBannerTa || !sshBannerPreview) return;
        const val = sshBannerTa.value || '';
        const bytes = new TextEncoder().encode(val).length;
        const maxB = activeSshBannerState.maxBytes || 8192;
        if (sshBannerBytesBadge) {
            sshBannerBytesBadge.textContent = `${bytes} / ${maxB} B`;
            sshBannerBytesBadge.className = 'badge rounded-pill font-monospace ' + (bytes > maxB ? 'bg-danger text-white' : 'bg-info-subtle text-info');
        }
        sshBannerPreview.innerHTML = val.trim()
            ? sanitizeSshBannerPreviewHtml(val)
            : '<span class="text-secondary">{{ __("(Banner kosong / nonaktif)") }}</span>';
    }

    function wrapSshBannerSelection(openTag, closeTag, placeholder) {
        if (!sshBannerTa) return;
        const start = (document.activeElement === sshBannerTa) ? (sshBannerTa.selectionStart ?? sshBannerSel.start) : sshBannerSel.start;
        const end = (document.activeElement === sshBannerTa) ? (sshBannerTa.selectionEnd ?? sshBannerSel.end) : sshBannerSel.end;
        const safeStart = Math.max(0, Math.min(start, sshBannerTa.value.length));
        const safeEnd = Math.max(safeStart, Math.min(end, sshBannerTa.value.length));
        const selected = sshBannerTa.value.slice(safeStart, safeEnd) || placeholder;
        const replacement = openTag + selected + closeTag;
        sshBannerTa.value = sshBannerTa.value.slice(0, safeStart) + replacement + sshBannerTa.value.slice(safeEnd);
        sshBannerTa.focus();
        const newStart = safeStart + openTag.length;
        const newEnd = newStart + selected.length;
        sshBannerTa.setSelectionRange(newStart, newEnd);
        sshBannerSel = { start: newStart, end: newEnd };
        refreshSshBannerPreview();
    }

    function wrapSshBannerColor(hex) {
        const clean = /^#[0-9a-fA-F]{6}$/.test(String(hex || '').trim()) ? hex.trim().toUpperCase() : '#22C55E';
        wrapSshBannerSelection(`<font color="${clean}">`, '</font>', 'Teks Berwarna');
    }

    function insertSshBannerSnippet(snippet) {
        if (!sshBannerTa) return;
        const start = (document.activeElement === sshBannerTa) ? (sshBannerTa.selectionStart ?? sshBannerSel.start) : sshBannerSel.start;
        const end = (document.activeElement === sshBannerTa) ? (sshBannerTa.selectionEnd ?? sshBannerSel.end) : sshBannerSel.end;
        const safeStart = Math.max(0, Math.min(start, sshBannerTa.value.length));
        const safeEnd = Math.max(safeStart, Math.min(end, sshBannerTa.value.length));
        sshBannerTa.value = sshBannerTa.value.slice(0, safeStart) + snippet + sshBannerTa.value.slice(safeEnd);
        const pos = safeStart + snippet.length;
        sshBannerTa.focus();
        sshBannerTa.setSelectionRange(pos, pos);
        sshBannerSel = { start: pos, end: pos };
        refreshSshBannerPreview();
    }

    if (sshBannerTa) {
        ['input', 'keyup', 'mouseup', 'select', 'blur'].forEach(ev => {
            sshBannerTa.addEventListener(ev, () => {
                captureSshBannerSelection();
                if (ev === 'input') refreshSshBannerPreview();
            });
        });
    }

    document.querySelectorAll('.ssh-bnr-tag-btn').forEach(btn => {
        btn.addEventListener('mousedown', e => e.preventDefault());
        btn.addEventListener('click', function () {
            wrapSshBannerSelection(this.dataset.open || '', this.dataset.close || '', this.dataset.placeholder || 'Teks');
        });
    });

    document.querySelectorAll('.ssh-bnr-color-btn').forEach(btn => {
        btn.addEventListener('mousedown', e => e.preventDefault());
        btn.addEventListener('click', function () {
            const col = this.dataset.color || '#22C55E';
            if (sshBannerColorPicker) sshBannerColorPicker.value = col;
            wrapSshBannerColor(col);
        });
    });

    document.getElementById('btnApplyBannerPickerColor')?.addEventListener('mousedown', e => e.preventDefault());
    document.getElementById('btnApplyBannerPickerColor')?.addEventListener('click', function () {
        wrapSshBannerColor(sshBannerColorPicker ? sshBannerColorPicker.value : '#22C55E');
    });

    document.getElementById('btnBannerInsertBr')?.addEventListener('mousedown', e => e.preventDefault());
    document.getElementById('btnBannerInsertBr')?.addEventListener('click', function () {
        insertSshBannerSnippet('<br>\n');
    });

    document.getElementById('btnBannerInsertSep')?.addEventListener('mousedown', e => e.preventDefault());
    document.getElementById('btnBannerInsertSep')?.addEventListener('click', function () {
        insertSshBannerSnippet('<font color="#38BDF8">━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</font><br>\n');
    });

    document.getElementById('btnBannerStripHtml')?.addEventListener('mousedown', e => e.preventDefault());
    document.getElementById('btnBannerStripHtml')?.addEventListener('click', function () {
        if (!sshBannerTa) return;
        const start = Math.max(0, Math.min(sshBannerSel.start, sshBannerTa.value.length));
        const end = Math.max(start, Math.min(sshBannerSel.end, sshBannerTa.value.length));
        if (end > start) {
            const cleaned = sshBannerTa.value.slice(start, end).replace(/<[^>]+>/g, '');
            sshBannerTa.value = sshBannerTa.value.slice(0, start) + cleaned + sshBannerTa.value.slice(end);
            sshBannerTa.focus();
            sshBannerTa.setSelectionRange(start, start + cleaned.length);
            sshBannerSel = { start, end: start + cleaned.length };
        } else {
            sshBannerTa.value = sshBannerTa.value.replace(/<[^>]+>/g, '');
            sshBannerTa.focus();
        }
        refreshSshBannerPreview();
    });

    const sshBannerAppName = @js(config('app.name', 'BelajarIDN'));

    document.getElementById('btnBannerPresetHtml')?.addEventListener('click', function () {
        if (!sshBannerTa) return;
        sshBannerTa.value = '<br>\n<font color="#FACC15"><b>' + sshBannerAppName + ' · Premium SSH Server</b></font><br>\n<font color="#38BDF8">━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</font><br>\n<font color="#FFFFFF">No Torrent | No Hacking | No Spam | No DDoS</font><br>\n<font color="#EF4444"><b>Violators Will Be Permanently Banned!</b></font><br>\n<font color="#22C55E"><b>Enjoy Your Connection</b></font><br>\n';
        document.getElementById('sshBannerToggleEnabled').checked = true;
        refreshSshBannerPreview();
    });

    document.getElementById('btnBannerPresetPlain')?.addEventListener('click', function () {
        if (!sshBannerTa) return;
        sshBannerTa.value = '========================================\n  ' + sshBannerAppName + ' · Premium SSH Server\n========================================\n  No Torrent | No Hacking | No Spam\n  Violators Will Be Permanently Banned!\n  Enjoy Your Connection\n========================================\n';
        document.getElementById('sshBannerToggleEnabled').checked = true;
        refreshSshBannerPreview();
    });

    document.addEventListener('click', async function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-ssh-banner-server') : null;
        if (!btn || !sshBannerModalEl) return;
        const showUrl = btn.dataset.showUrl || '';
        activeSshBannerState = {
            updateUrl: btn.dataset.updateUrl || '',
            serverName: btn.dataset.name || 'Server VPN',
            maxBytes: 8192,
        };

        const loadingEl = document.getElementById('vpnSshBannerLoading');
            const errEl = document.getElementById('vpnSshBannerError');
            const bodyEl = document.getElementById('vpnSshBannerBody');
            const saveBtn = document.getElementById('btnSaveSshBanner');
            const sshdBadge = document.getElementById('sshBannerSshdBadge');
            const dbBadge = document.getElementById('sshBannerDropbearBadge');

            document.getElementById('vpnSshBannerTitle').textContent = '{{ __("Banner SSH:") }} ' + activeSshBannerState.serverName;
            loadingEl.classList.remove('d-none');
            errEl.classList.add('d-none');
            bodyEl.classList.add('d-none');
            saveBtn.classList.add('d-none');
            document.getElementById('sshBannerApplyAll').checked = false;

            bootstrap.Modal.getOrCreateInstance(sshBannerModalEl).show();

            try {
                const res = await fetch(showUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const json = await res.json();
                loadingEl.classList.add('d-none');

                if (!res.ok || !json.success) {
                    errEl.textContent = json.message || '{{ __("Gagal memuat Banner SSH. Pastikan VPS sudah diperbarui ke rilis terbaru.") }}';
                    errEl.classList.remove('d-none');
                    return;
                }

                const d = json.data || {};
                activeSshBannerState.maxBytes = Number(d.max_bytes || 8192);
                document.getElementById('sshBannerToggleEnabled').checked = Boolean(d.enabled);
                sshBannerTa.value = String(d.content || '');
                sshBannerSel = { start: sshBannerTa.value.length, end: sshBannerTa.value.length };

                sshdBadge.textContent = 'OpenSSH: ' + (d.sshd_configured ? 'OK' : 'Belum');
                sshdBadge.className = 'badge rounded-pill ' + (d.sshd_configured ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis');
                dbBadge.textContent = 'Dropbear: ' + (d.dropbear_configured ? 'OK' : 'Belum');
                dbBadge.className = 'badge rounded-pill ' + (d.dropbear_configured ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis');

                refreshSshBannerPreview();
                bodyEl.classList.remove('d-none');
                saveBtn.classList.remove('d-none');
            } catch (e) {
                loadingEl.classList.add('d-none');
                errEl.textContent = '{{ __("Gagal menghubungi server VPN untuk membaca Banner SSH.") }}';
                errEl.classList.remove('d-none');
            }
    });

    document.getElementById('btnSaveSshBanner')?.addEventListener('click', async function () {
        if (!activeSshBannerState.updateUrl) return;
        const errEl = document.getElementById('vpnSshBannerError');
        errEl.classList.add('d-none');

        const enabled = document.getElementById('sshBannerToggleEnabled').checked;
        const content = sshBannerTa ? sshBannerTa.value : '';
        const applyAll = document.getElementById('sshBannerApplyAll').checked;
        const bytes = new TextEncoder().encode(content).length;
        if (bytes > (activeSshBannerState.maxBytes || 8192)) {
            errEl.textContent = '{{ __("Ukuran banner melebihi batas maksimal 8192 byte.") }}';
            errEl.classList.remove('d-none');
            return;
        }

        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>{{ __("Menyimpan...") }}';

        let bulkSyncTimer = null;
        if (applyAll && window.M3TaskHub) {
            bootstrap.Modal.getOrCreateInstance(sshBannerModalEl).hide();
            window.M3TaskHub.showToast({
                type: 'running',
                title: '{{ __("Bulk Sync Banner SSH") }}',
                message: '{{ __("Menerapkan banner ke seluruh server VPN aktif. Pantau lewat ikon notifikasi.") }}',
                actionLabel: '{{ __("Pantau") }}',
                onAction: () => window.M3TaskHub.openHub(),
            });
            bulkSyncTimer = setTimeout(() => window.M3TaskHub.syncNow(), 900);
        }

        try {
            const safeCsrf = (typeof csrf !== 'undefined' && csrf)
                ? csrf
                : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token()));
            const res = await fetch(activeSshBannerState.updateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': safeCsrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ enabled, content, apply_all: applyAll }),
            });
            if (bulkSyncTimer) clearTimeout(bulkSyncTimer);
            const rawText = await res.text();
            let json = {};
            try { json = rawText ? JSON.parse(rawText) : {}; } catch (_) {}
            if (applyAll && window.M3TaskHub) {
                window.M3TaskHub.syncNow();
            }
            if (!res.ok || !json.success) {
                if (applyAll && window.M3TaskHub) {
                    window.M3TaskHub.showToast({
                        type: 'error',
                        title: '{{ __("Bulk Sync Banner SSH") }}',
                        message: json.message || ('{{ __("Gagal menyimpan Banner SSH") }} (HTTP ' + res.status + ').'),
                    });
                } else {
                    errEl.textContent = json.message || ('{{ __("Gagal menyimpan Banner SSH") }} (HTTP ' + res.status + ').');
                    errEl.classList.remove('d-none');
                }
                return;
            }

            if (applyAll && window.M3TaskHub) {
                window.M3TaskHub.triggerCompletePulse();
                window.M3TaskHub.showToast({
                    type: 'success',
                    title: '{{ __("Bulk Sync Banner SSH") }}',
                    message: json.message || '{{ __("Banner SSH diperbarui ke semua server.") }}',
                });
                return;
            }

            bootstrap.Modal.getOrCreateInstance(sshBannerModalEl).hide();
            if (typeof Swal !== 'undefined') {
                let extraHtml = '';
                if (json.data?.apply_all && Array.isArray(json.data.results)) {
                    extraHtml = '<div class="mt-2 text-start small">' + json.data.results.map(r =>
                        `<div class="${r.success ? 'text-success' : 'text-danger'}"><i class="fas ${r.success ? 'fa-check-circle' : 'fa-times-circle'} me-1"></i><strong>${escHtml(r.name)}</strong>: ${escHtml(r.message)}</div>`
                    ).join('') + '</div>';
                }
                Swal.fire({
                    icon: (json.data?.fail_count || 0) > 0 ? 'warning' : 'success',
                    title: applyAll ? '{{ __("Bulk Sync Banner SSH") }}' : activeSshBannerState.serverName,
                    html: '<div class="small text-break">' + escHtml(json.message || '{{ __("Banner SSH diperbarui.") }}') + '</div>' + extraHtml,
                    showCancelButton: false,
                    showDenyButton: false,
                    confirmButtonText: 'OK',
                });
            }
        } catch (e) {
            errEl.textContent = '{{ __("Terjadi kesalahan jaringan saat menyimpan Banner SSH.") }}';
            errEl.classList.remove('d-none');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    // =========================================================================
    // 7. ADMIN DEVICE ACTIVITY LOG MODAL
    // =========================================================================
    let activeDevLogUrl = '';
    let activeDevLogWindow = 60;
    const devLogModalEl = document.getElementById('adminVpnDeviceLogModal');

    async function loadVpnDeviceLogs(url, windowMinutes) {
        if (!url || !devLogModalEl) return;
        activeDevLogUrl = url;
        activeDevLogWindow = windowMinutes || 60;

        document.querySelectorAll('.btn-devlog-window').forEach(b => {
            const isActive = parseInt(b.dataset.window, 10) === activeDevLogWindow;
            b.classList.toggle('active', isActive);
            b.classList.toggle('btn-primary', isActive);
            b.classList.toggle('btn-light', !isActive);
            b.classList.toggle('border', !isActive);
            b.classList.toggle('text-body', !isActive);
        });

        const loadingEl = document.getElementById('devLogLoading');
        const errEl = document.getElementById('devLogError');
        const contentEl = document.getElementById('devLogContent');
        loadingEl.classList.remove('d-none');
        errEl.classList.add('d-none');
        contentEl.classList.add('d-none');

        try {
            const res = await fetch(url + '?window_minutes=' + encodeURIComponent(activeDevLogWindow), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await res.json();
            loadingEl.classList.add('d-none');

            if (!res.ok || !json.success) {
                errEl.textContent = json.message || '{{ __("Gagal mengambil log perangkat dari server VPN.") }}';
                errEl.classList.remove('d-none');
                return;
            }

            const acct = json.account || {};
            const data = json.data || {};
            document.getElementById('devLogModalSub').textContent = (acct.protocol || '-') + ' • ' + (acct.server || '-') + ' • Limit ' + (acct.ip_limit || data.ip_limit || 1) + ' IP';

            const onlineCount = parseInt(data.active_device_count || 0, 10);
            const ipLim = parseInt(data.ip_limit || acct.ip_limit || 1, 10);
            const onlineEl = document.getElementById('devLogOnlineCount');
            onlineEl.textContent = onlineCount + ' / ' + ipLim;
            onlineEl.className = 'fs-5 fw-bold ' + (onlineCount > ipLim ? 'text-danger' : 'text-success');

            document.getElementById('devLogRecentCount').textContent = String(data.recent_device_count || 0);
            const strikes = parseInt(data.current_strikes || 0, 10);
            const reqStrikes = parseInt(data.required_strikes || 4, 10);
            const strikeEl = document.getElementById('devLogStrikeCount');
            strikeEl.textContent = strikes + ' / ' + reqStrikes;
            strikeEl.className = 'fs-5 fw-bold ' + (strikes > 0 ? 'text-danger' : 'text-muted');

            const devices = Array.isArray(data.devices) ? data.devices : [];
            const emptyEl = document.getElementById('devLogEmpty');
            const tableWrap = document.getElementById('devLogTableWrap');
            const tbody = document.getElementById('devLogTableBody');
            const loopbackHint = document.getElementById('devLogLoopbackHint');
            if (loopbackHint) {
                loopbackHint.classList.toggle('d-none', !data.loopback_only);
            }

            if (devices.length === 0) {
                emptyEl.classList.remove('d-none');
                tableWrap.classList.add('d-none');
                tbody.innerHTML = '';
            } else {
                emptyEl.classList.add('d-none');
                tableWrap.classList.remove('d-none');
                tbody.innerHTML = devices.map(d => `
                    <tr>
                        <td class="ps-3 font-monospace fw-semibold">${escHtml(d.ip || '-')}</td>
                        <td>
                            ${d.is_online
                                ? '<span class="badge bg-success-subtle text-success rounded-pill"><i class="fas fa-circle me-1" style="font-size:0.5rem;"></i>Online</span>'
                                : '<span class="badge bg-secondary-subtle text-secondary rounded-pill">Idle</span>'}
                        </td>
                        <td class="text-uppercase text-muted">${escHtml(d.source || '-')}</td>
                        <td>${escHtml(d.hits || 0)}x</td>
                        <td class="pe-3 text-muted font-monospace" style="font-size:0.74rem;">${escHtml(d.last_seen || '-')}</td>
                    </tr>
                `).join('');
            }

            const violations = Array.isArray(data.violations) ? data.violations : [];
            const violWrap = document.getElementById('devLogViolationsWrap');
            const violList = document.getElementById('devLogViolationsList');
            if (violations.length > 0) {
                violWrap.classList.remove('d-none');
                violList.innerHTML = violations.map(v => {
                    const lineStr = String(v || '');
                    const ovMatch = lineStr.match(/\|\s*overlap=(\d+)s\b/i);
                    const ovBadge = ovMatch
                        ? ' <span class="badge bg-info-subtle text-info-emphasis rounded-pill ms-1" style="font-size:0.66rem;">{{ __("Aktif Bersamaan:") }} ' + escHtml(ovMatch[1]) + ' {{ __("dtk") }}</span>'
                        : '';
                    return '<div class="mb-1.5 text-break">' + escHtml(lineStr.replace(/\|\s*overlap=\d+s\s*/i, '| ')) + ovBadge + '</div>';
                }).join('');
            } else {
                violWrap.classList.add('d-none');
                violList.innerHTML = '';
            }

            contentEl.classList.remove('d-none');
        } catch (e) {
            loadingEl.classList.add('d-none');
            errEl.textContent = '{{ __("Terjadi kesalahan jaringan saat menghubungi server VPN.") }}';
            errEl.classList.remove('d-none');
        }
    }

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-vpn-devices') : null;
        if (!btn) return;
        document.getElementById('devLogModalTitle').textContent = '{{ __("Log Device:") }} ' + (btn.dataset.username || '');
        document.getElementById('devLogModalSub').textContent = btn.dataset.protocol || '';
        bootstrap.Modal.getOrCreateInstance(devLogModalEl).show();
        loadVpnDeviceLogs(btn.dataset.url || '', 60);
    });

    document.getElementById('sheetBtnDevices')?.addEventListener('click', function () {
        if (!activeSheetData || !activeSheetData.devicesUrl) return;
        bootstrap.Modal.getOrCreateInstance(sheetModalEl).hide();
        document.getElementById('devLogModalTitle').textContent = '{{ __("Log Device:") }} ' + activeSheetData.username;
        document.getElementById('devLogModalSub').textContent = activeSheetData.protocol;
        bootstrap.Modal.getOrCreateInstance(devLogModalEl).show();
        loadVpnDeviceLogs(activeSheetData.devicesUrl, 60);
    });

    document.querySelectorAll('.btn-devlog-window').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!activeDevLogUrl) return;
            loadVpnDeviceLogs(activeDevLogUrl, parseInt(this.dataset.window || '60', 10));
        });
    });

    document.getElementById('btnRefreshDevLog')?.addEventListener('click', function () {
        if (!activeDevLogUrl) return;
        loadVpnDeviceLogs(activeDevLogUrl, activeDevLogWindow);
    });

    // =========================================================================
    // 8. ADMIN TRANSFER VPN ACCOUNT OWNERSHIP MODAL (LIVE USER SEARCH)
    // =========================================================================
    const transferModalEl = document.getElementById('adminVpnTransferOwnerModal');
    const transferForm = document.getElementById('adminVpnTransferOwnerForm');
    const transferTargetInput = document.getElementById('transferTargetUserId');
    const transferChip = document.getElementById('transferSelectedUserChip');
    const transferSearchWrap = document.getElementById('transferUserSearchWrap');
    const transferSearchInput = document.getElementById('transferUserSearchInput');
    const transferResultsBox = document.getElementById('transferUserSearchResults');
    const transferSubmitBtn = document.getElementById('btnSubmitTransferOwner');
    let transferCurrentOwnerId = '';
    let transferSearchTimer = null;

    function resetTransferUserPicker() {
        if (transferTargetInput) transferTargetInput.value = '';
        if (transferSubmitBtn) transferSubmitBtn.disabled = true;
        if (transferChip) {
            transferChip.classList.add('d-none');
            transferChip.classList.remove('d-flex');
        }
        if (transferSearchWrap) transferSearchWrap.classList.remove('d-none');
        if (transferSearchInput) transferSearchInput.value = '';
        highlightCurrentOwnerInTransferList();
    }

    function highlightCurrentOwnerInTransferList() {
        transferResultsBox?.querySelectorAll('.transfer-user-item').forEach(function (item) {
            const isSame = transferCurrentOwnerId && String(item.dataset.id) === String(transferCurrentOwnerId);
            item.classList.toggle('opacity-50', isSame);
            item.style.pointerEvents = isSame ? 'none' : 'auto';
            const badge = item.querySelector('.transfer-role-badge');
            if (badge) {
                if (!badge.dataset.origText) badge.dataset.origText = badge.textContent;
                badge.textContent = isSame ? @js(__('Pemilik Saat Ini')) : badge.dataset.origText;
                badge.classList.toggle('bg-warning-subtle', isSame);
                badge.classList.toggle('text-warning-emphasis', isSame);
                badge.classList.toggle('bg-secondary-subtle', !isSame);
            }
        });
    }

    function selectTransferUser(id, name, username, tg) {
        if (transferCurrentOwnerId && String(id) === String(transferCurrentOwnerId)) return;
        if (transferTargetInput) transferTargetInput.value = id;
        if (transferSubmitBtn) transferSubmitBtn.disabled = false;
        document.getElementById('transferSelectedUserName').textContent = name || '-';
        document.getElementById('transferSelectedUserDetail').textContent = (username ? '@' + username : '') + (tg && tg !== '-' ? ' • TG: ' + tg : '');
        transferChip?.classList.remove('d-none');
        transferChip?.classList.add('d-flex');
        transferSearchWrap?.classList.add('d-none');
    }

    function bindTransferUserClicks() {
        transferResultsBox?.querySelectorAll('.transfer-user-item').forEach(function (item) {
            item.addEventListener('click', function () {
                selectTransferUser(this.dataset.id, this.dataset.name, this.dataset.username, this.dataset.tg);
            });
        });
        highlightCurrentOwnerInTransferList();
    }
    bindTransferUserClicks();

    function openTransferOwnerModal(opts) {
        if (!transferModalEl || !transferForm) return;
        transferForm.action = opts.action || '';
        transferCurrentOwnerId = String(opts.ownerId || '');
        document.getElementById('transferVpnSub').textContent = (opts.protocol || '-') + ' • ' + (opts.server || '-');
        document.getElementById('transferVpnUserBadge').textContent = opts.username || '-';
        const ownerLabel = (opts.ownerName || '-') + (opts.ownerUsername ? ' (@' + opts.ownerUsername + ')' : '');
        document.getElementById('transferCurrentOwnerName').textContent = ownerLabel;
        const noteEl = document.getElementById('transferOwnerNote');
        if (noteEl) noteEl.value = '';
        const notifyEl = document.getElementById('transferNotifyNewOwner');
        if (notifyEl) notifyEl.checked = true;
        resetTransferUserPicker();
        bootstrap.Modal.getOrCreateInstance(transferModalEl).show();
    }

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-vpn-transfer') : null;
        if (!btn) return;
        openTransferOwnerModal({
            action: btn.dataset.action,
            username: btn.dataset.username,
            protocol: btn.dataset.protocol,
            server: btn.dataset.server,
            ownerId: btn.dataset.ownerId,
            ownerName: btn.dataset.ownerName,
            ownerUsername: btn.dataset.ownerUsername,
        });
    });

    document.getElementById('sheetBtnTransferOwner')?.addEventListener('click', function () {
        if (!activeSheetData || !activeSheetData.transferUrl) return;
        bootstrap.Modal.getOrCreateInstance(sheetModalEl).hide();
        openTransferOwnerModal({
            action: activeSheetData.transferUrl,
            username: activeSheetData.username,
            protocol: activeSheetData.protocol,
            server: activeSheetData.server,
            ownerId: activeSheetData.ownerId,
            ownerName: activeSheetData.ownerName,
            ownerUsername: activeSheetData.ownerUsername,
        });
    });

    document.getElementById('btnClearTransferUser')?.addEventListener('click', function () {
        resetTransferUserPicker();
        transferSearchInput?.focus();
    });

    transferSearchInput?.addEventListener('input', function () {
        const q = this.value.trim();
        clearTimeout(transferSearchTimer);
        transferSearchTimer = setTimeout(async function () {
            if (!transferResultsBox) return;
            transferResultsBox.innerHTML = '<div class="p-2 text-center text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>{{ __("Mencari...") }}</div>';
            try {
                const res = await fetch("{{ route('admin.stock.search-customers') }}?q=" + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const users = await res.json();
                if (!Array.isArray(users) || users.length === 0) {
                    transferResultsBox.innerHTML = '<div class="p-2 text-center text-muted small">{{ __("User tidak ditemukan.") }}</div>';
                    return;
                }
                transferResultsBox.innerHTML = users.map(u => {
                    const name = escHtml(u.full_name || u.username || ('User #' + u.id));
                    const uname = escHtml(u.username || '');
                    const tg = escHtml(u.telegram_id || '-');
                    const role = escHtml((u.role || 'customer').charAt(0).toUpperCase() + (u.role || 'customer').slice(1));
                    return `
                        <div class="transfer-user-item d-flex align-items-center justify-content-between p-2 rounded-2"
                             style="cursor: pointer;"
                             data-id="${u.id}" data-name="${name}" data-username="${uname}" data-tg="${tg}">
                            <div class="min-w-0">
                                <div class="small fw-semibold text-body text-truncate">${name}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                                    ${uname ? '@' + uname : ''}${tg !== '-' ? ' &bull; TG: <code>' + tg + '</code>' : ''}
                                </div>
                            </div>
                            <span class="badge bg-secondary-subtle text-body rounded-pill flex-shrink-0 transfer-role-badge" style="font-size: 0.65rem;">${role}</span>
                        </div>
                    `;
                }).join('');
                bindTransferUserClicks();
            } catch (e) {
                transferResultsBox.innerHTML = '<div class="p-2 text-center text-danger small">{{ __("Gagal memuat daftar user.") }}</div>';
            }
        }, 300);
    });

    // =========================================================================
    // 9. CLOUDFLARE DNS TEST & 1-CLICK MASS MIGRATION MODAL
    // =========================================================================
    const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

    document.addEventListener('click', async function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-test-cf-server') : null;
        if (!btn) return;
        const url = btn.dataset.url || '';
        const name = btn.dataset.name || 'Server';
        if (!url) return;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfTokenMeta,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json();
            const ok = !!(data.ok || data.success);
            const msg = data.message || (ok ? 'Cloudflare terhubung.' : 'Gagal memverifikasi Cloudflare.');
            if (window.M3TaskHub) {
                window.M3TaskHub.showToast({ type: ok ? 'success' : 'error', title: name, message: msg });
            } else if (typeof window.showToast === 'function') {
                window.showToast((ok ? '✅ ' : '❌ ') + name + ': ' + msg, ok ? 'success' : 'danger');
            } else if (typeof window.m3Notify === 'function') {
                window.m3Notify(msg, ok ? 'success' : 'error', name);
            }
        } catch (e) {
            if (window.M3TaskHub) {
                window.M3TaskHub.showToast({ type: 'error', title: name, message: '{{ __("Gagal menghubungi endpoint uji Cloudflare.") }}' });
            } else if (typeof window.m3Notify === 'function') {
                window.m3Notify('{{ __("Gagal menghubungi endpoint uji Cloudflare.") }}', 'error', name);
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    });

    const migrateModalEl = document.getElementById('vpnMigrateAccountsModal');
    const migrateForm = document.getElementById('vpnMigrateAccountsForm');
    const migrateTargetSelect = document.getElementById('migrateTargetServerSelect');
    const migrateSourceLabel = document.getElementById('migrateSourceServerLabel');
    const migrateSwitchDnsWrap = document.getElementById('migrateSwitchDnsWrap');
    const migrateSwitchDnsChk = document.getElementById('migrateSwitchDns');

    document.addEventListener('click', function (ev) {
        const btn = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.btn-open-migrate-server') : null;
        if (!btn || !migrateModalEl || !migrateForm || !migrateTargetSelect) return;
        const srcId = String(btn.dataset.serverId || '');
        const srcName = btn.dataset.serverName || '-';
        const srcCode = btn.dataset.serverCode || '';
        const accCount = btn.dataset.accountsCount || '0';
        const hasCf = btn.dataset.hasCf === '1';

        migrateForm.action = btn.dataset.action || '';
        if (migrateSourceLabel) {
            migrateSourceLabel.textContent = srcName + ' (' + srcCode + ') — ' + accCount + ' {{ __("akun") }}';
        }

        let firstVisible = null;
        Array.from(migrateTargetSelect.options).forEach(function (opt) {
            const isSame = String(opt.value) === srcId;
            opt.hidden = isSame;
            opt.disabled = isSame;
            if (!isSame && firstVisible === null) {
                firstVisible = opt.value;
            }
        });
        if (firstVisible !== null) {
            migrateTargetSelect.value = firstVisible;
        }

        if (migrateSwitchDnsWrap) {
            migrateSwitchDnsWrap.classList.toggle('d-none', !hasCf);
        }
        if (migrateSwitchDnsChk) {
            migrateSwitchDnsChk.checked = hasCf;
        }

        bootstrap.Modal.getOrCreateInstance(migrateModalEl).show();
    });

    // =========================================================================
    // Deferred Live Traffic & Remote Status Hydration (Instant Blade Shell)
    // =========================================================================
    (function initAdminVpnDeferredLiveSync() {
        const shouldSync = @json((bool) ($needsLiveSync ?? false));
        const liveSyncUrl = @json(route('admin.vpn-accounts.live-sync'));
        const pill = document.getElementById('adminVpnLiveSyncPill');
        const pillSpinner = document.getElementById('adminVpnLiveSyncSpinner');
        const pillIcon = document.getElementById('adminVpnLiveSyncIcon');
        const pillText = document.getElementById('adminVpnLiveSyncText');

        const RANGE_LABELS = {
            'today': @json(__('1 Hari')),
            '1d': @json(__('1 Hari')),
            '7d': @json(__('7 Hari')),
            '30d': @json(__('30 Hari')),
            'month': @json(__('Bulan Ini')),
            'all': @json(__('All Time')),
        };

        let syncInFlight = false;
        let safetyTimer = null;

        function getActiveTrafficRange() {
            const card = document.getElementById('adminVpnTotalTrafficCard');
            const fromCard = card ? String(card.dataset.trafficRange || '').trim() : '';
            if (fromCard) return fromCard;
            const sel = document.getElementById('adminVpnTrafficRangeSelect');
            if (sel && sel.value) return String(sel.value);
            return new URLSearchParams(window.location.search).get('traffic_range') || 'all';
        }

        function getVisibleAccountIds() {
            const seen = new Set();
            document.querySelectorAll('[data-vpn-traffic-row]').forEach((el) => {
                const id = parseInt(el.getAttribute('data-vpn-traffic-row') || '0', 10);
                if (id > 0) seen.add(id);
            });
            return Array.from(seen);
        }

        function setSpinning(active) {
            if (safetyTimer) {
                clearTimeout(safetyTimer);
                safetyTimer = null;
            }
            document.querySelectorAll('.vpn-live-spinner').forEach((sp) => {
                sp.classList.toggle('d-none', !active);
            });
            document.querySelectorAll('[data-vpn-traffic-row], #adminVpnTotalTrafficBytes, #adminVpnTotalTrafficSplit').forEach((el) => {
                el.classList.toggle('m3-traffic-syncing', active);
            });
            if (pill) {
                pill.classList.remove('is-loading', 'is-synced', 'is-warn');
                if (active) {
                    pill.classList.add('is-loading');
                    if (pillSpinner) pillSpinner.classList.remove('d-none');
                    if (pillIcon) pillIcon.classList.add('d-none');
                    if (pillText) pillText.textContent = @json(__('Menyinkronkan traffic live...'));
                } else {
                    if (pillSpinner) pillSpinner.classList.add('d-none');
                }
            }
            if (active) {
                // Hard safety ceiling so spinner can NEVER spin indefinitely
                safetyTimer = setTimeout(() => {
                    syncInFlight = false;
                    setSpinning(false);
                }, 20000);
            }
        }

        async function runLiveSync(force) {
            if (!window.M3Deferred) {
                setSpinning(false);
                return;
            }
            if (syncInFlight && !force) return;
            syncInFlight = true;
            setSpinning(true);

            const activeRange = getActiveTrafficRange();
            const visibleIds = getVisibleAccountIds();

            try {
                const res = await window.M3Deferred.fetchJson('admin-vpn-live-sync', liveSyncUrl, {
                    method: 'POST',
                    body: {
                        account_ids: visibleIds,
                        traffic_range: activeRange,
                        force: force ? 1 : 0,
                    },
                });
                if (!res.ok || !res.data || !res.data.success) {
                    throw new Error('Sync error');
                }
                const data = res.data;

                // Patch Total Traffic KPI
                if (data.traffic_summary) {
                    const totEl = document.getElementById('adminVpnTotalTrafficBytes');
                    const upEl = document.getElementById('adminVpnTotalTrafficUp');
                    const dnEl = document.getElementById('adminVpnTotalTrafficDown');
                    const badgeEl = document.getElementById('adminVpnTotalTrafficBadge');
                    if (totEl && totEl.textContent !== data.traffic_summary.total_bytes_fmt) {
                        totEl.textContent = data.traffic_summary.total_bytes_fmt;
                        window.M3Deferred.flashUpdated(totEl);
                    }
                    if (upEl) upEl.textContent = data.traffic_summary.total_uplink_fmt;
                    if (dnEl) dnEl.textContent = data.traffic_summary.total_downlink_fmt;
                    if (badgeEl && RANGE_LABELS[activeRange]) badgeEl.textContent = RANGE_LABELS[activeRange];
                }

                // Patch per-account rows (Desktop + Mobile)
                if (data.per_account) {
                    Object.keys(data.per_account).forEach((accId) => {
                        const row = data.per_account[accId];
                        document.querySelectorAll('[data-vpn-up="' + accId + '"]').forEach((el) => {
                            if (el.textContent !== row.uplink_fmt) {
                                el.textContent = row.uplink_fmt;
                                window.M3Deferred.flashUpdated(el.closest('[data-vpn-traffic-row]') || el);
                            }
                        });
                        document.querySelectorAll('[data-vpn-down="' + accId + '"]').forEach((el) => {
                            if (el.textContent !== row.downlink_fmt) {
                                el.textContent = row.downlink_fmt;
                                window.M3Deferred.flashUpdated(el.closest('[data-vpn-traffic-row]') || el);
                            }
                        });
                    });
                }

                const failed = Array.isArray(data.failed_servers) ? data.failed_servers : [];
                if (pill) {
                    if (pillIcon) {
                        pillIcon.classList.remove('d-none', 'fa-check-circle', 'fa-triangle-exclamation');
                        pillIcon.classList.add(failed.length > 0 ? 'fa-triangle-exclamation' : 'fa-check-circle');
                    }
                    pill.classList.add(failed.length > 0 ? 'is-warn' : 'is-synced');
                    if (pillText) {
                        pillText.textContent = failed.length > 0
                            ? (failed.length + ' ' + @json(__('server lambat — klik ulang')))
                            : (@json(__('Live')) + ' • ' + (data.synced_at || ''));
                    }
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                if (pill) {
                    if (pillIcon) {
                        pillIcon.classList.remove('d-none', 'fa-check-circle');
                        pillIcon.classList.add('fa-triangle-exclamation');
                    }
                    pill.classList.add('is-warn');
                    if (pillText) pillText.textContent = @json(__('Gagal sync live — klik coba lagi'));
                }
            } finally {
                syncInFlight = false;
                setSpinning(false);
            }
        }

        async function switchTrafficRangeZeroReload(rangeKey, targetUrl) {
            const url = new URL(targetUrl || window.location.href, window.location.origin);
            url.searchParams.set('tab', 'accounts');
            url.searchParams.set('traffic_range', rangeKey);
            url.searchParams.set('page', '1');

            const sel = document.getElementById('adminVpnTrafficRangeSelect');
            if (sel) sel.value = rangeKey;

            const card = document.getElementById('adminVpnTotalTrafficCard');
            if (card) card.dataset.trafficRange = rangeKey;

            document.querySelectorAll('.btn-vpn-quick-traffic').forEach((b) => {
                const active = String(b.dataset.range || '') === rangeKey;
                b.classList.toggle('btn-primary', active);
                b.classList.toggle('btn-light', !active);
                b.classList.toggle('border', !active);
                b.classList.toggle('text-muted', !active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', url.toString());
            }

            if (window.M3Deferred && window.M3Deferred.swapIslandsFromHtml) {
                setSpinning(true);
                try {
                    const resp = await fetch(url.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-M3-Partial-Refresh': '1' },
                        credentials: 'same-origin',
                    });
                    if (resp.ok) {
                        const html = await resp.text();
                        window.M3Deferred.swapIslandsFromHtml(html, ['admin-vpn-stats', 'admin-vpn-accounts']);
                        document.dispatchEvent(new CustomEvent('m3:island-updated', { detail: { name: 'admin-vpn-accounts' } }));
                    }
                } catch (e) {
                    // Fallback to direct liveSync below
                } finally {
                    setSpinning(false);
                }
            }
            if (shouldSync) {
                runLiveSync(false);
            }
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-vpn-quick-traffic');
            if (!btn) return;
            e.preventDefault();
            switchTrafficRangeZeroReload(btn.dataset.range || 'all', btn.dataset.url || '');
        });

        document.getElementById('adminVpnTrafficRangeSelect')?.addEventListener('change', function () {
            const val = this.value || 'all';
            switchTrafficRangeZeroReload(val, window.location.href);
        });

        if (pill) {
            pill.addEventListener('click', () => runLiveSync(true));
        }

        // Always ensure freshly swapped islands never show stuck spinners
        document.addEventListener('m3:island-updated', function (ev) {
            const name = ev?.detail?.name || '';
            if (name === 'admin-vpn-accounts' || name === 'admin-vpn-stats') {
                if (!syncInFlight) setSpinning(false);
            }
        });

        window.adminVpnRunLiveSync = runLiveSync;
        setSpinning(false);
        if (shouldSync) {
            window.requestAnimationFrame(() => runLiveSync(false));
        }
    })();

    // =========================================================================
    // LIVE TRAFFIC ACTIVITY MONITOR (TAB 3 — LAZY AJAX + AUTO-REFRESH + FILTERS)
    // =========================================================================
    (function initVpnTrafficActivityMonitor() {
        const endpointUrl = @json(route('admin.vpn-accounts.activity'));
        const enableSniffingUrl = @json(route('admin.vpn-accounts.activity.enable-sniffing'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const tabBtn = document.getElementById('tab-vpn-activity-btn');
        if (!tabBtn) return;

        const state = {
            serverId: @json($activityInitialServer ? (string) $activityInitialServer : ''),
            windowMinutes: 15,
            username: @json($activityInitialUser ?? ''),
            category: 'all',
            app: '',
            search: '',
            includeNoise: false,
            view: 'users',
            autoRefresh: false,
            hasLoadedOnce: false,
            loading: false,
            timerId: null,
            abortCtrl: null,
        };

        const els = {
            btnAuto: document.getElementById('btnActivityAutoRefresh'),
            autoDot: document.getElementById('activityAutoDot'),
            autoLabel: document.getElementById('activityAutoLabel'),
            btnRefresh: document.getElementById('btnActivityRefreshNow'),
            refreshIcon: document.getElementById('activityRefreshIcon'),
            tabBadge: document.getElementById('tabVpnActivityBadge'),
            kpiUsers: document.getElementById('actKpiUsers'),
            kpiUsersSub: document.getElementById('actKpiUsersSub'),
            kpiLiveDot: document.getElementById('actKpiLiveDot'),
            kpiTopApp: document.getElementById('actKpiTopApp'),
            kpiTopAppIcon: document.getElementById('actKpiTopAppIcon'),
            kpiTopAppSub: document.getElementById('actKpiTopAppSub'),
            kpiConn: document.getElementById('actKpiConnections'),
            kpiConnSub: document.getElementById('actKpiConnectionsSub'),
            kpiBlocked: document.getElementById('actKpiBlocked'),
            kpiBlockedSub: document.getElementById('actKpiBlockedSub'),
            warnings: document.getElementById('vpnActivityWarnings'),
            noiseMeta: document.getElementById('actNoiseMeta'),
            lastUpdated: document.getElementById('actLastUpdated'),
            filterServer: document.getElementById('actFilterServer'),
            filterWindow: document.getElementById('actFilterWindow'),
            filterSearch: document.getElementById('actFilterSearch'),
            filterHideNoise: document.getElementById('actFilterHideNoise'),
            activeUserBar: document.getElementById('actActiveUserFilterBar'),
            activeUserLabel: document.getElementById('actActiveUserLabel'),
            btnClearUser: document.getElementById('btnClearActUserFilter'),
            catStrip: document.getElementById('actCategoryStrip'),
            topAppsCard: document.getElementById('actTopAppsCard'),
            topAppsList: document.getElementById('actTopAppsList'),
            btnClearApp: document.getElementById('btnClearActAppFilter'),
            segBtnUsers: document.getElementById('actSegBtnUsers'),
            segBtnStream: document.getElementById('actSegBtnStream'),
            countUsers: document.getElementById('actCountUsers'),
            countStream: document.getElementById('actCountStream'),
            loadingState: document.getElementById('actLoadingState'),
            emptyState: document.getElementById('actEmptyState'),
            emptyTitle: document.getElementById('actEmptyTitle'),
            emptyDesc: document.getElementById('actEmptyDesc'),
            btnResetAll: document.getElementById('btnActResetAllFilters'),
            viewUsers: document.getElementById('actViewUsers'),
            usersTableBody: document.getElementById('actUsersTableBody'),
            usersMobileList: document.getElementById('actUsersMobileList'),
            viewStream: document.getElementById('actViewStream'),
            streamTableBody: document.getElementById('actStreamTableBody'),
            streamMobileList: document.getElementById('actStreamMobileList'),
        };

        function toneBadgeClass(tone) {
            switch (tone) {
                case 'danger': return 'bg-danger-subtle text-danger-emphasis';
                case 'success': return 'bg-success-subtle text-success-emphasis';
                case 'warning': return 'bg-warning-subtle text-warning-emphasis';
                case 'info': return 'bg-info-subtle text-info-emphasis';
                case 'primary': return 'bg-primary-subtle text-primary-emphasis';
                case 'purple': return 'm3-tone-purple';
                case 'dark': return 'm3-tone-dark';
                default: return 'bg-secondary-subtle text-secondary-emphasis';
            }
        }

        function formatRelativeTime(ts, fallbackStr) {
            if (!ts) return fallbackStr || '-';
            const diff = Math.max(0, Math.floor(Date.now() / 1000) - ts);
            if (diff < 10) return '{{ __("Baru saja") }}';
            if (diff < 60) return diff + ' {{ __("dtk lalu") }}';
            const mins = Math.floor(diff / 60);
            if (mins < 60) return mins + ' {{ __("mnt lalu") }}';
            const hrs = Math.floor(mins / 60);
            return hrs + ' {{ __("jam lalu") }}';
        }

        function syncUserFilterBar() {
            if (!els.activeUserBar || !els.activeUserLabel) return;
            if (state.username) {
                els.activeUserLabel.textContent = state.username;
                els.activeUserBar.classList.remove('d-none');
            } else {
                els.activeUserBar.classList.add('d-none');
            }
        }

        function updateViewSwitch() {
            const isUsers = state.view === 'users';
            els.segBtnUsers?.classList.toggle('is-active', isUsers);
            els.segBtnUsers?.setAttribute('aria-selected', isUsers ? 'true' : 'false');
            els.segBtnStream?.classList.toggle('is-active', !isUsers);
            els.segBtnStream?.setAttribute('aria-selected', !isUsers ? 'true' : 'false');

            const isEmpty = !els.emptyState.classList.contains('d-none');
            if (!isEmpty && !state.loading) {
                els.viewUsers.classList.toggle('d-none', !isUsers);
                els.viewStream.classList.toggle('d-none', isUsers);
            }
        }

        function hasAnyActiveFilter() {
            return Boolean(state.serverId || state.username || state.category !== 'all' || state.app || state.search);
        }

        function renderWarnings(warnings) {
            if (!els.warnings) return;
            if (!Array.isArray(warnings) || warnings.length === 0) {
                els.warnings.innerHTML = '';
                els.warnings.classList.add('d-none');
                return;
            }
            els.warnings.innerHTML = warnings.map(function (w) {
                const isSniff = w.type === 'sniffing_disabled' && w.server_id;
                const cls = isSniff ? 'alert-warning' : 'alert-danger';
                const icon = isSniff ? 'fa-wand-magic-sparkles' : 'fa-triangle-exclamation';
                const actionBtn = isSniff
                    ? '<button type="button" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-nowrap ms-auto btn-act-enable-sniffing" data-server-id="' + escHtml(w.server_id) + '" data-server-name="' + escHtml(w.server_name || 'Server') + '">'
                        + '<i class="fas fa-bolt me-1"></i>{{ __("Aktifkan Sniffing") }}'
                      + '</button>'
                    : '';
                return '<div class="alert ' + cls + ' d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-0 rounded-4 small">'
                    + '<div class="d-flex align-items-start gap-2 min-w-0">'
                        + '<i class="fas ' + icon + ' mt-1 flex-shrink-0"></i>'
                        + '<div><span class="fw-bold">' + escHtml(w.server_name || 'Server') + ':</span> ' + escHtml(w.message || '') + '</div>'
                    + '</div>'
                    + actionBtn
                    + '</div>';
            }).join('');
            els.warnings.classList.remove('d-none');
        }

        function renderTopApps(topApps) {
            if (!els.topAppsCard || !els.topAppsList) return;
            if (!Array.isArray(topApps) || topApps.length === 0) {
                els.topAppsCard.classList.add('d-none');
                els.topAppsList.innerHTML = '';
                return;
            }
            els.topAppsCard.classList.remove('d-none');
            els.btnClearApp?.classList.toggle('d-none', !state.app);
            els.topAppsList.innerHTML = topApps.map(function (app) {
                const active = state.app && state.app.toLowerCase() === String(app.app_key).toLowerCase();
                return '<button type="button" class="m3-activity-app-chip' + (active ? ' is-active' : '') + '" data-app-key="' + escHtml(app.app_key) + '">'
                    + '<i class="' + escHtml(app.icon || 'fas fa-globe') + '"></i>'
                    + '<span>' + escHtml(app.app_name) + '</span>'
                    + '<span class="m3-app-chip-meta">' + Number(app.users_count || 0) + ' {{ __("user") }} · ' + Number(app.hits || 0) + '</span>'
                    + '</button>';
            }).join('');
        }

        function renderUsers(users) {
            if (!els.usersTableBody || !els.usersMobileList) return;
            els.usersTableBody.innerHTML = users.map(function (u) {
                const appBadges = (u.apps || []).slice(0, 5).map(function (a) {
                    return '<button type="button" class="badge rounded-pill border-0 ' + toneBadgeClass(a.tone) + ' px-2 py-1 d-inline-flex align-items-center gap-1 btn-act-filter-app" data-app-key="' + escHtml(a.app_key) + '" title="' + escHtml(a.app_name) + ' (' + a.hits + ' hits)">'
                        + '<i class="' + escHtml(a.icon || 'fas fa-globe') + '"></i>'
                        + '<span>' + escHtml(a.app_name) + '</span>'
                        + '<span class="opacity-75">(' + Number(a.hits || 0) + ')</span>'
                        + '</button>';
                }).join(' ');
                const extraApps = u.extra_apps_count > 0
                    ? ' <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">+' + Number(u.extra_apps_count) + '</span>'
                    : '';

                const topHostsPreview = (u.destinations || []).slice(0, 3).map(function (d) {
                    return escHtml(d.host) + (d.port ? ':' + Number(d.port) : '');
                }).join(' • ');

                const ownerLine = u.owner_name
                    ? '<div class="small text-muted text-truncate" style="max-width: 190px;"><i class="far fa-user me-1"></i>' + escHtml(u.owner_name) + '</div>'
                    : '<div class="small text-muted fst-italic">{{ __("Akun VPS / Unlinked") }}</div>';

                const blockedPill = u.blocked_hits > 0
                    ? '<span class="badge rounded-pill bg-danger-subtle text-danger-emphasis ms-1"><i class="fas fa-ban me-1"></i>' + Number(u.blocked_hits) + '</span>'
                    : '';

                return '<tr>'
                    + '<td class="ps-3">'
                        + '<div class="d-flex align-items-center gap-2">'
                            + '<span class="m3-live-dot ' + (u.is_live ? '' : 'is-idle') + '" title="' + (u.is_live ? @json(__('Aktif dalam 3 menit terakhir')) : @json(__('Aktif dalam rentang'))) + '"></span>'
                            + '<div>'
                                + '<div class="fw-bold text-body">' + escHtml(u.username) + '</div>'
                                + ownerLine
                            + '</div>'
                        + '</div>'
                    + '</td>'
                    + '<td>'
                        + '<div class="small fw-semibold text-body">' + escHtml(u.server_name) + '</div>'
                        + '<span class="badge rounded-pill bg-primary-subtle text-primary text-uppercase" style="font-size:0.68rem;">' + escHtml(u.protocol || 'xray') + '</span>'
                        + (u.client_ips && u.client_ips.length ? ' <span class="small text-muted font-monospace">' + escHtml(u.client_ips[0]) + (u.client_ips.length > 1 ? ' +' + (u.client_ips.length - 1) : '') + '</span>' : '')
                    + '</td>'
                    + '<td style="max-width: 380px;">'
                        + '<div class="d-flex flex-wrap gap-1 mb-1">' + appBadges + extraApps + '</div>'
                        + '<div class="m3-activity-host text-muted text-truncate" style="max-width: 360px;" title="' + topHostsPreview + '">' + topHostsPreview + '</div>'
                    + '</td>'
                    + '<td class="text-end text-nowrap">'
                        + '<div class="fw-semibold m3-tabular-nums">' + Number(u.total_hits || 0) + ' {{ __("hits") }}' + blockedPill + '</div>'
                        + '<div class="small text-muted">' + escHtml(formatRelativeTime(u.last_seen_ts, u.last_seen)) + '</div>'
                    + '</td>'
                    + '<td class="text-end pe-3 text-nowrap">'
                        + '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 btn-act-inspect-user" data-username="' + escHtml(u.username) + '" data-server-id="' + escHtml(u.server_id) + '">'
                            + '<i class="fas fa-wave-square me-1"></i>{{ __("Stream") }}'
                        + '</button>'
                    + '</td>'
                + '</tr>';
            }).join('');

            els.usersMobileList.innerHTML = users.map(function (u, idx) {
                const collapseId = 'actMobileUserDest_' + idx;
                const appBadges = (u.apps || []).slice(0, 4).map(function (a) {
                    return '<span class="badge rounded-pill ' + toneBadgeClass(a.tone) + ' px-2 py-1 d-inline-flex align-items-center gap-1">'
                        + '<i class="' + escHtml(a.icon || 'fas fa-globe') + '"></i>'
                        + '<span>' + escHtml(a.app_name) + '</span>'
                        + '</span>';
                }).join(' ');
                const extraApps = u.extra_apps_count > 0
                    ? ' <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">+' + Number(u.extra_apps_count) + '</span>'
                    : '';

                const destRows = (u.destinations || []).slice(0, 8).map(function (d) {
                    return '<div class="d-flex align-items-center justify-content-between gap-2 py-1 border-bottom border-light-subtle">'
                        + '<div class="min-w-0">'
                            + '<div class="small fw-semibold">' + escHtml(d.app_name) + '</div>'
                            + '<div class="m3-activity-host text-muted">' + escHtml(d.host) + (d.port ? ':' + Number(d.port) : '') + '</div>'
                        + '</div>'
                        + '<div class="text-end text-nowrap flex-shrink-0">'
                            + '<span class="badge rounded-pill ' + (d.is_blocked ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis') + '">' + Number(d.hits || 1) + 'x</span>'
                        + '</div>'
                    + '</div>';
                }).join('');

                return '<div class="m3-activity-user-card">'
                    + '<div class="d-flex align-items-start justify-content-between gap-2">'
                        + '<div class="min-w-0">'
                            + '<div class="d-flex align-items-center gap-2">'
                                + '<span class="m3-live-dot ' + (u.is_live ? '' : 'is-idle') + '"></span>'
                                + '<span class="fw-bold text-body text-truncate">' + escHtml(u.username) + '</span>'
                                + '<span class="badge rounded-pill bg-primary-subtle text-primary text-uppercase" style="font-size:0.65rem;">' + escHtml(u.protocol || 'xray') + '</span>'
                            + '</div>'
                            + '<div class="small text-muted mt-1">'
                                + escHtml(u.server_name) + (u.owner_name ? ' • ' + escHtml(u.owner_name) : '')
                            + '</div>'
                        + '</div>'
                        + '<div class="text-end text-nowrap flex-shrink-0">'
                            + '<div class="small fw-bold m3-tabular-nums">' + Number(u.total_hits || 0) + ' hits</div>'
                            + '<div class="text-muted" style="font-size:0.72rem;">' + escHtml(formatRelativeTime(u.last_seen_ts, u.last_seen)) + '</div>'
                        + '</div>'
                    + '</div>'
                    + '<div class="d-flex flex-wrap gap-1 mt-2">' + appBadges + extraApps + '</div>'
                    + '<div class="d-flex align-items-center justify-content-between gap-2 mt-2 pt-2 border-top">'
                        + '<button type="button" class="btn btn-sm btn-link text-decoration-none p-0 fw-semibold" data-bs-toggle="collapse" data-bs-target="#' + collapseId + '">'
                            + '<i class="fas fa-chevron-down me-1"></i>' + Number(u.unique_destinations || 0) + ' {{ __("situs") }}'
                        + '</button>'
                        + '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 btn-act-inspect-user" data-username="' + escHtml(u.username) + '" data-server-id="' + escHtml(u.server_id) + '">'
                            + '<i class="fas fa-wave-square me-1"></i>{{ __("Lihat Stream") }}'
                        + '</button>'
                    + '</div>'
                    + '<div class="collapse mt-2" id="' + collapseId + '">' + destRows + '</div>'
                + '</div>';
            }).join('');
        }

        function renderStream(recent) {
            if (!els.streamTableBody || !els.streamMobileList) return;
            els.streamTableBody.innerHTML = recent.map(function (r) {
                const routeBadge = r.is_blocked
                    ? '<span class="badge rounded-pill bg-danger-subtle text-danger-emphasis"><i class="fas fa-ban me-1"></i>{{ __("Diblokir") }}</span>'
                    : '<span class="badge rounded-pill bg-success-subtle text-success-emphasis"><i class="fas fa-check me-1"></i>Direct</span>';
                const hitsTag = r.hits > 1 ? ' <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">×' + Number(r.hits) + '</span>' : '';

                return '<tr>'
                    + '<td class="ps-3 text-nowrap">'
                        + '<div class="small fw-semibold m3-tabular-nums">' + escHtml((r.time || '').split(' ')[1] || r.time || '-') + '</div>'
                        + '<div class="text-muted" style="font-size:0.72rem;">' + escHtml(formatRelativeTime(r.timestamp, r.time)) + '</div>'
                    + '</td>'
                    + '<td>'
                        + '<button type="button" class="btn btn-link p-0 text-decoration-none fw-bold text-body btn-act-inspect-user" data-username="' + escHtml(r.username) + '" data-server-id="' + escHtml(r.server_id) + '">' + escHtml(r.username) + '</button>'
                        + (r.owner_name ? '<div class="small text-muted text-truncate" style="max-width:150px;">' + escHtml(r.owner_name) + '</div>' : '')
                    + '</td>'
                    + '<td class="small text-body-secondary text-nowrap">' + escHtml(r.server_name) + '</td>'
                    + '<td>'
                        + '<span class="badge rounded-pill ' + toneBadgeClass(r.tone) + ' px-2 py-1 d-inline-flex align-items-center gap-1">'
                            + '<i class="' + escHtml(r.icon || 'fas fa-globe') + '"></i>'
                            + '<span>' + escHtml(r.app_name) + '</span>'
                        + '</span>'
                        + '<div class="text-muted" style="font-size:0.7rem;">' + escHtml(r.category_label) + '</div>'
                    + '</td>'
                    + '<td style="max-width: 340px;">'
                        + '<div class="m3-activity-host text-body">' + escHtml(r.host) + (r.port ? '<span class="text-muted">:' + Number(r.port) + '</span>' : '') + hitsTag + '</div>'
                        + '<span class="badge rounded-pill bg-light text-secondary border" style="font-size:0.64rem;">' + escHtml(r.network || 'TCP') + '</span>'
                    + '</td>'
                    + '<td class="text-end pe-3 text-nowrap">' + routeBadge + '</td>'
                + '</tr>';
            }).join('');

            els.streamMobileList.innerHTML = recent.map(function (r) {
                const routeBadge = r.is_blocked
                    ? '<span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">{{ __("Diblokir") }}</span>'
                    : '<span class="badge rounded-pill bg-success-subtle text-success-emphasis">Direct</span>';
                const hitsTag = r.hits > 1 ? ' <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">×' + Number(r.hits) + '</span>' : '';

                return '<div class="m3-activity-stream-card">'
                    + '<div class="d-flex align-items-center justify-content-between gap-2 mb-1">'
                        + '<div class="d-flex align-items-center gap-1.5 min-w-0">'
                            + '<span class="badge rounded-pill ' + toneBadgeClass(r.tone) + ' px-2 py-1 d-inline-flex align-items-center gap-1">'
                                + '<i class="' + escHtml(r.icon || 'fas fa-globe') + '"></i>'
                                + '<span>' + escHtml(r.app_name) + '</span>'
                            + '</span>'
                            + '<span class="fw-bold small text-truncate">' + escHtml(r.username) + '</span>'
                        + '</div>'
                        + '<span class="text-muted text-nowrap" style="font-size:0.72rem;">' + escHtml(formatRelativeTime(r.timestamp, r.time)) + '</span>'
                    + '</div>'
                    + '<div class="m3-activity-host text-body mb-1">' + escHtml(r.host) + (r.port ? '<span class="text-muted">:' + Number(r.port) + '</span>' : '') + hitsTag + '</div>'
                    + '<div class="d-flex align-items-center justify-content-between gap-2">'
                        + '<span class="small text-muted text-truncate">' + escHtml(r.server_name) + ' · ' + escHtml(r.network || 'TCP') + '</span>'
                        + routeBadge
                    + '</div>'
                + '</div>';
            }).join('');
        }

        async function fetchActivity(force = false) {
            if (state.abortCtrl) {
                try { state.abortCtrl.abort(); } catch (e) {}
            }
            state.abortCtrl = new AbortController();
            state.loading = true;

            if (!state.hasLoadedOnce) {
                els.loadingState?.classList.remove('d-none');
                els.emptyState?.classList.add('d-none');
                els.viewUsers?.classList.add('d-none');
                els.viewStream?.classList.add('d-none');
            }
            els.refreshIcon?.classList.add('fa-spin');

            const params = new URLSearchParams();
            params.set('window_minutes', String(state.windowMinutes));
            if (state.serverId) params.set('server_id', state.serverId);
            if (state.username) params.set('username', state.username);
            if (state.category && state.category !== 'all') params.set('category', state.category);
            if (state.app) params.set('app', state.app);
            if (state.search) params.set('search', state.search);
            if (state.includeNoise) params.set('include_noise', '1');
            if (force) params.set('force', '1');

            try {
                const res = await fetch(endpointUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: state.abortCtrl.signal,
                });
                const json = await res.json();
                if (!res.ok || !json || !json.success) {
                    throw new Error((json && json.message) || '{{ __("Gagal memuat aktivitas traffic VPN.") }}');
                }

                const data = json.data || {};
                const sum = data.summary || {};
                const users = Array.isArray(data.users) ? data.users : [];
                const recent = Array.isArray(data.recent) ? data.recent : [];
                const topApps = Array.isArray(data.top_apps) ? data.top_apps : [];

                state.hasLoadedOnce = true;
                state.loading = false;
                els.loadingState?.classList.add('d-none');

                // KPIs
                if (els.kpiUsers) els.kpiUsers.textContent = String(sum.active_users_count ?? 0);
                if (els.kpiUsersSub) els.kpiUsersSub.textContent = (sum.live_users_count ?? 0) + ' ' + @json(__('user aktif (< 3 menit)'));
                if (els.kpiLiveDot) els.kpiLiveDot.classList.toggle('is-idle', (sum.live_users_count ?? 0) === 0);
                if (els.kpiTopApp) els.kpiTopApp.textContent = sum.top_app_name || '-';
                if (els.kpiTopAppIcon && sum.top_app_icon) els.kpiTopAppIcon.className = sum.top_app_icon + ' text-warning';
                if (els.kpiTopAppSub) els.kpiTopAppSub.textContent = (sum.top_app_users ?? 0) > 0
                    ? (sum.top_app_users + ' {{ __("user mengakses") }}')
                    : '{{ __("Belum ada trafik dominan") }}';
                if (els.kpiConn) els.kpiConn.textContent = Number(sum.total_connections ?? 0).toLocaleString('id-ID');
                if (els.kpiConnSub) els.kpiConnSub.textContent = (sum.unique_destinations ?? 0) + ' {{ __("domain unik") }} • ' + (sum.servers_ok ?? 0) + '/' + (sum.servers_queried ?? 0) + ' {{ __("server") }}';
                if (els.kpiBlocked) els.kpiBlocked.textContent = Number(sum.blocked_connections ?? 0).toLocaleString('id-ID');
                if (els.tabBadge) els.tabBadge.textContent = String(sum.active_users_count ?? 0);
                if (els.lastUpdated) els.lastUpdated.textContent = data.generated_at || '-';

                if (els.noiseMeta) {
                    const filteredNoise = Number(sum.filtered_noise_count ?? 0);
                    if (!state.includeNoise && filteredNoise > 0) {
                        els.noiseMeta.textContent = filteredNoise.toLocaleString('id-ID') + ' {{ __("DNS/sistem disembunyikan") }} •';
                        els.noiseMeta.classList.remove('d-none');
                    } else {
                        els.noiseMeta.classList.add('d-none');
                    }
                }

                renderWarnings(data.server_warnings || []);
                renderTopApps(topApps);

                if (els.countUsers) els.countUsers.textContent = String(users.length);
                if (els.countStream) els.countStream.textContent = String(recent.length);

                if (users.length === 0 && recent.length === 0) {
                    els.emptyState?.classList.remove('d-none');
                    els.viewUsers?.classList.add('d-none');
                    els.viewStream?.classList.add('d-none');
                    els.btnResetAll?.classList.toggle('d-none', !hasAnyActiveFilter());
                } else {
                    els.emptyState?.classList.add('d-none');
                    renderUsers(users);
                    renderStream(recent);
                    updateViewSwitch();
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                state.loading = false;
                els.loadingState?.classList.add('d-none');
                renderWarnings([{
                    type: 'unreachable',
                    server_name: 'Monitor',
                    message: (err && err.message) ? err.message : '{{ __("Terjadi kesalahan saat menarik data aktivitas traffic.") }}',
                }]);
            } finally {
                els.refreshIcon?.classList.remove('fa-spin');
            }
        }

        function stopAutoTimer() {
            if (state.timerId) {
                clearInterval(state.timerId);
                state.timerId = null;
            }
        }

        function syncAutoTimer() {
            stopAutoTimer();
            const isTabActive = tabBtn.classList.contains('active');
            if (state.autoRefresh && isTabActive && !document.hidden) {
                state.timerId = setInterval(() => fetchActivity(false), 10000);
            }
            if (els.btnAuto) {
                els.btnAuto.setAttribute('aria-pressed', state.autoRefresh ? 'true' : 'false');
                els.btnAuto.classList.toggle('btn-success', state.autoRefresh);
                els.btnAuto.classList.toggle('btn-outline-secondary', !state.autoRefresh);
            }
            if (els.autoDot) els.autoDot.classList.toggle('is-idle', !state.autoRefresh);
            if (els.autoLabel) els.autoLabel.textContent = state.autoRefresh ? '{{ __("Live 10d: ON") }}' : '{{ __("Live 10d: Off") }}';
        }

        function openActivityForAccount(username, serverId) {
            state.username = (username || '').trim();
            state.serverId = serverId ? String(serverId) : '';
            state.app = '';
            state.category = 'all';
            state.view = 'stream';
            if (els.filterServer) els.filterServer.value = state.serverId;
            els.catStrip?.querySelectorAll('[data-cat]').forEach((c) => c.classList.toggle('is-active', c.dataset.cat === 'all'));
            syncUserFilterBar();
            updateViewSwitch();
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            fetchActivity(true);
        }

        // Bind tab activation hooks
        onActivityTabActivated = function () {
            syncUserFilterBar();
            if (!state.hasLoadedOnce) {
                fetchActivity(false);
            }
            syncAutoTimer();
        };
        onActivityTabDeactivated = function () {
            stopAutoTimer();
        };

        document.addEventListener('visibilitychange', syncAutoTimer);

        // Header buttons
        els.btnRefresh?.addEventListener('click', () => fetchActivity(true));
        els.btnAuto?.addEventListener('click', function () {
            state.autoRefresh = !state.autoRefresh;
            syncAutoTimer();
            if (state.autoRefresh) fetchActivity(true);
        });

        // Filters
        els.filterServer?.addEventListener('change', function () {
            state.serverId = this.value;
            fetchActivity(false);
        });
        els.filterWindow?.addEventListener('change', function () {
            state.windowMinutes = parseInt(this.value || '15', 10);
            fetchActivity(false);
        });
        let searchTimer = null;
        els.filterSearch?.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const val = this.value.trim();
            searchTimer = setTimeout(() => {
                state.search = val;
                fetchActivity(false);
            }, 350);
        });
        els.filterHideNoise?.addEventListener('change', function () {
            state.includeNoise = !this.checked;
            fetchActivity(true);
        });
        els.btnClearUser?.addEventListener('click', function () {
            state.username = '';
            syncUserFilterBar();
            fetchActivity(false);
        });
        els.btnClearApp?.addEventListener('click', function () {
            state.app = '';
            fetchActivity(false);
        });
        els.btnResetAll?.addEventListener('click', function () {
            state.serverId = '';
            state.username = '';
            state.category = 'all';
            state.app = '';
            state.search = '';
            if (els.filterServer) els.filterServer.value = '';
            if (els.filterSearch) els.filterSearch.value = '';
            els.catStrip?.querySelectorAll('[data-cat]').forEach((c) => c.classList.toggle('is-active', c.dataset.cat === 'all'));
            syncUserFilterBar();
            fetchActivity(true);
        });

        // Category strip clicks
        els.catStrip?.addEventListener('click', function (e) {
            const chip = e.target.closest('[data-cat]');
            if (!chip) return;
            state.category = chip.dataset.cat || 'all';
            state.app = '';
            els.catStrip.querySelectorAll('[data-cat]').forEach((c) => c.classList.toggle('is-active', c === chip));
            fetchActivity(false);
        });

        // Top App chips, inline user app badges, & 1-click Enable Sniffing
        document.getElementById('pane-vpn-activity')?.addEventListener('click', async function (e) {
            const sniffBtn = e.target.closest('.btn-act-enable-sniffing');
            if (sniffBtn) {
                const srvId = sniffBtn.dataset.serverId;
                const srvName = sniffBtn.dataset.serverName || 'Server';
                if (!srvId || sniffBtn.disabled) return;
                const origHtml = sniffBtn.innerHTML;
                sniffBtn.disabled = true;
                sniffBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>{{ __("Mengaktifkan...") }}';
                try {
                    const res = await fetch(enableSniffingUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ server_id: parseInt(srvId, 10) }),
                    });
                    const json = await res.json();
                    if (!res.ok || !json || !json.success) {
                        throw new Error((json && json.message) || '{{ __("Gagal mengaktifkan sniffing Xray.") }}');
                    }
                    if (window.m3Notify) {
                        window.m3Notify(json.message || '{{ __("Xray sniffing berhasil diaktifkan.") }}', 'success', srvName);
                    }
                    fetchActivity(true);
                } catch (err) {
                    sniffBtn.disabled = false;
                    sniffBtn.innerHTML = origHtml;
                    if (window.m3Notify) {
                        window.m3Notify((err && err.message) || '{{ __("Gagal mengaktifkan sniffing Xray.") }}', 'error', srvName);
                    }
                }
                return;
            }
            const appBtn = e.target.closest('[data-app-key]');
            if (appBtn) {
                const key = appBtn.dataset.appKey || '';
                state.app = (state.app === key) ? '' : key;
                fetchActivity(false);
                return;
            }
            const inspectBtn = e.target.closest('.btn-act-inspect-user');
            if (inspectBtn) {
                state.username = inspectBtn.dataset.username || '';
                if (inspectBtn.dataset.serverId && els.filterServer) {
                    state.serverId = String(inspectBtn.dataset.serverId);
                    els.filterServer.value = state.serverId;
                }
                state.view = 'stream';
                syncUserFilterBar();
                updateViewSwitch();
                fetchActivity(false);
            }
        });

        // Segmented view switcher
        [els.segBtnUsers, els.segBtnStream].forEach(function (btn) {
            btn?.addEventListener('click', function () {
                state.view = this.dataset.view || 'users';
                updateViewSwitch();
            });
        });

        // Shortcut buttons from Tab 1 (Desktop dropdown + Mobile bottom sheet)
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-open-vpn-activity');
            if (!btn) return;
            openActivityForAccount(btn.dataset.username || '', btn.dataset.serverId || '');
        });
        document.getElementById('sheetBtnActivity')?.addEventListener('click', function () {
            if (!activeSheetData || !activeSheetData.username) return;
            bootstrap.Modal.getOrCreateInstance(sheetModalEl).hide();
            openActivityForAccount(activeSheetData.username, activeSheetData.serverId);
        });

        // If URL opened directly on ?tab=activity, fetch lazily on first frame
        syncUserFilterBar();
        if (tabBtn.classList.contains('active')) {
            window.requestAnimationFrame(() => fetchActivity(false));
        }
    })();

    // =========================================================================
    // TAB 1: CROSS-PAGE PERSISTENT BULK SELECT + MOVE / SUSPEND / DELETE MODALS
    // =========================================================================
    (function initBulkMoveVpnAccounts() {
        const STORAGE_KEY = 'admin_vpn_bulk_selection_v1';
        const barEl = document.getElementById('vpnBulkActionBar');
        const countBadge = document.getElementById('vpnBulkCountBadge');
        const breakdownEl = document.getElementById('vpnBulkBreakdownText');
        const mobileHint = document.getElementById('vpnMobileSelectedHint');

        const moveModalEl = document.getElementById('bulkMoveVpnModal');
        const moveFormEl = document.getElementById('bulkMoveVpnForm');
        const targetSelect = document.getElementById('bulkMoveTargetServer');
        const moveHiddenWrap = document.getElementById('bulkMoveHiddenInputs');
        const zcAlert = document.getElementById('bulkMoveZeroConfigAlert');
        const zcText = document.getElementById('bulkMoveZeroConfigText');
        const physAlert = document.getElementById('bulkMovePhysicalAlert');
        const physText = document.getElementById('bulkMovePhysicalText');
        const sameNote = document.getElementById('bulkMoveSameServerNote');
        const delWrap = document.getElementById('bulkMoveDeleteSourceWrap');
        const moveSubmitBtn = document.getElementById('bulkMoveSubmitBtn');

        const suspendModalEl = document.getElementById('bulkSuspendVpnModal');
        const suspendFormEl = document.getElementById('bulkSuspendVpnForm');
        const suspendHiddenWrap = document.getElementById('bulkSuspendHiddenInputs');

        const deleteModalEl = document.getElementById('bulkDeleteVpnModal');
        const deleteFormEl = document.getElementById('bulkDeleteVpnForm');
        const deleteHiddenWrap = document.getElementById('bulkDeleteHiddenInputs');

        if (!barEl || !moveModalEl || !moveFormEl || !targetSelect) return;

        // Persistent selection store (survives Zero-Reload Pagination & page reloads within tab)
        const selectedStore = new Map();

        function loadStore() {
            selectedStore.clear();
            try {
                const raw = sessionStorage.getItem(STORAGE_KEY);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    parsed.forEach((it) => {
                        if (it && it.id) selectedStore.set(String(it.id), it);
                    });
                }
            } catch (e) {}
        }

        function saveStore() {
            try {
                if (selectedStore.size === 0) {
                    sessionStorage.removeItem(STORAGE_KEY);
                } else {
                    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(Array.from(selectedStore.values())));
                }
            } catch (e) {}
        }

        function clearAllSelections() {
            selectedStore.clear();
            saveStore();
            document.querySelectorAll('.vpn-bulk-chk').forEach((chk) => { chk.checked = false; });
            updateBulkBar();
        }

        function adjustBarOffset() {
            barEl.style.bottom = window.innerWidth >= 992 ? '20px' : '82px';
        }
        adjustBarOffset();
        window.addEventListener('resize', adjustBarOffset);

        function readItemFromCheckbox(chk) {
            return {
                id: String(chk.value || ''),
                username: chk.dataset.username || '',
                protocol: String(chk.dataset.protocol || '').toUpperCase(),
                serverId: String(chk.dataset.serverId || ''),
                gatewayRouted: chk.dataset.gatewayRouted === '1',
                gatewayId: String(chk.dataset.gatewayId || ''),
                status: String(chk.dataset.status || ''),
            };
        }

        function getSelectedItems() {
            return Array.from(selectedStore.values());
        }

        function syncVisibleCheckboxesFromStore() {
            document.querySelectorAll('.vpn-bulk-chk').forEach((chk) => {
                const id = String(chk.value || '');
                const inStore = selectedStore.has(id);
                chk.checked = inStore;
                if (inStore) {
                    // Refresh metadata if row exists on current page
                    selectedStore.set(id, readItemFromCheckbox(chk));
                }
            });
            saveStore();
        }

        function syncSelectAllStates() {
            const pageIds = new Set();
            const pageCheckedIds = new Set();
            document.querySelectorAll('.vpn-bulk-chk').forEach((chk) => {
                const id = String(chk.value || '');
                if (!id) return;
                pageIds.add(id);
                if (selectedStore.has(id)) pageCheckedIds.add(id);
            });
            const allChecked = pageIds.size > 0 && pageCheckedIds.size === pageIds.size;
            const indeterminate = pageCheckedIds.size > 0 && pageCheckedIds.size < pageIds.size;
            ['vpnSelectAllDesktop', 'vpnSelectAllMobile'].forEach((elId) => {
                const el = document.getElementById(elId);
                if (!el) return;
                el.checked = allChecked;
                el.indeterminate = indeterminate;
            });
            return { pageIds, pageCheckedCount: pageCheckedIds.size };
        }

        function updateBulkBar() {
            const items = getSelectedItems();
            const total = items.length;
            const { pageCheckedCount } = syncSelectAllStates();

            if (total === 0) {
                barEl.classList.add('d-none');
                if (mobileHint) mobileHint.textContent = '';
                return;
            }

            let gwCount = 0;
            let sshCount = 0;
            let otherCount = 0;
            items.forEach((it) => {
                if (it.protocol === 'SSH') sshCount++;
                else if (it.gatewayRouted) gwCount++;
                else otherCount++;
            });

            const otherPagesCount = Math.max(0, total - pageCheckedCount);
            const parts = [];
            if (gwCount > 0) parts.push(gwCount + ' Gateway');
            if (sshCount > 0) parts.push(sshCount + ' SSH');
            if (otherCount > 0) parts.push(otherCount + ' Standalone');
            if (otherPagesCount > 0) parts.push('+' + otherPagesCount + ' ' + @json(__('di hal. lain')));

            if (countBadge) countBadge.textContent = String(total);
            if (breakdownEl) breakdownEl.textContent = parts.join(' • ');
            if (mobileHint) mobileHint.textContent = total + ' ' + @json(__('dipilih'));
            barEl.classList.remove('d-none');
        }

        function fillHiddenInputs(container, items) {
            if (!container) return;
            container.innerHTML = '';
            items.forEach((it) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'account_ids[]';
                inp.value = it.id;
                container.appendChild(inp);
            });
        }

        function refreshBulkModalBreakdown() {
            const items = getSelectedItems();
            const opt = targetSelect.options[targetSelect.selectedIndex];
            const targetId = String(targetSelect.value || '');
            const targetRelayReady = !!(opt && opt.dataset.relayReady === '1');

            let zcCount = 0;
            let physCount = 0;
            let sshPhysCount = 0;
            let sameCount = 0;

            items.forEach((it) => {
                if (targetId && it.serverId === targetId) {
                    sameCount++;
                    return;
                }
                const targetIsGw = !!(targetId && it.gatewayId && it.gatewayId === targetId);
                const isZc = it.protocol !== 'SSH' && it.gatewayRouted && (targetIsGw || targetRelayReady);
                if (isZc) {
                    zcCount++;
                } else {
                    physCount++;
                    if (it.protocol === 'SSH') sshPhysCount++;
                }
            });

            if (zcAlert && zcText) {
                zcAlert.classList.toggle('d-none', zcCount === 0);
                zcText.textContent = zcCount + ' ' + @json(__('akun Xray Gateway akan dialihkan via Zero-Config (< 1 detik, pelanggan TIDAK perlu ganti config).'));
            }
            if (physAlert && physText) {
                physAlert.classList.toggle('d-none', physCount === 0);
                physText.textContent = physCount + ' ' + @json(__('akun')) + (sshPhysCount > 0 ? (' (' + sshPhysCount + ' SSH)') : '') + ' ' + @json(__('akan dipindahkan secara fisik — pelanggan otomatis menerima detail konfigurasi terbaru via Telegram & Notification Hub.'));
            }
            if (sameNote) {
                sameNote.classList.toggle('d-none', sameCount === 0);
                sameNote.textContent = sameCount + ' ' + @json(__('akun sudah berada di server tujuan dan akan otomatis dilewati.'));
            }
            if (delWrap) {
                delWrap.classList.toggle('d-none', physCount === 0);
            }
            if (moveSubmitBtn) {
                moveSubmitBtn.disabled = !targetId || (zcCount + physCount) === 0;
            }
        }

        document.addEventListener('change', function (e) {
            const target = e.target;
            if (!target) return;

            if (target.id === 'vpnSelectAllDesktop' || target.id === 'vpnSelectAllMobile') {
                const checked = !!target.checked;
                document.querySelectorAll('.vpn-bulk-chk').forEach((chk) => {
                    chk.checked = checked;
                    const item = readItemFromCheckbox(chk);
                    if (!item.id) return;
                    if (checked) selectedStore.set(item.id, item);
                    else selectedStore.delete(item.id);
                });
                saveStore();
                updateBulkBar();
                return;
            }

            if (target.classList && target.classList.contains('vpn-bulk-chk')) {
                const item = readItemFromCheckbox(target);
                const checked = !!target.checked;
                if (item.id) {
                    if (checked) selectedStore.set(item.id, item);
                    else selectedStore.delete(item.id);
                    saveStore();
                }
                // Keep Desktop & Mobile checkboxes for the same account ID in sync
                document.querySelectorAll('.vpn-bulk-chk').forEach((chk) => {
                    if (String(chk.value || '') === item.id) chk.checked = checked;
                });
                updateBulkBar();
            }
        });

        document.getElementById('btnCancelBulkVpn')?.addEventListener('click', clearAllSelections);

        document.getElementById('btnOpenBulkMoveModal')?.addEventListener('click', function () {
            const items = getSelectedItems();
            if (items.length === 0) return;
            fillHiddenInputs(moveHiddenWrap, items);
            const sub = document.getElementById('bulkMoveSubtitle');
            if (sub) sub.textContent = items.length + ' ' + @json(__('akun terpilih siap dipindahkan'));
            moveFormEl.dataset.bgTitle = @json(__('Pindah Massal')) + ' ' + items.length + ' ' + @json(__('Akun VPN'));
            const reasonEl = document.getElementById('bulkMoveReason');
            if (reasonEl) reasonEl.value = '';
            targetSelect.value = '';
            refreshBulkModalBreakdown();
            bootstrap.Modal.getOrCreateInstance(moveModalEl).show();
        });

        document.getElementById('btnOpenBulkSuspendModal')?.addEventListener('click', function () {
            const items = getSelectedItems();
            if (items.length === 0 || !suspendModalEl || !suspendFormEl) return;
            fillHiddenInputs(suspendHiddenWrap, items);
            const alreadySusp = items.filter((it) => it.status === 'suspended').length;
            const sub = document.getElementById('bulkSuspendSubtitle');
            if (sub) sub.textContent = items.length + ' ' + @json(__('akun terpilih'));
            const info = document.getElementById('bulkSuspendInfoText');
            if (info) {
                info.textContent = (alreadySusp > 0)
                    ? (@json(__('Akun aktif akan dikunci Admin (akun Relay dilindungi).')) + ' ' + alreadySusp + ' ' + @json(__('akun sudah berstatus suspend dan akan dilewati.')))
                    : @json(__('Seluruh akun terpilih akan dikunci Admin (pelanggan tidak dapat membuka suspend mandiri). Akun Relay otomatis dilindungi.'));
            }
            suspendFormEl.dataset.bgTitle = @json(__('Suspend Massal')) + ' ' + items.length + ' ' + @json(__('Akun VPN'));
            const reasonEl = document.getElementById('bulkSuspendReason');
            if (reasonEl) reasonEl.value = '';
            bootstrap.Modal.getOrCreateInstance(suspendModalEl).show();
        });

        document.getElementById('btnOpenBulkDeleteModal')?.addEventListener('click', function () {
            const items = getSelectedItems();
            if (items.length === 0 || !deleteModalEl || !deleteFormEl) return;
            fillHiddenInputs(deleteHiddenWrap, items);
            const sub = document.getElementById('bulkDeleteSubtitle');
            if (sub) sub.textContent = items.length + ' ' + @json(__('akun terpilih akan dihapus permanen'));
            const info = document.getElementById('bulkDeleteInfoText');
            if (info) {
                info.textContent = items.length + ' ' + @json(__('akun VPN terpilih akan dihapus permanen dari VPS dan database lokal. Routing Gateway disinkronkan 1 kali otomatis di akhir, dan akun Relay infrastruktur tetap dilindungi.'));
            }
            deleteFormEl.dataset.bgTitle = @json(__('Hapus Massal')) + ' ' + items.length + ' ' + @json(__('Akun VPN'));
            bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
        });

        targetSelect.addEventListener('change', refreshBulkModalBreakdown);

        // Re-hydrate checkboxes cleanly whenever pagination/filter swaps admin-vpn-accounts island
        document.addEventListener('m3:island-updated', function (ev) {
            if (ev?.detail?.name === 'admin-vpn-accounts') {
                syncVisibleCheckboxesFromStore();
                updateBulkBar();
            }
        });

        // Clear persisted selection after any bulk action succeeds
        document.addEventListener('m3:bg-task-result', function (ev) {
            const form = ev?.detail?.form;
            if (!form || !ev?.detail?.ok) return;
            if (form.id === 'bulkMoveVpnForm' || form.id === 'bulkSuspendVpnForm' || form.id === 'bulkDeleteVpnForm') {
                clearAllSelections();
            }
        });

        // Initial hydration on load
        loadStore();
        syncVisibleCheckboxesFromStore();
        updateBulkBar();
    })();

    // =========================================================================
    // MOVE SINGLE VPN ACCOUNT TO ANOTHER SERVER (MODAL + SHEET + ZERO-CONFIG)
    // =========================================================================
    (function initMoveVpnAccountModal() {
        const modalEl = document.getElementById('moveVpnAccountModal');
        const formEl = document.getElementById('moveVpnAccountForm');
        const targetSelect = document.getElementById('moveVpnTargetServer');
        const zcBadge = document.getElementById('moveVpnZeroConfigBadge');
        const delSourceWrap = document.getElementById('moveVpnDeleteSourceWrap');
        const stdInfo = document.getElementById('moveVpnStandardInfo');
        const notifyLabel = document.getElementById('moveVpnNotifyLabel');
        if (!modalEl || !formEl || !targetSelect) return;

        let currentMoveData = null;

        function refreshZeroConfigHint() {
            const opt = targetSelect.options[targetSelect.selectedIndex];
            const isGatewayAcc = !!(currentMoveData && currentMoveData.gatewayRouted && String(currentMoveData.protocol || '').toUpperCase() !== 'SSH');
            const targetIsGateway = !!(opt && currentMoveData && currentMoveData.gatewayId && String(opt.value) === String(currentMoveData.gatewayId));
            const targetRelayReady = !!(opt && opt.dataset.relayReady === '1');
            const isZeroConfig = isGatewayAcc && (targetIsGateway || targetRelayReady);

            if (zcBadge) zcBadge.classList.toggle('d-none', !isZeroConfig);
            if (delSourceWrap) delSourceWrap.classList.toggle('d-none', isZeroConfig);
            if (stdInfo) stdInfo.classList.toggle('d-none', isZeroConfig);
            if (notifyLabel) {
                notifyLabel.textContent = isZeroConfig
                    ? @json(__('Beritahu pelanggan via Notification Hub & Telegram (info Zero-Config — tidak perlu ganti config)'))
                    : @json(__('Beritahu pelanggan via Notification Hub & Telegram (info konfigurasi baru)'));
            }
        }

        targetSelect.addEventListener('change', refreshZeroConfigHint);

        function openMoveModal(data) {
            if (!data || !data.action) return;
            currentMoveData = data;
            formEl.action = data.action;
            formEl.dataset.bgTitle = @json(__('Pindah Server')) + ' ' + (data.username || '');
            document.getElementById('moveVpnSub').textContent = (data.username || '-') + ' • ' + (data.protocol || '');
            document.getElementById('moveVpnSourceServer').textContent = data.server || '-';
            document.getElementById('moveVpnOwnerName').textContent = data.ownerName || '-';
            document.getElementById('moveVpnExpiry').textContent = data.expiredLabel || '-';
            const reasonEl = document.getElementById('moveVpnReason');
            if (reasonEl) reasonEl.value = '';

            let firstValid = '';
            Array.from(targetSelect.options).forEach(function (opt) {
                if (!opt.value) return;
                const isSame = data.serverId && String(opt.value) === String(data.serverId);
                opt.disabled = isSame;
                opt.hidden = isSame;
                if (!isSame && !firstValid) firstValid = opt.value;
            });
            targetSelect.value = firstValid;
            refreshZeroConfigHint();

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-open-move-vpn-server');
            if (!btn) return;
            openMoveModal({
                action: btn.dataset.action || '',
                username: btn.dataset.username || '',
                protocol: btn.dataset.protocol || '',
                server: btn.dataset.server || '',
                serverId: btn.dataset.serverId || '',
                gatewayRouted: btn.dataset.gatewayRouted === '1',
                gatewayId: btn.dataset.gatewayId || '',
                ownerName: btn.dataset.ownerName || '-',
                expiredLabel: btn.dataset.expiredLabel || '-',
            });
        });

        document.getElementById('sheetBtnMoveServer')?.addEventListener('click', function () {
            if (!activeSheetData || !activeSheetData.moveUrl) return;
            bootstrap.Modal.getOrCreateInstance(sheetModalEl).hide();
            openMoveModal({
                action: activeSheetData.moveUrl,
                username: activeSheetData.username,
                protocol: activeSheetData.protocol,
                server: activeSheetData.server,
                serverId: activeSheetData.serverId,
                gatewayRouted: !!activeSheetData.gatewayRouted,
                gatewayId: activeSheetData.gatewayId || '',
                ownerName: activeSheetData.ownerName,
                expiredLabel: activeSheetData.expiredLabel,
            });
        });
    })();

    // =========================================================================
    // UNIFIED GATEWAY RELAY CONFIG MODAL + LIVE STATUS & SYNC ACTIONS
    // =========================================================================
    (function initUnifiedGatewayControls() {
        const relayModalEl = document.getElementById('relayConfigModal');
        const relayForm = document.getElementById('relayConfigForm');
        const roleSelect = document.getElementById('relayRoleSelect');
        const outboundWrap = document.getElementById('relayOutboundFields');

        function toggleOutboundFields() {
            if (!roleSelect || !outboundWrap) return;
            const role = roleSelect.value;
            const needsRelay = role === 'exit_node' || role === 'gateway_standby';
            outboundWrap.classList.toggle('d-none', !needsRelay);
        }

        roleSelect?.addEventListener('change', toggleOutboundFields);

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-open-relay-config');
            if (!btn || !relayModalEl || !relayForm) return;
            relayForm.action = btn.dataset.action || '';
            document.getElementById('relayModalSub').textContent = (btn.dataset.name || '-') + ' (' + (btn.dataset.code || '-') + ')';
            if (roleSelect) roleSelect.value = btn.dataset.role || 'standalone';
            document.getElementById('relayTagInput').value = btn.dataset.tag || '';
            document.getElementById('relayProtoSelect').value = btn.dataset.protocol || 'vless';
            document.getElementById('relayHostInput').value = btn.dataset.host || '';
            document.getElementById('relayPortInput').value = btn.dataset.port || '443';
            document.getElementById('relayNetSelect').value = btn.dataset.network || 'ws';
            document.getElementById('relayPathInput').value = btn.dataset.path || '';
            document.getElementById('relaySniInput').value = btn.dataset.sni || '';
            document.getElementById('relayUuidInput').value = '';
            document.getElementById('relayAllowInsecureInput').checked = btn.dataset.allowInsecure === '1';
            document.getElementById('relayUuidSavedBadge')?.classList.toggle('d-none', btn.dataset.hasUuid !== '1');
            toggleOutboundFields();
            bootstrap.Modal.getOrCreateInstance(relayModalEl).show();
        });

        const statusBox = document.getElementById('gatewayLiveStatusBox');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        function renderStatusMessage(ok, htmlContent) {
            if (!statusBox) return;
            statusBox.classList.remove('d-none', 'border-success', 'border-danger');
            statusBox.classList.add(ok ? 'border-success' : 'border-danger');
            statusBox.innerHTML = htmlContent;
        }

        document.getElementById('btnCheckGatewayStatus')?.addEventListener('click', async function () {
            const btn = this;
            const url = btn.dataset.url;
            if (!url) return;
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>' + @json(__('Memeriksa...'));
            try {
                const resp = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await resp.json();
                if (!resp.ok || !json.success) {
                    renderStatusMessage(false, '<div class="text-danger fw-semibold"><i class="fas fa-circle-exclamation me-1"></i>' + (json.message || @json(__('Gagal memeriksa status Gateway.'))) + '</div>');
                    return;
                }
                const d = json.data || {};
                const obs = Array.isArray(d.outbounds) ? d.outbounds : [];
                const rts = Array.isArray(d.routes) ? d.routes : [];
                let html = '<div class="fw-bold text-success mb-1.5"><i class="fas fa-circle-check me-1"></i>Gateway: ' + (d.gateway_name || '-') + ' (' + (d.unified_domain || '-') + ') &bull; ' + (d.total_routed_users || 0) + ' ' + @json(__('user ter-route')) + '</div>';
                if (obs.length === 0) {
                    html += '<div class="text-muted">' + @json(__('Belum ada outbound relay aktif di Xray Gateway. Atur Exit Node lalu klik Sync Routing Gateway.')) + '</div>';
                } else {
                    html += '<div class="d-flex flex-wrap gap-1.5">';
                    obs.forEach(function (o) {
                        const rMatch = rts.find(r => r.outbound_tag === o.tag);
                        const uCnt = rMatch ? (rMatch.users_count || 0) : 0;
                        const uList = rMatch && Array.isArray(rMatch.users) && rMatch.users.length
                            ? (': ' + rMatch.users.slice(0, 5).join(', ') + (rMatch.users.length > 5 ? ' +' + (rMatch.users.length - 5) : ''))
                            : '';
                        const badgeCls = o.reachable ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
                        const lat = o.reachable && o.latency_ms !== null ? (o.latency_ms + ' ms') : 'Unreachable';
                        html += '<span class="badge ' + badgeCls + ' rounded-pill px-2.5 py-1.5">' + o.tag + ' (' + o.host + ') &bull; ' + lat + ' &bull; ' + uCnt + ' user' + uList + '</span>';
                    });
                    html += '</div>';
                }
                renderStatusMessage(true, html);
            } catch (err) {
                renderStatusMessage(false, '<div class="text-danger">' + (err.message || 'Network error') + '</div>');
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        });

        document.getElementById('btnSyncGatewayRoutes')?.addEventListener('click', async function () {
            const btn = this;
            const url = btn.dataset.url;
            if (!url) return;
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>' + @json(__('Menyinkronkan...'));
            try {
                const resp = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                const json = await resp.json();
                renderStatusMessage(!!json.success, '<div class="' + (json.success ? 'text-success' : 'text-danger') + ' fw-semibold"><i class="fas ' + (json.success ? 'fa-circle-check' : 'fa-circle-exclamation') + ' me-1"></i>' + (json.message || 'OK') + '</div>');
            } catch (err) {
                renderStatusMessage(false, '<div class="text-danger">' + (err.message || 'Network error') + '</div>');
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        });
    })();

    // =========================================================================
    // TEMPLATE SNI / BUG HOST CRUD MODAL + LIVE ROUTING PREVIEW
    // =========================================================================
    (function initSniPresetCrudModal() {
        const modalEl = document.getElementById('sniPresetModal');
        const formEl = document.getElementById('sniPresetForm');
        if (!modalEl || !formEl) return;

        const storeUrl = @json(route('admin.vpn-accounts.sni-presets.store'));
        const titleEl = document.getElementById('sniPresetModalTitle');
        const submitLbl = document.getElementById('sniPresetSubmitLabel');
        const methodEl = document.getElementById('sniPresetMethod');
        const nameEl = document.getElementById('sniPresetName');
        const tagEl = document.getElementById('sniPresetTag');
        const typeEl = document.getElementById('sniPresetType');
        const hostEl = document.getElementById('sniPresetHost');
        const descEl = document.getElementById('sniPresetDesc');
        const sortEl = document.getElementById('sniPresetSort');
        const activeEl = document.getElementById('sniPresetActive');
        const customFieldsWrap = document.getElementById('sniPresetCustomFields');
        const activeWrap = document.getElementById('sniPresetActiveWrap');
        const prevAddr = document.getElementById('sniPrevAddr');
        const prevSni = document.getElementById('sniPrevSni');
        const prevRemark = document.getElementById('sniPrevRemark');

        let isSystemEditing = false;

        function updatePreview() {
            const sampleDomain = 'server.belajaridn.id';
            const cleanHost = (hostEl?.value || '').trim().toLowerCase().replace(/^https?:\/\//i, '').split('/')[0].replace(/\.+$/, '');
            const tag = (tagEl?.value || '').trim() || (nameEl?.value || '').trim().slice(0, 20);
            const mode = isSystemEditing ? 'default' : (typeEl?.value || 'wildcard');

            if (mode === 'default' || !cleanHost) {
                if (prevAddr) prevAddr.textContent = sampleDomain;
                if (prevSni) prevSni.textContent = sampleDomain;
                if (prevRemark) prevRemark.textContent = 'username';
            } else if (mode === 'wildcard') {
                if (prevAddr) prevAddr.textContent = cleanHost;
                if (prevSni) prevSni.textContent = cleanHost + '.' + sampleDomain;
                if (prevRemark) prevRemark.textContent = 'username' + (tag ? ' (' + tag + ')' : '');
            } else {
                if (prevAddr) prevAddr.textContent = sampleDomain;
                if (prevSni) prevSni.textContent = cleanHost;
                if (prevRemark) prevRemark.textContent = 'username' + (tag ? ' (' + tag + ')' : '');
            }
        }

        [nameEl, tagEl, typeEl, hostEl].forEach(function (el) {
            el?.addEventListener('input', updatePreview);
            el?.addEventListener('change', updatePreview);
        });

        document.getElementById('btnOpenCreateSniPreset')?.addEventListener('click', function () {
            isSystemEditing = false;
            formEl.action = storeUrl;
            methodEl.value = 'POST';
            titleEl.textContent = @json(__('Tambah Template SNI'));
            submitLbl.textContent = @json(__('Simpan Template'));
            nameEl.value = '';
            tagEl.value = '';
            typeEl.value = 'wildcard';
            hostEl.value = '';
            hostEl.required = true;
            descEl.value = '';
            sortEl.value = '70';
            activeEl.checked = true;
            customFieldsWrap?.classList.remove('d-none');
            activeWrap?.classList.remove('d-none');
            updatePreview();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-open-edit-sni-preset');
            if (!btn) return;
            isSystemEditing = btn.dataset.isSystem === '1';
            formEl.action = btn.dataset.action || storeUrl;
            methodEl.value = 'PUT';
            titleEl.textContent = @json(__('Edit Template SNI'));
            submitLbl.textContent = @json(__('Simpan Perubahan'));
            nameEl.value = btn.dataset.name || '';
            tagEl.value = btn.dataset.tag || '';
            typeEl.value = btn.dataset.type === 'sni_only' ? 'sni_only' : 'wildcard';
            hostEl.value = btn.dataset.host || '';
            hostEl.required = !isSystemEditing;
            descEl.value = btn.dataset.description || '';
            sortEl.value = btn.dataset.sortOrder || '10';
            activeEl.checked = btn.dataset.isActive === '1';
            customFieldsWrap?.classList.toggle('d-none', isSystemEditing);
            activeWrap?.classList.toggle('d-none', isSystemEditing);
            updatePreview();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
});
</script>
@endpush
@endsection
