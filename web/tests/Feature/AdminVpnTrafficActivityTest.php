<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Support\VpnTrafficClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminVpnTrafficActivityTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::forceCreate([
            'full_name' => 'Admin Store',
            'username' => 'admin_monitor',
            'email' => 'admin_monitor@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_suspended' => false,
        ]);
    }

    private function makeCustomer(string $username = 'budi_cust', string $fullName = 'Budi Santoso'): User
    {
        return User::forceCreate([
            'full_name' => $fullName,
            'username' => $username,
            'email' => $username . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);
    }

    private function makeApiServer(string $code, string $name, string $baseUrl): VpnServer
    {
        return VpnServer::create([
            'name' => $name,
            'code' => $code,
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => $baseUrl,
            'api_token' => 'test_token_' . $code,
            'hmac_secret' => 'test_hmac_secret_' . $code,
            'verify_ssl' => false,
            'timeout_seconds' => 10,
            'is_active' => true,
            'is_default' => $code === 'sg1',
        ]);
    }

    public function test_classifier_identifies_indonesian_and_global_apps_and_blocked_routes(): void
    {
        $yt = VpnTrafficClassifier::classify('rr3---sn-2uuxa3vh-jb3e.googlevideo.com', 443, 'direct', false);
        $this->assertSame('youtube', $yt['app_key']);
        $this->assertSame('YouTube', $yt['app_name']);
        $this->assertSame('streaming', $yt['category_key']);

        $tt = VpnTrafficClassifier::classify('v16m-default.tiktokcdn-us.com', 443, 'direct', false);
        $this->assertSame('tiktok', $tt['app_key']);
        $this->assertSame('TikTok', $tt['app_name']);

        $wa = VpnTrafficClassifier::classify('g.whatsapp.net', 443, 'direct', false);
        $this->assertSame('whatsapp', $wa['app_key']);
        $this->assertSame('social', $wa['category_key']);

        $ml = VpnTrafficClassifier::classify('mlbb-api.moonton.com', 443, 'direct', false);
        $this->assertSame('mobile_legends', $ml['app_key']);
        $this->assertSame('gaming', $ml['category_key']);

        $shopee = VpnTrafficClassifier::classify('mall.shopee.co.id', 443, 'direct', false);
        $this->assertSame('shopee', $shopee['app_key']);
        $this->assertSame('commerce', $shopee['category_key']);

        $blocked = VpnTrafficClassifier::classify('ads.doubleclick.net', 443, 'blocked', false);
        $this->assertSame('blocked', $blocked['category_key']);
        $this->assertTrue($blocked['is_blocked']);

        $web = VpnTrafficClassifier::classify('sub.kompas.co.id', 443, 'direct', false);
        $this->assertSame('web', $web['category_key']);
        $this->assertSame('kompas.co.id', $web['app_name']);
    }

    public function test_admin_vpn_page_supports_activity_tab_without_blocking_external_http(): void
    {
        Http::fake();
        $admin = $this->makeAdmin();
        $this->makeApiServer('sg1', 'SG PanelXray 1', 'https://sg1.vpn.test');

        $res = $this->actingAs($admin)->get(route('admin.vpn-accounts.index', ['tab' => 'activity']));
        $res->assertStatus(200);
        $res->assertSee('id="tab-vpn-activity-btn"', false);
        $res->assertSee('id="pane-vpn-activity"', false);
        $res->assertSee('Aktivitas Traffic');

        // Instant Blade Shell: initial HTML render MUST NOT perform blocking VPS HTTP requests
        Http::assertNothingSent();
    }

    public function test_non_admin_cannot_access_live_traffic_activity_endpoint(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($customer)
            ->getJson(route('admin.vpn-accounts.activity'))
            ->assertStatus(403);
    }

    public function test_activity_endpoint_aggregates_enriches_filters_and_handles_outdated_servers_gracefully(): void
    {
        Cache::flush();

        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer('ganjar_web', 'Ganjar Customer');

        $srvNew = $this->makeApiServer('sg1', 'SG Baru', 'https://sg1.vpn.test');
        $srvOld = $this->makeApiServer('id2', 'ID Belum Update', 'https://id2.vpn.test');

        VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $srvNew->id,
            'protocol' => 'vless',
            'username' => 'ganjar23',
            'status' => 'active',
            'expired_at' => now()->addDays(20),
        ]);

        $nowTs = time();

        Http::fake([
            'https://sg1.vpn.test/api/v1/vpn/activity*' => Http::response([
                'success' => true,
                'message' => 'Live traffic activity retrieved successfully.',
                'data' => [
                    'window_minutes' => 15,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                    'server_now_ts' => $nowTs,
                    'sniffing_enabled' => false,
                    'log_exists' => true,
                    'log_size_bytes' => 102400,
                    'include_noise' => false,
                    'summary' => [
                        'active_users_count' => 1,
                        'total_connections' => 15,
                        'blocked_connections' => 2,
                        'unique_destinations' => 3,
                        'filtered_noise_count' => 18,
                    ],
                    'users' => [
                        [
                            'username' => 'ganjar23',
                            'client_ips' => ['103.22.10.5'],
                            'total_hits' => 15,
                            'blocked_hits' => 2,
                            'unique_destinations' => 3,
                            'last_seen' => now()->format('Y-m-d H:i:s'),
                            'last_seen_ts' => $nowTs - 15,
                            'destinations' => [
                                [
                                    'host' => 'rr3---sn-2uuxa3vh.googlevideo.com',
                                    'is_ip' => false,
                                    'port' => 443,
                                    'network' => 'tcp',
                                    'route' => 'direct',
                                    'hits' => 10,
                                    'last_seen' => now()->format('Y-m-d H:i:s'),
                                    'last_seen_ts' => $nowTs - 15,
                                    'is_noise' => false,
                                ],
                                [
                                    'host' => 'g.whatsapp.net',
                                    'is_ip' => false,
                                    'port' => 443,
                                    'network' => 'tcp',
                                    'route' => 'direct',
                                    'hits' => 3,
                                    'last_seen' => now()->format('Y-m-d H:i:s'),
                                    'last_seen_ts' => $nowTs - 30,
                                    'is_noise' => false,
                                ],
                                [
                                    'host' => 'ads.doubleclick.net',
                                    'is_ip' => false,
                                    'port' => 443,
                                    'network' => 'tcp',
                                    'route' => 'blocked',
                                    'hits' => 2,
                                    'last_seen' => now()->format('Y-m-d H:i:s'),
                                    'last_seen_ts' => $nowTs - 40,
                                    'is_noise' => false,
                                ],
                            ],
                        ],
                    ],
                    'recent' => [
                        [
                            'time' => now()->format('Y-m-d H:i:s'),
                            'timestamp' => $nowTs - 15,
                            'username' => 'ganjar23',
                            'client_ip' => '103.22.10.5',
                            'host' => 'rr3---sn-2uuxa3vh.googlevideo.com',
                            'is_ip' => false,
                            'port' => 443,
                            'network' => 'tcp',
                            'route' => 'direct',
                            'hits' => 4,
                            'is_noise' => false,
                        ],
                        [
                            'time' => now()->format('Y-m-d H:i:s'),
                            'timestamp' => $nowTs - 30,
                            'username' => 'ganjar23',
                            'client_ip' => '103.22.10.5',
                            'host' => 'g.whatsapp.net',
                            'is_ip' => false,
                            'port' => 443,
                            'network' => 'tcp',
                            'route' => 'direct',
                            'hits' => 1,
                            'is_noise' => false,
                        ],
                    ],
                ],
            ], 200),
            'https://id2.vpn.test/api/v1/vpn/activity*' => Http::response([
                'message' => 'Not Found',
            ], 404),
        ]);

        // 1. Default unfiltered aggregation across both servers
        $resp = $this->actingAs($admin)
            ->getJson(route('admin.vpn-accounts.activity', ['window_minutes' => 15, 'force' => 1]));

        $resp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.active_users_count', 1)
            ->assertJsonPath('data.summary.live_users_count', 1)
            ->assertJsonPath('data.summary.total_connections', 15)
            ->assertJsonPath('data.summary.blocked_connections', 2)
            ->assertJsonPath('data.summary.filtered_noise_count', 18)
            ->assertJsonPath('data.summary.servers_queried', 2)
            ->assertJsonPath('data.summary.servers_ok', 1)
            ->assertJsonPath('data.summary.top_app_name', 'YouTube')
            ->assertJsonPath('data.users.0.username', 'ganjar23')
            ->assertJsonPath('data.users.0.owner_name', 'Ganjar Customer')
            ->assertJsonPath('data.users.0.protocol', 'vless')
            ->assertJsonPath('data.recent.0.app_name', 'YouTube');

        // Verify both warnings surfaced gracefully: sniffing_disabled on sg1 + unsupported_version (404) on id2
        $warningTypes = collect($resp->json('data.server_warnings'))->pluck('type')->all();
        $this->assertContains('sniffing_disabled', $warningTypes);
        $this->assertContains('unsupported_version', $warningTypes);

        // 2. Category filter: social -> only WhatsApp remains
        $socialResp = $this->actingAs($admin)
            ->getJson(route('admin.vpn-accounts.activity', ['category' => 'social']));

        $socialResp->assertStatus(200)
            ->assertJsonPath('data.summary.total_connections', 3)
            ->assertJsonCount(1, 'data.recent')
            ->assertJsonPath('data.recent.0.app_key', 'whatsapp');

        // 3. App chip filter: youtube -> top_apps still shows WhatsApp/YouTube while stream is filtered to YouTube
        $appResp = $this->actingAs($admin)
            ->getJson(route('admin.vpn-accounts.activity', ['app' => 'youtube']));

        $appResp->assertStatus(200)
            ->assertJsonPath('data.summary.total_connections', 10)
            ->assertJsonCount(1, 'data.recent')
            ->assertJsonPath('data.recent.0.app_key', 'youtube');
        $this->assertGreaterThanOrEqual(2, count($appResp->json('data.top_apps')));
    }

    public function test_admin_can_remotely_enable_xray_sniffing_on_panelxray_server(): void
    {
        $admin = $this->makeAdmin();
        $srv = $this->makeApiServer('sg1', 'SG PanelXray 1', 'https://sg1.vpn.test');

        Http::fake([
            'https://sg1.vpn.test/api/v1/vpn/activity/enable-sniffing' => Http::response([
                'success' => true,
                'message' => 'Xray routeOnly sniffing (http/tls/quic) diaktifkan pada 8 inbound & Xray di-restart.',
                'data' => ['ok' => true, 'changed' => 8, 'sniffing_enabled' => true],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.vpn-accounts.activity.enable-sniffing'), ['server_id' => $srv->id])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sniffing_enabled', true);
    }
}
