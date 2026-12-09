<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\StockUnit;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletSpendRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private Product $regularProduct;
    private Product $vpnProduct;
    private Product $vccProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_wallet_rules',
            'full_name' => 'Admin Wallet Rules',
            'email' => 'admin_rules@example.test',
            'password' => bcrypt('password'),
            'is_suspended' => false,
        ]);
        $this->admin->role = 'admin';
        $this->admin->save();

        $this->customer = User::create([
            'username' => 'customer_wallet_rules',
            'full_name' => 'Customer Wallet Rules',
            'email' => 'cust_rules@example.test',
            'password' => bcrypt('password'),
            'is_suspended' => false,
        ]);
        $this->customer->role = 'customer';
        $this->customer->customer_wallet_balance = 500000;
        $this->customer->save();

        $this->regularProduct = Product::create([
            'name' => 'Figma Pro 2 Tahun',
            'price' => 15000,
            'description' => 'Produk reguler non-VPN',
            'creator_id' => $this->admin->id,
            'is_vpn' => false,
            'is_vcc' => false,
            'is_suspended' => false,
        ]);

        StockUnit::create([
            'product_id' => $this->regularProduct->id,
            'raw_text' => 'figma-acc-001',
            'is_sold' => false,
            'stock_status' => 'ready',
        ]);

        $this->vpnProduct = Product::create([
            'name' => 'VPN ID Batam',
            'price' => 5500,
            'description' => 'Layanan VPN Xray',
            'creator_id' => $this->admin->id,
            'is_vpn' => true,
            'vpn_protocol' => 'vmess',
            'vpn_protocols' => ['vmess', 'vless'],
            'vpn_duration_days' => 30,
            'is_suspended' => false,
        ]);

        $this->vccProduct = Product::create([
            'name' => 'VCC Verifikasi',
            'price' => 25000,
            'description' => 'Produk VCC',
            'creator_id' => $this->admin->id,
            'is_vpn' => false,
            'is_vcc' => true,
            'vcc_services' => ['AWS'],
            'is_suspended' => false,
        ]);

        StockUnit::create([
            'product_id' => $this->vccProduct->id,
            'raw_text' => '4111-1111-1111-1111',
            'vcc_service' => 'AWS',
            'is_sold' => false,
            'stock_status' => 'ready',
        ]);

        app(WalletService::class)->clearSpendPolicyCache();
    }

    public function test_admin_can_save_vpn_only_spend_rule_and_wallet_page_shows_notice(): void
    {
        $res = $this->actingAs($this->admin)->post(route('admin.wallet.spend-rules.update'), [
            'mode' => 'vpn_only',
            'apply_reseller_api' => '0',
            'custom_notice' => '',
        ]);

        $res->assertStatus(302)
            ->assertRedirect(route('admin.wallet.index', ['tab' => 'global_rules']));

        $policy = app(WalletService::class)->getSpendPolicy();
        $this->assertSame('vpn_only', $policy['mode']);
        $this->assertTrue(app(WalletService::class)->isProductEligibleForWallet($this->vpnProduct));
        $this->assertFalse(app(WalletService::class)->isProductEligibleForWallet($this->regularProduct));

        // Customer /wallet page transparently displays the active restriction banner
        $walletPage = $this->actingAs($this->customer)->get(route('wallet.index'));
        $walletPage->assertStatus(200)
            ->assertSee('Ketentuan Penggunaan Saldo Dompet')
            ->assertSee('Khusus produk VPN');
    }

    public function test_vpn_only_rule_blocks_direct_wallet_checkout_for_non_vpn_without_deducting_balance(): void
    {
        app(WalletService::class)->saveSpendPolicy(['mode' => 'vpn_only']);

        // Review page disables wallet radio with clear reason
        $review = $this->actingAs($this->customer)->get(route('checkout.review', $this->regularProduct->id));
        $review->assertStatus(200)
            ->assertSee('Tidak berlaku untuk produk ini')
            ->assertSee('Khusus produk VPN');

        // Direct POST attempt to force payment_method=wallet must be rejected cleanly
        $post = $this->actingAs($this->customer)->post(route('checkout.store', $this->regularProduct->id), [
            'quantity' => 1,
            'payment_method' => 'wallet',
        ]);

        $post->assertStatus(302)
            ->assertSessionHas('error');

        $this->assertSame(500000, (int) $this->customer->fresh()->customer_wallet_balance);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_vpn_only_rule_blocks_cart_wallet_checkout_when_cart_contains_non_vpn_product(): void
    {
        app(WalletService::class)->saveSpendPolicy(['mode' => 'vpn_only']);

        CartItem::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->regularProduct->id,
            'quantity' => 1,
        ]);

        // Cart checkout view shows ineligible notice
        $cartCheckout = $this->actingAs($this->customer)->get(route('cart.checkout'));
        $cartCheckout->assertStatus(200)
            ->assertSee('Keranjang memuat produk non-saldo');

        // Forced wallet POST must be rejected without debiting wallet
        $process = $this->actingAs($this->customer)->post(route('cart.process'), [
            'payment_method' => 'wallet',
        ]);

        $process->assertStatus(302)
            ->assertSessionHas('error');

        $this->assertSame(500000, (int) $this->customer->fresh()->customer_wallet_balance);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_selected_products_mode_allows_only_checked_categories_and_products(): void
    {
        app(WalletService::class)->saveSpendPolicy([
            'mode' => 'selected_products',
            'allow_vpn' => true,
            'allow_vcc' => false,
            'product_ids' => [$this->regularProduct->id],
        ]);

        $svc = app(WalletService::class);
        $this->assertTrue($svc->isProductEligibleForWallet($this->vpnProduct));
        $this->assertTrue($svc->isProductEligibleForWallet($this->regularProduct));
        $this->assertFalse($svc->isProductEligibleForWallet($this->vccProduct));

        // Direct wallet checkout for allowed regularProduct succeeds
        $ok = $this->actingAs($this->customer)->post(route('checkout.store', $this->regularProduct->id), [
            'quantity' => 1,
            'payment_method' => 'wallet',
        ]);
        $ok->assertStatus(302)
            ->assertSessionHas('success');
        $this->assertSame(485000, (int) $this->customer->fresh()->customer_wallet_balance);

        // Direct wallet checkout for disallowed vccProduct fails without deducting balance
        $blocked = $this->actingAs($this->customer)->post(route('checkout.store', $this->vccProduct->id), [
            'quantity' => 1,
            'vcc_services' => ['AWS'],
            'payment_method' => 'wallet',
        ]);
        $blocked->assertStatus(302)
            ->assertSessionHas('error');
        $this->assertSame(485000, (int) $this->customer->fresh()->customer_wallet_balance);
    }

    public function test_non_admin_cannot_update_wallet_spend_rules(): void
    {
        $res = $this->actingAs($this->customer)->post(route('admin.wallet.spend-rules.update'), [
            'mode' => 'vpn_only',
        ]);

        $this->assertTrue(in_array($res->getStatusCode(), [302, 403], true));
        $this->assertSame('all', app(WalletService::class)->getSpendPolicy()['mode']);

        $resUser = $this->actingAs($this->customer)->post(route('admin.wallet.user-spend-rules.update'), [
            'user_id' => $this->customer->id,
            'mode' => 'all',
        ]);
        $this->assertTrue(in_array($resUser->getStatusCode(), [302, 403], true));
        $this->assertNull($this->customer->fresh()->wallet_spend_rules);
    }

    public function test_admin_wallet_page_renders_three_tabs_and_modal_controls(): void
    {
        $res = $this->actingAs($this->admin)->get(route('admin.wallet.index'));
        $res->assertStatus(200)
            ->assertSee('Permintaan Top-Up')
            ->assertSee('Aturan Saldo Global')
            ->assertSee('Aturan Per-User')
            ->assertSee('Injeksi / Potong Saldo')
            ->assertSee('Atur Rules User');
    }

    public function test_per_user_vip_override_bypasses_global_vpn_only_policy(): void
    {
        app(WalletService::class)->saveSpendPolicy(['mode' => 'vpn_only']);

        $otherCustomer = User::create([
            'username' => 'other_customer_rules',
            'full_name' => 'Other Customer',
            'email' => 'other_rules@example.test',
            'password' => bcrypt('password'),
            'is_suspended' => false,
        ]);
        $otherCustomer->role = 'customer';
        $otherCustomer->customer_wallet_balance = 500000;
        $otherCustomer->save();

        // Admin grants VIP override (mode=all) to $this->customer
        $save = $this->actingAs($this->admin)->post(route('admin.wallet.user-spend-rules.update'), [
            'user_id' => $this->customer->id,
            'mode' => 'all',
            'custom_notice' => 'Akses VIP bebas semua produk',
        ]);
        $save->assertStatus(302)
            ->assertRedirect(route('admin.wallet.index', ['tab' => 'user_rules']));

        $this->customer->refresh();
        $this->assertIsArray($this->customer->wallet_spend_rules);
        $this->assertSame('all', $this->customer->wallet_spend_rules['mode']);

        // VIP customer sees custom notice on /wallet and CAN checkout regularProduct with wallet
        $this->actingAs($this->customer)->get(route('wallet.index'))
            ->assertStatus(200)
            ->assertSee('Akses VIP bebas semua produk');

        $vipCheckout = $this->actingAs($this->customer)->post(route('checkout.store', $this->regularProduct->id), [
            'quantity' => 1,
            'payment_method' => 'wallet',
        ]);
        $vipCheckout->assertStatus(302)->assertSessionHas('success');
        $this->assertSame(485000, (int) $this->customer->fresh()->customer_wallet_balance);

        // Other customer still follows global vpn_only and is blocked
        $otherBlocked = $this->actingAs($otherCustomer)->post(route('checkout.store', $this->regularProduct->id), [
            'quantity' => 1,
            'payment_method' => 'wallet',
        ]);
        $otherBlocked->assertStatus(302)->assertSessionHas('error');
        $this->assertSame(500000, (int) $otherCustomer->fresh()->customer_wallet_balance);
    }

    public function test_per_user_restriction_override_and_reset_to_global(): void
    {
        app(WalletService::class)->saveSpendPolicy(['mode' => 'all']);

        // Admin restricts $this->customer to vpn_only
        $this->actingAs($this->admin)->post(route('admin.wallet.user-spend-rules.update'), [
            'user_id' => $this->customer->id,
            'mode' => 'vpn_only',
        ])->assertStatus(302);

        $this->customer->refresh();
        $this->assertFalse(app(WalletService::class)->isProductEligibleForWallet($this->regularProduct, null, $this->customer));
        $this->assertTrue(app(WalletService::class)->isProductEligibleForWallet($this->vpnProduct, null, $this->customer));

        // Direct checkout blocked for restricted customer
        $this->actingAs($this->customer)->post(route('checkout.store', $this->regularProduct->id), [
            'quantity' => 1,
            'payment_method' => 'wallet',
        ])->assertStatus(302)->assertSessionHas('error');

        // Admin resets per-user override -> falls back to global 'all'
        $reset = $this->actingAs($this->admin)->delete(route('admin.wallet.user-spend-rules.reset', $this->customer->id));
        $reset->assertStatus(302)
            ->assertRedirect(route('admin.wallet.index', ['tab' => 'user_rules']));

        $this->customer->refresh();
        $this->assertNull($this->customer->wallet_spend_rules);
        $this->assertTrue(app(WalletService::class)->isProductEligibleForWallet($this->regularProduct, null, $this->customer));
    }
}
