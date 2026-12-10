<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PanelLicense extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'user_id',
        'label',
        'license_key',
        'allowed_ip',
        'machine_id_hash',
        'max_ip_changes',
        'ip_change_count',
        'max_installs',
        'install_count',
        'expires_at',
        'status',
        'watermark_code',
        'last_heartbeat_at',
        'last_ip',
        'last_panel_version',
        'notes',
    ];

    protected $casts = [
        'max_ip_changes' => 'integer',
        'ip_change_count' => 'integer',
        'max_installs' => 'integer',
        'install_count' => 'integer',
        'expires_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PanelLicenseLog::class, 'panel_license_id')->latest('created_at');
    }

    public function isLifetime(): bool
    {
        return $this->expires_at === null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_ACTIVE && !$this->isExpired();
    }

    public function remainingIpChanges(): int
    {
        return max(0, (int) $this->max_ip_changes - (int) $this->ip_change_count);
    }

    public function remainingInstalls(): int
    {
        return max(0, (int) $this->max_installs - (int) $this->install_count);
    }
}
