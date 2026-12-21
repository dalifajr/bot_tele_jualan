<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\StockUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartHubApiTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $otherUser;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::forceCreate([
            'username' => 'cart_cust',
            'full_name' => 'Cart Customer',
            'email' => 'cart_cust@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'telegram_id' => '55112233',
            'is_suspended' => false,
        ]);

        $this->otherUser = User::forceCreate([
            'username' => 'cart_other',
            'full_name' => 'Other Customer',
            'email' => 'cart_other@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'telegram_id' => '55112234',
            'is_suspended' => false,
        ]);

        $this->product = Product::forceCreate([
            'name' => 'Lisensi VPN Premium 30 Hari',
            'price' => 25000,
            'description' => 'Produk uji cart hub',
            'is_suspended' => false,
            'is_vcc' => false,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            StockUnit::forceCreate([
                'product_id' => $this->product->id,
                'raw_text' => "akun_test_{$i}@example.com|pass{$i}",
                'stock_status' => 'ready',
                'is_sold' => false,
            ]);
        }
    }

    public function test_cart_summary_returns_user_items_and_isolates_other_users(): void
    {
        $item = CartItem::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);

        CartItem::create([
            'user_id' => $this->otherUser->id,
            'product_id' => $this->product->id,
            'quantity' => 3,
        ]);

        $res = $this->actingAs($this->customer)->getJson(route('cart.summary'));
        $res->assertOk()
            ->assertJson([
                'success' => true,
                'item_count' => 1,
                'total_qty' => 2,
                'subtotal' => 50000,
                'subtotal_fmt' => 'Rp 50.000',
            ]);

        $first = $res->json('items.0');
        $this->assertSame($item->id, $first['id']);
        $this->assertSame('Lisensi VPN Premium 30 Hari', $first['product_name']);
        $this->assertSame(5, $first['max_stock']);
        $this->assertSame(50000, $first['item_subtotal']);
    }

    public function test_cart_remove_supports_json_zero_reload_and_blocks_idor(): void
    {
        $ownItem = CartItem::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);
        $otherItem = CartItem::create([
            'user_id' => $this->otherUser->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
        ]);

        // Cannot remove another user's cart item
        $this->actingAs($this->customer)
            ->deleteJson(route('cart.remove', $otherItem->id))
            ->assertStatus(404);

        // Removing own item returns updated JSON totals
        $this->actingAs($this->customer)
            ->deleteJson(route('cart.remove', $ownItem->id))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'cart_total_qty' => 0,
                'cart_subtotal' => 0,
                'cart_subtotal_fmt' => 'Rp 0',
            ]);

        $this->assertDatabaseMissing('cart_items', ['id' => $ownItem->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $otherItem->id]);
    }

    public function test_cart_page_renders_notification_hub_card_style(): void
    {
        CartItem::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);

        $res = $this->actingAs($this->customer)->get(route('cart.index'));
        $res->assertOk();
        $res->assertSee('m3-cart-card');
        $res->assertSee('m3-cart-stepper');
        $res->assertSee('Lisensi VPN Premium 30 Hari');
        $res->assertSee('Rp 50.000');
    }
}
