/*
 * M3 Expressive Background Task Hub, Unified Toast Morphing & Zero-Reload DOM Patcher
 * ===================================================================================
 * - Single uniform M3 Toast engine with in-place morphing (no duplicate toasts when fast tasks finish)
 * - Uniform .m3-notif-card rendering matching standard notifications (orders, chat, security, VPN)
 * - Soft Island DOM refresh (X-M3-Partial-Refresh: 1 + DOMParser) replacing full window.location.reload()
 */
(function () {
    'use strict';

    if (window.M3TaskHub && window.M3TaskHub.__initialized) {
        return;
    }

    const STORAGE_KEY = 'm3_task_hub_seen_v2';
    const LIVE_NOTIF_SEEN_KEY = 'm3_live_notif_seen_v1';
    const LIVE_PULSE_LOCK_KEY = 'm3_live_pulse_lock_v1';
    const POLL_INTERVAL_MS = 2500;
    const LIVE_PULSE_INTERVAL_MS = 5000;
    const MAX_TOASTS = 3;
    const MAX_FINISHED_IN_HUB = 2;

    const cfg = window.M3TaskHubConfig || {};
    const tabId = 'tab_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);
    const state = {
        serverTasks: [],
        optimisticTasks: [],
        activeToasts: new Map(), // toastKey -> { el, timer }
        pollTimer: null,
        livePulseTimer: null,
        isFetching: false,
        isPulsing: false,
        pulseStopped: false,
        pulseFailCount: 0,
        lastNotifFingerprint: '',
        lastTaskFinishedAt: 0,
        isRefreshingPage: false,
        pulseTimer: null,
        externalHandlers: {},
        toastStackEl: null,
        hadActiveTasks: false,
        seenStates: loadSeenStates(),
        seenNotifIds: loadSeenNotifIds(),
        bc: null,
    };

    function loadSeenNotifIds() {
        const set = new Set();
        try {
            const raw = localStorage.getItem(LIVE_NOTIF_SEEN_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    parsed.forEach((id) => {
                        if (id) set.add(String(id));
                    });
                }
            }
        } catch (e) {}
        if (Array.isArray(cfg.initialNotifIds)) {
            cfg.initialNotifIds.forEach((id) => {
                if (id) set.add(String(id));
            });
        }
        return set;
    }

    function saveSeenNotifIds() {
        try {
            const arr = Array.from(state.seenNotifIds).slice(-120);
            state.seenNotifIds = new Set(arr);
            localStorage.setItem(LIVE_NOTIF_SEEN_KEY, JSON.stringify(arr));
        } catch (e) {}
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return (meta && meta.content) ? meta.content : (cfg.csrfToken || '');
    }

    function loadSeenStates() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (!raw) return {};
            const parsed = JSON.parse(raw);
            return (parsed && typeof parsed === 'object') ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function saveSeenStates() {
        try {
            const keys = Object.keys(state.seenStates);
            if (keys.length > 60) {
                const trimmed = {};
                keys.slice(-40).forEach((k) => {
                    trimmed[k] = state.seenStates[k];
                });
                state.seenStates = trimmed;
            }
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state.seenStates));
        } catch (e) {
            // Ignore storage quota errors
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function isSamePagePath(url) {
        if (!url) return true;
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin && parsed.pathname === window.location.pathname;
        } catch (e) {
            return false;
        }
    }

    function ensureToastStack() {
        if (state.toastStackEl && document.body.contains(state.toastStackEl)) {
            return state.toastStackEl;
        }
        const stack = document.createElement('div');
        stack.id = 'm3TaskToastStack';
        stack.className = 'm3-task-toast-stack';
        stack.setAttribute('aria-live', 'polite');
        stack.setAttribute('aria-atomic', 'false');
        document.body.appendChild(stack);
        state.toastStackEl = stack;
        return stack;
    }

    function resolveToastVisuals(type, customIconClass) {
        let base;
        switch (type) {
            case 'running':
                base = { iconClass: 'fas fa-circle-notch fa-spin', iconTone: 'is-running', toastTone: 'is-running' };
                break;
            case 'success':
            case 'is-success':
                base = { iconClass: 'fas fa-check', iconTone: 'is-success', toastTone: 'is-success' };
                break;
            case 'warning':
            case 'is-warning':
                base = { iconClass: 'fas fa-triangle-exclamation', iconTone: 'is-warning', toastTone: 'is-warning' };
                break;
            case 'error':
            case 'is-error':
                base = { iconClass: 'fas fa-exclamation', iconTone: 'is-error', toastTone: 'is-error' };
                break;
            default:
                base = { iconClass: 'fas fa-info', iconTone: 'is-primary', toastTone: 'is-info' };
                break;
        }
        if (customIconClass && typeof customIconClass === 'string') {
            base.iconClass = customIconClass;
        }
        return base;
    }

    function buildToastInnerHtml(opts, visuals) {
        let actionHtml = '';
        if (opts.actionLabel) {
            if (opts.actionUrl && (!isSamePagePath(opts.actionUrl) || opts.forceActionLink)) {
                const onclickAttr = opts.notifId
                    ? ` onclick="if (typeof markSingleNotificationAsRead === 'function') markSingleNotificationAsRead('${escapeHtml(opts.notifId)}')"`
                    : '';
                actionHtml = `<div class="mt-2"><a href="${escapeHtml(opts.actionUrl)}"${onclickAttr} class="m3-task-action-btn is-primary">${escapeHtml(opts.actionLabel)}</a></div>`;
            } else if (typeof opts.onAction === 'function') {
                actionHtml = `<div class="mt-2"><button type="button" class="m3-task-action-btn is-primary" data-toast-action="1">${escapeHtml(opts.actionLabel)}</button></div>`;
            }
        }

        return `
            <div class="m3-notif-icon ${visuals.iconTone}">
                <i class="${visuals.iconClass}"></i>
            </div>
            <div class="m3-notif-body">
                <div class="m3-notif-title">${escapeHtml(opts.title || 'Informasi')}</div>
                ${opts.message ? `<div class="m3-notif-msg">${escapeHtml(opts.message)}</div>` : ''}
                ${actionHtml}
            </div>
            <button type="button" class="m3-task-toast-close" aria-label="Tutup">
                <i class="fas fa-times" style="font-size: 0.74rem;"></i>
            </button>
        `;
    }

    function dismissToastEntry(key, toastEl) {
        if (key && state.activeToasts.has(key)) {
            const entry = state.activeToasts.get(key);
            if (entry && entry.timer) clearTimeout(entry.timer);
            state.activeToasts.delete(key);
        }
        if (!toastEl || !toastEl.parentElement) return;
        toastEl.classList.remove('is-visible');
        toastEl.classList.add('is-leaving');
        setTimeout(() => toastEl.remove(), 210);
    }

    function bindToastButtons(toastEl, key, opts) {
        const closeBtn = toastEl.querySelector('.m3-task-toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => dismissToastEntry(key, toastEl));
        }
        const actionBtn = toastEl.querySelector('[data-toast-action="1"]');
        if (actionBtn && typeof opts.onAction === 'function') {
            actionBtn.addEventListener('click', () => {
                dismissToastEntry(key, toastEl);
                opts.onAction();
            });
        }
    }

    function scheduleToastAutoDismiss(key, toastEl, duration) {
        if (!duration || duration <= 0) return null;
        return setTimeout(() => dismissToastEntry(key, toastEl), duration);
    }

    function rekeyToast(oldKey, newKey) {
        if (!oldKey || !newKey || oldKey === newKey) return;
        const entry = state.activeToasts.get(oldKey);
        if (!entry) return;
        state.activeToasts.delete(oldKey);
        state.activeToasts.set(newKey, entry);
        if (entry.el) {
            entry.el.dataset.toastKey = newKey;
        }
    }

    function updateToast(key, options) {
        if (!key || !state.activeToasts.has(key)) return null;
        const entry = state.activeToasts.get(key);
        if (!entry || !entry.el || !document.body.contains(entry.el)) {
            state.activeToasts.delete(key);
            return null;
        }

        const opts = options || {};
        const type = opts.type || opts.tone || 'info';
        const visuals = resolveToastVisuals(type, opts.iconClass);
        const duration = typeof opts.duration === 'number'
            ? opts.duration
            : (type === 'error' || type === 'is-error' ? 5200 : (type === 'running' ? 4200 : 3200));

        if (entry.timer) {
            clearTimeout(entry.timer);
            entry.timer = null;
        }

        const el = entry.el;
        el.className = `m3-task-toast ${visuals.toastTone} is-visible`;
        el.innerHTML = buildToastInnerHtml(opts, visuals);
        bindToastButtons(el, key, opts);

        // Subtle morph pulse so user notices the status transition in-place
        void el.offsetWidth;
        el.classList.add('is-morphed');
        setTimeout(() => el.classList.remove('is-morphed'), 280);

        entry.timer = scheduleToastAutoDismiss(key, el, duration);
        entry.opts = opts;
        return el;
    }

    function showToast(options) {
        const opts = options || {};
        const key = opts.key || opts.toastKey || '';

        // In-place morphing: if a toast with the same task key is still visible, update it instead of stacking a 2nd toast!
        if (key && state.activeToasts.has(key)) {
            const morphed = updateToast(key, opts);
            if (morphed) return morphed;
        }

        const type = opts.type || opts.tone || 'info';
        const visuals = resolveToastVisuals(type, opts.iconClass);
        const duration = typeof opts.duration === 'number'
            ? opts.duration
            : (type === 'error' || type === 'is-error' ? 5200 : (type === 'running' ? 4200 : 3800));

        const stack = ensureToastStack();
        while (stack.children.length >= MAX_TOASTS) {
            const oldest = stack.firstElementChild;
            const oldestKey = oldest?.dataset?.toastKey || '';
            dismissToastEntry(oldestKey, oldest);
            if (oldest && oldest.parentElement) oldest.remove();
        }

        const toastEl = document.createElement('div');
        // Attach .is-visible right at mount so CSS @keyframes m3ToastEnter plays cleanly with zero paint-batching skips
        toastEl.className = `m3-task-toast ${visuals.toastTone} is-visible`;
        toastEl.setAttribute('role', 'status');
        if (key) {
            toastEl.dataset.toastKey = key;
        }
        toastEl.innerHTML = buildToastInnerHtml(opts, visuals);
        bindToastButtons(toastEl, key, opts);

        stack.appendChild(toastEl);

        const timer = scheduleToastAutoDismiss(key, toastEl, duration);
        if (key) {
            state.activeToasts.set(key, { el: toastEl, timer: timer, opts: opts });
        }

        return toastEl;
    }

    function openHub() {
        const isMobile = window.matchMedia('(max-width: 767.98px)').matches;
        if (isMobile) {
            const modalEl = document.getElementById('m3MobileNotifHubModal');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                return true;
            }
        }
        const desktopToggle = document.getElementById('m3DesktopNotifHubBtn');
        if (desktopToggle && window.bootstrap && window.bootstrap.Dropdown) {
            const dd = window.bootstrap.Dropdown.getOrCreateInstance(desktopToggle);
            dd.show();
            return true;
        }
        return false;
    }

    function getAllTasks() {
        return [...state.optimisticTasks, ...state.serverTasks];
    }

    function getVisibleHubTasks() {
        const all = getAllTasks();
        const active = [];
        const finished = [];
        all.forEach((t) => {
            if (t.status === 'running' || t.status === 'pending') {
                active.push(t);
            } else {
                finished.push(t);
            }
        });
        return [...active, ...finished.slice(0, MAX_FINISHED_IN_HUB)];
    }

    function getActiveCount() {
        return getAllTasks().filter((t) => t.status === 'running' || t.status === 'pending').length;
    }

    function triggerCompletePulse() {
        const buttons = document.querySelectorAll('[data-m3-notif-hub-btn]');
        buttons.forEach((btn) => {
            btn.classList.remove('is-complete-pulse');
            void btn.offsetWidth;
            btn.classList.add('is-complete-pulse');
        });
        if (state.pulseTimer) clearTimeout(state.pulseTimer);
        state.pulseTimer = setTimeout(() => {
            document.querySelectorAll('[data-m3-notif-hub-btn]').forEach((btn) => {
                btn.classList.remove('is-complete-pulse');
            });
        }, 1400);
    }

    function updateBellIndicators() {
        const activeCount = getActiveCount();
        const buttons = document.querySelectorAll('[data-m3-notif-hub-btn]');
        buttons.forEach((btn) => {
            btn.classList.toggle('has-active-tasks', activeCount > 0);
            btn.setAttribute(
                'aria-label',
                activeCount > 0
                    ? `Notifikasi (${activeCount} proses sedang berjalan)`
                    : 'Notifikasi'
            );
        });
        if (state.hadActiveTasks && activeCount === 0) {
            triggerCompletePulse();
        }
        state.hadActiveTasks = activeCount > 0;
    }

    function formatElapsed(sec) {
        const s = Math.max(0, Number(sec || 0));
        if (s < 60) return `${s} dtk`;
        const m = Math.floor(s / 60);
        const rem = s % 60;
        return `${m} mnt ${rem} dtk`;
    }

    function renderTaskCardHtml(task) {
        const status = task.status || 'running';
        const isActive = status === 'running' || status === 'pending';
        const isCompleted = status === 'completed';
        const isFailed = status === 'failed';

        const stateClass = isActive ? 'is-running' : (isCompleted ? 'is-completed' : 'is-failed');
        const iconClass = isActive
            ? 'fas fa-circle-notch fa-spin'
            : (isCompleted ? 'fas fa-check' : 'fas fa-exclamation');

        const progressNum = Number(task.progress ?? 0);
        const isIndeterminate = isActive && (progressNum <= 0 || progressNum >= 100);
        const progressWidth = Math.min(98, Math.max(6, progressNum));
        const metaText = isActive
            ? `${isIndeterminate ? 'Memproses' : `${progressNum}%`} · ${formatElapsed(task.elapsed_seconds)}`
            : (isCompleted ? 'Selesai' : 'Gagal');

        const actions = [];
        if (task.type === 'panel_remote_update' || task.type === 'vps_ops_task') {
            actions.push(
                `<button type="button" class="m3-task-action-btn is-primary" data-m3-task-open="${escapeHtml(task.id)}">` +
                `<i class="fas fa-terminal"></i><span>Buka Log</span></button>`
            );
        } else if (task.action_url && (isCompleted || isFailed) && !isSamePagePath(task.action_url)) {
            actions.push(
                `<a href="${escapeHtml(task.action_url)}" class="m3-task-action-btn is-primary">` +
                `<i class="fas fa-arrow-up-right-from-square"></i><span>${escapeHtml(task.action_label || 'Lihat')}</span></a>`
            );
        }

        const dismissBtnHtml = (!isActive && !task._optimistic)
            ? `<button type="button" class="m3-notif-icon-btn" title="Hapus dari daftar" aria-label="Tutup" data-m3-task-dismiss="${escapeHtml(task.id)}"><i class="fas fa-times"></i></button>`
            : '';

        const progressBarHtml = isActive
            ? `<div class="m3-task-progress-track"><div class="m3-task-progress-bar ${isIndeterminate ? 'is-indeterminate' : ''}" style="${isIndeterminate ? '' : `width: ${progressWidth}%;`}"></div></div>`
            : '';

        return `
            <div class="m3-notif-card ${stateClass}" data-task-id="${escapeHtml(task.id)}">
                <div class="m3-notif-icon ${stateClass}">
                    <i class="${iconClass}"></i>
                </div>
                <div class="m3-notif-body">
                    <div class="m3-notif-top">
                        <div class="m3-notif-title">${escapeHtml(task.title)}</div>
                        ${dismissBtnHtml}
                    </div>
                    ${task.message ? `<div class="m3-notif-msg">${escapeHtml(task.message)}</div>` : ''}
                    ${progressBarHtml}
                    <div class="m3-notif-meta">
                        <span><i class="far ${isActive ? 'fa-clock' : (isCompleted ? 'fa-check-circle' : 'fa-times-circle')} me-1"></i>${escapeHtml(metaText)}</span>
                    </div>
                    ${actions.length > 0 ? `<div class="d-flex flex-wrap align-items-center gap-1.5 mt-2">${actions.join('')}</div>` : ''}
                </div>
            </div>
        `;
    }

    function renderHubSections() {
        const visibleTasks = getVisibleHubTasks();
        const activeCount = getActiveCount();
        const hasFinished = state.serverTasks.some((t) => t.status === 'completed' || t.status === 'failed');

        const containers = [
            document.getElementById('m3DesktopTasksSection'),
            document.getElementById('m3MobileTasksSection'),
        ].filter(Boolean);

        containers.forEach((sectionEl) => {
            const scrollParent = sectionEl.closest('.m3-notif-hub-scroll');
            if (scrollParent) {
                scrollParent.classList.toggle('has-tasks', visibleTasks.length > 0);
            }

            if (visibleTasks.length === 0) {
                sectionEl.classList.add('d-none');
                sectionEl.innerHTML = '';
                return;
            }

            sectionEl.classList.remove('d-none');
            const headerLabel = activeCount > 0 ? 'Proses Berjalan' : 'Aktivitas Terakhir';
            const badgeHtml = activeCount > 0
                ? `<span class="m3-task-count-pill">${activeCount}</span>`
                : '';
            const clearHtml = hasFinished
                ? `<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 0.72rem; color: var(--primary);" data-m3-task-clear-completed="1">Bersihkan</button>`
                : '';

            sectionEl.innerHTML = `
                <div class="m3-notif-group-header">
                    <div class="m3-notif-group-title">
                        <i class="fas ${activeCount > 0 ? 'fa-spinner fa-spin text-primary' : 'fa-list-check text-primary'}"></i>
                        <span>${headerLabel}</span>
                        ${badgeHtml}
                    </div>
                    ${clearHtml}
                </div>
                <div class="m3-notif-list-stack">
                    ${visibleTasks.map(renderTaskCardHtml).join('')}
                </div>
            `;
        });

        updateBellIndicators();
    }

    function schedulePollingIfNeeded() {
        const activeCount = getActiveCount();
        if (activeCount > 0 && !state.pollTimer) {
            state.pollTimer = setInterval(() => {
                if (document.hidden) return;
                syncNow();
            }, POLL_INTERVAL_MS);
        } else if (activeCount === 0 && state.pollTimer) {
            clearInterval(state.pollTimer);
            state.pollTimer = null;
        }
    }

    function reconcileServerTasks(tasks) {
        const list = Array.isArray(tasks) ? tasks : [];
        let seenChanged = false;
        let newlyCompletedOnSamePage = false;

        list.forEach((task) => {
            const prevStatus = state.seenStates[task.id];
            if (prevStatus && (prevStatus === 'running' || prevStatus === 'pending')) {
                if (task.status === 'completed') {
                    state.lastTaskFinishedAt = Date.now();
                    // Morph existing toast if still visible, or pop 1 clean completion toast if long-running toast already disappeared
                    showToast({
                        key: task.id,
                        type: 'success',
                        title: task.title || 'Proses Selesai',
                        message: task.message || 'Tugas selesai diproses.',
                        actionLabel: (task.action_url && !isSamePagePath(task.action_url))
                            ? (task.action_label || 'Lihat')
                            : '',
                        actionUrl: task.action_url || '',
                    });
                    if (!task.action_url || isSamePagePath(task.action_url)) {
                        newlyCompletedOnSamePage = true;
                    }
                } else if (task.status === 'failed') {
                    showToast({
                        key: task.id,
                        type: 'error',
                        title: task.title || 'Proses Gagal',
                        message: task.message || 'Terjadi kesalahan saat memproses tugas.',
                    });
                }
            }
            if (state.seenStates[task.id] !== task.status) {
                state.seenStates[task.id] = task.status;
                seenChanged = true;
            }
        });

        if (seenChanged) {
            saveSeenStates();
        }

        state.serverTasks = list;
        renderHubSections();
        schedulePollingIfNeeded();

        if (newlyCompletedOnSamePage) {
            refreshPageRegions();
        }
    }

    async function syncNow() {
        if (!cfg.activeUrl || state.isFetching) return null;
        state.isFetching = true;
        try {
            const res = await fetch(cfg.activeUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!res.ok) return null;
            const data = await res.json();
            reconcileServerTasks(data.tasks || []);
            return data;
        } catch (e) {
            return null;
        } finally {
            state.isFetching = false;
        }
    }

    async function dismissTask(publicId) {
        if (!publicId || !cfg.dismissUrlTemplate) return;
        const url = cfg.dismissUrlTemplate.replace('__ID__', encodeURIComponent(publicId));
        state.serverTasks = state.serverTasks.filter((t) => t.id !== publicId);
        renderHubSections();
        try {
            await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
        } catch (e) {
            // Best-effort dismiss
        }
    }

    async function dismissCompleted() {
        if (!cfg.dismissCompletedUrl) return;
        state.serverTasks = state.serverTasks.filter((t) => t.status === 'running' || t.status === 'pending');
        renderHubSections();
        try {
            await fetch(cfg.dismissCompletedUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
        } catch (e) {
            // Best-effort clear
        }
    }

    function triggerBadgePop(el) {
        if (!el) return;
        el.classList.remove('m3-badge-pop');
        void el.offsetWidth;
        el.classList.add('m3-badge-pop');
    }

    function updateLiveBellBadges(count) {
        const safeCount = Math.max(0, Number(count) || 0);
        document.querySelectorAll('[data-notif-bell-badge]').forEach((badgeEl) => {
            const prevCount = badgeEl.classList.contains('d-none')
                ? 0
                : (parseInt((badgeEl.textContent || '').replace(/\D+/g, ''), 10) || 0);

            if (safeCount > 0) {
                badgeEl.classList.remove('d-none');
                badgeEl.removeAttribute('hidden');
                badgeEl.textContent = badgeEl.hasAttribute('data-notif-badge-label')
                    ? `${safeCount} Baru`
                    : (safeCount > 99 ? '99+' : String(safeCount));
                if (safeCount > prevCount) {
                    triggerBadgePop(badgeEl);
                }
            } else {
                badgeEl.classList.add('d-none');
                badgeEl.setAttribute('hidden', '');
            }
        });

        document.querySelectorAll('[data-m3-mark-all-btn]').forEach((btn) => {
            btn.classList.toggle('d-none', safeCount <= 0);
        });
        const markAllPageBtn = document.getElementById('btnMarkAllNotifsPage');
        if (markAllPageBtn) {
            markAllPageBtn.classList.toggle('d-none', safeCount <= 0);
        }
    }

    function updateNavBadges(badges) {
        if (!badges || typeof badges !== 'object') return;
        Object.keys(badges).forEach((key) => {
            const nextVal = Math.max(0, Number(badges[key]) || 0);
            document.querySelectorAll(`[data-m3-nav-badge="${CSS.escape(key)}"]`).forEach((el) => {
                const prevVal = el.classList.contains('d-none')
                    ? 0
                    : (parseInt((el.textContent || '').replace(/\D+/g, ''), 10) || 0);
                const cap = parseInt(el.getAttribute('data-m3-badge-cap') || '0', 10);

                if (nextVal > 0) {
                    el.classList.remove('d-none');
                    el.removeAttribute('hidden');
                    el.textContent = (cap > 0 && nextVal > cap) ? `${cap}+` : String(nextVal);
                    if (nextVal > prevVal) {
                        triggerBadgePop(el);
                    }
                } else {
                    el.classList.add('d-none');
                    el.setAttribute('hidden', '');
                    el.textContent = '0';
                }
            });
        });
    }

    function renderLiveNotifCardHtml(n) {
        const idEsc = escapeHtml(n.id);
        const urlEsc = escapeHtml(n.url || '#');
        const toneEsc = escapeHtml(n.tone || 'is-primary');
        const iconEsc = escapeHtml(n.icon || 'fas fa-bell');
        const titleEsc = escapeHtml(n.title || 'Notifikasi');
        const msgEsc = escapeHtml(n.message || '');
        const timeHumanEsc = escapeHtml(n.time_human || '');
        const timeFullEsc = escapeHtml(n.time_full || '');

        let ipBtnHtml = '';
        if (n.type === 'login_gagal' && n.ip_address) {
            const ipEsc = escapeHtml(n.ip_address);
            ipBtnHtml = `
                <div class="mt-2" onclick="event.stopPropagation(); event.preventDefault();">
                    <button type="button"
                            class="btn btn-sm btn-danger rounded-pill px-2.5 py-0.5 fw-semibold"
                            style="font-size: 0.7rem;"
                            onclick="blockLoginIpInPlace(event, '${ipEsc}')">
                        <i class="fas fa-ban me-1"></i>Bukan Saya (Blokir IP)
                    </button>
                </div>
            `;
        }

        return `
            <div class="m3-notif-card is-unread"
                 data-notif-item
                 data-notif-id="${idEsc}"
                 data-notif-context="hub">
                <a href="${urlEsc}"
                   class="m3-notif-card-link"
                   onclick="if (typeof markSingleNotificationAsRead === 'function') markSingleNotificationAsRead('${idEsc}')">
                    <div class="m3-notif-icon ${toneEsc}">
                        <i class="${iconEsc}"></i>
                    </div>
                    <div class="m3-notif-body">
                        <div class="m3-notif-top">
                            <div class="m3-notif-title">${titleEsc}</div>
                        </div>
                        ${msgEsc ? `<div class="m3-notif-msg">${msgEsc}</div>` : ''}
                        ${ipBtnHtml}
                        <div class="m3-notif-meta" title="${timeFullEsc}">
                            <span><i class="far fa-clock me-1"></i>${timeHumanEsc}</span>
                        </div>
                    </div>
                </a>
                <button type="button"
                        class="m3-notif-icon-btn"
                        data-notif-mark-btn
                        title="Tandai dibaca"
                        aria-label="Tandai dibaca"
                        onclick="if (typeof markSingleNotificationInPlace === 'function') markSingleNotificationInPlace(event, '${idEsc}')">
                    <i class="fas fa-check"></i>
                </button>
            </div>
        `;
    }

    function renderLiveNotifFeeds(notifications) {
        const list = Array.isArray(notifications) ? notifications : [];
        const fingerprint = list.map((n) => `${n.id}:${n.time_human || ''}`).join('|');
        if (fingerprint === state.lastNotifFingerprint && state.lastNotifFingerprint !== '') {
            return;
        }
        state.lastNotifFingerprint = fingerprint;

        const html = list.length > 0
            ? `
                <div class="m3-notif-group-header">
                    <div class="m3-notif-group-title">
                        <i class="fas fa-inbox text-primary"></i>
                        <span>Notifikasi Terbaru</span>
                    </div>
                </div>
                <div class="m3-notif-list-stack">
                    ${list.map(renderLiveNotifCardHtml).join('')}
                </div>
            `
            : `
                <div class="m3-notif-empty">
                    <div class="m3-notif-icon is-success mb-2">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="m3-notif-empty-title fw-semibold" style="font-size: 0.86rem; color: var(--on-surface);">Semua bersih!</div>
                    <small style="font-size: 0.76rem; color: var(--on-surface-variant);">Tidak ada notifikasi baru saat ini.</small>
                </div>
            `;

        document.querySelectorAll('[data-m3-notif-feed]').forEach((feedEl) => {
            feedEl.innerHTML = html;
        });
    }

    function shouldSuppressLiveNotifToast(n) {
        if (!n) return true;

        // Suppress chat toast if user is actively reading that exact conversation
        if (n.type === 'pesan_baru' && cfg.chatPagePath && window.location.pathname === cfg.chatPagePath) {
            const params = new URLSearchParams(window.location.search);
            const activeContact = parseInt(params.get('contact_id') || '0', 10);
            if (n.contact_id && activeContact > 0 && activeContact === Number(n.contact_id)) {
                return true;
            }
        }

        // Avoid duplicate toast immediately after user's own VPN background task finished
        if (Date.now() - state.lastTaskFinishedAt < 5000 && String(n.type || '').startsWith('vpn_')) {
            return true;
        }

        return false;
    }

    function applyLivePulsePayload(data, options) {
        if (!data || typeof data !== 'object') return;
        const opts = options || {};

        updateLiveBellBadges(data.unread_count);
        updateNavBadges(data.badges);
        renderLiveNotifFeeds(data.notifications);

        const incoming = Array.isArray(data.notifications) ? data.notifications : [];
        const newlyArrived = [];
        let seenUpdated = false;

        incoming.forEach((n) => {
            if (!n || !n.id) return;
            const idStr = String(n.id);
            if (!state.seenNotifIds.has(idStr)) {
                state.seenNotifIds.add(idStr);
                seenUpdated = true;
                newlyArrived.push(n);
            }
        });

        if (seenUpdated) {
            saveSeenNotifIds();
        }

        if (newlyArrived.length > 0) {
            // Show toast only on the tab that is visible & won the broadcast (prevents multi-tab spam)
            if (!document.hidden && !opts.fromBroadcast) {
                const toShow = newlyArrived.slice(0, 2);
                toShow.forEach((n) => {
                    if (shouldSuppressLiveNotifToast(n)) return;
                    showToast({
                        key: 'notif_' + n.id,
                        type: n.tone || 'info',
                        iconClass: n.icon || 'fas fa-bell',
                        title: n.title || 'Notifikasi Baru',
                        message: n.message || '',
                        actionLabel: (n.url && n.url !== '#') ? 'Buka' : '',
                        actionUrl: (n.url && n.url !== '#') ? n.url : '',
                        forceActionLink: true,
                        notifId: n.id,
                        duration: 5200,
                    });
                });
            }

            // If user is currently viewing /notifications page, refresh list silently
            if (cfg.notificationsPagePath && window.location.pathname === cfg.notificationsPagePath) {
                refreshPageRegions();
            }
        }
    }

    function claimLivePulseLease() {
        try {
            const now = Date.now();
            const raw = localStorage.getItem(LIVE_PULSE_LOCK_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.owner && parsed.owner !== tabId && (now - Number(parsed.ts || 0)) < (LIVE_PULSE_INTERVAL_MS - 600)) {
                    return false;
                }
            }
            localStorage.setItem(LIVE_PULSE_LOCK_KEY, JSON.stringify({ owner: tabId, ts: now }));
            return true;
        } catch (e) {
            return true;
        }
    }

    async function pollLivePulse(force) {
        if (!cfg.livePulseUrl || state.pulseStopped || state.isPulsing) return null;
        if (!force && document.hidden) return null;
        if (!force && !claimLivePulseLease()) return null;

        state.isPulsing = true;
        try {
            const res = await fetch(cfg.livePulseUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (res.status === 401 || res.status === 419) {
                state.pulseStopped = true;
                if (state.livePulseTimer) {
                    clearInterval(state.livePulseTimer);
                    state.livePulseTimer = null;
                }
                return null;
            }
            if (!res.ok) {
                state.pulseFailCount++;
                return null;
            }
            state.pulseFailCount = 0;
            const data = await res.json();
            applyLivePulsePayload(data, { fromBroadcast: false });

            if (state.bc) {
                try {
                    state.bc.postMessage({ type: 'live_pulse', sender: tabId, payload: data });
                } catch (e) {}
            }
            return data;
        } catch (e) {
            state.pulseFailCount++;
            return null;
        } finally {
            state.isPulsing = false;
        }
    }

    function startLiveNotificationPulse() {
        if (!cfg.livePulseUrl || state.livePulseTimer) return;

        // Seed seenNotifIds on boot so pre-existing unread notifications never pop old toasts
        saveSeenNotifIds();

        if (typeof window.BroadcastChannel === 'function') {
            try {
                state.bc = new BroadcastChannel('m3_live_notif_pulse');
                state.bc.onmessage = function (ev) {
                    const msg = ev && ev.data;
                    if (!msg || msg.sender === tabId) return;
                    if (msg.type === 'live_pulse' && msg.payload) {
                        applyLivePulsePayload(msg.payload, { fromBroadcast: true });
                    }
                };
            } catch (e) {
                state.bc = null;
            }
        }

        state.livePulseTimer = setInterval(() => {
            if (document.hidden || state.pulseStopped) return;
            if (state.pulseFailCount >= 4) {
                // Exponential backoff: skip cycles after consecutive network glitches
                if (state.pulseFailCount % 3 !== 0) {
                    state.pulseFailCount++;
                    return;
                }
            }
            pollLivePulse(false);
        }, LIVE_PULSE_INTERVAL_MS);

        // Quick initial sync shortly after page settle so cross-tab badges catch up cleanly
        setTimeout(() => {
            if (!document.hidden && !state.pulseStopped) {
                pollLivePulse(false);
            }
        }, 2500);
    }

    /**
     * Patch [data-m3-island], notification feeds, badges, cart count, and wallet balance from a parsed Document.
     */
    function patchDocument(doc, options) {
        if (!doc) return 0;
        const opts = options || {};
        const onlyIsland = opts.onlyIslandName || '';
        let patchedIslands = 0;

        document.querySelectorAll('[data-m3-island]').forEach((currentEl) => {
            const name = currentEl.getAttribute('data-m3-island');
            if (!name) return;
            if (onlyIsland && name !== onlyIsland) return;
            const freshEl = doc.querySelector(`[data-m3-island="${CSS.escape(name)}"]`);
            if (!freshEl) return;

            if (window.bootstrap && window.bootstrap.Dropdown) {
                currentEl.querySelectorAll('[data-bs-toggle="dropdown"]').forEach((toggle) => {
                    try {
                        const inst = window.bootstrap.Dropdown.getInstance(toggle);
                        if (inst) {
                            inst.hide();
                            inst.dispose();
                        }
                    } catch (e) {}
                });
            }

            // Clean up any non-active per-row modals previously hoisted to document.body to avoid duplicate IDs
            freshEl.querySelectorAll('.modal[id]').forEach((freshModal) => {
                const modalId = freshModal.getAttribute('id');
                if (!modalId) return;
                const existing = document.getElementById(modalId);
                if (existing && !currentEl.contains(existing) && !existing.classList.contains('show')) {
                    try {
                        if (window.bootstrap && window.bootstrap.Modal) {
                            const inst = window.bootstrap.Modal.getInstance(existing);
                            if (inst) inst.dispose();
                        }
                    } catch (e) {}
                    existing.remove();
                }
            });

            currentEl.innerHTML = freshEl.innerHTML;
            patchedIslands++;
            document.dispatchEvent(new CustomEvent('m3:island-updated', {
                detail: { name: name, element: currentEl },
            }));
        });

        if (patchedIslands > 0 && typeof window.initStockDetailNavigation === 'function' && document.querySelector('.stock-detail-source-item')) {
            window.initStockDetailNavigation();
        }

        // Patch notification feeds (Desktop & Mobile Hub) & bell badges seamlessly
        document.querySelectorAll('[data-m3-notif-feed]').forEach((feedEl) => {
            const feedKey = feedEl.getAttribute('data-m3-notif-feed');
            const freshFeed = doc.querySelector(`[data-m3-notif-feed="${CSS.escape(feedKey)}"]`);
            if (freshFeed) {
                feedEl.innerHTML = freshFeed.innerHTML;
            }
        });

        const freshBadges = doc.querySelectorAll('[data-notif-bell-badge]');
        if (freshBadges.length > 0) {
            const hasFreshUnread = !freshBadges[0].classList.contains('d-none');
            const freshCount = hasFreshUnread
                ? (parseInt((freshBadges[0].textContent || '').replace(/\D+/g, ''), 10) || 0)
                : 0;
            updateLiveBellBadges(freshCount);
        }

        // Patch sidebar & mobile bottom-nav live badges
        doc.querySelectorAll('[data-m3-nav-badge]').forEach((freshNavBadge) => {
            const key = freshNavBadge.getAttribute('data-m3-nav-badge');
            if (!key) return;
            const isHidden = freshNavBadge.classList.contains('d-none') || freshNavBadge.hasAttribute('hidden');
            const text = (freshNavBadge.textContent || '').trim();
            document.querySelectorAll(`[data-m3-nav-badge="${CSS.escape(key)}"]`).forEach((curBadge) => {
                if (isHidden) {
                    curBadge.classList.add('d-none');
                    curBadge.setAttribute('hidden', '');
                } else {
                    curBadge.classList.remove('d-none');
                    curBadge.removeAttribute('hidden');
                    curBadge.textContent = text;
                }
            });
        });

        // Patch topbar cart badge if present
        const freshCart = doc.getElementById('cart-badge-count');
        const curCart = document.getElementById('cart-badge-count');
        if (curCart && freshCart) {
            curCart.className = freshCart.className;
            curCart.textContent = freshCart.textContent;
            if (freshCart.hasAttribute('hidden')) {
                curCart.setAttribute('hidden', '');
            } else {
                curCart.removeAttribute('hidden');
            }
        }

        // Patch wallet balance indicators if present
        document.querySelectorAll('[data-m3-wallet-balance]').forEach((el) => {
            const key = el.getAttribute('data-m3-wallet-balance');
            const freshWallet = doc.querySelector(`[data-m3-wallet-balance="${CSS.escape(key)}"]`);
            if (freshWallet) {
                el.innerHTML = freshWallet.innerHTML;
            }
        });

        return patchedIslands;
    }

    /**
     * Zero-Reload Soft Island DOM Patching:
     * Fetches the target URL quietly with X-M3-Partial-Refresh: 1 and swaps ONLY [data-m3-island]
     * regions + notification/nav/cart/wallet badges without refreshing the full page.
     */
    async function refreshPageRegions(targetUrl, options) {
        if (state.isRefreshingPage) return false;
        const opts = options || {};
        const url = targetUrl || window.location.href;
        const targetIsland = opts.targetIsland || null;
        state.isRefreshingPage = true;
        if (targetIsland) {
            targetIsland.classList.add('is-island-loading');
        }
        try {
            const res = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-M3-Partial-Refresh': '1',
                },
            });
            if (!res.ok) return false;
            const html = await res.text();
            if (!html || (html.indexOf('data-m3-island') === -1 && html.indexOf('data-m3-notif-feed') === -1)) {
                return false;
            }

            const doc = new DOMParser().parseFromString(html, 'text/html');
            patchDocument(doc, opts);
            return true;
        } catch (e) {
            return false;
        } finally {
            if (targetIsland) {
                targetIsland.classList.remove('is-island-loading');
            }
            state.isRefreshingPage = false;
        }
    }

    /**
     * Universal Zero-Reload Soft Form Handler for small user micro-actions (data-m3-soft-form="true").
     * Follows Laravel redirect silently, patches [data-m3-island] + badges, and pops flash message as M3 Toast.
     */
    async function submitSoftForm(form) {
        if (!form || form.tagName !== 'FORM') return false;
        if (form.dataset.m3SoftSubmitting === '1') return false;

        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            form.reportValidity();
            return false;
        }

        form.dataset.m3SoftSubmitting = '1';
        if (typeof window.hideM3PageLoader === 'function') {
            window.hideM3PageLoader();
        }

        const parentModal = form.closest('.modal');
        const keepModalUntilOk = form.dataset.m3KeepModal === 'true';
        if (parentModal && !keepModalUntilOk && window.bootstrap && window.bootstrap.Modal) {
            const modalInst = window.bootstrap.Modal.getInstance(parentModal);
            if (modalInst) modalInst.hide();
        }

        const parentDropdown = form.closest('.dropdown');
        if (parentDropdown && window.bootstrap && window.bootstrap.Dropdown) {
            const toggle = parentDropdown.querySelector('[data-bs-toggle="dropdown"]');
            const ddInst = toggle ? window.bootstrap.Dropdown.getInstance(toggle) : null;
            if (ddInst) ddInst.hide();
        }

        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        const prevDisabled = submitBtn ? submitBtn.disabled : false;
        if (submitBtn) submitBtn.disabled = true;

        const parentIsland = form.closest('[data-m3-island]');
        if (parentIsland) parentIsland.classList.add('is-island-loading');

        try {
            const formData = new FormData(form);
            const res = await fetch(form.action, {
                method: (form.getAttribute('method') || 'POST').toUpperCase() === 'GET' ? 'GET' : 'POST',
                credentials: 'same-origin',
                redirect: 'follow',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-M3-Partial-Refresh': '1',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: formData,
            });

            const contentType = (res.headers.get('content-type') || '').toLowerCase();
            if (contentType.includes('application/json')) {
                const json = await res.json();
                const ok = res.ok && json.success !== false && json.status !== 'error';
                showToast({
                    type: ok ? 'success' : 'error',
                    title: form.dataset.m3SoftTitle || (ok ? 'Berhasil' : 'Gagal'),
                    message: ok
                        ? (json.message || 'Perubahan berhasil disimpan.')
                        : extractFirstError(json, 'Terjadi kesalahan saat memproses permintaan.'),
                });
                if (ok) {
                    if (parentModal && keepModalUntilOk && window.bootstrap && window.bootstrap.Modal) {
                        const modalInst = window.bootstrap.Modal.getInstance(parentModal);
                        if (modalInst) modalInst.hide();
                    }
                    if (form.dataset.m3ResetOnSuccess === 'true') {
                        form.reset();
                    }
                    document.dispatchEvent(new CustomEvent('m3:soft-form-success', {
                        detail: { form: form, data: json },
                    }));
                    await refreshPageRegions();
                    pollLivePulse(true);
                }
                return ok;
            }

            // If server redirected to a different page (e.g., login expired or order detail), navigate cleanly
            if (res.url && !isSamePagePath(res.url)) {
                window.location.href = res.url;
                return true;
            }

            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const patched = patchDocument(doc);

            const flashSuccess = doc.querySelector('meta[name="m3-flash-success"]')?.getAttribute('content')
                || doc.querySelector('.alert-success.m3-global-flash-alert')?.textContent?.trim()
                || '';
            const flashError = doc.querySelector('meta[name="m3-flash-error"]')?.getAttribute('content')
                || doc.querySelector('.alert-danger.m3-global-flash-alert')?.textContent?.trim()
                || '';

            if (flashError) {
                showToast({
                    type: 'error',
                    title: form.dataset.m3SoftTitle || 'Gagal',
                    message: flashError,
                });
            } else if (flashSuccess) {
                showToast({
                    type: 'success',
                    title: form.dataset.m3SoftTitle || 'Berhasil',
                    message: flashSuccess,
                });
            } else if (!res.ok) {
                showToast({
                    type: 'error',
                    title: form.dataset.m3SoftTitle || 'Gagal',
                    message: `Permintaan gagal diproses (HTTP ${res.status}).`,
                });
            } else if (patched === 0) {
                window.location.reload();
                return true;
            }

            pollLivePulse(true);
            return res.ok;
        } catch (err) {
            showToast({
                type: 'error',
                title: form.dataset.m3SoftTitle || 'Koneksi Gagal',
                message: 'Gagal menghubungi server. Silakan coba lagi.',
            });
            return false;
        } finally {
            delete form.dataset.m3SoftSubmitting;
            if (submitBtn) submitBtn.disabled = prevDisabled;
            if (parentIsland) parentIsland.classList.remove('is-island-loading');
        }
    }

    async function handleSoftPagination(href, islandEl) {
        if (!href) return;
        const ok = await refreshPageRegions(href, { targetIsland: islandEl });
        if (!ok) {
            window.location.href = href;
            return;
        }

        try {
            window.history.pushState({ m3SoftPage: href }, '', href);
        } catch (e) {}

        // Gently scroll to the top of the island only if user is already scrolled below it
        if (islandEl && typeof islandEl.getBoundingClientRect === 'function') {
            const rect = islandEl.getBoundingClientRect();
            if (rect.top < 76) {
                const topOffset = Math.max(0, window.scrollY + rect.top - 84);
                window.scrollTo({ top: topOffset, behavior: 'smooth' });
            }
        }
    }

    function extractFirstError(json, fallback) {
        if (json && json.errors && typeof json.errors === 'object') {
            const keys = Object.keys(json.errors);
            if (keys.length > 0 && Array.isArray(json.errors[keys[0]]) && json.errors[keys[0]].length > 0) {
                return String(json.errors[keys[0]][0]);
            }
        }
        if (json && json.message) {
            return String(json.message);
        }
        return fallback || 'Terjadi kesalahan saat memproses permintaan.';
    }

    async function submitForm(form, options) {
        if (!form || form.tagName !== 'FORM') return false;
        if (form.dataset.bgSubmitting === '1') return false;

        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            form.reportValidity();
            return false;
        }

        const opts = options || {};
        const title = opts.title || form.dataset.bgTitle || 'Memproses tugas...';
        const pendingMsg = opts.message || form.dataset.bgMessage || 'Sedang menghubungi server. Anda tetap bebas berpindah halaman.';
        const removeSelector = opts.removeSelector || form.dataset.bgRemoveSelector || '';
        const shouldRefresh = opts.reload !== undefined ? Boolean(opts.reload) : (form.dataset.bgReload !== 'false');
        const autoRedirect = opts.autoRedirect !== undefined ? Boolean(opts.autoRedirect) : (form.dataset.bgAutoRedirect !== 'false');
        const startHref = window.location.href;

        form.dataset.bgSubmitting = '1';

        if (typeof window.hideM3PageLoader === 'function') {
            window.hideM3PageLoader();
        }

        // Close containing Bootstrap modal immediately unless form prefers keeping modal open until validated
        const parentModal = form.closest('.modal');
        const keepModalUntilOk = form.dataset.bgKeepModal === 'true';
        if (parentModal && !keepModalUntilOk && window.bootstrap && window.bootstrap.Modal) {
            const modalInst = window.bootstrap.Modal.getInstance(parentModal);
            if (modalInst) {
                modalInst.hide();
            }
        }

        // Close containing dropdown menu if form was triggered from an action menu
        const parentDropdown = form.closest('.dropdown');
        if (parentDropdown && window.bootstrap && window.bootstrap.Dropdown) {
            const toggle = parentDropdown.querySelector('[data-bs-toggle="dropdown"]');
            const ddInst = toggle ? window.bootstrap.Dropdown.getInstance(toggle) : null;
            if (ddInst) ddInst.hide();
        }

        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        const prevDisabled = submitBtn ? submitBtn.disabled : false;
        if (submitBtn) {
            submitBtn.disabled = true;
        }

        const toastKey = 'opt_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
        const optimisticTask = {
            id: toastKey,
            type: form.dataset.bgType || 'generic',
            title: title,
            status: 'running',
            progress: 0,
            message: pendingMsg,
            elapsed_seconds: 0,
            _optimistic: true,
        };
        state.optimisticTasks.unshift(optimisticTask);
        renderHubSections();
        schedulePollingIfNeeded();

        showToast({
            key: toastKey,
            type: 'running',
            title: title,
            message: 'Berjalan di latar belakang. Pantau lewat ikon lonceng.',
            actionLabel: 'Pantau',
            onAction: openHub,
            duration: 4200,
        });

        const earlySyncTimer = setTimeout(() => {
            syncNow();
        }, 1400);

        try {
            const formData = new FormData(form);
            const res = await fetch(form.action, {
                method: (form.getAttribute('method') || 'POST').toUpperCase() === 'GET' ? 'GET' : 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-M3-Background-Task': '1',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: formData,
            });

            clearTimeout(earlySyncTimer);
            state.optimisticTasks = state.optimisticTasks.filter((t) => t.id !== toastKey);

            let json = null;
            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                json = await res.json();
            }

            let finalToastKey = toastKey;
            if (json && json.task && json.task.id) {
                rekeyToast(toastKey, json.task.id);
                finalToastKey = json.task.id;
                state.seenStates[json.task.id] = json.task.status || (res.ok ? 'completed' : 'failed');
                saveSeenStates();
            }

            // Instant redirect (e.g. QRIS payment flow)
            if (res.ok && json && json.instant_redirect && json.redirect_url) {
                renderHubSections();
                schedulePollingIfNeeded();
                window.location.href = json.redirect_url;
                return true;
            }

            if (res.ok && (!json || json.success !== false)) {
                if (parentModal && keepModalUntilOk && window.bootstrap && window.bootstrap.Modal) {
                    const modalInst = window.bootstrap.Modal.getInstance(parentModal);
                    if (modalInst) modalInst.hide();
                }
                if (form.dataset.m3ResetOnSuccess === 'true') {
                    form.reset();
                }

                const isStillRunning = Boolean(
                    json && json.task && (json.task.status === 'running' || json.task.status === 'pending')
                );
                const doneMsg = (json && json.message) || (isStillRunning
                    ? 'Tugas sedang berjalan di latar belakang. Pantau lewat ikon lonceng.'
                    : 'Proses berhasil diselesaikan.');
                const redirectUrl = (json && json.redirect_url) || '';
                const needsPageNav = Boolean(redirectUrl && !isSamePagePath(redirectUrl));
                const actionLabel = needsPageNav
                    ? ((json && json.task && json.task.action_label) || 'Lihat Detail')
                    : '';

                if (isStillRunning) {
                    showToast({
                        key: finalToastKey,
                        type: 'running',
                        title: title,
                        message: doneMsg,
                        actionLabel: 'Pantau',
                        onAction: openHub,
                        duration: 4800,
                    });
                } else {
                    state.lastTaskFinishedAt = Date.now();
                    triggerCompletePulse();
                    // Morph existing running toast in-place (or show 1 fresh toast if long-running toast already disappeared)
                    showToast({
                        key: finalToastKey,
                        type: 'success',
                        title: title,
                        message: doneMsg,
                        actionLabel: actionLabel,
                        actionUrl: needsPageNav ? redirectUrl : '',
                        duration: 3400,
                    });
                }

                await syncNow();

                document.dispatchEvent(new CustomEvent('m3:bg-task-result', {
                    detail: { form: form, ok: true, running: isStillRunning, data: json },
                }));

                if (removeSelector) {
                    document.querySelectorAll(removeSelector).forEach((el) => {
                        el.style.transition = 'opacity 220ms ease, transform 220ms ease';
                        el.style.opacity = '0';
                        el.style.transform = 'scale(0.98)';
                        setTimeout(() => el.remove(), 230);
                    });
                }

                if (typeof opts.onSuccess === 'function') {
                    opts.onSuccess(json);
                }

                if (!isStillRunning && needsPageNav && autoRedirect && window.location.href === startHref) {
                    setTimeout(() => {
                        window.location.href = redirectUrl;
                    }, 600);
                } else if (!isStillRunning && shouldRefresh && !removeSelector && window.location.href === startHref) {
                    // Targeted soft island DOM update — NO full-page reload!
                    await refreshPageRegions(redirectUrl && isSamePagePath(redirectUrl) ? redirectUrl : window.location.href);
                }
                return true;
            }

            const errMsg = extractFirstError(json, `Gagal memproses permintaan (HTTP ${res.status}).`);
            showToast({
                key: finalToastKey,
                type: 'error',
                title: title,
                message: errMsg,
                duration: 5200,
            });
            await syncNow();
            document.dispatchEvent(new CustomEvent('m3:bg-task-result', {
                detail: { form: form, ok: false, running: false, data: json, error: errMsg },
            }));
            if (typeof opts.onError === 'function') {
                opts.onError(json, errMsg);
            }
            return false;
        } catch (err) {
            clearTimeout(earlySyncTimer);
            state.optimisticTasks = state.optimisticTasks.filter((t) => t.id !== toastKey);
            renderHubSections();
            schedulePollingIfNeeded();
            if (err && err.name !== 'AbortError') {
                showToast({
                    key: toastKey,
                    type: 'error',
                    title: title,
                    message: 'Koneksi terputus saat menghubungi server. Cek ikon notifikasi untuk status terbaru.',
                    actionLabel: 'Cek Hub',
                    onAction: openHub,
                    duration: 5200,
                });
            }
            return false;
        } finally {
            delete form.dataset.bgSubmitting;
            if (submitBtn) {
                submitBtn.disabled = prevDisabled;
            }
        }
    }

    function registerExternalHandler(type, handler) {
        if (type && typeof handler === 'function') {
            state.externalHandlers[type] = handler;
        }
    }

    function handleTaskOpen(publicId) {
        const task = getAllTasks().find((t) => t.id === publicId);
        if (!task) return;

        const handler = state.externalHandlers[task.type];
        if (typeof handler === 'function') {
            const mobileModal = document.getElementById('m3MobileNotifHubModal');
            if (mobileModal && window.bootstrap && window.bootstrap.Modal) {
                const inst = window.bootstrap.Modal.getInstance(mobileModal);
                if (inst) inst.hide();
            }
            handler(task);
            return;
        }

        if (task.action_url) {
            window.location.href = task.action_url;
        }
    }

    function bindEvents() {
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            if (e.defaultPrevented) return;

            if (form.dataset.bgTask === 'true' && form.dataset.bgManual !== 'true') {
                e.preventDefault();
                submitForm(form);
                return;
            }

            if (form.dataset.m3SoftForm === 'true' && form.dataset.m3SoftManual !== 'true') {
                e.preventDefault();
                submitSoftForm(form);
            }
        });

        document.addEventListener('click', function (e) {
            const target = e.target && typeof e.target.closest === 'function' ? e.target : null;
            if (!target) return;

            const dismissBtn = target.closest('[data-m3-task-dismiss]');
            if (dismissBtn) {
                e.preventDefault();
                e.stopPropagation();
                dismissTask(dismissBtn.getAttribute('data-m3-task-dismiss'));
                return;
            }

            const clearBtn = target.closest('[data-m3-task-clear-completed]');
            if (clearBtn) {
                e.preventDefault();
                e.stopPropagation();
                dismissCompleted();
                return;
            }

            const openBtn = target.closest('[data-m3-task-open]');
            if (openBtn) {
                e.preventDefault();
                e.stopPropagation();
                handleTaskOpen(openBtn.getAttribute('data-m3-task-open'));
                return;
            }

            // Delegated Zero-Reload Soft Pagination inside any [data-m3-island]
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) {
                return;
            }
            const pageLink = target.closest('[data-m3-island] .pagination a.page-link, [data-m3-island] nav[role="navigation"] a[href]');
            if (pageLink && !pageLink.classList.contains('no-soft-pagination')) {
                const href = pageLink.getAttribute('href') || '';
                if (!href || href === '#' || href.startsWith('javascript:')) return;
                if (pageLink.closest('.disabled')) return;
                if (!isSamePagePath(href)) return;

                const islandEl = pageLink.closest('[data-m3-island]');
                if (!islandEl) return;

                e.preventDefault();
                handleSoftPagination(href, islandEl);
            }
        });

        window.addEventListener('popstate', function () {
            if (document.querySelector('[data-m3-island]')) {
                refreshPageRegions(window.location.href);
            }
        });

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                if (getActiveCount() > 0) {
                    syncNow();
                }
                if (cfg.livePulseUrl && !state.pulseStopped) {
                    pollLivePulse(true);
                }
            }
        });
    }

    function boot() {
        bindEvents();
        if (cfg.activeUrl) {
            syncNow();
        }
        if (cfg.livePulseUrl) {
            startLiveNotificationPulse();
        }
    }

    window.M3TaskHub = {
        __initialized: true,
        submitForm: submitForm,
        submitSoftForm: submitSoftForm,
        syncNow: syncNow,
        pollLivePulse: pollLivePulse,
        refreshPageRegions: refreshPageRegions,
        showToast: showToast,
        updateToast: updateToast,
        rekeyToast: rekeyToast,
        openHub: openHub,
        dismissTask: dismissTask,
        dismissCompleted: dismissCompleted,
        registerExternalHandler: registerExternalHandler,
        getActiveCount: getActiveCount,
        triggerCompletePulse: triggerCompletePulse,
    };

    window.M3Toast = {
        show: showToast,
        update: updateToast,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
