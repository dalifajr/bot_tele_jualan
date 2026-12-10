<?php

namespace App\Console\Commands;

use App\Services\GoogleOidcService;
use Illuminate\Console\Command;

class GoogleOidcConfigCommand extends Command
{
    protected $signature = 'google:oidc-config
        {--status : Tampilkan ringkasan status konfigurasi Sign in with Google (OIDC)}
        {--sync-from-env : Sinkronkan konfigurasi Google OIDC dari web/.env ke database bot_settings (terenkripsi)}
        {--clear-db : Hapus override Google OIDC di database bot_settings agar kembali mengikuti web/.env}
        {--test : Uji koneksi live ke Google OIDC Discovery & JWKS}
        {--json : Tampilkan output dalam format JSON}';

    protected $description = 'Kelola, sinkronisasi, dan diagnosa konfigurasi Sign in with Google (OAuth 2.0 / OIDC)';

    public function handle(GoogleOidcService $oidc): int
    {
        $didAction = false;
        $exitCode = self::SUCCESS;
        $jsonPayload = [];

        if ($this->option('clear-db')) {
            $didAction = true;
            $oidc->clearDatabaseOverrides();
            $jsonPayload['cleared_db'] = true;

            if (!$this->option('json')) {
                $this->info('Override Sign in with Google di bot_settings berhasil dihapus (kembali mengikuti web/.env).');
            }
        }

        if ($this->option('sync-from-env')) {
            $didAction = true;
            $envSecret = trim((string) config('google.oidc.client_secret', ''));

            $oidc->saveSettingsToDatabase([
                'enabled' => (bool) config('google.enabled', false),
                'client_id' => (string) config('google.oidc.client_id', ''),
                'client_secret' => $envSecret,
                'redirect_uri' => (string) config('google.oidc.redirect_uri', ''),
                'scopes' => (string) config('google.oidc.scopes', 'openid email profile'),
                'existing_email_policy' => (string) config('google.oidc.existing_email_policy', GoogleOidcService::POLICY_MANUAL_LINK),
                'allow_auto_register' => (bool) config('google.oidc.allow_auto_register', true),
                'require_totp_2fa' => (bool) config('google.oidc.require_totp_2fa', true),
            ], clearSecret: $envSecret === '');

            $jsonPayload['synced_from_env'] = true;

            if (!$this->option('json')) {
                $this->info('Konfigurasi Sign in with Google berhasil disinkronkan dari web/.env ke bot_settings (Client Secret terenkripsi).');
            }
        }

        if ($this->option('status') || (!$didAction && !$this->option('test'))) {
            $summary = $oidc->getAdminStatusSummary();
            $jsonPayload['status'] = $summary;

            if (!$this->option('json')) {
                $modeLabel = match ($summary['effective_mode']) {
                    'active' => 'AKTIF (Sign in with Google)',
                    'misconfigured' => 'DIAKTIFKAN TETAPI KREDENSIAL BELUM LENGKAP',
                    default => 'NONAKTIF',
                };

                $this->line('');
                $this->line('=== Status Sign in with Google (OAuth 2.0 / OIDC) ===');
                $this->line('  Mode Aktif         : ' . $modeLabel);
                $this->line('  Sumber Config      : ' . $summary['source']);
                $this->line('  Client ID          : ' . ($summary['client_id'] !== '' ? $summary['client_id'] : '<belum diisi>'));
                $this->line('  Client Secret      : ' . ($summary['has_client_secret'] ? ($summary['client_secret_masked'] . ' [' . $summary['client_secret_source'] . ']') : '<belum diisi>'));
                $this->line('  Redirect URI       : ' . $summary['redirect_uri_effective']);
                $this->line('  Authorized Origin  : ' . $summary['authorized_origin']);
                $this->line('  Scopes             : ' . $summary['scopes']);
                $this->line('  Email Lama Policy  : ' . $summary['existing_email_policy']);
                $this->line('  Auto Register      : ' . ($summary['allow_auto_register'] ? 'Ya' : 'Tidak'));
                $this->line('  Wajib TOTP 2FA     : ' . ($summary['require_totp_2fa'] ? 'Ya' : 'Tidak'));
                $this->line('');
                $this->line('  Panduan Google Cloud Console -> APIs & Services -> Credentials -> OAuth 2.0 Client ID:');
                $this->line('    - Authorized JavaScript origins : ' . $summary['authorized_origin']);
                $this->line('    - Authorized redirect URIs      : ' . $summary['redirect_uri_effective']);
            }
        }

        if ($this->option('test')) {
            $result = $oidc->testConnection();
            $jsonPayload['test'] = $result;

            if (!$this->option('json')) {
                $this->line('');
                $this->line('=== Tes Koneksi Google OIDC & JWKS ===');
                foreach ($result['checks'] as $check) {
                    $mark = $check['ok'] ? '[OK]' : '[FAIL]';
                    $this->line("  {$mark} {$check['label']}: {$check['detail']}");
                }
                $this->line('');
                if ($result['success']) {
                    $this->info($result['message']);
                } else {
                    $this->error($result['message']);
                }
            }

            if (!$result['success']) {
                $exitCode = self::FAILURE;
            }
        }

        if ($this->option('json')) {
            $this->line((string) json_encode($jsonPayload, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        }

        return $exitCode;
    }
}
