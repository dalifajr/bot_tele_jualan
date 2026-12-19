<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeferredHeavyPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role = 'customer'): User
    {
        $user = new User([
            'username' => $username,
            'full_name' => ucfirst($username),
            'email' => $username . '@example.test',
            'password' => Hash::make('StrongPass123!'),
            'has_custom_password' => true,
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function makeApiVpnServer(string $code = 'sg-deferred-1'): VpnServer
    {
        return VpnServer::create([
            'name' => 'Singapore Deferred Test',
            'code' => $code,
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'host' => 'sg.example.test',
            'ip_address' => '198.51.100.77',
            'api_base_url' => 'https://sg.example.test:8443',
            'api_token' => 'test-api-token-123456',
            'is_active' => true,
            'is_default' => true,
            'supported_protocols' => ['vmess', 'vless', 'trojan', 'ssh'],
        ]);
    }

    public function test_admin_vpn_page_renders_instantly_without_external_http_calls_and_live_sync_hydrates_traffic(): void
    {
        $admin = $this->makeUser('def_vpn_admin', 'admin');
        $customer = $this->makeUser('def_vpn_cust', 'customer');
        $server = $this->makeApiVpnServer('sg-def-admin');

        $account = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $server->id,
            'username' => 'alice_vpn',
            'protocol' => 'vmess',
            'status' => 'active',
            'server_ip' => '198.51.100.77',
            'domain' => 'sg.example.test',
            'quota_gb' => 50,
            'ip_limit' => 2,
            'traffic_uplink' => 1048576,
            'traffic_downlink' => 2097152,
            'expired_at' => now()->addDays(15),
        ]);

        Cache::forget('admin_vpn_auto_sync_cooldown');
        Http::fake([
            '*' => Http::response(['status' => 'ok', 'data' => []], 200),
        ]);

        // 1. Initial GET MUST NOT make any blocking HTTP request to VPN VPS APIs
        $this->actingAs($admin)
            ->get(route('admin.vpn-accounts.index'))
            ->assertOk()
            ->assertSee('id="adminVpnLiveSyncPill"', false)
            ->assertSee('vpn-live-spinner', false)
            ->assertSee('alice_vpn');

        Http::assertNothingSent();

        // 2. Non-admin cannot invoke admin live-sync
        $this->actingAs($customer)
            ->postJson(route('admin.vpn-accounts.live-sync'))
            ->assertStatus(403);

        // 3. Deferred POST /admin/vpn-accounts/live-sync runs background sync and returns traffic patches
        $syncRes = $this->actingAs($admin)
            ->postJson(route('admin.vpn-accounts.live-sync'), [
                'account_ids' => [$account->id],
                'traffic_range' => 'all',
            ]);

        $syncRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('from_cache', false)
            ->assertJsonStructure([
                'success',
                'from_cache',
                'synced_at',
                'stats' => ['total', 'active', 'suspended', 'failed'],
                'traffic_summary' => ['total_bytes_fmt', 'total_uplink_fmt', 'total_downlink_fmt'],
                'per_account' => [(string) $account->id => ['uplink_fmt', 'downlink_fmt']],
            ]);

        // 4. Immediate second call without force hits cooldown cache cleanly
        $cachedRes = $this->actingAs($admin)
            ->postJson(route('admin.vpn-accounts.live-sync'), [
                'account_ids' => [$account->id],
                'traffic_range' => 'all',
            ]);

        $cachedRes->assertOk()->assertJsonPath('from_cache', true);
    }

    public function test_customer_vpn_page_renders_instantly_without_external_http_calls_and_live_sync_is_isolated(): void
    {
        $custA = $this->makeUser('def_c_a', 'customer');
        $custB = $this->makeUser('def_c_b', 'customer');
        $server = $this->makeApiVpnServer('sg-def-cust');

        $accA = VpnAccount::create([
            'user_id' => $custA->id,
            'vpn_server_id' => $server->id,
            'username' => 'user_a_vpn',
            'protocol' => 'vless',
            'status' => 'active',
            'server_ip' => '198.51.100.77',
            'domain' => 'sg.example.test',
            'expired_at' => now()->addDays(10),
        ]);

        $accB = VpnAccount::create([
            'user_id' => $custB->id,
            'vpn_server_id' => $server->id,
            'username' => 'user_b_vpn',
            'protocol' => 'vless',
            'status' => 'active',
            'server_ip' => '198.51.100.77',
            'domain' => 'sg.example.test',
            'expired_at' => now()->addDays(10),
        ]);

        Cache::forget("vpn_customer_traffic_cooldown_{$custA->id}");
        Http::fake([
            '*' => Http::response(['status' => 'ok', 'data' => []], 200),
        ]);

        // Initial GET renders instantly with zero VPS HTTP requests
        $this->actingAs($custA)
            ->get(route('vpn.my-accounts'))
            ->assertOk()
            ->assertSee('id="myVpnLiveSyncPill"', false)
            ->assertSee('my-vpn-live-spinner', false)
            ->assertSee('user_a_vpn');

        Http::assertNothingSent();

        // Live sync isolates customer A from customer B's account IDs
        $res = $this->actingAs($custA)
            ->postJson(route('vpn.live-sync'), [
                'account_ids' => [$accA->id, $accB->id],
                'traffic_range' => 'all',
            ]);

        $res->assertOk()
            ->assertJsonPath('success', true);

        $perAccount = $res->json('per_account', []);
        $this->assertArrayHasKey((string) $accA->id, $perAccount);
        $this->assertArrayNotHasKey((string) $accB->id, $perAccount);
    }

    public function test_remote_control_page_renders_instantly_without_blocking_relay_http_calls(): void
    {
        $admin = $this->makeUser('def_rc_admin', 'admin');

        Http::fake([
            '*' => Http::response(['devices' => []], 200),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.remote-control.index'))
            ->assertOk()
            ->assertSee('id="rcServiceBannerBody"', false)
            ->assertSee('m3-inline-spinner', false);

        Http::assertNothingSent();
    }

    public function test_system_health_defers_heavy_probes_on_initial_get_and_hydrates_via_async_endpoint(): void
    {
        $admin = $this->makeUser('def_sys_admin', 'admin');
        $customer = $this->makeUser('def_sys_cust', 'customer');

        Cache::forget('sys_health:heavy_snapshot');

        $this->actingAs($admin)
            ->get(route('admin.system.health'))
            ->assertOk()
            ->assertViewHas('heavyDeferred', true)
            ->assertSee('id="sysHealthHydratePill"', false)
            ->assertSee('m3-inline-spinner', false)
            ->assertSee('sys-pane-ringkasan', false)
            ->assertSee('sys-pane-layanan', false);

        $this->actingAs($customer)
            ->getJson(route('admin.system.health.hydrate'))
            ->assertStatus(403);

        $hydrate = $this->actingAs($admin)
            ->getJson(route('admin.system.health.hydrate'));

        $hydrate->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('ok', true);

        $html = (string) $hydrate->json('html');
        $this->assertStringContainsString('data-m3-island="sys-health-overview"', $html);
        $this->assertStringContainsString('data-m3-island="sys-health-services"', $html);
    }

    public function test_financial_reports_renders_instant_shell_and_hydrates_pnl_asynchronously(): void
    {
        $admin = $this->makeUser('def_fin_admin', 'admin');
        $customer = $this->makeUser('def_fin_cust', 'customer');

        // Default GET renders fast deferred shell with spinner loader
        $this->actingAs($admin)
            ->get(route('admin.finance.reports'))
            ->assertOk()
            ->assertViewHas('deferred', true)
            ->assertSee('id="financeHydratePill"', false)
            ->assertSee('m3-deferred-card-loader', false);

        // Non-admin blocked
        $this->actingAs($customer)
            ->getJson(route('admin.finance.reports.hydrate'))
            ->assertStatus(403);

        // Hydrate returns rendered P&L content HTML & period metadata
        $res = $this->actingAs($admin)
            ->getJson(route('admin.finance.reports.hydrate', ['preset' => '30d', 'tab' => 'pnl']));

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('active_tab', 'pnl')
            ->assertJsonPath('preset', '30d');

        $this->assertStringContainsString('Laporan Laba Rugi Operasional (P&amp;L)', (string) $res->json('html'));

        // Sync fallback (?sync=1) still renders inline without deferral
        $this->actingAs($admin)
            ->get(route('admin.finance.reports', ['sync' => 1]))
            ->assertOk()
            ->assertViewHas('deferred', false)
            ->assertSee('Laporan Laba Rugi Operasional (P&amp;L)', false);
    }
}
