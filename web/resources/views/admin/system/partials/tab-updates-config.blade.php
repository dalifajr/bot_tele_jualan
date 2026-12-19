{{-- Tab 4: Update & Rollback GitHub, Konfigurasi Turnstile & Reset Password Admin --}}

{{-- Row 1: GitHub Update Manager (setara jualan check-update / update / rollback) --}}
<div class="card sys-card mb-4">
    <div class="card-body p-4">
        {{-- Granular Island: Meta Git & Tombol Aksi (di luar konsol live agar stream tidak terpotong) --}}
        <div data-m3-island="sys-health-git-meta">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2.5 mb-3">
                <div>
                    <h6 class="fw-bold text-body mb-0"><i class="fab fa-github text-body me-1.5"></i>{{ __('Manajer Pembaruan Kode (GitHub Update & Rollback)') }}</h6>
                    <small class="text-muted">{{ __('Setara perintah "jualan check-update", "jualan update", dan "jualan rollback" — otomatis mencadangkan .env & menjalankan migrasi') }}</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="btnCheckGitUpdate" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                        <i class="fas fa-magnifying-glass me-1"></i>{{ __('Cek Pembaruan') }}
                    </button>
                    <form action="{{ route('admin.system.health.update') }}"
                          method="POST"
                          class="m-0"
                          data-bg-task="true"
                          data-bg-type="vps_ops_task"
                          data-bg-title="{{ __('Terapkan Update GitHub') }}">
                        @csrf
                        <input type="hidden" name="active_tab" value="pembaruan">
                        <button type="submit"
                                class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold"
                                {{ !$bridgeStatus['available'] ? 'disabled' : '' }}
                                data-confirm="{{ __('Terapkan update terbaru dari GitHub sekarang? Backup otomatis akan dibuat sebelum pull dan progres tampil di ikon lonceng.') }}"
                                data-confirm-title="{{ __('Terapkan Update GitHub') }}"
                                data-confirm-btn="{{ __('Mulai Update') }}">
                            <i class="fas fa-cloud-arrow-down me-1"></i>{{ __('Terapkan Update') }}
                        </button>
                    </form>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold"
                            {{ (!$bridgeStatus['available'] || empty($gitInfo['rollback_commit'])) ? 'disabled' : '' }}
                            data-bs-toggle="modal"
                            data-bs-target="#rollbackConfirmModal">
                        <i class="fas fa-rotate-left me-1"></i>{{ __('Rollback') }}
                    </button>
                </div>
            </div>

            @if(!$bridgeStatus['available'])
                <div class="p-3 rounded-4 sys-sub-surface mb-3 d-flex flex-column gap-2">
                    <div class="d-flex align-items-start gap-2.5 small">
                        <i class="fas fa-lock text-warning mt-0.5 flex-shrink-0"></i>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-body">{{ __('Tombol "Terapkan Update" & "Rollback" memerlukan VPS Ops Bridge') }}</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">
                                {{ __('Jalankan perintah sekali pakai di terminal VPS sebagai root (atau jalankan "sudo jualan update" / "sudo jualan repair" sekali) agar pembaruan 1-klik dari web langsung aktif:') }}
                            </div>
                            @if(!empty($bridgeStatus['reason']))
                                <div class="text-danger font-monospace mt-1" style="font-size: 0.72rem;">{{ $bridgeStatus['reason'] }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="sys-cmd-box">
                        <code id="updateBridgeInstallCmd" class="user-select-all">{{ $bridgeStatus['install_command'] }}</code>
                        <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold flex-shrink-0 d-inline-flex align-items-center gap-1"
                                data-sys-copy-target="updateBridgeInstallCmd">
                            <i class="fas fa-copy"></i><span>{{ __('Salin') }}</span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="row g-2.5 g-md-3 small mb-3">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-4 sys-sub-surface h-100">
                        <div class="text-muted mb-1">{{ __('Branch Aktif') }}</div>
                        <div class="fw-bold font-monospace text-body text-truncate">{{ $gitInfo['branch'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-5">
                    <div class="p-3 rounded-4 sys-sub-surface h-100">
                        <div class="text-muted mb-1">{{ __('Commit Lokal') }}</div>
                        <div class="fw-bold font-monospace text-primary">{{ $gitInfo['commit_short'] }}</div>
                        <div class="text-secondary text-truncate" style="font-size: 0.74rem;" title="{{ $gitInfo['commit_subject'] }}">{{ $gitInfo['commit_subject'] }}</div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded-4 sys-sub-surface h-100">
                        <div class="text-muted mb-1">{{ __('Target Rollback & Status Tree') }}</div>
                        <div class="fw-bold font-monospace text-body d-flex align-items-center flex-wrap gap-1.5">
                            <span>{{ $gitInfo['rollback_short'] ?: __('Belum ada') }}</span>
                            @if($gitInfo['is_dirty'])
                                <span class="badge bg-warning-subtle text-warning-emphasis">{{ __('Ada perubahan lokal') }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success">{{ __('Bersih') }}</span>
                            @endif
                        </div>
                        <div class="text-muted sys-tabular mt-0.5" style="font-size: 0.72rem;">{{ $gitInfo['commit_date'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Output Live Check Update / Background Ops Task (Persist di luar island) --}}
        <div class="sys-terminal p-3">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2 flex-wrap">
                <span class="small fw-semibold text-info">
                    <i class="fas fa-terminal me-1.5"></i>{{ __('Konsol Tugas & Cek Update') }}
                </span>
                <div class="d-flex align-items-center gap-1.5">
                    <span id="opsTaskStatusBadge" class="badge rounded-pill {{ $taskStatus['status'] === 'running' ? 'bg-warning text-dark' : ($taskStatus['status'] === 'done' ? 'bg-success' : ($taskStatus['status'] === 'failed' ? 'bg-danger' : 'bg-secondary')) }}">
                        @if($taskStatus['status'] === 'running')<span class="sys-auto-pulse me-1"></span>@endif{{ strtoupper($taskStatus['status']) }}
                    </span>
                    <button type="button"
                            class="btn btn-sm btn-outline-light rounded-pill px-2.5 py-0.5 d-inline-flex align-items-center gap-1"
                            style="font-size: 0.72rem;"
                            data-sys-copy-target="opsTaskConsole"
                            title="{{ __('Salin Output Konsol') }}">
                        <i class="fas fa-copy"></i><span>{{ __('Salin') }}</span>
                    </button>
                    <button type="button"
                            id="btnRefreshTaskStatus"
                            class="btn btn-sm btn-outline-light rounded-pill px-2 py-0.5"
                            style="font-size: 0.72rem;"
                            title="{{ __('Segarkan Status Tugas') }}">
                        <i class="fas fa-rotate"></i>
                    </button>
                </div>
            </div>
            <pre id="opsTaskConsole" class="mb-0" style="max-height: 240px;">{{ $taskStatus['output'] ?: __('Klik "Cek Pembaruan" untuk memeriksa commit terbaru dari GitHub, atau pantau progres tugas update/repair di sini.') }}</pre>
        </div>
    </div>
</div>

{{-- Row 2: Konfigurasi Cloudflare Turnstile + Reset Password Admin (Di luar island agar input aman) --}}
<div class="row g-3 g-md-4">
    <div class="col-lg-6">
        <div class="card sys-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h6 class="fw-bold text-body mb-0"><i class="fas fa-cloud text-warning me-1.5"></i>{{ __('Konfigurasi Cloudflare Turnstile') }}</h6>
                        <small class="text-muted">{{ __('Setara perintah "jualan turnstile-config" — simpan langsung ke web/.env') }}</small>
                    </div>
                    <span data-m3-island="sys-health-turnstile-badge">
                        <span class="badge rounded-pill {{ $turnstileInfo['configured'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                            {{ $turnstileInfo['configured'] ? __('Aktif') : __('Belum Diatur') }}
                        </span>
                    </span>
                </div>

                <form action="{{ route('admin.system.health.turnstile') }}"
                      method="POST"
                      data-m3-soft-form="true"
                      data-m3-soft-title="{{ __('Konfigurasi Turnstile') }}">
                    @csrf
                    <input type="hidden" name="active_tab" value="pembaruan">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted" for="turnstileSiteKey">{{ __('Turnstile Site Key') }}</label>
                        <input type="text" id="turnstileSiteKey" name="site_key" class="form-control font-monospace" value="{{ old('site_key', $turnstileInfo['site_key']) }}" placeholder="0x4AAAAAAA..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted" for="turnstileSecretKey">
                            {{ __('Turnstile Secret Key') }}
                            <span data-m3-island="sys-health-turnstile-masked">
                                @if($turnstileInfo['secret_masked'])
                                    <span class="text-muted fw-normal">({{ __('Saat ini:') }} <code>{{ $turnstileInfo['secret_masked'] }}</code>)</span>
                                @endif
                            </span>
                        </label>
                        <div class="sys-pass-wrap">
                            <input type="password" id="turnstileSecretKey" name="secret_key" class="form-control font-monospace" placeholder="{{ __('Masukkan Secret Key Cloudflare Turnstile') }}" autocomplete="new-password" required>
                            <button type="button" class="sys-pass-toggle" data-sys-toggle-password aria-label="{{ __('Tampilkan/Sembunyikan') }}">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary rounded-pill w-100 fw-semibold">
                        <i class="fas fa-floppy-disk me-1.5"></i>{{ __('Simpan Kunci Turnstile') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card sys-card h-100">
            <div class="card-body p-4">
                <div class="mb-3">
                    <h6 class="fw-bold text-body mb-0"><i class="fas fa-key text-danger me-1.5"></i>{{ __('Reset Password Akun Admin') }}</h6>
                    <small class="text-muted">{{ __('Setara perintah "jualan reset-password" — wajib verifikasi kata sandi Anda saat ini') }}</small>
                </div>

                <form action="{{ route('admin.system.health.reset-admin-password') }}"
                      method="POST"
                      data-m3-soft-form="true"
                      data-m3-soft-title="{{ __('Reset Password Admin') }}"
                      data-m3-reset-on-success="true">
                    @csrf
                    <input type="hidden" name="active_tab" value="pembaruan">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted" for="targetAdminSelect">{{ __('Pilih Akun Admin') }}</label>
                        <select id="targetAdminSelect" name="target_admin_id" class="form-select" required>
                            @foreach($adminUsers as $adm)
                                <option value="{{ $adm->id }}">
                                    {{ '@' . $adm->username }} — {{ $adm->full_name ?: ($adm->email ?: ('ID #' . $adm->id)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold text-muted" for="adminNewPassword">{{ __('Password Baru (min. 8)') }}</label>
                            <div class="sys-pass-wrap">
                                <input type="password" id="adminNewPassword" name="new_password" class="form-control" minlength="8" autocomplete="new-password" required>
                                <button type="button" class="sys-pass-toggle" data-sys-toggle-password aria-label="{{ __('Tampilkan/Sembunyikan') }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold text-muted" for="adminNewPasswordConfirm">{{ __('Konfirmasi Password Baru') }}</label>
                            <div class="sys-pass-wrap">
                                <input type="password" id="adminNewPasswordConfirm" name="new_password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
                                <button type="button" class="sys-pass-toggle" data-sys-toggle-password aria-label="{{ __('Tampilkan/Sembunyikan') }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-danger" for="adminCurrentPassword">{{ __('Verifikasi Kata Sandi Admin Anda Saat Ini') }}</label>
                        <div class="sys-pass-wrap">
                            <input type="password" id="adminCurrentPassword" name="current_password" class="form-control" autocomplete="current-password" required>
                            <button type="button" class="sys-pass-toggle" data-sys-toggle-password aria-label="{{ __('Tampilkan/Sembunyikan') }}">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-danger rounded-pill w-100 fw-semibold">
                        <i class="fas fa-user-shield me-1.5"></i>{{ __('Reset Password Admin') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Rollback dengan Verifikasi Password (Di luar island, keep-modal jika password salah) --}}
<div class="modal fade m3-sheet-modal" id="rollbackConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="m3-sheet-handle d-md-none" aria-hidden="true"></div>
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold text-danger"><i class="fas fa-rotate-left me-1.5"></i>{{ __('Konfirmasi Rollback Commit') }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <form action="{{ route('admin.system.health.rollback') }}"
                  method="POST"
                  data-bg-task="true"
                  data-bg-type="vps_ops_task"
                  data-bg-title="{{ __('Rollback Commit GitHub') }}"
                  data-bg-keep-modal="true"
                  data-m3-reset-on-success="true">
                @csrf
                <input type="hidden" name="active_tab" value="pembaruan">
                <div class="modal-body pt-2">
                    <p class="small text-secondary mb-3">
                        {{ __('Kode proyek akan dikembalikan ke commit sebelumnya (:commit), lalu migrasi & restart service akan dijalankan di latar belakang.', ['commit' => $gitInfo['rollback_short'] ?: '-']) }}
                    </p>
                    <label class="form-label small fw-semibold text-body" for="rollbackCurrentPassword">{{ __('Masukkan Kata Sandi Admin Anda') }}</label>
                    <div class="sys-pass-wrap">
                        <input type="password" id="rollbackCurrentPassword" name="current_password" class="form-control" required autocomplete="current-password">
                        <button type="button" class="sys-pass-toggle" data-sys-toggle-password aria-label="{{ __('Tampilkan/Sembunyikan') }}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-tonal rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">{{ __('Ya, Jalankan Rollback') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
