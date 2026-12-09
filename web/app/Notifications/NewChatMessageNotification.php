<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NewChatMessageNotification extends Notification {
    use Queueable;
    public $messageText;
    public $senderName;
    public $senderId;
    public $productName;

    public function __construct($messageText, $senderName, $senderId, $productName = null) {
        $this->messageText = $messageText;
        $this->senderName = $senderName;
        $this->senderId = $senderId;
        $this->productName = $productName;
    }
    public function via($notifiable) { return ['database']; }
    public function toArray($notifiable) {
        $msgText = trim((string) ($this->messageText ?? ''));
        if ($msgText === '') {
            $msgText = $this->productName
                ? ('Menyebutkan produk: ' . $this->productName)
                : 'Mengirimkan lampiran/media';
        } elseif ($this->productName) {
            $msgText = '[' . $this->productName . '] ' . $msgText;
        }
        return [
            'type' => 'pesan_baru',
            'title' => 'Pesan Baru',
            'message' => 'Dari ' . $this->senderName . ': ' . Str::limit($msgText, 60),
            'url' => url('/chat?contact_id=' . $this->senderId),
            'icon' => 'fas fa-envelope text-info'
        ];
    }
}