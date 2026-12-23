<?php

namespace App\Services;

use App\Models\BotSetting;
use App\Models\Product;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Services\Vpn\LegacySshVpnDriver;
use App\Services\Vpn\VpnGatewayService;
use App\Services\Vpn\VpnProviderInterface;
use App\Services\Vpn\VpnXrayApiDriver;
use App\Support\SystemTimezone;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VpnService
{
    /**
     * Parse a remote VPS expiry date (typically date-only "YYYY-MM-DD") in the active system timezone
     * as inclusive end-of-day (23:59:59 WIB), preventing the +7h UTC->WIB next-day shift bug.
     */
    public static function parseRemoteExpiryDate(?string $rawDate): ?Carbon
    {
        $trimmed = trim((string) ($rawDate ?? ''));
        if ($trimmed === '' || in_array(strtolower($trimmed), ['never', 'unknown', '-'], true)) {
            return null;
        }

        $tz = SystemTimezone::active();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return Carbon::createFromFormat('Y-m-d', $trimmed, $tz)->endOfDay();
        }

        if (preg_match('/(Z|[+\-]\d{2}:?\d{2}|GMT|UTC)$/i', $trimmed)) {
            return Carbon::parse($trimmed)->timezone($tz);
        }

        $parsed = Carbon::parse($trimmed, $tz);
        if ($parsed->format('H:i:s') === '00:00:00') {
            return $parsed->endOfDay();
        }

        return $parsed;
    }

    public function resolveServer(?VpnServer $server = null, ?Product $product = null, bool $allowCheckoutFailover = false): ?VpnServer
    {
        if ($server && $server->isConfigured()) {
            return $allowCheckoutFailover ? $this->applyCheckoutFailover($server) : $server;
        }

        if ($product && $product->vpn_server_id) {
            $prodServer = $product->relationLoaded('vpnServer')
                ? $product->vpnServer
                : VpnServer::find($product->vpn_server_id);
            if ($prodServer && $prodServer->is_active && $prodServer->isConfigured()) {
                return $allowCheckoutFailover ? $this->applyCheckoutFailover($prodServer) : $prodServer;
            }
        }

        if (Schema::hasTable('vpn_servers')) {
            $defaultServer = VpnServer::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get()
                ->first(fn (VpnServer $s) => $s->isConfigured());

            if ($defaultServer) {
                return $allowCheckoutFailover ? $this->applyCheckoutFailover($defaultServer) : $defaultServer;
            }
        }

        return $this->buildLegacyBotSettingServer();
    }

    public function applyCheckoutFailover(VpnServer $server): VpnServer
    {
        $isDown = $server->last_status === 'offline' || (bool) $server->is_failed_over;
        $autoCheckout = in_array((string) ($server->failover_mode ?? 'manual'), [
            VpnServer::FAILOVER_AUTO_CHECKOUT,
            VpnServer::FAILOVER_AUTO_FULL,
        ], true);

        if (!$isDown || !$autoCheckout || !$server->fallback_server_id) {
            return $server;
        }

        $fallback = $server->relationLoaded('fallbackServer')
            ? $server->fallbackServer
            : VpnServer::find($server->fallback_server_id);

        if ($fallback && $fallback->is_active && $fallback->isConfigured() && $fallback->last_status !== 'offline') {
            return $fallback;
        }

        return $server;
    }

    public function buildLegacyBotSettingServer(): ?VpnServer
    {
        if (!Schema::hasTable('bot_settings')) {
            return null;
        }

        $settings = BotSetting::whereIn('key', [
            'vpn_server_ip',
            'vpn_server_port',
            'vpn_server_username',
            'vpn_server_ssh_key_raw',
        ])->pluck('value', 'key');

        $ip = trim((string) ($settings['vpn_server_ip'] ?? ''));
        $rawKey = (string) ($settings['vpn_server_ssh_key_raw'] ?? '');

        if ($ip === '' || trim($rawKey) === '') {
            return null;
        }

        $virtual = new VpnServer();
        $virtual->name = 'Legacy SSH (Bot Settings)';
        $virtual->code = 'legacy-default';
        $virtual->driver = VpnServer::DRIVER_LEGACY_SSH;
        $virtual->ssh_host = $ip;
        $virtual->ssh_port = (int) ($settings['vpn_server_port'] ?? 22);
        $virtual->ssh_username = (string) ($settings['vpn_server_username'] ?? 'root');
        $virtual->ssh_private_key = $rawKey;
        $virtual->timeout_seconds = 15;
        $virtual->is_active = true;
        $virtual->is_default = true;

        return $virtual;
    }

    public function driverFor(VpnServer $server): VpnProviderInterface
    {
        return $server->isApiDriver()
            ? new VpnXrayApiDriver($server)
            : new LegacySshVpnDriver($server);
    }

    public function isConfigured(?VpnServer $server = null, ?Product $product = null): bool
    {
        return $this->resolveServer($server, $product) !== null;
    }

    /**
     * Backward-compatible credential validator.
     */
    public function validateCredentials(string $protocol, string $username, ?string $password = null): void
    {
        LegacySshVpnDriver::validateCredentials($protocol, $username, $password);
    }

    /**
     * Backward-compatible shell command builder (tested by existing unit/feature tests).
     */
    public function buildProvisionCommand(string $protocol, string $username, ?string $password, int $durationDays, int $quota = 0, int $ipLimit = 0): string
    {
        return LegacySshVpnDriver::buildProvisionCommand($protocol, $username, $password, $durationDays, $quota, $ipLimit);
    }

    /**
     * Health check a specific server (or resolved default server) and persist telemetry if stored in DB.
     */
    public function healthCheck(?VpnServer $server = null): array
    {
        $resolved = $server ?? $this->resolveServer();
        if (!$resolved) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => __('Belum ada Server VPN aktif yang terkonfigurasi.'),
            ];
        }

        $result = $this->driverFor($resolved)->healthCheck();

        if ($resolved->exists) {
            $resolved->forceFill([
                'last_ping_at' => now(),
                'last_ping_ms' => $result['latency_ms'] ?? null,
                'last_status' => !empty($result['ok']) ? 'online' : 'offline',
                'last_error' => !empty($result['ok']) ? null : ($result['message'] ?? 'Ping failed'),
            ])->save();
        }

        return $result;
    }

    /**
     * Run deep multi-stage diagnostic on a VPN server and persist latest status/error.
     */
    public function diagnoseServer(VpnServer $server): array
    {
        if ($server->isApiDriver()) {
            $report = (new VpnXrayApiDriver($server))->diagnose();
        } else {
            $health = $this->driverFor($server)->healthCheck();
            $report = [
                'ok' => !empty($health['ok']),
                'server_name' => $server->name,
                'server_code' => $server->code,
                'driver' => $server->driver,
                'endpoint' => $server->display_endpoint,
                'latency_ms' => $health['latency_ms'] ?? null,
                'headline' => $health['message'] ?? '',
                'checked_at' => now()->format('Y-m-d H:i:s'),
                'steps' => [
                    [
                        'key' => 'legacy_ssh',
                        'title' => __('1. Koneksi Legacy SSH'),
                        'status' => !empty($health['ok']) ? 'ok' : 'fail',
                        'latency_ms' => $health['latency_ms'] ?? null,
                        'detail' => $health['message'] ?? __('Gagal menguji SSH.'),
                        'hint' => !empty($health['ok']) ? null : __('Periksa IP, Port SSH, Username, dan Private Key VPS.'),
                    ],
                ],
                'recommendations' => !empty($health['ok']) ? [] : [__('Pertimbangkan beralih ke driver REST API vpnxray-main agar lebih aman dan mendukung CRUD penuh.')],
            ];
        }

        if ($server->exists) {
            $server->forceFill([
                'last_ping_at' => now(),
                'last_ping_ms' => $report['latency_ms'] ?? null,
                'last_status' => !empty($report['ok']) ? 'online' : 'offline',
                'last_error' => !empty($report['ok']) ? null : ($report['headline'] ?? 'Diagnostic failed'),
            ])->save();
        }

        return $report;
    }

    public function getServerPureApiStatus(VpnServer $server): array
    {
        if (!$server->isApiDriver()) {
            return [
                'success' => false,
                'status' => 422,
                'message' => __('Kontrol Pure API & Recovery Link hanya tersedia untuk server dengan driver REST API vpnxray-main.'),
            ];
        }

        return (new VpnXrayApiDriver($server))->getPureApiStatus();
    }

    public function updateServerPureApiMode(VpnServer $server, bool $enabled, ?string $redirectUrl = null): array
    {
        if (!$server->isApiDriver()) {
            return [
                'success' => false,
                'status' => 422,
                'message' => __('Kontrol Pure API hanya tersedia untuk server dengan driver REST API vpnxray-main.'),
            ];
        }

        return (new VpnXrayApiDriver($server))->updatePureApiMode($enabled, $redirectUrl);
    }

    public function getServerSshBanner(VpnServer $server): array
    {
        if (!$server->isApiDriver()) {
            return [
                'success' => false,
                'status' => 422,
                'message' => __('Banner SSH jarak jauh hanya tersedia untuk server berdriver VPNXray REST API.'),
            ];
        }

        return (new VpnXrayApiDriver($server))->getSshBanner();
    }

    public function updateServerSshBanner(VpnServer $server, string $content, bool $enabled): array
    {
        if (!$server->isApiDriver()) {
            return [
                'success' => false,
                'status' => 422,
                'message' => __('Banner SSH jarak jauh hanya tersedia untuk server berdriver VPNXray REST API.'),
            ];
        }

        return (new VpnXrayApiDriver($server))->updateSshBanner($content, $enabled);
    }

    public function createServerAdminRecoveryLink(VpnServer $server, int $ttlMinutes = 15): array
    {
        if (!$server->isApiDriver()) {
            return [
                'success' => false,
                'status' => 422,
                'message' => __('Link Recovery Panel Admin hanya tersedia untuk server dengan driver REST API vpnxray-main.'),
            ];
        }

        return (new VpnXrayApiDriver($server))->createAdminRecoveryLink($ttlMinutes);
    }

    public function checkUsername(string $username, ?string $protocol = null, ?VpnServer $server = null, ?Product $product = null): array
    {
        $resolved = $this->resolveServer($server, $product);
        if (!$resolved) {
            return [
                'success' => false,
                'available' => false,
                'exists' => false,
                'message' => __('Server VPN belum dikonfigurasi.'),
            ];
        }

        // When Unified Gateway is active for Xray protocols, check username against Primary Gateway namespace
        $gatewaySvc = app(VpnGatewayService::class);
        $checkServer = $resolved;
        $viaGateway = $protocol !== null && strtolower($protocol) !== 'ssh'
            ? $gatewaySvc->shouldRouteViaGateway($resolved, $protocol)
            : ($protocol === null && $gatewaySvc->isEnabled() && $gatewaySvc->primaryGateway() !== null && ($resolved->id === $gatewaySvc->primaryGateway()->id || $resolved->hasRelayConfig()));
        if ($viaGateway) {
            $checkServer = $gatewaySvc->primaryGateway() ?? $resolved;
        }

        // Global cross-protocol uniqueness check in local DB first (prevents duplicate username across VMESS/VLESS/Trojan/SS/SSH)
        $localExists = VpnAccount::query()
            ->whereRaw('LOWER(username) = ?', [strtolower($username)])
            ->where('status', '!=', 'failed')
            ->when($checkServer->exists, function ($q) use ($checkServer, $viaGateway) {
                if ($viaGateway) {
                    $q->where(function ($sub) use ($checkServer) {
                        $sub->where('gateway_server_id', $checkServer->id)
                            ->orWhere('vpn_server_id', $checkServer->id);
                    });
                } else {
                    $q->where('vpn_server_id', $checkServer->id);
                }
            })
            ->exists();

        if ($localExists) {
            return [
                'success' => true,
                'available' => false,
                'exists' => true,
                'message' => __('Username sudah terpakai.'),
            ];
        }

        // Always query panel globally (protocol = null) so cross-protocol collisions on the VPS are caught too
        $res = $this->driverFor($checkServer)->checkUsername($username, null);
        if (!empty($res['success']) && empty($res['available'])) {
            $res['message'] = __('Username sudah terpakai.');
        }

        return $res;
    }

    /**
     * Backward-compatible create method used by CLI commands and legacy callers.
     */
    public function createVpnAccount(
        $protocol,
        $username,
        $password,
        $durationDays,
        $quota = 0,
        $ipLimit = 1,
        ?VpnServer $server = null,
        ?string $idempotencyKey = null,
        string $sniMode = '3',
        ?string $externalRef = null,
        ?string $customUuid = null
    ): array {
        $resolved = $this->resolveServer($server);
        if (!$resolved) {
            return [
                'success' => false,
                'output' => 'Server VPN belum dikonfigurasi dengan benar di admin settings.',
                'message' => 'Server VPN belum dikonfigurasi dengan benar di admin settings.',
            ];
        }

        $payload = [
            'protocol' => strtolower((string) $protocol),
            'username' => (string) $username,
            'password' => $password !== null ? (string) $password : null,
            'days' => max(1, (int) $durationDays),
            'quota_gb' => max(0, (int) $quota),
            'ip_limit' => max(1, (int) $ipLimit),
            'sni_mode' => \App\Support\VpnSniPresets::vpsCompatibleKey($sniMode),
            'external_ref' => $externalRef ?: 'store',
        ];
        if ($customUuid !== null && trim($customUuid) !== '' && strtolower((string) $protocol) !== 'ssh') {
            $payload['uuid'] = trim($customUuid);
        }

        $res = $this->driverFor($resolved)->createAccount($payload, $idempotencyKey);
        $res['server'] = $resolved;

        return $res;
    }

    /**
     * Execute provisioning for a persisted VpnAccount (safe for post-DB::commit execution & admin retries).
     */
    public function provisionAccount(
        VpnAccount $account,
        int $days,
        ?string $idempotencyKey = null,
        string $sniMode = '3'
    ): VpnAccount {
        $chosenServer = $this->resolveServer($account->vpnServer, null, true);
        if (!$chosenServer) {
            $account->forceFill([
                'status' => 'failed',
                'last_error' => __('Tidak ada server VPN aktif yang dikonfigurasi.'),
                'config_link' => __('Server VPN belum dikonfigurasi.'),
            ])->save();

            return $account->fresh();
        }

        $gatewaySvc = app(VpnGatewayService::class);
        $useGateway = $gatewaySvc->shouldRouteViaGateway($chosenServer, (string) $account->protocol);
        $server = $useGateway ? ($gatewaySvc->primaryGateway() ?? $chosenServer) : $chosenServer;

        $key = $idempotencyKey ?: ("vpn-acct-{$account->id}-create");
        $priorTimedOut = $account->status === 'failed' && $this->isTimeoutOrTransientError((string) ($account->last_error ?? ''));

        $res = $this->createVpnAccount(
            $account->protocol,
            $account->username,
            $account->password,
            $days,
            $account->quota_gb ?? 0,
            max(1, (int) ($account->ip_limit ?? 1)),
            $server,
            $key,
            $sniMode,
            $account->external_ref ?: ('acct_' . $account->id),
            $account->uuid ?: null
        );

        $hadLiveTimeout = false;
        if (empty($res['success']) && $this->isTransientProvisionFailure($res)) {
            $hadLiveTimeout = true;
            if (!app()->runningUnitTests()) {
                usleep(800000);
            }
            $res = $this->createVpnAccount(
                $account->protocol,
                $account->username,
                $account->password,
                $days,
                $account->quota_gb ?? 0,
                max(1, (int) ($account->ip_limit ?? 1)),
                $server,
                $key,
                $sniMode,
                $account->external_ref ?: ('acct_' . $account->id),
                $account->uuid ?: null
            );
        }

        // Post-timeout reconciliation: if create succeeded on VPS just before connection dropped (e.g. mid-request Nginx reload)
        // and idempotency cache wasn't saved, a retry returns 409 Conflict — fetch detail & verify plausibility.
        if (empty($res['success']) && ((int) ($res['status'] ?? 0) === 409) && ($hadLiveTimeout || $priorTimedOut)) {
            $reconciled = $this->tryReconcileTimedOutAccount($server, $account, $days, $sniMode);
            if ($reconciled !== null) {
                $res = $reconciled;
            }
        }

        if (!empty($res['success'])) {
            $data = is_array($res['data'] ?? null) ? $res['data'] : [];
            $resolvedSni = \App\Support\VpnSniPresets::normalize($sniMode);
            if ($account->protocol !== 'ssh') {
                $data['sni_mode'] = $resolvedSni;
            }
            $expiredAt = self::parseRemoteExpiryDate($data['expired_at'] ?? null)
                ?? SystemTimezone::now()->addDays(max(1, $days))->endOfDay();

            $publicDomain = $useGateway
                ? ($data['domain'] ?? $gatewaySvc->unifiedDomain())
                : ($data['domain'] ?? $chosenServer->ssh_host ?? parse_url((string) $chosenServer->base_url, PHP_URL_HOST) ?? $account->server_ip);

            $account->forceFill([
                'vpn_server_id' => $chosenServer->exists ? $chosenServer->id : $account->vpn_server_id,
                'gateway_server_id' => ($useGateway && $server->exists) ? $server->id : null,
                'routed_server_id' => ($useGateway && $chosenServer->exists) ? $chosenServer->id : null,
                'server_ip' => $publicDomain,
                'uuid' => $data['uuid'] ?? $account->uuid,
                'quota_gb' => (int) ($data['quota_gb'] ?? $account->quota_gb ?? 0),
                'ip_limit' => max(1, (int) ($data['ip_limit'] ?? $account->ip_limit ?? 1)),
                'config_payload' => !empty($data) ? $data : $account->config_payload,
                'config_link' => (string) ($data['formatted_text'] ?? $res['output'] ?? $account->config_link),
                'expired_at' => $expiredAt,
                'status' => 'active',
                'suspended_by_role' => null,
                'suspended_by_user_id' => null,
                'suspended_reason' => null,
                'suspended_at' => null,
                'last_synced_at' => now(),
                'last_error' => null,
            ])->save();

            // If routed to an Exit Node (different from Primary Gateway), sync Gateway Xray routing rules immediately
            if ($useGateway && $chosenServer->exists && $server->exists && $chosenServer->id !== $server->id) {
                try {
                    $syncRes = $gatewaySvc->syncGateway($server);
                    if (empty($syncRes['success'])) {
                        \Illuminate\Support\Facades\Log::warning('Unified Gateway route sync after provision failed', [
                            'vpn_account_id' => $account->id,
                            'gateway_id' => $server->id,
                            'routed_id' => $chosenServer->id,
                            'message' => $syncRes['message'] ?? '',
                        ]);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Unified Gateway route sync exception after provision: ' . $e->getMessage());
                }
            }
        } else {
            $rawErr = (string) ($res['message'] ?? $res['output'] ?? 'Provisioning failed');
            $cleanErr = self::sanitizeErrorMessage($rawErr);
            $existingLink = (string) ($account->config_link ?? '');
            $nextConfigLink = ($existingLink === '' || str_starts_with($existingLink, 'Failed:'))
                ? ('Failed: ' . $cleanErr)
                : $existingLink;

            $account->forceFill([
                'vpn_server_id' => $chosenServer->exists ? $chosenServer->id : $account->vpn_server_id,
                'status' => 'failed',
                'last_error' => Str::limit($cleanErr, 1000),
                'config_link' => $nextConfigLink,
            ])->save();
        }

        return $account->fresh();
    }

    public function renewAccount(
        VpnAccount $account,
        int $days,
        ?int $quotaGb = null,
        ?int $ipLimit = null,
        ?string $idempotencyKey = null
    ): array {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        $res = $this->driverFor($server)->renewAccount(
            $account->protocol,
            $account->username,
            $days,
            $quotaGb,
            $ipLimit,
            $idempotencyKey ?: ('vpn-renew-' . $account->id . '-' . Str::uuid())
        );

        if (!empty($res['success'])) {
            $data = is_array($res['data'] ?? null) ? $res['data'] : [];
            $detail = is_array($data['detail'] ?? null) ? $data['detail'] : null;
            $newExp = self::parseRemoteExpiryDate($data['expired_at'] ?? null)
                ?? ($account->expired_at && $account->expired_at->isFuture()
                    ? $account->expired_at->copy()->timezone(SystemTimezone::active())->addDays($days)->endOfDay()
                    : SystemTimezone::now()->addDays($days)->endOfDay());

            $update = [
                'expired_at' => $newExp,
                'expiry_notified_stage' => null,
                'expiry_notified_at' => null,
                'status' => 'active',
                'quota_gb' => $quotaGb ?? (int) ($data['quota_gb'] ?? $account->quota_gb),
                'ip_limit' => $ipLimit ?? max(1, (int) ($data['ip_limit'] ?? $account->ip_limit)),
                'suspended_by_role' => null,
                'suspended_by_user_id' => null,
                'suspended_reason' => null,
                'suspended_at' => null,
                'last_synced_at' => now(),
                'last_error' => null,
            ];

            if ($detail) {
                $update['config_payload'] = $detail;
                if (!empty($detail['formatted_text'])) {
                    $update['config_link'] = $detail['formatted_text'];
                }
                if (!empty($detail['uuid'])) {
                    $update['uuid'] = $detail['uuid'];
                }
            }

            $account->forceFill($update)->save();
        } else {
            $account->forceFill(['last_error' => Str::limit((string) ($res['message'] ?? 'Renew failed'), 1000)])->save();
        }

        return $res;
    }

    public function updateAccountInfo(VpnAccount $account, array $payload): array
    {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        $expiryMode = in_array((string) ($payload['expiry_mode'] ?? 'keep'), ['keep', 'add', 'reduce', 'set_date'], true)
            ? (string) ($payload['expiry_mode'] ?? 'keep')
            : 'keep';
        $days = max(0, min(365, (int) ($payload['days'] ?? 0)));
        $targetDate = isset($payload['expired_at']) && trim((string) $payload['expired_at']) !== ''
            ? trim((string) $payload['expired_at'])
            : null;
        $quotaGb = array_key_exists('quota_gb', $payload) && $payload['quota_gb'] !== null && $payload['quota_gb'] !== ''
            ? max(0, min(10000, (int) $payload['quota_gb']))
            : null;
        $ipLimit = array_key_exists('ip_limit', $payload) && $payload['ip_limit'] !== null && $payload['ip_limit'] !== ''
            ? max(1, min(50, (int) $payload['ip_limit']))
            : null;
        $password = $account->protocol === 'ssh' && isset($payload['password']) && trim((string) $payload['password']) !== ''
            ? (string) $payload['password']
            : null;
        $reactivate = !empty($payload['reactivate']);

        $apiBody = [
            'expiry_mode' => $expiryMode,
            'days' => $days,
            'reactivate' => $reactivate,
        ];
        if ($targetDate !== null) {
            $apiBody['expired_at'] = $targetDate;
        }
        if ($quotaGb !== null && $account->protocol !== 'ssh') {
            $apiBody['quota_gb'] = $quotaGb;
        }
        if ($ipLimit !== null) {
            $apiBody['ip_limit'] = $ipLimit;
        }
        if ($password !== null) {
            $apiBody['password'] = $password;
        }

        $res = $this->driverFor($server)->updateAccount($account->protocol, $account->username, $apiBody);

        if (!empty($res['success'])) {
            $data = is_array($res['data'] ?? null) ? $res['data'] : [];
            $detail = is_array($data['detail'] ?? null) ? $data['detail'] : null;

            $newExp = $account->expired_at;
            if (!empty($data['expired_at'])) {
                $newExp = self::parseRemoteExpiryDate($data['expired_at']) ?? $account->expired_at;
            } elseif ($expiryMode === 'add' && $days > 0) {
                $anchor = $account->expired_at && $account->expired_at->isFuture()
                    ? $account->expired_at->copy()->timezone(SystemTimezone::active())
                    : SystemTimezone::now();
                $newExp = $anchor->addDays($days)->endOfDay();
            } elseif ($expiryMode === 'reduce' && $days > 0) {
                $anchor = $account->expired_at
                    ? $account->expired_at->copy()->timezone(SystemTimezone::active())
                    : SystemTimezone::now();
                $newExp = $anchor->subDays($days)->endOfDay();
            } elseif ($expiryMode === 'set_date' && $targetDate) {
                $newExp = self::parseRemoteExpiryDate($targetDate) ?? $account->expired_at;
            }

            $remoteStatus = (string) ($data['status'] ?? ($reactivate ? 'active' : $account->status));
            $update = [
                'expired_at' => $newExp,
                'quota_gb' => $quotaGb ?? (int) ($data['quota_gb'] ?? $account->quota_gb),
                'ip_limit' => $ipLimit ?? max(1, (int) ($data['ip_limit'] ?? $account->ip_limit)),
                'last_synced_at' => now(),
                'last_error' => null,
            ];

            if ($password !== null) {
                $update['password'] = $password;
            }
            if (array_key_exists('purchase_price', $payload) && $payload['purchase_price'] !== null && $payload['purchase_price'] !== '') {
                $priceInt = max(0, (int) $payload['purchase_price']);
                $update['purchase_price'] = $priceInt > 0 ? $priceInt : null;
            }
            if ($newExp && $newExp->isFuture()) {
                $update['expiry_notified_stage'] = null;
                $update['expiry_notified_at'] = null;
            }

            if ($reactivate || $remoteStatus === 'active') {
                $update['status'] = 'active';
                $update['suspended_by_role'] = null;
                $update['suspended_by_user_id'] = null;
                $update['suspended_reason'] = null;
                $update['suspended_at'] = null;
            } elseif ($remoteStatus === 'suspended') {
                $update['status'] = 'suspended';
            }

            if ($detail) {
                $update['config_payload'] = $detail;
                if (!empty($detail['formatted_text'])) {
                    $update['config_link'] = $detail['formatted_text'];
                }
                if (!empty($detail['uuid'])) {
                    $update['uuid'] = $detail['uuid'];
                }
            }

            $account->forceFill($update)->save();
        } else {
            $account->forceFill(['last_error' => Str::limit(self::sanitizeErrorMessage((string) ($res['message'] ?? 'Update info failed')), 1000)])->save();
        }

        return $res;
    }

    public function reduceAccount(
        VpnAccount $account,
        int $days,
        ?int $quotaGb = null,
        ?int $ipLimit = null
    ): array {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        $res = $this->driverFor($server)->reduceAccount(
            $account->protocol,
            $account->username,
            $days,
            $quotaGb,
            $ipLimit
        );

        if (!empty($res['success'])) {
            $data = is_array($res['data'] ?? null) ? $res['data'] : [];
            $detail = is_array($data['detail'] ?? null) ? $data['detail'] : null;
            $newExp = self::parseRemoteExpiryDate($data['expired_at'] ?? null)
                ?? ($account->expired_at
                    ? $account->expired_at->copy()->timezone(SystemTimezone::active())->subDays($days)->endOfDay()
                    : SystemTimezone::now()->endOfDay());

            $newStatus = $newExp->isPast() ? 'expired' : $account->status;

            $update = [
                'expired_at' => $newExp,
                'status' => $newStatus,
                'quota_gb' => $quotaGb ?? (int) ($data['quota_gb'] ?? $account->quota_gb),
                'ip_limit' => $ipLimit ?? max(1, (int) ($data['ip_limit'] ?? $account->ip_limit)),
                'last_synced_at' => now(),
                'last_error' => null,
            ];

            if ($detail) {
                $update['config_payload'] = $detail;
                if (!empty($detail['formatted_text'])) {
                    $update['config_link'] = $detail['formatted_text'];
                }
                if (!empty($detail['uuid'])) {
                    $update['uuid'] = $detail['uuid'];
                }
            }

            $account->forceFill($update)->save();

            return [
                'success' => true,
                'message' => __('Masa aktif akun :user berhasil dikurangi :days hari.', ['user' => $account->username, 'days' => $days]),
                'data' => array_merge($data, ['expired_at' => $newExp->toDateTimeString()]),
            ];
        } else {
            $account->forceFill(['last_error' => Str::limit((string) ($res['message'] ?? 'Reduce duration failed'), 1000)])->save();
        }

        return $res;
    }

    public function suspendAccount(VpnAccount $account, string $actorRole, ?int $actorUserId = null, ?string $reason = null): array
    {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        $isLockedRole = in_array($actorRole, ['admin', 'system'], true);
        $res = $this->driverFor($server)->suspendAccount($account->protocol, $account->username, $reason, $isLockedRole);

        if (!empty($res['success'])) {
            $storedRole = $actorRole === 'system' ? 'system' : ($actorRole === 'admin' ? 'admin' : 'customer');
            $formattedReason = $storedRole === 'system'
                ? $this->formatSuspendReason($reason, true)
                : ($reason ?: ($storedRole === 'admin' ? __('Ditangguhkan oleh Admin') : __('Ditangguhkan mandiri oleh pemilik')));

            $account->forceFill([
                'status' => 'suspended',
                'suspended_by_role' => $storedRole,
                'suspended_by_user_id' => $storedRole === 'system' ? null : $actorUserId,
                'suspended_reason' => $formattedReason,
                'suspended_at' => now(),
                'last_synced_at' => now(),
                'last_error' => null,
            ])->save();
        } else {
            $account->forceFill(['last_error' => Str::limit((string) ($res['message'] ?? 'Suspend failed'), 1000)])->save();
        }

        return $res;
    }

    public function unsuspendAccount(VpnAccount $account): array
    {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        $res = $this->driverFor($server)->unsuspendAccount($account->protocol, $account->username);

        if (!empty($res['success'])) {
            $account->forceFill([
                'status' => 'active',
                'suspended_by_role' => null,
                'suspended_by_user_id' => null,
                'suspended_reason' => null,
                'suspended_at' => null,
                'last_synced_at' => now(),
                'last_error' => null,
            ])->save();
        } else {
            $account->forceFill(['last_error' => Str::limit((string) ($res['message'] ?? 'Unsuspend failed'), 1000)])->save();
        }

        return $res;
    }

    public function deleteAccount(VpnAccount $account, bool $deleteLocalOnSuccess = true, bool $syncGateway = true): array
    {
        $wasGatewayRouted = $account->isGatewayRouted();
        $gatewayServer = $wasGatewayRouted ? $account->effectivePanelServer() : null;
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            if ($deleteLocalOnSuccess) {
                $account->delete();
                return ['success' => true, 'message' => __('Akun lokal berhasil dihapus (server tidak terhubung).')];
            }
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        $res = $this->driverFor($server)->deleteAccount($account->protocol, $account->username);

        if (!empty($res['success']) || ($res['status'] ?? null) === 404) {
            if ($deleteLocalOnSuccess) {
                $account->delete();
            }
            if ($syncGateway && $wasGatewayRouted && $gatewayServer && $gatewayServer->exists) {
                try {
                    app(VpnGatewayService::class)->syncGateway($gatewayServer);
                } catch (\Throwable) {
                    // Non-blocking route cleanup
                }
            }
            return ['success' => true, 'message' => __('Akun VPN berhasil dihapus permanen.')];
        }

        $account->forceFill(['last_error' => Str::limit(self::sanitizeErrorMessage((string) ($res['message'] ?? 'Delete failed')), 1000)])->save();
        return $res;
    }

    public static function sanitizeErrorMessage(string $raw): string
    {
        $clean = preg_replace('/\x1B(?:[@-Z\\\\-_]|\[[0-?]*[ -\/]*[@-~])/', '', $raw) ?? $raw;
        $clean = str_replace(["\r", "\0"], '', $clean);
        $clean = preg_replace('/[-=─━┌┐└┘│]{4,}/u', ' ', $clean) ?? $clean;
        $clean = preg_replace('/PILIH KONFIGURASI CUSTOM SNI/i', ' ', $clean) ?? $clean;
        $clean = preg_replace('/\b[1-7]\)\s*(?:support\.zoom\.us|live\.iflix\.com|Tanpa konfigurasi|ava\.game\.naver\.com|df\.game\.naver\.com|plus-store\.game\.naver\.com|api24-normal-alisg\.tiktokv\.com)(?:\s*\([^)]*\))?/i', ' ', $clean) ?? $clean;
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);

        return $clean !== '' ? $clean : 'Provisioning failed';
    }

    /**
     * Format provisioning errors safely for customer-facing pages without leaking internal API URLs or libcurl links.
     */
    public static function formatCustomerFriendlyError(string $raw): string
    {
        $clean = self::sanitizeErrorMessage($raw);
        $lower = strtolower($clean);

        if (str_contains($lower, 'curl error 28') || str_contains($lower, 'timed out') || str_contains($lower, '504') || str_contains($lower, 'operation timed out')) {
            return __('Koneksi ke server VPN sedang sibuk atau melewati batas waktu (timeout). Silakan hubungi admin untuk sinkronisasi atau provisioning ulang.');
        }

        if (str_contains($lower, 'already exists') || str_contains($lower, 'sudah terdaftar') || str_contains($lower, 'sudah terpakai')) {
            return __('Username sudah terdaftar di server VPN. Silakan hubungi admin untuk penggantian username atau sinkronisasi akun.');
        }

        // Strip raw internal URLs or libcurl help references before displaying to customers
        $safe = preg_replace('/\s*\(see\s+https?:\/\/curl\.haxx\.se[^\)]*\)/i', '', $clean) ?? $clean;
        $safe = preg_replace('/\s+for\s+https?:\/\/\S+/i', '', $safe) ?? $safe;
        $safe = trim(preg_replace('/https?:\/\/\S+/i', '', $safe) ?? $safe);

        return $safe !== '' ? $safe : __('Terjadi kendala sementara pada server VPN.');
    }

    private function isTimeoutOrTransientError(string $msg): bool
    {
        $lower = strtolower($msg);
        return str_contains($lower, 'timed out')
            || str_contains($lower, 'curl error 28')
            || str_contains($lower, 'connection refused')
            || str_contains($lower, 'empty reply')
            || str_contains($lower, 'reset by peer')
            || str_contains($lower, '504')
            || str_contains($lower, '502')
            || str_contains($lower, '503');
    }

    private function isTransientProvisionFailure(array $res): bool
    {
        $status = (int) ($res['status'] ?? 0);
        if (in_array($status, [502, 503, 504], true)) {
            return true;
        }

        return $this->isTimeoutOrTransientError((string) ($res['message'] ?? $res['output'] ?? ''));
    }

    private function tryReconcileTimedOutAccount(VpnServer $server, VpnAccount $account, int $days, string $sniMode): ?array
    {
        if (!$server->isApiDriver()) {
            return null;
        }

        $detail = $this->driverFor($server)->getAccountDetail($account->protocol, $account->username, $sniMode);
        if (empty($detail['success']) || !is_array($detail['data'] ?? null)) {
            return null;
        }

        $data = $detail['data'];
        if (strtolower((string) ($data['username'] ?? '')) !== strtolower($account->username)) {
            return null;
        }
        if (strtolower((string) ($data['protocol'] ?? $account->protocol)) !== strtolower($account->protocol)) {
            return null;
        }
        if (!empty($account->uuid) && !empty($data['uuid']) && strtolower((string) $data['uuid']) !== strtolower((string) $account->uuid)) {
            return null;
        }

        if (!empty($data['expired_at'])) {
            try {
                $tz = SystemTimezone::active();
                $remoteExp = (self::parseRemoteExpiryDate($data['expired_at']) ?? Carbon::parse($data['expired_at'], $tz))->copy()->startOfDay();
                $expectedFromNow = SystemTimezone::now()->addDays(max(1, $days))->startOfDay();
                $expectedFromCreated = $account->created_at
                    ? $account->created_at->copy()->timezone($tz)->addDays(max(1, $days))->startOfDay()
                    : $expectedFromNow;

                $matchesNow = abs($remoteExp->diffInDays($expectedFromNow, false)) <= 2;
                $matchesCreated = abs($remoteExp->diffInDays($expectedFromCreated, false)) <= 2;
                if (!$matchesNow && !$matchesCreated) {
                    return null;
                }
            } catch (\Throwable $e) {
                return null;
            }
        }

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Reconciled timed-out VPN account from panel.',
            'data' => $data,
            'output' => (string) ($data['formatted_text'] ?? ''),
        ];
    }

    public function syncAccountFromPanel(VpnAccount $account): array
    {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN tidak ditemukan.')];
        }

        $res = $this->driverFor($server)->getAccountDetail($account->protocol, $account->username);
        if (empty($res['success'])) {
            return $res;
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $update = [
            'config_payload' => $data,
            'last_synced_at' => now(),
            'last_error' => null,
        ];
        if (!empty($data['domain'])) {
            $update['server_ip'] = $data['domain'];
        }
        if (!empty($data['uuid'])) {
            $update['uuid'] = $data['uuid'];
        }
        if (!empty($data['formatted_text'])) {
            $update['config_link'] = $data['formatted_text'];
        }
        if (isset($data['quota_gb'])) {
            $update['quota_gb'] = (int) $data['quota_gb'];
        }
        if (isset($data['ip_limit'])) {
            $update['ip_limit'] = max(1, (int) $data['ip_limit']);
        }
        if (!empty($data['expired_at'])) {
            $parsedExp = self::parseRemoteExpiryDate($data['expired_at']);
            if ($parsedExp) {
                $update['expired_at'] = $parsedExp;
            }
        }

        $this->applyRemoteStatusUpdate($account, $data, $update);

        return ['success' => true, 'message' => __('Konfigurasi akun berhasil disinkronkan dari panel VPN.'), 'data' => $data];
    }

    /**
     * Format raw VPS suspend reason (e.g. "auto-limit:vless:ip=3/1:strike=2") into clear Indonesian copy.
     */
    public function formatSuspendReason(?string $rawReason, bool $isAuto = false): string
    {
        $raw = trim((string) ($rawReason ?? ''));
        $lower = strtolower($raw);

        if (preg_match('/^auto-limit:[^:]+:ip=(\d+)\/(\d+)(?::strike=(\d+))?/i', $raw, $m)) {
            $detected = (int) $m[1];
            $limit = max(1, (int) $m[2]);
            return __('Pelanggaran batas multi-login (:detected IP terdeteksi, batas maksimal :limit IP)', [
                'detected' => $detected,
                'limit' => $limit,
            ]);
        }

        if (preg_match('/^auto-expired:[^:]+(?::exp=([0-9-]+))?(?::grace_until=([0-9-]+))?/i', $raw, $m)) {
            if (!empty($m[2])) {
                try {
                    $until = (self::parseRemoteExpiryDate($m[2]) ?? Carbon::parse($m[2], SystemTimezone::active()))->format('d M Y');
                    return __('Kadaluarsa — Masa tenggang hingga :until 23:59 :tz (hapus otomatis setelah 3 hari)', [
                        'until' => $until,
                        'tz' => SystemTimezone::abbr(),
                    ]);
                } catch (\Throwable $e) {
                    // Fallback below
                }
            }
            return __('Kadaluarsa — Akun disuspend otomatis (masa tenggang 3 hari sebelum dihapus permanen)');
        }

        if (str_starts_with($lower, 'auto-quota')) {
            return __('Kuota data akun VPN telah habis');
        }

        if ($isAuto || str_starts_with($lower, 'auto-')) {
            return $raw !== '' && !in_array($lower, ['auto', 'auto-limit'], true)
                ? __('Pelanggaran batas penggunaan otomatis (:raw)', ['raw' => Str::limit($raw, 120)])
                : __('Pelanggaran batas penggunaan otomatis oleh sistem');
        }

        if ($raw === '' || in_array($lower, ['manual', 'admin_suspend'], true)) {
            return __('Ditangguhkan oleh Admin');
        }

        if ($lower === 'customer_suspend') {
            return __('Ditangguhkan mandiri oleh pemilik');
        }

        return Str::limit($raw, 240);
    }

    /**
     * Atomically apply remote panel status & metadata updates to a local VpnAccount.
     * Detects active -> suspended (auto-suspend or remote admin suspend) and suspended -> active transitions,
     * updating lock metadata and sending anti-spam Telegram + Website notifications once per transition.
     *
     * @return array{status_changed: bool, action: string|null, actor_role: string|null}
     */
    public function applyRemoteStatusUpdate(VpnAccount $account, array $remote, array $extraUpdate = []): array
    {
        $remoteStatus = isset($remote['status']) && in_array($remote['status'], ['active', 'suspended', 'expired'], true)
            ? (string) $remote['status']
            : null;
        $rawReason = trim((string) ($remote['suspend_reason'] ?? ''));
        $isAuto = !empty($remote['auto_suspended']) || str_starts_with(strtolower($rawReason), 'auto-');
        $isRemoteAdminSusp = !empty($remote['admin_suspended']);

        $notifyAction = null;
        $notifyRole = 'admin';
        $notifyReason = null;
        $lockedAccount = null;

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $account,
            $extraUpdate,
            $remoteStatus,
            $rawReason,
            $isAuto,
            $isRemoteAdminSusp,
            &$notifyAction,
            &$notifyRole,
            &$notifyReason,
            &$lockedAccount
        ) {
            $locked = VpnAccount::with(['user', 'vpnServer'])
                ->where('id', $account->id)
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                return;
            }

            $previousStatus = (string) $locked->status;
            $effectiveStatus = $remoteStatus ?: $previousStatus;

            $update = array_merge([
                'last_synced_at' => now(),
                'last_error' => null,
            ], $extraUpdate);

            if ($remoteStatus !== null) {
                $update['status'] = $remoteStatus;
            }

            if ($effectiveStatus === 'suspended') {
                if ($previousStatus !== 'suspended') {
                    // Fresh remote suspension detected (e.g. VPS limit-ip auto-suspend or panel admin suspend)
                    $actorRole = $isAuto ? 'system' : ($isRemoteAdminSusp || strtolower($rawReason) !== 'customer_suspend' ? 'admin' : 'customer');
                    $humanReason = $this->formatSuspendReason($rawReason, $isAuto);

                    $update['suspended_by_role'] = $actorRole;
                    if ($actorRole === 'system') {
                        $update['suspended_by_user_id'] = null;
                    }
                    $update['suspended_reason'] = $humanReason;
                    $update['suspended_at'] = $locked->suspended_at ?: now();

                    if (in_array($actorRole, ['system', 'admin'], true)) {
                        $notifyAction = 'suspended';
                        $notifyRole = $actorRole;
                        $notifyReason = $humanReason;
                    }
                } elseif ($isAuto && $locked->suspended_by_role !== 'system') {
                    // Backfill lock metadata if previously synced without system role (no duplicate notification)
                    $update['suspended_by_role'] = 'system';
                    $update['suspended_by_user_id'] = null;
                    if (empty($locked->suspended_reason)) {
                        $update['suspended_reason'] = $this->formatSuspendReason($rawReason, true);
                    }
                    if (empty($locked->suspended_at)) {
                        $update['suspended_at'] = now();
                    }
                } elseif ($isRemoteAdminSusp && empty($locked->suspended_by_role)) {
                    $update['suspended_by_role'] = 'admin';
                }
            } elseif ($previousStatus === 'suspended' && $effectiveStatus === 'active') {
                $wasLockedByAdminOrSystem = in_array($locked->suspended_by_role, ['admin', 'system'], true);
                $update['suspended_by_role'] = null;
                $update['suspended_by_user_id'] = null;
                $update['suspended_reason'] = null;
                $update['suspended_at'] = null;

                if ($wasLockedByAdminOrSystem) {
                    $notifyAction = 'unsuspended';
                    $notifyRole = 'admin';
                }
            }

            $locked->forceFill($update)->save();
            $lockedAccount = $locked;
        });

        $account->refresh();

        if ($lockedAccount && $notifyAction !== null) {
            try {
                if ($notifyAction === 'suspended') {
                    if ($lockedAccount->user) {
                        $lockedAccount->user->notify(new \App\Notifications\VpnStatusNotification($lockedAccount, 'suspended', $notifyReason, $notifyRole));
                    }
                    \App\Services\TelegramService::notifyVpnStatusChanged($lockedAccount, 'suspended', $notifyReason, $notifyRole);

                    if ($notifyRole === 'system') {
                        \App\Services\TelegramService::notifyAdminVpnAutoSuspended($lockedAccount, $notifyReason);
                    }

                    \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
                        'action' => $notifyRole === 'system' ? 'vpn_auto_suspend_detected' : 'vpn_remote_suspend_detected',
                        'actor_id' => null,
                        'entity_type' => 'vpn_account',
                        'entity_id' => $lockedAccount->id,
                        'detail' => \App\Models\AuditLog::maskSensitiveData("username={$lockedAccount->username}; protocol={$lockedAccount->protocol}; role={$notifyRole}; reason={$notifyReason}"),
                        'created_at' => now(),
                    ]);
                } elseif ($notifyAction === 'unsuspended') {
                    if ($lockedAccount->user) {
                        $lockedAccount->user->notify(new \App\Notifications\VpnStatusNotification($lockedAccount, 'unsuspended'));
                    }
                    \App\Services\TelegramService::notifyVpnStatusChanged($lockedAccount, 'unsuspended');
                }
            } catch (\Throwable $e) {
                Log::warning('VPN remote status transition notification failed: ' . $e->getMessage(), [
                    'vpn_account_id' => $lockedAccount->id,
                    'action' => $notifyAction,
                    'actor_role' => $notifyRole,
                ]);
            }
        }

        return [
            'status_changed' => $notifyAction !== null,
            'action' => $notifyAction,
            'actor_role' => $notifyAction !== null ? $notifyRole : null,
        ];
    }

    /**
     * Bulk-sync account statuses (active / suspended / expired) for all local VPN accounts on a server.
     * Single lightweight API call (include_config = false) — ideal for 1-minute cron & page auto-sync.
     */
    public function syncServerStatuses(VpnServer $server): array
    {
        if (!$server->isApiDriver()) {
            return [
                'success' => false,
                'message' => __('Sinkronisasi status otomatis memerlukan driver REST API vpnxray-main.'),
            ];
        }

        $res = $this->driverFor($server)->listAccounts(null, 'all', null, false);
        if (empty($res['success'])) {
            return $res;
        }

        $remoteAccounts = is_array($res['accounts'] ?? null) ? $res['accounts'] : [];
        if (empty($remoteAccounts)) {
            return [
                'success' => true,
                'checked' => 0,
                'suspended_notified' => 0,
                'unsuspended_notified' => 0,
            ];
        }

        $localAccounts = VpnAccount::query()
            ->where(function ($q) use ($server) {
                $q->where('gateway_server_id', $server->id)
                  ->orWhere(function ($q2) use ($server) {
                      $q2->whereNull('gateway_server_id')
                         ->where('vpn_server_id', $server->id);
                  });
            })
            ->whereNotIn('status', ['failed', 'provisioning'])
            ->get()
            ->keyBy(fn (VpnAccount $a) => strtolower($a->protocol . ':' . $a->username));

        $checked = 0;
        $suspendedNotified = 0;
        $unsuspendedNotified = 0;

        foreach ($remoteAccounts as $remote) {
            $proto = strtolower((string) ($remote['protocol'] ?? ''));
            $uname = (string) ($remote['username'] ?? '');
            if ($proto === '' || $uname === '') {
                continue;
            }

            $key = strtolower($proto . ':' . $uname);
            $local = $localAccounts->get($key);
            if (!$local) {
                continue;
            }

            $extra = [];
            if (!empty($remote['expired_at'])) {
                try {
                    $parsedExp = self::parseRemoteExpiryDate($remote['expired_at']);
                    if ($parsedExp) {
                        $extra['expired_at'] = $parsedExp;
                    }
                } catch (\Throwable $e) {
                    // Ignore malformed date
                }
            }
            if (isset($remote['quota_gb'])) {
                $extra['quota_gb'] = (int) $remote['quota_gb'];
            }
            if (isset($remote['ip_limit'])) {
                $extra['ip_limit'] = max(1, (int) $remote['ip_limit']);
            }

            $outcome = $this->applyRemoteStatusUpdate($local, $remote, $extra);
            $checked++;

            if ($outcome['action'] === 'suspended') {
                $suspendedNotified++;
            } elseif ($outcome['action'] === 'unsuspended') {
                $unsuspendedNotified++;
            }
        }

        return [
            'success' => true,
            'checked' => $checked,
            'suspended_notified' => $suspendedNotified,
            'unsuspended_notified' => $unsuspendedNotified,
        ];
    }

    public function listRemoteAccounts(VpnServer $server, ?string $protocol = null, ?string $status = null, ?string $search = null, bool $includeConfig = false): array
    {
        return $this->driverFor($server)->listAccounts($protocol, $status, $search, $includeConfig);
    }

    /**
     * Fetch active/recent device log & IP limit violation history from panel VPS (Admin monitoring).
     */
    public function getAccountDevices(VpnAccount $account, int $windowMinutes = 60): array
    {
        $server = $this->resolveServer($account->effectivePanelServer());
        if (!$server) {
            return ['success' => false, 'message' => __('Server VPN untuk akun ini tidak ditemukan.')];
        }

        return $this->driverFor($server)->getAccountDevices($account->protocol, $account->username, $windowMinutes);
    }

    /**
     * Fetch live destination activity (opened websites & apps from Xray access.log) from a PanelXray VPS.
     */
    public function getTrafficActivity(
        VpnServer $server,
        int $windowMinutes = 15,
        ?string $username = null,
        int $limit = 150,
        bool $includeNoise = false
    ): array {
        return $this->driverFor($server)->getTrafficActivity($windowMinutes, $username, $limit, $includeNoise);
    }

    /**
     * Sync live traffic (Upload/Download) for all accounts on a server using anti-reset high-water-mark accumulation.
     * Persists both lifetime totals on `vpn_accounts` and daily buckets on `vpn_traffic_logs`.
     */
    public function syncServerTraffic(VpnServer $server): array
    {
        $res = $this->driverFor($server)->getTrafficStats();
        if (empty($res['success'])) {
            return $res;
        }

        $accountsMap = is_array($res['data']['accounts'] ?? null) ? $res['data']['accounts'] : [];
        if (empty($accountsMap)) {
            return ['success' => true, 'updated' => 0, 'message' => __('Tidak ada data traffic baru dari panel.')];
        }

        // Case-insensitive lookup map by username
        $normalized = [];
        foreach ($accountsMap as $uname => $stats) {
            if (!is_array($stats)) {
                continue;
            }
            $normalized[strtolower((string) $uname)] = [
                'uplink' => max(0, (int) ($stats['uplink_bytes'] ?? 0)),
                'downlink' => max(0, (int) ($stats['downlink_bytes'] ?? 0)),
            ];
        }

        $localAccounts = VpnAccount::query()
            ->where(function ($q) use ($server) {
                $q->where('gateway_server_id', $server->id)
                  ->orWhere(function ($q2) use ($server) {
                      $q2->whereNull('gateway_server_id')
                         ->where('vpn_server_id', $server->id);
                  });
            })
            ->get();
        $today = now()->toDateString();
        $updated = 0;

        foreach ($localAccounts as $acc) {
            $key = strtolower((string) $acc->username);
            if (!isset($normalized[$key])) {
                continue;
            }

            $currUp = $normalized[$key]['uplink'];
            $currDown = $normalized[$key]['downlink'];

            $this->applyTrafficSnapshot($acc, $currUp, $currDown, $today);
            $updated++;
        }

        return [
            'success' => true,
            'updated' => $updated,
            'message' => __('Traffic :count akun berhasil disinkronkan.', ['count' => $updated]),
        ];
    }

    /**
     * Apply a panel traffic counter snapshot safely using high-water-mark delta so restarts/reboots NEVER reset totals.
     */
    public function applyTrafficSnapshot(VpnAccount $account, int $currentPanelUp, int $currentPanelDown, ?string $date = null): void
    {
        $currentPanelUp = max(0, $currentPanelUp);
        $currentPanelDown = max(0, $currentPanelDown);
        $lastUp = max(0, (int) ($account->last_panel_uplink_bytes ?? 0));
        $lastDown = max(0, (int) ($account->last_panel_downlink_bytes ?? 0));

        // If panel counter dropped (Xray restart or VPS reboot), treat full current reading as new delta
        $deltaUp = $currentPanelUp >= $lastUp ? ($currentPanelUp - $lastUp) : $currentPanelUp;
        $deltaDown = $currentPanelDown >= $lastDown ? ($currentPanelDown - $lastDown) : $currentPanelDown;

        $account->forceFill([
            'uplink_bytes' => max(0, (int) ($account->uplink_bytes ?? 0)) + $deltaUp,
            'downlink_bytes' => max(0, (int) ($account->downlink_bytes ?? 0)) + $deltaDown,
            'last_panel_uplink_bytes' => $currentPanelUp,
            'last_panel_downlink_bytes' => $currentPanelDown,
            'traffic_synced_at' => now(),
        ])->save();

        if ($deltaUp > 0 || $deltaDown > 0) {
            $logDate = $date ?: now()->toDateString();
            $existing = \App\Models\VpnTrafficLog::where('vpn_account_id', $account->id)
                ->where('date', $logDate)
                ->first();
            if ($existing) {
                $existing->increment('uplink_bytes', $deltaUp);
                $existing->increment('downlink_bytes', $deltaDown);
            } else {
                \App\Models\VpnTrafficLog::create([
                    'vpn_account_id' => $account->id,
                    'date' => $logDate,
                    'uplink_bytes' => $deltaUp,
                    'downlink_bytes' => $deltaDown,
                ]);
            }
        }
    }

    /**
     * Resolve traffic totals (per-account map & aggregate sum) for a set of account IDs across a selected time range.
     *
     * @param  array<int, int>  $accountIds
     * @return array{per_account: array<int, array{uplink: int, downlink: int, total: int}>, total_uplink: int, total_downlink: int, total_bytes: int}
     */
    public function resolveTrafficForRange(string $range, ?int $userId = null, array $pageAccountIds = []): array
    {
        if ($range === '1d') {
            $range = 'today';
        }
        $range = in_array($range, ['all', 'today', '7d', '30d', 'month'], true) ? $range : 'all';

        if ($range === 'all') {
            $aggQuery = VpnAccount::query();
            if ($userId !== null) {
                $aggQuery->where('user_id', $userId);
            }
            $agg = $aggQuery->selectRaw('COALESCE(SUM(uplink_bytes), 0) as up_sum, COALESCE(SUM(downlink_bytes), 0) as down_sum')->first();
            $totalUp = (int) ($agg->up_sum ?? 0);
            $totalDown = (int) ($agg->down_sum ?? 0);

            $perAccount = [];
            if (!empty($pageAccountIds)) {
                $rows = VpnAccount::whereIn('id', $pageAccountIds)->get(['id', 'uplink_bytes', 'downlink_bytes']);
                foreach ($rows as $r) {
                    $u = max(0, (int) $r->uplink_bytes);
                    $d = max(0, (int) $r->downlink_bytes);
                    $perAccount[$r->id] = ['uplink' => $u, 'downlink' => $d, 'total' => $u + $d];
                }
            }

            return [
                'per_account' => $perAccount,
                'total_uplink' => $totalUp,
                'total_downlink' => $totalDown,
                'total_bytes' => $totalUp + $totalDown,
            ];
        }

        $startDate = match ($range) {
            'today' => now()->toDateString(),
            '7d' => now()->subDays(6)->toDateString(),
            '30d' => now()->subDays(29)->toDateString(),
            'month' => now()->startOfMonth()->toDateString(),
            default => now()->toDateString(),
        };

        $aggQuery = \App\Models\VpnTrafficLog::query()
            ->where('vpn_traffic_logs.date', '>=', $startDate);
        if ($userId !== null) {
            $aggQuery->join('vpn_accounts', 'vpn_accounts.id', '=', 'vpn_traffic_logs.vpn_account_id')
                ->where('vpn_accounts.user_id', $userId);
        }
        $agg = $aggQuery->selectRaw('COALESCE(SUM(vpn_traffic_logs.uplink_bytes), 0) as up_sum, COALESCE(SUM(vpn_traffic_logs.downlink_bytes), 0) as down_sum')->first();
        $totalUp = (int) ($agg->up_sum ?? 0);
        $totalDown = (int) ($agg->downlink_bytes_sum ?? $agg->down_sum ?? 0);

        $perAccount = [];
        if (!empty($pageAccountIds)) {
            $rows = \App\Models\VpnTrafficLog::whereIn('vpn_account_id', $pageAccountIds)
                ->where('date', '>=', $startDate)
                ->groupBy('vpn_account_id')
                ->selectRaw('vpn_account_id, COALESCE(SUM(uplink_bytes), 0) as up_sum, COALESCE(SUM(downlink_bytes), 0) as down_sum')
                ->get();
            foreach ($rows as $r) {
                $u = max(0, (int) $r->up_sum);
                $d = max(0, (int) $r->down_sum);
                $perAccount[(int) $r->vpn_account_id] = ['uplink' => $u, 'downlink' => $d, 'total' => $u + $d];
            }
        }

        return [
            'per_account' => $perAccount,
            'total_uplink' => $totalUp,
            'total_downlink' => $totalDown,
            'total_bytes' => $totalUp + $totalDown,
        ];
    }
}
