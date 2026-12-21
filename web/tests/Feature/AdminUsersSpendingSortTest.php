<?php

namespace Tests\Feature;

use App\Models\CustomPayment;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersSpendingSortTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::forceCreate([
            'username' => 'admin_spend',
            'full_name' => 'Admin Utama',
            'email' => 'admin_spend@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'telegram_id' => '99001122',
            'is_suspended' => false,
            'customer_wallet_balance' => 10000,
        ]);
    }

    private function createCustomer(string $username, string $fullName, int $walletBalance = 0, ?int $daysAgo = null): User
    {
        $user = User::forceCreate([
            'username' => $username,
            'full_name' => $fullName,
            'email' => "{$username}@example.com",
            'password' => Hash::make('password'),
            'role' => 'customer',
            'telegram_id' => (string) random_int(10000000, 99999999),
            'is_suspended' => false,
            'customer_wallet_balance' => $walletBalance,
        ]);

        if ($daysAgo !== null) {
            $user->created_at = now()->subDays($daysAgo);
            $user->save();
        }

        return $user;
    }

    private function createOrder(User $customer, int $amount, string $status = 'delivered', ?string $ref = null): Order
    {
        return Order::create([
            'order_ref' => $ref ?: ('ORD-' . strtoupper(bin2hex(random_bytes(4)))),
            'customer_id' => $customer->id,
            'subtotal' => $amount,
            'unique_code' => 0,
            'total_amount' => $amount,
            'status' => $status,
            'paid_at' => $status === 'delivered' ? now() : null,
            'delivered_at' => $status === 'delivered' ? now() : null,
        ]);
    }

    public function test_admin_users_can_sort_by_highest_spending_without_double_counting_or_invalid_orders(): void
    {
        // Sultan: 200k delivered order + 50k wallet VPN-RENEW - 10k VPN-RENEW-REFUND + 60k paid custom payment = 300k
        // Plus non-counted: 500k pending order, 400k cancelled order, 300k soft-deleted delivered order,
        // and 200k wallet purchase with ref VPN-ABC (already counted in delivered Order -> must NOT double-count!)
        $sultan = $this->createCustomer('sultan_user', 'Sultan Pembeli', 5000, 10);
        $this->createOrder($sultan, 200000, 'delivered', 'VPN-ABC123');
        $this->createOrder($sultan, 500000, 'pending_payment');
        $this->createOrder($sultan, 400000, 'cancelled');
        $deletedOrder = $this->createOrder($sultan, 300000, 'delivered');
        $deletedOrder->delete();

        // Wallet purchase corresponding to VPN-ABC123 (must NOT be double counted)
        WalletTransaction::create([
            'user_id' => $sultan->id,
            'type' => 'debit',
            'category' => 'purchase',
            'amount' => 200000,
            'balance_before' => 250000,
            'balance_after' => 50000,
            'reference' => 'VPN-ABC123',
            'description' => 'Buat Akun VPN',
        ]);
        // Wallet VPN renewal (+50k) and partial failed refund (-10k) -> net +40k
        WalletTransaction::create([
            'user_id' => $sultan->id,
            'type' => 'debit',
            'category' => 'purchase',
            'amount' => 50000,
            'balance_before' => 50000,
            'balance_after' => 0,
            'reference' => 'VPN-RENEW-10',
            'description' => 'Perpanjang VPN',
        ]);
        WalletTransaction::create([
            'user_id' => $sultan->id,
            'type' => 'credit',
            'category' => 'refund',
            'amount' => 10000,
            'balance_before' => 0,
            'balance_after' => 10000,
            'reference' => 'VPN-RENEW-REFUND-10',
            'description' => 'Refund gagal perpanjang VPN',
        ]);
        // Paid custom payment (+60k) + pending custom payment (must NOT count)
        CustomPayment::create([
            'invoice_ref' => 'INV-PAID-01',
            'public_token' => 'tok_paid_01',
            'created_by' => $this->admin->id,
            'customer_id' => $sultan->id,
            'title' => 'Lisensi Panel',
            'amount' => 60000,
            'unique_code' => 123,
            'total_pay' => 60123,
            'status' => CustomPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);
        CustomPayment::create([
            'invoice_ref' => 'INV-PEND-02',
            'public_token' => 'tok_pend_02',
            'created_by' => $this->admin->id,
            'customer_id' => $sultan->id,
            'title' => 'Tagihan Belum Lunas',
            'amount' => 999000,
            'unique_code' => 124,
            'total_pay' => 999124,
            'status' => CustomPayment::STATUS_PENDING,
        ]);

        // Mid spender: 150k delivered across 3 orders
        $mid = $this->createCustomer('mid_user', 'Mid Pembeli', 90000, 5);
        $this->createOrder($mid, 50000, 'delivered');
        $this->createOrder($mid, 50000, 'delivered');
        $this->createOrder($mid, 50000, 'delivered');

        // Zero spender
        $zero = $this->createCustomer('zero_user', 'Zero Pembeli', 120000, 1);

        $res = $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'customer', 'sort' => 'spending_desc']));

        $res->assertOk();
        $res->assertSee('Spending Terbanyak');
        $res->assertSee('Rp 300.000');
        $res->assertSee('Rp 150.000');

        $paginated = $res->viewData('users');
        $orderedUsernames = $paginated->getCollection()->pluck('username')->values()->all();
        $this->assertSame(['sultan_user', 'mid_user', 'zero_user'], $orderedUsernames);

        $first = $paginated->getCollection()->first();
        $this->assertSame(300000, (int) $first->total_spending);
        $this->assertSame(1, (int) $first->delivered_orders_count);
        $this->assertSame(40000, (int) $first->vpn_renew_spending);
        $this->assertSame(60000, (int) $first->custom_payment_spending);
    }

    public function test_admin_users_supports_spending_asc_orders_desc_wallet_desc_and_preserves_query_string_on_pagination(): void
    {
        $uHighSpend = $this->createCustomer('high_spend', 'High Spend', 10000, 3);
        $this->createOrder($uHighSpend, 500000, 'delivered');

        $uManyOrders = $this->createCustomer('many_orders', 'Many Orders', 20000, 2);
        $this->createOrder($uManyOrders, 10000, 'delivered');
        $this->createOrder($uManyOrders, 10000, 'delivered');
        $this->createOrder($uManyOrders, 10000, 'delivered');

        $uHighWallet = $this->createCustomer('high_wallet', 'High Wallet', 950000, 1);

        // orders_desc -> many_orders first
        $resOrders = $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'customer', 'sort' => 'orders_desc']));
        $resOrders->assertOk();
        $this->assertSame(
            ['many_orders', 'high_spend', 'high_wallet'],
            $resOrders->viewData('users')->getCollection()->pluck('username')->values()->all()
        );

        // wallet_desc -> high_wallet first
        $resWallet = $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'customer', 'sort' => 'wallet_desc']));
        $resWallet->assertOk();
        $this->assertSame(
            ['high_wallet', 'many_orders', 'high_spend'],
            $resWallet->viewData('users')->getCollection()->pluck('username')->values()->all()
        );

        // spending_asc -> high_wallet (0) first
        $resAsc = $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'customer', 'sort' => 'spending_asc']));
        $resAsc->assertOk();
        $this->assertSame(
            ['high_wallet', 'many_orders', 'high_spend'],
            $resAsc->viewData('users')->getCollection()->pluck('username')->values()->all()
        );

        // Create extra customers to trigger page 2 & verify pagination retains sort + role query string
        for ($i = 1; $i <= 10; $i++) {
            $this->createCustomer("extra_cust_{$i}", "Extra {$i}", 0, 20 + $i);
        }

        $resPaged = $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'customer', 'sort' => 'spending_desc']));
        $resPaged->assertOk();
        $nextUrl = (string) $resPaged->viewData('users')->nextPageUrl();
        $this->assertStringContainsString('sort=spending_desc', $nextUrl);
        $this->assertStringContainsString('role=customer', $nextUrl);
    }

    public function test_admin_users_export_respects_spending_sort_and_succeeds(): void
    {
        $top = $this->createCustomer('top_exp', 'Top Export', 25000, 2);
        $this->createOrder($top, 350000, 'delivered');

        $res = $this->actingAs($this->admin)
            ->post(route('admin.users.export', ['role' => 'customer', 'sort' => 'spending_desc']), [
                'password' => 'secret123',
            ]);

        $res->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $res->headers->get('content-type')
        );
    }
}
