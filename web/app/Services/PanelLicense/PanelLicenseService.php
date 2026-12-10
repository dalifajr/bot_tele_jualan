<?php

namespace App\Services\PanelLicense;

use App\Models\PanelLicense;
use App\Models\PanelLicenseLog;
use App\Models\PanelRelease;
use App\Models\VpnServer;
use App\Services\Vpn\VpnXrayApiDriver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PanelLicenseService
{
    public function __construct(
        protected PanelLicenseCryptoService $crypto
    ) {}

    public function generateLicenseKey(): string
    {
        do {
            $segments = [];
            for ($i = 0; $i < 4; $i++) {
                $segments[] = strtoupper(Str::random(4));
            }
            $key = 'PXR-' . implode('-', $segments);
        } while (PanelLicense::where('license_key', $key)->exists());

        return $key;
    }

    public function generateWatermarkCode(): string
    {
        do {
            $code = 'PXR-WM-' . strtoupper(bin2hex(random_bytes(6)));
        } while (PanelLicense::where('watermark_code', $code)->exists());

        return $code;
    }

    public function createLicense(array $data): PanelLicense
    {
        $expiresAt = null;
        if (!empty($data['expires_at'])) {
            $expiresAt = Carbon::parse($data['expires_at'])->endOfDay();
        } elseif (!empty($data['duration_days']) && (int) $data['duration_days'] > 0) {
            $expiresAt = now()->addDays((int) $data['duration_days'])->endOfDay();
        }

        $allowedIp = isset($data['allowed_ip']) && trim((string) $data['allowed_ip']) !== ''
            ? trim((string) $data['allowed_ip'])
            : null;

        return PanelLicense::create([
            'user_id' => !empty($data['user_id']) ? (int) $data['user_id'] : null,
            'label' => trim((string) ($data['label'] ?? 'VPS Client')),
            'license_key' => $this->generateLicenseKey(),
            'allowed_ip' => $allowedIp,
            'max_ip_changes' => max(0, (int) ($data['max_ip_changes'] ?? config('panel_license.default_max_ip_changes', 2))),
            'max_installs' => max(1, (int) ($data['max_installs'] ?? config('panel_license.default_max_installs', 5))),
            'expires_at' => $expiresAt,
            'status' => PanelLicense::STATUS_ACTIVE,
            'watermark_code' => $this->generateWatermarkCode(),
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
        ]);
    }

    public function activate(
        string $licenseKey,
        string $clientIp,
        string $machineIdHash,
        ?string $panelVersion = null,
        ?string $userAgent = null
    ): array {
        $check = $this->validateLicenseRequest($licenseKey, $clientIp, $machineIdHash, true, $userAgent);
        if (!$check['ok']) {
            return $check;
        }

        /** @var PanelLicense $license */
        $license = $check['license'];
        $isNewInstall = empty($license->machine_id_hash) || $license->machine_id_hash !== $machineIdHash;

        if ($isNewInstall && $license->install_count >= $license->max_installs) {
            $this->logEvent($license, 'rejected_install_limit', $clientIp, $machineIdHash, $userAgent, [
                'install_count' => $license->install_count,
                'max_installs' => $license->max_installs,
            ]);

            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'install_limit_reached',
                'message' => 'Batas jumlah instalasi lisensi ini sudah tercapai. Hubungi admin untuk reset.',
            ];
        }

        $boundNow = false;
        if (empty($license->allowed_ip)) {
            $license->allowed_ip = $clientIp;
            $boundNow = true;
        }
        if (empty($license->machine_id_hash)) {
            $license->machine_id_hash = $machineIdHash;
            $boundNow = true;
        }

        if ($isNewInstall || $license->install_count === 0) {
            $license->install_count = (int) $license->install_count + 1;
        }

        $license->last_ip = $clientIp;
        $license->last_heartbeat_at = now();
        if ($panelVersion !== null && trim($panelVersion) !== '') {
            $license->last_panel_version = substr(trim($panelVersion), 0, 40);
        }
        $license->save();

        if ($boundNow) {
            $this->logEvent($license, 'ip_bind', $clientIp, $machineIdHash, $userAgent);
        }
        $this->logEvent($license, 'activate', $clientIp, $machineIdHash, $userAgent, [
            'panel_version' => $panelVersion,
            'install_count' => $license->install_count,
        ]);

        $lease = $this->issueSignedLease($license);
        $release = PanelRelease::activeRelease();

        return [
            'ok' => true,
            'http_status' => 200,
            'license' => $this->serializeLicenseSummary($license),
            'lease' => $lease,
            'public_key_pem' => $this->crypto->getPublicKeyPem(),
            'release' => $release ? $this->serializeReleaseWithKey($release) : null,
        ];
    }

    public function heartbeat(
        string $licenseKey,
        string $clientIp,
        string $machineIdHash,
        ?string $panelVersion = null,
        ?string $userAgent = null
    ): array {
        $check = $this->validateLicenseRequest($licenseKey, $clientIp, $machineIdHash, false, $userAgent);
        if (!$check['ok']) {
            return $check;
        }

        /** @var PanelLicense $license */
        $license = $check['license'];
        $license->last_ip = $clientIp;
        $license->last_heartbeat_at = now();
        if ($panelVersion !== null && trim($panelVersion) !== '') {
            $license->last_panel_version = substr(trim($panelVersion), 0, 40);
        }
        $license->save();

        $this->logEvent($license, 'heartbeat', $clientIp, $machineIdHash, $userAgent, [
            'panel_version' => $panelVersion,
        ]);

        $lease = $this->issueSignedLease($license);
        $release = PanelRelease::activeRelease();

        return [
            'ok' => true,
            'http_status' => 200,
            'license' => $this->serializeLicenseSummary($license),
            'lease' => $lease,
            'latest_version' => $release?->version,
        ];
    }

    public function issueReleaseKey(
        string $licenseKey,
        string $clientIp,
        string $machineIdHash,
        ?string $requestedVersion = null,
        ?string $userAgent = null
    ): array {
        $check = $this->validateLicenseRequest($licenseKey, $clientIp, $machineIdHash, false, $userAgent);
        if (!$check['ok']) {
            return $check;
        }

        /** @var PanelLicense $license */
        $license = $check['license'];

        $release = $requestedVersion !== null && trim($requestedVersion) !== ''
            ? PanelRelease::where('version', trim($requestedVersion))->first()
            : PanelRelease::activeRelease();

        if (!$release) {
            return [
                'ok' => false,
                'http_status' => 404,
                'code' => 'release_not_found',
                'message' => 'Belum ada rilis terenkripsi aktif di server lisensi.',
            ];
        }

        $license->last_ip = $clientIp;
        $license->last_heartbeat_at = now();
        $license->save();

        $this->logEvent($license, 'decrypt_key_issued', $clientIp, $machineIdHash, $userAgent, [
            'version' => $release->version,
        ]);

        return [
            'ok' => true,
            'http_status' => 200,
            'license' => $this->serializeLicenseSummary($license),
            'lease' => $this->issueSignedLease($license),
            'release' => $this->serializeReleaseWithKey($release),
        ];
    }

    public function resetBinding(PanelLicense $license, bool $countAgainstQuota = false, ?string $newAllowedIp = null): PanelLicense
    {
        $oldIp = $license->allowed_ip;
        $license->allowed_ip = ($newAllowedIp !== null && trim($newAllowedIp) !== '') ? trim($newAllowedIp) : null;
        $license->machine_id_hash = null;
        if ($countAgainstQuota) {
            $license->ip_change_count = (int) $license->ip_change_count + 1;
        }
        $license->save();

        $this->logEvent($license, 'ip_reset', $license->allowed_ip, null, null, [
            'previous_ip' => $oldIp,
            'new_ip' => $license->allowed_ip,
            'counted_quota' => $countAgainstQuota,
        ]);

        return $license->fresh();
    }

    public function traceWatermark(string $input): ?array
    {
        $matches = [];
        preg_match_all('/PXR-WM-[A-F0-9]{12}/i', $input, $matches);
        $candidates = array_values(array_unique(array_map('strtoupper', $matches[0] ?? [])));

        if (empty($candidates)) {
            $trimmed = strtoupper(trim($input));
            if ($trimmed !== '') {
                $candidates[] = $trimmed;
            }
        }

        foreach ($candidates as $code) {
            $license = PanelLicense::with(['user', 'logs' => fn ($q) => $q->limit(10)])
                ->where('watermark_code', $code)
                ->first();
            if ($license) {
                return [
                    'code' => $code,
                    'license' => $license,
                ];
            }
        }

        return null;
    }

    public function buildInstallCommand(PanelLicense $license): string
    {
        $repo = trim((string) config('panel_license.public_repo', 'dalifajr/panelxray'));
        $branch = trim((string) config('panel_license.public_branch', 'main'));
        $apiBase = rtrim((string) config('app.url', 'https://belajaridn.id'), '/');
        $rawUrl = "https://raw.githubusercontent.com/{$repo}/{$branch}/premi.sh";

        return sprintf(
            'rm -f ~/premi.sh && wget -qO ~/premi.sh "%s" && chmod +x ~/premi.sh && PANELXRAY_API_BASE="%s" PANELXRAY_LICENSE_KEY="%s" bash ~/premi.sh',
            $rawUrl,
            $apiBase,
            $license->license_key
        );
    }

    private function validateLicenseRequest(
        string $licenseKey,
        string $clientIp,
        string $machineIdHash,
        bool $allowAutoBind,
        ?string $userAgent
    ): array {
        $normalizedKey = strtoupper(trim($licenseKey));
        $normalizedMachine = strtolower(trim($machineIdHash));

        if ($normalizedKey === '' || strlen($normalizedMachine) < 16 || strlen($normalizedMachine) > 64) {
            return [
                'ok' => false,
                'http_status' => 422,
                'code' => 'invalid_request',
                'message' => 'License key dan machine_id_hash wajib valid.',
            ];
        }

        $license = PanelLicense::where('license_key', $normalizedKey)->first();
        if (!$license) {
            $this->logEvent(null, 'rejected_unknown_key', $clientIp, $normalizedMachine, $userAgent, [
                'key_prefix' => substr($normalizedKey, 0, 10),
            ]);

            return [
                'ok' => false,
                'http_status' => 404,
                'code' => 'license_not_found',
                'message' => 'License key tidak terdaftar.',
            ];
        }

        if ($license->status === PanelLicense::STATUS_REVOKED) {
            $this->logEvent($license, 'rejected_revoked', $clientIp, $normalizedMachine, $userAgent);
            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'license_revoked',
                'message' => 'Lisensi telah dicabut (revoked) oleh administrator.',
            ];
        }

        if ($license->status === PanelLicense::STATUS_SUSPENDED) {
            $this->logEvent($license, 'rejected_suspended', $clientIp, $normalizedMachine, $userAgent);
            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'license_suspended',
                'message' => 'Lisensi sedang ditangguhkan (suspended).',
            ];
        }

        if ($license->isExpired()) {
            $this->logEvent($license, 'rejected_expired', $clientIp, $normalizedMachine, $userAgent, [
                'expired_at' => $license->expires_at?->toIso8601String(),
            ]);
            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'license_expired',
                'message' => 'Masa aktif lisensi sudah berakhir pada ' . $license->expires_at->format('Y-m-d') . '.',
            ];
        }

        if (!empty($license->allowed_ip) && $license->allowed_ip !== $clientIp) {
            $this->logEvent($license, 'rejected_ip', $clientIp, $normalizedMachine, $userAgent, [
                'expected_ip' => $license->allowed_ip,
            ]);
            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'ip_mismatch',
                'message' => "IP VPS ({$clientIp}) tidak cocok dengan IP terdaftar pada lisensi ini.",
            ];
        }

        if (!$allowAutoBind && empty($license->allowed_ip)) {
            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'not_activated',
                'message' => 'Lisensi belum diaktivasi pada VPS mana pun.',
            ];
        }

        if (!empty($license->machine_id_hash) && !hash_equals($license->machine_id_hash, $normalizedMachine)) {
            $this->logEvent($license, 'rejected_machine', $clientIp, $normalizedMachine, $userAgent);
            return [
                'ok' => false,
                'http_status' => 403,
                'code' => 'machine_mismatch',
                'message' => 'Identitas mesin VPS (machine_id) tidak cocok dengan lisensi. Reset IP/mesin di admin jika Anda reinstall/pindah VPS.',
            ];
        }

        return [
            'ok' => true,
            'license' => $license,
        ];
    }

    private function issueSignedLease(PanelLicense $license): array
    {
        $now = now()->utc();
        $leaseHours = max(1, (int) config('panel_license.lease_hours', 72));
        $leaseUntil = $now->copy()->addHours($leaseHours);

        if ($license->expires_at !== null && $license->expires_at->utc()->lt($leaseUntil)) {
            $leaseUntil = $license->expires_at->utc();
        }

        $payload = [
            'license_key' => $license->license_key,
            'label' => $license->label,
            'allowed_ip' => (string) ($license->allowed_ip ?? ''),
            'machine_id_hash' => (string) ($license->machine_id_hash ?? ''),
            'watermark_code' => $license->watermark_code,
            'status' => $license->status,
            'expires_at' => $license->expires_at ? $license->expires_at->utc()->toIso8601String() : 'lifetime',
            'expires_ts' => $license->expires_at ? $license->expires_at->utc()->timestamp : 0,
            'issued_at' => $now->toIso8601String(),
            'issued_ts' => $now->timestamp,
            'lease_until' => $leaseUntil->toIso8601String(),
            'lease_until_ts' => $leaseUntil->timestamp,
        ];

        return $this->crypto->signLease($payload);
    }

    private function serializeLicenseSummary(PanelLicense $license): array
    {
        return [
            'license_key' => $license->license_key,
            'label' => $license->label,
            'allowed_ip' => $license->allowed_ip,
            'status' => $license->status,
            'watermark_code' => $license->watermark_code,
            'expires_at' => $license->expires_at ? $license->expires_at->format('Y-m-d') : 'Lifetime',
            'remaining_ip_changes' => $license->remainingIpChanges(),
        ];
    }

    private function serializeReleaseWithKey(PanelRelease $release): array
    {
        return [
            'version' => $release->version,
            'download_url' => $release->download_url,
            'enc_sha256' => $release->enc_sha256,
            'plain_sha256' => $release->plain_sha256,
            'decrypt_key' => $release->getPlainAesKey(),
            'released_at' => $release->released_at?->toIso8601String(),
        ];
    }

    public function upsertRelease(array $data): PanelRelease
    {
        return DB::transaction(function () use ($data) {
            $setActive = array_key_exists('set_active', $data) ? (bool) $data['set_active'] : true;
            if ($setActive) {
                PanelRelease::query()->update(['is_active' => false]);
            }

            $release = PanelRelease::firstOrNew(['version' => trim((string) $data['version'])]);
            $release->download_url = trim((string) $data['download_url']);
            $release->enc_sha256 = strtolower(trim((string) $data['enc_sha256']));
            $release->plain_sha256 = strtolower(trim((string) $data['plain_sha256']));
            $release->setPlainAesKey(trim((string) $data['aes_key']));
            $release->is_active = $setActive;
            $release->changelog = isset($data['changelog']) && trim((string) $data['changelog']) !== ''
                ? trim((string) $data['changelog'])
                : null;
            $release->released_at = $release->released_at ?? now();
            $release->save();

            return $release;
        });
    }

    /**
     * Trigger an immediate (1-2s) license heartbeat sync on any registered VpnServer matching this license's IP.
     *
     * @return array{matched: int, synced: int, servers: array<int, string>}
     */
    public function pushInstantSyncToServers(PanelLicense $license): array
    {
        $targetIps = array_values(array_unique(array_filter([
            trim((string) ($license->allowed_ip ?? '')),
            trim((string) ($license->last_ip ?? '')),
        ])));

        if (empty($targetIps)) {
            return ['matched' => 0, 'synced' => 0, 'servers' => []];
        }

        $servers = VpnServer::where('is_active', true)
            ->where('driver', VpnServer::DRIVER_VPNXRAY_API)
            ->get();

        $matched = 0;
        $synced = 0;
        $syncedNames = [];

        foreach ($servers as $srv) {
            if (!$srv->isConfigured()) {
                continue;
            }

            $srvIps = array_filter([
                trim((string) ($srv->public_ip ?? '')),
                trim((string) ($srv->ssh_host ?? '')),
            ]);

            $baseHost = parse_url((string) $srv->base_url, PHP_URL_HOST);
            if (is_string($baseHost) && $baseHost !== '') {
                if (filter_var($baseHost, FILTER_VALIDATE_IP)) {
                    $srvIps[] = $baseHost;
                } elseif (empty($srvIps)) {
                    $resolved = @gethostbyname($baseHost);
                    if (is_string($resolved) && $resolved !== $baseHost && filter_var($resolved, FILTER_VALIDATE_IP)) {
                        $srvIps[] = $resolved;
                    }
                }
            }

            if (empty(array_intersect($targetIps, array_unique($srvIps)))) {
                continue;
            }

            $matched++;
            $res = (new VpnXrayApiDriver($srv))->syncLicenseNow();
            if (!empty($res['success'])) {
                $synced++;
                $syncedNames[] = $srv->name;
            }
        }

        return [
            'matched' => $matched,
            'synced' => $synced,
            'servers' => $syncedNames,
        ];
    }

    private function logEvent(
        ?PanelLicense $license,
        string $event,
        ?string $ip,
        ?string $machineIdHash,
        ?string $userAgent,
        array $meta = []
    ): void {
        PanelLicenseLog::create([
            'panel_license_id' => $license?->id,
            'event' => $event,
            'ip_address' => $ip,
            'machine_id_hash' => $machineIdHash,
            'user_agent' => $userAgent ? substr($userAgent, 0, 255) : null,
            'meta' => empty($meta) ? null : $meta,
            'created_at' => now(),
        ]);
    }
}
