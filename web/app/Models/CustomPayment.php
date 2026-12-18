<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomPayment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'invoice_ref',
        'public_token',
        'created_by',
        'customer_id',
        'recipient_name',
        'recipient_contact',
        'title',
        'notes',
        'admin_notes',
        'amount',
        'unique_code',
        'total_pay',
        'use_unique_code',
        'status',
        'payment_method',
        'verified_source',
        'verified_by',
        'listener_payload',
        'expires_at',
        'paid_at',
        'cancelled_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'unique_code' => 'integer',
        'total_pay' => 'integer',
        'use_unique_code' => 'boolean',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isEffectivelyExpired(): bool
    {
        return $this->isExpired()
            || ($this->isPending() && $this->expires_at !== null && $this->expires_at->isPast());
    }

    public function getPublicUrlAttribute(): string
    {
        return route('custom-payments.public.show', $this->public_token);
    }

    public function getDisplayRecipientAttribute(): string
    {
        if ($this->relationLoaded('customer') && $this->customer) {
            return $this->customer->display_name
                ?: ($this->customer->full_name ?: ($this->customer->username ?: ('User #' . $this->customer_id)));
        }

        if ($this->customer_id && $this->customer) {
            return $this->customer->display_name
                ?: ($this->customer->full_name ?: ($this->customer->username ?: ('User #' . $this->customer_id)));
        }

        if (!empty($this->recipient_name)) {
            return (string) $this->recipient_name;
        }

        return __('Pembayar Publik (Guest)');
    }

    public function getVerifiedSourceLabelAttribute(): string
    {
        $src = (string) ($this->verified_source ?? '');
        if ($src === '') {
            return '-';
        }
        if (str_starts_with($src, 'ANDROID_LISTENER:')) {
            $app = trim(substr($src, strlen('ANDROID_LISTENER:')));
            return $app !== '' ? __('Otomatis via Listener (:app)', ['app' => $app]) : __('Otomatis via Listener');
        }
        if ($src === 'ADMIN_MANUAL') {
            return __('Konfirmasi Manual Admin');
        }
        return $src;
    }

    public function buildShareMessage(): string
    {
        $storeName = (string) config('app.name', "dzulfikrialifajri's store");
        $totalFmt = 'Rp ' . number_format((int) $this->total_pay, 0, ',', '.');
        $amountFmt = 'Rp ' . number_format((int) $this->amount, 0, ',', '.');

        $lines = [
            "💳 *Tagihan Pembayaran — {$storeName}*",
            "",
            "• No. Invoice: `{$this->invoice_ref}`",
            "• Judul: *{$this->title}*",
        ];

        if (!empty($this->recipient_name)) {
            $lines[] = "• Penerima: {$this->recipient_name}";
        } elseif ($this->customer_id && $this->customer) {
            $lines[] = "• Penerima: {$this->display_recipient}";
        }

        if ((int) $this->unique_code > 0) {
            $lines[] = "• Nominal: {$amountFmt} + Kode Unik `{$this->unique_code}`";
        }
        $lines[] = "• *Total Bayar Tepat: {$totalFmt}*";

        if ($this->expires_at) {
            $lines[] = "• Batas Bayar: " . $this->expires_at->format('d M Y, H:i') . " WIB";
        }

        if (!empty($this->notes)) {
            $lines[] = "• Catatan: " . trim((string) $this->notes);
        }

        $lines[] = "";
        $lines[] = "Silakan lakukan pembayaran QRIS melalui link berikut:";
        $lines[] = $this->public_url;

        return implode("\n", $lines);
    }
}
