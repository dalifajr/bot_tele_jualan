<?php

namespace App\Console\Commands;

use App\Services\PanelLicense\PanelLicenseCryptoService;
use Illuminate\Console\Command;

class PanelLicenseKeygenCommand extends Command
{
    protected $signature = 'panel-license:keygen
        {--force : Overwrite existing ECDSA P-256 keypair}
        {--show-public : Display the active public key PEM}';

    protected $description = 'Generate or inspect ECDSA P-256 signing keys for PanelXray licenses';

    public function handle(PanelLicenseCryptoService $crypto): int
    {
        if ($this->option('show-public')) {
            $pub = $crypto->getPublicKeyPem();
            if ($pub === '') {
                $this->warn('Belum ada pasangan kunci ECDSA P-256. Jalankan `php artisan panel-license:keygen`.');
                return self::FAILURE;
            }
            $this->line($pub);
            return self::SUCCESS;
        }

        if ($crypto->hasKeys() && !$this->option('force')) {
            $this->warn('Pasangan kunci ECDSA P-256 sudah ada. Gunakan --force untuk merotasi kunci.');
            $this->line($crypto->getPublicKeyPem());
            return self::SUCCESS;
        }

        $keys = $crypto->generateKeyPair(true);
        $this->info('Pasangan kunci ECDSA P-256 baru berhasil dibuat dan disimpan terenkripsi.');
        $this->line($keys['public_key']);

        return self::SUCCESS;
    }
}
