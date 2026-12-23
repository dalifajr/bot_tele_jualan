<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerVpnDeviceEvidenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private User $otherCustomer;
    private VpnServer $server;
    private VpnAccount $suspendedAccount;
    private VpnAccount $activeAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::forceCreate([
            'username' => 'admin_ev',
            'full_name' => 'Admin Store',
            'email' => 'admin_ev@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'telegram_id' => '900100200',
            'is_suspended' => false,
        ]);

        $this->owner = User::forceCreate([
            'username' => 'ganjar_owner',
            'full_name' => 'Ganjar Owner',
            'email' => 'ganjar_owner@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'telegram_id' => '700100200',
            'is_suspended' => false,
        ]);

        $this->otherCustomer = User::forceCreate([
            'username' => 'other_cust',
            'full_name' => 'Other Customer',
            'email' => 'other_cust@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'telegram_id' => '700100201',
            'is_suspended' => false,
        ]);

        $this->server = VpnServer::create([
            'name' => 'Oracle Batam ID',
            'code' => 'batam-ev',
            'region' => 'ID',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://dev.serverope.tech',
            'api_token' => 'vpnx_secret_token_ev',
            'hmac_secret' => 'hmac_secret_key_ev_123456',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->suspendedAccount = VpnAccount::create([
            'user_id' => $this->owner->id,
            'vpn_server_id' => $this->server->id,
            'protocol' => 'vless',
            'username' => 'ganjar23',
            'status' => 'suspended',
            'suspended_by_role' => 'system',
            'suspended_reason' => 'Pelanggaran batas multi-login (3 IP terdeteksi, batas maksimal 2 IP)',
            'suspended_at' => now()->subHours(2),
            'quota_gb' => 0,
            'ip_limit' => 2,
            'expired_at' => now()->addDays(28),
        ]);

        $this->activeAccount = VpnAccount::create([
            'user_id' => $this->owner->id,
            'vpn_server_id' => $this->server->id,
            'protocol' => 'vmess',
            'username' => 'ganjar_active',
            'status' => 'active',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'expired_at' => now()->addDays(28),
        ]);
    }

    public function test_suspended_customer_sees_login_evidence_button_and_can_fetch_parsed_violation_evidence(): void
    {
        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/accounts/vless/ganjar23/devices*' => Http::response([
                'success' => true,
                'message' => 'Device activity log retrieved successfully.',
                'data' => [
                    'protocol' => 'vless',
                    'username' => 'ganjar23',
                    'window_minutes' => 1440,
                    'ip_limit' => 2,
                    'active_device_count' => 0,
                    'recent_device_count' => 3,
                    'current_strikes' => 0,
                    'required_strikes' => 4,
                    'loopback_only' => false,
                    'devices' => [
                        [
                            'ip' => '114.122.10.5',
                            'source' => 'xray',
                            'is_online' => false,
                            'hits' => 18,
                            'first_seen' => '2026-12-21 07:40:00',
                            'last_seen' => '2026-12-21 07:45:10',
                        ],
                        [
                            'ip' => '182.253.44.12',
                            'source' => 'xray',
                            'is_online' => false,
                            'hits' => 12,
                            'first_seen' => '2026-12-21 07:41:00',
                            'last_seen' => '2026-12-21 07:45:11',
                        ],
                    ],
                    'violations' => [
                        '2026-12-21 07:45:12 | vless | ganjar23 | ip=3/2 | strikes=4 | overlap=42s | 114.122.10.5(18), 182.253.44.12(12), 36.80.19.7(9)',
                        '2026-12-21 07:44:10 | vless | ganjar23 | ip=3/2 | strikes=3 | 114.122.10.5(14), 182.253.44.12(9), 36.80.19.7(7)',
                    ],
                ],
            ], 200),
        ]);

        // 1. /my-vpn renders Bukti Login buttons for suspended account (desktop + mobile) and modal shell
        $page = $this->actingAs($this->owner)->get(route('vpn.my-accounts'));
        $page->assertOk();
        $page->assertSee('Bukti Login');
        $page->assertSee('Lihat Bukti Login &amp; IP', false);
        $page->assertSee('myVpnDeviceLogModal');
        $page->assertSee(route('vpn.devices', $this->suspendedAccount->id), false);

        // 2. Customer can fetch device & violation evidence JSON even while system-suspended
        $res = $this->actingAs($this->owner)
            ->getJson(route('vpn.devices', $this->suspendedAccount->id));

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'live_unavailable' => false,
                'account' => [
                    'id' => $this->suspendedAccount->id,
                    'username' => 'ganjar23',
                    'protocol' => 'VLESS',
                    'ip_limit' => 2,
                    'is_admin_suspended' => true,
                    'is_system_suspended' => true,
                ],
                'data' => [
                    'window_minutes' => 1440,
                    'recent_device_count' => 3,
                ],
            ]);

        $parsed = $res->json('data.parsed_violations.0');
        $this->assertTrue((bool) ($parsed['is_structured'] ?? false));
        $this->assertSame('2026-12-21 07:45:12', $parsed['timestamp']);
        $this->assertSame(3, $parsed['detected_ip_count']);
        $this->assertSame(2, $parsed['ip_limit']);
        $this->assertSame(4, $parsed['strikes']);
        $this->assertSame(42, $parsed['overlap_seconds']);
        $this->assertCount(3, $parsed['ips']);
        $this->assertSame('114.122.10.5', $parsed['ips'][0]['ip']);

        // Legacy format without overlap=XXs remains cleanly parsed with overlap_seconds=null
        $legacyParsed = $res->json('data.parsed_violations.1');
        $this->assertNull($legacyParsed['overlap_seconds']);
        $this->assertCount(3, $legacyParsed['ips']);
        $this->assertSame(18, $parsed['ips'][0]['hits']);
    }

    public function test_suspended_customer_still_cannot_access_config_or_self_unsuspend(): void
    {
        $this->actingAs($this->owner)
            ->getJson(route('vpn.config', $this->suspendedAccount->id))
            ->assertStatus(403);

        $this->actingAs($this->owner)
            ->postJson(route('vpn.unsuspend', $this->suspendedAccount->id))
            ->assertStatus(403);
    }

    public function test_other_customer_cannot_view_someone_elses_vpn_device_logs(): void
    {
        Http::fake();

        $this->actingAs($this->otherCustomer)
            ->getJson(route('vpn.devices', $this->suspendedAccount->id))
            ->assertStatus(404);

        Http::assertNothingSent();
    }

    public function test_device_evidence_returns_graceful_fallback_when_vpn_server_unreachable(): void
    {
        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/accounts/vless/ganjar23/devices*' => Http::response([
                'success' => false,
                'message' => 'Server unavailable',
            ], 503),
        ]);

        $res = $this->actingAs($this->owner)
            ->getJson(route('vpn.devices', $this->suspendedAccount->id));

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'live_unavailable' => true,
                'account' => [
                    'username' => 'ganjar23',
                    'is_admin_suspended' => true,
                    'suspended_reason' => 'Pelanggaran batas multi-login (3 IP terdeteksi, batas maksimal 2 IP)',
                ],
                'data' => [
                    'devices' => [],
                    'parsed_violations' => [],
                ],
            ]);
    }
}
