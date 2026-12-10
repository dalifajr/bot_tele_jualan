<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PanelRelease extends Model
{
    protected $fillable = [
        'version',
        'download_url',
        'enc_sha256',
        'plain_sha256',
        'aes_key_encrypted',
        'is_active',
        'changelog',
        'released_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'released_at' => 'datetime',
    ];

    protected $hidden = [
        'aes_key_encrypted',
    ];

    public function setPlainAesKey(string $plainKey): void
    {
        $this->aes_key_encrypted = Crypt::encryptString(trim($plainKey));
    }

    public function getPlainAesKey(): string
    {
        return Crypt::decryptString((string) $this->aes_key_encrypted);
    }

    public static function activeRelease(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->first();
    }
}
