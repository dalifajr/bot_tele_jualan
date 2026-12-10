<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Services\Vpn\VpnFailoverService;
use App\Services\VpnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VpnFailoverAndMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::forceCreate([
            'username' => 'admin_ha_test',
            'full_name' => 'Admin HA Test',
            'email' => 'admin_ha@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'telegram_id' => '999000111',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);
    }

    private function makeCustomer(): User
    {
        return User::forceCreate([
            'username' => 'cust_ha_test',
            'full_name' => 'Customer HA Test',
            'email' => 'cust_ha@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'telegram_id' => null,
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);
    }

    private function makeServerPair(): array
    {
        $serverB = VpnServer::create([
            'name' => 'Oracle Batam B',
            'code' => 'id-batam-b',
            'region' => 'ID',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://dev.serverope.tech',
            'api_token' => 'token-server-b',
            'hmac_secret' => 'hmac-server-b-secret-1234567890',
            'public_ip' => '54.79.157.115',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => false,
            'last_status' => 'online',
            'failover_mode' => VpnServer::FAILOVER_MANUAL,
            'failover_threshold' => 3,
        ]);

        $serverA = VpnServer::create([
            'name' => 'Linode SG A',
            'code' => 'sg-linode-a',
            'region' => 'SG',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://ini.belajaridn.us.ci',
            'api_token' => 'token-server-a',
            'hmac_secret' => 'hmac-server-a-secret-1234567890',
            'public_ip' => '45.118.135.240',
            'fallback_server_id' => $serverB->id,
            'failover_mode' => VpnServer::FAILOVER_AUTO_FULL,
            'failover_threshold' => 3,
            'cf_api_token' => 'cf-secret-token-a',
            'cf_zone_id' => 'zone_id_belajaridn_us_ci',
            'cf_dns_records' => ['ini.belajaridn.us.ci', 'fallback.belajaridn.us.ci'],
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
            'last_status' => 'online',
        ]);

        return [$serverA, $serverB];
    }

    public function test_monitor_servers_anti_flapping_and_auto_full_failover_switches_cloudflare_dns_and_preserves_uuid(): void
    {
        $customer = $this->makeCustomer();
        [$serverA, $serverB] = $this->makeServerPair();

        $fixedUuid = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
        VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $serverA->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'vmess',
            'username' => 'alpha_user',
            'uuid' => $fixedUuid,
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'active',
            'expired_at' => now()->addDays(20),
            'config_payload' => ['protocol' => 'vmess', 'sni_mode' => '3', 'uuid' => $fixedUuid],
            'config_link' => 'vmess://original',
        ]);

        $patchedIps = [];
        $capturedCreateUuid = null;

        Http::fake([
            'https://ini.belajaridn.us.ci/api/v1/vpn/health' => Http::response(['message' => 'Gateway Timeout'], 504),
            'https://dev.serverope.tech/api/v1/vpn/health' => Http::response(['success' => true, 'data' => ['bridge_ok' => true]], 200),
            'https://dev.serverope.tech/api/v1/vpn/accounts' => function ($request) use (&$capturedCreateUuid, $fixedUuid) {
                $body = json_decode($request->body(), true);
                $capturedCreateUuid = $body['uuid'] ?? null;
                return Http::response([
                    'success' => true,
                    'data' => [
                        'protocol' => 'vmess',
                        'username' => $body['username'],
                        'domain' => 'dev.serverope.tech',
                        'uuid' => $capturedCreateUuid ?: $fixedUuid,
                        'links' => ['tls' => 'vmess://failover-link'],
                        'formatted_text' => '=== VMESS ACCOUNT ===',
                    ],
                ], 201);
            },
            'https://api.cloudflare.com/client/v4/zones/zone_id_belajaridn_us_ci/dns_records*' => function ($request) use (&$patchedIps) {
                if ($request->method() === 'GET') {
                    $name = $request->data()['name'] ?? 'ini.belajaridn.us.ci';
                    $recId = $name === 'ini.belajaridn.us.ci' ? 'rec_ini_1' : 'rec_fb_2';
                    return Http::response([
                        'success' => true,
                        'result' => [[
                            'id' => $recId,
                            'type' => 'A',
                            'name' => $name,
                            'content' => '45.118.135.240',
                            'proxied' => $name === 'fallback.belajaridn.us.ci',
                            'ttl' => 1,
                        ]],
                    ], 200);
                }

                if ($request->method() === 'PATCH') {
                    $patchedIps[] = $request->data()['content'] ?? null;
                    return Http::response(['success' => true, 'result' => ['id' => 'ok']], 200);
                }

                return Http::response(['success' => false], 400);
            },
        ]);

        // Failure #1 -> anti-flapping holds back failover
        Artisan::call('vpn:monitor-servers');
        $serverA->refresh();
        $this->assertSame(1, (int) $serverA->consecutive_failures);
        $this->assertFalse((bool) $serverA->is_failed_over);

        // Failure #2 -> still below threshold (3)
        Artisan::call('vpn:monitor-servers');
        $serverA->refresh();
        $this->assertSame(2, (int) $serverA->consecutive_failures);
        $this->assertFalse((bool) $serverA->is_failed_over);

        // Failure #3 -> threshold reached -> auto_full failover executes!
        Artisan::call('vpn:monitor-servers');
        $serverA->refresh();
        $this->assertSame(3, (int) $serverA->consecutive_failures);
        $this->assertTrue((bool) $serverA->is_failed_over);
        $this->assertSame($serverB->id, (int) $serverA->failed_over_to_server_id);
        $this->assertSame($fixedUuid, $capturedCreateUuid);
        $this->assertSame(['54.79.157.115', '54.79.157.115'], $patchedIps);
    }

    public function test_failback_restores_cloudflare_dns_and_clears_failover_flag(): void
    {
        [$serverA, $serverB] = $this->makeServerPair();
        $serverA->forceFill([
            'is_failed_over' => true,
            'failed_over_at' => now()->subMinutes(10),
            'failed_over_to_server_id' => $serverB->id,
            'consecutive_failures' => 3,
        ])->save();

        $patchedIps = [];
        Http::fake([
            'https://ini.belajaridn.us.ci/api/v1/vpn/health' => Http::response(['success' => true, 'data' => ['bridge_ok' => true]], 200),
            'https://api.cloudflare.com/client/v4/zones/zone_id_belajaridn_us_ci/dns_records*' => function ($request) use (&$patchedIps) {
                if ($request->method() === 'GET') {
                    $name = $request->data()['name'] ?? 'ini.belajaridn.us.ci';
                    return Http::response([
                        'success' => true,
                        'result' => [[
                            'id' => 'rec_' . md5($name),
                            'type' => 'A',
                            'name' => $name,
                            'content' => '54.79.157.115',
                            'proxied' => true,
                            'ttl' => 1,
                        ]],
                    ], 200);
                }
                if ($request->method() === 'PATCH') {
                    $patchedIps[] = $request->data()['content'] ?? null;
                    return Http::response(['success' => true, 'result' => ['id' => 'ok']], 200);
                }
                return Http::response(['success' => false], 400);
            },
        ]);

        $res = app(VpnFailoverService::class)->failbackServer($serverA);
        $this->assertTrue(!empty($res['success']));

        $serverA->refresh();
        $this->assertFalse((bool) $serverA->is_failed_over);
        $this->assertNull($serverA->failed_over_to_server_id);
        $this->assertSame(0, (int) $serverA->consecutive_failures);
        $this->assertSame(['45.118.135.240', '45.118.135.240'], $patchedIps);
    }

    public function test_mass_migration_preserves_uuid_and_updates_account_server_and_origin(): void
    {
        $customer = $this->makeCustomer();
        [$serverA, $serverB] = $this->makeServerPair();

        $fixedUuid = '12345678-aaaa-bbbb-cccc-999999999999';
        $account = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $serverA->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'vless',
            'username' => 'migrate_me',
            'uuid' => $fixedUuid,
            'quota_gb' => 50,
            'ip_limit' => 3,
            'status' => 'active',
            'expired_at' => now()->addDays(15),
            'config_payload' => ['protocol' => 'vless', 'sni_mode' => '1', 'uuid' => $fixedUuid],
            'config_link' => 'vless://old',
        ]);

        $capturedPayload = null;
        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/health' => Http::response(['success' => true, 'data' => ['bridge_ok' => true]], 200),
            'https://dev.serverope.tech/api/v1/vpn/accounts' => function ($request) use (&$capturedPayload) {
                $capturedPayload = json_decode($request->body(), true);
                return Http::response([
                    'success' => true,
                    'data' => [
                        'protocol' => 'vless',
                        'username' => $capturedPayload['username'],
                        'domain' => 'dev.serverope.tech',
                        'uuid' => $capturedPayload['uuid'],
                        'links' => [
                            'tls' => 'vless://' . $capturedPayload['uuid'] . '@dev.serverope.tech:443?type=ws#migrate_me',
                        ],
                        'formatted_text' => "=== VLESS ACCOUNT ===\nDomain: dev.serverope.tech",
                    ],
                ], 201);
            },
        ]);

        $res = app(VpnFailoverService::class)->migrateAllAccounts($serverA, $serverB, false, false);

        $this->assertTrue(!empty($res['success']));
        $this->assertSame(1, (int) $res['migrated']);
        $this->assertSame($fixedUuid, $capturedPayload['uuid'] ?? null);
        $this->assertSame('1', (string) ($capturedPayload['sni_mode'] ?? ''));

        $account->refresh();
        $this->assertSame($serverB->id, (int) $account->vpn_server_id);
        $this->assertSame($serverA->id, (int) $account->origin_server_id);
        $this->assertSame('dev.serverope.tech', $account->server_ip);
        $this->assertSame($fixedUuid, $account->uuid);
        $this->assertStringContainsString('dev.serverope.tech', (string) $account->config_link);
    }

    public function test_checkout_fallback_routes_to_fallback_server_when_primary_offline(): void
    {
        [$serverA, $serverB] = $this->makeServerPair();
        $serverA->forceFill([
            'last_status' => 'offline',
            'failover_mode' => VpnServer::FAILOVER_AUTO_CHECKOUT,
        ])->save();

        $vpnService = app(VpnService::class);
        $resolvedWithFailover = $vpnService->resolveServer($serverA, null, true);
        $this->assertSame($serverB->id, $resolvedWithFailover?->id);

        // Without allowCheckoutFailover, still resolves primary serverA
        $resolvedExact = $vpnService->resolveServer($serverA, null, false);
        $this->assertSame($serverA->id, $resolvedExact?->id);

        // In manual mode, checkout failover must NOT redirect
        $serverA->forceFill(['failover_mode' => VpnServer::FAILOVER_MANUAL])->save();
        $resolvedManual = $vpnService->resolveServer($serverA, null, true);
        $this->assertSame($serverA->id, $resolvedManual?->id);
    }

    public function test_dynamic_subscription_endpoint_returns_base64_links_and_blocks_inactive_accounts(): void
    {
        $customer = $this->makeCustomer();
        [$serverA] = $this->makeServerPair();

        $activeAcc = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $serverA->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'vless',
            'username' => 'sub_active',
            'uuid' => '22222222-3333-4444-5555-666666666666',
            'quota_gb' => 100,
            'uplink_bytes' => 1024,
            'downlink_bytes' => 2048,
            'ip_limit' => 2,
            'status' => 'active',
            'expired_at' => now()->addDays(30),
            'config_payload' => [
                'links' => [
                    'tls' => 'vless://22222222-3333-4444-5555-666666666666@ini.belajaridn.us.ci:443#sub_active',
                    'grpc' => 'vless://22222222-3333-4444-5555-666666666666@ini.belajaridn.us.ci:443?type=grpc#sub_active_grpc',
                ],
            ],
        ]);

        $this->assertNotEmpty($activeAcc->subscription_token);

        $resp = $this->get('/sub/' . $activeAcc->subscription_token);
        $resp->assertStatus(200);
        $resp->assertHeader('Profile-Update-Interval', '1');
        $this->assertStringContainsString('upload=1024; download=2048;', (string) $resp->headers->get('Subscription-Userinfo'));

        $decoded = base64_decode((string) $resp->getContent(), true);
        $this->assertIsString($decoded);
        $this->assertStringContainsString('vless://22222222-3333-4444-5555-666666666666@ini.belajaridn.us.ci:443#sub_active', $decoded);
        $this->assertStringContainsString('sub_active_grpc', $decoded);

        // Suspended account must be blocked (403)
        $activeAcc->forceFill(['status' => 'suspended'])->save();
        $this->get('/sub/' . $activeAcc->subscription_token)->assertStatus(403);

        // SSH account returns 404
        $sshAcc = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $serverA->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'ssh',
            'username' => 'sub_ssh',
            'password' => 'secret123',
            'status' => 'active',
            'expired_at' => now()->addDays(30),
        ]);
        $this->get('/sub/' . $sshAcc->subscription_token)->assertStatus(404);
    }

    public function test_admin_vpn_servers_page_renders_and_saves_failover_cloudflare_config(): void
    {
        $admin = $this->makeAdmin();
        [$serverA, $serverB] = $this->makeServerPair();

        $this->actingAs($admin)
            ->get('/admin/vpn-accounts?tab=servers')
            ->assertStatus(200)
            ->assertSee('Migrasi')
            ->assertSee('Test CF')
            ->assertSee('High-Availability Failover');

        $this->actingAs($admin)
            ->put('/admin/vpn-servers/' . $serverA->id, [
                'name' => 'Linode SG A Updated',
                'code' => 'sg-linode-a',
                'region' => 'SG',
                'driver' => 'vpnxray_api',
                'base_url' => 'https://ini.belajaridn.us.ci',
                'timeout_seconds' => 15,
                'verify_ssl' => 1,
                'is_active' => 1,
                'is_default' => 1,
                'public_ip' => '45.118.135.240',
                'fallback_server_id' => $serverB->id,
                'failover_mode' => 'auto_full',
                'failover_threshold' => 4,
                'cf_zone_id' => 'zone_updated_123',
                'cf_dns_records_text' => "ini.belajaridn.us.ci\nfallback.belajaridn.us.ci",
            ])
            ->assertRedirect();

        $serverA->refresh();
        $this->assertSame('45.118.135.240', $serverA->public_ip);
        $this->assertSame($serverB->id, (int) $serverA->fallback_server_id);
        $this->assertSame('auto_full', $serverA->failover_mode);
        $this->assertSame(4, (int) $serverA->failover_threshold);
        $this->assertSame('zone_updated_123', $serverA->cf_zone_id);
        $this->assertSame(['ini.belajaridn.us.ci', 'fallback.belajaridn.us.ci'], $serverA->cf_dns_records);
        $this->assertSame('cf-secret-token-a', $serverA->cf_api_token);
    }
}
