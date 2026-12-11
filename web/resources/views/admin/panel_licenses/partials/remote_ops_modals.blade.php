{{-- Shared Remote Operations Modals (Live Remote Update Stream + 15-min Ephemeral SSH Support) --}}
<style>
    .px-action-dropdown .dropdown-menu {
        z-index: 1065;
        min-width: 235px;
    }
    .px-terminal-box {
        background: #0b1220;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
        font-size: 0.78rem;
        line-height: 1.48;
        max-height: 55vh;
        min-height: 260px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-word;
        border: 1px solid rgba(148, 163, 184, 0.22);
    }
</style>

{{-- Modal 1: Live Remote Update PanelXray --}}
<div class="modal fade" id="pxRemoteUpdateModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-cloud-arrow-down text-primary me-1"></i>
                        <span id="pxRemoteUpdateTitle">{{ __('Remote Update PanelXray') }}</span>
                    </h6>
                    <span id="pxRemoteUpdateBadge" class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5">
                        {{ __('Menyiapkan...') }}
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="pxRemoteUpdateTimer" class="small font-monospace text-muted">00:00</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 small text-muted">
                    <div>
                        {{ __('Target') }}: <span id="pxRemoteUpdateTarget" class="font-monospace fw-semibold text-body">-</span>
                        &bull; {{ __('Job') }}: <span id="pxRemoteUpdateJobId" class="font-monospace">-</span>
                    </div>
                    <div>
                        {{ __('Versi') }}: <span id="pxRemoteUpdateVersion" class="font-monospace fw-semibold text-primary">-</span>
                    </div>
                </div>
                <pre id="pxRemoteUpdateLog" class="px-terminal-box rounded-3 p-3 mb-0"></pre>
                <div id="pxRemoteUpdateAlert" class="alert alert-danger border-0 rounded-3 small mt-2 mb-0 d-none"></div>
            </div>
            <div class="modal-footer border-top py-2.5 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="pxRemoteUpdateCopyBtn">
                    <i class="fas fa-copy me-1"></i>{{ __('Salin Log') }}
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 d-none" id="pxRemoteUpdateReloadBtn" onclick="window.location.reload()">
                        <i class="fas fa-rotate me-1"></i>{{ __('Muat Ulang Halaman') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 2: Ephemeral Admin SSH Support (15 Menit) --}}
