/**
 * Jualan Web — Application JavaScript
 * ====================================
 * Handles: theme toggle, sidebar, page loader, CSRF, WebApp login
 */

function initAll() {
    initM3SweetAlertInterceptor();
    initThemeToggle();
    initSidebar();
    initSidebarOptimisticFeedback();
    initMobileNavFeedback();
    initMobileMenuTabSwipe();
    initMobileNotifSwipeDismiss();
    initM3CartHub();
    initM3KpiCarousels();
    initM3ScrollableTabStrips();
    initModalSheetSwipeDismiss();
    initFluidCollapsibleCards();
    initFluidTabTransitions();
    initFluidDropdownExit();
    initPageLoader();
    initCsrfToken();
    initTelegramWebApp();
    initSweetAlertConfirms();
    initStockDetailNavigator();
    initDeviceSecurity();
}

/* === GLOBAL M3 SWEETALERT2 NORMALIZER (UNIFIES 118+ SWAL CALLS TO ANDROID 17 M3 DIALOG) === */
function initM3SweetAlertInterceptor() {
    if (typeof window.Swal === 'undefined' || window.Swal.__m3Intercepted) return;

    const normalizeOptions = (args) => {
        if (!args || args.length === 0) return args;

        let opts = {};
        if (typeof args[0] === 'string') {
            opts = {
                title: args[0] || '',
                text: args[1] || '',
                icon: args[2] || undefined,
            };
        } else if (typeof args[0] === 'object' && args[0] !== null) {
            opts = { ...args[0] };
        } else {
            return args;
        }

        if (opts.toast) {
            return [opts];
        }

        const confirmColor = String(opts.confirmButtonColor || '').toLowerCase();
        const isDestructive =
            confirmColor.includes('d33') ||
            confirmColor.includes('dc3545') ||
            confirmColor.includes('ef4444') ||
            confirmColor.includes('b91c1c') ||
            confirmColor.includes('ba1a1a');

        delete opts.confirmButtonColor;
        delete opts.cancelButtonColor;

        const existingCustom = opts.customClass || {};
        const cleanPopupClass = String(existingCustom.popup || '')
            .replace(/\b(shadow-lg|shadow-sm|shadow|rounded-4|rounded-3)\b/g, '')
            .trim();

        const confirmClasses = [existingCustom.confirmButton || '', isDestructive ? 'm3-btn-destructive' : '']
            .join(' ')
            .replace(/\b(btn|btn-danger|btn-success|btn-primary|shadow-sm)\b/g, '')
            .trim();

        opts.customClass = {
            ...existingCustom,
            popup: ('m3-dialog-popup ' + cleanPopupClass).trim(),
            confirmButton: confirmClasses || 'm3-dialog-btn-confirm',
        };

        if (opts.buttonsStyling === false) {
            delete opts.buttonsStyling;
        }

        return [opts];
    };

    const origFire = window.Swal.fire.bind(window.Swal);
    window.Swal.fire = function (...args) {
        return origFire(...normalizeOptions(args));
    };
    window.Swal.__m3Intercepted = true;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
} else {
    initAll();
}

/* === THEME TOGGLE (Dark/Light + Dynamic Material You Sync + BFCache Sync) === */
function initThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    const icon = document.getElementById('themeIcon');
    const html = document.documentElement;

    if (!toggle || !icon) return;

    const getSavedTheme = () => {
        try {
            return localStorage.getItem('jualan-theme') || (document.cookie.match(/(?:^|; )jualan-theme=([^;]*)/) || [])[1] || 'light';
        } catch (e) {
            return (document.cookie.match(/(?:^|; )jualan-theme=([^;]*)/) || [])[1] || 'light';
        }
    };

    const getActivePalette = () => {
        if (window.__m3ActivePalette) return window.__m3ActivePalette;
        try {
            return localStorage.getItem('user_primary_palette');
        } catch (e) {
            return null;
        }
    };

    const syncThemeColorMeta = (mode) => {
        const themeColorMeta = document.getElementById('themeColorMeta');
        if (!themeColorMeta) return;
        const bodyBg = document.body ? getComputedStyle(document.body).backgroundColor : '';
        if (bodyBg && bodyBg !== 'rgba(0, 0, 0, 0)' && bodyBg !== 'transparent') {
            themeColorMeta.setAttribute('content', bodyBg);
        } else {
            themeColorMeta.setAttribute('content', mode === 'dark' ? '#141218' : '#fef7ff');
        }
    };

    let themeTransitionTimer = null;

    const applyThemeState = (next, animate = false) => {
        const mode = next === 'dark' ? 'dark' : 'light';

        if (animate) {
            if (themeTransitionTimer) clearTimeout(themeTransitionTimer);
            html.classList.add('theme-transitioning');
        }

        html.setAttribute('data-bs-theme', mode);
        html.style.colorScheme = mode;

        try {
            localStorage.setItem('jualan-theme', mode);
        } catch (e) {}
        document.cookie = "jualan-theme=" + mode + ";path=/;max-age=31536000;SameSite=Lax";

        updateThemeIcon(icon, mode);
        if (animate) {
            icon.classList.remove('m3-theme-icon-spin');
            void icon.offsetWidth;
            icon.classList.add('m3-theme-icon-spin');
        }

        const activePalette = getActivePalette();
        if (activePalette && typeof window.applyMaterialYouTheme === 'function') {
            window.applyMaterialYouTheme(activePalette, mode === 'dark');
        }

        requestAnimationFrame(() => syncThemeColorMeta(mode));

        if (animate) {
            themeTransitionTimer = setTimeout(() => {
                html.classList.remove('theme-transitioning');
                themeTransitionTimer = null;
            }, 300);
        }
    };

    window.applyM3ThemeMode = applyThemeState;

    // Initial sync on load
    const saved = getSavedTheme();
    html.setAttribute('data-bs-theme', saved);
    html.style.colorScheme = saved;
    updateThemeIcon(icon, saved);
    syncThemeColorMeta(saved);

    toggle.addEventListener('click', () => {
        const current = html.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        applyThemeState(next, true);
    });

    // Re-sync theme & Material You variables when restored from browser bfcache (Back/Forward)
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        const latest = getSavedTheme();
        const current = html.getAttribute('data-bs-theme');
        if (latest !== current) {
            applyThemeState(latest, false);
        } else {
            updateThemeIcon(icon, latest);
            syncThemeColorMeta(latest);
        }
    });
}

