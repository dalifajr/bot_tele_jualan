<?php

namespace App\Services\Vpn;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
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
        bool $notifyCustomers = true
    ): array {
        if ($source->id === $target->id) {
            return ['success' => false, 'message' => 'Server asal dan server tujuan tidak boleh sama.'];
        }

        $targetHealth = $this->vpnService->healthCheck($target);
        if (!$this->isHealthy($targetHealth)) {
            return [
                'success' => false,
                'message' => "Server tujuan {$target->name} sedang offline: " . ($targetHealth['message'] ?? 'Unreachable'),
            ];
        }

        $accounts = VpnAccount::with('user')
            ->where('vpn_server_id', $source->id)
            ->where('status', 'active')
            ->get();

        $migrated = 0;
        $failed = 0;
        $notified = 0;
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
                "migrate-{$source->id}-to-{$target->id}-acct-{$acc->id}",
                $sniMode,
                'migrated_' . $source->code,
                $acc->uuid ?: null
            );

            $alreadyExists = ($res['status'] ?? null) === 409
                || str_contains(strtolower((string) ($res['message'] ?? '')), 'already exists')
                || str_contains(strtolower((string) ($res['message'] ?? '')), 'sudah terdaftar');

            $detailData = is_array($res['data'] ?? null) ? $res['data'] : [];
            if ($alreadyExists && empty($detailData)) {
                $fetch = $this->vpnService->driverFor($target)->getAccountDetail($acc->protocol, $acc->username, $sniMode);
                if (!empty($fetch['success']) && is_array($fetch['data'] ?? null)) {
                    $detailData = $fetch['data'];
                    $res['success'] = true;
                }
            }

            if ($this->isHealthy($res)) {
                if ($acc->protocol !== 'ssh' && empty($detailData['sni_mode'])) {
                    $detailData['sni_mode'] = $sniMode;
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

                if ($notifyCustomers && $acc->user && !empty($acc->user->telegram_id)) {
                    try {
                        $subUrl = $acc->subscription_url;
                        $txt = "🔄 <b>Pemindahan Server VPN Selesai</b>\n"
                            . "Akun <code>{$acc->username}</code> (" . strtoupper($acc->protocol) . ") telah dipindahkan ke server <b>" . e($target->name) . "</b> dengan sisa masa aktif tetap utuh.\n"
                            . ($subUrl ? "Link Subscription (otomatis update): {$subUrl}\n" : '')
                            . "Silakan cek detail terbaru di menu <b>Akun VPN Saya</b>.";
                        if (TelegramService::sendMessage($acc->user->telegram_id, $txt)) {
                            $notified++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('VPN migration customer telegram notify failed: ' . $e->getMessage());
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

        $this->logAudit('vpn_server_mass_migrate', $source, "target={$target->code}; migrated={$migrated}; failed={$failed}; notified={$notified}");

        return [
            'success' => $migrated > 0 || $accounts->isEmpty(),
            'migrated' => $migrated,
            'failed' => $failed,
            'notified' => $notified,
            'dns' => $dnsResult,
            'errors' => $errors,
            'message' => "Migrasi {$source->name} → {$target->name} selesai: {$migrated} akun dipindahkan"
                . ($failed > 0 ? ", {$failed} gagal" : '')
                . ($notified > 0 ? ", {$notified} pelanggan dinotifikasi" : '') . '.'
                . ($dnsResult ? ' ' . $dnsResult['message'] : ''),
        ];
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
        $diff = (int) ceil(now()->diffInHours($account->expired_at, false) / 24);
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
