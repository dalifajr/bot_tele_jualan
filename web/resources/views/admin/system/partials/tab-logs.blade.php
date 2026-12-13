{{-- Tab 5: Log Sistem Real-Time (Laravel, Bot Telegram, API, Nginx, VPS Task) --}}
<div class="card sys-card">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2.5 mb-3">
            <div>
                <h6 class="fw-bold text-body mb-0"><i class="fas fa-file-lines text-primary me-1.5"></i>{{ __('Log Sistem Real-Time') }}</h6>
                <small class="text-muted">{{ __('Pantau log aplikasi Laravel, journalctl Bot/API, Nginx Error, dan output tugas VPS langsung dari browser') }}</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" id="btnToggleLogAutoRefresh" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="fas fa-play me-1"></i>{{ __('Auto 5 dtk') }}
                </button>
                <a href="{{ route('admin.system.health.logs.download') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold no-loader">
                    <i class="fas fa-download me-1"></i>{{ __('Unduh Log') }}
                </a>
                <form action="{{ route('admin.system.health.logs.clear') }}"
                      method="POST"
                      class="m-0"
                      data-m3-soft-form="true"
                      data-m3-soft-title="{{ __('Kosongkan Log Laravel') }}">
                    @csrf
                    <input type="hidden" name="active_tab" value="log">
                    <button type="submit"
                            class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold"
                            data-confirm="{{ __('Kosongkan file storage/logs/laravel.log sekarang?') }}"
                            data-confirm-title="{{ __('Kosongkan Log') }}"
                            data-confirm-destructive="true"
                            data-confirm-btn="{{ __('Kosongkan') }}">
                        <i class="fas fa-trash-can me-1"></i>{{ __('Kosongkan') }}
                    </button>
                </form>
            </div>
        </div>

        {{-- Filter & Kontrol Sumber Log --}}
        <div class="row g-2 align-items-end mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1" for="logSourceSelect">{{ __('Sumber Log') }}</label>
                <select id="logSourceSelect" class="form-select form-select-sm">
                    <option value="laravel" selected>{{ __('Laravel Application Log (laravel.log)') }}</option>
                    <option value="bot">{{ __('Bot Telegram (journalctl jualan-bot)') }}</option>
                    <option value="api">{{ __('API Service (journalctl jualan-api)') }}</option>
                    <option value="nginx">{{ __('Nginx Web Server Error Log') }}</option>
                    <option value="remote-control">{{ __('Remote Control Relay (journalctl)') }}</option>
                    <option value="ops-task">{{ __('Output Tugas VPS (Update / Repair)') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" for="logLevelSelect">{{ __('Filter Level') }}</label>
                <select id="logLevelSelect" class="form-select form-select-sm">
                    <option value="all" selected>{{ __('Semua') }}</option>
                    <option value="error">{{ __('Error / Critical') }}</option>
                    <option value="warning">{{ __('Warning') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" for="logLinesSelect">{{ __('Baris') }}</label>
                <select id="logLinesSelect" class="form-select form-select-sm">
                    <option value="50">50</option>
                    <option value="100" selected>100</option>
                    <option value="250">250</option>
                </select>
            </div>
            <div class="col-8 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1" for="logSearchInput">{{ __('Cari Teks') }}</label>
                <input type="search" id="logSearchInput" class="form-control form-control-sm" placeholder="{{ __('Filter instan...') }}" autocomplete="off">
            </div>
            <div class="col-4 col-md-2">
                <button type="button" id="btnFetchSystemLogs" class="btn btn-sm btn-primary rounded-pill w-100 fw-semibold">
                    <i class="fas fa-rotate me-1"></i>{{ __('Muat Ulang') }}
                </button>
            </div>
        </div>

        <div class="sys-terminal p-3">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2 flex-wrap small">
                <span class="text-info font-monospace text-truncate" id="logViewerMeta">laravel.log · {{ __('Diperbarui:') }} {{ $initialLog['fetched_at'] }}</span>
                <div class="d-inline-flex align-items-center gap-2 flex-shrink-0">
                    <span class="text-secondary sys-tabular" data-m3-island="sys-health-log-size">{{ __('Ukuran:') }} {{ $metrics['log_size_label'] }}</span>
                    <button type="button"
                            class="btn btn-sm btn-outline-light rounded-pill px-2.5 py-0.5 d-inline-flex align-items-center gap-1"
                            style="font-size: 0.72rem;"
                            data-sys-copy-target="systemLogViewer">
                        <i class="fas fa-copy"></i><span>{{ __('Salin') }}</span>
                    </button>
                </div>
            </div>
            <pre id="systemLogViewer" class="mb-0">{{ $initialLog['content'] }}</pre>
        </div>
    </div>
</div>
