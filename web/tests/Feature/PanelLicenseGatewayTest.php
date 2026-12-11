<?php

namespace Tests\Feature;

use App\Models\PanelLicense;
use App\Models\PanelRelease;
use App\Models\User;
use App\Models\VpnServer;
use App\Services\PanelLicense\PanelLicenseCryptoService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PanelLicenseGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::forceCreate([
            'username' => 'admin_lic_test',
            'full_name' => 'Admin License Test',
            'email' => 'admin_lic_test@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'customer_wallet_balance' => 0,
            'is_suspended' => false,
        ]);
    }

    public function test_ecdsa_p256_keygen_sign_verify_and_tamper_detection(): void
    {
        $crypto = app(PanelLicenseCryptoService::class);
        $keys = $crypto->generateKeyPair(true);

        $this->assertStringContainsString('BEGIN PUBLIC KEY', $keys['public_key']);
        $this->assertTrue($crypto->hasKeys());

        $signed = $crypto->signLease([
            'license_key' => 'PXR-AAAA-BBBB-CCCC-DDDD',
            'status' => 'active',
            'lease_until_ts' => time() + 3600,
        ]);

        $verified = $crypto->verifyLease($signed['payload_b64'], $signed['signature_b64']);
        $this->assertIsArray($verified);
        $this->assertSame('PXR-AAAA-BBBB-CCCC-DDDD', $verified['license_key']);

        // Tamper payload -> must fail ECDSA verification
        $tamperedB64 = base64_encode(json_encode([
            'license_key' => 'PXR-AAAA-BBBB-CCCC-DDDD',
            'status' => 'active',
            'lease_until_ts' => time() + 99999999,
        ]));
        $this->assertNull($crypto->verifyLease($tamperedB64, $signed['signature_b64']));
    }

    public function test_full_activate_autobind_ip_lock_release_key_and_revoke_flow(): void
    {
        $service = app(PanelLicenseService::class);
        $crypto = app(PanelLicenseCryptoService::class);
        $crypto->generateKeyPair(true);

        $license = $service->createLicense([
            'user_id' => $this->admin->id,
            'label' => 'VPS SG Linode',
            'duration_days' => 30,
        ]);

        $aesKey = bin2hex(random_bytes(32));
        $release = new PanelRelease([
            'version' => 'v2.1.0',
            'download_url' => 'https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2.1.0.tar.gz.enc',
            'enc_sha256' => str_repeat('a', 64),
            'plain_sha256' => str_repeat('b', 64),
            'is_active' => true,
            'released_at' => now(),
        ]);
        $release->setPlainAesKey($aesKey);
        $release->save();

        $machine1 = hash('sha256', 'vps-machine-001');

        // 1. Activate from VPS IP 1 -> auto-binds IP & machine_id_hash, returns ECDSA lease + AES decrypt key
        $actRes = $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/activate', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine1,
                'panel_version' => 'v2.1.0',
            ]);

        $actRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('license.allowed_ip', '45.118.135.240')
            ->assertJsonPath('release.version', 'v2.1.0')
            ->assertJsonPath('release.decrypt_key', $aesKey);

        $verifiedLease = $crypto->verifyLease(
            (string) $actRes->json('lease.payload_b64'),
            (string) $actRes->json('lease.signature_b64'),
            (string) $actRes->json('public_key_pem')
        );
        $this->assertNotNull($verifiedLease);
        $this->assertSame($license->watermark_code, $verifiedLease['watermark_code']);
        $this->assertSame($machine1, $verifiedLease['machine_id_hash']);

        // 2. Piracy attempt from DIFFERENT IP -> rejected 403 ip_mismatch
        $this->withServerVariables(['REMOTE_ADDR' => '103.99.88.77'])
            ->postJson('/api/v1/panel-license/release-key', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine1,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'ip_mismatch');

        // 3. Different machine_id from same IP -> rejected 403 machine_mismatch
        $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => hash('sha256', 'cloned-vps-machine'),
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'machine_mismatch');

        // 4. Valid heartbeat from bound IP & machine -> succeeds
        $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine1,
                'panel_version' => 'v2.1.0',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('latest_version', 'v2.1.0');

        // 5. Revoke license -> release-key & heartbeat immediately blocked
        $license->update(['status' => PanelLicense::STATUS_REVOKED]);

        $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/release-key', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine1,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'license_revoked');

        // 6. Watermark trace locates exact leaking license
        $traced = $service->traceWatermark("WATERMARK={$license->watermark_code}\nVERSION=v2.1.0");
        $this->assertNotNull($traced);
        $this->assertSame($license->id, $traced['license']->id);
    }

    public function test_admin_ui_crud_release_management_and_cli_commands(): void
    {
        // Admin creates license via UI
        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.store'), [
                'label' => 'Reseller Jakarta',
                'duration_mode' => 'days',
                'duration_days' => 60,
                'max_ip_changes' => 3,
                'max_installs' => 5,
            ])
            ->assertRedirect(route('admin.panel-licenses.index', ['tab' => 'licenses']));

        $license = PanelLicense::firstOrFail();
        $this->assertSame('Reseller Jakarta', $license->label);

        // Admin creates encrypted release via UI
        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.releases.store'), [
                'version' => 'v2.2.0',
                'download_url' => 'https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2.2.0.tar.gz.enc',
                'enc_sha256' => str_repeat('c', 64),
                'plain_sha256' => str_repeat('d', 64),
                'aes_key' => str_repeat('e', 64),
                'set_active' => '1',
            ])
            ->assertRedirect(route('admin.panel-licenses.index', ['tab' => 'releases']));

        $this->assertSame('v2.2.0', PanelRelease::activeRelease()?->version);

        // All 3 tabs render OK
        foreach (['licenses', 'releases', 'security'] as $tab) {
            $this->actingAs($this->admin)
                ->get(route('admin.panel-licenses.index', ['tab' => $tab]))
                ->assertOk();
        }

        // CLI keygen & trace work
        $this->assertSame(0, Artisan::call('panel-license:keygen'));
        $this->assertSame(0, Artisan::call('panel-license:trace', ['input' => "leaked {$license->watermark_code}"]));
        $this->assertStringContainsString($license->license_key, Artisan::output());

        // Public key API endpoint works
        $this->get('/api/v1/panel-license/public-key')
            ->assertOk()
            ->assertSee('BEGIN PUBLIC KEY');
    }

    public function test_auto_publish_release_api_hmac_security_and_activation(): void
    {
        // 1. Admin generates publish token from security tab
        $resp = $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.publish-token.generate'));
        $resp->assertRedirect(route('admin.panel-licenses.index', ['tab' => 'security']));
        $token = (string) session('fresh_publish_token');
        $this->assertStringStartsWith('pxr_pub_', $token);

        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'security']))
            ->assertOk()
            ->assertSee('Auto-Publish Release API Token');

        // Seed an older active release
        $old = new PanelRelease([
            'version' => 'v2.0.0',
            'download_url' => 'https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2.0.0.tar.gz.enc',
            'enc_sha256' => str_repeat('1', 64),
            'plain_sha256' => str_repeat('2', 64),
            'is_active' => true,
            'released_at' => now()->subDay(),
        ]);
        $old->setPlainAesKey(str_repeat('3', 64));
        $old->save();

        $payloadArr = [
            'version' => 'v2026.12.11-0130',
            'download_url' => 'https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2026.12.11-0130.tar.gz.enc',
            'enc_sha256' => str_repeat('a', 64),
            'plain_sha256' => str_repeat('b', 64),
            'aes_key' => str_repeat('f', 64),
            'changelog' => 'Automated release test',
            'set_active' => true,
        ];
        $rawBody = json_encode($payloadArr);
        $ts = (string) time();
        $validSig = hash_hmac('sha256', $ts . "\n" . $rawBody, $token);

        // 2. Wrong token -> 401
        $this->call(
            'POST',
            '/api/v1/panel-license/admin/releases',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'Authorization' => 'Bearer pxr_pub_wrong',
                'X-Release-Timestamp' => $ts,
                'X-Release-Signature' => $validSig,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $rawBody
        )->assertStatus(401)->assertJsonPath('code', 'invalid_publish_token');

        // 3. Wrong HMAC signature -> 401
        $this->call(
            'POST',
            '/api/v1/panel-license/admin/releases',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'Authorization' => 'Bearer ' . $token,
                'X-Release-Timestamp' => $ts,
                'X-Release-Signature' => str_repeat('0', 64),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $rawBody
        )->assertStatus(401)->assertJsonPath('code', 'invalid_signature');

        // 4. Expired timestamp -> 401
        $oldTs = (string) (time() - 600);
        $oldSig = hash_hmac('sha256', $oldTs . "\n" . $rawBody, $token);
        $this->call(
            'POST',
            '/api/v1/panel-license/admin/releases',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'Authorization' => 'Bearer ' . $token,
                'X-Release-Timestamp' => $oldTs,
                'X-Release-Signature' => $oldSig,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $rawBody
        )->assertStatus(401)->assertJsonPath('code', 'timestamp_expired');

        // 5. Non-GitHub URL rejected with 422
        $badBody = json_encode(array_merge($payloadArr, ['download_url' => 'https://evil.example.com/payload.enc']));
        $badSig = hash_hmac('sha256', $ts . "\n" . $badBody, $token);
        $this->call(
            'POST',
            '/api/v1/panel-license/admin/releases',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'Authorization' => 'Bearer ' . $token,
                'X-Release-Timestamp' => $ts,
                'X-Release-Signature' => $badSig,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $badBody
        )->assertStatus(422);

        // 6. Valid signed request -> 201 Created, activates new release & deactivates old release
        $this->call(
            'POST',
            '/api/v1/panel-license/admin/releases',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'Authorization' => 'Bearer ' . $token,
                'X-Release-Timestamp' => $ts,
                'X-Release-Signature' => $validSig,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $rawBody
        )
            ->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('release.version', 'v2026.12.11-0130')
            ->assertJsonPath('release.is_active', true);

        $old->refresh();
        $this->assertFalse((bool) $old->is_active);

        $active = PanelRelease::activeRelease();
        $this->assertNotNull($active);
        $this->assertSame('v2026.12.11-0130', $active->version);
        $this->assertSame(str_repeat('f', 64), $active->getPlainAesKey());
    }

    public function test_admin_revoke_triggers_instant_push_sync_to_matching_vpn_server(): void
    {
        $service = app(PanelLicenseService::class);
        $license = $service->createLicense([
            'label' => 'AWS Instant Sync VPS',
            'allowed_ip' => '16.179.135.239',
            'duration_days' => 30,
        ]);

        VpnServer::create([
            'name' => 'AWS Sydney Node',
            'code' => 'aws-syd-1',
            'region' => 'AU',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://aws.dzulfikrialifajri.biz.id',
            'api_token' => 'vpnx_token_syd',
            'hmac_secret' => 'hmac_secret_syd_0123456789abcdef',
            'public_ip' => '16.179.135.239',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => false,
        ]);

        $syncCalled = false;
        Http::fake([
            'https://aws.dzulfikrialifajri.biz.id/api/v1/vpn/license/sync' => function ($request) use (&$syncCalled) {
                $syncCalled = true;
                return Http::response([
                    'success' => true,
                    'data' => ['valid' => false, 'status' => 'REVOKED'],
                ], 200);
            },
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.status', $license->id), [
                'status' => 'revoked',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($syncCalled);
        $license->refresh();
        $this->assertSame(PanelLicense::STATUS_REVOKED, $license->status);
    }

    public function test_universal_push_sync_agent_registration_hmac_post_and_ssrf_protection(): void
    {
        $service = app(PanelLicenseService::class);
        $crypto = app(PanelLicenseCryptoService::class);
        $crypto->generateKeyPair(true);

        $license = $service->createLicense([
            'label' => 'CLI-Only VPS (No WebPanel)',
            'duration_days' => 30,
        ]);

        $machineHash = hash('sha256', 'cli-only-vps-machine-01');

        // 1. Activate reports panel_domain & push_agent_ready -> receives 64-hex push_secret
        $actRes = $this->withServerVariables(['REMOTE_ADDR' => '16.179.135.239'])
            ->postJson('/api/v1/panel-license/activate', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machineHash,
                'panel_version' => 'v2026.12.11-0240',
                'panel_domain' => 'aws.dzulfikrialifajri.biz.id',
                'push_agent_ready' => true,
            ]);

        $actRes->assertOk()->assertJsonPath('ok', true);
        $pushSecret = (string) $actRes->json('push_secret');
        $this->assertSame(64, strlen($pushSecret));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $pushSecret);

        $license->refresh();
        $this->assertSame('aws.dzulfikrialifajri.biz.id', $license->push_domain);
        $this->assertTrue((bool) $license->push_agent_ready);
        $this->assertSame($pushSecret, $license->getPlainPushSecret());

        // 2. Heartbeat keeps the exact same push_secret and rejects unsafe local domains
        $hbRes = $this->withServerVariables(['REMOTE_ADDR' => '16.179.135.239'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machineHash,
                'panel_domain' => 'localhost',
                'push_agent_ready' => true,
            ]);
        $hbRes->assertOk()->assertJsonPath('push_secret', $pushSecret);
        $license->refresh();
        $this->assertSame('aws.dzulfikrialifajri.biz.id', $license->push_domain);

        // 3. SSRF sanitization checks
        $this->assertNull($service->sanitizePushDomain('localhost'));
        $this->assertNull($service->sanitizePushDomain('db.internal'));
        $this->assertNull($service->sanitizePushDomain('router.local'));
        $this->assertNull($service->sanitizePushDomain('127.0.0.1'));
        $this->assertNull($service->sanitizePushDomain('169.254.169.254'));
        $this->assertFalse($service->isPublicIp('127.0.0.1'));
        $this->assertFalse($service->isPublicIp('10.0.0.5'));
        $this->assertFalse($service->isPublicIp('169.254.169.254'));
        $this->assertFalse($service->isPublicIp('192.168.1.10'));
        $this->assertTrue($service->isPublicIp('16.179.135.239'));
        $this->assertTrue($service->isPublicIp('2400:8901::2000:43ff:fe32:bc1'));

        // 4. Revoke triggers HMAC-SHA256 POST /_px/license-sync (even WITHOUT any VpnServer row!)
        // Simulate HTTPS domain failing (502) and direct HTTP IP succeeding (202 Accepted)
        $receivedIpHit = false;
        $verifiedHmac = false;

        Http::fake([
            'https://aws.dzulfikrialifajri.biz.id/_px/license-sync' => Http::response(['ok' => false], 502),
            'http://16.179.135.239/_px/license-sync' => function ($request) use ($pushSecret, &$receivedIpHit, &$verifiedHmac) {
                $receivedIpHit = true;
                $ts = (string) $request->header('X-PanelXray-Timestamp')[0];
                $sig = (string) $request->header('X-PanelXray-Signature')[0];
                $body = (string) $request->body();
                $expected = hash_hmac('sha256', $ts . "\n" . $body, $pushSecret);
                $verifiedHmac = hash_equals($expected, $sig);
                return Http::response(['ok' => true, 'queued' => true], 202);
            },
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.status', $license->id), [
                'status' => 'revoked',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($receivedIpHit);
        $this->assertTrue($verifiedHmac);

        $license->refresh();
        $this->assertSame('ok', $license->last_push_status);
        $this->assertNotNull($license->last_push_sync_at);

        // 5. Manual Push Sync button works and Admin UI renders Push Ready badge
        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.push-sync', $license->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'licenses']))
            ->assertOk()
            ->assertSee('Push Ready')
            ->assertSee('aws.dzulfikrialifajri.biz.id');
    }

    public function test_signed_manifest_auto_publish_and_tamper_auto_revoke_with_telegram_alert(): void
    {
        $crypto = app(PanelLicenseCryptoService::class);
        $crypto->generateKeyPair(true);
        $token = $crypto->generatePublishToken();

        $this->admin->update(['telegram_id' => '9988776655']);
        config()->set('services.telegram.bot_token', 'fake_bot_token_123');

        // 1. Publish release WITH manifest_json via HMAC-signed API
        $manifestPayload = [
            'version' => 'v2026.12.11-0315',
            'generated_at' => now()->utc()->toIso8601String(),
            'files' => [
                '/usr/local/lib/panelxray/license.sh' => str_repeat('1', 64),
                '/usr/local/lib/panelxray/panelxray-sync-agent.py' => str_repeat('2', 64),
                '/usr/local/sbin/menu' => str_repeat('3', 64),
            ],
        ];
        $bodyArr = [
            'version' => 'v2026.12.11-0315',
            'download_url' => 'https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2026.12.11-0315.tar.gz.enc',
            'enc_sha256' => str_repeat('a', 64),
            'plain_sha256' => str_repeat('b', 64),
            'aes_key' => str_repeat('f', 64),
            'manifest_json' => $manifestPayload,
            'set_active' => true,
        ];
        $rawBody = json_encode($bodyArr, JSON_UNESCAPED_SLASHES);
        $ts = (string) time();
        $sig = hash_hmac('sha256', $ts . "\n" . $rawBody, $token);

        $pubRes = $this->call(
            'POST',
            '/api/v1/panel-license/admin/releases',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'Authorization' => 'Bearer ' . $token,
                'X-Release-Timestamp' => $ts,
                'X-Release-Signature' => $sig,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $rawBody
        );
        $pubRes->assertStatus(201)
            ->assertJsonPath('release.has_signed_manifest', true)
            ->assertJsonPath('release.manifest_file_count', 3);

        // Releases tab displays Signed Manifest badge
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'releases']))
            ->assertOk()
            ->assertSee('Signed Manifest (3)');

        // 2. Activate & release-key return ECDSA-signed manifest
        $service = app(PanelLicenseService::class);
        $license = $service->createLicense([
            'label' => 'Anti-Tamper VPS',
            'duration_days' => 30,
        ]);
        $machine = hash('sha256', 'tamper-test-machine');

        $actRes = $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/activate', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine,
                'panel_version' => 'v2026.12.11-0315',
            ])->assertOk();

        $mB64 = (string) $actRes->json('release.manifest.payload_b64');
        $mSig = (string) $actRes->json('release.manifest.signature_b64');
        $verifiedManifest = $crypto->verifyLease($mB64, $mSig);
        $this->assertIsArray($verifiedManifest);
        $this->assertSame('v2026.12.11-0315', $verifiedManifest['version']);
        $this->assertCount(3, $verifiedManifest['files']);

        // 3. Heartbeat with empty manifest_version receives signed manifest automatically; with matching version gets null
        $hbSync = $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine,
                'panel_version' => 'v2026.12.11-0315',
                'manifest_version' => '',
            ])->assertOk();
        $this->assertSame($mB64, $hbSync->json('manifest.payload_b64'));

        $hbUpToDate = $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine,
                'panel_version' => 'v2026.12.11-0315',
                'manifest_version' => 'v2026.12.11-0315',
            ])->assertOk();
        $this->assertNull($hbUpToDate->json('manifest'));

        // 4. Toggle Auto-Revoke OFF via Admin UI -> tamper_files logs + sends Telegram alert but keeps license ACTIVE
        $telegramSent = 0;
        Http::fake([
            'https://api.telegram.org/*' => function () use (&$telegramSent) {
                $telegramSent++;
                return Http::response(['ok' => true, 'result' => ['message_id' => $telegramSent]], 200);
            },
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.tamper-policy'), ['auto_revoke_on_tamper' => '0'])
            ->assertRedirect(route('admin.panel-licenses.index', ['tab' => 'security']));
        $this->assertFalse($service->isAutoRevokeOnTamperEnabled());

        $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine,
                'panel_version' => 'v2026.12.11-0315',
                'tamper_files' => ['/usr/local/sbin/menu'],
            ])
            ->assertOk()
            ->assertJsonPath('tamper_logged', true);

        $license->refresh();
        $this->assertSame(PanelLicense::STATUS_ACTIVE, $license->status);
        $this->assertSame(1, $telegramSent);

        // 5. Toggle Auto-Revoke ON -> tamper_files immediately revokes license (403 license_revoked) & alerts Telegram
        $this->actingAs($this->admin)
            ->post(route('admin.panel-licenses.tamper-policy'), ['auto_revoke_on_tamper' => '1'])
            ->assertRedirect(route('admin.panel-licenses.index', ['tab' => 'security']));
        $this->assertTrue($service->isAutoRevokeOnTamperEnabled());

        $this->withServerVariables(['REMOTE_ADDR' => '45.118.135.240'])
            ->postJson('/api/v1/panel-license/heartbeat', [
                'license_key' => $license->license_key,
                'machine_id_hash' => $machine,
                'panel_version' => 'v2026.12.11-0315',
                'tamper_files' => ['/usr/local/lib/panelxray/license.sh', '/usr/local/sbin/addws'],
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'license_revoked')
            ->assertJsonPath('tamper_detected', true)
            ->assertJsonPath('auto_revoked', true);

        $license->refresh();
        $this->assertSame(PanelLicense::STATUS_REVOKED, $license->status);
        $this->assertSame(2, $telegramSent);
        $this->assertDatabaseHas('panel_license_logs', [
            'panel_license_id' => $license->id,
            'event' => 'tamper_detected',
        ]);
    }

    public function test_hamburger_ui_remote_update_log_stream_and_ephemeral_ssh_support(): void
    {
        $service = app(PanelLicenseService::class);
        $license = $service->createLicense([
            'label' => 'AWS Remote Ops VPS',
            'allowed_ip' => '16.179.135.239',
            'duration_days' => 30,
        ]);
        $pushSecret = $license->ensurePushSecret();
        $license->forceFill([
            'push_domain' => 'aws.dzulfikrialifajri.biz.id',
            'push_agent_ready' => true,
            'last_ip' => '16.179.135.239',
        ])->save();

        VpnServer::create([
            'name' => 'AWS Remote Ops Node',
            'code' => 'aws-ops-1',
            'region' => 'AU',
            'driver' => VpnServer::DRIVER_VPNXRAY_API,
            'base_url' => 'https://aws.dzulfikrialifajri.biz.id',
            'api_token' => 'tok_ops_123',
            'hmac_secret' => 'hmac_ops_0123456789abcdef',
            'public_ip' => '16.179.135.239',
            'timeout_seconds' => 10,
            'verify_ssl' => true,
            'is_active' => true,
            'is_default' => false,
        ]);

        // 1. Both License table & VPN Server table render hamburger menu + merged Revoke&Push + Remote Ops
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'licenses']))
            ->assertOk()
            ->assertSee('Menu Aksi Lisensi')
            ->assertSee('Revoke &amp; Push Instan', false)
            ->assertSee('Update PanelXray (Live Log)')
            ->assertSee('Terminal SSH Web (Live)');

        $this->actingAs($this->admin)
            ->get(route('admin.vpn-accounts.index', ['tab' => 'servers']))
            ->assertOk()
            ->assertSee('Menu Aksi Server VPN')
            ->assertSee('Update PanelXray (Live Log)')
            ->assertSee('Terminal SSH Web (Live)');

        // 2. Remote Update + Live Log Streaming (HMAC verified)
        $verifyHmac = function ($request) use ($pushSecret): bool {
            $ts = (string) ($request->header('X-PanelXray-Timestamp')[0] ?? '');
            $sig = (string) ($request->header('X-PanelXray-Signature')[0] ?? '');
            $expected = hash_hmac('sha256', $ts . "\n" . (string) $request->body(), $pushSecret);
            return $ts !== '' && hash_equals($expected, $sig);
        };

        Http::fake([
            '*/_px/remote-update' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                return Http::response([
                    'ok' => true,
                    'job_id' => 'upd_1796970000_abcd1234',
                    'state' => 'running',
                    'already_running' => false,
                ], 202);
            },
            '*/_px/remote-update/log' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                return Http::response([
                    'ok' => true,
                    'job_id' => 'upd_1796970000_abcd1234',
                    'state' => 'done',
                    'exit_code' => 0,
                    'chunk' => "[1/10] Updating...\nUPDATE SELESAI\n",
                    'next_offset' => 35,
                    'version' => 'v2026.12.11-1400',
                ], 200);
            },
            '*/_px/ssh-support/grant' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                $body = json_decode((string) $request->body(), true);
                return Http::response([
                    'ok' => true,
                    'session_id' => $body['session_id'] ?? 'pxssh_test',
                    'ssh_user' => 'root',
                    'ssh_port' => 22,
                    'pubkey_auth' => true,
                    'ttl_seconds' => $body['ttl_seconds'] ?? 900,
                    'expires_ts' => time() + 900,
                    'expires_at' => now()->utc()->addMinutes(15)->toIso8601String(),
                ], 200);
            },
            '*/_px/ssh-support/revoke' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                return Http::response(['ok' => true, 'removed' => 1], 200);
            },
            '*/_px/web-term/open' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                return Http::response([
                    'ok' => true,
                    'term_id' => 'term_0123456789abcdef',
                    'hostname' => 'ip-172-31-27-36',
                    'cols' => 120,
                    'rows' => 32,
                    'expires_ts' => time() + 900,
                    'expires_at' => now()->utc()->addMinutes(15)->toIso8601String(),
                ], 200);
            },
            '*/_px/web-term/io' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                $body = json_decode((string) $request->body(), true);
                $in = base64_decode((string) ($body['input_b64'] ?? ''), true) ?: '';
                return Http::response([
                    'ok' => true,
                    'term_id' => 'term_0123456789abcdef',
                    'alive' => true,
                    'exit_code' => null,
                    'output_b64' => base64_encode("root@aws:~# {$in}"),
                    'next_offset' => 12 + strlen($in),
                    'expires_ts' => time() + 900,
                ], 200);
            },
            '*/_px/web-term/close' => function ($request) use ($verifyHmac) {
                if (!$verifyHmac($request)) {
                    return Http::response(['ok' => false, 'error' => 'invalid_signature'], 401);
                }
                return Http::response(['ok' => true, 'term_id' => 'term_0123456789abcdef', 'closed' => true], 200);
            },
        ]);

        $updRes = $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.remote-update', $license->id));
        $updRes->assertStatus(202)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('job_id', 'upd_1796970000_abcd1234');

        $logRes = $this->actingAs($this->admin)
            ->getJson(route('admin.panel-licenses.remote-update.log', [$license->id, 'upd_1796970000_abcd1234']) . '?offset=0');
        $logRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('state', 'done')
            ->assertJsonPath('next_offset', 35)
            ->assertJsonPath('version', 'v2026.12.11-1400');

        $license->refresh();
        $this->assertSame('v2026.12.11-1400', $license->last_panel_version);

        // 3. Ephemeral SSH Support Grant -> Download .pem -> Revoke -> Download 404
        $grantRes = $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.ssh-support.grant', $license->id), [
                'ttl_minutes' => 15,
            ]);
        $grantRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ephemeral', true)
            ->assertJsonPath('ssh_port', 22);

        $sessionId = (string) $grantRes->json('session_id');
        $this->assertStringStartsWith('pxssh_', $sessionId);

        $dlRes = $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.ssh-support.key', [$license->id, $sessionId]));
        $dlRes->assertOk();
        $this->assertStringContainsString('PRIVATE KEY', (string) $dlRes->getContent());

        // Invalid custom pubkey (command injection) -> rejected 422
        $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.ssh-support.grant', $license->id), [
                'public_key' => 'command="/bin/sh" ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIMockKey12345678901234567890123456789012',
            ])
            ->assertStatus(422);

        // Revoke -> clears cached key & returns ok
        $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.ssh-support.revoke', $license->id), [
                'session_id' => $sessionId,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('removed', 1);

        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.ssh-support.key', [$license->id, $sessionId]))
            ->assertStatus(404);

        // 4. Interactive Web Terminal (standalone fullscreen tab page + open -> io -> invalid term_id 422 -> close)
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.web-term.page', $license->id))
            ->assertOk()
            ->assertSee('Fullscreen Web PTY')
            ->assertSee('Terminal SSH — AWS Remote Ops VPS');

        $openRes = $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.web-term.open', $license->id), [
                'cols' => 120,
                'rows' => 32,
                'ttl_minutes' => 15,
            ]);
        $openRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('term_id', 'term_0123456789abcdef')
            ->assertJsonPath('hostname', 'ip-172-31-27-36');

        $ioRes = $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.web-term.io', [$license->id, 'term_0123456789abcdef']), [
                'offset' => 0,
                'input_b64' => base64_encode("whoami\n"),
                'cols' => 132,
                'rows' => 36,
            ]);
        $ioRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('alive', true);
        $this->assertSame("root@aws:~# whoami\n", base64_decode((string) $ioRes->json('output_b64')));

        $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.web-term.io', [$license->id, 'bad-id']), ['offset' => 0])
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.web-term.close', [$license->id, 'term_0123456789abcdef']))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('panel_license_logs', [
            'panel_license_id' => $license->id,
            'event' => 'web_term_opened',
        ]);
        $this->assertDatabaseHas('panel_license_logs', [
            'panel_license_id' => $license->id,
            'event' => 'web_term_closed',
        ]);
    }

    public function test_mobile_responsive_panel_licenses_and_small_cols_web_terminal(): void
    {
        $service = app(PanelLicenseService::class);
        $license = $service->createLicense([
            'label' => 'Mobile Test VPS',
            'allowed_ip' => '16.179.135.239',
            'duration_days' => 30,
        ]);
        $license->ensurePushSecret();
        $license->forceFill([
            'push_agent_ready' => true,
            'push_domain' => 'aws.dzulfikrialifajri.biz.id',
            'last_ip' => '16.179.135.239',
        ])->save();

        $service->upsertRelease([
            'version' => 'v2026.12.11-1650',
            'download_url' => 'https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2026.12.11-1650.tar.gz.enc',
            'enc_sha256' => str_repeat('c', 64),
            'plain_sha256' => str_repeat('d', 64),
            'aes_key' => str_repeat('e', 64),
            'set_active' => true,
        ]);

        // Licenses tab renders mobile card list, single-row swipeable tabs, and Web Terminal font zoom + cols clamping
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'licenses']))
            ->assertOk()
            ->assertSee('pxLicensesMobileList', false)
            ->assertSee('px-tabs-scroll', false)
            ->assertSee('pxWebTermFontDec', false)
            ->assertSee('pxWebTermFontInc', false)
            ->assertSee('clampWtCols', false);

        // Releases tab renders mobile card list without forcing horizontal scroll
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'releases']))
            ->assertOk()
            ->assertSee('pxReleasesMobileList', false)
            ->assertSee('v2026.12.11-1650', false);

        // Security tab renders copy PEM button and mobile tap-target classes
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.index', ['tab' => 'security']))
            ->assertOk()
            ->assertSee('px-tap-btn', false);

        // Fullscreen Web Terminal renders mobile zoom controls + viewport resize + cols clamp
        $this->actingAs($this->admin)
            ->get(route('admin.panel-licenses.web-term.page', $license->id))
            ->assertOk()
            ->assertSee('ftFontDec', false)
            ->assertSee('ftFontInc', false)
            ->assertSee('clampCols', false)
            ->assertSee('100dvh', false);

        // Mobile narrow viewport cols (32 cols x 16 rows) accepted on open & io without HTTP 422
        Http::fake([
            '*/_px/web-term/open' => Http::response([
                'ok' => true,
                'term_id' => 'term_mobile12345678',
                'cols' => 40,
                'rows' => 16,
                'hostname' => 'mobile-vps',
                'expires_ts' => time() + 900,
            ], 200),
            '*/_px/web-term/io' => Http::response([
                'ok' => true,
                'alive' => true,
                'exit_code' => null,
                'output_b64' => base64_encode("ok\n"),
                'next_offset' => 3,
                'expires_ts' => time() + 900,
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.web-term.open', $license->id), [
                'cols' => 32,
                'rows' => 16,
                'ttl_minutes' => 15,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->actingAs($this->admin)
            ->postJson(route('admin.panel-licenses.web-term.io', [$license->id, 'term_mobile12345678']), [
                'offset' => 0,
                'input_b64' => '',
                'cols' => 32,
                'rows' => 16,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
