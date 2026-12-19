{{-- Shared Remote Operations Modals (Live Remote Update Stream + 15-min Ephemeral SSH Support) --}}
<style>
    .px-action-dropdown .dropdown-menu {
        z-index: 1065;
        min-width: 235px;
    }
    .px-terminal-box {
        background: #0b1220;
        color: #e2e8f0;
        font-family: "Cascadia Mono", "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.78rem;
        line-height: 1.48;
        max-height: 55vh;
        min-height: 260px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-word;
        border: 1px solid rgba(148, 163, 184, 0.22);
    }
    #pxWebTermDialog {
        max-width: min(1160px, 95vw) !important;
        width: 95vw;
    }
    #pxWebTerminalModal .modal-content {
        background: #0f172a !important;
        color: #f1f5f9 !important;
        border: 1px solid rgba(148, 163, 184, 0.22) !important;
        border-radius: 1rem !important;
        overflow: hidden;
        padding: 0 !important;
        display: flex;
        flex-direction: column;
    }
    #pxWebTerminalModal .modal-header {
        background: #0f172a !important;
        border-bottom: 1px solid rgba(148, 163, 184, 0.18) !important;
        padding: 0.6rem 0.9rem !important;
        gap: 0.5rem;
        flex-shrink: 0;
        flex-wrap: nowrap !important;
    }
    #pxWebTerminalModal .modal-header::before {
        display: none !important;
        content: none !important;
    }
    #pxWebTerminalModal .modal-title {
        color: #f8fafc !important;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        font-size: 0.92rem !important;
        font-weight: 700 !important;
        line-height: 1.25 !important;
        margin: 0 !important;
        min-width: 0;
    }
    #pxWebTerminalModal .px-wt-title-text {
        color: #f8fafc !important;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        display: inline-block;
        max-width: 42vw;
        vertical-align: bottom;
    }
    #pxWebTerminalModal .px-wt-subbar {
        background: #0c1324 !important;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        padding: 0.4rem 0.75rem;
        flex-shrink: 0;
    }
    #pxWebTerminalModal .px-wt-keys-scroll {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 0.35rem;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 1px;
    }
    #pxWebTerminalModal .px-wt-keys-scroll::-webkit-scrollbar {
        display: none;
    }
    #pxWebTerminalModal .px-wt-body {
        background: #090e1a !important;
        padding: 0.5rem 0.65rem 0.65rem !important;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        overflow: hidden;
    }
    #pxWebTerminalModal .px-wt-countdown {
        font-family: "Cascadia Mono", "Consolas", monospace;
        font-size: 0.74rem;
        font-weight: 700;
        color: #fbbf24 !important;
        background: rgba(251, 191, 36, 0.12);
        border: 1px solid rgba(251, 191, 36, 0.3);
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        white-space: nowrap;
    }
    #pxWebTerminalModal .px-wt-hdr-btn {
        background: #1e293b !important;
        color: #e2e8f0 !important;
        border: 1px solid rgba(148, 163, 184, 0.3) !important;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.26rem 0.65rem;
        white-space: nowrap;
    }
    #pxWebTerminalModal .px-wt-hdr-btn:hover {
        background: #334155 !important;
        color: #ffffff !important;
    }
    #pxWebTerminalModal .px-wt-close {
        background: transparent;
        border: 1px solid rgba(148, 163, 184, 0.25);
        color: #cbd5e1;
        width: 32px;
        height: 32px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
    }
    #pxWebTerminalModal .px-wt-close:hover {
        background: rgba(239, 68, 68, 0.2);
        color: #ffffff;
        border-color: rgba(239, 68, 68, 0.45);
    }
    .px-xterm-toolbar .px-WebKey,
    .px-xterm-toolbar .px-wt-zoom-btn {
        background: #1e293b !important;
        color: #e2e8f0 !important;
        border: 1px solid rgba(148, 163, 184, 0.25) !important;
        font-family: "Cascadia Mono", "Consolas", monospace;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.28rem 0.58rem;
        border-radius: 7px;
        white-space: nowrap;
        flex-shrink: 0;
        min-height: 32px;
    }
    .px-xterm-toolbar .px-WebKey:hover,
    .px-xterm-toolbar .px-wt-zoom-btn:hover {
        background: #334155 !important;
        color: #ffffff !important;
    }
    .px-xterm-toolbar .px-WebKey-menu {
        border-color: rgba(74, 222, 128, 0.45) !important;
        color: #4ade80 !important;
    }
    .px-xterm-toolbar .px-WebKey-warn {
        border-color: rgba(251, 191, 36, 0.45) !important;
        color: #fbbf24 !important;
    }
    .px-xterm-toolbar .px-wt-font-badge {
        font-family: "Cascadia Mono", "Consolas", monospace;
        font-size: 0.68rem;
        color: #94a3b8;
        padding: 0 0.2rem;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .px-xterm-host {
        background: #090e1a;
        height: 64vh;
        min-height: 360px;
        width: 100%;
        padding: 4px;
        overflow: hidden;
        flex: 1 1 auto;
    }
    .px-xterm-host .xterm-viewport::-webkit-scrollbar { width: 6px; }
    .px-xterm-host .xterm-viewport::-webkit-scrollbar-track { background: #090e1a; }
    .px-xterm-host .xterm-viewport::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    .px-xterm-host .xterm-viewport::-webkit-scrollbar-thumb:hover { background: #475569; }
    @media (max-width: 767.98px) {
        #pxWebTerminalModal {
            padding: 0 !important;
        }
        #pxWebTermDialog {
            width: 100vw !important;
            max-width: 100vw !important;
            height: 100vh;
            height: 100dvh;
            margin: 0 !important;
            align-items: stretch !important;
        }
        #pxWebTerminalModal .modal-content {
            height: 100% !important;
            max-height: 100% !important;
            border-radius: 0 !important;
            border: none !important;
        }
        #pxWebTerminalModal .modal-header {
            padding: 0.5rem 0.65rem !important;
        }
        #pxWebTerminalModal .px-wt-subbar {
            padding: 0.38rem 0.55rem !important;
        }
        #pxWebTerminalModal .px-wt-body {
            padding: 0.35rem 0.35rem calc(0.35rem + env(safe-area-inset-bottom, 0px)) !important;
        }
        #pxWebTerminalModal .px-xterm-host {
            height: 100% !important;
            min-height: 0 !important;
            padding: 2px !important;
        }
        #pxWebTerminalModal .px-wt-hdr-btn {
            padding: 0.28rem 0.52rem !important;
            min-height: 34px;
        }
        #pxWebTerminalModal .px-wt-close {
            width: 34px;
            height: 34px;
        }
        .px-terminal-box {
            font-size: 0.7rem;
            max-height: 58dvh;
            min-height: 220px;
        }
    }
