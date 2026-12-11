<?php

namespace App\Services\PanelLicense;

use App\Models\BotSetting;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class PanelLicenseCryptoService
{
    public const SETTING_PRIVATE_KEY = 'panel_license_private_key_enc';
    public const SETTING_PUBLIC_KEY = 'panel_license_public_key_pem';
    public const SETTING_PUBLISH_TOKEN = 'panel_license_publish_token_enc';
    public const SETTING_PUBLISH_TOKEN_HASH = 'panel_license_publish_token_hash';
    public const SETTING_PUBLISH_TOKEN_PREVIEW = 'panel_license_publish_token_preview';
    public const SETTING_AUTO_REVOKE_TAMPER = 'panel_license_auto_revoke_on_tamper';

    /**
     * Generate a new ECDSA P-256 (prime256v1) keypair and optionally persist it in bot_settings.
     *
     * @return array{private_key: string, public_key: string}
     */
    public function generateKeyPair(bool $persist = true): array
    {
        $config = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];

        $opensslCnf = $this->detectOpenSslConfigPath();
        if ($opensslCnf !== null) {
            $config['config'] = $opensslCnf;
        }

        $resource = @openssl_pkey_new($config);
        if ($resource === false) {
            throw new RuntimeException('Gagal membuat pasangan kunci ECDSA P-256 via OpenSSL: ' . (openssl_error_string() ?: 'unknown error'));
        }

        $privateKeyPem = '';
        $exported = @openssl_pkey_export($resource, $privateKeyPem, null, $config);
        if (!$exported || trim($privateKeyPem) === '') {
            throw new RuntimeException('Gagal mengekspor private key ECDSA P-256: ' . (openssl_error_string() ?: 'unknown error'));
        }

        $details = openssl_pkey_get_details($resource);
        $publicKeyPem = is_array($details) ? (string) ($details['key'] ?? '') : '';
        if (trim($publicKeyPem) === '') {
            throw new RuntimeException('Gagal mengekstrak public key ECDSA P-256.');
        }

        if ($persist) {
            BotSetting::setSetting(self::SETTING_PRIVATE_KEY, Crypt::encryptString($privateKeyPem));
            BotSetting::setSetting(self::SETTING_PUBLIC_KEY, $publicKeyPem);
        }

        return [
            'private_key' => $privateKeyPem,
            'public_key' => $publicKeyPem,
        ];
    }

    public function hasKeys(): bool
    {
        return $this->getPrivateKeyPem() !== '' && $this->getPublicKeyPem() !== '';
    }

    public function ensureKeysExist(): array
    {
        if ($this->hasKeys()) {
            return [
                'private_key' => $this->getPrivateKeyPem(),
                'public_key' => $this->getPublicKeyPem(),
            ];
        }

        return $this->generateKeyPair(true);
    }

    public function getPrivateKeyPem(): string
    {
        $envKey = trim((string) config('panel_license.private_key_pem', ''));
        if ($envKey !== '') {
            return str_replace('\n', "\n", $envKey);
        }

        $stored = BotSetting::getSetting(self::SETTING_PRIVATE_KEY);
        if (is_string($stored) && trim($stored) !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                return '';
            }
        }

        return '';
    }

    public function getPublicKeyPem(): string
    {
        $envKey = trim((string) config('panel_license.public_key_pem', ''));
        if ($envKey !== '') {
            return str_replace('\n', "\n", $envKey);
        }

        $stored = BotSetting::getSetting(self::SETTING_PUBLIC_KEY);
        return is_string($stored) ? trim($stored) . "\n" : '';
    }

    public function generatePublishToken(): string
    {
        $token = 'pxr_pub_' . bin2hex(random_bytes(32));
        $preview = substr($token, 0, 14) . '••••' . substr($token, -6);

        BotSetting::setSetting(self::SETTING_PUBLISH_TOKEN, Crypt::encryptString($token));
        BotSetting::setSetting(self::SETTING_PUBLISH_TOKEN_HASH, hash('sha256', $token));
        BotSetting::setSetting(self::SETTING_PUBLISH_TOKEN_PREVIEW, $preview);

        return $token;
    }

    public function getPublishToken(): string
    {
        $envToken = trim((string) config('panel_license.publish_token', ''));
        if ($envToken !== '') {
            return $envToken;
        }

        $stored = BotSetting::getSetting(self::SETTING_PUBLISH_TOKEN);
        if (is_string($stored) && trim($stored) !== '') {
            try {
                return trim(Crypt::decryptString($stored));
            } catch (\Throwable) {
                return '';
            }
        }

        return '';
    }

    public function hasPublishToken(): bool
    {
        return $this->getPublishToken() !== '';
    }

    public function getPublishTokenPreview(): string
    {
        $envToken = trim((string) config('panel_license.publish_token', ''));
        if ($envToken !== '') {
            return substr($envToken, 0, 12) . '••••' . substr($envToken, -4) . ' (.env)';
        }

        $preview = BotSetting::getSetting(self::SETTING_PUBLISH_TOKEN_PREVIEW);
        if (is_string($preview) && trim($preview) !== '') {
            return trim($preview);
        }

        $token = $this->getPublishToken();
        return $token !== '' ? (substr($token, 0, 14) . '••••' . substr($token, -6)) : '';
    }

    /**
     * Verify Bearer token + HMAC-SHA256(timestamp + "\n" + rawBody, token) with ±maxSkewSeconds anti-replay window.
     *
     * @return array{ok: bool, http_status?: int, code?: string, message?: string}
     */
    public function verifyPublishSignature(
        string $bearerToken,
        string $timestamp,
        string $signature,
        string $rawBody,
        int $maxSkewSeconds = 300
    ): array {
        $expectedToken = $this->getPublishToken();
        if ($expectedToken === '') {
            return [
                'ok' => false,
                'http_status' => 503,
                'code' => 'publish_token_not_configured',
                'message' => 'Release Publish Token belum dibuat di Admin Panel (/admin/panel-licenses?tab=security).',
            ];
        }

        if ($bearerToken === '' || !hash_equals($expectedToken, trim($bearerToken))) {
            return [
                'ok' => false,
                'http_status' => 401,
                'code' => 'invalid_publish_token',
                'message' => 'Publish Token tidak valid.',
            ];
        }

        $tsTrim = trim($timestamp);
        if ($tsTrim === '' || !ctype_digit($tsTrim)) {
            return [
                'ok' => false,
                'http_status' => 401,
                'code' => 'invalid_timestamp',
                'message' => 'Header X-Release-Timestamp tidak valid.',
            ];
        }

        $tsInt = (int) $tsTrim;
        if (abs(time() - $tsInt) > $maxSkewSeconds) {
            return [
                'ok' => false,
                'http_status' => 401,
                'code' => 'timestamp_expired',
                'message' => 'Timestamp request kedaluwarsa (periksa jam lokal atau ulangi rilis).',
            ];
        }

        $sigClean = strtolower(trim($signature));
        $expectedSig = hash_hmac('sha256', $tsTrim . "\n" . $rawBody, $expectedToken);
        if ($sigClean === '' || !hash_equals($expectedSig, $sigClean)) {
            return [
                'ok' => false,
                'http_status' => 401,
                'code' => 'invalid_signature',
                'message' => 'Tanda tangan HMAC-SHA256 tidak valid.',
            ];
        }

        return ['ok' => true];
    }

    /**
     * Sign a lease payload array with ECDSA P-256 + SHA-256.
     *
     * @return array{payload_b64: string, signature_b64: string, payload: array}
     */
    public function signLease(array $payload): array
    {
        $privateKeyPem = $this->getPrivateKeyPem();
        if ($privateKeyPem === '') {
            $keys = $this->ensureKeysExist();
            $privateKeyPem = $keys['private_key'];
        }

        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if ($privateKey === false) {
            throw new RuntimeException('Private key ECDSA P-256 tidak valid.');
        }

        $canonicalJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($canonicalJson)) {
            throw new RuntimeException('Gagal menyusun JSON lease.');
        }

        $signature = '';
        $signed = openssl_sign($canonicalJson, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (!$signed || $signature === '') {
            throw new RuntimeException('Gagal menandatangani lease lisensi.');
        }

        return [
            'payload_b64' => base64_encode($canonicalJson),
            'signature_b64' => base64_encode($signature),
            'payload' => $payload,
        ];
    }

    /**
     * Sign a release integrity manifest array with ECDSA P-256 + SHA-256.
     *
     * @return array{manifest_json: string, payload_b64: string, signature_b64: string}
     */
    public function signManifest(array $manifest): array
    {
        $privateKeyPem = $this->getPrivateKeyPem();
        if ($privateKeyPem === '') {
            $keys = $this->ensureKeysExist();
            $privateKeyPem = $keys['private_key'];
        }

        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if ($privateKey === false) {
            throw new RuntimeException('Private key ECDSA P-256 tidak valid.');
        }

        $canonicalJson = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($canonicalJson)) {
            throw new RuntimeException('Gagal menyusun JSON integrity manifest.');
        }

        $signature = '';
        $signed = openssl_sign($canonicalJson, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (!$signed || $signature === '') {
            throw new RuntimeException('Gagal menandatangani integrity manifest.');
        }

        return [
            'manifest_json' => $canonicalJson,
            'payload_b64' => base64_encode($canonicalJson),
            'signature_b64' => base64_encode($signature),
        ];
    }

    /**
     * Verify an ECDSA P-256 signed lease and return decoded payload or null if invalid.
     */
    public function verifyLease(string $payloadB64, string $signatureB64, ?string $publicKeyPem = null): ?array
    {
        $pubPem = trim((string) ($publicKeyPem ?? $this->getPublicKeyPem()));
        if ($pubPem === '') {
            return null;
        }

        $rawPayload = base64_decode($payloadB64, true);
        $rawSignature = base64_decode($signatureB64, true);
        if ($rawPayload === false || $rawSignature === false || $rawPayload === '' || $rawSignature === '') {
            return null;
        }

        $publicKey = @openssl_pkey_get_public($pubPem);
        if ($publicKey === false) {
            return null;
        }

        $ok = openssl_verify($rawPayload, $rawSignature, $publicKey, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            return null;
        }

        $decoded = json_decode($rawPayload, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function detectOpenSslConfigPath(): ?string
    {
        $envConf = getenv('OPENSSL_CONF');
        if (is_string($envConf) && $envConf !== '' && is_file($envConf)) {
            return $envConf;
        }

        $candidates = [
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
            'C:\\laragon\\bin\\php\\openssl.cnf',
            'C:\\xampp\\php\\extras\\ssl\\openssl.cnf',
            '/etc/ssl/openssl.cnf',
            '/usr/lib/ssl/openssl.cnf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
