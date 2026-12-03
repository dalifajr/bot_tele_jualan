<?php

namespace App\Console\Commands;

use App\Services\TelegramOidcService;
use Illuminate\Console\Command;

class TelegramOidcConfigCommand extends Command
{
    protected $signature = 'telegram:oidc-config
        {--status : Tampilkan ringkasan status konfigurasi Sign in with Telegram (OIDC)}
        {--sync-from-env : Sinkronkan konfigurasi OIDC dari web/.env ke database bot_settings (terenkripsi)}
        {--clear-db : Hapus override OIDC di database bot_settings agar kembali mengikuti web/.env}
        {--test : Uji koneksi live ke OIDC Discovery & JWKS Telegram}
        {--json : Tampilkan output dalam format JSON}';

    protected $description = 'Kelola, sinkronisasi, dan diagnosa konfigurasi Sign in with Telegram (OAuth 2.0 / OIDC)';

    public function handle(TelegramOidcService $oidc): int
    {
        $didAction = false;
        $exitCode = self::SUCCESS;
        $jsonPayload = [];

        if ($this->option('clear-db')) {
            $didAction = true;
            $oidc->clearDatabaseOverrides();
            $jsonPayload['cleared_db'] = true;

            if (!$this->option('json')) {
                $this->info('Override Sign in with Telegram di bot_settings berhasil dihapus (kembali mengikuti web/.env).');
            }
        }

        if ($this->option('sync-from-env')) {
            $didAction = true;
            $envSecret = trim((string) config('telegram.oidc.client_secret', ''));

            $oidc->saveSettingsToDatabase([
                'auth_driver' => (string) config('telegram.auth_driver', 'auto'),
                'client_id' => (string) config('telegram.oidc.client_id', ''),
                'client_secret' => $envSecret,
                'redirect_uri' => (string) config('telegram.oidc.redirect_uri', ''),
                'scopes' => (string) config('telegram.oidc.scopes', 'openid profile telegram:bot_access'),
                'token_auth_method' => (string) config('telegram.oidc.token_auth_method', 'client_secret_basic'),
                'allow_auto_register' => (bool) config('telegram.oidc.allow_auto_register', true),
                'require_totp_2fa' => (bool) config('telegram.oidc.require_totp_2fa', true),
            ], clearSecret: $envSecret === '');

            $jsonPayload['synced_from_env'] = true;

            if (!$this->option('json')) {
                $this->info('Konfigurasi Sign in with Telegram berhasil disinkronkan dari web/.env ke bot_settings (Client Secret terenkripsi).');
            }
        }

        if ($this->option('status') || (!$didAction && !$this->option('test'))) {
            $summary = $oidc->getAdminStatusSummary();
            $jsonPayload['status'] = $summary;

            if (!$this->option('json')) {
                $modeLabel = match ($summary['effective_mode']) {
                    'oidc' => 'OIDC AKTIF (Sign in with Telegram)',
                    'misconfigured' => 'OIDC DIPAKSA TETAPI KREDENSIAL BELUM LENGKAP',
                    default => 'FALLBACK BOT DEEP-LINK (Konvensional)',
                };

                $this->line('');
                $this->line('=== Status Sign in with Telegram (OIDC) ===');
                $this->line('  Mode Aktif      : ' . $modeLabel);
                $this->line('  Driver          : ' . $summary['driver']);
                $this->line('  Sumber Config   : ' . $summary['source']);
                $this->line('  Client ID       : ' . ($summary['client_id'] !== '' ? $summary['client_id'] : '<belum diisi>'));
                $this->line('  Client Secret   : ' . ($summary['has_client_secret'] ? ($summary['client_secret_masked'] . ' [' . $summary['client_secret_source'] . ']') : '<belum diisi>'));
                $this->line('  Redirect URI    : ' . $summary['redirect_uri_effective']);
                $this->line('  Trusted Origin  : ' . $summary['trusted_origin']);
                $this->line('  Scopes          : ' . $summary['scopes']);
                $this->line('  Token Auth      : ' . $summary['token_auth_method']);
                $this->line('  Auto Register   : ' . ($summary['allow_auto_register'] ? 'Ya' : 'Tidak'));
                $this->line('  Wajib TOTP 2FA  : ' . ($summary['require_totp_2fa'] ? 'Ya' : 'Tidak'));
                $this->line('');
                $this->line('  Panduan @BotFather -> Bot Settings -> Login Widget:');
                $this->line('    - Redirect URI   : ' . $summary['redirect_uri_effective']);
                $this->line('    - Trusted Origin : ' . $summary['trusted_origin']);
            }
        }

        if ($this->option('test')) {
            $result = $oidc->testConnection();
            $jsonPayload['test'] = $result;

            if (!$this->option('json')) {
                $this->line('');
                $this->line('=== Tes Koneksi OIDC & JWKS ===');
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
