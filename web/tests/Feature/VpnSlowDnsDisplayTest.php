<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VpnSlowDnsDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function createSshOrderWithPayload(array $configPayload, string $refSuffix): array
    {
        $user = User::forceCreate([
            'username' => 'cust_sd_' . $refSuffix,
            'full_name' => 'Customer SlowDNS ' . $refSuffix,
            'email' => "cust_sd_{$refSuffix}@example.com",
            'password' => bcrypt('password'),
            'role' => 'customer',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);

        $server = VpnServer::create([
            'name' => 'Oracle Batam ' . $refSuffix,
            'code' => 'oc-sd-' . $refSuffix,
            'region' => 'ID Batam',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://dev.serverope.tech',
            'api_token' => 'test-token',
            'hmac_secret' => 'test-hmac-secret-123456',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $product = Product::create([
            'name' => 'SSH + SlowDNS SG ' . $refSuffix,
            'price' => 5000,
            'description' => 'SSH SlowDNS',
            'is_suspended' => false,
            'is_vpn' => true,
            'vpn_protocol' => 'ssh',
            'vpn_duration_days' => 30,
            'vpn_quota_gb' => 0,
            'vpn_ip_limit' => 2,
            'vpn_server_id' => $server->id,
            'vpn_sni_mode' => '3',
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-SD-' . strtoupper($refSuffix),
            'customer_id' => $user->id,
            'subtotal' => 5000,
            'discount_amount' => 0,
            'unique_code' => 0,
            'total_amount' => 5000,
            'status' => 'delivered',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'discount_amount' => 0,
            'vpn_username' => 'sshuser' . $refSuffix,
            'vpn_meta' => ['protocol' => 'ssh', 'days' => 30],
        ]);

        VpnAccount::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'product_id' => $product->id,
            'vpn_server_id' => $server->id,
            'protocol' => 'ssh',
            'username' => 'sshuser' . $refSuffix,
            'password' => 'pass1234',
            'domain' => 'dev.serverope.tech',
            'duration_days' => 30,
            'quota_gb' => 0,
            'ip_limit' => 2,
            'status' => 'active',
            'expires_at' => now()->addDays(30),
            'config_payload' => $configPayload,
            'config_link' => '=== SSH ACCOUNT ===',
        ]);

        return [$user, $order];
    }

    public function test_order_show_renders_slowdns_card_when_ssh_payload_has_slowdns(): void
    {
        $pubKey = 'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789';
        [$user, $order] = $this->createSshOrderWithPayload([
            'domain' => 'dev.serverope.tech',
            'ssh_info' => [
                'host' => 'dev.serverope.tech',
                'username' => 'sshuser01',
                'password' => 'pass1234',
                'ports' => [
                    'openssh' => 22,
                    'ws_tls' => 443,
                    'ws_ntls' => 80,
                    'dropbear' => '109, 143',
                    'udp_custom' => '1-65535',
                    'slowdns' => '53, 5300',
                ],
                'slowdns' => [
                    'active' => true,
                    'ns_domain' => 'ns.dev.serverope.tech',
                    'public_key' => $pubKey,
                    'ports' => '53, 5300',
                ],
                'ws_payload' => 'GET / HTTP/1.1[crlf]Host: dev.serverope.tech[crlf]Upgrade: websocket[crlf][crlf]',
            ],
        ], '01');

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Konfigurasi SlowDNS (DNSTT)', false);
        $response->assertSee('ns.dev.serverope.tech', false);
        $response->assertSee($pubKey, false);
        $response->assertSee('53, 5300', false);
        $response->assertSee('HTTP Injector', false);
        $response->assertSee('DoH', false);
        $response->assertDontSee('NS HC (HTTP Custom v8)', false);
    }

    public function test_order_show_renders_dual_ns_hc_row_when_ns_hc_domain_present(): void
    {
        $pubKey = '6ad74a28dda46795fbbd614a575e31b331234d0b23c6e99f45afc9e359df5e70';
        [$user, $order] = $this->createSshOrderWithPayload([
            'domain' => 'aws.dzulfikrialifajri.biz.id',
            'ssh_info' => [
                'host' => 'aws.dzulfikrialifajri.biz.id',
                'username' => 'sshuser03',
                'password' => 'pass1234',
                'ports' => [
                    'openssh' => 22,
                    'ws_tls' => 443,
                    'ws_ntls' => 80,
                    'dropbear' => '109, 143',
                    'udp_custom' => '1-65535',
                    'slowdns' => '53, 5300',
                ],
                'slowdns' => [
                    'active' => true,
                    'ns_domain' => 'ns.dzulfikrialifajri.biz.id',
                    'ns_hc_domain' => 'ns-hc.dzulfikrialifajri.biz.id',
                    'public_key' => $pubKey,
                    'ports' => '53, 5300',
                ],
                'ws_payload' => 'GET / HTTP/1.1[crlf]Host: aws.dzulfikrialifajri.biz.id[crlf]Upgrade: websocket[crlf][crlf]',
            ],
        ], '03');

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Konfigurasi SlowDNS (DNSTT + HC v8)', false);
        $response->assertSee('DNSTT + HC', false);
        $response->assertSee('NS Domain (HTTP Injector / DNSTT)', false);
        $response->assertSee('ns.dzulfikrialifajri.biz.id', false);
        $response->assertSee('NS HC (HTTP Custom v8)', false);
        $response->assertSee('ns-hc.dzulfikrialifajri.biz.id', false);
        $response->assertSee('Public Key (Bersama)', false);
        $response->assertSee($pubKey, false);
        $response->assertSee('HTTP Custom v8 (Mode SlowDNS', false);
    }

    public function test_order_show_hides_slowdns_card_when_ssh_payload_has_no_slowdns(): void
    {
        [$user, $order] = $this->createSshOrderWithPayload([
            'domain' => 'dev.serverope.tech',
            'ssh_info' => [
                'host' => 'dev.serverope.tech',
                'username' => 'sshuser02',
                'password' => 'pass1234',
                'ports' => [
                    'openssh' => 22,
                    'ws_tls' => 443,
                    'ws_ntls' => 80,
                    'dropbear' => '109, 143',
                    'udp_custom' => '1-65535',
                ],
                'ws_payload' => 'GET / HTTP/1.1[crlf]Host: dev.serverope.tech[crlf]Upgrade: websocket[crlf][crlf]',
            ],
        ], '02');

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertDontSee('Konfigurasi SlowDNS (DNSTT)', false);
        $response->assertDontSee('NS Domain (SlowDNS)', false);
        $response->assertDontSee('Mode DNSTT', false);
    }
}