function updateThemeIcon(icon, theme) {
    const isAuthToggle = !!(icon && typeof icon.closest === 'function' && icon.closest('.auth-theme-toggle'));
    icon.className = (theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon') + (isAuthToggle ? ' fs-5' : '');
}

/* === SIDEBAR & BOTTOM SHEET (Mobile Bottom Sheet + Interactive Realtime Drag Up/Down) === */
function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const bottomNavToggle = document.getElementById('bottomNavMenuToggle');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const handleArea = document.getElementById('sheetHandleArea');
    const headerMobile = document.querySelector('.sheet-header-mobile');
    const overlay = document.getElementById('sidebarOverlay');
    const container = document.querySelector('.app-container');

    if (!sidebar) return;

    // States: 'closed' | 'normal' | 'expanded'
    let sheetState = 'closed';

    const getNormalHeight = () => Math.round(window.innerHeight * 0.74);
    const getExpandedHeight = () => Math.round(window.innerHeight * 0.94);

    let sheetAnimTimer = null;

    const setSheetHeight = (px) => {
        sidebar.style.setProperty('height', px + 'px', 'important');
        sidebar.style.setProperty('max-height', px + 'px', 'important');
    };

    const applySheetState = (state, animate = true) => {
        const prevState = sheetState;
        const wasClosed = prevState === 'closed' || !sidebar.classList.contains('show');
        sheetState = state;
        sidebar.classList.remove('is-dragging');
        if (sheetAnimTimer) {
            clearTimeout(sheetAnimTimer);
            sheetAnimTimer = null;
        }

        if (state === 'closed') {
            if (animate) {
                sidebar.classList.add('is-animating');
                sidebar.style.transition = 'transform 220ms cubic-bezier(0.3, 0, 0.8, 0.15), height 220ms cubic-bezier(0.3, 0, 0.8, 0.15)';
                if (overlay) overlay.style.transition = 'opacity 190ms cubic-bezier(0.2, 0, 0, 1)';
                sheetAnimTimer = setTimeout(() => {
                    sidebar.classList.remove('is-animating');
                }, 260);
            } else {
                sidebar.classList.remove('is-animating');
                sidebar.style.transition = 'none';
                if (overlay) overlay.style.transition = 'none';
            }

            sidebar.style.transform = 'translate3d(0, 105%, 0)';
            sidebar.classList.remove('show');
            if (overlay) {
                overlay.style.opacity = '0';
                setTimeout(() => {
                    if (sheetState === 'closed') {
                        overlay.classList.remove('show');
                        overlay.style.opacity = '';
                        overlay.style.transition = '';
                    }
                }, 220);
            }
            document.body.classList.remove('sidebar-open');
            if (bottomNavToggle) bottomNavToggle.classList.remove('active');
            return;
        }

        const h = state === 'expanded' ? getExpandedHeight() : getNormalHeight();

        // Commit initial offscreen start frame before opening so browser never skips enter animation
        if (animate && wasClosed) {
            sidebar.style.transition = 'none';
            sidebar.style.visibility = 'visible';
            setSheetHeight(h);
            sidebar.style.transform = 'translate3d(0, 105%, 0)';
            sidebar.classList.add('show');

            if (overlay) {
                overlay.style.transition = 'none';
                overlay.style.visibility = 'visible';
                overlay.style.opacity = '0';
                overlay.classList.add('show');
            }

            // Force layout commit for both drawer & scrim
            void sidebar.offsetHeight;
            if (overlay) void overlay.offsetHeight;

            sidebar.classList.add('is-animating');
            sidebar.style.transition = 'transform 300ms cubic-bezier(0.05, 0.7, 0.1, 1), height 300ms cubic-bezier(0.05, 0.7, 0.1, 1)';
            sidebar.style.transform = 'translate3d(0, 0, 0)';

            if (overlay) {
                overlay.style.transition = 'opacity 240ms cubic-bezier(0.2, 0, 0, 1)';
                overlay.style.opacity = '1';
            }

            sheetAnimTimer = setTimeout(() => {
                sidebar.classList.remove('is-animating');
            }, 340);
        } else {
            if (animate) {
                sidebar.classList.add('is-animating');
                sidebar.style.transition = 'transform 300ms cubic-bezier(0.05, 0.7, 0.1, 1), height 300ms cubic-bezier(0.05, 0.7, 0.1, 1)';
                if (overlay) overlay.style.transition = 'opacity 240ms cubic-bezier(0.2, 0, 0, 1)';
                sheetAnimTimer = setTimeout(() => {
                    sidebar.classList.remove('is-animating');
                }, 340);
            } else {
                sidebar.classList.remove('is-animating');
                sidebar.style.transition = 'none';
                if (overlay) overlay.style.transition = 'none';
            }

            sidebar.style.visibility = 'visible';
            setSheetHeight(h);
            sidebar.style.transform = 'translate3d(0, 0, 0)';
            sidebar.classList.add('show');
            if (overlay) {
                overlay.style.visibility = 'visible';
                overlay.classList.add('show');
                overlay.style.opacity = '1';
            }
        }

        document.body.classList.add('sidebar-open');
        if (bottomNavToggle) bottomNavToggle.classList.add('active');
    };

    const closeMobileSheet = () => applySheetState('closed', true);
    const openMobileSheet = () => applySheetState('normal', true);

    const toggleMobileSheet = () => {
        if (sidebar.classList.contains('show') && sheetState !== 'closed') {
            closeMobileSheet();
        } else {
            openMobileSheet();
        }
    };

    // === DESKTOP COLLAPSIBLE SIDEBAR (M3 EXPRESSIVE 76PX NAVIGATION RAIL) ===
    const desktopToggleBtn = document.getElementById('desktopSidebarToggle');
    const railRoleBtn = document.getElementById('m3RailRoleToggleBtn');
    const rootEl = document.documentElement;
    let railResizeTimer = null;
    let railTooltipEl = null;
    let activeTooltipTarget = null;

    const ensureRailTooltip = () => {
        if (railTooltipEl && document.body.contains(railTooltipEl)) {
            return railTooltipEl;
        }
        const tip = document.createElement('div');
        tip.id = 'm3RailTooltip';
        tip.className = 'm3-rail-tooltip';
        tip.setAttribute('role', 'tooltip');
        document.body.appendChild(tip);
        railTooltipEl = tip;
        return tip;
    };

    const hideRailTooltip = () => {
        activeTooltipTarget = null;
        if (railTooltipEl) {
            railTooltipEl.classList.remove('is-visible');
        }
    };

    const showRailTooltip = (targetEl) => {
        if (!targetEl || window.innerWidth < 992 || !rootEl.classList.contains('m3-sidebar-collapsed')) {
            hideRailTooltip();
            return;
        }
        const explicitText = targetEl.getAttribute('data-rail-tooltip');
        const labelEl = targetEl.querySelector('.menu-label-text');
        const text = (explicitText || (labelEl ? labelEl.textContent : '') || '').trim();
        if (!text) {
            hideRailTooltip();
            return;
        }

        const liveBadge = targetEl.querySelector('.badge:not(.m3-static-badge):not(.d-none)');
        const badgeText = liveBadge && !liveBadge.hasAttribute('hidden') ? (liveBadge.textContent || '').trim() : '';

        const tip = ensureRailTooltip();
        tip.textContent = '';
        const textSpan = document.createElement('span');
        textSpan.textContent = text;
        tip.appendChild(textSpan);
        if (badgeText) {
            const badgeSpan = document.createElement('span');
            badgeSpan.className = 'm3-rail-tooltip-badge';
            badgeSpan.textContent = badgeText;
            tip.appendChild(badgeSpan);
        }

        const sbRect = sidebar.getBoundingClientRect();
        const rect = targetEl.getBoundingClientRect();
        const rawTop = rect.top + rect.height / 2;
        const clampedTop = Math.max(24, Math.min(window.innerHeight - 24, rawTop));

        tip.style.left = Math.round(sbRect.right + 10) + 'px';
        tip.style.top = Math.round(clampedTop) + 'px';
        tip.classList.add('is-visible');
        activeTooltipTarget = targetEl;
    };

    const syncDesktopToggleAria = (isCollapsed) => {
        if (!desktopToggleBtn) return;
        desktopToggleBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
        desktopToggleBtn.setAttribute(
            'title',
            isCollapsed ? 'Perluas sidebar (Ctrl+B)' : 'Ciutkan sidebar (Ctrl+B)'
        );
    };

    const setDesktopRailCollapsed = (collapsed, persist = true) => {
        const shouldCollapse = Boolean(collapsed) && window.innerWidth >= 992;
        rootEl.classList.toggle('m3-sidebar-collapsed', shouldCollapse);
        if (container) {
            container.classList.toggle('sidebar-collapsed', shouldCollapse);
        }
        syncDesktopToggleAria(shouldCollapse);
        if (!shouldCollapse) {
            hideRailTooltip();
        }
        if (persist) {
            try {
                localStorage.setItem('jualan-sidebar-collapsed', shouldCollapse ? 'true' : 'false');
                localStorage.removeItem('cfc_sidebar_collapsed');
            } catch (e) {}
        }

        if (railResizeTimer) clearTimeout(railResizeTimer);
        railResizeTimer = setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
            if (window.__visitorGeoMap && typeof window.__visitorGeoMap.invalidateSize === 'function') {
                window.__visitorGeoMap.invalidateSize();
            }
        }, 320);
    };

    // Release initial anti-FOUC no-anim lock after first paint
    if (rootEl.classList.contains('m3-sidebar-no-anim')) {
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                rootEl.classList.remove('m3-sidebar-no-anim');
            });
        });
    }
    syncDesktopToggleAria(rootEl.classList.contains('m3-sidebar-collapsed'));

    if (desktopToggleBtn) {
        desktopToggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.innerWidth < 992) return;
            setDesktopRailCollapsed(!rootEl.classList.contains('m3-sidebar-collapsed'), true);
        });
    }

    if (railRoleBtn) {
        railRoleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const nextMode = railRoleBtn.dataset.currentMode === 'belanja' ? 'management' : 'belanja';
            if (typeof window.switchSidebarRoleTab === 'function') {
                window.switchSidebarRoleTab(nextMode);
            }
            if (activeTooltipTarget === railRoleBtn) {
                showRailTooltip(railRoleBtn);
            }
        });
    }

    // Delegated hover & keyboard focus tooltip inside collapsed desktop rail
    sidebar.addEventListener('pointerover', (e) => {
        if (window.innerWidth < 992 || !rootEl.classList.contains('m3-sidebar-collapsed')) return;
        const item = e.target && typeof e.target.closest === 'function'
            ? e.target.closest('.menu-item, [data-rail-tooltip]')
            : null;
        if (item && sidebar.contains(item)) {
            if (activeTooltipTarget !== item) {
                showRailTooltip(item);
            }
        }
    });

    sidebar.addEventListener('pointerout', (e) => {
        if (!activeTooltipTarget) return;
        const nextEl = e.relatedTarget;
        if (nextEl && activeTooltipTarget.contains(nextEl)) return;
        const nextItem = nextEl && typeof nextEl.closest === 'function'
            ? nextEl.closest('.menu-item, [data-rail-tooltip]')
            : null;
        if (!nextItem || !sidebar.contains(nextItem)) {
            hideRailTooltip();
        }
    });

    sidebar.addEventListener('focusin', (e) => {
        if (window.innerWidth < 992 || !rootEl.classList.contains('m3-sidebar-collapsed')) return;
        const item = e.target && typeof e.target.closest === 'function'
            ? e.target.closest('.menu-item, [data-rail-tooltip]')
            : null;
        if (item && sidebar.contains(item)) {
            showRailTooltip(item);
        }
    });

    sidebar.addEventListener('focusout', () => hideRailTooltip());
    sidebar.addEventListener('scroll', hideRailTooltip, { passive: true });
    sidebar.addEventListener('pointerdown', hideRailTooltip, { passive: true });

    // Keyboard shortcut Ctrl+B / Cmd+B on Desktop (guarded against inputs & open modals)
    document.addEventListener('keydown', (e) => {
        if (window.innerWidth < 992 || !desktopToggleBtn) return;
        if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'b') {
            const active = document.activeElement;
            const tag = active ? active.tagName : '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (active && active.isContentEditable)) {
                return;
            }
            if (document.querySelector('.modal.show')) {
                return;
            }
            e.preventDefault();
            setDesktopRailCollapsed(!rootEl.classList.contains('m3-sidebar-collapsed'), true);
        }
    });

    // Keep state clean when crossing the 992px desktop/mobile breakpoint
    let wasDesktopBp = window.innerWidth >= 992;
    window.addEventListener('resize', () => {
        const isDesktopBp = window.innerWidth >= 992;
        if (isDesktopBp === wasDesktopBp) return;
        wasDesktopBp = isDesktopBp;
        hideRailTooltip();
        if (!isDesktopBp) {
            rootEl.classList.remove('m3-sidebar-collapsed');
            if (container) container.classList.remove('sidebar-collapsed');
        } else {
            let saved = false;
            try {
                saved = localStorage.getItem('jualan-sidebar-collapsed') === 'true'
                    || localStorage.getItem('cfc_sidebar_collapsed') === '1';
            } catch (e) {}
            rootEl.classList.toggle('m3-sidebar-collapsed', saved);
            if (container) container.classList.toggle('sidebar-collapsed', saved);
            syncDesktopToggleAria(saved);
        }
    });

    // Toggle triggers (legacy #sidebarToggle support)
    if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.innerWidth >= 992) {
                setDesktopRailCollapsed(!rootEl.classList.contains('m3-sidebar-collapsed'), true);
            } else {
                toggleMobileSheet();
            }
        });
    }

    if (bottomNavToggle) {
        bottomNavToggle.addEventListener('click', (e) => {
            e.preventDefault();
            toggleMobileSheet();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            closeMobileSheet();
        });
    }

    if (overlay) {
        overlay.addEventListener('click', closeMobileSheet);
    }

    // Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('show') && window.innerWidth < 992) {
            closeMobileSheet();
        }
    });

    // Close cleanly when clicking internal menu links on mobile without ghosting View Transition snapshots
    const menuLinks = sidebar.querySelectorAll('a.menu-item');
    menuLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            if (window.innerWidth >= 992 || e.defaultPrevented) return;
            const href = link.getAttribute('href') || '';
            const isSamePageNav = !href || href.startsWith('#') || href.startsWith('javascript:') || link.getAttribute('target') === '_blank' || link.hasAttribute('download');
            if (isSamePageNav || !('onpageswap' in window)) {
                closeMobileSheet();
            } else {
                // Defer smooth close slightly so fast MPA pageswap snaps cleanly with zero half-closed ghosting
                setTimeout(() => {
                    if (sheetState !== 'closed') {
                        closeMobileSheet();
                    }
                }, 180);
            }
        });
    });

    // ==============================================================
    // === INTERACTIVE REALTIME DRAG GESTURE (SWIPE UP & DOWN) ===
    // ==============================================================
    let isDragging = false;
    let dragOriginIsHandle = false;
    let startY = 0;
    let startX = 0;
    let currentY = 0;
    let startTime = 0;
    let startHeight = 0;
    let isHorizontalGesture = false;

    const onDragStart = (clientY, clientX, target, fromScrollHandoff = false) => {
        if (window.innerWidth >= 992) return;
        if (!sidebar.classList.contains('show') || sheetState === 'closed') return;

        // Jangan drag jika menekan tombol close, segmented switch, atau link di header
        if (!fromScrollHandoff && target && (target.closest('#sidebarCloseBtn') || target.closest('a') || target.closest('button') || target.closest('.m3-segmented-switch'))) {
            return;
        }

        isDragging = true;
        dragOriginIsHandle = !fromScrollHandoff && !!(target && handleArea && target.closest('#sheetHandleArea'));
        isHorizontalGesture = false;
        startY = clientY;
        startX = clientX;
        currentY = clientY;
        startTime = performance.now();
        startHeight = sidebar.offsetHeight || (sheetState === 'expanded' ? getExpandedHeight() : getNormalHeight());

        sidebar.classList.add('is-dragging');
        sidebar.style.transition = 'none';
        if (overlay) overlay.style.transition = 'none';
    };

    const onDragMove = (clientY, clientX, e) => {
        if (!isDragging || window.innerWidth >= 992) return;

        const deltaX = clientX - startX;
        const deltaY = clientY - startY;

        // Abaikan jika gesture horizontal (scroll)
        if (!isHorizontalGesture && Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > 10) {
            isHorizontalGesture = true;
            return;
        }
        if (isHorizontalGesture) return;

        if (e && e.cancelable) {
            e.preventDefault();
        }

        currentY = clientY;
        const normalH = getNormalHeight();
        const expandedH = getExpandedHeight();

        if (sheetState === 'normal') {
            if (deltaY < 0) {
                // GESER NAIK (Expand secara realtime)
                const pullUp = -deltaY;
                const targetH = startHeight + pullUp;
                if (targetH <= expandedH) {
                    setSheetHeight(targetH);
                    sidebar.style.transform = 'translate3d(0, 0, 0)';
                } else {
                    // Rubber band overscroll ke atas
                    const overflow = targetH - expandedH;
                    const damped = overflow * 0.22;
                    setSheetHeight(expandedH);
                    sidebar.style.transform = `translate3d(0, -${damped}px, 0)`;
                }
                if (overlay) overlay.style.opacity = '1';
            } else {
                // GESER TURUN (Menuju ditutup secara realtime)
                setSheetHeight(startHeight);
                sidebar.style.transform = `translate3d(0, ${deltaY}px, 0)`;

                const progress = Math.max(0, 1 - (deltaY / (startHeight * 0.75)));
                if (overlay) overlay.style.opacity = progress.toString();
            }
        } else { // sheetState === 'expanded'
            if (deltaY < 0) {
                // Di posisi expanded, geser naik -> rubber band
                const damped = Math.abs(deltaY) * 0.22;
                setSheetHeight(startHeight);
                sidebar.style.transform = `translate3d(0, -${damped}px, 0)`;
                if (overlay) overlay.style.opacity = '1';
            } else {
                // GESER TURUN dari Expanded
                const pullDown = deltaY;
                const targetH = startHeight - pullDown;
                if (targetH >= normalH) {
                    // Bergerak turun menuju normal secara realtime
                    setSheetHeight(targetH);
                    sidebar.style.transform = 'translate3d(0, 0, 0)';
                    if (overlay) overlay.style.opacity = '1';
                } else {
                    // Ditarik lebih jauh dari normal menuju penutupan
                    setSheetHeight(normalH);
                    const offsetDown = pullDown - (startHeight - normalH);
                    sidebar.style.transform = `translate3d(0, ${offsetDown}px, 0)`;
                    const progress = Math.max(0, 1 - (offsetDown / (normalH * 0.75)));
                    if (overlay) overlay.style.opacity = progress.toString();
                }
            }
        }
    };

    const onDragEnd = () => {
        if (!isDragging || window.innerWidth >= 992) return;
        isDragging = false;
        sidebar.classList.remove('is-dragging');

        const deltaY = currentY - startY;
        const elapsed = Math.max(1, performance.now() - startTime);
        const velocity = deltaY / elapsed; // px per ms (negatif: swipe up, positif: swipe down)
        const moveDist = Math.abs(deltaY);

        // Jika hanya tap ringan (< 6px) khusus pada grab handle -> toggle normal / expanded
        if (moveDist < 6) {
            if (dragOriginIsHandle) {
                if (sheetState === 'normal') {
                    applySheetState('expanded', true);
                } else if (sheetState === 'expanded') {
                    applySheetState('normal', true);
                }
            }
            return;
        }

        if (sheetState === 'normal') {
            if (velocity < -0.32 || deltaY < -55) {
                // Swipe cepat naik atau ditarik naik > 55px -> Expand
                applySheetState('expanded', true);
            } else if (velocity > 0.4 || deltaY > 90) {
                // Swipe cepat turun atau ditarik turun > 90px -> Tutup
                applySheetState('closed', true);
            } else {
                // Balik ke Normal
                applySheetState('normal', true);
            }
        } else { // sheetState === 'expanded'
            if (velocity > 0.75 || deltaY > (startHeight * 0.55)) {
                // Lemparan kuat ke bawah -> Tutup langsung
                applySheetState('closed', true);
            } else if (velocity > 0.3 || deltaY > 65) {
                // Tarikan turun terukur -> Snap ke Normal
                applySheetState('normal', true);
            } else {
                // Balik ke Expanded
                applySheetState('expanded', true);
            }
        }
    };

    // Attach Touch Listeners on handle & header
    const targetAreas = [handleArea, headerMobile].filter(Boolean);
    targetAreas.forEach(area => {
        area.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                onDragStart(e.touches[0].clientY, e.touches[0].clientX, e.target, false);
            }
        }, { passive: true });

        // Mouse drag support (Simulator/DevTools/PC)
        area.addEventListener('mousedown', (e) => {
            if (e.button === 0) {
                onDragStart(e.clientY, e.clientX, e.target, false);
            }
        });
    });

    // Continuous Scroll-to-Dismiss Handoff when #sidebar (or inner #sidebarSwipeViewport) hits scrollTop <= 0 during downward swipe
    let bodyScrollTrackActive = false;
    let bodyTouchStartX = 0;
    let bodyTouchStartY = 0;
    let bodyScrollAnchorY = 0;
    let bodyTouchAxis = null;
    let bodyScrollStartedAtTop = false;
    let bodyActiveScrollEls = [];

    const collectScrollableAncestors = (targetEl, boundaryEl) => {
        const list = [];
        let cur = targetEl && targetEl.nodeType === 1 ? targetEl : boundaryEl;
        while (cur && cur !== document.body && cur !== document.documentElement) {
            if (cur.scrollHeight > cur.clientHeight + 1 || cur.scrollTop > 0) {
                list.push(cur);
            }
            if (cur === boundaryEl) break;
            cur = cur.parentElement;
        }
        const vp = document.getElementById('sidebarSwipeViewport');
        if (vp && !list.includes(vp)) list.push(vp);
        if (boundaryEl && !list.includes(boundaryEl)) list.push(boundaryEl);
        return list;
    };

    const getMaxScrollTop = (els) => {
        let maxTop = 0;
        for (let i = 0; i < els.length; i++) {
            const top = els[i] ? (els[i].scrollTop || 0) : 0;
            if (top > maxTop) maxTop = top;
        }
        return maxTop;
    };

    sidebar.addEventListener('touchstart', (e) => {
        if (window.innerWidth >= 992 || e.touches.length !== 1) return;
        if (!sidebar.classList.contains('show') || sheetState === 'closed') return;
        const target = e.target;
        if (target && (target.closest('#sheetHandleArea') || target.closest('.sheet-header-mobile'))) return;
        if (target && target.closest('input, textarea, select')) return;

        bodyActiveScrollEls = collectScrollableAncestors(target, sidebar);
        bodyScrollStartedAtTop = getMaxScrollTop(bodyActiveScrollEls) <= 1;
        bodyScrollTrackActive = true;
        bodyTouchStartX = e.touches[0].clientX;
        bodyTouchStartY = e.touches[0].clientY;
        bodyScrollAnchorY = bodyTouchStartY;
        bodyTouchAxis = null;
    }, { passive: true });

    sidebar.addEventListener('touchmove', (e) => {
        if (!bodyScrollTrackActive || isDragging || window.innerWidth >= 992 || e.touches.length !== 1) return;
        if (window.__m3SwipeLock === 'tab-swipe') {
            bodyScrollTrackActive = false;
            return;
        }
        const cx = e.touches[0].clientX;
        const cy = e.touches[0].clientY;
        const dx = cx - bodyTouchStartX;
        const dy = cy - bodyTouchStartY;

        if (bodyTouchAxis === null) {
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
            if (Math.abs(dx) > Math.abs(dy) * 1.1) {
                bodyTouchAxis = 'x';
                bodyScrollTrackActive = false;
                return;
            }
            bodyTouchAxis = 'y';
        }

        if (bodyTouchAxis !== 'y') return;

        const currentScrollTop = getMaxScrollTop(bodyActiveScrollEls);
        if (currentScrollTop > 1) {
            // Content has NOT hit the top edge yet -> keep native scrolling untouched
            bodyScrollAnchorY = cy;
            return;
        }

        // Content is truly at top edge (scrollTop <= 1) and user continues pulling downward -> hand off smoothly
        const pullTriggerPx = bodyScrollStartedAtTop ? 6 : 12;
        if (cy > bodyScrollAnchorY + pullTriggerPx) {
            bodyScrollTrackActive = false;
            onDragStart(cy, cx, null, true);
            onDragMove(cy, cx, e);
        } else if (cy < bodyScrollAnchorY) {
            bodyScrollAnchorY = cy;
        }
    }, { passive: false });

    sidebar.addEventListener('touchend', () => {
        bodyScrollTrackActive = false;
        bodyTouchAxis = null;
        bodyActiveScrollEls = [];
    }, { passive: true });
    sidebar.addEventListener('touchcancel', () => {
        bodyScrollTrackActive = false;
        bodyTouchAxis = null;
        bodyActiveScrollEls = [];
    }, { passive: true });

    window.addEventListener('touchmove', (e) => {
        if (isDragging && e.touches.length === 1) {
            onDragMove(e.touches[0].clientY, e.touches[0].clientX, e);
        }
    }, { passive: false });

    window.addEventListener('touchend', onDragEnd, { passive: true });
    window.addEventListener('touchcancel', onDragEnd, { passive: true });

    window.addEventListener('mousemove', (e) => {
        if (isDragging) {
            onDragMove(e.clientY, e.clientX, e);
        }
    });

    window.addEventListener('mouseup', () => {
        if (isDragging) {
            onDragEnd();
        }
    });

    // Clear mobile inline sheet styles when viewport crosses into desktop (>= 992px)
    const desktopMq = window.matchMedia('(min-width: 992px)');
    const resetMobileSheetForDesktop = (matches) => {
        if (!matches) return;
        sheetState = 'closed';
        isDragging = false;
        sidebar.classList.remove('show', 'is-dragging', 'is-animating');
        sidebar.style.visibility = '';
        sidebar.style.transform = '';
        sidebar.style.height = '';
        sidebar.style.maxHeight = '';
        sidebar.style.transition = '';
        if (overlay) {
            overlay.classList.remove('show');
            overlay.style.visibility = '';
            overlay.style.opacity = '';
            overlay.style.transition = '';
        }
        document.body.classList.remove('sidebar-open');
        if (bottomNavToggle) bottomNavToggle.classList.remove('active');
    };
    if (typeof desktopMq.addEventListener === 'function') {
        desktopMq.addEventListener('change', (e) => resetMobileSheetForDesktop(e.matches));
    } else if (typeof desktopMq.addListener === 'function') {
        desktopMq.addListener((e) => resetMobileSheetForDesktop(e.matches));
    }

    // Restore saved sidebar collapsed state on desktop
    if (window.innerWidth >= 992 && container) {
        const isCollapsed = localStorage.getItem('jualan-sidebar-collapsed') === 'true';
        if (isCollapsed) {
            container.classList.add('sidebar-collapsed');
        }
    }
}

