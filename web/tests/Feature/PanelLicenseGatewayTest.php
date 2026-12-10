<?php

namespace Tests\Feature;

use App\Models\PanelLicense;
use App\Models\PanelRelease;
use App\Models\User;
use App\Services\PanelLicense\PanelLicenseCryptoService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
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
}
