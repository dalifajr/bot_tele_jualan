<?php

namespace App\Http\Controllers;

use App\Models\VpnAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VpnSubscriptionController extends Controller
{
    /**
     * Public Dynamic Subscription endpoint for v2rayNG, Nekobox, Clash, Sing-box, Streisand, Shadowrocket.
     *
     * Returns base64-encoded newline-separated proxy links along with standard
     * Subscription-Userinfo & Profile-Title headers so client apps auto-update
     * whenever the underlying server or domain migrates.
     */
    public function show(Request $request, string $token): Response
    {
        $account = VpnAccount::with('vpnServer')
            ->where('subscription_token', $token)
            ->first();

        if (!$account || $account->protocol === 'ssh') {
            abort(404);
        }

        $isExpired = $account->expired_at && $account->expired_at->isPast();
        if ($account->status !== 'active' || $isExpired) {
            return response('VPN account is inactive or expired.', 403, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $links = $this->extractLinks($account);
        $rawBody = implode("\n", $links);
        $encoded = base64_encode($rawBody);

        $upload = max(0, (int) ($account->uplink_bytes ?? 0));
        $download = max(0, (int) ($account->downlink_bytes ?? 0));
        $total = ((int) ($account->quota_gb ?? 0)) > 0
            ? (int) $account->quota_gb * 1073741824
            : 0;
        $expire = $account->expired_at ? $account->expired_at->timestamp : 0;

        $serverLabel = $account->vpnServer?->name ?: config('app.name', 'VPN');
        $profileTitle = 'base64:' . base64_encode($serverLabel . ' - ' . $account->username);

        return response($encoded, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Profile-Title' => $profileTitle,
            'Profile-Update-Interval' => '1',
            'Subscription-Userinfo' => sprintf(
                'upload=%d; download=%d; total=%d; expire=%d',
                $upload,
                $download,
                $total,
                $expire
            ),
            'Content-Disposition' => 'inline; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $account->username) . '.txt"',
        ]);
    }

    /**
     * Collect all valid Xray URI links from config_payload or fallback to config_link regex.
     *
     * @return array<int, string>
     */
    private function extractLinks(VpnAccount $account): array
    {
        $links = [];

        $payloadLinks = $account->config_payload['links'] ?? null;
        if (is_array($payloadLinks)) {
            foreach ($payloadLinks as $val) {
                if (is_string($val)) {
                    $trimmed = trim($val);
                    if ($trimmed !== '' && preg_match('/^(vmess|vless|trojan|ss):\/\//i', $trimmed)) {
                        $links[] = $trimmed;
                    }
                }
            }
        }

        if (empty($links) && is_string($account->config_link) && $account->config_link !== '') {
            if (preg_match_all('/\b(?:vmess|vless|trojan|ss):\/\/[^\s"\'<>]+/i', $account->config_link, $matches)) {
                foreach ($matches[0] as $uri) {
                    $trimmed = trim($uri);
                    if ($trimmed !== '') {
                        $links[] = $trimmed;
                    }
                }
            }
        }

        return array_values(array_unique($links));
    }
}
