<?php

namespace Tests\Feature;

use App\Models\BotSetting;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Services\Vpn\VpnGatewayService;
use App\Services\VpnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VpnUnifiedGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private VpnServer $gatewayId;
    private VpnServer $exitSg;
    private VpnServer $exitAu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::forceCreate([
            'username' => 'gw_admin',
            'full_name' => 'Gateway Admin',
            'email' => 'gw_admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->customer = User::forceCreate([
            'username' => 'gw_customer',
            'full_name' => 'Endry Customer',
            'email' => 'gw_customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'telegram_id' => '777888999',
        ]);

        $this->gatewayId = VpnServer::create([
            'name' => 'Oracle Batam ID',
            'code' => 'id_batam',
            'region' => 'Indonesia',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://dev.serverope.tech',
            'api_token' => str_repeat('a', 64),
            'hmac_secret' => str_repeat('b', 64),
            'is_active' => true,
            'is_default' => true,
            'gateway_role' => VpnServer::GATEWAY_ROLE_PRIMARY,
        ]);

        $this->exitSg = VpnServer::create([
            'name' => 'Singapore Linode',
            'code' => 'sg_linode',
            'region' => 'Singapore',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://ini.belajaridn.us.ci',
            'api_token' => str_repeat('c', 64),
            'hmac_secret' => str_repeat('d', 64),
            'is_active' => true,
            'gateway_role' => VpnServer::GATEWAY_ROLE_EXIT,
            'relay_outbound_tag' => 'relay_sg1',
            'relay_protocol' => 'vless',
            'relay_host' => 'ini.belajaridn.us.ci',
            'relay_port' => 443,
            'relay_uuid' => '11111111-2222-3333-4444-555555555555',
            'relay_network' => 'ws',
            'relay_path' => '/vless',
            'relay_sni' => 'ini.belajaridn.us.ci',
        ]);

        $this->exitAu = VpnServer::create([
            'name' => 'AWS Australia',
            'code' => 'au_aws',
            'region' => 'Australia',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://aws.dzulfikrialifajri.biz.id',
            'api_token' => str_repeat('e', 64),
            'hmac_secret' => str_repeat('f', 64),
            'is_active' => true,
            'gateway_role' => VpnServer::GATEWAY_ROLE_EXIT,
            'relay_outbound_tag' => 'relay_au1',
            'relay_protocol' => 'vless',
            'relay_host' => 'aws.dzulfikrialifajri.biz.id',
            'relay_port' => 443,
            'relay_uuid' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
            'relay_network' => 'grpc',
            'relay_path' => 'vless-grpc',
            'relay_sni' => 'aws.dzulfikrialifajri.biz.id',
        ]);

        BotSetting::updateOrCreate(['key' => VpnGatewayService::SETTING_ENABLED], ['value' => '1']);
        BotSetting::updateOrCreate(['key' => VpnGatewayService::SETTING_DOMAIN], ['value' => 'dev.serverope.tech']);
    }

    public function test_provisioning_xray_on_exit_node_creates_on_gateway_and_syncs_relay_route(): void
    {
        $syncPayloads = [];

        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/accounts' => Http::response([
                'success' => true,
                'message' => 'Created',
                'data' => [
                    'username' => 'alice_sg',
                    'protocol' => 'vless',
                    'domain' => 'dev.serverope.tech',
                    'uuid' => '99999999-1111-2222-3333-444444444444',
                    'expired_at' => '2027-01-22',
                    'quota_gb' => 0,
                    'ip_limit' => 2,
                    'formatted_text' => 'vless://99999999-1111-2222-3333-444444444444@dev.serverope.tech:443',
                ],
            ], 201),
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => function (HttpClientRequest $req) use (&$syncPayloads) {
                $syncPayloads[] = $req->data();
                return Http::response([
                    'success' => true,
                    'message' => 'Gateway synced',
                    'data' => ['ok' => true, 'changed' => true, 'outbounds_count' => 2, 'routed_users_count' => 1],
                ], 200);
            },
        ]);

        $account = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'protocol' => 'vless',
            'username' => 'alice_sg',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'provisioning',
        ]);

        $provisioned = app(VpnService::class)->provisionAccount($account, 30);

        $this->assertSame('active', $provisioned->status);
        $this->assertSame($this->exitSg->id, $provisioned->vpn_server_id);
        $this->assertSame($this->gatewayId->id, $provisioned->gateway_server_id);
        $this->assertSame($this->exitSg->id, $provisioned->routed_server_id);
        $this->assertSame('dev.serverope.tech', $provisioned->server_ip);
        $this->assertTrue($provisioned->isGatewayRouted());

        // Must NOT have called Singapore API directly for account creation
        Http::assertNotSent(fn (HttpClientRequest $r) => str_contains($r->url(), 'ini.belajaridn.us.ci'));

        // Must have synced Gateway routing with alice_sg -> relay_sg1
        $this->assertCount(1, $syncPayloads);
        $this->assertSame(['alice_sg'], $syncPayloads[0]['routes']['relay_sg1'] ?? []);
    }

    public function test_provisioning_ssh_stays_manual_per_server_even_when_unified_gateway_enabled(): void
    {
        Http::fake([
            'https://ini.belajaridn.us.ci/api/v1/vpn/accounts' => Http::response([
                'success' => true,
                'message' => 'Created SSH',
                'data' => [
                    'username' => 'bob_ssh',
                    'protocol' => 'ssh',
                    'domain' => 'ini.belajaridn.us.ci',
                    'expired_at' => '2027-01-22',
                    'ip_limit' => 2,
                    'formatted_text' => 'SSH bob_ssh@ini.belajaridn.us.ci',
                ],
            ], 201),
        ]);

        $account = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'protocol' => 'ssh',
            'username' => 'bob_ssh',
            'password' => 'secret123',
            'ip_limit' => 2,
            'status' => 'provisioning',
        ]);

        $provisioned = app(VpnService::class)->provisionAccount($account, 30);

        $this->assertSame('active', $provisioned->status);
        $this->assertSame($this->exitSg->id, $provisioned->vpn_server_id);
        $this->assertNull($provisioned->gateway_server_id);
        $this->assertNull($provisioned->routed_server_id);
        $this->assertSame('ini.belajaridn.us.ci', $provisioned->server_ip);
        $this->assertFalse($provisioned->isGatewayRouted());

        Http::assertNotSent(fn (HttpClientRequest $r) => str_contains($r->url(), 'dev.serverope.tech'));
    }

    public function test_zero_config_single_account_move_preserves_domain_uuid_and_notifies_customer(): void
    {
        config(['services.telegram.bot_token' => 'fake-bot-token']);

        $syncPayloads = [];
        $telegramPayloads = [];

        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => function (HttpClientRequest $req) use (&$syncPayloads) {
                $syncPayloads[] = $req->data();
                return Http::response([
                    'success' => true,
                    'message' => 'Gateway synced',
                    'data' => ['ok' => true, 'changed' => true, 'outbounds_count' => 2, 'routed_users_count' => 1],
                ], 200);
            },
            'https://api.telegram.org/*' => function (HttpClientRequest $req) use (&$telegramPayloads) {
                $telegramPayloads[] = $req->data();
                return Http::response(['ok' => true, 'result' => ['message_id' => 101]], 200);
            },
        ]);

        $account = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitSg->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vless',
            'username' => 'munzar_gw',
            'uuid' => '77777777-8888-9999-aaaa-bbbbbbbbbbbb',
            'config_payload' => ['domain' => 'dev.serverope.tech', 'sni_mode' => '3'],
            'expired_at' => now()->addDays(25),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->postJson(
            route('admin.vpn-accounts.move-server', $account->id),
            [
                'target_server_id' => $this->exitAu->id,
                'reason' => 'Optimasi latensi Australia',
                'notify_customer' => 1,
            ]
        );

        $response->assertStatus(200)->assertJson(['success' => true]);

        $account->refresh();
        $this->assertSame($this->exitAu->id, $account->vpn_server_id);
        $this->assertSame($this->exitAu->id, $account->routed_server_id);
        $this->assertSame($this->gatewayId->id, $account->gateway_server_id);
        $this->assertSame('dev.serverope.tech', $account->server_ip);
        $this->assertSame('77777777-8888-9999-aaaa-bbbbbbbbbbbb', $account->uuid);

        // Exactly 1 gateway sync call, zero account create/delete calls on SG or AU
        $this->assertCount(1, $syncPayloads);
        $this->assertSame(['munzar_gw'], $syncPayloads[0]['routes']['relay_au1'] ?? []);
        Http::assertNotSent(fn (HttpClientRequest $r) => str_contains($r->url(), 'ini.belajaridn.us.ci') || str_contains($r->url(), 'aws.dzulfikrialifajri.biz.id'));

        // Notification Hub database notification has zero_config=true
        $dbNotif = $this->customer->notifications()->latest()->first();
        $this->assertNotNull($dbNotif);
        $this->assertTrue((bool) ($dbNotif->data['zero_config'] ?? false));
        $this->assertStringContainsString('TIDAK perlu mengganti konfigurasi', (string) ($dbNotif->data['message'] ?? ''));

        // Telegram notification sent with Zero-Config copy
        $this->assertNotEmpty($telegramPayloads);
        $this->assertStringContainsString('Zero-Config', (string) ($telegramPayloads[0]['text'] ?? ''));
        $this->assertStringContainsString('TIDAK perlu mengganti konfigurasi', (string) ($telegramPayloads[0]['text'] ?? ''));
    }

    public function test_zero_config_mass_migration_switches_all_accounts_in_one_sync_call(): void
    {
        $syncCount = 0;
        $lastPayload = null;

        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => function (HttpClientRequest $req) use (&$syncCount, &$lastPayload) {
                $syncCount++;
                $lastPayload = $req->data();
                return Http::response([
                    'success' => true,
                    'message' => 'Gateway synced',
                    'data' => ['ok' => true, 'changed' => true, 'outbounds_count' => 2, 'routed_users_count' => 0],
                ], 200);
            },
        ]);

        $a1 = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitAu->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitAu->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vmess',
            'username' => 'batch_u1',
            'uuid' => '11111111-aaaa-bbbb-cccc-000000000001',
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        $a2 = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitAu->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitAu->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vless',
            'username' => 'batch_u2',
            'uuid' => '11111111-aaaa-bbbb-cccc-000000000002',
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);

        $res = $this->actingAs($this->admin)->postJson(
            route('admin.vpn-servers.migrate-accounts', $this->exitAu->id),
            [
                'target_server_id' => $this->gatewayId->id,
                'notify_customers' => 1,
            ]
        );

        $res->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame(1, $syncCount);
        $this->assertEmpty($lastPayload['routes'] ?? []);

        $a1->refresh();
        $a2->refresh();
        $this->assertSame($this->gatewayId->id, $a1->vpn_server_id);
        $this->assertSame($this->gatewayId->id, $a2->vpn_server_id);
        $this->assertSame('dev.serverope.tech', $a1->server_ip);
        $this->assertSame(2, $this->customer->notifications()->count());
    }

    public function test_lifecycle_operations_on_gateway_account_target_gateway_server(): void
    {
        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/accounts/vless/gw_life/suspend' => Http::response(['success' => true, 'message' => 'Suspended'], 200),
            'https://dev.serverope.tech/api/v1/vpn/accounts/vless/gw_life/renew' => Http::response([
                'success' => true,
                'message' => 'Renewed',
                'data' => ['expired_at' => '2027-02-20', 'quota_gb' => 0, 'ip_limit' => 2],
            ], 200),
            'https://dev.serverope.tech/api/v1/vpn/accounts/vless/gw_life' => Http::response(['success' => true, 'message' => 'Deleted'], 200),
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => Http::response(['success' => true, 'message' => 'Synced'], 200),
        ]);

        $account = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitSg->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vless',
            'username' => 'gw_life',
            'expired_at' => now()->addDays(10),
            'status' => 'active',
        ]);

        $svc = app(VpnService::class);
        $this->assertTrue((bool) $svc->suspendAccount($account, 'admin', $this->admin->id, 'test')['success']);
        $this->assertTrue((bool) $svc->renewAccount($account->fresh(), 30)['success']);
        $this->assertTrue((bool) $svc->deleteAccount($account->fresh())['success']);

        Http::assertNotSent(fn (HttpClientRequest $r) => str_contains($r->url(), 'ini.belajaridn.us.ci'));
        Http::assertSent(fn (HttpClientRequest $r) => str_contains($r->url(), 'dev.serverope.tech/api/v1/vpn/gateway/sync'));
    }

    public function test_non_admin_blocked_from_gateway_endpoints_and_admin_can_configure(): void
    {
        $this->actingAs($this->customer)
            ->postJson(route('admin.vpn-servers.gateway.settings'), [
                'unified_gateway_enabled' => 1,
                'unified_gateway_domain' => 'dev.serverope.tech',
            ])
            ->assertStatus(403);

        $this->actingAs($this->customer)
            ->postJson(route('admin.vpn-servers.gateway.sync'))
            ->assertStatus(403);

        $this->actingAs($this->customer)
            ->getJson(route('admin.vpn-servers.gateway.status'))
            ->assertStatus(403);

        $this->actingAs($this->customer)
            ->postJson(route('admin.vpn-servers.relay-config', $this->exitSg->id), ['gateway_role' => 'exit_node'])
            ->assertStatus(403);

        // Admin can update gateway settings & relay config
        $this->actingAs($this->admin)
            ->postJson(route('admin.vpn-servers.gateway.settings'), [
                'unified_gateway_enabled' => 1,
                'unified_gateway_domain' => 'dev.serverope.tech',
                'primary_gateway_server_id' => $this->gatewayId->id,
                'standby_gateway_server_id' => $this->exitSg->id,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->exitSg->refresh();
        $this->assertSame(VpnServer::GATEWAY_ROLE_STANDBY, $this->exitSg->gateway_role);

        $this->actingAs($this->admin)
            ->postJson(route('admin.vpn-servers.relay-config', $this->exitAu->id), [
                'gateway_role' => 'exit_node',
                'relay_outbound_tag' => 'relay_au_new',
                'relay_protocol' => 'vless',
                'relay_network' => 'grpc',
                'relay_host' => 'aws.dzulfikrialifajri.biz.id',
                'relay_port' => 443,
                'relay_uuid' => 'deadbeef-1111-2222-3333-444444444444',
                'relay_path' => 'vless-grpc',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->exitAu->refresh();
        $this->assertSame('relay_au_new', $this->exitAu->relay_outbound_tag);
        $this->assertTrue($this->exitAu->hasRelayConfig());

        // Anti-self-loop protection: Exit Node relay_host cannot point to Primary Gateway domain (dev.serverope.tech)
        $this->actingAs($this->admin)
            ->postJson(route('admin.vpn-servers.relay-config', $this->exitSg->id), [
                'gateway_role' => 'exit_node',
                'relay_outbound_tag' => 'relay_sg_loop',
                'relay_protocol' => 'vmess',
                'relay_network' => 'ws',
                'relay_host' => 'dev.serverope.tech',
                'relay_port' => 443,
                'relay_uuid' => 'deadbeef-1111-2222-3333-444444444444',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_existing_xray_account_on_primary_gateway_auto_adopts_for_zero_config_move(): void
    {
        $syncPayloads = [];
        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => function (HttpClientRequest $req) use (&$syncPayloads) {
                $syncPayloads[] = $req->data();
                return Http::response([
                    'success' => true,
                    'message' => 'Gateway synced',
                    'data' => ['ok' => true, 'changed' => true, 'outbounds_count' => 2, 'routed_users_count' => 1],
                ], 200);
            },
        ]);

        // Legacy account already living on Oracle Batam ID (gateway_server_id = null)
        $legacyAcc = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->gatewayId->id,
            'gateway_server_id' => null,
            'routed_server_id' => null,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vless',
            'username' => 'dzul_legacy',
            'uuid' => '55555555-6666-7777-8888-999999999999',
            'expired_at' => now()->addDays(25),
            'status' => 'active',
        ]);

        $res = $this->actingAs($this->admin)->postJson(
            route('admin.vpn-accounts.move-server', $legacyAcc->id),
            [
                'target_server_id' => $this->exitSg->id,
                'notify_customer' => 0,
            ]
        );

        $res->assertStatus(200)->assertJson(['success' => true]);

        $legacyAcc->refresh();
        $this->assertSame($this->gatewayId->id, $legacyAcc->gateway_server_id);
        $this->assertSame($this->exitSg->id, $legacyAcc->vpn_server_id);
        $this->assertSame($this->exitSg->id, $legacyAcc->routed_server_id);
        $this->assertSame('dev.serverope.tech', $legacyAcc->server_ip);
        $this->assertSame(['dzul_legacy'], $syncPayloads[0]['routes']['relay_sg1'] ?? []);
    }

    public function test_hybrid_bulk_move_handles_xray_zero_config_ssh_physical_and_protects_relay_account(): void
    {
        config(['services.telegram.bot_token' => 'fake-bot-token']);

        $syncPayloads = [];
        $telegramMessages = [];

        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => function (HttpClientRequest $req) use (&$syncPayloads) {
                $syncPayloads[] = $req->data();
                return Http::response([
                    'success' => true,
                    'message' => 'Gateway synced',
                    'data' => ['ok' => true, 'changed' => true, 'outbounds_count' => 2, 'routed_users_count' => 2],
                ], 200);
            },
            'https://aws.dzulfikrialifajri.biz.id/api/v1/vpn/health' => Http::response([
                'success' => true,
                'data' => ['domain' => 'aws.dzulfikrialifajri.biz.id', 'bridge_ok' => true],
            ], 200),
            'https://aws.dzulfikrialifajri.biz.id/api/v1/vpn/accounts' => Http::response([
                'success' => true,
                'message' => 'SSH Created on AU',
                'data' => [
                    'username' => 'wolfine_ssh',
                    'protocol' => 'ssh',
                    'domain' => 'aws.dzulfikrialifajri.biz.id',
                    'expired_at' => '2027-01-22',
                    'ip_limit' => 2,
                    'formatted_text' => 'SSH wolfine_ssh@aws.dzulfikrialifajri.biz.id',
                ],
            ], 201),
            'https://dev.serverope.tech/api/v1/vpn/accounts/ssh/wolfine_ssh' => Http::response([
                'success' => true,
                'message' => 'Deleted SSH from source',
            ], 200),
            'https://api.telegram.org/*' => function (HttpClientRequest $req) use (&$telegramMessages) {
                $telegramMessages[] = (string) ($req->data()['text'] ?? '');
                return Http::response(['ok' => true, 'result' => ['message_id' => 202]], 200);
            },
        ]);

        // 2 Xray Gateway accounts on Singapore
        $gw1 = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitSg->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vless',
            'username' => 'vless_gw1',
            'uuid' => '22222222-1111-2222-3333-000000000001',
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        $gw2 = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitSg->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vmess',
            'username' => 'vmess_gw2',
            'uuid' => '22222222-1111-2222-3333-000000000002',
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        // 1 SSH account on Batam
        $sshAcc = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->gatewayId->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'ssh',
            'username' => 'wolfine_ssh',
            'password' => 'pass1234',
            'ip_limit' => 2,
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        // 1 Protected Relay infrastructure account on Singapore (UUID matches $this->exitSg->relay_uuid)
        $relayAcc = VpnAccount::create([
            'user_id' => $this->admin->id,
            'vpn_server_id' => $this->exitSg->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'vless',
            'username' => 'relay_gw_sg',
            'uuid' => '11111111-2222-3333-4444-555555555555',
            'expired_at' => now()->addDays(365),
            'status' => 'active',
        ]);

        // Customer blocked (403)
        $this->actingAs($this->customer)
            ->postJson(route('admin.vpn-accounts.bulk-move-server'), [
                'account_ids' => [$gw1->id],
                'target_server_id' => $this->exitAu->id,
            ])
            ->assertStatus(403);

        // Single move on protected relay account must also be blocked
        $this->actingAs($this->admin)
            ->postJson(route('admin.vpn-accounts.move-server', $relayAcc->id), [
                'target_server_id' => $this->exitAu->id,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Admin executes Hybrid Bulk Move with ALL 4 accounts (2 Xray GW + 1 SSH + 1 Protected Relay) -> AWS Australia
        $res = $this->actingAs($this->admin)->postJson(
            route('admin.vpn-accounts.bulk-move-server'),
            [
                'account_ids' => [$gw1->id, $gw2->id, $sshAcc->id, $relayAcc->id],
                'target_server_id' => $this->exitAu->id,
                'delete_from_source' => 1,
                'notify_customer' => 1,
                'reason' => 'Maintenance massal',
            ]
        );

        $res->assertStatus(200)->assertJson(['success' => true]);

        // Both Xray Gateway accounts switched in 1 single /gateway/sync call, preserving dev.serverope.tech & UUIDs
        $this->assertCount(1, $syncPayloads);
        $this->assertSame(['vless_gw1', 'vmess_gw2'], $syncPayloads[0]['routes']['relay_au1'] ?? []);
        $gw1->refresh();
        $gw2->refresh();
        $this->assertSame($this->exitAu->id, $gw1->vpn_server_id);
        $this->assertSame($this->exitAu->id, $gw2->vpn_server_id);
        $this->assertSame('dev.serverope.tech', $gw1->server_ip);
        $this->assertSame('dev.serverope.tech', $gw2->server_ip);

        // SSH account moved physically to AWS Australia with new domain
        $sshAcc->refresh();
        $this->assertSame($this->exitAu->id, $sshAcc->vpn_server_id);
        $this->assertNull($sshAcc->gateway_server_id);
        $this->assertSame('aws.dzulfikrialifajri.biz.id', $sshAcc->server_ip);

        // Protected Relay account was NOT touched!
        $relayAcc->refresh();
        $this->assertSame($this->exitSg->id, $relayAcc->vpn_server_id);
        $this->assertSame('ini.belajaridn.us.ci', $relayAcc->server_ip);

        // Verify notifications: 2 Zero-Config + 1 SSH Config-Changed on Notification Hub & Telegram
        $notifs = $this->customer->notifications()->get();
        $this->assertCount(3, $notifs);
        $sshNotif = $notifs->first(fn ($n) => (int) ($n->data['vpn_account_id'] ?? 0) === $sshAcc->id);
        $this->assertNotNull($sshNotif);
        $this->assertFalse((bool) ($sshNotif->data['zero_config'] ?? true));
        $this->assertStringContainsString('SlowDNS', (string) ($sshNotif->data['message'] ?? ''));

        $this->assertCount(3, $telegramMessages);
        $hasSshTg = collect($telegramMessages)->contains(fn ($t) => str_contains($t, 'wolfine_ssh') && str_contains($t, 'SlowDNS'));
        $hasZeroConfigTg = collect($telegramMessages)->contains(fn ($t) => str_contains($t, 'vless_gw1') && str_contains($t, 'Zero-Config'));
        $this->assertTrue($hasSshTg);
        $this->assertTrue($hasZeroConfigTg);
    }

    public function test_mass_migration_protects_relay_account_and_supports_xray_gateway_only_scope(): void
    {
        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/gateway/sync' => Http::response([
                'success' => true,
                'message' => 'Gateway synced',
                'data' => ['ok' => true, 'changed' => true, 'outbounds_count' => 2, 'routed_users_count' => 1],
            ], 200),
        ]);

        // On Singapore: 1 Xray GW customer + 1 SSH customer + 1 Protected Relay account
        $gwAcc = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'gateway_server_id' => $this->gatewayId->id,
            'routed_server_id' => $this->exitSg->id,
            'server_ip' => 'dev.serverope.tech',
            'protocol' => 'vless',
            'username' => 'sg_gw_user',
            'uuid' => '33333333-1111-2222-3333-000000000001',
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        $sshAcc = VpnAccount::create([
            'user_id' => $this->customer->id,
            'vpn_server_id' => $this->exitSg->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'ssh',
            'username' => 'sg_ssh_user',
            'password' => 'pass1234',
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        $relayAcc = VpnAccount::create([
            'user_id' => $this->admin->id,
            'vpn_server_id' => $this->exitSg->id,
            'server_ip' => 'ini.belajaridn.us.ci',
            'protocol' => 'vless',
            'username' => 'relay_gw_sg',
            'uuid' => '11111111-2222-3333-4444-555555555555',
            'expired_at' => now()->addDays(365),
            'status' => 'active',
        ]);

        // Mass migrate with migration_scope=xray_gateway_only: only gwAcc moves; sshAcc & relayAcc stay untouched!
        $res = $this->actingAs($this->admin)->postJson(
            route('admin.vpn-servers.migrate-accounts', $this->exitSg->id),
            [
                'target_server_id' => $this->exitAu->id,
                'migration_scope' => 'xray_gateway_only',
                'notify_customers' => 1,
            ]
        );

        $res->assertStatus(200)->assertJson(['success' => true]);

        $gwAcc->refresh();
        $sshAcc->refresh();
        $relayAcc->refresh();

        $this->assertSame($this->exitAu->id, $gwAcc->vpn_server_id);
        $this->assertSame($this->exitSg->id, $sshAcc->vpn_server_id);
        $this->assertSame($this->exitSg->id, $relayAcc->vpn_server_id);
    }
}
