<?php

namespace App\Services;

use App\Models\BotSetting;
use App\Models\CustomPayment;
use App\Models\EscrowTransaction;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTopup;
use App\Notifications\CustomPaymentNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CustomPaymentService
{
    public function __construct(
        protected QrisService $qrisService
    ) {}

    /**
     * Automatically mark overdue pending custom payment invoices as expired.
     */
    public function expireOverdueInvoices(?int $customerId = null): int
    {
        if (!Schema::hasTable('custom_payments')) {
            return 0;
        }

        $query = CustomPayment::where('status', CustomPayment::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());

        if ($customerId !== null) {
            $query->where('customer_id', $customerId);
        }

        return (int) $query->update([
            'status' => CustomPayment::STATUS_EXPIRED,
            'updated_at' => now(),
        ]);
    }

    /**
     * Collect all active pending exact payment amounts across Orders, Escrows, Wallet Top-ups, and Custom Payments
     * so Android Notification Listener never collides on identical nominal values.
     *
     * @return array<int, bool> Map of [amount => true]
     */
    public function getBusyPendingAmounts(?int $excludeCustomPaymentId = null): array
    {
        $this->expireOverdueInvoices();

        $busy = [];

        if (Schema::hasTable('orders')) {
            $orderAmounts = Order::where('status', 'pending_payment')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->pluck('total_amount')
                ->all();
            foreach ($orderAmounts as $amt) {
                $v = (int) $amt;
                if ($v > 0) {
                    $busy[$v] = true;
                }
            }
        }

        if (Schema::hasTable('escrow_transactions')) {
            $escrowAmounts = EscrowTransaction::whereIn('status', [
                EscrowTransaction::STATUS_WAITING_DEPOSIT,
                EscrowTransaction::STATUS_DEPOSIT_SUBMITTED,
            ])->pluck('total_buyer_pay')->all();
            foreach ($escrowAmounts as $amt) {
                $v = (int) round((float) $amt);
                if ($v > 0) {
                    $busy[$v] = true;
                }
            }
        }

        if (Schema::hasTable('wallet_topups')) {
            $topupAmounts = WalletTopup::where('status', 'pending')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->pluck('total_pay')
                ->all();
            foreach ($topupAmounts as $amt) {
                $v = (int) $amt;
                if ($v > 0) {
                    $busy[$v] = true;
                }
            }
        }

        if (Schema::hasTable('custom_payments')) {
            $customQuery = CustomPayment::where('status', CustomPayment::STATUS_PENDING)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                });

            if ($excludeCustomPaymentId !== null) {
                $customQuery->where('id', '!=', $excludeCustomPaymentId);
            }

            foreach ($customQuery->pluck('total_pay')->all() as $amt) {
                $v = (int) $amt;
                if ($v > 0) {
                    $busy[$v] = true;
                }
            }
        }

        return $busy;
    }

    /**
     * Allocate a collision-free unique code (1..999) or validate exact 0-code round amount.
     */
    public function allocateUniqueCode(
        int $baseAmount,
        bool $useUniqueCode = true,
        ?int $excludeCustomPaymentId = null,
        int $min = 1,
        int $max = 999
    ): int {
        $busy = $this->getBusyPendingAmounts($excludeCustomPaymentId);

        if (!$useUniqueCode) {
            if (isset($busy[$baseAmount])) {
                throw new \RuntimeException(
                    __('Nominal persis Rp :amount sedang dipakai transaksi lain yang menunggu pembayaran. Aktifkan Kode Unik Otomatis agar Android Listener tidak bentrok.', [
                        'amount' => number_format($baseAmount, 0, ',', '.'),
                    ])
                );
            }
            return 0;
        }

        for ($i = 0; $i < 120; $i++) {
            $candidate = random_int($min, $max);
            if (!isset($busy[$baseAmount + $candidate])) {
                return $candidate;
            }
        }

        for ($candidate = $min; $candidate <= $max; $candidate++) {
            if (!isset($busy[$baseAmount + $candidate])) {
                return $candidate;
            }
        }

        throw new \RuntimeException(__('Slot kode unik untuk nominal ini sedang penuh. Coba ubah nominal sebesar Rp 1.000 atau tunggu tagihan lain selesai.'));
    }

    /**
     * Build dynamic QRIS payload + fallback bank transfer info for a Custom Payment invoice.
     */
    public function buildQrisData(CustomPayment $invoice): array
    {
        $staticPayload = trim((string) (BotSetting::where('key', 'qris_static_payload')->value('value') ?? ''));
        $dynamicPayload = null;
        $qrisError = null;

        if ($staticPayload !== '') {
            try {
                $dynamicPayload = $this->qrisService->buildDynamicPayload($staticPayload, (int) $invoice->total_pay);
            } catch (\Throwable $e) {
                $qrisError = $e->getMessage();
                Log::warning("[CustomPayment] Failed to build dynamic QRIS for {$invoice->invoice_ref}: " . $e->getMessage());
            }
        }

        $bankInfo = trim((string) (
            BotSetting::where('key', 'payment_bank_info')->value('value')
            ?? BotSetting::where('key', 'escrow.bank_info')->value('value')
            ?? ''
        ));

        return [
            'configured' => $staticPayload !== '' && !empty($dynamicPayload),
            'dynamic_payload' => $dynamicPayload,
            'error' => $qrisError,
            'bank_info' => $bankInfo,
        ];
    }

    /**
     * Create a new Custom Payment invoice (either linked to a website customer or guest public link).
     */
    public function createInvoice(User $admin, array $data): CustomPayment
    {
        $amount = (int) ($data['amount'] ?? 0);
        if ($amount < 1000) {
            throw new \RuntimeException(__('Nominal tagihan minimal Rp 1.000.'));
        }

        $useUniqueCode = (bool) ($data['use_unique_code'] ?? true);
        $customerId = !empty($data['customer_id']) ? (int) $data['customer_id'] : null;
        $customer = null;

        if ($customerId !== null) {
            $customer = User::find($customerId);
            if (!$customer) {
                throw new \RuntimeException(__('Customer website yang dipilih tidak ditemukan.'));
            }
        }

        $expiryMinutes = isset($data['expiry_minutes']) && $data['expiry_minutes'] !== '' && $data['expiry_minutes'] !== null
            ? (int) $data['expiry_minutes']
            : null;
        $expiresAt = ($expiryMinutes !== null && $expiryMinutes > 0)
            ? now()->addMinutes($expiryMinutes)
            : null;

        $invoice = DB::transaction(function () use ($admin, $data, $amount, $useUniqueCode, $customer, $expiresAt) {
            $uniqueCode = $this->allocateUniqueCode($amount, $useUniqueCode);
            $totalPay = $amount + $uniqueCode;

            $invoiceRef = 'INV' . now()->format('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
            while (CustomPayment::where('invoice_ref', $invoiceRef)->exists()) {
                $invoiceRef = 'INV' . now()->format('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
            }

            $publicToken = Str::random(48);
            while (CustomPayment::where('public_token', $publicToken)->exists()) {
                $publicToken = Str::random(48);
            }

            $recipientName = trim((string) ($data['recipient_name'] ?? ''));
            if ($recipientName === '' && $customer) {
                $recipientName = (string) ($customer->display_name ?: ($customer->full_name ?: $customer->username));
            }

            $invoice = CustomPayment::create([
                'invoice_ref' => $invoiceRef,
                'public_token' => $publicToken,
                'created_by' => $admin->id,
                'customer_id' => $customer?->id,
                'recipient_name' => $recipientName !== '' ? Str::limit($recipientName, 120, '') : null,
                'recipient_contact' => trim((string) ($data['recipient_contact'] ?? '')) ?: null,
                'title' => Str::limit(trim((string) $data['title']), 160, ''),
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'admin_notes' => trim((string) ($data['admin_notes'] ?? '')) ?: null,
                'amount' => $amount,
                'unique_code' => $uniqueCode,
                'total_pay' => $totalPay,
                'use_unique_code' => $useUniqueCode,
                'status' => CustomPayment::STATUS_PENDING,
                'payment_method' => 'qris',
                'expires_at' => $expiresAt,
            ]);

            $this->writeAuditLog(
                'custom_payment_created',
                $admin->id,
                $invoice->id,
                "ref={$invoice->invoice_ref}; total={$invoice->total_pay}; customer_id=" . ($customer?->id ?? 'guest')
            );

            return $invoice;
        });

        $invoice->load(['customer', 'creator']);
        $this->invalidateNavBadges($customer);

        // Notify linked website customer via Web Notification + Telegram QRIS (non-blocking)
        $notifyCustomer = array_key_exists('notify_customer', $data) ? (bool) $data['notify_customer'] : true;
        if ($customer && $notifyCustomer) {
            try {
                $customer->notify(new CustomPaymentNotification('created', $invoice));
            } catch (\Throwable $e) {
                Log::warning("[CustomPayment] Web notification failed for {$invoice->invoice_ref}: " . $e->getMessage());
            }

            try {
                $qris = $this->buildQrisData($invoice);
                TelegramService::notifyCustomerCustomPaymentCreated($invoice, $qris['dynamic_payload']);
            } catch (\Throwable $e) {
                Log::warning("[CustomPayment] Telegram QRIS notification failed for {$invoice->invoice_ref}: " . $e->getMessage());
            }
        }

        return $invoice;
    }

    /**
     * Confirm payment atomically (called by Android Webhook Listener or Admin manual confirm).
     * Idempotent under row-level locking to avoid race conditions and duplicate notifications.
     */
    public function confirmPayment(
        int $invoiceId,
        ?int $adminId,
        string $verifiedSource,
        ?string $rawNote = null,
        bool $allowExpiredOverride = false
    ): CustomPayment {
        $result = DB::transaction(function () use ($invoiceId, $adminId, $verifiedSource, $rawNote, $allowExpiredOverride) {
            $invoice = CustomPayment::whereKey($invoiceId)->lockForUpdate()->first();
            if (!$invoice) {
                throw new \RuntimeException(__('Tagihan tidak ditemukan.'));
            }

            if ($invoice->isPaid()) {
                return ['invoice' => $invoice, 'transitioned' => false];
            }

            if ($invoice->isCancelled()) {
                throw new \RuntimeException(__('Tagihan sudah dibatalkan sehingga tidak dapat dikonfirmasi.'));
            }

            $isOverdue = $invoice->isExpired() || ($invoice->expires_at !== null && $invoice->expires_at->isPast());
            if ($isOverdue && !$allowExpiredOverride) {
                if ($invoice->isPending()) {
                    $invoice->update(['status' => CustomPayment::STATUS_EXPIRED]);
                }
                throw new \RuntimeException(__('Tagihan sudah kedaluwarsa.'));
            }

            $invoice->update([
                'status' => CustomPayment::STATUS_PAID,
                'verified_source' => Str::limit($verifiedSource, 120, ''),
                'verified_by' => $adminId,
                'listener_payload' => $rawNote !== null ? Str::limit($rawNote, 1000, '') : $invoice->listener_payload,
                'paid_at' => now(),
            ]);

            $this->writeAuditLog(
                $adminId ? 'custom_payment_manual_confirmed' : 'custom_payment_auto_confirmed',
                $adminId,
                $invoice->id,
                "ref={$invoice->invoice_ref}; total={$invoice->total_pay}; source={$verifiedSource}"
            );

            return ['invoice' => $invoice->fresh(['customer', 'creator', 'verifier']), 'transitioned' => true];
        });

        /** @var CustomPayment $invoice */
        $invoice = $result['invoice'];
        if (!$result['transitioned']) {
            return $invoice;
        }

        $this->invalidateNavBadges($invoice->customer);

        // 1. Notify linked website customer (Web + Telegram)
        if ($invoice->customer) {
            try {
                $invoice->customer->notify(new CustomPaymentNotification('paid_customer', $invoice));
            } catch (\Throwable $e) {
                Log::warning("[CustomPayment] Customer paid web notif failed: " . $e->getMessage());
            }
        }

        // 2. Notify Admins (Web Notification on auto-confirm, plus Telegram alert)
        $isAutoListener = str_starts_with((string) $invoice->verified_source, 'ANDROID_LISTENER:');
        if ($isAutoListener) {
            try {
                $admins = User::where('role', 'admin')->get();
                foreach ($admins as $adm) {
                    $adm->notify(new CustomPaymentNotification('paid_admin', $invoice));
                }
            } catch (\Throwable $e) {
                Log::warning("[CustomPayment] Admin paid web notif failed: " . $e->getMessage());
            }
        }

        try {
            TelegramService::notifyCustomPaymentPaid($invoice);
        } catch (\Throwable $e) {
            Log::warning("[CustomPayment] Telegram paid notif failed: " . $e->getMessage());
        }

        return $invoice;
    }

    /**
     * Cancel a pending invoice.
     */
    public function cancelInvoice(CustomPayment $invoice, User $admin, ?string $reason = null): CustomPayment
    {
        $updated = DB::transaction(function () use ($invoice, $admin, $reason) {
            $locked = CustomPayment::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($locked->isPaid()) {
                throw new \RuntimeException(__('Tagihan yang sudah lunas tidak dapat dibatalkan.'));
            }
            if ($locked->isCancelled()) {
                return $locked;
            }

            $adminNotes = trim((string) ($locked->admin_notes ?? ''));
            if ($reason !== null && trim($reason) !== '') {
                $adminNotes = trim($adminNotes . "\n[Dibatalkan] " . trim($reason));
            }

            $locked->update([
                'status' => CustomPayment::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'admin_notes' => $adminNotes !== '' ? $adminNotes : null,
            ]);

            $this->writeAuditLog(
                'custom_payment_cancelled',
                $admin->id,
                $locked->id,
                "ref={$locked->invoice_ref}; reason=" . ($reason ?: '-')
            );

            return $locked->fresh(['customer', 'creator']);
        });

        $this->invalidateNavBadges($updated->customer);

        if ($updated->customer) {
            try {
                $updated->customer->notify(new CustomPaymentNotification('cancelled', $updated));
            } catch (\Throwable $e) {
                Log::warning("[CustomPayment] Customer cancel web notif failed: " . $e->getMessage());
            }
        }

        return $updated;
    }

    /**
     * Extend / reactivate a pending or expired invoice while preserving its public link.
     * Reallocates unique code automatically if the previous total_pay is now busy.
     *
     * @return array{invoice: CustomPayment, amount_changed: bool}
     */
    public function extendInvoice(CustomPayment $invoice, User $admin, ?int $expiryMinutes = 1440): array
    {
        $result = DB::transaction(function () use ($invoice, $admin, $expiryMinutes) {
            $locked = CustomPayment::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($locked->isPaid()) {
                throw new \RuntimeException(__('Tagihan yang sudah lunas tidak perlu diperpanjang.'));
            }
            if ($locked->isCancelled()) {
                throw new \RuntimeException(__('Tagihan yang sudah dibatalkan tidak dapat diperpanjang. Buat tagihan baru.'));
            }

            $oldTotal = (int) $locked->total_pay;
            $busy = $this->getBusyPendingAmounts($locked->id);
            $newUniqueCode = (int) $locked->unique_code;
            $newTotal = (int) $locked->total_pay;
            $amountChanged = false;

            if (isset($busy[$newTotal])) {
                $newUniqueCode = $this->allocateUniqueCode((int) $locked->amount, (bool) $locked->use_unique_code, $locked->id);
                $newTotal = (int) $locked->amount + $newUniqueCode;
                $amountChanged = ($newTotal !== $oldTotal);
            }

            $expiresAt = ($expiryMinutes !== null && $expiryMinutes > 0)
                ? now()->addMinutes($expiryMinutes)
                : null;

            $locked->update([
                'status' => CustomPayment::STATUS_PENDING,
                'unique_code' => $newUniqueCode,
                'total_pay' => $newTotal,
                'expires_at' => $expiresAt,
            ]);

            $this->writeAuditLog(
                'custom_payment_extended',
                $admin->id,
                $locked->id,
                "ref={$locked->invoice_ref}; old_total={$oldTotal}; new_total={$newTotal}; expires_at=" . ($expiresAt?->toDateTimeString() ?? 'unlimited')
            );

            return [
                'invoice' => $locked->fresh(['customer', 'creator']),
                'amount_changed' => $amountChanged,
            ];
        });

        $this->invalidateNavBadges($result['invoice']->customer);

        return $result;
    }

    protected function writeAuditLog(string $action, ?int $actorId, int $entityId, string $detail): void
    {
        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        try {
            DB::table('audit_logs')->insert([
                'action' => $action,
                'actor_id' => $actorId,
                'entity_type' => 'custom_payment',
                'entity_id' => $entityId,
                'detail' => Str::limit($detail, 500, ''),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning("[CustomPayment] Failed to insert audit log: " . $e->getMessage());
        }
    }

    protected function invalidateNavBadges(?User $customer = null): void
    {
        try {
            if ($customer) {
                Cache::forget('nav:badges:u:' . $customer->id . ':r:' . $customer->role);
            }
            $adminIds = User::where('role', 'admin')->pluck('id');
            foreach ($adminIds as $aid) {
                Cache::forget('nav:badges:u:' . $aid . ':r:admin');
            }
        } catch (\Throwable $e) {
            // Non-critical cache invalidation
        }
    }
}