</style>

{{-- Modal 0: Interactive Web SSH Terminal (xterm.js + Real Linux PTY) --}}
<div class="modal fade" id="pxWebTerminalModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered" id="pxWebTermDialog">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <h6 class="modal-title fw-bold mb-0 d-flex align-items-center gap-1.5 min-w-0">
                        <i class="fas fa-terminal flex-shrink-0" style="color: #4ade80;"></i>
                        <span id="pxWebTermTitle" class="px-wt-title-text">{{ __('Terminal SSH Web') }}</span>
                    </h6>
                    <span id="pxWebTermStatus" class="badge bg-secondary rounded-pill px-2 flex-shrink-0" style="font-size: 0.68rem;">{{ __('Menyiapkan...') }}</span>
                    <span id="pxWebTermTarget" class="small font-monospace d-none d-lg-inline text-truncate" style="color: #94a3b8;">-</span>
                </div>
                <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                    <span id="pxWebTermCountdown" class="px-wt-countdown">15:00</span>
                    <button type="button" class="btn btn-sm rounded-pill px-wt-hdr-btn" id="pxWebTermExtSshBtn" title="{{ __('Mode SSH Eksternal (.pem / PowerShell)') }}">
                        <i class="fas fa-key"></i><span class="d-none d-md-inline ms-1">{{ __('SSH .pem') }}</span>
                    </button>
                    <button type="button" class="btn btn-sm rounded-pill px-wt-hdr-btn" id="pxWebTermFullscreenBtn" title="{{ __('Buka Fullscreen di Tab Baru') }}">
                        <i class="fas fa-up-right-from-square"></i><span class="d-none d-md-inline ms-1">{{ __('Fullscreen') }}</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-2 px-md-3 fw-semibold" style="font-size: 0.74rem; min-height: 32px;" id="pxWebTermDisconnectBtn" title="{{ __('Putuskan Sesi') }}">
                        <i class="fas fa-power-off"></i><span class="d-none d-sm-inline ms-1">{{ __('Putuskan') }}</span>
                    </button>
                    <button type="button" class="px-wt-close" data-bs-dismiss="modal" aria-label="Close" title="{{ __('Tutup') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="px-wt-subbar px-xterm-toolbar">
                <div class="px-wt-keys-scroll">
                    <button type="button" class="btn px-WebKey px-WebKey-menu" data-key="menu&#10;"><i class="fas fa-bars me-1"></i>menu</button>
                    <button type="button" class="btn px-WebKey px-WebKey-warn" data-ctrl="c">Ctrl+C</button>
                    <button type="button" class="btn px-WebKey" data-ctrl="d">Ctrl+D</button>
                    <button type="button" class="btn px-WebKey" data-ctrl="l">Clear</button>
                    <button type="button" class="btn px-WebKey" data-key="&#9;">Tab</button>
                    <button type="button" class="btn px-WebKey" data-key="&#27;">Esc</button>
                    <button type="button" class="btn px-WebKey" data-key="&#27;[A" aria-label="Up">&uarr;</button>
                    <button type="button" class="btn px-WebKey" data-key="&#27;[B" aria-label="Down">&darr;</button>
                    <button type="button" class="btn px-WebKey" data-key="&#13;" title="Enter">Enter &crarr;</button>
                    <span class="mx-1" style="border-left: 1px solid rgba(148,163,184,0.22); height: 18px; flex-shrink: 0;"></span>
                    <button type="button" class="btn px-wt-zoom-btn" id="pxWebTermFontDec" title="{{ __('Perkecil Font Terminal') }}">A-</button>
                    <span id="pxWebTermFontBadge" class="px-wt-font-badge">14px</span>
                    <button type="button" class="btn px-wt-zoom-btn" id="pxWebTermFontInc" title="{{ __('Perbesar Font Terminal') }}">A+</button>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-2.5 fw-semibold d-none flex-shrink-0 ms-auto" style="font-size: 0.72rem; min-height: 32px;" id="pxWebTermReconnectBtn">
                        <i class="fas fa-rotate me-1"></i>{{ __('Sambung Ulang') }}
                    </button>
                </div>
            </div>
            <div class="modal-body px-wt-body">
                <div id="pxWebTermAlert" class="alert alert-danger border-0 rounded-3 small py-2 mb-2 d-none"></div>
                <div id="pxWebTermHost" class="px-xterm-host"></div>
            </div>
        </div>
    </div>