/* === TOP PROGRESS BAR LOADER (DISABLED PER USER REQUEST — SAFE NO-OPS FOR BACKWARD COMPATIBILITY) === */
function getTopLoadingBar() {
    return null;
}

function startTopLoadingBar() {
    // No-op: top loading bar removed per user preference
}

function finishTopLoadingBar() {
    // No-op: top loading bar removed per user preference
}

/* === DESKTOP SIDEBAR OPTIMISTIC ACTIVE FEEDBACK & BFCACHE SYNC === */
function initSidebarOptimisticFeedback() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    sidebar.addEventListener('scroll', () => {
        if (window.innerWidth >= 992) {
            try {
                sessionStorage.setItem('m3_sidebar_scroll', String(sidebar.scrollTop || 0));
            } catch (err) {}
        }
    }, { passive: true });

    const menuLinks = Array.from(sidebar.querySelectorAll('a.menu-item[href]'));
    if (menuLinks.length === 0) return;

    const initialActive = sidebar.querySelector('a.menu-item.active');

    menuLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.getAttribute('target') === '_blank' || link.hasAttribute('download')) {
                return;
            }
            if (window.innerWidth >= 992) {
                try {
                    sessionStorage.setItem('m3_sidebar_scroll', String(sidebar.scrollTop || 0));
                } catch (err) {}
            }
            menuLinks.forEach(item => item.classList.remove('active'));
            link.classList.add('active');
        });
    });

    window.addEventListener('pageshow', (e) => {
        if (e.persisted && initialActive) {
            menuLinks.forEach(item => item.classList.remove('active'));
            initialActive.classList.add('active');
        }
    });
}

/* === MOBILE BOTTOM NAV OPTIMISTIC PILL FEEDBACK & BFCACHE SYNC === */
function initMobileNavFeedback() {
    const bottomNav = document.getElementById('mobileBottomNav');
    if (!bottomNav) return;

    const navLinks = Array.from(bottomNav.querySelectorAll('a.mobile-nav-item[href]'));
    const initialActive = bottomNav.querySelector('.mobile-nav-item.active');

    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            navLinks.forEach(item => item.classList.remove('active', 'is-pill-animating'));
            link.classList.add('active', 'is-pill-animating');
        });
    });

    window.addEventListener('pageswap', () => {
        navLinks.forEach(item => item.classList.remove('is-pill-animating'));
    });

    window.addEventListener('pageshow', (e) => {
        navLinks.forEach(item => item.classList.remove('is-pill-animating'));
        if (e.persisted && initialActive) {
            navLinks.forEach(item => item.classList.remove('active'));
            initialActive.classList.add('active');
        }
    });
}

/* === MOBILE MENU SHEET HORIZONTAL SWIPE BETWEEN BELANJA <-> ADMIN/SELLER (< 992px, 60fps rAF) === */
function initMobileMenuTabSwipe() {
    const viewport = document.getElementById('sidebarSwipeViewport');
    const track = document.getElementById('sidebarSwipeTrack');
    const sidebar = document.getElementById('sidebar');
    if (!viewport || !track || !sidebar || track.dataset.hasManagement !== '1') return;

    let startX = 0;
    let startY = 0;
    let lastX = 0;
    let startTime = 0;
    let axis = null; // 'x' | 'y'
    let baseIndex = 0; // 0 = belanja, 1 = management
    let activeIndicator = null;
    let rafId = null;
    let pendingProgress = null;
    let samples = [];

    const belanjaPane = document.getElementById('sidebarMenuBelanja');
    const managementPane = document.getElementById('sidebarMenuManagement');
    const getMobileIndicator = () => sidebar.querySelector('.sheet-header-mobile .m3-segmented-indicator');
    const getMobileTabs = () => ({
        belanja: sidebar.querySelector('.sheet-header-mobile .tab-btn-belanja'),
        mgmt: sidebar.querySelector('.sheet-header-mobile .tab-btn-management'),
    });

    const applyDragFrame = () => {
        rafId = null;
        if (pendingProgress === null) return;
        const rawProgress = pendingProgress;
        const clamped = Math.max(0, Math.min(1, rawProgress));
        track.style.transform = `translate3d(${-rawProgress * 50}%, 0, 0)`;

        if (activeIndicator) {
            activeIndicator.style.transform = `translate3d(${clamped * 100}%, 0, 0)`;
        }
        if (belanjaPane) {
            belanjaPane.style.opacity = String(0.65 + (1 - clamped) * 0.35);
        }
        if (managementPane) {
            managementPane.style.opacity = String(0.65 + clamped * 0.35);
        }
        const tabs = getMobileTabs();
        if (tabs.belanja && tabs.mgmt) {
            const isMgmt = clamped >= 0.5;
            tabs.belanja.classList.toggle('active', !isMgmt);
            tabs.mgmt.classList.toggle('active', isMgmt);
        }
    };

    viewport.addEventListener('touchstart', (e) => {
        if (window.innerWidth >= 992 || e.touches.length !== 1) return;
        if (!sidebar.classList.contains('show')) return;
        const target = e.target;
        if (target && target.closest('input, textarea, select, [data-no-tab-swipe]')) return;

        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
        lastX = startX;
        startTime = performance.now();
        samples = [{ x: startX, t: startTime }];
        axis = null;
        baseIndex = track.classList.contains('is-management') ? 1 : 0;
        activeIndicator = getMobileIndicator();
    }, { passive: true });

    viewport.addEventListener('touchmove', (e) => {
        if (window.innerWidth >= 992 || e.touches.length !== 1 || !startTime) return;
        const currentX = e.touches[0].clientX;
        const currentY = e.touches[0].clientY;
        const now = performance.now();
        const dx = currentX - startX;
        const dy = currentY - startY;

        if (axis === null) {
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
            if (Math.abs(dx) > Math.abs(dy) * 1.1) {
                axis = 'x';
                window.__m3SwipeLock = 'tab-swipe';
                if (track.__m3SlideTimer) {
                    clearTimeout(track.__m3SlideTimer);
                    track.__m3SlideTimer = null;
                }
                track.classList.remove('is-animating');
                track.classList.add('is-swiping');
                if (belanjaPane) belanjaPane.classList.remove('d-none');
                if (managementPane) managementPane.classList.remove('d-none');
                if (activeIndicator) {
                    activeIndicator.style.transition = 'none';
                }
            } else {
                axis = 'y';
                return;
            }
        }

        if (axis !== 'x') return;
        if (e.cancelable) e.preventDefault();
        lastX = currentX;

        samples.push({ x: currentX, t: now });
        const cutoff = now - 90;
        while (samples.length > 2 && samples[0].t < cutoff) {
            samples.shift();
        }

        const width = Math.max(1, viewport.clientWidth);
        let rawProgress = baseIndex - (dx / width); // 0 = belanja, 1 = management

        // Rubber-band edge resistance beyond [0, 1]
        if (rawProgress < 0) {
            rawProgress = rawProgress * 0.2;
        } else if (rawProgress > 1) {
            rawProgress = 1 + (rawProgress - 1) * 0.2;
        }

        pendingProgress = rawProgress;
        if (rafId === null) {
            rafId = window.requestAnimationFrame(applyDragFrame);
        }
    }, { passive: false });

    const finishTabSwipe = () => {
        if (!startTime) return;
        const wasHorizontal = axis === 'x';
        const dx = lastX - startX;
        const width = Math.max(1, viewport.clientWidth);

        let velocity = 0; // px/ms (instantaneous over last ~90ms)
        if (samples.length >= 2) {
            const first = samples[0];
            const last = samples[samples.length - 1];
            const dt = Math.max(1, last.t - first.t);
            velocity = (last.x - first.x) / dt;
        }

        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
        pendingProgress = null;
        startTime = 0;
        axis = null;
        samples = [];
        if (window.__m3SwipeLock === 'tab-swipe') {
            window.__m3SwipeLock = null;
        }

        if (!wasHorizontal) return;

        const threshold = width * 0.2;
        let nextIndex = baseIndex;
        if (baseIndex === 0 && (dx < -threshold || velocity < -0.32)) {
            nextIndex = 1;
        } else if (baseIndex === 1 && (dx > threshold || velocity > 0.32)) {
            nextIndex = 0;
        }

        const speed = Math.abs(velocity);
        const durationMs = speed > 0.85 ? 210 : (speed > 0.45 ? 260 : 320);

        const targetMode = nextIndex === 1 ? 'management' : 'belanja';
        if (typeof window.switchSidebarRoleTab === 'function') {
            window.switchSidebarRoleTab(targetMode, { fromSwipe: true, durationMs });
        } else {
            track.classList.remove('is-swiping');
            track.style.transform = '';
        }
        activeIndicator = null;
    };

    viewport.addEventListener('touchend', finishTabSwipe, { passive: true });
    viewport.addEventListener('touchcancel', finishTabSwipe, { passive: true });
}

