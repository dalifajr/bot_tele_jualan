<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VpnServerSshBannerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::forceCreate([
            'username' => 'admin_banner',
            'full_name' => 'Admin Banner',
            'email' => 'admin_banner@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);
    }

    private function createServer(string $code, string $baseUrl, bool $isDefault = false): VpnServer
    {
        return VpnServer::create([
            'name' => 'Server ' . strtoupper($code),
            'code' => $code,
            'region' => 'SG',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => $baseUrl,
            'api_token' => 'token-' . $code . '-1234567890abcdef',
            'hmac_secret' => 'hmac-' . $code . '-1234567890abcdef',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => $isDefault,
        ]);
    }

    public function test_admin_can_fetch_and_update_single_server_ssh_banner_and_toolbar_is_rendered(): void
    {
        $admin = $this->createAdmin();
        $server = $this->createServer('oracle-arm', 'https://dev.serverope.tech', true);

        Http::fake([
            'https://dev.serverope.tech/api/v1/vpn/ssh-banner' => Http::sequence()
                ->push([
                    'success' => true,
                    'message' => 'OK',
                    'data' => [
                        'enabled' => true,
                        'content' => '<font color="#FACC15"><b>BelajarIDN</b></font><br>',
                        'bytes' => 45,
                        'max_bytes' => 8192,
                        'sshd_configured' => true,
                        'dropbear_configured' => true,
                    ],
                ], 200)
                ->push([
                    'success' => true,
                    'message' => 'Banner SSH berhasil diperbarui.',
                    'data' => [
                        'enabled' => true,
                        'content' => '<font color="#22C55E"><b>New Banner</b></font><br>',
                        'bytes' => 45,
                        'max_bytes' => 8192,
                        'sshd_configured' => true,
                        'dropbear_configured' => true,
                        'zero_disconnect' => true,
                    ],
                ], 200),
        ]);

        // Page renders modal + HTML styling toolbar buttons
        $page = $this->actingAs($admin)->get(route('admin.vpn-accounts.index', ['tab' => 'servers']));
        $page->assertOk();
        $page->assertSee('vpnSshBannerModal', false);
        $page->assertSee('ssh-bnr-tag-btn', false);
        $page->assertSee('ssh-bnr-color-btn', false);
        $page->assertSee('sshBannerColorPicker', false);

        // GET live banner
        $getRes = $this->actingAs($admin)->getJson(route('admin.vpn-servers.ssh-banner.show', $server->id));
        $getRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sshd_configured', true)
            ->assertJsonPath('data.content', '<font color="#FACC15"><b>BelajarIDN</b></font><br>');

        // POST update banner
        $postRes = $this->actingAs($admin)->postJson(route('admin.vpn-servers.ssh-banner.update', $server->id), [
            'enabled' => true,
            'content' => '<font color="#22C55E"><b>New Banner</b></font><br>',
            'apply_all' => false,
        ]);

        $postRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.zero_disconnect', true);

        $this->assertTrue(
            DB::table('audit_logs')->where('action', 'vpn_server_ssh_banner_updated')->where('entity_id', $server->id)->exists()
        );
    }

    public function test_admin_can_bulk_apply_ssh_banner_to_all_active_servers(): void
    {
        $admin = $this->createAdmin();
        $s1 = $this->createServer('linode', 'https://ini.belajaridn.us.ci', true);
        $s2 = $this->createServer('oracle', 'https://dev.serverope.tech', false);

        Http::fake([
            'https://ini.belajaridn.us.ci/api/v1/vpn/ssh-banner' => Http::response([
                'success' => true,
                'message' => 'OK Linode',
                'data' => ['enabled' => true],
            ], 200),
            'https://dev.serverope.tech/api/v1/vpn/ssh-banner' => Http::response([
                'success' => false,
                'message' => 'Bridge timeout',
            ], 503),
        ]);

        $res = $this->actingAs($admin)->postJson(route('admin.vpn-servers.ssh-banner.update', $s1->id), [
            'enabled' => true,
            'content' => '<b>Bulk Banner</b>',
            'apply_all' => true,
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.apply_all', true)
            ->assertJsonPath('data.ok_count', 1)
            ->assertJsonPath('data.fail_count', 1);

        $this->assertSame(1, DB::table('audit_logs')->where('action', 'vpn_server_ssh_banner_updated')->where('entity_id', $s1->id)->count());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'vpn_server_ssh_banner_updated')->where('entity_id', $s2->id)->count());
    }

    public function test_ssh_banner_update_rejects_oversized_content(): void
    {
        $admin = $this->createAdmin();
        $server = $this->createServer('aws', 'https://aws.dzulfikrialifajri.biz.id', true);

        $res = $this->actingAs($admin)->postJson(route('admin.vpn-servers.ssh-banner.update', $server->id), [
            'enabled' => true,
            'content' => str_repeat('X', 9000),
        ]);

        $res->assertStatus(422);
    }
}
