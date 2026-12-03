<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TelegramOidcService
{
    public const SESSION_KEY = 'telegram_oidc_auth';
    public const JWKS_CACHE_KEY = 'telegram_oidc_jwks_v1';

    public function driver(): string
    {
        $driver = strtolower(trim((string) config('telegram.auth_driver', 'auto')));

        return in_array($driver, ['auto', 'oidc', 'bot_deeplink', 'both'], true) ? $driver : 'auto';
    }

    public function isConfigured(): bool
    {
        return trim((string) config('telegram.oidc.client_id', '')) !== ''
            && trim((string) config('telegram.oidc.client_secret', '')) !== '';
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

    public function resolveRedirectUri(): string
    {
        $configured = trim((string) config('telegram.oidc.redirect_uri', ''));
        if ($configured !== '') {
            return $configured;
        }

        return route('auth.telegram.oidc.callback');
    }

    public function resolveScopes(): string
    {
        $raw = trim((string) config('telegram.oidc.scopes', 'openid profile telegram:bot_access'));
        $parts = preg_split('/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (!in_array('openid', $parts, true)) {
            array_unshift($parts, 'openid');
        }

        return implode(' ', array_values(array_unique($parts)));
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

        $clientId = trim((string) config('telegram.oidc.client_id'));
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

        $clientId = trim((string) config('telegram.oidc.client_id'));
        $clientSecret = trim((string) config('telegram.oidc.client_secret'));
        $tokenUrl = trim((string) config('telegram.oidc.token_url', 'https://oauth.telegram.org/token'));
        $authMethod = strtolower(trim((string) config('telegram.oidc.token_auth_method', 'client_secret_basic')));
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

        $clientId = trim((string) config('telegram.oidc.client_id'));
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
