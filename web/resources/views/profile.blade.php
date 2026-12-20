@extends('layouts.app')

@section('title', __('Profil Saya'))
@section('page_subtitle', __('Profil'))

@section('content')
<div class="container-fluid px-0">
    <!-- Alert Flash Notifications -->
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-4 mb-3" role="alert">
            <div class="d-flex align-items-center mb-1">
                <i class="fas fa-exclamation-circle me-2 fs-5"></i>
                <strong>{{ __('Terdapat kesalahan pada inputan Anda:') }}</strong>
            </div>
            <ul class="mb-0 ps-3 mt-1 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Profile Header Card (Figma M3 Squircle 28px) -->
    <div class="m3-profile-header-card">
        <div class="row g-4 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3 gap-md-4">
                    <div class="m3-profile-avatar-circle overflow-hidden">
                        @if(Auth::user()->avatar)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url(Auth::user()->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            {{ strtoupper(substr(Auth::user()->full_name ?? Auth::user()->username ?? 'U', 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h2 class="h4 fw-bold mb-0 text-body">
                                {{ Auth::user()->full_name ?? Auth::user()->username ?? __('Pengguna') }}
                            </h2>
                            <span class="badge rounded-pill bg-primary-subtle text-primary fw-semibold px-2.5 py-1" style="font-size: 0.72rem;">
                                <i class="fas fa-user-tag me-1"></i>{{ strtoupper(Auth::user()->role ?? 'CUSTOMER') }}
                            </span>
                            @if(Auth::user()->two_factor_enabled)
                                <span class="badge rounded-pill bg-success-subtle text-success fw-semibold px-2.5 py-1" style="font-size: 0.72rem;">
                                    <i class="fas fa-shield-alt me-1"></i>{{ __('2FA Aktif') }}
                                </span>
                            @else
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary fw-semibold px-2.5 py-1" style="font-size: 0.72rem;">
                                    <i class="fas fa-shield-alt me-1"></i>{{ __('2FA Nonaktif') }}
                                </span>
                            @endif
                        </div>
                        @if(Auth::user()->username)
                            <div class="text-secondary small mb-2">@_{{ Auth::user()->username }}</div>
                        @endif
                        <div class="d-flex align-items-center gap-2">
                            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                                    <i class="fas fa-sign-out-alt me-1"></i>{{ __('Keluar Akun') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Connected Accounts Quick Card -->
            <div class="col-lg-4">
                <div class="m3-data-row-card d-flex flex-column gap-2">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-0.5">
                            <span class="small text-muted fw-semibold d-flex align-items-center gap-1.5">
                                <i class="fab fa-telegram text-primary"></i> {{ __('Koneksi Telegram') }}
                            </span>
                            @if(Auth::user()->telegram_id)
                                <span class="badge rounded-pill bg-success-subtle text-success px-2 py-0.5" style="font-size: 0.72rem;">
                                    <i class="fas fa-check me-1"></i>{{ __('Terhubung') }}
                                </span>
                            @else
                                <span class="badge rounded-pill bg-warning-subtle text-warning px-2 py-0.5" style="font-size: 0.72rem;">
                                    <i class="fas fa-exclamation me-1"></i>{{ __('Belum') }}
                                </span>
                            @endif
                        </div>
                        <div class="fw-semibold text-body small">
                            ID: {{ Auth::user()->telegram_id ?: __('Tidak Terhubung') }}
                        </div>
                    </div>
                    @if(($googleOidcEnabled ?? false) || Auth::user()->google_id)
                    <div class="pt-2 border-top" style="border-color: var(--outline-variant) !important;">
                        <div class="d-flex justify-content-between align-items-center mb-0.5">
                            <span class="small text-muted fw-semibold d-flex align-items-center gap-1.5">
                                <i class="fab fa-google text-danger"></i> {{ __('Akun Google') }}
                            </span>
                            @if(Auth::user()->google_id)
                                <span class="badge rounded-pill bg-success-subtle text-success px-2 py-0.5" style="font-size: 0.72rem;">
                                    <i class="fas fa-check me-1"></i>{{ __('Terhubung') }}
                                </span>
                            @else
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary px-2 py-0.5" style="font-size: 0.72rem;">
                                    {{ __('Belum') }}
                                </span>
                            @endif
                        </div>
                        <div class="fw-semibold text-body small text-truncate">
                            {{ Auth::user()->google_email ?: (Auth::user()->google_id ? __('Tertaut') : __('Tidak Terhubung')) }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- M3 Subnav Tabs (Figma Expressive Horizontal Flat Navigation) -->
    <div class="m3-profile-tabs-nav" id="profile-tab" role="tablist">
        <button class="m3-profile-tab-btn active" id="tab-informasi-btn" data-bs-toggle="pill" data-bs-target="#tab-informasi" type="button" role="tab">
            <i class="fas fa-user-edit"></i> {{ __('Data Profil') }}
        </button>
        <button class="m3-profile-tab-btn" id="tab-keamanan-btn" data-bs-toggle="pill" data-bs-target="#tab-keamanan" type="button" role="tab">
            <i class="fas fa-key"></i> {{ __('Sandi & 2FA') }}
        </button>
        <button class="m3-profile-tab-btn" id="tab-telegram-btn" data-bs-toggle="pill" data-bs-target="#tab-telegram" type="button" role="tab">
            <i class="fas fa-link"></i> {{ __('Akun Tertaut') }}
        </button>
        <button class="m3-profile-tab-btn" id="tab-geolokasi-btn" data-bs-toggle="pill" data-bs-target="#tab-geolokasi" type="button" role="tab">
            <i class="fas fa-shield-alt"></i> {{ __('Keamanan IP') }}
        </button>
        <button class="m3-profile-tab-btn" id="tab-tema-btn" data-bs-toggle="pill" data-bs-target="#tab-tema" type="button" role="tab">
            <i class="fas fa-palette"></i> {{ __('Tema & Warna') }}
        </button>
    </div>

    <!-- Tab Content Panes -->
    <div class="tab-content" id="profile-tabContent">
        <!-- Tab 1: Data Profil -->
        <div class="tab-pane fade show active" id="tab-informasi" role="tabpanel">
            <div class="m3-profile-section-card">
                <!-- Summary View Container -->
                <div id="profile-summary-view" style="{{ $errors->any() ? 'display: none;' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0 text-body">{{ __('Informasi Akun') }}</h5>
                            <small class="text-secondary">{{ __('Data identitas akun terdaftar Anda') }}</small>
                        </div>
                        <button type="button" id="btn-toggle-edit-profile" class="btn btn-primary rounded-pill px-3 py-1.5 fw-semibold btn-sm">
                            <i class="fas fa-user-edit me-1"></i> {{ __('Edit Profil') }}
                        </button>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="m3-data-row-card">
                                <div class="small text-muted fw-semibold mb-1">
                                    <i class="fas fa-user me-1.5 text-primary"></i>{{ __('Nama Lengkap') }}
                                </div>
                                <div class="fw-semibold text-body">{{ Auth::user()->full_name }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="m3-data-row-card">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="small text-muted fw-semibold">
                                        <i class="fas fa-at me-1.5 text-primary"></i>{{ __('Username') }}
                                    </div>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">
                                        <i class="fas fa-lock me-1"></i>{{ __('Permanen') }}
                                    </span>
                                </div>
                                <div class="fw-semibold text-body">{{ Auth::user()->username }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="m3-data-row-card">
                                <div class="small text-muted fw-semibold mb-1">
                                    <i class="fas fa-envelope me-1.5 text-primary"></i>{{ __('Alamat Email') }}
                                </div>
                                <div class="fw-semibold text-body">{{ Auth::user()->email ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="m3-data-row-card">
                                <div class="small text-muted fw-semibold mb-1">
                                    <i class="fab fa-telegram me-1.5 text-primary"></i>{{ __('Telegram ID') }}
                                </div>
                                <div class="fw-semibold text-body d-flex align-items-center gap-2">
                                    <span>{{ Auth::user()->telegram_id ?: '-' }}</span>
                                    @if(Auth::user()->telegram_id)
                                        <span class="badge rounded-pill bg-success-subtle text-success" style="font-size: 0.72rem;">
                                            <i class="fas fa-check-circle me-1"></i>{{ __('Tertaut') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Form Container -->
                <div id="profile-edit-form-container" style="{{ $errors->any() ? '' : 'display: none;' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0 text-body">{{ __('Edit Informasi Akun') }}</h5>
                            <small class="text-secondary">{{ __('Perbarui nama lengkap, email, atau tautkan akun Telegram Anda') }}</small>
                        </div>
                        <button type="button" id="btn-cancel-edit-profile" class="btn btn-outline-secondary rounded-pill btn-sm px-3 fw-semibold">
                            <i class="fas fa-times me-1"></i> {{ __('Batal') }}
                        </button>
                    </div>

                    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-muted">{{ __('Foto Profil (Avatar)') }}</label>
                                <input type="file" name="avatar" class="form-control rounded-3" accept="image/*">
                                <div class="form-text small text-muted"><i class="fas fa-info-circle me-1"></i>{{ __('Format: JPG, PNG, WEBP, GIF. Maks: 2MB.') }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">{{ __('Nama Lengkap') }}</label>
                                <input type="text" name="full_name" class="form-control rounded-3" required value="{{ old('full_name', Auth::user()->full_name) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">
                                    {{ __('Username') }}
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary ms-1" style="font-size: 0.65rem;">
                                        <i class="fas fa-lock me-1"></i>{{ __('Permanen') }}
                                    </span>
                                </label>
                                <input type="text" class="form-control rounded-3 bg-body-tertiary text-muted" value="{{ Auth::user()->username }}" readonly disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">{{ __('Alamat Email') }}</label>
                                <input type="email" name="email" class="form-control rounded-3" value="{{ old('email', Auth::user()->email) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">
                                    {{ __('Telegram ID') }}
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary ms-1" style="font-size: 0.65rem;">
                                        <i class="fas fa-shield-alt me-1"></i>{{ __('Via Bot') }}
                                    </span>
                                </label>
                                <input type="text" class="form-control rounded-3 bg-body-tertiary text-muted" value="{{ Auth::user()->telegram_id ?: __('Belum terhubung') }}" readonly disabled>
                                <div class="form-text small mt-1">{{ __('Tautkan atau lepas akun Telegram melalui tab Integrasi Telegram.') }}</div>
                            </div>
                            <div class="col-12 mt-4 d-flex gap-2">
                                <button type="submit" id="btn-save-profile" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                    <i class="fas fa-save me-1"></i> {{ __('Simpan Perubahan') }}
                                </button>
                                <button type="button" id="btn-cancel-edit-profile-bottom" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold">
                                    {{ __('Batal') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab 2: Sandi & 2FA -->
        <div class="tab-pane fade" id="tab-keamanan" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="m3-profile-section-card h-100">
                        <h5 class="fw-bold mb-1 text-body">
                            <i class="fas fa-lock me-2 text-primary"></i>{{ __('Pengaturan Kata Sandi') }}
                        </h5>
                        <p class="small text-secondary mb-3">
                            {{ __('Atur kata sandi untuk login konvensional menggunakan Username dan Password.') }}
                        </p>

                        <form action="{{ route('profile.password.update') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                @if(Auth::user()->has_custom_password)
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-muted">{{ __('Kata Sandi Saat Ini') }}</label>
                                    <input type="password" name="current_password" class="form-control rounded-3" required placeholder="{{ __('Masukkan kata sandi saat ini...') }}">
                                </div>
                                @endif
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted">{{ __('Kata Sandi Baru') }}</label>
                                    <input type="password" name="password" class="form-control rounded-3" required placeholder="{{ __('Minimal 8 karakter (huruf, angka, simbol)') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted">{{ __('Ulangi Kata Sandi') }}</label>
                                    <input type="password" name="password_confirmation" class="form-control rounded-3" required>
                                </div>
                                <div class="col-12 mt-3">
                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                        <i class="fas fa-key me-1"></i> {{ __('Perbarui Kata Sandi') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="m3-security-banner h-100 d-flex flex-column justify-content-between" data-m3-island="profile-security">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="fas fa-shield-alt fa-lg"></i>
                                <h5 class="fw-bold mb-0">{{ __('Verifikasi Dua Langkah (2FA)') }}</h5>
                            </div>
                            <p class="small mb-3 opacity-90">
                                {{ __('Kirim kode OTP konfirmasi keamanan langsung ke Telegram Anda setiap kali mendeteksi aktivitas masuk baru.') }}
                            </p>
                            <div class="p-2.5 rounded-3 mb-3" style="background: color-mix(in srgb, currentColor 12%, transparent);">
                                <small class="fw-semibold d-block">
                                    {{ __('Status OTP:') }} 
                                    <span class="badge {{ Auth::user()->two_factor_enabled ? 'bg-success text-white' : 'bg-secondary text-white' }} ms-1">
                                        {{ Auth::user()->two_factor_enabled ? __('Aktif') : __('Nonaktif') }}
                                    </span>
                                </small>
                            </div>
                        </div>

                        <form action="{{ route('profile.2fa.toggle') }}" method="POST" class="no-loader" data-m3-soft-form="true" data-m3-soft-title="{{ __('Verifikasi Dua Langkah (2FA)') }}">
                            @csrf
                            <button type="submit" class="btn {{ Auth::user()->two_factor_enabled ? 'btn-light text-danger' : 'btn-dark' }} rounded-pill w-100 fw-semibold py-2">
                                {{ Auth::user()->two_factor_enabled ? __('Nonaktifkan 2FA') : __('Aktifkan 2FA Sekarang') }}
                            </button>
                        </form>
                    </div>
                </div>

                {{-- TOTP Authenticator App 2FA (RFC 6238) + Recovery Codes --}}
                <div class="col-12">
                    <div class="m3-profile-section-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-mobile-screen-button text-primary fa-lg"></i>
                                <h5 class="fw-bold mb-0 text-body">{{ __('Authenticator App 2FA (TOTP)') }}</h5>
                            </div>
                            <span class="badge rounded-pill px-3 py-1.5 {{ Auth::user()->totp_enabled ? 'bg-success' : 'bg-secondary' }}">
                                {{ Auth::user()->totp_enabled ? __('Aktif') : __('Nonaktif') }}
                            </span>
                        </div>
                        <p class="small text-secondary mb-3">
                            {{ __('Gunakan Google Authenticator, Authy, atau 1Password untuk verifikasi login yang tetap bekerja offline meski Bot Telegram sedang gangguan.') }}
                        </p>

                        @if(session('totp_recovery_codes_once'))
                            @php $onceCodes = session('totp_recovery_codes_once'); @endphp
                            <div class="p-3 rounded-4 border border-warning bg-warning bg-opacity-10 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="fw-bold text-body small">
                                        <i class="fas fa-triangle-exclamation text-warning me-1"></i>
                                        {{ __('Simpan Kode Pemulihan Ini Sekarang (Hanya Ditampilkan Sekali)') }}
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold" id="btnCopyRecoveryCodes">
                                        <i class="fas fa-copy me-1"></i>{{ __('Salin Semua') }}
                                    </button>
                                </div>
                                <div class="row g-2" id="totpRecoveryCodesGrid">
                                    @foreach($onceCodes as $rc)
                                        <div class="col-6 col-sm-3">
                                            <div class="p-2 rounded-3 text-center fw-bold font-monospace small border" style="background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">{{ $rc }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if(!Auth::user()->totp_enabled)
                            @if(!empty($pendingTotpSecret) && !empty($pendingTotpUri))
                                <div class="p-3.5 rounded-4 border mb-3" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-4 text-center">
                                            <div class="d-inline-flex p-2.5 rounded-4 bg-white border shadow-sm" data-keep-white="true">
                                                <canvas id="totpQrCanvas" data-otpauth="{{ $pendingTotpUri }}" width="180" height="180"></canvas>
                                            </div>
                                            <div class="small text-muted mt-1.5">{{ __('Pindai dengan Authenticator App') }}</div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="fw-semibold text-body small mb-1">{{ __('Atau masukkan kunci rahasia (Base32) secara manual:') }}</div>
                                            <div class="input-group mb-3">
                                                <input type="text" class="form-control font-monospace fw-semibold" id="pendingTotpSecretInput" value="{{ $pendingTotpSecret }}" readonly>
                                                <button type="button" class="btn btn-outline-primary" id="btnCopyTotpSecret">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </div>

                                            <form action="{{ route('profile.totp.confirm') }}" method="POST" class="d-flex flex-wrap gap-2 align-items-end">
                                                @csrf
                                                <div class="flex-grow-1">
                                                    <label class="form-label small fw-semibold text-muted mb-1">{{ __('Masukkan kode 6 digit dari aplikasi untuk mengaktifkan') }}</label>
                                                    <input type="text" name="totp_code" class="form-control font-monospace fw-bold" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required>
                                                </div>
                                                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                                    <i class="fas fa-check me-1"></i>{{ __('Verifikasi & Aktifkan') }}
                                                </button>
                                            </form>

                                            <form action="{{ route('profile.totp.cancel') }}" method="POST" class="mt-2">
                                                @csrf
                                                <button type="submit" class="btn btn-link btn-sm text-secondary text-decoration-none p-0">
                                                    {{ __('Batalkan penyiapan') }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <form action="{{ route('profile.totp.init') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                        <i class="fas fa-qrcode me-1.5"></i>{{ __('Siapkan Authenticator App (TOTP)') }}
                                    </button>
                                </form>
                            @endif
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-4 border mb-3" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                                <div>
                                    <div class="fw-semibold text-body small">{{ __('Sisa Kode Pemulihan (Recovery Codes)') }}</div>
                                    <small class="text-secondary">{{ __(':count kode pemulihan masih tersedia untuk login darurat.', ['count' => $recoveryCodesRemaining ?? 0]) }}</small>
                                </div>
                                <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-1.5 fw-bold">{{ $recoveryCodesRemaining ?? 0 }} / 8</span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <form action="{{ route('profile.totp.recovery-codes') }}" method="POST" class="p-3 rounded-4 border h-100" style="border-color: var(--outline-variant) !important;">
                                        @csrf
                                        <div class="fw-semibold small text-body mb-1">{{ __('Buat Ulang Kode Pemulihan') }}</div>
                                        <small class="text-muted d-block mb-2">{{ __('Masukkan kode 6 digit Authenticator untuk membuat 8 kode baru.') }}</small>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="verification_code" class="form-control font-monospace" placeholder="000000" maxlength="6" required>
                                            <button type="submit" class="btn btn-outline-primary fw-semibold">{{ __('Buat Ulang') }}</button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    <form action="{{ route('profile.totp.disable') }}" method="POST" class="p-3 rounded-4 border h-100" style="border-color: var(--outline-variant) !important;">
                                        @csrf
                                        <div class="fw-semibold small text-danger mb-1">{{ __('Nonaktifkan Authenticator App') }}</div>
                                        <small class="text-muted d-block mb-2">{{ __('Masukkan kode 6 digit atau kode pemulihan untuk menonaktifkan.') }}</small>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="verification_code" class="form-control font-monospace" placeholder="000000 / XXXX-XXXX" maxlength="20" required>
                                            <button type="submit" class="btn btn-outline-danger fw-semibold">{{ __('Nonaktifkan') }}</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 3: Akun Tertaut (Telegram & Google) -->
        <div class="tab-pane fade" id="tab-telegram" role="tabpanel">
            <div class="d-flex flex-column gap-3">
                <div class="m3-profile-section-card">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="fab fa-telegram text-primary fa-lg"></i>
                        <h5 class="fw-bold mb-0 text-body">{{ __('Kaitan Akun Telegram Bot') }}</h5>
                    </div>
                    <p class="small text-secondary mb-3">
                        {{ __('Menautkan akun Telegram memungkinkan Anda menerima notifikasi transaksi, lisensi akun otomatis, dan akses obrolan instan.') }}
                    </p>

                    @if(Auth::user()->telegram_id)
                        <div class="m3-data-row-card mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fab fa-telegram fa-2x text-primary"></i>
                                <div>
                                    <div class="fw-bold text-success">{{ __('Akun Telegram Terhubung') }}</div>
                                    <div class="small text-secondary">{{ __('ID Telegram:') }} <strong>{{ Auth::user()->telegram_id }}</strong></div>
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('profile.telegram.unlink') }}" method="POST">
                            @csrf
                            <button type="button" class="btn btn-outline-danger rounded-pill px-4 fw-semibold" onclick="confirmAction(event, @js(__('Apakah Anda yakin ingin melepas kaitan akun Telegram Anda?')))">
                                <i class="fas fa-unlink me-1"></i> {{ __('Lepas Kaitan Telegram') }}
                            </button>
                        </form>
                    @else
                        <div class="m3-data-row-card mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                <div>
                                    <div class="fw-bold text-warning">{{ __('Akun Belum Terhubung ke Telegram') }}</div>
                                    <small class="text-secondary">
                                        @if($telegramOidcEnabled ?? false)
                                            {{ __('Klik tombol di bawah untuk menautkan akun Telegram secara instan (1 klik) melalui verifikasi resmi Telegram.') }}
                                        @else
                                            {{ __('Klik tombol di bawah untuk membuka bot Telegram dan mengaitkan akun secara instan.') }}
                                        @endif
                                    </small>
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('profile.telegram.link') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                <i class="fab fa-telegram me-1"></i> {{ __('Tautkan Akun Telegram Sekarang') }}
                            </button>
                        </form>
                    @endif
                </div>

                @if(($googleOidcEnabled ?? false) || Auth::user()->google_id)
                <div class="m3-profile-section-card">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                            <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                            <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 0 0 0 10.76l3.98-3.09z"/>
                            <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                        </svg>
                        <h5 class="fw-bold mb-0 text-body">{{ __('Kaitan Akun Google') }}</h5>
                    </div>
                    <p class="small text-secondary mb-3">
                        {{ __('Menautkan akun Google memungkinkan Anda masuk 1 klik ke akun ini tanpa harus mengetik kata sandi, sambil tetap menjaga riwayat pesanan dan saldo Anda.') }}
                    </p>

                    @if(Auth::user()->google_id)
                        <div class="m3-data-row-card mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fab fa-google fa-2x text-danger"></i>
                                <div class="min-w-0">
                                    <div class="fw-bold text-success">{{ __('Akun Google Terhubung') }}</div>
                                    <div class="small text-secondary text-break">{{ __('Email Google:') }} <strong>{{ Auth::user()->google_email ?: Auth::user()->email }}</strong></div>
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('profile.google.unlink') }}" method="POST">
                            @csrf
                            <button type="button" class="btn btn-outline-danger rounded-pill px-4 fw-semibold" onclick="confirmAction(event, @js(__('Apakah Anda yakin ingin melepas kaitan akun Google Anda?')))">
                                <i class="fas fa-unlink me-1"></i> {{ __('Lepas Kaitan Google') }}
                            </button>
                        </form>
                    @else
                        <div class="m3-data-row-card mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fab fa-google fa-2x text-secondary opacity-75"></i>
                                <div>
                                    <div class="fw-bold text-body">{{ __('Akun Belum Terhubung ke Google') }}</div>
                                    <small class="text-secondary">
                                        {{ __('Klik tombol di bawah untuk menautkan akun Google secara aman melalui verifikasi OAuth 2.0 resmi Google.') }}
                                    </small>
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('profile.google.link') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                                <i class="fab fa-google me-1"></i> {{ __('Tautkan Akun Google Sekarang') }}
                            </button>
                        </form>
                    @endif
                </div>
                @endif
            </div>
        </div>

        <!-- Tab 4: Keamanan IP -->
        <div class="tab-pane fade" id="tab-geolokasi" role="tabpanel">
            <div class="m3-profile-section-card">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="fas fa-globe text-primary fa-lg"></i>
                    <h5 class="fw-bold mb-0 text-body">{{ __('Informasi Keamanan & Sesi') }}</h5>
                </div>
                <p class="small text-secondary mb-3">
                    {{ __('Pencatatan alamat IP dan wilayah untuk memantau keamanan aktivitas login akun Anda.') }}
                </p>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="m3-data-row-card">
                            <small class="text-muted d-block fw-semibold mb-1">{{ __('IP Pendaftaran:') }}</small>
                            <strong class="text-body">{{ Auth::user()->registration_ip ?: __('Tidak tercatat') }}</strong>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="m3-data-row-card">
                            <small class="text-muted d-block fw-semibold mb-1">{{ __('Negara Asal (IP Terakhir):') }}</small>
                            <strong class="text-primary">{{ Auth::user()->last_login_country ?: __('Indonesia (Lokal)') }}</strong>
                        </div>
                    </div>
                </div>

                <div class="m3-data-row-card d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <div class="fw-semibold text-body mb-0.5">{{ __('Riwayat Sesi Login') }}</div>
                        <small class="text-muted">{{ __('Lihat daftar perangkat aktif dan log akses akun Anda.') }}</small>
                    </div>
                    <a href="{{ route('profile.logins') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold text-nowrap">
                        <i class="fas fa-history me-1"></i> {{ __('Lihat Log Sesi') }}
                    </a>
                </div>

                {{-- Manajemen Sesi Aktif ("Keluar dari Semua Perangkat Lain") --}}
                <div class="pt-3 border-top" data-m3-island="profile-sessions" style="border-color: var(--outline-variant) !important;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0.5 text-body">
                                <i class="fas fa-laptop-code text-primary me-1.5"></i>{{ __('Perangkat & Sesi Aktif') }}
                            </h6>
                            <small class="text-secondary">{{ __('Cabut sesi mencurigakan atau keluar dari seluruh perangkat lain sekaligus.') }}</small>
                        </div>
                        @if(isset($activeSessions) && $activeSessions->count() > 1)
                            <form action="{{ route('profile.sessions.revoke-others') }}" method="POST" class="m-0 no-loader" data-m3-soft-form="true" data-m3-soft-title="{{ __('Sesi Aktif') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 py-1.5 fw-semibold">
                                    <i class="fas fa-right-from-bracket me-1"></i>{{ __('Keluar dari Semua Perangkat Lain') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @forelse($activeSessions ?? collect() as $sess)
                            @php $isCurrentSess = isset($currentSessionId) && $sess->isCurrent($currentSessionId); @endphp
                            <div class="m3-data-row-card d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: var(--primary-container); color: var(--primary);">
                                        <i class="fas {{ str_contains((string) $sess->device_label, 'Android') || str_contains((string) $sess->device_label, 'iOS') ? 'fa-mobile-screen' : 'fa-desktop' }}"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-body small d-flex align-items-center gap-2">
                                            <span>{{ $sess->device_label ?: __('Perangkat Tidak Dikenal') }}</span>
                                            @if($isCurrentSess)
                                                <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;">{{ __('Perangkat Ini') }}</span>
                                            @endif
                                        </div>
                                        <div class="small text-secondary" style="font-size: 0.78rem;">
                                            <i class="fas fa-network-wired me-1"></i>{{ $sess->ip_address ?: '-' }}
                                            · <i class="fas fa-location-dot me-1"></i>{{ $sess->location_label ?: __('Tidak diketahui') }}
                                            · <i class="far fa-clock me-1"></i>{{ optional($sess->last_active_at)->diffForHumans() ?: '-' }}
                                        </div>
                                    </div>
                                </div>
                                @if(!$isCurrentSess)
                                    <form action="{{ route('profile.sessions.revoke', $sess->id) }}" method="POST" class="m-0 no-loader" data-m3-soft-form="true" data-m3-soft-title="{{ __('Cabut Sesi') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.76rem;">
                                            <i class="fas fa-ban me-1"></i>{{ __('Cabut') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="text-muted small py-2">{{ __('Sesi perangkat Anda akan tercatat otomatis pada aktivitas berikutnya.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 5: Personalisasi Tema & Palet Warna -->
        <div class="tab-pane fade" id="tab-tema" role="tabpanel">
            <div class="m3-profile-section-card">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="fas fa-palette text-primary fa-lg"></i>
                    <h5 class="fw-bold mb-0 text-body">{{ __('Personalisasi Warna Palet (Material You)') }}</h5>
                </div>
                <p class="small text-secondary mb-4">
                    {{ __('Pilih warna aksen utama yang Anda sukai. Warna pilihan Anda akan langsung diterapkan ke seluruh elemen tombol, badge, dan kontainer website.') }}
                </p>

                @php
                    $currentPalette = Auth::user()->theme_color ?: '#65558f';
                    $presets = [
                        ['name' => __('Lavender & Purple (Default M3)'), 'color' => '#65558f'],
                        ['name' => __('Google Android Blue'), 'color' => '#0b57d0'],
                        ['name' => __('Emerald Mint (Hijau Segar)'), 'color' => '#00875a'],
                        ['name' => __('Ocean Cyan (Biru Langit)'), 'color' => '#0288d1'],
                        ['name' => __('Sunset Amber (Oranye Senja)'), 'color' => '#e65100'],
                        ['name' => __('Rose Crimson (Merah Elegan)'), 'color' => '#b3261e'],
                    ];
                @endphp

                {{-- Preset Palettes Grid --}}
                <div class="row g-3 mb-4" id="palettePresetGrid">
                    @foreach($presets as $p)
                    <div class="col-sm-6 col-lg-4">
                        <div class="palette-option-card p-3 rounded-4 border d-flex align-items-center gap-3 cursor-pointer {{ strtolower($currentPalette) === strtolower($p['color']) ? 'active-palette' : '' }}" 
                             data-color="{{ $p['color'] }}" 
                             style="cursor: pointer; transition: all 0.2s ease; background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                            <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 44px; height: 44px; background: {{ $p['color'] }}; font-size: 1.1rem;">
                                <i class="fas fa-check palette-check-icon {{ strtolower($currentPalette) === strtolower($p['color']) ? '' : 'd-none' }}"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="fw-semibold text-body text-truncate" style="font-size: 0.88rem;">{{ $p['name'] }}</div>
                                <code class="small text-secondary text-uppercase">{{ $p['color'] }}</code>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Custom Color Picker Box --}}
                <div class="p-3.5 rounded-4 border mb-4" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <div class="fw-semibold text-body mb-0.5" style="font-size: 0.9rem;">
                                <i class="fas fa-eye-dropper text-primary me-1.5"></i>{{ __('Pilih Warna Kustom') }}
                            </div>
                            <small class="text-secondary">{{ __('Gunakan pemilih warna bebas untuk menyesuaikan palet sesuai selera pribadi Anda.') }}</small>
                        </div>
                        <div class="col-md-5">
                            <div class="d-flex align-items-center gap-2">
                                <input type="color" id="customColorPicker" class="form-control form-control-color rounded-circle p-1 border-0 shadow-sm" value="{{ $currentPalette }}" style="width: 46px; height: 46px; cursor: pointer;">
                                <input type="text" id="customColorHex" class="form-control rounded-pill text-uppercase fw-semibold" value="{{ $currentPalette }}" readonly style="font-size: 0.88rem; max-width: 140px;">
                                <button type="button" id="btnApplyCustomColor" class="btn btn-sm btn-primary rounded-pill px-3 py-2 fw-semibold text-nowrap">
                                    {{ __('Terapkan') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Live Theme Preview Showcase --}}
                <div class="p-3.5 rounded-4 border mb-4" style="background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                    <div class="fw-semibold text-body mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-magic text-primary me-1.5"></i>{{ __('Pratinjau Komponen dengan Tema Pilihan Anda') }}
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold btn-sm">
                            <i class="fas fa-check me-1"></i>{{ __('Tombol Utama') }}
                        </button>
                        <button type="button" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold btn-sm">
                            {{ __('Tombol Outline') }}
                        </button>
                        <span class="badge rounded-pill bg-primary px-3 py-1.5 fw-semibold" style="font-size: 0.78rem;">Badge Solid</span>
                        <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-1.5 fw-semibold" style="font-size: 0.78rem;">Badge Tonal</span>
                        <a href="javascript:void(0)" class="fw-semibold ms-2 text-decoration-none" style="font-size: 0.88rem; color: var(--primary);">{{ __('Tautan Berwarna') }}</a>
                    </div>
                </div>

                {{-- Reset Button --}}
                <div class="d-flex justify-content-end">
                    <button type="button" id="btnResetDefaultColor" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2 fw-semibold">
                        <i class="fas fa-undo me-1.5"></i>{{ __('Reset ke Default M3') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        let telegramInput = document.getElementById('telegram_id_input');
        let feedbackElem = document.getElementById('telegram_id_feedback');
        let saveBtn = document.getElementById('btn-save-profile');
        let checkTimeout;

        const currentTelegramId = "{{ Auth::user()->telegram_id }}";

        if (telegramInput) {
            telegramInput.addEventListener('input', function() {
                clearTimeout(checkTimeout);
                let val = this.value.trim();

                if (!val || val === currentTelegramId) {
                    feedbackElem.innerHTML = '';
                    saveBtn.disabled = false;
                    return;
                }

                feedbackElem.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i>{{ __('Mengecek...') }}</span>';
                saveBtn.disabled = true;

                checkTimeout = setTimeout(() => {
                    fetch('{{ route("api.check.telegram") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ telegram_id: val })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            feedbackElem.innerHTML = `<span class="text-success"><i class="fas fa-check-circle me-1"></i>${data.message}</span>`;
                            saveBtn.disabled = false;
                        } else {
                            feedbackElem.innerHTML = `<span class="text-danger"><i class="fas fa-times-circle me-1"></i>${data.message}</span>`;
                            saveBtn.disabled = true;
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        feedbackElem.innerHTML = '<span class="text-danger">{{ __('Gagal mengecek ID Telegram.') }}</span>';
                        saveBtn.disabled = false;
                    });
                }, 500);
            });
        }

        // Auto-activate tab based on URL hash or query param (e.g., #tab-keamanan or ?tab=password)
        const hash = window.location.hash;
        const urlParams = new URLSearchParams(window.location.search);
        if (hash === '#tab-keamanan' || hash === '#password' || urlParams.get('tab') === 'password') {
            const passwordTabBtn = document.getElementById('tab-keamanan-btn');
            if (passwordTabBtn) {
                const tab = new bootstrap.Tab(passwordTabBtn);
                tab.show();
            }
        }

        // Profile Edit Form Toggle Handler
        const btnToggleEdit = document.getElementById('btn-toggle-edit-profile');
        const btnCancelEdit = document.getElementById('btn-cancel-edit-profile');
        const btnCancelEditBottom = document.getElementById('btn-cancel-edit-profile-bottom');
        const summaryView = document.getElementById('profile-summary-view');
        const editFormContainer = document.getElementById('profile-edit-form-container');

        if (btnToggleEdit && summaryView && editFormContainer) {
            btnToggleEdit.addEventListener('click', function() {
                summaryView.style.display = 'none';
                editFormContainer.style.display = 'block';
            });
        }

        function cancelEditProfile() {
            if (summaryView && editFormContainer) {
                editFormContainer.style.display = 'none';
                summaryView.style.display = 'block';
            }
        }

        if (btnCancelEdit) btnCancelEdit.addEventListener('click', cancelEditProfile);
        if (btnCancelEditBottom) btnCancelEditBottom.addEventListener('click', cancelEditProfile);

        // === MATERIAL YOU PALETTE PICKER ENGINE ===
        const paletteCards = document.querySelectorAll('.palette-option-card');
        const customColorPicker = document.getElementById('customColorPicker');
        const customColorHex = document.getElementById('customColorHex');
        const btnApplyCustomColor = document.getElementById('btnApplyCustomColor');
        const btnResetDefaultColor = document.getElementById('btnResetDefaultColor');

        function applyAndSaveColor(hexColor) {
            if (!hexColor || !/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test(hexColor)) return;

            let c = hexColor;
            if (c.length === 4) {
                c = '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3];
            }
            const r = parseInt(c.slice(1, 3), 16);
            const g = parseInt(c.slice(3, 5), 16);
            if (window.applyMaterialYouTheme) {
                window.applyMaterialYouTheme(c);
            }

            localStorage.setItem('user_primary_palette', c);
            if (customColorPicker) customColorPicker.value = c;
            if (customColorHex) customColorHex.value = c;

            // Update active state in UI
            paletteCards.forEach(card => {
                const cardColor = card.getAttribute('data-color');
                const checkIcon = card.querySelector('.palette-check-icon');
                if (cardColor.toLowerCase() === c.toLowerCase()) {
                    card.classList.add('active-palette');
                    if (checkIcon) checkIcon.classList.remove('d-none');
                } else {
                    card.classList.remove('active-palette');
                    if (checkIcon) checkIcon.classList.add('d-none');
                }
            });

            // Send AJAX to server
            fetch("{{ route('profile.theme-color') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ theme_color: c })
            }).then(res => res.json()).then(data => {
                if (typeof Swal !== 'undefined') {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'bottom-end',
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: data.message || '{{ __('Warna tema berhasil disimpan!') }}'
                    });
                }
            }).catch(err => {
                console.error('Failed to save theme color on server:', err);
            });
        }

        paletteCards.forEach(card => {
            card.addEventListener('click', function() {
                const color = this.getAttribute('data-color');
                applyAndSaveColor(color);
            });
        });

        if (customColorPicker) {
            customColorPicker.addEventListener('input', function() {
                if (customColorHex) customColorHex.value = this.value;
                if (window.applyMaterialYouTheme) {
                    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
                    window.applyMaterialYouTheme(this.value, isDark);
                }
            });
        }

        if (btnApplyCustomColor && customColorPicker) {
            btnApplyCustomColor.addEventListener('click', function() {
                applyAndSaveColor(customColorPicker.value);
            });
        }

        if (btnResetDefaultColor) {
            btnResetDefaultColor.addEventListener('click', function() {
                applyAndSaveColor('#65558f');
            });
        }

        if (hash === '#tab-tema' || hash === '#tema' || urlParams.get('tab') === 'tema') {
            const temaTabBtn = document.getElementById('tab-tema-btn');
            if (temaTabBtn) {
                const tab = new bootstrap.Tab(temaTabBtn);
                tab.show();
            }
        }

        if (hash === '#tab-geolokasi' || urlParams.get('tab') === 'sessions') {
            const geoTabBtn = document.getElementById('tab-geolokasi-btn');
            if (geoTabBtn) {
                const tab = new bootstrap.Tab(geoTabBtn);
                tab.show();
            }
        }

        // Render TOTP QR Code 100% locally in browser (secret never leaves device to third-party QR APIs)
        const qrCanvas = document.getElementById('totpQrCanvas');
        if (qrCanvas && qrCanvas.dataset.otpauth && typeof window.renderLocalQrToCanvas === 'function') {
            window.renderLocalQrToCanvas(qrCanvas, qrCanvas.dataset.otpauth, 180, {
                dark: '#111827',
                light: '#ffffff',
                margin: 1
            }).catch(function(err) { console.error('QR render failed:', err); });
        }

        const btnCopyTotpSecret = document.getElementById('btnCopyTotpSecret');
        if (btnCopyTotpSecret) {
            btnCopyTotpSecret.addEventListener('click', function() {
                const input = document.getElementById('pendingTotpSecretInput');
                if (input && navigator.clipboard) {
                    navigator.clipboard.writeText(input.value);
                    btnCopyTotpSecret.innerHTML = '<i class="fas fa-check text-success"></i>';
                    setTimeout(() => { btnCopyTotpSecret.innerHTML = '<i class="fas fa-copy"></i>'; }, 1600);
                }
            });
        }

        const btnCopyRecoveryCodes = document.getElementById('btnCopyRecoveryCodes');
        if (btnCopyRecoveryCodes) {
            btnCopyRecoveryCodes.addEventListener('click', function() {
                const grid = document.getElementById('totpRecoveryCodesGrid');
                if (grid && navigator.clipboard) {
                    const text = Array.from(grid.querySelectorAll('.font-monospace')).map(el => el.textContent.trim()).join('\n');
                    navigator.clipboard.writeText(text);
                    btnCopyRecoveryCodes.innerHTML = '<i class="fas fa-check me-1"></i>{{ __('Tersalin') }}';
                    setTimeout(() => { btnCopyRecoveryCodes.innerHTML = '<i class="fas fa-copy me-1"></i>{{ __('Salin Semua') }}'; }, 1800);
                }
            });
        }
    });
</script>
@endsection
