<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Terminal SSH — {{ $license->label }} ({{ $targetDisplay }})</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@xterm/xterm@5.5.0/css/xterm.min.css">
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: #090e1a;
            color: #e2e8f0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            flex-direction: column;
        }
        .term-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding: 10px 16px;
            background: #0f172a;
            border-bottom: 1px solid rgba(148, 163, 184, 0.18);
            flex-shrink: 0;
        }
        .term-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .term-brand-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #f8fafc;
            white-space: nowrap;
        }
        .term-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .pill-connecting { background: rgba(56, 189, 248, 0.18); color: #7dd3fc; }
        .pill-connected  { background: rgba(34, 197, 94, 0.18); color: #4ade80; }
        .pill-warn       { background: rgba(250, 204, 21, 0.18); color: #fde047; }
        .pill-error      { background: rgba(239, 68, 68, 0.22); color: #fca5a5; }
        .pill-muted      { background: rgba(148, 163, 184, 0.16); color: #cbd5e1; }
        .term-target {
            font-family: "Cascadia Mono", "Consolas", "Courier New", monospace;
            font-size: 0.78rem;
            color: #94a3b8;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .term-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .term-countdown {
            font-family: "Cascadia Mono", "Consolas", monospace;
            font-size: 0.8rem;
            font-weight: 700;
            color: #fbbf24;
            padding: 3px 9px;
            border-radius: 999px;
            background: rgba(251, 191, 36, 0.12);
            border: 1px solid rgba(251, 191, 36, 0.25);
        }
        .term-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: #1e293b;
            color: #e2e8f0;
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .term-btn:hover { background: #334155; border-color: rgba(148, 163, 184, 0.5); }
        .term-btn-danger { background: #dc2626; border-color: #dc2626; color: #fff; }
        .term-btn-danger:hover { background: #b91c1c; border-color: #b91c1c; }
        .term-btn-primary { background: #0284c7; border-color: #0284c7; color: #fff; }
        .term-btn-primary:hover { background: #0369a1; border-color: #0369a1; }
        .term-subbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 6px;
            padding: 6px 16px;
            background: #0c1324;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            flex-shrink: 0;
        }
        .term-keys {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .key-btn {
            border: 1px solid rgba(148, 163, 184, 0.22);
            background: rgba(30, 41, 59, 0.85);
            color: #cbd5e1;
            border-radius: 6px;
            padding: 3px 9px;
            font-size: 0.72rem;
            font-weight: 600;
            font-family: "Cascadia Mono", "Consolas", monospace;
            cursor: pointer;
        }
        .key-btn:hover { background: #334155; color: #fff; }
        .key-btn-green { border-color: rgba(34, 197, 94, 0.4); color: #4ade80; }
        .key-btn-amber { border-color: rgba(251, 191, 36, 0.4); color: #fbbf24; }
        .term-alert {
            margin: 8px 16px 0;
            padding: 8px 12px;
            border-radius: 8px;
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fecaca;
            font-size: 0.8rem;
            display: none;
            flex-shrink: 0;
        }
        .term-stage {
            flex: 1 1 auto;
            min-height: 0;
            padding: 10px 14px 12px;
            display: flex;
            flex-direction: column;
        }
        #fullTermHost {
            flex: 1 1 auto;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }
        #fullTermHost .xterm-viewport::-webkit-scrollbar { width: 8px; }
        #fullTermHost .xterm-viewport::-webkit-scrollbar-track { background: #090e1a; }
        #fullTermHost .xterm-viewport::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        #fullTermHost .xterm-viewport::-webkit-scrollbar-thumb:hover { background: #475569; }
        .d-none { display: none !important; }
    </style>
</head>
<body>
    <header class="term-topbar">
        <div class="term-brand">
            <i class="fas fa-terminal" style="color:#4ade80;"></i>
            <span class="term-brand-title">Terminal SSH — {{ $license->label }}</span>
            <span id="ftStatus" class="term-pill pill-connecting">Menghubungkan...</span>
            <span id="ftTarget" class="term-target">{{ $targetDisplay }}</span>
        </div>
        <div class="term-controls">
            <span id="ftCountdown" class="term-countdown">15:00</span>
            <button type="button" id="ftReconnectBtn" class="term-btn term-btn-primary d-none">
                <i class="fas fa-rotate"></i> Sambung Ulang
            </button>
            <button type="button" id="ftDisconnectBtn" class="term-btn term-btn-danger">
                <i class="fas fa-power-off"></i> Putuskan
            </button>
        </div>
    </header>

    <div class="term-subbar">
        <div class="term-keys">
            <button type="button" class="key-btn key-btn-green ft-key" data-key="menu&#10;"><i class="fas fa-bars"></i> menu</button>
            <button type="button" class="key-btn key-btn-amber ft-key" data-ctrl="c">Ctrl+C</button>
            <button type="button" class="key-btn ft-key" data-ctrl="d">Ctrl+D</button>
            <button type="button" class="key-btn ft-key" data-ctrl="l">Clear</button>
            <button type="button" class="key-btn ft-key" data-key="&#9;">Tab</button>
            <button type="button" class="key-btn ft-key" data-key="&#27;">Esc</button>
            <button type="button" class="key-btn ft-key" data-key="&#27;[A">&uarr;</button>
            <button type="button" class="key-btn ft-key" data-key="&#27;[B">&darr;</button>
        </div>
        <div style="font-size:0.72rem;color:#64748b;">
            {{ $license->license_key }} &bull; Fullscreen Web PTY
        </div>
    </div>

    <div id="ftAlert" class="term-alert"></div>

    <main class="term-stage">
        <div id="fullTermHost"></div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/@xterm/xterm@5.5.0/lib/xterm.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@xterm/addon-fit@0.10.0/lib/addon-fit.min.js"></script>
    <script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const openUrl = @js($openUrl);
        const targetLabel = @js($targetDisplay);

        const statusEl = document.getElementById('ftStatus');
        const targetEl = document.getElementById('ftTarget');
        const countdownEl = document.getElementById('ftCountdown');
        const alertEl = document.getElementById('ftAlert');
        const hostEl = document.getElementById('fullTermHost');
        const reconnectBtn = document.getElementById('ftReconnectBtn');
        const disconnectBtn = document.getElementById('ftDisconnectBtn');

        const textEncoder = new TextEncoder();
        let term = null;
        let fitAddon = null;
        let ioUrl = '';
        let closeUrl = '';
        let offset = 0;
        let expiresTs = 0;
        let alive = false;
        let inFlight = false;
        let pendingChunks = [];
        let flushTimer = null;
        let pollTimer = null;
        let countdownTimer = null;
        let idleCount = 0;
        let lastCols = 0;
        let lastRows = 0;

        function setStatus(cls, text) {
            statusEl.className = 'term-pill ' + cls;
            statusEl.textContent = text;
        }
        function showAlert(msg) {
            if (!msg) { alertEl.style.display = 'none'; alertEl.textContent = ''; return; }
            alertEl.textContent = msg;
            alertEl.style.display = 'block';
        }
        function stopTimers() {
            if (flushTimer) { clearTimeout(flushTimer); flushTimer = null; }
            if (pollTimer) { clearTimeout(pollTimer); pollTimer = null; }
            if (countdownTimer) { clearInterval(countdownTimer); countdownTimer = null; }
        }
        function bytesToB64(bytes) {
            let bin = '';
            for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin);
        }
        function b64ToBytes(b64) {
            const bin = atob(b64);
            const arr = new Uint8Array(bin.length);
            for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
            return arr;
        }

        function queueInput(str) {
            if (!alive || !ioUrl || !str) return;
            pendingChunks.push(textEncoder.encode(str));
            idleCount = 0;
            if (!flushTimer && !inFlight) {
                flushTimer = setTimeout(() => { flushTimer = null; runIo(); }, 40);
            }
        }

        function schedulePoll() {
            if (!alive || !ioUrl) return;
            if (pollTimer) clearTimeout(pollTimer);
            if (pendingChunks.length > 0) {
                pollTimer = setTimeout(runIo, 30);
                return;
            }
            const delay = idleCount >= 6 ? 850 : (idleCount >= 2 ? 500 : 320);
            pollTimer = setTimeout(runIo, delay);
        }

        async function runIo() {
            if (!alive || !ioUrl || inFlight) return;
            if (pollTimer) { clearTimeout(pollTimer); pollTimer = null; }
            inFlight = true;

            let inputB64 = '';
            if (pendingChunks.length > 0) {
                const len = pendingChunks.reduce((a, b) => a + b.length, 0);
                const merged = new Uint8Array(len);
                let pos = 0;
                for (const c of pendingChunks) { merged.set(c, pos); pos += c.length; }
                pendingChunks = [];
                inputB64 = bytesToB64(merged);
            }

            const payload = { offset: offset, input_b64: inputB64 };
            if (term && (term.cols !== lastCols || term.rows !== lastRows)) {
                payload.cols = term.cols;
                payload.rows = term.rows;
            }

            try {
                const resp = await fetch(ioUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });
                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.ok) throw new Error(data.message || ('Koneksi terputus (HTTP ' + resp.status + ')'));

                if (payload.cols && payload.rows) { lastCols = payload.cols; lastRows = payload.rows; }
                if (typeof data.next_offset === 'number') offset = data.next_offset;
                if (data.expires_ts) expiresTs = parseInt(data.expires_ts, 10);

                if (data.output_b64) {
                    idleCount = 0;
                    const bytes = b64ToBytes(data.output_b64);
                    if (bytes.length > 0 && term) term.write(bytes);
                } else if (!inputB64) {
                    idleCount++;
                }

                if (!data.alive) {
                    alive = false;
                    stopTimers();
                    setStatus('pill-warn', 'Shell Berakhir');
                    reconnectBtn.classList.remove('d-none');
                    term.writeln('\r\n\x1b[33m[Shell selesai (exit=' + (data.exit_code ?? 0) + '). Klik Sambung Ulang untuk membuka sesi baru.]\x1b[0m');
                    return;
                }
            } catch (err) {
                alive = false;
                stopTimers();
                setStatus('pill-error', 'Terputus');
                showAlert(err.message || String(err));
                reconnectBtn.classList.remove('d-none');
            } finally {
                inFlight = false;
                if (alive) schedulePoll();
            }
        }

        async function closeSession(keepalive) {
            const url = closeUrl;
            alive = false;
            ioUrl = '';
            closeUrl = '';
            pendingChunks = [];
            stopTimers();
            if (!url) return;
            try {
                await fetch(url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    keepalive: !!keepalive
                });
            } catch (_) {}
        }

        async function connect() {
            await closeSession(false);
            showAlert('');
            reconnectBtn.classList.add('d-none');
            setStatus('pill-connecting', 'Menghubungkan...');

            if (!window.Terminal || !window.FitAddon) {
                setStatus('pill-error', 'CDN xterm.js Gagal');
                showAlert('Gagal memuat library xterm.js. Periksa koneksi internet browser Anda lalu muat ulang tab.');
                return;
            }

            if (!term) {
                term = new window.Terminal({
                    cursorBlink: true,
                    fontSize: 14,
                    lineHeight: 1.15,
                    letterSpacing: 0,
                    fontFamily: '"Cascadia Mono", "JetBrains Mono", "Consolas", "Courier New", monospace',
                    theme: {
                        background: '#090e1a',
                        foreground: '#e2e8f0',
                        cursor: '#38bdf8',
                        selectionBackground: 'rgba(56, 189, 248, 0.35)'
                    },
                    scrollback: 5000
                });
                const FitCtor = window.FitAddon.FitAddon || window.FitAddon;
                fitAddon = new FitCtor();
                term.loadAddon(fitAddon);
                term.open(hostEl);
                term.onData((d) => queueInput(d));
                window.addEventListener('resize', () => { try { fitAddon.fit(); } catch (_) {} });
            } else {
                term.reset();
            }

            try { fitAddon.fit(); } catch (_) {}
            const cols = Math.max(40, Math.min(240, term.cols || 140));
            const rows = Math.max(12, Math.min(80, term.rows || 40));
            term.writeln('\x1b[36m[belajaridn.id] Membuka Fullscreen Web PTY (HMAC-SHA256) ke ' + targetLabel + '...\x1b[0m');

            try {
                const resp = await fetch(openUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ cols: cols, rows: rows, ttl_minutes: 15 })
                });
                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.ok || !data.io_url) {
                    throw new Error(data.message || ('Gagal membuka terminal (HTTP ' + resp.status + ')'));
                }

                ioUrl = data.io_url;
                closeUrl = data.close_url || '';
                offset = 0;
                expiresTs = parseInt(data.expires_ts || '0', 10);
                lastCols = data.cols || cols;
                lastRows = data.rows || rows;
                idleCount = 0;
                alive = true;

                if (data.hostname) targetEl.textContent = data.hostname + ' (' + targetLabel + ')';
                setStatus('pill-connected', 'Terhubung');
                term.writeln('\x1b[32m[Terhubung — ketik "menu" untuk PanelXray]\x1b[0m\r\n');
                term.focus();

                const tick = () => {
                    const rem = Math.max(0, expiresTs - Math.floor(Date.now() / 1000));
                    countdownEl.textContent = String(Math.floor(rem / 60)).padStart(2, '0') + ':' + String(rem % 60).padStart(2, '0');
                    if (rem <= 0 && alive) {
                        closeSession(false);
                        setStatus('pill-warn', 'Kedaluwarsa');
                        reconnectBtn.classList.remove('d-none');
                    }
                };
                tick();
                countdownTimer = setInterval(tick, 1000);
                runIo();
            } catch (err) {
                setStatus('pill-error', 'Gagal');
                showAlert(err.message || String(err));
                reconnectBtn.classList.remove('d-none');
            }
        }

        disconnectBtn.addEventListener('click', async () => {
            await closeSession(false);
            setStatus('pill-muted', 'Diputuskan');
            reconnectBtn.classList.remove('d-none');
            if (term) term.writeln('\r\n\x1b[33m[Koneksi diputuskan oleh Admin.]\x1b[0m');
        });
        reconnectBtn.addEventListener('click', connect);
        window.addEventListener('pagehide', () => closeSession(true));

        document.querySelectorAll('.ft-key').forEach((btn) => {
            btn.addEventListener('click', () => {
                const ctrl = btn.getAttribute('data-ctrl');
                if (ctrl) {
                    const code = ctrl.toLowerCase().charCodeAt(0) - 96;
                    if (code > 0 && code < 27) queueInput(String.fromCharCode(code));
                } else {
                    const raw = btn.getAttribute('data-key');
                    if (raw) queueInput(raw);
                }
                if (term) term.focus();
            });
        });

        connect();
    })();
    </script>
</body>
</html>
