<?php

namespace App\Services;

use App\Models\BotSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class TelegramOidcService
{
    public const SESSION_KEY = 'telegram_oidc_auth';
    public const JWKS_CACHE_KEY = 'telegram_oidc_jwks_v1';
    public const SETTINGS_CACHE_KEY = 'telegram_oidc_settings_v1';
    public const SECRET_PREFIX = 'enc:';

    /**
     * Mapping of logical OIDC setting names to bot_settings keys.
     *
     * @var array<string, string>
     */
    public const DB_KEYS = [
        'auth_driver' => 'telegram_auth_driver',
        'client_id' => 'telegram_oidc_client_id',
        'client_secret' => 'telegram_oidc_client_secret',
        'redirect_uri' => 'telegram_oidc_redirect_uri',
        'scopes' => 'telegram_oidc_scopes',
        'token_auth_method' => 'telegram_oidc_token_auth_method',
        'allow_auto_register' => 'telegram_oidc_allow_auto_register',
        'require_totp_2fa' => 'telegram_oidc_require_totp_2fa',
    ];

    /**
     * Load OIDC-related rows from bot_settings (cached 5 minutes).
     *
     * @return array<string, string>
     */
    public function getDbSettings(): array
    {
        try {
            return Cache::remember(self::SETTINGS_CACHE_KEY, 300, function () {
                if (!Schema::hasTable('bot_settings')) {
                    return [];
                }

                return BotSetting::whereIn('key', array_values(self::DB_KEYS))
                    ->pluck('value', 'key')
                    ->map(fn ($v) => is_null($v) ? '' : (string) $v)
                    ->toArray();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function forgetSettingsCache(): void
    {
        Cache::forget(self::SETTINGS_CACHE_KEY);
    }

    public function encryptSecret(string $plain): string
    {
        $trimmed = trim($plain);
        if ($trimmed === '') {
            return '';
        }

        return self::SECRET_PREFIX . Crypt::encryptString($trimmed);
    }

    public function decryptSecret(?string $stored): string
    {
        $raw = trim((string) $stored);
        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, self::SECRET_PREFIX)) {
            try {
                return trim(Crypt::decryptString(substr($raw, strlen(self::SECRET_PREFIX))));
            } catch (\Throwable $e) {
                Log::warning('Failed to decrypt telegram_oidc_client_secret from bot_settings; falling back to env.', [
                    'error' => $e->getMessage(),
                ]);

                return '';
            }
        }

        return $raw;
    }

    public function driver(): string
    {
        $db = $this->getDbSettings();
        $dbVal = strtolower(trim((string) ($db[self::DB_KEYS['auth_driver']] ?? '')));
        if (in_array($dbVal, ['auto', 'oidc', 'bot_deeplink', 'both'], true)) {
            return $dbVal;
        }

        $driver = strtolower(trim((string) config('telegram.auth_driver', 'auto')));

        return in_array($driver, ['auto', 'oidc', 'bot_deeplink', 'both'], true) ? $driver : 'auto';
    }

    public function clientId(): string
    {
        $db = $this->getDbSettings();
        $dbVal = trim((string) ($db[self::DB_KEYS['client_id']] ?? ''));
        if ($dbVal !== '') {
            return $dbVal;
        }

        return trim((string) config('telegram.oidc.client_id', ''));
    }

    public function clientSecret(): string
    {
        $db = $this->getDbSettings();
        $dbSecret = $this->decryptSecret($db[self::DB_KEYS['client_secret']] ?? null);
        if ($dbSecret !== '') {
            return $dbSecret;
        }

        return trim((string) config('telegram.oidc.client_secret', ''));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function shouldUseOidc(): bool
    {
        return match ($this->driver()) {
            'oidc' => true,
            'bot_deeplink' => false,
            'both', 'auto' => $this->isConfigured(),
            default => $this->isConfigured(),
        };
    }

    public function shouldShowLegacyFallback(): bool
    {
        if (!$this->shouldUseOidc()) {
            return false;
        }

        return $this->driver() === 'both'
            && trim((string) config('telegram.bot_username', '')) !== '';
    }

    public function configuredRedirectUri(): string
    {
        $db = $this->getDbSettings();
        $dbVal = trim((string) ($db[self::DB_KEYS['redirect_uri']] ?? ''));
        if ($dbVal !== '') {
            return $dbVal;
        }

        return trim((string) config('telegram.oidc.redirect_uri', ''));
    }

    public function resolveRedirectUri(): string
    {
        $configured = $this->configuredRedirectUri();
        if ($configured !== '') {
            return $configured;
        }

        return $this->defaultRedirectUri();
    }

    public function defaultRedirectUri(): string
    {
        try {
            return route('auth.telegram.oidc.callback');
        } catch (\Throwable $e) {
            $base = rtrim((string) config('app.url', 'http://localhost'), '/');

            return $base . '/auth/telegram/oidc/callback';
        }
    }

    public function resolveTrustedOrigin(): string
    {
        $uri = $this->resolveRedirectUri();
        $parsed = parse_url($uri);
        if (is_array($parsed) && !empty($parsed['scheme']) && !empty($parsed['host'])) {
            $origin = $parsed['scheme'] . '://' . $parsed['host'];
            if (!empty($parsed['port'])) {
                $origin .= ':' . $parsed['port'];
            }

            return $origin;
        }

        return rtrim((string) config('app.url', 'http://localhost'), '/');
    }

    public function resolveScopes(): string
    {
        $db = $this->getDbSettings();
        $dbVal = trim((string) ($db[self::DB_KEYS['scopes']] ?? ''));
        $raw = $dbVal !== '' ? $dbVal : trim((string) config('telegram.oidc.scopes', 'openid profile telegram:bot_access'));
        $parts = preg_split('/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (!in_array('openid', $parts, true)) {
            array_unshift($parts, 'openid');
        }

        return implode(' ', array_values(array_unique($parts)));
    }

    public function tokenAuthMethod(): string
    {
        $db = $this->getDbSettings();
        $dbVal = strtolower(trim((string) ($db[self::DB_KEYS['token_auth_method']] ?? '')));
        if (in_array($dbVal, ['client_secret_basic', 'client_secret_post'], true)) {
            return $dbVal;
        }

        $envVal = strtolower(trim((string) config('telegram.oidc.token_auth_method', 'client_secret_basic')));

        return in_array($envVal, ['client_secret_basic', 'client_secret_post'], true)
            ? $envVal
            : 'client_secret_basic';
    }

    public function allowAutoRegister(): bool
    {
        $db = $this->getDbSettings();
        if (array_key_exists(self::DB_KEYS['allow_auto_register'], $db) && trim($db[self::DB_KEYS['allow_auto_register']]) !== '') {
            return filter_var($db[self::DB_KEYS['allow_auto_register']], FILTER_VALIDATE_BOOL);
        }

        return (bool) config('telegram.oidc.allow_auto_register', true);
    }

    public function requireTotp2fa(): bool
    {
        $db = $this->getDbSettings();
        if (array_key_exists(self::DB_KEYS['require_totp_2fa'], $db) && trim($db[self::DB_KEYS['require_totp_2fa']]) !== '') {
            return filter_var($db[self::DB_KEYS['require_totp_2fa']], FILTER_VALIDATE_BOOL);
        }

        return (bool) config('telegram.oidc.require_totp_2fa', true);
    }

    /**
     * Build a safe status summary for Admin Web UI and CLI (never exposes raw secret).
     *
     * @return array<string, mixed>
     */
    public function getAdminStatusSummary(): array
    {
        $db = $this->getDbSettings();
        $dbSecret = $this->decryptSecret($db[self::DB_KEYS['client_secret']] ?? null);
        $envSecret = trim((string) config('telegram.oidc.client_secret', ''));

        $secretSource = 'none';
        $activeSecret = '';
        if ($dbSecret !== '') {
            $secretSource = 'database';
            $activeSecret = $dbSecret;
        } elseif ($envSecret !== '') {
            $secretSource = 'env';
            $activeSecret = $envSecret;
        }

        $dbClientId = trim((string) ($db[self::DB_KEYS['client_id']] ?? ''));
        $envClientId = trim((string) config('telegram.oidc.client_id', ''));
        $hasDbOverride = false;
        foreach (self::DB_KEYS as $dbKey) {
            if (isset($db[$dbKey]) && trim($db[$dbKey]) !== '') {
                $hasDbOverride = true;
                break;
            }
        }
        $hasEnvConfig = $envClientId !== '' || $envSecret !== '';

        $source = 'none';
        if ($hasDbOverride && $hasEnvConfig) {
            $source = 'database+env';
        } elseif ($hasDbOverride) {
            $source = 'database';
        } elseif ($hasEnvConfig) {
            $source = 'env';
        }

        $driver = $this->driver();
        $isConfigured = $this->isConfigured();
        $effectiveMode = 'bot_deeplink';
        if ($driver === 'oidc' && !$isConfigured) {
            $effectiveMode = 'misconfigured';
        } elseif ($this->shouldUseOidc() && $isConfigured) {
            $effectiveMode = 'oidc';
        }

        return [
            'driver' => $driver,
            'effective_mode' => $effectiveMode,
            'is_configured' => $isConfigured,
            'should_use_oidc' => $this->shouldUseOidc(),
            'should_show_legacy_fallback' => $this->shouldShowLegacyFallback(),
            'client_id' => $this->clientId(),
            'has_client_secret' => $activeSecret !== '',
            'has_db_secret' => $dbSecret !== '',
            'client_secret_source' => $secretSource,
            'client_secret_masked' => $this->maskSecret($activeSecret),
            'redirect_uri_configured' => $this->configuredRedirectUri(),
            'redirect_uri_effective' => $this->resolveRedirectUri(),
            'default_redirect_uri' => $this->defaultRedirectUri(),
            'trusted_origin' => $this->resolveTrustedOrigin(),
            'scopes' => $this->resolveScopes(),
            'token_auth_method' => $this->tokenAuthMethod(),
            'allow_auto_register' => $this->allowAutoRegister(),
            'require_totp_2fa' => $this->requireTotp2fa(),
            'source' => $source,
            'bot_username' => trim((string) config('telegram.bot_username', '')),
        ];
    }

    /**
     * Save OIDC settings into bot_settings with encrypted client_secret and cache invalidation.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSettingsToDatabase(array $data, bool $clearSecret = false): void
    {
        $simpleFields = [
            'auth_driver',
            'client_id',
            'redirect_uri',
            'scopes',
            'token_auth_method',
        ];

        foreach ($simpleFields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = trim((string) ($data[$field] ?? ''));
            $dbKey = self::DB_KEYS[$field];

            if ($value === '') {
                BotSetting::where('key', $dbKey)->delete();
            } else {
                BotSetting::updateOrCreate(
                    ['key' => $dbKey],
                    ['value' => $value, 'updated_at' => now()]
                );
            }
        }

        foreach (['allow_auto_register', 'require_totp_2fa'] as $boolField) {
            if (!array_key_exists($boolField, $data)) {
                continue;
            }
            $boolVal = filter_var($data[$boolField], FILTER_VALIDATE_BOOL) ? '1' : '0';
            BotSetting::updateOrCreate(
                ['key' => self::DB_KEYS[$boolField]],
                ['value' => $boolVal, 'updated_at' => now()]
            );
        }

        if ($clearSecret) {
            BotSetting::where('key', self::DB_KEYS['client_secret'])->delete();
        } elseif (array_key_exists('client_secret', $data)) {
            $newSecret = trim((string) ($data['client_secret'] ?? ''));
            if ($newSecret !== '') {
                BotSetting::updateOrCreate(
                    ['key' => self::DB_KEYS['client_secret']],
                    ['value' => $this->encryptSecret($newSecret), 'updated_at' => now()]
                );
            }
        }

        $this->forgetSettingsCache();
        Cache::forget('nav:global_settings');
    }

    /**
     * Remove all DB overrides so runtime falls back cleanly to .env.
     */
    public function clearDatabaseOverrides(): void
    {
        BotSetting::whereIn('key', array_values(self::DB_KEYS))->delete();
        $this->forgetSettingsCache();
        Cache::forget('nav:global_settings');
    }

    /**
     * Run live diagnostic checks on OIDC configuration, discovery metadata, and JWKS RSA keys.
     *
     * @return array{success: bool, message: string, checks: array<int, array{label: string, ok: bool, detail: string}>}
     */
    public function testConnection(): array
    {
        $checks = [];
        $allOk = true;

        $clientId = $this->clientId();
        $clientIdOk = $clientId !== '' && ctype_digit($clientId);
        $checks[] = [
            'label' => 'Client ID',
            'ok' => $clientIdOk,
            'detail' => $clientIdOk ? "Terisi ({$clientId})" : 'Kosong atau bukan angka (harus ID numerik dari @BotFather).',
        ];
        if (!$clientIdOk) {
            $allOk = false;
        }

        $secret = $this->clientSecret();
        $secretOk = $secret !== '';
        $checks[] = [
            'label' => 'Client Secret',
            'ok' => $secretOk,
            'detail' => $secretOk ? ('Terisi (' . $this->maskSecret($secret) . ')') : 'Belum diisi.',
        ];
        if (!$secretOk) {
            $allOk = false;
        }

        $redirectUri = $this->resolveRedirectUri();
        $redirectOk = (bool) preg_match('#^https://#i', $redirectUri)
            || (bool) preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?/#i', $redirectUri);
        $checks[] = [
            'label' => 'Redirect URI',
            'ok' => $redirectOk,
            'detail' => $redirectOk ? $redirectUri : "URL tidak valid untuk OIDC ({$redirectUri}). Harus menggunakan https://.",
        ];
        if (!$redirectOk) {
            $allOk = false;
        }

        $issuer = rtrim(trim((string) config('telegram.oidc.issuer', 'https://oauth.telegram.org')), '/');
        $discoveryUrl = $issuer . '/.well-known/openid-configuration';
        $timeout = max(3, (int) config('telegram.oidc.http_timeout', 10));

        try {
            $discResp = Http::timeout($timeout)->acceptJson()->get($discoveryUrl);
            $discIssuer = rtrim((string) ($discResp->json('issuer') ?? ''), '/');
            $discOk = $discResp->successful() && $discIssuer === $issuer;
            $checks[] = [
                'label' => 'OIDC Discovery',
                'ok' => $discOk,
                'detail' => $discOk
                    ? "Terhubung ke {$discIssuer} (HTTP {$discResp->status()})"
                    : "Gagal membaca {$discoveryUrl} (HTTP {$discResp->status()}).",
            ];
            if (!$discOk) {
                $allOk = false;
            }
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => 'OIDC Discovery',
                'ok' => false,
                'detail' => 'Koneksi gagal: ' . $e->getMessage(),
            ];
            $allOk = false;
        }

        try {
            $keys = $this->fetchJwks(true);
            $validRsaCount = 0;
            $kids = [];
            foreach ($keys as $key) {
                if (!is_array($key) || ($key['kty'] ?? '') !== 'RSA' || empty($key['n']) || empty($key['e'])) {
                    continue;
                }
                $pem = $this->jwkToRsaPem($key);
                if (openssl_pkey_get_public($pem) !== false) {
                    $validRsaCount++;
                    if (!empty($key['kid'])) {
                        $kids[] = (string) $key['kid'];
                    }
                }
            }
            $jwksOk = $validRsaCount > 0;
            $checks[] = [
                'label' => 'JWKS & OpenSSL RS256',
                'ok' => $jwksOk,
                'detail' => $jwksOk
                    ? "{$validRsaCount} kunci RSA valid" . (!empty($kids) ? ' (kid: ' . implode(', ', array_slice($kids, 0, 3)) . ')' : '')
                    : 'Tidak ada kunci publik RSA valid pada JWKS Telegram.',
            ];
            if (!$jwksOk) {
                $allOk = false;
            }
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => 'JWKS & OpenSSL RS256',
                'ok' => false,
                'detail' => $e->getMessage(),
            ];
            $allOk = false;
        }

        return [
            'success' => $allOk,
            'message' => $allOk
                ? __('Koneksi Sign in with Telegram (OIDC & JWKS) sehat dan siap digunakan!')
                : __('Beberapa pengecekan Sign in with Telegram belum lulus. Periksa detail di bawah.'),
            'checks' => $checks,
        ];
    }

    /**
     * Build Telegram OIDC authorization URL with PKCE (S256), CSRF state, and replay nonce.
     *
     * @return array{url: string, session_payload: array<string, mixed>}
     */
    public function createAuthorizationRequest(string $intent = 'login', ?int $linkingUserId = null): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Sign in with Telegram (Client ID / Client Secret) belum lengkap.');
        }

        $clientId = $this->clientId();
        $authorizeUrl = rtrim(trim((string) config('telegram.oidc.authorize_url', 'https://oauth.telegram.org/auth')), '?');
        $redirectUri = $this->resolveRedirectUri();
        $scope = $this->resolveScopes();
        $ttlMinutes = max(1, (int) config('telegram.oidc.state_ttl_minutes', 10));

        $state = bin2hex(random_bytes(24));
        $nonce = bin2hex(random_bytes(24));
        $codeVerifier = $this->base64UrlEncode(random_bytes(48));
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        return [
            'url' => $authorizeUrl . '?' . $query,
            'session_payload' => [
                'state' => $state,
                'nonce' => $nonce,
                'code_verifier' => $codeVerifier,
                'intent' => $intent,
                'user_id' => $linkingUserId,
                'redirect_uri' => $redirectUri,
                'expires_at' => now()->addMinutes($ttlMinutes)->timestamp,
            ],
        ];
    }

    /**
     * Exchange authorization code for tokens at Telegram's OIDC token endpoint.
     *
     * @return array<string, mixed>
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier, ?string $redirectUri = null): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Sign in with Telegram (Client ID / Client Secret) belum lengkap.');
        }

        $clientId = $this->clientId();
        $clientSecret = $this->clientSecret();
        $tokenUrl = trim((string) config('telegram.oidc.token_url', 'https://oauth.telegram.org/token'));
        $authMethod = $this->tokenAuthMethod();
        $timeout = max(3, (int) config('telegram.oidc.http_timeout', 10));
        $resolvedRedirectUri = $redirectUri ?: $this->resolveRedirectUri();

        $payload = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $resolvedRedirectUri,
            'code_verifier' => $codeVerifier,
            'client_id' => $clientId,
        ];

        $http = Http::timeout($timeout)->acceptJson()->asForm();

        if ($authMethod === 'client_secret_post') {
            $payload['client_secret'] = $clientSecret;
        } else {
            $http = $http->withBasicAuth($clientId, $clientSecret);
        }

        $response = $http->post($tokenUrl, $payload);

        if (!$response->successful()) {
            Log::warning('Telegram OIDC token exchange failed', [
                'status' => $response->status(),
                'error' => $response->json('error'),
                'error_description' => $response->json('error_description'),
            ]);
            throw new RuntimeException('Gagal menukar kode otorisasi dengan server Telegram.');
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['id_token']) || !is_string($data['id_token'])) {
            Log::warning('Telegram OIDC token response missing id_token', [
                'status' => $response->status(),
                'keys' => is_array($data) ? array_keys($data) : [],
            ]);
            throw new RuntimeException('Respon token Telegram tidak mengandung id_token yang valid.');
        }

        return $data;
    }

    /**
     * Verify a Telegram OIDC JWT id_token (RS256) using Telegram's JWKS public keys.
     *
     * @return array<string, mixed>
     */
    public function verifyIdToken(string $idToken, ?string $expectedNonce = null): array
    {
        $segments = explode('.', $idToken);
        if (count($segments) !== 3) {
            throw new RuntimeException('Format id_token Telegram tidak valid.');
        }

        [$headerB64, $payloadB64, $signatureB64] = $segments;

        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (!is_array($header) || !is_array($payload) || $signature === '') {
            throw new RuntimeException('Payload atau header id_token Telegram rusak.');
        }

        $alg = (string) ($header['alg'] ?? '');
        if ($alg !== 'RS256') {
            throw new RuntimeException('Algoritma signature id_token tidak didukung.');
        }

        $kid = isset($header['kid']) ? (string) $header['kid'] : null;
        $jwk = $this->resolveSigningJwk($kid);
        if (!$jwk) {
            throw new RuntimeException('Kunci publik Telegram (JWKS) tidak ditemukan.');
        }

        $pem = $this->jwkToRsaPem($jwk);
        $publicKey = openssl_pkey_get_public($pem);
        if ($publicKey === false) {
            throw new RuntimeException('Gagal memuat kunci publik RSA Telegram.');
        }

        $signedData = $headerB64 . '.' . $payloadB64;
        $verified = openssl_verify($signedData, $signature, $publicKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('Verifikasi tanda tangan digital id_token Telegram gagal.');
        }

        $this->validateClaims($payload, $expectedNonce);

        return $payload;
    }

    /**
     * Extract normalized Telegram user profile from verified OIDC claims.
     *
     * @param  array<string, mixed>  $claims
     * @return array{telegram_id: int, username: ?string, full_name: string, picture: ?string}
     */
    public function extractUserProfile(array $claims): array
    {
        $telegramId = null;

        if (isset($claims['id']) && $this->isPositiveIntegerValue($claims['id'])) {
            $telegramId = (int) $claims['id'];
        } elseif (isset($claims['sub']) && $this->isPositiveIntegerValue($claims['sub'])) {
            $telegramId = (int) $claims['sub'];
        }

        if ($telegramId === null || $telegramId <= 0) {
            throw new RuntimeException('Klaim ID pengguna Telegram pada token OIDC tidak valid.');
        }

        $rawUsername = isset($claims['preferred_username']) ? trim((string) $claims['preferred_username']) : '';
        $rawUsername = ltrim($rawUsername, '@');
        $username = $rawUsername !== '' ? $rawUsername : null;

        $fullName = trim((string) ($claims['name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim(
                ((string) ($claims['given_name'] ?? '')) . ' ' . ((string) ($claims['family_name'] ?? ''))
            );
        }
        if ($fullName === '') {
            $fullName = $username ?: ('tg_' . $telegramId);
        }

        $picture = isset($claims['picture']) && is_string($claims['picture']) && trim($claims['picture']) !== ''
            ? trim($claims['picture'])
            : null;

        return [
            'telegram_id' => $telegramId,
            'username' => $username,
            'full_name' => $fullName,
            'picture' => $picture,
        ];
    }

    /**
     * Validate standard OIDC claims (iss, aud, exp, nbf, iat, nonce).
     *
     * @param  array<string, mixed>  $payload
     */
    protected function validateClaims(array $payload, ?string $expectedNonce = null): void
    {
        $expectedIssuer = rtrim(trim((string) config('telegram.oidc.issuer', 'https://oauth.telegram.org')), '/');
        $actualIssuer = rtrim(trim((string) ($payload['iss'] ?? '')), '/');
        if ($actualIssuer === '' || $actualIssuer !== $expectedIssuer) {
            throw new RuntimeException('Issuer id_token Telegram tidak sesuai.');
        }

        $clientId = $this->clientId();
        $aud = $payload['aud'] ?? null;
        $audMatches = false;
        if (is_string($aud) || is_int($aud)) {
            $audMatches = hash_equals($clientId, (string) $aud);
        } elseif (is_array($aud)) {
            foreach ($aud as $entry) {
                if ((is_string($entry) || is_int($entry)) && hash_equals($clientId, (string) $entry)) {
                    $audMatches = true;
                    break;
                }
            }
        }
        if (!$audMatches) {
            throw new RuntimeException('Audience id_token Telegram tidak sesuai dengan Client ID aplikasi.');
        }

        $now = time();
        $leeway = 60;

        if (!isset($payload['exp']) || !is_numeric($payload['exp']) || ((int) $payload['exp'] + $leeway) <= $now) {
            throw new RuntimeException('Token login Telegram sudah kedaluwarsa.');
        }

        if (isset($payload['nbf']) && is_numeric($payload['nbf']) && ((int) $payload['nbf'] - $leeway) > $now) {
            throw new RuntimeException('Token login Telegram belum berlaku.');
        }

        if (isset($payload['iat']) && is_numeric($payload['iat']) && ((int) $payload['iat'] - 300) > $now) {
            throw new RuntimeException('Timestamp penerbitan token Telegram tidak valid.');
        }

        if ($expectedNonce !== null && $expectedNonce !== '') {
            if (array_key_exists('nonce', $payload)) {
                $actualNonce = is_string($payload['nonce']) ? $payload['nonce'] : '';
                if ($actualNonce === '' || !hash_equals($expectedNonce, $actualNonce)) {
                    throw new RuntimeException('Verifikasi nonce id_token Telegram gagal.');
                }
            } else {
                Log::warning('Telegram OIDC id_token did not echo expected nonce claim.');
            }
        }
    }

    /**
     * Find matching RSA signing JWK, refreshing JWKS cache once on kid miss.
     *
     * @return array<string, mixed>|null
     */
    protected function resolveSigningJwk(?string $kid): ?array
    {
        $keys = $this->fetchJwks(false);
        $matched = $this->findMatchingRsaKey($keys, $kid);

        if ($matched !== null) {
            return $matched;
        }

        // Key rotation fallback: refresh JWKS once from origin
        $freshKeys = $this->fetchJwks(true);

        return $this->findMatchingRsaKey($freshKeys, $kid);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchJwks(bool $forceRefresh = false): array
    {
        if (!$forceRefresh) {
            $cached = Cache::get(self::JWKS_CACHE_KEY);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }

        $jwksUrl = trim((string) config('telegram.oidc.jwks_url', 'https://oauth.telegram.org/.well-known/jwks.json'));
        $timeout = max(3, (int) config('telegram.oidc.http_timeout', 10));
        $ttl = max(300, (int) config('telegram.oidc.jwks_cache_ttl', 21600));

        $response = Http::timeout($timeout)->acceptJson()->get($jwksUrl);
        if (!$response->successful()) {
            Log::warning('Failed to fetch Telegram OIDC JWKS', [
                'status' => $response->status(),
                'url' => $jwksUrl,
            ]);
            throw new RuntimeException('Gagal mengunduh kunci publik JWKS dari Telegram.');
        }

        $keys = $response->json('keys');
        if (!is_array($keys) || empty($keys)) {
            throw new RuntimeException('Data JWKS Telegram kosong atau tidak valid.');
        }

        Cache::put(self::JWKS_CACHE_KEY, $keys, $ttl);

        return $keys;
    }

    /**
     * @param  array<int, array<string, mixed>>  $keys
     * @return array<string, mixed>|null
     */
    protected function findMatchingRsaKey(array $keys, ?string $kid): ?array
    {
        $fallback = null;

        foreach ($keys as $key) {
            if (!is_array($key)) {
                continue;
            }
            if (($key['kty'] ?? '') !== 'RSA' || empty($key['n']) || empty($key['e'])) {
                continue;
            }
            if (isset($key['use']) && $key['use'] !== 'sig') {
                continue;
            }

            if ($kid !== null && $kid !== '') {
                if (isset($key['kid']) && hash_equals((string) $key['kid'], $kid)) {
                    return $key;
                }
            } elseif ($fallback === null) {
                $fallback = $key;
            }
        }

        return ($kid === null || $kid === '') ? $fallback : null;
    }

    /**
     * Convert an RSA JWK (n, e) into an X.509 SubjectPublicKeyInfo PEM string.
     *
     * @param  array<string, mixed>  $jwk
     */
    public function jwkToRsaPem(array $jwk): string
    {
        $modulus = $this->base64UrlDecode((string) ($jwk['n'] ?? ''));
        $exponent = $this->base64UrlDecode((string) ($jwk['e'] ?? ''));

        if ($modulus === '' || $exponent === '') {
            throw new RuntimeException('Komponen RSA JWK (n/e) tidak lengkap.');
        }

        $rsaPublicKey = $this->asn1Sequence(
            $this->asn1Integer($modulus) . $this->asn1Integer($exponent)
        );

        // AlgorithmIdentifier: SEQUENCE { OID rsaEncryption (1.2.840.113549.1.1.1), NULL }
        $algorithmIdentifier = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $subjectPublicKeyInfo = $this->asn1Sequence(
            $algorithmIdentifier . $this->asn1BitString($rsaPublicKey)
        );

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    protected function maskSecret(string $secret): string
    {
        $len = strlen($secret);
        if ($len === 0) {
            return '';
        }
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($secret, 0, 4) . str_repeat('•', min(12, $len - 7)) . substr($secret, -3);
    }

    protected function asn1Length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $temp = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($temp)) . $temp;
    }

    protected function asn1Integer(string $unsignedBytes): string
    {
        $bytes = ltrim($unsignedBytes, "\x00");
        if ($bytes === '') {
            $bytes = "\x00";
        } elseif ((ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }

        return "\x02" . $this->asn1Length(strlen($bytes)) . $bytes;
    }

    protected function asn1Sequence(string $content): string
    {
        return "\x30" . $this->asn1Length(strlen($content)) . $content;
    }

    protected function asn1BitString(string $content): string
    {
        // Leading 0x00 indicates zero unused bits in the final octet
        $payload = "\x00" . $content;

        return "\x03" . $this->asn1Length(strlen($payload)) . $payload;
    }

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }

    protected function isPositiveIntegerValue(mixed $value): bool
    {
        if (is_int($value)) {
            return $value > 0;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed !== '' && ctype_digit($trimmed) && (int) $trimmed > 0;
        }

        return false;
    }
}
