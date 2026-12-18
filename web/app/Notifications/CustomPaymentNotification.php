<?php

namespace App\Notifications;

use App\Models\CustomPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomPaymentNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $event, // 'created' | 'paid_customer' | 'paid_admin' | 'cancelled'
        public CustomPayment $invoice
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $totalFmt = number_format((int) $this->invoice->total_pay, 0, ',', '.');
        $ref = (string) $this->invoice->invoice_ref;
        $title = (string) $this->invoice->title;
        $publicUrl = route('custom-payments.public.show', $this->invoice->public_token);

        return match ($this->event) {
            'created' => [
                'type' => 'custom_payment_created',
                'invoice_ref' => $ref,
                'custom_payment_id' => $this->invoice->id,
                'title' => __('Tagihan Baru: :title', ['title' => $title]),
                'message' => __('Anda menerima tagihan :ref sebesar Rp :amount. Klik untuk melihat QRIS & menyelesaikan pembayaran.', [
                    'ref' => $ref,
                    'amount' => $totalFmt,
                ]),
                'url' => $publicUrl,
                'icon' => 'fas fa-file-invoice-dollar text-primary',
            ],
            'paid_customer' => [
                'type' => 'custom_payment_paid',
                'invoice_ref' => $ref,
                'custom_payment_id' => $this->invoice->id,
                'title' => __('Tagihan :ref Lunas!', ['ref' => $ref]),
                'message' => __('Pembayaran untuk ":title" sebesar Rp :amount telah terverifikasi. Klik untuk melihat struk lunas.', [
                    'title' => $title,
                    'amount' => $totalFmt,
                ]),
                'url' => $publicUrl,
                'icon' => 'fas fa-check-circle text-success',
            ],
            'paid_admin' => [
                'type' => 'custom_payment_paid_admin',
                'invoice_ref' => $ref,
                'custom_payment_id' => $this->invoice->id,
                'title' => __('Custom Payment Lunas: Rp :amount', ['amount' => $totalFmt]),
                'message' => __('Tagihan :ref (":title" • :recipient) telah terverifikasi lunas via :source.', [
                    'ref' => $ref,
                    'title' => $title,
                    'recipient' => $this->invoice->display_recipient,
                    'source' => $this->invoice->verified_source_label,
                ]),
                'url' => route('admin.custom-payments.index', ['q' => $ref]),
                'icon' => 'fas fa-money-check-dollar text-success',
            ],
            default => [
                'type' => 'custom_payment_cancelled',
                'invoice_ref' => $ref,
                'custom_payment_id' => $this->invoice->id,
                'title' => __('Tagihan :ref Dibatalkan', ['ref' => $ref]),
                'message' => __('Tagihan ":title" sebesar Rp :amount telah dibatalkan oleh Admin.', [
                    'title' => $title,
                    'amount' => $totalFmt,
                ]),
                'url' => route('custom-payments.customer.index'),
                'icon' => 'fas fa-times-circle text-danger',
            ],
        };
    }
}
