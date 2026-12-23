<?php

namespace App\Console\Commands;

use App\Models\VpnAccount;
use App\Services\VpnService;
use App\Support\SystemTimezone;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RepairVpnExpiryDates extends Command
{
    protected $signature = 'vpn:repair-expiry-dates {--dry-run : Tampilkan akun yang akan dikoreksi tanpa mengubah database}';

    protected $description = 'Perbaiki tanggal expired_at akun VPN eksisting yang tergeser +7 jam akibat parsing UTC sebelum patch sinkronisasi timezone.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $tz = SystemTimezone::active();
        $fixed = 0;
        $skipped = 0;

        $accounts = VpnAccount::whereNotNull('expired_at')->orderBy('id')->get();

        foreach ($accounts as $account) {
            $currentInTz = $account->expired_at->copy()->timezone($tz);
            $target = null;
            $source = '';

            // Source 1: Authoritative YYYY-MM-DD from stored remote panel payload
            $payloadExp = is_array($account->config_payload) ? trim((string) ($account->config_payload['expired_at'] ?? '')) : '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $payloadExp)) {
                $candidate = VpnService::parseRemoteExpiryDate($payloadExp);
                if ($candidate && $candidate->format('Y-m-d H:i:s') !== $currentInTz->format('Y-m-d H:i:s')) {
                    $target = $candidate;
                    $source = "payload({$payloadExp})";
                }
            }

            // Source 2: Legacy UTC endOfDay() artifact (23:59:59 UTC shows up as 06:59:59 WIB next day)
            if (!$target) {
                $utcFormatted = $account->expired_at->copy()->timezone('UTC')->format('H:i:s');
                if ($utcFormatted === '23:59:59' && $tz !== 'UTC') {
                    $utcDate = $account->expired_at->copy()->timezone('UTC')->format('Y-m-d');
                    $candidate = Carbon::createFromFormat('Y-m-d', $utcDate, $tz)->endOfDay();
                    if ($candidate->format('Y-m-d H:i:s') !== $currentInTz->format('Y-m-d H:i:s')) {
                        $target = $candidate;
                        $source = "utc_shift({$utcDate})";
                    }
                }
            }

            if (!$target) {
                $skipped++;
                continue;
            }

            $this->line(sprintf(
                '%s #%d %s (%s): %s %s -> %s %s [%s]',
                $dryRun ? '[DRY-RUN]' : '[FIXED]',
                $account->id,
                $account->username,
                strtoupper((string) $account->protocol),
                $currentInTz->format('Y-m-d H:i:s'),
                SystemTimezone::abbr($tz),
                $target->format('Y-m-d H:i:s'),
                SystemTimezone::abbr($tz),
                $source
            ));

            if (!$dryRun) {
                $account->forceFill(['expired_at' => $target])->save();
            }

            $fixed++;
        }

        $this->info(sprintf(
            'Selesai (%s): %d akun dikoreksi, %d akun sudah sinkron.',
            $dryRun ? 'dry-run' : 'live',
            $fixed,
            $skipped
        ));

        return self::SUCCESS;
    }
}
