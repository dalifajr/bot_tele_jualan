<?php

namespace App\Http\Controllers;

use App\Http\View\Composers\NavigationBadgeComposer;
use App\Services\BroadcastReadAnalyticsService;
use App\Support\SystemTimezone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(
        protected BroadcastReadAnalyticsService $broadcastAnalytics
    ) {
    }

    /**
     * Lightweight real-time pulse for unread notifications + sidebar/bottom-nav badge counts.
     * Avoids long-lived SSE connections so PHP-FPM workers remain free.
     */
    public function livePulse(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $unreadCount = (int) $user->unreadNotifications()->count();
        $topUnread = $user->unreadNotifications()
            ->select(['id', 'type', 'data', 'read_at', 'created_at'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $formatted = $topUnread
            ->map(static fn ($notification) => self::formatForHub($notification, $user))
            ->values()
            ->all();

        $badges = NavigationBadgeComposer::computeUserBadges($user, true, 15);

        return response()->json([
            'unread_count' => $unreadCount,
            'latest_id' => (string) ($topUnread->first()?->id ?? ''),
            'notifications' => $formatted,
            'badges' => $badges,
            'server_time' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Format a Laravel DatabaseNotification consistently with partials/m3-notif-card.blade.php.
     */
    public static function formatForHub($notification, $user): array
    {
        $data = is_array($notification->data ?? null) ? $notification->data : [];
        $url = self::resolveUrl($notification, $user);
        $rawIcon = trim((string) ($data['icon'] ?? 'fas fa-bell'));
        $notifType = strtolower((string) ($data['type'] ?? ''));
        $titleRaw = (string) ($data['title'] ?? 'Notifikasi');
        $messageRaw = (string) ($data['message'] ?? '');

        $toneHaystack = strtolower($rawIcon . ' ' . $notifType . ' ' . $titleRaw);
        if (preg_match('/danger|error|fail|gagal|ban|revok|tamper|blokir|tolak|reject/', $toneHaystack)) {
            $tone = 'is-error';
        } elseif (preg_match('/warning|suspend|expir|kadaluarsa|pause|lock|kunci|alert|perhatian/', $toneHaystack)) {
            $tone = 'is-warning';
        } elseif (preg_match('/success|check|dibuka|unsuspend|aktif|lunas|paid|selesai|disetujui|approv|terkirim|deliver/', $toneHaystack)) {
            $tone = 'is-success';
        } else {
            $tone = 'is-primary';
        }

        $cleanIcon = preg_replace('/\btext-(primary|secondary|success|danger|warning|info|dark|light|body|muted|white)(-\w+)?\b/', '', $rawIcon);
        $cleanIcon = trim(preg_replace('/\s+/', ' ', (string) $cleanIcon));
        if ($cleanIcon === '') {
            $cleanIcon = 'fas fa-bell';
        } elseif (!preg_match('/\b(fas|far|fab|fal|fad|fa-solid|fa-regular|fa-brands)\b/', $cleanIcon) && str_contains($cleanIcon, 'fa-')) {
            $cleanIcon = 'fas ' . $cleanIcon;
        }

        $localTime = SystemTimezone::toSystem($notification->created_at);
        $contactId = null;
        if (!empty($data['sender_id'])) {
            $contactId = (int) $data['sender_id'];
        } elseif (!empty($data['contact_id'])) {
            $contactId = (int) $data['contact_id'];
        } elseif (preg_match('/[?&]contact_id=(\d+)/', $url, $m)) {
            $contactId = (int) $m[1];
        }

        return [
            'id' => (string) $notification->id,
            'type' => $notifType,
            'tone' => $tone,
            'icon' => $cleanIcon,
            'title' => __($titleRaw),
            'message' => $messageRaw !== '' ? __($messageRaw) : '',
            'url' => $url,
            'time_human' => $localTime ? $localTime->diffForHumans() : '',
            'time_full' => $localTime ? ($localTime->format('d M Y, H:i') . ' ' . SystemTimezone::abbr()) : '',
            'ip_address' => !empty($data['ip_address']) ? (string) $data['ip_address'] : null,
            'contact_id' => $contactId,
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }

    public function index()
    {
        $user = Auth::user();
        $notifications = $user->notifications()->paginate(20);

        foreach ($notifications as $notification) {
            $this->recordBroadcastNotificationRead($notification, $user);
        }

        return view('notifications.index', compact('notifications'));
    }

    public function markAllRead()
    {
        $user = Auth::user();
        $unread = $user->unreadNotifications;
        foreach ($unread as $notification) {
            $this->recordBroadcastNotificationRead($notification, $user);
        }
        $unread->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markRead($id)
    {
        $user = Auth::user();
        $notification = $user->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
            $this->recordBroadcastNotificationRead($notification, $user);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Resolve notification target URL safely for the current authenticated user's role.
     * Ensures legacy complaint notifications saved with `/seller/complaints/{id}`
     * still route admins directly to `admin.complaints.show`.
     */
    public static function resolveUrl($notification, $user): string
    {
        $data = is_array($notification->data ?? null) ? $notification->data : [];
        $url = (string) ($data['url'] ?? '#');

        if (!$user) {
            return $url;
        }

        $role = $user->role ?? 'user';
        $complaintId = !empty($data['complaint_id']) ? (int) $data['complaint_id'] : null;

        if (!$complaintId && preg_match('#/(?:seller|admin|customer)/complaints/(\d+)#', $url, $m)) {
            $complaintId = (int) $m[1];
        }

        if ($complaintId && $role === 'admin' && str_contains($url, '/seller/complaints/')) {
            return route('admin.complaints.show', $complaintId);
        }

        return $url !== '' ? $url : '#';
    }

    protected function recordBroadcastNotificationRead($notification, $user): void
    {
        $data = is_array($notification->data ?? null) ? $notification->data : [];
        if (($data['type'] ?? '') !== 'broadcast_announcement') {
            return;
        }

        $jobId = (int) ($data['broadcast_job_id'] ?? 0);
        if ($jobId <= 0) {
            return;
        }

        try {
            $this->broadcastAnalytics->recordRead(
                $jobId,
                (int) $user->id,
                $user->telegram_id ? (string) $user->telegram_id : null,
                'web_notif'
            );
        } catch (\Throwable $e) {
            // Never disrupt user notification UX if analytics write fails
        }
    }
}
