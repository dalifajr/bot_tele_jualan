{{-- Tab 2: Layanan VPS Systemd, Mode Migrasi Bot <-> Web & Repair Otomatis (Impor Panel Jualan) --}}

{{-- Status Banner VPS Ops Bridge --}}
@if(!$bridgeStatus['available'])
    <div class="card sys-card mb-4">
        <div class="card-body p-3.5">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                    <i class="fas fa-terminal"></i>
                </div>
                <div class="overflow-hidden flex-grow-1 min-w-0">
                    <div class="fw-bold text-body small">
                        {{ $bridgeStatus['is_linux'] ? __('VPS Ops Bridge Belum Diaktifkan di Server') : __('Mode Pengembangan Lokal (Non-Linux)') }}
                    </div>
                    <div class="text-secondary mt-0.5" style="font-size: 0.78rem;">
                        {{ __('Jalankan perintah sekali pakai di terminal VPS sebagai root agar tombol Start/Stop/Restart systemd, Update GitHub, dan Journalctl aktif 1-klik dari web secara aman (least-privilege sudoers):') }}
                    </div>
                    <div class="sys-cmd-box mt-2.5">
                        <code id="bridgeInstallCmd" class="user-select-all">{{ $bridgeStatus['install_command'] }}</code>
                        <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold flex-shrink-0 d-inline-flex align-items-center gap-1"
                                data-sys-copy-target="bridgeInstallCmd">
                            <i class="fas fa-copy"></i><span>{{ __('Salin') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="p-3.5 rounded-4 bg-success-subtle text-success d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2.5 mb-4 small fw-semibold border border-success-subtle">
        <div>
            <i class="fas fa-check-circle me-1.5"></i>{{ __('VPS Ops Bridge Aktif — Kontrol systemd, journalctl, update GitHub, dan repair dapat dieksekusi langsung tanpa reload.') }}
        </div>
        <form action="{{ route('admin.system.health.website-restart') }}"
              method="POST"
              class="m-0 flex-shrink-0"
              data-bg-task="true"
              data-bg-type="vps_ops_task"
              data-bg-title="{{ __('Restart Website (PHP-FPM + Nginx)') }}">
            @csrf
            <input type="hidden" name="active_tab" value="layanan">
            <button type="submit"
                    class="btn btn-sm btn-success rounded-pill px-3 fw-semibold w-100 w-md-auto"
                    data-confirm="{{ __('Restart PHP-FPM dan reload Nginx sekarang? Koneksi web dapat jeda 1-3 detik.') }}"
                    data-confirm-title="{{ __('Restart Website') }}"
                    data-confirm-btn="{{ __('Ya, Restart') }}">
                <i class="fas fa-rotate me-1"></i>{{ __('Restart Website (PHP-FPM + Nginx)') }}
            </button>
        </form>
    </div>
@endif

{{-- Row 1: Daftar Layanan Systemd VPS (Desktop Table + Mobile Tactile Cards) --}}
<div class="card sys-card mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2.5 mb-3">
            <div>
                <h6 class="fw-bold text-body mb-0"><i class="fas fa-gears text-primary me-1.5"></i>{{ __('Kontrol Layanan VPS (Panel Jualan)') }}</h6>
                <small class="text-muted">{{ __('Pantau dan kendalikan service bot Telegram, API, web server, database, dan backup timer') }}</small>
            </div>
            <form action="{{ route('admin.system.health.repair') }}"
                  method="POST"
                  class="m-0"
                  data-bg-task="true"
                  data-bg-type="vps_ops_task"
                  data-bg-title="{{ __('Diagnosa & Repair Otomatis') }}">
                @csrf
                <input type="hidden" name="active_tab" value="layanan">
                <button type="submit"
                        class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold w-100 w-md-auto"
                        data-confirm="{{ __('Jalankan Diagnosa & Perbaikan Otomatis (repair_system_and_bot)? Proses berjalan di latar belakang.') }}"
                        data-confirm-title="{{ __('Diagnosa & Repair') }}"
                        data-confirm-btn="{{ __('Jalankan Repair') }}">
                    <i class="fas fa-screwdriver-wrench me-1"></i>{{ __('Diagnosa & Repair Otomatis') }}
                </button>
            </form>
        </div>

        {{-- Desktop Table (>= 768px) --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="small text-muted">
                        <th>{{ __('Layanan') }}</th>
                        <th>{{ __('Unit Systemd') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Boot') }}</th>
                        <th class="text-end">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($services as $svc)
                        @php
                            $st = $svc['state'] ?? 'unknown';
                            $badgeCls = $st === 'active'
                                ? 'bg-success-subtle text-success'
                                : ($st === 'loading' ? 'bg-primary-subtle text-primary' : ($st === 'failed' ? 'bg-danger-subtle text-danger' : ($st === 'local' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary')));
                            $stLabel = $st === 'active'
                                ? __('Aktif')
                                : ($st === 'loading' ? __('Memeriksa...') : ($st === 'inactive' ? __('Berhenti') : ($st === 'failed' ? __('Gagal') : ($st === 'local' ? __('Lokal') : ucfirst($st)))));
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                                        <i class="{{ $svc['icon'] }}"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small text-body">{{ $svc['label'] }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ __($svc['description']) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="font-monospace small text-secondary">{{ $svc['unit'] }}</td>
                            <td>
                                <span class="badge rounded-pill {{ $badgeCls }} px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1">
                                    @if($st === 'loading')
                                        <span class="m3-inline-spinner is-xs" aria-hidden="true"></span>
                                    @endif
                                    <span>{{ $stLabel }}</span>
                                </span>
                                @if(!empty($svc['substate']))
                                    <small class="text-muted d-block mt-0.5" style="font-size: 0.68rem;">{{ $svc['substate'] }}</small>
                                @endif
                            </td>
                            <td class="small font-monospace text-secondary">{{ $svc['enabled'] ?: '-' }}</td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1.5">
                                    <form action="{{ route('admin.system.health.service-action') }}"
                                          method="POST"
                                          class="m-0"
                                          data-bg-task="true"
                                          data-bg-type="vps_service_action"
                                          data-bg-title="{{ __('Mulai :svc', ['svc' => $svc['label']]) }}">
                                        @csrf
                                        <input type="hidden" name="active_tab" value="layanan">
                                        <input type="hidden" name="unit" value="{{ $svc['key'] }}">
                                        <input type="hidden" name="action" value="start">
                                        <button type="submit"
                                                class="btn btn-sm {{ $st === 'active' ? 'btn-outline-secondary opacity-75' : 'btn-outline-success' }} rounded-pill px-2.5"
                                                {{ !$bridgeStatus['available'] ? 'disabled' : '' }}
                                                title="{{ __('Mulai Layanan') }}">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.system.health.service-action') }}"
                                          method="POST"
                                          class="m-0"
                                          data-bg-task="true"
                                          data-bg-type="vps_service_action"
                                          data-bg-title="{{ __('Restart :svc', ['svc' => $svc['label']]) }}">
                                        @csrf
                                        <input type="hidden" name="active_tab" value="layanan">
                                        <input type="hidden" name="unit" value="{{ $svc['key'] }}">
                                        <input type="hidden" name="action" value="restart">
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-2.5"
                                                {{ !$bridgeStatus['available'] ? 'disabled' : '' }}
                                                title="{{ __('Restart Layanan') }}">
                                            <i class="fas fa-rotate"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.system.health.service-action') }}"
                                          method="POST"
                                          class="m-0"
                                          data-bg-task="true"
                                          data-bg-type="vps_service_action"
                                          data-bg-title="{{ __('Hentikan :svc', ['svc' => $svc['label']]) }}">
                                        @csrf
                                        <input type="hidden" name="active_tab" value="layanan">
                                        <input type="hidden" name="unit" value="{{ $svc['key'] }}">
                                        <input type="hidden" name="action" value="stop">
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger rounded-pill px-2.5"
                                                {{ !$bridgeStatus['available'] ? 'disabled' : '' }}
                                                title="{{ __('Hentikan Layanan') }}"
                                                data-confirm="{{ __('Yakin ingin menghentikan layanan :svc?', ['svc' => $svc['label']]) }}"
                                                data-confirm-title="{{ __('Hentikan Layanan') }}"
                                                data-confirm-destructive="true"
                                                data-confirm-btn="{{ __('Hentikan') }}">
                                            <i class="fas fa-stop"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Tactile Service Cards (< 768px — Zero Horizontal Scroll) --}}
        <div class="d-md-none d-flex flex-column gap-2.5">
            @foreach($services as $svc)
                @php
                    $st = $svc['state'] ?? 'unknown';
                    $badgeCls = $st === 'active'
                        ? 'bg-success-subtle text-success'
                        : ($st === 'failed' ? 'bg-danger-subtle text-danger' : ($st === 'local' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary'));
                    $stLabel = $st === 'active'
                        ? __('Aktif')
                        : ($st === 'inactive' ? __('Berhenti') : ($st === 'failed' ? __('Gagal') : ($st === 'local' ? __('Lokal') : ucfirst($st))));
                @endphp
                <div class="sys-service-mobile-card">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                            <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                                <i class="{{ $svc['icon'] }}"></i>
                            </div>
                            <div class="overflow-hidden">
                                <div class="fw-bold small text-body text-truncate">{{ $svc['label'] }}</div>
                                <div class="font-monospace text-muted text-truncate" style="font-size: 0.7rem;">
                                    {{ $svc['unit'] }} · Boot: {{ $svc['enabled'] ?: '-' }}
                                </div>
                            </div>
                        </div>
                        <span class="badge rounded-pill {{ $badgeCls }} px-2.5 py-1 fw-semibold flex-shrink-0">
                            {{ $stLabel }}
                        </span>
                    </div>

                    <div class="sys-service-mobile-actions">
                        <form action="{{ route('admin.system.health.service-action') }}"
                              method="POST"
                              class="m-0"
                              data-bg-task="true"
                              data-bg-type="vps_service_action"
                              data-bg-title="{{ __('Mulai :svc', ['svc' => $svc['label']]) }}">
                            @csrf
                            <input type="hidden" name="active_tab" value="layanan">
                            <input type="hidden" name="unit" value="{{ $svc['key'] }}">
                            <input type="hidden" name="action" value="start">
                            <button type="submit"
                                    class="btn btn-sm {{ $st === 'active' ? 'btn-outline-secondary opacity-75' : 'btn-outline-success' }} rounded-pill w-100 fw-semibold"
                                    {{ !$bridgeStatus['available'] ? 'disabled' : '' }}>
                                <i class="fas fa-play"></i><span>{{ __('Mulai') }}</span>
                            </button>
                        </form>
                        <form action="{{ route('admin.system.health.service-action') }}"
                              method="POST"
                              class="m-0"
                              data-bg-task="true"
                              data-bg-type="vps_service_action"
                              data-bg-title="{{ __('Restart :svc', ['svc' => $svc['label']]) }}">
                            @csrf
                            <input type="hidden" name="active_tab" value="layanan">
                            <input type="hidden" name="unit" value="{{ $svc['key'] }}">
                            <input type="hidden" name="action" value="restart">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-primary rounded-pill w-100 fw-semibold"
                                    {{ !$bridgeStatus['available'] ? 'disabled' : '' }}>
                                <i class="fas fa-rotate"></i><span>{{ __('Restart') }}</span>
                            </button>
                        </form>
                        <form action="{{ route('admin.system.health.service-action') }}"
                              method="POST"
                              class="m-0"
                              data-bg-task="true"
                              data-bg-type="vps_service_action"
                              data-bg-title="{{ __('Hentikan :svc', ['svc' => $svc['label']]) }}">
                            @csrf
                            <input type="hidden" name="active_tab" value="layanan">
                            <input type="hidden" name="unit" value="{{ $svc['key'] }}">
                            <input type="hidden" name="action" value="stop">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger rounded-pill w-100 fw-semibold"
                                    {{ !$bridgeStatus['available'] ? 'disabled' : '' }}
                                    data-confirm="{{ __('Yakin ingin menghentikan layanan :svc?', ['svc' => $svc['label']]) }}"
                                    data-confirm-title="{{ __('Hentikan Layanan') }}"
                                    data-confirm-destructive="true"
                                    data-confirm-btn="{{ __('Hentikan') }}">
                                <i class="fas fa-stop"></i><span>{{ __('Stop') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Row 2: Mode Migrasi Command Bot <-> Website + Referensi CLI VPS --}}
<div class="row g-3 g-md-4">
    <div class="col-lg-7">
        <div class="card sys-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold text-body mb-0"><i class="fab fa-telegram text-primary me-1.5"></i>{{ __('Mode Migrasi Bot Telegram ↔ Website') }}</h6>
                        <small class="text-muted">{{ __('Setara perintah "jualan toggle-bot-commands" & "jualan bot-commands-status"') }}</small>
                    </div>
                    <span class="badge rounded-pill px-3 py-1.5 fw-bold {{ $botMigration['disabled'] ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success' }}">
                        {{ $botMigration['disabled'] ? __('Migrasi Web Aktif (Command Bot Nonaktif)') : __('Command Bot Aktif (Normal)') }}
                    </span>
                </div>

                <div class="d-flex flex-column gap-2 mb-3">
                    @foreach($botMigration['checks'] as $chk)
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 py-2 border-bottom small" style="border-color: var(--outline-variant) !important;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas {{ $chk['ok'] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }}"></i>
                                <span class="fw-semibold text-body">{{ $chk['label'] }}</span>
                            </div>
                            <span class="font-monospace text-secondary text-truncate" style="font-size: 0.74rem;">{{ $chk['detail'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2.5 align-items-sm-center justify-content-between">
                    <small class="text-muted">
                        {{ $botMigration['disabled']
                            ? __('Pelanggan yang mengirim perintah bot akan diarahkan otomatis ke Mini WebApp.')
                            : __('Pelanggan dapat berbelanja langsung melalui bot Telegram maupun website.') }}
                    </small>

                    <form action="{{ route('admin.system.health.bot-commands') }}"
                          method="POST"
                          class="m-0 flex-shrink-0"
                          data-m3-soft-form="true"
                          data-m3-soft-title="{{ __('Mode Migrasi Bot') }}">
                        @csrf
                        <input type="hidden" name="active_tab" value="layanan">
                        <input type="hidden" name="mode" value="{{ $botMigration['disabled'] ? 'enable' : 'disable' }}">
                        <button type="submit"
                                class="btn btn-sm {{ $botMigration['disabled'] ? 'btn-success' : 'btn-warning' }} rounded-pill px-3 fw-semibold w-100 w-sm-auto"
                                data-confirm="{{ $botMigration['disabled'] ? __('Aktifkan kembali perintah pemesanan di bot Telegram?') : __('Nonaktifkan perintah bot dan alihkan seluruh pelanggan ke website?') }}"
                                data-confirm-title="{{ __('Ubah Mode Bot') }}"
                                data-confirm-btn="{{ $botMigration['disabled'] ? __('Aktifkan Bot') : __('Aktifkan Migrasi') }}">
                            <i class="fas {{ $botMigration['disabled'] ? 'fa-toggle-on' : 'fa-toggle-off' }} me-1"></i>
                            {{ $botMigration['disabled'] ? __('Aktifkan Command Bot') : __('Aktifkan Mode Migrasi Web') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card sys-card h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold text-body mb-2"><i class="fas fa-book-open text-secondary me-1.5"></i>{{ __('Referensi Perintah CLI VPS Khusus Root') }}</h6>
                <p class="text-muted small mb-3">
                    {{ __('Perintah infrastruktur destruktif/bootstrap (ubah domain SSL Nginx atau uninstall) sengaja hanya dijalankan via SSH VPS demi mencegah panel web terputus.') }}
                </p>

                <div class="d-flex flex-column gap-2.5 small">
                    <div>
                        <div class="fw-semibold text-body mb-1">{{ __('Ubah Domain & SSL Certbot') }}</div>
                        <div class="sys-cmd-box">
                            <code id="cliRefDomain" class="user-select-all">sudo jualan website-domain domainbaru.com</code>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0.5 flex-shrink-0" data-sys-copy-target="cliRefDomain" title="{{ __('Salin') }}">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <div class="fw-semibold text-body mb-1">{{ __('Buka Menu Interaktif Panel Jualan') }}</div>
                        <div class="sys-cmd-box">
                            <code id="cliRefMenu" class="user-select-all">sudo jualan</code>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0.5 flex-shrink-0" data-sys-copy-target="cliRefMenu" title="{{ __('Salin') }}">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <div class="fw-semibold text-body mb-1">{{ __('Pasang / Perbarui Izin VPS Ops Bridge') }}</div>
                        <div class="sys-cmd-box">
                            <code id="cliRefBridge" class="user-select-all">{{ $bridgeStatus['install_command'] }}</code>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0.5 flex-shrink-0" data-sys-copy-target="cliRefBridge" title="{{ __('Salin') }}">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