/* === REUSABLE M3 SWIPEABLE KPI CAROUSEL DOTS (< 992px) === */
function initM3KpiCarousels() {
    document.querySelectorAll('[data-m3-kpi-track]').forEach((track) => {
        if (track.__m3KpiInit) return;
        track.__m3KpiInit = true;

        const targetId = track.getAttribute('data-m3-kpi-dots');
        const dotsWrap = targetId ? document.getElementById(targetId) : track.parentElement?.querySelector('.m3-kpi-carousel-dots');
        if (!dotsWrap) return;

        const slides = Array.from(track.querySelectorAll('.m3-kpi-slide'));
        const dots = Array.from(dotsWrap.querySelectorAll('.m3-kpi-dot'));
        if (slides.length === 0 || dots.length === 0) return;

        let scrollRaf = null;
        const syncActiveDot = () => {
            scrollRaf = null;
            const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
            if (maxScroll <= 4) {
                dots.forEach((d, i) => d.classList.toggle('active', i === 0));
                return;
            }
            let activeIdx = 0;
            let bestDist = Infinity;
            const currentLeft = track.scrollLeft;
            slides.forEach((slide, i) => {
                const dist = Math.abs(slide.offsetLeft - track.offsetLeft - currentLeft);
                if (dist < bestDist) {
                    bestDist = dist;
                    activeIdx = i;
                }
            });
            if (currentLeft >= maxScroll - 8) {
                activeIdx = slides.length - 1;
            }
            dots.forEach((d, i) => d.classList.toggle('active', i === activeIdx));
        };

        track.addEventListener('scroll', () => {
            if (scrollRaf === null) {
                scrollRaf = window.requestAnimationFrame(syncActiveDot);
            }
        }, { passive: true });

        dots.forEach((dot, idx) => {
            dot.addEventListener('click', () => {
                const targetSlide = slides[idx];
                if (!targetSlide) return;
                track.scrollTo({
                    left: Math.max(0, targetSlide.offsetLeft - track.offsetLeft),
                    behavior: 'smooth',
                });
            });
        });

        window.addEventListener('resize', syncActiveDot, { passive: true });
        syncActiveDot();
    });
}

/* === AUTO-CENTER ACTIVE PILL IN HORIZONTAL SCROLLABLE .m3-tab-strip === */
window.scrollActiveM3TabIntoView = function (root) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    scope.querySelectorAll('.m3-tab-strip').forEach((strip) => {
        const active = strip.querySelector('.m3-tab-pill.active');
        if (!active || strip.scrollWidth <= strip.clientWidth + 4) return;
        const targetLeft = active.offsetLeft - (strip.clientWidth - active.offsetWidth) / 2;
        strip.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' });
    });
};

function initM3ScrollableTabStrips() {
    window.scrollActiveM3TabIntoView(document);
}

/* === MOBILE SWIPE LEFT/RIGHT TO DISMISS NOTIFICATION & CART HUB CARDS (< 768px) === */
function initMobileNotifSwipeDismiss() {
    let activeCard = null;
    let activeType = null; // 'notif' | 'task' | 'cart'
    let activeItemId = null;
    let startX = 0;
    let startY = 0;
    let lastX = 0;
    let axis = null;
    let rafId = null;
    let pendingDx = 0;
    let samples = [];

    const resolveSwipeableCard = (target) => {
        if (!target || typeof target.closest !== 'function') return null;
        if (target.closest('button, input, select, textarea, .m3-cart-stepper')) return null;

        // 1. Mobile Notification Hub cards (unread notifications & completed background tasks)
        const notifHub = target.closest('#m3MobileNotifHubModal');
        if (notifHub) {
            const notifCard = target.closest('.m3-notif-card[data-notif-item][data-notif-id]');
            if (notifCard && notifCard.classList.contains('is-unread')) {
                return { card: notifCard, type: 'notif', id: notifCard.getAttribute('data-notif-id') };
            }
            const taskCard = target.closest('.m3-notif-card');
            if (taskCard) {
                const dismissBtn = taskCard.querySelector('[data-m3-task-dismiss]');
                if (dismissBtn) {
                    return { card: taskCard, type: 'task', id: dismissBtn.getAttribute('data-m3-task-dismiss') };
                }
            }
        }

        // 2. Mobile Shopping Cart Hub cards (swipe left/right to remove item)
        const cartHub = target.closest('#m3MobileCartHubModal');
        if (cartHub) {
            const cartCard = target.closest('.m3-cart-card[data-cart-hub-item-id]');
            if (cartCard) {
                return { card: cartCard, type: 'cart', id: cartCard.getAttribute('data-cart-hub-item-id') };
            }
        }

        return null;
    };

    const applyCardFrame = () => {
        rafId = null;
        if (!activeCard) return;
        const w = Math.max(220, activeCard.offsetWidth || 300);
        const ratio = Math.min(1, Math.abs(pendingDx) / (w * 0.65));
        activeCard.style.transform = `translate3d(${pendingDx}px, 0, 0)`;
        activeCard.style.opacity = String(Math.max(0.32, 1 - ratio * 0.68));
    };

    document.addEventListener('touchstart', (e) => {
        if (window.innerWidth >= 768 || e.touches.length !== 1) return;
        const match = resolveSwipeableCard(e.target);
        if (!match) return;

        activeCard = match.card;
        activeType = match.type;
        activeItemId = match.id;
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
        lastX = startX;
        pendingDx = 0;
        axis = null;
        samples = [{ x: startX, t: performance.now() }];
    }, { passive: true });

    document.addEventListener('touchmove', (e) => {
        if (!activeCard || e.touches.length !== 1) return;
        const cx = e.touches[0].clientX;
        const cy = e.touches[0].clientY;
        const dx = cx - startX;
        const dy = cy - startY;

        if (axis === null) {
            if (Math.abs(dx) < 10 && Math.abs(dy) < 10) return;
            if (Math.abs(dx) > Math.abs(dy) * 1.25) {
                axis = 'x';
                window.__m3SwipeLock = 'card-swipe';
                activeCard.classList.add('is-swiping-dismiss');
            } else {
                axis = 'y';
                activeCard = null;
                return;
            }
        }

        if (axis !== 'x') return;
        if (e.cancelable) e.preventDefault();
        lastX = cx;
        pendingDx = dx;

        const now = performance.now();
        samples.push({ x: cx, t: now });
        const cutoff = now - 90;
        while (samples.length > 2 && samples[0].t < cutoff) {
            samples.shift();
        }

        if (rafId === null) {
            rafId = window.requestAnimationFrame(applyCardFrame);
        }
    }, { passive: false });

    const finishCardSwipe = () => {
        if (!activeCard) return;
        const card = activeCard;
        const type = activeType;
        const itemId = activeItemId;
        const wasHorizontal = axis === 'x';
        const dx = lastX - startX;

        let velocity = 0;
        if (samples.length >= 2) {
            const first = samples[0];
            const last = samples[samples.length - 1];
            velocity = (last.x - first.x) / Math.max(1, last.t - first.t);
        }

        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
        activeCard = null;
        activeType = null;
        activeItemId = null;
        axis = null;
        samples = [];
        if (window.__m3SwipeLock === 'card-swipe') {
            window.__m3SwipeLock = null;
        }

        if (!wasHorizontal) {
            card.classList.remove('is-swiping-dismiss');
            card.style.transform = '';
            card.style.opacity = '';
            return;
        }

        const w = Math.max(220, card.offsetWidth || 300);
        const shouldDismiss = Math.abs(dx) > w * 0.32 || Math.abs(velocity) > 0.42;

        if (!shouldDismiss) {
            card.classList.remove('is-swiping-dismiss');
            card.style.transition = 'transform 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 200ms ease';
            card.style.transform = 'translate3d(0, 0, 0)';
            card.style.opacity = '';
            setTimeout(() => {
                card.style.transition = '';
                card.style.transform = '';
            }, 240);
            return;
        }

        // Suppress accidental click on link inside swiped card
        const suppressClick = (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
        };
        card.addEventListener('click', suppressClick, { capture: true, once: true });

        const dir = dx >= 0 ? 1 : -1;
        card.style.maxHeight = card.offsetHeight + 'px';
        card.classList.remove('is-swiping-dismiss');
        card.classList.add('is-swipe-exiting');
        card.style.transform = `translate3d(${dir * 115}%, 0, 0)`;
        card.style.opacity = '0';

        setTimeout(() => {
            card.classList.add('is-collapsing-out');
            setTimeout(() => {
                if (type === 'notif' && typeof window.markSingleNotificationInPlace === 'function') {
                    window.markSingleNotificationInPlace(null, itemId);
                } else if (type === 'task' && window.M3TaskHub && typeof window.M3TaskHub.dismissTask === 'function') {
                    window.M3TaskHub.dismissTask(itemId);
                } else if (type === 'cart' && window.M3CartHub && typeof window.M3CartHub.removeItem === 'function') {
                    window.M3CartHub.removeItem(itemId, { immediate: true });
                } else {
                    card.remove();
                }
            }, 150);
        }, 160);
    };

    document.addEventListener('touchend', finishCardSwipe, { passive: true });
    document.addEventListener('touchcancel', finishCardSwipe, { passive: true });
}

