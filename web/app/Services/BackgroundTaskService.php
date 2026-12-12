<?php

namespace App\Services;

use App\Models\BackgroundTask;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BackgroundTaskService
{
    public const STALE_TIMEOUT_MINUTES = 10;
    public const RECENT_VISIBLE_MINUTES = 15;

    public function isAvailable(): bool
    {
        try {
            return Schema::hasTable('background_tasks');
        } catch (\Throwable) {
            return false;
        }
    }

    public function start(
        int $userId,
        string $type,
        string $title,
        ?string $stepMessage = null,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $meta = [],
        ?int $progress = null
    ): ?BackgroundTask {
        if (!$this->isAvailable()) {
            return null;
        }

        if ($actionLabel !== null && $actionLabel !== '') {
            $meta['action_label'] = Str::limit($actionLabel, 80, '');
        }

        return BackgroundTask::create([
            'public_id' => 'tsk_' . Str::lower(Str::random(20)),
            'user_id' => $userId,
            'type' => Str::limit($type, 64, ''),
            'title' => Str::limit($title, 180, ''),
            'subtitle' => null,
            'status' => BackgroundTask::STATUS_RUNNING,
            'progress' => $progress !== null ? max(0, min(100, $progress)) : null,
            'step_message' => $stepMessage !== null ? Str::limit($stepMessage, 500, '') : null,
            'action_url' => $actionUrl !== null ? Str::limit($actionUrl, 500, '') : null,
            'meta' => $meta ?: null,
            'started_at' => now(),
        ]);
    }

    public function updateProgress(
        ?BackgroundTask $task,
        ?int $progress,
        ?string $stepMessage = null,
        ?array $metaMerge = null
    ): ?BackgroundTask {
        if (!$task) {
            return null;
        }

        $update = [];
        if ($stepMessage !== null) {
            $update['step_message'] = Str::limit($stepMessage, 500, '');
        }
        if ($progress !== null) {
            $update['progress'] = max(0, min(100, $progress));
        }
        if ($metaMerge !== null) {
            $update['meta'] = array_merge(is_array($task->meta) ? $task->meta : [], $metaMerge);
        }

        if (!empty($update)) {
            $task->forceFill($update)->save();
        }
        return $task->fresh();
    }

    public function complete(
        ?BackgroundTask $task,
        string $message,
        ?string $actionUrl = null,
        string|array|null $actionLabelOrMeta = null,
        ?array $metaMerge = null
    ): ?BackgroundTask {
        if (!$task) {
            return null;
        }

        $mergedMeta = is_array($task->meta) ? $task->meta : [];
        $metaChanged = false;
        if (is_string($actionLabelOrMeta) && $actionLabelOrMeta !== '') {
            $mergedMeta['action_label'] = Str::limit($actionLabelOrMeta, 80, '');
            $metaChanged = true;
        } elseif (is_array($actionLabelOrMeta)) {
            $mergedMeta = array_merge($mergedMeta, $actionLabelOrMeta);
            $metaChanged = true;
        }
        if ($metaMerge !== null) {
            $mergedMeta = array_merge($mergedMeta, $metaMerge);
            $metaChanged = true;
        }

        $update = [
            'status' => BackgroundTask::STATUS_COMPLETED,
            'progress' => 100,
            'step_message' => Str::limit($message, 500, ''),
            'finished_at' => now(),
        ];
        if ($actionUrl !== null) {
            $update['action_url'] = Str::limit($actionUrl, 500, '');
        }
        if ($metaChanged) {
            $update['meta'] = $mergedMeta;
        }

        $task->forceFill($update)->save();
        return $task->fresh();
    }

    public function fail(
        ?BackgroundTask $task,
        string $message,
        ?array $metaMerge = null
    ): ?BackgroundTask {
        if (!$task) {
            return null;
        }

        $update = [
            'status' => BackgroundTask::STATUS_FAILED,
            'step_message' => Str::limit($message, 500, ''),
            'finished_at' => now(),
        ];
        if ($metaMerge !== null) {
            $update['meta'] = array_merge(is_array($task->meta) ? $task->meta : [], $metaMerge);
        }

        $task->forceFill($update)->save();
        return $task->fresh();
    }

    public function findByRemoteJob(int $userId, int|string $licenseIdOrJobId, ?string $jobId = null): ?BackgroundTask
    {
        $licenseId = null;
        $targetJobId = '';
        if ($jobId !== null) {
            $licenseId = (int) $licenseIdOrJobId;
            $targetJobId = trim($jobId);
        } else {
            $targetJobId = trim((string) $licenseIdOrJobId);
        }

        if (!$this->isAvailable() || $targetJobId === '') {
            return null;
        }

        return BackgroundTask::where('user_id', $userId)
            ->where('type', 'panel_remote_update')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->first(static function (BackgroundTask $t) use ($targetJobId, $licenseId): bool {
                if ((string) ($t->meta['job_id'] ?? '') !== $targetJobId) {
                    return false;
                }
                if ($licenseId !== null && (int) ($t->meta['license_id'] ?? 0) !== $licenseId) {
                    return false;
                }
                return true;
            });
    }

    public function findByBroadcastJob(int $broadcastJobId, ?int $userId = null): ?BackgroundTask
    {
        if (!$this->isAvailable() || $broadcastJobId <= 0) {
            return null;
        }

        $query = BackgroundTask::where('type', 'broadcast_send')
            ->orderByDesc('id')
            ->limit(25);

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', $userId);
        }

        return $query->get()->first(static function (BackgroundTask $t) use ($broadcastJobId): bool {
            return (int) ($t->meta['broadcast_job_id'] ?? 0) === $broadcastJobId;
        });
    }

    public static function computeBroadcastProgress(int $sent, int $failed, int $total): int
    {
        if ($total <= 0) {
            return 50;
        }
        $processed = max(0, $sent) + max(0, $failed);
        $pct = (int) round(($processed / $total) * 96) + 2;
        return max(2, min(98, $pct));
    }

    public function listForUser(int $userId): array
    {
        if (!$this->isAvailable()) {
            return ['active_count' => 0, 'tasks' => []];
        }

        // Auto-expire stuck running tasks older than STALE_TIMEOUT_MINUTES so the M3 ring never spins forever
        BackgroundTask::where('user_id', $userId)
            ->where('status', BackgroundTask::STATUS_RUNNING)
            ->where('updated_at', '<', now()->subMinutes(self::STALE_TIMEOUT_MINUTES))
            ->update([
                'status' => BackgroundTask::STATUS_FAILED,
                'step_message' => __('Proses melewati batas waktu. Silakan periksa status terbaru pada halaman terkait.'),
                'finished_at' => now(),
            ]);

        $recentCutoff = now()->subMinutes(self::RECENT_VISIBLE_MINUTES);

        $tasks = BackgroundTask::where('user_id', $userId)
            ->whereNull('dismissed_at')
            ->where(function ($q) use ($recentCutoff) {
                $q->where('status', BackgroundTask::STATUS_RUNNING)
                    ->orWhere('finished_at', '>=', $recentCutoff);
            })
            ->orderByRaw("CASE WHEN status = 'running' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $activeCount = $tasks->where('status', BackgroundTask::STATUS_RUNNING)->count();

        return [
            'active_count' => $activeCount,
            'tasks' => $tasks->map(static fn (BackgroundTask $t) => $t->toHubPayload())->values()->all(),
        ];
    }

    public function dismiss(int $userId, string $publicId): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        $updated = BackgroundTask::where('user_id', $userId)
            ->where('public_id', $publicId)
            ->update(['dismissed_at' => now()]);

        return $updated > 0;
    }

    public function dismissCompleted(int $userId): int
    {
        if (!$this->isAvailable()) {
            return 0;
        }

        return BackgroundTask::where('user_id', $userId)
            ->whereNull('dismissed_at')
            ->whereIn('status', [BackgroundTask::STATUS_COMPLETED, BackgroundTask::STATUS_FAILED])
            ->update(['dismissed_at' => now()]);
    }
}
