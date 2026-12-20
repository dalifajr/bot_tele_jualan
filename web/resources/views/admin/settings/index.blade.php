@extends('layouts.app')

@section('title', __('Konfigurasi Sistem'))
@section('page_subtitle', __('Konfigurasi Sistem'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">{{ __('Konfigurasi Sistem') }}</h4>
        <p class="text-muted mb-0">{{ __('Kelola pengaturan payment, waktu bot, dan konfigurasi lainnya') }}</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-10 mx-auto">
        {{-- Custom M3 Scrollable Tab Styles --}}
        <style>
            #settingsTab {
                border-bottom: 1px solid var(--outline-variant);
                scrollbar-width: none;
                -webkit-overflow-scrolling: touch;
            }
            #settingsTab::-webkit-scrollbar {
                display: none;
            }
            #settingsTab .nav-link {
                color: var(--on-surface-variant);
                border: none;
                border-bottom: 3px solid transparent;
                border-radius: 0 !important;
                white-space: nowrap;
                transition: color 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
                cursor: pointer;
            }
            #settingsTab .nav-link:hover {
                border-bottom-color: var(--outline-variant);
                color: var(--on-surface);
                background-color: var(--surface-container-low);
            }
            #settingsTab .nav-link.active {
                color: var(--primary-ink, var(--primary));
                background-color: transparent;
                border-bottom-color: var(--primary);
            }
            #settingsTabContent > .tab-pane:not(.active) {
                display: none !important;
            }
            #settingsTabContent > .tab-pane.active {
                display: block !important;
            }
        </style>

        <ul class="nav nav-tabs flex-nowrap overflow-x-auto mb-4" id="settingsTab" role="tablist">
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link active fw-bold px-3 px-md-4 py-2.5 py-md-3" id="bot-tab" data-bs-toggle="tab" data-bs-target="#bot" type="button" role="tab" onclick="switchSettingsTab('bot', event)">
                    <i class="fas fa-clock me-2"></i>{{ __('Sistem & Waktu') }}
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3 d-flex align-items-center gap-1 {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'text-danger' : '' }}" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance" type="button" role="tab" onclick="switchSettingsTab('maintenance', event)">
                    <i class="fas fa-tools me-1 text-warning"></i>{{ __('Mode Maintenance') }}
                    @if(($settings['maintenance_mode'] ?? '0') === '1')
                        <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">{{ __('AKTIF') }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3" id="vpn-tab" data-bs-toggle="tab" data-bs-target="#vpn" type="button" role="tab" onclick="switchSettingsTab('vpn', event)">
                    <i class="fas fa-server me-2"></i>{{ __('VPN Server') }}
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3" id="vcc-tab" data-bs-toggle="tab" data-bs-target="#vcc" type="button" role="tab" onclick="switchSettingsTab('vcc', event)">
                    <i class="fas fa-credit-card me-2"></i>{{ __('Pengaturan VCC') }}
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3" id="payment-tab" data-bs-toggle="tab" data-bs-target="#payment" type="button" role="tab" onclick="switchSettingsTab('payment', event)">
                    <i class="fas fa-qrcode me-2"></i>{{ __('Payment & QRIS') }}
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3 d-flex align-items-center gap-1" id="telegram-oidc-tab" data-bs-toggle="tab" data-bs-target="#telegram-oidc" type="button" role="tab" onclick="switchSettingsTab('telegram-oidc', event)">
                    <i class="fab fa-telegram me-1 text-primary"></i>{{ __('Sign in with Telegram') }}
                    @if(($telegramOidcSummary['effective_mode'] ?? '') === 'oidc')
                        <span class="badge bg-success rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">{{ __('OIDC') }}</span>
                    @elseif(($telegramOidcSummary['effective_mode'] ?? '') === 'misconfigured')
                        <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">{{ __('BELUM LENGKAP') }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3 d-flex align-items-center gap-1" id="google-oidc-tab" data-bs-toggle="tab" data-bs-target="#google-oidc" type="button" role="tab" onclick="switchSettingsTab('google-oidc', event)">
                    <i class="fab fa-google me-1 text-danger"></i>{{ __('Sign in with Google') }}
                    @if(($googleOidcSummary['effective_mode'] ?? '') === 'active')
                        <span class="badge bg-success rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">{{ __('AKTIF') }}</span>
                    @elseif(($googleOidcSummary['effective_mode'] ?? '') === 'misconfigured')
                        <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">{{ __('BELUM LENGKAP') }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item flex-shrink-0" role="presentation">
                <button class="nav-link fw-bold px-3 px-md-4 py-2.5 py-md-3" id="utils-tab" data-bs-toggle="tab" data-bs-target="#utils" type="button" role="tab" onclick="switchSettingsTab('utils', event)">
                    <i class="fas fa-tools me-2"></i>{{ __('Utilitas') }}
                </button>
            </li>
        </ul>

        <div class="tab-content" id="settingsTabContent">
            {{-- TAB: SISTEM & WAKTU --}}
            <div class="tab-pane fade show active" id="bot" role="tabpanel">
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.update') }}" method="POST" id="formTimerBot">
                            @csrf
                            <h5 class="fw-bold mb-1"><i class="fas fa-clock text-primary me-2"></i>{{ __('Atur Waktu Bot & Sistem') }}</h5>
                            <p class="text-muted small mb-3">{{ __('Atur wilayah waktu dan durasi waktu tunggu untuk status stok. Perubahan akan langsung berlaku untuk sistem website dan bot Telegram.') }}</p>
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold small">{{ __('Region Zona Waktu (Timezone)') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-primary-subtle border-0"><i class="fas fa-globe text-primary"></i></span>
                                    <select name="settings[system_timezone]" class="form-select" required>
                                        <option value="Asia/Jakarta" {{ ($settings['system_timezone'] ?? '') === 'Asia/Jakarta' ? 'selected' : '' }}>WIB - Asia/Jakarta (GMT+7)</option>
                                        <option value="Asia/Makassar" {{ ($settings['system_timezone'] ?? '') === 'Asia/Makassar' ? 'selected' : '' }}>WITA - Asia/Makassar (GMT+8)</option>
                                        <option value="Asia/Jayapura" {{ ($settings['system_timezone'] ?? '') === 'Asia/Jayapura' ? 'selected' : '' }}>WIT - Asia/Jayapura (GMT+9)</option>
                                        <option value="Asia/Singapore" {{ ($settings['system_timezone'] ?? '') === 'Asia/Singapore' ? 'selected' : '' }}>SGT - Asia/Singapore (GMT+8)</option>
                                        <option value="UTC" {{ ($settings['system_timezone'] ?? '') === 'UTC' ? 'selected' : '' }}>{{ __('UTC / GMT') }}</option>
                                    </select>
                                </div>
                                <div class="form-text">{!! __('Mengatur zona waktu untuk web admin, seller, dan pesan bot Telegram. Zona aktif saat ini: <strong>:timezone</strong> (Server: :time).', ['timezone' => $settings['system_timezone'] ?? 'UTC', 'time' => now()->timezone($settings['system_timezone'] ?? 'Asia/Jakarta')->format('Y-m-d H:i:s')]) !!}</div>
                            </div>

                             <div class="mb-4">
                                <label class="form-label fw-bold small">{{ __('Batas Waktu Pembayaran (Menit)') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-danger-subtle border-0"><i class="fas fa-stopwatch text-danger"></i></span>
                                    <input type="number" name="settings[checkout_expiry_minutes]" class="form-control" value="{{ $settings['checkout_expiry_minutes'] ?? 15 }}" min="1" max="1440" required>
                                    <span class="input-group-text bg-body-tertiary border-0 small text-muted">{{ __('menit') }}</span>
                                </div>
                                <div class="form-text">{{ __('Berapa lama pelanggan diberi waktu untuk melakukan pembayaran QRIS setelah pesanan dibuat sebelum pesanan kedaluwarsa dan stok dilepas kembali.') }}</div>
                            </div>

                            <div class="mb-4 border-top pt-4">
                                <h6 class="fw-bold mb-3"><i class="fas fa-cookie-bite me-1 text-secondary"></i> {{ __('Masa Aktif Sesi Cookie (Menit)') }}</h6>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Admin') }}</label>
                                        <div class="input-group">
                                            <input type="number" name="settings[session_lifetime_admin]" class="form-control" value="{{ $settings['session_lifetime_admin'] ?? 120 }}" min="1" max="525600" required>
                                            <span class="input-group-text small text-muted">{{ __('menit') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Seller') }}</label>
                                        <div class="input-group">
                                            <input type="number" name="settings[session_lifetime_seller]" class="form-control" value="{{ $settings['session_lifetime_seller'] ?? 1440 }}" min="1" max="525600" required>
                                            <span class="input-group-text small text-muted">{{ __('menit') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ __('Customer') }}</label>
                                        <div class="input-group">
                                            <input type="number" name="settings[session_lifetime_customer]" class="form-control" value="{{ $settings['session_lifetime_customer'] ?? 43200 }}" min="1" max="525600" required>
                                            <span class="input-group-text small text-muted">{{ __('menit') }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-text mt-2">{{ __('Atur berapa lama sesi cookie tetap aktif untuk masing-masing role sebelum pengguna harus login kembali (120 = 2 jam, 1440 = 1 hari, 43200 = 30 hari).') }}</div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">{{ __('Awaiting Benefits → Ready (Jam)') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-warning-subtle border-0"><i class="fas fa-hourglass-half text-warning"></i></span>
                                        <input type="number" name="settings[github_pack.awaiting_hours]" class="form-control" value="{{ $settings['github_pack.awaiting_hours'] ?? 78 }}" min="1" max="720" required>
                                        <span class="input-group-text bg-body-tertiary border-0 small text-muted">{{ __('jam') }}</span>
                                    </div>
                                    <div class="form-text">{!! __('Default: 78 jam. Berapa lama akun di <em>awaiting benefits</em> sebelum otomatis menjadi <em>ready</em>.') !!}</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">{{ __('Simpan Akun → Siap Diajukan (Jam)') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-info-subtle border-0"><i class="fas fa-save text-info"></i></span>
                                        <input type="number" name="settings[github_pack.save_hours]" class="form-control" value="{{ $settings['github_pack.save_hours'] ?? 80 }}" min="1" max="720" required>
                                        <span class="input-group-text bg-body-tertiary border-0 small text-muted">{{ __('jam') }}</span>
                                    </div>
                                    <div class="form-text">{!! __('Default: 80 jam. Berapa lama akun <em>simpan akun</em> ditahan sebelum bisa diajukan verifikasi.') !!}</div>
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary rounded-pill py-2 fw-bold">
                                    <i class="fas fa-save me-2"></i>{{ __('Simpan Pengaturan Waktu') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Card: Akses Fitur Tool 2FA Generator --}}
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.update') }}" method="POST">
                            @csrf
                            <h5 class="fw-bold mb-1"><i class="fas fa-shield-alt text-success me-2"></i>{{ __('Akses Menu Generator Kode 2FA') }}</h5>
                            <p class="text-muted small mb-3">{{ __('Tentukan siapa yang dapat melihat dan menggunakan menu Generator Kode 2FA di sidebar.') }}</p>

                            <div class="mb-3">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="settings[tool_2fa_access_mode]" id="mode_2fa_all" value="all" {{ ($settings['tool_2fa_access_mode'] ?? 'all') === 'all' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="mode_2fa_all">
                                        <strong>{{ __('Semua Pengguna (Default)') }}</strong>
                                        <div class="text-muted small">{{ __('Admin, Seller, dan Customer dapat mengakses menu Generator 2FA di sidebar secara bebas.') }}</div>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="settings[tool_2fa_access_mode]" id="mode_2fa_assigned" value="assigned" {{ ($settings['tool_2fa_access_mode'] ?? 'all') === 'assigned' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="mode_2fa_assigned">
                                        <strong>{{ __('Hanya Ditugaskan Admin (Custom Assignment)') }}</strong>
                                        <div class="text-muted small">{{ __('Hanya pengguna yang dicentang izin 2FA Generator pada menu Kelola Pelanggan / Kelola Seller yang dapat mengakses.') }}</div>
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary rounded-pill py-2.5 fw-bold">
                                    <i class="fas fa-save me-2"></i>{{ __('Simpan Pengaturan Akses 2FA') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TAB: MODE MAINTENANCE --}}
            <div class="tab-pane fade" id="maintenance" role="tabpanel">
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1"><i class="fas fa-tools text-warning me-2"></i>{{ __('Kontrol Mode Pemeliharaan (Maintenance Mode)') }}</h5>
                        <p class="text-muted small mb-4">{{ __('Saat mode maintenance aktif, seluruh pengguna non-admin (customer & seller) tidak dapat login atau mengakses website. Pengguna yang membuka web via Telegram atau browser akan langsung melihat halaman pemeliharaan tanpa menu/sidebar.') }}</p>

                        @php
                            $isMaintenanceActive = ($settings['maintenance_mode'] ?? '0') === '1';
                        @endphp

                        {{-- Visual Status Banner --}}
                        @if($isMaintenanceActive)
                            <div class="alert alert-danger border rounded-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.3rem;">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-danger">{{ __('MODE MAINTENANCE SEDANG AKTIF') }}</h6>
                                        <small class="text-secondary">{{ __('Hanya akun Administrator yang dapat login dan mengakses seluruh fitur website saat ini.') }}</small>
                                    </div>
                                </div>
                                <span class="badge bg-danger px-3 py-2 rounded-pill fw-bold">{{ __('AKTIF') }}</span>
                            </div>
                        @else
                            <div class="alert alert-success border rounded-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.3rem;">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-success">{{ __('WEBSITE BERJALAN NORMAL') }}</h6>
                                        <small class="text-secondary">{{ __('Mode maintenance tidak aktif. Seluruh pengguna dapat mengakses website dan login seperti biasa.') }}</small>
                                    </div>
                                </div>
                                <span class="badge bg-success px-3 py-2 rounded-pill fw-bold">{{ __('NORMAL') }}</span>
                            </div>
                        @endif

                        <form action="{{ route('admin.settings.update') }}" method="POST" id="formMaintenance">
                            @csrf
                            
                            {{-- Toggle Switch Card --}}
                            <div class="mb-4 bg-body-tertiary p-3 rounded-4 border">
                                <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0">
                                    <label class="form-check-label fw-bold cursor-pointer flex-grow-1" for="toggleMaintenance">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fas fa-power-off text-primary"></i>
                                            <span>{{ __('Aktifkan Mode Maintenance') }}</span>
                                        </div>
                                        <small class="text-muted fw-normal d-block mt-1">{{ __('Geser switch ini ke kanan untuk mengaktifkan pemeliharaan dan memblokir login non-admin.') }}</small>
                                    </label>
                                    <input type="hidden" name="settings[maintenance_mode]" value="0">
                                    <input class="form-check-input ms-3 fs-4" type="checkbox" role="switch" id="toggleMaintenance" name="settings[maintenance_mode]" value="1" {{ $isMaintenanceActive ? 'checked' : '' }} style="cursor: pointer;">
                                </div>
                            </div>

                            {{-- Maintenance Message Textarea --}}
                            <div class="mb-4">
                                <label class="form-label fw-bold small text-body" for="maintenanceMessage">
                                    <i class="fas fa-comment-dots text-primary me-1"></i> {{ __('Pesan Pemeliharaan (Maintenance Message)') }}
                                </label>
                                <textarea name="settings[maintenance_message]" id="maintenanceMessage" class="form-control" rows="4" placeholder="{{ __('Tuliskan pesan pemeliharaan yang akan dibaca pengguna...') }}" required>{{ $settings['maintenance_message'] ?? 'Website sedang dalam pemeliharaan sistem (Maintenance). Silakan kembali beberapa saat lagi.' }}</textarea>
                                <div class="form-text mt-1">
                                    {{ __('Pesan ini akan ditampilkan kepada customer dan seller saat membuka web via Telegram/browser atau saat mencoba login.') }}
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary rounded-pill py-2.5 fw-bold">
                                    <i class="fas fa-save me-2"></i>{{ __('Simpan Pengaturan Maintenance') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TAB: VPN SERVER --}}
            <div class="tab-pane fade" id="vpn" role="tabpanel">
                <div class="alert alert-primary border-0 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-radius: 16px;">
                    <div class="small">
                        <div class="fw-bold"><i class="fas fa-bolt me-1"></i>{{ __('Integrasi REST API v1 vpnxray-main (Multi-Server) Sudah Tersedia!') }}</div>
                        <div>{{ __('Direkomendasikan mengelola server & akun VPN via REST API terenkripsi HMAC-SHA256 (mendukung Create, Renew, Suspend, Unsuspend, Sync & Delete). Form SSH di bawah hanya fallback untuk VPS lawas.') }}</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.vpn-accounts.index', ['tab' => 'servers']) }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fas fa-server me-1"></i>{{ __('Kelola VPN (Server & Akun)') }}
                        </a>
                    </div>
                </div>
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.update') }}" method="POST">
                            @csrf
                            <h5 class="fw-bold mb-1 text-primary"><i class="fas fa-terminal me-2"></i>{{ __('Konfigurasi Fallback Legacy SSH (VPS Lawas)') }}</h5>
                            <p class="text-muted small mb-4">{{ __('Hanya digunakan otomatis jika belum ada Server VPN aktif di menu Server VPN (API).') }}</p>

                            <div class="row g-3 mb-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-bold small">{{ __('Alamat IP Server VPN') }}</label>
                                    <input type="text" name="settings[vpn_server_ip]" class="form-control" value="{{ $settings['vpn_server_ip'] ?? '' }}" placeholder="103.x.x.x">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">{{ __('Port SSH') }}</label>
                                    <input type="number" name="settings[vpn_server_port]" class="form-control" value="{{ $settings['vpn_server_port'] ?? '22' }}">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small">{{ __('Username SSH') }}</label>
                                <input type="text" name="settings[vpn_server_username]" class="form-control" value="{{ $settings['vpn_server_username'] ?? 'root' }}">
                                <div class="form-text">{{ __('Biasanya `root`.') }}</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small">{{ __('Kunci SSH (Private Key)') }}</label>
                                <textarea name="settings[vpn_server_ssh_key_raw]" class="form-control text-muted" rows="6" placeholder="{{ __('-----BEGIN OPENSSH PRIVATE KEY-----&#10;...&#10;-----END OPENSSH PRIVATE KEY-----') }}" style="font-family: monospace; font-size: 0.85rem;">{{ $settings['vpn_server_ssh_key_raw'] ?? '' }}</textarea>
                                <div class="form-text">{!! __('Paste isi dari file <em>Private Key</em> Anda (.pem / id_rsa) di sini. Kunci ini digunakan untuk autentikasi SSH ke VPS secara otomatis tanpa menggunakan password. Sistem akan menyimpan dan memanfaatkannya dengan aman.') !!}</div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary rounded-pill py-2 fw-bold">
                                    <i class="fas fa-save me-2"></i>{{ __('Simpan Konfigurasi VPN') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TAB: PAYMENT & QRIS --}}
            <div class="tab-pane fade" id="payment" role="tabpanel">
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1"><i class="fas fa-qrcode text-success me-2"></i>{{ __('Konfigurasi QRIS Dinamis') }}</h5>
                        <p class="text-muted small mb-4">{{ __('Sistem akan mengekstrak payload dari gambar QRIS yang diupload dan menggunakannya untuk generate QRIS dengan nominal dinamis pada saat checkout.') }}</p>

                        @php
                            $qrisPayload = $settings['qris_static_payload'] ?? null;
                            $qrisImagePath = $settings['qris_image_path'] ?? null;
                        @endphp

                        @if($qrisPayload)
                            <div class="alert alert-success border rounded-4 mb-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-check-circle fs-3 me-3 text-success"></i>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-success">{{ __('QRIS Dinamis Siap Digunakan') }}</h6>
                                        <small class="text-body">{{ __('Payload berhasil diekstrak dan siap untuk transaksi.') }}</small>
                                    </div>
                                </div>
                                
                                <div class="row align-items-center">
                                    <div class="col-sm-4 text-center mb-3 mb-sm-0">
                                        @if($qrisImagePath)
                                            <img src="{{ route('admin.settings.qris.image') }}" alt="{{ __('QRIS Tersimpan') }}" class="img-fluid rounded border p-2 bg-white" data-keep-white="true" style="max-height: 150px;">
                                        @else
                                            <div class="border rounded p-4 bg-body-tertiary text-muted">
                                                <i class="fas fa-image fs-1 mb-2"></i><br>
                                                <small>{{ __('Gambar disetup via Bot Telegram') }}</small>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-sm-8">
                                        <label class="form-label fw-bold small text-muted">{{ __('PAYLOAD EKSTRAK (RAW)') }}</label>
                                        <textarea class="form-control form-control-sm text-muted mb-3" rows="3" readonly>{{ $qrisPayload }}</textarea>
                                        
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="document.getElementById('qrisUploadForm').classList.toggle('d-none')">
                                                <i class="fas fa-exchange-alt me-1"></i> {{ __('Ganti QRIS') }}
                                            </button>
                                            <form action="{{ route('admin.settings.qris.delete') }}" method="POST" class="d-inline" id="formDeleteQris" onsubmit="confirmAction(event, '{{ __('Yakin ingin menghapus QRIS? QRIS statis dan payload akan dihapus dari sistem.') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                    <i class="fas fa-trash me-1"></i> {{ __('Hapus') }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <form action="{{ route('admin.settings.qris.upload') }}" method="POST" enctype="multipart/form-data" id="qrisUploadForm" class="d-none border-top pt-4 mt-2">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-muted small">{{ __('UPLOAD GAMBAR QRIS BARU') }}</label>
                                    <input type="file" name="qris_image" class="form-control" accept="image/png, image/jpeg, image/jpg" required>
                                    <small class="text-muted">{{ __('Format: JPG, PNG. Maksimal 2MB. Gambar harus cukup jelas agar kode QR bisa diekstrak.') }}</small>
                                </div>
                                <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-upload me-1"></i> {{ __('Upload & Ekstrak') }}</button>
                            </form>
                        @else
                            <div class="alert alert-warning border rounded-4 mb-4">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-exclamation-triangle fs-3 me-3 text-warning"></i>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-body">{{ __('QRIS Belum Dikonfigurasi') }}</h6>
                                        <small class="text-body">{{ __('Sistem belum memiliki referensi QRIS untuk checkout. Silakan upload gambar QRIS.') }}</small>
                                    </div>
                                </div>
                            </div>

                            <form action="{{ route('admin.settings.qris.upload') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-muted small">{{ __('UPLOAD GAMBAR QRIS') }}</label>
                                    <input type="file" name="qris_image" class="form-control" accept="image/png, image/jpeg, image/jpg" required>
                                    <small class="text-muted">{{ __('Format: JPG, PNG. Maksimal 2MB. Sistem akan otomatis membaca payload QRIS.') }}</small>
                                </div>
                                <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-upload me-2"></i>{{ __('Upload & Ekstrak') }}</button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- CARD: ANDROID LISTENER NOTIFIKASI MUTASI --}}
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.update') }}" method="POST">
                            @csrf
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fw-bold mb-1 text-primary"><i class="fas fa-mobile-screen-button me-2"></i>{{ __('Konfigurasi Android Listener (Auto-Reconcile)') }}</h5>
                                    <p class="text-muted small mb-0">{{ __('Aplikasi HP Android Listener membaca notifikasi uang masuk (BCA, Mandiri, BRI, QRIS, e-Wallet) dan memverifikasi pembayaran secara instan.') }}</p>
                                </div>
                                <span class="badge bg-success-subtle text-success px-3 py-1.5 rounded-pill fw-semibold border border-success-subtle">
                                    <i class="fas fa-bolt me-1"></i> {{ __('VERIFIKASI OTOMATIS') }}
                                </span>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">{{ __('ENDPOINT URL (MASUKKAN KE APLIKASI ANDROID)') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="fas fa-link text-primary"></i></span>
                                    <input type="text" id="listenerEndpointUrl" class="form-control bg-body-tertiary font-monospace small" value="{{ url('/listener/payment') }}" readonly>
                                    <button type="button" class="btn btn-outline-secondary px-3" onclick="copyListenerValue('listenerEndpointUrl', 'URL Endpoint')">
                                        <i class="fas fa-copy me-1"></i> {{ __('Salin') }}
                                    </button>
                                </div>
                                <div class="form-text small">{{ __('Pastikan endpoint ini diisi pada kolom Target URL di aplikasi Android Listener.') }}</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">{{ __('SHARED SECRET KEY (HMAC SHA-256 SIGNATURE)') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="fas fa-key text-warning"></i></span>
                                    <input type="password" id="listenerSharedSecretInput" name="settings[listener_shared_secret]" class="form-control font-monospace" value="{{ $settings['listener_shared_secret'] ?? env('LISTENER_SHARED_SECRET', 'change-me') }}" placeholder="{{ __('Masukkan Secret Key...') }}" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="toggleSecretVisibility('listenerSharedSecretInput', 'eyeIconSecret')">
                                        <i class="fas fa-eye" id="eyeIconSecret"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary px-3" onclick="copyListenerValue('listenerSharedSecretInput', 'Secret Key')">
                                        <i class="fas fa-copy me-1"></i> {{ __('Salin') }}
                                    </button>
                                </div>
                                <div class="form-text small">{!! __('Kunci rahasia bersama ini digunakan untuk memvalidasi header <code>X-Signature</code> (HMAC SHA-256). Masukkan nilai yang sama persis di aplikasi Android Listener.') !!}</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4 pt-2 border-top">
                                <div class="small text-muted">
                                    <i class="fas fa-shield-halved text-success me-1"></i> {{ __('Mendukung proteksi anti-replay (X-Timestamp) & idempotent duplicate check.') }}
                                </div>
                                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                                    <i class="fas fa-save me-1"></i> {{ __('Simpan Kunci Listener') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.update') }}" method="POST">
                            @csrf
                            <h5 class="fw-bold mb-1"><i class="fas fa-cog text-secondary me-2"></i>{{ __('Pengaturan Payment Lainnya') }}</h5>
                            <p class="text-muted small mb-3">{{ __('Konfigurasi variabel dan parameter tambahan.') }}</p>

                            @php
                                $hasPaymentSettings = false;
                            @endphp
                            @foreach($settings as $key => $val)
                                @if((str_contains(strtolower($key), 'payment') || str_contains(strtolower($key), 'api') || str_contains(strtolower($key), 'pay')) && !str_contains(strtolower($key), 'qris'))
                                @php $hasPaymentSettings = true; @endphp
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-muted small">{{ strtoupper(str_replace(['_', '.'], ' ', $key)) }}</label>
                                    <input type="text" name="settings[{{ $key }}]" class="form-control" value="{{ $val }}">
                                </div>
                                @endif
                            @endforeach
                            
                            @if(!$hasPaymentSettings)
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-info-circle fs-3 mb-2"></i>
                                    <p class="mb-0">{{ __('Tidak ada pengaturan parameter payment tambahan.') }}</p>
                                </div>
                            @endif

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-secondary rounded-pill py-2 fw-bold">
                                    <i class="fas fa-save me-2"></i>{{ __('Simpan Variabel Payment') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TAB: UTILITAS --}}
            <div class="tab-pane fade" id="utils" role="tabpanel">
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1 text-danger"><i class="fas fa-tools me-2"></i>{{ __('Utilitas & Pemeliharaan Sistem') }}</h5>
                        <p class="text-muted small mb-3">{{ __('Jalankan aksi pemeliharaan sistem secara manual jika cron job/scheduler di server hosting Anda tidak aktif.') }}</p>
                        
                        <div class="d-flex flex-column gap-2">
                            <form action="{{ route('admin.settings.run-held-funds') }}" method="POST" class="m-0" onsubmit="confirmAction(event, '{{ __('Jalankan pencarian dan pelepasan saldo garansi yang telah habis masa berlakunya sekarang?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-warning rounded-pill w-100 fw-bold py-2 text-start px-3 d-flex justify-content-between align-items-center">
                                    <span><i class="fas fa-hand-holding-usd me-2"></i>{{ __('Jalankan Pencairan Saldo Garansi (funds:release-held)') }}</span>
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </form>
                            
                            <form action="{{ route('admin.settings.run-release-expired') }}" method="POST" class="m-0" onsubmit="confirmAction(event, '{{ __('Jalankan pelepasan stok dari pesanan yang kedaluwarsa sekarang?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary rounded-pill w-100 fw-bold py-2 text-start px-3 d-flex justify-content-between align-items-center">
                                    <span><i class="fas fa-hourglass-end me-2"></i>{{ __('Batalkan Pesanan Expired & Lepas Stok (orders:release-expired)') }}</span>
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: PENGATURAN VCC --}}
            <div class="tab-pane fade" id="vcc" role="tabpanel">
                <div class="card border rounded-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; font-size: 1.25rem;">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0">{{ __('Pengaturan Layanan VCC (Virtual Credit Card)') }}</h5>
                                <p class="text-muted small mb-0">{{ __('Kelola master daftar layanan yang dapat digunakan untuk produk VCC pada website.') }}</p>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 rounded-4 p-3 small mb-4">
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>{{ __('Cara Kerja Produk VCC:') }}</strong>
                            {{ __('Ketika Admin atau Seller menambahkan produk dengan toggle "Jadikan Produk VCC" aktif, mereka dapat memilih layanan apa saja yang di-accept dari daftar di bawah. Setiap 1 data kartu VCC yang diunggah ke stok produk tersebut akan secara otomatis di-generate menjadi slot stok untuk masing-masing layanan yang dipilih (1 layanan = 1 stok).') }}
                        </div>

                        <form action="{{ route('admin.settings.update') }}" method="POST">
                            @csrf
                            <input type="hidden" name="settings_tab" value="vcc">

                            <div class="mb-4">
                                <label class="form-label fw-bold text-body">{{ __('Daftar Layanan VCC yang Diterima') }}</label>
                                <p class="text-muted small mb-2">{{ __('Masukkan daftar layanan yang diakomodasi untuk transaksi VCC (misal: Shopee, Lazada, DigitalOcean, Linode, Vultr, Google Cloud, AWS, PayPal, OpenAI).') }}</p>
                                
                                @php
                                    $vccServices = \App\Models\BotSetting::getVccServicesList();
                                @endphp

                                <div class="p-3 rounded-4 border bg-body-tertiary mb-3">
                                    <div class="d-flex flex-wrap gap-2 mb-3" id="vccServicesBadgeContainer">
                                        @foreach($vccServices as $service)
                                            <span class="badge bg-body-tertiary text-body border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2 vcc-service-pill" data-service="{{ $service }}">
                                                <i class="fas fa-check-circle text-primary"></i>
                                                <span class="fw-semibold">{{ $service }}</span>
                                                <button type="button" class="btn-close btn-close-sm" style="font-size: 0.65rem;" onclick="removeVccService('{{ $service }}')"></button>
                                            </span>
                                        @endforeach
                                    </div>

                                    <div class="input-group">
                                        <input type="text" id="newVccServiceInput" class="form-control" placeholder="{{ __('Ketik nama layanan baru (misal: Netflix, DigitalOcean)...') }}" onkeydown="if(event.key === 'Enter'){event.preventDefault(); addNewVccService();}">
                                        <button type="button" class="btn btn-outline-primary fw-semibold px-3" onclick="addNewVccService()">
                                            <i class="fas fa-plus me-1"></i>{{ __('Tambah Layanan') }}
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-muted">{{ __('Editor Baris (1 Layanan per Baris):') }}</label>
                                    <textarea name="vcc_services_input" id="vccServicesTextarea" rows="6" class="form-control font-monospace" placeholder="Shopee&#10;Lazada&#10;DigitalOcean&#10;Linode&#10;Vultr" oninput="syncVccServicesFromTextarea()">{{ implode("\n", $vccServices) }}</textarea>
                                    <div class="form-text small">{{ __('Daftar badge di atas dan kotak teks ini saling tersinkronisasi otomatis. Klik Simpan Pengaturan di bawah untuk menerapkan.') }}</div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                                    <i class="fas fa-save me-1"></i> {{ __('Simpan Pengaturan VCC') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- TAB: SIGN IN WITH TELEGRAM (OIDC) --}}
            <div class="tab-pane fade" id="telegram-oidc" role="tabpanel">
                @php
                    $oidcSum = $telegramOidcSummary ?? [];
                    $oidcMode = $oidcSum['effective_mode'] ?? 'bot_deeplink';
                    $oidcSourceLabel = match($oidcSum['source'] ?? 'none') {
                        'database' => __('Database (Konfigurasi Sistem)'),
                        'env' => __('File web/.env'),
                        'database+env' => __('Database + web/.env (Tersinkron)'),
                        default => __('Belum Dikonfigurasi'),
                    };
                @endphp

                {{-- Status Banner --}}
                @if($oidcMode === 'oidc')
                    <div class="alert alert-success border rounded-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                <i class="fab fa-telegram-plane"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-success">{{ __('SIGN IN WITH TELEGRAM (OIDC) AKTIF') }}</h6>
                                <small class="text-secondary">{{ __('Login & penautan Telegram memakai protokol resmi OAuth 2.0 / OIDC + PKCE. Sumber:') }} <strong>{{ $oidcSourceLabel }}</strong></small>
                            </div>
                        </div>
                        <span class="badge bg-success px-3 py-2 rounded-pill fw-bold">{{ __('OIDC AKTIF') }}</span>
                    </div>
                @elseif($oidcMode === 'misconfigured')
                    <div class="alert alert-danger border rounded-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-danger">{{ __('OIDC DIPILIH TETAPI KREDENSIAL BELUM LENGKAP') }}</h6>
                                <small class="text-secondary">{{ __('Lengkapi Client ID dan Client Secret dari @BotFather agar pengguna dapat login via Sign in with Telegram.') }}</small>
                            </div>
                        </div>
                        <span class="badge bg-danger px-3 py-2 rounded-pill fw-bold">{{ __('PERLU KONFIGURASI') }}</span>
                    </div>
                @else
                    <div class="alert alert-warning border rounded-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                <i class="fas fa-robot"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-warning-emphasis">{{ __('MODE FALLBACK: BOT DEEP-LINK KONVENSIONAL') }}</h6>
                                <small class="text-secondary">{{ __('Isi Client ID & Client Secret dari @BotFather di bawah untuk mengaktifkan Sign in with Telegram 1-klik (OIDC).') }}</small>
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">{{ __('FALLBACK') }}</span>
                    </div>
                @endif

                {{-- Panduan Copy-Paste @BotFather --}}
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-1"><i class="fas fa-key text-primary me-2"></i>{{ __('Nilai Wajib untuk @BotFather (Bot Settings → Login Widget)') }}</h6>
                        <p class="text-muted small mb-3">{{ __('Salin kedua nilai berikut persis ke pengaturan Login Widget di @BotFather. Pastikan Trusted Origin selalu menyertakan skema https:// agar tidak ditandai merah.') }}</p>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-bold">{{ __('Redirect URI (Must match exactly)') }}</label>
                                <div class="input-group">
                                    <input type="text" id="oidcCopyRedirectUri" class="form-control font-monospace small" value="{{ $oidcSum['redirect_uri_effective'] ?? route('auth.telegram.oidc.callback') }}" readonly>
                                    <button type="button" class="btn btn-outline-primary fw-semibold" onclick="copyListenerValue('oidcCopyRedirectUri', 'Redirect URI')">
                                        <i class="fas fa-copy me-1"></i>{{ __('Salin') }}
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">{{ __('Trusted Origin') }}</label>
                                <div class="input-group">
                                    <input type="text" id="oidcCopyTrustedOrigin" class="form-control font-monospace small" value="{{ $oidcSum['trusted_origin'] ?? url('/') }}" readonly>
                                    <button type="button" class="btn btn-outline-primary fw-semibold" onclick="copyListenerValue('oidcCopyTrustedOrigin', 'Trusted Origin')">
                                        <i class="fas fa-copy me-1"></i>{{ __('Salin') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Konfigurasi Sign in with Telegram (OIDC) --}}
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h5 class="fw-bold mb-1"><i class="fab fa-telegram text-primary me-2"></i>{{ __('Pengaturan Sign in with Telegram (OIDC)') }}</h5>
                                <p class="text-muted small mb-0">{{ __('Pengaturan disimpan aman di database (Client Secret terenkripsi) dan langsung berlaku tanpa restart. Anda juga dapat mengelolanya dari SSH melalui command:') }} <code>jualan telegram-login-config</code></p>
                            </div>
                        </div>

                        @if($errors->hasAny(['auth_driver', 'client_id', 'client_secret', 'redirect_uri', 'scopes', 'token_auth_method']))
                            <div class="alert alert-danger rounded-3 small mb-3">
                                <ul class="mb-0 ps-3">
                                    @foreach(['auth_driver', 'client_id', 'client_secret', 'redirect_uri', 'scopes', 'token_auth_method'] as $errField)
                                        @foreach($errors->get($errField) as $errMsg)
                                            <li>{{ $errMsg }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('admin.settings.telegram-oidc.update') }}" method="POST" id="formTelegramOidc">
                            @csrf

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">{{ __('Mode Autentikasi Telegram (Driver)') }}</label>
                                    <select name="auth_driver" class="form-select" required>
                                        @php $curDriver = old('auth_driver', $oidcSum['driver'] ?? 'auto'); @endphp
                                        <option value="auto" {{ $curDriver === 'auto' ? 'selected' : '' }}>{{ __('Auto (OIDC jika terisi, fallback Bot Deep-Link) — Rekomendasi') }}</option>
                                        <option value="oidc" {{ $curDriver === 'oidc' ? 'selected' : '' }}>{{ __('OIDC Saja (Sign in with Telegram resmi)') }}</option>
                                        <option value="both" {{ $curDriver === 'both' ? 'selected' : '' }}>{{ __('OIDC Utama + Tampilkan Link Fallback Bot') }}</option>
                                        <option value="bot_deeplink" {{ $curDriver === 'bot_deeplink' ? 'selected' : '' }}>{{ __('Bot Deep-Link Konvensional Saja') }}</option>
                                    </select>
                                    <div class="form-text small">{{ __('Telegram Mini App (initData) tetap berjalan otomatis di semua mode.') }}</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">{{ __('Metode Autentikasi Token Endpoint') }}</label>
                                    @php $curTokenMethod = old('token_auth_method', $oidcSum['token_auth_method'] ?? 'client_secret_basic'); @endphp
                                    <select name="token_auth_method" class="form-select" required>
                                        <option value="client_secret_basic" {{ $curTokenMethod === 'client_secret_basic' ? 'selected' : '' }}>client_secret_basic ({{ __('HTTP Basic Auth — Default') }})</option>
                                        <option value="client_secret_post" {{ $curTokenMethod === 'client_secret_post' ? 'selected' : '' }}>client_secret_post ({{ __('POST Form Body') }})</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-bold small">{{ __('Client ID (Bot ID Numerik)') }}</label>
                                    <input type="text" name="client_id" class="form-control font-monospace" inputmode="numeric" value="{{ old('client_id', $oidcSum['client_id'] ?? '') }}" placeholder="Contoh: 8710350745">
                                    <div class="form-text small">{{ __('Salin Client ID dari menu Login Widget di @BotFather.') }}</div>
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label fw-bold small d-flex align-items-center justify-content-between">
                                        <span>{{ __('Client Secret') }}</span>
                                        @if($oidcSum['has_client_secret'] ?? false)
                                            <span class="badge bg-success-subtle text-success fw-semibold">
                                                <i class="fas fa-lock me-1"></i>{{ __('Tersimpan:') }} {{ $oidcSum['client_secret_masked'] ?? '••••••' }} ({{ $oidcSum['client_secret_source'] ?? '' }})
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary fw-semibold">{{ __('Belum diisi') }}</span>
                                        @endif
                                    </label>
                                    <div class="input-group">
                                        <input type="password" name="client_secret" id="oidcClientSecretInput" class="form-control font-monospace" autocomplete="new-password" placeholder="{{ ($oidcSum['has_client_secret'] ?? false) ? __('Kosongkan jika tetap memakai Client Secret tersimpan...') : __('Tempel Client Secret dari @BotFather...') }}">
                                        <button type="button" class="btn btn-outline-secondary" onclick="toggleSecretVisibility('oidcClientSecretInput', 'oidcSecretEyeIcon')" title="{{ __('Tampilkan / Sembunyikan') }}">
                                            <i class="fas fa-eye" id="oidcSecretEyeIcon"></i>
                                        </button>
                                    </div>
                                    @if($oidcSum['has_db_secret'] ?? false)
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="clear_db_secret" value="1" id="clearDbSecretCheck">
                                            <label class="form-check-label small text-danger" for="clearDbSecretCheck">{{ __('Hapus Client Secret yang tersimpan di database (kembali pakai .env jika ada)') }}</label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-bold small">{{ __('Custom Redirect URI (Opsional)') }}</label>
                                    <input type="url" name="redirect_uri" class="form-control font-monospace small" value="{{ old('redirect_uri', $oidcSum['redirect_uri_configured'] ?? '') }}" placeholder="{{ $oidcSum['default_redirect_uri'] ?? route('auth.telegram.oidc.callback') }}">
                                    <div class="form-text small">{{ __('Kosongkan agar otomatis mengikuti URL callback domain aktif di atas.') }}</div>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label fw-bold small">{{ __('OIDC Scopes') }}</label>
                                    <input type="text" name="scopes" class="form-control font-monospace small" value="{{ old('scopes', $oidcSum['scopes'] ?? 'openid profile telegram:bot_access') }}" placeholder="openid profile telegram:bot_access">
                                    <div class="form-text small">{{ __('Scope telegram:bot_access memudahkan izin notifikasi bot otomatis.') }}</div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="bg-body-tertiary p-3 rounded-4 border h-100">
                                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0">
                                            <label class="form-check-label fw-bold small flex-grow-1" for="toggleOidcAutoRegister" style="cursor: pointer;">
                                                <span>{{ __('Izinkan Auto-Register User Baru') }}</span>
                                                <small class="text-muted fw-normal d-block mt-1">{{ __('Pengunjung baru yang login via Sign in with Telegram otomatis dibuatkan akun customer (anti-ATO & anti-spam IP tetap aktif).') }}</small>
                                            </label>
                                            <input type="hidden" name="allow_auto_register" value="0">
                                            <input class="form-check-input ms-3 fs-5" type="checkbox" role="switch" id="toggleOidcAutoRegister" name="allow_auto_register" value="1" {{ old('allow_auto_register', ($oidcSum['allow_auto_register'] ?? true) ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="bg-body-tertiary p-3 rounded-4 border h-100">
                                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0">
                                            <label class="form-check-label fw-bold small flex-grow-1" for="toggleOidcTotp" style="cursor: pointer;">
                                                <span>{{ __('Wajibkan 2FA TOTP Authenticator') }}</span>
                                                <small class="text-muted fw-normal d-block mt-1">{{ __('Jika akun mengaktifkan Google Authenticator / Authy, tetap minta kode 6-digit TOTP setelah login Telegram OIDC.') }}</small>
                                            </label>
                                            <input type="hidden" name="require_totp_2fa" value="0">
                                            <input class="form-check-input ms-3 fs-5" type="checkbox" role="switch" id="toggleOidcTotp" name="require_totp_2fa" value="1" {{ old('require_totp_2fa', ($oidcSum['require_totp_2fa'] ?? true) ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <button type="button" id="btnTestTelegramOidc" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold" onclick="runTelegramOidcTest()">
                                    <i class="fas fa-stethoscope me-1"></i>{{ __('Tes Koneksi OIDC & JWKS') }}
                                </button>
                                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                                    <i class="fas fa-save me-1"></i>{{ __('Simpan Pengaturan Sign in with Telegram') }}
                                </button>
                            </div>
                        </form>

                        {{-- Hasil Tes Koneksi Live --}}
                        <div id="oidcTestResultBox" class="mt-4 {{ session('telegram_oidc_test_result') ? '' : 'd-none' }}">
                            @if(session('telegram_oidc_test_result'))
                                @php $tr = session('telegram_oidc_test_result'); @endphp
                                <div class="alert {{ !empty($tr['success']) ? 'alert-success' : 'alert-warning' }} border-0 rounded-4 mb-0">
                                    <div class="fw-bold mb-2">{{ $tr['message'] ?? '' }}</div>
                                    <ul class="mb-0 small ps-3">
                                        @foreach($tr['checks'] ?? [] as $chk)
                                            <li>
                                                <span class="fw-semibold {{ !empty($chk['ok']) ? 'text-success' : 'text-danger' }}">{{ !empty($chk['ok']) ? '[OK]' : '[GAGAL]' }} {{ $chk['label'] }}:</span>
                                                {{ $chk['detail'] }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        @if(($oidcSum['source'] ?? 'none') === 'database' || ($oidcSum['source'] ?? 'none') === 'database+env')
                            <hr class="my-4 opacity-25">
                            <form action="{{ route('admin.settings.telegram-oidc.update') }}" method="POST" onsubmit="confirmAction(event, '{{ __('Hapus semua override Sign in with Telegram di database agar kembali mengikuti web/.env?') }}', '{{ __('Reset Override Telegram') }}')">
                                @csrf
                                <input type="hidden" name="reset_to_env" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    <i class="fas fa-undo me-1"></i>{{ __('Reset Override DB (Gunakan Nilai web/.env)') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TAB: SIGN IN WITH GOOGLE (OAUTH 2.0 / OIDC) --}}
            <div class="tab-pane fade" id="google-oidc" role="tabpanel">
                @php
                    $gSum = $googleOidcSummary ?? [];
                    $gMode = $gSum['effective_mode'] ?? 'disabled';
                    $gSourceLabel = match($gSum['source'] ?? 'none') {
                        'database' => __('Database (Admin Web)'),
                        'database+env' => __('Database (override) + web/.env'),
                        'env' => __('web/.env'),
                        default => __('Belum dikonfigurasi'),
                    };
                @endphp

                @if($gMode === 'active')
                    <div class="alert alert-success border rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                <i class="fab fa-google text-success fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-success">{{ __('SIGN IN WITH GOOGLE (OIDC) AKTIF') }}</h6>
                                <small class="text-secondary">{{ __('Tombol Login & Daftar dengan Google tampil di halaman masuk dan halaman Profil. Sumber:') }} <strong>{{ $gSourceLabel }}</strong></small>
                            </div>
                        </div>
                        <span class="badge bg-success px-3 py-2 rounded-pill fw-bold">{{ __('AKTIF') }}</span>
                    </div>
                @elseif($gMode === 'misconfigured')
                    <div class="alert alert-danger border rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                <i class="fas fa-exclamation-triangle text-danger fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-danger">{{ __('GOOGLE OAUTH DIAKTIFKAN TETAPI KREDENSIAL BELUM LENGKAP') }}</h6>
                                <small class="text-secondary">{{ __('Isi Client ID dan Client Secret dari Google Cloud Console di bawah agar tombol Google dapat berfungsi.') }}</small>
                            </div>
                        </div>
                        <span class="badge bg-danger px-3 py-2 rounded-pill fw-bold">{{ __('PERLU KONFIGURASI') }}</span>
                    </div>
                @else
                    <div class="alert alert-info border rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                <i class="fab fa-google text-primary fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-primary">{{ __('SIGN IN WITH GOOGLE NONAKTIF') }}</h6>
                                <small class="text-secondary">{{ __('Isi kredensial OAuth 2.0 Web Client dari Google Cloud Console lalu aktifkan toggle di bawah untuk menampilkan tombol Google.') }}</small>
                            </div>
                        </div>
                        <span class="badge bg-secondary px-3 py-2 rounded-pill fw-bold">{{ __('NONAKTIF') }}</span>
                    </div>
                @endif

                {{-- Panduan Salin URI untuk Google Cloud Console --}}
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-1"><i class="fas fa-cloud text-primary me-2"></i>{{ __('URL Wajib di Google Cloud Console (Credentials → OAuth 2.0 Web Client)') }}</h6>
                        <p class="small text-muted mb-3">{{ __('Salin persis kedua nilai berikut ke bagian Authorized JavaScript origins & Authorized redirect URIs pada OAuth Client Anda di console.cloud.google.com.') }}</p>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-bold text-secondary mb-1">{{ __('Authorized Redirect URI') }}</label>
                                <div class="input-group">
                                    <input type="text" id="googleCopyRedirectUri" class="form-control font-monospace small" value="{{ $gSum['redirect_uri_effective'] ?? route('auth.google.oidc.callback') }}" readonly>
                                    <button type="button" class="btn btn-outline-primary fw-semibold" onclick="copyListenerValue('googleCopyRedirectUri', 'Google Redirect URI')">
                                        <i class="fas fa-copy me-1"></i>{{ __('Salin') }}
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-secondary mb-1">{{ __('Authorized JavaScript Origin') }}</label>
                                <div class="input-group">
                                    <input type="text" id="googleCopyOrigin" class="form-control font-monospace small" value="{{ $gSum['authorized_origin'] ?? url('/') }}" readonly>
                                    <button type="button" class="btn btn-outline-primary fw-semibold" onclick="copyListenerValue('googleCopyOrigin', 'Google Origin')">
                                        <i class="fas fa-copy me-1"></i>{{ __('Salin') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Konfigurasi Sign in with Google (OIDC) --}}
                <div class="card border mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1"><i class="fab fa-google text-danger me-2"></i>{{ __('Pengaturan Sign in with Google (OAuth 2.0 / OIDC)') }}</h5>
                        <p class="small text-muted mb-4">{{ __('Kredensial Client Secret dienkripsi otomatis dengan Laravel Crypt sebelum disimpan ke database.') }}</p>

                        <form action="{{ route('admin.settings.google-oidc.update') }}" method="POST">
                            @csrf
                            <div class="p-3 rounded-4 border mb-4 d-flex align-items-center justify-content-between gap-3" style="background: var(--surface-container-low);">
                                <label class="form-check-label fw-bold small flex-grow-1 mb-0" for="toggleGoogleOidcEnabled" style="cursor: pointer;">
                                    {{ __('Aktifkan Sign in with Google') }}
                                    <small class="text-muted fw-normal d-block mt-0.5">{{ __('Menampilkan tombol "Lanjutkan dengan Google" di halaman Login, Daftar, dan menu Akun Tertaut di Profil.') }}</small>
                                </label>
                                <div class="form-check form-switch m-0 flex-shrink-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="toggleGoogleOidcEnabled" name="enabled" value="1" {{ old('enabled', ($gSum['enabled'] ?? false) ? '1' : '0') == '1' ? 'checked' : '' }}>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">{{ __('Google Client ID') }}</label>
                                    <input type="text" name="client_id" class="form-control font-monospace small" value="{{ old('client_id', $gSum['client_id'] ?? '') }}" placeholder="1234567890-xxxx.apps.googleusercontent.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small d-flex align-items-center justify-content-between">
                                        <span>{{ __('Google Client Secret') }}</span>
                                        @if($gSum['has_client_secret'] ?? false)
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                                {{ __('Tersimpan') }} ({{ $gSum['client_secret_source'] }})
                                            </span>
                                        @endif
                                    </label>
                                    <div class="input-group">
                                        <input type="password" id="googleClientSecretInput" name="client_secret" class="form-control font-monospace small" autocomplete="new-password" placeholder="{{ ($gSum['has_client_secret'] ?? false) ? __('Biarkan kosong untuk mempertahankan secret saat ini...') : __('Masukkan Client Secret (GOCSPX-...)') }}">
                                        <button type="button" class="btn btn-outline-secondary" onclick="toggleSecretVisibility('googleClientSecretInput', 'googleSecretEyeIcon')" title="{{ __('Tampilkan / Sembunyikan') }}">
                                            <i class="fas fa-eye" id="googleSecretEyeIcon"></i>
                                        </button>
                                    </div>
                                    @if($gSum['has_db_secret'] ?? false)
                                        <div class="form-check mt-1.5">
                                            <input class="form-check-input" type="checkbox" id="chkClearGoogleSecret" name="clear_db_secret" value="1">
                                            <label class="form-check-label small text-danger" for="chkClearGoogleSecret">{{ __('Hapus Client Secret dari database (fallback ke web/.env)') }}</label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-bold small">{{ __('Redirect URI Override (Opsional)') }}</label>
                                    <input type="url" name="redirect_uri" class="form-control font-monospace small" value="{{ old('redirect_uri', $gSum['redirect_uri_configured'] ?? '') }}" placeholder="{{ $gSum['default_redirect_uri'] ?? route('auth.google.oidc.callback') }}">
                                    <small class="text-muted">{{ __('Kosongkan untuk memakai URL callback otomatis berdasarkan domain aktif.') }}</small>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-bold small">{{ __('OIDC Scopes') }}</label>
                                    <input type="text" name="scopes" class="form-control font-monospace small" value="{{ old('scopes', $gSum['scopes'] ?? 'openid email profile') }}" placeholder="openid email profile">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small">{{ __('Kebijakan Jika Email Google Sama dengan Akun Lama') }}</label>
                                @php $currentEmailPolicy = old('existing_email_policy', $gSum['existing_email_policy'] ?? 'require_manual_link'); @endphp
                                <select name="existing_email_policy" class="form-select">
                                    <option value="require_manual_link" {{ $currentEmailPolicy === 'require_manual_link' ? 'selected' : '' }}>
                                        {{ __('Wajib Tautkan Manual di Profil (Direkomendasikan — Anti Pre-Account Takeover)') }}
                                    </option>
                                    <option value="auto_link_customer" {{ $currentEmailPolicy === 'auto_link_customer' ? 'selected' : '' }}>
                                        {{ __('Auto-Link Khusus Customer (Email Terverifikasi Google; Admin & Seller Tetap Manual)') }}
                                    </option>
                                </select>
                                <small class="text-muted d-block mt-1">{{ __('Untuk keamanan, akun Admin dan Seller selalu wajib menautkan Google secara manual dari dalam halaman Profil.') }}</small>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="p-3 rounded-4 border h-100 d-flex align-items-center justify-content-between gap-2">
                                        <label class="form-check-label fw-bold small flex-grow-1 mb-0" for="toggleGoogleAutoRegister" style="cursor: pointer;">
                                            {{ __('Auto-Register Akun Baru') }}
                                            <small class="text-muted fw-normal d-block mt-1">{{ __('Buat akun pelanggan baru secara otomatis jika akun Google belum terdaftar (tetap tunduk pada anti-spam IP).') }}</small>
                                        </label>
                                        <div class="form-check form-switch m-0 flex-shrink-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="toggleGoogleAutoRegister" name="allow_auto_register" value="1" {{ old('allow_auto_register', ($gSum['allow_auto_register'] ?? true) ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-4 border h-100 d-flex align-items-center justify-content-between gap-2">
                                        <label class="form-check-label fw-bold small flex-grow-1 mb-0" for="toggleGoogleTotp" style="cursor: pointer;">
                                            {{ __('Tetap Wajibkan 2FA TOTP') }}
                                            <small class="text-muted fw-normal d-block mt-1">{{ __('Jika akun mengaktifkan Google Authenticator / Authy, tetap minta kode 6-digit TOTP setelah login Google.') }}</small>
                                        </label>
                                        <div class="form-check form-switch m-0 flex-shrink-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="toggleGoogleTotp" name="require_totp_2fa" value="1" {{ old('require_totp_2fa', ($gSum['require_totp_2fa'] ?? true) ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <button type="button" id="btnTestGoogleOidc" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold" onclick="runGoogleOidcTest()">
                                    <i class="fas fa-stethoscope me-1"></i>{{ __('Tes Koneksi OIDC & JWKS') }}
                                </button>
                                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                                    <i class="fas fa-save me-1"></i>{{ __('Simpan Pengaturan Sign in with Google') }}
                                </button>
                            </div>
                        </form>

                        {{-- Hasil Tes Koneksi Live Google --}}
                        <div id="googleOidcTestResultBox" class="mt-4 {{ session('google_oidc_test_result') ? '' : 'd-none' }}">
                            @if(session('google_oidc_test_result'))
                                @php $gtr = session('google_oidc_test_result'); @endphp
                                <div class="alert {{ !empty($gtr['success']) ? 'alert-success' : 'alert-warning' }} border-0 rounded-4 mb-0">
                                    <div class="fw-bold mb-2">{{ $gtr['message'] ?? '' }}</div>
                                    <ul class="mb-0 small ps-3">
                                        @foreach($gtr['checks'] ?? [] as $chk)
                                            <li>
                                                <span class="fw-semibold {{ !empty($chk['ok']) ? 'text-success' : 'text-danger' }}">{{ !empty($chk['ok']) ? '[OK]' : '[GAGAL]' }} {{ $chk['label'] }}:</span>
                                                {{ $chk['detail'] }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        @if(($gSum['source'] ?? 'none') === 'database' || ($gSum['source'] ?? 'none') === 'database+env')
                            <hr class="my-4 opacity-25">
                            <form action="{{ route('admin.settings.google-oidc.update') }}" method="POST" onsubmit="confirmAction(event, @js(__('Hapus semua override Sign in with Google di database agar kembali mengikuti web/.env?')), '{{ __('Reset Override Google') }}')">
                                @csrf
                                <input type="hidden" name="reset_to_env" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    <i class="fas fa-undo me-1"></i>{{ __('Reset Override DB (Gunakan Nilai web/.env)') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function syncVccServicesFromTextarea() {
        const textarea = document.getElementById('vccServicesTextarea');
        const container = document.getElementById('vccServicesBadgeContainer');
        if (!textarea || !container) return;

        const lines = textarea.value.split('\n').map(s => s.trim()).filter(s => s.length > 0);
        const unique = [...new Set(lines)];

        container.innerHTML = '';
        unique.forEach(service => {
            const span = document.createElement('span');
            span.className = 'badge bg-body-tertiary text-body border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2 vcc-service-pill';
            span.setAttribute('data-service', service);
            span.innerHTML = `<i class="fas fa-check-circle text-primary"></i>
                <span class="fw-semibold">${escapeHtml(service)}</span>
                <button type="button" class="btn-close btn-close-sm" style="font-size: 0.65rem;" onclick="removeVccService('${escapeHtml(service)}')"></button>`;
            container.appendChild(span);
        });
    }

    function removeVccService(name) {
        const textarea = document.getElementById('vccServicesTextarea');
        if (!textarea) return;
        let lines = textarea.value.split('\n').map(s => s.trim()).filter(s => s.length > 0 && s.toLowerCase() !== name.toLowerCase());
        textarea.value = lines.join('\n');
        syncVccServicesFromTextarea();
    }

    function addNewVccService() {
        const input = document.getElementById('newVccServiceInput');
        const textarea = document.getElementById('vccServicesTextarea');
        if (!input || !textarea) return;
        const val = input.value.trim();
        if (!val) return;

        let lines = textarea.value.split('\n').map(s => s.trim()).filter(s => s.length > 0);
        if (!lines.some(s => s.toLowerCase() === val.toLowerCase())) {
            lines.push(val);
            textarea.value = lines.join('\n');
            syncVccServicesFromTextarea();
        }
        input.value = '';
    }

    function escapeHtml(text) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
    function switchSettingsTab(tabId, event) {
        if (event) {
            event.preventDefault();
        }

        // 1. Update button active states
        const allButtons = document.querySelectorAll('#settingsTab button');
        allButtons.forEach(btn => {
            const target = btn.getAttribute('data-bs-target');
            if (target === '#' + tabId) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
            } else {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            }
        });

        // 2. Update tab pane visibility
        const allPanes = document.querySelectorAll('#settingsTabContent > .tab-pane');
        allPanes.forEach(pane => {
            if (pane.id === tabId) {
                pane.classList.add('show', 'active');
                pane.style.setProperty('display', 'block', 'important');
            } else {
                pane.classList.remove('show', 'active');
                pane.style.setProperty('display', 'none', 'important');
            }
        });

        // 3. Update URL hash
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, null, '#' + tabId);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Activate tab from URL hash on load if present
        const hash = window.location.hash ? window.location.hash.replace('#', '') : '';
        if (hash && document.getElementById(hash)) {
            switchSettingsTab(hash);
        }
    });

    window.addEventListener('hashchange', function() {
        const hash = window.location.hash ? window.location.hash.replace('#', '') : '';
        if (hash && document.getElementById(hash)) {
            switchSettingsTab(hash);
        }
    });

    function copyListenerValue(elementId, label) {
        const input = document.getElementById(elementId);
        if (!input) return;
        const text = input.value;
        const msg = label + ' ' + '{{ __('berhasil disalin ke clipboard!') }}';
        if (typeof window.m3CopyText === 'function') {
            window.m3CopyText(text, msg);
        } else if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                if (typeof window.m3Notify === 'function') window.m3Notify(msg, 'success');
            });
        } else {
            input.select();
            document.execCommand('copy');
            if (typeof window.m3Notify === 'function') window.m3Notify(msg, 'success');
        }
    }

    function toggleSecretVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    async function runTelegramOidcTest() {
        const btn = document.getElementById('btnTestTelegramOidc');
        const box = document.getElementById('oidcTestResultBox');
        if (!btn || !box) return;

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>{{ __("Menguji koneksi...") }}';
        box.classList.remove('d-none');
        box.innerHTML = '<div class="alert alert-info border-0 rounded-4 mb-0 small"><i class="fas fa-spinner fa-spin me-1"></i>{{ __("Menghubungi oauth.telegram.org & memvalidasi kunci RSA JWKS...") }}</div>';

        try {
            const resp = await fetch('{{ route("admin.settings.telegram-oidc.test") }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            const data = await resp.json();
            const checks = Array.isArray(data.checks) ? data.checks : [];
            const itemsHtml = checks.map(c => {
                const cls = c.ok ? 'text-success' : 'text-danger';
                const badge = c.ok ? '[OK]' : '[GAGAL]';
                return `<li><span class="fw-semibold ${cls}">${badge} ${escapeHtml(String(c.label || ''))}:</span> ${escapeHtml(String(c.detail || ''))}</li>`;
            }).join('');

            box.innerHTML = `<div class="alert ${data.success ? 'alert-success' : 'alert-warning'} border-0 rounded-4 mb-0">
                <div class="fw-bold mb-2">${escapeHtml(String(data.message || ''))}</div>
                <ul class="mb-0 small ps-3">${itemsHtml}</ul>
            </div>`;
        } catch (err) {
            box.innerHTML = `<div class="alert alert-danger border-0 rounded-4 mb-0 small">{{ __("Gagal menjalankan tes koneksi OIDC:") }} ${escapeHtml(String(err.message || err))}</div>`;
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    async function runGoogleOidcTest() {
        const btn = document.getElementById('btnTestGoogleOidc');
        const box = document.getElementById('googleOidcTestResultBox');
        if (!btn || !box) return;

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>' + @js(__('Menguji koneksi...'));
        box.classList.remove('d-none');
        box.innerHTML = '<div class="alert alert-info border-0 rounded-4 mb-0 small"><i class="fas fa-spinner fa-spin me-1"></i>' + @js(__('Menghubungi accounts.google.com & memvalidasi kunci RSA JWKS Google...')) + '</div>';

        try {
            const resp = await fetch(@js(route('admin.settings.google-oidc.test')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @js(csrf_token())
                }
            });
            const data = await resp.json();
            const checks = Array.isArray(data.checks) ? data.checks : [];
            const itemsHtml = checks.map(c => {
                const cls = c.ok ? 'text-success' : 'text-danger';
                const badge = c.ok ? '[OK]' : '[GAGAL]';
                return `<li><span class="fw-semibold ${cls}">${badge} ${escapeHtml(String(c.label || ''))}:</span> ${escapeHtml(String(c.detail || ''))}</li>`;
            }).join('');

            box.innerHTML = `<div class="alert ${data.success ? 'alert-success' : 'alert-warning'} border-0 rounded-4 mb-0">
                <div class="fw-bold mb-2">${escapeHtml(String(data.message || ''))}</div>
                <ul class="mb-0 small ps-3">${itemsHtml}</ul>
            </div>`;
        } catch (err) {
            box.innerHTML = `<div class="alert alert-danger border-0 rounded-4 mb-0 small">` + @js(__('Gagal menjalankan tes koneksi Google OIDC:')) + ` ${escapeHtml(String(err.message || err))}</div>`;
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
</script>
@endpush
