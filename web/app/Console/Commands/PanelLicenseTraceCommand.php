<?php

namespace App\Console\Commands;

use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Console\Command;

class PanelLicenseTraceCommand extends Command
{
    protected $signature = 'panel-license:trace {input : Watermark code (PXR-WM-...) or path to a leaked file}';

    protected $description = 'Trace a PanelXray watermark code or leaked file back to the owning license';

    public function handle(PanelLicenseService $service): int
    {
        $input = trim((string) $this->argument('input'));
        $content = is_file($input) ? (string) @file_get_contents($input) : $input;

        $found = $service->traceWatermark($content);
        if (!$found) {
            $this->error('Tidak ditemukan watermark PXR-WM-XXXXXXXXXXXX yang cocok di database lisensi.');
            return self::FAILURE;
        }

        $lic = $found['license'];
        $this->info('=== Watermark Teridentifikasi ===');
        $this->line('Watermark   : ' . $found['code']);
        $this->line('License Key : ' . $lic->license_key);
        $this->line('Label       : ' . $lic->label);
        $this->line('Status      : ' . $lic->status);
        $this->line('Allowed IP  : ' . ($lic->allowed_ip ?: '-'));
        $this->line('Last IP     : ' . ($lic->last_ip ?: '-'));
        if ($lic->user) {
            $this->line('Owner       : ' . ($lic->user->full_name ?: $lic->user->username ?: $lic->user->email));
        }

        return self::SUCCESS;
    }
}
