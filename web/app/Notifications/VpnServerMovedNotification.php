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
        public bool $isMassMigration = false,
        public bool $zeroConfig = false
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

        if ($this->zeroConfig) {
            $msg = __('Rute server akun :proto (:user) telah dialihkan dari :from ke :to secara otomatis. Anda TIDAK perlu mengganti konfigurasi VPN — domain tetap :domain, cukup reconnect bila koneksi sempat jeda.', [
                'proto' => $proto,
                'user' => $user,
                'from' => $from,
                'to' => $this->targetServerName,
                'domain' => $newDomain,
            ]);
            $title = __('Rute Server VPN :user Dialihkan (Zero-Config)', ['user' => $user]);
        } elseif (strtolower((string) $this->account->protocol) === 'ssh') {
            $msg = __('Akun SSH (:user) telah dipindahkan dari :from ke server :to (host/domain baru: :domain). Karena host SSH & konfigurasi SlowDNS (NS / Public Key) Anda berubah, silakan salin ulang konfigurasi terbaru di menu Akun VPN Saya agar koneksi dapat terhubung kembali.', [
                'user' => $user,
                'from' => $from,
                'to' => $this->targetServerName,
                'domain' => $newDomain,
            ]);
            $title = __('Server Akun SSH :user Dipindahkan (Perlu Update Config)', ['user' => $user]);
        } else {
            $msg = __('Akun :proto (:user) telah dipindahkan dari :from ke server :to (domain baru: :domain). Karena konfigurasi VPN Anda berubah, silakan salin ulang config terbaru atau refresh Link Subscription di menu Akun VPN Saya.', [
                'proto' => $proto,
                'user' => $user,
                'from' => $from,
                'to' => $this->targetServerName,
                'domain' => $newDomain,
            ]);
            $title = __('Server Akun VPN :user Dipindahkan', ['user' => $user]);
        }

        if ($reasonText !== '') {
            $msg .= ' ' . __('Catatan: :reason', ['reason' => $reasonText]);
        }

        return [
            'type' => 'vpn_server_moved',
            'vpn_account_id' => $this->account->id,
            'is_mass_migration' => $this->isMassMigration,
            'zero_config' => $this->zeroConfig,
            'source_server' => $from,
            'target_server' => $this->targetServerName,
            'new_domain' => $newDomain,
            'title' => $title,
            'message' => $msg,
            'url' => route('vpn.my-accounts'),
            'icon' => $this->zeroConfig ? 'fas fa-route text-success' : 'fas fa-right-left text-primary',
        ];
    }
}
