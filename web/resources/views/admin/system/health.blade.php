@extends('layouts.app')

@section('title', __('Pusat Kesehatan Sistem & Kontrol VPS'))
@section('page_subtitle', __('Diagnostik infrastruktur, kontrol layanan VPS, pemeliharaan scheduler, pembaruan GitHub & log real-time'))

@push('styles')
<style>
    .sys-card {
        background: var(--surface-container-lowest, #ffffff);
        border: 1px solid var(--outline-variant, #cac4d0) !important;
        border-radius: 20px !important;
        box-shadow: none !important;
    }
    .sys-sub-surface {
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0) !important;
    }
    .sys-kpi-value {
        font-variant-numeric: tabular-nums;
        font-size: clamp(0.95rem, 2.2vw, 1.18rem);
        line-height: 1.25;
        letter-spacing: -0.01em;
    }
    .sys-tabular {
        font-variant-numeric: tabular-nums;
    }
    .sys-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.96rem;
    }
    .sys-hub-tabs-wrap {
        position: relative;
    }
    .sys-hub-tabs-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 2px;
        scroll-behavior: smooth;
    }
    .sys-hub-tabs-scroll::-webkit-scrollbar {
        display: none;
    }
    .sys-hub-tabbar {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        padding: 5px;
        border-radius: 9999px;
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0);
        min-width: max-content;
    }
    .sys-hub-tabbar .nav-link {
        border: none !important;
        border-radius: 9999px !important;
        padding: 9px 15px;
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--on-surface-variant, #49454f);
        background: transparent;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        white-space: nowrap;
        min-height: 38px;
        transition: background-color 0.18s ease, color 0.18s ease, transform 0.14s ease;
    }
    .sys-hub-tabbar .nav-link:hover:not(.active) {
        background: var(--surface-container-high, #e6e0e9);
        color: var(--on-surface, #1d1b20);
    }
    .sys-hub-tabbar .nav-link.active {
        background: var(--primary) !important;
        color: var(--on-primary, #ffffff) !important;
    }
    .sys-hub-tabbar .nav-link.active .sys-tab-badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
    }
    .sys-tab-badge {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 9999px;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .sys-cmd-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 12px;
        background: var(--surface-container-high, #e6e0e9);
        border: 1px solid var(--outline-variant, #cac4d0);
        max-width: 100%;
    }
    .sys-cmd-box code {
        font-size: 0.75rem;
        color: var(--on-surface, #1d1b20);
        overflow-x: auto;
        white-space: nowrap;
        flex: 1 1 auto;
        min-width: 0;
        scrollbar-width: none;
    }
    .sys-cmd-box code::-webkit-scrollbar {
        display: none;
    }
    .sys-terminal {
        background: #14161c;
        color: #e6edf3;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }
    .sys-terminal pre {
        font-size: 0.76rem;
        line-height: 1.5;
        max-height: 440px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-word;
        color: #e6edf3;
    }
    .sys-service-mobile-card {
        background: var(--surface-container-low, #f3edf7);
        border: 1px solid var(--outline-variant, #cac4d0);
        border-radius: 16px;
        padding: 12px;
    }
    .sys-service-mobile-actions {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }
    .sys-service-mobile-actions .btn {
        min-height: 38px;
        font-size: 0.76rem;
        padding: 6px 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }
    .sys-pass-wrap {
        position: relative;
    }
    .sys-pass-wrap .form-control {
        padding-right: 40px;
    }
    .sys-pass-toggle {
        position: absolute;
        top: 50%;
        right: 6px;
        transform: translateY(-50%);
        width: 30px;
        height: 30px;
        border: none;
        background: transparent;
        color: var(--on-surface-variant, #49454f);
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .sys-pass-toggle:hover {
        background: var(--surface-container-high, #e6e0e9);
        color: var(--on-surface, #1d1b20);
    }
    .sys-auto-pulse {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
        display: inline-block;
        animation: sysPulseDot 1.3s ease-in-out infinite;
    }
    @keyframes sysPulseDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.35; transform: scale(0.75); }
    }
    @media (max-width: 767.98px) {
        .sys-card .card-body {
            padding: 1rem !important;
        }
        .sys-kpi-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            font-size: 0.84rem;
        }
        .sys-hub-tabs-wrap::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 2px;
            width: 28px;
            pointer-events: none;
            background: linear-gradient(90deg, transparent, var(--surface, #fef7ff));
        }
        .sys-hub-tabbar .nav-link {
            padding: 8px 13px;
            font-size: 0.8rem;
        }
        .sys-header-actions {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px !important;
            width: 100%;
        }
        .sys-header-actions > form {
            grid-column: 1 / -1;
        }
        .sys-header-actions .btn {
            width: 100%;
            min-height: 38px;
            justify-content: center;
        }
        .sys-terminal pre {
            font-size: 0.71rem;
            max-height: 55vh;
        }
    }
</style>
@endpush

@section('content')
@php
    $pendingIssuesCount = $metrics['expired_stuck_orders'] + $metrics['paid_stuck_orders'] + $metrics['failed_jobs'];
    $activeServicesCount = collect($services)->where('state', 'active')->count();
@endphp

{{-- Header Komando Pusat Kesehatan & Kontrol VPS --}}
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h4 class="fw-bold mb-0 text-body">
                <i class="fas fa-heart-pulse text-primary me-1.5"></i>{{ __('Pusat Kesehatan Sistem') }}
            </h4>
            <span class="d-inline-flex align-items-center gap-1.5 flex-wrap" data-m3-island="sys-health-header-badges">
                <span class="badge bg-{{ $healthBadgeColor }}-subtle text-{{ $healthBadgeColor }} rounded-pill px-2.5 py-1.5 fw-bold sys-tabular">
                    <i class="fas fa-circle me-1" style="font-size: 0.48rem; vertical-align: middle;"></i>{{ $healthStatus }} ({{ $healthScore }}/100)
                </span>
                <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold {{ $bridgeStatus['available'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                    <i class="fas fa-server me-1"></i>{{ $bridgeStatus['available'] ? __('VPS Bridge Aktif') : ($bridgeStatus['is_linux'] ? __('Mode Laravel') : __('Lokal')) }}
                </span>
            </span>
            <button type="button"
                    id="sysHealthHydratePill"
                    class="m3-sync-pill {{ ($heavyDeferred ?? false) ? 'is-loading' : 'is-synced' }}"
                    title="{{ __('Klik untuk memindai ulang telemetri disk, layanan systemd & Git secara live') }}">
                <span class="m3-inline-spinner is-xs {{ ($heavyDeferred ?? false) ? '' : 'd-none' }}" id="sysHealthHydrateSpinner" aria-hidden="true"></span>
                <i class="fas fa-check-circle {{ ($heavyDeferred ?? false) ? 'd-none' : '' }}" id="sysHealthHydrateIcon" aria-hidden="true"></i>
                <span id="sysHealthHydrateText">{{ ($heavyDeferred ?? false) ? __('Memuat telemetri VPS...') : __('Live') }}</span>
            </button>
        </div>
        <small class="text-secondary d-block">{{ __('Diagnostik infrastruktur server, kontrol layanan Panel Jualan VPS, pemeliharaan scheduler, pembaruan GitHub, dan log real-time.') }}</small>
    </div>

    <div class="d-flex flex-wrap gap-2 sys-header-actions">
        <button type="button" id="btnPingTelegram" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1.5">
            <i class="fab fa-telegram"></i><span>{{ __('Ping Telegram') }}</span>
        </button>
        <button type="button" id="btnPingVpn" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1.5">
            <i class="fas fa-network-wired"></i><span>{{ __('Ping VPN') }}</span>
        </button>
        <form action="{{ route('admin.system.health.flush-cache') }}"
              method="POST"
              class="m-0"
              data-m3-soft-form="true"
              data-m3-soft-title="{{ __('Segarkan Cache') }}">
            @csrf
            <input type="hidden" name="active_tab" id="headerFlushActiveTab" value="{{ $activeTab }}">
            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1.5">
                <i class="fas fa-rotate"></i><span>{{ __('Segarkan Cache') }}</span>
            </button>
        </form>
    </div>
</div>

{{-- 4 Kartu KPI Global Infrastruktur (Granular Island) --}}
<div class="row g-2.5 g-md-3 mb-4" data-m3-island="sys-health-kpis">
    <div class="col-6 col-xl-3">
        <div class="card sys-card h-100">
            <div class="card-body p-3 p-md-3.5 d-flex align-items-start align-items-md-center justify-content-between gap-2">
                <div class="overflow-hidden min-w-0">
                    <div class="d-flex align-items-center gap-1.5 mb-1">
                        <small class="text-secondary fw-semibold text-truncate">{{ __('Server & Memori') }}</small>
                    </div>
                    <div class="fw-bold text-body sys-kpi-value text-truncate">
                        @if($serverTelemetry['is_linux'])
                            {{ $serverTelemetry['ram_percent'] }}% RAM
                        @else
                            PHP {{ $metrics['php_version'] }}
                        @endif
                    </div>
                    <small class="text-muted text-truncate d-block mt-0.5 sys-tabular" style="font-size: 0.72rem;">
                        @if($serverTelemetry['is_linux'])
                            Load: {{ $serverTelemetry['load_label'] }} · Up: {{ $serverTelemetry['uptime_label'] }}
                        @else
                            Laravel {{ $metrics['laravel_version'] }} · {{ $serverTelemetry['php_memory_usage'] }}
                        @endif
                    </small>
                </div>
                <div class="sys-kpi-icon bg-primary-subtle text-primary">
                    <i class="fas fa-microchip"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card sys-card h-100">
            <div class="card-body p-3 p-md-3.5 d-flex align-items-start align-items-md-center justify-content-between gap-2">
                <div class="overflow-hidden min-w-0">
                    <div class="d-flex align-items-center gap-1.5 mb-1 flex-wrap">
                        <small class="text-secondary fw-semibold">{{ __('Database') }}</small>
                        <span class="badge rounded-pill {{ $metrics['db_connected'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}" style="font-size: 0.64rem;">
                            {{ $metrics['db_connected'] ? __('Online') : __('Offline') }}
                        </span>
                    </div>
                    <div class="fw-bold text-body sys-kpi-value text-truncate">{{ strtoupper($metrics['db_driver']) }} · {{ $metrics['db_latency_ms'] }} ms</div>
                    <small class="text-muted text-truncate d-block mt-0.5 sys-tabular" style="font-size: 0.72rem;">{{ $metrics['db_size_label'] }} · {{ $metrics['db_table_count'] }} {{ __('tabel') }}</small>
                </div>
                <div class="sys-kpi-icon bg-info-subtle text-info">
                    <i class="fas fa-database"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card sys-card h-100">
            <div class="card-body p-3 p-md-3.5 d-flex align-items-start align-items-md-center justify-content-between gap-2">
                <div class="overflow-hidden min-w-0">
                    <div class="d-flex align-items-center gap-1.5 mb-1 flex-wrap">
                        <small class="text-secondary fw-semibold">{{ __('Disk') }}</small>
                        <span class="badge rounded-pill sys-tabular {{ $metrics['disk_used_percent'] < 85 ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger' }}" style="font-size: 0.64rem;">
                            {{ $metrics['disk_used_percent'] }}%
                        </span>
                    </div>
                    <div class="fw-bold text-body sys-kpi-value text-truncate">{{ $metrics['disk_free_label'] }} {{ __('sisa') }}</div>
                    <small class="text-muted text-truncate d-block mt-0.5 sys-tabular" style="font-size: 0.72rem;">{{ __('Log') }}: {{ $metrics['log_size_label'] }}</small>
                </div>
                <div class="sys-kpi-icon {{ $metrics['disk_used_percent'] >= 85 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                    <i class="fas fa-hard-drive"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card sys-card h-100">
            <div class="card-body p-3 p-md-3.5 d-flex align-items-start align-items-md-center justify-content-between gap-2">
                <div class="overflow-hidden min-w-0">
                    <div class="d-flex align-items-center gap-1.5 mb-1 flex-wrap">
                        <small class="text-secondary fw-semibold">{{ __('Scheduler') }}</small>
                        <span class="badge rounded-pill {{ $pendingIssuesCount === 0 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}" style="font-size: 0.64rem;">
                            {{ $pendingIssuesCount === 0 ? __('Sehat') : __('Perlu Aksi') }}
                        </span>
                    </div>
                    <div class="fw-bold text-body sys-kpi-value text-truncate">{{ $metrics['expired_stuck_orders'] }} {{ __('expired') }}</div>
                    <small class="text-muted text-truncate d-block mt-0.5 sys-tabular" style="font-size: 0.72rem;">{{ $metrics['ready_held_funds'] }} {{ __('held') }} · {{ $metrics['paid_stuck_orders'] }} {{ __('tertahan') }}</small>
                </div>
                <div class="sys-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fas fa-list-check"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Navigasi 5 Tab Fokus (Material You Pill Bar — Persistent outside islands) --}}
<div class="sys-hub-tabs-wrap mb-4">
    <div class="sys-hub-tabs-scroll" id="sysHubTabsScroll">
        <ul class="nav sys-hub-tabbar" id="systemHealthTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'ringkasan' ? 'active' : '' }}"
                        id="sys-tab-ringkasan"
                        data-bs-toggle="tab"
                        data-bs-target="#sys-pane-ringkasan"
                        data-tab-slug="ringkasan"
                        type="button"
                        role="tab"
                        aria-controls="sys-pane-ringkasan"
                        aria-selected="{{ $activeTab === 'ringkasan' ? 'true' : 'false' }}">
                    <i class="fas fa-stethoscope"></i>
                    <span>{{ __('Ringkasan & Diagnostik') }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'layanan' ? 'active' : '' }}"
                        id="sys-tab-layanan"
                        data-bs-toggle="tab"
                        data-bs-target="#sys-pane-layanan"
                        data-tab-slug="layanan"
                        type="button"
                        role="tab"
                        aria-controls="sys-pane-layanan"
                        aria-selected="{{ $activeTab === 'layanan' ? 'true' : 'false' }}">
                    <i class="fas fa-gears"></i>
                    <span>{{ __('Layanan VPS & Bot') }}</span>
                    <span data-m3-island="sys-health-badge-services">
                        @if($activeServicesCount > 0)
                            <span class="sys-tab-badge bg-success-subtle text-success">{{ $activeServicesCount }}/{{ count($services) }}</span>
                        @endif
                    </span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'pemeliharaan' ? 'active' : '' }}"
                        id="sys-tab-pemeliharaan"
                        data-bs-toggle="tab"
                        data-bs-target="#sys-pane-pemeliharaan"
                        data-tab-slug="pemeliharaan"
                        type="button"
                        role="tab"
                        aria-controls="sys-pane-pemeliharaan"
                        aria-selected="{{ $activeTab === 'pemeliharaan' ? 'true' : 'false' }}">
                    <i class="fas fa-screwdriver-wrench"></i>
                    <span>{{ __('Pemeliharaan & Disk') }}</span>
                    <span data-m3-island="sys-health-badge-issues">
                        @if($pendingIssuesCount > 0)
                            <span class="sys-tab-badge bg-warning text-dark">{{ $pendingIssuesCount }}</span>
                        @endif
                    </span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'pembaruan' ? 'active' : '' }}"
                        id="sys-tab-pembaruan"
                        data-bs-toggle="tab"
                        data-bs-target="#sys-pane-pembaruan"
                        data-tab-slug="pembaruan"
                        type="button"
                        role="tab"
                        aria-controls="sys-pane-pembaruan"
                        aria-selected="{{ $activeTab === 'pembaruan' ? 'true' : 'false' }}">
                    <i class="fab fa-github"></i>
                    <span>{{ __('Update & Konfigurasi') }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'log' ? 'active' : '' }}"
                        id="sys-tab-log"
                        data-bs-toggle="tab"
                        data-bs-target="#sys-pane-log"
                        data-tab-slug="log"
                        type="button"
                        role="tab"
                        aria-controls="sys-pane-log"
                        aria-selected="{{ $activeTab === 'log' ? 'true' : 'false' }}">
                    <i class="fas fa-file-lines"></i>
                    <span>{{ __('Log Real-Time') }}</span>
                </button>
            </li>
        </ul>
    </div>
</div>

{{-- Konten 5 Tab (Granular Islands per Section) --}}
<div class="tab-content" id="systemHealthTabsContent">
    <div class="tab-pane fade {{ $activeTab === 'ringkasan' ? 'show active' : '' }}" id="sys-pane-ringkasan" role="tabpanel" aria-labelledby="sys-tab-ringkasan" tabindex="0">
        <div data-m3-island="sys-health-overview">
            @include('admin.system.partials.tab-overview')
        </div>
    </div>
    <div class="tab-pane fade {{ $activeTab === 'layanan' ? 'show active' : '' }}" id="sys-pane-layanan" role="tabpanel" aria-labelledby="sys-tab-layanan" tabindex="0">
        <div data-m3-island="sys-health-services">
            @include('admin.system.partials.tab-services')
        </div>
    </div>
    <div class="tab-pane fade {{ $activeTab === 'pemeliharaan' ? 'show active' : '' }}" id="sys-pane-pemeliharaan" role="tabpanel" aria-labelledby="sys-tab-pemeliharaan" tabindex="0">
        @include('admin.system.partials.tab-maintenance')
    </div>
    <div class="tab-pane fade {{ $activeTab === 'pembaruan' ? 'show active' : '' }}" id="sys-pane-pembaruan" role="tabpanel" aria-labelledby="sys-tab-pembaruan" tabindex="0">
        @include('admin.system.partials.tab-updates-config')
    </div>
    <div class="tab-pane fade {{ $activeTab === 'log' ? 'show active' : '' }}" id="sys-pane-log" role="tabpanel" aria-labelledby="sys-tab-log" tabindex="0">
        @include('admin.system.partials.tab-logs')
    </div>
</div>
@endsection

@push('scripts')
<script>
function switchHealthTab(slug) {
    const btn = document.getElementById('sys-tab-' + slug);
    if (btn && typeof bootstrap !== 'undefined') {
        bootstrap.Tab.getOrCreateInstance(btn).show();
        btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }
}

function showSysToast(opts) {
    if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
        return window.M3TaskHub.showToast(opts);
    }
    return null;
}

function copyTextValue(elId, btnEl) {
    const el = document.getElementById(elId);
    if (!el) return;
    const text = (el.value !== undefined && el.tagName === 'TEXTAREA') ? el.value.trim() : el.textContent.trim();
    if (!text) {
        showSysToast({
            key: 'sys_copy',
            type: 'warning',
            title: @json(__('Tidak Ada Teks')),
            message: @json(__('Konten masih kosong untuk disalin.')),
            duration: 2400,
        });
        return;
    }

    const done = () => {
        if (btnEl) {
            const orig = btnEl.dataset.origHtml || btnEl.innerHTML;
            btnEl.dataset.origHtml = orig;
            btnEl.innerHTML = '<i class="fas fa-check"></i><span>{{ __("Disalin") }}</span>';
            clearTimeout(btnEl._copyTimer);
            btnEl._copyTimer = setTimeout(() => { btnEl.innerHTML = orig; }, 1600);
        }
        showSysToast({
            key: 'sys_copy',
            type: 'success',
            title: @json(__('Tersalin')),
            message: @json(__('Teks berhasil disalin ke clipboard.')),
            duration: 2200,
        });
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
    } else {
        fallbackCopy(text, done);
    }
}

function fallbackCopy(text, onDone) {
    try {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
        if (typeof onDone === 'function') onDone();
    } catch (e) {}
}

function syncGlobalMaintenanceBanner(isActive) {
    const existing = document.querySelector('.m3-top-status-banner');
    if (isActive) {
        if (!existing) {
            const banner = document.createElement('div');
            banner.className = 'm3-top-status-banner bg-danger text-white py-1 px-4 d-flex justify-content-between align-items-center position-fixed w-100 shadow-sm';
            banner.style.cssText = 'z-index: 1045; top: 0; left: 0; font-size: 0.85rem; height: 38px;';
            banner.innerHTML = `
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span class="text-truncate"><strong>{{ __('MODE MAINTENANCE AKTIF:') }}</strong> {{ __('Pengguna non-admin diblokir dari login dan akses web.') }}</span>
                </div>
                <a href="{{ route('admin.settings.index') }}#maintenance" class="btn btn-xs btn-light text-danger rounded-pill px-3 py-0 fw-bold flex-shrink-0" style="font-size: 0.75rem; line-height: 1.6;">
                    <i class="fas fa-cog me-1"></i> {{ __('Kelola Maintenance') }}
                </a>
            `;
            document.body.prepend(banner);
        }
        document.documentElement.style.setProperty('--banner-height', '38px');
    } else {
        if (existing) existing.remove();
        document.documentElement.style.setProperty('--banner-height', '0px');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let opsPollTimer = null;
    let opsTransientErrors = 0;
    let rawLogCache = document.getElementById('systemLogViewer')?.textContent || '';
    let logAutoRefreshTimer = null;
    let logAutoRefreshActive = false;

    // Auto-scroll active pill tab into view on load (mobile ergonomics)
    const initialActiveTab = document.querySelector('#systemHealthTabs .nav-link.active');
    if (initialActiveTab && window.innerWidth < 992) {
        setTimeout(() => {
            initialActiveTab.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }, 120);
    }

    // URL ?tab= synchronization + active pill auto-center
    document.querySelectorAll('#systemHealthTabs button[data-bs-toggle="tab"]').forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', function (event) {
            const slug = event.target.getAttribute('data-tab-slug');
            if (!slug) return;
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', slug);
                window.history.replaceState(null, '', url.toString());
            } catch (e) {}
            const headerTab = document.getElementById('headerFlushActiveTab');
            if (headerTab) headerTab.value = slug;
            event.target.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        });
    });

    // Unified M3 Toast Morphing Diagnostics (Ping Telegram & Ping VPN — zero layout shift)
    function runDiagPing(btnEl, toastKey, title, url, loadingText) {
        if (!btnEl || btnEl.disabled) return;
        const origHtml = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i><span>{{ __("Menguji...") }}</span>';

        showSysToast({
            key: toastKey,
            type: 'running',
            title: title,
            message: loadingText,
            duration: 12000,
        });

        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            }
        })
        .then(r => r.json().catch(() => ({ ok: false, message: @json(__('Respons server tidak valid.')) })))
        .then(data => {
            showSysToast({
                key: toastKey,
                type: data.ok ? 'success' : 'error',
                title: title,
                message: data.message || (data.ok ? @json(__('Koneksi berhasil.')) : @json(__('Koneksi gagal.'))),
                duration: data.ok ? 4200 : 5600,
            });
        })
        .catch(() => {
            showSysToast({
                key: toastKey,
                type: 'error',
                title: title,
                message: @json(__('Gagal menjangkau endpoint diagnostik server.')),
                duration: 5200,
            });
        })
        .finally(() => {
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
        });
    }

    // Ops Task Console Live Poller (resilient against transient 502 during PHP-FPM/Nginx restart)
    function updateOpsBadge(statusText) {
        const opsBadge = document.getElementById('opsTaskStatusBadge');
        if (!opsBadge) return;
        const st = String(statusText || 'idle').toLowerCase();
        opsBadge.innerHTML = st === 'running'
            ? '<span class="sys-auto-pulse me-1"></span>RUNNING'
            : st.toUpperCase();
        opsBadge.className = 'badge rounded-pill ' + (
            st === 'running' ? 'bg-warning text-dark' :
            (st === 'done' || st === 'checked') ? 'bg-success' :
            (st === 'failed' || st === 'error') ? 'bg-danger' : 'bg-secondary'
        );
    }

    function refreshTaskStatus(manualTrigger = false) {
        const opsConsole = document.getElementById('opsTaskConsole');
        if (!opsConsole) return;
        const btnRefresh = document.getElementById('btnRefreshTaskStatus');
        if (manualTrigger && btnRefresh) {
            btnRefresh.disabled = true;
            btnRefresh.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
        }

        fetch(@json(route('admin.system.health.task-status')), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            opsTransientErrors = 0;
            if (data.output) {
                opsConsole.textContent = data.output;
                opsConsole.scrollTop = opsConsole.scrollHeight;
            }
            updateOpsBadge(data.status || 'idle');

            if (data.status === 'running') {
                clearTimeout(opsPollTimer);
                opsPollTimer = setTimeout(() => refreshTaskStatus(false), 2600);
            } else if (manualTrigger) {
                showSysToast({
                    key: 'sys_ops_refresh',
                    type: 'info',
                    title: @json(__('Konsol Diperbarui')),
                    message: @json(__('Status tugas VPS saat ini:')) + ' ' + String(data.status || 'idle').toUpperCase(),
                    duration: 2600,
                });
            }
        })
        .catch(() => {
            // During website-restart / php-fpm reload, brief 502 is expected — keep retrying
            if (opsTransientErrors < 8) {
                opsTransientErrors++;
                clearTimeout(opsPollTimer);
                opsPollTimer = setTimeout(() => refreshTaskStatus(false), 2800);
            }
        })
        .finally(() => {
            if (manualTrigger && btnRefresh) {
                btnRefresh.disabled = false;
                btnRefresh.innerHTML = '<i class="fas fa-rotate"></i>';
            }
        });
    }

    if (@json($taskStatus['status'] ?? 'idle') === 'running') {
        opsPollTimer = setTimeout(() => refreshTaskStatus(false), 2000);
    }

    // Dynamic Artisan Output Panel (Zero-Reload)
    function renderArtisanOutputPanel(payload) {
        const card = document.getElementById('artisanOutputCard');
        const pre = document.getElementById('artisanOutputPre');
        const meta = document.getElementById('artisanOutputMeta');
        if (!card || !pre) return;

        card.classList.remove('d-none');
        pre.textContent = payload.output || @json(__('(Selesai tanpa output tambahan)'));
        if (meta) {
            const cmd = payload.command ? `php artisan ${payload.command}` : '';
            const ts = payload.executed_at ? ` · ${payload.executed_at}` : '';
            meta.textContent = `${cmd}${ts}`;
        }
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Live System Log Viewer with instant client-side search filter + optional Auto-Refresh
    function applyLogKeywordFilter() {
        const logViewer = document.getElementById('systemLogViewer');
        const searchInput = document.getElementById('logSearchInput');
        if (!logViewer) return;

        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        if (!keyword) {
            logViewer.textContent = rawLogCache;
            return;
        }
        const matched = rawLogCache
            .split('\n')
            .filter(line => line.toLowerCase().includes(keyword));
        logViewer.textContent = matched.length > 0
            ? matched.join('\n')
            : @json(__('(Tidak ada baris log yang cocok dengan kata kunci pencarian)'));
    }

    function loadSystemLogs(showFeedback = false) {
        const logSource = document.getElementById('logSourceSelect');
        const logLevel = document.getElementById('logLevelSelect');
        const logLines = document.getElementById('logLinesSelect');
        const btnFetchLogs = document.getElementById('btnFetchSystemLogs');
        const logViewer = document.getElementById('systemLogViewer');
        const logMeta = document.getElementById('logViewerMeta');
        if (!logSource || !logViewer) return;

        if (btnFetchLogs) {
            btnFetchLogs.disabled = true;
            btnFetchLogs.innerHTML = '<i class="fas fa-circle-notch fa-spin me-1"></i>{{ __("Memuat...") }}';
        }

        const params = new URLSearchParams({
            source: logSource.value,
            level: logLevel ? logLevel.value : 'all',
            lines: logLines ? logLines.value : '100'
        });

        fetch(@json(route('admin.system.health.logs.fetch')) + '?' + params.toString(), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            rawLogCache = data.content || '';
            applyLogKeywordFilter();
            logViewer.scrollTop = logViewer.scrollHeight;
            if (logMeta) {
                logMeta.textContent = `${data.source} (${data.lines} lines, ${data.level}) · {{ __('Diperbarui:') }} ${data.fetched_at}`;
            }
            if (showFeedback) {
                showSysToast({
                    key: 'sys_logs_load',
                    type: data.available === false ? 'warning' : 'success',
                    title: @json(__('Log Diperbarui')),
                    message: data.note || `${data.source} · ${data.fetched_at}`,
                    duration: 2400,
                });
            }
        })
        .catch(() => {
            logViewer.textContent = @json(__('Gagal memuat isi log dari server.'));
            if (showFeedback) {
                showSysToast({
                    key: 'sys_logs_load',
                    type: 'error',
                    title: @json(__('Gagal Memuat Log')),
                    message: @json(__('Tidak dapat membaca log dari server.')),
                    duration: 3600,
                });
            }
        })
        .finally(() => {
            if (btnFetchLogs) {
                btnFetchLogs.disabled = false;
                btnFetchLogs.innerHTML = '<i class="fas fa-rotate me-1"></i>{{ __("Muat Ulang") }}';
            }
        });
    }

    function setLogAutoRefresh(enabled) {
        logAutoRefreshActive = Boolean(enabled);
        const btn = document.getElementById('btnToggleLogAutoRefresh');
        if (logAutoRefreshTimer) {
            clearInterval(logAutoRefreshTimer);
            logAutoRefreshTimer = null;
        }
        if (btn) {
            btn.classList.toggle('btn-success', logAutoRefreshActive);
            btn.classList.toggle('btn-outline-secondary', !logAutoRefreshActive);
            btn.innerHTML = logAutoRefreshActive
                ? '<span class="sys-auto-pulse me-1.5"></span>{{ __("Auto 5 dtk: ON") }}'
                : '<i class="fas fa-play me-1"></i>{{ __("Auto 5 dtk") }}';
        }
        if (logAutoRefreshActive) {
            logAutoRefreshTimer = setInterval(() => {
                const logPane = document.getElementById('sys-pane-log');
                if (!document.hidden && logPane && logPane.classList.contains('active')) {
                    loadSystemLogs(false);
                }
            }, 5000);
        }
    }

    // Fully Delegated Click & Input Listeners (100% safe across all [data-m3-island] DOM swaps!)
    document.addEventListener('click', function (e) {
        const target = e.target && typeof e.target.closest === 'function' ? e.target : null;
        if (!target) return;

        if (target.closest('#btnPingTelegram')) {
            runDiagPing(
                document.getElementById('btnPingTelegram'),
                'sys_ping_tg',
                @json(__('Ping Telegram Bot API')),
                @json(route('admin.system.health.ping-telegram')),
                @json(__('Menguji latensi & koneksi ke Telegram Bot API...'))
            );
            return;
        }

        if (target.closest('#btnPingVpn')) {
            runDiagPing(
                document.getElementById('btnPingVpn'),
                'sys_ping_vpn',
                @json(__('Ping Server VPN')),
                @json(route('admin.system.health.ping-vpn')),
                @json(__('Menguji koneksi ke Server VPN aktif...'))
            );
            return;
        }

        const checkUpdateBtn = target.closest('#btnCheckGitUpdate');
        if (checkUpdateBtn) {
            const opsConsole = document.getElementById('opsTaskConsole');
            if (!opsConsole || checkUpdateBtn.disabled) return;
            const origHtml = checkUpdateBtn.innerHTML;
            checkUpdateBtn.disabled = true;
            checkUpdateBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin me-1"></i>{{ __("Memeriksa...") }}';
            opsConsole.textContent = @json(__('Menghubungi repository GitHub (git fetch origin)...'));
            updateOpsBadge('running');

            showSysToast({
                key: 'sys_git_check',
                type: 'running',
                title: @json(__('Cek Pembaruan GitHub')),
                message: @json(__('Memeriksa commit terbaru dari repository origin...')),
                duration: 15000,
            });

            fetch(@json(route('admin.system.health.check-update')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            })
            .then(r => r.json())
            .then(data => {
                opsConsole.textContent = data.output || @json(__('Tidak ada output dari git fetch.'));
                opsConsole.scrollTop = opsConsole.scrollHeight;
                updateOpsBadge(data.ok ? 'checked' : 'error');
                showSysToast({
                    key: 'sys_git_check',
                    type: data.ok ? 'success' : 'error',
                    title: @json(__('Cek Pembaruan GitHub')),
                    message: data.ok
                        ? (data.up_to_date === true
                            ? @json(__('Kode sudah versi terbaru (up-to-date).'))
                            : @json(__('Pengecekan selesai. Periksa detail commit pada konsol di bawah.')))
                        : @json(__('Gagal memeriksa pembaruan dari GitHub.')),
                    duration: 4200,
                });
            })
            .catch(() => {
                opsConsole.textContent = @json(__('Gagal memeriksa pembaruan dari GitHub.'));
                updateOpsBadge('error');
                showSysToast({
                    key: 'sys_git_check',
                    type: 'error',
                    title: @json(__('Cek Pembaruan GitHub')),
                    message: @json(__('Koneksi ke server terputus saat mengecek GitHub.')),
                    duration: 4500,
                });
            })
            .finally(() => {
                checkUpdateBtn.disabled = false;
                checkUpdateBtn.innerHTML = origHtml;
            });
            return;
        }

        if (target.closest('#btnRefreshTaskStatus')) {
            refreshTaskStatus(true);
            return;
        }

        const copyTrigger = target.closest('[data-sys-copy-target]');
        if (copyTrigger) {
            copyTextValue(copyTrigger.getAttribute('data-sys-copy-target'), copyTrigger);
            return;
        }

        if (target.closest('#btnCloseArtisanOutput')) {
            const card = document.getElementById('artisanOutputCard');
            if (card) card.classList.add('d-none');
            return;
        }

        if (target.closest('#btnFetchSystemLogs')) {
            loadSystemLogs(true);
            return;
        }

        if (target.closest('#btnToggleLogAutoRefresh')) {
            setLogAutoRefresh(!logAutoRefreshActive);
            return;
        }

        const passToggle = target.closest('[data-sys-toggle-password]');
        if (passToggle) {
            const input = passToggle.closest('.sys-pass-wrap')?.querySelector('input');
            const icon = passToggle.querySelector('i');
            if (input) {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                if (icon) {
                    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
                }
            }
            return;
        }

        const tabShortcut = target.closest('[data-sys-switch-tab]');
        if (tabShortcut) {
            switchHealthTab(tabShortcut.getAttribute('data-sys-switch-tab'));
            return;
        }
    });

    document.addEventListener('change', function (e) {
        const el = e.target;
        if (!el || !el.id) return;
        if (el.id === 'logSourceSelect' || el.id === 'logLevelSelect' || el.id === 'logLinesSelect') {
            loadSystemLogs(false);
        }
    });

    document.addEventListener('input', function (e) {
        if (e.target && e.target.id === 'logSearchInput') {
            applyLogKeywordFilter();
        }
    });

    // Listen to M3TaskHub Background Task results (Artisan output, Async VPS Console live polling)
    document.addEventListener('m3:bg-task-result', function (e) {
        const detail = e.detail || {};
        const data = detail.data || {};

        if (data.command && typeof data.output === 'string') {
            renderArtisanOutputPanel(data);
        }

        if (detail.running) {
            opsTransientErrors = 0;
            updateOpsBadge('running');
            clearTimeout(opsPollTimer);
            opsPollTimer = setTimeout(() => refreshTaskStatus(false), 1500);
        } else if (detail.ok && data.task_name) {
            refreshTaskStatus(false);
        }
    });

    // Listen to M3TaskHub Soft Form successes (sync global maintenance banner, clear saved secret & refresh cleared logs)
    document.addEventListener('m3:soft-form-success', function (e) {
        const detail = e.detail || {};
        const data = detail.data || {};
        if (typeof data.maintenance_active === 'boolean') {
            syncGlobalMaintenanceBanner(data.maintenance_active);
        }
        if (data.logs_cleared) {
            loadSystemLogs(false);
        }
        if (detail.form && detail.form.action && detail.form.action.includes('/turnstile')) {
            const secretInput = document.getElementById('turnstileSecretKey');
            if (secretInput) secretInput.value = '';
        }
    });

    // Register Hub "Buka Log" handler for vps_ops_task when already on System Health page
    if (window.M3TaskHub && typeof window.M3TaskHub.registerExternalHandler === 'function') {
        window.M3TaskHub.registerExternalHandler('vps_ops_task', function () {
            switchHealthTab('pembaruan');
            setTimeout(() => {
                const consoleEl = document.getElementById('opsTaskConsole');
                if (consoleEl) {
                    consoleEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                refreshTaskStatus(false);
            }, 180);
        });
    }

    // Deferred Async Hydration for Heavy Disk / Systemd / Git / DB Table Probes
    (function initSystemHealthDeferredHydration() {
        const shouldHydrate = @json((bool) ($heavyDeferred ?? false));
        const hydrateBaseUrl = @json(route('admin.system.health.hydrate'));
        const pill = document.getElementById('sysHealthHydratePill');
        const pillSpinner = document.getElementById('sysHealthHydrateSpinner');
        const pillIcon = document.getElementById('sysHealthHydrateIcon');
        const pillText = document.getElementById('sysHealthHydrateText');
        const islands = [
            'sys-health-header-badges',
            'sys-health-kpis',
            'sys-health-overview',
            'sys-health-services',
            'sys-health-maintenance',
            'sys-health-git-meta',
        ];

        async function runHydration(force) {
            if (!window.M3Deferred) return;
            if (pill) {
                pill.classList.remove('is-synced', 'is-warn');
                pill.classList.add('is-loading');
                if (pillSpinner) pillSpinner.classList.remove('d-none');
                if (pillIcon) pillIcon.classList.add('d-none');
                if (pillText) pillText.textContent = @json(__('Memuat telemetri VPS...'));
            }

            try {
                const currentParams = new URLSearchParams(window.location.search);
                if (force) currentParams.set('force', '1');
                const url = hydrateBaseUrl + (currentParams.toString() ? '?' + currentParams.toString() : '');
                const res = await window.M3Deferred.fetchJson('sys-health-hydrate', url, { method: 'GET' });
                if (!res.ok || !res.data || !res.data.html) {
                    throw new Error('Hydration failed');
                }
                window.M3Deferred.swapIslandsFromHtml(res.data.html, islands);

                if (pill) {
                    pill.classList.remove('is-loading', 'is-warn');
                    pill.classList.add('is-synced');
                    if (pillSpinner) pillSpinner.classList.add('d-none');
                    if (pillIcon) {
                        pillIcon.classList.remove('d-none', 'fa-triangle-exclamation');
                        pillIcon.classList.add('fa-check-circle');
                    }
                    if (pillText) pillText.textContent = '{{ __("Live") }} • ' + (res.data.hydrated_at || '');
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                if (pill) {
                    pill.classList.remove('is-loading', 'is-synced');
                    pill.classList.add('is-warn');
                    if (pillSpinner) pillSpinner.classList.add('d-none');
                    if (pillIcon) {
                        pillIcon.classList.remove('d-none', 'fa-check-circle');
                        pillIcon.classList.add('fa-triangle-exclamation');
                    }
                    if (pillText) pillText.textContent = @json(__('Gagal memuat — klik ulang'));
                }
            }
        }

        if (pill) {
            pill.addEventListener('click', () => runHydration(true));
        }
        if (shouldHydrate) {
            window.requestAnimationFrame(() => runHydration(false));
        }
    })();
});
</script>
@endpush
