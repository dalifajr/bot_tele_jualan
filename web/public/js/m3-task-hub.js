/*
 * M3 Expressive Background Task Hub & Non-Blocking Toast Engine
 * =============================================================
 * Replaces blocking full-screen page loaders on long-running operations
 * with live Notification Hub task cards, M3 Circular Bell Progress Ring,
 * and non-blocking floating M3 toasts that survive page navigation.
 */
(function () {
    'use strict';

    if (window.M3TaskHub && window.M3TaskHub.__initialized) {
        return;
    }

    const STORAGE_KEY = 'm3_task_hub_seen_v1';
    const POLL_INTERVAL_MS = 2500;
    const MAX_TOASTS = 3;

    const cfg = window.M3TaskHubConfig || {};
    const state = {
        serverTasks: [],
        optimisticTasks: [],
        pollTimer: null,
        isFetching: false,
        pulseTimer: null,
        externalHandlers: {},
        toastStackEl: null,
        hadActiveTasks: false,
        seenStates: loadSeenStates(),
    };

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

    function showToast(options) {
        const opts = options || {};
        const type = opts.type || 'info'; // running | success | error | info
        const title = opts.title || 'Informasi';
        const message = opts.message || '';
        const duration = typeof opts.duration === 'number'
            ? opts.duration
            : (type === 'error' ? 5600 : (type === 'running' ? 3800 : 4400));

        const stack = ensureToastStack();
        while (stack.children.length >= MAX_TOASTS) {
            stack.firstElementChild.remove();
        }

        let iconClass = 'fas fa-info-circle';
        let iconState = 'is-running';
        let toastState = 'is-running';
        if (type === 'running') {
            iconClass = 'fas fa-circle-notch fa-spin';
            iconState = 'is-running';
            toastState = 'is-running';
        } else if (type === 'success') {
            iconClass = 'fas fa-check';
            iconState = 'is-completed';
            toastState = 'is-success';
        } else if (type === 'error') {
            iconClass = 'fas fa-exclamation';
            iconState = 'is-failed';
            toastState = 'is-error';
        }

        const toastEl = document.createElement('div');
        toastEl.className = `m3-task-toast ${toastState}`;
        toastEl.setAttribute('role', 'status');

        let actionHtml = '';
        if (opts.actionLabel) {
            if (opts.actionUrl) {
                actionHtml = `<div class="mt-2"><a href="${escapeHtml(opts.actionUrl)}" class="m3-task-action-btn is-primary">${escapeHtml(opts.actionLabel)}</a></div>`;
            } else if (typeof opts.onAction === 'function') {
                actionHtml = `<div class="mt-2"><button type="button" class="m3-task-action-btn is-primary" data-toast-action="1">${escapeHtml(opts.actionLabel)}</button></div>`;
            }
        }

        toastEl.innerHTML = `
            <div class="m3-task-icon ${iconState}">
                <i class="${iconClass}"></i>
            </div>
            <div class="flex-grow-1 overflow-hidden">
                <div class="fw-semibold" style="font-size: 0.84rem; line-height: 1.3; color: var(--on-surface);">${escapeHtml(title)}</div>
                ${message ? `<div class="small mt-0.5" style="font-size: 0.76rem; line-height: 1.35; color: var(--on-surface-variant);">${escapeHtml(message)}</div>` : ''}
                ${actionHtml}
            </div>
            <button type="button" class="m3-task-toast-close" aria-label="Tutup">
                <i class="fas fa-times" style="font-size: 0.78rem;"></i>
            </button>
        `;

        const dismissToast = () => {
            if (!toastEl.parentElement) return;
            toastEl.classList.remove('is-visible');
            toastEl.classList.add('is-leaving');
            setTimeout(() => toastEl.remove(), 220);
        };

        const closeBtn = toastEl.querySelector('.m3-task-toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', dismissToast);
        }

        const actionBtn = toastEl.querySelector('[data-toast-action="1"]');
        if (actionBtn && typeof opts.onAction === 'function') {
            actionBtn.addEventListener('click', () => {
                dismissToast();
                opts.onAction();
            });
        }

        stack.appendChild(toastEl);
        requestAnimationFrame(() => {
            toastEl.classList.add('is-visible');
        });

        if (duration > 0) {
            setTimeout(dismissToast, duration);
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
        // Optimistic tasks appear first until server sync catches up
        return [...state.optimisticTasks, ...state.serverTasks];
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
        const progressWidth = isCompleted ? 100 : (isFailed ? 100 : Math.min(98, Math.max(6, progressNum)));
        const progressText = isActive
            ? (isIndeterminate ? 'Memproses...' : `${progressNum}%`)
            : (isCompleted ? 'Selesai' : 'Gagal');

        const metaText = isActive
            ? `${progressText} · ${formatElapsed(task.elapsed_seconds)}`
            : progressText;

        const actions = [];
        if (task.type === 'panel_remote_update') {
            actions.push(
                `<button type="button" class="m3-task-action-btn is-primary" data-m3-task-open="${escapeHtml(task.id)}">` +
                `<i class="fas fa-terminal"></i><span>Buka Log</span></button>`
            );
        } else if (task.action_url && (isCompleted || isFailed)) {
            actions.push(
                `<a href="${escapeHtml(task.action_url)}" class="m3-task-action-btn is-primary">` +
                `<i class="fas fa-arrow-up-right-from-square"></i><span>${escapeHtml(task.action_label || 'Lihat')}</span></a>`
            );
        }

        if (!isActive && !task._optimistic) {
            actions.push(
                `<button type="button" class="m3-task-action-btn" data-m3-task-dismiss="${escapeHtml(task.id)}">` +
                `<i class="fas fa-times"></i><span>Tutup</span></button>`
            );
        }

        return `
            <div class="m3-task-item ${stateClass}" data-task-id="${escapeHtml(task.id)}">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m3-task-icon ${stateClass}">
                        <i class="${iconClass}"></i>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="fw-semibold text-truncate" style="font-size: 0.82rem; color: var(--on-surface);">${escapeHtml(task.title)}</div>
                            <span class="flex-shrink-0" style="font-size: 0.69rem; font-weight: 600; color: var(--on-surface-variant);">${escapeHtml(metaText)}</span>
                        </div>
                        ${task.message ? `<div class="small mt-0.5" style="font-size: 0.75rem; line-height: 1.35; color: var(--on-surface-variant);">${escapeHtml(task.message)}</div>` : ''}
                        <div class="m3-task-progress-track">
                            <div class="m3-task-progress-bar ${stateClass} ${isIndeterminate ? 'is-indeterminate' : ''}" style="${isIndeterminate ? '' : `width: ${progressWidth}%;`}"></div>
                        </div>
                        ${actions.length > 0 ? `<div class="d-flex flex-wrap align-items-center gap-1.5 mt-2">${actions.join('')}</div>` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    function renderHubSections() {
        const allTasks = getAllTasks();
        const activeCount = getActiveCount();
        const hasFinished = allTasks.some((t) => !t._optimistic && (t.status === 'completed' || t.status === 'failed'));

        const containers = [
            document.getElementById('m3DesktopTasksSection'),
            document.getElementById('m3MobileTasksSection'),
        ].filter(Boolean);

        containers.forEach((sectionEl) => {
            if (allTasks.length === 0) {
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
                ? `<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 0.73rem; color: var(--primary);" data-m3-task-clear-completed="1">Bersihkan</button>`
                : '';

            sectionEl.innerHTML = `
                <div class="m3-task-section-header">
                    <div class="m3-task-section-title">
                        <i class="fas ${activeCount > 0 ? 'fa-spinner fa-spin text-primary' : 'fa-list-check text-primary'}"></i>
                        <span>${headerLabel}</span>
                        ${badgeHtml}
                    </div>
                    ${clearHtml}
                </div>
                <div class="m3-task-list">
                    ${allTasks.map(renderTaskCardHtml).join('')}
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

        list.forEach((task) => {
            const prevStatus = state.seenStates[task.id];
            if (prevStatus && (prevStatus === 'running' || prevStatus === 'pending')) {
                if (task.status === 'completed') {
                    showToast({
                        type: 'success',
                        title: task.title || 'Proses Selesai',
                        message: task.message || 'Tugas selesai diproses.',
                        actionLabel: task.action_label || (task.action_url ? 'Lihat' : ''),
                        actionUrl: task.action_url || '',
                    });
                } else if (task.status === 'failed') {
                    showToast({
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
        const shouldReload = opts.reload !== undefined ? Boolean(opts.reload) : (form.dataset.bgReload !== 'false');
        const autoRedirect = opts.autoRedirect !== undefined ? Boolean(opts.autoRedirect) : (form.dataset.bgAutoRedirect !== 'false');
        const startHref = window.location.href;

        form.dataset.bgSubmitting = '1';

        if (typeof window.hideM3PageLoader === 'function') {
            window.hideM3PageLoader();
        }

        // Close containing Bootstrap modal immediately so user isn't blocked
        const parentModal = form.closest('.modal');
        if (parentModal && window.bootstrap && window.bootstrap.Modal) {
            const modalInst = window.bootstrap.Modal.getInstance(parentModal);
            if (modalInst) {
                modalInst.hide();
            }
        }

        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        const prevDisabled = submitBtn ? submitBtn.disabled : false;
        if (submitBtn) {
            submitBtn.disabled = true;
        }

        const optId = 'opt_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
        const optimisticTask = {
            id: optId,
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
            type: 'running',
            title: title,
            message: 'Berjalan di latar belakang. Pantau lewat ikon lonceng.',
            actionLabel: 'Pantau',
            onAction: openHub,
        });

        // Kick off a background poll shortly after submitting so multi-step server tasks appear live
        const earlySyncTimer = setTimeout(() => {
            syncNow();
        }, 1200);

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
            state.optimisticTasks = state.optimisticTasks.filter((t) => t.id !== optId);

            let json = null;
            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                json = await res.json();
            }

            if (json && json.task && json.task.id) {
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
                const doneMsg = (json && json.message) || 'Proses berhasil diselesaikan.';
                const redirectUrl = (json && json.redirect_url) || '';
                const actionLabel = (json && json.task && json.task.action_label) || (redirectUrl ? 'Lihat Detail' : '');

                triggerCompletePulse();
                showToast({
                    type: 'success',
                    title: title,
                    message: doneMsg,
                    actionLabel: actionLabel,
                    actionUrl: redirectUrl,
                });

                await syncNow();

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

                if (redirectUrl && autoRedirect && window.location.href === startHref) {
                    setTimeout(() => {
                        window.location.href = redirectUrl;
                    }, 550);
                } else if (shouldReload && !removeSelector && window.location.href === startHref) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 700);
                }
                return true;
            }

            const errMsg = extractFirstError(json, `Gagal memproses permintaan (HTTP ${res.status}).`);
            showToast({
                type: 'error',
                title: title,
                message: errMsg,
            });
            await syncNow();
            if (typeof opts.onError === 'function') {
                opts.onError(json, errMsg);
            }
            return false;
        } catch (err) {
            clearTimeout(earlySyncTimer);
            state.optimisticTasks = state.optimisticTasks.filter((t) => t.id !== optId);
            renderHubSections();
            schedulePollingIfNeeded();
            // If user navigated away, fetch aborts — server finishes in background silently
            if (err && err.name !== 'AbortError') {
                showToast({
                    type: 'error',
                    title: title,
                    message: 'Koneksi terputus saat menghubungi server. Cek ikon notifikasi untuk status terbaru.',
                    actionLabel: 'Cek Hub',
                    onAction: openHub,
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
            // Close mobile bottom sheet if open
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
        // Delegated submit for forms with data-bg-task="true" (without data-confirm)
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            if (form.dataset.bgTask !== 'true') return;
            if (form.dataset.bgManual === 'true') return;
            if (e.defaultPrevented) return;

            e.preventDefault();
            submitForm(form);
        });

        // Delegated click for Hub task actions (Open Log, Dismiss, Clear Completed)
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
            }
        });

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && getActiveCount() > 0) {
                syncNow();
            }
        });
    }

    function boot() {
        bindEvents();
        if (cfg.activeUrl) {
            syncNow();
        }
    }

    window.M3TaskHub = {
        __initialized: true,
        submitForm: submitForm,
        syncNow: syncNow,
        showToast: showToast,
        openHub: openHub,
        dismissTask: dismissTask,
        dismissCompleted: dismissCompleted,
        registerExternalHandler: registerExternalHandler,
        getActiveCount: getActiveCount,
        triggerCompletePulse: triggerCompletePulse,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
