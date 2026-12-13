{{-- Tab 3: Pemeliharaan, Scheduler Artisan, Pembersih Ruang Disk & Mode Maintenance --}}

{{-- Panel Dinamis Output Perintah Artisan (Di luar island agar tetap tampil setelah refresh data) --}}
<div id="artisanOutputCard" class="sys-terminal p-3.5 mb-4 {{ session('artisan_output') ? '' : 'd-none' }}">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
        <div class="d-flex align-items-center gap-2 overflow-hidden">
            <span class="small fw-bold text-info text-nowrap"><i class="fas fa-terminal me-1.5"></i>{{ __('Output Perintah Artisan') }}</span>
            <span id="artisanOutputMeta" class="font-monospace text-secondary text-truncate" style="font-size: 0.72rem;"></span>
        </div>
        <div class="d-inline-flex align-items-center gap-1.5">
            <button type="button"
                    class="btn btn-sm btn-outline-light rounded-pill px-2.5 py-0.5 d-inline-flex align-items-center gap-1"
                    style="font-size: 0.72rem;"
                    data-sys-copy-target="artisanOutputPre">
                <i class="fas fa-copy"></i><span>{{ __('Salin') }}</span>
            </button>
            <button type="button"
                    id="btnCloseArtisanOutput"
                    class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0.5 text-light"
                    style="font-size: 0.72rem;"
                    aria-label="{{ __('Tutup Output') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    <pre id="artisanOutputPre" class="mb-0" style="max-height: 220px;">{{ session('artisan_output') }}</pre>
</div>

