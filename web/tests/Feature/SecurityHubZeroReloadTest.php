<?php

namespace Tests\Feature;

use App\Models\BotSetting;
use App\Models\FirewallRule;
use App\Models\LoginLog;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHubZeroReloadTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role = 'customer'): User
    {
        $user = new User([
            'username' => $username,
            'full_name' => ucfirst($username),
            'email' => $username . '@example.test',
            'password' => Hash::make('StrongPass123!'),
            'has_custom_password' => true,
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_security_hub_renders_granular_islands_safe_triggers_and_soft_filters(): void
    {
        $admin = $this->makeUser('sec_admin_1', 'admin');
        $attackerUser = $this->makeUser('sec_target_1', 'customer');

        // Include single quote payload in username_or_email to prove zero inline-JS breakage
        LoginLog::create([
            'user_id' => $attackerUser->id,
            'username_or_email' => "admin' OR 1=1--",
            'ip_address' => '198.51.100.42',
            'is_successful' => false,
            'device_type' => 'Desktop',
            'browser' => 'Chrome',
            'location' => 'Jakarta, ID',
        ]);

        FirewallRule::create([
            'type' => 'ip',
            'value' => '203.0.113.9',
            'reason' => 'Test rule',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.security.firewall'))
            ->assertOk()
            ->assertSee('data-m3-island="sec-hub-header-badges"', false)
            ->assertSee('data-m3-island="sec-hub-kpis"', false)
            ->assertSee('data-m3-island="sec-hub-badge-firewall"', false)
            ->assertSee('data-m3-island="admin-security-logs-table"', false)
            ->assertSee('data-m3-island="admin-security-firewall-table"', false)
            ->assertSee('data-m3-island="sec-hub-threats"', false)
            ->assertSee('data-m3-island="sec-hub-sessions"', false)
            ->assertSee('data-m3-island="sec-hub-posture-badges"', false)
            ->assertSee('data-m3-island="sec-hub-audit-events"', false)
            ->assertSee('data-m3-soft-form="true"', false)
            ->assertSee('data-sec-soft-filter="true"', false)
            ->assertSee('data-sec-block-trigger="1"', false)
            ->assertSee('data-confirm-destructive="true"', false)
            ->assertDontSee('onchange="this.form.submit()"', false)
            ->assertDontSee('onclick="openUnifiedBlockModal(', false);
    }

    public function test_firewall_controller_actions_return_zero_reload_json_and_validate_formats(): void
    {
        $admin = $this->makeUser('sec_admin_2', 'admin');
        $victim = $this->makeUser('sec_victim_2', 'customer');
        $victim->is_suspended = true;
        $victim->suspension_reason = 'Spam test';
        $victim->save();

        $session = UserSession::create([
            'user_id' => $victim->id,
            'session_id' => 'sess_test_' . uniqid(),
            'ip_address' => '198.51.100.70',
            'device_label' => 'Chrome Desktop',
            'location_label' => 'Jakarta, ID',
            'last_active_at' => now(),
        ]);

        $headers = ['X-M3-Partial-Refresh' => '1'];

        // 1. Invalid IP returns 422 JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.store'), [
                'type' => 'ip',
                'value' => 'not-an-ip',
                'duration_days' => 7,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 2. Valid IP rule creation returns 200 JSON
        $storeRes = $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.store'), [
                'type' => 'ip',
                'value' => '203.0.113.55',
                'duration_days' => 7,
                'reason' => 'Scraper',
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'ok' => true]);

        $ruleId = (int) $storeRes->json('rule_id');
        $this->assertGreaterThan(0, $ruleId);

        // 3. Toggle rule via JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.toggle', $ruleId))
            ->assertOk()
            ->assertJson(['success' => true, 'is_active' => false]);

        // 4. Auto-block via JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.auto-block'), ['threshold' => 5, 'duration_days' => 7])
            ->assertOk()
            ->assertJson(['success' => true]);

        // 5. Revoke session via JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.revoke-session', $session->id))
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertNotNull($session->fresh()->revoked_at);

        // 6. Unsuspend user via JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.unsuspend', $victim->id))
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertFalse((bool) $victim->fresh()->is_suspended);

        // 7. Update anti-spam policy via JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.security.firewall.policy'), ['spam_registration_threshold' => 9])
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertSame('9', BotSetting::where('key', 'spam_registration_threshold')->value('value'));

        // 8. Delete rule via JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->delete(route('admin.security.firewall.destroy', $ruleId))
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('firewall_rules', ['id' => $ruleId]);
    }

    public function test_unified_block_unblock_and_reset_return_json_and_sync_firewall_rules(): void
    {
        $admin = $this->makeUser('sec_admin_3', 'admin');
        $customer = $this->makeUser('sec_cust_3', 'customer');
        $headers = ['X-M3-Partial-Refresh' => '1'];

        // Admin cannot suspend own account
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.logins.unified-block'), [
                'user_id' => $admin->id,
                'suspend_account' => 1,
                'duration' => 7,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Unified block IP + suspend customer syncs FirewallRule
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.logins.unified-block'), [
                'ip_address' => '198.51.100.99',
                'user_id' => $customer->id,
                'block_ip' => 1,
                'block_device' => 0,
                'suspend_account' => 1,
                'duration' => 30,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertTrue(Cache::has('blocked_ip:198.51.100.99'));
        $this->assertDatabaseHas('firewall_rules', [
            'type' => 'ip',
            'value' => '198.51.100.99',
            'is_active' => true,
        ]);
        $this->assertTrue((bool) $customer->fresh()->is_suspended);

        // Unified unblock IP + unsuspend customer deactivates FirewallRule
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.logins.unified-unblock'), [
                'ip_address' => '198.51.100.99',
                'user_id' => $customer->id,
                'unblock_ip' => 1,
                'unblock_device' => 0,
                'unsuspend_account' => 1,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertFalse(Cache::has('blocked_ip:198.51.100.99'));
        $this->assertDatabaseHas('firewall_rules', [
            'type' => 'ip',
            'value' => '198.51.100.99',
            'is_active' => false,
        ]);
        $this->assertFalse((bool) $customer->fresh()->is_suspended);

        // Reset all blocks returns JSON
        $this->actingAs($admin)->withHeaders($headers)
            ->post(route('admin.logins.unblock-all-devices'))
            ->assertOk()
            ->assertJson(['success' => true]);
    }
}
