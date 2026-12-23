<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BotSetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\VpnAccount;
use App\Models\VpnServer;
use App\Models\VpnSniPreset;
use App\Notifications\OrderCreatedNotification;
use App\Services\TelegramService;
use App\Services\Vpn\VpnFailoverService;
use App\Services\VpnService;
use App\Support\RespondsWithBackgroundTask;
use App\Support\VpnSniPresets;
use App\Support\VpnTrafficClassifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VpnAccountController extends Controller
{
    use RespondsWithBackgroundTask;
    public function index(Request $request, ?VpnService $vpnService = null)
    {
        $vpnService = $vpnService ?? app(VpnService::class);
        $requestedTab = strtolower((string) $request->query('tab', 'accounts'));
        $activeTab = in_array($requestedTab, ['accounts', 'servers', 'activity', 'sni-templates'], true) ? $requestedTab : 'accounts';
        $activityCategories = VpnTrafficClassifier::categoryOptions();
        $activityInitialUser = trim((string) $request->query('activity_user', ''));
        $activityInitialServer = $request->filled('activity_server') ? (int) $request->query('activity_server') : null;
        $sniPresets = collect(VpnSniPresets::all(true))->values();

        // Instant Blade Shell: do NOT block initial HTML render on external VPS REST/SSH sync.
        // Fresh traffic & remote statuses are hydrated asynchronously right after page paint via POST /admin/vpn-accounts/live-sync.

        $query = VpnAccount::with(['user', 'order', 'vpnServer', 'gatewayServer', 'routedServer', 'suspendedBy'])
            ->orderByDesc('created_at');

        if ($request->filled('server_id')) {
            $query->where('vpn_server_id', (int) $request->input('server_id'));
        }
        if ($request->filled('protocol')) {
            $query->where('protocol', strtolower((string) $request->input('protocol')));
        }
        if ($request->filled('status')) {
            $status = strtolower((string) $request->input('status'));
            if ($status === 'expired') {
                $query->where(function ($q) {
                    $q->where('status', 'expired')
                      ->orWhere(function ($q2) {
                          $q2->where('status', 'active')->whereNotNull('expired_at')->where('expired_at', '<', now());
                      });
                });
            } elseif ($status === 'expired_grace') {
                $query->where('status', 'suspended')
                    ->where('suspended_by_role', 'system')
                    ->where(function ($q) {
                        $q->where(function ($q2) {
                            $q2->whereNotNull('expired_at')->where('expired_at', '<=', now());
                        })->orWhere('suspended_reason', 'like', '%Kadaluarsa%')
                          ->orWhere('suspended_reason', 'like', '%expired%');
                    });
            } elseif ($status === 'expiring_soon') {
                $query->where('status', 'active')
                    ->whereNotNull('expired_at')
                    ->where('expired_at', '>', now())
                    ->where('expired_at', '<=', now()->addHours(72));
            } else {
                $query->where('status', $status);
            }
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('server_ip', 'like', "%{$search}%")
                  ->orWhere('external_ref', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('username', 'like', "%{$search}%")
                         ->orWhere('full_name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $rawTrafficRange = (string) $request->query('traffic_range', 'all');
        if ($rawTrafficRange === '1d') {
            $rawTrafficRange = 'today';
        }
        $trafficRange = in_array($rawTrafficRange, ['all', 'today', '7d', '30d', 'month'], true)
            ? $rawTrafficRange
            : 'all';

        $accounts = $query->paginate(20)->withQueryString();
        $trafficSummary = $vpnService->resolveTrafficForRange(
            $trafficRange,
            null,
            $accounts->pluck('id')->all()
        );

        $servers = VpnServer::with(['fallbackServer', 'failedOverToServer'])
            ->withCount(['vpnAccounts', 'products'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $customers = User::orderBy('full_name')
            ->orderBy('username')
            ->take(60)
            ->get(['id', 'full_name', 'username', 'email', 'telegram_id', 'role']);

        $vpnProducts = Product::with('vpnServer')
            ->where('is_vpn', true)
            ->where('is_suspended', false)
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => VpnAccount::count(),
            'active' => VpnAccount::where('status', 'active')->count(),
            'expiring_soon' => VpnAccount::where('status', 'active')
                ->whereNotNull('expired_at')
                ->where('expired_at', '>', now())
                ->where('expired_at', '<=', now()->addHours(72))
                ->count(),
            'suspended' => VpnAccount::where('status', 'suspended')->count(),
            'expired_grace' => VpnAccount::where('status', 'suspended')
                ->where('suspended_by_role', 'system')
                ->whereNotNull('expired_at')
                ->where('expired_at', '<=', now())
                ->count(),
            'failed' => VpnAccount::whereIn('status', ['failed', 'provisioning'])->count(),
        ];

        $serverStats = [
            'total' => $servers->count(),
            'active' => $servers->where('is_active', true)->count(),
            'api_driver' => $servers->where('driver', VpnServer::DRIVER_VPNXRAY_API)->count(),
            'online' => $servers->where('last_status', 'online')->count(),
        ];

        $serverLicenses = [];
        try {
            $allPanelLicenses = \App\Models\PanelLicense::all();
            if ($allPanelLicenses->isNotEmpty()) {
                $panelLicenseSvc = app(\App\Services\PanelLicense\PanelLicenseService::class);
                foreach ($servers as $srv) {
                    $matchedLic = $panelLicenseSvc->findMatchingLicenseForVpnServer($srv, $allPanelLicenses);
                    if ($matchedLic) {
                        $serverLicenses[$srv->id] = $matchedLic;
                    }
                }
            }
        } catch (\Throwable) {
            // Non-blocking if panel_licenses table not yet migrated
        }

        $needsLiveSync = $servers->where('is_active', true)->isNotEmpty();
        $lastSyncedAt = \Illuminate\Support\Facades\Cache::get('admin_vpn_last_synced_at');
        $gatewaySvc = app(\App\Services\Vpn\VpnGatewayService::class);
        $gatewaySummary = $gatewaySvc->getSettingsSummary();
        $protectedRelayUuids = $gatewaySvc->protectedRelayUuids();

        return view('admin.vpn.index', compact(
            'activeTab',
            'activityCategories',
            'activityInitialUser',
            'activityInitialServer',
            'sniPresets',
            'accounts',
            'servers',
            'customers',
            'vpnProducts',
            'stats',
            'serverStats',
            'serverLicenses',
            'trafficRange',
            'trafficSummary',
            'needsLiveSync',
            'lastSyncedAt',
            'gatewaySummary',
            'protectedRelayUuids'
        ));
    }

    /**
     * Live Xray Traffic Activity Monitor (opened websites & apps per VPN user across active PanelXray servers).
     * Strictly admin-only, cached 5s per server query unless force=1, never blocks initial page render.
     */
    public function activity(Request $request, VpnService $vpnService)
    {
        $validated = $request->validate([
            'server_id' => ['nullable', 'integer', 'min:1'],
            'window_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'username' => ['nullable', 'string', 'max:32'],
            'category' => ['nullable', 'string', 'max:32'],
            'app' => ['nullable', 'string', 'max:64'],
            'search' => ['nullable', 'string', 'max:80'],
            'include_noise' => ['nullable'],
            'force' => ['nullable'],
        ]);

        $windowMinutes = (int) ($validated['window_minutes'] ?? 15);
        $serverId = isset($validated['server_id']) ? (int) $validated['server_id'] : null;
        $rawUsername = trim((string) ($validated['username'] ?? ''));
        $usernameFilter = ($rawUsername !== '' && preg_match('/^[a-zA-Z0-9_-]{3,24}$/', $rawUsername))
            ? $rawUsername
            : null;
        $categoryFilter = strtolower(trim((string) ($validated['category'] ?? 'all')));
        if ($categoryFilter === '' || !array_key_exists($categoryFilter, VpnTrafficClassifier::CATEGORIES)) {
            $categoryFilter = 'all';
        }
        $appFilter = strtolower(trim((string) ($validated['app'] ?? '')));
        $searchFilter = strtolower(trim((string) ($validated['search'] ?? '')));
        $includeNoise = $request->boolean('include_noise', false);
        $force = $request->boolean('force', false);

        $serverWarnings = [];
        $serversQuery = VpnServer::query()->orderByDesc('is_default')->orderBy('name');
        if ($serverId) {
            $serversQuery->where('id', $serverId);
        } else {
            $serversQuery->where('is_active', true);
        }
        $allCandidateServers = $serversQuery->get();

        $apiServers = $allCandidateServers->filter(fn (VpnServer $s) => $s->isApiDriver())->values();
        if ($serverId && $allCandidateServers->isNotEmpty() && $apiServers->isEmpty()) {
            $nonApi = $allCandidateServers->first();
            $serverWarnings[] = [
                'type' => 'unsupported_driver',
                'server_id' => $nonApi->id,
                'server_name' => $nonApi->name,
                'message' => __('Server :name menggunakan driver Legacy SSH. Pemantauan situs & aplikasi live hanya tersedia pada driver REST API PanelXray.', [
                    'name' => $nonApi->name,
                ]),
            ];
        }

        $rawServerPayloads = [];
        $allUsernamesLower = [];
        $serversOk = 0;
        $totalFilteredNoise = 0;

        foreach ($apiServers as $server) {
            $cacheKey = sprintf(
                'admin_vpn_activity_v1:%d:%d:%s:%d',
                $server->id,
                $windowMinutes,
                $usernameFilter ? strtolower($usernameFilter) : '_all_',
                $includeNoise ? 1 : 0
            );

            $res = $force
                ? $vpnService->getTrafficActivity($server, $windowMinutes, $usernameFilter, 180, $includeNoise)
                : \Illuminate\Support\Facades\Cache::remember($cacheKey, 5, function () use ($vpnService, $server, $windowMinutes, $usernameFilter, $includeNoise) {
                    return $vpnService->getTrafficActivity($server, $windowMinutes, $usernameFilter, 180, $includeNoise);
                });

            if (empty($res['success'])) {
                $serverWarnings[] = [
                    'type' => !empty($res['unsupported_version']) ? 'unsupported_version' : 'unreachable',
                    'server_id' => $server->id,
                    'server_name' => $server->name,
                    'message' => (string) ($res['message'] ?? __('Gagal mengambil aktivitas traffic dari server :name.', ['name' => $server->name])),
                ];
                continue;
            }

            $serversOk++;
            $data = is_array($res['data'] ?? null) ? $res['data'] : [];
            $totalFilteredNoise += (int) ($data['summary']['filtered_noise_count'] ?? 0);

            if (!empty($data['bridge_error'])) {
                $serverWarnings[] = [
                    'type' => 'bridge_error',
                    'server_id' => $server->id,
                    'server_name' => $server->name,
                    'message' => __('Parser aktivitas pada :name mengembalikan error: :err', [
                        'name' => $server->name,
                        'err' => (string) $data['bridge_error'],
                    ]),
                ];
            } elseif (array_key_exists('log_exists', $data) && !$data['log_exists']) {
                $serverWarnings[] = [
                    'type' => 'log_missing',
                    'server_id' => $server->id,
                    'server_name' => $server->name,
                    'message' => __('File /var/log/xray/access.log belum ditemukan di server :name.', ['name' => $server->name]),
                ];
            } elseif (array_key_exists('sniffing_enabled', $data) && !$data['sniffing_enabled']) {
                $serverWarnings[] = [
                    'type' => 'sniffing_disabled',
                    'server_id' => $server->id,
                    'server_name' => $server->name,
                    'message' => __('Xray domain sniffing belum aktif di :name. Jalankan update PanelXray di VPS agar koneksi IP mentah juga terbaca nama situsnya.', [
                        'name' => $server->name,
                    ]),
                ];
            }

            foreach ((array) ($data['users'] ?? []) as $uRow) {
                $un = strtolower(trim((string) ($uRow['username'] ?? '')));
                if ($un !== '') {
                    $allUsernamesLower[$un] = true;
                }
            }
            foreach ((array) ($data['recent'] ?? []) as $rRow) {
                $un = strtolower(trim((string) ($rRow['username'] ?? '')));
                if ($un !== '') {
                    $allUsernamesLower[$un] = true;
                }
            }

            $rawServerPayloads[] = [
                'server' => $server,
                'data' => $data,
            ];
        }

        // Enrich usernames with local vpn_accounts + website owner info in 1 query
        $accountLookupByServer = [];
        $accountLookupGlobal = [];
        if (!empty($allUsernamesLower)) {
            $localAccounts = VpnAccount::with('user:id,full_name,username,email')
                ->whereIn(DB::raw('LOWER(username)'), array_keys($allUsernamesLower))
                ->get(['id', 'user_id', 'vpn_server_id', 'protocol', 'username', 'status']);

            foreach ($localAccounts as $acc) {
                $uLower = strtolower((string) $acc->username);
                $meta = [
                    'account_id' => $acc->id,
                    'protocol' => strtolower((string) $acc->protocol),
                    'status' => strtolower((string) $acc->status),
                    'owner_id' => $acc->user_id,
                    'owner_name' => $acc->user?->full_name ?: ($acc->user?->username ?: null),
                    'owner_username' => $acc->user?->username,
                ];
                $accountLookupByServer[$acc->vpn_server_id . ':' . $uLower] = $meta;
                if (!isset($accountLookupGlobal[$uLower])) {
                    $accountLookupGlobal[$uLower] = $meta;
                }
            }
        }

        $resolveAccountMeta = static function (int $srvId, string $username) use ($accountLookupByServer, $accountLookupGlobal): array {
            $uLower = strtolower($username);
            return $accountLookupByServer[$srvId . ':' . $uLower]
                ?? $accountLookupGlobal[$uLower]
                ?? [
                    'account_id' => null,
                    'protocol' => 'xray',
                    'status' => 'external',
                    'owner_id' => null,
                    'owner_name' => null,
                    'owner_username' => null,
                ];
        };

        // Aggregate Top Apps (computed before appFilter so Admin can click between app filter chips)
        $topAppsAgg = [];
        $usersOut = [];
        $recentOut = [];

        foreach ($rawServerPayloads as $bundle) {
            /** @var VpnServer $server */
            $server = $bundle['server'];
            $data = $bundle['data'];

            foreach ((array) ($data['users'] ?? []) as $uRow) {
                $uname = trim((string) ($uRow['username'] ?? ''));
                if ($uname === '') {
                    continue;
                }
                if ($rawUsername !== '' && stripos($uname, $rawUsername) === false) {
                    continue;
                }

                $meta = $resolveAccountMeta($server->id, $uname);
                $userMatchesIdentitySearch = $searchFilter !== '' && (
                    str_contains(strtolower($uname), $searchFilter)
                    || ($meta['owner_name'] && str_contains(strtolower($meta['owner_name']), $searchFilter))
                    || ($meta['owner_username'] && str_contains(strtolower($meta['owner_username']), $searchFilter))
                    || str_contains(strtolower($server->name), $searchFilter)
                );

                $userAppsPreAppFilter = [];
                $filteredDests = [];
                $filteredAppsMap = [];
                $userFilteredHits = 0;
                $userFilteredBlocked = 0;

                foreach ((array) ($uRow['destinations'] ?? []) as $dRow) {
                    $host = (string) ($dRow['host'] ?? '');
                    if ($host === '') {
                        continue;
                    }
                    $port = (int) ($dRow['port'] ?? 0);
                    $route = (string) ($dRow['route'] ?? 'direct');
                    $isNoise = !empty($dRow['is_noise']);
                    $hits = max(1, (int) ($dRow['hits'] ?? 1));
                    $cls = VpnTrafficClassifier::classify($host, $port, $route, $isNoise);

                    // Category filter
                    if ($categoryFilter !== 'all' && $cls['category_key'] !== $categoryFilter) {
                        continue;
                    }

                    // Search filter (unless user identity itself matched)
                    if ($searchFilter !== '' && !$userMatchesIdentitySearch) {
                        $destMatchesSearch = str_contains(strtolower($host), $searchFilter)
                            || str_contains(strtolower($cls['app_name']), $searchFilter)
                            || str_contains(strtolower($cls['category_label']), $searchFilter);
                        if (!$destMatchesSearch) {
                            continue;
                        }
                    }

                    // Record into topAppsAgg BEFORE applying appFilter
                    $aKey = $cls['app_key'];
                    if (!isset($topAppsAgg[$aKey])) {
                        $topAppsAgg[$aKey] = [
                            'app_key' => $aKey,
                            'app_name' => $cls['app_name'],
                            'category_key' => $cls['category_key'],
                            'category_label' => $cls['category_label'],
                            'icon' => $cls['icon'],
                            'tone' => $cls['tone'],
                            'hits' => 0,
                            'users_set' => [],
                        ];
                    }
                    $topAppsAgg[$aKey]['hits'] += $hits;
                    $topAppsAgg[$aKey]['users_set'][$server->id . ':' . strtolower($uname)] = true;
                    $userAppsPreAppFilter[$aKey] = true;

                    // App chip filter
                    if ($appFilter !== '' && strtolower($aKey) !== $appFilter) {
                        continue;
                    }

                    $userFilteredHits += $hits;
                    if ($cls['is_blocked']) {
                        $userFilteredBlocked += $hits;
                    }

                    if (!isset($filteredAppsMap[$aKey])) {
                        $filteredAppsMap[$aKey] = [
                            'app_key' => $aKey,
                            'app_name' => $cls['app_name'],
                            'category_key' => $cls['category_key'],
                            'icon' => $cls['icon'],
                            'tone' => $cls['tone'],
                            'hits' => 0,
                            'last_seen_ts' => (int) ($dRow['last_seen_ts'] ?? 0),
                        ];
                    }
                    $filteredAppsMap[$aKey]['hits'] += $hits;
                    $filteredAppsMap[$aKey]['last_seen_ts'] = max($filteredAppsMap[$aKey]['last_seen_ts'], (int) ($dRow['last_seen_ts'] ?? 0));

                    $filteredDests[] = [
                        'host' => $host,
                        'port' => $port,
                        'network' => (string) ($dRow['network'] ?? 'tcp'),
                        'route' => $route,
                        'hits' => $hits,
                        'last_seen' => (string) ($dRow['last_seen'] ?? ''),
                        'last_seen_ts' => (int) ($dRow['last_seen_ts'] ?? 0),
                        'app_key' => $cls['app_key'],
                        'app_name' => $cls['app_name'],
                        'category_key' => $cls['category_key'],
                        'category_label' => $cls['category_label'],
                        'icon' => $cls['icon'],
                        'tone' => $cls['tone'],
                        'is_ip' => $cls['is_ip'],
                        'is_blocked' => $cls['is_blocked'],
                    ];
                }

                if (empty($filteredDests)) {
                    continue;
                }

                $appsList = array_values($filteredAppsMap);
                usort($appsList, static fn ($a, $b) => ($b['hits'] <=> $a['hits']) ?: ($b['last_seen_ts'] <=> $a['last_seen_ts']));

                $serverNowTs = (int) ($data['server_now_ts'] ?? time());
                $lastSeenTs = (int) ($uRow['last_seen_ts'] ?? 0);
                $usersOut[] = [
                    'username' => $uname,
                    'server_id' => $server->id,
                    'server_name' => $server->name,
                    'account_id' => $meta['account_id'],
                    'protocol' => $meta['protocol'],
                    'account_status' => $meta['status'],
                    'owner_id' => $meta['owner_id'],
                    'owner_name' => $meta['owner_name'],
                    'owner_username' => $meta['owner_username'],
                    'client_ips' => array_values((array) ($uRow['client_ips'] ?? [])),
                    'total_hits' => $userFilteredHits,
                    'blocked_hits' => $userFilteredBlocked,
                    'unique_destinations' => count($filteredDests),
                    'last_seen' => (string) ($uRow['last_seen'] ?? ''),
                    'last_seen_ts' => $lastSeenTs,
                    'is_live' => $lastSeenTs > 0 && ($serverNowTs - $lastSeenTs) <= 180,
                    'apps' => array_slice($appsList, 0, 8),
                    'extra_apps_count' => max(0, count($appsList) - 8),
                    'destinations' => array_slice($filteredDests, 0, 20),
                ];
            }

            foreach ((array) ($data['recent'] ?? []) as $rRow) {
                $uname = trim((string) ($rRow['username'] ?? ''));
                $host = (string) ($rRow['host'] ?? '');
                if ($uname === '' || $host === '') {
                    continue;
                }
                if ($rawUsername !== '' && stripos($uname, $rawUsername) === false) {
                    continue;
                }

                $port = (int) ($rRow['port'] ?? 0);
                $route = (string) ($rRow['route'] ?? 'direct');
                $isNoise = !empty($rRow['is_noise']);
                $cls = VpnTrafficClassifier::classify($host, $port, $route, $isNoise);

                if ($categoryFilter !== 'all' && $cls['category_key'] !== $categoryFilter) {
                    continue;
                }
                if ($appFilter !== '' && strtolower($cls['app_key']) !== $appFilter) {
                    continue;
                }

                $meta = $resolveAccountMeta($server->id, $uname);
                if ($searchFilter !== '') {
                    $matches = str_contains(strtolower($uname), $searchFilter)
                        || str_contains(strtolower($host), $searchFilter)
                        || str_contains(strtolower($cls['app_name']), $searchFilter)
                        || str_contains(strtolower($cls['category_label']), $searchFilter)
                        || str_contains(strtolower($server->name), $searchFilter)
                        || ($meta['owner_name'] && str_contains(strtolower($meta['owner_name']), $searchFilter));
                    if (!$matches) {
                        continue;
                    }
                }

                $recentOut[] = [
                    'time' => (string) ($rRow['time'] ?? ''),
                    'timestamp' => (int) ($rRow['timestamp'] ?? 0),
                    'username' => $uname,
                    'server_id' => $server->id,
                    'server_name' => $server->name,
                    'account_id' => $meta['account_id'],
                    'protocol' => $meta['protocol'],
                    'owner_name' => $meta['owner_name'],
                    'client_ip' => (string) ($rRow['client_ip'] ?? ''),
                    'host' => $host,
                    'port' => $port,
                    'network' => strtoupper((string) ($rRow['network'] ?? 'TCP')),
                    'route' => $route,
                    'hits' => max(1, (int) ($rRow['hits'] ?? 1)),
                    'app_key' => $cls['app_key'],
                    'app_name' => $cls['app_name'],
                    'category_key' => $cls['category_key'],
                    'category_label' => $cls['category_label'],
                    'icon' => $cls['icon'],
                    'tone' => $cls['tone'],
                    'is_ip' => $cls['is_ip'],
                    'is_blocked' => $cls['is_blocked'],
                ];
            }
        }

        usort($usersOut, static fn ($a, $b) => ($b['last_seen_ts'] <=> $a['last_seen_ts']) ?: ($b['total_hits'] <=> $a['total_hits']));
        usort($recentOut, static fn ($a, $b) => ($b['timestamp'] <=> $a['timestamp']));
        $recentOut = array_slice($recentOut, 0, 150);

        $topAppsOut = array_map(static function (array $item): array {
            return [
                'app_key' => $item['app_key'],
                'app_name' => $item['app_name'],
                'category_key' => $item['category_key'],
                'category_label' => $item['category_label'],
                'icon' => $item['icon'],
                'tone' => $item['tone'],
                'users_count' => count($item['users_set']),
                'hits' => $item['hits'],
            ];
        }, array_values($topAppsAgg));
        usort($topAppsOut, static fn ($a, $b) => ($b['users_count'] <=> $a['users_count']) ?: ($b['hits'] <=> $a['hits']));
        $topAppsOut = array_slice($topAppsOut, 0, 12);

        $totalConnections = array_sum(array_column($usersOut, 'total_hits'));
        $blockedConnections = array_sum(array_column($usersOut, 'blocked_hits'));
        $uniqueHosts = [];
        foreach ($usersOut as $u) {
            foreach ($u['destinations'] as $d) {
                $uniqueHosts[$d['host']] = true;
            }
        }
        $topApp = $topAppsOut[0] ?? null;

        return response()->json([
            'success' => true,
            'data' => [
                'generated_at' => now()->format('H:i:s'),
                'window_minutes' => $windowMinutes,
                'include_noise' => $includeNoise,
                'summary' => [
                    'active_users_count' => count($usersOut),
                    'live_users_count' => count(array_filter($usersOut, static fn ($u) => !empty($u['is_live']))),
                    'total_connections' => $totalConnections,
                    'blocked_connections' => $blockedConnections,
                    'unique_destinations' => count($uniqueHosts),
                    'filtered_noise_count' => $totalFilteredNoise,
                    'servers_queried' => $apiServers->count(),
                    'servers_ok' => $serversOk,
                    'top_app_name' => $topApp['app_name'] ?? '-',
                    'top_app_icon' => $topApp['icon'] ?? 'fas fa-globe',
                    'top_app_users' => $topApp['users_count'] ?? 0,
                ],
                'top_apps' => $topAppsOut,
                'users' => $usersOut,
                'recent' => $recentOut,
                'server_warnings' => $serverWarnings,
                'categories' => VpnTrafficClassifier::categoryOptions(),
            ],
        ]);
    }

    /**
     * Remotely enable Xray routeOnly domain sniffing on a PanelXray VPS (1-click from Tab 3 warning banner).
     */
    public function enableActivitySniffing(Request $request, VpnService $vpnService)
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'exists:vpn_servers,id'],
        ]);

        $server = VpnServer::findOrFail((int) $validated['server_id']);
        if (!$server->isApiDriver()) {
            return response()->json([
                'success' => false,
                'message' => __('Server ini tidak menggunakan driver REST API PanelXray.'),
            ], 422);
        }

        $driver = $vpnService->driverFor($server);
        if (!($driver instanceof \App\Services\Vpn\VpnXrayApiDriver)) {
            return response()->json([
                'success' => false,
                'message' => __('Driver server tidak mendukung aktivasi sniffing jarak jauh.'),
            ], 422);
        }

        $res = $driver->enableActivitySniffing();
        $ok = !empty($res['success']);

        return response()->json([
            'success' => $ok,
            'message' => (string) ($res['message'] ?? ($ok ? __('Xray sniffing berhasil diaktifkan.') : __('Gagal mengaktifkan Xray sniffing.'))),
            'data' => $res['data'] ?? null,
        ], $ok ? 200 : 422);
    }

    /**
     * Move a single VPN account to another active server, clean up source (optional, best-effort),
     * and notify the owning customer via both Notification Hub and Telegram.
     */
    public function moveServer(Request $request, $id, VpnFailoverService $failoverService)
    {
        $account = VpnAccount::with(['vpnServer', 'user'])->findOrFail($id);

        $validated = $request->validate([
            'target_server_id' => ['required', 'integer', 'exists:vpn_servers,id'],
            'delete_from_source' => ['nullable', 'boolean'],
            'notify_customer' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $target = VpnServer::findOrFail((int) $validated['target_server_id']);
        if ($account->vpn_server_id && (int) $account->vpn_server_id === (int) $target->id) {
            return $this->bgError($request, __('Server tujuan tidak boleh sama dengan server asal akun.'), 422);
        }

        $deleteFromSource = $request->has('delete_from_source') ? $request->boolean('delete_from_source') : true;
        $notifyCustomer = $request->has('notify_customer') ? $request->boolean('notify_customer') : true;
        $reason = isset($validated['reason']) && trim((string) $validated['reason']) !== '' ? trim((string) $validated['reason']) : null;
        $sourceName = $account->vpnServer?->name ?: ($account->server_ip ?: 'Server Lama');

        $this->prepareBackgroundExecution(120);
        $redirectUrl = route('admin.vpn-accounts.index', ['tab' => 'accounts']);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_move_server',
            __('Pindah Server :user → :dst', ['user' => $account->username, 'dst' => $target->name]),
            __('Memindahkan akun VPN ke server tujuan & menyiapkan konfigurasi baru...'),
            $redirectUrl,
            __('Lihat Akun VPN')
        );

        $res = $failoverService->moveAccount($account, $target, $deleteFromSource, $notifyCustomer, $reason);
        $ok = !empty($res['success']);
        $msg = (string) ($res['message'] ?? ($ok ? __('Akun berhasil dipindahkan.') : __('Gagal memindahkan akun VPN.')));

        $this->logAudit(
            'admin_vpn_move_server',
            $account,
            "from={$sourceName}; to={$target->name}; delete_source=" . ($deleteFromSource ? '1' : '0')
            . "; notified_web=" . (!empty($res['notified']['web']) ? '1' : '0')
            . "; notified_tg=" . (!empty($res['notified']['telegram']) ? '1' : '0')
            . "; success=" . ($ok ? '1' : '0')
        );

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg, $redirectUrl, __('Lihat Akun VPN'));
            return $this->bgSuccess($request, $msg, $redirectUrl, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 422, $redirectUrl, $bgTask);
    }

    /**
     * Admin-only: Hybrid Bulk Move selected VPN accounts to another server.
     * Xray Gateway accounts switch in 1 fast Zero-Config call; SSH & standalone accounts move physically with customer config-change notifications.
     */
    public function bulkMoveServer(Request $request, VpnFailoverService $failoverService)
    {
        $validated = $request->validate([
            'account_ids' => ['required', 'array', 'min:1', 'max:100'],
            'account_ids.*' => ['integer', 'exists:vpn_accounts,id'],
            'target_server_id' => ['required', 'integer', 'exists:vpn_servers,id'],
            'delete_from_source' => ['nullable', 'boolean'],
            'notify_customer' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $target = VpnServer::findOrFail((int) $validated['target_server_id']);
        $deleteFromSource = $request->has('delete_from_source') ? $request->boolean('delete_from_source') : true;
        $notifyCustomer = $request->has('notify_customer') ? $request->boolean('notify_customer') : true;
        $reason = isset($validated['reason']) && trim((string) $validated['reason']) !== '' ? trim((string) $validated['reason']) : null;
        $count = count($validated['account_ids']);

        $this->prepareBackgroundExecution(180);
        $redirectUrl = route('admin.vpn-accounts.index', ['tab' => 'accounts']);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_bulk_move',
            __('Pindah Massal :n Akun → :dst', ['n' => $count, 'dst' => $target->name]),
            __('Memproses pemindahan massal akun VPN (Zero-Config Xray + SSH/Fisik)...'),
            $redirectUrl,
            __('Lihat Akun VPN')
        );

        $res = $failoverService->bulkMoveAccounts(
            $validated['account_ids'],
            $target,
            $deleteFromSource,
            $notifyCustomer,
            $reason
        );
        $ok = !empty($res['success']);
        $msg = (string) ($res['message'] ?? ($ok ? __('Pemindahan massal akun selesai.') : __('Pemindahan massal akun gagal.')));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg, $redirectUrl, __('Lihat Akun VPN'));
            return $this->bgSuccess($request, $msg, $redirectUrl, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 422, $redirectUrl, $bgTask);
    }

    /**
     * Admin-only: Bulk suspend selected VPN accounts (protects Relay infrastructure accounts).
     */
    public function bulkSuspend(Request $request, VpnService $vpnService)
    {
        $validated = $request->validate([
            'account_ids' => ['required', 'array', 'min:1', 'max:100'],
            'account_ids.*' => ['integer', 'exists:vpn_accounts,id'],
            'reason' => ['nullable', 'string', 'max:200'],
            'notify_customer' => ['nullable', 'boolean'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['account_ids'])));
        $rawReason = trim((string) ($validated['reason'] ?? ''));
        $effectiveReason = $rawReason !== '' ? $rawReason : __('Ditangguhkan oleh Admin');
        $notifyCustomer = $request->has('notify_customer') ? $request->boolean('notify_customer') : true;

        $this->prepareBackgroundExecution(180);
        $redirectUrl = route('admin.vpn-accounts.index', ['tab' => 'accounts']);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_bulk_suspend',
            __('Suspend Massal :n Akun VPN', ['n' => count($ids)]),
            __('Menangguhkan akun VPN terpilih di server...'),
            $redirectUrl,
            __('Lihat Akun VPN')
        );

        $gatewaySvc = app(\App\Services\Vpn\VpnGatewayService::class);
        $protectedUuids = $gatewaySvc->protectedRelayUuids();
        $accounts = VpnAccount::with(['vpnServer', 'gatewayServer', 'user'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        $suspended = 0;
        $skippedProtected = 0;
        $skippedState = 0;
        $failed = 0;
        $errors = [];

        foreach ($accounts as $acc) {
            if ($gatewaySvc->isProtectedRelayAccount($acc, $protectedUuids)) {
                $skippedProtected++;
                continue;
            }
            if ($acc->status === 'suspended' || in_array($acc->status, ['failed', 'provisioning'], true)) {
                $skippedState++;
                continue;
            }

            $res = $vpnService->suspendAccount($acc, 'admin', Auth::id(), $effectiveReason);
            if (!empty($res['success'])) {
                $suspended++;
                if ($notifyCustomer && $acc->user) {
                    try {
                        $acc->refresh();
                        $acc->user->notify(new \App\Notifications\VpnStatusNotification($acc, 'suspended', $effectiveReason));
                        TelegramService::notifyVpnStatusChanged($acc, 'suspended', $effectiveReason);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Bulk suspend notify failed: ' . $e->getMessage());
                    }
                }
            } else {
                $failed++;
                $errors[] = "{$acc->username}: " . ($res['message'] ?? 'error');
            }
        }

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_bulk_suspend',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_account',
            'entity_id' => null,
            'detail' => AuditLog::maskSensitiveData(sprintf(
                'requested=%d; suspended=%d; protected=%d; skipped=%d; failed=%d; reason=%s',
                count($ids),
                $suspended,
                $skippedProtected,
                $skippedState,
                $failed,
                $effectiveReason
            )),
            'created_at' => now(),
        ]);

        $parts = [
            $suspended > 0
                ? __(':n akun VPN berhasil disuspend.', ['n' => $suspended])
                : __('Tidak ada akun VPN yang disuspend.'),
        ];
        if ($skippedProtected > 0) {
            $parts[] = __(':n akun Relay dilindungi & dilewati.', ['n' => $skippedProtected]);
        }
        if ($skippedState > 0) {
            $parts[] = __(':n akun sudah disuspend / gagal dilewati.', ['n' => $skippedState]);
        }
        if ($failed > 0) {
            $parts[] = __(':n gagal (:err).', ['n' => $failed, 'err' => implode('; ', array_slice($errors, 0, 2))]);
        }

        $msg = implode(' ', $parts);
        $ok = $suspended > 0 || ($failed === 0 && ($skippedProtected > 0 || $skippedState > 0));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg, $redirectUrl, __('Lihat Akun VPN'));
            return $this->bgSuccess($request, $msg, $redirectUrl, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 422, $redirectUrl, $bgTask);
    }

    /**
     * Admin-only: Bulk permanently delete selected VPN accounts (protects Relay infrastructure accounts,
     * syncs affected Unified Gateways once at the end).
     */
    public function bulkDelete(Request $request, VpnService $vpnService)
    {
        $validated = $request->validate([
            'account_ids' => ['required', 'array', 'min:1', 'max:100'],
            'account_ids.*' => ['integer', 'exists:vpn_accounts,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['account_ids'])));

        $this->prepareBackgroundExecution(180);
        $redirectUrl = route('admin.vpn-accounts.index', ['tab' => 'accounts']);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_bulk_delete',
            __('Hapus Massal :n Akun VPN', ['n' => count($ids)]),
            __('Menghapus akun VPN terpilih secara permanen dari server...'),
            $redirectUrl,
            __('Lihat Akun VPN')
        );

        $gatewaySvc = app(\App\Services\Vpn\VpnGatewayService::class);
        $protectedUuids = $gatewaySvc->protectedRelayUuids();
        $accounts = VpnAccount::with(['vpnServer', 'gatewayServer'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        $deleted = 0;
        $skippedProtected = 0;
        $failed = 0;
        $errors = [];
        $affectedGatewayIds = [];

        foreach ($accounts as $acc) {
            if ($gatewaySvc->isProtectedRelayAccount($acc, $protectedUuids)) {
                $skippedProtected++;
                continue;
            }

            $gwId = $acc->isGatewayRouted() ? $acc->gateway_server_id : null;
            $uname = $acc->username;
            $res = $vpnService->deleteAccount($acc, true, false);
            if (!empty($res['success'])) {
                $deleted++;
                if ($gwId) {
                    $affectedGatewayIds[(int) $gwId] = true;
                }
            } else {
                $failed++;
                $errors[] = "{$uname}: " . ($res['message'] ?? 'error');
            }
        }

        // Single batched Gateway sync per affected Gateway after deletions
        foreach (array_keys($affectedGatewayIds) as $gwId) {
            $gw = VpnServer::find($gwId);
            if ($gw) {
                try {
                    $gatewaySvc->syncGateway($gw);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Bulk delete gateway sync warning: ' . $e->getMessage());
                }
            }
        }

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_bulk_delete',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_account',
            'entity_id' => null,
            'detail' => sprintf(
                'requested=%d; deleted=%d; protected=%d; failed=%d',
                count($ids),
                $deleted,
                $skippedProtected,
                $failed
            ),
            'created_at' => now(),
        ]);

        $parts = [
            $deleted > 0
                ? __(':n akun VPN berhasil dihapus permanen.', ['n' => $deleted])
                : __('Tidak ada akun VPN yang dihapus.'),
        ];
        if ($skippedProtected > 0) {
            $parts[] = __(':n akun Relay infrastruktur dilindungi & tidak dihapus.', ['n' => $skippedProtected]);
        }
        if ($failed > 0) {
            $parts[] = __(':n gagal (:err).', ['n' => $failed, 'err' => implode('; ', array_slice($errors, 0, 2))]);
        }

        $msg = implode(' ', $parts);
        $ok = $deleted > 0 || ($failed === 0 && $skippedProtected > 0);

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg, $redirectUrl, __('Lihat Akun VPN'));
            return $this->bgSuccess($request, $msg, $redirectUrl, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 422, $redirectUrl, $bgTask);
    }
    public function storeSniPreset(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'tag' => ['nullable', 'string', 'max:40'],
            'type' => ['required', 'in:wildcard,sni_only'],
            'host' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $cleanHost = VpnSniPresets::sanitizeHost($validated['host']);
        if (!$cleanHost || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/', $cleanHost)) {
            return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
                ->with('error', __('Format Bug Host tidak valid. Gunakan nama domain valid seperti api24-normal-alisg.tiktokv.com.'));
        }

        $baseName = trim($validated['name']);
        $tag = trim((string) ($validated['tag'] ?? ''));
        if ($tag === '') {
            $tag = \Illuminate\Support\Str::limit($baseName, 24, '');
        }
        $type = $validated['type'];
        $displayName = str_contains($baseName, $cleanHost)
            ? $baseName
            : ($baseName . ' (' . $cleanHost . ($type === 'wildcard' ? ' — Wildcard' : '') . ')');
        $shortLabel = str_contains($baseName, $cleanHost)
            ? $baseName
            : ($baseName . ' (' . $cleanHost . ')');

        $slug = \Illuminate\Support\Str::slug($tag ?: $baseName, '_');
        if ($slug === '' || in_array($slug, ['1', '2', '3', '4', '5', '6', '7'], true)) {
            $slug = 'custom_' . substr(md5($cleanHost . microtime(true)), 0, 6);
        }
        $key = \Illuminate\Support\Str::limit($slug, 32, '');
        $suffix = 2;
        while (VpnSniPreset::where('key', $key)->exists()) {
            $key = \Illuminate\Support\Str::limit($slug, 28, '') . '_' . $suffix;
            $suffix++;
        }

        $preset = VpnSniPreset::create([
            'key' => $key,
            'name' => \Illuminate\Support\Str::limit($displayName, 80, ''),
            'short_label' => \Illuminate\Support\Str::limit($shortLabel, 120, ''),
            'tag' => \Illuminate\Support\Str::limit($tag, 40, ''),
            'type' => $type,
            'host' => $cleanHost,
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'is_system' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? ((int) VpnSniPreset::max('sort_order') + 10)),
        ]);

        VpnSniPresets::forgetCache();

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_sni_preset_created',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_sni_preset',
            'entity_id' => $preset->id,
            'detail' => AuditLog::maskSensitiveData("key={$preset->key}; type={$preset->type}; host={$preset->host}"),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
            ->with('success', __('Template SNI :name berhasil ditambahkan.', ['name' => $preset->short_label]));
    }

    /**
     * Update an existing SNI / Bug Host template (Admin only).
     */
    public function updateSniPreset(Request $request, $id)
    {
        $preset = VpnSniPreset::findOrFail($id);

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'tag' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if (!$preset->is_system) {
            $rules['type'] = ['required', 'in:wildcard,sni_only'];
            $rules['host'] = ['required', 'string', 'max:180'];
        }

        $validated = $request->validate($rules);

        $update = [
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? $preset->sort_order),
        ];

        if ($preset->is_system) {
            $baseName = trim($validated['name']);
            $update['name'] = $baseName;
            $update['short_label'] = trim((string) ($validated['tag'] ?? '')) ?: $preset->short_label;
            $update['is_active'] = true; // System default SNI always stays active
        } else {
            $cleanHost = VpnSniPresets::sanitizeHost($validated['host']);
            if (!$cleanHost || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/', $cleanHost)) {
                return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
                    ->with('error', __('Format Bug Host tidak valid. Gunakan nama domain valid seperti support.zoom.us.'));
            }
            $baseName = trim($validated['name']);
            $tag = trim((string) ($validated['tag'] ?? '')) ?: \Illuminate\Support\Str::limit($baseName, 24, '');
            $type = $validated['type'];
            $displayName = str_contains($baseName, $cleanHost)
                ? $baseName
                : ($baseName . ' (' . $cleanHost . ($type === 'wildcard' ? ' — Wildcard' : '') . ')');
            $shortLabel = str_contains($baseName, $cleanHost)
                ? $baseName
                : ($baseName . ' (' . $cleanHost . ')');

            $update['name'] = \Illuminate\Support\Str::limit($displayName, 80, '');
            $update['short_label'] = \Illuminate\Support\Str::limit($shortLabel, 120, '');
            $update['tag'] = \Illuminate\Support\Str::limit($tag, 40, '');
            $update['type'] = $type;
            $update['host'] = $cleanHost;
            $update['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $preset->is_active;
        }

        $preset->update($update);
        VpnSniPresets::forgetCache();

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_sni_preset_updated',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_sni_preset',
            'entity_id' => $preset->id,
            'detail' => AuditLog::maskSensitiveData("key={$preset->key}; type={$preset->type}; host=" . ($preset->host ?? 'default')),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
            ->with('success', __('Template SNI :name berhasil diperbarui.', ['name' => $preset->short_label]));
    }

    /**
     * Toggle active/inactive status of a non-system SNI template (Admin only).
     */
    public function toggleSniPreset($id)
    {
        $preset = VpnSniPreset::findOrFail($id);
        if ($preset->is_system) {
            return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
                ->with('error', __('Template sistem Default SNI tidak dapat dinonaktifkan.'));
        }

        $preset->update(['is_active' => !$preset->is_active]);
        VpnSniPresets::forgetCache();

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
            ->with('success', $preset->is_active
                ? __('Template SNI :name diaktifkan.', ['name' => $preset->short_label])
                : __('Template SNI :name dinonaktifkan.', ['name' => $preset->short_label]));
    }

    /**
     * Permanently delete a non-system SNI template (Admin only).
     */
    public function destroySniPreset($id)
    {
        $preset = VpnSniPreset::findOrFail($id);
        if ($preset->is_system) {
            return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
                ->with('error', __('Template sistem Default SNI tidak dapat dihapus.'));
        }

        $label = $preset->short_label;
        $key = $preset->key;
        $presetId = $preset->id;
        $preset->delete();
        VpnSniPresets::forgetCache();

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_sni_preset_deleted',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_sni_preset',
            'entity_id' => $presetId,
            'detail' => AuditLog::maskSensitiveData("key={$key}; label={$label}"),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'sni-templates'])
            ->with('success', __('Template SNI :name berhasil dihapus.', ['name' => $label]));
    }

    /**
     * Deferred async endpoint: sync live traffic & remote account statuses from active VPN servers
     * after the Blade page has already rendered, returning fresh KPI & per-row patches as JSON.
     */
    public function liveSync(Request $request, VpnService $vpnService)
    {
        $rawTrafficRange = (string) $request->input('traffic_range', 'all');
        if ($rawTrafficRange === '1d') {
            $rawTrafficRange = 'today';
        }
        $trafficRange = in_array($rawTrafficRange, ['all', 'today', '7d', '30d', 'month'], true)
            ? $rawTrafficRange
            : 'all';

        $accountIds = collect((array) $request->input('account_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50)
            ->values()
            ->all();

        $force = $request->boolean('force');
        $syncReport = $this->runActiveServersSync($vpnService, $force);

        if (empty($accountIds)) {
            $accountIds = VpnAccount::orderByDesc('created_at')->limit(20)->pluck('id')->all();
        }

        $trafficSummary = $vpnService->resolveTrafficForRange($trafficRange, null, $accountIds);
        $perAccountFormatted = [];
        foreach ($accountIds as $accId) {
            $row = $trafficSummary['per_account'][$accId] ?? ['uplink' => 0, 'downlink' => 0, 'total' => 0];
            $perAccountFormatted[(string) $accId] = [
                'uplink' => (int) ($row['uplink'] ?? 0),
                'downlink' => (int) ($row['downlink'] ?? 0),
                'total' => (int) ($row['total'] ?? 0),
                'uplink_fmt' => VpnAccount::formatBytes((int) ($row['uplink'] ?? 0)),
                'downlink_fmt' => VpnAccount::formatBytes((int) ($row['downlink'] ?? 0)),
            ];
        }

        $stats = [
            'total' => VpnAccount::count(),
            'active' => VpnAccount::where('status', 'active')->count(),
            'expiring_soon' => VpnAccount::where('status', 'active')
                ->whereNotNull('expired_at')
                ->where('expired_at', '>', now())
                ->where('expired_at', '<=', now()->addHours(72))
                ->count(),
            'suspended' => VpnAccount::where('status', 'suspended')->count(),
            'failed' => VpnAccount::whereIn('status', ['failed', 'provisioning'])->count(),
        ];

        $lastSyncedAt = \Illuminate\Support\Facades\Cache::get('admin_vpn_last_synced_at') ?? now()->format('H:i:s');

        return response()->json([
            'success' => true,
            'from_cache' => (bool) ($syncReport['from_cache'] ?? false),
            'synced_servers' => (int) ($syncReport['synced_servers'] ?? 0),
            'failed_servers' => $syncReport['failed_servers'] ?? [],
            'synced_at' => $lastSyncedAt,
            'stats' => $stats,
            'traffic_summary' => [
                'total_bytes' => (int) ($trafficSummary['total_bytes'] ?? 0),
                'total_uplink' => (int) ($trafficSummary['total_uplink'] ?? 0),
                'total_downlink' => (int) ($trafficSummary['total_downlink'] ?? 0),
                'total_bytes_fmt' => VpnAccount::formatBytes((int) ($trafficSummary['total_bytes'] ?? 0)),
                'total_uplink_fmt' => VpnAccount::formatBytes((int) ($trafficSummary['total_uplink'] ?? 0)),
                'total_downlink_fmt' => VpnAccount::formatBytes((int) ($trafficSummary['total_downlink'] ?? 0)),
            ],
            'per_account' => $perAccountFormatted,
        ]);
    }

    public function checkUsername(Request $request, VpnService $vpnService)
    {
        $username = trim((string) $request->query('username', ''));
        $protocol = strtolower(trim((string) $request->query('protocol', 'vmess')));
        $serverId = $request->query('server_id');

        if (!preg_match('/^[a-zA-Z0-9_-]{3,24}$/', $username)) {
            return response()->json([
                'success' => false,
                'available' => false,
                'message' => __('Username harus 3–24 karakter (huruf, angka, _ atau -).'),
            ], 422);
        }

        $server = $serverId ? VpnServer::find((int) $serverId) : null;
        $res = $vpnService->checkUsername($username, null, $server);

        return response()->json([
            'success' => !empty($res['success']),
            'available' => (bool) ($res['available'] ?? false),
            'exists' => (bool) ($res['exists'] ?? false),
            'message' => !empty($res['success'])
                ? (!empty($res['available']) ? __('Username tersedia.') : __('Username sudah terpakai.'))
                : ($res['message'] ?? __('Gagal memeriksa ketersediaan username.')),
        ]);
    }

    public function fetchConfig(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with('vpnServer')->findOrFail($id);

        $needsSync = $request->boolean('refresh')
            || empty($account->config_payload)
            || empty($account->config_link);

        if ($needsSync && $account->status !== 'failed') {
            $vpnService->syncAccountFromPanel($account);
            $account->refresh();
        }

        $payload = is_array($account->config_payload) ? $account->config_payload : null;
        if ($account->protocol === 'ssh' && !empty($account->password)) {
            $payload = is_array($payload) ? $payload : ['protocol' => 'ssh', 'username' => $account->username, 'domain' => $account->display_domain];
            $sshInfo = is_array($payload['ssh_info'] ?? null) ? $payload['ssh_info'] : ['host' => $account->display_domain, 'username' => $account->username];
            if (empty($sshInfo['password'])) {
                $sshInfo['password'] = $account->password;
            }
            $payload['ssh_info'] = $sshInfo;
        }

        return response()->json([
            'success' => true,
            'title' => strtoupper($account->protocol) . ' — ' . $account->username,
            'config_payload' => $payload,
            'config_link' => $account->config_link ?: __('Konfigurasi belum tersedia dari server VPN.'),
        ]);
    }

    public function store(Request $request, VpnService $vpnService)
    {
        $validated = $request->validate([
            'vpn_server_id' => 'nullable|exists:vpn_servers,id',
            'assign_target' => 'nullable|in:self,customer',
            'customer_id' => 'nullable|exists:users,id',
            'user_id' => 'nullable|exists:users,id',
            'product_id' => 'nullable|exists:products,id',
            'protocol' => 'required|in:ssh,vmess,vless,trojan,shadowsocks',
            'username' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{3,24}$/'],
            'password' => ['required_if:protocol,ssh', 'nullable', 'string', 'min:3', 'max:64', 'regex:/^[^\r\n\0\s]+$/'],
            'days' => 'required|integer|min:1|max:365',
            'quota_gb' => 'nullable|integer|min:0|max:10000',
            'ip_limit' => 'nullable|integer|min:1|max:50',
            'sni_mode' => \App\Support\VpnSniPresets::validationRule(),
            'is_paid' => 'nullable|boolean',
            'billing_amount' => 'nullable|integer|min:0|max:100000000',
            'purchase_price' => 'nullable|integer|min:0|max:100000000',
        ]);

        $admin = Auth::user();
        $targetUserId = $admin->id;
        if (($validated['assign_target'] ?? 'customer') === 'customer' && !empty($validated['customer_id'])) {
            $targetUserId = (int) $validated['customer_id'];
        } elseif (!empty($validated['user_id'])) {
            $targetUserId = (int) $validated['user_id'];
        }
        $targetUser = User::findOrFail($targetUserId);

        $product = !empty($validated['product_id']) ? Product::with('vpnServer')->find((int) $validated['product_id']) : null;
        $server = !empty($validated['vpn_server_id'])
            ? VpnServer::find((int) $validated['vpn_server_id'])
            : $vpnService->resolveServer(null, $product);

        if (!$server) {
            return $this->bgError($request, __('Belum ada Server VPN yang aktif dan terkonfigurasi.'));
        }

        // Pre-flight global username uniqueness check across all protocols (both paid & billing modes)
        $preCheck = $vpnService->checkUsername($validated['username'], null, $server);
        if (!empty($preCheck['success']) && empty($preCheck['available'])) {
            return $this->bgError($request, __('Username sudah terpakai.'), 422, null, null, true);
        }

        // Toggle: is_paid = 1 (already paid -> provision immediately), is_paid = 0 (unpaid -> send billing order!)
        $isPaid = $request->has('is_paid') ? $request->boolean('is_paid') : true;

        if (!$isPaid) {
            $billingAmount = (int) ($validated['billing_amount'] ?? 0);
            if ($billingAmount <= 0 && $product) {
                $billingAmount = max(0, (int) $product->price);
            }
            if ($billingAmount <= 0) {
                return $this->bgError($request, __('Nominal tagihan (Rp) wajib diisi jika status belum terbayar.'), 422, null, null, true);
            }

            try {
                DB::beginTransaction();

                $uniqueCode = rand(1, 200);
                $totalAmount = $billingAmount + $uniqueCode;
                $orderRef = 'ORD' . now()->format('ymdHis') . strtoupper(substr(md5(uniqid('', true)), 0, 5));
                $expiryMinutes = (int) (BotSetting::where('key', 'checkout_expiry_minutes')->value('value') ?? 15);

                $order = Order::create([
                    'order_ref' => $orderRef,
                    'customer_id' => $targetUser->id,
                    'subtotal' => $billingAmount,
                    'discount_amount' => 0,
                    'unique_code' => $uniqueCode,
                    'total_amount' => $totalAmount,
                    'status' => 'pending_payment',
                    'expires_at' => now()->addMinutes($expiryMinutes),
                ]);

                $resolvedProductId = $this->resolveBillingProductId($product, $validated['protocol']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $resolvedProductId,
                    'quantity' => 1,
                    'unit_price' => $billingAmount,
                    'vpn_username' => $validated['username'],
                    'vpn_password' => $validated['password'] ?? null,
                    'vpn_meta' => [
                        'label' => 'VPN ' . strtoupper($validated['protocol']) . ' (' . $validated['username'] . ') ' . $validated['days'] . ' Hari',
                        'server_id' => $server->exists ? $server->id : null,
                        'protocol' => $validated['protocol'],
                        'days' => (int) $validated['days'],
                        'quota_gb' => (int) ($validated['quota_gb'] ?? 0),
                        'ip_limit' => max(1, (int) ($validated['ip_limit'] ?? 1)),
                        'sni_mode' => (string) ($validated['sni_mode'] ?? '3'),
                    ],
                ]);

                Payment::create([
                    'order_id' => $order->id,
                    'payment_ref' => 'PAY-' . $orderRef,
                    'expected_amount' => $totalAmount,
                    'status' => 'pending',
                ]);

                DB::table('audit_logs')->insert([
                    'action' => 'admin_vpn_billing_created',
                    'actor_id' => $admin->id,
                    'entity_type' => 'order',
                    'entity_id' => $order->id,
                    'detail' => AuditLog::maskSensitiveData("order_ref={$orderRef}; customer_id={$targetUser->id}; protocol={$validated['protocol']}; username={$validated['username']}; total={$totalAmount}"),
                    'created_at' => now(),
                ]);

                DB::commit();

                try {
                    TelegramService::notifyAdminNewOrder($order);
                    User::where('role', 'admin')->get()->each(fn ($a) => $a->notify(new OrderCreatedNotification($order)));
                    if ($targetUser->id !== $admin->id) {
                        $targetUser->notify(new OrderCreatedNotification($order));
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Admin manual VPN billing notification error: ' . $e->getMessage());
                }

                $billMsg = __('Tagihan VPN (:ref) berhasil dibuat dan dikirim ke :name. Akun VPN akan aktif otomatis begitu pembayaran lunas.', [
                    'ref' => $orderRef,
                    'name' => $targetUser->full_name ?: $targetUser->username,
                ]);
                return $this->bgSuccess(
                    $request,
                    $billMsg,
                    route('checkout.success', ['order_ref' => $orderRef]),
                    null,
                    true,
                    ['checkout_new' => true]
                );
            } catch (\Throwable $e) {
                DB::rollBack();
                return $this->bgError($request, __('Gagal membuat tagihan VPN: :err', ['err' => $e->getMessage()]), 500, null, null, true);
            }
        }

        // Paid mode: provision VPN account immediately & deliver directly to target user's /my-vpn
        $this->prepareBackgroundExecution(120);
        $bgTask = $this->backgroundTasks()->start(
            (int) $admin->id,
            'admin_vpn_create',
            __('Membuat VPN :user (:proto)', [
                'user' => $validated['username'],
                'proto' => strtoupper($validated['protocol']),
            ]),
            __('Menghubungi server :srv untuk membuat akun...', ['srv' => $server->name]),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $paidPurchasePrice = (int) ($validated['purchase_price'] ?? 0);
        if ($paidPurchasePrice <= 0 && !empty($validated['billing_amount'])) {
            $paidPurchasePrice = (int) $validated['billing_amount'];
        }
        if ($paidPurchasePrice <= 0 && $product && (int) $product->price > 0) {
            $paidPurchasePrice = (int) $product->price;
        }

        $account = VpnAccount::create([
            'user_id' => $targetUser->id,
            'vpn_server_id' => $server->exists ? $server->id : null,
            'protocol' => $validated['protocol'],
            'username' => $validated['username'],
            'password' => $validated['password'] ?? null,
            'quota_gb' => (int) ($validated['quota_gb'] ?? 0),
            'ip_limit' => max(1, (int) ($validated['ip_limit'] ?? 1)),
            'purchase_price' => $paidPurchasePrice > 0 ? $paidPurchasePrice : null,
            'purchase_days' => (int) $validated['days'],
            'external_ref' => 'admin_manual_' . $admin->id,
            'expired_at' => \App\Support\SystemTimezone::now()->addDays((int) $validated['days'])->endOfDay(),
            'status' => 'provisioning',
        ]);

        $provisioned = $vpnService->provisionAccount(
            $account,
            (int) $validated['days'],
            'admin-create-' . $account->id,
            (string) ($validated['sni_mode'] ?? '3')
        );

        $this->logAudit('admin_vpn_create', $provisioned, "owner={$targetUser->id}; protocol={$provisioned->protocol}; username={$provisioned->username}; status={$provisioned->status}");

        if ($provisioned->status === 'active') {
            $okMsg = __('Akun VPN :user (:proto) berhasil dibuat dan langsung muncul di menu Akun VPN Saya milik :owner.', [
                'user' => $provisioned->username,
                'proto' => strtoupper($provisioned->protocol),
                'owner' => $targetUser->full_name ?: $targetUser->username,
            ]);
            $this->backgroundTasks()->complete($bgTask, $okMsg);
            return $this->bgSuccess($request, $okMsg, route('admin.vpn-accounts.index', ['tab' => 'accounts']), $bgTask);
        }

        $errMsg = __('Akun disimpan dengan status gagal: :err', ['err' => $provisioned->last_error ?: 'Unknown error']);
        $this->backgroundTasks()->fail($bgTask, $errMsg);
        return $this->bgError($request, $errMsg, 502, route('admin.vpn-accounts.index', ['tab' => 'accounts']), $bgTask);
    }

    public function updateInfo(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with(['vpnServer', 'user'])->findOrFail($id);

        $validated = $request->validate([
            'expiry_mode' => 'required|in:keep,add,reduce,set_date',
            'days' => 'nullable|integer|min:0|max:365',
            'expired_at' => 'nullable|date_format:Y-m-d',
            'quota_gb' => 'nullable|integer|min:0|max:10000',
            'ip_limit' => 'nullable|integer|min:1|max:50',
            'password' => ['nullable', 'string', 'min:3', 'max:64', 'regex:/^[^\r\n\0\s]+$/'],
            'purchase_price' => 'nullable|integer|min:0|max:100000000',
            'reactivate' => 'nullable|boolean',
        ]);

        $expiryMode = (string) $validated['expiry_mode'];
        $days = (int) ($validated['days'] ?? 0);
        if (in_array($expiryMode, ['add', 'reduce'], true) && $days < 1) {
            return $this->bgError($request, __('Jumlah hari harus minimal 1 hari untuk mode tambah/kurangi masa aktif.'));
        }
        if ($expiryMode === 'set_date' && empty($validated['expired_at'])) {
            return $this->bgError($request, __('Tanggal expired wajib diisi untuk mode atur tanggal pasti.'));
        }

        $wasSuspended = $account->status === 'suspended';
        $reactivate = $request->boolean('reactivate');

        $payload = [
            'expiry_mode' => $expiryMode,
            'days' => $days,
            'expired_at' => $validated['expired_at'] ?? null,
            'quota_gb' => $request->filled('quota_gb') ? (int) $validated['quota_gb'] : null,
            'ip_limit' => $request->filled('ip_limit') ? (int) $validated['ip_limit'] : null,
            'password' => $request->filled('password') ? (string) $validated['password'] : null,
            'purchase_price' => $request->has('purchase_price') ? ($request->filled('purchase_price') ? (int) $validated['purchase_price'] : null) : null,
            'reactivate' => $reactivate,
        ];

        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_update_info',
            __('Memperbarui VPN :user', ['user' => $account->username]),
            __('Menyinkronkan perubahan info akun ke server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->updateAccountInfo($account, $payload);
        $ok = !empty($res['success']);

        $this->logAudit(
            'admin_vpn_update_info',
            $account,
            "mode={$expiryMode}; days={$days}; expired_at=" . ($validated['expired_at'] ?? '-')
            . "; ip_limit=" . ($payload['ip_limit'] ?? '-')
            . "; quota_gb=" . ($payload['quota_gb'] ?? '-')
            . "; reactivate=" . ($reactivate ? '1' : '0')
            . "; success=" . ($ok ? '1' : '0')
        );

        if ($ok && $wasSuspended && $reactivate && $account->user) {
            try {
                $account->refresh();
                $account->user->notify(new \App\Notifications\VpnStatusNotification($account, 'unsuspended'));
                TelegramService::notifyVpnStatusChanged($account, 'unsuspended');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('VPN updateInfo unsuspend notification error: ' . $e->getMessage());
            }
        }

        $msg = $ok
            ? __('Informasi akun VPN :user berhasil diperbarui.', ['user' => $account->username])
            : ($res['message'] ?? __('Gagal memperbarui informasi akun VPN.'));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function renew(Request $request, $id, VpnService $vpnService)
    {
        if ($request->input('action_type') === 'reduce') {
            return $this->reduceDuration($request, $id, $vpnService);
        }

        $account = VpnAccount::with('vpnServer')->findOrFail($id);

        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:365',
            'quota_gb' => 'nullable|integer|min:0|max:10000',
            'ip_limit' => 'nullable|integer|min:1|max:50',
        ]);

        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_renew',
            __('Perpanjang VPN :user (+:days hari)', ['user' => $account->username, 'days' => $validated['days']]),
            __('Memperbarui masa aktif akun di server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->renewAccount(
            $account,
            (int) $validated['days'],
            $request->filled('quota_gb') ? (int) $validated['quota_gb'] : null,
            $request->filled('ip_limit') ? (int) $validated['ip_limit'] : null
        );

        $ok = !empty($res['success']);
        $this->logAudit('admin_vpn_renew', $account, "days={$validated['days']}; success=" . ($ok ? '1' : '0'));
        $msg = $ok
            ? __('Akun VPN :user berhasil diperpanjang :days hari.', ['user' => $account->username, 'days' => $validated['days']])
            : ($res['message'] ?? __('Gagal memperpanjang akun VPN.'));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function reduceDuration(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with('vpnServer')->findOrFail($id);

        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:365',
            'quota_gb' => 'nullable|integer|min:0|max:10000',
            'ip_limit' => 'nullable|integer|min:1|max:50',
        ]);

        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_reduce',
            __('Kurangi Masa Aktif :user (-:days hari)', ['user' => $account->username, 'days' => $validated['days']]),
            __('Memperbarui masa aktif akun di server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->reduceAccount(
            $account,
            (int) $validated['days'],
            $request->filled('quota_gb') ? (int) $validated['quota_gb'] : null,
            $request->filled('ip_limit') ? (int) $validated['ip_limit'] : null
        );

        $ok = !empty($res['success']);
        $this->logAudit('admin_vpn_reduce_duration', $account, "days={$validated['days']}; success=" . ($ok ? '1' : '0'));
        $msg = $ok
            ? __('Masa aktif akun VPN :user berhasil dikurangi :days hari.', ['user' => $account->username, 'days' => $validated['days']])
            : ($res['message'] ?? __('Gagal mengurangi masa aktif akun VPN.'));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function suspend(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with(['vpnServer', 'user'])->findOrFail($id);
        $reason = trim((string) $request->input('reason', ''));
        $effectiveReason = $reason !== '' ? $reason : __('Ditangguhkan oleh Admin');

        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_suspend',
            __('Suspend VPN :user', ['user' => $account->username]),
            __('Mengirim perintah suspend ke server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->suspendAccount(
            $account,
            'admin',
            Auth::id(),
            $effectiveReason
        );

        $ok = !empty($res['success']);
        $this->logAudit('admin_vpn_suspend', $account, "reason={$reason}; success=" . ($ok ? '1' : '0'));

        if ($ok && $account->user) {
            try {
                $account->refresh();
                $account->user->notify(new \App\Notifications\VpnStatusNotification($account, 'suspended', $effectiveReason));
                TelegramService::notifyVpnStatusChanged($account, 'suspended', $effectiveReason);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('VPN suspend notification error: ' . $e->getMessage());
            }
        }

        $msg = $ok
            ? __('Akun VPN :user berhasil disuspend (terkunci dari unsuspend mandiri pelanggan).', ['user' => $account->username])
            : ($res['message'] ?? __('Gagal mensuspend akun VPN.'));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function unsuspend(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with(['vpnServer', 'user'])->findOrFail($id);
        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_unsuspend',
            __('Aktifkan VPN :user', ['user' => $account->username]),
            __('Mengirim perintah aktifkan kembali ke server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->unsuspendAccount($account);
        $ok = !empty($res['success']);

        $this->logAudit('admin_vpn_unsuspend', $account, 'success=' . ($ok ? '1' : '0'));

        if ($ok && $account->user) {
            try {
                $account->refresh();
                $account->user->notify(new \App\Notifications\VpnStatusNotification($account, 'unsuspended'));
                TelegramService::notifyVpnStatusChanged($account, 'unsuspended');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('VPN unsuspend notification error: ' . $e->getMessage());
            }
        }

        $msg = $ok
            ? __('Akun VPN :user berhasil diaktifkan kembali.', ['user' => $account->username])
            : ($res['message'] ?? __('Gagal mengaktifkan kembali akun VPN.'));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function retry(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with(['vpnServer', 'order.items.product'])->findOrFail($id);

        $days = 30;
        $sniMode = '3';
        if ($account->order) {
            $vpnItem = $account->order->items->first(fn ($i) => ($i->product && $i->product->is_vpn) || !empty($i->vpn_meta['protocol']));
            if ($vpnItem) {
                $days = max(1, (int) ($vpnItem->vpn_meta['days'] ?? $vpnItem->product?->vpn_duration_days ?: 30));
                $sniMode = (string) ($vpnItem->vpn_meta['sni_mode'] ?? $vpnItem->product?->vpn_sni_mode ?? '3');
            }
        } elseif ($account->expired_at && $account->created_at) {
            $days = max(1, min(365, (int) $account->created_at->diffInDays($account->expired_at)));
        }

        $idempotencyKey = $account->external_ref
            ? "order-{$account->external_ref}-acct-{$account->id}"
            : "vpn-acct-{$account->id}-create";

        $this->prepareBackgroundExecution(120);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_retry',
            __('Provisioning Ulang :user', ['user' => $account->username]),
            __('Mencoba ulang provisioning akun di server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $provisioned = $vpnService->provisionAccount($account, $days, $idempotencyKey, $sniMode);
        $this->logAudit('admin_vpn_retry', $provisioned, "status={$provisioned->status}");

        $ok = $provisioned->status === 'active';
        $msg = $ok
            ? __('Provisioning ulang akun :user berhasil!', ['user' => $provisioned->username])
            : __('Provisioning ulang gagal: :err', ['err' => $provisioned->last_error ?: 'Unknown error']);

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function sync(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with('vpnServer')->findOrFail($id);
        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_sync',
            __('Sinkronisasi VPN :user', ['user' => $account->username]),
            __('Menarik konfigurasi & status terbaru dari server...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->syncAccountFromPanel($account);
        $ok = !empty($res['success']);
        $msg = $res['message'] ?? __('Sinkronisasi selesai.');

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    public function syncServer(Request $request, VpnService $vpnService)
    {
        $validated = $request->validate([
            'vpn_server_id' => 'required|exists:vpn_servers,id',
        ]);

        $server = VpnServer::findOrFail($validated['vpn_server_id']);
        $this->prepareBackgroundExecution(180);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_sync_server',
            __('Sinkronisasi Server :name', ['name' => $server->name]),
            __('Menarik daftar akun dari panel VPS...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts', 'server_id' => $server->id]),
            __('Lihat Akun')
        );

        $res = $vpnService->listRemoteAccounts($server, null, null, null, true);
        if (empty($res['success'])) {
            $errMsg = $res['message'] ?? __('Gagal menarik daftar akun dari panel VPN.');
            $this->backgroundTasks()->fail($bgTask, $errMsg);
            return $this->bgError($request, $errMsg, 502, null, $bgTask);
        }

        $synced = 0;
        $imported = 0;
        $detailFallbacks = 0;
        $adminId = Auth::id();
        $remoteAccounts = is_array($res['accounts'] ?? null) ? $res['accounts'] : [];
        $totalRemote = count($remoteAccounts);
        $processed = 0;

        $this->backgroundTasks()->updateProgress($bgTask, 20, __('Memproses :n akun dari :srv...', ['n' => $totalRemote, 'srv' => $server->name]));

        foreach ($remoteAccounts as $remote) {
            $processed++;
            if ($totalRemote > 0 && ($processed % 10 === 0 || $processed === $totalRemote)) {
                $pct = 20 + (int) round(($processed / $totalRemote) * 75);
                $this->backgroundTasks()->updateProgress($bgTask, min(95, $pct), __('Sinkronisasi :cur/:tot akun...', ['cur' => $processed, 'tot' => $totalRemote]));
            }
            $protocol = strtolower((string) ($remote['protocol'] ?? ''));
            $username = (string) ($remote['username'] ?? '');
            if ($protocol === '' || $username === '') {
                continue;
            }

            $existing = VpnAccount::where('vpn_server_id', $server->id)
                ->where('protocol', $protocol)
                ->where('username', $username)
                ->first();

            $expiredAt = VpnService::parseRemoteExpiryDate($remote['expired_at'] ?? null);
            $status = in_array($remote['status'] ?? 'active', ['active', 'suspended', 'expired'], true)
                ? $remote['status']
                : 'active';

            $hasInlineConfig = !empty($remote['formatted_text']) || !empty($remote['links']) || !empty($remote['ssh_info']);
            $inlinePayload = $hasInlineConfig ? [
                'protocol' => $protocol,
                'username' => $username,
                'domain' => $remote['domain'] ?? (parse_url((string) $server->base_url, PHP_URL_HOST) ?: $server->ssh_host),
                'uuid' => $remote['uuid'] ?? null,
                'status' => $status,
                'quota_gb' => (int) ($remote['quota_gb'] ?? 0),
                'ip_limit' => max(1, (int) ($remote['ip_limit'] ?? 1)),
                'expired_at' => $remote['expired_at'] ?? '',
                'ports' => $remote['ports'] ?? [],
                'links' => $remote['links'] ?? [],
                'ssh_info' => $remote['ssh_info'] ?? null,
                'formatted_text' => $remote['formatted_text'] ?? '',
            ] : null;

            if ($existing) {
                $update = [
                    'expired_at' => $expiredAt ?: $existing->expired_at,
                    'quota_gb' => (int) ($remote['quota_gb'] ?? $existing->quota_gb),
                    'ip_limit' => max(1, (int) ($remote['ip_limit'] ?? $existing->ip_limit)),
                    'last_synced_at' => now(),
                ];
                if ($inlinePayload) {
                    $update['config_payload'] = $inlinePayload;
                    if (!empty($inlinePayload['formatted_text'])) {
                        $update['config_link'] = $inlinePayload['formatted_text'];
                    }
                    if (!empty($inlinePayload['uuid'])) {
                        $update['uuid'] = $inlinePayload['uuid'];
                    }
                    if (!empty($inlinePayload['domain'])) {
                        $update['server_ip'] = $inlinePayload['domain'];
                    }
                }
                $vpnService->applyRemoteStatusUpdate($existing, array_merge($remote, ['status' => $status]), $update);
                $accountModel = $existing;
                $synced++;
            } else {
                $rawReason = trim((string) ($remote['suspend_reason'] ?? ''));
                $isAutoSusp = $status === 'suspended' && (!empty($remote['auto_suspended']) || str_starts_with(strtolower($rawReason), 'auto-'));
                $suspRole = $isAutoSusp
                    ? 'system'
                    : (($status === 'suspended' && !empty($remote['admin_suspended'])) ? 'admin' : null);
                $suspReason = $status === 'suspended' && ($isAutoSusp || $rawReason !== '')
                    ? $vpnService->formatSuspendReason($rawReason, $isAutoSusp)
                    : null;

                $accountModel = VpnAccount::create([
                    'user_id' => $adminId,
                    'vpn_server_id' => $server->id,
                    'server_ip' => $remote['domain'] ?? (parse_url((string) $server->base_url, PHP_URL_HOST) ?: $server->ssh_host),
                    'protocol' => $protocol,
                    'username' => $username,
                    'uuid' => $remote['uuid'] ?? null,
                    'quota_gb' => (int) ($remote['quota_gb'] ?? 0),
                    'ip_limit' => max(1, (int) ($remote['ip_limit'] ?? 1)),
                    'config_payload' => $inlinePayload,
                    'config_link' => $inlinePayload['formatted_text'] ?? null,
                    'expired_at' => $expiredAt,
                    'status' => $status,
                    'suspended_by_role' => $suspRole,
                    'suspended_reason' => $suspReason,
                    'suspended_at' => $status === 'suspended' ? now() : null,
                    'external_ref' => 'panel_sync',
                    'last_synced_at' => now(),
                ]);
                $imported++;
            }

            // Fallback detail fetch for older panels that don't yet support include_config=1 (capped to avoid long timeouts)
            if (!$inlinePayload && empty($accountModel->config_payload) && $detailFallbacks < 15) {
                $vpnService->syncAccountFromPanel($accountModel);
                $detailFallbacks++;
            }
        }

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_server_sync',
            'actor_id' => $adminId,
            'entity_type' => 'vpn_server',
            'entity_id' => $server->id,
            'detail' => "server={$server->code}; synced={$synced}; imported={$imported}",
            'created_at' => now(),
        ]);

        $doneMsg = __('Sinkronisasi server :name selesai: :synced diperbarui, :imported akun baru diimpor lengkap dengan detail konfigurasinya.', [
            'name' => $server->name,
            'synced' => $synced,
            'imported' => $imported,
        ]);
        $redirectUrl = route('admin.vpn-accounts.index', ['tab' => 'accounts', 'server_id' => $server->id]);
        $this->backgroundTasks()->complete($bgTask, $doneMsg, $redirectUrl, __('Lihat Akun'));

        return $this->bgSuccess($request, $doneMsg, $redirectUrl, $bgTask);
    }

    public function destroy(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with('vpnServer')->findOrFail($id);
        $username = $account->username;
        $protocol = $account->protocol;

        $this->prepareBackgroundExecution(90);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_delete',
            __('Menghapus VPN :user', ['user' => $username]),
            __('Menghapus akun permanen dari server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $res = $vpnService->deleteAccount($account, true);
        $ok = !empty($res['success']);

        DB::table('audit_logs')->insert([
            'action' => 'admin_vpn_delete',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_account',
            'entity_id' => (int) $id,
            'detail' => "protocol={$protocol}; username={$username}; success=" . ($ok ? '1' : '0'),
            'created_at' => now(),
        ]);

        $msg = $ok
            ? __('Akun VPN :user berhasil dihapus permanen.', ['user' => $username])
            : ($res['message'] ?? __('Gagal menghapus akun VPN.'));

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg);
            return $this->bgSuccess($request, $msg, null, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, null, $bgTask);
    }

    /**
     * Admin-only JSON endpoint to monitor live & recent device IPs and strike violations for a VPN account.
     */
    public function devices(Request $request, $id, VpnService $vpnService)
    {
        $account = VpnAccount::with('vpnServer')->findOrFail($id);
        $windowMinutes = max(5, min(1440, (int) $request->query('window_minutes', 60)));

        $res = $vpnService->getAccountDevices($account, $windowMinutes);
        if (empty($res['success'])) {
            return response()->json([
                'success' => false,
                'message' => $res['message'] ?? __('Gagal mengambil log device dari server VPN.'),
            ], 502);
        }

        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        return response()->json([
            'success' => true,
            'account' => [
                'id' => $account->id,
                'username' => $account->username,
                'protocol' => strtoupper($account->protocol),
                'server' => $account->vpnServer?->name ?: $account->display_domain,
                'ip_limit' => max(1, (int) ($data['ip_limit'] ?? $account->ip_limit ?? 1)),
            ],
            'data' => $data,
        ]);
    }

    /**
     * Manually refresh persistent Upload/Download traffic counters from all active REST API VPN servers.
     */
    public function syncTraffic(Request $request, VpnService $vpnService)
    {
        $query = VpnServer::where('is_active', true)
            ->where('driver', VpnServer::DRIVER_VPNXRAY_API);

        if ($request->filled('vpn_server_id')) {
            $query->where('id', (int) $request->input('vpn_server_id'));
        }

        $servers = $query->get();
        if ($servers->isEmpty()) {
            return $this->bgError($request, __('Tidak ada server VPN REST API aktif yang dapat disinkronkan.'));
        }

        $this->prepareBackgroundExecution(150);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_sync_traffic',
            __('Sinkronisasi Traffic VPN (:n Server)', ['n' => $servers->count()]),
            __('Menarik statistik Upload/Download dari server VPN...'),
            route('admin.vpn-accounts.index', ['tab' => 'accounts']),
            __('Lihat Akun VPN')
        );

        $totalUpdated = 0;
        $errors = [];
        $idx = 0;
        $totalServers = max(1, $servers->count());
        foreach ($servers as $srv) {
            $idx++;
            $this->backgroundTasks()->updateProgress(
                $bgTask,
                min(95, (int) round((($idx - 0.5) / $totalServers) * 100)),
                __('Sinkronisasi traffic :srv (:i/:t)...', ['srv' => $srv->name, 'i' => $idx, 't' => $totalServers])
            );
            $res = $vpnService->syncServerTraffic($srv);
            if (!empty($res['success'])) {
                $totalUpdated += (int) ($res['updated'] ?? 0);
            } else {
                $errors[] = $srv->name . ': ' . ($res['message'] ?? 'Error');
            }
        }

        if (!empty($errors) && $totalUpdated === 0) {
            $errMsg = __('Gagal menyinkronkan traffic VPN: ') . implode('; ', $errors);
            $this->backgroundTasks()->fail($bgTask, $errMsg);
            return $this->bgError($request, $errMsg, 502, null, $bgTask);
        }

        $okMsg = __('Traffic Upload/Download berhasil diperbarui untuk :count akun VPN.', ['count' => $totalUpdated]);
        $this->backgroundTasks()->complete($bgTask, $okMsg);
        return $this->bgSuccess($request, $okMsg, null, $bgTask);
    }

    /**
     * Manually send an expiring reminder (Telegram inline Renew button + Website Notification Hub) to account owner.
     */
    public function notifyExpiring(Request $request, $id)
    {
        $account = VpnAccount::with(['user', 'vpnServer'])->findOrFail($id);
        if (!$account->user) {
            return $this->bgError($request, __('Akun VPN ini tidak memiliki pemilik terdaftar.'));
        }

        $hoursLeft = $account->expired_at ? now()->diffInMinutes($account->expired_at, false) / 60 : 48;
        $stage = $hoursLeft <= 24 ? '1d' : '3d';

        $account->user->notify(new \App\Notifications\VpnExpiringNotification($account, $stage));
        $tgSent = TelegramService::notifyVpnExpiring($account, $stage);

        $account->forceFill([
            'expiry_notified_stage' => $stage,
            'expiry_notified_at' => now(),
        ])->save();

        $this->logAudit('admin_vpn_notify_expiring', $account, "stage={$stage}; telegram=" . ($tgSent ? '1' : '0'));

        $msg = $tgSent
            ? __('Pengingat masa aktif berhasil dikirim ke Telegram & Notification Hub milik :user.', ['user' => $account->user->full_name ?: $account->user->username])
            : __('Pengingat berhasil dikirim ke Notification Hub website (akun belum terhubung Telegram).');

        return $this->bgSuccess($request, $msg);
    }

    /**
     * Transfer ownership of an existing VPN account to another website user.
     * Leaves original order/billing history intact and does not touch VPS Xray/SSH configs.
     */
    public function transferOwner(Request $request, $id)
    {
        $validated = $request->validate([
            'target_user_id' => 'required|integer|exists:users,id',
            'notify_new_owner' => 'nullable|boolean',
            'note' => 'nullable|string|max:255',
        ]);

        $account = VpnAccount::with(['user', 'vpnServer'])->findOrFail($id);
        $targetUser = User::findOrFail((int) $validated['target_user_id']);
        $oldUser = $account->user;

        if ((int) $account->user_id === (int) $targetUser->id) {
            return $this->bgError($request, __('Akun VPN :vpn sudah dimiliki oleh :user.', [
                'vpn' => $account->username,
                'user' => $targetUser->full_name ?: $targetUser->username,
            ]));
        }

        $oldUserId = $account->user_id;
        $oldUserLabel = $oldUser ? ($oldUser->full_name ?: $oldUser->username) : __('Tidak ada');
        $newUserLabel = $targetUser->full_name ?: $targetUser->username;

        $account->forceFill([
            'user_id' => $targetUser->id,
        ])->save();

        $notifyNewOwner = $request->has('notify_new_owner') ? $request->boolean('notify_new_owner') : true;
        if ($notifyNewOwner) {
            try {
                $targetUser->notify(new \App\Notifications\VpnOwnerTransferredNotification($account));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to send VpnOwnerTransferredNotification: ' . $e->getMessage());
            }
        }

        $note = trim((string) ($validated['note'] ?? ''));
        $this->logAudit(
            'admin_vpn_transfer_owner',
            $account,
            "protocol={$account->protocol}; username={$account->username}; old_user_id=" . ($oldUserId ?? 'null')
                . "; new_user_id={$targetUser->id}; notify=" . ($notifyNewOwner ? '1' : '0')
                . ($note !== '' ? "; note={$note}" : '')
        );

        $msg = __('Kepemilikan akun VPN :vpn berhasil dipindahkan dari :old ke :new. Kini tampil di menu Akun VPN Saya milik :new.', [
            'vpn' => $account->username,
            'old' => $oldUserLabel,
            'new' => $newUserLabel,
        ]);

        return $this->bgSuccess($request, $msg);
    }

    private function resolveBillingProductId(?Product $selectedProduct, string $protocol): int
    {
        if ($selectedProduct && $selectedProduct->exists) {
            return (int) $selectedProduct->id;
        }

        $matchingId = Product::where('is_vpn', true)
            ->where('is_suspended', false)
            ->where('vpn_protocol', strtolower($protocol))
            ->value('id');
        if ($matchingId) {
            return (int) $matchingId;
        }

        // Fallback: reuse a hidden system product so MySQL FK (order_items.product_id -> products.id)
        // is always satisfied even when the public catalog has 0 VPN products configured.
        $systemProduct = Product::withTrashed()
            ->where('name', 'Layanan VPN Custom (Tagihan Admin)')
            ->where('is_vpn', true)
            ->where('is_suspended', true)
            ->where('vpn_duration_days', 0)
            ->first();

        if ($systemProduct) {
            if ($systemProduct->trashed()) {
                $systemProduct->restore();
            }
            return (int) $systemProduct->id;
        }

        $created = Product::create([
            'name' => 'Layanan VPN Custom (Tagihan Admin)',
            'price' => 0,
            'description' => 'Produk sistem internal otomatis untuk tagihan VPN manual Admin (tidak tampil di katalog publik).',
            'is_suspended' => true,
            'creator_id' => null,
            'is_vpn' => true,
            'vpn_protocol' => 'vmess',
            'vpn_duration_days' => 0,
            'vpn_quota_gb' => 0,
            'vpn_ip_limit' => 1,
            'vpn_sni_mode' => '3',
        ]);

        return (int) $created->id;
    }

    private function logAudit(string $action, VpnAccount $account, string $detail): void
    {
        DB::table('audit_logs')->insert([
            'action' => $action,
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_account',
            'entity_id' => $account->id,
            'detail' => AuditLog::maskSensitiveData($detail),
            'created_at' => now(),
        ]);
    }

    private function runActiveServersSync(VpnService $vpnService, bool $force = false): array
    {
        $cacheKey = 'admin_vpn_auto_sync_cooldown';
        if (!$force && \Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return [
                'from_cache' => true,
                'synced_servers' => 0,
                'failed_servers' => [],
            ];
        }

        $lock = \Illuminate\Support\Facades\Cache::lock('admin_vpn_live_sync_lock', 25);
        if (!$lock->get()) {
            return [
                'from_cache' => true,
                'synced_servers' => 0,
                'failed_servers' => [],
            ];
        }

        $syncedServers = 0;
        $failedServers = [];

        try {
            \Illuminate\Support\Facades\Cache::put($cacheKey, true, 45);
            $servers = VpnServer::where('is_active', true)->get();

            foreach ($servers as $server) {
                try {
                    $vpnService->syncServerTraffic($server);
                    if ($server->isApiDriver()) {
                        $vpnService->syncServerStatuses($server);
                    }
                    $syncedServers++;
                } catch (\Throwable $e) {
                    $failedServers[] = $server->name ?: ('Server #' . $server->id);
                    \Illuminate\Support\Facades\Log::warning("Async live-sync admin VPN server {$server->id} failed: " . $e->getMessage());
                }
            }

            \Illuminate\Support\Facades\Cache::put('admin_vpn_last_synced_at', now()->format('H:i'), 3600);
        } finally {
            optional($lock)->release();
        }

        return [
            'from_cache' => false,
            'synced_servers' => $syncedServers,
            'failed_servers' => $failedServers,
        ];
    }
}
