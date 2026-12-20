<?php

namespace Tests\Feature;

use App\Http\Middleware\ConfigureWebAppSessionCookie;
use App\Models\BotSetting;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\TelegramOidcService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class TelegramOidcAuthTest extends TestCase
{
    use RefreshDatabase;

    private string $clientId = '777888999';
    private string $clientSecret = 'tg_oidc_test_secret_12345';
    private string $redirectUri = 'http://localhost/auth/telegram/oidc/callback';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'telegram.auth_driver' => 'auto',
            'telegram.bot_username' => 'TestStoreBot',
            'telegram.oidc.client_id' => $this->clientId,
            'telegram.oidc.client_secret' => $this->clientSecret,
            'telegram.oidc.redirect_uri' => $this->redirectUri,
            'telegram.oidc.scopes' => 'openid profile telegram:bot_access',
            'telegram.oidc.issuer' => 'https://oauth.telegram.org',
            'telegram.oidc.authorize_url' => 'https://oauth.telegram.org/auth',
            'telegram.oidc.token_url' => 'https://oauth.telegram.org/token',
            'telegram.oidc.jwks_url' => 'https://oauth.telegram.org/.well-known/jwks.json',
            'telegram.oidc.token_auth_method' => 'client_secret_basic',
            'telegram.oidc.allow_auto_register' => true,
            'telegram.oidc.require_totp_2fa' => true,
        ]);
    }

    /**
     * Generate a temporary 2048-bit RSA keypair and corresponding JWK for deterministic RS256 testing.
     *
     * @return array{private_key: \OpenSSLAsymmetricKey, jwk: array<string, string>}
     */
    private function generateRsaKeyPair(string $kid = 'oidc-test-1'): array
    {
        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $key = @openssl_pkey_new($options);
        if ($key === false) {
            // Windows fallback when OPENSSL_CONF env var is unset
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

        $this->assertNotFalse($key, 'Failed to generate RSA keypair for OIDC test.');
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);
        $this->assertArrayHasKey('rsa', $details);

        $svc = app(TelegramOidcService::class);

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
     * Sign a JWT with RS256 using the given RSA private key.
     *
     * @param  array<string, mixed>  $claims
     */
    private function signIdToken(\OpenSSLAsymmetricKey $privateKey, array $claims, string $kid = 'oidc-test-1', string $alg = 'RS256'): string
    {
        $svc = app(TelegramOidcService::class);
        $headerB64 = $svc->base64UrlEncode((string) json_encode([
            'alg' => $alg,
            'typ' => 'JWT',
            'kid' => $kid,
        ]));
        $payloadB64 = $svc->base64UrlEncode((string) json_encode($claims));
        $signingInput = $headerB64 . '.' . $payloadB64;

        $signature = '';
        $ok = openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $this->assertTrue($ok, 'Failed to sign test JWT.');

        return $signingInput . '.' . $svc->base64UrlEncode($signature);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function defaultClaims(string $nonce, array $overrides = []): array
    {
        return array_merge([
            'iss' => 'https://oauth.telegram.org',
            'aud' => $this->clientId,
            'sub' => '555111222',
            'id' => 555111222,
            'name' => 'Budi Santoso',
            'preferred_username' => 'budi_tg',
            'picture' => 'https://t.me/i/userpic/320/budi_tg.jpg',
            'iat' => time(),
            'exp' => time() + 600,
            'nonce' => $nonce,
        ], $overrides);
    }

    public function test_oidc_redirect_generates_pkce_state_nonce_and_stores_session(): void
    {
        $loginPage = $this->get(route('login'));
        $loginPage->assertOk();
        $loginPage->assertSee(route('auth.telegram.oidc.redirect'), false);

        $response = $this->get(route('auth.telegram.oidc.redirect'));
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://oauth.telegram.org/auth?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $sessionData = session(TelegramOidcService::SESSION_KEY);
        $this->assertIsArray($sessionData);
        $this->assertSame('login', $sessionData['intent']);
        $this->assertSame($this->clientId, $query['client_id'] ?? null);
        $this->assertSame($this->redirectUri, $query['redirect_uri'] ?? null);
        $this->assertSame('code', $query['response_type'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertSame($sessionData['state'], $query['state'] ?? null);
        $this->assertSame($sessionData['nonce'], $query['nonce'] ?? null);
        $this->assertStringContainsString('openid', (string) ($query['scope'] ?? ''));

        $svc = app(TelegramOidcService::class);
        $expectedChallenge = $svc->base64UrlEncode(hash('sha256', $sessionData['code_verifier'], true));
        $this->assertSame($expectedChallenge, $query['code_challenge'] ?? null);
    }

    public function test_oidc_callback_logs_in_existing_user_by_telegram_id_and_sets_welcome_flag(): void
    {
        $user = User::forceCreate([
            'telegram_id' => 555111222,
            'username' => 'budi_existing',
            'full_name' => 'Budi Existing',
            'email' => 'budi@example.com',
            'password' => Hash::make('StrongPass1!'),
            'role' => 'customer',
            'has_custom_password' => false,
            'dismiss_set_password_prompt' => false,
            'is_suspended' => false,
        ]);

        $rsa = $this->generateRsaKeyPair('kid-login-1');
        $nonce = 'nonce-existing-123';
        $state = 'state-existing-123';
        $codeVerifier = 'verifier-existing-123456789012345678901234567890';

        $idToken = $this->signIdToken($rsa['private_key'], $this->defaultClaims($nonce, [
            'id' => 555111222,
            'sub' => '555111222',
        ]), 'kid-login-1');

        Http::fake([
            'https://oauth.telegram.org/token' => Http::response([
                'access_token' => 'tg-access-token',
                'token_type' => 'Bearer',
                'id_token' => $idToken,
            ], 200),
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response([
                'keys' => [$rsa['jwk']],
            ], 200),
        ]);

        $response = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => $state,
                'nonce' => $nonce,
                'code_verifier' => $codeVerifier,
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', [
            'code' => 'auth-code-xyz',
            'state' => $state,
        ]));

        $response->assertRedirect(route('dashboard'));
        $this->assertSame($user->id, Auth::id());
        $this->assertTrue(session()->has('show_telegram_welcome_modal'));
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'is_successful' => true,
            'browser' => 'Telegram OIDC',
        ]);

        Http::assertSent(function ($req) use ($codeVerifier) {
            if ($req->url() !== 'https://oauth.telegram.org/token') {
                return false;
            }
            $expectedAuth = 'Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret);

            return $req->hasHeader('Authorization', $expectedAuth)
                && $req['grant_type'] === 'authorization_code'
                && $req['code'] === 'auth-code-xyz'
                && $req['code_verifier'] === $codeVerifier;
        });
    }

    public function test_oidc_callback_auto_registers_new_user_and_prevents_username_takeover_ato(): void
    {
        // Existing admin without telegram_id whose username matches attacker's Telegram preferred_username
        $admin = User::forceCreate([
            'telegram_id' => null,
            'username' => 'bossadmin',
            'full_name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'has_custom_password' => true,
            'is_suspended' => false,
        ]);

        $rsa = $this->generateRsaKeyPair('kid-ato-1');
        $nonce = 'nonce-ato-1';
        $state = 'state-ato-1';
        $idToken = $this->signIdToken($rsa['private_key'], $this->defaultClaims($nonce, [
            'id' => 999888777,
            'sub' => '999888777',
            'preferred_username' => 'bossadmin',
            'name' => 'New Telegram User',
            'picture' => 'https://t.me/i/userpic/320/bossadmin.jpg',
        ]), 'kid-ato-1');

        Http::fake([
            'https://oauth.telegram.org/token' => Http::response(['id_token' => $idToken], 200),
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response(['keys' => [$rsa['jwk']]], 200),
        ]);

        $response = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => $state,
                'nonce' => $nonce,
                'code_verifier' => 'verifier-ato-1234567890123456789012345678901234',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', [
            'code' => 'code-ato-1',
            'state' => $state,
        ]));

        $response->assertRedirect(route('dashboard'));
        $this->assertNotSame($admin->id, Auth::id(), 'OIDC login must NEVER hijack an existing account by matching username.');
        $this->assertNull($admin->fresh()->telegram_id);

        $newUser = Auth::user();
        $this->assertNotNull($newUser);
        $this->assertSame(999888777, (int) $newUser->telegram_id);
        $this->assertSame('customer', $newUser->role);
        $this->assertSame('bossadmin_1', $newUser->username);
        $this->assertNull($newUser->avatar, 'External Telegram picture URL must not be written raw into users.avatar.');
    }

    public function test_oidc_callback_rejects_invalid_state_tampered_signature_wrong_nonce_and_expired_token(): void
    {
        $rsa = $this->generateRsaKeyPair('kid-sec-1');

        // 1. State mismatch
        $resp1 = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => 'expected-state',
                'nonce' => 'nonce-1',
                'code_verifier' => 'verifier-123456789012345678901234567890123456',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', [
            'code' => 'code-1',
            'state' => 'wrong-state',
        ]));
        $resp1->assertRedirect(route('login'));
        $resp1->assertSessionHas('error');
        $this->assertFalse(Auth::check());

        // 2, 3, 4: Prepare distinct tokens keyed by authorization code
        $otherRsa = $this->generateRsaKeyPair('kid-sec-1');
        $tokensByCode = [
            'code-2' => $this->signIdToken($otherRsa['private_key'], $this->defaultClaims('nonce-2'), 'kid-sec-1'),
            'code-3' => $this->signIdToken($rsa['private_key'], $this->defaultClaims('tampered-nonce'), 'kid-sec-1'),
            'code-4' => $this->signIdToken($rsa['private_key'], $this->defaultClaims('nonce-4', [
                'exp' => time() - 300,
            ]), 'kid-sec-1'),
        ];

        Http::fake([
            'https://oauth.telegram.org/token' => function ($req) use ($tokensByCode) {
                $code = (string) ($req['code'] ?? '');
                return Http::response(['id_token' => $tokensByCode[$code] ?? ''], 200);
            },
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response(['keys' => [$rsa['jwk']]], 200),
        ]);

        // 2. Tampered signature (signed with a different private key than JWKS)
        $resp2 = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => 'state-2',
                'nonce' => 'nonce-2',
                'code_verifier' => 'verifier-123456789012345678901234567890123456',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', ['code' => 'code-2', 'state' => 'state-2']));
        $resp2->assertRedirect(route('login'));
        $resp2->assertSessionHas('error');
        $this->assertFalse(Auth::check());

        // 3. Nonce mismatch
        $resp3 = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => 'state-3',
                'nonce' => 'expected-nonce-3',
                'code_verifier' => 'verifier-123456789012345678901234567890123456',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', ['code' => 'code-3', 'state' => 'state-3']));
        $resp3->assertRedirect(route('login'));
        $resp3->assertSessionHas('error');
        $this->assertFalse(Auth::check());

        // 4. Expired token
        $resp4 = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => 'state-4',
                'nonce' => 'nonce-4',
                'code_verifier' => 'verifier-123456789012345678901234567890123456',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', ['code' => 'code-4', 'state' => 'state-4']));
        $resp4->assertRedirect(route('login'));
        $resp4->assertSessionHas('error');
        $this->assertFalse(Auth::check());
    }

    public function test_oidc_jwks_key_rotation_auto_refreshes_cache_on_unknown_kid(): void
    {
        $oldKey = $this->generateRsaKeyPair('kid-old');
        $newKey = $this->generateRsaKeyPair('kid-new');

        // Pre-seed stale JWKS cache containing only kid-old
        Cache::put(TelegramOidcService::JWKS_CACHE_KEY, [$oldKey['jwk']], 3600);

        $nonce = 'nonce-rotate';
        $idToken = $this->signIdToken($newKey['private_key'], $this->defaultClaims($nonce, [
            'id' => 444555666,
            'sub' => '444555666',
        ]), 'kid-new');

        Http::fake([
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response([
                'keys' => [$oldKey['jwk'], $newKey['jwk']],
            ], 200),
        ]);

        $svc = app(TelegramOidcService::class);
        $claims = $svc->verifyIdToken($idToken, $nonce);

        $this->assertSame(444555666, (int) $claims['id']);
        Http::assertSentCount(1);
    }

    public function test_oidc_enforces_totp_2fa_only_and_completes_login_after_totp_verification(): void
    {
        $secret = TwoFactorService::generateBase32Secret();
        $admin = User::forceCreate([
            'telegram_id' => 111222333,
            'username' => 'totp_admin',
            'full_name' => 'TOTP Admin',
            'email' => 'totp@example.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'admin',
            'totp_enabled' => true,
            'totp_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_code' => '123456',
            'two_factor_expires_at' => now()->addMinutes(5),
            'is_suspended' => false,
        ]);

        $rsa = $this->generateRsaKeyPair('kid-totp-1');
        $nonce = 'nonce-totp';
        $state = 'state-totp';
        $idToken = $this->signIdToken($rsa['private_key'], $this->defaultClaims($nonce, [
            'id' => 111222333,
            'sub' => '111222333',
        ]), 'kid-totp-1');

        Http::fake([
            'https://oauth.telegram.org/token' => Http::response(['id_token' => $idToken], 200),
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response(['keys' => [$rsa['jwk']]], 200),
        ]);

        $callback = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => $state,
                'nonce' => $nonce,
                'code_verifier' => 'verifier-totp-123456789012345678901234567890',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', ['code' => 'code-totp', 'state' => $state]));

        $callback->assertRedirect(route('auth.two-factor'));
        $this->assertFalse(Auth::check());
        $this->assertTrue((bool) session('2fa_totp_only'));

        // Old Telegram OTP code must NOT bypass TOTP-only 2FA
        $badOtpResp = $this->post(route('auth.two-factor.verify'), ['code' => '123456']);
        $badOtpResp->assertSessionHasErrors('code');
        $this->assertFalse(Auth::check());

        // Valid TOTP code succeeds and logs in with Telegram OIDC browser tag
        $validTotp = TwoFactorService::generateOtp($secret);
        $goodResp = $this->post(route('auth.two-factor.verify'), ['code' => $validTotp]);
        $goodResp->assertRedirect(route('admin.dashboard'));
        $this->assertSame($admin->id, Auth::id());
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $admin->id,
            'is_successful' => true,
            'browser' => 'Telegram OIDC',
        ]);
    }

    public function test_oidc_blocks_suspended_user_and_maintenance_mode_for_non_admin(): void
    {
        $rsa = $this->generateRsaKeyPair('kid-block-1');

        // 1. Suspended user
        User::forceCreate([
            'telegram_id' => 333444555,
            'username' => 'suspended_user',
            'full_name' => 'Suspended User',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'customer',
            'is_suspended' => true,
        ]);

        $idToken1 = $this->signIdToken($rsa['private_key'], $this->defaultClaims('nonce-sus', [
            'id' => 333444555,
            'sub' => '333444555',
        ]), 'kid-block-1');

        $idToken2 = $this->signIdToken($rsa['private_key'], $this->defaultClaims('nonce-maint', [
            'id' => 666777888,
            'sub' => '666777888',
        ]), 'kid-block-1');

        Http::fake([
            'https://oauth.telegram.org/token' => function ($req) use ($idToken1, $idToken2) {
                $token = ($req['code'] ?? '') === 'code-maint' ? $idToken2 : $idToken1;
                return Http::response(['id_token' => $token], 200);
            },
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response(['keys' => [$rsa['jwk']]], 200),
        ]);

        $resp1 = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => 'state-sus',
                'nonce' => 'nonce-sus',
                'code_verifier' => 'verifier-sus-1234567890123456789012345678901',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', ['code' => 'code-sus', 'state' => 'state-sus']));

        $resp1->assertRedirect(route('login'));
        $resp1->assertSessionHas('error');
        $this->assertFalse(Auth::check());

        // 2. Maintenance mode blocks customer
        BotSetting::updateOrCreate(['key' => 'maintenance_mode'], ['value' => '1']);

        User::forceCreate([
            'telegram_id' => 666777888,
            'username' => 'regular_customer',
            'full_name' => 'Regular Customer',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $resp2 = $this->withSession([
            TelegramOidcService::SESSION_KEY => [
                'state' => 'state-maint',
                'nonce' => 'nonce-maint',
                'code_verifier' => 'verifier-maint-12345678901234567890123456789',
                'intent' => 'login',
                'user_id' => null,
                'redirect_uri' => $this->redirectUri,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->get(route('auth.telegram.oidc.callback', ['code' => 'code-maint', 'state' => 'state-maint']));

        $resp2->assertRedirect(route('login'));
        $resp2->assertSessionHas('error');
        $this->assertFalse(Auth::check());
    }

    public function test_oidc_profile_link_links_telegram_id_and_rejects_duplicate(): void
    {
        $existingOwner = User::forceCreate([
            'telegram_id' => 222333444,
            'username' => 'existing_owner',
            'full_name' => 'Existing Owner',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $user = User::forceCreate([
            'telegram_id' => null,
            'username' => 'web_only_user',
            'full_name' => 'Web Only User',
            'email' => 'webonly@example.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'customer',
            'has_custom_password' => true,
            'is_suspended' => false,
        ]);

        $rsa = $this->generateRsaKeyPair('kid-link-1');

        // Step 1: Initiate OIDC link from profile
        $initResp = $this->actingAs($user)->post(route('profile.telegram.link'));
        $initResp->assertRedirect();
        $this->assertStringStartsWith('https://oauth.telegram.org/auth?', (string) $initResp->headers->get('Location'));

        $sessionData = session(TelegramOidcService::SESSION_KEY);
        $this->assertSame('link', $sessionData['intent']);
        $this->assertSame($user->id, $sessionData['user_id']);

        // Step 2: Callback with duplicate telegram_id -> rejected
        $dupToken = $this->signIdToken($rsa['private_key'], $this->defaultClaims($sessionData['nonce'], [
            'id' => $existingOwner->telegram_id,
            'sub' => (string) $existingOwner->telegram_id,
        ]), 'kid-link-1');

        // Step 3 setup: We'll mock token endpoint dynamically based on authorization code
        $okToken = null;
        Http::fake([
            'https://oauth.telegram.org/token' => function ($req) use ($dupToken, &$okToken) {
                $token = ($req['code'] ?? '') === 'code-ok' ? $okToken : $dupToken;
                return Http::response(['id_token' => $token], 200);
            },
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response(['keys' => [$rsa['jwk']]], 200),
        ]);

        $dupResp = $this->actingAs($user)->get(route('auth.telegram.oidc.callback', [
            'code' => 'code-dup',
            'state' => $sessionData['state'],
        ]));
        $dupResp->assertRedirect(route('profile'));
        $dupResp->assertSessionHas('error');
        $this->assertNull($user->fresh()->telegram_id);

        // Step 3: Callback with fresh unused telegram_id -> succeeds
        $initResp2 = $this->actingAs($user)->post(route('profile.telegram.link'));
        $sessionData2 = session(TelegramOidcService::SESSION_KEY);
        $okToken = $this->signIdToken($rsa['private_key'], $this->defaultClaims($sessionData2['nonce'], [
            'id' => 888999000,
            'sub' => '888999000',
        ]), 'kid-link-1');

        $okResp = $this->actingAs($user)->get(route('auth.telegram.oidc.callback', [
            'code' => 'code-ok',
            'state' => $sessionData2['state'],
        ]));
        $okResp->assertRedirect(route('profile'));
        $okResp->assertSessionHas('success');
        $this->assertSame(888999000, (int) $user->fresh()->telegram_id);
    }

    public function test_configure_webapp_session_cookie_keeps_samesite_lax_for_oidc_callback(): void
    {
        $mw = new ConfigureWebAppSessionCookie();

        // Top-level OIDC callback returning from https://oauth.telegram.org/ MUST stay SameSite=lax (NOT CHIPS)
        config(['session.same_site' => 'lax', 'session.secure' => false, 'session.partitioned' => false]);
        $oidcCallbackReq = Request::create(
            'https://belajaridn.id/auth/telegram/oidc/callback?code=abc&state=xyz',
            'GET',
            [],
            [],
            [],
            [
                'HTTPS' => 'on',
                'HTTP_SEC_FETCH_DEST' => 'document',
                'HTTP_REFERER' => 'https://oauth.telegram.org/',
            ]
        );
        $mw->handle($oidcCallbackReq, fn () => new Response('ok'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertFalse((bool) config('session.partitioned'));

        // Even another top-level page with Referer: https://oauth.telegram.org/ must stay SameSite=lax
        config(['session.same_site' => 'lax', 'session.secure' => false, 'session.partitioned' => false]);
        $oauthRefererReq = Request::create(
            'https://belajaridn.id/login',
            'GET',
            [],
            [],
            [],
            [
                'HTTPS' => 'on',
                'HTTP_REFERER' => 'https://oauth.telegram.org/auth',
            ]
        );
        $mw->handle($oauthRefererReq, fn () => new Response('ok'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertFalse((bool) config('session.partitioned'));
    }

    public function test_auto_driver_falls_back_to_legacy_bot_deeplink_when_oidc_not_configured(): void
    {
        config([
            'telegram.auth_driver' => 'auto',
            'telegram.oidc.client_id' => '',
            'telegram.oidc.client_secret' => '',
            'telegram.bot_username' => 'FallbackStoreBot',
        ]);

        $loginPage = $this->get(route('login'));
        $loginPage->assertOk();
        $loginPage->assertSee(route('auth.telegram.request'), false);
        $loginPage->assertDontSee(route('auth.telegram.oidc.redirect'), false);

        // Even hitting the OIDC redirect route directly in auto mode falls back cleanly to bot deep-link
        $resp = $this->get(route('auth.telegram.oidc.redirect'));
        $resp->assertRedirect();
        $this->assertStringStartsWith('https://t.me/FallbackStoreBot?start=weblogin_', (string) $resp->headers->get('Location'));
    }

    public function test_admin_can_save_oidc_settings_from_web_with_encrypted_secret_and_immediate_activation(): void
    {
        config([
            'telegram.auth_driver' => 'auto',
            'telegram.oidc.client_id' => '',
            'telegram.oidc.client_secret' => '',
        ]);

        $admin = User::forceCreate([
            'telegram_id' => 100001,
            'username' => 'oidc_cfg_admin',
            'full_name' => 'OIDC Config Admin',
            'email' => 'oidcadm@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_suspended' => false,
        ]);

        $plainSecret = 'qgkfTJ5U7D6IFKLdCyUkAgY84sEVREeuc5xG3juN6AowTest';

        $resp = $this->actingAs($admin)->post(route('admin.settings.telegram-oidc.update'), [
            'auth_driver' => 'auto',
            'client_id' => '8710350745',
            'client_secret' => $plainSecret,
            'redirect_uri' => 'https://belajaridn.id/auth/telegram/oidc/callback',
            'scopes' => 'openid profile telegram:bot_access',
            'token_auth_method' => 'client_secret_basic',
            'allow_auto_register' => '1',
            'require_totp_2fa' => '0',
        ]);

        $resp->assertRedirect(route('admin.settings.index') . '#telegram-oidc');
        $resp->assertSessionHas('success');

        $storedSecret = BotSetting::where('key', TelegramOidcService::DB_KEYS['client_secret'])->value('value');
        $this->assertNotNull($storedSecret);
        $this->assertStringStartsWith(TelegramOidcService::SECRET_PREFIX, $storedSecret);
        $this->assertStringNotContainsString($plainSecret, $storedSecret, 'Client secret must never be stored plaintext in bot_settings.');

        $svc = app(TelegramOidcService::class);
        $this->assertTrue($svc->isConfigured());
        $this->assertTrue($svc->shouldUseOidc());
        $this->assertSame('8710350745', $svc->clientId());
        $this->assertSame($plainSecret, $svc->clientSecret());
        $this->assertTrue($svc->allowAutoRegister());
        $this->assertFalse($svc->requireTotp2fa());

        // Settings page renders cleanly without exposing plaintext secret
        $settingsPage = $this->actingAs($admin)->get(route('admin.settings.index'));
        $settingsPage->assertOk();
        $settingsPage->assertSee('Sign in with Telegram');
        $settingsPage->assertSee('8710350745');
        $settingsPage->assertDontSee($plainSecret);
    }

    public function test_admin_updating_oidc_settings_with_empty_secret_preserves_existing_secret_and_can_reset(): void
    {
        $admin = User::forceCreate([
            'telegram_id' => 100002,
            'username' => 'oidc_keep_admin',
            'full_name' => 'OIDC Keep Admin',
            'email' => 'oidckeep@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_suspended' => false,
        ]);

        $svc = app(TelegramOidcService::class);
        $svc->saveSettingsToDatabase([
            'auth_driver' => 'oidc',
            'client_id' => '8710350745',
            'client_secret' => 'initial-encrypted-secret-999',
            'token_auth_method' => 'client_secret_basic',
        ]);

        // Submit update leaving client_secret empty -> existing DB secret must be preserved
        $resp = $this->actingAs($admin)->post(route('admin.settings.telegram-oidc.update'), [
            'auth_driver' => 'both',
            'client_id' => '8710350745',
            'client_secret' => '',
            'scopes' => 'openid profile',
            'token_auth_method' => 'client_secret_post',
            'allow_auto_register' => '0',
            'require_totp_2fa' => '1',
        ]);
        $resp->assertRedirect(route('admin.settings.index') . '#telegram-oidc');

        $this->assertSame('both', $svc->driver());
        $this->assertSame('initial-encrypted-secret-999', $svc->clientSecret());
        $this->assertSame('client_secret_post', $svc->tokenAuthMethod());
        $this->assertFalse($svc->allowAutoRegister());

        // Reset DB overrides -> falls back to config/.env
        $resetResp = $this->actingAs($admin)->post(route('admin.settings.telegram-oidc.update'), [
            'reset_to_env' => '1',
        ]);
        $resetResp->assertRedirect(route('admin.settings.index') . '#telegram-oidc');
        $this->assertDatabaseMissing('bot_settings', ['key' => TelegramOidcService::DB_KEYS['client_secret']]);
        $this->assertSame($this->clientSecret, $svc->clientSecret());
    }

    public function test_non_admin_cannot_update_or_test_telegram_oidc_settings(): void
    {
        $customer = User::forceCreate([
            'telegram_id' => 100003,
            'username' => 'normal_buyer',
            'full_name' => 'Normal Buyer',
            'email' => 'buyer@example.com',
            'password' => Hash::make('BuyerPass123!'),
            'role' => 'customer',
            'is_suspended' => false,
        ]);

        $r1 = $this->actingAs($customer)->post(route('admin.settings.telegram-oidc.update'), [
            'auth_driver' => 'oidc',
            'client_id' => '111',
            'client_secret' => 'hacked',
            'token_auth_method' => 'client_secret_basic',
        ]);
        $this->assertNotEquals(200, $r1->getStatusCode());
        $this->assertDatabaseMissing('bot_settings', ['key' => TelegramOidcService::DB_KEYS['client_id']]);

        $r2 = $this->actingAs($customer)->postJson(route('admin.settings.telegram-oidc.test'));
        $this->assertContains($r2->getStatusCode(), [302, 403]);
    }

    public function test_admin_test_oidc_connection_endpoint_validates_discovery_and_jwks(): void
    {
        $admin = User::forceCreate([
            'telegram_id' => 100004,
            'username' => 'oidc_test_admin',
            'full_name' => 'OIDC Test Admin',
            'email' => 'oidctest@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_suspended' => false,
        ]);

        $rsa = $this->generateRsaKeyPair('kid-diag-1');

        Http::fake([
            'https://oauth.telegram.org/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://oauth.telegram.org',
                'authorization_endpoint' => 'https://oauth.telegram.org/auth',
                'token_endpoint' => 'https://oauth.telegram.org/token',
                'jwks_uri' => 'https://oauth.telegram.org/.well-known/jwks.json',
            ], 200),
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response([
                'keys' => [$rsa['jwk']],
            ], 200),
        ]);

        $resp = $this->actingAs($admin)->postJson(route('admin.settings.telegram-oidc.test'));
        $resp->assertOk();
        $resp->assertJson(['success' => true]);
        $checks = $resp->json('checks');
        $this->assertCount(5, $checks);
        foreach ($checks as $check) {
            $this->assertTrue($check['ok'], 'Expected OIDC diagnostic check to pass: ' . ($check['label'] ?? ''));
        }
    }

    public function test_artisan_telegram_oidc_config_command_syncs_from_env_and_tests_jwks(): void
    {
        $rsa = $this->generateRsaKeyPair('kid-cli-1');

        Http::fake([
            'https://oauth.telegram.org/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://oauth.telegram.org',
            ], 200),
            'https://oauth.telegram.org/.well-known/jwks.json' => Http::response([
                'keys' => [$rsa['jwk']],
            ], 200),
        ]);

        $this->artisan('telegram:oidc-config', [
            '--sync-from-env' => true,
            '--status' => true,
            '--test' => true,
        ])->assertSuccessful();

        $storedSecret = BotSetting::where('key', TelegramOidcService::DB_KEYS['client_secret'])->value('value');
        $this->assertNotNull($storedSecret);
        $this->assertStringStartsWith(TelegramOidcService::SECRET_PREFIX, $storedSecret);
        $this->assertSame($this->clientSecret, app(TelegramOidcService::class)->clientSecret());
    }
}