<div data-m3-island="sys-health-maintenance">
    {{-- Row 1: 6 Aksi Scheduler & Pemeliharaan Artisan 1-Klik --}}
    <div class="card sys-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="fw-bold text-body mb-0"><i class="fas fa-wand-magic-sparkles text-primary me-1.5"></i>{{ __('Aksi Scheduler & Pemeliharaan Laravel (1-Klik)') }}</h6>
                    <small class="text-muted">{{ __('Eksekusi langsung perintah pemulihan order, pencairan dana, migrasi DB, dan pembersihan cache tanpa reload') }}</small>
                </div>
            </div>

            <div class="row g-3">
                @foreach($artisanActions as $aKey => $aSpec)
                    @php
                        $badgeCount = null;
                        if ($aKey === 'release_expired') $badgeCount = $metrics['expired_stuck_orders'];
                        elseif ($aKey === 'release_held') $badgeCount = $metrics['ready_held_funds'];
                        elseif ($aKey === 'deliver_paid') $badgeCount = $metrics['paid_stuck_orders'];
                        elseif ($aKey === 'clean_tokens') $badgeCount = $metrics['expired_tokens'];
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="p-3.5 rounded-4 sys-sub-surface h-100 d-flex flex-column justify-content-between gap-3">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <span class="fw-bold small text-body">{{ __($aSpec['label']) }}</span>
                                    @if($badgeCount !== null)
                                        <span class="badge rounded-pill sys-tabular {{ $badgeCount > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success' }}">
                                            {{ $badgeCount }}
                                        </span>
                                    @endif
                                </div>
                                <div class="font-monospace text-primary mb-1.5" style="font-size: 0.72rem;">php artisan {{ $aSpec['command'] }}</div>
                                <p class="text-secondary mb-0" style="font-size: 0.76rem; line-height: 1.45;">{{ __($aSpec['description']) }}</p>
                            </div>

                            <form action="{{ route('admin.system.health.artisan') }}"
                                  method="POST"
                                  class="m-0"
                                  data-bg-task="true"
                                  data-bg-type="system_artisan"
                                  data-bg-title="{{ __($aSpec['label']) }}">
                                @csrf
                                <input type="hidden" name="active_tab" value="pemeliharaan">
                                <input type="hidden" name="action" value="{{ $aKey }}">
                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill w-100 fw-semibold">
                                    <i class="fas fa-play me-1"></i>{{ __('Jalankan Sekarang') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Row 2: Pembersih Ruang Disk (Log & Prune Backup VPS) + Sakelar Mode Maintenance --}}
    <div class="row g-3 g-md-4">
        <div class="col-lg-7">
            <div class="card sys-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold text-body mb-0"><i class="fas fa-broom text-danger me-1.5"></i>{{ __('Pembersih Ruang Disk & Prune Backup VPS') }}</h6>
                            <small class="text-muted">{{ __('Setara perintah "jualan prune-backups" & pembersihan log untuk mencegah disk penuh') }}</small>
                        </div>
                        <a href="{{ route('admin.backup.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold align-self-start align-self-sm-auto flex-shrink-0">
                            <i class="fas fa-database me-1"></i>{{ __('Menu Backup') }}
                        </a>
                    </div>

                    {{-- Aksi 1: Kosongkan Log Laravel --}}
                    <div class="p-3 rounded-4 sys-sub-surface mb-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2.5">
                        <div>
                            <div class="fw-bold small text-body">{{ __('Kosongkan Log Laravel') }}</div>
                            <small class="text-secondary">{{ __('Ukuran saat ini:') }} <strong class="font-monospace text-body sys-tabular">{{ $metrics['log_size_label'] }}</strong> · {{ __('Juga menghapus file log rotasi > 3 hari.') }}</small>
                        </div>
                        <form action="{{ route('admin.system.health.logs.clear') }}"
                              method="POST"
                              class="m-0 flex-shrink-0"
                              data-m3-soft-form="true"
                              data-m3-soft-title="{{ __('Kosongkan Log Laravel') }}">
                            @csrf
                            <input type="hidden" name="active_tab" value="pemeliharaan">
                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold w-100 w-sm-auto"
                                    data-confirm="{{ __('Kosongkan file storage/logs/laravel.log sekarang?') }}"
                                    data-confirm-title="{{ __('Kosongkan Log') }}"
                                    data-confirm-destructive="true"
                                    data-confirm-btn="{{ __('Kosongkan') }}">
                                <i class="fas fa-trash-can me-1"></i>{{ __('Kosongkan Log') }}
                            </button>
                        </form>
                    </div>

                    {{-- Aksi 2: Prune Backup VPS (ops/backups) --}}
                    <div class="p-3 rounded-4 sys-sub-surface">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2.5 mb-2.5">
                            <div>
                                <div class="fw-bold small text-body">{{ __('Prune Arsip Backup VPS (ops/backups)') }}</div>
                                <small class="text-secondary sys-tabular">
                                    {{ __(':count file tersimpan · Total :size', ['count' => $opsBackups['count'], 'size' => $opsBackups['total_size_label']]) }}
                                </small>
                            </div>
                            <form action="{{ route('admin.system.health.backups.prune') }}"
                                  method="POST"
                                  class="d-flex align-items-center gap-2 flex-wrap m-0"
                                  data-m3-soft-form="true"
                                  data-m3-soft-title="{{ __('Prune Backup VPS') }}">
                                @csrf
                                <input type="hidden" name="active_tab" value="pemeliharaan">
                                <label class="small text-muted mb-0 text-nowrap" for="pruneKeepInput">{{ __('Simpan terbaru:') }}</label>
                                <input type="number" id="pruneKeepInput" name="keep" class="form-control form-control-sm text-center fw-bold sys-tabular" style="width: 68px;" min="1" max="100" value="5" required>
                                <button type="submit"
                                        class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold"
                                        data-confirm="{{ __('Hapus arsip backup ops yang lebih lama dari jumlah simpan terbaru?') }}"
                                        data-confirm-title="{{ __('Prune Arsip Backup') }}"
                                        data-confirm-destructive="true"
                                        data-confirm-btn="{{ __('Prune Sekarang') }}">
                                    <i class="fas fa-scissors me-1"></i>{{ __('Prune') }}
                                </button>
                            </form>
                        </div>

                        @if(!empty($opsBackups['files']))
                            {{-- Desktop table --}}
                            <div class="table-responsive d-none d-sm-block">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr class="text-muted" style="font-size: 0.72rem;">
                                            <th>{{ __('Nama Arsip') }}</th>
                                            <th class="text-end">{{ __('Ukuran') }}</th>
                                            <th class="text-end">{{ __('Tanggal') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($opsBackups['files'] as $bf)
                                            <tr style="font-size: 0.76rem;">
                                                <td class="font-monospace text-body text-truncate" style="max-width: 240px;" title="{{ $bf['name'] }}">{{ $bf['name'] }}</td>
                                                <td class="text-end font-monospace text-secondary sys-tabular text-nowrap">{{ $bf['size_label'] }}</td>
                                                <td class="text-end text-muted sys-tabular text-nowrap">{{ $bf['modified_at'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            {{-- Mobile compact stack --}}
                            <div class="d-sm-none d-flex flex-column gap-1.5">
                                @foreach($opsBackups['files'] as $bf)
                                    <div class="p-2 rounded-3 bg-body border" style="border-color: var(--outline-variant) !important;">
                                        <div class="font-monospace fw-semibold text-body text-truncate" style="font-size: 0.74rem;" title="{{ $bf['name'] }}">{{ $bf['name'] }}</div>
                                        <div class="d-flex justify-content-between text-muted sys-tabular mt-0.5" style="font-size: 0.7rem;">
                                            <span>{{ $bf['size_label'] }}</span>
                                            <span>{{ $bf['modified_at'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="small text-muted">{{ __('Belum ada file snapshot di direktori ops/backups.') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sys-card h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                    <div>
                        <h6 class="fw-bold text-body mb-2"><i class="fas fa-triangle-exclamation text-warning me-1.5"></i>{{ __('Sakelar Mode Maintenance Website') }}</h6>
                        <p class="text-secondary small mb-3">
                            {{ __('Saat aktif, pengunjung dan pelanggan akan melihat halaman pemeliharaan, sementara Admin tetap dapat mengakses panel penuh untuk perbaikan.') }}
                        </p>

                        <div class="p-3.5 rounded-4 sys-sub-surface mb-3 text-center">
                            <div class="small text-muted mb-1">{{ __('Status Website Saat Ini') }}</div>
                            @if($metrics['maintenance_active'])
                                <div class="fs-5 fw-bold text-warning mb-1"><i class="fas fa-pause-circle me-1"></i>{{ __('MODE MAINTENANCE AKTIF') }}</div>
                                <small class="text-muted">{{ __('Akses pelanggan sedang ditutup sementara.') }}</small>
                            @else
                                <div class="fs-5 fw-bold text-success mb-1"><i class="fas fa-check-circle me-1"></i>{{ __('WEBSITE ONLINE (NORMAL)') }}</div>
                                <small class="text-muted">{{ __('Seluruh pelanggan dapat berbelanja normal.') }}</small>
                            @endif
                        </div>
                    </div>

                    <form action="{{ route('admin.system.health.maintenance') }}"
                          method="POST"
                          class="m-0"
                          data-m3-soft-form="true"
                          data-m3-soft-title="{{ __('Mode Maintenance') }}">
                        @csrf
                        <input type="hidden" name="active_tab" value="pemeliharaan">
                        <button type="submit"
                                class="btn {{ $metrics['maintenance_active'] ? 'btn-success' : 'btn-warning' }} w-100 rounded-pill fw-bold"
                                data-confirm="{{ $metrics['maintenance_active'] ? __('Nonaktifkan Mode Maintenance dan buka kembali akses pelanggan?') : __('Aktifkan Mode Maintenance sekarang? Pelanggan tidak dapat checkout selama aktif.') }}"
                                data-confirm-title="{{ $metrics['maintenance_active'] ? __('Buka Kembali Website') : __('Aktifkan Mode Maintenance') }}"
                                @if(!$metrics['maintenance_active']) data-confirm-destructive="true" @endif
                                data-confirm-btn="{{ $metrics['maintenance_active'] ? __('Buka Website') : __('Aktifkan Maintenance') }}">
                            <i class="fas {{ $metrics['maintenance_active'] ? 'fa-globe' : 'fa-wrench' }} me-1.5"></i>
                            {{ $metrics['maintenance_active'] ? __('Buka Kembali Website (Matikan Maintenance)') : __('Aktifkan Mode Maintenance') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
