<?php

namespace App\Models;

use App\Traits\HasSystemTimezone;
use Illuminate\Database\Eloquent\Model;

class VpnSniPreset extends Model
{
    use HasSystemTimezone;

    protected $table = 'vpn_sni_presets';

    protected $fillable = [
        'key',
        'name',
        'short_label',
        'tag',
        'type',
        'host',
        'description',
        'is_active',
        'is_system',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'sort_order' => 'integer',
    ];
}