<div class="modal fade" id="pxSshSupportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fas fa-terminal text-dark me-1"></i>
                    <span id="pxSshModalTitle">{{ __('Akses SSH Support Sementara') }}</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="small text-muted mb-3">
                    {{ __('Target VPS') }}: <span id="pxSshTargetLabel" class="font-monospace fw-semibold text-body">-</span>
                </div>

                <div id="pxSshErrorBox" class="alert alert-danger border-0 rounded-3 small d-none"></div>
                <div id="pxSshSuccessBox" class="alert alert-success border-0 rounded-3 small d-none"></div>

                {{-- Step 1: Config --}}
                <div id="pxSshConfigSection">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Masa Berlaku Akses (Auto-Clean)') }}</label>
                        <select id="pxSshTtlSelect" class="form-select form-select-sm">
                            <option value="5">5 {{ __('Menit') }}</option>
                            <option value="15" selected>15 {{ __('Menit (Direkomendasikan)') }}</option>
                            <option value="30">30 {{ __('Menit (Maksimal)') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Metode Autentikasi SSH') }}</label>
                        <div class="form-check small mb-1">
                            <input class="form-check-input" type="radio" name="pxSshMode" id="pxSshModeEphemeral" value="ephemeral" checked>
                            <label class="form-check-label" for="pxSshModeEphemeral">
                                {{ __('Buat Kunci Sementara Sekali Pakai (Otomatis download .pem)') }}
                            </label>
                        </div>
                        <div class="form-check small">
                            <input class="form-check-input" type="radio" name="pxSshMode" id="pxSshModeCustom" value="custom">
                            <label class="form-check-label" for="pxSshModeCustom">
                                {{ __('Gunakan Public Key SSH Admin Sendiri (~/.ssh/id_ed25519.pub)') }}
                            </label>
                        </div>
                    </div>
                    <div class="mb-3 d-none" id="pxSshCustomKeyWrap">
                        <label class="form-label small fw-semibold">{{ __('OpenSSH Public Key (1 Baris)') }}</label>
                        <textarea id="pxSshCustomKeyInput" class="form-control form-control-sm font-monospace" rows="3" placeholder="ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAI... admin@laptop"></textarea>
                    </div>
                    <div class="alert alert-info border-0 rounded-3 small py-2 mb-0">
                        <i class="fas fa-shield-halved me-1"></i>
                        {{ __('Kunci otomatis dihapus dari /root/.ssh/authorized_keys saat waktu habis atau saat Anda klik Cabut Akses. Semua sesi tercatat di Audit Log.') }}
                    </div>
                </div>

                {{-- Step 2: Active Session --}}
                <div id="pxSshActiveSection" class="d-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1">
                            <i class="fas fa-unlock me-1"></i>{{ __('Akses SSH Aktif') }}
                        </span>
                        <span class="small font-monospace fw-bold text-danger">
                            <i class="fas fa-hourglass-half me-1"></i><span id="pxSshCountdown">15:00</span>
                        </span>
                    </div>

                    <div id="pxSshPubkeyWarn" class="alert alert-warning border-0 rounded-3 small py-2 d-none">
                        <i class="fas fa-triangle-exclamation me-1"></i>
                        {{ __('Peringatan: PubkeyAuthentication terdeteksi OFF pada sshd_config VPS target.') }}
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">{{ __('Perintah Login SSH (Terminal / PowerShell)') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="pxSshCommandOutput" class="form-control font-monospace bg-light" readonly>
                            <button type="button" class="btn btn-primary fw-semibold px-3" id="pxSshCopyCmdBtn">
                                <i class="fas fa-copy me-1"></i>{{ __('Salin') }}
                            </button>
                        </div>
                    </div>

                    <div id="pxSshDownloadWrap" class="mb-3 d-none">
                        <a href="#" id="pxSshDownloadKeyLink" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                            <i class="fas fa-key me-1"></i>{{ __('Unduh Kunci Sementara (.pem)') }}
                        </a>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                            {{ __('Di Linux/macOS jalankan chmod 600 <file>.pem terlebih dahulu. Di Windows PowerShell langsung jalankan perintah ssh di atas di folder file .pem.') }}
                        </div>
                    </div>

                    <div class="small text-muted">
                        Host: <span id="pxSshMetaHost" class="font-monospace text-body">-</span> &bull;
                        Port: <span id="pxSshMetaPort" class="font-monospace text-body">22</span> &bull;
                        User: <span id="pxSshMetaUser" class="font-monospace text-body">root</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2.5 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" id="pxSshRevokeAllBtn">
                    <i class="fas fa-ban me-1"></i>{{ __('Cabut Semua Sesi SSH') }}
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" id="pxSshGrantBtn">
                        <i class="fas fa-key me-1"></i>{{ __('Aktifkan Akses SSH') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold d-none" id="pxSshRevokeBtn">
                        <i class="fas fa-lock me-1"></i>{{ __('Cabut Akses Sekarang') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__pxRemoteOpsInitialized) return;
    window.__pxRemoteOpsInitialized = true;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

    // ================= 1. LIVE REMOTE UPDATE STREAM =================
    const updModalEl = document.getElementById('pxRemoteUpdateModal');
    const updTitle = document.getElementById('pxRemoteUpdateTitle');
    const updBadge = document.getElementById('pxRemoteUpdateBadge');
    const updTimer = document.getElementById('pxRemoteUpdateTimer');
    const updTarget = document.getElementById('pxRemoteUpdateTarget');
    const updJobId = document.getElementById('pxRemoteUpdateJobId');
    const updVersion = document.getElementById('pxRemoteUpdateVersion');
    const updLog = document.getElementById('pxRemoteUpdateLog');
    const updAlert = document.getElementById('pxRemoteUpdateAlert');
    const updCopyBtn = document.getElementById('pxRemoteUpdateCopyBtn');
    const updReloadBtn = document.getElementById('pxRemoteUpdateReloadBtn');

    let updPollHandle = null;
    let updTimerHandle = null;
    let updStartedAtMs = 0;
    let updOffset = 0;
    let updLogUrl = '';
    let updConsecutiveErr = 0;
    let updReconnectNoticeShown = false;

    function stopUpdateTimers() {
        if (updPollHandle) { clearTimeout(updPollHandle); updPollHandle = null; }
        if (updTimerHandle) { clearInterval(updTimerHandle); updTimerHandle = null; }
    }

    function setUpdateBadge(cls, text) {
        updBadge.className = 'badge rounded-pill px-2.5 ' + cls;
        updBadge.textContent = text;
    }

    function appendLog(text) {
        if (!text) return;
        const nearBottom = (updLog.scrollHeight - updLog.scrollTop - updLog.clientHeight) < 80;
        updLog.textContent += text;
        if (nearBottom) {
            updLog.scrollTop = updLog.scrollHeight;
        }
    }

    async function pollUpdateLog() {
        if (!updLogUrl) return;
        try {
            const resp = await fetch(updLogUrl + '?offset=' + encodeURIComponent(updOffset), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const data = await resp.json().catch(() => ({}));

            if (!resp.ok || !data.ok) {
                throw new Error(data.message || ('HTTP ' + resp.status));
            }

            updConsecutiveErr = 0;
            updReconnectNoticeShown = false;

            if (data.chunk) appendLog(data.chunk);
            if (typeof data.next_offset === 'number') updOffset = data.next_offset;
            if (data.version) updVersion.textContent = data.version;

            if (data.state === 'done') {
                stopUpdateTimers();
                setUpdateBadge('bg-success text-white', 'Selesai (OK)');
                updReloadBtn.classList.remove('d-none');
                return;
            }
            if (data.state === 'failed') {
                stopUpdateTimers();
                setUpdateBadge('bg-danger text-white', 'Gagal (exit ' + (data.exit_code ?? '?') + ')');
                updAlert.textContent = 'Remote update berakhir dengan exit code ' + (data.exit_code ?? '?') + '. Periksa log terminal di atas.';
                updAlert.classList.remove('d-none');
                return;
            }

            setUpdateBadge('bg-primary-subtle text-primary', 'Berjalan...');
            updPollHandle = setTimeout(pollUpdateLog, 1500);
        } catch (err) {
            updConsecutiveErr++;
            if (updConsecutiveErr <= 8) {
                if (!updReconnectNoticeShown) {
                    appendLog('\n[stream] Agent VPS sedang restart / menyambung ulang...\n');
                    updReconnectNoticeShown = true;
                }
                updPollHandle = setTimeout(pollUpdateLog, 1800);
            } else {
                stopUpdateTimers();
                setUpdateBadge('bg-danger text-white', 'Koneksi Terputus');
                updAlert.textContent = 'Gagal membaca stream log: ' + (err.message || err);
                updAlert.classList.remove('d-none');
            }
        }
    }

    if (updModalEl) {
        updModalEl.addEventListener('hidden.bs.modal', stopUpdateTimers);
    }

    if (updCopyBtn) {
        updCopyBtn.addEventListener('click', () => {
            navigator.clipboard?.writeText(updLog.textContent || '');
            const old = updCopyBtn.innerHTML;
            updCopyBtn.innerHTML = '<i class="fas fa-check text-success me-1"></i>Tersalin';
            setTimeout(() => { updCopyBtn.innerHTML = old; }, 1600);
        });
    }

    // ================= 2. EPHEMERAL SSH SUPPORT =================
    const sshModalEl = document.getElementById('pxSshSupportModal');
    const sshTitle = document.getElementById('pxSshModalTitle');
    const sshTargetLabel = document.getElementById('pxSshTargetLabel');
    const sshErrorBox = document.getElementById('pxSshErrorBox');
    const sshSuccessBox = document.getElementById('pxSshSuccessBox');
    const sshConfigSec = document.getElementById('pxSshConfigSection');
    const sshActiveSec = document.getElementById('pxSshActiveSection');
    const sshTtlSelect = document.getElementById('pxSshTtlSelect');
    const sshModeEphemeral = document.getElementById('pxSshModeEphemeral');
    const sshModeCustom = document.getElementById('pxSshModeCustom');
    const sshCustomKeyWrap = document.getElementById('pxSshCustomKeyWrap');
    const sshCustomKeyInput = document.getElementById('pxSshCustomKeyInput');
    const sshGrantBtn = document.getElementById('pxSshGrantBtn');
    const sshRevokeBtn = document.getElementById('pxSshRevokeBtn');
    const sshRevokeAllBtn = document.getElementById('pxSshRevokeAllBtn');
    const sshCountdown = document.getElementById('pxSshCountdown');
    const sshPubkeyWarn = document.getElementById('pxSshPubkeyWarn');
    const sshCommandOutput = document.getElementById('pxSshCommandOutput');
    const sshCopyCmdBtn = document.getElementById('pxSshCopyCmdBtn');
    const sshDownloadWrap = document.getElementById('pxSshDownloadWrap');
    const sshDownloadKeyLink = document.getElementById('pxSshDownloadKeyLink');
    const sshMetaHost = document.getElementById('pxSshMetaHost');
    const sshMetaPort = document.getElementById('pxSshMetaPort');
    const sshMetaUser = document.getElementById('pxSshMetaUser');

    let sshGrantUrl = '';
    let sshRevokeUrl = '';
    let sshActiveSessionId = '';
    let sshExpiresTs = 0;
    let sshCountdownHandle = null;

    function stopSshTimer() {
        if (sshCountdownHandle) { clearInterval(sshCountdownHandle); sshCountdownHandle = null; }
    }

    function showSshAlert(box, msg) {
        sshErrorBox.classList.add('d-none');
        sshSuccessBox.classList.add('d-none');
        if (msg) {
            box.textContent = msg;
            box.classList.remove('d-none');
        }
    }

    function resetSshModalUI() {
        stopSshTimer();
        sshActiveSessionId = '';
        sshExpiresTs = 0;
        showSshAlert(sshErrorBox, '');
        sshConfigSec.classList.remove('d-none');
        sshActiveSec.classList.add('d-none');
        sshGrantBtn.classList.remove('d-none');
        sshGrantBtn.disabled = false;
        sshRevokeBtn.classList.add('d-none');
        sshPubkeyWarn.classList.add('d-none');
        sshDownloadWrap.classList.add('d-none');
    }

    [sshModeEphemeral, sshModeCustom].forEach((r) => {
        if (!r) return;
        r.addEventListener('change', () => {
            sshCustomKeyWrap.classList.toggle('d-none', !sshModeCustom.checked);
        });
    });

    if (sshModalEl) {
        sshModalEl.addEventListener('hidden.bs.modal', stopSshTimer);
    }

    if (sshCopyCmdBtn) {
        sshCopyCmdBtn.addEventListener('click', () => {
            navigator.clipboard?.writeText(sshCommandOutput.value || '');
            const old = sshCopyCmdBtn.innerHTML;
            sshCopyCmdBtn.innerHTML = '<i class="fas fa-check me-1"></i>Disalin';
            setTimeout(() => { sshCopyCmdBtn.innerHTML = old; }, 1600);
        });
    }

    if (sshGrantBtn) {
        sshGrantBtn.addEventListener('click', async () => {
            showSshAlert(sshErrorBox, '');
            const payload = {
                ttl_minutes: parseInt(sshTtlSelect.value || '15', 10),
                public_key: sshModeCustom.checked ? (sshCustomKeyInput.value || '').trim() : ''
            };
            if (sshModeCustom.checked && !payload.public_key) {
                showSshAlert(sshErrorBox, 'Tempel OpenSSH Public Key Anda terlebih dahulu atau pilih mode Kunci Sementara.');
                return;
            }
            sshGrantBtn.disabled = true;
            const oldHtml = sshGrantBtn.innerHTML;
            sshGrantBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengaktifkan...';
            try {
                const resp = await fetch(sshGrantUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });
                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.ok) {
                    throw new Error(data.message || ('Gagal mengaktifkan SSH Support (HTTP ' + resp.status + ')'));
                }

                sshActiveSessionId = data.session_id || '';
                sshExpiresTs = parseInt(data.expires_ts || '0', 10);
                sshRevokeUrl = data.revoke_url || sshRevokeUrl;
                sshCommandOutput.value = data.ssh_command || '';
                sshMetaHost.textContent = data.ssh_host || '-';
                sshMetaPort.textContent = data.ssh_port || 22;
                sshMetaUser.textContent = data.ssh_user || 'root';
                sshPubkeyWarn.classList.toggle('d-none', data.pubkey_auth !== false);

                if (data.download_key_url) {
                    sshDownloadKeyLink.href = data.download_key_url;
                    sshDownloadWrap.classList.remove('d-none');
                } else {
                    sshDownloadWrap.classList.add('d-none');
                }

                sshConfigSec.classList.add('d-none');
                sshActiveSec.classList.remove('d-none');
                sshGrantBtn.classList.add('d-none');
                sshRevokeBtn.classList.remove('d-none');

                const tick = () => {
                    const rem = Math.max(0, sshExpiresTs - Math.floor(Date.now() / 1000));
                    const mm = String(Math.floor(rem / 60)).padStart(2, '0');
                    const ss = String(rem % 60).padStart(2, '0');
                    sshCountdown.textContent = mm + ':' + ss;
                    if (rem <= 0) {
                        stopSshTimer();
                        showSshAlert(sshSuccessBox, 'Masa berlaku kunci SSH telah berakhir dan dibersihkan otomatis dari VPS.');
                    }
                };
                tick();
                stopSshTimer();
                sshCountdownHandle = setInterval(tick, 1000);
            } catch (err) {
                showSshAlert(sshErrorBox, err.message || String(err));
            } finally {
                sshGrantBtn.disabled = false;
                sshGrantBtn.innerHTML = oldHtml;
            }
        });
    }

    async function revokeSsh(sessionId, btnEl) {
        if (!sshRevokeUrl) return;
        const oldHtml = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mencabut...';
        try {
            const resp = await fetch(sshRevokeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ session_id: sessionId })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.ok) {
                throw new Error(data.message || ('Gagal mencabut akses SSH (HTTP ' + resp.status + ')'));
            }
            resetSshModalUI();
            showSshAlert(sshSuccessBox, (data.message || 'Akses SSH dicabut.') + ' (' + (data.removed ?? 0) + ' kunci dihapus)');
        } catch (err) {
            showSshAlert(sshErrorBox, err.message || String(err));
        } finally {
            btnEl.disabled = false;
            btnEl.innerHTML = oldHtml;
        }
    }

    if (sshRevokeBtn) {
        sshRevokeBtn.addEventListener('click', () => revokeSsh(sshActiveSessionId || 'all', sshRevokeBtn));
    }
    if (sshRevokeAllBtn) {
        sshRevokeAllBtn.addEventListener('click', () => revokeSsh('all', sshRevokeAllBtn));
    }

    // ================= GLOBAL CLICK DELEGATION =================
    document.addEventListener('click', async function (ev) {
        const updBtn = ev.target.closest('.btn-px-remote-update');
        if (updBtn && updModalEl) {
            ev.preventDefault();
            const updateUrl = updBtn.getAttribute('data-update-url');
            const label = updBtn.getAttribute('data-label') || 'VPS';
            const target = updBtn.getAttribute('data-target') || '-';

            stopUpdateTimers();
            updOffset = 0;
            updLogUrl = '';
            updConsecutiveErr = 0;
            updReconnectNoticeShown = false;
            updTitle.textContent = 'Remote Update — ' + label;
            updTarget.textContent = target;
            updJobId.textContent = '-';
            updVersion.textContent = '-';
            updLog.textContent = '[belajaridn.id] Mengirim perintah POST /_px/remote-update (HMAC-SHA256) ke ' + target + '...\n';
            updAlert.classList.add('d-none');
            updReloadBtn.classList.add('d-none');
            setUpdateBadge('bg-info-subtle text-info', 'Menghubungi VPS...');
            updTimer.textContent = '00:00';

            const modal = bootstrap.Modal.getOrCreateInstance(updModalEl);
            modal.show();

            updStartedAtMs = Date.now();
            updTimerHandle = setInterval(() => {
                const sec = Math.floor((Date.now() - updStartedAtMs) / 1000);
                updTimer.textContent = String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
            }, 1000);

            try {
                const resp = await fetch(updateUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.ok || !data.log_url) {
                    throw new Error(data.message || ('Gagal memulai remote update (HTTP ' + resp.status + ')'));
                }
                updJobId.textContent = data.job_id || '-';
                if (data.target) updTarget.textContent = data.target;
                updLogUrl = data.log_url;
                setUpdateBadge('bg-primary-subtle text-primary', data.already_running ? 'Menyambung Job Aktif...' : 'Berjalan...');
                appendLog('[belajaridn.id] Job diterima VPS (' + (data.job_id || '-') + '). Memulai live log stream...\n\n');
                pollUpdateLog();
            } catch (err) {
                stopUpdateTimers();
                setUpdateBadge('bg-danger text-white', 'Gagal');
                updAlert.textContent = err.message || String(err);
                updAlert.classList.remove('d-none');
            }
            return;
        }

        const sshBtn = ev.target.closest('.btn-px-ssh-support');
        if (sshBtn && sshModalEl) {
            ev.preventDefault();
            sshGrantUrl = sshBtn.getAttribute('data-grant-url') || '';
            sshRevokeUrl = sshBtn.getAttribute('data-revoke-url') || '';
            const label = sshBtn.getAttribute('data-label') || 'VPS';
            const target = sshBtn.getAttribute('data-target') || '-';

            resetSshModalUI();
            sshTitle.textContent = 'Akses SSH Support — ' + label;
            sshTargetLabel.textContent = target;
            bootstrap.Modal.getOrCreateInstance(sshModalEl).show();
        }
    });
})();
</script>
