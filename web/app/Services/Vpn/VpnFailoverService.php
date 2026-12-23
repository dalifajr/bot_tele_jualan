<?php

namespace App\Services\Vpn;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Notifications\VpnServerMovedNotification;
use App\Services\TelegramService;
use App\Services\VpnService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VpnFailoverService
{
    public function __construct(
        protected VpnService $vpnService,
        protected CloudflareDnsService $cloudflare
    ) {}

    /**
     * Monitor all active configured VPN servers, track consecutive failures, alert admins,
     * and trigger auto_full failover once threshold is reached.
     */
    public function monitorAllServers(): array
    {
        $servers = VpnServer::with('fallbackServer')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (VpnServer $s) => $s->isConfigured());

        $summary = [
            'checked' => 0,
            'online' => 0,
            'offline' => 0,
            'failovers_triggered' => 0,
            'alerts_sent' => 0,
        ];

        foreach ($servers as $server) {
            $summary['checked']++;
            $res = $this->vpnService->healthCheck($server);
            $server->refresh();

            if ($this->isHealthy($res)) {
                $summary['online']++;
                if ((int) $server->consecutive_failures > 0 || $server->last_down_notified_at !== null) {
                    $wasAlerted = $server->last_down_notified_at !== null;
                    $server->forceFill([
                        'consecutive_failures' => 0,
                        'last_down_notified_at' => null,
                    ])->save();

                    if ($wasAlerted) {
                        $msg = "✅ <b>VPN Server Pulih (Online)</b>\n"
                            . "Server: <b>" . e($server->name) . "</b> (<code>{$server->code}</code>)\n"
                            . ($server->is_failed_over
                                ? "⚠️ Status masih <b>FAILOVER AKTIF</b>. Silakan klik tombol <b>Failback</b> di Admin Panel bila sudah siap mengembalikan trafik."
                                : "Koneksi kembali normal.");
                        $this->notifyAdmins($msg);
                    }
                }
                continue;
            }

            $summary['offline']++;
            $failures = (int) $server->consecutive_failures + 1;
            $threshold = max(1, (int) ($server->failover_threshold ?: 3));
            $server->forceFill(['consecutive_failures' => $failures])->save();

            if ($failures < $threshold) {
                continue;
            }

            $shouldNotify = $server->last_down_notified_at === null
                || $server->last_down_notified_at->lte(now()->subMinutes(30));

            if ($shouldNotify) {
                $activeAccounts = VpnAccount::where('vpn_server_id', $server->id)
                    ->where('status', 'active')
                    ->count();

                $errText = trim((string) ($res['message'] ?? $server->last_error ?? 'Timeout / Unreachable'));
                $msg = "🚨 <b>ALERT: Server VPN OFFLINE ({$failures}x gagal berturut-turut)</b>\n"
                    . "Server: <b>" . e($server->name) . "</b> (<code>{$server->code}</code>)\n"
                    . "Akun Aktif Terdampak: <b>{$activeAccounts} akun</b>\n"
                    . "Mode Failover: <code>{$server->failover_mode}</code>\n"
                    . "Error: <code>" . e(substr($errText, 0, 220)) . "</code>";

                $this->notifyAdmins($msg);
                $server->forceFill(['last_down_notified_at' => now()])->save();
                $summary['alerts_sent']++;
            }

            if (
                $server->failover_mode === VpnServer::FAILOVER_AUTO_FULL
                && !$server->is_failed_over
                && $server->fallback_server_id
            ) {
                $fallback = VpnServer::find($server->fallback_server_id);
                if ($fallback && $fallback->is_active && $fallback->isConfigured()) {
                    $foRes = $this->triggerFailover($server, $fallback, $server->hasCloudflareConfig());
                    if (!empty($foRes['success'])) {
                        $summary['failovers_triggered']++;
                    }
                }
            }
        }

        return $summary;
    }

    /**
     * Failover active accounts from a down server to a healthy fallback server using identical UUIDs,
     * then optionally switch Cloudflare DNS A records to the fallback server's public IP.
     */
    public function triggerFailover(VpnServer $source, VpnServer $target, bool $switchDns = true): array
    {
        if ($source->id === $target->id) {
            return ['success' => false, 'message' => 'Server sumber dan server fallback tidak boleh sama.'];
        }

        $targetHealth = $this->vpnService->healthCheck($target);
        if (!$this->isHealthy($targetHealth)) {
            return [
                'success' => false,
                'message' => "Server fallback {$target->name} juga sedang offline: " . ($targetHealth['message'] ?? 'Unreachable'),
            ];
        }

        $accounts = VpnAccount::where('vpn_server_id', $source->id)
            ->where('status', 'active')
            ->get();

        $synced = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        foreach ($accounts as $acc) {
            $days = $this->remainingDays($acc);
            $sniMode = (string) ($acc->config_payload['sni_mode'] ?? '3');
            $res = $this->vpnService->createVpnAccount(
                $acc->protocol,
                $acc->username,
                $acc->password,
                $days,
                (int) ($acc->quota_gb ?? 0),
                max(1, (int) ($acc->ip_limit ?? 1)),
                $target,
                "failover-{$source->id}-to-{$target->id}-acct-{$acc->id}",
                $sniMode,
                'failover_' . $source->code,
                $acc->uuid ?: null
            );

            if ($this->isHealthy($res)) {
                $synced++;
            } elseif (($res['status'] ?? null) === 409 || str_contains(strtolower((string) ($res['message'] ?? '')), 'already exists') || str_contains(strtolower((string) ($res['message'] ?? '')), 'sudah terdaftar')) {
                $skipped++;
            } else {
                $failed++;
                $errors[] = "{$acc->username}: " . ($res['message'] ?? 'error');
            }
        }

        $dnsResult = null;
        if ($switchDns && $source->hasCloudflareConfig()) {
            $targetIp = $target->resolvePublicIp();
            if ($targetIp) {
                $dnsResult = $this->cloudflare->switchRecordsToIp($source, $targetIp);
            } else {
                $dnsResult = [
                    'success' => false,
                    'message' => "Public IP server fallback {$target->name} belum diisi — DNS Cloudflare dilewati.",
                ];
            }
        }

        $source->forceFill([
            'is_failed_over' => true,
            'failed_over_at' => now(),
            'failed_over_to_server_id' => $target->id,
        ])->save();

        $this->logAudit('vpn_server_failover', $source, "target={$target->code}; synced={$synced}; skipped={$skipped}; failed={$failed}; dns=" . ($dnsResult['message'] ?? 'skipped'));

        $msg = "🔄 <b>FAILOVER VPN AKTIF</b>\n"
            . "Dari: <b>" . e($source->name) . "</b> → Ke: <b>" . e($target->name) . "</b>\n"
            . "Akun Disinkronkan (UUID Sama): <b>{$synced}</b>" . ($skipped > 0 ? " (sudah ada: {$skipped})" : '') . ($failed > 0 ? " | Gagal: {$failed}" : '') . "\n"
            . ($dnsResult ? "Cloudflare DNS: " . e($dnsResult['message']) : "Cloudflare DNS: Tidak dikonfigurasi / dilewati");
        $this->notifyAdmins($msg);

        return [
            'success' => true,
            'synced' => $synced,
            'skipped' => $skipped,
            'failed' => $failed,
            'dns' => $dnsResult,
            'errors' => $errors,
            'message' => "Failover {$source->name} → {$target->name} selesai ({$synced} akun disinkronkan"
                . ($skipped > 0 ? ", {$skipped} sudah ada" : '')
                . ($failed > 0 ? ", {$failed} gagal" : '') . ').'
                . ($dnsResult ? ' ' . $dnsResult['message'] : ''),
        ];
    }

    /**
     * Restore Cloudflare DNS back to original server IP once the source server recovers.
     */
    public function failbackServer(VpnServer $source): array
    {
        $health = $this->vpnService->healthCheck($source);
        if (!$this->isHealthy($health)) {
            return [
                'success' => false,
                'message' => "Server {$source->name} belum online — failback dibatalkan.",
            ];
        }

        $dnsResult = null;
        if ($source->hasCloudflareConfig()) {
            $origIp = $source->resolvePublicIp();
            if ($origIp) {
                $dnsResult = $this->cloudflare->switchRecordsToIp($source, $origIp);
                if (empty($dnsResult['success']) && empty($dnsResult['partial'])) {
                    return [
                        'success' => false,
                        'message' => 'Gagal mengembalikan DNS Cloudflare saat failback: ' . ($dnsResult['message'] ?? 'error'),
                        'dns' => $dnsResult,
                    ];
                }
            }
        }

        $source->forceFill([
            'is_failed_over' => false,
            'failed_over_at' => null,
            'failed_over_to_server_id' => null,
            'consecutive_failures' => 0,
            'last_down_notified_at' => null,
        ])->save();

        $this->logAudit('vpn_server_failback', $source, 'dns=' . ($dnsResult['message'] ?? 'skipped'));

        $this->notifyAdmins(
            "✅ <b>FAILBACK VPN SELESAI</b>\n"
            . "Server <b>" . e($source->name) . "</b> kembali aktif normal.\n"
            . ($dnsResult ? "Cloudflare DNS: " . e($dnsResult['message']) : "Status failover dinonaktifkan.")
        );

        return [
            'success' => true,
            'dns' => $dnsResult,
            'message' => "Failback server {$source->name} berhasil." . ($dnsResult ? ' ' . $dnsResult['message'] : ''),
        ];
    }

    /**
     * Permanently migrate/restore all active accounts from a suspended/dead server to a target/replacement server,
     * preserving exact UUID, password, quota, IP limit, and remaining active days.
     */
    public function migrateAllAccounts(
        VpnServer $source,
        VpnServer $target,
        bool $switchDns = false,
        bool $notifyCustomers = true,
        string $scope = 'all'
    ): array {
        if ($source->id === $target->id) {
            return ['success' => false, 'message' => 'Server asal dan server tujuan tidak boleh sama.'];
        }

        $scope = in_array($scope, ['all', 'xray_gateway_only'], true) ? $scope : 'all';
        $gatewaySvc = app(VpnGatewayService::class);
        $protectedRelayUuids = $gatewaySvc->protectedRelayUuids();

        // First: handle all Unified Gateway-routed Xray accounts in 1 fast Zero-Config switch call
        $gwRes = $gatewaySvc->migrateRegionAccountsZeroConfig($source, $target, $notifyCustomers);
        if (empty($gwRes['success']) && (int) ($gwRes['failed'] ?? 0) > 0) {
            return $gwRes;
        }
        $zeroConfigIds = is_array($gwRes['handled_ids'] ?? null) ? $gwRes['handled_ids'] : [];
        $zeroConfigMigrated = (int) ($gwRes['migrated'] ?? 0);
        $zeroConfigNotified = (int) ($gwRes['notified'] ?? 0);

        $allRemaining = VpnAccount::with('user')
            ->where('vpn_server_id', $source->id)
            ->where('status', 'active')
            ->when(!empty($zeroConfigIds), fn ($q) => $q->whereNotIn('id', $zeroConfigIds))
            ->get();

        // Always protect Relay Exit Node infrastructure accounts (relay_gw_*) from accidental migration
        $protectedSkipped = 0;
        $scopeSkipped = 0;
        $accounts = collect();
        foreach ($allRemaining as $remAcc) {
            if ($gatewaySvc->isProtectedRelayAccount($remAcc, $protectedRelayUuids)) {
                $protectedSkipped++;
                continue;
            }
            if ($scope === 'xray_gateway_only') {
                $scopeSkipped++;
                continue;
            }
            $accounts->push($remAcc);
        }

        // If no physical accounts remain (either all switched Zero-Config or scope=xray_gateway_only)
        if ($accounts->isEmpty()) {
            $dnsResult = null;
            if ($switchDns && $source->hasCloudflareConfig()) {
                $targetIp = $target->resolvePublicIp();
                if ($targetIp) {
                    $dnsResult = $this->cloudflare->switchRecordsToIp($source, $targetIp);
                }
            }

            $this->logAudit('vpn_server_mass_migrate', $source, "target={$target->code}; scope={$scope}; zero_config={$zeroConfigMigrated}; protected_skipped={$protectedSkipped}; scope_skipped={$scopeSkipped}; notified={$zeroConfigNotified}");

            $msgParts = [];
            if ($zeroConfigMigrated > 0) {
                $msgParts[] = __('⚡ :n akun Xray Gateway dialihkan secara Zero-Config dari :src ke :dst (tanpa ganti konfigurasi).', [
                    'n' => $zeroConfigMigrated,
                    'src' => $source->name,
                    'dst' => $target->name,
                ]);
            } else {
                $msgParts[] = __('Tidak ada akun yang memenuhi syarat migrasi pada :src.', ['src' => $source->name]);
            }
            if ($protectedSkipped > 0) {
                $msgParts[] = __(':n akun Relay infrastruktur dilindungi & dilewati.', ['n' => $protectedSkipped]);
            }
            if ($scopeSkipped > 0) {
                $msgParts[] = __(':n akun SSH/Standalone dilewati (mode Hanya Xray Gateway).', ['n' => $scopeSkipped]);
            }
            if ($zeroConfigNotified > 0) {
                $msgParts[] = __(':n pelanggan dinotifikasi.', ['n' => $zeroConfigNotified]);
            }
            if ($dnsResult) {
                $msgParts[] = $dnsResult['message'];
            }

            return [
                'success' => true,
                'zero_config' => $zeroConfigMigrated > 0,
                'migrated' => $zeroConfigMigrated,
                'zero_config_migrated' => $zeroConfigMigrated,
                'physical_migrated' => 0,
                'protected_skipped' => $protectedSkipped,
                'scope_skipped' => $scopeSkipped,
                'failed' => 0,
                'notified' => $zeroConfigNotified,
                'dns' => $dnsResult,
                'errors' => [],
                'message' => implode(' ', $msgParts),
            ];
        }

        $targetHealth = $this->vpnService->healthCheck($target);
        if (!$this->isHealthy($targetHealth)) {
            return [
                'success' => false,
                'message' => "Server tujuan {$target->name} sedang offline: " . ($targetHealth['message'] ?? 'Unreachable'),
            ];
        }

        $migrated = $zeroConfigMigrated;
        $physicalMigrated = 0;
        $failed = 0;
        $notified = $zeroConfigNotified;
        $errors = [];

        foreach ($accounts as $acc) {
            $days = $this->remainingDays($acc);
            $sniMode = (string) ($acc->config_payload['sni_mode'] ?? '3');
            $vpsSniMode = \App\Support\VpnSniPresets::vpsCompatibleKey($sniMode);
            $res = $this->vpnService->createVpnAccount(
                $acc->protocol,
                $acc->username,
                $acc->password,
                $days,
                (int) ($acc->quota_gb ?? 0),
                max(1, (int) ($acc->ip_limit ?? 1)),
                $target,
                "migrate-{$source->id}-to-{$target->id}-acct-{$acc->id}",
                $vpsSniMode,
                'migrated_' . $source->code,
                $acc->uuid ?: null
            );

            $alreadyExists = ($res['status'] ?? null) === 409
                || str_contains(strtolower((string) ($res['message'] ?? '')), 'already exists')
                || str_contains(strtolower((string) ($res['message'] ?? '')), 'sudah terdaftar');

            $detailData = is_array($res['data'] ?? null) ? $res['data'] : [];
            if ($alreadyExists && empty($detailData)) {
                $fetch = $this->vpnService->driverFor($target)->getAccountDetail($acc->protocol, $acc->username, $vpsSniMode);
                if (!empty($fetch['success']) && is_array($fetch['data'] ?? null)) {
                    $detailData = $fetch['data'];
                    $res['success'] = true;
                }
            }

            if ($this->isHealthy($res)) {
                if ($acc->protocol !== 'ssh') {
                    $detailData['sni_mode'] = \App\Support\VpnSniPresets::normalize($sniMode, true);
                }
                $acc->forceFill([
                    'origin_server_id' => $acc->origin_server_id ?: $source->id,
                    'vpn_server_id' => $target->id,
                    'server_ip' => $detailData['domain'] ?? $target->ssh_host ?? parse_url((string) $target->base_url, PHP_URL_HOST) ?? $acc->server_ip,
                    'uuid' => $detailData['uuid'] ?? $acc->uuid,
                    'config_payload' => !empty($detailData) ? $detailData : $acc->config_payload,
                    'config_link' => (string) ($detailData['formatted_text'] ?? $acc->config_link),
                    'last_synced_at' => now(),
                    'last_error' => null,
                ])->save();
                $migrated++;
                $physicalMigrated++;

                if ($notifyCustomers && $acc->user) {
                    $sent = $this->dispatchCustomerMovedNotifications($acc, $source->name, $target->name, null, true);
                    if ($sent['web'] || $sent['telegram']) {
                        $notified++;
                    }
                }
            } else {
                $failed++;
                $errors[] = "{$acc->username}: " . ($res['message'] ?? 'Unknown error');
            }
        }

        $dnsResult = null;
        if ($switchDns && $source->hasCloudflareConfig()) {
            $targetIp = $target->resolvePublicIp();
            if ($targetIp) {
                $dnsResult = $this->cloudflare->switchRecordsToIp($source, $targetIp);
            }
        }

        $this->logAudit('vpn_server_mass_migrate', $source, "target={$target->code}; scope={$scope}; zero_config={$zeroConfigMigrated}; physical={$physicalMigrated}; protected_skipped={$protectedSkipped}; failed={$failed}; notified={$notified}");

        $summaryMsg = "Migrasi {$source->name} → {$target->name} selesai: {$migrated} akun dipindahkan";
        if ($zeroConfigMigrated > 0 && $physicalMigrated > 0) {
            $summaryMsg .= " ({$zeroConfigMigrated} Zero-Config, {$physicalMigrated} SSH/Fisik)";
        }
        if ($protectedSkipped > 0) {
            $summaryMsg .= ", {$protectedSkipped} akun Relay dilindungi";
        }
        if ($failed > 0) {
            $summaryMsg .= ", {$failed} gagal";
        }
        if ($notified > 0) {
            $summaryMsg .= ", {$notified} pelanggan dinotifikasi";
        }
        $summaryMsg .= '.' . ($dnsResult ? ' ' . $dnsResult['message'] : '');

        return [
            'success' => $migrated > 0 || $accounts->isEmpty(),
            'migrated' => $migrated,
            'zero_config_migrated' => $zeroConfigMigrated,
            'physical_migrated' => $physicalMigrated,
            'protected_skipped' => $protectedSkipped,
            'scope_skipped' => $scopeSkipped,
            'failed' => $failed,
            'notified' => $notified,
            'dns' => $dnsResult,
            'errors' => $errors,
            'message' => $summaryMsg,
        ];
    }

    /**
     * Hybrid Bulk Move for selected VPN accounts from Admin Tab 1:
     * - Automatically protects Relay Exit Node infrastructure accounts (relay_uuid match).
     * - Moves all eligible Xray Gateway accounts in 1 fast Zero-Config /gateway/sync call (no customer config change).
     * - Physically moves SSH & standalone non-Gateway accounts to $target and notifies customers to update their config.
     *
     * @param array<int, int|string> $accountIds
     */
    public function bulkMoveAccounts(
        array $accountIds,
        VpnServer $target,
        bool $deleteFromSource = true,
        bool $notifyCustomers = true,
        ?string $reason = null
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $accountIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            return ['success' => false, 'message' => __('Pilih minimal satu akun VPN untuk dipindahkan.')];
        }

        if (!$target->isConfigured()) {
            return ['success' => false, 'message' => __('Konfigurasi API server tujuan :name belum lengkap.', ['name' => $target->name])];
        }

        $gatewaySvc = app(VpnGatewayService::class);
        $protectedUuids = $gatewaySvc->protectedRelayUuids();

        $accounts = VpnAccount::with(['vpnServer', 'gatewayServer', 'routedServer', 'user'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        $zeroConfigCandidates = collect();
        $physicalCandidates = collect();
        $skippedProtected = 0;
        $skippedSameServer = 0;
        $skippedInvalid = 0;

        foreach ($accounts as $acc) {
            if ($gatewaySvc->isProtectedRelayAccount($acc, $protectedUuids)) {
                $skippedProtected++;
                continue;
            }
            if ((int) $acc->vpn_server_id === (int) $target->id) {
                $skippedSameServer++;
                continue;
            }
            if (in_array($acc->status, ['failed', 'provisioning'], true)) {
                $skippedInvalid++;
                continue;
            }

            if ($gatewaySvc->canZeroConfigMove($acc, $target)) {
                $zeroConfigCandidates->push($acc);
            } else {
                $physicalCandidates->push($acc);
            }
        }

        $zeroConfigMoved = 0;
        $physicalMoved = 0;
        $failed = 0;
        $notified = 0;
        $errors = [];

        // 1) Batch Zero-Config Gateway accounts in 1 fast sync call
        if ($zeroConfigCandidates->isNotEmpty()) {
            $zcRes = $gatewaySvc->batchSwitchAccountsRegion($zeroConfigCandidates, $target, $notifyCustomers, $reason, false);
            if (!empty($zcRes['success'])) {
                $zeroConfigMoved = (int) ($zcRes['migrated'] ?? 0);
                $notified += (int) ($zcRes['notified'] ?? 0);
            } else {
                $failed += $zeroConfigCandidates->count();
                $errors[] = (string) ($zcRes['message'] ?? 'Zero-Config Gateway sync failed');
            }
        }

        // 2) Move SSH & Standalone non-Gateway accounts physically (with config-change customer notifications)
        if ($physicalCandidates->isNotEmpty()) {
            $targetHealth = $this->vpnService->healthCheck($target);
            if (!$this->isHealthy($targetHealth)) {
                $failed += $physicalCandidates->count();
                $errors[] = __('Server tujuan :srv sedang offline untuk pemindahan SSH/Fisik: :err', [
                    'srv' => $target->name,
                    'err' => (string) ($targetHealth['message'] ?? 'Unreachable'),
                ]);
            } else {
                foreach ($physicalCandidates as $physAcc) {
                    $mRes = $this->moveAccount($physAcc, $target, $deleteFromSource, $notifyCustomers, $reason);
                    if (!empty($mRes['success'])) {
                        $physicalMoved++;
                        if (!empty($mRes['notified']['web']) || !empty($mRes['notified']['telegram'])) {
                            $notified++;
                        }
                    } else {
                        $failed++;
                        $errors[] = "{$physAcc->username}: " . ($mRes['message'] ?? 'Unknown error');
                    }
                }
            }
        }

        $totalMoved = $zeroConfigMoved + $physicalMoved;
        $parts = [];
        if ($totalMoved > 0) {
            $breakdown = [];
            if ($zeroConfigMoved > 0) {
                $breakdown[] = __('⚡ :n Zero-Config', ['n' => $zeroConfigMoved]);
            }
            if ($physicalMoved > 0) {
                $breakdown[] = __('🔄 :n SSH/Fisik (notif ganti config)', ['n' => $physicalMoved]);
            }
            $parts[] = __('Berhasil memindahkan :tot akun ke :dst (:bd).', [
                'tot' => $totalMoved,
                'dst' => $target->name,
                'bd' => implode(', ', $breakdown),
            ]);
        } else {
            $parts[] = __('Tidak ada akun yang berhasil dipindahkan ke :dst.', ['dst' => $target->name]);
        }

        if ($skippedProtected > 0) {
            $parts[] = __(':n akun Relay infrastruktur dilindungi & dilewati.', ['n' => $skippedProtected]);
        }
        if ($skippedSameServer > 0) {
            $parts[] = __(':n akun sudah berada di server tujuan.', ['n' => $skippedSameServer]);
        }
        if ($skippedInvalid > 0) {
            $parts[] = __(':n akun gagal/provisioning dilewati.', ['n' => $skippedInvalid]);
        }
        if ($notified > 0) {
            $parts[] = __(':n pelanggan dinotifikasi (Notification Hub & Telegram).', ['n' => $notified]);
        }
        if ($failed > 0) {
            $parts[] = __(':n gagal (:err).', ['n' => $failed, 'err' => implode('; ', array_slice($errors, 0, 2))]);
        }

        $this->logAudit('vpn_accounts_bulk_move', $target, sprintf(
            'requested=%d; zero_config=%d; physical=%d; protected=%d; same=%d; failed=%d; notified=%d',
            count($ids),
            $zeroConfigMoved,
            $physicalMoved,
            $skippedProtected,
            $skippedSameServer,
            $failed,
            $notified
        ));

        return [
            'success' => $totalMoved > 0 || ($failed === 0 && ($skippedProtected > 0 || $skippedSameServer > 0)),
            'moved' => $totalMoved,
            'zero_config_moved' => $zeroConfigMoved,
            'physical_moved' => $physicalMoved,
            'skipped_protected' => $skippedProtected,
            'skipped_same_server' => $skippedSameServer,
            'skipped_invalid' => $skippedInvalid,
            'failed' => $failed,
            'notified' => $notified,
            'errors' => $errors,
            'message' => implode(' ', $parts),
        ];
    }

    /**
     * Move a single VPN account to a different target server while preserving UUID/password/quota/IP limit/remaining days,
     * optionally removing it from the source server (best-effort) and notifying the owning customer on both Notification Hub & Telegram.
     */
    public function moveAccount(
        VpnAccount $account,
        VpnServer $target,
        bool $deleteFromSource = true,
        bool $notifyCustomer = true,
        ?string $reason = null
    ): array {
        $account->loadMissing(['vpnServer', 'user']);
        $source = $account->vpnServer;

        if ($source && $source->id === $target->id) {
            return ['success' => false, 'message' => __('Server tujuan harus berbeda dari server asal akun.')];
        }

        if (in_array($account->status, ['failed', 'provisioning'], true)) {
            return ['success' => false, 'message' => __('Akun dengan status gagal/provisioning tidak dapat dipindahkan. Lakukan Retry terlebih dahulu.')];
        }

        $gatewaySvc = app(VpnGatewayService::class);
        if ($gatewaySvc->isProtectedRelayAccount($account)) {
            return ['success' => false, 'message' => __('Akun ini terdaftar sebagai akun Relay infrastruktur Exit Node sehingga dilindungi dan tidak dapat dipindahkan.')];
        }

        // Fast path: Zero-Config Gateway Region Switch (preserves dev.serverope.tech & UUID, < 1s)
        if ($gatewaySvc->canZeroConfigMove($account, $target)) {
            return $gatewaySvc->switchAccountRegion($account, $target, $notifyCustomer, $reason);
        }

        if (!$target->isConfigured()) {
            return ['success' => false, 'message' => __('Konfigurasi API server tujuan :name belum lengkap.', ['name' => $target->name])];
        }

        $targetHealth = $this->vpnService->healthCheck($target);
        if (!$this->isHealthy($targetHealth)) {
            return [
                'success' => false,
                'message' => __('Server tujuan :name sedang offline: :err', [
                    'name' => $target->name,
                    'err' => (string) ($targetHealth['message'] ?? 'Unreachable'),
                ]),
            ];
        }

        $days = $this->remainingDays($account);
        $sniMode = (string) ($account->config_payload['sni_mode'] ?? \App\Support\VpnSniPresets::DEFAULT_KEY);
        $vpsSniMode = \App\Support\VpnSniPresets::vpsCompatibleKey($sniMode);
        $sourceName = $source?->name ?: ($account->server_ip ?: __('Server Lama'));
        $sourceCode = $source?->code ?: 'unknown';

        $res = $this->vpnService->createVpnAccount(
            $account->protocol,
            $account->username,
            $account->password,
            $days,
            (int) ($account->quota_gb ?? 0),
            max(1, (int) ($account->ip_limit ?? 1)),
            $target,
            "move-acct-{$account->id}-to-{$target->id}-" . time(),
            $vpsSniMode,
            'moved_' . $sourceCode,
            $account->uuid ?: null
        );

        $alreadyExists = ($res['status'] ?? null) === 409
            || str_contains(strtolower((string) ($res['message'] ?? '')), 'already exists')
            || str_contains(strtolower((string) ($res['message'] ?? '')), 'sudah terdaftar');

        $detailData = is_array($res['data'] ?? null) ? $res['data'] : [];
        if ($alreadyExists && empty($detailData)) {
            $fetch = $this->vpnService->driverFor($target)->getAccountDetail($account->protocol, $account->username, $vpsSniMode);
            $fetchedData = is_array($fetch['data'] ?? null) ? $fetch['data'] : [];
            $sameUuid = empty($account->uuid)
                || empty($fetchedData['uuid'])
                || strtolower((string) $fetchedData['uuid']) === strtolower((string) $account->uuid);

            if (!empty($fetch['success']) && !empty($fetchedData) && $sameUuid) {
                $detailData = $fetchedData;
                $res['success'] = true;
            } else {
                return [
                    'success' => false,
                    'message' => __('Username :user sudah terdaftar milik akun lain di server tujuan :srv.', [
                        'user' => $account->username,
                        'srv' => $target->name,
                    ]),
                ];
            }
        }

        if (!$this->isHealthy($res)) {
            return [
                'success' => false,
                'message' => __('Gagal membuat akun di server tujuan :srv: :err', [
                    'srv' => $target->name,
                    'err' => (string) ($res['message'] ?? 'Unknown error'),
                ]),
            ];
        }

        // Preserve suspended state on target server if source account was suspended
        $wasSuspended = $account->status === 'suspended';
        if ($wasSuspended) {
            try {
                $this->vpnService->driverFor($target)->suspendAccount(
                    $account->protocol,
                    $account->username,
                    $account->suspended_reason ?: 'moved_while_suspended',
                    $account->isAdminSuspended()
                );
            } catch (\Throwable $e) {
                Log::warning("Failed to mirror suspended state on target server for {$account->username}: " . $e->getMessage());
            }
        }

        if ($account->protocol !== 'ssh') {
            $detailData['sni_mode'] = \App\Support\VpnSniPresets::normalize($sniMode, true);
        }

        $account->forceFill([
            'origin_server_id' => $account->origin_server_id ?: $source?->id,
            'vpn_server_id' => $target->id,
            'server_ip' => $detailData['domain'] ?? $target->ssh_host ?? parse_url((string) $target->base_url, PHP_URL_HOST) ?? $account->server_ip,
            'uuid' => $detailData['uuid'] ?? $account->uuid,
            'config_payload' => !empty($detailData) ? $detailData : $account->config_payload,
            'config_link' => (string) ($detailData['formatted_text'] ?? $account->config_link),
            'last_synced_at' => now(),
            'last_error' => null,
        ])->save();

        // Best-effort cleanup on source server (never fails the move if source server is offline)
        $sourceDeleted = false;
        $sourceDeleteWarning = null;
        if ($deleteFromSource && $source && $source->isConfigured()) {
            try {
                $delRes = $this->vpnService->driverFor($source)->deleteAccount($account->protocol, $account->username);
                if (!empty($delRes['success']) || (int) ($delRes['status'] ?? 0) === 404) {
                    $sourceDeleted = true;
                } else {
                    $sourceDeleteWarning = (string) ($delRes['message'] ?? 'Source cleanup skipped');
                }
            } catch (\Throwable $e) {
                $sourceDeleteWarning = $e->getMessage();
            }
        }

        $notified = ['web' => false, 'telegram' => false];
        if ($notifyCustomer && $account->user) {
            $notified = $this->dispatchCustomerMovedNotifications($account, $sourceName, $target->name, $reason, false);
        }

        $summaryParts = [
            __('Akun :user (:proto) berhasil dipindahkan dari :from ke :to.', [
                'user' => $account->username,
                'proto' => strtoupper((string) $account->protocol),
                'from' => $sourceName,
                'to' => $target->name,
            ]),
        ];
        if ($deleteFromSource) {
            $summaryParts[] = $sourceDeleted
                ? __('Akun lama di server asal telah dibersihkan.')
                : __('Pembersihan di server asal dilewati (server asal tidak merespons).');
        }
        if ($notifyCustomer && $account->user) {
            $channels = [];
            if ($notified['web']) $channels[] = 'Notification Hub';
            if ($notified['telegram']) $channels[] = 'Telegram';
            if (!empty($channels)) {
                $summaryParts[] = __('Pelanggan diberitahu via :ch.', ['ch' => implode(' & ', $channels)]);
            }
        }

        return [
            'success' => true,
            'source_deleted' => $sourceDeleted,
            'source_delete_warning' => $sourceDeleteWarning,
            'notified' => $notified,
            'message' => implode(' ', $summaryParts),
        ];
    }

    /**
     * Unified customer notification dispatcher for both single-account server moves and mass migrations.
     *
     * @return array{web: bool, telegram: bool}
     */
    private function dispatchCustomerMovedNotifications(
        VpnAccount $account,
        ?string $sourceServerName,
        string $targetServerName,
        ?string $reason = null,
        bool $isMassMigration = false
    ): array {
        $webOk = false;
        $tgOk = false;

        if (!$account->user) {
            return ['web' => false, 'telegram' => false];
        }

        try {
            $account->user->notify(new VpnServerMovedNotification(
                $account,
                $sourceServerName,
                $targetServerName,
                $reason,
                $isMassMigration
            ));
            $webOk = true;
        } catch (\Throwable $e) {
            Log::warning('VPN move Notification Hub notify failed: ' . $e->getMessage());
        }

        try {
            $tgOk = TelegramService::notifyVpnServerMoved($account, $sourceServerName, $targetServerName, $reason);
        } catch (\Throwable $e) {
            Log::warning('VPN move Telegram notify failed: ' . $e->getMessage());
        }

        return ['web' => $webOk, 'telegram' => $tgOk];
    }

    private function isHealthy(array $healthResult): bool
    {
        return !empty($healthResult['ok']) || !empty($healthResult['success']);
    }

    private function remainingDays(VpnAccount $account): int
    {
        if (!$account->expired_at) {
            return 30;
        }
        $diff = (int) ceil(\App\Support\SystemTimezone::now()->diffInHours($account->expired_at, false) / 24);
        return max(1, min(365, $diff));
    }

    private function notifyAdmins(string $htmlMessage): void
    {
        try {
            $admins = User::where('role', 'admin')
                ->whereNotNull('telegram_id')
                ->where('telegram_id', '!=', '')
                ->get();

            foreach ($admins as $admin) {
                TelegramService::sendMessage($admin->telegram_id, $htmlMessage);
            }
        } catch (\Throwable $e) {
            Log::warning('VpnFailoverService admin telegram notify failed: ' . $e->getMessage());
        }
    }

    private function logAudit(string $action, VpnServer $server, string $detail): void
    {
        try {
            DB::table('audit_logs')->insert([
                'action' => $action,
                'actor_id' => auth()->id(),
                'entity_type' => 'vpn_server',
                'entity_id' => $server->id,
                'detail' => AuditLog::maskSensitiveData("server={$server->code}; {$detail}"),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit log
        }
    }
}
