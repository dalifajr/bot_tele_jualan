<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ request()->cookie('jualan-theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        (function() {
            try {
                var savedTheme = localStorage.getItem('jualan-theme') || (document.cookie.match(/(?:^|; )jualan-theme=([^;]*)/) || [])[1] || 'light';
                document.documentElement.setAttribute('data-bs-theme', savedTheme);
                document.documentElement.style.colorScheme = savedTheme;
                if (localStorage.getItem('jualan-motion') === 'reduced') {
                    document.documentElement.setAttribute('data-motion', 'reduced');
                }
                if (!document.cookie.includes('jualan-theme=' + savedTheme)) {
                    document.cookie = "jualan-theme=" + savedTheme + ";path=/;max-age=31536000;SameSite=Lax";
                }

                window.applyMaterialYouTheme = function(hexColor, isDark) {
                    if (!hexColor || !/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test(hexColor)) return;
                    var c = hexColor;
                    if (c.length === 4) c = '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3];
                    window.__m3ActivePalette = c;
                    var r = parseInt(c.slice(1, 3), 16), g = parseInt(c.slice(3, 5), 16), b = parseInt(c.slice(5, 7), 16);
                    var rN = r / 255, gN = g / 255, bN = b / 255;
                    var max = Math.max(rN, gN, bN), min = Math.min(rN, gN, bN), h = 0, s = 0, l = (max + min) / 2;
                    if (max !== min) {
                        var d = max - min;
                        s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
                        switch (max) {
                            case rN: h = (gN - bN) / d + (gN < bN ? 6 : 0); break;
                            case gN: h = (bN - rN) / d + 2; break;
                            case bN: h = (rN - gN) / d + 4; break;
                        }
                        h = Math.round((h / 6) * 360);
                    }
                    var sPct = Math.round(s * 100);
                    var lPct = Math.round(l * 100);
                    var root = document.documentElement;
                    if (typeof isDark === 'undefined') isDark = root.getAttribute('data-bs-theme') === 'dark';
                    var luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                    var onPrimary = luminance > 0.62 ? '#111318' : '#ffffff';
                    root.style.setProperty('--primary', c);
                    root.style.setProperty('--primary-color', c);
                    root.style.setProperty('--on-primary', onPrimary);
                    root.style.setProperty('--bs-primary', c);
                    root.style.setProperty('--primary-rgb', r + ', ' + g + ', ' + b);
                    root.style.setProperty('--bs-primary-rgb', r + ', ' + g + ', ' + b);
                    if (isDark) {
                        var darkBg = 'hsl(' + h + ', 18%, 8.5%)';
                        var darkOnSurface = 'hsl(' + h + ', 22%, 92%)';
                        var darkInk = 'hsl(' + h + ', ' + Math.min(85, Math.max(62, sPct || 70)) + '%, ' + Math.min(78, Math.max(68, lPct + 24)) + '%)';
                        root.style.setProperty('--primary-ink', darkInk);
                        root.style.setProperty('--bs-link-color', darkInk);
                        root.style.setProperty('--primary-container', 'hsl(' + h + ', 52%, 28%)');
                        root.style.setProperty('--on-primary-container', 'hsl(' + h + ', 85%, 92%)');
                        root.style.setProperty('--secondary-container', 'hsl(' + h + ', 26%, 22%)');
                        root.style.setProperty('--on-secondary-container', 'hsl(' + h + ', 35%, 90%)');
                        root.style.setProperty('--surface', darkBg);
                        root.style.setProperty('--surface-bg', darkBg);
                        root.style.setProperty('--background', darkBg);
                        root.style.setProperty('--on-surface', darkOnSurface);
                        root.style.setProperty('--surface-container-lowest', 'hsl(' + h + ', 18%, 6.5%)');
                        root.style.setProperty('--surface-container-low', 'hsl(' + h + ', 18%, 11.5%)');
                        root.style.setProperty('--surface-container', 'hsl(' + h + ', 18%, 14%)');
                        root.style.setProperty('--outline-variant', 'hsl(' + h + ', 12%, 27%)');
                        root.style.setProperty('--bs-body-bg', darkBg);
                        root.style.setProperty('--bs-body-color', darkOnSurface);
                    } else {
                        var lightBg = 'hsl(' + h + ', 36%, 96.8%)';
                        var lightOnSurface = 'hsl(' + h + ', 30%, 12%)';
                        root.style.setProperty('--primary-ink', c);
                        root.style.setProperty('--bs-link-color', c);
                        root.style.setProperty('--primary-container', 'hsl(' + h + ', 72%, 91%)');
                        root.style.setProperty('--on-primary-container', 'hsl(' + h + ', 82%, 20%)');
                        root.style.setProperty('--secondary-container', 'hsl(' + h + ', 44%, 90%)');
                        root.style.setProperty('--on-secondary-container', 'hsl(' + h + ', 52%, 17%)');
                        root.style.setProperty('--surface', lightBg);
                        root.style.setProperty('--surface-bg', lightBg);
                        root.style.setProperty('--background', lightBg);
                        root.style.setProperty('--on-surface', lightOnSurface);
                        root.style.setProperty('--surface-container-lowest', '#ffffff');
                        root.style.setProperty('--surface-container-low', 'hsl(' + h + ', 32%, 94.6%)');
                        root.style.setProperty('--surface-container', 'hsl(' + h + ', 30%, 91.8%)');
                        root.style.setProperty('--outline-variant', 'hsl(' + h + ', 20%, 82%)');
                        root.style.setProperty('--bs-body-bg', lightBg);
                        root.style.setProperty('--bs-body-color', lightOnSurface);
                    }
                };
                var savedPalette = localStorage.getItem('user_primary_palette');
                if (savedPalette) {
                    window.__m3ActivePalette = savedPalette;
                    window.applyMaterialYouTheme(savedPalette, savedTheme === 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Login / Daftar') }} — {{ config('app.name', 'Dzulfikrialifajri Store') }}</title>
    
    {{-- Google Fonts: Poppins (Clean Modern Material 3 Display & Body) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    
    {{-- Bootstrap 5.3 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    {{-- Font Awesome 6 --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    {{-- Design System Stylesheets --}}
    <style nonce="{{ $cspNonce ?? '' }}">@view-transition { navigation: auto; }</style>
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}" rel="stylesheet">

    <script data-cfasync="false" nonce="{{ $cspNonce ?? '' }}">
        (function () {
            function isReduced() {
                return document.documentElement.getAttribute('data-motion') === 'reduced';
            }
            var timer = null;
            function hideLoader() {
                var l = document.getElementById('pageLoader');
                if (l) l.classList.add('fade-out');
            }
            function clearEnter() {
                if (timer) { clearTimeout(timer); timer = null; }
                document.documentElement.classList.remove('m3-page-enter', 'm3-enter-forward', 'm3-enter-backward', 'm3-enter-fade');
            }
            function triggerEnter(reason) {
                var reduced = isReduced();
                window.__m3LastTransition = { mode: 'fallback', type: 'm3-cross-fade', reason: reason || 'no-vt', reducedMotion: reduced };
                if (reduced) return;
                document.documentElement.classList.remove('m3-enter-forward', 'm3-enter-backward', 'm3-enter-fade');
                document.documentElement.classList.add('m3-page-enter', 'm3-enter-fade');
                if (timer) clearTimeout(timer);
                timer = setTimeout(clearEnter, 300);
            }
            if ('onpageswap' in window) {
                window.addEventListener('pageswap', function (e) {
                    hideLoader();
                    clearEnter();
                    if (!isReduced() && e.viewTransition && e.viewTransition.types && typeof e.viewTransition.types.add === 'function') {
                        e.viewTransition.types.add('m3-cross-fade');
                    }
                });
            }
            if ('onpagereveal' in window) {
                window.addEventListener('pagereveal', function (e) {
                    hideLoader();
                    if (!isReduced() && e.viewTransition) {
                        clearEnter();
                        if (e.viewTransition.types && typeof e.viewTransition.types.add === 'function') {
                            e.viewTransition.types.add('m3-cross-fade');
                        }
                        window.__m3LastTransition = { mode: 'native-vt', type: 'm3-cross-fade', reducedMotion: false };
                    } else {
                        triggerEnter(e.viewTransition ? 'reduced-motion' : 'no-vt');
                    }
                });
            } else {
                triggerEnter('no-pagereveal');
            }
            window.addEventListener('pageshow', function (e) {
                hideLoader();
                if (e.persisted) clearEnter();
            });
        })();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const GUARD_KEY = 'tg_webapp_auth_guard';
            if (window.Telegram && window.Telegram.WebApp) {
                const tg = window.Telegram.WebApp;
                tg.ready();
                if (tg.initData) {
                    // Google blocks OAuth 2.0 inside embedded WebViews (403 disallowed_useragent)
                    document.querySelectorAll('.js-google-oauth-wrap').forEach(function(el) {
                        el.classList.add('d-none');
                    });

                    const now = Date.now();
                    let state = { count: 0, ts: now };
                    try {
                        const raw = sessionStorage.getItem(GUARD_KEY);
                        if (raw) {
                            const parsed = JSON.parse(raw);
                            if (parsed && (now - Number(parsed.ts || 0)) < 60000) {
                                state = parsed;
                            }
                        }
                    } catch (e) {}

                    if (state.count >= 2) {
                        console.warn('Telegram WebApp login loop prevented on login page.');
                        const formWrap = document.querySelector('.login-section');
                        if (formWrap && !document.getElementById('tgLoginCookieFallback')) {
                            const alertEl = document.createElement('div');
                            alertEl.id = 'tgLoginCookieFallback';
                            alertEl.className = 'alert alert-warning border-0 small rounded-3 mb-3 d-flex align-items-center justify-content-between gap-2';
                            alertEl.innerHTML = '<span><i class="fas fa-cookie-bite me-1"></i>{{ __("Sesi otomatis Telegram diblokir oleh cookie browser. Silakan login manual atau buka di browser eksternal.") }}</span>'
                                + '<button type="button" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold flex-shrink-0" id="btnTgLoginOpenExt">{{ __("Buka Browser") }}</button>';
                            formWrap.prepend(alertEl);
                            document.getElementById('btnTgLoginOpenExt')?.addEventListener('click', function() {
                                if (typeof tg.openLink === 'function') {
                                    tg.openLink(window.location.href);
                                } else {
                                    window.open(window.location.href, '_blank');
                                }
                            });
                        }
                        return;
                    }

                    state.count += 1;
                    state.ts = now;
                    try { sessionStorage.setItem(GUARD_KEY, JSON.stringify(state)); } catch (e) {}

                    // Show loader overlay
                    const loader = document.getElementById('pageLoader');
                    if(loader) loader.classList.remove('fade-out');

                    fetch('/auth/telegram/webapp', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({ init_data: tg.initData })
                    })
                    .then(res => res.ok ? res.json() : null)
                    .then(data => {
                        if (data && data.success) {
                            window.location.href = data.redirect_url || '/dashboard';
                        } else {
                            if(loader) loader.classList.add('fade-out');
                        }
                    }).catch(err => {
                        console.error("WebApp Login Error:", err);
                        if(loader) loader.classList.add('fade-out');
                    });
                }
            }
        });
    </script>
</head>
<body style="cursor: default;">

  {{-- Theme Toggle Button --}}
  <div class="auth-theme-toggle">
    <button class="btn btn-link link-body-emphasis p-0" id="themeToggle" title="{{ __('Ganti Tema') }}" aria-label="{{ __('Ganti Tema') }}">
        <i class="fas {{ request()->cookie('jualan-theme') === 'dark' ? 'fa-sun' : 'fa-moon' }} fs-5" id="themeIcon"></i>
    </button>
  </div>

  {{-- Loader Overlay: Material You Android 17 Spinning Card --}}
  <div id="pageLoader" class="fade-out">
    <div class="m3-loader-card d-inline-flex align-items-center gap-3">
      <div class="m3-spinner-circle" role="status" aria-label="{{ __('Memuat...') }}"></div>
      <span class="m3-loader-text">{{ __('Memuat...') }}</span>
    </div>
  </div>

  <div class="login-wrapper">
    {{-- Left Section: Form --}}
    <div class="login-section">
      {{-- Logo & Brand Header --}}
      <div class="brand-header mb-4 d-flex align-items-center gap-3">
        @include('partials.brand-logo', ['style' => 'width: 44px; height: 44px;'])
        <div>
          <h4 class="fw-bold text-primary m-0" style="line-height: 1.15;">{{ config('app.name', 'dzulfikrialifajri') }}</h4>
          <span class="text-muted small">{{ __('digital store') }}</span>
        </div>
      </div>

      <div class="mb-3">
        <h3 class="h4 fw-bold text-body mb-1" id="auth-title">{{ __('Selamat Datang') }}</h3>
        <p class="small text-secondary mb-0" id="auth-subtitle">{{ __('Silakan masuk untuk mengakses portal Anda.') }}</p>
      </div>

      @if($maintenanceMode ?? false)
      <div class="alert alert-warning py-2.5 px-3 small bg-warning bg-opacity-10 text-warning-emphasis rounded-3 mb-3">
          <div class="d-flex align-items-start gap-2">
              <i class="fas fa-tools text-warning fs-6 mt-0.5 flex-shrink-0"></i>
              <div>
                  <strong class="d-block mb-1 text-body">{{ __('Mode Pemeliharaan (Maintenance) Aktif') }}</strong>
                  <span class="text-secondary" style="font-size: 0.8125rem; line-height: 1.45;">{{ $maintenanceMessage ?? __('Website saat ini sedang dalam pemeliharaan sistem. Hanya Administrator yang dapat login.') }}</span>
              </div>
          </div>
      </div>
      @endif

      {{-- Auth Tabs Navigation (Concentric M3 Segmented Full Pill with Sliding Indicator) --}}
      <div class="auth-segmented-tabs mb-4" id="authSegmentedTabs">
          <div class="auth-tab-indicator" aria-hidden="true"></div>
          <ul class="nav nav-pills nav-fill auth-segmented-nav mb-0" role="tablist">
              <li class="nav-item" role="presentation">
                  <button class="nav-link active py-2 small fw-semibold" id="tab-btn-login" type="button" role="tab" aria-controls="login-pane" aria-selected="true" onclick="switchAuthTab('login')">
                      <i class="fas fa-sign-in-alt me-1.5"></i>{{ __('Masuk') }}
                  </button>
              </li>
              <li class="nav-item" role="presentation">
                  <button class="nav-link py-2 small fw-semibold text-muted" id="tab-btn-register" type="button" role="tab" aria-controls="register-pane" aria-selected="false" onclick="switchAuthTab('register')">
                      <i class="fas fa-user-plus me-1.5"></i>{{ __('Daftar') }}
                  </button>
              </li>
          </ul>
      </div>

      {{-- Alerts Block --}}
      @if(session('error'))
          <div class="alert alert-danger py-2 small bg-danger bg-opacity-10 text-danger rounded-3 mb-3"><i class="fas fa-exclamation-circle me-1"></i>{{ session('error') }}</div>
      @endif
      @if(session('success'))
          <div class="alert alert-success py-2 small bg-success bg-opacity-10 text-success rounded-3 mb-3"><i class="fas fa-check-circle me-1"></i>{{ session('success') }}</div>
      @endif
      @if($errors->any())
          <div class="alert alert-danger py-2 small bg-danger bg-opacity-10 text-danger rounded-3 mb-3">
              <ul class="mb-0 ps-3">
                  @foreach($errors->all() as $err)
                      <li>{{ $err }}</li>
                  @endforeach
              </ul>
          </div>
      @endif

      <div class="tab-content" id="authTabsContent">
          
          {{-- TAB MASUK (LOGIN) --}}
          <div class="tab-pane auth-tab-pane show active" id="login-pane" role="tabpanel" aria-labelledby="tab-btn-login">
              <form action="{{ route('login.post') }}" method="POST">
                  @csrf
                  <div class="mb-3">
                      <label class="form-label text-muted small fw-semibold">{{ __('Username atau Email') }}</label>
                      <div class="input-group">
                          <span class="input-group-text"><i class="fas fa-user"></i></span>
                          <input type="text" name="login" class="form-control" placeholder="{{ __('Masukkan username atau email...') }}" value="{{ old('login') }}" required autofocus />
                      </div>
                  </div>
                  <div class="mb-3">
                      <label class="form-label text-muted small fw-semibold">{{ __('Password') }}</label>
                      <div class="input-group">
                          <span class="input-group-text"><i class="fas fa-lock"></i></span>
                          <input type="password" name="password" class="form-control" placeholder="{{ __('Masukkan password...') }}" required />
                      </div>
                  </div>

                  <div class="d-flex justify-content-between align-items-center mb-3">
                      <div class="form-check">
                          <input type="checkbox" name="remember" class="form-check-input" id="rememberCheck">
                          <label class="form-check-label small text-secondary" for="rememberCheck">{{ __('Ingat Saya') }}</label>
                      </div>
                  </div>

                  {{-- Cloudflare Turnstile (reserved slot prevents CLS jump) --}}
                  <div class="turnstile-slot my-3">
                      <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="{{ request()->cookie('jualan-theme', 'light') === 'dark' ? 'dark' : 'light' }}"></div>
                  </div>

                  <button type="submit" class="btn btn-primary rounded-pill py-2.5 w-100 fw-bold shadow-none">
                      <span>{{ __('Masuk Sistem') }}</span>
                      <i class="fas fa-arrow-right ms-1"></i>
                  </button>
              </form>

              <div class="position-relative my-4 text-center">
                  <hr class="text-secondary opacity-25 m-0">
                  <span class="position-absolute top-50 start-50 translate-middle bg-body px-3 small text-secondary fw-semibold" style="font-size: 0.75rem;">{{ __('ATAU') }}</span>
              </div>

              <div class="d-grid gap-2">
              @if($googleOidcEnabled ?? false)
                  <div class="js-google-oauth-wrap d-grid">
                      <a href="{{ route('auth.google.oidc.redirect') }}" class="m3-auth-google-btn py-2.5 w-100 fw-bold text-decoration-none">
                          <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                              <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                              <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                              <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 0 0 0 10.76l3.98-3.09z"/>
                              <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                          </svg>
                          <span>{{ __('Lanjutkan dengan Google') }}</span>
                      </a>
                  </div>
              @endif
              @if($telegramOidcEnabled ?? false)
                  <a href="{{ route('auth.telegram.oidc.redirect') }}" class="m3-auth-tg-btn py-2.5 w-100 fw-bold text-decoration-none d-inline-flex align-items-center justify-content-center">
                      <i class="fab fa-telegram fs-5 me-1.5"></i>{{ __('Sign in with Telegram') }}
                  </a>
                  @if($telegramShowLegacyFallback ?? false)
                      <form action="{{ route('auth.telegram.request') }}" method="POST" class="text-center">
                          @csrf
                          <button type="submit" class="btn btn-link btn-sm text-secondary text-decoration-none p-0" style="font-size: 0.78rem;">
                              <i class="fas fa-robot me-1"></i>{{ __('Atau masuk via Bot Telegram') }}
                          </button>
                      </form>
                  @endif
              @else
                  <form action="{{ route('auth.telegram.request') }}" method="POST" class="d-grid">
                      @csrf
                      <button type="submit" class="m3-auth-tg-btn py-2.5 w-100 fw-bold">
                          <i class="fab fa-telegram fs-5 me-1.5"></i>{{ __('Login dengan Telegram') }}
                      </button>
                  </form>
              @endif
              </div>
          </div>

          {{-- TAB DAFTAR (REGISTER) --}}
          <div class="tab-pane auth-tab-pane" id="register-pane" role="tabpanel" aria-labelledby="tab-btn-register">
              <form action="{{ route('register.post') }}" method="POST">
                  @csrf
                  <div class="mb-3">
                      <label class="form-label text-muted small fw-semibold">{{ __('Nama Lengkap') }}</label>
                      <div class="input-group">
                          <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                          <input type="text" name="full_name" class="form-control" placeholder="{{ __('Nama Lengkap Anda') }}" value="{{ old('full_name') }}" required />
                      </div>
                  </div>

                  <div class="row g-2 mb-3">
                      <div class="col-6">
                          <label class="form-label text-muted small fw-semibold">{{ __('Username') }}</label>
                          <div class="input-group">
                              <span class="input-group-text"><i class="fas fa-user-circle"></i></span>
                              <input type="text" name="username" class="form-control" placeholder="{{ __('Username') }}" value="{{ old('username') }}" required />
                          </div>
                      </div>
                      <div class="col-6">
                          <label class="form-label text-muted small fw-semibold">{{ __('Email') }}</label>
                          <div class="input-group">
                              <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                              <input type="email" name="email" class="form-control" placeholder="{{ __('Email') }}" value="{{ old('email') }}" />
                          </div>
                      </div>
                  </div>

                  <div class="mb-3">
                      <div class="small text-secondary px-3 py-2 rounded-3" style="background: var(--surface-container-low); border: 1px solid var(--outline-variant); font-size: 0.78rem;">
                          <i class="fab fa-telegram-plane text-primary me-1.5"></i>
                          {{ __('Akun Telegram dapat ditautkan secara aman melalui verifikasi Bot setelah Anda masuk di menu Profil.') }}
                      </div>
                  </div>

                  <div class="row g-2 mb-3">
                      <div class="col-6">
                          <label class="form-label text-muted small fw-semibold">{{ __('Kata Sandi') }}</label>
                          <div class="input-group">
                              <span class="input-group-text"><i class="fas fa-key"></i></span>
                              <input type="password" name="password" class="form-control" placeholder="{{ __('Kata Sandi') }}" required />
                          </div>
                      </div>
                      <div class="col-6">
                          <label class="form-label text-muted small fw-semibold">{{ __('Ulangi Sandi') }}</label>
                          <div class="input-group">
                              <span class="input-group-text"><i class="fas fa-lock"></i></span>
                              <input type="password" name="password_confirmation" class="form-control" placeholder="{{ __('Ulangi Sandi') }}" required />
                          </div>
                      </div>
                  </div>

                  {{-- Cloudflare Turnstile (reserved slot prevents CLS jump) --}}
                  <div class="turnstile-slot my-3">
                      <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="{{ request()->cookie('jualan-theme', 'light') === 'dark' ? 'dark' : 'light' }}"></div>
                  </div>

                  <button type="submit" id="btn-register" class="btn btn-primary rounded-pill py-2.5 w-100 fw-bold shadow-none">
                      <span>{{ __('Daftar Sekarang') }}</span>
                      <i class="fas fa-user-plus ms-1"></i>
                  </button>
              </form>

              @if($googleOidcEnabled ?? false)
              <div class="js-google-oauth-wrap">
                  <div class="position-relative my-3 text-center">
                      <hr class="text-secondary opacity-25 m-0">
                      <span class="position-absolute top-50 start-50 translate-middle bg-body px-3 small text-secondary fw-semibold" style="font-size: 0.75rem;">{{ __('ATAU DAFTAR CEPAT') }}</span>
                  </div>
                  <div class="d-grid">
                      <a href="{{ route('auth.google.oidc.redirect') }}" class="m3-auth-google-btn py-2.5 w-100 fw-bold text-decoration-none">
                          <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                              <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                              <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                              <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 0 0 0 10.76l3.98-3.09z"/>
                              <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                          </svg>
                          <span>{{ __('Daftar / Masuk dengan Google') }}</span>
                      </a>
                  </div>
              </div>
              @endif
          </div>
      </div>

      {{-- Footer --}}
      <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 text-center text-sm-start">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div class="text-muted small">
            <span>© 2026</span>
            <span class="fw-semibold ms-1 text-secondary">{{ config('app.name', "dzulfikrialifajri's store") }}</span>
            <span class="ms-1 text-secondary">- {{ $companyName ?? 'PT BANGUN JAYA KASIH' }}</span>
          </div>
        </div>
      </div>
    </div>

    {{-- Right Section: Info & Showcase --}}
    <div class="info-section d-none d-lg-flex">
      <div class="glass-card w-100">
        <div class="glass-header text-warning">
          <i class="fas fa-bullhorn me-1"></i>
          <span>{{ __('Informasi Store') }}</span>
        </div>
        
        <div class="small text-secondary mb-4" style="line-height: 1.6;">
          {!! $announcement !!}
        </div>

        {{-- Kontak Admin Box --}}
        <div class="small mb-4 p-3 rounded-2 border" style="background-color: var(--surface-container-low) !important; border-color: var(--outline-variant) !important;">
            <strong class="d-block mb-2 text-body">{{ __('Kontak Admin:') }}</strong>
            <a href="https://wa.me/6282269245660" target="_blank" class="text-body text-decoration-none mt-1 d-block"><i class="fab fa-whatsapp text-success me-1"></i> 082269245660 - WA</a>
            <a href="https://t.me/dzulfikrialifajri" target="_blank" class="text-body text-decoration-none mt-1 d-block"><i class="fab fa-telegram text-primary me-1"></i> @dzulfikrialifajri - Telegram</a>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <span class="badge bg-secondary-subtle text-secondary py-1.5 px-3" style="font-size: 0.75rem;">
                <i class="fas fa-users me-1 text-primary"></i> {{ __('Pengunjung Hari Ini:') }} {{ $todayVisitors ?? 0 }}
            </span>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
      var currentAuthTab = 'login';

      function switchAuthTab(tabName, skipAnimation) {
          var targetTab = tabName === 'register' ? 'register' : 'login';
          if (!skipAnimation && currentAuthTab === targetTab) {
              return;
          }

          var isRegister = targetTab === 'register';
          var segmented = document.getElementById('authSegmentedTabs');
          var loginBtn = document.getElementById('tab-btn-login');
          var registerBtn = document.getElementById('tab-btn-register');
          var loginPane = document.getElementById('login-pane');
          var registerPane = document.getElementById('register-pane');
          var titleEl = document.getElementById('auth-title');
          var subtitleEl = document.getElementById('auth-subtitle');

          currentAuthTab = targetTab;

          if (segmented) {
              segmented.classList.toggle('is-register', isRegister);
          }

          if (titleEl) {
              titleEl.textContent = isRegister ? '{{ __('Daftar Akun Baru') }}' : '{{ __('Selamat Datang') }}';
          }
          if (subtitleEl) {
              subtitleEl.textContent = isRegister
                  ? '{{ __('Silakan isi formulir untuk mendaftar sebagai pelanggan.') }}'
                  : '{{ __('Silakan masuk untuk mengakses portal Anda.') }}';
          }

          if (loginBtn && registerBtn) {
              loginBtn.classList.toggle('active', !isRegister);
              loginBtn.classList.toggle('text-muted', isRegister);
              loginBtn.setAttribute('aria-selected', !isRegister ? 'true' : 'false');

              registerBtn.classList.toggle('active', isRegister);
              registerBtn.classList.toggle('text-muted', !isRegister);
              registerBtn.setAttribute('aria-selected', isRegister ? 'true' : 'false');
          }

          var incomingPane = isRegister ? registerPane : loginPane;
          var outgoingPane = isRegister ? loginPane : registerPane;
          var animClass = isRegister ? 'is-slide-from-right' : 'is-slide-from-left';

          if (outgoingPane) {
              outgoingPane.classList.remove('show', 'active', 'is-slide-from-right', 'is-slide-from-left');
          }

          if (incomingPane) {
              incomingPane.classList.remove('is-slide-from-right', 'is-slide-from-left');
              incomingPane.classList.add('show', 'active');
              if (!skipAnimation) {
                  void incomingPane.offsetWidth;
                  incomingPane.classList.add(animClass);
                  var cleanup = function (ev) {
                      if (ev && ev.target !== incomingPane) return;
                      incomingPane.classList.remove('is-slide-from-right', 'is-slide-from-left');
                  };
                  incomingPane.addEventListener('animationend', cleanup, { once: true });
                  setTimeout(cleanup, 260);
              }
          }
      }

      // Auto open register tab on error with register input (no initial animation blink)
      document.addEventListener('DOMContentLoaded', function() {
          @if(old('username') && $errors->any())
              switchAuthTab('register', true);
          @endif
      });

      // Real-time Telegram ID availability check
      document.addEventListener('DOMContentLoaded', function() {
          let telegramInput = document.getElementById('telegram_id_reg');
          if (!telegramInput) return;
          
          let feedbackElem = document.getElementById('telegram_id_feedback');
          let defaultFeedback = '{{ __('Agar bisa otomatis login dengan Telegram nantinya.') }}';
          let saveBtn = document.getElementById('btn-register');
          let checkTimeout;

          telegramInput.addEventListener('input', function() {
              clearTimeout(checkTimeout);
              let val = this.value.trim();

              if (!val) {
                  feedbackElem.innerHTML = defaultFeedback;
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
      });
  </script>
  <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
