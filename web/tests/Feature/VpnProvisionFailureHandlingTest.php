<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Services\VpnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VpnProvisionFailureHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanitize_error_message_removes_ansi_and_sni_menu_noise(): void
    {
        $raw = "Failed to create vmess account: Exit 1: \x1B[H\x1B[2J\x1B[3J\x1B[1;93m--------------------------------------------\x1B[0m\n"
            . "PILIH KONFIGURASI CUSTOM SNI\n"
            . "\x1B[1;93m--------------------------------------------\x1B[0m\n"
            . "1) support.zoom.us\n2) live.iflix.com\n3) Tanpa konfigurasi\nUsername sudah terdaftar";

        $clean = VpnService::sanitizeErrorMessage($raw);

        $this->assertStringNotContainsString("\x1B", $clean);
        $this->assertStringNotContainsString('[2J', $clean);
        $this->assertStringNotContainsString('PILIH KONFIGURASI CUSTOM SNI', $clean);
        $this->assertStringContainsString('Username sudah terdaftar', $clean);
    }

    public function test_provision_failure_updates_sanitized_error_and_failed_order_hides_qr_button(): void
    {
        $user = User::forceCreate([
            'username' => 'cust_fail_test',
            'full_name' => 'Customer Fail Test',
            'email' => 'cust_fail_test@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);

        $server = VpnServer::create([
            'name' => 'Singapore Linode',
            'code' => 'sg-linode',
            'region' => 'SG',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://ini.belajaridn.us.ci',
            'api_token' => 'test-token',
            'hmac_secret' => 'test-hmac-secret-123456',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $product = Product::create([
            'name' => 'VPN Linode SG',
            'price' => 5500,
            'description' => 'VPN SG',
            'is_suspended' => false,
            'is_vpn' => true,
            'vpn_protocol' => 'vmess',
            'vpn_duration_days' => 30,
            'vpn_quota_gb' => 0,
            'vpn_ip_limit' => 2,
            'vpn_server_id' => $server->id,
            'vpn_sni_mode' => '3',
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-TEST-FAIL-001',
            'customer_id' => $user->id,
            'subtotal' => 5500,
            'discount_amount' => 0,
            'unique_code' => 0,
            'total_amount' => 5500,
            'status' => 'delivered',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 5500,
            'discount_amount' => 0,
            'vpn_username' => 'test',
            'vpn_meta' => ['protocol' => 'vmess', 'days' => 30, 'sni_mode' => '3'],
        ]);

        $account = VpnAccount::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'vpn_server_id' => $server->id,
            'protocol' => 'vmess',
            'username' => 'test',
            'server_ip' => 'ini.belajaridn.us.ci',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'failed',
            'config_link' => 'Failed: old stale error',
            'last_error' => 'old stale error',
        ]);

        Http::fake([
            'https://ini.belajaridn.us.ci/api/v1/vpn/accounts' => Http::response([
                'ok' => false,
                'message' => "Failed to create vmess account: Exit 1: \x1B[H\x1B[2J\x1B[1;93m----------\x1B[0m PILIH KONFIGURASI CUSTOM SNI 1) support.zoom.us 2) live.iflix.com 3) Tanpa konfigurasi Username sudah terdaftar",
            ], 502),
        ]);

        $updated = app(VpnService::class)->provisionAccount($account, 30, 'retry-key-1', '3');

        $this->assertSame('failed', $updated->status);
        $this->assertStringNotContainsString("\x1B", (string) $updated->last_error);
        $this->assertStringNotContainsString('PILIH KONFIGURASI CUSTOM SNI', (string) $updated->last_error);
        $this->assertStringContainsString('Username sudah terdaftar', (string) $updated->last_error);
        $this->assertStringContainsString('Username sudah terdaftar', (string) $updated->config_link);
        $this->assertStringNotContainsString('old stale error', (string) $updated->config_link);

        $response = $this->actingAs($user)->get(route('orders.show', $order->order_ref));
        $response->assertOk();
        $response->assertDontSee('Lihat Kode QR');
        $response->assertDontSee('data-title="VMESS — test"', false);
        $response->assertSee('Pembuatan Akun VPN Gagal di Server');
        $response->assertSee('Username sudah terdaftar');
    }
}
