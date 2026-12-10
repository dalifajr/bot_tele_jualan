<?php

namespace App\Console\Commands;

use App\Services\Vpn\VpnFailoverService;
use Illuminate\Console\Command;

class MonitorVpnServersCommand extends Command
{
    protected $signature = 'vpn:monitor-servers';

    protected $description = 'Ping all active VPN servers, send outage alerts, and execute auto_full failover when threshold is reached';

    public function handle(VpnFailoverService $failover): int
    {
        $summary = $failover->monitorAllServers();

        $this->info(sprintf(
            'Checked=%d Online=%d Offline=%d Alerts=%d Failovers=%d',
            $summary['checked'],
            $summary['online'],
            $summary['offline'],
            $summary['alerts_sent'],
            $summary['failovers_triggered']
        ));

        return self::SUCCESS;
    }
}
