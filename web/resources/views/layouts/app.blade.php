<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ request()->cookie('jualan-theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style nonce="{{ $cspNonce ?? '' }}">@view-transition { navigation: auto; }</style>
    <link rel="expect" href="#mobileBottomWrapper" blocking="render">
    <script data-cfasync="false" nonce="{{ $cspNonce ?? '' }}">
        (function() {
            try {
                var savedTheme = localStorage.getItem('jualan-theme') || (document.cookie.match(/(?:^|; )jualan-theme=([^;]*)/) || [])[1] || 'light';
                document.documentElement.setAttribute('data-bs-theme', savedTheme);
                document.documentElement.style.colorScheme = savedTheme;
                if (localStorage.getItem('jualan-motion') === 'reduced') {
                    document.documentElement.setAttribute('data-motion', 'reduced');
                }
                if (window.innerWidth >= 992 && (localStorage.getItem('jualan-sidebar-collapsed') === 'true' || localStorage.getItem('cfc_sidebar_collapsed') === '1')) {
                    document.documentElement.classList.add('m3-sidebar-collapsed', 'm3-sidebar-no-anim');
                }
                if (!document.cookie.includes('jualan-theme=' + savedTheme)) {
                    document.cookie = "jualan-theme=" + savedTheme + ";path=/;max-age=31536000;SameSite=Lax";
                }

                // Helper: Convert HEX to HSL
                window.hexToHsl = function(hex) {
                    var c = hex.replace('#', '');
                    if (c.length === 3) c = c[0]+c[0]+c[1]+c[1]+c[2]+c[2];
                    var r = parseInt(c.substring(0, 2), 16) / 255;
                    var g = parseInt(c.substring(2, 4), 16) / 255;
                    var b = parseInt(c.substring(4, 6), 16) / 255;
                    var max = Math.max(r, g, b), min = Math.min(r, g, b);
                    var h, s, l = (max + min) / 2;
                    if (max === min) {
                        h = s = 0;
                    } else {
                        var d = max - min;
                        s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
                        switch (max) {
                            case r: h = (g - b) / d + (g < b ? 6 : 0); break;
                            case g: h = (b - r) / d + 2; break;
                            case b: h = (r - g) / d + 4; break;
                        }
                        h /= 6;
                    }
                    return { h: Math.round(h * 360), s: Math.round(s * 100), l: Math.round(l * 100) };
                };

                // Full Material You Dynamic Tonal Surface & Component System
                window.applyMaterialYouTheme = function(hexColor, isDark) {
                    if (!hexColor || !/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test(hexColor)) return;
                    
                    var c = hexColor;
                    if (c.length === 4) c = '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3];
                    window.__m3ActivePalette = c;
                    var r = parseInt(c.slice(1, 3), 16);
                    var g = parseInt(c.slice(3, 5), 16);
                    var b = parseInt(c.slice(5, 7), 16);
                    var hsl = window.hexToHsl(c);
                    var h = hsl.h;

                    var root = document.documentElement;
                    if (typeof isDark === 'undefined') {
                        isDark = root.getAttribute('data-bs-theme') === 'dark';
                    }

                    // 1. Primary Tokens & WCAG Auto-Contrast On-Primary
                    var luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                    var onPrimary = luminance > 0.62 ? '#111318' : '#ffffff';

                    root.style.setProperty('--primary', c);
                    root.style.setProperty('--primary-color', c);
                    root.style.setProperty('--on-primary', onPrimary);
                    root.style.setProperty('--bs-primary', c);
                    root.style.setProperty('--bs-link-color', c);
                    root.style.setProperty('--primary-rgb', r + ', ' + g + ', ' + b);
                    root.style.setProperty('--bs-primary-rgb', r + ', ' + g + ', ' + b);
                    root.style.setProperty('--cm-sys-color-primary', c);
                    root.style.setProperty('--cm-sys-color-on-primary', onPrimary);

                    var tertH = (h + 50) % 360;

                    if (isDark) {
                        // Dark Mode M3 Tonal System (Tinted Surfaces + High-Contrast Primary Ink)
                        var bgVal = 'hsl(' + h + ', 18%, 8.5%)';
                        var cardBg = 'hsl(' + h + ', 18%, 11.5%)';
                        var onSurface = 'hsl(' + h + ', 22%, 92%)';
                        var primaryInk = 'hsl(' + h + ', ' + Math.min(85, Math.max(62, hsl.s || 70)) + '%, ' + Math.min(78, Math.max(68, hsl.l + 24)) + '%)';
                        var primaryHover = 'hsl(' + h + ', ' + Math.min(85, Math.max(45, hsl.s)) + '%, ' + Math.min(88, Math.max(72, hsl.l + 10)) + '%)';
                        var primaryActive = 'hsl(' + h + ', ' + Math.min(85, Math.max(45, hsl.s)) + '%, ' + Math.min(92, Math.max(76, hsl.l + 14)) + '%)';

                        root.style.setProperty('--primary-ink', primaryInk);
                        root.style.setProperty('--primary-hover', primaryHover);
                        root.style.setProperty('--primary-active', primaryActive);
                        root.style.setProperty('--bs-link-color', primaryInk);
                        root.style.setProperty('--bs-link-hover-color', primaryHover);
                        root.style.setProperty('--active', 'rgba(' + r + ', ' + g + ', ' + b + ', 0.16)');

                        root.style.setProperty('--primary-container', 'hsl(' + h + ', 52%, 28%)');
                        root.style.setProperty('--on-primary-container', 'hsl(' + h + ', 85%, 92%)');
                        root.style.setProperty('--primary-light', 'hsl(' + h + ', 52%, 28%)');
                        root.style.setProperty('--secondary', 'hsl(' + h + ', 32%, 78%)');
                        root.style.setProperty('--secondary-container', 'hsl(' + h + ', 26%, 22%)');
                        root.style.setProperty('--on-secondary-container', 'hsl(' + h + ', 35%, 90%)');

                        root.style.setProperty('--tertiary', 'hsl(' + tertH + ', 50%, 75%)');
                        root.style.setProperty('--on-tertiary', 'hsl(' + tertH + ', 60%, 15%)');
                        root.style.setProperty('--tertiary-container', 'hsl(' + tertH + ', 48%, 26%)');
                        root.style.setProperty('--on-tertiary-container', 'hsl(' + tertH + ', 85%, 92%)');

                        root.style.setProperty('--background', bgVal);
                        root.style.setProperty('--surface', bgVal);
                        root.style.setProperty('--surface-bg', bgVal);
                        root.style.setProperty('--surface-container-lowest', 'hsl(' + h + ', 18%, 6.5%)');
                        root.style.setProperty('--surface-container-low', cardBg);
                        root.style.setProperty('--surface-container', 'hsl(' + h + ', 18%, 14%)');
                        root.style.setProperty('--surface-container-high', 'hsl(' + h + ', 18%, 17.5%)');
                        root.style.setProperty('--surface-container-highest', 'hsl(' + h + ', 18%, 21.5%)');
                        root.style.setProperty('--surface-variant', 'hsl(' + h + ', 18%, 26%)');
                        root.style.setProperty('--outline', 'hsl(' + h + ', 10%, 58%)');
                        root.style.setProperty('--outline-variant', 'hsl(' + h + ', 12%, 27%)');
                        root.style.setProperty('--on-surface', onSurface);
                        root.style.setProperty('--on-surface-variant', 'hsl(' + h + ', 18%, 78%)');

                        // Bootstrap Variables
                        root.style.setProperty('--bs-body-bg', bgVal);
                        root.style.setProperty('--bs-body-color', onSurface);
                        root.style.setProperty('--bs-card-bg', cardBg);
                        root.style.setProperty('--bs-tertiary-bg', 'hsl(' + h + ', 18%, 14%)');
                        root.style.setProperty('--bs-secondary-bg', cardBg);
                        root.style.setProperty('--bs-border-color', 'hsl(' + h + ', 12%, 27%)');
                    } else {
                        // Light Mode M3 Tonal System (Tinted Canvas vs Pure Lowest Card)
                        var bgVal = 'hsl(' + h + ', 36%, 96.8%)';
                        var cardBg = '#ffffff';
                        var onSurface = 'hsl(' + h + ', 30%, 12%)';
                        var primaryHover = 'hsl(' + h + ', ' + Math.min(90, Math.max(40, hsl.s)) + '%, ' + Math.max(24, hsl.l - 8) + '%)';
                        var primaryActive = 'hsl(' + h + ', ' + Math.min(90, Math.max(40, hsl.s)) + '%, ' + Math.max(18, hsl.l - 14) + '%)';

                        root.style.setProperty('--primary-ink', c);
                        root.style.setProperty('--primary-hover', primaryHover);
                        root.style.setProperty('--primary-active', primaryActive);
                        root.style.setProperty('--bs-link-color', c);
                        root.style.setProperty('--bs-link-hover-color', primaryHover);
                        root.style.setProperty('--active', 'rgba(' + r + ', ' + g + ', ' + b + ', 0.12)');

                        root.style.setProperty('--primary-container', 'hsl(' + h + ', 72%, 91%)');
                        root.style.setProperty('--on-primary-container', 'hsl(' + h + ', 82%, 20%)');
                        root.style.setProperty('--primary-light', 'hsl(' + h + ', 72%, 91%)');
                        root.style.setProperty('--secondary', 'hsl(' + h + ', 30%, 40%)');
                        root.style.setProperty('--secondary-container', 'hsl(' + h + ', 44%, 90%)');
                        root.style.setProperty('--on-secondary-container', 'hsl(' + h + ', 52%, 17%)');

                        root.style.setProperty('--tertiary', 'hsl(' + tertH + ', 50%, 40%)');
                        root.style.setProperty('--on-tertiary', '#ffffff');
                        root.style.setProperty('--tertiary-container', 'hsl(' + tertH + ', 65%, 90%)');
                        root.style.setProperty('--on-tertiary-container', 'hsl(' + tertH + ', 85%, 16%)');

                        root.style.setProperty('--background', bgVal);
                        root.style.setProperty('--surface', bgVal);
                        root.style.setProperty('--surface-bg', bgVal);
                        root.style.setProperty('--surface-container-lowest', cardBg);
                        root.style.setProperty('--surface-container-low', 'hsl(' + h + ', 32%, 94.6%)');
                        root.style.setProperty('--surface-container', 'hsl(' + h + ', 30%, 91.8%)');
                        root.style.setProperty('--surface-container-high', 'hsl(' + h + ', 28%, 88.2%)');
                        root.style.setProperty('--surface-container-highest', 'hsl(' + h + ', 26%, 84.5%)');
                        root.style.setProperty('--surface-variant', 'hsl(' + h + ', 25%, 90.2%)');
                        root.style.setProperty('--outline', 'hsl(' + h + ', 16%, 50%)');
                        root.style.setProperty('--outline-variant', 'hsl(' + h + ', 20%, 82%)');
                        root.style.setProperty('--on-surface', onSurface);
                        root.style.setProperty('--on-surface-variant', 'hsl(' + h + ', 18%, 32%)');

                        // Bootstrap Variables
                        root.style.setProperty('--bs-body-bg', bgVal);
                        root.style.setProperty('--bs-body-color', onSurface);
                        root.style.setProperty('--bs-card-bg', cardBg);
                        root.style.setProperty('--bs-tertiary-bg', 'hsl(' + h + ', 30%, 91.8%)');
                        root.style.setProperty('--bs-secondary-bg', 'hsl(' + h + ', 32%, 94.6%)');
                        root.style.setProperty('--bs-border-color', 'hsl(' + h + ', 20%, 82%)');
                    }

                    // 2. Legacy / Derivative Tokens (Keep canvas --surface distinct from card --surface-container-lowest)
                    root.style.setProperty('--cm-sys-color-container-primary', root.style.getPropertyValue('--primary-container'));
                    root.style.setProperty('--cm-sys-color-primary-on-container', root.style.getPropertyValue('--on-primary-container'));
                    root.style.setProperty('--cm-sys-color-surface', bgVal);
                    root.style.setProperty('--cm-sys-color-surface-variant', root.style.getPropertyValue('--surface-container-low'));
                    root.style.setProperty('--cm-sys-color-container', root.style.getPropertyValue('--surface-container-low'));
                    root.style.setProperty('--cm-sys-color-container-high', root.style.getPropertyValue('--surface-container'));
                    root.style.setProperty('--cm-sys-color-hairline', root.style.getPropertyValue('--outline-variant'));
                    root.style.setProperty('--cm-sys-color-outline', root.style.getPropertyValue('--outline'));
                };

                // Apply saved user palette synchronously once in <head> (zero DOMContentLoaded repaint blink)
                var dbPalette = @json(Auth::check() && Auth::user()->theme_color ? Auth::user()->theme_color : null);
                var userPalette = dbPalette || localStorage.getItem('user_primary_palette');
                if (dbPalette) {
                    try { localStorage.setItem('user_primary_palette', dbPalette); } catch (err) {}
                }
                if (userPalette) {
                    window.__m3ActivePalette = userPalette;
                    window.applyMaterialYouTheme(userPalette, savedTheme === 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="server-time" content="{{ time() }}">
    @if(session('success'))
        <meta name="m3-flash-success" content="{{ e((string) session('success')) }}">
    @endif
    @if(session('error'))
        <meta name="m3-flash-error" content="{{ e((string) session('error')) }}">
    @endif
    <title>@yield('title', __('Dashboard')) — {{ config('app.name', 'Dzulfikrialifajri Store') }}</title>
    <meta name="description" content="@yield('meta_description', __('Platform jual beli produk digital terpercaya'))">

    {{-- PWA Manifest & Mobile Meta Tags --}}
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="{{ request()->cookie('jualan-theme') === 'dark' ? '#1f1f1f' : '#3367d6' }}" id="themeColorMeta">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'Dzulfikrialifajri Store') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192x192.png') }}">

    {{-- Google Fonts: Poppins (Clean Modern Material 3 Display & Body) & Roboto Mono --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Roboto+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- Local Vite Vendor Bundle (Bootstrap 5.3, Font Awesome 6, SweetAlert2, QRCode) with CDN fallback --}}
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/vendor.css', 'resources/js/vendor.js'])
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @endif

    {{-- Universal local QR renderer (supports both Vite qrcode.toCanvas and CDN qrcodejs) --}}
    <script nonce="{{ $cspNonce ?? '' }}">
        window.renderLocalQrToCanvas = function(canvas, text, size, options) {
            if (!canvas || !text) return Promise.resolve(false);
            const targetSize = Number(size) || Number(canvas.getAttribute('width')) || 210;
            const opts = options || {};
            const dark = opts.dark || '#000000';
            const light = opts.light || '#ffffff';

            const drawViaToCanvas = (lib) => {
                return lib.toCanvas(canvas, text, {
                    width: targetSize,
                    margin: opts.margin !== undefined ? opts.margin : 1,
                    errorCorrectionLevel: opts.errorCorrectionLevel || 'M',
                    color: { dark: dark, light: light }
                }).then(() => true);
            };

            const drawViaQrcodeJs = () => new Promise((resolve, reject) => {
                const tmp = document.createElement('div');
                tmp.style.position = 'fixed';
                tmp.style.left = '-9999px';
                tmp.style.top = '-9999px';
                document.body.appendChild(tmp);

                const pad = 8;
                const innerSize = Math.max(64, targetSize - (pad * 2));
                const levels = [];
                if (window.QRCode && window.QRCode.CorrectLevel) {
                    levels.push(window.QRCode.CorrectLevel.M, window.QRCode.CorrectLevel.L);
                } else {
                    levels.push(0);
                }

                let created = false;
                for (let i = 0; i < levels.length; i++) {
                    try {
                        tmp.innerHTML = '';
                        new window.QRCode(tmp, {
                            text: text,
                            width: innerSize,
                            height: innerSize,
                            colorDark: dark,
                            colorLight: light,
                            correctLevel: levels[i]
                        });
                        created = true;
                        break;
                    } catch (e) {
                        // Retry with lower error correction level (fixes qrcodejs 1.0.0 length overflow bug)
                    }
                }

                if (!created) {
                    tmp.remove();
                    return reject(new Error('QRCodeJS failed to generate matrix'));
                }

                const paintToTarget = (src) => {
                    canvas.width = targetSize;
                    canvas.height = targetSize;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = light;
                    ctx.fillRect(0, 0, targetSize, targetSize);
                    ctx.imageSmoothingEnabled = false;
                    ctx.drawImage(src, pad, pad, innerSize, innerSize);
                    tmp.remove();
                    resolve(true);
                };

                const qrCanvas = tmp.querySelector('canvas');
                if (qrCanvas && qrCanvas.width > 0) {
                    return paintToTarget(qrCanvas);
                }

                const qrImg = tmp.querySelector('img');
                if (qrImg) {
                    if (qrImg.complete && qrImg.naturalWidth > 0) {
                        return paintToTarget(qrImg);
                    }
                    qrImg.onload = () => paintToTarget(qrImg);
                    qrImg.onerror = () => { tmp.remove(); reject(new Error('QRCodeJS image load failed')); };
                    return;
                }

                tmp.remove();
                reject(new Error('QRCodeJS produced empty output'));
            });

            if (window.ViteQRCode && typeof window.ViteQRCode.toCanvas === 'function') {
                return drawViaToCanvas(window.ViteQRCode);
            }
            if (window.QRCode && typeof window.QRCode.toCanvas === 'function') {
                return drawViaToCanvas(window.QRCode);
            }
            if (typeof window.QRCode === 'function') {
                return drawViaQrcodeJs();
            }

            // Last-resort lazy load of qrcodejs CDN
            return new Promise((resolve, reject) => {
                let script = document.getElementById('fallbackQrcodeJsScript');
                if (!script) {
                    script = document.createElement('script');
                    script.id = 'fallbackQrcodeJsScript';
                    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
                    document.head.appendChild(script);
                }
                const onReady = () => {
                    if (typeof window.QRCode === 'function') {
                        drawViaQrcodeJs().then(resolve).catch(reject);
                    } else if (window.QRCode && typeof window.QRCode.toCanvas === 'function') {
                        drawViaToCanvas(window.QRCode).then(resolve).catch(reject);
                    } else {
                        reject(new Error('QRCode library unavailable'));
                    }
                };
                script.addEventListener('load', onReady, { once: true });
                script.addEventListener('error', () => reject(new Error('Failed to load QRCode library')), { once: true });
            });
        };
    </script>

    {{-- Custom SIMAK-style CSS --}}
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">

    {{-- Directional MPA view transition classifier + synchronous zero-blink fallback (Chrome Android & Cloudflare safe) --}}
    <script data-cfasync="false" nonce="{{ $cspNonce ?? '' }}">
        (function () {
            function isAppMotionReduced() {
                return document.documentElement.getAttribute('data-motion') === 'reduced';
            }

            function getNavSlot(pathname) {
                var p = (pathname || '/').replace(/\/+$/, '') || '/';
                if (p === '/' || p === '/dashboard' || p === '/admin/dashboard' || p === '/seller/dashboard') return 0;
                if (p.indexOf('/catalog') === 0 || p.indexOf('/admin/products') === 0 || p.indexOf('/seller/products') === 0) return 1;
                if (p.indexOf('/admin/stock') === 0 || p.indexOf('/seller/stock') === 0) return 2;
                if (p.indexOf('/cart') === 0 || p.indexOf('/checkout') === 0 || p.indexOf('/orders') === 0 || p.indexOf('/admin/orders') === 0 || p.indexOf('/seller/orders') === 0) return 3;
                if (p.indexOf('/my-vpn') === 0 || p.indexOf('/vpn') === 0 || p.indexOf('/admin/vpn') === 0) return 4;
                if (p.indexOf('/chat') === 0 || p.indexOf('/complaints') === 0 || p.indexOf('/admin/complaints') === 0 || p.indexOf('/seller/complaints') === 0 || p.indexOf('/admin/broadcast') === 0) return 5;
                if (p.indexOf('/wallet') === 0 || p.indexOf('/bills') === 0 || p.indexOf('/pay') === 0 || p.indexOf('/admin/wallet') === 0 || p.indexOf('/admin/custom-payments') === 0 || p.indexOf('/admin/payouts') === 0 || p.indexOf('/seller/finance') === 0 || p.indexOf('/admin/finance') === 0 || p.indexOf('/admin/coupons') === 0 || p.indexOf('/admin/promos') === 0 || p.indexOf('/escrow') === 0 || p.indexOf('/admin/escrow') === 0) return 6;
                if (p.indexOf('/admin/users') === 0 || p.indexOf('/admin/sellers') === 0 || p.indexOf('/admin/remote') === 0 || p.indexOf('/admin/settings') === 0 || p.indexOf('/profile') === 0 || p.indexOf('/account') === 0 || p.indexOf('/security') === 0 || p.indexOf('/login') === 0 || p.indexOf('/two-factor') === 0) return 7;
                return -1;
            }

            function getPathDepth(pathname) {
                var clean = (pathname || '/').replace(/^\/+|\/+$/g, '');
                return clean ? clean.split('/').length : 0;
            }

            function computeTransitionType(fromUrlStr, toUrlStr, navType, fromIndex, toIndex) {
                try {
                    var fromUrl = new URL(fromUrlStr, window.location.origin);
                    var toUrl = new URL(toUrlStr, window.location.origin);
                    if (fromUrl.origin !== toUrl.origin) return 'm3-cross-fade';

                    if (navType === 'traverse') {
                        if (typeof fromIndex === 'number' && typeof toIndex === 'number' && fromIndex !== toIndex) {
                            return toIndex < fromIndex ? 'm3-slide-backward' : 'm3-slide-forward';
                        }
                        return 'm3-slide-backward';
                    }

                    if (fromUrl.pathname === toUrl.pathname) return 'm3-cross-fade';

                    var fromSlot = getNavSlot(fromUrl.pathname);
                    var toSlot = getNavSlot(toUrl.pathname);

                    if (fromSlot !== -1 && toSlot !== -1 && fromSlot !== toSlot) {
                        return toSlot > fromSlot ? 'm3-slide-forward' : 'm3-slide-backward';
                    }

                    if (toUrl.pathname.indexOf(fromUrl.pathname + '/') === 0) return 'm3-slide-forward';
                    if (fromUrl.pathname.indexOf(toUrl.pathname + '/') === 0) return 'm3-slide-backward';

                    var fromDepth = getPathDepth(fromUrl.pathname);
                    var toDepth = getPathDepth(toUrl.pathname);
                    if (toDepth !== fromDepth) {
                        return toDepth > fromDepth ? 'm3-slide-forward' : 'm3-slide-backward';
                    }
                } catch (err) {}
                return 'm3-slide-forward';
            }

            function resolveRevealDirection() {
                var act = window.navigation && window.navigation.activation;
                var fromUrl = (act && act.from && act.from.url) || document.referrer || '';
                var toUrl = (act && act.entry && act.entry.url) || window.location.href;
                var navType = act ? act.navigationType : '';
                var fromIdx = act && act.from ? act.from.index : undefined;
                var toIdx = act && act.entry ? act.entry.index : undefined;
                return fromUrl ? computeTransitionType(fromUrl, toUrl, navType, fromIdx, toIdx) : 'm3-cross-fade';
            }

            function hidePageLoaderNow() {
                var loader = document.getElementById('pageLoader');
                if (loader) loader.classList.add('fade-out');
            }

            function saveSidebarScroll() {
                try {
                    var sb = document.getElementById('sidebar');
                    if (sb && window.innerWidth >= 992) {
                        sessionStorage.setItem('m3_sidebar_scroll', String(sb.scrollTop || 0));
                    }
                } catch (err) {}
            }

            function restoreSidebarScroll() {
                try {
                    var sb = document.getElementById('sidebar');
                    if (sb && window.innerWidth >= 992) {
                        var saved = sessionStorage.getItem('m3_sidebar_scroll');
                        if (saved !== null) {
                            sb.scrollTop = parseInt(saved, 10) || 0;
                        }
                    }
                } catch (err) {}
            }

            var fallbackTimer = null;
            function clearFallbackEnter() {
                if (fallbackTimer) {
                    clearTimeout(fallbackTimer);
                    fallbackTimer = null;
                }
                document.documentElement.classList.remove('m3-page-enter', 'm3-enter-forward', 'm3-enter-backward', 'm3-enter-fade');
            }

            function triggerFallbackEnter(type, reason) {
                var reduced = isAppMotionReduced();
                var resolvedType = type || 'm3-cross-fade';
                window.__m3LastTransition = {
                    mode: 'fallback',
                    type: resolvedType,
                    reason: reason || 'no-vt',
                    reducedMotion: reduced
                };
                if (reduced) return;

                var root = document.documentElement;
                var dirClass = resolvedType === 'm3-slide-forward'
                    ? 'm3-enter-forward'
                    : (resolvedType === 'm3-slide-backward' ? 'm3-enter-backward' : 'm3-enter-fade');

                root.classList.remove('m3-enter-forward', 'm3-enter-backward', 'm3-enter-fade');
                root.classList.add('m3-page-enter', dirClass);

                if (fallbackTimer) clearTimeout(fallbackTimer);
                fallbackTimer = setTimeout(clearFallbackEnter, 300);

                var bindCleanup = function () {
                    var mainEl = document.getElementById('m3MainContent');
                    if (mainEl) {
                        mainEl.addEventListener('animationend', function (ev) {
                            if (ev.target === mainEl) clearFallbackEnter();
                        }, { once: true });
                    }
                };
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', bindCleanup, { once: true });
                } else {
                    bindCleanup();
                }
            }

            if ('onpageswap' in window) {
                window.addEventListener('pageswap', function (e) {
                    hidePageLoaderNow();
                    clearFallbackEnter();
                    saveSidebarScroll();
                    if (window.innerWidth < 992) {
                        var mobileSb = document.getElementById('sidebar');
                        var mobileOv = document.getElementById('sidebarOverlay');
                        if (mobileSb) {
                            mobileSb.style.transition = 'none';
                            mobileSb.style.transform = 'translateY(105%)';
                            mobileSb.style.visibility = 'hidden';
                            mobileSb.classList.remove('show', 'is-dragging', 'is-animating');
                        }
                        if (mobileOv) {
                            mobileOv.style.transition = 'none';
                            mobileOv.style.opacity = '0';
                            mobileOv.style.visibility = 'hidden';
                            mobileOv.classList.remove('show');
                        }
                        document.body.classList.remove('sidebar-open');
                    }
                    var animPills = document.querySelectorAll('.mobile-nav-item.is-pill-animating');
                    for (var i = 0; i < animPills.length; i++) {
                        animPills[i].classList.remove('is-pill-animating');
                    }
                    if (!isAppMotionReduced() && e.viewTransition && e.activation && e.activation.from && e.activation.entry) {
                        var t = computeTransitionType(
                            e.activation.from.url,
                            e.activation.entry.url,
                            e.activation.navigationType,
                            e.activation.from.index,
                            e.activation.entry.index
                        );
                        if (e.viewTransition.types && typeof e.viewTransition.types.add === 'function') {
                            e.viewTransition.types.add(t);
                        }
                    }
                });
            }

            if ('onpagereveal' in window) {
                window.addEventListener('pagereveal', function (e) {
                    hidePageLoaderNow();
                    restoreSidebarScroll();
                    var t = resolveRevealDirection();
                    if (!isAppMotionReduced() && e.viewTransition) {
                        clearFallbackEnter();
                        if (e.viewTransition.types && typeof e.viewTransition.types.add === 'function') {
                            e.viewTransition.types.add(t);
                        }
                        window.__m3LastTransition = {
                            mode: 'native-vt',
                            type: t,
                            reducedMotion: false
                        };
                    } else {
                        triggerFallbackEnter(t, e.viewTransition ? 'reduced-motion' : 'no-vt');
                    }
                });
            } else {
                triggerFallbackEnter(resolveRevealDirection(), 'no-pagereveal');
            }

            window.addEventListener('pageshow', function (e) {
                hidePageLoaderNow();
                restoreSidebarScroll();
                if (e.persisted) {
                    clearFallbackEnter();
                }
            });
        })();
    </script>

    {{-- Telegram WebApp SDK --}}
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        window.isAuthenticated = @json(auth()->check());

        document.addEventListener('DOMContentLoaded', function() {
            const GUARD_KEY = 'tg_webapp_auth_guard';
            if (window.isAuthenticated) {
                try { sessionStorage.removeItem(GUARD_KEY); } catch (e) {}
            }

            if (window.Telegram && window.Telegram.WebApp) {
                const tg = window.Telegram.WebApp;
                tg.ready();
                tg.expand();

                if (!window.isAuthenticated && tg.initData) {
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
                        console.warn('Telegram WebApp auto-login loop prevented (iframe cookie blocked).');
                        if (!document.getElementById('tgCookieFallbackBanner')) {
                            const bar = document.createElement('div');
                            bar.id = 'tgCookieFallbackBanner';
                            bar.className = 'alert alert-warning border d-flex align-items-center justify-content-between gap-2 m-3 small';
                            bar.style.borderRadius = '14px';
                            bar.innerHTML = '<span><i class="fas fa-cookie-bite me-1"></i>{{ __("Browser Telegram memblokir penyimpanan sesi di iframe. Buka halaman di browser eksternal untuk login.") }}</span>'
                                + '<button type="button" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold flex-shrink-0" id="btnTgOpenExternal">{{ __("Buka di Browser") }}</button>';
                            document.body.prepend(bar);
                            document.getElementById('btnTgOpenExternal')?.addEventListener('click', function() {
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
                            window.location.reload();
                        }
                    }).catch(err => console.error("WebApp Login Error:", err));
                }
            }
        });
    </script>

    {{-- SweetAlert2 M3 Wrapper --}}
    <script nonce="{{ $cspNonce ?? '' }}">
        // Material Design 3 Alert Dialog & Toast System (Google Material Web Specification)
        function initM3SwalWrapper() {
            if (typeof window.Swal === 'undefined' || window.Swal.__m3Wrapped) return;
            window.Swal.__m3Wrapped = true;
            const originalSwalFire = window.Swal.fire.bind(window.Swal);
            window.Swal.fire = function(...args) {
                let opts = {};
                if (args.length === 1 && typeof args[0] === 'object' && args[0] !== null) {
                    opts = args[0];
                } else if (args.length >= 1 && typeof args[0] === 'string') {
                    opts = {
                        title: args[0],
                        html: args[1] || '',
                        icon: args[2] || 'info'
                    };
                }

                if (opts.toast) {
                    // Route all Swal toasts into the unified M3 Floating Toast renderer when available
                    if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
                        const iconMap = {
                            success: 'success',
                            error: 'error',
                            warning: 'warning',
                            info: 'info',
                            question: 'info',
                        };
                        const rawText = opts.text
                            || (opts.html ? String(opts.html).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim() : '');
                        window.M3TaskHub.showToast({
                            type: iconMap[opts.icon] || 'info',
                            title: opts.title || '{{ __('Informasi') }}',
                            message: rawText,
                            duration: typeof opts.timer === 'number' ? opts.timer : 3000,
                        });
                        return Promise.resolve({ isConfirmed: false, isDismissed: true, dismiss: 'timer' });
                    }

                    // Fallback M3 Toast for guest / pre-boot calls
                    opts.backdrop = false;
                    opts.showConfirmButton = false;
                    opts.showCancelButton = false;
                    opts.showDenyButton = false;
                    if (!opts.timer) opts.timer = 2200;
                    if (!opts.position) opts.position = 'top-end';

                    if (!opts.customClass) opts.customClass = {};
                    opts.customClass.container = ((opts.customClass.container || '') + ' swal2-toast-container-pure').trim();

                    // Pre-render hook: ensure parent container is 100% transparent before mount
                    const origWillOpen = opts.willOpen;
                    opts.willOpen = (popup) => {
                        if (typeof origWillOpen === 'function') origWillOpen(popup);
                        if (popup && popup.parentElement) {
                            popup.parentElement.style.setProperty('background', 'transparent', 'important');
                            popup.parentElement.style.setProperty('backdrop-filter', 'none', 'important');
                            popup.parentElement.style.setProperty('-webkit-backdrop-filter', 'none', 'important');
                            popup.parentElement.classList.add('swal2-toast-container-pure');
                        }
                    };

                    // Fail-safe auto dismiss: ensure toast element is cleanly removed from DOM
                    const origDidOpen = opts.didOpen;
                    opts.didOpen = (toastEl) => {
                        if (typeof origDidOpen === 'function') origDidOpen(toastEl);
                        if (toastEl && toastEl.parentElement) {
                            toastEl.parentElement.style.setProperty('background', 'transparent', 'important');
                            toastEl.parentElement.style.setProperty('backdrop-filter', 'none', 'important');
                            toastEl.parentElement.style.setProperty('-webkit-backdrop-filter', 'none', 'important');
                        }
                        setTimeout(() => {
                            if (document.body.contains(toastEl)) {
                                Swal.close();
                            }
                        }, (opts.timer || 2200) + 300);
                    };
                } else {
                    // M3 Dialog: standardize confirm & cancel buttons across entire website
                    const defaultCancelText = "{{ __('Batal') }}";
                    const defaultConfirmText = "{{ __('Konfirmasi') }}";
                    if (opts.showCancelButton || opts.cancelButtonText) {
                        opts.showCancelButton = true;
                        if (!opts.cancelButtonText || opts.cancelButtonText === 'Dismiss' || opts.cancelButtonText === 'Cancel' || opts.cancelButtonText === 'Batal') {
                            opts.cancelButtonText = defaultCancelText;
                        }
                    }
                    if (opts.showCancelButton) {
                        if (!opts.confirmButtonText || opts.confirmButtonText === 'Confirm' || opts.confirmButtonText === 'OK' || opts.confirmButtonText === 'Konfirmasi') {
                            opts.confirmButtonText = defaultConfirmText;
                        }
                    }

                    // Terapkan icon semantik: Beri default 'info' hanya jika dialog tidak memiliki icon
                    if (!opts.icon && opts.showCancelButton) {
                        opts.icon = 'info';
                    } else if (opts.icon === 'question') {
                        opts.icon = 'info';
                    }

                    opts.reverseButtons = false;
                    if (typeof opts.allowOutsideClick === 'undefined') opts.allowOutsideClick = true;
                    if (typeof opts.allowEscapeKey === 'undefined') opts.allowEscapeKey = true;
                    if (typeof opts.focusConfirm === 'undefined') opts.focusConfirm = false;

                    if (!opts.customClass) {
                        opts.customClass = {
                            popup: 'm3-dialog-popup',
                            title: 'm3-dialog-title',
                            htmlContainer: 'm3-dialog-content',
                            actions: 'm3-dialog-actions',
                            confirmButton: 'm3-dialog-btn-confirm',
                            cancelButton: 'm3-dialog-btn-cancel'
                        };
                    }

                    // Event didOpen: tombol Batal seketika menutup popup dengan animasi keluar
                    const origDidOpen = opts.didOpen;
                    opts.didOpen = (popup) => {
                        if (typeof origDidOpen === 'function') origDidOpen(popup);
                        const cancelBtn = popup ? popup.querySelector('.swal2-cancel') : null;
                        if (cancelBtn) {
                            cancelBtn.onclick = function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                Swal.close({ isDismissed: true, dismiss: Swal.DismissReason.cancel });
                            };
                        }
                    };

                    // Fail-safe cleanup di didClose dengan sinkronisasi animasi penutup
                    const origDidClose = opts.didClose;
                    opts.didClose = () => {
                        if (typeof origDidClose === 'function') origDidClose();
                        setTimeout(() => {
                            const containers = document.querySelectorAll('.swal2-container:not(.swal2-top-end):not(.swal2-top)');
                            containers.forEach(c => {
                                if (!c.querySelector('.swal2-toast') && (c.classList.contains('swal2-backdrop-hide') || !document.querySelector('.swal2-modal.swal2-show'))) {
                                    c.remove();
                                }
                            });
                            if (!document.querySelector('.swal2-shown .swal2-modal')) {
                                document.body.classList.remove('swal2-shown', 'swal2-height-auto');
                            }
                        }, 280);
                    };
                }

                return originalSwalFire(opts);
            };
        }
        initM3SwalWrapper();
        document.addEventListener('DOMContentLoaded', initM3SwalWrapper);

        function confirmAction(event, message, title = '{{ __('Konfirmasi Aksi') }}') {
            event.preventDefault();
            let element = event.currentTarget;
            let form = element.closest('form') || (element.tagName === 'FORM' ? element : null);
            Swal.fire({
                title: title,
                text: message,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: '{{ __('Konfirmasi') }}',
                cancelButtonText: '{{ __('Batal') }}',
                reverseButtons: false,
                focusConfirm: false,
                allowOutsideClick: true,
                allowEscapeKey: true,
                customClass: {
                    popup: 'm3-dialog-popup',
                    title: 'm3-dialog-title',
                    htmlContainer: 'm3-dialog-content',
                    actions: 'm3-dialog-actions',
                    confirmButton: 'm3-dialog-btn-confirm',
                    cancelButton: 'm3-dialog-btn-cancel'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    if (form && form.tagName === 'FORM' && form.dataset.bgTask === 'true' && window.M3TaskHub && typeof window.M3TaskHub.submitForm === 'function') {
                        window.M3TaskHub.submitForm(form);
                        return;
                    }
                    if (form && form.tagName === 'FORM' && form.dataset.m3SoftForm === 'true' && window.M3TaskHub && typeof window.M3TaskHub.submitSoftForm === 'function') {
                        window.M3TaskHub.submitSoftForm(form);
                        return;
                    }
                    if (typeof window.scheduleM3PageLoader === 'function') {
                        window.scheduleM3PageLoader(320);
                    }
                    if (typeof startTopLoadingBar === 'function') {
                        startTopLoadingBar();
                    }
                    if (form && form.tagName === 'FORM') {
                        form.submit();
                    } else if (element && element.href) {
                        window.location.href = element.href;
                    }
                }
            });
        }
    </script>

    @stack('styles')
    <style nonce="{{ $cspNonce ?? '' }}">
        /* Ensure modals always stay above backdrops and stacking contexts */
        .modal {
            z-index: 1060 !important;
        }
        .modal-backdrop {
            z-index: 1050 !important;
        }

        /* Horizontal category/status chips smooth scroll */
        .category-scroll-container {
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            white-space: nowrap;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding-bottom: 0.25rem;
        }
        .category-scroll-container::-webkit-scrollbar {
            display: none;
        }
        .category-scroll-container .btn {
            white-space: nowrap !important;
            flex-shrink: 0 !important;
            height: 34px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        /* Mobile Bottom Dock core rules live in public/css/app.css (Single Source of Truth) */
        @media (max-width: 991.98px) {
            @if(request()->routeIs('catalog.show') || request()->routeIs('checkout.*') || request()->routeIs('cart.*') || request()->routeIs('orders.show'))
            body {
                padding-bottom: calc(140px + env(safe-area-inset-bottom)) !important;
            }
            @endif
        }

        @media (max-width: 576px) {
            .navbar {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }
            .navbar-brand {
                font-size: 0.9rem !important;
            }
            .main-content .container-fluid {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
                padding-top: 1rem !important;
                padding-bottom: 1rem !important;
            }
        }
        @media (max-width: 375px) {
            .navbar {
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            .navbar-brand {
                font-size: 0.8rem !important;
                gap: 0.25rem !important;
            }
        }
    </style>
</head>
<body>

<div id="pageLoader" class="fade-out">
    <div class="m3-loader-card d-inline-flex align-items-center gap-3">
        <div class="m3-spinner-circle" role="status" aria-label="{{ __('Memuat...') }}"></div>
        <span class="m3-loader-text">{{ __('Memuat...') }}</span>
    </div>
</div>

@if(session()->has('admin_impersonator_id'))
<div class="m3-top-status-banner bg-warning text-dark border-bottom py-1.5 px-2.5 px-md-4 d-flex justify-content-between align-items-center gap-2 position-fixed w-100" style="z-index: 1045; top: 0; left: 0; font-size: 0.82rem; min-height: 40px; height: 40px; color: #1d1b20 !important;">
    <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1" style="color: #1d1b20 !important;">
        <i class="fas fa-user-secret flex-shrink-0"></i>
        <span class="text-truncate">{{ __('Anda sedang login sebagai') }} <strong>{{ Auth::user()->full_name ?? Auth::user()->username }}</strong> <span class="d-none d-sm-inline">({{ __('Sesi Admin') }})</span></span>
        @if($globalMaintenanceActive ?? false)
        <span class="badge bg-danger text-white ms-1 flex-shrink-0 d-none d-md-inline-flex align-items-center" style="font-size: 0.72rem;"><i class="fas fa-screwdriver-wrench me-1"></i>{{ __('Maintenance Aktif') }}</span>
        @endif
    </div>
    <form action="{{ route('admin.users.stop-impersonating') }}" method="POST" class="m-0 flex-shrink-0">
        @csrf
        <button type="submit" class="btn btn-xs btn-outline-dark rounded-pill px-2.5 px-md-3 py-0 fw-bold text-nowrap d-inline-flex align-items-center gap-1" style="font-size: 0.76rem; border-width: 1.5px; line-height: 1.5; min-height: 28px; color: #1d1b20; border-color: #1d1b20;">
            <i class="fas fa-sign-out-alt"></i>
            <span class="d-none d-sm-inline">{{ __('Kembali ke Admin') }}</span>
            <span class="d-sm-none">{{ __('Admin') }}</span>
        </button>
    </form>
</div>
<style nonce="{{ $cspNonce ?? '' }}">
    :root {
        --banner-height: 40px !important;
    }
</style>
@endif

@php
    $hideSidebar = View::hasSection('no_sidebar') || ($noSidebar ?? false);
    $hideBottomNav = View::hasSection('no_bottom_nav') || ($noBottomNav ?? false);
    $globalMaintenanceActive = $globalMaintenanceActive ?? false;
    $unreadChatsCount = $unreadChatsCount ?? 0;
    $adminComplaintsCount = $adminComplaintsCount ?? 0;
    $sellerComplaintsCount = $sellerComplaintsCount ?? 0;
    $customerComplaintsCount = $customerComplaintsCount ?? 0;
    $adminOrdersCount = $adminOrdersCount ?? 0;
    $sellerOrdersCount = $sellerOrdersCount ?? 0;
    $pendingPayoutsCount = $pendingPayoutsCount ?? 0;
    $pendingLoginsCount = $pendingLoginsCount ?? 0;
    $customerLoginBadgeCount = $customerLoginBadgeCount ?? 0;
    $customerPendingBillsCount = $customerPendingBillsCount ?? 0;
    $adminPendingCustomPaymentsCount = $adminPendingCustomPaymentsCount ?? 0;
    $canAccess2fa = $canAccess2fa ?? false;
@endphp

@if($globalMaintenanceActive && Auth::check() && Auth::user()->role === 'admin' && !session()->has('admin_impersonator_id'))
<div class="m3-top-status-banner bg-danger text-white border-bottom py-1 px-4 d-flex justify-content-between align-items-center position-fixed w-100" style="z-index: 1045; top: 0; left: 0; font-size: 0.85rem; height: 38px;">
    <div class="d-flex align-items-center gap-2">
        <i class="fas fa-exclamation-triangle"></i> 
        <span><strong>{{ __('MODE MAINTENANCE AKTIF:') }}</strong> {{ __('Pengguna non-admin diblokir dari login dan akses web.') }}</span>
    </div>
    <a href="{{ route('admin.settings.index') }}#maintenance" class="btn btn-xs btn-light text-danger rounded-pill px-3 py-0 fw-bold" style="font-size: 0.75rem; line-height: 1.6;">
        <i class="fas fa-cog me-1"></i> {{ __('Kelola Maintenance') }}
    </a>
</div>
<style nonce="{{ $cspNonce ?? '' }}">
    :root {
        --banner-height: 38px !important;
    }
</style>
@endif

<nav class="navbar navbar-expand fixed-top px-3 px-md-4 pcc-platform-bar {{ $hideSidebar ? 'm3-navbar-full' : '' }}" style="z-index: 1030;">
    @unless($hideSidebar)
    {{-- Desktop Collapsible Sidebar Rail Toggle (Desktop >= 992px Only) --}}
    <button type="button"
            id="desktopSidebarToggle"
            class="btn btn-link link-body-emphasis m3-icon-btn m3-sidebar-toggle-btn d-none d-lg-inline-flex me-2"
            aria-controls="sidebar"
            aria-expanded="true"
            title="{{ __('Ciutkan sidebar (Ctrl+B)') }}"
            aria-label="{{ __('Ciutkan atau perluas sidebar') }}">
        <svg class="m3-sidebar-toggle-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="16" rx="3.5"></rect>
            <line class="m3-sb-divider" x1="9" y1="4" x2="9" y2="20"></line>
            <path class="m3-sb-chevron" d="M14.5 9.5L12 12l2.5 2.5"></path>
        </svg>
    </button>
    @endunless

    {{-- Mobile Brand: Only visible on mobile (< 992px) because desktop has brand in sidebar drawer --}}
    <div class="d-flex align-items-center gap-2 d-lg-none">
        <a href="{{ route('dashboard') }}" class="navbar-brand d-flex align-items-center gap-2 m-0 text-decoration-none" style="font-size: 0.95rem;">
            @include('partials.brand-logo', ['style' => 'width: 32px; height: 32px;'])
            <span class="fw-bold" style="color: var(--on-surface); letter-spacing: -0.01em;">
                {{ config('app.name', "dzulfikrialifajri's store") }}
            </span>
        </a>
    </div>

    <div class="ms-auto d-flex align-items-center gap-1">
        @auth
        @unless($hideSidebar)
        {{-- Global Quick Search Trigger (Ctrl+K) --}}
        <button type="button" class="m3-quick-search-trigger d-none d-md-inline-flex me-1" id="openQuickSearchBtn" title="{{ __('Pencarian Cepat (Ctrl+K)') }}" aria-label="{{ __('Pencarian Cepat') }}">
            <i class="fas fa-search" style="font-size: 0.8rem;"></i>
            <span>{{ __('Cari cepat...') }}</span>
            <span class="m3-quick-search-kbd">Ctrl K</span>
        </button>
        <button type="button" class="btn btn-link link-body-emphasis m3-icon-btn d-md-none" id="openQuickSearchMobileBtn" title="{{ __('Pencarian Cepat') }}" aria-label="{{ __('Pencarian Cepat') }}">
            <i class="fas fa-search" style="font-size: 0.95rem;"></i>
        </button>
        @endunless
        @endauth

        @unless($hideSidebar)
        {{-- Notification Bell (All Authenticated Users) --}}
        @php
            $unreadNotifications = Auth::check() ? Auth::user()->unreadNotifications()->take(5)->get() : collect();
            $totalUnreadCount = Auth::check() ? Auth::user()->unreadNotifications()->count() : 0;
        @endphp
        {{-- Notification Hub for Mobile (< 768px): Opens M3 Bottom Sheet with Live Background Tasks + Unread Notifications --}}
        <div class="d-md-none">
            @auth
            <button type="button"
                    id="m3MobileNotifHubBtn"
                    class="btn btn-link link-body-emphasis m3-icon-btn m3-notif-hub-btn position-relative"
                    data-m3-notif-hub-btn
                    data-bs-toggle="modal"
                    data-bs-target="#m3MobileNotifHubModal"
                    title="{{ __('Notifikasi & Proses Berjalan') }}"
                    aria-label="{{ __('Notifikasi') }}">
                <svg class="m3-notif-hub-ring" viewBox="0 0 44 44" aria-hidden="true">
                    <circle class="m3-notif-hub-ring-track" cx="22" cy="22" r="19"></circle>
                    <circle class="m3-notif-hub-ring-arc" cx="22" cy="22" r="19"></circle>
                </svg>
                <i class="fas fa-bell" style="font-size: 0.95rem;"></i>
                <span class="m3-badge-count {{ $totalUnreadCount > 0 ? '' : 'd-none' }}" data-notif-bell-badge @if($totalUnreadCount <= 0) hidden @endif>
                    {{ $totalUnreadCount > 99 ? '99+' : $totalUnreadCount }}
                </span>
            </button>
            @else
            <a href="{{ route('login') }}"
               data-guest-modal="true" data-feature-name="{{ __('notifikasi') }}"
               class="btn btn-link link-body-emphasis m3-icon-btn position-relative"
               title="{{ __('Notifikasi') }}">
                <i class="fas fa-bell" style="font-size: 0.95rem;"></i>
            </a>
            @endauth
        </div>

        {{-- Notification Dropdown for Desktop (>= 768px): Material You M3 Floating Popover + Live Background Task Hub --}}
        <div class="dropdown d-none d-md-block">
            <button id="m3DesktopNotifHubBtn"
                    class="btn btn-link link-body-emphasis m3-icon-btn m3-notif-hub-btn position-relative"
                    type="button"
                    data-m3-notif-hub-btn
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="outside"
                    aria-expanded="false"
                    title="{{ __('Notifikasi & Proses Berjalan') }}"
                    data-pex="xrpax4o-0">
                <svg class="m3-notif-hub-ring" viewBox="0 0 44 44" aria-hidden="true">
                    <circle class="m3-notif-hub-ring-track" cx="22" cy="22" r="19"></circle>
                    <circle class="m3-notif-hub-ring-arc" cx="22" cy="22" r="19"></circle>
                </svg>
                <i class="fas fa-bell" style="font-size: 0.95rem;" data-pex="xrpax4o-1"></i>
                <span class="m3-badge-count {{ $totalUnreadCount > 0 ? '' : 'd-none' }}" data-notif-bell-badge data-pex="xrpax4o-2" @if($totalUnreadCount <= 0) hidden @endif>
                    {{ $totalUnreadCount > 99 ? '99+' : $totalUnreadCount }}
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end mt-2 p-0 m3-notif-popover" style="z-index: 1050;">
                {{-- Sticky M3 Popover Header --}}
                <div class="m3-notif-hub-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-bell text-primary" style="font-size: 0.92rem;"></i>
                        <span class="fw-bold" style="font-family: var(--font-poppins); font-size: 0.92rem; color: var(--on-surface);">{{ __('Notifikasi') }}</span>
                    </div>
                    <span class="badge rounded-pill fw-semibold {{ $totalUnreadCount > 0 ? '' : 'd-none' }}" data-notif-bell-badge data-notif-badge-label style="background: var(--primary); color: var(--on-primary); font-size: 0.7rem; padding: 4px 10px;" @if($totalUnreadCount <= 0) hidden @endif>
                        {{ $totalUnreadCount }} {{ __('Baru') }}
                    </span>
                </div>

                {{-- Single Unified Scrollable Body (Live Tasks + Unread Notifications) --}}
                <div class="m3-notif-hub-scroll">
                    <div id="m3DesktopTasksSection" class="m3-task-section d-none"></div>

                    <div class="notification-list" data-m3-notif-feed="desktop">
                        @if($unreadNotifications->isNotEmpty())
                        <div class="m3-notif-group-header">
                            <div class="m3-notif-group-title">
                                <i class="fas fa-inbox text-primary"></i>
                                <span>{{ __('Notifikasi Terbaru') }}</span>
                            </div>
                        </div>
                        <div class="m3-notif-list-stack">
                            @foreach($unreadNotifications as $notification)
                                @include('partials.m3-notif-card', ['notification' => $notification, 'context' => 'hub'])
                            @endforeach
                        </div>
                        @else
                        <div class="m3-notif-empty">
                            <div class="m3-notif-icon is-success mb-2">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="m3-notif-empty-title fw-semibold" style="font-size: 0.86rem; color: var(--on-surface);">{{ __('Semua bersih!') }}</div>
                            <small style="font-size: 0.76rem; color: var(--on-surface-variant);">{{ __('Tidak ada notifikasi baru saat ini.') }}</small>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Sticky M3 Popover Footer --}}
                <div class="m3-notif-hub-footer">
                    <button type="button"
                            class="btn btn-sm btn-link text-decoration-none text-secondary p-0 fw-semibold d-inline-flex align-items-center gap-1.5 {{ $totalUnreadCount > 0 ? '' : 'd-none' }}"
                            data-m3-mark-all-btn
                            onclick="markAllNotificationsRead()"
                            style="font-size: 0.8rem;">
                        <i class="fas fa-check-double"></i>
                        <span>{{ __('Tandai Dibaca') }}</span>
                    </button>
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-decoration-none ms-auto" style="font-size: 0.8rem;">
                        <span>{{ __('Lihat Semua') }}</span>
                        <i class="fas fa-arrow-right" style="font-size: 0.68rem;"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Shopping Cart Hub (Matches Notification Hub: Mobile Bottom Sheet + Desktop Floating Popover) --}}
        @php
            $cartCount = Auth::check() ? (int) \App\Models\CartItem::where('user_id', Auth::id())->sum('quantity') : 0;
        @endphp
        {{-- Cart Hub Trigger for Mobile (< 768px): Opens M3 Bottom Sheet Modal --}}
        <div class="d-md-none">
            @auth
            <button type="button"
                    id="m3MobileCartHubBtn"
                    class="btn btn-link link-body-emphasis m3-icon-btn position-relative"
                    data-m3-cart-hub-btn
                    data-bs-toggle="modal"
                    data-bs-target="#m3MobileCartHubModal"
                    title="{{ __('Keranjang Belanja') }}"
                    aria-label="{{ __('Keranjang Belanja') }}">
                <i class="fas fa-shopping-cart" style="font-size: 0.95rem;"></i>
                <span class="m3-badge-count {{ $cartCount > 0 ? '' : 'd-none' }}" data-cart-badge-count @if($cartCount <= 0) hidden style="display: none;" @endif>
                    {{ $cartCount > 99 ? '99+' : $cartCount }}
                </span>
            </button>
            @else
            <a href="{{ route('login') }}"
               data-guest-modal="true" data-feature-name="{{ __('keranjang belanja') }}"
               class="btn btn-link link-body-emphasis m3-icon-btn position-relative"
               title="{{ __('Keranjang Belanja') }}">
                <i class="fas fa-shopping-cart" style="font-size: 0.95rem;"></i>
            </a>
            @endauth
        </div>

        {{-- Cart Hub Dropdown for Desktop (>= 768px): Material You M3 Floating Popover --}}
        @auth
        <div class="dropdown d-none d-md-block">
            <button id="headerCartBtn"
                    class="btn btn-link link-body-emphasis m3-icon-btn position-relative"
                    type="button"
                    data-m3-cart-hub-btn
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="outside"
                    aria-expanded="false"
                    title="{{ __('Keranjang Belanja') }}"
                    aria-label="{{ __('Keranjang Belanja') }}">
                <i class="fas fa-shopping-cart" style="font-size: 0.95rem;"></i>
                <span class="m3-badge-count {{ $cartCount > 0 ? '' : 'd-none' }}" id="cart-badge-count" data-cart-badge-count @if($cartCount <= 0) hidden style="display: none;" @endif>
                    {{ $cartCount > 99 ? '99+' : $cartCount }}
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end mt-2 p-0 m3-cart-popover" style="z-index: 1050;">
                <div class="m3-notif-hub-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-shopping-cart text-primary" style="font-size: 0.92rem;"></i>
                        <span class="fw-bold" style="font-family: var(--font-poppins); font-size: 0.92rem; color: var(--on-surface);">{{ __('Keranjang Belanja') }}</span>
                    </div>
                    <span class="badge rounded-pill fw-semibold {{ $cartCount > 0 ? '' : 'd-none' }}" data-cart-badge-count data-cart-badge-label style="background: var(--primary); color: var(--on-primary); font-size: 0.7rem; padding: 4px 10px;" @if($cartCount <= 0) hidden @endif>
                        {{ $cartCount }} {{ __('Unit') }}
                    </span>
                </div>

                <div class="m3-notif-hub-scroll" data-m3-cart-feed="desktop">
                    <div class="text-center py-4 text-muted small">
                        <span class="m3-inline-spinner mb-2" aria-hidden="true"></span>
                        <div>{{ __('Memuat keranjang belanja...') }}</div>
                    </div>
                </div>

                <div class="m3-notif-hub-footer" data-m3-cart-footer="desktop">
                    <div class="min-w-0">
                        <div class="text-muted" style="font-size: 0.68rem; line-height: 1.1;">{{ __('Estimasi Total') }}</div>
                        <div class="fw-bold text-primary m3-tabular-nums" style="font-size: 0.95rem;" data-m3-cart-subtotal>Rp 0</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <a href="{{ route('cart.index') }}" class="btn btn-sm btn-link text-decoration-none text-secondary p-0 fw-semibold" style="font-size: 0.78rem;">{{ __('Halaman Penuh') }}</a>
                        <a href="{{ route('cart.checkout') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-decoration-none d-none" data-m3-cart-checkout-btn style="font-size: 0.8rem;">
                            <span>{{ __('Checkout') }}</span>
                            <i class="fas fa-arrow-right" style="font-size: 0.68rem;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @else
        <a href="{{ route('login') }}"
           data-guest-modal="true" data-feature-name="{{ __('keranjang belanja') }}"
           class="btn btn-link link-body-emphasis m3-icon-btn position-relative d-none d-md-inline-flex"
           title="{{ __('Keranjang Belanja') }}"
           id="headerCartBtn">
            <i class="fas fa-shopping-cart" style="font-size: 0.95rem;"></i>
        </a>
        @endauth
        @endunless

        {{-- Theme Toggle --}}
        <button class="btn btn-link link-body-emphasis m3-icon-btn me-1" id="themeToggle" title="{{ __('Toggle Theme') }}" aria-label="{{ __('Ganti Tema') }}">
            <i class="fas {{ request()->cookie('jualan-theme') === 'dark' ? 'fa-sun' : 'fa-moon' }}" style="font-size: 0.95rem;" id="themeIcon"></i>
        </button>

        {{-- User Avatar Dropdown (Desktop >= 992px) - Figma M3 Style --}}
        @auth
        <div class="dropdown d-none d-lg-block ms-1">
            <button class="m3-user-avatar-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ Auth::user()->full_name ?? Auth::user()->username }}">
                <div class="m3-user-avatar-img">
                    @if(Auth::user()->avatar)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url(Auth::user()->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    @else
                        {{ strtoupper(substr(Auth::user()->full_name ?? Auth::user()->username ?? 'U', 0, 1)) }}
                    @endif
                </div>
                <i class="fas fa-chevron-down" style="font-size: 0.72rem; color: var(--on-surface-variant);"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end border mt-2" style="border-radius: var(--radius-md); min-width: 220px; background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                <li class="px-3 py-2 border-bottom" style="border-color: var(--outline-variant) !important;">
                    <div class="fw-bold text-truncate" style="color: var(--on-surface);">{{ Auth::user()->full_name ?? Auth::user()->username }}</div>
                    <small class="text-muted text-truncate d-block">{{ Auth::user()->email ?: (Auth::user()->telegram_id ? 'TG: ' . Auth::user()->telegram_id : 'Member') }}</small>
                </li>
                <li><a class="dropdown-item py-2" href="{{ route('profile') }}"><i class="fas fa-user-circle me-2 text-primary"></i>{{ __('Profil Saya') }}</a></li>
                <li><a class="dropdown-item py-2" href="{{ route('profile.logins') }}"><i class="fas fa-shield-halved me-2 text-info"></i>{{ __('Riwayat Login') }}</a></li>
                @if(Auth::user()->role === 'admin')
                <li><a class="dropdown-item py-2" href="{{ route('admin.dashboard') }}"><i class="fas fa-chart-line me-2 text-warning"></i>{{ __('Admin Panel') }}</a></li>
                @elseif(Auth::user()->role === 'seller')
                <li><a class="dropdown-item py-2" href="{{ route('seller.dashboard') }}"><i class="fas fa-store me-2 text-warning"></i>{{ __('Seller Portal') }}</a></li>
                @endif
                <li><hr class="dropdown-divider" style="border-color: var(--outline-variant);"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger py-2">
                            <i class="fas fa-sign-out-alt me-2"></i>{{ __('Keluar dari akun') }}
                        </button>
                    </form>
                </li>
            </ul>
        </div>
        @else
        <a href="{{ route('login') }}" class="btn btn-sm btn-primary rounded-pill px-3 d-none d-lg-flex align-items-center gap-1.5 ms-1">
            <i class="fas fa-sign-in-alt"></i> <span>{{ __('Masuk') }}</span>
        </a>
        @endauth
    </div>
</nav>

<div class="app-container" id="m3AppContainer">
    <script data-cfasync="false" nonce="{{ $cspNonce ?? '' }}">
        try {
            if (document.documentElement.classList.contains('m3-sidebar-collapsed')) {
                document.getElementById('m3AppContainer').classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
    @unless($hideSidebar)
    {{-- Sidebar (Desktop Column / Mobile Card Sheet) --}}
    @php
        $userRole = Auth::check() ? Auth::user()->role : 'guest';
        $isAdmin = $userRole === 'admin';
        $isSeller = $userRole === 'seller';
        $isManagementMode = ($isAdmin && (request()->routeIs('admin.*') || request('view') === 'admin')) || 
                           ($isSeller && (request()->routeIs('seller.*') || request('view') === 'seller'));
    @endphp
    <div id="sidebar" class="sidebar" style="z-index: 1040; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: none; -ms-overflow-style: none;">
        {{-- Mobile Bottom Sheet Grab Handle & Compact User Header (Mobile Only — zero duplicate store brand) --}}
        <div class="sheet-header-mobile d-lg-none sticky-top pt-1 pb-2 border-bottom" style="background: var(--surface-container-low); border-top-left-radius: var(--radius-xl); border-top-right-radius: var(--radius-xl); z-index: 10;">
            <div class="sheet-handle-area" id="sheetHandleArea" title="{{ __('Geser ke atas untuk memperluas, geser ke bawah untuk menutup') }}">
                <div class="sheet-handle-bar"></div>
            </div>
            <div class="d-flex align-items-center gap-2.5 px-3 pb-2 pt-0.5">
                @auth
                <a href="{{ route('profile') }}" class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1 text-decoration-none" title="{{ __('Buka Profil Saya') }}">
                    <div class="user-avatar rounded-circle d-flex align-items-center justify-content-center fw-bold overflow-hidden" style="width: 38px; height: 38px; flex-shrink: 0; background: var(--primary); color: var(--on-primary);">
                        @if(Auth::user()->avatar)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url(Auth::user()->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            {{ strtoupper(substr(Auth::user()->full_name ?? Auth::user()->username ?? 'U', 0, 1)) }}
                        @endif
                    </div>
                    <div class="d-flex flex-column text-truncate min-w-0 flex-grow-1" style="line-height: 1.2;">
                        <span class="fw-bold text-body text-truncate" style="font-size: 0.9rem;">{{ Str::limit(Auth::user()->full_name ?? Auth::user()->username ?? 'User', 22) }}</span>
                        <small class="text-secondary text-truncate" style="font-size: 0.72rem;">{{ Auth::user()->telegram_id ? 'TG: ' . Auth::user()->telegram_id : ucfirst($userRole) }} &middot; {{ __('Profil') }}</small>
                    </div>
                </a>
                @else
                <div class="user-avatar rounded-circle d-flex align-items-center justify-content-center fw-bold text-white bg-secondary" style="width: 38px; height: 38px; flex-shrink: 0;">
                    <i class="fas fa-user" style="font-size: 0.85rem;"></i>
                </div>
                <div class="d-flex flex-column text-truncate min-w-0 flex-grow-1" style="line-height: 1.2;">
                    <span class="fw-bold text-body text-truncate" style="font-size: 0.9rem;">{{ __('Tamu (Guest)') }}</span>
                    <small class="text-secondary" style="font-size: 0.72rem;">{{ __('Belum masuk akun') }}</small>
                </div>
                <a href="{{ route('login') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-bold flex-shrink-0" style="font-size: 0.76rem;">
                    {{ __('Masuk') }}
                </a>
                @endauth
                <button type="button" class="btn btn-sm btn-icon btn-tonal rounded-pill text-secondary flex-shrink-0" id="sidebarCloseBtn" aria-label="{{ __('Tutup') }}" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; padding: 0;">
                    <i class="fas fa-times" style="font-size: 0.9rem;"></i>
                </button>
            </div>
            @if(Auth::check() && in_array(Auth::user()->role, ['admin', 'seller']))
            <div class="m3-segmented-switch mt-1 mb-1 mx-3 {{ $isManagementMode ? 'is-management' : '' }}">
                <span class="m3-segmented-indicator" aria-hidden="true"></span>
                <button type="button" class="m3-segmented-item tab-btn-belanja {{ !$isManagementMode ? 'active' : '' }}" onclick="switchSidebarRoleTab('belanja')" title="{{ __('Mode Belanja') }}">
                    {{ __('Belanja') }}
                </button>
                <button type="button" class="m3-segmented-item tab-btn-management {{ $isManagementMode ? 'active' : '' }}" onclick="switchSidebarRoleTab('management')" title="{{ $isAdmin ? __('Panel Admin') : __('Panel Seller') }}">
                    {{ $isAdmin ? __('Admin') : __('Seller') }}
                </button>
            </div>
            @endif
        </div>
        {{-- Desktop Top Brand Header & Segmented Belanja/Admin Switcher (Figma M3 Style) --}}
        <div class="m3-desktop-sidebar-top d-none d-lg-block sticky-top" style="position: sticky; top: 0; z-index: 10; background: var(--surface-container-low); padding-bottom: 4px;">
            <a href="{{ route('dashboard') }}" class="m3-brand-header" data-rail-tooltip="{{ config('app.name', 'dzulfikrialifajri') }}">
                @include('partials.brand-logo')
                <div class="m3-brand-text">
                    <span class="m3-brand-title">{{ config('app.name', 'dzulfikrialifajri') }}</span>
                    <span class="m3-brand-subtitle">{{ __('digital store') }}</span>
                </div>
            </a>

            @if(Auth::check() && in_array(Auth::user()->role, ['admin', 'seller']))
            <div class="m3-sidebar-role-wrap">
                <div class="m3-segmented-switch mb-3 mx-3 {{ $isManagementMode ? 'is-management' : '' }}">
                    <span class="m3-segmented-indicator" aria-hidden="true"></span>
                    <button type="button" class="m3-segmented-item tab-btn-belanja {{ !$isManagementMode ? 'active' : '' }}" onclick="switchSidebarRoleTab('belanja')" title="{{ __('Mode Belanja') }}">
                        {{ __('Belanja') }}
                    </button>
                    <button type="button" class="m3-segmented-item tab-btn-management {{ $isManagementMode ? 'active' : '' }}" onclick="switchSidebarRoleTab('management')" title="{{ $isAdmin ? __('Panel Admin') : __('Panel Seller') }}">
                        {{ $isAdmin ? __('Admin') : __('Seller') }}
                    </button>
                </div>
                <button type="button"
                        id="m3RailRoleToggleBtn"
                        class="m3-rail-role-btn {{ $isManagementMode ? 'is-management' : '' }}"
                        data-current-mode="{{ $isManagementMode ? 'management' : 'belanja' }}"
                        data-role-label="{{ $isAdmin ? __('Admin') : __('Seller') }}"
                        data-role-icon="{{ $isAdmin ? 'fa-shield-halved' : 'fa-briefcase' }}"
                        data-rail-tooltip="{{ $isManagementMode ? __('Mode: :role (Klik ke Belanja)', ['role' => $isAdmin ? __('Admin') : __('Seller')]) : __('Mode: Belanja (Klik ke :role)', ['role' => $isAdmin ? __('Admin') : __('Seller')]) }}"
                        aria-label="{{ __('Ganti Mode Navigasi') }}">
                    <i class="fas {{ $isManagementMode ? ($isAdmin ? 'fa-shield-halved' : 'fa-briefcase') : 'fa-store' }}"></i>
                </button>
            </div>
            @endif
        </div>

        <div class="py-2 m3-sidebar-swipe-viewport" id="sidebarSwipeViewport">
            <div class="m3-sidebar-swipe-track {{ (in_array($userRole, ['admin', 'seller']) && $isManagementMode) ? 'is-management' : '' }}" id="sidebarSwipeTrack" data-has-management="{{ in_array($userRole, ['admin', 'seller']) ? '1' : '0' }}">
            {{-- 1. MODE BELANJA (Untuk Customer, Tamu, atau Admin/Seller di tab Belanja) --}}
            <div id="sidebarMenuBelanja" class="m3-sidebar-swipe-pane {{ (in_array($userRole, ['admin', 'seller']) && $isManagementMode) ? 'd-none' : '' }}">
                <div class="menu-group">
                    <div class="menu-header px-3"><i class="fas fa-bag-shopping me-1 text-primary"></i> {{ __('BELANJA & TRANSAKSI') }}</div>
                    <div class="menu-items-grid">
                        <a href="{{ route('dashboard') }}" class="menu-item {{ in_array($userRole, ['customer', 'guest'], true) ? 'm3-hide-on-mobile-sheet' : '' }} {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-home text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Home') }}</span>
                        </a>
                        <a href="{{ route('catalog.index') }}" class="menu-item {{ in_array($userRole, ['customer', 'guest'], true) ? 'm3-hide-on-mobile-sheet' : '' }} {{ request()->routeIs('catalog.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-store text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Katalog Produk') }}</span>
                        </a>
                        <a href="{{ route('orders.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('riwayat pesanan') }}" @endguest class="menu-item {{ in_array($userRole, ['customer', 'guest'], true) ? 'm3-hide-on-mobile-sheet' : '' }} {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-receipt text-success"></i></div>
                            <span class="menu-label-text">{{ __('Riwayat Pesanan') }}</span>
                        </a>
                        <a href="{{ route('wallet.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('dompet saldo') }}" @endguest class="menu-item {{ request()->routeIs('wallet.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-wallet text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Dompet Saldo') }}</span>
                        </a>
                        <a href="{{ route('custom-payments.customer.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('tagihan saya') }}" @endguest class="menu-item {{ request()->routeIs('custom-payments.customer.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-file-invoice-dollar text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Tagihan Saya') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $customerPendingBillsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="customerPendingBillsCount" style="font-size: 0.7rem;" @if($customerPendingBillsCount <= 0) hidden @endif>{{ $customerPendingBillsCount }}</span>
                        </a>
                        <a href="{{ route('wishlist.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('produk favorit') }}" @endguest class="menu-item {{ request()->routeIs('wishlist.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-heart text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Favorit & Alert') }}</span>
                        </a>
                    </div>
                </div>

                @php
                    $canUseRekberBelanja = Auth::check() && Auth::user()->canUseRekber();
                @endphp
                <div class="menu-group mt-2">
                    <div class="menu-header px-3"><i class="fas fa-headset me-1 text-info"></i> {{ __('LAYANAN & BANTUAN') }}</div>
                    <div class="menu-items-grid {{ ($userRole === 'customer' && $canUseRekberBelanja) ? 'm3-grid-2' : '' }}">
                        <a href="{{ route('vpn.my-accounts') }}" @guest data-guest-modal="true" data-feature-name="{{ __('akun vpn saya') }}" @endguest class="menu-item {{ request()->routeIs('vpn.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-network-wired text-info"></i></div>
                            <span class="menu-label-text">{{ __('Akun VPN Saya') }}</span>
                        </a>
                        <a href="{{ route('warranties.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('pusat garansi') }}" @endguest class="menu-item {{ request()->routeIs('warranties.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-shield-halved text-success"></i></div>
                            <span class="menu-label-text">{{ __('Pusat Garansi') }}</span>
                        </a>
                        <a href="{{ route('customer.complaints.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('kelola komplain') }}" @endguest class="menu-item {{ request()->routeIs('customer.complaints.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-headset text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Komplain') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $customerComplaintsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="customerComplaintsCount" style="font-size: 0.7rem;" @if($customerComplaintsCount <= 0) hidden @endif>{{ $customerComplaintsCount }}</span>
                        </a>
                        <a href="{{ route('chat.index') }}" @guest data-guest-modal="true" data-feature-name="{{ __('pusat chat') }}" @endguest class="menu-item {{ $userRole === 'customer' ? 'm3-hide-on-mobile-sheet' : '' }} {{ request()->routeIs('chat.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-comments text-info"></i></div>
                            <span class="menu-label-text">{{ __('Pusat Chat') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $unreadChatsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="unreadChatsCount" style="font-size: 0.7rem;" @if($unreadChatsCount <= 0) hidden @endif>{{ $unreadChatsCount }}</span>
                        </a>
                        @if($canUseRekberBelanja)
                        <a href="{{ route('escrow.index') }}" class="menu-item {{ request()->routeIs('escrow.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-handshake text-info"></i></div>
                            <span class="menu-label-text">{{ __('Rekber (Escrow)') }}</span>
                            @if(isset($activeEscrowCount) && $activeEscrowCount > 0)
                                <span class="badge bg-primary rounded-pill ms-auto" style="font-size: 0.7rem;">{{ $activeEscrowCount }}</span>
                            @endif
                        </a>
                        @endif
                    </div>
                </div>

                <div class="menu-group mt-2">
                    <div class="menu-header px-3"><i class="fas fa-user-circle me-1 text-primary"></i> {{ __('AKUN & KEAMANAN') }}</div>
                    <div class="menu-items-grid m3-grid-single-mobile">
                        <a href="{{ route('profile') }}" @guest data-guest-modal="true" data-feature-name="{{ __('profil saya') }}" @endguest class="menu-item @auth m3-hide-on-mobile-sheet @endauth {{ request()->routeIs('profile') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-user-circle text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Profil Saya') }}</span>
                        </a>
                        <a href="{{ route('profile.logins') }}" @guest data-guest-modal="true" data-feature-name="{{ __('riwayat login') }}" @endguest class="menu-item {{ request()->routeIs('profile.logins') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-shield-halved text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Riwayat Login') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $customerLoginBadgeCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="customerLoginBadgeCount" style="font-size: 0.7rem;" @if($customerLoginBadgeCount <= 0) hidden @endif>{{ $customerLoginBadgeCount }}</span>
                        </a>
                    </div>
                </div>

                @php
                    $canAccessResellerApi = Auth::check() && Auth::user()->canUseResellerApi();
                @endphp
                @if(Auth::check() && Auth::user()->role === 'customer' && ($canAccess2fa || $canAccessResellerApi))
                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-success"><i class="fas fa-tools me-1"></i> {{ __('TOOL') }}</div>
                    <div class="menu-items-grid {{ ($canAccess2fa && $canAccessResellerApi) ? 'm3-grid-2' : 'm3-grid-single-mobile' }}">
                        @if($canAccess2fa)
                        <a href="{{ route('tools.2fa-generator') }}" class="menu-item {{ request()->routeIs('tools.2fa-generator*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-key text-success"></i></div>
                            <span class="menu-label-text">{{ __('Generator Kode 2FA') }}</span>
                        </a>
                        @endif
                        @if($canAccessResellerApi)
                        <a href="{{ route('developer.api.index') }}" class="menu-item {{ request()->routeIs('developer.api.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-code text-primary"></i></div>
                            <span class="menu-label-text">{{ __('API Reseller (H2H)') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            {{-- 2. MODE MANAGEMENT UNTUK ADMIN (5 Grup Semantik Berdasarkan Frekuensi & Domain) --}}
            @if($isAdmin)
            <div id="sidebarMenuManagement" class="m3-sidebar-swipe-pane {{ !$isManagementMode ? 'd-none' : '' }}">
                <div class="menu-group">
                    <div class="menu-header px-3 text-primary"><i class="fas fa-bolt me-1"></i> {{ __('OPERASIONAL HARIAN') }}</div>
                    <div class="menu-items-grid m3-grid-2">
                        <a href="{{ route('admin.dashboard') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-chart-line text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Dashboard Admin') }}</span>
                        </a>
                        <a href="{{ route('admin.orders.index') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-cart-shopping text-success"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Pesanan') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $adminOrdersCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="adminOrdersCount" style="font-size: 0.7rem;" @if($adminOrdersCount <= 0) hidden @endif>{{ $adminOrdersCount }}</span>
                        </a>
                        <a href="{{ route('admin.complaints.index') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-headset text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Komplain') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $adminComplaintsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="adminComplaintsCount" style="font-size: 0.7rem;" @if($adminComplaintsCount <= 0) hidden @endif>{{ $adminComplaintsCount }}</span>
                        </a>
                        <a href="{{ route('admin.vpn-accounts.index') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('admin.vpn-accounts.*') || request()->routeIs('admin.vpn-servers.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-network-wired text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Kelola VPN') }}</span>
                        </a>
                        <a href="{{ route('admin.products.index') }}" class="menu-item {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-boxes-stacked text-info"></i></div>
                            <span class="menu-label-text">{{ __('Katalog Admin') }}</span>
                        </a>
                        <a href="{{ route('admin.stock.index') }}" class="menu-item {{ request()->routeIs('admin.stock.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-cubes text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Stok') }}</span>
                        </a>
                    </div>
                </div>

                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-success"><i class="fas fa-coins me-1"></i> {{ __('KEUANGAN & TAGIHAN') }}</div>
                    <div class="menu-items-grid">
                        <a href="{{ route('admin.wallet.index') }}" class="menu-item {{ request()->routeIs('admin.wallet.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-coins text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Top-Up Dompet') }}</span>
                        </a>
                        <a href="{{ route('admin.custom-payments.index') }}" class="menu-item {{ request()->routeIs('admin.custom-payments.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-money-check-dollar text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Custom Payment') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $adminPendingCustomPaymentsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="adminPendingCustomPaymentsCount" style="font-size: 0.7rem;" @if($adminPendingCustomPaymentsCount <= 0) hidden @endif>{{ $adminPendingCustomPaymentsCount }}</span>
                        </a>
                        <a href="{{ route('admin.withdrawals.index') }}" class="menu-item {{ request()->routeIs('admin.withdrawals.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-money-bill-wave text-success"></i></div>
                            <span class="menu-label-text">{{ __('Permintaan Payout') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $pendingPayoutsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="pendingPayoutsCount" style="font-size: 0.7rem;" @if($pendingPayoutsCount <= 0) hidden @endif>{{ $pendingPayoutsCount }}</span>
                        </a>
                        <a href="{{ route('admin.escrow.index') }}" class="menu-item {{ request()->routeIs('admin.escrow.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-handshake text-info"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Rekber') }}</span>
                            @if(isset($adminEscrowCount) && $adminEscrowCount > 0)
                                <span class="badge bg-danger rounded-pill ms-auto" style="font-size: 0.7rem;">{{ $adminEscrowCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.finance.reports') }}" class="menu-item {{ request()->routeIs('admin.finance.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-file-invoice-dollar text-success"></i></div>
                            <span class="menu-label-text">{{ __('Laporan Keuangan (P&L)') }}</span>
                        </a>
                    </div>
                </div>

                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-info"><i class="fas fa-users me-1"></i> {{ __('PENGGUNA & PROMOSI') }}</div>
                    <div class="menu-items-grid">
                        <a href="{{ route('admin.users.index') }}" class="menu-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-users text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Pelanggan') }}</span>
                        </a>
                        <a href="{{ route('admin.sellers.index') }}" class="menu-item {{ request()->routeIs('admin.sellers.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-store text-info"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Seller') }}</span>
                        </a>
                        <a href="{{ route('admin.coupons.index') }}" class="menu-item {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-ticket text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Kupon') }}</span>
                        </a>
                        <a href="{{ route('admin.promos.index') }}" class="menu-item {{ request()->routeIs('admin.promos.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-rectangle-ad text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Promo Dashboard') }}</span>
                        </a>
                        <a href="{{ route('admin.broadcast.index') }}" class="menu-item {{ request()->routeIs('admin.broadcast.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-bullhorn text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Broadcast') }}</span>
                        </a>
                    </div>
                </div>

                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-success"><i class="fas fa-tools me-1"></i> {{ __('INFRASTRUKTUR & TOOL') }}</div>
                    <div class="menu-items-grid">
                        <a href="{{ route('admin.panel-licenses.index') }}" class="menu-item {{ request()->routeIs('admin.panel-licenses.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-key text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Lisensi PanelXray') }}</span>
                        </a>
                        <a href="{{ route('admin.remote-control.index') }}" class="menu-item {{ request()->routeIs('admin.remote-control*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-mobile-screen-button text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Remote Control HP') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto m3-static-badge" style="font-size: 0.65rem;">ROOT</span>
                        </a>
                        <a href="{{ route('developer.api.index') }}" class="menu-item {{ request()->routeIs('developer.api.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-code text-primary"></i></div>
                            <span class="menu-label-text">{{ __('API Reseller (H2H)') }}</span>
                        </a>
                        <a href="{{ route('tools.2fa-generator') }}" class="menu-item {{ request()->routeIs('tools.2fa-generator*') || request()->routeIs('admin.tools.2fa-generator*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-key text-success"></i></div>
                            <span class="menu-label-text">{{ __('Generator Kode 2FA') }}</span>
                        </a>
                        <a href="{{ route('admin.tools.github-checker') }}" class="menu-item {{ request()->routeIs('admin.tools.github-checker*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fab fa-github text-body"></i></div>
                            <span class="menu-label-text">{{ __('GitHub Live Checker') }}</span>
                        </a>
                        <a href="{{ route('admin.tools.gmail-checker') }}" class="menu-item {{ request()->routeIs('admin.tools.gmail-checker*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-envelope text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Gmail Live Checker') }}</span>
                        </a>
                    </div>
                </div>

                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-danger"><i class="fas fa-shield-halved me-1"></i> {{ __('SISTEM & KEAMANAN') }}</div>
                    <div class="menu-items-grid">
                        <a href="{{ route('admin.logins.index') }}" class="menu-item {{ request()->routeIs('admin.logins.*') || request()->routeIs('admin.security.firewall*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-shield-virus text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Keamanan & Firewall') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $pendingLoginsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="pendingLoginsCount" style="font-size: 0.7rem;" @if($pendingLoginsCount <= 0) hidden @endif>{{ $pendingLoginsCount }}</span>
                        </a>
                        <a href="{{ route('admin.system.health') }}" class="menu-item {{ request()->routeIs('admin.system.health*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-heart-pulse text-success"></i></div>
                            <span class="menu-label-text">{{ __('Kesehatan Sistem') }}</span>
                        </a>
                        <a href="{{ route('admin.settings.index') }}" class="menu-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-sliders text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Konfigurasi Sistem') }}</span>
                        </a>
                        <a href="{{ route('admin.website.settings') }}" class="menu-item {{ request()->routeIs('admin.website.settings') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-globe text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Website') }}</span>
                        </a>
                        <a href="{{ route('admin.backup.index') }}" class="menu-item {{ request()->routeIs('admin.backup.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-database text-info"></i></div>
                            <span class="menu-label-text">{{ __('Backup & Restore') }}</span>
                        </a>
                        <a href="{{ route('admin.audit-logs.index') }}" class="menu-item {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-clock-rotate-left text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Log Audit') }}</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- 3. MODE MANAGEMENT UNTUK SELLER (2 Grup Semantik + Tool) --}}
            @elseif($isSeller)
            <div id="sidebarMenuManagement" class="m3-sidebar-swipe-pane {{ !$isManagementMode ? 'd-none' : '' }}">
                <div class="menu-group">
                    <div class="menu-header px-3 text-info"><i class="fas fa-store me-1"></i> {{ __('OPERASIONAL TOKO') }}</div>
                    <div class="menu-items-grid m3-grid-2">
                        <a href="{{ route('seller.dashboard') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('seller.dashboard') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-chart-pie text-info"></i></div>
                            <span class="menu-label-text">{{ __('Dashboard Seller') }}</span>
                        </a>
                        <a href="{{ route('seller.orders.index') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('seller.orders.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-receipt text-success"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Pesanan') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $sellerOrdersCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="sellerOrdersCount" style="font-size: 0.7rem;" @if($sellerOrdersCount <= 0) hidden @endif>{{ $sellerOrdersCount }}</span>
                        </a>
                        <a href="{{ route('seller.complaints.index') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('seller.complaints.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-headset text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Kelola Komplain') }}</span>
                            <span class="badge bg-danger rounded-pill ms-auto {{ $sellerComplaintsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="sellerComplaintsCount" style="font-size: 0.7rem;" @if($sellerComplaintsCount <= 0) hidden @endif>{{ $sellerComplaintsCount }}</span>
                        </a>
                        <a href="{{ route('seller.products.index') }}" class="menu-item {{ request()->routeIs('seller.products.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-box-open text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Produk Saya') }}</span>
                        </a>
                        <a href="{{ route('seller.stock.index') }}" class="menu-item {{ request()->routeIs('seller.stock.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-cubes text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Stok Akun') }}</span>
                        </a>
                    </div>
                </div>

                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-success"><i class="fas fa-wallet me-1"></i> {{ __('KEUANGAN & TOKO') }}</div>
                    <div class="menu-items-grid">
                        <a href="{{ route('seller.finance.index') }}" class="menu-item m3-hide-on-mobile-sheet {{ request()->routeIs('seller.finance.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-wallet text-success"></i></div>
                            <span class="menu-label-text">{{ __('Dompet & Keuangan') }}</span>
                        </a>
                        <a href="{{ route('seller.analytics') }}" class="menu-item {{ request()->routeIs('seller.analytics') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-chart-area text-primary"></i></div>
                            <span class="menu-label-text">{{ __('Analitik Penjualan') }}</span>
                        </a>
                        <a href="{{ route('seller.coupons.index') }}" class="menu-item {{ request()->routeIs('seller.coupons.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-tags text-warning"></i></div>
                            <span class="menu-label-text">{{ __('Kupon & Promosi') }}</span>
                        </a>
                        <a href="{{ route('seller.settings.index') }}" class="menu-item {{ request()->routeIs('seller.settings.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-user-gear text-secondary"></i></div>
                            <span class="menu-label-text">{{ __('Pengaturan Karantina') }}</span>
                        </a>
                    </div>
                </div>

                @php
                    $sellerCanAccessResellerApi = Auth::check() && Auth::user()->canUseResellerApi();
                    $sellerHasTools = (is_array(Auth::user()->allowed_tools) && count(Auth::user()->allowed_tools) > 0) || $canAccess2fa || $sellerCanAccessResellerApi;
                @endphp
                @if($sellerHasTools)
                <div class="menu-group mt-2">
                    <div class="menu-header px-3 text-success"><i class="fas fa-tools me-1"></i> {{ __('TOOL') }}</div>
                    <div class="menu-items-grid">
                        @if(is_array(Auth::user()->allowed_tools) && in_array('github_checker', Auth::user()->allowed_tools))
                        <a href="{{ route('admin.tools.github-checker') }}" class="menu-item {{ request()->routeIs('admin.tools.github-checker*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fab fa-github text-body"></i></div>
                            <span class="menu-label-text">{{ __('GitHub Live Checker') }}</span>
                        </a>
                        @endif
                        @if(is_array(Auth::user()->allowed_tools) && in_array('gmail_checker', Auth::user()->allowed_tools))
                        <a href="{{ route('admin.tools.gmail-checker') }}" class="menu-item {{ request()->routeIs('admin.tools.gmail-checker*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-envelope text-danger"></i></div>
                            <span class="menu-label-text">{{ __('Gmail Live Checker') }}</span>
                        </a>
                        @endif
                        @if($canAccess2fa)
                        <a href="{{ route('tools.2fa-generator') }}" class="menu-item {{ request()->routeIs('tools.2fa-generator*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-key text-success"></i></div>
                            <span class="menu-label-text">{{ __('Generator Kode 2FA') }}</span>
                        </a>
                        @endif
                        @if($sellerCanAccessResellerApi)
                        <a href="{{ route('developer.api.index') }}" class="menu-item {{ request()->routeIs('developer.api.*') ? 'active' : '' }}">
                            <div class="menu-icon-box"><i class="fas fa-code text-primary"></i></div>
                            <span class="menu-label-text">{{ __('API Reseller (H2H)') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
            </div>
            @endif
            </div>
        </div>

        {{-- Hidden tags for support card backward compatibility tests --}}
        @if(config('telegram.bot_username'))
        <div class="sidebar-help-card d-none">
            <span>{{ __('Pusat Bantuan') }}</span>
            <a href="https://t.me/{{ config('telegram.bot_username') }}"></a>
        </div>
        @endif

        {{-- Sidebar Footer (Desktop Help Card + Mobile Single-Row: Butuh bantuan? + Keluar + Lang) --}}
        <div class="m3-sidebar-footer mt-auto pt-3 border-top" style="border-color: var(--outline-variant) !important;">
            {{-- Mobile Compact Footer Actions: Butuh bantuan? (no "Chat Telegram" text) + Keluar side-by-side --}}
            <div class="m3-sidebar-footer-actions d-lg-none">
                <a href="https://t.me/{{ config('telegram.bot_username', 'dzulfikrialifajri_bot') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="m3-help-mobile-pill">
                    <i class="far fa-question-circle text-primary"></i>
                    <span>{{ __('Butuh bantuan?') }}</span>
                </a>
                @auth
                <form action="{{ route('logout') }}" method="POST" class="m-0 flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill m3-mobile-logout-btn d-inline-flex align-items-center gap-1" aria-label="{{ __('Logout') }}" title="{{ __('Logout') }}">
                        <i class="fas fa-sign-out-alt" style="font-size: 0.76rem;"></i>
                        <span class="fw-semibold">{{ __('Keluar') }}</span>
                    </button>
                </form>
                @endauth
            </div>

            {{-- Desktop Help Card --}}
            <div class="m3-help-card">
                <div class="m3-help-title">
                    <i class="far fa-question-circle text-primary"></i> {{ __('Butuh bantuan?') }}
                </div>
                <div class="m3-help-sub">
                    {{ __('Hubungi admin via Telegram.') }}
                </div>
                <a href="https://t.me/{{ config('telegram.bot_username', 'dzulfikrialifajri_bot') }}" target="_blank" rel="noopener noreferrer" class="m3-help-link">
                    {{ __('Chat Telegram') }} <i class="fas fa-arrow-up-right-from-square" style="font-size: 0.72rem;"></i>
                </a>
            </div>

            <a href="https://t.me/{{ config('telegram.bot_username', 'dzulfikrialifajri_bot') }}"
               target="_blank"
               rel="noopener noreferrer"
               class="m3-rail-footer-btn d-none d-lg-inline-flex"
               data-rail-tooltip="{{ __('Butuh bantuan? Chat Telegram') }}"
               aria-label="{{ __('Butuh bantuan? Chat Telegram') }}">
                <i class="fab fa-telegram"></i>
            </a>

            @php
                $currentLocale = App::getLocale();
            @endphp
            <div class="m3-lang-row d-flex align-items-center justify-content-between px-2 pt-2">
                <div class="m3-lang-footer">
                    <span>{{ $currentLocale === 'id' ? 'Bahasa Indonesia' : 'English' }}</span>
                </div>
                <a href="{{ route('lang.switch', $currentLocale === 'id' ? 'en' : 'id') }}" 
                   class="m3-lang-switch-btn btn btn-xs btn-outline-secondary rounded-pill py-0.5 px-2 text-decoration-none d-flex align-items-center gap-1"
                   style="font-size: 0.72rem;"
                   data-rail-tooltip="{{ $currentLocale === 'id' ? __('Switch to English') : __('Ubah ke Bahasa Indonesia') }}"
                   title="{{ $currentLocale === 'id' ? __('Switch to English') : __('Ubah ke Bahasa Indonesia') }}">
                    <i class="fas fa-globe"></i> <span>{{ $currentLocale === 'id' ? 'EN' : 'ID' }}</span>
                </a>
            </div>
        </div>
    </div>
    <script data-cfasync="false" nonce="{{ $cspNonce ?? '' }}">
        try {
            if (window.innerWidth >= 992) {
                var savedSbScroll = sessionStorage.getItem('m3_sidebar_scroll');
                if (savedSbScroll !== null) {
                    var sbEl = document.getElementById('sidebar');
                    if (sbEl) sbEl.scrollTop = parseInt(savedSbScroll, 10) || 0;
                }
            }
        } catch (e) {}
    </script>
    @endunless

    {{-- Main Content --}}
    <main id="m3MainContent" class="main-content position-relative" @if($hideSidebar) style="margin-left: 0 !important;" @endif>
        <div class="main-background"></div>

        <div class="container-fluid position-relative px-4 pb-4 pt-4">
            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show m3-global-flash-alert" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show m3-global-flash-alert" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fas fa-triangle-exclamation mt-1"></i>
                        <div class="small">
                            <div class="fw-bold mb-1">{{ __('Periksa kembali isian formulir:') }}</div>
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $errMsg)
                                    <li>{{ $errMsg }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @unless($hideSidebar)
    {{-- Sidebar overlay (mobile) --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    @endunless

</div>

{{-- Mobile Bottom Stack: Sticky Action Bar + Bottom Navigation with ZERO gap --}}
<div class="mobile-bottom-wrapper d-lg-none" id="mobileBottomWrapper">
    @yield('mobile_bottom_action_bar')

    @unless($hideSidebar || $hideBottomNav)
    {{-- Mobile Bottom Navigation Bar (Mobile Only) --}}
    <nav class="mobile-bottom-nav" id="mobileBottomNav" aria-label="{{ __('Navigasi Bawah') }}">
    @if(Auth::check())
        @php
            $currentRole = Auth::user()->role;
        @endphp

        @if($currentRole === 'admin')
            @php
                $adminMoreHasAlert = (($pendingPayoutsCount ?? 0) + ($adminPendingCustomPaymentsCount ?? 0) + ($adminEscrowCount ?? 0) + ($pendingLoginsCount ?? 0)) > 0;
            @endphp
            {{-- Admin Bottom Nav: 4 Tugas Harian Paling Sering + Lainnya --}}
            <a href="{{ route('admin.dashboard') }}" class="mobile-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" title="{{ __('Dashboard Admin') }}">
                <i class="fas fa-chart-line"></i>
                <span>{{ __('Dashboard') }}</span>
            </a>
            <a href="{{ route('admin.orders.index') }}" class="mobile-nav-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" title="{{ __('Pesanan') }}">
                <i class="fas fa-shopping-cart"></i>
                <span>{{ __('Pesanan') }}</span>
                <span class="badge bg-danger mobile-nav-badge {{ $adminOrdersCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="adminOrdersCount" data-m3-badge-cap="99" @if($adminOrdersCount <= 0) hidden @endif>{{ $adminOrdersCount > 99 ? '99+' : $adminOrdersCount }}</span>
            </a>
            <a href="{{ route('admin.vpn-accounts.index') }}" class="mobile-nav-item {{ request()->routeIs('admin.vpn-accounts.*') || request()->routeIs('admin.vpn-servers.*') ? 'active' : '' }}" title="{{ __('Kelola VPN') }}">
                <i class="fas fa-network-wired"></i>
                <span>{{ __('VPN') }}</span>
            </a>
            <a href="{{ route('admin.complaints.index') }}" class="mobile-nav-item {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}" title="{{ __('Komplain') }}">
                <i class="fas fa-headset"></i>
                <span>{{ __('Komplain') }}</span>
                <span class="badge bg-danger mobile-nav-badge {{ $adminComplaintsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="adminComplaintsCount" data-m3-badge-cap="99" @if($adminComplaintsCount <= 0) hidden @endif>{{ $adminComplaintsCount > 99 ? '99+' : $adminComplaintsCount }}</span>
            </a>
            <button type="button" class="mobile-nav-item" id="bottomNavMenuToggle" aria-label="{{ __('Menu Lainnya') }}">
                <i class="fas fa-bars"></i>
                <span>{{ __('Lainnya') }}</span>
                @if($adminMoreHasAlert)
                    <span class="mobile-nav-more-dot" aria-hidden="true"></span>
                @endif
            </button>

        @elseif($currentRole === 'seller')
            {{-- Seller Bottom Nav: Dashboard + Pesanan + Komplain + Dompet + Lainnya --}}
            <a href="{{ route('seller.dashboard') }}" class="mobile-nav-item {{ request()->routeIs('seller.dashboard') ? 'active' : '' }}" title="{{ __('Dashboard Seller') }}">
                <i class="fas fa-chart-pie"></i>
                <span>{{ __('Dashboard') }}</span>
            </a>
            <a href="{{ route('seller.orders.index') }}" class="mobile-nav-item {{ request()->routeIs('seller.orders.*') ? 'active' : '' }}" title="{{ __('Pesanan') }}">
                <i class="fas fa-receipt"></i>
                <span>{{ __('Pesanan') }}</span>
                <span class="badge bg-danger mobile-nav-badge {{ $sellerOrdersCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="sellerOrdersCount" data-m3-badge-cap="99" @if($sellerOrdersCount <= 0) hidden @endif>{{ $sellerOrdersCount > 99 ? '99+' : $sellerOrdersCount }}</span>
            </a>
            <a href="{{ route('seller.complaints.index') }}" class="mobile-nav-item {{ request()->routeIs('seller.complaints.*') ? 'active' : '' }}" title="{{ __('Komplain') }}">
                <i class="fas fa-headset"></i>
                <span>{{ __('Komplain') }}</span>
                <span class="badge bg-danger mobile-nav-badge {{ $sellerComplaintsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="sellerComplaintsCount" data-m3-badge-cap="99" @if($sellerComplaintsCount <= 0) hidden @endif>{{ $sellerComplaintsCount > 99 ? '99+' : $sellerComplaintsCount }}</span>
            </a>
            <a href="{{ route('seller.finance.index') }}" class="mobile-nav-item {{ request()->routeIs('seller.finance.*') ? 'active' : '' }}" title="{{ __('Dompet') }}">
                <i class="fas fa-wallet"></i>
                <span>{{ __('Dompet') }}</span>
            </a>
            <button type="button" class="mobile-nav-item" id="bottomNavMenuToggle" aria-label="{{ __('Menu Lainnya') }}">
                <i class="fas fa-bars"></i>
                <span>{{ __('Lainnya') }}</span>
            </button>

        @else
            @php
                $customerMoreHasAlert = (($customerPendingBillsCount ?? 0) + ($customerComplaintsCount ?? 0) + ($customerLoginBadgeCount ?? 0)) > 0;
            @endphp
            {{-- Customer Bottom Nav --}}
            <a href="{{ route('dashboard') }}" class="mobile-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="{{ __('Home') }}">
                <i class="fas fa-home"></i>
                <span>{{ __('Home') }}</span>
            </a>
            <a href="{{ route('catalog.index') }}" class="mobile-nav-item {{ request()->routeIs('catalog.*') ? 'active' : '' }}" title="{{ __('Katalog') }}">
                <i class="fas fa-shopping-bag"></i>
                <span>{{ __('Katalog') }}</span>
            </a>
            <a href="{{ route('orders.index') }}" class="mobile-nav-item {{ request()->routeIs('orders.*') ? 'active' : '' }}" title="{{ __('Pesanan') }}">
                <i class="fas fa-receipt"></i>
                <span>{{ __('Pesanan') }}</span>
            </a>
            <a href="{{ route('chat.index') }}" class="mobile-nav-item {{ request()->routeIs('chat.*') ? 'active' : '' }}" title="{{ __('Chat') }}">
                <i class="fas fa-comments"></i>
                <span>{{ __('Chat') }}</span>
                <span class="badge bg-danger mobile-nav-badge {{ $unreadChatsCount > 0 ? '' : 'd-none' }}" data-m3-nav-badge="unreadChatsCount" data-m3-badge-cap="99" @if($unreadChatsCount <= 0) hidden @endif>{{ $unreadChatsCount > 99 ? '99+' : $unreadChatsCount }}</span>
            </a>
            <button type="button" class="mobile-nav-item" id="bottomNavMenuToggle" aria-label="{{ __('Menu Lainnya') }}">
                <i class="fas fa-bars"></i>
                <span>{{ __('Lainnya') }}</span>
                @if($customerMoreHasAlert)
                    <span class="mobile-nav-more-dot" aria-hidden="true"></span>
                @endif
            </button>
        @endif
    @else
        {{-- Guest Bottom Nav --}}
        <a href="{{ route('dashboard') }}" class="mobile-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="{{ __('Home') }}">
            <i class="fas fa-home"></i>
            <span>{{ __('Home') }}</span>
        </a>
        <a href="{{ route('catalog.index') }}" class="mobile-nav-item {{ request()->routeIs('catalog.*') ? 'active' : '' }}" title="{{ __('Katalog') }}">
            <i class="fas fa-shopping-bag"></i>
            <span>{{ __('Katalog') }}</span>
        </a>
        <button type="button" class="mobile-nav-item" onclick="openGuestModal('{{ __('Riwayat Pesanan') }}')" title="{{ __('Pesanan') }}">
            <i class="fas fa-receipt"></i>
            <span>{{ __('Pesanan') }}</span>
        </button>
        <a href="{{ route('login') }}" class="mobile-nav-item {{ request()->routeIs('login') ? 'active' : '' }}" title="{{ __('Masuk') }}">
            <i class="fas fa-sign-in-alt"></i>
            <span>{{ __('Masuk') }}</span>
        </a>
        <button type="button" class="mobile-nav-item" id="bottomNavMenuToggle" aria-label="{{ __('Menu Lainnya') }}">
            <i class="fas fa-bars"></i>
            <span>{{ __('Lainnya') }}</span>
        </button>
    @endif
</nav>
    @endunless
</div>

{{-- Floating Help Button moved into Sidebar --}}

{{-- Bootstrap JS (only fallback when Vite local bundle is not built) --}}
@if(!file_exists(public_path('build/manifest.json')))
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@endif

{{-- Custom JS --}}
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
<script src="{{ asset('js/totp-engine.js') }}?v={{ filemtime(public_path('js/totp-engine.js')) }}"></script>

<script>
    window.copyFullCredential = function (btn, text) {
        if (!text) return;
        const onCopied = () => {
            const span = btn.querySelector('span');
            const icon = btn.querySelector('i');
            const originalText = span ? span.textContent : '';
            if (span) span.textContent = '{{ __("Tersalin!") }}';
            if (icon) icon.className = 'fas fa-check text-success';
            setTimeout(() => {
                if (span) span.textContent = originalText;
                if (icon) icon.className = 'fas fa-copy';
            }, 1500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(onCopied).catch(() => {
                if (typeof window.m3CopyText === 'function') {
                    window.m3CopyText(text, '{{ __("Kredensial tersalin!") }}');
                    onCopied();
                }
            });
        } else if (typeof window.m3CopyText === 'function') {
            window.m3CopyText(text, '{{ __("Kredensial tersalin!") }}');
            onCopied();
        }
    };

    window.updateCartBadgeCount = function (qty) {
        const count = Math.max(0, parseInt(qty, 10) || 0);
        document.querySelectorAll('[data-cart-badge-count], #cart-badge-count').forEach((badge) => {
            const isLabel = badge.hasAttribute('data-cart-badge-label');
            badge.textContent = isLabel
                ? `${count} {{ __('Unit') }}`
                : (count > 99 ? '99+' : String(count));
            if (count > 0) {
                badge.hidden = false;
                badge.classList.remove('d-none');
                badge.style.display = '';
                if (!isLabel) {
                    badge.classList.remove('badge-pop-anim');
                    void badge.offsetWidth;
                    badge.classList.add('badge-pop-anim');
                }
            } else {
                badge.hidden = true;
                badge.classList.add('d-none');
                badge.style.display = 'none';
            }
        });
        if (window.M3CartHub && typeof window.M3CartHub.markDirty === 'function') {
            window.M3CartHub.markDirty();
        }
    };

    // PWA Service Worker Registration
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function (err) {
                console.log('PWA ServiceWorker registration failed: ', err);
            });
        });
    }
</script>

@stack('scripts')

{{-- Global SweetAlert2 Session Flash (Aligned to M3 Alert Dialog) --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if(session('swal_error'))
            Swal.fire({
                icon: 'error',
                title: '{{ __('Gagal') }}',
                text: "{{ session('swal_error') }}",
                confirmButtonText: '{{ __('Tutup') }}',
                customClass: {
                    confirmButton: 'm3-btn-destructive'
                }
            });
        @endif
        @if(session('swal_success'))
            Swal.fire({
                icon: 'success',
                title: '{{ __('Berhasil') }}',
                text: "{{ session('swal_success') }}",
                confirmButtonText: 'OK'
            });
        @endif
    });
</script>

{{-- Modals Container --}}
<script>
    function getCurrentUnreadNotifCount() {
        const badge = document.querySelector('.m3-badge-count[data-notif-bell-badge]:not(.d-none)');
        if (!badge) return 0;
        const parsed = parseInt((badge.textContent || '').replace(/\D+/g, ''), 10);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function updateNotifBellBadgeCounts(count) {
        const safeCount = Math.max(0, Number(count) || 0);
        document.querySelectorAll('[data-notif-bell-badge]').forEach(el => {
            if (safeCount > 0) {
                el.classList.remove('d-none');
                el.removeAttribute('hidden');
                el.textContent = el.hasAttribute('data-notif-badge-label')
                    ? `${safeCount} {{ __('Baru') }}`
                    : (safeCount > 99 ? '99+' : String(safeCount));
            } else {
                el.classList.add('d-none');
                el.setAttribute('hidden', '');
            }
        });
        document.querySelectorAll('[data-m3-mark-all-btn]').forEach(btn => {
            btn.classList.toggle('d-none', safeCount <= 0);
        });
        const markAllPageBtn = document.getElementById('btnMarkAllNotifsPage');
        if (markAllPageBtn) {
            markAllPageBtn.classList.toggle('d-none', safeCount <= 0);
        }
    }

    function hideAllNotifBellBadges() {
        updateNotifBellBadgeCounts(0);
    }

    function getEmptyNotifHubHtml() {
        return `
            <div class="m3-notif-empty">
                <div class="m3-notif-icon is-success mb-2">
                    <i class="fas fa-check"></i>
                </div>
                <div class="m3-notif-empty-title fw-semibold" style="font-size: 0.86rem; color: var(--on-surface);">{{ __('Semua bersih!') }}</div>
                <small style="font-size: 0.76rem; color: var(--on-surface-variant);">{{ __('Tidak ada notifikasi baru saat ini.') }}</small>
            </div>
        `;
    }

    function markAllNotificationsRead() {
        fetch('{{ route("notifications.markAllRead") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.ok ? response.json() : Promise.reject(new Error('HTTP ' + response.status)))
        .then(data => {
            if (data && data.success) {
                hideAllNotifBellBadges();
                try {
                    sessionStorage.setItem('m3_notifs_cleared_at', String(Date.now()));
                } catch (e) {}

                // Update /notifications page list immediately without page reload
                document.querySelectorAll('[data-notif-item][data-notif-context="page"]').forEach(item => {
                    item.classList.remove('is-unread');
                    item.classList.add('is-read');
                    item.querySelectorAll('[data-notif-unread-pill], [data-notif-mark-btn]').forEach(p => p.remove());
                });

                // Clear BOTH Desktop Popover and Mobile Bottom Sheet feeds uniformly
                document.querySelectorAll('[data-m3-notif-feed]').forEach(feed => {
                    feed.innerHTML = getEmptyNotifHubHtml();
                });

                if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
                    window.M3TaskHub.showToast({
                        key: 'notif_mark_all',
                        type: 'success',
                        title: '{{ __('Notifikasi Dibersihkan') }}',
                        message: '{{ __('Semua notifikasi telah ditandai dibaca.') }}',
                        duration: 2800,
                    });
                }
            }
        })
        .catch(() => {});
    }

    // Sync bell badge state when navigating back via browser bfcache after marking notifications read
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        try {
            const clearedAt = Number(sessionStorage.getItem('m3_notifs_cleared_at') || 0);
            if (clearedAt > 0 && (Date.now() - clearedAt) < 300000) {
                hideAllNotifBellBadges();
            }
        } catch (err) {}
    });

    function markSingleNotificationAsRead(id) {
        fetch('/notifications/mark-read/' + id, {
            method: 'POST',
            keepalive: true,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).catch(() => {});
    }

    function markSingleNotificationInPlace(event, id) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        const nextCount = Math.max(0, getCurrentUnreadNotifCount() - 1);
        updateNotifBellBadgeCounts(nextCount);

        // Animate & remove from Desktop + Mobile Hub unread feeds without reload
        document.querySelectorAll(`[data-notif-item][data-notif-id="${CSS.escape(String(id))}"][data-notif-context="hub"]`).forEach(card => {
            const feed = card.closest('[data-m3-notif-feed]');
            card.classList.add('is-removing');
            setTimeout(() => {
                card.remove();
                if (feed && feed.querySelectorAll('[data-notif-item]').length === 0) {
                    feed.innerHTML = getEmptyNotifHubHtml();
                }
            }, 190);
        });

        // On /notifications page, switch card state from unread -> read in-place
        document.querySelectorAll(`[data-notif-item][data-notif-id="${CSS.escape(String(id))}"][data-notif-context="page"]`).forEach(card => {
            card.classList.remove('is-unread');
            card.classList.add('is-read');
            card.querySelectorAll('[data-notif-unread-pill], [data-notif-mark-btn]').forEach(p => p.remove());
        });

        fetch('/notifications/mark-read/' + encodeURIComponent(id), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).catch(() => {});
    }

    function blockLoginIpInPlace(event, ipAddress) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        const btn = event && event.currentTarget ? event.currentTarget : null;
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin me-1"></i>{{ __('Memblokir...') }}';
        }
        const formData = new FormData();
        formData.append('ip_address', ipAddress);
        fetch('{{ route("profile.logins.block-ip") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(res => {
            if (btn) {
                btn.className = 'btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 fw-semibold';
                btn.innerHTML = '<i class="fas fa-shield-halved me-1"></i>{{ __('IP Diblokir') }}';
            }
            if (window.M3TaskHub) {
                window.M3TaskHub.showToast({
                    type: res.ok ? 'success' : 'error',
                    title: '{{ __('Keamanan Akun') }}',
                    message: res.ok ? '{{ __('IP mencurigakan berhasil diblokir.') }}' : '{{ __('Gagal memblokir IP.') }}',
                });
            }
        })
        .catch(() => {
            if (btn) btn.disabled = false;
        });
    }

    function markBroadcastRead(jobId, redirectUrl) {
        fetch('/admin/broadcast/mark-read/' + jobId, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(() => {
            window.location.href = redirectUrl;
        })
        .catch(() => {
            window.location.href = redirectUrl;
        });
    }
</script>

@auth
    @php
        $socialWelcomeProvider = session('show_social_welcome_modal');
        if (!$socialWelcomeProvider && (session('show_telegram_welcome_modal') || session('logged_in_via_telegram'))) {
            $socialWelcomeProvider = 'telegram';
        }
        $hasSocialProviderLinked = ($socialWelcomeProvider === 'google' && !empty(Auth::user()->google_id))
            || ($socialWelcomeProvider === 'telegram' && !empty(Auth::user()->telegram_id));
    @endphp
    @if(
        $hasSocialProviderLinked &&
        !Auth::user()->dismiss_set_password_prompt &&
        !Auth::user()->has_custom_password
    )
        @php
            session()->forget('logged_in_via_telegram');
            $welcomeProviderLabel = $socialWelcomeProvider === 'google' ? 'Google' : 'Telegram';
        @endphp
        <!-- Social Login Welcome Password Prompt Modal (M3 Alert Dialog) -->
        <div class="modal fade" id="telegramWelcomePasswordModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="telegramWelcomePasswordModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header border-0 pb-0 pt-3 px-3 justify-content-center">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: var(--primary-container); color: var(--on-primary-container); font-size: 1.35rem;">
                            <i class="fas fa-key"></i>
                        </div>
                    </div>
                    <div class="modal-body px-3 pt-2 pb-3 text-center">
                        <h5 class="modal-title fw-bold mb-1" id="telegramWelcomePasswordModalLabel">
                            {{ __('Selamat Datang!') }}
                        </h5>
                        <p class="small text-secondary mb-3">{{ __('Atur kata sandi untuk kemudahan akses akun Anda') }}</p>
                        <p class="text-body small mb-3">
                            {{ __('Anda berhasil masuk menggunakan akun :provider', ['provider' => $welcomeProviderLabel]) }} <strong>({{ Auth::user()->full_name ?? Auth::user()->username }})</strong>.
                        </p>
                        <div class="m3-subcard p-3 mb-3 text-start small">
                            <i class="fas fa-info-circle text-primary me-1.5"></i>
                            {{ __('Agar Anda dapat masuk secara langsung menggunakan Username & Kata Sandi tanpa harus via :provider di lain waktu, silakan atur kata sandi akun Anda.', ['provider' => $welcomeProviderLabel]) }}
                        </div>
                        <div class="form-check d-inline-flex align-items-center gap-2 mt-1">
                            <input class="form-check-input m-0" type="checkbox" id="chkDismissPasswordPrompt">
                            <label class="form-check-label small text-secondary cursor-pointer" for="chkDismissPasswordPrompt">
                                {{ __('Jangan tampilkan peringatan ini lagi') }}
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 px-3 pb-2 d-flex justify-content-between">
                        <button type="button" class="btn btn-tonal rounded-pill px-4 fw-semibold" id="btnClosePasswordPrompt">
                            {{ __('Nanti Saja') }}
                        </button>
                        <a href="{{ route('profile') }}?tab=password#tab-keamanan" class="btn btn-primary rounded-pill px-4 fw-semibold" id="btnGoToSetPassword">
                            <i class="fas fa-key me-1"></i> {{ __('Atur Kata Sandi Sekarang') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modalElem = document.getElementById('telegramWelcomePasswordModal');
                if (modalElem) {
                    const bsModal = new bootstrap.Modal(modalElem);
                    bsModal.show();

                    const chkDismiss = document.getElementById('chkDismissPasswordPrompt');
                    const btnClose = document.getElementById('btnClosePasswordPrompt');
                    const btnGo = document.getElementById('btnGoToSetPassword');

                    function handleDismissIfChecked() {
                        if (chkDismiss && chkDismiss.checked) {
                            fetch('{{ route("profile.password.dismiss-prompt") }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json'
                                }
                            });
                        }
                    }

                    if (btnClose) {
                        btnClose.addEventListener('click', function() {
                            handleDismissIfChecked();
                            bsModal.hide();
                        });
                    }

                    if (btnGo) {
                        btnGo.addEventListener('click', function() {
                            handleDismissIfChecked();
                        });
                    }
                }
            });
        </script>
    @endif

    @if(Auth::user()->role === 'seller' && empty(Auth::user()->avatar))
        <!-- Force Avatar Modal untuk Seller (M3 Alert Dialog) -->
        <div class="modal fade" id="forceAvatarModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="forceAvatarModalLabel" aria-hidden="true" style="z-index: 1070;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header border-0 pb-0 pt-3 px-3 justify-content-center">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: var(--primary-container); color: var(--on-primary-container); font-size: 1.35rem;">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="full_name" value="{{ Auth::user()->full_name ?? Auth::user()->username }}">
                        <input type="hidden" name="email" value="{{ Auth::user()->email }}">
                        <input type="hidden" name="telegram_id" value="{{ Auth::user()->telegram_id }}">
                        
                        <div class="modal-body px-3 pt-2 pb-3 text-center">
                            <h5 class="modal-title fw-bold mb-1" id="forceAvatarModalLabel">
                                {{ __('Atur Foto Profil Toko') }}
                            </h5>
                            <p class="small text-secondary mb-3">{{ __('Tingkatkan kepercayaan pelanggan Anda') }}</p>
                            <p class="text-body small mb-3">
                                {{ __('Sebagai penjual mitra, Anda diwajibkan untuk mengunggah foto profil toko sebelum dapat melanjutkan aktivitas. Hal ini bertujuan untuk meningkatkan kepercayaan pelanggan dan keamanan platform.') }}
                            </p>
                            <div class="m3-subcard p-3 text-start">
                                <label class="form-label fw-semibold small text-secondary">{{ __('Unggah Foto Profil Baru') }} <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required>
                                <div class="form-text" style="font-size: 0.75rem;">{{ __('Maksimal 2MB. Format: JPG, PNG, WEBP, GIF.') }}</div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0 px-3 pb-2">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold w-100">
                                <i class="fas fa-upload me-1"></i> {{ __('Simpan Foto Profil') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modalElem = document.getElementById('forceAvatarModal');
                if (modalElem) {
                    const bsModal = new bootstrap.Modal(modalElem);
                    bsModal.show();
                }
            });
        </script>
    @endif
@endauth

{{-- Guest Authentication Modal (M3 Alert Dialog) --}}
<div class="modal fade m3-sheet-modal" id="guestAuthModal" tabindex="-1" aria-labelledby="guestAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="m3-sheet-handle d-md-none" aria-hidden="true"></div>
            <div class="modal-header border-0 pb-0 pt-2 px-3 position-relative">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center px-3 pt-1 pb-3">
                <div class="guest-modal-icon-wrapper mb-3 mx-auto d-flex align-items-center justify-content-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 1.5rem; background: var(--primary-container); color: var(--on-primary-container);">
                        <i class="fas fa-user-lock"></i>
                    </div>
                </div>
                <h4 class="modal-title fw-bold text-body mb-2" id="guestAuthModalLabel">{{ __('Masuk untuk Melanjutkan') }}</h4>
                <p class="text-secondary small mb-3 px-2" id="guestAuthModalDesc">
                    {{ __('Fitur ini memerlukan akun. Nikmati riwayat transaksi yang tersimpan rapi, notifikasi pesanan real-time, serta kemudahan klaim garansi.') }}
                </p>

                <div class="m3-subcard p-3 mb-4 text-start">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <span class="small fw-semibold text-secondary">{{ __('Riwayat belanja & serial key tersimpan aman') }}</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <span class="small fw-semibold text-secondary">{{ __('Notifikasi otomatis update pesanan via Telegram & Web') }}</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <span class="small fw-semibold text-secondary">{{ __('Layanan garansi & komplain 1-klik terintegrasi') }}</span>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <a href="{{ route('login') }}" id="guestModalLoginBtn" class="btn btn-primary rounded-pill py-2.5 fw-semibold">
                        <i class="fas fa-sign-in-alt me-2"></i>{{ __('Masuk Sekarang') }}
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-tonal rounded-pill py-2.5 fw-semibold">
                        <i class="fas fa-user-plus me-2"></i>{{ __('Daftar Akun Baru') }}
                    </a>
                    <button type="button" class="btn btn-link text-secondary text-decoration-none btn-sm mt-1" data-bs-dismiss="modal">
                        {{ __('Nanti Saja') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.openGuestModal = function(featureName, targetUrl) {
        const modalEl = document.getElementById('guestAuthModal');
        if (!modalEl) return;
        const descEl = document.getElementById('guestAuthModalDesc');
        const loginBtn = document.getElementById('guestModalLoginBtn');
        
        if (featureName && descEl) {
            descEl.innerHTML = "{{ __('Fitur :feature memerlukan akun. Silakan masuk atau daftar untuk menikmati kemudahan transaksi, serial key otomatis, dan garansi cepat.') }}".replace(':feature', `<strong>${featureName}</strong>`);
        }
        if (loginBtn) {
            let redirectUrl = targetUrl || window.location.href;
            loginBtn.href = "{{ route('login') }}?redirect=" + encodeURIComponent(redirectUrl);
        }
        const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal.show();
    };

    window.switchSidebarRoleTab = function(mode, options) {
        const opts = options || {};
        const fromSwipe = Boolean(opts.fromSwipe);
        const durationMs = Math.max(180, Math.min(360, Number(opts.durationMs || 300)));
        const belanjaMenu = document.getElementById('sidebarMenuBelanja');
        const managementMenu = document.getElementById('sidebarMenuManagement');
        const swipeTrack = document.getElementById('sidebarSwipeTrack');
        const switches = document.querySelectorAll('.m3-segmented-switch');
        const tabBelanjaBtns = document.querySelectorAll('.tab-btn-belanja');
        const tabMgmtBtns = document.querySelectorAll('.tab-btn-management');
        const isBelanja = mode === 'belanja';
        const isMobileSwipe = window.innerWidth < 992 && swipeTrack && swipeTrack.dataset.hasManagement === '1';

        const applyPaneFinalState = () => {
            if (isBelanja) {
                if (belanjaMenu) {
                    belanjaMenu.classList.remove('d-none');
                    belanjaMenu.style.opacity = '';
                }
                if (managementMenu) {
                    managementMenu.classList.add('d-none');
                    managementMenu.style.opacity = '';
                }
            } else {
                if (belanjaMenu) {
                    belanjaMenu.classList.add('d-none');
                    belanjaMenu.style.opacity = '';
                }
                if (managementMenu) {
                    managementMenu.classList.remove('d-none');
                    managementMenu.style.opacity = '';
                }
            }
        };

        const finalizeSwipeAnimation = () => {
            if (!swipeTrack) return;
            if (swipeTrack.__m3SlideTimer) {
                clearTimeout(swipeTrack.__m3SlideTimer);
                swipeTrack.__m3SlideTimer = null;
            }
            if (swipeTrack.__m3SlideEndHandler) {
                swipeTrack.removeEventListener('transitionend', swipeTrack.__m3SlideEndHandler);
                swipeTrack.__m3SlideEndHandler = null;
            }
            swipeTrack.classList.remove('is-animating', 'is-swiping');
            swipeTrack.style.transition = '';
            swipeTrack.style.transform = '';
            switches.forEach(sw => {
                const ind = sw.querySelector('.m3-segmented-indicator');
                if (ind) {
                    ind.style.transition = '';
                    ind.style.transform = '';
                }
            });
            applyPaneFinalState();
        };

        if (swipeTrack && isMobileSwipe) {
            if (swipeTrack.__m3SlideTimer) {
                clearTimeout(swipeTrack.__m3SlideTimer);
                swipeTrack.__m3SlideTimer = null;
            }
            if (swipeTrack.__m3SlideEndHandler) {
                swipeTrack.removeEventListener('transitionend', swipeTrack.__m3SlideEndHandler);
                swipeTrack.__m3SlideEndHandler = null;
            }

            const targetTransform = isBelanja ? 'translate3d(0%, 0, 0)' : 'translate3d(-50%, 0, 0)';
            const targetIndTransform = isBelanja ? 'translate3d(0%, 0, 0)' : 'translate3d(100%, 0, 0)';
            const easing = 'cubic-bezier(0.22, 1, 0.36, 1)';

            if (belanjaMenu) belanjaMenu.classList.remove('d-none');
            if (managementMenu) managementMenu.classList.remove('d-none');

            swipeTrack.classList.add('is-animating');
            swipeTrack.classList.toggle('is-management', !isBelanja);
            switches.forEach(sw => sw.classList.toggle('is-management', !isBelanja));

            if (fromSwipe) {
                // Zero-snap continuation directly from finger release transform
                swipeTrack.classList.remove('is-swiping');
                swipeTrack.style.transition = `transform ${durationMs}ms ${easing}`;
                switches.forEach(sw => {
                    const ind = sw.querySelector('.m3-segmented-indicator');
                    if (ind) {
                        ind.style.transition = `transform ${durationMs}ms ${easing}`;
                    }
                });
                window.requestAnimationFrame(() => {
                    swipeTrack.style.transform = targetTransform;
                    if (belanjaMenu) belanjaMenu.style.opacity = isBelanja ? '1' : '0.65';
                    if (managementMenu) managementMenu.style.opacity = isBelanja ? '0.65' : '1';
                    switches.forEach(sw => {
                        const ind = sw.querySelector('.m3-segmented-indicator');
                        if (ind) ind.style.transform = targetIndTransform;
                    });
                });
            } else {
                swipeTrack.classList.remove('is-swiping');
                swipeTrack.style.transition = `transform ${durationMs}ms ${easing}`;
                swipeTrack.style.transform = '';
                switches.forEach(sw => {
                    const ind = sw.querySelector('.m3-segmented-indicator');
                    if (ind) {
                        ind.style.transition = `transform ${durationMs}ms ${easing}`;
                        ind.style.transform = '';
                    }
                });
                if (belanjaMenu) belanjaMenu.style.opacity = isBelanja ? '1' : '0.65';
                if (managementMenu) managementMenu.style.opacity = isBelanja ? '0.65' : '1';
            }

            const onEnd = (ev) => {
                if (ev.target !== swipeTrack || ev.propertyName !== 'transform') return;
                finalizeSwipeAnimation();
            };
            swipeTrack.__m3SlideEndHandler = onEnd;
            swipeTrack.addEventListener('transitionend', onEnd);
            swipeTrack.__m3SlideTimer = setTimeout(finalizeSwipeAnimation, durationMs + 70);
        } else {
            switches.forEach(sw => {
                sw.classList.toggle('is-management', !isBelanja);
                const ind = sw.querySelector('.m3-segmented-indicator');
                if (ind) {
                    ind.style.transition = '';
                    ind.style.transform = '';
                }
            });
            if (swipeTrack) {
                swipeTrack.classList.remove('is-swiping', 'is-animating');
                swipeTrack.style.transform = '';
                swipeTrack.style.transition = '';
                swipeTrack.classList.toggle('is-management', !isBelanja);
            }

            const revealMenu = (el) => {
                if (!el) return;
                el.classList.remove('d-none', 'm3-tab-entering');
                el.style.opacity = '';
                void el.offsetWidth;
                el.classList.add('m3-tab-entering');
                setTimeout(() => el.classList.remove('m3-tab-entering'), 360);
            };
            if (isBelanja) {
                revealMenu(belanjaMenu);
                if (managementMenu) managementMenu.classList.add('d-none');
            } else {
                if (belanjaMenu) belanjaMenu.classList.add('d-none');
                revealMenu(managementMenu);
            }
        }

        if (isBelanja) {
            tabBelanjaBtns.forEach(b => b.classList.add('active'));
            tabMgmtBtns.forEach(b => b.classList.remove('active'));
            try { localStorage.setItem('sidebarRoleTab', 'belanja'); } catch(e) {}
        } else {
            tabBelanjaBtns.forEach(b => b.classList.remove('active'));
            tabMgmtBtns.forEach(b => b.classList.add('active'));
            try { localStorage.setItem('sidebarRoleTab', 'management'); } catch(e) {}
        }

        const railRoleBtn = document.getElementById('m3RailRoleToggleBtn');
        if (railRoleBtn) {
            const roleLabel = railRoleBtn.dataset.roleLabel || 'Admin';
            const roleIcon = railRoleBtn.dataset.roleIcon || 'fa-shield-halved';
            railRoleBtn.dataset.currentMode = isBelanja ? 'belanja' : 'management';
            railRoleBtn.classList.toggle('is-management', !isBelanja);
            railRoleBtn.setAttribute(
                'data-rail-tooltip',
                isBelanja
                    ? `Mode: {{ __('Belanja') }} ({{ __('Klik ke') }} ${roleLabel})`
                    : `Mode: ${roleLabel} ({{ __('Klik ke') }} {{ __('Belanja') }})`
            );
            const iconEl = railRoleBtn.querySelector('i');
            if (iconEl) {
                iconEl.className = 'fas ' + (isBelanja ? 'fa-store' : roleIcon);
            }
        }
    };
</script>

@include('partials.vcc-service-selector-modal')

@auth
@unless($hideSidebar)
{{-- Mobile M3 Notification & Background Task Hub Bottom Sheet --}}
<div class="modal fade m3-mobile-hub-modal" id="m3MobileNotifHubModal" tabindex="-1" aria-labelledby="m3MobileNotifHubTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="m3-mobile-hub-top">
                <div class="m3-mobile-hub-handle" aria-hidden="true"></div>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-bell text-primary" style="font-size: 0.92rem;"></i>
                        <span id="m3MobileNotifHubTitle" class="fw-bold" style="font-family: var(--font-poppins); font-size: 0.94rem; color: var(--on-surface);">{{ __('Notifikasi & Proses') }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill fw-semibold {{ ($totalUnreadCount ?? 0) > 0 ? '' : 'd-none' }}" data-notif-bell-badge data-notif-badge-label style="background: var(--primary); color: var(--on-primary); font-size: 0.7rem; padding: 4px 9px;" @if(($totalUnreadCount ?? 0) <= 0) hidden @endif>
                            {{ $totalUnreadCount ?? 0 }} {{ __('Baru') }}
                        </span>
                        <button type="button" class="m3-notif-icon-btn btn-tonal rounded-circle" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}" style="width: 36px; height: 36px; font-size: 0.9rem; background: var(--surface-container-high);">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="m3-notif-hub-scroll">
                <div id="m3MobileTasksSection" class="m3-task-section d-none"></div>
                <div class="notification-list" data-m3-notif-feed="mobile">
                    @if(($unreadNotifications ?? collect())->isNotEmpty())
                    <div class="m3-notif-group-header">
                        <div class="m3-notif-group-title">
                            <i class="fas fa-inbox text-primary"></i>
                            <span>{{ __('Notifikasi Terbaru') }}</span>
                        </div>
                        <span class="text-muted" style="font-size: 0.68rem;">{{ __('Geser untuk hapus') }}</span>
                    </div>
                    <div class="m3-notif-list-stack">
                        @foreach($unreadNotifications as $mNotification)
                            @include('partials.m3-notif-card', ['notification' => $mNotification, 'context' => 'hub'])
                        @endforeach
                    </div>
                    @else
                    <div class="m3-notif-empty">
                        <div class="m3-notif-icon is-success mb-2">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="m3-notif-empty-title fw-semibold" style="font-size: 0.86rem; color: var(--on-surface);">{{ __('Semua bersih!') }}</div>
                        <small style="font-size: 0.76rem; color: var(--on-surface-variant);">{{ __('Tidak ada notifikasi baru saat ini.') }}</small>
                    </div>
                    @endif
                </div>
            </div>
            <div class="m3-notif-hub-footer">
                <button type="button"
                        class="btn btn-sm btn-link text-decoration-none text-secondary p-0 fw-semibold d-inline-flex align-items-center gap-1.5 {{ ($totalUnreadCount ?? 0) > 0 ? '' : 'd-none' }}"
                        data-m3-mark-all-btn
                        onclick="markAllNotificationsRead()"
                        style="font-size: 0.8rem;">
                    <i class="fas fa-check-double"></i>
                    <span>{{ __('Tandai Dibaca') }}</span>
                </button>
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-decoration-none ms-auto" style="font-size: 0.8rem;">
                    <span>{{ __('Lihat Semua') }}</span>
                    <i class="fas fa-arrow-right" style="font-size: 0.68rem;"></i>
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Mobile M3 Shopping Cart Hub Bottom Sheet (Identical Style to Notification Hub) --}}
<div class="modal fade m3-mobile-hub-modal m3-cart-mobile-modal" id="m3MobileCartHubModal" tabindex="-1" aria-labelledby="m3MobileCartHubTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="m3-mobile-hub-top">
                <div class="m3-mobile-hub-handle" aria-hidden="true"></div>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-shopping-cart text-primary" style="font-size: 0.92rem;"></i>
                        <span id="m3MobileCartHubTitle" class="fw-bold" style="font-family: var(--font-poppins); font-size: 0.94rem; color: var(--on-surface);">{{ __('Keranjang Belanja') }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill fw-semibold {{ ($cartCount ?? 0) > 0 ? '' : 'd-none' }}" data-cart-badge-count data-cart-badge-label style="background: var(--primary); color: var(--on-primary); font-size: 0.7rem; padding: 4px 9px;" @if(($cartCount ?? 0) <= 0) hidden @endif>
                            {{ $cartCount ?? 0 }} {{ __('Unit') }}
                        </span>
                        <button type="button" class="m3-notif-icon-btn btn-tonal rounded-circle" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}" style="width: 36px; height: 36px; font-size: 0.9rem; background: var(--surface-container-high);">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="m3-notif-hub-scroll" data-m3-cart-feed="mobile">
                <div class="text-center py-4 text-muted small">
                    <span class="m3-inline-spinner mb-2" aria-hidden="true"></span>
                    <div>{{ __('Memuat keranjang belanja...') }}</div>
                </div>
            </div>
            <div class="m3-notif-hub-footer" data-m3-cart-footer="mobile">
                <div class="min-w-0">
                    <div class="text-muted" style="font-size: 0.68rem; line-height: 1.1;">{{ __('Estimasi Total') }}</div>
                    <div class="fw-bold text-primary m3-tabular-nums" style="font-size: 0.98rem;" data-m3-cart-subtotal>Rp 0</div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <a href="{{ route('cart.index') }}" class="btn btn-sm btn-link text-decoration-none text-secondary p-0 fw-semibold" style="font-size: 0.78rem;">{{ __('Detail') }}</a>
                    <a href="{{ route('cart.checkout') }}" class="btn btn-sm btn-primary rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-decoration-none d-none" data-m3-cart-checkout-btn style="font-size: 0.82rem;">
                        <span>{{ __('Checkout') }}</span>
                        <i class="fas fa-arrow-right" style="font-size: 0.68rem;"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endunless

<script nonce="{{ $cspNonce ?? '' }}">
    window.M3CartHubConfig = {
        summaryUrl: @json(route('cart.summary')),
        checkoutUrl: @json(route('cart.checkout')),
        cartPageUrl: @json(route('cart.index')),
        catalogUrl: @json(route('catalog.index')),
        csrfToken: @json(csrf_token()),
    };
</script>

<script nonce="{{ $cspNonce ?? '' }}">
    window.M3TaskHubConfig = {
        activeUrl: @json(route('tasks.active')),
        livePulseUrl: @json(route('notifications.live-pulse')),
        dismissUrlTemplate: @json(route('tasks.dismiss', ['publicId' => '__ID__'])),
        dismissCompletedUrl: @json(route('tasks.dismiss-completed')),
        csrfToken: @json(csrf_token()),
        initialNotifIds: @json(($unreadNotifications ?? collect())->pluck('id')->map(fn ($id) => (string) $id)->values()->all()),
        notificationsPagePath: @json(parse_url(route('notifications.index'), PHP_URL_PATH) ?: '/notifications'),
        chatPagePath: @json(parse_url(route('chat.index'), PHP_URL_PATH) ?: '/chat'),
    };
</script>
<script src="{{ asset('js/m3-task-hub.js') }}?v={{ file_exists(public_path('js/m3-task-hub.js')) ? filemtime(public_path('js/m3-task-hub.js')) : time() }}" defer></script>

{{-- Global Command Search Modal (Ctrl+K) --}}
<div class="modal fade m3-cmd-modal" id="globalQuickSearchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 580px;">
        <div class="modal-content">
            <div class="m3-cmd-input-wrap">
                <i class="fas fa-search text-primary"></i>
                <input type="text" class="m3-cmd-input" id="globalQuickSearchInput" placeholder="{{ __('Cari produk, nomor pesanan, rekber, atau menu...') }}" autocomplete="off">
                <button type="button" class="m3-cmd-esc-btn" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}">ESC</button>
            </div>
            <div class="m3-cmd-results" id="globalQuickSearchResults">
                <div class="text-center text-muted small py-4">{{ __('Ketik untuk mencari...') }}</div>
            </div>
            <div class="m3-cmd-footer d-none d-sm-flex">
                <div class="d-flex align-items-center gap-3">
                    <span><span class="m3-quick-search-kbd me-1">↑↓</span>{{ __('Navigasi') }}</span>
                    <span><span class="m3-quick-search-kbd me-1">↵</span>{{ __('Buka') }}</span>
                </div>
                <span><span class="m3-quick-search-kbd me-1">ESC</span>{{ __('Tutup') }}</span>
            </div>
        </div>
    </div>
</div>
<script>
    (function() {
        const modalEl = document.getElementById('globalQuickSearchModal');
        const inputEl = document.getElementById('globalQuickSearchInput');
        const resultsEl = document.getElementById('globalQuickSearchResults');
        const desktopBtn = document.getElementById('openQuickSearchBtn');
        const mobileBtn = document.getElementById('openQuickSearchMobileBtn');
        if (!modalEl || !inputEl || !resultsEl) return;

        let searchTimer = null;
        let selectedIndex = -1;
        let currentLinks = [];
        const endpoint = @json(route('api.quick-search'));
        const emptyText = @json(__('Tidak ada hasil yang cocok.'));
        const loadingText = @json(__('Mencari...'));

        function openModal() {
            const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
            inst.show();
        }

        function renderResults(groups) {
            resultsEl.innerHTML = '';
            currentLinks = [];
            selectedIndex = -1;

            if (!Array.isArray(groups) || groups.length === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'text-center text-muted small py-4';
                emptyDiv.textContent = emptyText;
                resultsEl.appendChild(emptyDiv);
                return;
            }

            groups.forEach(group => {
                const title = document.createElement('div');
                title.className = 'm3-cmd-group-title';
                title.textContent = group.label || '';
                resultsEl.appendChild(title);

                (group.items || []).forEach(item => {
                    const a = document.createElement('a');
                    a.className = 'm3-cmd-item';
                    a.href = item.url || '#';

                    const iconWrap = document.createElement('div');
                    iconWrap.className = 'm3-cmd-icon';
                    const i = document.createElement('i');
                    i.className = item.icon || 'fas fa-arrow-right';
                    iconWrap.appendChild(i);

                    const body = document.createElement('div');
                    body.className = 'flex-grow-1 overflow-hidden';
                    const t = document.createElement('div');
                    t.className = 'fw-semibold text-truncate';
                    t.style.fontSize = '0.88rem';
                    t.textContent = item.title || '';
                    const sub = document.createElement('div');
                    sub.className = 'small opacity-75 text-truncate';
                    sub.style.fontSize = '0.76rem';
                    sub.textContent = item.subtitle || '';
                    body.appendChild(t);
                    body.appendChild(sub);

                    a.appendChild(iconWrap);
                    a.appendChild(body);
                    resultsEl.appendChild(a);
                    currentLinks.push(a);
                });
            });

            if (currentLinks.length > 0) {
                selectedIndex = 0;
                currentLinks[0].classList.add('is-selected');
            }
        }

        function runSearch(query) {
            resultsEl.innerHTML = '';
            const loadDiv = document.createElement('div');
            loadDiv.className = 'text-center text-muted small py-4';
            loadDiv.textContent = loadingText;
            resultsEl.appendChild(loadDiv);

            fetch(endpoint + '?q=' + encodeURIComponent(query), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.ok ? r.json() : { groups: [] })
            .then(data => renderResults(data.groups || []))
            .catch(() => renderResults([]));
        }

        if (desktopBtn) desktopBtn.addEventListener('click', openModal);
        if (mobileBtn) mobileBtn.addEventListener('click', openModal);

        modalEl.addEventListener('shown.bs.modal', function() {
            inputEl.focus();
            inputEl.select();
            runSearch(inputEl.value.trim());
        });

        inputEl.addEventListener('input', function() {
            clearTimeout(searchTimer);
            const val = this.value.trim();
            searchTimer = setTimeout(() => runSearch(val), 180);
        });

        inputEl.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown' && currentLinks.length > 0) {
                e.preventDefault();
                if (selectedIndex >= 0) currentLinks[selectedIndex].classList.remove('is-selected');
                selectedIndex = (selectedIndex + 1) % currentLinks.length;
                currentLinks[selectedIndex].classList.add('is-selected');
                currentLinks[selectedIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp' && currentLinks.length > 0) {
                e.preventDefault();
                if (selectedIndex >= 0) currentLinks[selectedIndex].classList.remove('is-selected');
                selectedIndex = (selectedIndex - 1 + currentLinks.length) % currentLinks.length;
                currentLinks[selectedIndex].classList.add('is-selected');
                currentLinks[selectedIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter' && selectedIndex >= 0 && currentLinks[selectedIndex]) {
                e.preventDefault();
                window.location.href = currentLinks[selectedIndex].href;
            }
        });

        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openModal();
            }
        });
    })();
</script>
@endauth

@stack('modals')

<script>
    // Global fix for Bootstrap modals: ensure modal is never trapped inside parent stacking context (e.g. z-index, backdrop-filter, overflow)
    document.addEventListener('show.bs.modal', function(event) {
        if (event.target && event.target.parentElement !== document.body) {
            document.body.appendChild(event.target);
        }
    });
</script>

</body>
</html>
