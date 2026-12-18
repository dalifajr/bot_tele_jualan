<?php

namespace Tests\Feature;

use App\Models\BotSetting;
use App\Models\CustomPayment;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTopup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE_STATIC_QRIS = '0002010102115204549953033605802ID5910TEST STORE6007JAKARTA6304ABCD';
    private const WEBHOOK_SECRET = 'test-custom-payment-webhook-secret-2026';

    protected function setUp(): void
    {
        parent::setUp();

        BotSetting::updateOrCreate(['key' => 'qris_static_payload'], ['value' => self::SAMPLE_STATIC_QRIS]);
        BotSetting::updateOrCreate(['key' => 'listener_shared_secret'], ['value' => self::WEBHOOK_SECRET]);
    }

    private function createUser(string $role, string $username): User
    {
        $user = new User([
            'username' => $username,
            'full_name' => ucfirst($username) . ' Test',
            'email' => $username . '@example.test',
            'password' => Hash::make('secret12345'),
            'has_custom_password' => true,
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function signedListenerPost(array $payload, ?string $idempotencyKey = null)
    {
        $timestamp = (string) time();
        $rawBody = json_encode($payload);
        $signature = hash_hmac('sha256', $timestamp . '.' . $rawBody, self::WEBHOOK_SECRET);

        $headers = [
            'X-Signature' => $signature,
            'X-Timestamp' => $timestamp,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
        if ($idempotencyKey !== null) {
            $headers['X-Idempotency-Key'] = $idempotencyKey;
        }

        return $this->call('POST', '/listener/payment', [], [], [], $this->transformHeadersToServerVars($headers), $rawBody);
    }

    public function test_admin_can_create_linked_customer_invoice_with_dynamic_qris_and_notification(): void
    {
        $admin = $this->createUser('admin', 'admin_cp1');
        $customer = $this->createUser('customer', 'cust_cp1');

        $response = $this->actingAs($admin)
            ->postJson(route('admin.custom-payments.store'), [
                'target_mode' => 'customer',
                'customer_id' => $customer->id,
                'title' => 'Jasa Setup VPS SlowDNS',
                'amount' => 75000,
                'notes' => 'Termasuk konfigurasi Cloudflare NS dan OpenSSH.',
                'admin_notes' => 'RAHASIA_INTERNAL_ADMIN_001',
                'use_unique_code' => true,
                'expiry_minutes' => 1440,
                'notify_customer' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('invoice.title', 'Jasa Setup VPS SlowDNS')
            ->assertJsonPath('invoice.customer_id', $customer->id)
            ->assertJsonPath('invoice.qris_configured', true);

        $invoice = CustomPayment::firstOrFail();
        $this->assertGreaterThan(75000, $invoice->total_pay);
        $this->assertLessThanOrEqual(75999, $invoice->total_pay);
        $this->assertSame(48, strlen($invoice->public_token));
        $this->assertNotEmpty($response->json('invoice.qris_payload'));
        $this->assertStringContainsString('5405' . $invoice->total_pay, $response->json('invoice.qris_payload'));

        // Customer received in-app database notification
        $this->assertSame(1, $customer->notifications()->count());
        $notifData = $customer->notifications()->first()->data;
        $this->assertSame('custom_payment_created', $notifData['type']);
        $this->assertStringContainsString('/pay/' . $invoice->public_token, $notifData['url']);

        // Customer sees invoice in /bills, another customer does not
        $otherCustomer = $this->createUser('customer', 'cust_other');
        $this->actingAs($customer)->get(route('custom-payments.customer.index'))
            ->assertOk()
            ->assertSee($invoice->invoice_ref)
            ->assertSee('Jasa Setup VPS SlowDNS');

        $this->actingAs($otherCustomer)->get(route('custom-payments.customer.index'))
            ->assertOk()
            ->assertDontSee($invoice->invoice_ref);
    }

    public function test_guest_public_link_works_without_login_and_hides_admin_notes(): void
    {
        $admin = $this->createUser('admin', 'admin_cp2');

        $res = $this->actingAs($admin)->postJson(route('admin.custom-payments.store'), [
            'target_mode' => 'guest',
            'recipient_name' => 'Klien WA Eksternal',
            'recipient_contact' => '081234567890-PRIVATE',
            'title' => 'Order Script Kustom',
            'amount' => 120000,
            'notes' => 'Transfer sesuai total tertera.',
            'admin_notes' => 'CATATAN_SUPER_RAHASIA_ADMIN',
            'use_unique_code' => true,
            'expiry_minutes' => 60,
        ]);

        $res->assertStatus(201);
        $invoice = CustomPayment::firstOrFail();
        $this->assertNull($invoice->customer_id);

        // Guest (logged out) can open /pay/{token}
        auth()->logout();
        $publicPage = $this->get(route('custom-payments.public.show', $invoice->public_token));
        $publicPage->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee($invoice->invoice_ref)
            ->assertSee('Order Script Kustom')
            ->assertSee('Klien WA Eksternal')
            ->assertSee('Transfer sesuai total tertera.')
            ->assertDontSee('CATATAN_SUPER_RAHASIA_ADMIN')
            ->assertDontSee('081234567890-PRIVATE');

        // Guest can poll status endpoint
        $this->getJson(route('custom-payments.public.status', $invoice->public_token))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('total_pay', $invoice->total_pay);
    }

    public function test_webhook_listener_auto_confirms_custom_payment_with_idempotency(): void
    {
        $admin = $this->createUser('admin', 'admin_cp3');
        $customer = $this->createUser('customer', 'cust_cp3');

        $this->actingAs($admin)->postJson(route('admin.custom-payments.store'), [
            'target_mode' => 'customer',
            'customer_id' => $customer->id,
            'title' => 'Perpanjangan Server Dedikasi',
            'amount' => 50000,
            'use_unique_code' => true,
            'expiry_minutes' => 120,
            'notify_customer' => false,
        ])->assertStatus(201);

        $invoice = CustomPayment::firstOrFail();
        auth()->logout();

        $idempKey = 'evt-cp-unique-' . $invoice->id;
        $webhookRes = $this->signedListenerPost([
            'amount' => $invoice->total_pay,
            'source_app' => 'id.dana',
            'raw_text' => 'DANA: Pembayaran QRIS masuk Rp ' . number_format($invoice->total_pay, 0, ',', '.'),
        ], $idempKey);

        $webhookRes->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('matched_type', 'custom_payment')
            ->assertJsonPath('invoice_ref', $invoice->invoice_ref)
            ->assertJsonPath('amount', $invoice->total_pay);

        $invoice->refresh();
        $this->assertSame(CustomPayment::STATUS_PAID, $invoice->status);
        $this->assertSame('ANDROID_LISTENER:id.dana', $invoice->verified_source);
        $this->assertNotNull($invoice->paid_at);

        // Both customer & admin received paid notifications
        $this->assertSame(1, $customer->notifications()->count());
        $this->assertSame('custom_payment_paid', $customer->notifications()->first()->data['type']);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame('custom_payment_paid_admin', $admin->notifications()->first()->data['type']);

        // Replay with same idempotency key does NOT duplicate notifications
        $replayRes = $this->signedListenerPost([
            'amount' => $invoice->total_pay,
            'source_app' => 'id.dana',
        ], $idempKey);

        $replayRes->assertOk()
            ->assertJsonPath('idempotent_replay', true)
            ->assertJsonPath('invoice_ref', $invoice->invoice_ref);

        $this->assertSame(1, $customer->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());

        // Public status polling reflects paid immediately
        $this->getJson(route('custom-payments.public.status', $invoice->public_token))
            ->assertOk()
            ->assertJsonPath('status', 'paid');
    }

    public function test_webhook_listener_handles_ambiguity_reference_and_expired_invoices(): void
    {
        $admin = $this->createUser('admin', 'admin_cp4');

        // Manually insert two pending invoices with identical exact amount to test 409 ambiguity & reference disambiguation
        $invA = CustomPayment::create([
            'invoice_ref' => 'INV261218000001AAAA',
            'public_token' => str_repeat('a', 48),
            'created_by' => $admin->id,
            'title' => 'Tagihan A',
            'amount' => 33000,
            'unique_code' => 0,
            'total_pay' => 33000,
            'use_unique_code' => false,
            'status' => CustomPayment::STATUS_PENDING,
            'expires_at' => now()->addHour(),
        ]);

        $invB = CustomPayment::create([
            'invoice_ref' => 'INV261218000002BBBB',
            'public_token' => str_repeat('b', 48),
            'created_by' => $admin->id,
            'title' => 'Tagihan B',
            'amount' => 33000,
            'unique_code' => 0,
            'total_pay' => 33000,
            'use_unique_code' => false,
            'status' => CustomPayment::STATUS_PENDING,
            'expires_at' => now()->addHour(),
        ]);

        // Without reference -> 409 ambiguous
        $this->signedListenerPost([
            'amount' => 33000,
            'source_app' => 'com.bca.mobile',
        ])->assertStatus(409)
            ->assertJsonPath('status', 'ambiguous');

        // With exact invoice_ref -> resolves cleanly to invB
        $this->signedListenerPost([
            'amount' => 33000,
            'source_app' => 'com.bca.mobile',
            'reference' => $invB->invoice_ref,
        ])->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('invoice_ref', $invB->invoice_ref);

        $this->assertSame(CustomPayment::STATUS_PENDING, $invA->fresh()->status);
        $this->assertSame(CustomPayment::STATUS_PAID, $invB->fresh()->status);

        // Expired invoice must NOT be matched by webhook listener
        $expired = CustomPayment::create([
            'invoice_ref' => 'INV261218000003CCCC',
            'public_token' => str_repeat('c', 48),
            'created_by' => $admin->id,
            'title' => 'Tagihan Expired',
            'amount' => 44444,
            'unique_code' => 0,
            'total_pay' => 44444,
            'use_unique_code' => false,
            'status' => CustomPayment::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);

        $this->signedListenerPost([
            'amount' => 44444,
            'source_app' => 'id.dana',
        ])->assertStatus(404);

        $this->assertSame(CustomPayment::STATUS_EXPIRED, $expired->fresh()->status);
    }

    public function test_unique_code_avoids_collision_with_active_orders_and_topups(): void
    {
        $admin = $this->createUser('admin', 'admin_cp5');
        $customer = $this->createUser('customer', 'cust_cp5');

        Order::create([
            'order_ref' => 'ORD261218COLLISION1',
            'customer_id' => $customer->id,
            'subtotal' => 20000,
            'unique_code' => 100,
            'total_amount' => 20100,
            'status' => 'pending_payment',
            'expires_at' => now()->addMinutes(30),
        ]);

        WalletTopup::create([
            'user_id' => $customer->id,
            'topup_ref' => 'TOP261218COLLISION1',
            'amount' => 20000,
            'unique_code' => 101,
            'total_pay' => 20101,
            'payment_method' => 'qris',
            'status' => 'pending',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Exact round amount colliding with pending Order must be rejected cleanly
        $this->actingAs($admin)->postJson(route('admin.custom-payments.store'), [
            'target_mode' => 'guest',
            'title' => 'Tes Bentrok Exact',
            'amount' => 20100,
            'use_unique_code' => false,
        ])->assertStatus(422);

        // Auto unique code must avoid both 20100 and 20101
        $res = $this->actingAs($admin)->postJson(route('admin.custom-payments.store'), [
            'target_mode' => 'guest',
            'title' => 'Tes Anti Bentrok',
            'amount' => 20000,
            'use_unique_code' => true,
        ])->assertStatus(201);

        $allocatedTotal = (int) $res->json('invoice.total_pay');
        $this->assertNotSame(20100, $allocatedTotal);
        $this->assertNotSame(20101, $allocatedTotal);
    }

    public function test_admin_lifecycle_extend_cancel_manual_confirm_delete_and_role_guard(): void
    {
        $admin = $this->createUser('admin', 'admin_cp6');
        $customer = $this->createUser('customer', 'cust_cp6');

        // Non-admin cannot access admin custom payments (JSON -> 403, web -> redirect away)
        $this->actingAs($customer)
            ->getJson(route('admin.custom-payments.index'))
            ->assertStatus(403);
        $this->actingAs($customer)
            ->get(route('admin.custom-payments.index'))
            ->assertRedirect();

        // Create expired invoice -> extend reactivates it
        $expiredInv = CustomPayment::create([
            'invoice_ref' => 'INV261218EXTEND0001',
            'public_token' => str_repeat('e', 48),
            'created_by' => $admin->id,
            'title' => 'Perlu Diperpanjang',
            'amount' => 60000,
            'unique_code' => 15,
            'total_pay' => 60015,
            'use_unique_code' => true,
            'status' => CustomPayment::STATUS_EXPIRED,
            'expires_at' => now()->subHour(),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.custom-payments.extend', $expiredInv->id), ['expiry_minutes' => 1440])
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame(CustomPayment::STATUS_PENDING, $expiredInv->fresh()->status);

        // Manual confirm transitions to paid and cannot be deleted
        $this->actingAs($admin)
            ->postJson(route('admin.custom-payments.confirm', $expiredInv->id))
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame(CustomPayment::STATUS_PAID, $expiredInv->fresh()->status);

        $this->actingAs($admin)
            ->deleteJson(route('admin.custom-payments.destroy', $expiredInv->id))
            ->assertStatus(422);

        // Pending invoice -> cancel -> then destroy succeeds
        $cancelInv = CustomPayment::create([
            'invoice_ref' => 'INV261218CANCEL0001',
            'public_token' => str_repeat('f', 48),
            'created_by' => $admin->id,
            'title' => 'Akan Dibatalkan',
            'amount' => 15000,
            'unique_code' => 9,
            'total_pay' => 15009,
            'use_unique_code' => true,
            'status' => CustomPayment::STATUS_PENDING,
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.custom-payments.cancel', $cancelInv->id))
            ->assertOk();

        $this->assertSame(CustomPayment::STATUS_CANCELLED, $cancelInv->fresh()->status);

        $this->actingAs($admin)
            ->deleteJson(route('admin.custom-payments.destroy', $cancelInv->id))
            ->assertOk();

        $this->assertDatabaseMissing('custom_payments', ['id' => $cancelInv->id]);

        // Admin index page + live customer search + FinancialReportService integration
        $this->actingAs($admin)
            ->get(route('admin.custom-payments.index'))
            ->assertOk()
            ->assertSee('data-m3-island="custom-payments-kpi"', false)
            ->assertSee('data-m3-island="custom-payments-list"', false)
            ->assertSee($expiredInv->invoice_ref);

        $this->actingAs($admin)
            ->getJson(route('admin.custom-payments.customers', ['q' => 'cust_cp6']))
            ->assertOk()
            ->assertJsonFragment(['username' => 'cust_cp6']);

        $report = app(\App\Services\FinancialReportService::class)->buildReport(
            now()->startOfDay(),
            now()->endOfDay()
        );
        $this->assertSame(60000, (int) $report['pnl']['custom_payment_revenue']);
        $this->assertSame(1, (int) $report['pnl']['custom_payment_count']);
    }
}