/* === UNIFIED M3 SHOPPING CART HUB (DESKTOP POPOVER + MOBILE BOTTOM SHEET) === */
function initM3CartHub() {
    const cfg = window.M3CartHubConfig;
    if (!cfg || !cfg.summaryUrl) return;

    const state = {
        loaded: false,
        dirty: true,
        loading: false,
        items: [],
        totalQty: 0,
        subtotal: 0,
        subtotalFmt: 'Rp 0',
    };
    const qtyTimers = {};

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatRp = (num) => 'Rp ' + Math.max(0, Number(num) || 0).toLocaleString('id-ID');

    const renderFeeds = () => {
        const feeds = document.querySelectorAll('[data-m3-cart-feed]');
        const subtotalEls = document.querySelectorAll('[data-m3-cart-subtotal]');
        const checkoutBtns = document.querySelectorAll('[data-m3-cart-checkout-btn]');

        subtotalEls.forEach((el) => { el.textContent = state.subtotalFmt; });
        checkoutBtns.forEach((btn) => { btn.classList.toggle('d-none', state.items.length === 0); });

        feeds.forEach((feed) => {
            const isMobile = feed.getAttribute('data-m3-cart-feed') === 'mobile';
            if (state.loading && !state.loaded) {
                feed.innerHTML = `
                    <div class="text-center py-4 text-muted small">
                        <span class="m3-inline-spinner mb-2" aria-hidden="true"></span>
                        <div>Memuat keranjang belanja...</div>
                    </div>
                `;
                return;
            }

            if (state.items.length === 0) {
                feed.innerHTML = `
                    <div class="m3-notif-empty">
                        <div class="m3-notif-icon is-primary mb-2">
                            <i class="fas fa-shopping-basket"></i>
                        </div>
                        <div class="m3-notif-empty-title fw-semibold" style="font-size: 0.88rem; color: var(--on-surface);">Keranjang masih kosong</div>
                        <small style="font-size: 0.76rem; color: var(--on-surface-variant);">Tambahkan produk digital dari katalog untuk checkout cepat.</small>
                        <div class="mt-3">
                            <a href="${esc(cfg.catalogUrl)}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                                <i class="fas fa-store me-1"></i>Jelajahi Katalog
                            </a>
                        </div>
                    </div>
                `;
                return;
            }

            const headerHtml = `
                <div class="m3-notif-group-header">
                    <div class="m3-notif-group-title">
                        <i class="fas fa-box-open text-primary"></i>
                        <span>Daftar Item (${state.items.length})</span>
                    </div>
                    ${isMobile ? '<span class="text-muted" style="font-size: 0.68rem;">Geser untuk hapus</span>' : ''}
                </div>
            `;

            const cardsHtml = state.items.map((item) => {
                const vccBadges = Array.isArray(item.vcc_services) && item.vcc_services.length > 0
                    ? `<div class="d-flex flex-wrap gap-1 mt-1">
                        <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.64rem;"><i class="fas fa-credit-card me-1"></i>VCC</span>
                        ${item.vcc_services.map((s) => `<span class="badge bg-secondary-subtle text-body rounded-pill" style="font-size: 0.64rem;">${esc(s.name)}${s.qty > 1 ? ' (' + esc(s.qty) + ')' : ''}</span>`).join('')}
                    </div>`
                    : '';

                const qtyControl = item.is_vcc
                    ? `<span class="badge bg-secondary-subtle text-body rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">${esc(item.quantity)} Layanan</span>`
                    : `<div class="m3-cart-stepper">
                        <button type="button" class="m3-cart-stepper-btn" data-cart-hub-step="dec" data-id="${esc(item.id)}" ${item.quantity <= 1 ? 'disabled' : ''} aria-label="Kurangi jumlah">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span class="m3-cart-stepper-qty m3-tabular-nums" data-cart-hub-qty="${esc(item.id)}">${esc(item.quantity)}</span>
                        <button type="button" class="m3-cart-stepper-btn" data-cart-hub-step="inc" data-id="${esc(item.id)}" ${item.quantity >= item.max_stock ? 'disabled' : ''} aria-label="Tambah jumlah">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>`;

                return `
                    <div class="m3-cart-card" data-cart-hub-item-id="${esc(item.id)}">
                        <div class="m3-notif-icon is-primary">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div class="m3-cart-card-body">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="min-w-0">
                                    <a href="${esc(item.product_url)}" class="m3-cart-card-title text-truncate">${esc(item.product_name)}</a>
                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mt-0.5" style="font-size: 0.72rem;">
                                        <span class="text-primary fw-semibold m3-tabular-nums">${esc(item.unit_price_fmt)}</span>
                                        ${item.seller_name ? `<span class="text-muted text-truncate">&bull; ${esc(item.seller_name)}</span>` : ''}
                                    </div>
                                    ${vccBadges}
                                </div>
                                <button type="button" class="m3-cart-remove-btn" data-cart-hub-remove="${esc(item.id)}" title="Hapus dari keranjang" aria-label="Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                            <div class="m3-cart-card-controls">
                                ${qtyControl}
                                <div class="fw-bold text-body m3-tabular-nums" style="font-size: 0.84rem;" data-cart-hub-item-sub="${esc(item.id)}">${esc(item.item_subtotal_fmt)}</div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            feed.innerHTML = `${headerHtml}<div class="m3-notif-list-stack">${cardsHtml}</div>`;
        });
    };

    const recalcLocalTotals = () => {
        let totalQty = 0;
        let subtotal = 0;
        state.items.forEach((it) => {
            it.item_subtotal = it.unit_price * it.quantity;
            it.item_subtotal_fmt = formatRp(it.item_subtotal);
            totalQty += it.quantity;
            subtotal += it.item_subtotal;
        });
        state.totalQty = totalQty;
        state.subtotal = subtotal;
        state.subtotalFmt = formatRp(subtotal);

        // Update navbar badges without triggering dirty loop
        document.querySelectorAll('[data-cart-badge-count], #cart-badge-count').forEach((badge) => {
            const isLabel = badge.hasAttribute('data-cart-badge-label');
            badge.textContent = isLabel ? `${totalQty} Unit` : (totalQty > 99 ? '99+' : String(totalQty));
            badge.hidden = totalQty <= 0;
            badge.classList.toggle('d-none', totalQty <= 0);
            badge.style.display = totalQty > 0 ? '' : 'none';
        });
    };

    const fetchSummary = async (force = false) => {
        if (state.loading) return;
        if (!force && state.loaded && !state.dirty) {
            renderFeeds();
            return;
        }
        state.loading = true;
        if (!state.loaded) renderFeeds();

        try {
            const res = await fetch(cfg.summaryUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const json = await res.json();
            if (res.ok && json && json.success) {
                state.items = Array.isArray(json.items) ? json.items : [];
                state.totalQty = Number(json.total_qty || 0);
                state.subtotal = Number(json.subtotal || 0);
                state.subtotalFmt = String(json.subtotal_fmt || formatRp(state.subtotal));
                state.loaded = true;
                state.dirty = false;
                recalcLocalTotals();
            }
        } catch (err) {
            // Keep graceful state
        } finally {
            state.loading = false;
            renderFeeds();
        }
    };

    const updateQty = (itemId, delta) => {
        const item = state.items.find((i) => String(i.id) === String(itemId));
        if (!item || item.is_vcc) return;
        const nextQty = Math.max(1, Math.min(item.max_stock || 999, item.quantity + delta));
        if (nextQty === item.quantity) return;

        item.quantity = nextQty;
        recalcLocalTotals();
        renderFeeds();

        clearTimeout(qtyTimers[item.id]);
        qtyTimers[item.id] = setTimeout(async () => {
            try {
                const res = await fetch(item.update_url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ quantity: item.quantity }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    if (json && json.available_stock !== undefined) {
                        item.max_stock = Math.max(1, Number(json.available_stock));
                        item.quantity = Math.min(item.quantity, item.max_stock);
                    }
                    recalcLocalTotals();
                    renderFeeds();
                }
            } catch (_) {}
        }, 320);
    };

    const removeItem = async (itemId, opts = {}) => {
        const idx = state.items.findIndex((i) => String(i.id) === String(itemId));
        if (idx === -1) return;
        const [removed] = state.items.splice(idx, 1);

        if (!opts.immediate) {
            document.querySelectorAll(`.m3-cart-card[data-cart-hub-item-id="${CSS.escape(String(itemId))}"]`).forEach((el) => {
                el.classList.add('is-collapsing-out');
            });
            setTimeout(() => {
                recalcLocalTotals();
                renderFeeds();
            }, 170);
        } else {
            recalcLocalTotals();
            renderFeeds();
        }

        // Also remove matching card on /cart page if currently open
        document.querySelectorAll(`[data-cart-item-id="${CSS.escape(String(itemId))}"]`).forEach((el) => el.remove());

        try {
            const res = await fetch(removed.remove_url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': cfg.csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const json = await res.json();
            if (res.ok && json && json.success) {
                state.totalQty = Number(json.cart_total_qty ?? state.totalQty);
                state.subtotal = Number(json.cart_subtotal ?? state.subtotal);
                state.subtotalFmt = String(json.cart_subtotal_fmt ?? formatRp(state.subtotal));
                recalcLocalTotals();
                renderFeeds();
            }
        } catch (_) {
            state.dirty = true;
        }
    };

    // Open triggers: Desktop Dropdown & Mobile Bottom Sheet Modal
    const desktopBtn = document.getElementById('headerCartBtn');
    if (desktopBtn && desktopBtn.hasAttribute('data-m3-cart-hub-btn')) {
        desktopBtn.addEventListener('show.bs.dropdown', () => fetchSummary(false));
    }
    const mobileModal = document.getElementById('m3MobileCartHubModal');
    if (mobileModal) {
        mobileModal.addEventListener('show.bs.modal', () => fetchSummary(false));
    }

    // Delegated clicks inside Cart Hub feeds
    document.addEventListener('click', (e) => {
        const stepBtn = e.target.closest('[data-cart-hub-step]');
        if (stepBtn) {
            e.preventDefault();
            e.stopPropagation();
            const id = stepBtn.getAttribute('data-id');
            const dir = stepBtn.getAttribute('data-cart-hub-step') === 'inc' ? 1 : -1;
            updateQty(id, dir);
            return;
        }

        const rmBtn = e.target.closest('[data-cart-hub-remove]');
        if (rmBtn) {
            e.preventDefault();
            e.stopPropagation();
            removeItem(rmBtn.getAttribute('data-cart-hub-remove'));
        }
    });

    window.M3CartHub = {
        refresh: () => fetchSummary(true),
        markDirty: () => { state.dirty = true; },
        removeItem,
    };
}

/* === MOBILE M3 UNIVERSAL BOTTOM SHEET DRAG (EXPAND UP & SWIPE-DOWN DISMISS, < 768px) === */
function initModalSheetSwipeDismiss() {
    let activeDialog = null;
    let activeContent = null;
    let activeModal = null;
    let activeBackdrop = null;
    let activeScrollArea = null;
    let activeScrollChain = [];
    let activeCustomCloseBtn = null;
    let activeKind = null; // 'bootstrap' | 'custom' | 'swal'
    let dragFromContentScroll = false;
    let modalScrollStartedAtTop = false;

    const getScrollChain = (targetEl, boundaryEl, primaryScrollEl) => {
        const chain = [];
        let cur = targetEl && targetEl.nodeType === 1 ? targetEl : primaryScrollEl;
        while (cur && cur !== document.body && cur !== document.documentElement) {
            if (cur.scrollHeight > cur.clientHeight + 1 || cur.scrollTop > 0) {
                chain.push(cur);
            }
            if (cur === boundaryEl) break;
            cur = cur.parentElement;
        }
        if (primaryScrollEl && !chain.includes(primaryScrollEl)) chain.push(primaryScrollEl);
        return chain;
    };

    const getChainMaxScrollTop = (chain) => {
        let maxTop = 0;
        for (let i = 0; i < chain.length; i++) {
            const top = chain[i] ? (chain[i].scrollTop || 0) : 0;
            if (top > maxTop) maxTop = top;
        }
        return maxTop;
    };
    let isExpandable = false;
    let wasExpanded = false;
    let baseHeight = 0;
    let startY = 0;
    let startX = 0;
    let scrollAnchorY = 0;
    let currentY = 0;
    let startTime = 0;
    let isDraggingModal = false;
    let dragLockedVertical = false;
    let isHorizontalScroll = false;

    const clearInlineSheetStyles = (dialog, content) => {
        if (dialog) {
            dialog.classList.remove('is-sheet-dragging');
            dialog.style.removeProperty('transform');
            dialog.style.removeProperty('transition');
            dialog.style.removeProperty('animation');
        }
        if (content) {
            content.style.removeProperty('height');
            content.style.removeProperty('max-height');
            content.style.removeProperty('transition');
        }
    };

    const setBackdropOpacity = (backdrop, ratio) => {
        if (!backdrop) return;
        backdrop.style.setProperty('transition', 'none', 'important');
        backdrop.style.setProperty('opacity', String(Math.max(0.08, Math.min(1, ratio))), 'important');
    };

    const resetBackdropOpacity = (backdrop, animate = true) => {
        if (!backdrop) return;
        if (animate) {
            backdrop.style.setProperty('transition', 'opacity 220ms cubic-bezier(0.2, 0, 0, 1)', 'important');
            backdrop.style.removeProperty('opacity');
            setTimeout(() => {
                if (backdrop) backdrop.style.removeProperty('transition');
            }, 240);
        } else {
            backdrop.style.removeProperty('transition');
            backdrop.style.removeProperty('opacity');
        }
    };

    document.addEventListener('touchstart', (e) => {
        if (window.innerWidth >= 768 || e.touches.length !== 1) return;
        const target = e.target;
        if (!target || typeof target.closest !== 'function') return;

        // Never hijack touches on interactive controls
        if (target.closest('button, a, input, select, textarea, label[for], .btn-close, [contenteditable="true"]')) return;

        // 1. Custom M3 Bottom Drawers (VCC & VPN checkout selectors)
        const customContainer = target.closest('.vcc-selector-container, .vpn-selector-container');
        if (customContainer) {
            const backdrop = customContainer.closest('.vcc-selector-backdrop.show, .vpn-selector-backdrop.show');
            if (backdrop) {
                const isHandleOrHeader = !!target.closest('.vcc-drawer-handle, .vpn-drawer-handle, .vcc-dialog-header');
                const scrollBody = customContainer.querySelector('.vcc-service-list, .vpn-dialog-body');
                if (!isHandleOrHeader && !scrollBody) return;

                activeKind = 'custom';
                activeModal = backdrop;
                activeDialog = customContainer;
                activeContent = customContainer;
                activeBackdrop = null;
                activeScrollArea = isHandleOrHeader ? null : scrollBody;
                activeScrollChain = isHandleOrHeader ? [] : getScrollChain(target, customContainer, scrollBody);
                modalScrollStartedAtTop = getChainMaxScrollTop(activeScrollChain) <= 1;
                activeCustomCloseBtn = backdrop.querySelector('#btnVccCancel, #btnVpnSelCancel');
                dragFromContentScroll = !isHandleOrHeader;
                isExpandable = false;
                wasExpanded = false;
                baseHeight = customContainer.getBoundingClientRect().height;
                startY = e.touches[0].clientY;
                scrollAnchorY = startY;
                startX = e.touches[0].clientX;
                currentY = startY;
                startTime = performance.now();
                isDraggingModal = true;
                dragLockedVertical = isHandleOrHeader;
                isHorizontalScroll = false;
                if (isHandleOrHeader) {
                    activeDialog.classList.add('is-sheet-dragging');
                    activeDialog.style.setProperty('transition', 'none', 'important');
                }
                return;
            }
        }

        // 2. SweetAlert2 Confirmation Dialogs (Mobile Bottom Sheet)
        const swalPopup = target.closest('.swal2-popup:not(.swal2-toast)');
        if (swalPopup) {
            const swalContainer = swalPopup.closest('.swal2-container');
            if (!swalContainer || !swalContainer.classList.contains('swal2-backdrop-show')) return;
            const rect = swalPopup.getBoundingClientRect();
            const touchY = e.touches[0].clientY;
            const inTopZone = (touchY - rect.top) <= 68;

            activeKind = 'swal';
            activeModal = swalContainer;
            activeDialog = swalPopup;
            activeContent = swalPopup;
            activeBackdrop = null;
            activeScrollArea = inTopZone ? null : swalPopup;
            activeScrollChain = inTopZone ? [] : getScrollChain(target, swalPopup, swalPopup);
            modalScrollStartedAtTop = getChainMaxScrollTop(activeScrollChain) <= 1;
            activeCustomCloseBtn = null;
            dragFromContentScroll = !inTopZone;
            isExpandable = false;
            wasExpanded = false;
            baseHeight = rect.height;
            startY = touchY;
            scrollAnchorY = touchY;
            startX = e.touches[0].clientX;
            currentY = startY;
            startTime = performance.now();
            isDraggingModal = true;
            dragLockedVertical = inTopZone;
            isHorizontalScroll = false;
            if (inTopZone) {
                activeDialog.classList.add('is-sheet-dragging');
                activeDialog.style.setProperty('animation', 'none', 'important');
                activeDialog.style.setProperty('transition', 'none', 'important');
            }
            return;
        }

        // 3. Bootstrap Modals, Mobile Notification Hub & Mobile Cart Hub Bottom Sheets
        const modalEl = target.closest('.modal.show');
        if (!modalEl) return;
        if (modalEl.getAttribute('data-bs-backdrop') === 'static' || modalEl.classList.contains('m3-cmd-modal')) return;

        const dialogEl = modalEl.querySelector('.modal-dialog');
        const contentEl = modalEl.querySelector('.modal-content');
        if (!dialogEl || !contentEl) return;

        const isHandleOrHeader = !!target.closest('.m3-sheet-handle, .m3-mobile-hub-handle, .m3-mobile-hub-top, .modal-header');
        const scrollArea = modalEl.querySelector('.m3-notif-hub-scroll, .modal-body');
        const inFooter = !!target.closest('.modal-footer, .m3-notif-hub-footer');
        if (!isHandleOrHeader && (!scrollArea || inFooter)) return;

        activeKind = 'bootstrap';
        activeModal = modalEl;
        activeDialog = dialogEl;
        activeContent = contentEl;
        const backdrops = document.querySelectorAll('.modal-backdrop.show');
        activeBackdrop = backdrops.length ? backdrops[backdrops.length - 1] : null;
        activeScrollArea = isHandleOrHeader ? null : scrollArea;
        activeScrollChain = isHandleOrHeader ? [] : getScrollChain(target, contentEl, scrollArea);
        modalScrollStartedAtTop = getChainMaxScrollTop(activeScrollChain) <= 1;
        activeCustomCloseBtn = null;
        dragFromContentScroll = !isHandleOrHeader;
        isExpandable = isHandleOrHeader && !!scrollArea;
        wasExpanded = dialogEl.classList.contains('is-sheet-expanded');
        baseHeight = contentEl.getBoundingClientRect().height;
        startY = e.touches[0].clientY;
        scrollAnchorY = startY;
        startX = e.touches[0].clientX;
        currentY = startY;
        startTime = performance.now();
        isDraggingModal = true;
        dragLockedVertical = isHandleOrHeader;
        isHorizontalScroll = false;

        if (isHandleOrHeader) {
            activeDialog.classList.add('is-sheet-dragging');
            activeDialog.style.setProperty('transition', 'none', 'important');
            activeContent.style.setProperty('transition', 'none', 'important');
        }
    }, { passive: true });

    document.addEventListener('touchmove', (e) => {
        if (!isDraggingModal || !activeDialog || e.touches.length !== 1) return;
        if (window.__m3SwipeLock === 'card-swipe') {
            isDraggingModal = false;
            return;
        }

        const clientY = e.touches[0].clientY;
        const clientX = e.touches[0].clientX;

        if (!dragLockedVertical) {
            const rawDeltaX = clientX - startX;
            const rawDeltaY = clientY - startY;

            if (Math.abs(rawDeltaX) > Math.abs(rawDeltaY) * 1.15 && Math.abs(rawDeltaX) > 10) {
                isHorizontalScroll = true;
                isDraggingModal = false;
                return;
            }

            if (dragFromContentScroll) {
                // Continuous overscroll hand-off: while ANY scrollable ancestor hasn't reached top, let native scroll run
                if (getChainMaxScrollTop(activeScrollChain) > 1) {
                    scrollAnchorY = clientY;
                    startY = clientY;
                    return;
                }
                // Once scrollTop <= 1, only engage dismiss when pulling downward deliberately
                const pullTriggerPx = modalScrollStartedAtTop ? 6 : 12;
                if (clientY <= scrollAnchorY + pullTriggerPx) {
                    if (clientY < scrollAnchorY) {
                        scrollAnchorY = clientY;
                        startY = clientY;
                    }
                    return;
                }
                // Seamless hand-off to pull-down-to-dismiss right from the current finger position!
                startY = clientY;
                startTime = performance.now();
            } else {
                if (Math.abs(rawDeltaY) < 8) return;
            }

            dragLockedVertical = true;
            activeDialog.classList.add('is-sheet-dragging');
            activeDialog.style.setProperty('transition', 'none', 'important');
            if (activeKind === 'swal') {
                activeDialog.style.setProperty('animation', 'none', 'important');
            }
            if (activeContent && activeContent !== activeDialog) {
                activeContent.style.setProperty('transition', 'none', 'important');
            }
        }
        if (isHorizontalScroll) return;

        const deltaY = clientY - startY;

        currentY = clientY;
        const maxExpandHeight = Math.round(window.innerHeight * 0.94);

        if (deltaY > 0) {
            if (e.cancelable) e.preventDefault();
            if (activeContent && activeContent !== activeDialog) {
                activeContent.style.removeProperty('height');
                activeContent.style.removeProperty('max-height');
            }
            activeDialog.style.setProperty('transform', `translate3d(0, ${deltaY}px, 0)`, 'important');
            if (activeBackdrop) {
                const progress = Math.min(1, deltaY / Math.max(240, baseHeight));
                setBackdropOpacity(activeBackdrop, 1 - progress * 0.65);
            }
        } else if (deltaY < 0) {
            if (e.cancelable) e.preventDefault();
            const pullUp = Math.abs(deltaY);
            if (isExpandable && activeContent && !wasExpanded && maxExpandHeight > baseHeight + 24) {
                const nextHeight = Math.min(maxExpandHeight, Math.round(baseHeight + pullUp));
                activeDialog.style.setProperty('transform', 'translate3d(0, 0, 0)', 'important');
                activeContent.style.setProperty('height', nextHeight + 'px', 'important');
                activeContent.style.setProperty('max-height', maxExpandHeight + 'px', 'important');
            } else {
                const damped = Math.min(28, pullUp * 0.16);
                activeDialog.style.setProperty('transform', `translate3d(0, -${damped}px, 0)`, 'important');
            }
        }
    }, { passive: false });

    const endModalDrag = () => {
        if (!isDraggingModal || !activeDialog || !activeModal) return;
        isDraggingModal = false;

        const deltaY = currentY - startY;
        const elapsed = Math.max(1, performance.now() - startTime);
        const velocity = deltaY / elapsed; // px/ms (+ down, - up)
        const modalToClose = activeModal;
        const dialogToReset = activeDialog;
        const contentToReset = activeContent;
        const backdropToReset = activeBackdrop;
        const customCloseBtn = activeCustomCloseBtn;
        const kind = activeKind;
        const hadLocked = dragLockedVertical;
        const expandedBefore = wasExpanded;
        const canExpand = isExpandable;

        activeModal = null;
        activeDialog = null;
        activeContent = null;
        activeBackdrop = null;
        activeScrollArea = null;
        activeScrollChain = [];
        activeCustomCloseBtn = null;
        activeKind = null;
        dragLockedVertical = false;

        if (!hadLocked) {
            clearInlineSheetStyles(dialogToReset, contentToReset);
            return;
        }

        // Case 1: Pull UP to expand sheet to 94dvh
        if (kind === 'bootstrap' && canExpand && !expandedBefore && (deltaY < -55 || velocity < -0.35)) {
            dialogToReset.classList.remove('is-sheet-dragging');
            dialogToReset.classList.add('is-sheet-expanded');
            dialogToReset.style.removeProperty('transform');
            dialogToReset.style.removeProperty('transition');
            if (contentToReset) {
                contentToReset.style.setProperty('transition', 'height 260ms cubic-bezier(0.05, 0.7, 0.1, 1)', 'important');
                contentToReset.style.removeProperty('height');
                contentToReset.style.removeProperty('max-height');
                setTimeout(() => {
                    if (contentToReset) contentToReset.style.removeProperty('transition');
                }, 280);
            }
            resetBackdropOpacity(backdropToReset, true);
            return;
        }

        // Case 2: Moderate pull DOWN while expanded -> collapse back to normal height first
        if (kind === 'bootstrap' && expandedBefore && deltaY > 55 && deltaY < 185 && velocity < 0.65) {
            dialogToReset.classList.remove('is-sheet-dragging', 'is-sheet-expanded');
            dialogToReset.style.setProperty('transition', 'transform 260ms cubic-bezier(0.05, 0.7, 0.1, 1)', 'important');
            dialogToReset.style.setProperty('transform', 'translate3d(0, 0, 0)', 'important');
            resetBackdropOpacity(backdropToReset, true);
            setTimeout(() => {
                clearInlineSheetStyles(dialogToReset, contentToReset);
            }, 270);
            return;
        }

        // Case 3: Pull DOWN past dismiss threshold or fast downward flick -> smooth dismiss
        const dismissThreshold = kind === 'swal' ? 72 : (expandedBefore ? 185 : 88);
        if (deltaY > dismissThreshold || velocity > 0.38) {
            dialogToReset.style.setProperty('transition', 'transform 210ms cubic-bezier(0.3, 0, 0.8, 0.15)', 'important');
            dialogToReset.style.setProperty('transform', 'translate3d(0, 105%, 0)', 'important');
            if (backdropToReset) {
                backdropToReset.style.setProperty('transition', 'opacity 190ms ease', 'important');
                backdropToReset.style.setProperty('opacity', '0', 'important');
            }

            if (kind === 'custom' && customCloseBtn) {
                setTimeout(() => {
                    customCloseBtn.click();
                    clearInlineSheetStyles(dialogToReset, contentToReset);
                }, 180);
            } else if (kind === 'swal' && typeof window.Swal !== 'undefined' && typeof window.Swal.close === 'function') {
                setTimeout(() => {
                    window.Swal.close();
                    clearInlineSheetStyles(dialogToReset, contentToReset);
                }, 170);
            } else if (kind === 'bootstrap' && window.bootstrap && window.bootstrap.Modal) {
                setTimeout(() => {
                    const inst = window.bootstrap.Modal.getOrCreateInstance(modalToClose);
                    if (inst) inst.hide();
                }, 150);
            }
            return;
        }

        // Case 4: Spring snap-back to rest position
        dialogToReset.classList.remove('is-sheet-dragging');
        dialogToReset.style.setProperty('transition', 'transform 260ms cubic-bezier(0.05, 0.7, 0.1, 1)', 'important');
        dialogToReset.style.setProperty('transform', 'translate3d(0, 0, 0)', 'important');
        if (contentToReset && contentToReset !== dialogToReset) {
            contentToReset.style.setProperty('transition', 'height 260ms cubic-bezier(0.05, 0.7, 0.1, 1)', 'important');
            contentToReset.style.removeProperty('height');
            contentToReset.style.removeProperty('max-height');
        }
        resetBackdropOpacity(backdropToReset, true);
        setTimeout(() => {
            clearInlineSheetStyles(dialogToReset, contentToReset);
        }, 280);
    };

    document.addEventListener('touchend', endModalDrag, { passive: true });
    document.addEventListener('touchcancel', endModalDrag, { passive: true });

    document.addEventListener('show.bs.modal', () => {
        // Ensure no stale opacity:0 from prior swipe-dismiss lingers on backdrop
        document.querySelectorAll('.modal-backdrop').forEach((bd) => {
            bd.style.removeProperty('opacity');
            bd.style.removeProperty('transition');
        });
    });

    document.addEventListener('hidden.bs.modal', (e) => {
        const dialog = e.target && e.target.querySelector ? e.target.querySelector('.modal-dialog') : null;
        const content = e.target && e.target.querySelector ? e.target.querySelector('.modal-content') : null;
        if (dialog) {
            dialog.classList.remove('is-sheet-expanded', 'is-sheet-dragging');
        }
        clearInlineSheetStyles(dialog, content);
        document.querySelectorAll('.modal-backdrop').forEach((bd) => {
            bd.style.removeProperty('opacity');
            bd.style.removeProperty('transition');
        });
    });
}

/* === ZERO-BLINK FLUID COLLAPSIBLE CARDS (SYNCS INNER MOTION WITH BOOTSTRAP HEIGHT) === */
function initFluidCollapsibleCards() {
    document.addEventListener('show.bs.collapse', (e) => {
        const target = e.target;
        if (!target || typeof target.closest !== 'function' || !target.closest('.m3-collapsible-card')) return;
        target.classList.remove('is-collapsing');
        target.classList.add('is-expanding-start');
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                target.classList.remove('is-expanding-start');
            });
        });
    });

    document.addEventListener('shown.bs.collapse', (e) => {
        const target = e.target;
        if (!target || typeof target.closest !== 'function' || !target.closest('.m3-collapsible-card')) return;
        target.classList.remove('is-expanding-start', 'is-collapsing');
    });

    document.addEventListener('hide.bs.collapse', (e) => {
        const target = e.target;
        if (!target || typeof target.closest !== 'function' || !target.closest('.m3-collapsible-card')) return;
        target.classList.remove('is-expanding-start');
        target.classList.add('is-collapsing');
    });

    document.addEventListener('hidden.bs.collapse', (e) => {
        const target = e.target;
        if (!target || typeof target.closest !== 'function' || !target.closest('.m3-collapsible-card')) return;
        target.classList.remove('is-expanding-start', 'is-collapsing');
    });
}

/* === FLUID BOOTSTRAP TAB SWITCH REVEAL (ZERO MID-ANIMATION CUTOFF OR DOUBLE-OPACITY) === */
function initFluidTabTransitions() {
    document.addEventListener('show.bs.tab', (e) => {
        const trigger = e.target;
        if (!trigger || typeof trigger.getAttribute !== 'function') return;
        const targetSel = trigger.getAttribute('data-bs-target') || trigger.getAttribute('href');
        if (!targetSel || !targetSel.startsWith('#')) return;
        const pane = document.querySelector(targetSel);
        if (!pane || pane.classList.contains('auth-tab-pane')) return;

        if (pane.__m3TabTimer) {
            clearTimeout(pane.__m3TabTimer);
            pane.__m3TabTimer = null;
        }

        pane.classList.remove('m3-tab-entering');
        void pane.offsetWidth;
        pane.classList.add('m3-tab-entering');

        const cleanup = (ev) => {
            if (ev && ev.target !== pane) return;
            pane.classList.remove('m3-tab-entering');
            if (pane.__m3TabTimer) {
                clearTimeout(pane.__m3TabTimer);
                pane.__m3TabTimer = null;
            }
        };
        pane.addEventListener('animationend', cleanup, { once: true });
        pane.__m3TabTimer = setTimeout(cleanup, 600);
    });
}

/* === FLUID M3 EXIT ANIMATION FOR ALL BOOTSTRAP DROPDOWNS (PROFILE, HAMBURGER MENUS, HUB POPOVER) === */
function initFluidDropdownExit() {
    const prefersReducedMotion = () =>
        document.documentElement.getAttribute('data-motion') === 'reduced' ||
        (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    const findMenu = (target) => {
        if (!target || typeof target.closest !== 'function') return null;
        const parent = target.parentElement;
        if (parent) {
            const direct = parent.querySelector(':scope > .dropdown-menu');
            if (direct) return direct;
        }
        const wrapper = target.closest('.dropdown, .btn-group, .dropup, .dropend, .dropstart');
        return wrapper ? wrapper.querySelector(':scope > .dropdown-menu') : null;
    };

    const cleanupClosing = (menu) => {
        if (!menu) return;
        if (menu.__m3DropCloseTimer) {
            clearTimeout(menu.__m3DropCloseTimer);
            menu.__m3DropCloseTimer = null;
        }
        if (menu.classList.contains('is-m3-closing')) {
            menu.classList.remove('is-m3-closing');
            if (menu.__m3DropSavedStyle !== undefined) {
                menu.style.cssText = menu.__m3DropSavedStyle;
                delete menu.__m3DropSavedStyle;
            }
        }
        delete menu.__m3DropRect;
    };

    document.addEventListener('show.bs.dropdown', (e) => {
        const menu = findMenu(e.target);
        if (menu) cleanupClosing(menu);
    });

    document.addEventListener('hide.bs.dropdown', (e) => {
        if (prefersReducedMotion()) return;
        const menu = findMenu(e.target);
        if (!menu || !menu.classList.contains('show')) return;
        const rect = menu.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;
        menu.__m3DropRect = rect;
    });

    document.addEventListener('hidden.bs.dropdown', (e) => {
        if (prefersReducedMotion()) return;
        const menu = findMenu(e.target);
        if (!menu || !menu.__m3DropRect || menu.classList.contains('show')) return;

        const rect = menu.__m3DropRect;
        delete menu.__m3DropRect;

        if (menu.__m3DropCloseTimer) {
            clearTimeout(menu.__m3DropCloseTimer);
        }

        // Preserve exact visual screen coordinates while playing M3 exit animation
        menu.__m3DropSavedStyle = menu.style.cssText;
        menu.style.position = 'fixed';
        menu.style.top = Math.round(rect.top) + 'px';
        menu.style.left = Math.round(rect.left) + 'px';
        menu.style.right = 'auto';
        menu.style.bottom = 'auto';
        menu.style.width = Math.round(rect.width) + 'px';
        menu.style.margin = '0';
        menu.style.transform = 'none';
        menu.classList.add('is-m3-closing');

        const done = () => cleanupClosing(menu);
        menu.addEventListener('animationend', done, { once: true });
        menu.__m3DropCloseTimer = setTimeout(done, 190);
    });
}

/* === PAGE LOADER (M3 SMART NON-BLOCKING TOP PROGRESS + DELAYED OVERLAY) === */
function initPageLoader() {
    const pageLoader = document.getElementById('pageLoader');
    let loaderDelayTimer = null;

    const hideLoader = () => {
        if (loaderDelayTimer) {
            clearTimeout(loaderDelayTimer);
            loaderDelayTimer = null;
        }
        if (pageLoader) {
            pageLoader.classList.add('fade-out');
        }
    };

    const scheduleLoaderOverlay = (delayMs = 650) => {
        if (loaderDelayTimer) clearTimeout(loaderDelayTimer);
        loaderDelayTimer = setTimeout(() => {
            if (pageLoader) {
                pageLoader.classList.remove('fade-out');
            }
        }, delayMs);
    };

    window.scheduleM3PageLoader = scheduleLoaderOverlay;
    window.hideM3PageLoader = hideLoader;

    // Hide loader immediately on DOMContentLoaded
    hideLoader();

    // Show delayed loader overlay on slow navigations (skip downloads, modals, tabs, soft pagination, and prevented clicks)
    document.querySelectorAll('a[href]:not([target="_blank"]):not([href^="#"]):not([href^="javascript"]):not([download]):not([data-bs-toggle]):not([data-guest-modal]):not([data-confirm]):not(.no-loader)').forEach(link => {
        link.addEventListener('click', (e) => {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            if (link.classList.contains('chat-contact-link') || link.classList.contains('chat-back-list-btn')) {
                return;
            }
            if (link.closest('[data-m3-island]') && (link.classList.contains('page-link') || link.closest('.pagination') || link.closest('nav[role="navigation"]'))) {
                return;
            }
            const href = link.getAttribute('href') || '';
            if (/(\/export|\/download|report-pdf|export-csv|export-pdf|export-unsold)/i.test(href)) {
                return;
            }
            setTimeout(() => {
                if (e.defaultPrevented) return;
                scheduleLoaderOverlay();
            }, 0);
        });
    });

    // Show loader on form submit (skip export/download, background-task, soft-form, or prevented forms)
    document.querySelectorAll('form:not(.no-loader):not([data-bg-task="true"]):not([data-m3-soft-form="true"])').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            if (form.dataset.bgTask === 'true' || form.dataset.m3SoftForm === 'true') return;
            const action = form.getAttribute('action') || '';
            if (/(\/export|\/download|report-pdf|export-csv|export-pdf)/i.test(action)) {
                return;
            }
            setTimeout(() => {
                if (e.defaultPrevented) return;
                scheduleLoaderOverlay();
            }, 0);
        });
    });

    // Cancel overlay before cross-document view transition snapshot & on page lifecycle events
    window.addEventListener('pageswap', hideLoader);
    window.addEventListener('pagereveal', hideLoader);
    window.addEventListener('pagehide', hideLoader);
    window.addEventListener('pageshow', () => {
        hideLoader();
    });
}

/* === CSRF Token for AJAX (Preserves Headers instances, arrays, and plain objects) === */
function initCsrfToken() {
    const token = document.querySelector('meta[name="csrf-token"]');
    if (!token) return;

    const originalFetch = window.fetch;
    if (originalFetch.__m3CsrfWrapped) return;

    const wrappedFetch = function(url, options) {
        if (typeof url === 'string' && !url.startsWith('http') && !url.startsWith('//')) {
            const nextOpts = options ? { ...options } : {};
            if (nextOpts.headers instanceof Headers) {
                const headersClone = new Headers(nextOpts.headers);
                if (!headersClone.has('X-CSRF-TOKEN')) {
                    headersClone.set('X-CSRF-TOKEN', token.content);
                }
                nextOpts.headers = headersClone;
            } else if (Array.isArray(nextOpts.headers)) {
                const hasCsrf = nextOpts.headers.some(([k]) => String(k).toLowerCase() === 'x-csrf-token');
                nextOpts.headers = hasCsrf ? nextOpts.headers : [...nextOpts.headers, ['X-CSRF-TOKEN', token.content]];
            } else {
                nextOpts.headers = {
                    'X-CSRF-TOKEN': token.content,
                    ...(nextOpts.headers || {}),
                };
            }
            return originalFetch.call(this, url, nextOpts);
        }
        return originalFetch.call(this, url, options);
    };
    wrappedFetch.__m3CsrfWrapped = true;
    window.fetch = wrappedFetch;
}

/* === SWEETALERT CONFIRM (M3 ALERT DIALOG SPECIFICATION — DELEGATED) === */
function initSweetAlertConfirms() {
    document.addEventListener('click', function(e) {
        const el = e.target && typeof e.target.closest === 'function' ? e.target.closest('[data-confirm]') : null;
        if (!el) return;

        e.preventDefault();
        const message = el.getAttribute('data-confirm');
        const title = el.getAttribute('data-confirm-title') || 'Konfirmasi Aksi';
        const isDestructive = el.getAttribute('data-confirm-destructive') === 'true';
        const confirmBtnText = el.getAttribute('data-confirm-btn') || 'Konfirmasi';
        Swal.fire({
            title: title,
            text: message,
            icon: isDestructive ? 'warning' : 'info',
            showCancelButton: true,
            confirmButtonText: confirmBtnText,
            cancelButtonText: 'Batal',
            reverseButtons: false,
            focusConfirm: false,
            allowOutsideClick: true,
            allowEscapeKey: true,
            customClass: {
                popup: 'm3-dialog-popup',
                title: 'm3-dialog-title',
                htmlContainer: 'm3-dialog-content',
                actions: 'm3-dialog-actions',
                confirmButton: isDestructive ? 'm3-dialog-btn-confirm m3-btn-destructive' : 'm3-dialog-btn-confirm',
                cancelButton: 'm3-dialog-btn-cancel'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const targetForm = el.tagName === 'FORM' ? el : el.closest('form');
                if (targetForm && targetForm.dataset.bgTask === 'true' && window.M3TaskHub && typeof window.M3TaskHub.submitForm === 'function') {
                    window.M3TaskHub.submitForm(targetForm);
                    return;
                }
                if (targetForm && targetForm.dataset.m3SoftForm === 'true' && window.M3TaskHub && typeof window.M3TaskHub.submitSoftForm === 'function') {
                    window.M3TaskHub.submitSoftForm(targetForm);
                    return;
                }
                if (typeof window.scheduleM3PageLoader === 'function') {
                    window.scheduleM3PageLoader(320);
                }
                if (typeof startTopLoadingBar === 'function') {
                    startTopLoadingBar();
                }
                if (targetForm) {
                    targetForm.submit();
                } else if (el.href) {
                    window.location.href = el.href;
                }
            }
        });
    });
}

/* === TELEGRAM WEBAPP AUTO-LOGIN (WITH RELOAD LOOP GUARD) === */
function initTelegramWebApp() {
    if (window.Telegram && window.Telegram.WebApp && window.Telegram.WebApp.initData) {
        const webapp = window.Telegram.WebApp;
        webapp.ready();
        webapp.expand();

        // If not authenticated, request login via AJAX (guarded against third-party cookie reload loops)
        if (!window.isAuthenticated) {
            const GUARD_KEY = 'tg_webapp_auth_guard';
            const now = Date.now();
            let guardState = { count: 0, ts: now };
            try {
                const raw = sessionStorage.getItem(GUARD_KEY);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (parsed && (now - Number(parsed.ts || 0)) < 60000) {
                        guardState = parsed;
                    }
                }
            } catch (e) {}

            if (guardState.count >= 2) {
                console.warn('Telegram WebApp auto-login reload loop prevented.');
                return;
            }

            guardState.count += 1;
            guardState.ts = now;
            try { sessionStorage.setItem(GUARD_KEY, JSON.stringify(guardState)); } catch (e) {}

            const pageLoader = document.getElementById('pageLoader');
            if (pageLoader) {
                pageLoader.classList.remove('fade-out');
            }

            const tokenMeta = document.querySelector('meta[name="csrf-token"]');
            const token = tokenMeta ? tokenMeta.content : '';

            fetch('/auth/telegram/webapp', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ init_data: webapp.initData })
            })
            .then(response => response.ok ? response.json() : response.json().catch(() => ({ success: false })))
            .then(data => {
                if (data && data.success) {
                    window.location.reload();
                } else {
                    console.error('Telegram WebApp login failed:', data && data.message);
                    if (pageLoader) pageLoader.classList.add('fade-out');

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Login',
                            text: (data && data.message) || 'Gagal masuk secara otomatis via Telegram.',
                            confirmButtonText: 'Tutup'
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Telegram WebApp login error:', error);
                if (pageLoader) pageLoader.classList.add('fade-out');
            });
        }
    }
}

/* === DEVICE FINGERPRINT & SECURITY COOKIE === */
function initDeviceSecurity() {
    try {
        // 1. Persistent Security Device ID
        let deviceId = localStorage.getItem('_sec_device_id');
        if (!deviceId) {
            deviceId = 'dev_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15) + Date.now().toString(36);
            localStorage.setItem('_sec_device_id', deviceId);
        }
        document.cookie = "_sec_device_id=" + encodeURIComponent(deviceId) + "; path=/; max-age=315360000; SameSite=Lax";

        // 2. Hardware / Canvas Fingerprint
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        let canvasHash = 'c0';
        if (ctx) {
            ctx.textBaseline = 'top';
            ctx.font = '14px Arial';
            ctx.fillStyle = '#f60';
            ctx.fillRect(125, 1, 62, 20);
            ctx.fillStyle = '#069';
            ctx.fillText('JualanSaya_Security_Fingerprint', 2, 15);
            const dataUrl = canvas.toDataURL();
            let hash = 0;
            for (let i = 0; i < dataUrl.length; i++) {
                hash = ((hash << 5) - hash) + dataUrl.charCodeAt(i);
                hash |= 0;
            }
            canvasHash = 'c' + Math.abs(hash).toString(36);
        }

        const screenInfo = `${window.screen.width}x${window.screen.height}x${window.screen.colorDepth}`;
        const timezone = new Date().getTimezoneOffset();
        const hardware = navigator.hardwareConcurrency || 1;
        const rawFpString = `${navigator.userAgent}|${screenInfo}|${timezone}|${hardware}|${canvasHash}`;

        let fpHash = 2166136261;
        for (let i = 0; i < rawFpString.length; i++) {
            fpHash ^= rawFpString.charCodeAt(i);
            fpHash += (fpHash << 1) + (fpHash << 4) + (fpHash << 7) + (fpHash << 8) + (fpHash << 24);
        }
        const deviceFp = 'fp_' + Math.abs(fpHash).toString(36) + '_' + canvasHash;

        document.cookie = "_sec_device_fp=" + encodeURIComponent(deviceFp) + "; path=/; max-age=315360000; SameSite=Lax";

        // Auto populate mutation form inputs only (never pollute GET search/filter query strings)
        document.querySelectorAll('form').forEach(form => {
            const method = (form.getAttribute('method') || 'GET').trim().toUpperCase();
            if (method === 'GET' && !form.hasAttribute('data-attach-device-fp')) {
                return;
            }
            let fpInput = form.querySelector('input[name="device_fingerprint"]');
            if (!fpInput) {
                fpInput = document.createElement('input');
                fpInput.type = 'hidden';
                fpInput.name = 'device_fingerprint';
                form.appendChild(fpInput);
            }
            fpInput.value = deviceFp;

            let devIdInput = form.querySelector('input[name="device_id"]');
            if (!devIdInput) {
                devIdInput = document.createElement('input');
                devIdInput.type = 'hidden';
                devIdInput.name = 'device_id';
                form.appendChild(devIdInput);
            }
            devIdInput.value = deviceId;
        });
    } catch (e) {
        console.warn('Device security initialization failed:', e);
    }
}

/* === DETAIL DATA AKUN POPUP NAVIGATOR (Prev / Next Without Closing Popup) === */
window.stockDetailSources = [];
window.currentStockDetailIndex = 0;

window.initStockDetailNavigation = function () {
    window.stockDetailSources = [];
    const items = document.querySelectorAll('.stock-detail-source-item');
    items.forEach((item) => {
        window.stockDetailSources.push({
            id: item.dataset.id,
            product: item.dataset.product || '-',
            html: item.innerHTML
        });
    });
};

window.openStockDetailModal = function (index) {
    if (!window.stockDetailSources || window.stockDetailSources.length === 0) {
        window.initStockDetailNavigation();
    }
    window.renderStockDetail(index);
};

window.renderStockDetail = function (index) {
    if (!window.stockDetailSources || window.stockDetailSources.length === 0) {
        window.initStockDetailNavigation();
    }
    const sources = window.stockDetailSources;
    if (!sources || sources.length === 0) return;

    let targetIdx = parseInt(index, 10);
    if (isNaN(targetIdx) || targetIdx < 0) targetIdx = 0;
    if (targetIdx >= sources.length) targetIdx = sources.length - 1;

    window.currentStockDetailIndex = targetIdx;
    const item = sources[targetIdx];

    const prodEl = document.getElementById('stockDetailProductName');
    const containerEl = document.getElementById('stockDetailViewerContainer');
    const badgeEl = document.getElementById('stockDetailCounterBadge');
    const prevBtn = document.getElementById('stockDetailPrevBtn');
    const nextBtn = document.getElementById('stockDetailNextBtn');

    if (prodEl) {
        prodEl.textContent = item.product;
    }

    if (containerEl) {
        containerEl.style.opacity = '0.35';
        setTimeout(() => {
            containerEl.innerHTML = item.html;
            containerEl.style.opacity = '1';
            if (window.TotpEngine && typeof window.TotpEngine.updateAllTotpElements === 'function') {
                window.TotpEngine.updateAllTotpElements();
            }
        }, 40);
    }

    if (badgeEl) {
        badgeEl.textContent = (targetIdx + 1) + ' / ' + sources.length;
    }

    if (prevBtn) {
        prevBtn.disabled = (targetIdx === 0);
    }
    if (nextBtn) {
        nextBtn.disabled = (targetIdx === sources.length - 1);
    }
};

window.navigateStockDetail = function (step) {
    window.renderStockDetail((window.currentStockDetailIndex || 0) + step);
};

function initStockDetailNavigator() {
    window.initStockDetailNavigation();

    const detailModalEl = document.getElementById('detailStockModal');
    if (!detailModalEl) return;

    let keyHandler = null;

    detailModalEl.addEventListener('show.bs.modal', function () {
        if (!keyHandler) {
            keyHandler = function (e) {
                if (['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) return;
                if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    window.navigateStockDetail(-1);
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    window.navigateStockDetail(1);
                }
            };
            document.addEventListener('keydown', keyHandler);
        }
    });

    detailModalEl.addEventListener('hidden.bs.modal', function () {
        if (keyHandler) {
            document.removeEventListener('keydown', keyHandler);
            keyHandler = null;
        }
    });

    // Delegated click on any detail trigger
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-stock-detail-index], .btn-view-stock-detail');
        if (btn) {
            const index = parseInt(btn.getAttribute('data-stock-detail-index'), 10);
            if (!isNaN(index)) {
                window.openStockDetailModal(index);
            }
        }
    });
}

/* =========================================================================
 * M3 Progressive Deferred Hydration Helper (Abort-Safe, Zero-Reload)
 * ========================================================================= */
window.M3Deferred = (function () {
    const controllers = new Map();

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function abort(key) {
        if (controllers.has(key)) {
            try { controllers.get(key).abort(); } catch (e) {}
            controllers.delete(key);
        }
    }

    async function fetchJson(key, url, options) {
        abort(key);
        const controller = new AbortController();
        controllers.set(key, controller);
        const opts = Object.assign({ method: 'GET', headers: {} }, options || {});
        opts.signal = controller.signal;
        opts.headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        }, opts.headers || {});

        if (opts.method && opts.method.toUpperCase() !== 'GET') {
            opts.headers['X-CSRF-TOKEN'] = getCsrfToken();
            if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(opts.body);
            }
        }

        try {
            const res = await fetch(url, opts);
            const data = await res.json().catch(() => ({}));
            return { ok: res.ok, status: res.status, data };
        } finally {
            if (controllers.get(key) === controller) {
                controllers.delete(key);
            }
        }
    }

    function flashUpdated(el) {
        if (!el) return;
        el.classList.remove('m3-value-updated');
        void el.offsetWidth;
        el.classList.add('m3-value-updated');
    }

    function swapIslandsFromHtml(html, islandNames) {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        let swapped = 0;
        (islandNames || []).forEach(function (name) {
            const incoming = doc.querySelector('[data-m3-island="' + name + '"]');
            const current = document.querySelector('[data-m3-island="' + name + '"]');
            if (incoming && current) {
                current.innerHTML = incoming.innerHTML;
                current.classList.remove('m3-deferred-fade-in');
                void current.offsetWidth;
                current.classList.add('m3-deferred-fade-in');
                swapped++;
            }
        });
        return swapped;
    }

    window.addEventListener('pagehide', function () {
        controllers.forEach(function (c) {
            try { c.abort(); } catch (e) {}
        });
        controllers.clear();
    });

    return {
        abort: abort,
        fetchJson: fetchJson,
        flashUpdated: flashUpdated,
        swapIslandsFromHtml: swapIslandsFromHtml,
    };
})();

/* =========================================================================
 * Global M3 Toast & Clipboard Helpers (Replaces legacy alert() / prompt())
 * ========================================================================= */
window.m3Notify = function (message, type, title) {
    const text = String(message || '').trim();
    if (!text) return;
    const tone = (type === 'danger' || type === 'error')
        ? 'error'
        : (type === 'warning' ? 'warning' : (type === 'success' ? 'success' : 'info'));

    if (window.M3TaskHub && typeof window.M3TaskHub.showToast === 'function') {
        window.M3TaskHub.showToast({
            type: tone,
            title: title || (tone === 'error' ? 'Terjadi Kesalahan' : (tone === 'warning' ? 'Perhatian' : (tone === 'success' ? 'Berhasil' : 'Informasi'))),
            message: text,
            duration: 3000,
        });
        return;
    }

    if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
        window.Swal.fire({
            toast: true,
            position: 'top-end',
            icon: tone,
            title: text,
            showConfirmButton: false,
            timer: 2600,
        });
    }
};

window.m3CopyText = function (text, successMsg) {
    const val = String(text || '');
    if (!val) return Promise.resolve(false);
    const done = () => {
        if (successMsg) window.m3Notify(successMsg, 'success');
        return true;
    };
    const fallback = () => {
        try {
            const ta = document.createElement('textarea');
            ta.value = val;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            const ok = document.execCommand('copy');
            ta.remove();
            if (ok) return done();
        } catch (e) {}
        window.m3Notify('Gagal menyalin otomatis. Silakan salin manual.', 'warning');
        return false;
    };

    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(val).then(done).catch(fallback);
    }
    return Promise.resolve(fallback());
};
