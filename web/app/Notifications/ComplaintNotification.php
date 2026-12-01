<?php

namespace App\Notifications;

use App\Models\ComplaintCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintNotification extends Notification
{
    use Queueable;

    protected $complaint;
    protected $type;
    protected $message;

    /**
     * Create a new notification instance.
     * $type can be 'new', 'reopen', 'refund_requested', or 'status_update'
     */
    public function __construct(ComplaintCase $complaint, $type = 'new', $message = '')
    {
        $this->complaint = $complaint;
        $this->type = $type;
        $this->message = $message;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $role = $notifiable->role ?? 'user';
        $isCustomerSelf = (int) ($notifiable->id ?? 0) === (int) $this->complaint->customer_id;

        if ($this->type === 'refund_requested') {
            $title = 'Permintaan Refund Komplain';
            $icon = 'fas fa-hand-holding-usd text-warning';
            $url = $role === 'admin'
                ? route('admin.complaints.show', $this->complaint->id)
                : ($role === 'seller' && !$isCustomerSelf
                    ? route('seller.complaints.show', $this->complaint->id)
                    : route('customer.complaints.show', $this->complaint->id));
            $message = $this->message !== ''
                ? $this->message
                : "Seller mengajukan permintaan refund untuk komplain {$this->complaint->complaint_ref} (pesanan {$this->complaint->order_ref_snapshot})";
        } elseif ($this->type === 'new' || $this->type === 'reopen') {
            $title = $this->type === 'reopen' ? 'Komplain Dibuka Kembali' : 'Komplain Baru';
            $icon = 'fas fa-exclamation-circle text-danger';

            if ($role === 'admin') {
                $url = route('admin.complaints.show', $this->complaint->id);
            } elseif ($role === 'seller' && !$isCustomerSelf) {
                $url = route('seller.complaints.show', $this->complaint->id);
            } else {
                $url = route('customer.complaints.show', $this->complaint->id);
            }

            $message = $this->message !== ''
                ? $this->message
                : ($this->type === 'reopen'
                    ? "Pelanggan membuka kembali komplain {$this->complaint->complaint_ref}"
                    : "Pelanggan mengajukan komplain pada pesanan {$this->complaint->order_ref_snapshot}");
        } else {
            $title = 'Update Komplain';
            $icon = 'fas fa-info-circle text-info';
            $url = route('customer.complaints.show', $this->complaint->id);
            $message = $this->message !== ''
                ? $this->message
                : "Status komplain {$this->complaint->complaint_ref} diperbarui menjadi: {$this->complaint->status}";
        }

        return [
            'type' => 'complaint_' . $this->type,
            'title' => $title,
            'message' => $message,
            'icon' => $icon,
            'url' => $url,
            'complaint_id' => $this->complaint->id,
        ];
    }
}
