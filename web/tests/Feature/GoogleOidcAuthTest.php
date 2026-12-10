<?php

namespace Tests\Feature;

use App\Models\BotSetting;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\GoogleOidcService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleOidcAuthTest extends TestCase
{
    use RefreshDatabase;

    private string $clientId = '1234567890-testclient.apps.googleusercontent.com';
    private string $clientSecret = 'GOCSPX-test_google_secret_12345';
    private string $redirectUri = 'http://localhost/auth/google/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'google.enabled' => true,
            'google.oidc.client_id' => $this->clientId,
            'google.oidc.client_secret' => $this->clientSecret,
            'google.oidc.redirect_uri' => $this->redirectUri,
            'google.oidc.scopes' => 'openid email profile',
            'google.oidc.issuer' => 'https://accounts.google.com',
            'google.oidc.discovery_url' => 'https://accounts.google.com/.well-known/openid-configuration',
            'google.oidc.authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'google.oidc.token_url' => 'https://oauth2.googleapis.com/token',
            'google.oidc.jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
            'google.oidc.allow_auto_register' => true,
            'google.oidc.existing_email_policy' => GoogleOidcService::POLICY_MANUAL_LINK,
            'google.oidc.require_totp_2fa' => true,
        ]);
    }

    /**
     * @return array{private_key: \OpenSSLAsymmetricKey, jwk: array<string, string>}
     */
    private function generateRsaKeyPair(string $kid = 'google-test-key-1'): array
    {
        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $key = @openssl_pkey_new($options);
        if ($key === false) {
            $candidates = [
                dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
                'C:\\Program Files\\Common Files\\SSL\\openssl.cnf',
                'C:\\OpenSSL-Win64\\bin\\openssl.cfg',
            ];
            foreach ($candidates as $cnf) {
                if (is_file($cnf)) {
                    $key = @openssl_pkey_new($options + ['config' => $cnf]);
                    if ($key !== false) {
                        break;
                    }
                }
            }
        }

        $this->assertNotFalse($key, 'Failed to generate RSA keypair for Google OIDC test.');
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);
        $this->assertArrayHasKey('rsa', $details);

        $svc = app(GoogleOidcService::class);

        return [
            'private_key' => $key,
            'jwk' => [
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => $kid,
                'n' => $svc->base64UrlEncode($details['rsa']['n']),
                'e' => $svc->base64UrlEncode($details['rsa']['e']),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function signJwt(array $claims, \OpenSSLAsymmetricKey $privateKey, string $kid = 'google-test-key-1'): string
    {
        $svc = app(GoogleOidcService::class);
        $headerB64 = $svc->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid]));
        $payloadB64 = $svc->base64UrlEncode((string) json_encode($claims));
        $signature = '';
        openssl_sign($headerB64 . '.' . $payloadB64, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return $headerB64 . '.' . $payloadB64 . '.' . $svc->base64UrlEncode($signature);
    }

    /**
     * @param  array<string, mixed>  $claimsOverrides
     */
    private function performGoogleCallback(array $claimsOverrides = [], string $intent = 'login', ?int $linkingUserId = null)
    {
        Cache::forget(GoogleOidcService::JWKS_CACHE_KEY);
        $keyPair = $this->generateRsaKeyPair('google-test-key-' . bin2hex(random_bytes(4)));
        $oidc = app(GoogleOidcService::class);
        $auth = $oidc->createAuthorizationRequest($intent, $linkingUserId);
        $payload = $auth['session_payload'];

        $claims = array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => $this->clientId,
            'sub' => '109876543210987654321',
            'email' => 'pembeli.baru@gmail.com',
            'email_verified' => true,
            'name' => 'Pembeli Google',
            'picture' => 'https://lh3.googleusercontent.com/a/example-photo',
            'nonce' => $payload['nonce'],
            'iat' => time() - 10,
            'exp' => time() + 3600,
        ], $claimsOverrides);

        $idToken = $this->signJwt($claims, $keyPair['private_key'], $keyPair['jwk']['kid']);

        Http::preventStrayRequests(false);
        $factory = new \Illuminate\Http\Client\Factory();
        $factory->fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.test_access_token',
                'token_type' => 'Bearer',
                'expires_in' => 3599,
                'id_token' => $idToken,
            ], 200),
            'https://www.googleapis.com/oauth2/v3/certs' => Http::response([
                'keys' => [$keyPair['jwk']],
            ], 200),
        ]);
        Http::swap($factory);

        return $this->withSession([GoogleOidcService::SESSION_KEY => $payload])
            ->get(route('auth.google.oidc.callback', [
                'code' => '4/0AcvDMrTestAuthCode',
                'state' => $payload['state'],
            ]));
    }

    public function test_login_page_toggles_google_button_and_redirect_includes_pkce_state_nonce(): void
    {
        // Active -> button appears on /login
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('auth.google.oidc.redirect'), false)
            ->assertSee('Lanjutkan dengan Google');

        // Redirect produces valid Google OAuth 2.0 URL with PKCE S256 + state + nonce
        $redirect = $this->get(route('auth.google.oidc.redirect'));
        $redirect->assertStatus(302);
        $location = (string) $redirect->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame($this->clientId, $query['client_id'] ?? null);
        $this->assertSame('code', $query['response_type'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertNotEmpty($query['code_challenge'] ?? '');
        $this->assertNotEmpty($query['state'] ?? '');
        $this->assertNotEmpty($query['nonce'] ?? '');
        $this->assertStringContainsString('openid', (string) ($query['scope'] ?? ''));
        $this->assertStringContainsString('email', (string) ($query['scope'] ?? ''));

        // Disabled -> button hidden & redirect rejected cleanly
        config(['google.enabled' => false]);
        app(GoogleOidcService::class)->forgetSettingsCache();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('auth.google.oidc.redirect'), false);

        $this->get(route('auth.google.oidc.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_callback_rejects_invalid_state_nonce_signature_and_unverified_email(): void
    {
        // 1. Invalid state
        $this->get(route('auth.google.oidc.callback', ['code' => 'abc', 'state' => 'wrong']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // 2. Unverified email rejected
        $this->performGoogleCallback(['email_verified' => false])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // 3. Wrong nonce rejected
        $this->performGoogleCallback(['nonce' => 'forged_nonce_value'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // 4. Tampered JWT signature rejected
        $keyPairA = $this->generateRsaKeyPair('kid-a');
        $keyPairB = $this->generateRsaKeyPair('kid-b');
        $oidc = app(GoogleOidcService::class);
        $auth = $oidc->createAuthorizationRequest('login');
        $payload = $auth['session_payload'];

        // Sign with private key B, publish only public key A under kid-b
        $forgedToken = $this->signJwt([
            'iss' => 'https://accounts.google.com',
            'aud' => $this->clientId,
            'sub' => '9999999',
            'email' => 'forged@gmail.com',
            'email_verified' => true,
            'nonce' => $payload['nonce'],
            'iat' => time() - 5,
            'exp' => time() + 600,
        ], $keyPairB['private_key'], 'kid-a');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['id_token' => $forgedToken], 200),
            'https://www.googleapis.com/oauth2/v3/certs' => Http::response(['keys' => [$keyPairA['jwk']]], 200),
        ]);

        $this->withSession([GoogleOidcService::SESSION_KEY => $payload])
            ->get(route('auth.google.oidc.callback', ['code' => 'x', 'state' => $payload['state']]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_new_google_user_auto_registers_and_sees_welcome_password_modal(): void
    {
        $resp = $this->performGoogleCallback([
            'sub' => '111222333444555',
            'email' => 'Budi.Santoso@gmail.com',
            'name' => 'Budi Santoso',
        ]);

        $resp->assertRedirect(route('dashboard'))
            ->assertSessionHas('show_social_welcome_modal', 'google');

        $this->assertAuthenticated();
        $user = User::where('google_id', '111222333444555')->firstOrFail();

        $this->assertSame('budi.santoso@gmail.com', $user->email);
        $this->assertSame('budi.santoso@gmail.com', $user->google_email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('Budi Santoso', $user->full_name);
        $this->assertSame('customer', $user->role);
        $this->assertFalse($user->has_custom_password);
        $this->assertNull($user->avatar, 'External Google photo URL must never be written to local Storage::url avatar.');

        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'is_successful' => 1,
            'browser' => 'Google OIDC',
        ]);

        // Dashboard displays the generalized welcome modal mentioning Google
        $this->actingAs($user)
            ->withSession(['show_social_welcome_modal' => 'google'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('telegramWelcomePasswordModal')
            ->assertSee('Google');
    }

    public function test_auto_register_respects_disabled_flag_and_maintenance_mode(): void
    {
        config(['google.oidc.allow_auto_register' => false]);
        app(GoogleOidcService::class)->forgetSettingsCache();

        $this->performGoogleCallback(['sub' => 'no-reg-1', 'email' => 'noreg@gmail.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['google_id' => 'no-reg-1']);

        // Maintenance mode blocks new/customer accounts
        config(['google.oidc.allow_auto_register' => true]);
        app(GoogleOidcService::class)->forgetSettingsCache();
        BotSetting::updateOrCreate(['key' => 'maintenance_mode'], ['value' => '1']);

        $this->performGoogleCallback(['sub' => 'maint-1', 'email' => 'maint@gmail.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_existing_email_collision_prevents_pre_account_takeover_by_default_and_always_protects_admin_seller(): void
    {
        $customer = User::forceCreate([
            'username' => 'old_customer',
            'full_name' => 'Old Customer',
            'email' => 'old.customer@gmail.com',
            'password' => Hash::make('StrongPass1!'),
            'role' => 'customer',
            'has_custom_password' => true,
        ]);

        $admin = User::forceCreate([
            'username' => 'root_admin_g',
            'full_name' => 'Root Admin',
            'email' => 'admin.toko@gmail.com',
            'password' => Hash::make('StrongPass1!'),
            'role' => 'admin',
            'has_custom_password' => true,
        ]);

        // 1. Default policy (require_manual_link): rejects customer auto-merge
        $this->performGoogleCallback([
            'sub' => 'google-sub-cust',
            'email' => 'old.customer@gmail.com',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertNull($customer->fresh()->google_id);

        // 2. When admin explicitly switches policy to auto_link_customer:
        config(['google.oidc.existing_email_policy' => GoogleOidcService::POLICY_AUTO_LINK_CUSTOMER]);
        app(GoogleOidcService::class)->forgetSettingsCache();

        // 2a. Admin STILL cannot auto-link by email!
        $this->performGoogleCallback([
            'sub' => 'google-sub-admin',
            'email' => 'admin.toko@gmail.com',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_id);

        // 2b. Customer with verified Google email CAN auto-link cleanly
        $this->performGoogleCallback([
            'sub' => 'google-sub-cust',
            'email' => 'old.customer@gmail.com',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($customer);
        $this->assertSame('google-sub-cust', $customer->fresh()->google_id);
        $this->assertSame('old.customer@gmail.com', $customer->fresh()->google_email);
    }

    public function test_linked_account_enforces_totp_2fa_and_supports_manual_profile_link_and_anti_lockout_unlink(): void
    {
        // Legacy Telegram-only account without email and without custom password
        $legacyTgUser = User::forceCreate([
            'telegram_id' => 987654321,
            'username' => 'legacy_tg_user',
            'full_name' => 'Legacy Telegram',
            'email' => null,
            'password' => Hash::make('RandomSecret1!'),
            'role' => 'customer',
            'has_custom_password' => false,
        ]);

        // 1. User manually links Google from Profile
        $this->actingAs($legacyTgUser)
            ->post(route('profile.google.link'))
            ->assertStatus(302);

        $this->actingAs($legacyTgUser);
        $this->performGoogleCallback([
            'sub' => 'google-linked-777',
            'email' => 'legacy.tg@gmail.com',
        ], 'link', $legacyTgUser->id)
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $legacyTgUser->refresh();
        $this->assertSame('google-linked-777', $legacyTgUser->google_id);
        $this->assertSame('legacy.tg@gmail.com', $legacyTgUser->google_email);
        $this->assertSame('legacy.tg@gmail.com', $legacyTgUser->email, 'Empty email on legacy Telegram account should be populated automatically.');

        // 2. User CAN unlink Telegram now because Google is linked (has alternative login method)
        $this->actingAs($legacyTgUser)
            ->post(route('profile.telegram.unlink'))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($legacyTgUser->fresh()->telegram_id);

        // 3. Now user has ONLY Google (no custom password, no Telegram) -> unlinking Google MUST be blocked!
        $this->actingAs($legacyTgUser->fresh())
            ->post(route('profile.google.unlink'))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('google-linked-777', $legacyTgUser->fresh()->google_id);

        // 4. Enable TOTP 2FA on linked user and verify Google login requires 2FA challenge
        $totpSecret = 'JBSWY3DPEHPK3PXP';
        $legacyTgUser->forceFill([
            'totp_secret' => $totpSecret,
            'totp_enabled' => true,
        ])->save();

        $this->post(route('logout'));
        $this->assertGuest();

        $this->performGoogleCallback([
            'sub' => 'google-linked-777',
            'email' => 'legacy.tg@gmail.com',
        ])->assertRedirect(route('auth.two-factor'));

        $this->assertGuest();
        $this->assertSame($legacyTgUser->id, session('2fa_user_id'));
        $this->assertSame('Google OIDC', session('2fa_login_browser'));
    }

    public function test_admin_can_configure_test_and_reset_google_oidc_via_web_and_cli(): void
    {
        $admin = User::forceCreate([
            'username' => 'admin_g_cfg',
            'full_name' => 'Admin Google Config',
            'email' => 'admingcfg@example.test',
            'password' => Hash::make('StrongPass1!'),
            'role' => 'admin',
            'has_custom_password' => true,
        ]);

        $customer = User::forceCreate([
            'username' => 'cust_g_cfg',
            'full_name' => 'Customer Google Config',
            'email' => 'custgcfg@example.test',
            'password' => Hash::make('StrongPass1!'),
            'role' => 'customer',
            'has_custom_password' => true,
        ]);

        // Non-admin blocked
        $nonAdminResp = $this->actingAs($customer)->post(route('admin.settings.google-oidc.update'), [
            'enabled' => '1',
            'existing_email_policy' => 'require_manual_link',
        ]);
        $this->assertTrue(in_array($nonAdminResp->getStatusCode(), [302, 403], true));

        // Admin saves encrypted credentials into DB
        $this->actingAs($admin)->post(route('admin.settings.google-oidc.update'), [
            'enabled' => '1',
            'client_id' => '999888777-db.apps.googleusercontent.com',
            'client_secret' => 'GOCSPX-super-secret-db',
            'redirect_uri' => 'https://belajaridn.id/auth/google/oidc/callback',
            'scopes' => 'openid email profile',
            'existing_email_policy' => 'auto_link_customer',
            'allow_auto_register' => '1',
            'require_totp_2fa' => '1',
        ])->assertRedirect(route('admin.settings.index') . '#google-oidc')
            ->assertSessionHas('success');

        $rawDbSecret = (string) BotSetting::where('key', GoogleOidcService::DB_KEYS['client_secret'])->value('value');
        $this->assertStringStartsWith('enc:', $rawDbSecret);
        $this->assertStringNotContainsString('GOCSPX-super-secret-db', $rawDbSecret);

        $svc = app(GoogleOidcService::class);
        $this->assertSame('GOCSPX-super-secret-db', $svc->clientSecret());
        $this->assertSame('auto_link_customer', $svc->existingEmailPolicy());

        // Live OIDC & JWKS test endpoint & CLI
        $keyPair = $this->generateRsaKeyPair('diag-key');
        Http::fake([
            'https://accounts.google.com/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://accounts.google.com',
            ], 200),
            'https://www.googleapis.com/oauth2/v3/certs' => Http::response([
                'keys' => [$keyPair['jwk']],
            ], 200),
        ]);

        $this->actingAs($admin)->postJson(route('admin.settings.google-oidc.test'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->artisan('google:oidc-config', ['--status' => true, '--test' => true])
            ->expectsOutputToContain('AKTIF (Sign in with Google)')
            ->assertExitCode(0);

        // Admin settings page renders the new Google OIDC tab cleanly
        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Sign in with Google')
            ->assertSee('googleCopyRedirectUri');

        // Reset DB overrides
        $this->actingAs($admin)->post(route('admin.settings.google-oidc.update'), [
            'reset_to_env' => '1',
        ])->assertRedirect(route('admin.settings.index') . '#google-oidc');

        $this->assertNull(BotSetting::where('key', GoogleOidcService::DB_KEYS['client_secret'])->first());
    }
}
