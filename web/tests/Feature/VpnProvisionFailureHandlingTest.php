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

    public function test_provision_recovers_automatically_after_curl_timeout_via_idempotent_replay_and_409_reconciliation(): void
    {
        $user = User::forceCreate([
            'username' => 'cust_timeout_ok',
            'full_name' => 'Customer Timeout OK',
            'email' => 'cust_timeout_ok@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);

        // Even with aggressive 5s timeout_seconds configured on the server, createAccount() floor is >= 30s and transient timeouts auto-reconcile
        $server = VpnServer::create([
            'name' => 'Oracle Batam ID',
            'code' => 'ora-batam',
            'region' => 'ID',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://dev.serverope.tech',
            'api_token' => 'test-token',
            'hmac_secret' => 'test-hmac-secret-123456',
            'timeout_seconds' => 5,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $account1 = VpnAccount::create([
            'user_id' => $user->id,
            'vpn_server_id' => $server->id,
            'protocol' => 'vless',
            'username' => 'ganjar23',
            'server_ip' => 'dev.serverope.tech',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'provisioning',
        ]);

        // Case A: First POST /accounts throws ConnectionException (timeout), retry with same Idempotency-Key replays 201 Created
        $attempt = 0;
        Http::fake(function ($request) use (&$attempt) {
            if (str_contains($request->url(), '/api/v1/vpn/accounts')) {
                $attempt++;
                if ($attempt === 1) {
                    throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out after 30001 milliseconds with 0 bytes received');
                }
                return Http::response([
                    'success' => true,
                    'message' => 'VPN account created successfully.',
                    'data' => [
                        'protocol' => 'vless',
                        'username' => 'ganjar23',
                        'domain' => 'dev.serverope.tech',
                        'uuid' => '11111111-2222-3333-4444-555555555555',
                        'quota_gb' => 0,
                        'ip_limit' => 2,
                        'expired_at' => now()->addDays(30)->format('Y-m-d'),
                        'status' => 'active',
                        'links' => ['tls' => 'vless://11111111@dev.serverope.tech:443#ganjar23'],
                        'formatted_text' => 'VLESS ganjar23',
                    ],
                ], 201);
            }
            return Http::response([], 404);
        });

        $provisioned1 = app(VpnService::class)->provisionAccount($account1, 30, 'order-ORD-1-acct-1', '3');
        $this->assertSame('active', $provisioned1->status);
        $this->assertSame(2, $attempt);
        $this->assertNull($provisioned1->last_error);
    }

    public function test_provision_reconciles_via_account_detail_when_retry_returns_409_after_timeout(): void
    {
        $user = User::forceCreate([
            'username' => 'cust_timeout_409',
            'full_name' => 'Customer Timeout 409',
            'email' => 'cust_timeout_409@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);

        $server = VpnServer::create([
            'name' => 'Oracle Batam ID',
            'code' => 'ora-batam-409',
            'region' => 'ID',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://dev.serverope.tech',
            'api_token' => 'test-token',
            'hmac_secret' => 'test-hmac-secret-123456',
            'timeout_seconds' => 5,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $account2 = VpnAccount::create([
            'user_id' => $user->id,
            'vpn_server_id' => $server->id,
            'protocol' => 'vless',
            'username' => 'ganjar24',
            'server_ip' => 'dev.serverope.tech',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'provisioning',
        ]);

        $attempt2 = 0;
        Http::fake(function ($request) use (&$attempt2) {
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/api/v1/vpn/accounts')) {
                $attempt2++;
                if ($attempt2 === 1) {
                    throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out after 5001 milliseconds with 0 bytes received for https://dev.serverope.tech/api/v1/vpn/accounts');
                }
                return Http::response([
                    'success' => false,
                    'message' => "Username 'ganjar24' already exists on this server.",
                ], 409);
            }
            if ($request->method() === 'GET' && str_contains($request->url(), '/api/v1/vpn/accounts/vless/ganjar24')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'protocol' => 'vless',
                        'username' => 'ganjar24',
                        'domain' => 'dev.serverope.tech',
                        'uuid' => '22222222-3333-4444-5555-666666666666',
                        'quota_gb' => 0,
                        'ip_limit' => 2,
                        'expired_at' => now()->addDays(30)->format('Y-m-d'),
                        'status' => 'active',
                        'links' => ['tls' => 'vless://22222222@dev.serverope.tech:443#ganjar24'],
                        'formatted_text' => 'VLESS ganjar24',
                    ],
                ], 200);
            }
            return Http::response([], 404);
        });

        $provisioned2 = app(VpnService::class)->provisionAccount($account2, 30, 'order-ORD-2-acct-2', '3');
        $this->assertSame('active', $provisioned2->status);
        $this->assertSame('22222222-3333-4444-5555-666666666666', $provisioned2->uuid);
        $this->assertNull($provisioned2->last_error);
    }

    public function test_customer_order_page_hides_internal_api_urls_on_timeout_and_shows_no_warranty_label(): void
    {
        $user = User::forceCreate([
            'username' => 'cust_safe_err',
            'full_name' => 'Customer Safe Err',
            'email' => 'cust_safe_err@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);

        $product = Product::create([
            'name' => 'VPN VLESS No Warranty',
            'price' => 5000,
            'description' => 'VPN',
            'is_suspended' => false,
            'is_vpn' => true,
            'vpn_protocol' => 'vless',
            'vpn_duration_days' => 30,
            'vpn_quota_gb' => 0,
            'vpn_ip_limit' => 2,
            'warranty_days' => 0,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-TEST-SAFE-ERR',
            'customer_id' => $user->id,
            'subtotal' => 5000,
            'discount_amount' => 0,
            'unique_code' => 0,
            'total_amount' => 5000,
            'status' => 'delivered',
            'warranty_expires_at' => null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'discount_amount' => 0,
            'vpn_username' => 'ganjar23',
            'vpn_meta' => ['protocol' => 'vless', 'days' => 30, 'sni_mode' => '3'],
        ]);

        VpnAccount::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'protocol' => 'vless',
            'username' => 'ganjar23',
            'server_ip' => 'dev.serverope.tech',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'failed',
            'config_link' => 'Failed: timeout',
            'last_error' => 'Gagal menjangkau panel VPN (Oracle Batam ID): cURL error 28: Operation timed out after 5001 milliseconds with 0 bytes received (see https://curl.haxx.se/libcurl/c/libcurl-errors.html) for https://dev.serverope.tech/api/v1/vpn/accounts',
        ]);

        $response = $this->actingAs($user)->get(route('orders.show', $order->order_ref));
        $response->assertOk();
        $response->assertDontSee('curl.haxx.se');
        $response->assertDontSee('/api/v1/vpn/accounts');
        $response->assertSee('melewati batas waktu (timeout)');
        $response->assertSee('Tanpa Garansi Toko');
        $response->assertDontSee('Garansi Toko Kedaluwarsa');
    }
}
