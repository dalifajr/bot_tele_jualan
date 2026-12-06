<!DOCTYPE html>
<html lang="id" data-bs-theme="{{ request()->cookie('jualan-theme', 'light') }}">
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
    <title>{{ __('Verifikasi Dua Langkah (2FA)') }} — {{ config('app.name', 'Dzulfikrialifajri Store') }}</title>
    
    {{-- Poppins Font Family from Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    
    {{-- Local Vite Vendor Bundle with CDN fallback --}}
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/vendor.css', 'resources/js/vendor.js'])
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @endif
    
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

  <div class="login-wrapper" style="max-width: 480px;">
    <div class="login-section text-center p-4 p-sm-5">
      {{-- Logo & Brand --}}
      <div class="brand-header text-center mb-4">
        <div class="d-inline-flex align-items-center gap-3">
          @include('partials.brand-logo', ['style' => 'width: 44px; height: 44px;'])
          <div class="text-start">
            <h4 class="fw-bold text-primary m-0" style="line-height: 1.15;">{{ __('Verifikasi 2FA') }}</h4>
            <span class="text-muted small">{{ config('app.name', 'Dzulfikrialifajri Store') }}</span>
          </div>
        </div>
      </div>

      <div class="text-center mb-4">
        <p class="small text-secondary mb-0">
          @if(!empty($hasTotp) && !empty($hasTelegramOtp))
            {{ __('Masukkan kode 6 digit dari Authenticator App, kode OTP Telegram Anda, atau kode pemulihan (XXXX-XXXX).') }}
          @elseif(!empty($hasTotp))
            {{ __('Buka aplikasi Authenticator (Google Authenticator / Authy) lalu masukkan kode 6 digit atau kode pemulihan Anda.') }}
          @else
            {{ __('Kami telah mengirimkan kode verifikasi 6 digit ke akun Telegram Anda yang tertaut. Silakan masukkan kode di bawah ini.') }}
          @endif
        </p>
      </div>

      {{-- Alerts Block --}}
      @if(session('error'))
          <div class="alert alert-danger py-2 small bg-danger bg-opacity-10 text-danger rounded-3 mb-3"><i class="fas fa-exclamation-circle me-1"></i>{{ session('error') }}</div>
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

      <form action="{{ route('auth.two-factor.verify') }}" method="POST">
          @csrf
          <div class="mb-4 text-start">
              <label class="form-label text-muted small fw-semibold">
                  {{ !empty($hasTotp) ? __('Kode Verifikasi 6-Digit / Kode Pemulihan') : __('Kode Verifikasi 6-Digit') }}
              </label>
              <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-key"></i></span>
                  <input type="text" name="code" class="form-control text-center fw-bold fs-4 tracking-widest" placeholder="{{ !empty($hasTotp) ? '000000 / XXXX-XXXX' : '000000' }}" maxlength="20" autocomplete="one-time-code" required autofocus />
              </div>
          </div>

          <button type="submit" class="btn btn-primary py-2.5 w-100 fw-bold mb-2">
              <span>{{ __('Verifikasi & Masuk') }}</span>
              <i class="fas fa-arrow-right ms-1"></i>
          </button>
          
          <a href="{{ route('login') }}" class="btn btn-tonal py-2.5 w-100 fw-semibold text-decoration-none">
              <i class="fas fa-arrow-left me-1"></i> {{ __('Kembali ke Login') }}
          </a>
      </form>
    </div>
  </div>

  @if(!file_exists(public_path('build/manifest.json')))
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  @endif
  <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
  <script>
      window.addEventListener('load', function() {
          const loader = document.getElementById('pageLoader');
          if (loader) {
              loader.classList.add('fade-out');
          }
      });
  </script>
</body>
</html>
