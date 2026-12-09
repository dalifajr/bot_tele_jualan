<?php

namespace App\Services;

use App\Models\BotSetting;
use App\Models\Product;
use App\Models\User;
use App\Models\WalletTopup;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WalletService
{
    public const SPEND_POLICY_CACHE_KEY = 'wallet_spend_policy_v1';

    /**
     * Load global wallet spending restriction rules from bot_settings.
     */
    public function getGlobalSpendPolicy(): array
    {
        return Cache::remember(self::SPEND_POLICY_CACHE_KEY, 60, function () {
            $defaults = [
                'source' => 'global',
                'mode' => 'all', // all | vpn_only | selected_products
                'allow_vpn' => true,
                'allow_vcc' => false,
                'product_ids' => [],
                'apply_reseller_api' => false,
                'custom_notice' => '',
            ];

            try {
                if (!Schema::hasTable('bot_settings')) {
                    return $defaults;
                }

                $rows = BotSetting::whereIn('key', [
                    'wallet_spend_rule_mode',
                    'wallet_spend_allow_vpn',
                    'wallet_spend_allow_vcc',
                    'wallet_spend_product_ids',
                    'wallet_spend_apply_reseller_api',
                    'wallet_spend_custom_notice',
                ])->pluck('value', 'key');

                $mode = (string) ($rows->get('wallet_spend_rule_mode') ?? 'all');
                if (!in_array($mode, ['all', 'vpn_only', 'selected_products'], true)) {
                    $mode = 'all';
                }

                $rawIds = json_decode((string) ($rows->get('wallet_spend_product_ids') ?? '[]'), true);
                $productIds = is_array($rawIds)
                    ? array_values(array_unique(array_filter(array_map('intval', $rawIds), fn ($id) => $id > 0)))
                    : [];

                return [
                    'source' => 'global',
                    'mode' => $mode,
                    'allow_vpn' => filter_var($rows->get('wallet_spend_allow_vpn', '1'), FILTER_VALIDATE_BOOLEAN),
                    'allow_vcc' => filter_var($rows->get('wallet_spend_allow_vcc', '0'), FILTER_VALIDATE_BOOLEAN),
                    'product_ids' => $productIds,
                    'apply_reseller_api' => filter_var($rows->get('wallet_spend_apply_reseller_api', '0'), FILTER_VALIDATE_BOOLEAN),
                    'custom_notice' => trim((string) ($rows->get('wallet_spend_custom_notice') ?? '')),
                ];
            } catch (\Throwable $e) {
                return $defaults;
            }
        });
    }

    /**
     * Load effective wallet spending policy for a user (per-user override takes precedence over global policy).
     */
    public function getSpendPolicy(?User $user = null): array
    {
        $global = $this->getGlobalSpendPolicy();

        if ($user && is_array($user->wallet_spend_rules) && !empty($user->wallet_spend_rules['mode'])) {
            $uRules = $user->wallet_spend_rules;
            $mode = (string) $uRules['mode'];
            if (in_array($mode, ['all', 'vpn_only', 'selected_products'], true)) {
                $productIds = array_values(array_unique(array_filter(
                    array_map('intval', is_array($uRules['product_ids'] ?? null) ? $uRules['product_ids'] : []),
                    fn ($id) => $id > 0
                )));

                return [
                    'source' => 'user',
                    'mode' => $mode,
                    'allow_vpn' => array_key_exists('allow_vpn', $uRules) ? (bool) $uRules['allow_vpn'] : true,
                    'allow_vcc' => array_key_exists('allow_vcc', $uRules) ? (bool) $uRules['allow_vcc'] : false,
                    'product_ids' => $productIds,
                    'apply_reseller_api' => array_key_exists('apply_reseller_api', $uRules)
                        ? (bool) $uRules['apply_reseller_api']
                        : (bool) ($global['apply_reseller_api'] ?? false),
                    'custom_notice' => trim((string) ($uRules['custom_notice'] ?? '')),
                ];
            }
        }

        return $global;
    }

    /**
     * Save or reset a per-user wallet spend policy override.
     */
    public function saveUserSpendPolicy(User $user, ?array $data): ?array
    {
        if ($data === null || ($data['mode'] ?? 'inherit') === 'inherit') {
            $user->wallet_spend_rules = null;
            $user->save();
            return null;
        }

        $mode = in_array(($data['mode'] ?? ''), ['all', 'vpn_only', 'selected_products'], true)
            ? (string) $data['mode']
            : 'all';

        $payload = [
            'mode' => $mode,
            'allow_vpn' => !empty($data['allow_vpn']),
            'allow_vcc' => !empty($data['allow_vcc']),
            'product_ids' => array_values(array_unique(array_filter(
                array_map('intval', is_array($data['product_ids'] ?? null) ? $data['product_ids'] : []),
                fn ($id) => $id > 0
            ))),
            'apply_reseller_api' => !empty($data['apply_reseller_api']),
            'custom_notice' => trim((string) ($data['custom_notice'] ?? '')),
        ];

        $user->wallet_spend_rules = $payload;
        $user->save();

        return $this->getSpendPolicy($user);
    }

    public function clearSpendPolicyCache(): void
    {
        Cache::forget(self::SPEND_POLICY_CACHE_KEY);
    }

    /**
     * Persist wallet spending rules to bot_settings and flush cache.
     */
    public function saveSpendPolicy(array $data): array
    {
        $mode = in_array(($data['mode'] ?? 'all'), ['all', 'vpn_only', 'selected_products'], true)
            ? (string) $data['mode']
            : 'all';

        $allowVpn = !empty($data['allow_vpn']);
        $allowVcc = !empty($data['allow_vcc']);
        $productIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($data['product_ids'] ?? null) ? $data['product_ids'] : []),
            fn ($id) => $id > 0
        )));
        $applyResellerApi = !empty($data['apply_reseller_api']);
        $customNotice = trim((string) ($data['custom_notice'] ?? ''));

        $pairs = [
            'wallet_spend_rule_mode' => $mode,
            'wallet_spend_allow_vpn' => $allowVpn ? '1' : '0',
            'wallet_spend_allow_vcc' => $allowVcc ? '1' : '0',
            'wallet_spend_product_ids' => json_encode($productIds),
            'wallet_spend_apply_reseller_api' => $applyResellerApi ? '1' : '0',
            'wallet_spend_custom_notice' => $customNotice,
        ];

        foreach ($pairs as $key => $value) {
            BotSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->clearSpendPolicyCache();

        return $this->getSpendPolicy();
    }

    /**
     * Check whether a single product can be purchased using customer wallet balance.
     */
    public function isProductEligibleForWallet(Product $product, ?array $policy = null, ?User $user = null): bool
    {
        $policy = $policy ?? $this->getSpendPolicy($user);
        $mode = $policy['mode'] ?? 'all';

        if ($mode === 'all') {
            return true;
        }

        if ($mode === 'vpn_only') {
            return (bool) $product->is_vpn;
        }

        if ($mode === 'selected_products') {
            if (!empty($policy['allow_vpn']) && $product->is_vpn) {
                return true;
            }
            if (!empty($policy['allow_vcc']) && $product->is_vcc) {
                return true;
            }

            return in_array((int) $product->id, $policy['product_ids'] ?? [], true);
        }

        return true;
    }

    /**
     * Check whether generic VPN self-service renewal (when product model is absent) is allowed by wallet policy.
     */
    public function isVpnCategoryEligibleForWallet(?array $policy = null, ?User $user = null): bool
    {
        $policy = $policy ?? $this->getSpendPolicy($user);
        $mode = $policy['mode'] ?? 'all';

        if ($mode === 'all' || $mode === 'vpn_only') {
            return true;
        }

        if ($mode === 'selected_products') {
            return !empty($policy['allow_vpn']);
        }

        return true;
    }

    /**
     * Human-readable summary of current wallet spending rules for UI notices.
     */
    public function describeSpendPolicy(?array $policy = null, ?User $user = null): array
    {
        $policy = $policy ?? $this->getSpendPolicy($user);
        $mode = $policy['mode'] ?? 'all';
        $source = $policy['source'] ?? 'global';

        if ($mode === 'all') {
            $banner = '';
            if ($source === 'user') {
                $banner = ($policy['custom_notice'] ?? '') !== ''
                    ? $policy['custom_notice']
                    : __('Akun Anda memiliki aturan khusus untuk menggunakan Saldo Dompet pada semua produk di katalog.');
            }

            return [
                'source' => $source,
                'restricted' => false,
                'mode' => 'all',
                'short_label' => __('Semua produk'),
                'banner_text' => $banner,
            ];
        }

        if ($mode === 'vpn_only') {
            $short = __('Khusus produk VPN');
            $banner = $policy['custom_notice'] !== ''
                ? $policy['custom_notice']
                : __('Saldo Dompet saat ini hanya dapat digunakan untuk pembelian dan perpanjangan produk VPN. Untuk produk lainnya, silakan gunakan pembayaran QRIS.');

            return [
                'source' => $source,
                'restricted' => true,
                'mode' => 'vpn_only',
                'short_label' => $short,
                'banner_text' => $banner,
            ];
        }

        $parts = [];
        if (!empty($policy['allow_vpn'])) {
            $parts[] = __('Produk VPN');
        }
        if (!empty($policy['allow_vcc'])) {
            $parts[] = __('Produk VCC');
        }
        $specificCount = count($policy['product_ids'] ?? []);
        if ($specificCount > 0) {
            $parts[] = __(':count produk pilihan', ['count' => $specificCount]);
        }

        $short = !empty($parts)
            ? __('Khusus: :list', ['list' => implode(', ', $parts)])
            : __('Belum ada produk yang diizinkan');

        $banner = $policy['custom_notice'] !== ''
            ? $policy['custom_notice']
            : (!empty($parts)
                ? __('Saldo Dompet saat ini hanya dapat digunakan untuk: :list. Untuk produk lainnya, silakan gunakan pembayaran QRIS.', ['list' => implode(', ', $parts)])
                : __('Pembayaran menggunakan Saldo Dompet sedang dibatasi oleh Admin. Silakan gunakan metode pembayaran QRIS.'));

        return [
            'source' => $source,
            'restricted' => true,
            'mode' => 'selected_products',
            'short_label' => $short,
            'banner_text' => $banner,
        ];
    }

    /**
     * Evaluate whether a list of products (single checkout or cart) can be paid with customer wallet balance.
     */
    public function evaluateProductsEligibility(iterable $products, ?array $policy = null, ?User $user = null): array
    {
        $policy = $policy ?? $this->getSpendPolicy($user);
        $desc = $this->describeSpendPolicy($policy, $user);

        if (!$desc['restricted']) {
            return [
                'eligible' => true,
                'source' => $desc['source'],
                'restricted' => false,
                'ineligible_products' => [],
                'reason' => '',
                'short_label' => $desc['short_label'],
                'banner_text' => $desc['banner_text'],
            ];
        }

        $ineligible = [];
        foreach ($products as $product) {
            if (!$product instanceof Product) {
                continue;
            }
            if (!$this->isProductEligibleForWallet($product, $policy, $user)) {
                $ineligible[] = $product->name;
            }
        }

        $ineligible = array_values(array_unique($ineligible));
        if (empty($ineligible)) {
            return [
                'eligible' => true,
                'source' => $desc['source'],
                'restricted' => true,
                'ineligible_products' => [],
                'reason' => '',
                'short_label' => $desc['short_label'],
                'banner_text' => $desc['banner_text'],
            ];
        }

        $sampleNames = implode(', ', array_slice($ineligible, 0, 3));
        if (count($ineligible) > 3) {
            $sampleNames .= ' (+' . (count($ineligible) - 3) . ' ' . __('lainnya') . ')';
        }

        $reason = $policy['mode'] === 'vpn_only'
            ? __('Dompet Saldo hanya dapat digunakan untuk membeli produk VPN. Produk tidak didukung saldo: :items. Silakan gunakan pembayaran QRIS.', ['items' => $sampleNames])
            : __('Dompet Saldo tidak dapat digunakan untuk produk berikut: :items (:rule). Silakan gunakan pembayaran QRIS.', [
                'items' => $sampleNames,
                'rule' => $desc['short_label'],
            ]);

        return [
            'eligible' => false,
            'source' => $desc['source'],
            'restricted' => true,
            'ineligible_products' => $ineligible,
            'reason' => $reason,
            'short_label' => $desc['short_label'],
            'banner_text' => $desc['banner_text'],
        ];
    }
    /**
     * Atomically credit a user's customer wallet balance.
     */
    public function credit(
        int $userId,
        int $amount,
        string $category,
        ?string $reference = null,
        ?string $description = null,
        array $meta = []
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Nominal kredit dompet harus lebih besar dari 0.');
        }

        return DB::transaction(function () use ($userId, $amount, $category, $reference, $description, $meta) {
            $user = User::where('id', $userId)->lockForUpdate()->firstOrFail();
            $before = (int) ($user->customer_wallet_balance ?? 0);
            $after = $before + $amount;

            $user->customer_wallet_balance = $after;
            $user->save();

            return WalletTransaction::create([
                'user_id' => $user->id,
                'type' => 'credit',
                'category' => $category,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference' => $reference,
                'description' => $description,
                'meta' => $meta ?: null,
            ]);
        });
    }

    /**
     * Atomically debit a user's customer wallet balance (throws if insufficient).
     */
    public function debit(
        int $userId,
        int $amount,
        string $category,
        ?string $reference = null,
        ?string $description = null,
        array $meta = []
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Nominal debit dompet harus lebih besar dari 0.');
        }

        return DB::transaction(function () use ($userId, $amount, $category, $reference, $description, $meta) {
            $user = User::where('id', $userId)->lockForUpdate()->firstOrFail();
            $before = (int) ($user->customer_wallet_balance ?? 0);

            if ($before < $amount) {
                throw new \RuntimeException(__('Saldo dompet Anda tidak mencukupi.'));
            }

            $after = $before - $amount;
            $user->customer_wallet_balance = $after;
            $user->save();

            return WalletTransaction::create([
                'user_id' => $user->id,
                'type' => 'debit',
                'category' => $category,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference' => $reference,
                'description' => $description,
                'meta' => $meta ?: null,
            ]);
        });
    }

    /**
     * Atomically confirm a wallet top-up and credit the user's balance exactly once.
     * When $allowManualOverride is true, admins can manually confirm expired/cancelled topups (never already-paid ones).
     */
    public function confirmTopup(
        int $topupId,
        ?int $actorId = null,
        ?string $verifiedSource = null,
        ?string $adminNote = null,
        bool $allowManualOverride = false
    ): WalletTopup {
        $topup = DB::transaction(function () use ($topupId, $actorId, $verifiedSource, $adminNote, $allowManualOverride) {
            $locked = WalletTopup::where('id', $topupId)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                throw new \RuntimeException(__('Permintaan top-up ini sudah dikonfirmasi sebelumnya.'));
            }

            if (!$allowManualOverride && $locked->status !== 'pending') {
                throw new \RuntimeException(__('Permintaan top-up yang sudah kedaluwarsa atau dibatalkan tidak dapat dikonfirmasi manual. Gunakan fitur Injeksi Saldo bila dana sudah diterima.'));
            }

            $source = $verifiedSource ?: ($actorId ? 'ADMIN_MANUAL' : 'AUTO_WEBHOOK');
            $previousStatus = $locked->status;

            $locked->status = 'paid';
            $locked->verified_source = substr($source, 0, 80);
            $locked->verified_by = $actorId;
            if ($adminNote !== null && trim($adminNote) !== '') {
                $locked->admin_note = substr(trim($adminNote), 0, 500);
            }
            $locked->paid_at = now();
            $locked->save();

            $desc = __('Top-up saldo dompet (:ref)', ['ref' => $locked->topup_ref]);
            if ($allowManualOverride && $previousStatus !== 'pending') {
                $desc .= ' [' . __('Konfirmasi Manual Admin') . ']';
            }

            $this->credit(
                (int) $locked->user_id,
                (int) $locked->amount,
                'topup',
                $locked->topup_ref,
                $desc,
                [
                    'topup_id' => $locked->id,
                    'actor_id' => $actorId,
                    'verified_source' => $source,
                    'previous_status' => $previousStatus,
                ]
            );

            return $locked->fresh('user');
        });

        // Notify user via Website Notification Hub & Telegram if linked
        try {
            $user = $topup->user;
            if ($user) {
                $user->notify(new \App\Notifications\WalletActivityNotification(
                    'topup_paid',
                    (int) $topup->amount,
                    (int) ($user->customer_wallet_balance ?? 0),
                    (string) $topup->topup_ref
                ));
                if (!empty($user->telegram_id)) {
                    $amountFmt = number_format((int) $topup->amount, 0, ',', '.');
                    $balanceFmt = number_format((int) ($user->customer_wallet_balance ?? 0), 0, ',', '.');
                    $baseDomain = TelegramService::resolveBaseDomain();
                    $walletUrl = "{$baseDomain}/wallet";
                    $walletBtn = str_starts_with($walletUrl, 'https://')
                        ? ['text' => '💼 Buka Dompet Saldo', 'web_app' => ['url' => $walletUrl]]
                        : ['text' => '💼 Buka Dompet Saldo', 'url' => $walletUrl];

                    TelegramService::sendMessage(
                        $user->telegram_id,
                        "✅ <b>Top-Up Dompet Saldo Berhasil!</b>\n\nReferensi: <code>{$topup->topup_ref}</code>\nNominal Masuk: <b>Rp {$amountFmt}</b>\nSaldo Dompet Sekarang: <b>Rp {$balanceFmt}</b>\n\nSaldo siap digunakan untuk checkout instan 1-klik.",
                        [
                            'inline_keyboard' => [[$walletBtn]],
                        ]
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to notify user on wallet topup confirmation: ' . $e->getMessage());
        }

        return $topup;
    }
}
