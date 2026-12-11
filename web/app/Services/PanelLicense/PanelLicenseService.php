<?php

namespace App\Services\PanelLicense;

use App\Models\AuditLog;
use App\Models\BotSetting;
use App\Models\PanelLicense;
use App\Models\PanelLicenseLog;
use App\Models\PanelRelease;
use App\Models\VpnServer;
use App\Services\TelegramService;
use App\Services\Vpn\VpnXrayApiDriver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
        ?string $userAgent = null,
        ?string $panelDomain = null,
        ?bool $pushAgentReady = null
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
        $cleanDomain = $this->sanitizePushDomain($panelDomain);
        if ($cleanDomain !== null) {
            $license->push_domain = $cleanDomain;
        }
        if ($pushAgentReady !== null) {
            $license->push_agent_ready = $pushAgentReady;
        }
        $pushSecret = $license->ensurePushSecret();
        $license->save();

        if ($boundNow) {
            $this->logEvent($license, 'ip_bind', $clientIp, $machineIdHash, $userAgent);
        }
        $this->logEvent($license, 'activate', $clientIp, $machineIdHash, $userAgent, [
            'panel_version' => $panelVersion,
            'install_count' => $license->install_count,
            'push_domain' => $license->push_domain,
            'push_agent_ready' => (bool) $license->push_agent_ready,
        ]);

        $lease = $this->issueSignedLease($license);
        $release = PanelRelease::activeRelease();

        return [
            'ok' => true,
            'http_status' => 200,
            'license' => $this->serializeLicenseSummary($license),
            'lease' => $lease,
            'public_key_pem' => $this->crypto->getPublicKeyPem(),
            'push_secret' => $pushSecret,
            'release' => $release ? $this->serializeReleaseWithKey($release) : null,
        ];
    }

    public function heartbeat(
        string $licenseKey,
        string $clientIp,
        string $machineIdHash,
        ?string $panelVersion = null,
        ?string $userAgent = null,
        ?string $panelDomain = null,
        ?bool $pushAgentReady = null,
        array $tamperFiles = [],
        ?string $manifestVersion = null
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
        $cleanDomain = $this->sanitizePushDomain($panelDomain);
        if ($cleanDomain !== null) {
            $license->push_domain = $cleanDomain;
        }
        if ($pushAgentReady !== null) {
            $license->push_agent_ready = $pushAgentReady;
        }
        $pushSecret = $license->ensurePushSecret();
        $license->save();

        $cleanTamperFiles = array_slice(array_values(array_unique(array_filter(array_map(
            fn ($item) => substr(trim((string) $item), 0, 200),
            $tamperFiles
        ), fn ($v) => $v !== ''))), 0, 25);

        if (!empty($cleanTamperFiles)) {
            $autoRevoke = $this->isAutoRevokeOnTamperEnabled();

            if ($autoRevoke && $license->status !== PanelLicense::STATUS_REVOKED) {
                $license->status = PanelLicense::STATUS_REVOKED;
                $license->save();
            }

            $this->logEvent($license, 'tamper_detected', $clientIp, $machineIdHash, $userAgent, [
                'panel_version' => $panelVersion,
                'tamper_files' => $cleanTamperFiles,
                'auto_revoked' => $autoRevoke,
            ]);

            try {
                TelegramService::notifyAdminPanelTamperDetected($license, $cleanTamperFiles, $autoRevoke);
            } catch (\Throwable) {
                // Non-blocking alert
            }

            if ($autoRevoke) {
                return [
                    'ok' => false,
                    'http_status' => 403,
                    'code' => 'license_revoked',
                    'tamper_detected' => true,
                    'auto_revoked' => true,
                    'message' => 'Modifikasi ilegal file sistem terdeteksi. Lisensi otomatis dicabut (revoked).',
                ];
            }
        }

        $this->logEvent($license, 'heartbeat', $clientIp, $machineIdHash, $userAgent, [
            'panel_version' => $panelVersion,
            'push_domain' => $license->push_domain,
            'push_agent_ready' => (bool) $license->push_agent_ready,
        ]);

        $lease = $this->issueSignedLease($license);
        $release = PanelRelease::activeRelease();

        $manifestOut = null;
        $cleanPanelVer = trim((string) ($panelVersion ?? ''));
        $cleanManifestVer = trim((string) ($manifestVersion ?? ''));
        if ($cleanPanelVer !== '' && $cleanManifestVer !== $cleanPanelVer) {
            $matchedRelease = ($release && $release->version === $cleanPanelVer)
                ? $release
                : PanelRelease::where('version', $cleanPanelVer)->first();
            if ($matchedRelease && $matchedRelease->hasSignedManifest()) {
                $manifestOut = [
                    'payload_b64' => base64_encode((string) $matchedRelease->manifest_json),
                    'signature_b64' => (string) $matchedRelease->manifest_sig_b64,
                    'version' => $matchedRelease->version,
                ];
            }
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'license' => $this->serializeLicenseSummary($license),
            'lease' => $lease,
            'push_secret' => $pushSecret,
            'latest_version' => $release?->version,
            'manifest' => $manifestOut,
            'tamper_logged' => !empty($cleanTamperFiles),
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
        $manifest = null;
        if ($release->hasSignedManifest()) {
            $manifest = [
                'payload_b64' => base64_encode((string) $release->manifest_json),
                'signature_b64' => (string) $release->manifest_sig_b64,
                'file_count' => $release->manifestFileCount(),
            ];
        }

        return [
            'version' => $release->version,
            'download_url' => $release->download_url,
            'enc_sha256' => $release->enc_sha256,
            'plain_sha256' => $release->plain_sha256,
            'decrypt_key' => $release->getPlainAesKey(),
            'manifest' => $manifest,
            'released_at' => $release->released_at?->toIso8601String(),
        ];
    }

    public function isAutoRevokeOnTamperEnabled(): bool
    {
        $raw = BotSetting::getSetting(PanelLicenseCryptoService::SETTING_AUTO_REVOKE_TAMPER);
        if ($raw === null || $raw === '') {
            return true; // Default ON
        }

        return in_array(strtolower(trim((string) $raw)), ['1', 'true', 'yes', 'on'], true);
    }

    public function setAutoRevokeOnTamper(bool $enabled): void
    {
        BotSetting::setSetting(
            PanelLicenseCryptoService::SETTING_AUTO_REVOKE_TAMPER,
            $enabled ? '1' : '0'
        );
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

            $rawManifest = $data['manifest_json'] ?? null;
            if ($rawManifest !== null && $rawManifest !== '') {
                $decoded = is_array($rawManifest) ? $rawManifest : json_decode((string) $rawManifest, true);
                if (is_array($decoded) && is_array($decoded['files'] ?? null) && !empty($decoded['files'])) {
                    $cleanFiles = [];
                    foreach ($decoded['files'] as $path => $hash) {
                        $p = trim((string) $path);
                        $h = strtolower(trim((string) $hash));
                        if ($p !== '' && str_starts_with($p, '/') && preg_match('/^[a-f0-9]{64}$/', $h)) {
                            $cleanFiles[$p] = $h;
                        }
                    }
                    if (!empty($cleanFiles)) {
                        ksort($cleanFiles);
                        $manifestPayload = [
                            'version' => $release->version,
                            'generated_at' => (string) ($decoded['generated_at'] ?? now()->utc()->toIso8601String()),
                            'files' => $cleanFiles,
                        ];
                        $signed = $this->crypto->signManifest($manifestPayload);
                        $release->manifest_json = $signed['manifest_json'];
                        $release->manifest_sig_b64 = $signed['signature_b64'];
                    }
                }
            }

            $release->released_at = $release->released_at ?? now();
            $release->save();

            return $release;
        });
    }

    /**
     * Sanitize optional VPS hostname reported during activate/heartbeat.
     * Rejects literal IPs, localhost, private suffixes, and invalid domain strings (anti-SSRF).
     */
    public function sanitizePushDomain(?string $domain): ?string
    {
        if ($domain === null) {
            return null;
        }

        $clean = strtolower(trim($domain));
        $clean = rtrim($clean, '.');
        if ($clean === '' || strlen($clean) > 190) {
            return null;
        }

        if (filter_var($clean, FILTER_VALIDATE_IP) !== false) {
            return null;
        }

        if (
            $clean === 'localhost'
            || str_ends_with($clean, '.localhost')
            || str_ends_with($clean, '.local')
            || str_ends_with($clean, '.internal')
            || str_ends_with($clean, '.lan')
            || str_ends_with($clean, '.home.arpa')
        ) {
            return null;
        }

        if (!preg_match('/^(?=.{1,190}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $clean)) {
            return null;
        }

        return $clean;
    }

    public function isPublicIp(string $ip): bool
    {
        $trimmed = trim($ip);
        if ($trimmed === '') {
            return false;
        }

        return filter_var(
            $trimmed,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * Resolve domain A/AAAA records for SSRF verification.
     *
     * @return array<int, string>
     */
    protected function resolveDomainIps(string $domain): array
    {
        $ips = [];
        $records = @dns_get_record($domain, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $rec) {
                if (!empty($rec['ip']) && is_string($rec['ip'])) {
                    $ips[] = $rec['ip'];
                } elseif (!empty($rec['ipv6']) && is_string($rec['ipv6'])) {
                    $ips[] = $rec['ipv6'];
                }
            }
        }

        if (empty($ips)) {
            $fallback = @gethostbynamel($domain);
            if (is_array($fallback)) {
                $ips = array_merge($ips, $fallback);
            }
        }

        return array_values(array_unique(array_filter($ips, fn ($ip) => is_string($ip) && $ip !== '')));
    }

    protected function domainResolvesStrictlyPublic(string $domain): bool
    {
        $clean = $this->sanitizePushDomain($domain);
        if ($clean === null) {
            return false;
        }

        $ips = $this->resolveDomainIps($clean);
        if (empty($ips)) {
            return false;
        }

        foreach ($ips as $ip) {
            if (!$this->isPublicIp($ip)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Build SSRF-safe candidate URLs for the universal VPS management agent (/_px/*).
     *
     * @return array<int, array{url: string, label: string, verify_tls: bool}>
     */
    public function buildUniversalPushCandidates(PanelLicense $license, string $path = '/_px/license-sync'): array
    {
        $cleanPath = '/' . ltrim($path, '/');
        $candidates = [];

        $cleanDomain = $this->sanitizePushDomain($license->push_domain);
        if ($cleanDomain !== null && $this->domainResolvesStrictlyPublic($cleanDomain)) {
            $candidates[] = [
                'url' => "https://{$cleanDomain}{$cleanPath}",
                'label' => $cleanDomain,
                'verify_tls' => true,
            ];
        }

        $ipCandidates = array_values(array_unique(array_filter([
            trim((string) ($license->allowed_ip ?? '')),
            trim((string) ($license->last_ip ?? '')),
        ])));

        foreach ($ipCandidates as $ip) {
            if (!$this->isPublicIp($ip)) {
                continue;
            }
            $host = str_contains($ip, ':') ? "[{$ip}]" : $ip;
            $candidates[] = [
                'url' => "http://{$host}{$cleanPath}",
                'label' => $ip,
                'verify_tls' => false,
            ];
        }

        return $candidates;
    }

    /**
     * Send an HMAC-SHA256 signed POST request to any /_px/* endpoint on the target VPS agent.
     *
     * @return array{ok: bool, http_status: int, target: ?string, data: array, error: string}
     */
    public function postSignedAgentEndpoint(
        PanelLicense $license,
        string $endpoint,
        array $body = [],
        int $timeout = 5
    ): array {
        $pushSecret = $license->getPlainPushSecret();
        if ($pushSecret === null) {
            return [
                'ok' => false,
                'http_status' => 422,
                'target' => null,
                'data' => [],
                'error' => 'VPS belum memiliki push_secret (pastikan VPS sudah update & heartbeat terbaru).',
            ];
        }

        $candidates = $this->buildUniversalPushCandidates($license, $endpoint);
        if (empty($candidates)) {
            return [
                'ok' => false,
                'http_status' => 422,
                'target' => null,
                'data' => [],
                'error' => 'Belum ada domain atau IP publik valid untuk menghubungi agent VPS.',
            ];
        }

        $ts = (string) now()->utc()->timestamp;
        $payloadArr = array_merge($body, [
            'license_key' => (string) $license->license_key,
            'ts' => (int) $ts,
        ]);
        $payload = json_encode($payloadArr, JSON_UNESCAPED_SLASHES);
        if (!is_string($payload)) {
            return [
                'ok' => false,
                'http_status' => 500,
                'target' => null,
                'data' => [],
                'error' => 'Gagal menyusun payload JSON.',
            ];
        }

        $signature = hash_hmac('sha256', $ts . "\n" . $payload, $pushSecret);
        $errors = [];

        foreach ($candidates as $cand) {
            try {
                $resp = Http::timeout(max(2, $timeout))
                    ->connectTimeout(2)
                    ->withoutRedirecting()
                    ->withOptions(['verify' => $cand['verify_tls']])
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                        'X-PanelXray-Timestamp' => $ts,
                        'X-PanelXray-Signature' => $signature,
                        'User-Agent' => 'PanelXray-License-Gateway/2.0',
                    ])
                    ->withBody($payload, 'application/json')
                    ->post($cand['url']);

                $json = $resp->json();
                $status = $resp->status();

                if (in_array($status, [200, 202], true) && is_array($json) && !empty($json['ok'])) {
                    return [
                        'ok' => true,
                        'http_status' => $status,
                        'target' => $cand['label'],
                        'data' => $json,
                        'error' => '',
                    ];
                }

                // If agent explicitly rejected with structured JSON 403/422 (e.g. ssh_support_disabled or invalid_job_id), stop immediately
                if (in_array($status, [403, 422], true) && is_array($json) && !empty($json['error'])) {
                    return [
                        'ok' => false,
                        'http_status' => $status,
                        'target' => $cand['label'],
                        'data' => $json,
                        'error' => (string) ($json['message'] ?? $json['error']),
                    ];
                }

                $errHint = is_array($json) && !empty($json['error']) ? (string) $json['error'] : "HTTP {$status}";
                $errors[] = "{$cand['label']} -> {$errHint}";
            } catch (\Throwable $e) {
                $errors[] = "{$cand['label']} -> " . substr($e->getMessage(), 0, 90);
            }
        }

        return [
            'ok' => false,
            'http_status' => 502,
            'target' => null,
            'data' => [],
            'error' => 'Gagal menghubungi agent VPS (' . implode('; ', array_slice($errors, 0, 2)) . '). Pastikan VPS sudah update ke rilis terbaru dengan rute /_px/.',
        ];
    }

    public function triggerRemoteUpdate(PanelLicense $license, ?int $actorId = null): array
    {
        $res = $this->postSignedAgentEndpoint($license, '/_px/remote-update', [
            'event' => 'remote_update',
        ], 8);

        $this->logEvent(
            $license,
            $res['ok'] ? 'remote_update_triggered' : 'remote_update_failed',
            $license->last_ip ?: $license->allowed_ip,
            $license->machine_id_hash,
            null,
            [
                'actor_id' => $actorId,
                'target' => $res['target'],
                'job_id' => $res['data']['job_id'] ?? null,
                'error' => $res['ok'] ? null : $res['error'],
            ]
        );

        return $res;
    }

    public function fetchRemoteUpdateLog(PanelLicense $license, string $jobId, int $offset = 0): array
    {
        if (!preg_match('/^upd_[A-Za-z0-9_-]{6,40}$/', $jobId)) {
            return [
                'ok' => false,
                'http_status' => 422,
                'target' => null,
                'data' => [],
                'error' => 'Format job_id tidak valid.',
            ];
        }

        $res = $this->postSignedAgentEndpoint($license, '/_px/remote-update/log', [
            'job_id' => $jobId,
            'offset' => max(0, $offset),
        ], 6);

        if ($res['ok'] && ($res['data']['state'] ?? '') === 'done') {
            $newVer = trim((string) ($res['data']['version'] ?? ''));
            if ($newVer !== '' && $newVer !== $license->last_panel_version) {
                $license->forceFill([
                    'last_panel_version' => substr($newVer, 0, 40),
                    'last_heartbeat_at' => now(),
                ])->save();
            }
        }

        return $res;
    }

    /**
     * Generate an ephemeral SSH keypair (prefers Ed25519 via ssh-keygen, falls back to pure-PHP OpenSSL RSA 2048).
     *
     * @return array{private_key: string, public_key: string, type: string}
     */
    public function generateEphemeralSshKeyPair(string $comment = 'panelxray-support'): array
    {
        $tmpBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'px_ssh_' . bin2hex(random_bytes(8));
        $pubFile = $tmpBase . '.pub';

        try {
            $cmd = sprintf(
                'ssh-keygen -t ed25519 -N "" -C %s -f %s 2>&1',
                escapeshellarg($comment),
                escapeshellarg($tmpBase)
            );
            $out = [];
            $rc = 1;
            @exec($cmd, $out, $rc);
            if ($rc === 0 && is_file($tmpBase) && is_file($pubFile)) {
                $priv = (string) @file_get_contents($tmpBase);
                $pub = trim((string) @file_get_contents($pubFile));
                @unlink($tmpBase);
                @unlink($pubFile);
                if ($priv !== '' && str_starts_with($pub, 'ssh-ed25519 ')) {
                    return [
                        'private_key' => $priv,
                        'public_key' => $pub,
                        'type' => 'ed25519',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through to pure-PHP RSA fallback
        } finally {
            @unlink($tmpBase);
            @unlink($pubFile);
        }

        // Pure-PHP OpenSSL RSA 2048 fallback (RFC 4253 ssh-rsa wire format)
        $cfg = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        foreach ([
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ] as $cand) {
            if (is_file($cand)) {
                $cfg['config'] = $cand;
                break;
            }
        }

        $res = @openssl_pkey_new($cfg);
        if ($res === false) {
            throw new \RuntimeException('Gagal membuat pasangan kunci SSH sementara.');
        }

        $privPem = '';
        if (!@openssl_pkey_export($res, $privPem, null, $cfg) || $privPem === '') {
            throw new \RuntimeException('Gagal mengekspor private key SSH sementara.');
        }

        $details = openssl_pkey_get_details($res);
        $e = (string) ($details['rsa']['e'] ?? '');
        $n = (string) ($details['rsa']['n'] ?? '');
        if ($e === '' || $n === '') {
            throw new \RuntimeException('Gagal membaca modulus RSA untuk OpenSSH public key.');
        }

        $encodeMpint = static function (string $bytes): string {
            $bytes = ltrim($bytes, "\x00");
            if ($bytes !== '' && (ord($bytes[0]) & 0x80)) {
                $bytes = "\x00" . $bytes;
            }
            return pack('N', strlen($bytes)) . $bytes;
        };
        $encodeStr = static fn (string $s): string => pack('N', strlen($s)) . $s;
        $blob = $encodeStr('ssh-rsa') . $encodeMpint($e) . $encodeMpint($n);

        return [
            'private_key' => $privPem,
            'public_key' => 'ssh-rsa ' . base64_encode($blob) . ' ' . $comment,
            'type' => 'rsa',
        ];
    }

    public function grantSshSupportSession(
        PanelLicense $license,
        ?string $customPublicKey = null,
        int $ttlSeconds = 900,
        ?int $actorId = null
    ): array {
        $ttl = max(60, min(1800, $ttlSeconds));
        $sessionId = 'pxssh_' . bin2hex(random_bytes(8));
        $ephemeral = false;
        $privateKey = null;
        $keyType = 'custom';

        $cleanCustom = trim((string) ($customPublicKey ?? ''));
        if ($cleanCustom !== '') {
            if (
                str_contains($cleanCustom, "\n")
                || str_contains($cleanCustom, "\r")
                || !preg_match('/^(ssh-ed25519|ssh-rsa)\s+[A-Za-z0-9+\/=]{32,1200}(?:\s+[A-Za-z0-9._@:-]{1,64})?$/', $cleanCustom)
            ) {
                return [
                    'ok' => false,
                    'http_status' => 422,
                    'error' => 'Format OpenSSH Public Key tidak valid (harus 1 baris ssh-ed25519 atau ssh-rsa).',
                ];
            }
            $publicKey = $cleanCustom;
        } else {
            $pair = $this->generateEphemeralSshKeyPair("px-support-{$sessionId}");
            $publicKey = $pair['public_key'];
            $privateKey = $pair['private_key'];
            $keyType = $pair['type'];
            $ephemeral = true;
        }

        $res = $this->postSignedAgentEndpoint($license, '/_px/ssh-support/grant', [
            'session_id' => $sessionId,
            'public_key' => $publicKey,
            'ttl_seconds' => $ttl,
        ], 8);

        if (!$res['ok']) {
            return $res;
        }

        if ($ephemeral && is_string($privateKey) && $privateKey !== '') {
            Cache::put(
                "panel_ssh_key:{$license->id}:{$sessionId}",
                Crypt::encryptString($privateKey),
                now()->addSeconds($ttl)
            );
        }

        $sshHost = $license->push_domain ?: ($license->allowed_ip ?: $license->last_ip ?: (string) $res['target']);
        $sshPort = (int) ($res['data']['ssh_port'] ?? 22);
        $sshUser = (string) ($res['data']['ssh_user'] ?? 'root');
        $keyFilename = "panelxray-support-{$sessionId}.pem";
        $portArg = $sshPort !== 22 ? "-p {$sshPort} " : '';
        $sshCommand = $ephemeral
            ? "ssh -i {$keyFilename} {$portArg}{$sshUser}@{$sshHost}"
            : "ssh {$portArg}{$sshUser}@{$sshHost}";

        $this->logEvent($license, 'ssh_support_granted', $license->last_ip ?: $license->allowed_ip, $license->machine_id_hash, null, [
            'actor_id' => $actorId,
            'session_id' => $sessionId,
            'ttl_seconds' => $ttl,
            'ephemeral' => $ephemeral,
            'key_type' => $keyType,
            'target' => $res['target'],
        ]);

        try {
            DB::table('audit_logs')->insert([
                'action' => 'panel_ssh_support_granted',
                'actor_id' => $actorId,
                'entity_type' => 'panel_license',
                'entity_id' => $license->id,
                'detail' => AuditLog::maskSensitiveData(
                    "license={$license->license_key}; session={$sessionId}; ttl={$ttl}s; target={$sshHost}:{$sshPort}"
                ),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit log
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'session_id' => $sessionId,
            'ssh_host' => $sshHost,
            'ssh_port' => $sshPort,
            'ssh_user' => $sshUser,
            'pubkey_auth' => (bool) ($res['data']['pubkey_auth'] ?? true),
            'ttl_seconds' => (int) ($res['data']['ttl_seconds'] ?? $ttl),
            'expires_ts' => (int) ($res['data']['expires_ts'] ?? (time() + $ttl)),
            'expires_at' => (string) ($res['data']['expires_at'] ?? now()->utc()->addSeconds($ttl)->toIso8601String()),
            'ephemeral' => $ephemeral,
            'key_type' => $keyType,
            'key_filename' => $keyFilename,
            'ssh_command' => $sshCommand,
        ];
    }

    public function getCachedEphemeralSshPrivateKey(PanelLicense $license, string $sessionId): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{6,48}$/', $sessionId)) {
            return null;
        }
        $enc = Cache::get("panel_ssh_key:{$license->id}:{$sessionId}");
        if (!is_string($enc) || $enc === '') {
            return null;
        }
        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable) {
            return null;
        }
    }

    public function revokeSshSupportSession(
        PanelLicense $license,
        string $sessionId = 'all',
        ?int $actorId = null
    ): array {
        $cleanSid = trim($sessionId) !== '' ? trim($sessionId) : 'all';
        if ($cleanSid !== 'all' && !preg_match('/^[A-Za-z0-9_-]{6,48}$/', $cleanSid)) {
            return ['ok' => false, 'http_status' => 422, 'error' => 'session_id tidak valid.'];
        }

        if ($cleanSid !== 'all') {
            Cache::forget("panel_ssh_key:{$license->id}:{$cleanSid}");
        }

        $res = $this->postSignedAgentEndpoint($license, '/_px/ssh-support/revoke', [
            'session_id' => $cleanSid,
        ], 6);

        $this->logEvent($license, 'ssh_support_revoked', $license->last_ip ?: $license->allowed_ip, $license->machine_id_hash, null, [
            'actor_id' => $actorId,
            'session_id' => $cleanSid,
            'removed' => $res['data']['removed'] ?? 0,
            'ok' => $res['ok'],
        ]);

        try {
            DB::table('audit_logs')->insert([
                'action' => 'panel_ssh_support_revoked',
                'actor_id' => $actorId,
                'entity_type' => 'panel_license',
                'entity_id' => $license->id,
                'detail' => AuditLog::maskSensitiveData(
                    "license={$license->license_key}; session={$cleanSid}; removed=" . (int) ($res['data']['removed'] ?? 0)
                ),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit log
        }

        return $res;
    }

    public function openWebTerminalSession(
        PanelLicense $license,
        int $cols = 120,
        int $rows = 32,
        int $ttlSeconds = 900,
        ?int $actorId = null
    ): array {
        $safeCols = max(40, min(240, $cols));
        $safeRows = max(12, min(80, $rows));
        $safeTtl = max(60, min(1800, $ttlSeconds));

        $res = $this->postSignedAgentEndpoint($license, '/_px/web-term/open', [
            'cols' => $safeCols,
            'rows' => $safeRows,
            'ttl_seconds' => $safeTtl,
        ], 8);

        $termId = (string) ($res['data']['term_id'] ?? '');
        $this->logEvent(
            $license,
            $res['ok'] ? 'web_term_opened' : 'web_term_open_failed',
            $license->last_ip ?: $license->allowed_ip,
            $license->machine_id_hash,
            null,
            [
                'actor_id' => $actorId,
                'term_id' => $termId !== '' ? $termId : null,
                'target' => $res['target'],
                'ttl_seconds' => $safeTtl,
                'error' => $res['ok'] ? null : $res['error'],
            ]
        );

        if ($res['ok']) {
            try {
                DB::table('audit_logs')->insert([
                    'action' => 'panel_web_terminal_opened',
                    'actor_id' => $actorId,
                    'entity_type' => 'panel_license',
                    'entity_id' => $license->id,
                    'detail' => AuditLog::maskSensitiveData(
                        "license={$license->license_key}; term_id={$termId}; target={$res['target']}; ttl={$safeTtl}s"
                    ),
                    'created_at' => now(),
                ]);
            } catch (\Throwable) {
                // Non-blocking
            }
        }

        return $res;
    }

    public function exchangeWebTerminalIo(
        PanelLicense $license,
        string $termId,
        int $offset = 0,
        string $inputB64 = '',
        ?int $cols = null,
        ?int $rows = null
    ): array {
        if (!preg_match('/^term_[A-Za-z0-9_-]{6,40}$/', $termId)) {
            return [
                'ok' => false,
                'http_status' => 422,
                'target' => null,
                'data' => [],
                'error' => 'Format term_id tidak valid.',
            ];
        }

        $body = [
            'term_id' => $termId,
            'offset' => max(0, $offset),
            'input_b64' => $inputB64,
        ];
        if ($cols !== null && $rows !== null) {
            $body['cols'] = max(40, min(240, $cols));
            $body['rows'] = max(12, min(80, $rows));
        }

        return $this->postSignedAgentEndpoint($license, '/_px/web-term/io', $body, 5);
    }

    public function closeWebTerminalSession(
        PanelLicense $license,
        string $termId,
        ?int $actorId = null
    ): array {
        if (!preg_match('/^term_[A-Za-z0-9_-]{6,40}$/', $termId)) {
            return [
                'ok' => false,
                'http_status' => 422,
                'target' => null,
                'data' => [],
                'error' => 'Format term_id tidak valid.',
            ];
        }

        $res = $this->postSignedAgentEndpoint($license, '/_px/web-term/close', [
            'term_id' => $termId,
        ], 5);

        $this->logEvent($license, 'web_term_closed', $license->last_ip ?: $license->allowed_ip, $license->machine_id_hash, null, [
            'actor_id' => $actorId,
            'term_id' => $termId,
            'ok' => $res['ok'],
        ]);

        try {
            DB::table('audit_logs')->insert([
                'action' => 'panel_web_terminal_closed',
                'actor_id' => $actorId,
                'entity_type' => 'panel_license',
                'entity_id' => $license->id,
                'detail' => AuditLog::maskSensitiveData(
                    "license={$license->license_key}; term_id={$termId}"
                ),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return $res;
    }

    public function findMatchingLicenseForVpnServer(VpnServer $server, ?Collection $licenses = null): ?PanelLicense
    {
        $pool = $licenses ?? PanelLicense::all();
        if ($pool->isEmpty()) {
            return null;
        }

        $srvTokens = [];
        foreach ([$server->public_ip, $server->ssh_host] as $raw) {
            $t = strtolower(trim((string) ($raw ?? '')));
            if ($t !== '') {
                $srvTokens[] = $t;
            }
        }
        $baseHost = strtolower(trim((string) (parse_url((string) $server->base_url, PHP_URL_HOST) ?? '')));
        if ($baseHost !== '') {
            $srvTokens[] = $baseHost;
        }
        $srvTokens = array_values(array_unique($srvTokens));
        if (empty($srvTokens)) {
            return null;
        }

        foreach ($pool as $lic) {
            $licTokens = array_filter([
                strtolower(trim((string) ($lic->allowed_ip ?? ''))),
                strtolower(trim((string) ($lic->last_ip ?? ''))),
                strtolower(trim((string) ($lic->push_domain ?? ''))),
            ]);
            if (!empty(array_intersect($srvTokens, $licTokens))) {
                return $lic;
            }
        }

        return null;
    }

    /**
     * Trigger an immediate (1-2s) license heartbeat sync on the target VPS.
     * Step 1: Universal HMAC-signed POST /_px/license-sync (works on ALL VPSs including CLI-only).
     * Step 2: Fallback to legacy WebPanel VpnServer driver (POST /api/v1/vpn/license/sync).
     *
     * @return array{method: string, matched: int, synced: int, servers: array<int, string>, detail: string}
     */
    public function pushInstantSyncToServers(PanelLicense $license): array
    {
        $universalMatched = 0;
        $universalErrors = [];
        $pushSecret = $license->getPlainPushSecret();

        if ($pushSecret !== null) {
            $candidates = $this->buildUniversalPushCandidates($license);
            if (!empty($candidates)) {
                $universalMatched = 1;
                $ts = (string) now()->utc()->timestamp;
                $payload = json_encode([
                    'event' => 'license_state_changed',
                    'status' => (string) $license->status,
                    'license_key' => (string) $license->license_key,
                    'ts' => (int) $ts,
                ], JSON_UNESCAPED_SLASHES);

                if (is_string($payload)) {
                    $signature = hash_hmac('sha256', $ts . "\n" . $payload, $pushSecret);

                    foreach ($candidates as $cand) {
                        try {
                            $req = Http::timeout(3)
                                ->connectTimeout(2)
                                ->withoutRedirecting()
                                ->withOptions(['verify' => $cand['verify_tls']])
                                ->withHeaders([
                                    'Accept' => 'application/json',
                                    'Content-Type' => 'application/json',
                                    'X-PanelXray-Timestamp' => $ts,
                                    'X-PanelXray-Signature' => $signature,
                                    'User-Agent' => 'PanelXray-License-Gateway/2.0',
                                ]);

                            $resp = $req->withBody($payload, 'application/json')->post($cand['url']);
                            $json = $resp->json();

                            if (in_array($resp->status(), [200, 202], true) && is_array($json) && !empty($json['ok'])) {
                                $license->forceFill([
                                    'push_agent_ready' => true,
                                    'last_push_sync_at' => now(),
                                    'last_push_status' => 'ok',
                                ])->save();

                                $this->logEvent($license, 'push_sync_sent', $license->last_ip ?: $license->allowed_ip, $license->machine_id_hash, null, [
                                    'method' => 'universal_agent',
                                    'target' => $cand['label'],
                                    'http_status' => $resp->status(),
                                    'status' => $license->status,
                                ]);

                                return [
                                    'method' => 'universal_agent',
                                    'matched' => 1,
                                    'synced' => 1,
                                    'servers' => [$cand['label']],
                                    'detail' => "Universal Push-Sync terkirim ke {$cand['label']} (HTTP {$resp->status()}).",
                                ];
                            }

                            $universalErrors[] = "{$cand['label']} -> HTTP {$resp->status()}";
                        } catch (\Throwable $e) {
                            $universalErrors[] = "{$cand['label']} -> " . substr($e->getMessage(), 0, 90);
                        }
                    }
                }
            }
        }

        // Step 2: Legacy fallback for registered WebPanel VpnServer nodes
        $targetIps = array_values(array_unique(array_filter([
            trim((string) ($license->allowed_ip ?? '')),
            trim((string) ($license->last_ip ?? '')),
        ])));

        $legacyMatched = 0;
        $legacySynced = 0;
        $syncedNames = [];

        if (!empty($targetIps)) {
            $servers = VpnServer::where('is_active', true)
                ->where('driver', VpnServer::DRIVER_VPNXRAY_API)
                ->get();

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

                $legacyMatched++;
                $res = (new VpnXrayApiDriver($srv))->syncLicenseNow();
                if (!empty($res['success'])) {
                    $legacySynced++;
                    $syncedNames[] = $srv->name;
                }
            }
        }

        if ($legacySynced > 0) {
            $license->forceFill([
                'last_push_sync_at' => now(),
                'last_push_status' => 'ok',
            ])->save();

            $this->logEvent($license, 'push_sync_sent', $license->last_ip ?: $license->allowed_ip, $license->machine_id_hash, null, [
                'method' => 'vpn_server_api',
                'servers' => $syncedNames,
                'status' => $license->status,
            ]);

            return [
                'method' => 'vpn_server_api',
                'matched' => $legacyMatched,
                'synced' => $legacySynced,
                'servers' => $syncedNames,
                'detail' => 'Push-Sync terkirim via WebPanel API ke ' . implode(', ', $syncedNames) . '.',
            ];
        }

        $totalMatched = max($universalMatched, $legacyMatched);
        if ($totalMatched > 0) {
            $license->forceFill([
                'last_push_status' => 'failed',
            ])->save();

            $this->logEvent($license, 'push_sync_failed', $license->last_ip ?: $license->allowed_ip, $license->machine_id_hash, null, [
                'errors' => array_slice($universalErrors, 0, 3),
                'status' => $license->status,
            ]);
        }

        return [
            'method' => 'none',
            'matched' => $totalMatched,
            'synced' => 0,
            'servers' => [],
            'detail' => !empty($universalErrors)
                ? implode('; ', array_slice($universalErrors, 0, 2))
                : 'Belum ada target push aktif (akan tersinkron otomatis via cron 1-menit).',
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
