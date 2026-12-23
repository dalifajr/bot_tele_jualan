<?php

namespace App\Notifications;

use App\Models\VpnAccount;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VpnServerMovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public VpnAccount $account,
        public ?string $sourceServerName,
        public string $targetServerName,
        public ?string $reason = null,
        public bool $isMassMigration = false
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $proto = strtoupper((string) $this->account->protocol);
        $user = (string) $this->account->username;
        $newDomain = (string) ($this->account->display_domain ?: '-');
        $from = trim((string) ($this->sourceServerName ?? '')) ?: __('Server Lama');
        $reasonText = trim((string) ($this->reason ?? ''));

        $msg = __('Akun :proto (:user) telah dipindahkan dari :from ke server :to (domain baru: :domain). Karena konfigurasi VPN Anda berubah, silakan salin ulang config terbaru atau refresh Link Subscription di menu Akun VPN Saya.', [
            'proto' => $proto,
            'user' => $user,
            'from' => $from,
            'to' => $this->targetServerName,
            'domain' => $newDomain,
        ]);

        if ($reasonText !== '') {
            $msg .= ' ' . __('Catatan: :reason', ['reason' => $reasonText]);
        }

        return [
            'type' => 'vpn_server_moved',
            'vpn_account_id' => $this->account->id,
            'is_mass_migration' => $this->isMassMigration,
            'source_server' => $from,
            'target_server' => $this->targetServerName,
            'new_domain' => $newDomain,
            'title' => __('Server Akun VPN :user Dipindahkan', ['user' => $user]),
            'message' => $msg,
            'url' => route('vpn.my-accounts'),
            'icon' => 'fas fa-right-left text-primary',
        ];
    }
}
