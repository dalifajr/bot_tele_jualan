<?php

namespace Tests\Feature;

use App\Http\Controllers\NotificationController;
use App\Models\ComplaintCase;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockUnit;
use App\Models\User;
use App\Notifications\ComplaintNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminComplaintAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $sellerA;
    protected User $sellerB;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::forceCreate([
            'full_name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->sellerA = User::forceCreate([
            'full_name' => 'Seller Alpha',
            'username' => 'sellera',
            'email' => 'sellera@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_save_hours' => 48,
        ]);

        $this->sellerB = User::forceCreate([
            'full_name' => 'Seller Beta',
            'username' => 'sellerb',
            'email' => 'sellerb@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_save_hours' => 72,
        ]);

        $this->customer = User::forceCreate([
            'full_name' => 'Pembeli Uji',
            'username' => 'pembeliuji',
            'email' => 'buyer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user',
        ]);
    }

    public function test_admin_receives_admin_complaint_url_not_seller_url_and_can_open_it(): void
    {
        $product = Product::create([
            'name' => 'Canva Pro Seller A',
            'price' => 25000,
            'description' => 'Produk seller',
            'warranty_days' => 14,
            'creator_id' => $this->sellerA->id,
            'is_suspended' => false,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-NOTIF-1',
            'customer_id' => $this->customer->id,
            'subtotal' => 25000,
            'unique_code' => 0,
            'status' => 'delivered',
            'total_amount' => 25000,
            'delivered_at' => now()->subDay(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'unit_price' => 25000,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->customer)->post(route('orders.complaint', $order->id), [
            'order_item_id' => $item->id,
            'complaint_text' => 'Akun tidak bisa login sejak kemarin sore.',
        ]);

        $response->assertRedirect();
        $complaint = ComplaintCase::firstOrFail();

        $adminNotif = $this->admin->notifications()->latest()->first();
        $sellerNotif = $this->sellerA->notifications()->latest()->first();

        $this->assertNotNull($adminNotif);
        $this->assertNotNull($sellerNotif);
        $this->assertSame(route('admin.complaints.show', $complaint->id), $adminNotif->data['url']);
        $this->assertSame(route('seller.complaints.show', $complaint->id), $sellerNotif->data['url']);
        $this->assertStringStartsWith('fas ', $adminNotif->data['icon']);

        // Admin must be able to open the notification URL with HTTP 200 (not redirected as seller-only)
        $this->actingAs($this->admin)
            ->get($adminNotif->data['url'])
            ->assertStatus(200)
            ->assertSee($complaint->complaint_ref);
    }

    public function test_legacy_seller_complaint_notification_url_resolves_to_admin_route_for_admin(): void
    {
        $complaint = ComplaintCase::create([
            'complaint_ref' => 'CMP-LEGACY-1',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'order_id' => null,
            'order_ref_snapshot' => 'ORD-OLD-1',
            'complaint_text' => 'Komplain lama sebelum fix',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $legacyNotif = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => ComplaintNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $this->admin->id,
            'data' => [
                'title' => 'Komplain Baru',
                'message' => 'Pelanggan mengajukan komplain',
                'icon' => 'fa-exclamation-circle text-danger',
                'url' => route('seller.complaints.show', $complaint->id),
                'complaint_id' => $complaint->id,
            ],
        ]);

        $resolved = NotificationController::resolveUrl($legacyNotif, $this->admin);
        $this->assertSame(route('admin.complaints.show', $complaint->id), $resolved);

        $this->actingAs($this->admin)
            ->get(route('notifications.index'))
            ->assertStatus(200)
            ->assertSee(route('admin.complaints.show', $complaint->id), false);
    }

    public function test_admin_does_not_receive_duplicate_notification_when_product_is_owned_by_admin(): void
    {
        $product = Product::create([
            'name' => 'Admin Owned Product',
            'price' => 30000,
            'description' => 'Produk admin',
            'warranty_days' => 30,
            'creator_id' => $this->admin->id,
            'is_suspended' => false,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-ADMIN-DEDUP',
            'customer_id' => $this->customer->id,
            'subtotal' => 30000,
            'unique_code' => 0,
            'status' => 'delivered',
            'total_amount' => 30000,
            'delivered_at' => now()->subDay(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'unit_price' => 30000,
            'quantity' => 1,
        ]);

        $this->actingAs($this->customer)->post(route('orders.complaint', $order->id), [
            'order_item_id' => $item->id,
            'complaint_text' => 'Password akun salah saat dicoba login.',
        ]);

        $this->assertSame(1, $this->admin->notifications()->count());
        $notif = $this->admin->notifications()->first();
        $this->assertSame(route('admin.complaints.show', ComplaintCase::first()->id), $notif->data['url']);
    }

    public function test_admin_sees_available_admin_stock_with_null_seller_id_and_can_replace_damaged_unit(): void
    {
        // Admin-owned product (creator_id = null) and Admin-uploaded stock (seller_id = null)
        $product = Product::create([
            'name' => 'Netflix Premium Admin',
            'price' => 45000,
            'description' => 'Stok langsung admin',
            'warranty_days' => 30,
            'creator_id' => null,
            'is_suspended' => false,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-ADMIN-STOCK',
            'customer_id' => $this->customer->id,
            'subtotal' => 45000,
            'unique_code' => 0,
            'status' => 'delivered',
            'total_amount' => 45000,
            'delivered_at' => now()->subDay(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'unit_price' => 45000,
            'quantity' => 1,
        ]);

        $damagedUnit = StockUnit::create([
            'product_id' => $product->id,
            'seller_id' => null,
            'raw_text' => 'broken@example.com:oldpass',
            'is_sold' => true,
            'sold_order_id' => $order->id,
            'stock_status' => 'sold',
        ]);

        $readyReplacement = StockUnit::create([
            'product_id' => $product->id,
            'seller_id' => null,
            'raw_text' => 'fresh@example.com:newpass123',
            'is_sold' => false,
            'sold_order_id' => null,
            'stock_status' => 'ready',
        ]);

        $complaint = ComplaintCase::create([
            'complaint_ref' => 'CMP-ADM-STK-1',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'product_id' => $product->id,
            'seller_id' => null,
            'order_ref_snapshot' => $order->order_ref,
            'complaint_text' => 'Akun kena hold billing.',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Show page must NOT say "Stok Kosong!" and must display the ready replacement unit
        $this->actingAs($this->admin)
            ->get(route('admin.complaints.show', $complaint->id))
            ->assertStatus(200)
            ->assertDontSee('Stok Kosong!')
            ->assertSee('fresh@example.com:newpass123');

        // Submit replacement & quarantine damaged unit
        $post = $this->actingAs($this->admin)->post(route('admin.complaints.updateStatus', $complaint->id), [
            'status' => 'replacement',
            'replacement_mode' => 'stock',
            'replacement_stock_id' => $readyReplacement->id,
            'problem_stock_id' => $damagedUnit->id,
            'confirm_random' => '1',
        ]);

        $post->assertRedirect(route('admin.complaints.show', $complaint->id));
        $post->assertSessionHas('success');

        $complaint->refresh();
        $damagedUnit->refresh();
        $readyReplacement->refresh();

        $this->assertSame('done', $complaint->status);
        $this->assertStringContainsString('fresh@example.com:newpass123', $complaint->refund_note);

        // Damaged unit pulled back to quarantine
        $this->assertFalse((bool) $damagedUnit->is_sold);
        $this->assertNull($damagedUnit->sold_order_id);
        $this->assertSame('saved_for_verification', $damagedUnit->stock_status);

        // Replacement unit assigned cleanly with replacement metadata
        $this->assertTrue((bool) $readyReplacement->is_sold);
        $this->assertSame($order->id, (int) $readyReplacement->sold_order_id);
        $this->assertSame('sold', $readyReplacement->stock_status);
        $this->assertTrue((bool) $readyReplacement->is_replaced);
        $this->assertSame($damagedUnit->id, (int) $readyReplacement->replaced_from_stock_id);
    }

    public function test_replacement_fails_safely_without_closing_complaint_if_stock_already_sold(): void
    {
        $product = Product::create([
            'name' => 'Spotify Admin',
            'price' => 20000,
            'description' => 'Produk admin',
            'warranty_days' => 30,
            'creator_id' => null,
            'is_suspended' => false,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-RACE-1',
            'customer_id' => $this->customer->id,
            'subtotal' => 20000,
            'unique_code' => 0,
            'status' => 'delivered',
            'total_amount' => 20000,
            'delivered_at' => now()->subDay(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'unit_price' => 20000,
            'quantity' => 1,
        ]);

        $alreadySoldStock = StockUnit::create([
            'product_id' => $product->id,
            'seller_id' => null,
            'raw_text' => 'taken@example.com:pass',
            'is_sold' => true,
            'sold_order_id' => $order->id,
            'stock_status' => 'sold',
        ]);

        $complaint = ComplaintCase::create([
            'complaint_ref' => 'CMP-RACE-1',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'product_id' => $product->id,
            'seller_id' => null,
            'order_ref_snapshot' => $order->order_ref,
            'complaint_text' => 'Akun bermasalah.',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $post = $this->actingAs($this->admin)->post(route('admin.complaints.updateStatus', $complaint->id), [
            'status' => 'replacement',
            'replacement_mode' => 'stock',
            'replacement_stock_id' => $alreadySoldStock->id,
        ]);

        $post->assertSessionHas('error');
        $complaint->refresh();
        $this->assertSame('new', $complaint->status);
    }

    public function test_seller_refund_request_notifies_admin_with_admin_complaint_url(): void
    {
        $product = Product::create([
            'name' => 'Produk Seller A',
            'price' => 35000,
            'description' => 'Produk seller',
            'warranty_days' => 14,
            'creator_id' => $this->sellerA->id,
            'is_suspended' => false,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-REFUND-REQ',
            'customer_id' => $this->customer->id,
            'subtotal' => 35000,
            'unique_code' => 0,
            'status' => 'delivered',
            'total_amount' => 35000,
            'delivered_at' => now()->subDay(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'unit_price' => 35000,
            'quantity' => 1,
        ]);

        $complaint = ComplaintCase::create([
            'complaint_ref' => 'CMP-REF-1',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'product_id' => $product->id,
            'seller_id' => $this->sellerA->id,
            'order_ref_snapshot' => $order->order_ref,
            'complaint_text' => 'Stok rusak dan perlu refund.',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->sellerA)->post(route('seller.complaints.updateStatus', $complaint->id), [
            'status' => 'refund',
            'refund_note' => 'Mohon admin bantu refund ke dompet pembeli.',
        ])->assertRedirect(route('seller.complaints.show', $complaint->id));

        $complaint->refresh();
        $this->assertSame('refund_requested', $complaint->status);

        $adminNotif = $this->admin->notifications()->latest()->first();
        $this->assertNotNull($adminNotif);
        $this->assertSame(route('admin.complaints.show', $complaint->id), $adminNotif->data['url']);
        $this->assertStringContainsString('refund', strtolower($adminNotif->data['title']));
    }

    public function test_reopen_notifies_exact_target_seller_in_multiseller_order(): void
    {
        $prodA = Product::create([
            'name' => 'Item Seller A',
            'price' => 10000,
            'description' => 'A',
            'warranty_days' => 14,
            'creator_id' => $this->sellerA->id,
            'is_suspended' => false,
        ]);
        $prodB = Product::create([
            'name' => 'Item Seller B',
            'price' => 20000,
            'description' => 'B',
            'warranty_days' => 14,
            'creator_id' => $this->sellerB->id,
            'is_suspended' => false,
        ]);

        $order = Order::create([
            'order_ref' => 'ORD-MULTI-REOPEN',
            'customer_id' => $this->customer->id,
            'subtotal' => 30000,
            'unique_code' => 0,
            'status' => 'delivered',
            'total_amount' => 30000,
            'delivered_at' => now()->subDays(2),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $prodA->id,
            'unit_price' => 10000,
            'quantity' => 1,
        ]);
        $itemB = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $prodB->id,
            'unit_price' => 20000,
            'quantity' => 1,
        ]);

        $complaint = ComplaintCase::create([
            'complaint_ref' => 'CMP-MULTI-B',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'order_id' => $order->id,
            'order_item_id' => $itemB->id,
            'product_id' => $prodB->id,
            'seller_id' => $this->sellerB->id,
            'order_ref_snapshot' => $order->order_ref,
            'complaint_text' => 'Masalah produk B',
            'status' => 'done',
            'reopen_count' => 0,
            'created_at' => now()->subDay(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->customer)
            ->post(route('customer.complaints.reopen', $complaint->id))
            ->assertRedirect(route('customer.complaints.show', $complaint->id));

        // Seller B gets notified; Seller A must NOT get notified; Admin gets admin URL
        $this->assertSame(0, $this->sellerA->notifications()->count());
        $this->assertSame(1, $this->sellerB->notifications()->count());
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(route('seller.complaints.show', $complaint->id), $this->sellerB->notifications()->first()->data['url']);
        $this->assertSame(route('admin.complaints.show', $complaint->id), $this->admin->notifications()->first()->data['url']);
    }

    public function test_admin_notifications_page_renders_without_blade_syntax_error(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.notifications.index'))
            ->assertStatus(200)
            ->assertSee('Pusat Notifikasi');
    }

    public function test_navigation_badge_composer_counts_real_complaint_statuses_per_role(): void
    {
        Cache::flush();

        ComplaintCase::create([
            'complaint_ref' => 'CMP-BADGE-1',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'seller_id' => $this->sellerA->id,
            'order_ref_snapshot' => 'ORD-B1',
            'complaint_text' => 'Komplain baru seller A',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ComplaintCase::create([
            'complaint_ref' => 'CMP-BADGE-2',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'seller_id' => $this->sellerB->id,
            'order_ref_snapshot' => 'ORD-B2',
            'complaint_text' => 'Komplain review seller B',
            'status' => 'review',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ComplaintCase::create([
            'complaint_ref' => 'CMP-BADGE-3',
            'customer_id' => $this->customer->id,
            'customer_telegram_id' => 0,
            'seller_id' => $this->sellerA->id,
            'order_ref_snapshot' => 'ORD-B3',
            'complaint_text' => 'Sudah selesai',
            'status' => 'done',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $composer = new \App\Http\View\Composers\NavigationBadgeComposer();

        // Admin should see 2 active complaints (new + review)
        $this->actingAs($this->admin);
        $adminView = view('layouts.app');
        $composer->compose($adminView);
        $this->assertSame(2, $adminView->getData()['adminComplaintsCount']);
        $this->get(route('admin.complaints.index'))->assertStatus(200);

        // Seller A should see only 1 active complaint (not Seller B's, not done)
        $this->actingAs($this->sellerA);
        $sellerView = view('layouts.app');
        $composer->compose($sellerView);
        $this->assertSame(1, $sellerView->getData()['sellerComplaintsCount']);
        $this->get(route('seller.complaints.index'))->assertStatus(200);

        // Customer should see 1 active in-review complaint
        $this->actingAs($this->customer);
        $customerView = view('layouts.app');
        $composer->compose($customerView);
        $this->assertSame(1, $customerView->getData()['customerComplaintsCount']);
        $this->get(route('customer.complaints.index'))->assertStatus(200);
    }
}
