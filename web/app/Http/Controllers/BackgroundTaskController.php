<?php

namespace App\Http\Controllers;

use App\Models\BackgroundTask;
use App\Models\BroadcastJob;
use App\Models\PanelLicense;
use App\Services\BackgroundTaskService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BackgroundTaskController extends Controller
{
    public function active(Request $request, BackgroundTaskService $tasks, PanelLicenseService $licenseService): JsonResponse
    {
        $userId = (int) Auth::id();
        $data = $tasks->listForUser($userId);

        // Live-sync running PanelXray remote-update & Broadcast tasks so progress stays accurate across pages
        $syncedAny = false;
        foreach ($data['tasks'] as $item) {
            if (($item['status'] ?? '') !== BackgroundTask::STATUS_RUNNING) {
                continue;
            }

            $taskType = (string) ($item['type'] ?? '');

            if ($taskType === 'broadcast_send') {
                $broadcastJobId = (int) ($item['meta']['broadcast_job_id'] ?? 0);
                if ($broadcastJobId <= 0) {
                    continue;
                }
                $bcJob = BroadcastJob::find($broadcastJobId);
                if (!$bcJob) {
                    continue;
                }
                $taskModel = BackgroundTask::where('user_id', $userId)->where('public_id', $item['id'])->first();
                if ($taskModel) {
                    self::applyBroadcastJobToTask($tasks, $taskModel, $bcJob);
                    $syncedAny = true;
                }
                continue;
            }

            if ($taskType !== 'panel_remote_update') {
                continue;
            }
            $licenseId = (int) ($item['meta']['license_id'] ?? 0);
            $jobId = (string) ($item['meta']['job_id'] ?? '');
            if ($licenseId <= 0 || $jobId === '') {
                continue;
            }
            $license = PanelLicense::find($licenseId);
            if (!$license) {
                continue;
            }
            try {
                $poll = $licenseService->fetchRemoteUpdateLog($license, $jobId, 0);
                if (!empty($poll['ok'])) {
                    $taskModel = BackgroundTask::where('user_id', $userId)->where('public_id', $item['id'])->first();
                    if ($taskModel) {
                        self::applyRemoteUpdatePollToTask($tasks, $taskModel, (array) ($poll['data'] ?? []));
                        $syncedAny = true;
                    }
                }
            } catch (\Throwable) {
                // Keep previous state on transient network glitch
            }
        }

        if ($syncedAny) {
            $data = $tasks->listForUser($userId);
        }

        return response()->json([
            'success' => true,
            'active_count' => $data['active_count'],
            'tasks' => $data['tasks'],
        ]);
    }

    public static function applyBroadcastJobToTask(BackgroundTaskService $tasks, BackgroundTask $task, BroadcastJob $job): void
    {
        $sent = (int) $job->sent_count;
        $failed = (int) $job->failed_count;
        $total = max(1, (int) $job->total_targets);

        if ($job->status === 'completed') {
            $tasks->complete(
                $task,
                __('Broadcast selesai: :sent/:total terkirim (:failed gagal).', [
                    'sent' => $sent,
                    'total' => $total,
                    'failed' => $failed,
                ]),
                route('admin.broadcast.index'),
                __('Lihat Broadcast'),
                [
                    'sent_count' => $sent,
                    'failed_count' => $failed,
                    'total_targets' => $total,
                ]
            );
            return;
        }

        if ($job->status === 'failed') {
            $tasks->fail(
                $task,
                __('Broadcast dihentikan/gagal (:sent/:total terkirim, :failed gagal).', [
                    'sent' => $sent,
                    'total' => $total,
                    'failed' => $failed,
                ]),
                [
                    'sent_count' => $sent,
                    'failed_count' => $failed,
                    'total_targets' => $total,
                ]
            );
            return;
        }

        $pct = BackgroundTaskService::computeBroadcastProgress($sent, $failed, $total);
        $msg = __('Terkirim :sent/:total penerima (gagal: :failed)', [
            'sent' => $sent,
            'total' => $total,
            'failed' => $failed,
        ]);

        if ((int) ($task->progress ?? 0) !== $pct || (string) ($task->step_message ?? '') !== $msg) {
            $tasks->updateProgress($task, $pct, $msg, [
                'sent_count' => $sent,
                'failed_count' => $failed,
                'total_targets' => $total,
            ]);
        }
    }

    public function dismiss(string $publicId, BackgroundTaskService $tasks): JsonResponse
    {
        $ok = $tasks->dismiss((int) Auth::id(), $publicId);

        return response()->json([
            'success' => $ok,
        ], $ok ? 200 : 404);
    }

    public function dismissCompleted(BackgroundTaskService $tasks): JsonResponse
    {
        $count = $tasks->dismissCompleted((int) Auth::id());

        return response()->json([
            'success' => true,
            'dismissed' => $count,
        ]);
    }

    public static function applyRemoteUpdatePollToTask(BackgroundTaskService $tasks, BackgroundTask $task, array $poll): void
    {
        $data = isset($poll['data']) && is_array($poll['data']) ? $poll['data'] : $poll;
        $chunk = (string) ($data['chunk'] ?? '');
        $state = strtolower((string) ($data['state'] ?? 'running'));
        $exitCode = $data['exit_code'] ?? null;

        $progress = max(5, (int) ($task->progress ?? 10));
        $stepMsg = $task->step_message ?: __('Menjalankan pembaruan PanelXray di VPS...');

        if ($chunk !== '' && preg_match_all('/\[(\d+)\/(\d+)\]\s*([^\r\n]+)/', $chunk, $matches, PREG_SET_ORDER)) {
            $last = end($matches);
            $cur = max(1, (int) $last[1]);
            $tot = max($cur, (int) $last[2]);
            $progress = min(95, (int) round(($cur / $tot) * 95));
            $stepMsg = '[' . $cur . '/' . $tot . '] ' . trim($last[3]);
        }

        $meta = is_array($task->meta) ? $task->meta : [];
        $licenseId = (int) ($meta['license_id'] ?? 0);
        $jobId = (string) ($meta['job_id'] ?? '');
        $actionUrl = route('admin.panel-licenses.index', array_filter([
            'open_update_license' => $licenseId > 0 ? $licenseId : null,
            'open_update_job' => $jobId !== '' ? $jobId : null,
        ]));

        if ($state === 'done' || $state === 'completed' || ($exitCode !== null && (int) $exitCode === 0 && $state !== 'running')) {
            $ver = trim((string) ($data['version'] ?? ''));
            $doneMsg = $ver !== ''
                ? __('Remote Update PanelXray selesai sukses (versi :ver).', ['ver' => $ver])
                : __('Remote Update PanelXray selesai sukses (exit=0).');
            $tasks->complete($task, $doneMsg, $actionUrl, __('Buka Log'));
        } elseif ($state === 'failed' || $state === 'error' || ($exitCode !== null && (int) $exitCode !== 0)) {
            $tasks->fail(
                $task,
                __('Remote Update gagal (exit=:code). Buka log untuk detail.', ['code' => (string) ($exitCode ?? '?')])
            );
        } else {
            $tasks->updateProgress($task, $progress, $stepMsg);
        }
    }
}