</div>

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
            <div class="modal-footer border-top py-2.5 d-flex justify-content-between flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="pxRemoteUpdateCopyBtn">
                    <i class="fas fa-copy me-1"></i>{{ __('Salin Log') }}
                </button>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-tonal rounded-pill px-3 d-none" id="pxRemoteUpdateBgBtn" data-bs-dismiss="modal">
                        <i class="fas fa-bell me-1"></i>{{ __('Latar Belakang') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 d-none" id="pxRemoteUpdateReloadBtn" onclick="if (window.M3TaskHub && typeof window.M3TaskHub.refreshPageRegions === 'function') { window.M3TaskHub.refreshPageRegions(); bootstrap.Modal.getInstance(document.getElementById('pxRemoteUpdateModal'))?.hide(); } else { window.location.reload(); }">
                        <i class="fas fa-rotate me-1"></i>{{ __('Segarkan Data') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-tonal rounded-pill px-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 2: Ephemeral Admin SSH Support (15 Menit) --}}
<div class="modal fade m3-sheet-modal" id="pxSshSupportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0">
            <div class="m3-sheet-handle d-md-none" aria-hidden="true"></div>
            <div class="modal-header border-bottom py-3">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fas fa-terminal text-body me-1"></i>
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
                            <input type="text" id="pxSshCommandOutput" class="form-control font-monospace bg-body-tertiary" readonly>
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
    const updBgBtn = document.getElementById('pxRemoteUpdateBgBtn');
    const updReloadBtn = document.getElementById('pxRemoteUpdateReloadBtn');

    let updPollHandle = null;
    let updTimerHandle = null;
    let updStartedAtMs = 0;
    let updOffset = 0;
    let updLogUrl = '';
    let updConsecutiveErr = 0;
    let updReconnectNoticeShown = false;
    let updIsRunning = false;
    let updCurrentLabel = 'VPS';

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

    function openRemoteUpdateStreamViewer(opts) {
        if (!updModalEl || !opts || !opts.logUrl) return;
        stopUpdateTimers();
        updOffset = 0;
        updLogUrl = opts.logUrl;
        updConsecutiveErr = 0;
        updReconnectNoticeShown = false;
        updIsRunning = true;
        updCurrentLabel = opts.label || 'VPS';

        updTitle.textContent = 'Remote Update — ' + updCurrentLabel;
        updTarget.textContent = opts.target || '-';
        updJobId.textContent = opts.jobId || '-';
        updVersion.textContent = '-';
        updLog.textContent = '[belajaridn.id] Menyambungkan ulang ke live log stream (' + (opts.jobId || '-') + ')...\n\n';
        updAlert.classList.add('d-none');
        updReloadBtn.classList.add('d-none');
        if (updBgBtn) updBgBtn.classList.remove('d-none');
        setUpdateBadge('bg-primary-subtle text-primary', 'Memuat Log...');
        updTimer.textContent = '00:00';

        bootstrap.Modal.getOrCreateInstance(updModalEl).show();

        updStartedAtMs = Date.now();
        updTimerHandle = setInterval(() => {
            const sec = Math.floor((Date.now() - updStartedAtMs) / 1000);
            updTimer.textContent = String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        }, 1000);

        pollUpdateLog();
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
                updIsRunning = false;
                stopUpdateTimers();
                setUpdateBadge('bg-success text-white', 'Selesai (OK)');
                updReloadBtn.classList.remove('d-none');
                if (updBgBtn) updBgBtn.classList.add('d-none');
                if (window.M3TaskHub) {
                    window.M3TaskHub.syncNow();
                    if (typeof window.M3TaskHub.refreshPageRegions === 'function') {
                        window.M3TaskHub.refreshPageRegions();
                    }
                }
                return;
            }
            if (data.state === 'failed') {
                updIsRunning = false;
                stopUpdateTimers();
                setUpdateBadge('bg-danger text-white', 'Gagal (exit ' + (data.exit_code ?? '?') + ')');
                updAlert.textContent = 'Remote update berakhir dengan exit code ' + (data.exit_code ?? '?') + '. Periksa log terminal di atas.';
                updAlert.classList.remove('d-none');
                if (updBgBtn) updBgBtn.classList.add('d-none');
                if (window.M3TaskHub) window.M3TaskHub.syncNow();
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
                updIsRunning = false;
                stopUpdateTimers();
                setUpdateBadge('bg-danger text-white', 'Koneksi Terputus');
                updAlert.textContent = 'Gagal membaca stream log: ' + (err.message || err);
                updAlert.classList.remove('d-none');
                if (updBgBtn) updBgBtn.classList.add('d-none');
            }
        }
    }

    if (updModalEl) {
        updModalEl.addEventListener('hidden.bs.modal', function () {
            const wasRunning = updIsRunning && Boolean(updLogUrl);
            stopUpdateTimers();
            if (wasRunning && window.M3TaskHub) {
                window.M3TaskHub.syncNow();
                window.M3TaskHub.showToast({
                    type: 'running',
                    title: 'Remote Update — ' + updCurrentLabel,
                    message: 'Tetap berjalan di latar belakang. Pantau progres lewat ikon notifikasi.',
                    actionLabel: 'Pantau',
                    onAction: () => window.M3TaskHub.openHub(),
                });
            }
        });
    }

    function bindM3RemoteUpdateHandler() {
        if (!window.M3TaskHub || typeof window.M3TaskHub.registerExternalHandler !== 'function') return;
        window.M3TaskHub.registerExternalHandler('panel_remote_update', function (task) {
            const meta = (task && task.meta) ? task.meta : {};
            if (meta.log_url) {
                openRemoteUpdateStreamViewer({
                    logUrl: meta.log_url,
                    jobId: meta.job_id || '',
                    label: meta.label || task.title || 'VPS',
                    target: meta.target || '-',
                });
            } else if (task && task.action_url) {
                window.location.href = task.action_url;
            }
        });
    }
    bindM3RemoteUpdateHandler();
    document.addEventListener('DOMContentLoaded', bindM3RemoteUpdateHandler);

    // Auto-open log stream when navigated from Notification Hub on another page
    (function autoOpenFromQuery() {
        try {
            const params = new URLSearchParams(window.location.search);
            const licId = params.get('open_update_license');
            const jobId = params.get('open_update_job');
            if (licId && jobId && /^\d+$/.test(licId)) {
                const logUrlTemplate = @json(route('admin.panel-licenses.remote-update.log', ['id' => '__LIC__', 'jobId' => '__JOB__']));
                const resolvedUrl = logUrlTemplate
                    .replace('__LIC__', encodeURIComponent(licId))
                    .replace('__JOB__', encodeURIComponent(jobId));
                setTimeout(() => {
                    openRemoteUpdateStreamViewer({
                        logUrl: resolvedUrl,
                        jobId: jobId,
                        label: 'VPS #' + licId,
                        target: '-',
                    });
                }, 250);
            }
        } catch (e) {}
    })();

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

    // ================= 3. INTERACTIVE WEB SSH TERMINAL (XTERM.JS + PTY) =================
    const wtModalEl = document.getElementById('pxWebTerminalModal');
    const wtDialogEl = document.getElementById('pxWebTermDialog');
    const wtTitle = document.getElementById('pxWebTermTitle');
    const wtStatus = document.getElementById('pxWebTermStatus');
    const wtTarget = document.getElementById('pxWebTermTarget');
    const wtCountdown = document.getElementById('pxWebTermCountdown');
    const wtAlert = document.getElementById('pxWebTermAlert');
    const wtHost = document.getElementById('pxWebTermHost');
    const wtFullscreenBtn = document.getElementById('pxWebTermFullscreenBtn');
    const wtDisconnectBtn = document.getElementById('pxWebTermDisconnectBtn');
    const wtReconnectBtn = document.getElementById('pxWebTermReconnectBtn');
    const wtExtSshBtn = document.getElementById('pxWebTermExtSshBtn');
    const wtFontDecBtn = document.getElementById('pxWebTermFontDec');
    const wtFontIncBtn = document.getElementById('pxWebTermFontInc');
    const wtFontBadge = document.getElementById('pxWebTermFontBadge');
    const WT_FONT_STORAGE_KEY = 'px_webterm_font_size_v1';

    let wtAssetsPromise = null;
    let wtTerm = null;
    let wtFit = null;
    let wtResizeObserver = null;
    let wtFitDebounce = null;
    let wtFontSize = 14;

    function clampWtCols(cols) {
        return Math.max(40, Math.min(240, parseInt(cols, 10) || 80));
    }

    function clampWtRows(rows) {
        return Math.max(12, Math.min(80, parseInt(rows, 10) || 24));
    }

    function computeOptimalWtFontSize() {
        const vw = window.innerWidth || 1024;
        if (vw < 640) {
            const stored = parseFloat(localStorage.getItem(WT_FONT_STORAGE_KEY + '_m') || '');
            if (stored >= 8 && stored <= 18) return stored;
            const usableW = Math.max(300, (wtHost?.clientWidth || vw) - 16);
            return Math.max(8.5, Math.min(10.5, Math.floor((usableW / (62 * 0.605)) * 2) / 2));
        }
        const stored = parseFloat(localStorage.getItem(WT_FONT_STORAGE_KEY + '_d') || '');
        if (stored >= 10 && stored <= 20) return stored;
        return vw < 992 ? 12 : 14;
    }

    function applyWtFontSize(size, persist) {
        const clamped = Math.max(8, Math.min(20, Math.round(size * 2) / 2));
        wtFontSize = clamped;
        if (wtFontBadge) wtFontBadge.textContent = (Number.isInteger(clamped) ? clamped : clamped.toFixed(1)) + 'px';
        if (persist) {
            const suffix = (window.innerWidth || 1024) < 640 ? '_m' : '_d';
            try { localStorage.setItem(WT_FONT_STORAGE_KEY + suffix, String(clamped)); } catch (_) {}
        }
        if (wtTerm) {
            wtTerm.options.fontSize = clamped;
            scheduleWtFit();
        }
    }

    function scheduleWtFit() {
        if (wtFitDebounce) clearTimeout(wtFitDebounce);
        wtFitDebounce = setTimeout(() => {
            if (wtFit && wtModalEl && wtModalEl.classList.contains('show')) {
                try { wtFit.fit(); } catch (_) {}
            }
        }, 60);
    }

    function syncWtMobileViewport() {
        if (!wtDialogEl || !wtModalEl || !wtModalEl.classList.contains('show')) return;
        if ((window.innerWidth || 1024) < 768 && window.visualViewport) {
            wtDialogEl.style.height = Math.round(window.visualViewport.height) + 'px';
            scheduleWtFit();
        } else {
            wtDialogEl.style.height = '';
        }
    }
    let wtOpenUrl = '';
    let wtFullUrl = '';
    let wtGrantUrl = '';
    let wtRevokeUrl = '';
    let wtLabel = '';
    let wtTargetStr = '';
    let wtIoUrl = '';
    let wtCloseUrl = '';
    let wtOffset = 0;
    let wtExpiresTs = 0;
    let wtAlive = false;
    let wtInFlight = false;
    let wtPendingChunks = [];
    let wtFlushTimer = null;
    let wtPollTimer = null;
    let wtCountdownTimer = null;
    let wtIdleCount = 0;
    let wtLastCols = 0;
    let wtLastRows = 0;
    const textEncoder = new TextEncoder();

    function loadScriptWithFallback(urls) {
        return new Promise((resolve, reject) => {
            let idx = 0;
            function next() {
                if (idx >= urls.length) return reject(new Error('Gagal memuat library xterm.js dari CDN.'));
                const s = document.createElement('script');
                s.src = urls[idx++];
                s.async = true;
                s.onload = () => resolve();
                s.onerror = () => { s.remove(); next(); };
                document.head.appendChild(s);
            }
            next();
        });
    }

    function ensureXtermLoaded() {
        if (window.Terminal && window.FitAddon) return Promise.resolve();
        if (wtAssetsPromise) return wtAssetsPromise;

        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://cdn.jsdelivr.net/npm/@xterm/xterm@5.5.0/css/xterm.min.css';
        document.head.appendChild(css);

        wtAssetsPromise = loadScriptWithFallback([
            'https://cdn.jsdelivr.net/npm/@xterm/xterm@5.5.0/lib/xterm.min.js',
            'https://unpkg.com/@xterm/xterm@5.5.0/lib/xterm.min.js'
        ]).then(() => loadScriptWithFallback([
            'https://cdn.jsdelivr.net/npm/@xterm/addon-fit@0.10.0/lib/addon-fit.min.js',
            'https://unpkg.com/@xterm/addon-fit@0.10.0/lib/addon-fit.min.js'
        ])).catch((err) => {
            wtAssetsPromise = null;
            throw err;
        });

        return wtAssetsPromise;
    }

    function bytesToBase64(bytes) {
        let bin = '';
        for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
        return btoa(bin);
    }

    function base64ToBytes(b64) {
        const bin = atob(b64);
        const arr = new Uint8Array(bin.length);
        for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
        return arr;
    }

    function setWtStatus(cls, text) {
        wtStatus.className = 'badge rounded-pill px-2.5 ' + cls;
        wtStatus.textContent = text;
    }

    function stopWtTimers() {
        if (wtFlushTimer) { clearTimeout(wtFlushTimer); wtFlushTimer = null; }
        if (wtPollTimer) { clearTimeout(wtPollTimer); wtPollTimer = null; }
        if (wtCountdownTimer) { clearInterval(wtCountdownTimer); wtCountdownTimer = null; }
    }

    function queueTerminalInput(str) {
        if (!wtAlive || !wtIoUrl || !str) return;
        wtPendingChunks.push(textEncoder.encode(str));
        wtIdleCount = 0;
        if (!wtFlushTimer && !wtInFlight) {
            wtFlushTimer = setTimeout(() => {
                wtFlushTimer = null;
                runWtIoCycle();
            }, 40);
        }
    }

    function scheduleNextWtPoll() {
        if (!wtAlive || !wtIoUrl) return;
        if (wtPollTimer) clearTimeout(wtPollTimer);
        if (wtPendingChunks.length > 0) {
            wtPollTimer = setTimeout(runWtIoCycle, 30);
            return;
        }
        const delay = wtIdleCount >= 6 ? 850 : (wtIdleCount >= 2 ? 500 : 320);
        wtPollTimer = setTimeout(runWtIoCycle, delay);
    }

    async function runWtIoCycle() {
        if (!wtAlive || !wtIoUrl || wtInFlight) return;
        if (wtPollTimer) { clearTimeout(wtPollTimer); wtPollTimer = null; }
        wtInFlight = true;

        let inputB64 = '';
        if (wtPendingChunks.length > 0) {
            const totalLen = wtPendingChunks.reduce((acc, u) => acc + u.length, 0);
            const merged = new Uint8Array(totalLen);
            let pos = 0;
            for (const u of wtPendingChunks) { merged.set(u, pos); pos += u.length; }
            wtPendingChunks = [];
            inputB64 = bytesToBase64(merged);
        }

        const payload = { offset: wtOffset, input_b64: inputB64 };
        if (wtTerm) {
            const curCols = clampWtCols(wtTerm.cols);
            const curRows = clampWtRows(wtTerm.rows);
            if (curCols !== wtLastCols || curRows !== wtLastRows) {
                payload.cols = curCols;
                payload.rows = curRows;
            }
        }

        try {
            const resp = await fetch(wtIoUrl, {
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
                throw new Error(data.message || ('Koneksi terminal terputus (HTTP ' + resp.status + ')'));
            }

            if (payload.cols && payload.rows) {
                wtLastCols = payload.cols;
                wtLastRows = payload.rows;
            }
            if (typeof data.next_offset === 'number') wtOffset = data.next_offset;
            if (data.expires_ts) wtExpiresTs = parseInt(data.expires_ts, 10);

            if (data.output_b64) {
                wtIdleCount = 0;
                const bytes = base64ToBytes(data.output_b64);
                if (bytes.length > 0 && wtTerm) wtTerm.write(bytes);
            } else if (!inputB64) {
                wtIdleCount++;
            }

            if (!data.alive) {
                wtAlive = false;
                stopWtTimers();
                setWtStatus('bg-warning text-dark', 'Shell Berakhir');
                wtReconnectBtn.classList.remove('d-none');
                if (wtTerm) wtTerm.writeln('\r\n\x1b[33m[Sesi shell telah berakhir (exit=' + (data.exit_code ?? 0) + '). Klik Sambung Ulang jika ingin membuka sesi baru.]\x1b[0m');
                return;
            }
        } catch (err) {
            wtAlive = false;
            stopWtTimers();
            setWtStatus('bg-danger', 'Terputus');
            wtAlert.textContent = err.message || String(err);
            wtAlert.classList.remove('d-none');
            wtReconnectBtn.classList.remove('d-none');
        } finally {
            wtInFlight = false;
            if (wtAlive) scheduleNextWtPoll();
        }
    }

    async function closeWtSession(useKeepalive) {
        const url = wtCloseUrl;
        wtAlive = false;
        wtIoUrl = '';
        wtCloseUrl = '';
        wtPendingChunks = [];
        stopWtTimers();
        if (!url) return;
        try {
            await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                keepalive: !!useKeepalive
            });
        } catch (_) {}
    }

    async function startWebTerminalConnection() {
        await closeWtSession(false);
        wtAlert.classList.add('d-none');
        wtReconnectBtn.classList.add('d-none');
        setWtStatus('bg-info text-dark', 'Menghubungkan...');

        try {
            await ensureXtermLoaded();
        } catch (err) {
            setWtStatus('bg-danger', 'Gagal Memuat Terminal');
            wtAlert.textContent = err.message;
            wtAlert.classList.remove('d-none');
            return;
        }

        wtFontSize = computeOptimalWtFontSize();
        if (wtFontBadge) wtFontBadge.textContent = (Number.isInteger(wtFontSize) ? wtFontSize : wtFontSize.toFixed(1)) + 'px';

        if (!wtTerm) {
            wtHost.innerHTML = '';
            wtTerm = new window.Terminal({
                cursorBlink: true,
                fontSize: wtFontSize,
                lineHeight: 1.15,
                letterSpacing: 0,
                fontFamily: '"Cascadia Mono", "JetBrains Mono", "Consolas", "Courier New", monospace',
                theme: {
                    background: '#090e1a',
                    foreground: '#e2e8f0',
                    cursor: '#38bdf8',
                    selectionBackground: 'rgba(56, 189, 248, 0.35)'
                },
                scrollback: 3000,
                convertEol: false
            });
            const FitCtor = window.FitAddon.FitAddon || window.FitAddon;
            wtFit = new FitCtor();
            wtTerm.loadAddon(wtFit);
            wtTerm.open(wtHost);
            wtTerm.onData((d) => queueTerminalInput(d));

            if (window.ResizeObserver) {
                wtResizeObserver = new ResizeObserver(() => scheduleWtFit());
                wtResizeObserver.observe(wtHost);
            }
        } else {
            wtTerm.options.fontSize = wtFontSize;
            wtTerm.reset();
        }

        try { wtFit.fit(); } catch (_) {}
        const initCols = clampWtCols(wtTerm.cols || 80);
        const initRows = clampWtRows(wtTerm.rows || 24);
        wtTerm.writeln('\x1b[36m[belajaridn.id] Membuka PTY root terenkripsi (HMAC-SHA256) ke ' + wtTargetStr + '...\x1b[0m');

        try {
            const resp = await fetch(wtOpenUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ cols: initCols, rows: initRows, ttl_minutes: 15 })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.ok || !data.io_url) {
                throw new Error(data.message || ('Gagal membuka Web Terminal (HTTP ' + resp.status + ')'));
            }

            wtIoUrl = data.io_url;
            wtCloseUrl = data.close_url || '';
            wtOffset = 0;
            wtExpiresTs = parseInt(data.expires_ts || '0', 10);
            wtLastCols = data.cols || initCols;
            wtLastRows = data.rows || initRows;
            wtIdleCount = 0;
            wtAlive = true;

            if (data.hostname) wtTarget.textContent = data.hostname + ' (' + wtTargetStr + ')';
            setWtStatus('bg-success', 'Terhubung');
            wtTerm.writeln('\x1b[32m[Terhubung ke ' + (data.hostname || wtTargetStr) + ' — ketik "menu" untuk PanelXray]\x1b[0m\r\n');
            wtTerm.focus();

            const tick = () => {
                const rem = Math.max(0, wtExpiresTs - Math.floor(Date.now() / 1000));
                wtCountdown.textContent = String(Math.floor(rem / 60)).padStart(2, '0') + ':' + String(rem % 60).padStart(2, '0');
                if (rem <= 0 && wtAlive) {
                    closeWtSession(false);
                    setWtStatus('bg-warning text-dark', 'Kedaluwarsa');
                    wtReconnectBtn.classList.remove('d-none');
                }
            };
            tick();
            wtCountdownTimer = setInterval(tick, 1000);
            runWtIoCycle();
        } catch (err) {
            setWtStatus('bg-danger', 'Gagal Terhubung');
            wtAlert.textContent = err.message || String(err);
            wtAlert.classList.remove('d-none');
            wtReconnectBtn.classList.remove('d-none');
        }
    }

    if (wtModalEl) {
        wtModalEl.addEventListener('shown.bs.modal', () => {
            syncWtMobileViewport();
            if (wtFit) { try { wtFit.fit(); } catch (_) {} }
            if (wtTerm) wtTerm.focus();
        });
        wtModalEl.addEventListener('hidden.bs.modal', () => {
            if (wtDialogEl) wtDialogEl.style.height = '';
            closeWtSession(false);
        });
    }
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncWtMobileViewport);
    }
    if (wtFontDecBtn) {
        wtFontDecBtn.addEventListener('click', () => { applyWtFontSize(wtFontSize - 1, true); if (wtTerm) wtTerm.focus(); });
    }
    if (wtFontIncBtn) {
        wtFontIncBtn.addEventListener('click', () => { applyWtFontSize(wtFontSize + 1, true); if (wtTerm) wtTerm.focus(); });
    }
    window.addEventListener('pagehide', () => closeWtSession(true));

    if (wtFullscreenBtn) {
        wtFullscreenBtn.addEventListener('click', async () => {
            if (!wtFullUrl) return;
            window.open(wtFullUrl, '_blank', 'noopener');
            await closeWtSession(false);
            bootstrap.Modal.getOrCreateInstance(wtModalEl).hide();
        });
    }
    if (wtDisconnectBtn) {
        wtDisconnectBtn.addEventListener('click', async () => {
            await closeWtSession(false);
            setWtStatus('bg-secondary', 'Diputuskan');
            wtReconnectBtn.classList.remove('d-none');
            if (wtTerm) wtTerm.writeln('\r\n\x1b[33m[Koneksi diputuskan oleh Admin.]\x1b[0m');
        });
    }
    if (wtReconnectBtn) {
        wtReconnectBtn.addEventListener('click', () => startWebTerminalConnection());
    }
    if (wtExtSshBtn) {
        wtExtSshBtn.addEventListener('click', () => {
            bootstrap.Modal.getOrCreateInstance(wtModalEl).hide();
            sshGrantUrl = wtGrantUrl;
            sshRevokeUrl = wtRevokeUrl;
            resetSshModalUI();
            sshTitle.textContent = 'Akses SSH Support — ' + wtLabel;
            sshTargetLabel.textContent = wtTargetStr;
            bootstrap.Modal.getOrCreateInstance(sshModalEl).show();
        });
    }

    document.querySelectorAll('.px-WebKey').forEach((btn) => {
        btn.addEventListener('click', () => {
            const ctrl = btn.getAttribute('data-ctrl');
            if (ctrl) {
                const code = ctrl.toLowerCase().charCodeAt(0) - 96;
                if (code > 0 && code < 27) queueTerminalInput(String.fromCharCode(code));
            } else {
                const raw = btn.getAttribute('data-key');
                if (raw) queueTerminalInput(raw);
            }
            if (wtTerm) wtTerm.focus();
        });
    });

    // ================= GLOBAL CLICK DELEGATION =================
    document.addEventListener('click', async function (ev) {
        const wtBtn = ev.target.closest('.btn-px-web-term');
        if (wtBtn && wtModalEl) {
            ev.preventDefault();
            wtOpenUrl = wtBtn.getAttribute('data-open-url') || '';
            wtFullUrl = wtBtn.getAttribute('data-full-url') || '';
            wtGrantUrl = wtBtn.getAttribute('data-grant-url') || '';
            wtRevokeUrl = wtBtn.getAttribute('data-revoke-url') || '';
            wtLabel = wtBtn.getAttribute('data-label') || 'VPS';
            wtTargetStr = wtBtn.getAttribute('data-target') || '-';

            wtTitle.textContent = 'Terminal SSH — ' + wtLabel;
            wtTarget.textContent = wtTargetStr;
            wtExtSshBtn.classList.toggle('d-none', !wtGrantUrl);
            wtFullscreenBtn.classList.toggle('d-none', !wtFullUrl);
            bootstrap.Modal.getOrCreateInstance(wtModalEl).show();
            startWebTerminalConnection();
            return;
        }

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
            updIsRunning = true;
            updCurrentLabel = label;
            updTitle.textContent = 'Remote Update — ' + label;
            updTarget.textContent = target;
            updJobId.textContent = '-';
            updVersion.textContent = '-';
            updLog.textContent = '[belajaridn.id] Mengirim perintah POST /_px/remote-update (HMAC-SHA256) ke ' + target + '...\n';
            updAlert.classList.add('d-none');
            updReloadBtn.classList.add('d-none');
            if (updBgBtn) updBgBtn.classList.remove('d-none');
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
                if (window.M3TaskHub) window.M3TaskHub.syncNow();
                pollUpdateLog();
            } catch (err) {
                updIsRunning = false;
                if (updBgBtn) updBgBtn.classList.add('d-none');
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
