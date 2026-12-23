<?php

namespace App\Services\Vpn;

use App\Models\AuditLog;
use App\Models\BotSetting;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Notifications\VpnServerMovedNotification;
use App\Services\TelegramService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class VpnGatewayService
{
    public const SETTING_ENABLED = 'vpn_unified_gateway_enabled';
    public const SETTING_DOMAIN = 'vpn_unified_gateway_domain';
    public const DEFAULT_DOMAIN = 'dev.serverope.tech';

    public function isEnabled(): bool
    {
        if (!Schema::hasTable('bot_settings')) {
            return false;
        }

        $val = BotSetting::where('key', self::SETTING_ENABLED)->value('value');
        return in_array(strtolower(trim((string) $val)), ['1', 'true', 'yes', 'on'], true);
    }

    public function unifiedDomain(): string
    {
        if (!Schema::hasTable('bot_settings')) {
            return self::DEFAULT_DOMAIN;
        }

        $raw = strtolower(trim((string) (BotSetting::where('key', self::SETTING_DOMAIN)->value('value') ?? '')));
        $raw = preg_replace('#^https?://#i', '', $raw) ?? $raw;
        $raw = rtrim(explode('/', $raw)[0] ?? '', '.');

        return $raw !== '' ? $raw : self::DEFAULT_DOMAIN;
    }

    public function primaryGateway(): ?VpnServer
    {
        if (!Schema::hasTable('vpn_servers') || !Schema::hasColumn('vpn_servers', 'gateway_role')) {
            return null;
        }

        return VpnServer::where('is_active', true)
            ->where('driver', VpnServer::DRIVER_VPNXRAY_API)
            ->where('gateway_role', VpnServer::GATEWAY_ROLE_PRIMARY)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get()
            ->first(fn (VpnServer $s) => $s->isConfigured());
    }

    public function standbyGateway(): ?VpnServer
    {
        if (!Schema::hasTable('vpn_servers') || !Schema::hasColumn('vpn_servers', 'gateway_role')) {
            return null;
        }

        return VpnServer::where('is_active', true)
            ->where('driver', VpnServer::DRIVER_VPNXRAY_API)
            ->where('gateway_role', VpnServer::GATEWAY_ROLE_STANDBY)
            ->orderBy('id')
            ->get()
            ->first(fn (VpnServer $s) => $s->isConfigured());
    }

    /**
     * @return Collection<int, VpnServer>
     */
    public function exitNodes(): Collection
    {
        if (!Schema::hasTable('vpn_servers') || !Schema::hasColumn('vpn_servers', 'gateway_role')) {
            return collect();
        }

        return VpnServer::where('is_active', true)
            ->whereIn('gateway_role', [VpnServer::GATEWAY_ROLE_EXIT, VpnServer::GATEWAY_ROLE_STANDBY])
            ->orderBy('name')
            ->get()
            ->filter(fn (VpnServer $s) => $s->hasRelayConfig())
            ->values();
    }

    public function getSettingsSummary(): array
    {
        $primary = $this->primaryGateway();
        $standby = $this->standbyGateway();
        $exitNodes = $this->exitNodes();
        $routedCount = Schema::hasTable('vpn_accounts') && Schema::hasColumn('vpn_accounts', 'gateway_server_id')
            ? VpnAccount::whereNotNull('gateway_server_id')->whereNotIn('status', ['failed', 'provisioning'])->count()
            : 0;

        return [
            'enabled' => $this->isEnabled(),
            'domain' => $this->unifiedDomain(),
            'primary' => $primary,
            'standby' => $standby,
            'exit_nodes' => $exitNodes,
            'routed_accounts_count' => $routedCount,
        ];
    }

    /**
     * Save Unified Gateway global settings and primary/standby role assignments.
     */
    public function saveSettings(
        bool $enabled,
        string $domain,
        ?int $primaryServerId = null,
        ?int $standbyServerId = null
    ): array {
        $cleanDomain = strtolower(trim(preg_replace('#^https?://#i', '', $domain) ?? $domain));
        $cleanDomain = rtrim(explode('/', $cleanDomain)[0] ?? '', '.');
        if ($cleanDomain === '' || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $cleanDomain)) {
            return ['success' => false, 'message' => __('Format domain Unified Gateway tidak valid (contoh: dev.serverope.tech).')];
        }

        if ($primaryServerId && $standbyServerId && $primaryServerId === $standbyServerId) {
            return ['success' => false, 'message' => __('Gateway Utama dan Standby Gateway harus menggunakan server yang berbeda.')];
        }

        DB::transaction(function () use ($enabled, $cleanDomain, $primaryServerId, $standbyServerId) {
            BotSetting::updateOrCreate(['key' => self::SETTING_ENABLED], ['value' => $enabled ? '1' : '0']);
            BotSetting::updateOrCreate(['key' => self::SETTING_DOMAIN], ['value' => $cleanDomain]);

            // Demote previous primary if changed
            VpnServer::where('gateway_role', VpnServer::GATEWAY_ROLE_PRIMARY)
                ->when($primaryServerId, fn ($q) => $q->where('id', '!=', $primaryServerId))
                ->update(['gateway_role' => VpnServer::GATEWAY_ROLE_STANDALONE]);

            if ($primaryServerId) {
                VpnServer::where('id', $primaryServerId)->update(['gateway_role' => VpnServer::GATEWAY_ROLE_PRIMARY]);

                // Auto-adopt existing active/suspended Xray accounts already living on the Primary Gateway
                // so they are immediately ready for Zero-Config region switching!
                if ($enabled && Schema::hasColumn('vpn_accounts', 'gateway_server_id')) {
                    VpnAccount::where('vpn_server_id', $primaryServerId)
                        ->whereNull('gateway_server_id')
                        ->where('protocol', '!=', 'ssh')
                        ->whereNotIn('status', ['failed', 'provisioning'])
                        ->update([
                            'gateway_server_id' => $primaryServerId,
                            'routed_server_id' => $primaryServerId,
                        ]);
                }
            }

            // Demote previous standby to exit_node if it has relay config, otherwise standalone
            $prevStandbys = VpnServer::where('gateway_role', VpnServer::GATEWAY_ROLE_STANDBY)
                ->when($standbyServerId, fn ($q) => $q->where('id', '!=', $standbyServerId))
                ->get();
            foreach ($prevStandbys as $ps) {
                $nextRole = !empty($ps->relay_uuid) ? VpnServer::GATEWAY_ROLE_EXIT : VpnServer::GATEWAY_ROLE_STANDALONE;
                $ps->forceFill(['gateway_role' => $nextRole])->save();
            }

            if ($standbyServerId) {
                VpnServer::where('id', $standbyServerId)->update(['gateway_role' => VpnServer::GATEWAY_ROLE_STANDBY]);
            }
        });

        return [
            'success' => true,
            'message' => __('Pengaturan Unified Gateway (:domain) berhasil disimpan.', ['domain' => $cleanDomain]),
        ];
    }

    /**
     * Determine whether a new Xray account targeting $targetServer should be provisioned on the Primary Gateway
     * and routed to $targetServer via Unified Single-Domain Gateway.
     * Note: SSH & SlowDNS are intentionally excluded and stay manual per-server.
     */
    public function shouldRouteViaGateway(?VpnServer $targetServer, string $protocol): bool
    {
        if (strtolower($protocol) === 'ssh' || !$targetServer || !$this->isEnabled()) {
            return false;
        }

        $primary = $this->primaryGateway();
        if (!$primary) {
            return false;
        }

        if ($targetServer->id === $primary->id) {
            return true;
        }

        return $targetServer->hasRelayConfig();
    }

    /**
     * True when moving $account to $target can be completed instantaneously via Zero-Config Xray routing switch.
     * Also automatically recognizes existing Xray accounts already living on the Primary Gateway (even if created
     * before Unified Gateway was enabled).
     */
    public function canZeroConfigMove(VpnAccount $account, VpnServer $target): bool
    {
        if (strtolower((string) $account->protocol) === 'ssh') {
            return false;
        }

        $gateway = null;
        if ($account->isGatewayRouted()) {
            $gateway = $account->effectivePanelServer();
        } elseif ($this->isEnabled()) {
            $primary = $this->primaryGateway();
            if ($primary && (int) $account->vpn_server_id === (int) $primary->id) {
                $gateway = $primary;
            }
        }

        if (!$gateway || !$gateway->isApiDriver() || !$gateway->isConfigured()) {
            return false;
        }

        return $target->id === $gateway->id || $target->hasRelayConfig();
    }

    /**
     * Build managed relay outbounds + per-user route map for a specific gateway server.
     *
     * @return array{outbounds: array<int, array<string, mixed>>, routes: array<string, array<int, string>>, routed_accounts: int}
     */
    public function buildSyncPayload(VpnServer $gateway): array
    {
        $exitServers = VpnServer::where('is_active', true)
            ->where('id', '!=', $gateway->id)
            ->whereIn('gateway_role', [
                VpnServer::GATEWAY_ROLE_EXIT,
                VpnServer::GATEWAY_ROLE_STANDBY,
                VpnServer::GATEWAY_ROLE_PRIMARY,
            ])
            ->orderBy('id')
            ->get()
            ->filter(fn (VpnServer $s) => $s->hasRelayConfig());

        $outbounds = [];
        $serverTagMap = [];

        foreach ($exitServers as $srv) {
            $payload = $srv->toRelayOutboundPayload();
            if (!$payload) {
                continue;
            }
            $tag = $payload['tag'];
            $outbounds[$tag] = $payload;
            $serverTagMap[$srv->id] = $tag;
        }

        $routes = [];
        $routedCount = 0;

        if (!empty($serverTagMap) && Schema::hasColumn('vpn_accounts', 'gateway_server_id')) {
            $accounts = VpnAccount::query()
                ->where('gateway_server_id', $gateway->id)
                ->where('protocol', '!=', 'ssh')
                ->whereNotIn('status', ['failed', 'provisioning'])
                ->whereNotNull('routed_server_id')
                ->whereIn('routed_server_id', array_keys($serverTagMap))
                ->get(['id', 'username', 'routed_server_id']);

            foreach ($accounts as $acc) {
                $tag = $serverTagMap[(int) $acc->routed_server_id] ?? null;
                $username = trim((string) $acc->username);
                if ($tag && $username !== '') {
                    $routes[$tag][$username] = true;
                }
            }

            foreach ($routes as $tag => $userSet) {
                $users = array_keys($userSet);
                sort($users);
                $routes[$tag] = $users;
                $routedCount += count($users);
            }
        }

        return [
            'outbounds' => array_values($outbounds),
            'routes' => $routes,
            'routed_accounts' => $routedCount,
        ];
    }

    /**
     * Push relay outbounds & per-user routing rules to the Primary Gateway (and best-effort Standby Gateway).
     */
    public function syncGateway(?VpnServer $gateway = null, bool $alsoSyncStandby = true): array
    {
        $primary = $gateway ?? $this->primaryGateway();
        if (!$primary) {
            return [
                'success' => false,
                'message' => __('Gateway Utama belum ditetapkan atau tidak aktif. Pilih server Gateway Utama di Tab Server VPN.'),
            ];
        }

        if (!$primary->isApiDriver() || !$primary->isConfigured()) {
            return [
                'success' => false,
                'message' => __('Gateway Utama :name harus menggunakan driver REST API vpnxray-main yang terkonfigurasi.', ['name' => $primary->name]),
            ];
        }

        $payload = $this->buildSyncPayload($primary);
        $res = (new VpnXrayApiDriver($primary))->syncGatewayConfig($payload['outbounds'], $payload['routes']);

        $standbySummary = null;
        if (!empty($res['success']) && $alsoSyncStandby) {
            $standby = $this->standbyGateway();
            if ($standby && $standby->id !== $primary->id && $standby->isApiDriver() && $standby->isConfigured()) {
                try {
                    $sbPayload = $this->buildSyncPayload($standby);
                    $sbRes = (new VpnXrayApiDriver($standby))->syncGatewayConfig($sbPayload['outbounds'], $sbPayload['routes']);
                    $standbySummary = [
                        'server' => $standby->name,
                        'success' => !empty($sbRes['success']),
                        'message' => (string) ($sbRes['message'] ?? ''),
                    ];
                } catch (\Throwable $e) {
                    $standbySummary = [
                        'server' => $standby->name,
                        'success' => false,
                        'message' => $e->getMessage(),
                    ];
                }
            }
        }

        $this->logAudit('vpn_gateway_synced', $primary, sprintf(
            'ok=%d; outbounds=%d; routed=%d; msg=%s',
            !empty($res['success']) ? 1 : 0,
            count($payload['outbounds']),
            $payload['routed_accounts'],
            (string) ($res['message'] ?? '')
        ));

        return [
            'success' => !empty($res['success']),
            'status' => (int) ($res['status'] ?? (!empty($res['success']) ? 200 : 502)),
            'message' => (string) ($res['message'] ?? (!empty($res['success']) ? __('Routing Gateway tersinkron.') : __('Gagal sinkronisasi Gateway.'))),
            'data' => array_merge(is_array($res['data'] ?? null) ? $res['data'] : [], [
                'gateway_name' => $primary->name,
                'outbounds_count' => count($payload['outbounds']),
                'routed_accounts_count' => $payload['routed_accounts'],
            ]),
            'standby' => $standbySummary,
        ];
    }

    /**
     * Fetch live Gateway status (active relay outbounds, TCP latency to exit nodes, routed user counts).
     */
    public function getLiveStatus(?VpnServer $gateway = null): array
    {
        $primary = $gateway ?? $this->primaryGateway();
        if (!$primary) {
            return [
                'success' => false,
                'status' => 422,
                'message' => __('Gateway Utama belum ditetapkan.'),
                'data' => [],
            ];
        }

        $res = (new VpnXrayApiDriver($primary))->getGatewayStatus();

        return [
            'success' => !empty($res['success']),
            'status' => (int) ($res['status'] ?? (!empty($res['success']) ? 200 : 502)),
            'message' => (string) ($res['message'] ?? ''),
            'data' => array_merge(is_array($res['data'] ?? null) ? $res['data'] : [], [
                'gateway_id' => $primary->id,
                'gateway_name' => $primary->name,
                'unified_domain' => $this->unifiedDomain(),
            ]),
        ];
    }

    /**
     * Zero-Config Region Switch for a single Gateway-routed Xray account:
     * Updates routed_server_id & vpn_server_id, syncs Xray routing on the Gateway in 1 fast call,
     * preserves exact UUID & dev.serverope.tech config, and notifies customer (Notification Hub + Telegram).
     */
    public function switchAccountRegion(
        VpnAccount $account,
        VpnServer $targetRegion,
        bool $notifyCustomer = true,
        ?string $reason = null
    ): array {
        $account->loadMissing(['vpnServer', 'gatewayServer', 'routedServer', 'user']);
        $source = $account->vpnServer;
        $gateway = $account->isGatewayRouted()
            ? $account->effectivePanelServer()
            : ($this->isEnabled() && $this->primaryGateway() && (int) $account->vpn_server_id === (int) $this->primaryGateway()->id
                ? $this->primaryGateway()
                : null);

        if ($source && $source->id === $targetRegion->id) {
            return ['success' => false, 'message' => __('Region/server tujuan harus berbeda dari region saat ini.')];
        }

        if (in_array($account->status, ['failed', 'provisioning'], true)) {
            return ['success' => false, 'message' => __('Akun dengan status gagal/provisioning tidak dapat dipindahkan.')];
        }

        if (!$this->canZeroConfigMove($account, $targetRegion) || !$gateway) {
            return ['success' => false, 'message' => __('Akun atau server tujuan belum mendukung Zero-Config Gateway Switch.')];
        }

        $prevServerId = $account->vpn_server_id;
        $prevGatewayId = $account->gateway_server_id;
        $prevRoutedId = $account->routed_server_id;
        $prevOriginId = $account->origin_server_id;
        $sourceName = $source?->name ?: ($account->server_ip ?: __('Server Lama'));

        $account->forceFill([
            'origin_server_id' => $account->origin_server_id ?: $prevServerId,
            'vpn_server_id' => $targetRegion->id,
            'gateway_server_id' => $gateway->id,
            'routed_server_id' => $targetRegion->id,
            'last_synced_at' => now(),
            'last_error' => null,
        ])->save();

        $syncRes = $this->syncGateway($gateway);
        if (empty($syncRes['success'])) {
            // Atomic rollback in DB if Gateway Xray rejected/failed to apply the route
            $account->forceFill([
                'origin_server_id' => $prevOriginId,
                'vpn_server_id' => $prevServerId,
                'gateway_server_id' => $prevGatewayId,
                'routed_server_id' => $prevRoutedId,
            ])->save();

            return [
                'success' => false,
                'zero_config' => true,
                'message' => __('Gagal mengalihkan rute di Gateway :gw: :err', [
                    'gw' => $gateway->name,
                    'err' => (string) ($syncRes['message'] ?? 'Unknown error'),
                ]),
            ];
        }

        $account->refresh();
        $account->loadMissing(['user', 'vpnServer', 'gatewayServer']);

        $notified = ['web' => false, 'telegram' => false];
        if ($notifyCustomer && $account->user) {
            $notified = $this->dispatchZeroConfigMovedNotifications($account, $sourceName, $targetRegion->name, $reason, false);
        }

        $this->logAudit('vpn_account_zero_config_move', $gateway, sprintf(
            'acct=%d; user=%s; from=%s; to=%s; domain=%s',
            $account->id,
            $account->username,
            $source?->code ?? 'unknown',
            $targetRegion->code,
            $account->display_domain
        ));

        $parts = [
            __('⚡ Zero-Config Switch selesai! Rute akun :user (:proto) dialihkan dari :from ke :to tanpa mengganti konfigurasi (:domain).', [
                'user' => $account->username,
                'proto' => strtoupper((string) $account->protocol),
                'from' => $sourceName,
                'to' => $targetRegion->name,
                'domain' => $account->display_domain,
            ]),
        ];
        if ($notifyCustomer && $account->user) {
            $ch = [];
            if ($notified['web']) $ch[] = 'Notification Hub';
            if ($notified['telegram']) $ch[] = 'Telegram';
            if (!empty($ch)) {
                $parts[] = __('Pelanggan diberitahu via :ch.', ['ch' => implode(' & ', $ch)]);
            }
        }

        return [
            'success' => true,
            'zero_config' => true,
            'source_deleted' => false,
            'notified' => $notified,
            'message' => implode(' ', $parts),
        ];
    }

    /**
     * Collect all encrypted relay UUIDs configured on VPN servers so those infrastructure accounts
     * (e.g. relay_gw_sg, relay_gw_au) are NEVER accidentally migrated, bulk-moved, or deleted.
     *
     * @return array<int, string> Lowercase UUID strings
     */
    public function protectedRelayUuids(): array
    {
        if (!Schema::hasTable('vpn_servers') || !Schema::hasColumn('vpn_servers', 'relay_uuid')) {
            return [];
        }

        $uuids = [];
        $servers = VpnServer::whereNotNull('relay_uuid')->get(['id', 'relay_uuid']);
        foreach ($servers as $srv) {
            try {
                $val = strtolower(trim((string) ($srv->relay_uuid ?? '')));
                if ($val !== '') {
                    $uuids[$val] = true;
                }
            } catch (\Throwable) {
                // Ignore undecryptable legacy entries
            }
        }

        return array_keys($uuids);
    }

    public function isProtectedRelayAccount(VpnAccount $account, ?array $protectedUuids = null): bool
    {
        $uuid = strtolower(trim((string) ($account->uuid ?? '')));
        if ($uuid === '') {
            return false;
        }

        $list = $protectedUuids ?? $this->protectedRelayUuids();
        return in_array($uuid, $list, true);
    }

    /**
     * Batch Zero-Config region switch for an arbitrary collection of eligible Xray Gateway accounts.
     * Executes only 1 Gateway sync API call per distinct gateway, with atomic DB rollback on sync failure.
     *
     * @param Collection<int, VpnAccount> $accounts
     */
    public function batchSwitchAccountsRegion(
        Collection $accounts,
        VpnServer $targetRegion,
        bool $notifyCustomers = true,
        ?string $reason = null,
        bool $isMassMigration = false
    ): array {
        $protectedUuids = $this->protectedRelayUuids();
        $primary = $this->primaryGateway();

        $eligible = $accounts
            ->filter(function (VpnAccount $acc) use ($targetRegion, $protectedUuids) {
                if ($this->isProtectedRelayAccount($acc, $protectedUuids)) {
                    return false;
                }
                if ((int) $acc->vpn_server_id === (int) $targetRegion->id) {
                    return false;
                }
                if (in_array($acc->status, ['failed', 'provisioning'], true)) {
                    return false;
                }
                return $this->canZeroConfigMove($acc, $targetRegion);
            })
            ->values();

        if ($eligible->isEmpty()) {
            return [
                'success' => true,
                'zero_config' => true,
                'migrated' => 0,
                'failed' => 0,
                'notified' => 0,
                'handled_ids' => [],
                'message' => '',
            ];
        }

        $backup = [];
        $sourceNames = [];
        $gatewayIds = [];

        foreach ($eligible as $acc) {
            $acc->loadMissing(['vpnServer', 'gatewayServer', 'user']);
            $gwId = $acc->gateway_server_id ?: ($primary?->id);
            if (!$gwId) {
                continue;
            }
            $backup[$acc->id] = [
                'origin_server_id' => $acc->origin_server_id,
                'vpn_server_id' => $acc->vpn_server_id,
                'gateway_server_id' => $acc->gateway_server_id,
                'routed_server_id' => $acc->routed_server_id,
            ];
            $sourceNames[$acc->id] = $acc->vpnServer?->name ?: ($acc->server_ip ?: __('Server Lama'));
            $gatewayIds[(int) $gwId] = true;
        }

        $toUpdate = $eligible->filter(fn (VpnAccount $a) => isset($backup[$a->id]))->values();
        if ($toUpdate->isEmpty()) {
            return [
                'success' => true,
                'zero_config' => true,
                'migrated' => 0,
                'failed' => 0,
                'notified' => 0,
                'handled_ids' => [],
                'message' => '',
            ];
        }

        DB::transaction(function () use ($toUpdate, $targetRegion, $primary) {
            foreach ($toUpdate as $acc) {
                $gwId = $acc->gateway_server_id ?: ($primary?->id);
                $acc->forceFill([
                    'origin_server_id' => $acc->origin_server_id ?: $acc->vpn_server_id,
                    'vpn_server_id' => $targetRegion->id,
                    'gateway_server_id' => $gwId,
                    'routed_server_id' => $targetRegion->id,
                    'last_synced_at' => now(),
                    'last_error' => null,
                ])->save();
            }
        });

        $syncErrors = [];
        foreach (array_keys($gatewayIds) as $gwId) {
            $gw = VpnServer::find($gwId);
            if (!$gw) {
                continue;
            }
            $syncRes = $this->syncGateway($gw);
            if (empty($syncRes['success'])) {
                $syncErrors[] = "{$gw->name}: " . ($syncRes['message'] ?? 'Sync failed');
            }
        }

        if (!empty($syncErrors)) {
            DB::transaction(function () use ($toUpdate, $backup) {
                foreach ($toUpdate as $acc) {
                    if (isset($backup[$acc->id])) {
                        $acc->forceFill($backup[$acc->id])->save();
                    }
                }
            });

            return [
                'success' => false,
                'zero_config' => true,
                'migrated' => 0,
                'failed' => $toUpdate->count(),
                'notified' => 0,
                'handled_ids' => [],
                'message' => __('Gagal sinkronisasi Zero-Config Gateway: :err', ['err' => implode('; ', $syncErrors)]),
            ];
        }

        $notified = 0;
        foreach ($toUpdate as $acc) {
            $acc->refresh();
            $acc->loadMissing(['user', 'vpnServer', 'gatewayServer']);
            if ($notifyCustomers && $acc->user) {
                $sent = $this->dispatchZeroConfigMovedNotifications(
                    $acc,
                    $sourceNames[$acc->id] ?? __('Server Lama'),
                    $targetRegion->name,
                    $reason,
                    $isMassMigration
                );
                if ($sent['web'] || $sent['telegram']) {
                    $notified++;
                }
            }
        }

        return [
            'success' => true,
            'zero_config' => true,
            'migrated' => $toUpdate->count(),
            'failed' => 0,
            'notified' => $notified,
            'handled_ids' => $toUpdate->pluck('id')->all(),
            'message' => __('⚡ :n akun Xray Gateway dialihkan secara Zero-Config ke :to (tanpa ganti konfigurasi pelanggan).', [
                'n' => $toUpdate->count(),
                'to' => $targetRegion->name,
            ]),
        ];
    }

    /**
     * Batch Zero-Config migration for all gateway-routed active Xray accounts currently on $sourceRegion -> $targetRegion.
     * Automatically excludes protected Relay infrastructure accounts and adopts legacy Primary Gateway Xray accounts.
     */
    public function migrateRegionAccountsZeroConfig(
        VpnServer $sourceRegion,
        VpnServer $targetRegion,
        bool $notifyCustomers = true
    ): array {
        if ($sourceRegion->id === $targetRegion->id) {
            return ['success' => false, 'migrated' => 0, 'failed' => 0, 'notified' => 0, 'handled_ids' => [], 'message' => __('Server asal dan tujuan tidak boleh sama.')];
        }

        $primary = $this->isEnabled() ? $this->primaryGateway() : null;
        $sourceIsPrimary = $primary && (int) $sourceRegion->id === (int) $primary->id;

        $accounts = VpnAccount::with(['user', 'vpnServer', 'gatewayServer'])
            ->where('vpn_server_id', $sourceRegion->id)
            ->where('status', 'active')
            ->where('protocol', '!=', 'ssh')
            ->when(!$sourceIsPrimary, fn ($q) => $q->whereNotNull('gateway_server_id'))
            ->get();

        return $this->batchSwitchAccountsRegion($accounts, $targetRegion, $notifyCustomers, null, true);
    }

    /**
     * @return array{web: bool, telegram: bool}
     */
    private function dispatchZeroConfigMovedNotifications(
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
                $isMassMigration,
                true
            ));
            $webOk = true;
        } catch (\Throwable $e) {
            Log::warning('Zero-Config VPN move Notification Hub notify failed: ' . $e->getMessage());
        }

        try {
            $tgOk = TelegramService::notifyVpnServerMoved($account, $sourceServerName, $targetServerName, $reason, true);
        } catch (\Throwable $e) {
            Log::warning('Zero-Config VPN move Telegram notify failed: ' . $e->getMessage());
        }

        return ['web' => $webOk, 'telegram' => $tgOk];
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
