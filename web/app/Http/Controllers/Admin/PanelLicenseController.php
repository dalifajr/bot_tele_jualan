<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BackgroundTaskController;
use App\Http\Controllers\Controller;
use App\Models\PanelLicense;
use App\Models\PanelRelease;
use App\Models\User;
use App\Services\BackgroundTaskService;
use App\Services\PanelLicense\PanelLicenseCryptoService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PanelLicenseController extends Controller
{
    public function __construct(
        protected PanelLicenseService $licenseService,
        protected PanelLicenseCryptoService $crypto
    ) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['licenses', 'releases', 'security'], true)
            ? (string) $request->query('tab')
            : 'licenses';

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $licenses = PanelLicense::with(['user', 'logs' => fn ($q) => $q->limit(8)])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('label', 'like', "%{$search}%")
                        ->orWhere('license_key', 'like', "%{$search}%")
                        ->orWhere('allowed_ip', 'like', "%{$search}%")
                        ->orWhere('watermark_code', 'like', "%{$search}%");
                });
            })
            ->when(in_array($statusFilter, ['active', 'suspended', 'revoked'], true), fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $installCommands = [];
        foreach ($licenses as $lic) {
            $installCommands[$lic->id] = $this->licenseService->buildInstallCommand($lic);
        }

        $releases = PanelRelease::orderByDesc('is_active')
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->get();

        $users = User::select('id', 'full_name', 'username', 'email')
            ->orderBy('full_name')
            ->limit(100)
            ->get();

        $stats = [
            'total' => PanelLicense::count(),
            'active' => PanelLicense::where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->count(),
            'revoked' => PanelLicense::whereIn('status', ['suspended', 'revoked'])->count(),
            'releases' => $releases->count(),
            'active_version' => optional($releases->firstWhere('is_active', true))->version,
        ];

        $hasKeys = $this->crypto->hasKeys();
        $publicKeyPem = $hasKeys ? $this->crypto->getPublicKeyPem() : '';
        $hasPublishToken = $this->crypto->hasPublishToken();
        $publishTokenPreview = $this->crypto->getPublishTokenPreview();

        return view('admin.panel_licenses.index', [
            'tab' => $tab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'licenses' => $licenses,
            'installCommands' => $installCommands,
            'releases' => $releases,
            'users' => $users,
            'stats' => $stats,
            'hasKeys' => $hasKeys,
            'publicKeyPem' => $publicKeyPem,
            'hasPublishToken' => $hasPublishToken,
            'publishTokenPreview' => $publishTokenPreview,
            'autoRevokeOnTamper' => $this->licenseService->isAutoRevokeOnTamperEnabled(),
            'freshPublishToken' => session('fresh_publish_token'),
            'traceResult' => session('trace_result'),
            'traceQuery' => session('trace_query'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'allowed_ip' => ['nullable', 'ip'],
            'duration_mode' => ['required', 'in:days,lifetime'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'max_ip_changes' => ['nullable', 'integer', 'min:0', 'max:50'],
            'max_installs' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['duration_mode'] === 'lifetime') {
            $validated['duration_days'] = null;
        } else {
            $validated['duration_days'] = max(1, (int) ($validated['duration_days'] ?? 30));
        }

        $license = $this->licenseService->createLicense($validated);

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'licenses'])
            ->with('success', "Lisensi {$license->license_key} ({$license->label}) berhasil dibuat. Watermark: {$license->watermark_code}");
    }

    public function extend(Request $request, int $id): RedirectResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'mode' => ['required', 'in:add_days,lifetime'],
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        if ($validated['mode'] === 'lifetime') {
            $license->expires_at = null;
        } else {
            $days = max(1, (int) ($validated['days'] ?? 30));
            $base = ($license->expires_at && $license->expires_at->isFuture()) ? $license->expires_at : now();
            $license->expires_at = $base->copy()->addDays($days)->endOfDay();
        }

        if ($license->status === PanelLicense::STATUS_SUSPENDED) {
            $license->status = PanelLicense::STATUS_ACTIVE;
        }
        $license->save();
        $push = $this->licenseService->pushInstantSyncToServers($license);
        $pushNote = $push['synced'] > 0
            ? ' Push-sync instan terkirim ke ' . $push['synced'] . ' server (' . implode(', ', $push['servers']) . ').'
            : '';

        return back()->with('success', "Masa aktif lisensi {$license->license_key} berhasil diperbarui.{$pushNote}");
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,revoked'],
        ]);

        $license->status = $validated['status'];
        $license->save();
        $push = $this->licenseService->pushInstantSyncToServers($license);
        $pushNote = $push['synced'] > 0
            ? ' Push-sync instan terkirim ke ' . $push['synced'] . ' server (' . implode(', ', $push['servers']) . ').'
            : ($push['matched'] > 0 ? ' Server akan ikut tersinkron otomatis via cron 1-menit.' : '');

        return back()->with('success', "Status lisensi {$license->license_key} diubah menjadi {$license->status}.{$pushNote}");
    }

    public function resetBinding(Request $request, int $id): RedirectResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'new_ip' => ['nullable', 'ip'],
            'count_quota' => ['nullable', 'boolean'],
        ]);

        // Snapshot previous target before clearing allowed_ip/machine_id_hash so old VPS gets notified immediately
        $previousTarget = clone $license;

        $updated = $this->licenseService->resetBinding(
            $license,
            (bool) ($validated['count_quota'] ?? false),
            $validated['new_ip'] ?? null
        );

        $push = $this->licenseService->pushInstantSyncToServers($previousTarget);
        $pushNote = $push['synced'] > 0
            ? ' Push-sync instan terkirim ke VPS lama (' . implode(', ', $push['servers']) . ').'
            : '';

        return back()->with('success', "Ikatan IP & Machine ID untuk {$updated->license_key} berhasil direset.{$pushNote}");
    }

    public function pushSync(int $id): RedirectResponse
    {
        $license = PanelLicense::findOrFail($id);
        $push = $this->licenseService->pushInstantSyncToServers($license);

        if ($push['synced'] > 0) {
            return back()->with(
                'success',
                "Push-sync instan untuk {$license->license_key} terkirim ke " . implode(', ', $push['servers']) . '.'
            );
        }

        return back()->with(
            'error',
            "Push-sync untuk {$license->license_key} gagal tersambung: " . ($push['detail'] ?? 'Target belum siap; cron 1-menit tetap aktif.')
        );
    }

    public function triggerRemoteUpdate(Request $request, int $id, BackgroundTaskService $bgTasks): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $res = $this->licenseService->triggerRemoteUpdate($license, $request->user()?->id);

        if (!$res['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $res['error'] ?: 'Gagal memulai remote update pada VPS target.',
            ], (int) ($res['http_status'] ?: 502));
        }

        $jobId = (string) ($res['data']['job_id'] ?? '');
        $logUrl = route('admin.panel-licenses.remote-update.log', [$license->id, $jobId]);
        $targetStr = (string) ($res['target'] ?? ($license->push_domain ?: $license->allowed_ip ?: $license->label));
        $labelStr = (string) ($license->label ?: $license->license_key);

        $bgTask = null;
        $userId = (int) ($request->user()?->id ?? 0);
        if ($userId > 0 && $jobId !== '') {
            $bgTask = $bgTasks->findByRemoteJob($userId, $license->id, $jobId);
            if (!$bgTask) {
                $bgTask = $bgTasks->start(
                    $userId,
                    'panel_remote_update',
                    __('Remote Update: :label', ['label' => $labelStr]),
                    __('Job diterima VPS (:target). Menjalankan pembaruan PanelXray...', ['target' => $targetStr]),
                    route('admin.panel-licenses.index', [
                        'open_update_license' => $license->id,
                        'open_update_job' => $jobId,
                    ]),
                    __('Buka Log'),
                    [
                        'license_id' => $license->id,
                        'job_id' => $jobId,
                        'label' => $labelStr,
                        'target' => $targetStr,
                        'log_url' => $logUrl,
                    ]
                );
                $bgTasks->updateProgress($bgTask, 5);
            }
        }

        return response()->json([
            'ok' => true,
            'job_id' => $jobId,
            'state' => (string) ($res['data']['state'] ?? 'running'),
            'already_running' => (bool) ($res['data']['already_running'] ?? false),
            'target' => $res['target'],
            'log_url' => $logUrl,
            'task' => $bgTask?->fresh()->toApiArray(),
        ], 202);
    }

    public function streamRemoteUpdateLog(Request $request, int $id, string $jobId, BackgroundTaskService $bgTasks): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $offset = max(0, (int) $request->query('offset', 0));
        $res = $this->licenseService->fetchRemoteUpdateLog($license, $jobId, $offset);

        if (!$res['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $res['error'] ?: 'Gagal mengambil log remote update.',
            ], (int) ($res['http_status'] ?: 502));
        }

        $data = $res['data'];
        $userId = (int) ($request->user()?->id ?? 0);
        if ($userId > 0) {
            $bgTask = $bgTasks->findByRemoteJob($userId, $license->id, $jobId);
            if ($bgTask) {
                BackgroundTaskController::applyRemoteUpdatePollToTask($bgTasks, $bgTask, $data);
            }
        }

        return response()->json([
            'ok' => true,
            'job_id' => (string) ($data['job_id'] ?? $jobId),
            'state' => (string) ($data['state'] ?? 'running'),
            'exit_code' => $data['exit_code'] ?? null,
            'chunk' => (string) ($data['chunk'] ?? ''),
            'next_offset' => (int) ($data['next_offset'] ?? $offset),
            'version' => (string) ($data['version'] ?? ''),
            'started_at' => $data['started_at'] ?? null,
            'finished_at' => $data['finished_at'] ?? null,
        ], 200);
    }

    public function grantSshSupport(Request $request, int $id): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'public_key' => ['nullable', 'string', 'max:2000'],
            'ttl_minutes' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $ttlSeconds = max(60, min(1800, (int) ($validated['ttl_minutes'] ?? 15) * 60));
        $res = $this->licenseService->grantSshSupportSession(
            $license,
            $validated['public_key'] ?? null,
            $ttlSeconds,
            $request->user()?->id
        );

        if (empty($res['ok'])) {
            return response()->json([
                'ok' => false,
                'message' => (string) ($res['error'] ?? 'Gagal mengaktifkan akses SSH Support.'),
            ], (int) ($res['http_status'] ?? 502));
        }

        $sessionId = (string) $res['session_id'];
        return response()->json([
            'ok' => true,
            'session_id' => $sessionId,
            'ssh_host' => $res['ssh_host'],
            'ssh_port' => $res['ssh_port'],
            'ssh_user' => $res['ssh_user'],
            'pubkey_auth' => $res['pubkey_auth'],
            'ttl_seconds' => $res['ttl_seconds'],
            'expires_ts' => $res['expires_ts'],
            'expires_at' => $res['expires_at'],
            'ephemeral' => $res['ephemeral'],
            'key_type' => $res['key_type'],
            'key_filename' => $res['key_filename'],
            'ssh_command' => $res['ssh_command'],
            'download_key_url' => $res['ephemeral']
                ? route('admin.panel-licenses.ssh-support.key', [$license->id, $sessionId])
                : null,
            'revoke_url' => route('admin.panel-licenses.ssh-support.revoke', $license->id),
        ], 200);
    }

    public function downloadSshSupportKey(int $id, string $sessionId): Response
    {
        $license = PanelLicense::findOrFail($id);
        $privateKey = $this->licenseService->getCachedEphemeralSshPrivateKey($license, $sessionId);

        if ($privateKey === null) {
            abort(404, 'Kunci SSH sementara tidak ditemukan atau sudah kedaluwarsa.');
        }

        $filename = 'panelxray-support-' . preg_replace('/[^A-Za-z0-9_-]/', '', $sessionId) . '.pem';

        return response($privateKey, 200, [
            'Content-Type' => 'application/x-pem-file',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }

    public function revokeSshSupport(Request $request, int $id): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'session_id' => ['nullable', 'string', 'max:48'],
        ]);

        $sessionId = trim((string) ($validated['session_id'] ?? 'all')) ?: 'all';
        $res = $this->licenseService->revokeSshSupportSession($license, $sessionId, $request->user()?->id);

        if (empty($res['ok'])) {
            return response()->json([
                'ok' => false,
                'message' => (string) ($res['error'] ?? 'Gagal mencabut akses SSH Support.'),
            ], (int) ($res['http_status'] ?? 502));
        }

        return response()->json([
            'ok' => true,
            'session_id' => $sessionId,
            'removed' => (int) ($res['data']['removed'] ?? 0),
            'message' => 'Akses SSH Support berhasil dicabut dari VPS target.',
        ], 200);
    }

    public function webTerminalPage(int $id): View
    {
        $license = PanelLicense::findOrFail($id);
        $targetDisplay = $license->push_domain ?: ($license->allowed_ip ?: ($license->last_ip ?: $license->label));

        return view('admin.panel_licenses.web_terminal_full', [
            'license' => $license,
            'targetDisplay' => $targetDisplay,
            'openUrl' => route('admin.panel-licenses.web-term.open', $license->id),
        ]);
    }

    public function openWebTerminal(Request $request, int $id): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'cols' => ['nullable', 'integer', 'min:20', 'max:240'],
            'rows' => ['nullable', 'integer', 'min:10', 'max:100'],
            'ttl_minutes' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $res = $this->licenseService->openWebTerminalSession(
            $license,
            (int) ($validated['cols'] ?? 120),
            (int) ($validated['rows'] ?? 32),
            max(60, min(1800, (int) ($validated['ttl_minutes'] ?? 15) * 60)),
            $request->user()?->id
        );

        if (!$res['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $res['error'] ?: 'Gagal membuka sesi Web Terminal pada VPS target.',
            ], (int) ($res['http_status'] ?: 502));
        }

        $data = $res['data'];
        $termId = (string) ($data['term_id'] ?? '');

        return response()->json([
            'ok' => true,
            'term_id' => $termId,
            'hostname' => (string) ($data['hostname'] ?? $res['target'] ?? 'vps'),
            'target' => $res['target'],
            'cols' => (int) ($data['cols'] ?? 120),
            'rows' => (int) ($data['rows'] ?? 32),
            'expires_ts' => (int) ($data['expires_ts'] ?? (time() + 900)),
            'expires_at' => (string) ($data['expires_at'] ?? ''),
            'io_url' => route('admin.panel-licenses.web-term.io', [$license->id, $termId]),
            'close_url' => route('admin.panel-licenses.web-term.close', [$license->id, $termId]),
        ], 200);
    }

    public function webTerminalIo(Request $request, int $id, string $termId): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $validated = $request->validate([
            'offset' => ['nullable', 'integer', 'min:0'],
            'input_b64' => ['nullable', 'string', 'max:12000'],
            'cols' => ['nullable', 'integer', 'min:20', 'max:240'],
            'rows' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $res = $this->licenseService->exchangeWebTerminalIo(
            $license,
            $termId,
            (int) ($validated['offset'] ?? 0),
            (string) ($validated['input_b64'] ?? ''),
            isset($validated['cols']) ? (int) $validated['cols'] : null,
            isset($validated['rows']) ? (int) $validated['rows'] : null
        );

        if (!$res['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $res['error'] ?: 'Sesi Web Terminal terputus.',
            ], (int) ($res['http_status'] ?: 502));
        }

        $data = $res['data'];
        return response()->json([
            'ok' => true,
            'term_id' => (string) ($data['term_id'] ?? $termId),
            'alive' => (bool) ($data['alive'] ?? false),
            'exit_code' => $data['exit_code'] ?? null,
            'output_b64' => (string) ($data['output_b64'] ?? ''),
            'next_offset' => (int) ($data['next_offset'] ?? 0),
            'expires_ts' => (int) ($data['expires_ts'] ?? 0),
        ], 200);
    }

    public function closeWebTerminal(Request $request, int $id, string $termId): JsonResponse
    {
        $license = PanelLicense::findOrFail($id);
        $res = $this->licenseService->closeWebTerminalSession($license, $termId, $request->user()?->id);

        return response()->json([
            'ok' => (bool) ($res['ok'] ?? false),
            'term_id' => $termId,
            'message' => $res['ok'] ? 'Sesi Web Terminal ditutup.' : ($res['error'] ?: 'Sesi sudah berakhir.'),
        ], $res['ok'] ? 200 : (int) ($res['http_status'] ?: 200));
    }

    public function destroy(int $id): RedirectResponse
    {
        $license = PanelLicense::findOrFail($id);
        $key = $license->license_key;
        $license->delete();

        return back()->with('success', "Lisensi {$key} berhasil dihapus permanen.");
    }

    public function storeRelease(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'download_url' => ['required', 'url', 'max:500'],
            'enc_sha256' => ['required', 'string', 'size:64', 'regex:/^[a-fA-F0-9]{64}$/'],
            'plain_sha256' => ['required', 'string', 'size:64', 'regex:/^[a-fA-F0-9]{64}$/'],
            'aes_key' => ['required', 'string', 'min:32', 'max:128'],
            'changelog' => ['nullable', 'string', 'max:2000'],
            'set_active' => ['nullable', 'boolean'],
        ]);

        $this->licenseService->upsertRelease($validated);

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'releases'])
            ->with('success', "Rilis terenkripsi {$validated['version']} berhasil disimpan.");
    }

    public function activateRelease(int $id): RedirectResponse
    {
        $release = PanelRelease::findOrFail($id);

        DB::transaction(function () use ($release) {
            PanelRelease::query()->update(['is_active' => false]);
            $release->is_active = true;
            $release->save();
        });

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'releases'])
            ->with('success', "Rilis aktif dialihkan ke {$release->version}.");
    }

    public function destroyRelease(int $id): RedirectResponse
    {
        $release = PanelRelease::findOrFail($id);
        $ver = $release->version;
        $release->delete();

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'releases'])
            ->with('success', "Rilis {$ver} berhasil dihapus.");
    }

    public function generateKeys(): RedirectResponse
    {
        $this->crypto->generateKeyPair(true);

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'security'])
            ->with('success', 'Pasangan kunci ECDSA P-256 baru berhasil dibuat dan disimpan terenkripsi.');
    }

    public function generatePublishToken(): RedirectResponse
    {
        $token = $this->crypto->generatePublishToken();

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'security'])
            ->with('success', 'Auto-Publish Release Token baru berhasil dibuat. Salin token di bawah sekarang (hanya tampil 1 kali).')
            ->with('fresh_publish_token', $token);
    }

    public function updateTamperPolicy(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('auto_revoke_on_tamper');
        $this->licenseService->setAutoRevokeOnTamper($enabled);

        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'security'])
            ->with(
                'success',
                $enabled
                    ? 'Kebijakan Anti-Tamper diaktifkan: lisensi otomatis di-revoke & alert Telegram dikirim saat file VPS dimodifikasi.'
                    : 'Auto-Revoke Anti-Tamper dinonaktifkan: deteksi tamper tetap dicatat ke log & dikirim ke Telegram Admin.'
            );
    }

    public function traceWatermark(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'snippet' => ['nullable', 'string', 'max:50000'],
            'leak_file' => ['nullable', 'file', 'max:2048'],
        ]);

        $content = (string) ($validated['snippet'] ?? '');
        if ($request->hasFile('leak_file')) {
            $fileContent = @file_get_contents($request->file('leak_file')->getRealPath());
            if (is_string($fileContent)) {
                $content .= "\n" . $fileContent;
            }
        }

        if (trim($content) === '') {
            return redirect()
                ->route('admin.panel-licenses.index', ['tab' => 'security'])
                ->with('error', 'Masukkan kode watermark, potongan script, atau unggah file bocoran terlebih dahulu.');
        }

        $result = $this->licenseService->traceWatermark($content);
        if (!$result) {
            return redirect()
                ->route('admin.panel-licenses.index', ['tab' => 'security'])
                ->with('error', 'Tidak ditemukan kode watermark PXR-WM-XXXXXXXXXXXX yang cocok dengan lisensi mana pun.');
        }

        /** @var PanelLicense $lic */
        $lic = $result['license'];
        return redirect()
            ->route('admin.panel-licenses.index', ['tab' => 'security'])
            ->with('trace_query', $result['code'])
            ->with('trace_result', [
                'id' => $lic->id,
                'code' => $result['code'],
                'license_key' => $lic->license_key,
                'label' => $lic->label,
                'status' => $lic->status,
                'allowed_ip' => $lic->allowed_ip,
                'last_ip' => $lic->last_ip,
                'owner' => $lic->user ? ($lic->user->full_name ?: $lic->user->username ?: $lic->user->email) : 'Manual / Tanpa User',
            ])
            ->with('success', "Sumber kebocoran terdeteksi! Watermark {$result['code']} milik lisensi {$lic->license_key} ({$lic->label}).");
    }
}
