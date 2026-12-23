<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\VpnServer;
use App\Services\Vpn\CloudflareDnsService;
use App\Services\Vpn\VpnFailoverService;
use App\Services\Vpn\VpnGatewayService;
use App\Services\VpnService;
use App\Support\RespondsWithBackgroundTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VpnServerController extends Controller
{
    use RespondsWithBackgroundTask;
    public function index(Request $request)
    {
        $request->merge(['tab' => 'servers']);
        return app(VpnAccountController::class)->index($request);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:40|regex:/^[a-zA-Z0-9_-]+$/|unique:vpn_servers,code',
            'region' => 'nullable|string|max:60',
            'driver' => 'required|in:vpnxray_api,legacy_ssh',
            'base_url' => 'required_if:driver,vpnxray_api|nullable|url|max:255',
            'api_token' => 'required_if:driver,vpnxray_api|nullable|string|max:255',
            'hmac_secret' => 'required_if:driver,vpnxray_api|nullable|string|max:255',
            'timeout_seconds' => 'nullable|integer|min:3|max:60',
            'verify_ssl' => 'nullable|boolean',
            'ssh_host' => 'required_if:driver,legacy_ssh|nullable|string|max:255',
            'ssh_port' => 'nullable|integer|min:1|max:65535',
            'ssh_username' => 'nullable|string|max:64',
            'ssh_private_key' => 'required_if:driver,legacy_ssh|nullable|string',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'public_ip' => 'nullable|ip',
            'fallback_server_id' => 'nullable|integer|exists:vpn_servers,id',
            'failover_mode' => 'nullable|in:manual,auto_checkout,auto_full',
            'failover_threshold' => 'nullable|integer|min:1|max:20',
            'cf_api_token' => 'nullable|string|max:255',
            'cf_zone_id' => 'nullable|string|max:64',
            'cf_dns_records_text' => 'nullable|string|max:2000',
        ]);

        $isDefault = $request->boolean('is_default') || VpnServer::count() === 0;
        $cfRecords = $this->parseCfDnsRecords($validated['cf_dns_records_text'] ?? null);

        DB::transaction(function () use ($validated, $request, $isDefault, $cfRecords, &$server) {
            if ($isDefault) {
                VpnServer::query()->update(['is_default' => false]);
            }

            $server = VpnServer::create([
                'name' => trim($validated['name']),
                'code' => Str::lower(trim($validated['code'])),
                'region' => $validated['region'] ?? null,
                'driver' => $validated['driver'],
                'base_url' => !empty($validated['base_url']) ? rtrim(trim($validated['base_url']), '/') : null,
                'api_token' => $validated['api_token'] ?? null,
                'hmac_secret' => $validated['hmac_secret'] ?? null,
                'timeout_seconds' => (int) ($validated['timeout_seconds'] ?? 15),
                'verify_ssl' => $request->has('verify_ssl') ? $request->boolean('verify_ssl') : true,
                'ssh_host' => $validated['ssh_host'] ?? null,
                'ssh_port' => (int) ($validated['ssh_port'] ?? 22),
                'ssh_username' => !empty($validated['ssh_username']) ? trim($validated['ssh_username']) : 'root',
                'ssh_private_key' => $validated['ssh_private_key'] ?? null,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'is_default' => $isDefault,
                'public_ip' => !empty($validated['public_ip']) ? trim($validated['public_ip']) : null,
                'fallback_server_id' => !empty($validated['fallback_server_id']) ? (int) $validated['fallback_server_id'] : null,
                'failover_mode' => !empty($validated['failover_mode']) ? $validated['failover_mode'] : VpnServer::FAILOVER_MANUAL,
                'failover_threshold' => (int) ($validated['failover_threshold'] ?? 3),
                'cf_api_token' => !empty($validated['cf_api_token']) ? trim($validated['cf_api_token']) : null,
                'cf_zone_id' => !empty($validated['cf_zone_id']) ? trim($validated['cf_zone_id']) : null,
                'cf_dns_records' => $cfRecords,
            ]);
        });

        DB::table('audit_logs')->insert([
            'action' => 'vpn_server_created',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_server',
            'entity_id' => $server->id,
            'detail' => AuditLog::maskSensitiveData("code={$server->code}; driver={$server->driver}; endpoint={$server->display_endpoint}"),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with('success', __('Server VPN :name berhasil ditambahkan.', ['name' => $server->name]));
    }

    public function update(Request $request, $id)
    {
        $server = VpnServer::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:40|regex:/^[a-zA-Z0-9_-]+$/|unique:vpn_servers,code,' . $server->id,
            'region' => 'nullable|string|max:60',
            'driver' => 'required|in:vpnxray_api,legacy_ssh',
            'base_url' => 'required_if:driver,vpnxray_api|nullable|url|max:255',
            'api_token' => 'nullable|string|max:255',
            'hmac_secret' => 'nullable|string|max:255',
            'timeout_seconds' => 'nullable|integer|min:3|max:60',
            'verify_ssl' => 'nullable|boolean',
            'ssh_host' => 'required_if:driver,legacy_ssh|nullable|string|max:255',
            'ssh_port' => 'nullable|integer|min:1|max:65535',
            'ssh_username' => 'nullable|string|max:64',
            'ssh_private_key' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'public_ip' => 'nullable|ip',
            'fallback_server_id' => ['nullable', 'integer', 'exists:vpn_servers,id', 'not_in:' . $server->id],
            'failover_mode' => 'nullable|in:manual,auto_checkout,auto_full',
            'failover_threshold' => 'nullable|integer|min:1|max:20',
            'cf_api_token' => 'nullable|string|max:255',
            'cf_zone_id' => 'nullable|string|max:64',
            'cf_dns_records_text' => 'nullable|string|max:2000',
        ]);

        $isDefault = $request->boolean('is_default');
        $cfRecords = $this->parseCfDnsRecords($validated['cf_dns_records_text'] ?? null);

        DB::transaction(function () use ($server, $validated, $request, $isDefault, $cfRecords) {
            if ($isDefault) {
                VpnServer::where('id', '!=', $server->id)->update(['is_default' => false]);
            }

            $data = [
                'name' => trim($validated['name']),
                'code' => Str::lower(trim($validated['code'])),
                'region' => $validated['region'] ?? null,
                'driver' => $validated['driver'],
                'base_url' => !empty($validated['base_url']) ? rtrim(trim($validated['base_url']), '/') : null,
                'timeout_seconds' => (int) ($validated['timeout_seconds'] ?? 15),
                'verify_ssl' => $request->boolean('verify_ssl'),
                'ssh_host' => $validated['ssh_host'] ?? null,
                'ssh_port' => (int) ($validated['ssh_port'] ?? 22),
                'ssh_username' => !empty($validated['ssh_username']) ? trim($validated['ssh_username']) : 'root',
                'is_active' => $request->boolean('is_active'),
                'is_default' => $isDefault,
                'public_ip' => !empty($validated['public_ip']) ? trim($validated['public_ip']) : null,
                'fallback_server_id' => !empty($validated['fallback_server_id']) ? (int) $validated['fallback_server_id'] : null,
                'failover_mode' => !empty($validated['failover_mode']) ? $validated['failover_mode'] : VpnServer::FAILOVER_MANUAL,
                'failover_threshold' => (int) ($validated['failover_threshold'] ?? 3),
                'cf_zone_id' => !empty($validated['cf_zone_id']) ? trim($validated['cf_zone_id']) : null,
                'cf_dns_records' => $cfRecords,
            ];

            if (!empty($validated['api_token'])) {
                $data['api_token'] = trim($validated['api_token']);
            }
            if (!empty($validated['hmac_secret'])) {
                $data['hmac_secret'] = trim($validated['hmac_secret']);
            }
            if (!empty($validated['ssh_private_key'])) {
                $data['ssh_private_key'] = $validated['ssh_private_key'];
            }
            if (!empty($validated['cf_api_token'])) {
                $data['cf_api_token'] = trim($validated['cf_api_token']);
            }

            $server->update($data);
        });

        DB::table('audit_logs')->insert([
            'action' => 'vpn_server_updated',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_server',
            'entity_id' => $server->id,
            'detail' => AuditLog::maskSensitiveData("code={$server->code}; driver={$server->driver}; active=" . ($server->is_active ? '1' : '0')),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with('success', __('Server VPN :name berhasil diperbarui.', ['name' => $server->name]));
    }

    public function setDefault($id)
    {
        $server = VpnServer::findOrFail($id);

        DB::transaction(function () use ($server) {
            VpnServer::query()->update(['is_default' => false]);
            $server->update(['is_default' => true, 'is_active' => true]);
        });

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with('success', __('Server :name ditetapkan sebagai server VPN utama.', ['name' => $server->name]));
    }

    public function ping(Request $request, $id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $result = $vpnService->healthCheck($server);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => !empty($result['ok']),
                'latency_ms' => $result['latency_ms'] ?? null,
                'message' => $result['message'] ?? '',
                'data' => $result['data'] ?? [],
            ], !empty($result['ok']) ? 200 : 502);
        }

        return redirect()->route('admin.vpn-servers.index')
            ->with(!empty($result['ok']) ? 'success' : 'error', $result['message'] ?? __('Pengujian koneksi selesai.'));
    }

    public function diagnose(Request $request, $id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $report = $vpnService->diagnoseServer($server);

        return response()->json($report, 200);
    }

    public function pureApiStatus($id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $res = $vpnService->getServerPureApiStatus($server);
        $status = !empty($res['success']) ? 200 : (int) ($res['status'] ?? 502);
        if ($status < 400 && empty($res['success'])) {
            $status = 502;
        }

        return response()->json([
            'success' => !empty($res['success']),
            'message' => $res['message'] ?? '',
            'data' => $res['data'] ?? [],
        ], $status);
    }

    public function updatePureApi(Request $request, $id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'redirect_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:500'],
        ]);

        $enabled = (bool) $validated['enabled'];
        $redirectUrl = isset($validated['redirect_url']) ? trim((string) $validated['redirect_url']) : null;

        $res = $vpnService->updateServerPureApiMode($server, $enabled, $redirectUrl);
        $ok = !empty($res['success']);
        $status = $ok ? 200 : (int) ($res['status'] ?? 502);
        if ($status < 400 && !$ok) {
            $status = 502;
        }

        if ($ok) {
            DB::table('audit_logs')->insert([
                'action' => 'vpn_server_pure_api_updated',
                'actor_id' => Auth::id(),
                'entity_type' => 'vpn_server',
                'entity_id' => $server->id,
                'detail' => AuditLog::maskSensitiveData(
                    "code={$server->code}; enabled=" . ($enabled ? '1' : '0') . '; redirect=' . ($redirectUrl ?: '-')
                ),
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'success' => $ok,
            'message' => $res['message'] ?? ($ok ? __('Pengaturan Pure API diperbarui.') : __('Gagal memperbarui Pure API.')),
            'data' => $res['data'] ?? [],
        ], $status);
    }

    public function createRecoveryLink(Request $request, $id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $validated = $request->validate([
            'ttl_minutes' => ['nullable', 'integer', 'min:5', 'max:30'],
        ]);

        $ttl = (int) ($validated['ttl_minutes'] ?? 15);
        $res = $vpnService->createServerAdminRecoveryLink($server, $ttl);
        $ok = !empty($res['success']);
        $status = $ok ? 200 : (int) ($res['status'] ?? 502);
        if ($status < 400 && !$ok) {
            $status = 502;
        }

        if ($ok) {
            DB::table('audit_logs')->insert([
                'action' => 'vpn_server_recovery_link_created',
                'actor_id' => Auth::id(),
                'entity_type' => 'vpn_server',
                'entity_id' => $server->id,
                'detail' => "code={$server->code}; ttl_minutes={$ttl}; one_time=1",
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'success' => $ok,
            'message' => $res['message'] ?? ($ok ? __('Link recovery admin berhasil dibuat.') : __('Gagal membuat link recovery panel admin.')),
            'data' => $res['data'] ?? [],
        ], $status);
    }

    public function sshBanner($id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $res = $vpnService->getServerSshBanner($server);
        $ok = !empty($res['success']);
        $status = $ok ? 200 : (int) ($res['status'] ?? 502);
        if ($status < 400 && !$ok) {
            $status = 502;
        }

        return response()->json([
            'success' => $ok,
            'message' => $res['message'] ?? '',
            'data' => $res['data'] ?? [],
        ], $status);
    }

    public function updateSshBanner(Request $request, $id, VpnService $vpnService)
    {
        $server = VpnServer::findOrFail($id);
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'content' => ['nullable', 'string', 'max:8192'],
            'apply_all' => ['nullable', 'boolean'],
        ]);

        $enabled = (bool) $validated['enabled'];
        $content = (string) ($validated['content'] ?? '');
        $applyAll = (bool) ($validated['apply_all'] ?? false);

        if (str_contains($content, "\0")) {
            return response()->json([
                'success' => false,
                'message' => __('Banner SSH tidak boleh mengandung karakter NUL.'),
            ], 422);
        }

        if (!$applyAll) {
            $res = $vpnService->updateServerSshBanner($server, $content, $enabled);
            $ok = !empty($res['success']);
            $status = $ok ? 200 : (int) ($res['status'] ?? 502);
            if ($status < 400 && !$ok) {
                $status = 502;
            }

            if ($ok) {
                DB::table('audit_logs')->insert([
                    'action' => 'vpn_server_ssh_banner_updated',
                    'actor_id' => Auth::id(),
                    'entity_type' => 'vpn_server',
                    'entity_id' => $server->id,
                    'detail' => "code={$server->code}; enabled=" . ($enabled ? '1' : '0') . '; bytes=' . strlen($content) . '; apply_all=0',
                    'created_at' => now(),
                ]);
            }

            return response()->json([
                'success' => $ok,
                'message' => $res['message'] ?? ($ok ? __('Banner SSH berhasil diperbarui.') : __('Gagal memperbarui Banner SSH.')),
                'data' => $res['data'] ?? [],
            ], $status);
        }

        $targets = VpnServer::where('is_active', true)
            ->where('driver', VpnServer::DRIVER_VPNXRAY_API)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($targets->isEmpty()) {
            $targets = collect([$server]);
        } elseif (!$targets->contains('id', $server->id)) {
            $targets->prepend($server);
        }

        $results = [];
        $okCount = 0;
        $failCount = 0;
        $totalTargets = max(1, $targets->count());

        $this->prepareBackgroundExecution(150);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_ssh_banner_bulk',
            __('Sinkronisasi Banner SSH (:n Server)', ['n' => $totalTargets]),
            __('Menerapkan Banner SSH ke seluruh server VPN aktif...'),
            route('admin.vpn-accounts.index', ['tab' => 'servers']),
            __('Lihat Server VPN')
        );

        $idx = 0;
        foreach ($targets as $target) {
            $idx++;
            $this->backgroundTasks()->updateProgress(
                $bgTask,
                min(95, (int) round((($idx - 0.5) / $totalTargets) * 100)),
                __('Menerapkan Banner SSH ke :srv (:i/:t)...', ['srv' => $target->name, 'i' => $idx, 't' => $totalTargets])
            );

            $r = $vpnService->updateServerSshBanner($target, $content, $enabled);
            $tOk = !empty($r['success']);
            if ($tOk) {
                $okCount++;
                DB::table('audit_logs')->insert([
                    'action' => 'vpn_server_ssh_banner_updated',
                    'actor_id' => Auth::id(),
                    'entity_type' => 'vpn_server',
                    'entity_id' => $target->id,
                    'detail' => "code={$target->code}; enabled=" . ($enabled ? '1' : '0') . '; bytes=' . strlen($content) . '; apply_all=1',
                    'created_at' => now(),
                ]);
            } else {
                $failCount++;
            }

            $results[] = [
                'id' => $target->id,
                'code' => $target->code,
                'name' => $target->name,
                'success' => $tOk,
                'message' => (string) ($r['message'] ?? ($tOk ? 'OK' : 'Gagal')),
            ];
        }

        $overallOk = $okCount > 0;
        $doneMsg = $failCount === 0
            ? __('Banner SSH berhasil diterapkan ke seluruh :ok server VPN aktif.', ['ok' => $okCount])
            : __('Banner SSH diterapkan ke :ok server (:fail server gagal).', ['ok' => $okCount, 'fail' => $failCount]);

        if ($overallOk) {
            $this->backgroundTasks()->complete($bgTask, $doneMsg);
        } else {
            $this->backgroundTasks()->fail($bgTask, $doneMsg);
        }

        return response()->json([
            'success' => $overallOk,
            'message' => $doneMsg,
            'task' => $bgTask->fresh()->toApiArray(),
            'data' => [
                'apply_all' => true,
                'ok_count' => $okCount,
                'fail_count' => $failCount,
                'results' => $results,
            ],
        ], $overallOk ? 200 : 502);
    }

    public function testCloudflare(Request $request, $id, CloudflareDnsService $cfService)
    {
        $server = VpnServer::findOrFail($id);
        $res = $cfService->verifyConfig($server);
        $ok = !empty($res['success']) || !empty($res['ok']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(array_merge($res, ['ok' => $ok, 'success' => $ok]), $ok ? 200 : 422);
        }

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with($ok ? 'success' : 'error', $res['message'] ?? __('Pengujian Cloudflare DNS selesai.'));
    }

    public function failover(Request $request, $id, VpnFailoverService $failoverService)
    {
        $source = VpnServer::findOrFail($id);
        $targetId = $request->input('target_server_id') ?: $source->fallback_server_id;
        $target = $targetId ? VpnServer::find($targetId) : null;

        if (!$target || $target->id === $source->id) {
            return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
                ->with('error', __('Server fallback tujuan belum dikonfigurasi atau tidak valid.'));
        }

        $switchDns = $request->has('switch_dns') ? $request->boolean('switch_dns') : true;
        $res = $failoverService->triggerFailover($source, $target, $switchDns);
        $ok = !empty($res['success']) || !empty($res['ok']);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with($ok ? 'success' : 'error', $res['message'] ?? __('Proses failover selesai.'));
    }

    public function failback($id, VpnFailoverService $failoverService)
    {
        $source = VpnServer::findOrFail($id);
        $res = $failoverService->failbackServer($source);
        $ok = !empty($res['success']) || !empty($res['ok']);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with($ok ? 'success' : 'error', $res['message'] ?? __('Proses failback selesai.'));
    }

    public function migrateAccounts(Request $request, $id, VpnFailoverService $failoverService)
    {
        $source = VpnServer::findOrFail($id);

        $validated = $request->validate([
            'target_server_id' => ['required', 'integer', 'exists:vpn_servers,id', 'not_in:' . $source->id],
            'switch_dns' => ['nullable', 'boolean'],
            'notify_customers' => ['nullable', 'boolean'],
            'migration_scope' => ['nullable', 'in:all,xray_gateway_only'],
        ]);

        $target = VpnServer::findOrFail($validated['target_server_id']);
        $switchDns = $request->boolean('switch_dns');
        $notifyCustomers = $request->has('notify_customers') ? $request->boolean('notify_customers') : true;
        $scope = (string) ($validated['migration_scope'] ?? 'all');

        $this->prepareBackgroundExecution(180);
        $redirectUrl = route('admin.vpn-accounts.index', ['tab' => 'servers']);
        $bgTask = $this->backgroundTasks()->start(
            (int) Auth::id(),
            'admin_vpn_migrate',
            __('Migrasi Akun :src → :dst', ['src' => $source->name, 'dst' => $target->name]),
            __('Memindahkan akun VPN antar server...'),
            $redirectUrl,
            __('Lihat Server VPN')
        );

        $res = $failoverService->migrateAllAccounts($source, $target, $switchDns, $notifyCustomers, $scope);
        $ok = !empty($res['success']) || !empty($res['ok']);
        $msg = $res['message'] ?? __('Proses migrasi massal selesai.');

        if ($ok) {
            $this->backgroundTasks()->complete($bgTask, $msg, $redirectUrl, __('Lihat Server VPN'));
            return $this->bgSuccess($request, $msg, $redirectUrl, $bgTask);
        }

        $this->backgroundTasks()->fail($bgTask, $msg);
        return $this->bgError($request, $msg, 502, $redirectUrl, $bgTask);
    }

    public function updateGatewaySettings(Request $request, VpnGatewayService $gatewayService)
    {
        $validated = $request->validate([
            'unified_gateway_enabled' => ['nullable', 'boolean'],
            'unified_gateway_domain' => ['required', 'string', 'max:180'],
            'primary_gateway_server_id' => ['nullable', 'integer', 'exists:vpn_servers,id'],
            'standby_gateway_server_id' => ['nullable', 'integer', 'exists:vpn_servers,id'],
        ]);

        $res = $gatewayService->saveSettings(
            $request->boolean('unified_gateway_enabled'),
            (string) $validated['unified_gateway_domain'],
            !empty($validated['primary_gateway_server_id']) ? (int) $validated['primary_gateway_server_id'] : null,
            !empty($validated['standby_gateway_server_id']) ? (int) $validated['standby_gateway_server_id'] : null
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, !empty($res['success']) ? 200 : 422);
        }

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with(!empty($res['success']) ? 'success' : 'error', $res['message'] ?? __('Pengaturan Gateway diperbarui.'));
    }

    public function updateRelayConfig(Request $request, $id)
    {
        $server = VpnServer::findOrFail($id);

        $validated = $request->validate([
            'gateway_role' => ['required', 'in:standalone,gateway_primary,gateway_standby,exit_node'],
            'relay_outbound_tag' => ['nullable', 'string', 'max:40', 'regex:/^relay_[a-z0-9_-]{1,32}$/i'],
            'relay_protocol' => ['nullable', 'in:vless,vmess,trojan'],
            'relay_host' => ['nullable', 'string', 'max:180'],
            'relay_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'relay_uuid' => ['nullable', 'string', 'max:128'],
            'relay_network' => ['nullable', 'in:ws,grpc'],
            'relay_path' => ['nullable', 'string', 'max:128'],
            'relay_sni' => ['nullable', 'string', 'max:180'],
            'relay_allow_insecure' => ['nullable', 'boolean'],
        ]);

        $role = (string) $validated['gateway_role'];

        // Prevent accidental self-routing loop (Exit Node relay_host pointing back to Primary Gateway domain!)
        if (in_array($role, [VpnServer::GATEWAY_ROLE_EXIT, VpnServer::GATEWAY_ROLE_STANDBY], true)) {
            $gwSvc = app(VpnGatewayService::class);
            $resolvedHost = !empty($validated['relay_host'])
                ? strtolower(trim((string) $validated['relay_host']))
                : $server->resolvedRelayHost();
            $primaryGw = $gwSvc->primaryGateway();
            $primaryHost = $primaryGw ? strtolower((string) parse_url((string) $primaryGw->base_url, PHP_URL_HOST)) : '';
            $unifiedDomain = $gwSvc->unifiedDomain();

            if (
                $resolvedHost !== ''
                && (
                    $resolvedHost === $unifiedDomain
                    || ($primaryGw && $primaryGw->id !== $server->id && $primaryHost !== '' && $resolvedHost === $primaryHost)
                )
            ) {
                $ownHost = strtolower((string) parse_url((string) $server->base_url, PHP_URL_HOST)) ?: $server->public_ip ?: 'domain-exit-node.com';
                $errMsg = __('Host Exit Node tidak boleh sama dengan domain Gateway Utama (:gw) karena akan menyebabkan routing loop! Masukkan domain asli server :srv (misal: :own) dan gunakan UUID akun relay yang dibuat DI server :srv.', [
                    'gw' => $resolvedHost,
                    'srv' => $server->name,
                    'own' => $ownHost,
                ]);
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }
                return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])->with('error', $errMsg);
            }
        }
        DB::transaction(function () use ($server, $validated, $request, $role) {
            if ($role === VpnServer::GATEWAY_ROLE_PRIMARY) {
                VpnServer::where('id', '!=', $server->id)
                    ->where('gateway_role', VpnServer::GATEWAY_ROLE_PRIMARY)
                    ->update(['gateway_role' => VpnServer::GATEWAY_ROLE_STANDALONE]);
            } elseif ($role === VpnServer::GATEWAY_ROLE_STANDBY) {
                VpnServer::where('id', '!=', $server->id)
                    ->where('gateway_role', VpnServer::GATEWAY_ROLE_STANDBY)
                    ->update(['gateway_role' => VpnServer::GATEWAY_ROLE_EXIT]);
            }

            $data = [
                'gateway_role' => $role,
                'relay_outbound_tag' => !empty($validated['relay_outbound_tag']) ? strtolower(trim($validated['relay_outbound_tag'])) : $server->resolvedRelayTag(),
                'relay_protocol' => strtolower((string) ($validated['relay_protocol'] ?? 'vless')),
                'relay_host' => !empty($validated['relay_host']) ? strtolower(trim($validated['relay_host'])) : $server->resolvedRelayHost(),
                'relay_port' => (int) ($validated['relay_port'] ?? 443),
                'relay_network' => strtolower((string) ($validated['relay_network'] ?? 'ws')),
                'relay_path' => !empty($validated['relay_path']) ? trim($validated['relay_path']) : null,
                'relay_sni' => !empty($validated['relay_sni']) ? strtolower(trim($validated['relay_sni'])) : null,
                'relay_allow_insecure' => $request->boolean('relay_allow_insecure'),
            ];

            if (!empty($validated['relay_uuid'])) {
                $data['relay_uuid'] = trim((string) $validated['relay_uuid']);
            }

            $server->update($data);
        });

        DB::table('audit_logs')->insert([
            'action' => 'vpn_server_relay_config_updated',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_server',
            'entity_id' => $server->id,
            'detail' => AuditLog::maskSensitiveData("code={$server->code}; role={$role}; tag={$server->resolvedRelayTag()}"),
            'created_at' => now(),
        ]);

        $msg = __('Konfigurasi peran & relay server :name berhasil disimpan.', ['name' => $server->name]);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])->with('success', $msg);
    }

    public function syncGateway(Request $request, VpnGatewayService $gatewayService)
    {
        $res = $gatewayService->syncGateway();
        $ok = !empty($res['success']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $ok ? 200 : max(422, (int) ($res['status'] ?? 502)));
        }

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with($ok ? 'success' : 'error', $res['message'] ?? __('Sinkronisasi Gateway selesai.'));
    }

    public function gatewayStatus(VpnGatewayService $gatewayService)
    {
        $res = $gatewayService->getLiveStatus();
        $ok = !empty($res['success']);
        return response()->json($res, $ok ? 200 : max(422, (int) ($res['status'] ?? 502)));
    }

    /**
     * Parse newline/comma-separated Cloudflare hostnames into a clean unique array.
     *
     * @return array<int, string>|null
     */
    private function parseCfDnsRecords(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];
        $records = [];

        foreach ($parts as $part) {
            $host = strtolower(trim($part));
            if ($host !== '' && preg_match('/^[a-z0-9._-]+$/', $host)) {
                $records[] = $host;
            }
        }

        $records = array_values(array_unique($records));

        return empty($records) ? null : $records;
    }

    public function destroy($id)
    {
        $server = VpnServer::findOrFail($id);
        $name = $server->name;
        $code = $server->code;

        DB::transaction(function () use ($server) {
            $server->products()->update(['vpn_server_id' => null]);
            $server->vpnAccounts()->update(['vpn_server_id' => null]);
            $server->delete();
        });

        DB::table('audit_logs')->insert([
            'action' => 'vpn_server_deleted',
            'actor_id' => Auth::id(),
            'entity_type' => 'vpn_server',
            'entity_id' => (int) $id,
            'detail' => "code={$code}; name={$name}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vpn-accounts.index', ['tab' => 'servers'])
            ->with('success', __('Server VPN :name berhasil dihapus.', ['name' => $name]));
    }
}
