<?php

namespace App\Services;

use App\Models\BotSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class GoogleOidcService
{
    public const SESSION_KEY = 'google_oidc_auth';
    public const JWKS_CACHE_KEY = 'google_oidc_jwks_v1';
    public const SETTINGS_CACHE_KEY = 'google_oidc_settings_v1';
    public const SECRET_PREFIX = 'enc:';

    public const POLICY_MANUAL_LINK = 'require_manual_link';
    public const POLICY_AUTO_LINK_CUSTOMER = 'auto_link_customer';

    /**
     * Mapping of logical Google OIDC setting names to bot_settings keys.
     *
     * @var array<string, string>
     */
    public const DB_KEYS = [
        'enabled' => 'google_oidc_enabled',
        'client_id' => 'google_oidc_client_id',
        'client_secret' => 'google_oidc_client_secret',
        'redirect_uri' => 'google_oidc_redirect_uri',
        'scopes' => 'google_oidc_scopes',
        'allow_auto_register' => 'google_oidc_allow_auto_register',
        'existing_email_policy' => 'google_oidc_existing_email_policy',
        'require_totp_2fa' => 'google_oidc_require_totp_2fa',
    ];

    /**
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
                Log::warning('Failed to decrypt google_oidc_client_secret from bot_settings; falling back to env.', [
                    'error' => $e->getMessage(),
                ]);

                return '';
            }
        }

        return $raw;
    }

    public function isEnabled(): bool
    {
        $db = $this->getDbSettings();
        if (array_key_exists(self::DB_KEYS['enabled'], $db) && trim($db[self::DB_KEYS['enabled']]) !== '') {
            return filter_var($db[self::DB_KEYS['enabled']], FILTER_VALIDATE_BOOL);
        }

        return (bool) config('google.enabled', false);
    }

    public function clientId(): string
    {
        $db = $this->getDbSettings();
        $dbVal = trim((string) ($db[self::DB_KEYS['client_id']] ?? ''));
        if ($dbVal !== '') {
            return $dbVal;
        }

        return trim((string) config('google.oidc.client_id', ''));
    }

    public function clientSecret(): string
    {
        $db = $this->getDbSettings();
        $dbSecret = $this->decryptSecret($db[self::DB_KEYS['client_secret']] ?? null);
        if ($dbSecret !== '') {
            return $dbSecret;
        }

        return trim((string) config('google.oidc.client_secret', ''));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function isActive(): bool
    {
        return $this->isEnabled() && $this->isConfigured();
    }

    public function configuredRedirectUri(): string
    {
        $db = $this->getDbSettings();
        $dbVal = trim((string) ($db[self::DB_KEYS['redirect_uri']] ?? ''));
        if ($dbVal !== '') {
            return $dbVal;
        }

        return trim((string) config('google.oidc.redirect_uri', ''));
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
            return route('auth.google.oidc.callback');
        } catch (\Throwable $e) {
            $base = rtrim((string) config('app.url', 'http://localhost'), '/');

            return $base . '/auth/google/oidc/callback';
        }
    }

    public function resolveAuthorizedOrigin(): string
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
        $raw = $dbVal !== '' ? $dbVal : trim((string) config('google.oidc.scopes', 'openid email profile'));
        $parts = preg_split('/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (['openid', 'email'] as $requiredScope) {
            if (!in_array($requiredScope, $parts, true)) {
                array_unshift($parts, $requiredScope);
            }
        }

        return implode(' ', array_values(array_unique($parts)));
    }

    public function allowAutoRegister(): bool
    {
        $db = $this->getDbSettings();
        if (array_key_exists(self::DB_KEYS['allow_auto_register'], $db) && trim($db[self::DB_KEYS['allow_auto_register']]) !== '') {
            return filter_var($db[self::DB_KEYS['allow_auto_register']], FILTER_VALIDATE_BOOL);
        }

        return (bool) config('google.oidc.allow_auto_register', true);
    }

    public function existingEmailPolicy(): string
    {
        $db = $this->getDbSettings();
        $dbVal = strtolower(trim((string) ($db[self::DB_KEYS['existing_email_policy']] ?? '')));
        if (in_array($dbVal, [self::POLICY_MANUAL_LINK, self::POLICY_AUTO_LINK_CUSTOMER], true)) {
            return $dbVal;
        }

        $envVal = strtolower(trim((string) config('google.oidc.existing_email_policy', self::POLICY_MANUAL_LINK)));

        return in_array($envVal, [self::POLICY_MANUAL_LINK, self::POLICY_AUTO_LINK_CUSTOMER], true)
            ? $envVal
            : self::POLICY_MANUAL_LINK;
    }

    public function requireTotp2fa(): bool
    {
        $db = $this->getDbSettings();
        if (array_key_exists(self::DB_KEYS['require_totp_2fa'], $db) && trim($db[self::DB_KEYS['require_totp_2fa']]) !== '') {
            return filter_var($db[self::DB_KEYS['require_totp_2fa']], FILTER_VALIDATE_BOOL);
        }

        return (bool) config('google.oidc.require_totp_2fa', true);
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
        $envSecret = trim((string) config('google.oidc.client_secret', ''));

        $secretSource = 'none';
        $activeSecret = '';
        if ($dbSecret !== '') {
            $secretSource = 'database';
            $activeSecret = $dbSecret;
        } elseif ($envSecret !== '') {
            $secretSource = 'env';
            $activeSecret = $envSecret;
        }

        $envClientId = trim((string) config('google.oidc.client_id', ''));
        $hasDbOverride = false;
        foreach (self::DB_KEYS as $dbKey) {
            if (isset($db[$dbKey]) && trim($db[$dbKey]) !== '') {
                $hasDbOverride = true;
                break;
            }
        }
        $hasEnvConfig = $envClientId !== '' || $envSecret !== '' || (bool) config('google.enabled', false);

        $source = 'none';
        if ($hasDbOverride && $hasEnvConfig) {
            $source = 'database+env';
        } elseif ($hasDbOverride) {
            $source = 'database';
        } elseif ($hasEnvConfig) {
            $source = 'env';
        }

        $enabled = $this->isEnabled();
        $isConfigured = $this->isConfigured();
        $effectiveMode = 'disabled';
        if ($enabled && !$isConfigured) {
            $effectiveMode = 'misconfigured';
        } elseif ($enabled && $isConfigured) {
            $effectiveMode = 'active';
        }

        return [
            'enabled' => $enabled,
            'effective_mode' => $effectiveMode,
            'is_configured' => $isConfigured,
            'is_active' => $this->isActive(),
            'client_id' => $this->clientId(),
            'has_client_secret' => $activeSecret !== '',
            'has_db_secret' => $dbSecret !== '',
            'client_secret_source' => $secretSource,
            'client_secret_masked' => $this->maskSecret($activeSecret),
            'redirect_uri_configured' => $this->configuredRedirectUri(),
            'redirect_uri_effective' => $this->resolveRedirectUri(),
            'default_redirect_uri' => $this->defaultRedirectUri(),
            'authorized_origin' => $this->resolveAuthorizedOrigin(),
            'scopes' => $this->resolveScopes(),
            'allow_auto_register' => $this->allowAutoRegister(),
            'existing_email_policy' => $this->existingEmailPolicy(),
            'require_totp_2fa' => $this->requireTotp2fa(),
            'source' => $source,
        ];
    }

    /**
     * Save Google OIDC settings into bot_settings with encrypted client_secret and cache invalidation.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSettingsToDatabase(array $data, bool $clearSecret = false): void
    {
        $simpleFields = [
            'client_id',
            'redirect_uri',
            'scopes',
            'existing_email_policy',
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

        foreach (['enabled', 'allow_auto_register', 'require_totp_2fa'] as $boolField) {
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

    public function clearDatabaseOverrides(): void
    {
        BotSetting::whereIn('key', array_values(self::DB_KEYS))->delete();
        $this->forgetSettingsCache();
        Cache::forget('nav:global_settings');
    }

    /**
     * Run live diagnostic checks on Google OIDC configuration, discovery metadata, and JWKS RSA keys.
     *
     * @return array{success: bool, message: string, checks: array<int, array{label: string, ok: bool, detail: string}>}
     */
    public function testConnection(): array
    {
        $checks = [];
        $allOk = true;

        $clientId = $this->clientId();
        $clientIdOk = $clientId !== '';
        $checks[] = [
            'label' => 'Client ID',
            'ok' => $clientIdOk,
            'detail' => $clientIdOk
                ? ('Terisi (' . $this->maskClientId($clientId) . ')')
                : 'Belum diisi (ambil OAuth 2.0 Web Client ID dari Google Cloud Console).',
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
            'label' => 'Authorized Redirect URI',
            'ok' => $redirectOk,
            'detail' => $redirectOk ? $redirectUri : "URL tidak valid untuk Google OAuth ({$redirectUri}). Harus menggunakan https://.",
        ];
        if (!$redirectOk) {
            $allOk = false;
        }

        $discoveryUrl = trim((string) config('google.oidc.discovery_url', 'https://accounts.google.com/.well-known/openid-configuration'));
        $timeout = max(3, (int) config('google.oidc.http_timeout', 10));

        try {
            $discResp = Http::timeout($timeout)->acceptJson()->get($discoveryUrl);
            $discIssuer = rtrim((string) ($discResp->json('issuer') ?? ''), '/');
            $discOk = $discResp->successful() && in_array($discIssuer, $this->allowedIssuers(), true);
            $checks[] = [
                'label' => 'Google OIDC Discovery',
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
                'label' => 'Google OIDC Discovery',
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
                'label' => 'Google JWKS & OpenSSL RS256',
                'ok' => $jwksOk,
                'detail' => $jwksOk
                    ? "{$validRsaCount} kunci RSA valid" . (!empty($kids) ? ' (kid: ' . implode(', ', array_slice($kids, 0, 3)) . ')' : '')
                    : 'Tidak ada kunci publik RSA valid pada JWKS Google.',
            ];
            if (!$jwksOk) {
                $allOk = false;
            }
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => 'Google JWKS & OpenSSL RS256',
                'ok' => false,
                'detail' => $e->getMessage(),
            ];
            $allOk = false;
        }

        return [
            'success' => $allOk,
            'message' => $allOk
                ? __('Koneksi Sign in with Google (OIDC & JWKS) sehat dan siap digunakan!')
                : __('Beberapa pengecekan Sign in with Google belum lulus. Periksa detail di bawah.'),
            'checks' => $checks,
        ];
    }

    /**
     * Build Google OIDC authorization URL with PKCE (S256), CSRF state, and replay nonce.
     *
     * @return array{url: string, session_payload: array<string, mixed>}
     */
    public function createAuthorizationRequest(string $intent = 'login', ?int $linkingUserId = null): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Sign in with Google (Client ID / Client Secret) belum lengkap.');
        }

        $clientId = $this->clientId();
        $authorizeUrl = rtrim(trim((string) config('google.oidc.authorize_url', 'https://accounts.google.com/o/oauth2/v2/auth')), '?');
        $redirectUri = $this->resolveRedirectUri();
        $scope = $this->resolveScopes();
        $ttlMinutes = max(1, (int) config('google.oidc.state_ttl_minutes', 10));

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
            'prompt' => 'select_account',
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
     * Exchange authorization code for tokens at Google's OAuth 2.0 token endpoint.
     *
     * @return array<string, mixed>
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier, ?string $redirectUri = null): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Sign in with Google (Client ID / Client Secret) belum lengkap.');
        }

        $clientId = $this->clientId();
        $clientSecret = $this->clientSecret();
        $tokenUrl = trim((string) config('google.oidc.token_url', 'https://oauth2.googleapis.com/token'));
        $timeout = max(3, (int) config('google.oidc.http_timeout', 10));
        $resolvedRedirectUri = $redirectUri ?: $this->resolveRedirectUri();

        $response = Http::timeout($timeout)->acceptJson()->asForm()->post($tokenUrl, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $resolvedRedirectUri,
            'code_verifier' => $codeVerifier,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ]);

        if (!$response->successful()) {
            Log::warning('Google OIDC token exchange failed', [
                'status' => $response->status(),
                'error' => $response->json('error'),
                'error_description' => $response->json('error_description'),
            ]);
            throw new RuntimeException('Gagal menukar kode otorisasi dengan server Google.');
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['id_token']) || !is_string($data['id_token'])) {
            Log::warning('Google OIDC token response missing id_token', [
                'status' => $response->status(),
                'keys' => is_array($data) ? array_keys($data) : [],
            ]);
            throw new RuntimeException('Respon token Google tidak mengandung id_token yang valid.');
        }

        return $data;
    }

    /**
     * Verify a Google OIDC JWT id_token (RS256) using Google's JWKS public keys.
     *
     * @return array<string, mixed>
     */
    public function verifyIdToken(string $idToken, ?string $expectedNonce = null): array
    {
        $segments = explode('.', $idToken);
        if (count($segments) !== 3) {
            throw new RuntimeException('Format id_token Google tidak valid.');
        }

        [$headerB64, $payloadB64, $signatureB64] = $segments;

        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (!is_array($header) || !is_array($payload) || $signature === '') {
            throw new RuntimeException('Payload atau header id_token Google rusak.');
        }

        $alg = (string) ($header['alg'] ?? '');
        if ($alg !== 'RS256') {
            throw new RuntimeException('Algoritma signature id_token Google tidak didukung.');
        }

        $kid = isset($header['kid']) ? (string) $header['kid'] : null;
        $jwk = $this->resolveSigningJwk($kid);
        if (!$jwk) {
            throw new RuntimeException('Kunci publik Google (JWKS) tidak ditemukan.');
        }

        $pem = $this->jwkToRsaPem($jwk);
        $publicKey = openssl_pkey_get_public($pem);
        if ($publicKey === false) {
            throw new RuntimeException('Gagal memuat kunci publik RSA Google.');
        }

        $signedData = $headerB64 . '.' . $payloadB64;
        $verified = openssl_verify($signedData, $signature, $publicKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('Verifikasi tanda tangan digital id_token Google gagal.');
        }

        $this->validateClaims($payload, $expectedNonce);

        return $payload;
    }

    /**
     * Extract normalized Google user profile from verified OIDC claims.
     *
     * @param  array<string, mixed>  $claims
     * @return array{google_id: string, email: string, email_verified: bool, full_name: string, picture: ?string}
     */
    public function extractUserProfile(array $claims): array
    {
        $googleId = trim((string) ($claims['sub'] ?? ''));
        if ($googleId === '' || strlen($googleId) > 64) {
            throw new RuntimeException('Klaim subject (sub) Google pada token OIDC tidak valid.');
        }

        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Akun Google tidak menyertakan alamat email yang valid.');
        }

        $rawVerified = $claims['email_verified'] ?? false;
        $emailVerified = $rawVerified === true || $rawVerified === 'true' || $rawVerified === 1 || $rawVerified === '1';
        if (!$emailVerified) {
            throw new RuntimeException('Email akun Google Anda belum terverifikasi oleh Google.');
        }

        $fullName = trim((string) ($claims['name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim(
                ((string) ($claims['given_name'] ?? '')) . ' ' . ((string) ($claims['family_name'] ?? ''))
            );
        }
        if ($fullName === '') {
            $fullName = strstr($email, '@', true) ?: 'Google User';
        }

        $picture = isset($claims['picture']) && is_string($claims['picture']) && trim($claims['picture']) !== ''
            ? trim($claims['picture'])
            : null;

        return [
            'google_id' => $googleId,
            'email' => $email,
            'email_verified' => true,
            'full_name' => $fullName,
            'picture' => $picture,
        ];
    }

    /**
     * Validate standard Google OIDC claims (iss, aud, exp, nbf, iat, nonce).
     *
     * @param  array<string, mixed>  $payload
     */
    protected function validateClaims(array $payload, ?string $expectedNonce = null): void
    {
        $actualIssuer = rtrim(trim((string) ($payload['iss'] ?? '')), '/');
        if ($actualIssuer === '' || !in_array($actualIssuer, $this->allowedIssuers(), true)) {
            throw new RuntimeException('Issuer id_token Google tidak sesuai.');
        }

        $clientId = $this->clientId();
        $aud = $payload['aud'] ?? null;
        $audMatches = false;
        if (is_string($aud)) {
            $audMatches = hash_equals($clientId, $aud);
        } elseif (is_array($aud)) {
            foreach ($aud as $entry) {
                if (is_string($entry) && hash_equals($clientId, $entry)) {
                    $audMatches = true;
                    break;
                }
            }
        }
        if (!$audMatches) {
            throw new RuntimeException('Audience id_token Google tidak sesuai dengan Client ID aplikasi.');
        }

        $now = time();
        $leeway = 60;

        if (!isset($payload['exp']) || !is_numeric($payload['exp']) || ((int) $payload['exp'] + $leeway) <= $now) {
            throw new RuntimeException('Token login Google sudah kedaluwarsa.');
        }

        if (isset($payload['nbf']) && is_numeric($payload['nbf']) && ((int) $payload['nbf'] - $leeway) > $now) {
            throw new RuntimeException('Token login Google belum berlaku.');
        }

        if (isset($payload['iat']) && is_numeric($payload['iat']) && ((int) $payload['iat'] - 300) > $now) {
            throw new RuntimeException('Timestamp penerbitan token Google tidak valid.');
        }

        if ($expectedNonce !== null && $expectedNonce !== '') {
            $actualNonce = is_string($payload['nonce'] ?? null) ? $payload['nonce'] : '';
            if ($actualNonce === '' || !hash_equals($expectedNonce, $actualNonce)) {
                throw new RuntimeException('Verifikasi nonce id_token Google gagal.');
            }
        }
    }

    /**
     * @return array<int, string>
     */
    protected function allowedIssuers(): array
    {
        $configured = rtrim(trim((string) config('google.oidc.issuer', 'https://accounts.google.com')), '/');
        $issuers = [$configured];
        if ($configured === 'https://accounts.google.com') {
            $issuers[] = 'accounts.google.com';
        }

        return array_values(array_unique($issuers));
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function resolveSigningJwk(?string $kid): ?array
    {
        $keys = $this->fetchJwks(false);
        $matched = $this->findMatchingRsaKey($keys, $kid);

        if ($matched !== null) {
            return $matched;
        }

        // Key rotation fallback: refresh JWKS once from Google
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

        $jwksUrl = trim((string) config('google.oidc.jwks_url', 'https://www.googleapis.com/oauth2/v3/certs'));
        $timeout = max(3, (int) config('google.oidc.http_timeout', 10));
        $ttl = max(300, (int) config('google.oidc.jwks_cache_ttl', 21600));

        $response = Http::timeout($timeout)->acceptJson()->get($jwksUrl);
        if (!$response->successful()) {
            Log::warning('Failed to fetch Google OIDC JWKS', [
                'status' => $response->status(),
                'url' => $jwksUrl,
            ]);
            throw new RuntimeException('Gagal mengunduh kunci publik JWKS dari Google.');
        }

        $keys = $response->json('keys');
        if (!is_array($keys) || empty($keys)) {
            throw new RuntimeException('Data JWKS Google kosong atau tidak valid.');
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

    protected function maskClientId(string $clientId): string
    {
        $len = strlen($clientId);
        if ($len <= 18) {
            return $clientId;
        }

        return substr($clientId, 0, 10) . '...' . substr($clientId, -18);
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
}
