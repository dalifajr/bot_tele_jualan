<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanelLicenseLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'panel_license_id',
        'event',
        'ip_address',
        'machine_id_hash',
        'user_agent',
        'meta',
        'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public function license(): BelongsTo
    {
        return $this->belongsTo(PanelLicense::class, 'panel_license_id');
    }
}
