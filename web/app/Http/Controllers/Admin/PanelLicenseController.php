<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PanelLicense;
use App\Models\PanelRelease;
use App\Models\User;
use App\Services\PanelLicense\PanelLicenseCryptoService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
