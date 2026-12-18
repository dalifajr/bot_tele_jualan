<?php

namespace App\Http\View\Composers;

use App\Models\BotSetting;
use App\Models\ChatMessage;
use App\Models\ComplaintCase;
use App\Models\CustomPayment;
use App\Models\LoginLog;
use App\Models\Order;
use App\Models\TelegramLoginToken;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NavigationBadgeComposer
{
    public function compose(View $view): void
    {
        $globalSettings = Cache::remember('nav:global_settings', 10, function () {
            $settings = BotSetting::whereIn('key', ['maintenance_mode', 'tool_2fa_access_mode'])
                ->pluck('value', 'key');

            return [
                'maintenance_mode' => ($settings['maintenance_mode'] ?? '0') === '1',
                'tool_2fa_access_mode' => $settings['tool_2fa_access_mode'] ?? 'all',
            ];
        });

        $data = [
            'globalMaintenanceActive' => (bool) $globalSettings['maintenance_mode'],
            'unreadChatsCount' => 0,
            'adminComplaintsCount' => 0,
            'sellerComplaintsCount' => 0,
            'customerComplaintsCount' => 0,
            'adminOrdersCount' => 0,
            'sellerOrdersCount' => 0,
            'pendingPayoutsCount' => 0,
            'pendingLoginsCount' => 0,
            'customerLoginBadgeCount' => 0,
            'customerPendingBillsCount' => 0,
            'adminPendingCustomPaymentsCount' => 0,
            'canAccess2fa' => false,
        ];

        $auth = Auth::user();
        if ($auth) {
            $userBadges = self::computeUserBadges($auth, false, 15);
            $data = array_merge($data, $userBadges);
            $tool2faAccessMode = $globalSettings['tool_2fa_access_mode'];
            $data['canAccess2fa'] = $auth->role === 'admin'
                || $tool2faAccessMode === 'all'
                || (is_array($auth->allowed_tools) && in_array('2fa_generator', $auth->allowed_tools, true));
        }

        $view->with($data);
    }

    /**
     * Compute sidebar/bottom-nav badge counts for a given authenticated user.
     * When $fresh is true (used by real-time live pulse), bypasses stale cache and refreshes it.
     */
    public static function computeUserBadges(\App\Models\User $auth, bool $fresh = false, int $ttlSeconds = 15): array
    {
        $cacheKey = 'nav:badges:u:' . $auth->id . ':r:' . $auth->role;

        $compute = static function () use ($auth): array {
            $badges = [
                'unreadChatsCount' => ChatMessage::where('receiver_id', $auth->id)
                    ->where('is_read', false)
                    ->count(),
                'adminComplaintsCount' => 0,
                'sellerComplaintsCount' => 0,
                'customerComplaintsCount' => 0,
                'adminOrdersCount' => 0,
                'sellerOrdersCount' => 0,
                'pendingPayoutsCount' => 0,
                'pendingLoginsCount' => 0,
                'customerLoginBadgeCount' => 0,
                'customerPendingBillsCount' => 0,
                'adminPendingCustomPaymentsCount' => 0,
            ];

            if (Schema::hasTable('custom_payments')) {
                $badges['customerPendingBillsCount'] = CustomPayment::where('customer_id', $auth->id)
                    ->where('status', CustomPayment::STATUS_PENDING)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->count();
            }

            if ($auth->role === 'admin') {
                $badges['adminComplaintsCount'] = ComplaintCase::whereIn('status', ['new', 'review', 'refund_requested'])->count();
                $badges['adminOrdersCount'] = Order::whereIn('status', ['pending_payment', 'paid'])->count();
                $badges['pendingPayoutsCount'] = WithdrawalRequest::where('status', 'pending')->count();
                $badges['pendingLoginsCount'] = TelegramLoginToken::where('status', 'pending')->count();
                if (Schema::hasTable('custom_payments')) {
                    $badges['adminPendingCustomPaymentsCount'] = CustomPayment::where('status', CustomPayment::STATUS_PENDING)
                        ->where(function ($q) {
                            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })
                        ->count();
                }
            } elseif ($auth->role === 'seller') {
                $badges['sellerComplaintsCount'] = ComplaintCase::whereIn('status', ['new', 'review', 'refund_requested'])
                    ->where(function ($q) use ($auth) {
                        $q->where('seller_id', $auth->id)
                            ->orWhere(function ($legacy) use ($auth) {
                                $legacy->whereNull('seller_id')
                                    ->whereHas('order.stockUnits', function ($sq) use ($auth) {
                                        $sq->where('seller_id', $auth->id);
                                    });
                            });
                    })->count();
                $badges['sellerOrdersCount'] = Order::whereIn('status', ['pending_payment', 'paid'])
                    ->whereHas('items.product', function ($q) use ($auth) {
                        $q->where('creator_id', $auth->id);
                    })->count();
            } else {
                $badges['customerComplaintsCount'] = ComplaintCase::where('customer_id', $auth->id)
                    ->whereIn('status', ['review', 'refund_requested'])
                    ->count();

                $customerPendingLogins = 0;
                if ($auth->telegram_id) {
                    $customerPendingLogins = TelegramLoginToken::where('telegram_id', $auth->telegram_id)
                        ->where('status', 'pending')
                        ->count();
                }

                $userIps = LoginLog::where(function ($q) use ($auth) {
                    $q->where('user_id', $auth->id);
                    if (!empty($auth->username)) {
                        $q->orWhere('username_or_email', $auth->username);
                    }
                    if (!empty($auth->email)) {
                        $q->orWhere('username_or_email', $auth->email);
                    }
                })->distinct()->pluck('ip_address');

                $blockedUserIpsCount = 0;
                foreach ($userIps as $ip) {
                    if (Cache::has('blocked_ip:' . $ip) || Cache::has('blocked_user_ip:' . $auth->id . ':' . $ip)) {
                        $blockedUserIpsCount++;
                    }
                }

                $badges['customerLoginBadgeCount'] = $customerPendingLogins + $blockedUserIpsCount;
            }

            return $badges;
        };

        if ($fresh || $ttlSeconds <= 0) {
            $result = $compute();
            Cache::put($cacheKey, $result, max(5, $ttlSeconds));
            return $result;
        }

        return Cache::remember($cacheKey, $ttlSeconds, $compute);
    }

    /**
     * Invalidate cached sidebar badges for relevant complaint actors (customer, seller, admins).
     */
    public static function clearComplaintBadges(?int $customerId = null, ?int $sellerId = null): void
    {
        if ($customerId) {
            foreach (['user', 'seller', 'admin'] as $role) {
                Cache::forget('nav:badges:u:' . $customerId . ':r:' . $role);
            }
        }
        if ($sellerId) {
            foreach (['seller', 'admin'] as $role) {
                Cache::forget('nav:badges:u:' . $sellerId . ':r:' . $role);
            }
        }
        \App\Models\User::where('role', 'admin')->pluck('id')->each(function ($adminId) {
            Cache::forget('nav:badges:u:' . $adminId . ':r:admin');
        });
    }
}
