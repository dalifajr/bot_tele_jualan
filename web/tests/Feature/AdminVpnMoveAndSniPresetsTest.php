<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Models\VpnSniPreset;
use App\Notifications\VpnServerMovedNotification;
use App\Support\VpnSniPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminVpnMoveAndSniPresetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        VpnSniPresets::forgetCache();
        config(['services.telegram.bot_token' => 'test_bot_token_123']);
    }

    private function makeUser(string $role, string $username, ?string $telegramId = null): User
    {
        return User::forceCreate([
            'full_name' => ucfirst($username),
            'username' => $username,
            'email' => $username . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'telegram_id' => $telegramId,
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
            'api_token' => 'tok_' . $code,
            'hmac_secret' => 'sec_' . $code,
            'verify_ssl' => false,
            'timeout_seconds' => 10,
            'is_active' => true,
            'is_default' => $code === 'sg1',
        ]);
    }

    public function test_admin_can_move_single_vpn_account_and_notify_customer_on_hub_and_telegram(): void
    {
        $admin = $this->makeUser('admin', 'admin_mover');
        $customer = $this->makeUser('customer', 'cust_moved', '778899001');

        $src = $this->makeApiServer('sg1', 'Singapore Linode', 'https://sg1.vpn.test');
        $dst = $this->makeApiServer('id1', 'Oracle Batam ID', 'https://id1.vpn.test');

        $account = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $src->id,
            'server_ip' => 'sg1.vpn.test',
            'protocol' => 'vless',
            'username' => 'mangbawong',
            'uuid' => '11111111-2222-3333-4444-555555555555',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'active',
            'expired_at' => now()->addDays(15),
            'config_payload' => ['sni_mode' => '4', 'domain' => 'sg1.vpn.test'],
        ]);

        Http::fake([
            'https://id1.vpn.test/api/v1/vpn/health' => Http::response([
                'success' => true,
                'data' => ['bridge_ok' => true, 'domain' => 'dev.serverope.tech'],
            ], 200),
            'https://id1.vpn.test/api/v1/vpn/accounts' => Http::response([
                'success' => true,
                'data' => [
                    'username' => 'mangbawong',
                    'protocol' => 'vless',
                    'domain' => 'dev.serverope.tech',
                    'uuid' => '11111111-2222-3333-4444-555555555555',
                    'formatted_text' => 'vless://11111111-2222-3333-4444-555555555555@dev.serverope.tech:443',
                ],
            ], 201),
            'https://sg1.vpn.test/api/v1/vpn/accounts/vless/mangbawong' => Http::response([
                'success' => true,
                'data' => ['deleted' => true],
            ], 200),
            'https://api.telegram.org/bot*/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $res = $this->actingAs($admin)->post(route('admin.vpn-accounts.move-server', $account->id), [
            'target_server_id' => $dst->id,
            'delete_from_source' => 1,
            'notify_customer' => 1,
            'reason' => 'Optimasi jalur Indonesia',
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $fresh = $account->fresh();
        $this->assertSame($dst->id, $fresh->vpn_server_id);
        $this->assertSame($src->id, $fresh->origin_server_id);
        $this->assertSame('dev.serverope.tech', $fresh->server_ip);
        $this->assertSame('4', $fresh->config_payload['sni_mode'] ?? null);

        // 1. Customer received Notification Hub database notification
        $notif = $customer->notifications()->latest()->first();
        $this->assertNotNull($notif);
        $this->assertSame(VpnServerMovedNotification::class, $notif->type);
        $this->assertSame('vpn_server_moved', $notif->data['type']);
        $this->assertStringContainsString('Oracle Batam ID', $notif->data['message']);
        $this->assertStringContainsString('dev.serverope.tech', $notif->data['message']);

        // 2. Customer received Telegram message with new server/domain info
        Http::assertSent(function ($req) {
            return str_contains($req->url(), 'api.telegram.org/bottest_bot_token_123/sendMessage')
                && (string) ($req['chat_id'] ?? '') === '778899001'
                && str_contains((string) ($req['text'] ?? ''), 'Oracle Batam ID')
                && str_contains((string) ($req['text'] ?? ''), 'dev.serverope.tech');
        });
    }

    public function test_mass_migration_notifies_customers_on_both_notification_hub_and_telegram(): void
    {
        $admin = $this->makeUser('admin', 'admin_mig');
        $customer = $this->makeUser('customer', 'cust_mig', '665544332');

        $src = $this->makeApiServer('sg1', 'SG Lama', 'https://sg1.vpn.test');
        $dst = $this->makeApiServer('id2', 'ID Baru', 'https://id2.vpn.test');

        $account = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $src->id,
            'server_ip' => 'sg1.vpn.test',
            'protocol' => 'vmess',
            'username' => 'user_mig01',
            'uuid' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
            'status' => 'active',
            'expired_at' => now()->addDays(20),
        ]);

        Http::fake([
            'https://id2.vpn.test/api/v1/vpn/health' => Http::response(['success' => true, 'data' => ['bridge_ok' => true]], 200),
            'https://id2.vpn.test/api/v1/vpn/accounts' => Http::response([
                'success' => true,
                'data' => [
                    'username' => 'user_mig01',
                    'protocol' => 'vmess',
                    'domain' => 'id2.vpn.test',
                    'uuid' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
                    'formatted_text' => 'vmess://new-config',
                ],
            ], 201),
            'https://api.telegram.org/bot*/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $res = $this->actingAs($admin)->post(route('admin.vpn-servers.migrate-accounts', $src->id), [
            'target_server_id' => $dst->id,
            'switch_dns' => 0,
            'notify_customers' => 1,
        ]);

        $res->assertRedirect();
        $this->assertSame($dst->id, $account->fresh()->vpn_server_id);

        // Both Notification Hub and Telegram fired for mass migration
        $notif = $customer->notifications()->latest()->first();
        $this->assertNotNull($notif);
        $this->assertSame('vpn_server_moved', $notif->data['type']);
        $this->assertTrue((bool) $notif->data['is_mass_migration']);

        Http::assertSent(function ($req) {
            return str_contains($req->url(), 'api.telegram.org/bottest_bot_token_123/sendMessage')
                && (string) ($req['chat_id'] ?? '') === '665544332'
                && str_contains((string) ($req['text'] ?? ''), 'ID Baru');
        });
    }

    public function test_admin_can_crud_sni_templates_and_system_default_is_protected(): void
    {
        $admin = $this->makeUser('admin', 'admin_sni');

        // Tab renders cleanly
        $this->actingAs($admin)
            ->get(route('admin.vpn-accounts.index', ['tab' => 'sni-templates']))
            ->assertStatus(200)
            ->assertSee('id="pane-vpn-sni-templates"', false)
            ->assertSee('Template SNI')
            ->assertSee('support.zoom.us');

        // 1. Create custom SNI preset (with messy URL protocol to verify sanitization)
        $this->actingAs($admin)
            ->post(route('admin.vpn-accounts.sni-presets.store'), [
                'name' => 'Vidio Edu',
                'tag' => 'Vidio',
                'type' => 'wildcard',
                'host' => 'https://quiz.vidio.com/path',
                'description' => 'Bug paket edukasi',
                'sort_order' => 80,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.vpn-accounts.index', ['tab' => 'sni-templates']));

        $created = VpnSniPreset::where('host', 'quiz.vidio.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('wildcard', $created->type);
        $this->assertArrayHasKey($created->key, VpnSniPresets::all());
        $this->assertSame('quiz.vidio.com', VpnSniPresets::jsMap()[$created->key]['host']);

        // 2. Edit custom SNI preset
        $this->actingAs($admin)
            ->put(route('admin.vpn-accounts.sni-presets.update', $created->id), [
                'name' => 'Vidio Pro',
                'tag' => 'VidioPro',
                'type' => 'sni_only',
                'host' => 'live.vidio.com',
                'sort_order' => 85,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.vpn-accounts.index', ['tab' => 'sni-templates']));

        $created->refresh();
        $this->assertSame('sni_only', $created->type);
        $this->assertSame('live.vidio.com', $created->host);
        $this->assertSame('sni_only', VpnSniPresets::jsMap()[$created->key]['type']);

        // 3. Toggle inactive -> hidden from public VpnSniPresets::all(), still visible in all(true)
        $this->actingAs($admin)
            ->post(route('admin.vpn-accounts.sni-presets.toggle', $created->id))
            ->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);
        $this->assertArrayNotHasKey($created->key, VpnSniPresets::all(false));
        $this->assertArrayHasKey($created->key, VpnSniPresets::all(true));

        // 4. Delete custom preset
        $this->actingAs($admin)
            ->delete(route('admin.vpn-accounts.sni-presets.destroy', $created->id))
            ->assertRedirect();
        $this->assertNull(VpnSniPreset::find($created->id));

        // 5. System preset '3' cannot be deleted or disabled
        $sysDefault = VpnSniPreset::where('key', '3')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.vpn-accounts.sni-presets.destroy', $sysDefault->id))
            ->assertSessionHas('error');
        $this->assertNotNull(VpnSniPreset::find($sysDefault->id));

        $this->actingAs($admin)
            ->post(route('admin.vpn-accounts.sni-presets.toggle', $sysDefault->id))
            ->assertSessionHas('error');
        $this->assertTrue($sysDefault->fresh()->is_active);
    }

    public function test_non_admin_cannot_access_move_server_or_sni_template_endpoints(): void
    {
        $customer = $this->makeUser('customer', 'cust_no_admin');
        $seller = $this->makeUser('seller', 'seller_no_admin');
        $srv = $this->makeApiServer('sg1', 'SG1', 'https://sg1.vpn.test');
        $acc = VpnAccount::create([
            'user_id' => $customer->id,
            'vpn_server_id' => $srv->id,
            'protocol' => 'vless',
            'username' => 'acc_guard',
            'status' => 'active',
            'expired_at' => now()->addDays(10),
        ]);
        $preset = VpnSniPreset::where('key', '1')->firstOrFail();

        foreach ([$customer, $seller] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->postJson(route('admin.vpn-accounts.move-server', $acc->id), ['target_server_id' => $srv->id])
                ->assertStatus(403);
            $this->actingAs($nonAdmin)
                ->postJson(route('admin.vpn-accounts.sni-presets.store'), ['name' => 'Hack', 'type' => 'wildcard', 'host' => 'evil.test'])
                ->assertStatus(403);
            $this->actingAs($nonAdmin)
                ->putJson(route('admin.vpn-accounts.sni-presets.update', $preset->id), ['name' => 'Hack', 'type' => 'wildcard', 'host' => 'evil.test'])
                ->assertStatus(403);
            $this->actingAs($nonAdmin)
                ->deleteJson(route('admin.vpn-accounts.sni-presets.destroy', $preset->id))
                ->assertStatus(403);
        }
    }
}
