<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackgroundTaskService;
use App\Services\SystemHealthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class SystemHealthController extends Controller
{
    public function __construct(
        protected SystemHealthService $healthService,
        protected BackgroundTaskService $backgroundTasks
    ) {
    }

    public function index(Request $request)
    {
        $deferHeavy = !$request->boolean('sync') && $request->header('X-M3-Partial-Refresh') !== '1';
        $data = $this->healthService->buildDashboardData($request, $deferHeavy);
        return view('admin.system.health', $data);
    }

    /**
     * Deferred async hydration endpoint: executes heavy disk, systemd, git & DB table probes
     * after the Blade shell has painted, returning fresh HTML islands.
     */
    public function hydrate(Request $request)
    {
        if ($request->boolean('force')) {
            Cache::forget('sys_health:heavy_snapshot');
        }

        $data = $this->healthService->buildDashboardData($request, false);
        $html = view('admin.system.health', $data)->render();

        return response()->json([
            'success' => true,
            'ok' => true,
            'hydrated_at' => now()->format('H:i:s'),
            'html' => $html,
        ]);
    }

    public function pingTelegram()
    {
        $res = $this->healthService->pingTelegram();
        return response()->json([
            'ok' => $res['ok'],
            'latency_ms' => $res['latency_ms'] ?? null,
            'message' => $res['message'],
        ], $res['status'] ?? 200);
    }

    public function pingVpn()
    {
        $res = $this->healthService->pingVpn();
        return response()->json([
            'ok' => $res['ok'],
            'latency_ms' => $res['latency_ms'] ?? null,
            'message' => $res['message'],
        ], $res['status'] ?? 200);
    }

    public function flushCaches(Request $request)
    {
        Cache::forget('nav:global_settings');
        Cache::forget('firewall:effective_rules');

        $message = __('Cache navigasi & aturan firewall berhasil disegarkan.');

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'ok' => true,
                'message' => $message,
            ]);
        }

        return $this->redirectToTab($request)
            ->with('success', $message);
    }

    public function runArtisan(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|string|in:' . implode(',', array_keys(SystemHealthService::ARTISAN_ACTIONS)),
        ]);

        $actionKey = $validated['action'];
        $spec = SystemHealthService::ARTISAN_ACTIONS[$actionKey] ?? null;
        $title = $spec ? __($spec['label']) : __('Perintah Artisan');
        $tabUrl = route('admin.system.health', ['tab' => 'pemeliharaan']);

        $task = $this->isBackgroundTaskRequest($request) && Auth::check()
            ? $this->backgroundTasks->start(
                (int) Auth::id(),
                'system_artisan',
                $title,
                __('Menjalankan php artisan :cmd...', ['cmd' => $spec['command'] ?? $actionKey]),
                $tabUrl,
                __('Lihat Pemeliharaan'),
                ['action' => $actionKey],
                35
            )
            : null;

        $res = $this->healthService->runArtisanAction($actionKey);

        if ($task) {
            $task = $res['ok']
                ? $this->backgroundTasks->complete($task, $res['message'], $tabUrl, __('Lihat Pemeliharaan'))
                : $this->backgroundTasks->fail($task, $res['message']);
        }

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'action' => $actionKey,
                'command' => $spec['command'] ?? $actionKey,
                'label' => $title,
                'message' => $res['message'],
                'output' => $res['output'] ?? '',
                'executed_at' => now()->format('H:i:s'),
                'task' => $task?->toHubPayload(),
            ], $res['ok'] ? 200 : 500);
        }

        return $this->redirectToTab($request, 'pemeliharaan')
            ->with($res['ok'] ? 'success' : 'error', $res['message'])
            ->with('artisan_output', $res['output'] ?? '');
    }

    public function clearLogs(Request $request)
    {
        $res = $this->healthService->clearLaravelLogs();

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'logs_cleared' => true,
                'message' => $res['message'],
            ], $res['ok'] ? 200 : 422);
        }

        return $this->redirectToTab($request, 'pemeliharaan')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function downloadLog()
    {
        $logPath = storage_path('logs/laravel.log');
        if (!file_exists($logPath)) {
            return redirect()->route('admin.system.health', ['tab' => 'log'])
                ->with('error', __('File laravel.log tidak ditemukan.'));
        }

        return response()->download($logPath, 'laravel-' . now()->format('Ymd-His') . '.log');
    }

    public function fetchLogs(Request $request)
    {
        $source = (string) $request->query('source', 'laravel');
        $lines = (int) $request->query('lines', 100);
        $level = (string) $request->query('level', 'all');

        return response()->json($this->healthService->readLogSource($source, $lines, $level));
    }

    public function pruneBackups(Request $request)
    {
        $validated = $request->validate([
            'keep' => 'required|integer|min:1|max:100',
        ]);

        $res = $this->healthService->pruneOpsBackups((int) $validated['keep']);

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'deleted' => (int) ($res['deleted'] ?? 0),
                'message' => $res['message'],
            ], $res['ok'] ? 200 : 422);
        }

        return $this->redirectToTab($request, 'pemeliharaan')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function toggleMaintenance(Request $request)
    {
        $res = $this->healthService->toggleMaintenanceMode();

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'ok' => true,
                'maintenance_active' => (bool) ($res['active'] ?? false),
                'message' => $res['message'],
            ]);
        }

        return $this->redirectToTab($request, 'pemeliharaan')
            ->with('success', $res['message']);
    }

    public function serviceAction(Request $request)
    {
        $validated = $request->validate([
            'unit' => 'required|string|in:' . implode(',', array_keys(SystemHealthService::SERVICE_CATALOG)),
            'action' => 'required|string|in:' . implode(',', SystemHealthService::ALLOWED_SERVICE_ACTIONS),
        ]);

        $unitKey = $validated['unit'];
        $action = $validated['action'];
        $svcLabel = SystemHealthService::SERVICE_CATALOG[$unitKey]['label'] ?? $unitKey;
        $title = strtoupper($action) . ' ' . $svcLabel;
        $tabUrl = route('admin.system.health', ['tab' => 'layanan']);

        $task = $this->isBackgroundTaskRequest($request) && Auth::check()
            ? $this->backgroundTasks->start(
                (int) Auth::id(),
                'vps_service_action',
                $title,
                __('Mengirim perintah :action ke :svc...', ['action' => $action, 'svc' => $svcLabel]),
                $tabUrl,
                __('Lihat Layanan'),
                ['unit' => $unitKey, 'action' => $action],
                40
            )
            : null;

        $res = $this->healthService->runServiceAction($unitKey, $action);

        if ($task) {
            $task = $res['ok']
                ? $this->backgroundTasks->complete($task, $res['message'], $tabUrl, __('Lihat Layanan'))
                : $this->backgroundTasks->fail($task, $res['message']);
        }

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'message' => $res['message'],
                'output' => $res['output'] ?? '',
                'task' => $task?->toHubPayload(),
            ], $res['ok'] ? 200 : 422);
        }

        return $this->redirectToTab($request, 'layanan')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function websiteRestart(Request $request)
    {
        return $this->handleVpsOpsTask($request, 'website-restart', __('Restart Website (PHP-FPM + Nginx)'), 'layanan');
    }

    public function toggleBotCommands(Request $request)
    {
        $validated = $request->validate([
            'mode' => 'required|string|in:disable,enable',
        ]);

        $res = $this->healthService->toggleBotCommands($validated['mode'] === 'disable');

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'message' => $res['message'],
            ], $res['ok'] ? 200 : 422);
        }

        return $this->redirectToTab($request, 'layanan')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function checkUpdate()
    {
        $res = $this->healthService->checkGitUpdate();
        return response()->json($res, $res['ok'] ? 200 : 500);
    }

    public function runUpdate(Request $request)
    {
        return $this->handleVpsOpsTask($request, 'update', __('Terapkan Update GitHub'), 'pembaruan');
    }

    public function runRollback(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
        ]);

        $admin = Auth::user();
        if (!$admin || !Hash::check($validated['current_password'], (string) $admin->password)) {
            $errMsg = __('Verifikasi kata sandi admin gagal. Rollback dibatalkan.');
            if ($this->wantsJsonResponse($request)) {
                return response()->json([
                    'success' => false,
                    'ok' => false,
                    'message' => $errMsg,
                ], 422);
            }

            return $this->redirectToTab($request, 'pembaruan')
                ->with('error', $errMsg);
        }

        return $this->handleVpsOpsTask($request, 'rollback', __('Rollback Commit GitHub'), 'pembaruan');
    }

    public function runRepair(Request $request)
    {
        return $this->handleVpsOpsTask($request, 'repair', __('Diagnosa & Repair Otomatis'), 'layanan');
    }

    public function taskStatus()
    {
        return response()->json($this->healthService->readTaskStatus());
    }

    public function updateTurnstile(Request $request)
    {
        $validated = $request->validate([
            'site_key' => 'required|string|min:6|max:200',
            'secret_key' => 'required|string|min:6|max:200',
        ]);

        $res = $this->healthService->updateTurnstileKeys($validated['site_key'], $validated['secret_key']);

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'message' => $res['message'],
            ], $res['ok'] ? 200 : 422);
        }

        return $this->redirectToTab($request, 'pembaruan')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function resetAdminPassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'target_admin_id' => 'required|integer|exists:users,id',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $admin = Auth::user();
        if (!$admin || !Hash::check($validated['current_password'], (string) $admin->password)) {
            $errMsg = __('Kata sandi admin Anda saat ini tidak cocok.');
            if ($this->wantsJsonResponse($request)) {
                return response()->json([
                    'success' => false,
                    'ok' => false,
                    'message' => $errMsg,
                ], 422);
            }

            return $this->redirectToTab($request, 'pembaruan')
                ->with('error', $errMsg);
        }

        $res = $this->healthService->resetAdminPassword((int) $validated['target_admin_id'], $validated['new_password']);

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'message' => $res['message'],
            ], $res['ok'] ? 200 : 422);
        }

        return $this->redirectToTab($request, 'pembaruan')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    private function handleVpsOpsTask(Request $request, string $taskKey, string $title, string $fallbackTab)
    {
        $startedEpoch = time();
        $res = $this->healthService->triggerVpsBackgroundTask($taskKey);
        $consoleUrl = route('admin.system.health', ['tab' => 'pembaruan']);
        $task = null;

        if (Auth::check() && ($this->isBackgroundTaskRequest($request) || !empty($res['ok']))) {
            $resolvedName = (string) ($res['task_name'] ?? $taskKey);
            $task = $this->backgroundTasks->start(
                (int) Auth::id(),
                'vps_ops_task',
                $title,
                $res['message'],
                $consoleUrl,
                __('Buka Log'),
                [
                    'task_name' => $resolvedName,
                    'started_epoch' => $startedEpoch,
                ],
                !empty($res['async']) ? 12 : 100
            );

            if ($task) {
                if (empty($res['ok'])) {
                    $task = $this->backgroundTasks->fail($task, $res['message']);
                } elseif (empty($res['async'])) {
                    $task = $this->backgroundTasks->complete($task, $res['message'], $consoleUrl, __('Buka Log'));
                }
            }
        }

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => (bool) $res['ok'],
                'ok' => (bool) $res['ok'],
                'async' => (bool) ($res['async'] ?? false),
                'task_name' => (string) ($res['task_name'] ?? $taskKey),
                'message' => $res['message'],
                'task' => $task?->toHubPayload(),
            ], !empty($res['ok']) ? 200 : 422);
        }

        return $this->redirectToTab($request, $fallbackTab)
            ->with(!empty($res['ok']) ? 'success' : 'error', $res['message']);
    }

    private function isBackgroundTaskRequest(Request $request): bool
    {
        return $request->header('X-M3-Background-Task') === '1';
    }

    private function wantsJsonResponse(Request $request): bool
    {
        return $request->expectsJson()
            || $request->header('X-M3-Background-Task') === '1'
            || $request->header('X-M3-Partial-Refresh') === '1';
    }

    private function redirectToTab(Request $request, ?string $fallbackTab = null)
    {
        $tab = (string) $request->input('active_tab', $fallbackTab ?? '');
        if ($tab !== '' && in_array($tab, SystemHealthService::VALID_TABS, true)) {
            return redirect()->route('admin.system.health', ['tab' => $tab]);
        }

        return redirect()->route('admin.system.health');
    }
}
