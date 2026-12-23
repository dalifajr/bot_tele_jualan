<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Services\VpnService;
use App\Support\SystemTimezone;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VpnExpiryTimezoneSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        DB::table('bot_settings')->updateOrInsert(
            ['key' => 'system_timezone'],
            ['value' => 'Asia/Jakarta']
        );
        SystemTimezone::forgetCache();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_parse_remote_expiry_date_stays_on_same_calendar_day_in_wib_not_next_day(): void
    {
        // App timezone is UTC, active system timezone is Asia/Jakarta (+7)
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', SystemTimezone::active());

        $parsed = VpnService::parseRemoteExpiryDate('2026-12-24');
        $this->assertNotNull($parsed);
        $this->assertSame('2026-12-24 23:59:59', $parsed->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-24 16:59:59', $parsed->copy()->timezone('UTC')->format('Y-m-d H:i:s'));

        $user = User::forceCreate([
            'full_name' => 'Mang Bawong',
            'username' => 'mangbawong_web',
            'email' => 'mangbawong@example.com',
            'password' => bcrypt('secret123'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $acc = VpnAccount::create([
            'user_id' => $user->id,
            'protocol' => 'vmess',
            'username' => 'mangbawong',
            'status' => 'active',
            'expired_at' => $parsed,
        ]);

        // Reload from DB and verify HasSystemTimezone displays exact VPS date (24 Dec, NOT 25 Dec!)
        $fresh = $acc->fresh();
        $this->assertSame('24 Dec 2026', $fresh->expired_at->format('d M Y'));
        $this->assertSame('23:59:59', $fresh->expired_at->format('H:i:s'));
        $this->assertSame('2026-12-24 16:59:59', DB::table('vpn_accounts')->where('id', $acc->id)->value('expired_at'));
    }

    public function test_expiry_highlight_shows_exact_days_and_hours_without_misleading_ceil(): void
    {
        // Freeze time at 2026-12-23 14:00:00 WIB (33h 59m before 2026-12-24 23:59:59 WIB)
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 14, 0, 0, 'Asia/Jakarta')->timezone('UTC'));

        $acc = new VpnAccount([
            'protocol' => 'vmess',
            'username' => 'mangbawong',
            'status' => 'active',
            'expired_at' => VpnService::parseRemoteExpiryDate('2026-12-24'),
        ]);

        $hl = $acc->getExpiryHighlight();
        $this->assertSame('warning', $hl['level']);
        $this->assertSame('Sisa 1 hari 9 jam', $hl['label']);
        $this->assertSame('2026-12-25 00:00:00', $hl['auto_suspend_at']->format('Y-m-d H:i:s'));
        $this->assertSame('WIB', $hl['tz_abbr']);
    }

    public function test_enforce_expiry_grace_does_not_suspend_on_expiry_day_and_suspends_right_after_midnight_wib(): void
    {
        $user = User::forceCreate([
            'full_name' => 'Mang Bawong',
            'username' => 'mangbawong_u2',
            'email' => 'mangbawong2@example.com',
            'password' => bcrypt('secret123'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $srv = VpnServer::create([
            'name' => 'Oracle Batam ID',
            'code' => 'id1',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://id1.vpn.test',
            'api_token' => 'tok',
            'hmac_secret' => 'sec',
            'verify_ssl' => false,
            'is_active' => true,
            'is_default' => true,
        ]);

        $acc = VpnAccount::create([
            'user_id' => $user->id,
            'vpn_server_id' => $srv->id,
            'protocol' => 'vmess',
            'username' => 'mangbawong',
            'status' => 'active',
            'expired_at' => VpnService::parseRemoteExpiryDate('2026-12-24'),
        ]);

        Http::fake([
            'https://id1.vpn.test/api/v1/vpn/accounts/vmess/mangbawong/suspend' => Http::response([
                'success' => true,
                'message' => 'Suspended',
                'data' => ['status' => 'suspended'],
            ], 200),
        ]);

        // 1. On 2026-12-24 14:00 WIB -> MUST NOT suspend yet (valid until 23:59:59 WIB)
        Carbon::setTestNow(Carbon::create(2026, 12, 24, 14, 0, 0, 'Asia/Jakarta')->timezone('UTC'));
        Artisan::call('vpn:enforce-expiry-grace');
        $this->assertSame('active', $acc->fresh()->status);
        Http::assertNothingSent();

        // 2. On 2026-12-25 00:01 WIB -> MUST auto-suspend with grace_until=2026-12-27
        Carbon::setTestNow(Carbon::create(2026, 12, 25, 0, 1, 0, 'Asia/Jakarta')->timezone('UTC'));

        Artisan::call('vpn:enforce-expiry-grace');
        $fresh = $acc->fresh();
        $this->assertSame('suspended', $fresh->status);
        $this->assertSame('system', $fresh->suspended_by_role);
        $this->assertStringContainsString('27 Dec 2026 23:59 WIB', (string) $fresh->suspended_reason);
    }

    public function test_repair_command_fixes_legacy_utc_shifted_expiry_dates(): void
    {
        $user = User::forceCreate([
            'full_name' => 'Legacy User',
            'username' => 'legacy_u',
            'email' => 'legacy@example.com',
            'password' => bcrypt('secret123'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        // Simulate legacy bug: DB had 2026-12-24 23:59:59 UTC (= 2026-12-25 06:59:59 WIB)
        $acc = VpnAccount::create([
            'user_id' => $user->id,
            'protocol' => 'vmess',
            'username' => 'mangbawong_legacy',
            'status' => 'active',
            'config_payload' => ['expired_at' => '2026-12-24'],
            'expired_at' => Carbon::create(2026, 12, 24, 23, 59, 59, 'UTC'),
        ]);

        // Confirm pre-repair exhibits the +1 day shift bug
        $this->assertSame('2026-12-25 06:59:59', $acc->fresh()->expired_at->format('Y-m-d H:i:s'));

        Artisan::call('vpn:repair-expiry-dates');

        // Post-repair: exact 2026-12-24 23:59:59 WIB (16:59:59 UTC)
        $repaired = $acc->fresh();
        $this->assertSame('2026-12-24 23:59:59', $repaired->expired_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-24 16:59:59', DB::table('vpn_accounts')->where('id', $acc->id)->value('expired_at'));
    }
}
