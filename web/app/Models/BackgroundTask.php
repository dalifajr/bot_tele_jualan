<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackgroundTask extends Model
{
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'public_id',
        'user_id',
        'type',
        'title',
        'subtitle',
        'status',
        'progress',
        'step_message',
        'action_url',
        'meta',
        'started_at',
        'finished_at',
        'dismissed_at',
    ];

    protected $casts = [
        'progress' => 'integer',
        'meta' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'dismissed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toHubPayload(): array
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        return [
            'id' => $this->public_id,
            'type' => $this->type,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'status' => $this->status,
            'progress' => $this->progress,
            'message' => $this->step_message ?: ($this->subtitle ?: ''),
            'step_message' => $this->step_message,
            'action_url' => $this->action_url,
            'action_label' => (string) ($meta['action_label'] ?? ''),
            'meta' => $meta,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'elapsed_seconds' => $this->started_at
                ? max(0, (int) $this->started_at->diffInSeconds($this->finished_at ?? now()))
                : 0,
        ];
    }

    public function toApiArray(): array
    {
        return $this->toHubPayload();
    }
}
