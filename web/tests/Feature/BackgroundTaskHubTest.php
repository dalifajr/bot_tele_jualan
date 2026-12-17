<?php

namespace Tests\Feature;

use App\Models\BackgroundTask;
use App\Models\BroadcastJob;
use App\Models\ChatMessage;
use App\Models\ComplaintCase;
use App\Models\Order;
use App\Models\PanelLicense;
use App\Models\Product;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Notifications\NewChatMessageNotification;
use App\Services\BackgroundTaskService;
use App\Services\BroadcastDeliveryService;
use App\Services\PanelLicense\PanelLicenseService;
use App\Services\VpnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class BackgroundTaskHubTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'customer', string $suffix = '1', int $wallet = 100000): User
    {
        return User::forceCreate([
            'username' => "{$role}_bg_{$suffix}",
            'full_name' => ucfirst($role) . " BG {$suffix}",
            'email' => "{$role}_bg_{$suffix}@example.com",
            'password' => bcrypt('password'),
            'role' => $role,
            'customer_wallet_balance' => $wallet,
            'is_suspended' => false,
        ]);
    }

    private function createVpnServer(): VpnServer
    {
        return VpnServer::create([
            'name' => 'SG Test Node',
            'code' => 'sg-test',
            'region' => 'SG',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://sg-test.example.test',
            'api_token' => 'tok-test-1234567890abcdef',
            'hmac_secret' => 'hmac-test-1234567890abcdef',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => true,
        ]);
    }

    public function test_layout_renders_m3_progress_ring_and_mobile_hub_sheet_for_authenticated_user(): void
    {
        $user = $this->createUser('customer', 'layout');

        $res = $this->actingAs($user)->get(route('vpn.my-accounts'));
        $res->assertOk();
        $res->assertSee('m3-notif-hub-ring', false);
        $res->assertSee('m3-notif-hub-scroll', false);
        $res->assertSee('m3DesktopTasksSection', false);
        $res->assertSee('m3MobileNotifHubModal', false);
        $res->assertSee('m3MobileTasksSection', false);
        $res->assertSee('data-m3-notif-feed="desktop"', false);
        $res->assertSee('data-m3-notif-feed="mobile"', false);
        $res->assertSee('data-m3-island="my-vpn-accounts"', false);
        $res->assertSee('js/m3-task-hub.js', false);

        // /notifications page uses unified M3 card layout & island
        $notifPage = $this->actingAs($user)->get(route('notifications.index'));
        $notifPage->assertOk();
        $notifPage->assertSee('data-m3-island="notifications-page-list"', false);
    }

    public function test_admin_vpn_partial_refresh_and_secondary_non_blocking_actions(): void
    {
        $admin = $this->createUser('admin', 'admops');
        $ownerA = $this->createUser('customer', 'ownA');
        $ownerB = $this->createUser('customer', 'ownB');
        $server = $this->createVpnServer();

        $account = VpnAccount::create([
            'user_id' => $ownerA->id,
            'vpn_server_id' => $server->id,
            'protocol' => 'vmess',
            'username' => 'admbg01',
            'quota_gb' => 50,
            'ip_limit' => 2,
            'expired_at' => now()->addDays(20),
            'status' => 'active',
        ]);

        // 1. Partial refresh fast-path renders islands cleanly
        $partial = $this->actingAs($admin)
            ->withHeaders(['X-M3-Partial-Refresh' => '1', 'X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.vpn-accounts.index', ['tab' => 'accounts']));
        $partial->assertOk();
        $partial->assertSee('data-m3-island="admin-vpn-stats"', false);
        $partial->assertSee('data-m3-island="admin-vpn-accounts"', false);
        $partial->assertSee('data-m3-island="admin-vpn-servers"', false);

        // 2. Non-blocking updateInfo, transferOwner, and notifyExpiring
        $vpnMock = Mockery::mock(VpnService::class)->makePartial();
        $vpnMock->shouldReceive('updateAccountInfo')->once()->andReturn(['success' => true, 'message' => 'Updated']);
        $this->app->instance(VpnService::class, $vpnMock);

        $headers = ['X-M3-Background-Task' => '1', 'Accept' => 'application/json'];

        $this->actingAs($admin)
            ->withHeaders($headers)
            ->post(route('admin.vpn-accounts.update-info', $account->id), [
                'expiry_mode' => 'keep',
                'ip_limit' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('task.type', 'admin_vpn_update_info')
            ->assertJsonPath('task.status', 'completed');

        $this->actingAs($admin)
            ->withHeaders($headers)
            ->post(route('admin.vpn-accounts.transfer-owner', $account->id), [
                'target_user_id' => $ownerB->id,
                'notify_new_owner' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $account->refresh();
        $this->assertSame($ownerB->id, (int) $account->user_id);

        $this->actingAs($admin)
            ->withHeaders($headers)
            ->post(route('admin.vpn-accounts.notify-expiring', $account->id))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_tasks_api_isolation_dismiss_and_stale_timeout(): void
    {
        $userA = $this->createUser('customer', 'a');
        $userB = $this->createUser('customer', 'b');
        $svc = app(BackgroundTaskService::class);

        $running = $svc->start($userA->id, 'vpn_create', 'Membuat VPN alpha', 'Menghubungi VPS...');
        $done = $svc->start($userA->id, 'vpn_sync', 'Sync VPN beta', 'Proses...');
        $svc->complete($done, 'Selesai sync');

        // Stale task (> 10 minutes old) should auto-transition to failed on list
        $stale = $svc->start($userA->id, 'vpn_delete', 'Hapus VPN lama', 'Proses...');
        $stale->forceFill(['updated_at' => now()->subMinutes(15)])->save();

        // User A sees 1 active + 2 finished (done + stale failed)
        $resA = $this->actingAs($userA)->getJson(route('tasks.active'));
        $resA->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('active_count', 1);

        $stale->refresh();
        $this->assertSame(BackgroundTask::STATUS_FAILED, $stale->status);

        // User B cannot see or dismiss User A's task
        $resB = $this->actingAs($userB)->getJson(route('tasks.active'));
        $resB->assertOk()->assertJsonPath('active_count', 0)->assertJsonCount(0, 'tasks');

        $this->actingAs($userB)
            ->postJson(route('tasks.dismiss', ['publicId' => $done->public_id]))
            ->assertNotFound();

        // User A dismisses completed tasks
        $this->actingAs($userA)
            ->postJson(route('tasks.dismiss-completed'))
            ->assertOk()
            ->assertJsonPath('dismissed', 2);

        $this->actingAs($userA)->getJson(route('tasks.active'))
            ->assertOk()
            ->assertJsonPath('active_count', 1)
            ->assertJsonCount(1, 'tasks')
            ->assertJsonPath('tasks.0.id', $running->public_id);
    }

    public function test_customer_vpn_suspend_unsuspend_and_delete_return_non_blocking_json_and_track_tasks(): void
    {
        $user = $this->createUser('customer', 'ops');
        $server = $this->createVpnServer();

        $account = VpnAccount::create([
            'user_id' => $user->id,
            'vpn_server_id' => $server->id,
            'protocol' => 'ssh',
            'username' => 'userbg01',
            'password' => 'pass123',
            'quota_gb' => 0,
            'ip_limit' => 2,
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $vpnMock = Mockery::mock(VpnService::class)->makePartial();
        $vpnMock->shouldReceive('suspendAccount')->once()->andReturn(['success' => true, 'message' => 'Suspended']);
        $vpnMock->shouldReceive('unsuspendAccount')->once()->andReturn(['success' => true, 'message' => 'Active']);
        $vpnMock->shouldReceive('deleteAccount')->once()->andReturnUsing(function (VpnAccount $acc) {
            $acc->delete();
            return ['success' => true, 'message' => 'Deleted'];
        });
        $this->app->instance(VpnService::class, $vpnMock);

        $headers = ['X-M3-Background-Task' => '1', 'Accept' => 'application/json'];

        $this->actingAs($user)
            ->withHeaders($headers)
            ->post(route('vpn.suspend', $account->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('task.type', 'vpn_suspend')
            ->assertJsonPath('task.status', 'completed');

        $this->actingAs($user)
            ->withHeaders($headers)
            ->post(route('vpn.unsuspend', $account->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('task.type', 'vpn_unsuspend')
            ->assertJsonPath('task.status', 'completed');

        $this->actingAs($user)
            ->withHeaders($headers)
            ->delete(route('vpn.destroy', $account->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('task.type', 'vpn_delete')
            ->assertJsonPath('task.status', 'completed');

        $this->assertSame(
            3,
            BackgroundTask::where('user_id', $user->id)->where('status', BackgroundTask::STATUS_COMPLETED)->count()
        );
    }

    public function test_checkout_instant_vpn_wallet_returns_non_blocking_json_with_completed_task(): void
    {
        $user = $this->createUser('customer', 'chk', 150000);
        $server = $this->createVpnServer();

        $product = Product::create([
            'name' => 'SSH SG 30 Hari',
            'description' => 'Paket VPN SSH SG',
            'price' => 15000,
            'is_vpn' => true,
            'vpn_protocol' => 'ssh',
            'vpn_protocols' => ['ssh'],
            'vpn_duration_days' => 30,
            'vpn_ip_limit' => 2,
            'vpn_server_id' => $server->id,
            'is_suspended' => false,
        ]);

        Http::fake([
            'https://sg-test.example.test/*' => Http::response([
                'success' => true,
                'available' => true,
                'exists' => false,
                'data' => [
                    'available' => true,
                    'exists' => false,
                    'username' => 'chkuser01',
                    'protocol' => 'ssh',
                    'domain' => 'sg-test.example.test',
                    'formatted_text' => 'SSH Ready',
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user)
            ->withHeaders(['X-M3-Background-Task' => '1', 'Accept' => 'application/json'])
            ->post(route('checkout.store', $product->id), [
                'quantity' => 1,
                'payment_method' => 'wallet',
                'vpn_protocol' => 'ssh',
                'vpn_username' => 'chkuser01',
                'vpn_password' => 'secret123',
                'vpn_days' => 30,
                'vpn_ip_limit' => 2,
                'vpn_server_id' => $server->id,
                'vpn_sni_mode' => '3',
            ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('task.type', 'checkout_vpn')
            ->assertJsonPath('task.status', 'completed');

        $this->assertNotEmpty($res->json('redirect_url'));
        $this->assertDatabaseHas('background_tasks', [
            'user_id' => $user->id,
            'type' => 'checkout_vpn',
            'status' => BackgroundTask::STATUS_COMPLETED,
        ]);
    }

    public function test_panel_remote_update_creates_and_advances_background_task_progress(): void
    {
        $admin = $this->createUser('admin', 'lic');

        $license = PanelLicense::create([
            'license_key' => 'PXR-BG-TEST-0001',
            'label' => 'VPS Batam ARM64',
            'status' => 'active',
            'allowed_ip' => '168.110.211.43',
            'push_domain' => 'dev.serverope.tech',
            'push_secret' => 'secret-hmac-key-test-123456',
            'watermark_code' => 'PXR-WM-BGTEST000001',
        ]);

        $mockLicSvc = Mockery::mock(PanelLicenseService::class)->makePartial();
        $mockLicSvc->shouldReceive('triggerRemoteUpdate')->once()->andReturn([
            'ok' => true,
            'target' => 'dev.serverope.tech',
            'data' => [
                'job_id' => 'upd_test_999',
                'state' => 'running',
                'already_running' => false,
            ],
        ]);
        $mockLicSvc->shouldReceive('fetchRemoteUpdateLog')
            ->twice()
            ->andReturn(
                [
                    'ok' => true,
                    'data' => [
                        'job_id' => 'upd_test_999',
                        'state' => 'running',
                        'exit_code' => null,
                        'chunk' => "[update][14:00:01] [4/10] Sinkronisasi konfigurasi runtime...\n",
                        'next_offset' => 64,
                        'version' => 'v2026.12.13-01',
                    ],
                ],
                [
                    'ok' => true,
                    'data' => [
                        'job_id' => 'upd_test_999',
                        'state' => 'done',
                        'exit_code' => 0,
                        'chunk' => "[update][14:00:10] [10/10] Selesai!\n",
                        'next_offset' => 128,
                        'version' => 'v2026.12.13-01',
                    ],
                ]
            );
        $this->app->instance(PanelLicenseService::class, $mockLicSvc);

        // 1. Trigger remote update
        $startRes = $this->actingAs($admin)->postJson(route('admin.panel-licenses.remote-update', $license->id));
        $startRes->assertStatus(202)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('job_id', 'upd_test_999')
            ->assertJsonPath('task.type', 'panel_remote_update')
            ->assertJsonPath('task.status', 'running');

        // 2. First poll -> step [4/10] (progress = 38%)
        $this->actingAs($admin)
            ->getJson(route('admin.panel-licenses.remote-update.log', [$license->id, 'upd_test_999']) . '?offset=0')
            ->assertOk()
            ->assertJsonPath('state', 'running');

        $task = BackgroundTask::where('user_id', $admin->id)->where('type', 'panel_remote_update')->firstOrFail();
        $this->assertSame(38, (int) $task->progress);
        $this->assertStringContainsString('[4/10]', (string) $task->step_message);

        // 3. Second poll -> done (progress = 100%, completed)
        $this->actingAs($admin)
            ->getJson(route('admin.panel-licenses.remote-update.log', [$license->id, 'upd_test_999']) . '?offset=64')
            ->assertOk()
            ->assertJsonPath('state', 'done');

        $task->refresh();
        $this->assertSame(BackgroundTask::STATUS_COMPLETED, $task->status);
        $this->assertSame(100, (int) $task->progress);
    }

    public function test_live_notification_pulse_returns_fresh_badges_and_isolates_users(): void
    {
        $admin = $this->createUser('admin', 'pulseadm');
        $customer = $this->createUser('customer', 'pulsecust');
        $other = $this->createUser('customer', 'pulseother');

        // Create unread chat message to admin + Laravel notification
        ChatMessage::create([
            'sender_id' => $customer->id,
            'receiver_id' => $admin->id,
            'message' => 'Halo admin, cek pesanan saya',
            'is_read' => false,
        ]);
        $admin->notify(new NewChatMessageNotification('Halo admin, cek pesanan saya', $customer->full_name, $customer->id));

        Order::create([
            'order_ref' => 'ORD-PULSE-001',
            'customer_id' => $customer->id,
            'subtotal' => 10000,
            'discount_amount' => 0,
            'unique_code' => 123,
            'total_amount' => 10123,
            'status' => 'pending_payment',
        ]);

        // Admin receives exact live pulse counts + formatted notification
        $adminRes = $this->actingAs($admin)->getJson(route('notifications.live-pulse'));
        $adminRes->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('badges.unreadChatsCount', 1)
            ->assertJsonPath('badges.adminOrdersCount', 1)
            ->assertJsonPath('notifications.0.type', 'pesan_baru')
            ->assertJsonPath('notifications.0.contact_id', $customer->id);
        $this->assertNotEmpty($adminRes->json('latest_id'));

        // Customer 'other' receives ZERO unread notifications and ZERO admin badge leakage
        $otherRes = $this->actingAs($other)->getJson(route('notifications.live-pulse'));
        $otherRes->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonPath('badges.unreadChatsCount', 0)
            ->assertJsonPath('badges.adminOrdersCount', 0)
            ->assertJsonPath('badges.adminComplaintsCount', 0)
            ->assertJsonCount(0, 'notifications');
    }

    public function test_layout_renders_live_badge_anchors_pulse_config_and_flash_meta(): void
    {
        $admin = $this->createUser('admin', 'anchors');

        $res = $this->actingAs($admin)
            ->withSession(['success' => 'Data berhasil disimpan tanpa reload!'])
            ->get(route('notifications.index'));

        $res->assertOk();
        $res->assertSee('data-m3-nav-badge="unreadChatsCount"', false);
        $res->assertSee('data-m3-nav-badge="adminOrdersCount"', false);
        $res->assertSee('data-m3-nav-badge="adminComplaintsCount"', false);
        $res->assertSee('data-m3-nav-badge="pendingPayoutsCount"', false);
        $res->assertSee('livePulseUrl', false);
        $res->assertSee('initialNotifIds', false);
        $res->assertSee('name="m3-flash-success"', false);
        $res->assertSee('Data berhasil disimpan tanpa reload!', false);
    }

    public function test_broadcast_progress_tracks_in_background_task_hub_on_deliver_and_cancel(): void
    {
        config(['telegram.bot_token' => 'test-bot-token-123']);

        $admin = $this->createUser('admin', 'bcadm');
        $cust1 = $this->createUser('customer', 'bccust1');
        $cust1->forceFill(['telegram_id' => '1110001'])->save();
        $cust2 = $this->createUser('customer', 'bccust2');
        $cust2->forceFill(['telegram_id' => '1110002'])->save();

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
            '*' => Http::response(['ok' => true], 200),
        ]);

        // 1. Create pending BroadcastJob + register BackgroundTask via service (mirrors startBroadcast)
        $job = BroadcastJob::create([
            'message' => 'Promo Akhir Pekan!',
            'total_targets' => 2,
            'web_target_count' => 3,
            'sent_count' => 0,
            'failed_count' => 0,
            'status' => 'pending',
            'admin_id' => $admin->id,
            'is_read' => false,
            'enable_read_button' => false,
        ]);

        $taskSvc = app(BackgroundTaskService::class);
        $bgTask = $taskSvc->start(
            $admin->id,
            'broadcast_send',
            'Mengirim Broadcast (2 penerima)',
            'Memulai pengiriman...',
            route('admin.broadcast.index'),
            'Lihat Broadcast',
            ['broadcast_job_id' => $job->id, 'total_targets' => 2],
            2
        );
        $this->assertNotNull($bgTask);

        // Active tasks API reconciles running broadcast task cleanly
        $this->actingAs($admin)->getJson(route('tasks.active'))
            ->assertOk()
            ->assertJsonPath('active_count', 1)
            ->assertJsonPath('tasks.0.type', 'broadcast_send');

        // 2. Deliver broadcast -> task completes at 100%
        $delivery = app(BroadcastDeliveryService::class)->deliver((int) $job->id);
        $this->assertSame('success', $delivery['status']);
        $this->assertSame(2, $delivery['sent']);

        $bgTask->refresh();
        $this->assertSame(BackgroundTask::STATUS_COMPLETED, $bgTask->status);
        $this->assertSame(100, (int) $bgTask->progress);

        // 3. Cancel active broadcast -> task transitions immediately to failed
        $job2 = BroadcastJob::create([
            'message' => 'Broadcast Dibatalkan',
            'total_targets' => 10,
            'sent_count' => 3,
            'failed_count' => 0,
            'status' => 'processing',
            'admin_id' => $admin->id,
            'is_read' => false,
            'enable_read_button' => false,
        ]);
        $bgTask2 = $taskSvc->start(
            $admin->id,
            'broadcast_send',
            'Mengirim Broadcast (10 penerima)',
            'Terkirim 3/10...',
            route('admin.broadcast.index'),
            'Lihat Broadcast',
            ['broadcast_job_id' => $job2->id, 'total_targets' => 10],
            30
        );

        $this->actingAs($admin)
            ->postJson(route('admin.broadcast.cancel', $job2->id))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $bgTask2->refresh();
        $this->assertSame(BackgroundTask::STATUS_FAILED, $bgTask2->status);
    }

    public function test_chat_soft_contact_switching_markup_and_fetch_messages_contact_metadata(): void
    {
        $admin = $this->createUser('admin', 'chatadm');
        $customer = $this->createUser('customer', 'chatcust');

        ChatMessage::create([
            'sender_id' => $customer->id,
            'receiver_id' => $admin->id,
            'message' => 'Halo admin, tes pindah kontak tanpa reload',
            'is_read' => false,
        ]);

        // Opening /chat without ?contact_id still renders active thread container & contact soft-switch hooks
        $listPage = $this->actingAs($admin)->get(route('chat.index'));
        $listPage->assertOk();
        $listPage->assertSee('id="chatContactsPane"', false);
        $listPage->assertSee('id="chatThreadPane"', false);
        $listPage->assertSee('id="chatActiveThread"', false);
        $listPage->assertSee('id="chatEmptyState"', false);
        $listPage->assertSee('chat-contact-link', false);
        $listPage->assertSee('data-contact-id="' . $customer->id . '"', false);
        $listPage->assertSee('window.switchChatContact', false);

        // Fetch messages JSON returns rich contact metadata and marks unread messages as read
        $msgRes = $this->actingAs($admin)->getJson('/chat/messages/' . $customer->id);
        $msgRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('contact.id', $customer->id)
            ->assertJsonPath('contact.name', $customer->full_name)
            ->assertJsonPath('contact.role_label', 'Customer')
            ->assertJsonCount(1, 'messages');

        $this->assertSame(
            0,
            ChatMessage::where('sender_id', $customer->id)->where('receiver_id', $admin->id)->where('is_read', false)->count()
        );
    }

    public function test_admin_and_seller_paginated_tables_render_soft_pagination_islands(): void
    {
        $admin = $this->createUser('admin', 'isladm');
        $seller = $this->createUser('seller', 'islsel');

        $this->actingAs($admin)->get(route('admin.stock.index'))
            ->assertOk()
            ->assertSee('data-m3-island="admin-stock-table"', false)
            ->assertSee('data-m3-island="admin-stock-modals"', false);

        $this->actingAs($admin)->get(route('admin.sellers.index'))
            ->assertOk()
            ->assertSee('data-m3-island="admin-sellers-table"', false)
            ->assertSee('data-m3-island="admin-sellers-modals"', false);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-m3-island="admin-users-table"', false)
            ->assertSee('data-m3-island="admin-users-modals"', false);

        $this->actingAs($admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('data-m3-island="admin-products-list"', false)
            ->assertSee('data-m3-island="admin-products-modals"', false);

        $this->actingAs($admin)->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('data-m3-island="admin-withdrawals-table"', false);

        $this->actingAs($seller)->get(route('seller.finance.index'))
            ->assertOk()
            ->assertSee('data-m3-island="seller-finance-withdrawals"', false)
            ->assertSee('data-m3-island="seller-finance-held"', false);
    }

    public function test_desktop_collapsible_sidebar_rail_markup_and_css_are_present(): void
    {
        $admin = $this->createUser('admin', 'railadm');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="desktopSidebarToggle"', false)
            ->assertSee('id="m3RailRoleToggleBtn"', false)
            ->assertSee('m3-rail-footer-btn', false)
            ->assertSee('m3-sidebar-collapsed', false)
            ->assertSee('m3-static-badge', false)
            ->assertDontSee('cfcNavCollapseBtn', false);

        $css = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('--sidebar-rail-width: 76px;', $css);
        $this->assertStringContainsString('--sidebar-current-width: var(--sidebar-rail-width);', $css);
        $this->assertStringContainsString('.m3-rail-tooltip', $css);
        $this->assertStringNotContainsString('.app-container.sidebar-collapsed .sidebar .menu-group:last-child', $css);
    }
}
