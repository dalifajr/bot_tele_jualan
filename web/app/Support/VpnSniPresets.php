<?php

namespace App\Support;

use App\Models\VpnSniPreset;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class VpnSniPresets
{
    public const DEFAULT_KEY = '3';
    public const CACHE_KEY_ACTIVE = 'vpn_sni_presets_active_v1';
    public const CACHE_KEY_ALL = 'vpn_sni_presets_all_v1';

    /**
     * Built-in canonical fallback presets (used if table is not yet migrated or empty).
     *
     * @return array<string, array{id: ?int, key: string, label: string, name: string, short_label: string, tag: string, type: string, host: ?string, description: ?string, is_active: bool, is_system: bool, sort_order: int}>
     */
    public static function defaults(): array
    {
        return [
            '3' => [
                'id' => null,
                'key' => '3',
                'name' => __('Tanpa Konfigurasi (Default SNI)'),
                'label' => __('Tanpa Konfigurasi (Default SNI)'),
                'short_label' => __('Default SNI'),
                'tag' => '',
                'type' => 'default',
                'host' => null,
                'description' => __('Menggunakan domain server asli tanpa bug host custom.'),
                'is_active' => true,
                'is_system' => true,
                'sort_order' => 1,
            ],
            '1' => [
                'id' => null,
                'key' => '1',
                'name' => 'Zoom (support.zoom.us — Wildcard)',
                'label' => 'Zoom (support.zoom.us — Wildcard)',
                'short_label' => 'Zoom (support.zoom.us)',
                'tag' => 'Zoom',
                'type' => 'wildcard',
                'host' => 'support.zoom.us',
                'description' => 'Bug host wildcard Zoom.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 10,
            ],
            '2' => [
                'id' => null,
                'key' => '2',
                'name' => 'Iflix (live.iflix.com)',
                'label' => 'Iflix (live.iflix.com)',
                'short_label' => 'Iflix (live.iflix.com)',
                'tag' => 'Iflix',
                'type' => 'sni_only',
                'host' => 'live.iflix.com',
                'description' => 'SNI only Iflix.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 20,
            ],
            '4' => [
                'id' => null,
                'key' => '4',
                'name' => 'TikTok (api24-normal-alisg.tiktokv.com — Wildcard)',
                'label' => 'TikTok (api24-normal-alisg.tiktokv.com — Wildcard)',
                'short_label' => 'TikTok (api24-normal-alisg.tiktokv.com)',
                'tag' => 'TikTok',
                'type' => 'wildcard',
                'host' => 'api24-normal-alisg.tiktokv.com',
                'description' => 'Bug host wildcard TikTok.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 30,
            ],
            '5' => [
                'id' => null,
                'key' => '5',
                'name' => 'Naver Ava (ava.game.naver.com — Wildcard)',
                'label' => 'Naver Ava (ava.game.naver.com — Wildcard)',
                'short_label' => 'Naver Ava (ava.game.naver.com)',
                'tag' => 'Naver Ava',
                'type' => 'wildcard',
                'host' => 'ava.game.naver.com',
                'description' => 'Bug host wildcard Naver Ava.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 40,
            ],
            '6' => [
                'id' => null,
                'key' => '6',
                'name' => 'Naver DF (df.game.naver.com — Wildcard)',
                'label' => 'Naver DF (df.game.naver.com — Wildcard)',
                'short_label' => 'Naver DF (df.game.naver.com)',
                'tag' => 'Naver DF',
                'type' => 'wildcard',
                'host' => 'df.game.naver.com',
                'description' => 'Bug host wildcard Naver DF.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 50,
            ],
            '7' => [
                'id' => null,
                'key' => '7',
                'name' => 'Naver Plus Store (plus-store.game.naver.com — Wildcard)',
                'label' => 'Naver Plus Store (plus-store.game.naver.com — Wildcard)',
                'short_label' => 'Naver Plus Store (plus-store.game.naver.com)',
                'tag' => 'Naver Plus',
                'type' => 'wildcard',
                'host' => 'plus-store.game.naver.com',
                'description' => 'Bug host wildcard Naver Plus Store.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 60,
            ],
        ];
    }

    /**
     * Canonical SNI preset definitions shared across web store UI, API requests, and Xray link builders.
     * Reads dynamically from `vpn_sni_presets` (cached 5m) with graceful fallback to built-in defaults.
     *
     * @return array<string, array{id: ?int, key: string, label: string, name: string, short_label: string, tag: string, type: string, host: ?string, description: ?string, is_active: bool, is_system: bool, sort_order: int}>
     */
    public static function all(bool $includeInactive = false): array
    {
        $cacheKey = $includeInactive ? self::CACHE_KEY_ALL : self::CACHE_KEY_ACTIVE;

        return Cache::remember($cacheKey, 300, function () use ($includeInactive): array {
            try {
                if (!Schema::hasTable('vpn_sni_presets')) {
                    return self::defaults();
                }

                $query = VpnSniPreset::query()
                    ->orderBy('sort_order')
                    ->orderBy('id');

                if (!$includeInactive) {
                    $query->where('is_active', true);
                }

                $rows = $query->get();
                if ($rows->isEmpty()) {
                    return self::defaults();
                }

                $map = [];
                foreach ($rows as $row) {
                    $k = (string) $row->key;
                    $map[$k] = [
                        'id' => (int) $row->id,
                        'key' => $k,
                        'name' => (string) $row->name,
                        'label' => (string) $row->name,
                        'short_label' => (string) ($row->short_label ?: $row->name),
                        'tag' => (string) ($row->tag ?? ''),
                        'type' => in_array((string) $row->type, ['default', 'wildcard', 'sni_only'], true) ? (string) $row->type : 'wildcard',
                        'host' => $row->host !== null && trim((string) $row->host) !== '' ? strtolower(trim((string) $row->host)) : null,
                        'description' => $row->description !== null ? (string) $row->description : null,
                        'is_active' => (bool) $row->is_active,
                        'is_system' => (bool) $row->is_system,
                        'sort_order' => (int) $row->sort_order,
                    ];
                }

                if (!isset($map[self::DEFAULT_KEY])) {
                    $map = [self::DEFAULT_KEY => self::defaults()[self::DEFAULT_KEY]] + $map;
                }

                return $map;
            } catch (\Throwable) {
                return self::defaults();
            }
        });
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_ALL);
    }

    /**
     * @return array<int, string>
     */
    public static function keys(bool $includeInactive = false): array
    {
        return array_keys(self::all($includeInactive));
    }

    public static function validationRule(): string
    {
        return 'nullable|in:' . implode(',', self::keys(false));
    }

    public static function normalize(?string $mode, bool $includeInactive = false): string
    {
        $key = trim((string) ($mode ?? ''));

        return array_key_exists($key, self::all($includeInactive)) ? $key : self::DEFAULT_KEY;
    }

    /**
     * Map any custom preset key safely to a PanelXray VPS legacy key ('1'..'7'),
     * falling back to '3' (Default SNI) for custom web presets while preserving the custom key in config_payload.
     */
    public static function vpsCompatibleKey(?string $mode): string
    {
        $key = trim((string) ($mode ?? ''));
        return in_array($key, ['1', '2', '3', '4', '5', '6', '7'], true) ? $key : self::DEFAULT_KEY;
    }

    public static function shortLabel(?string $mode): string
    {
        $all = self::all(true);
        $normalized = self::normalize($mode, true);

        return $all[$normalized]['short_label'] ?? __('Default SNI');
    }

    /**
     * Sanitize a user-entered bug host (strips http(s)://, paths, whitespace, lowercase).
     */
    public static function sanitizeHost(?string $raw): ?string
    {
        $clean = strtolower(trim((string) ($raw ?? '')));
        if ($clean === '') {
            return null;
        }
        $clean = preg_replace('#^https?://#i', '', $clean) ?? $clean;
        $clean = explode('/', $clean)[0] ?? $clean;
        $clean = rtrim(trim($clean), '.');

        return $clean !== '' ? $clean : null;
    }

    /**
     * Compact JSON-serializable map for frontend Xray link & text generators.
     *
     * @return array<string, array{short_label: string, tag: string, type: string, host: ?string}>
     */
    public static function jsMap(bool $includeInactive = false): array
    {
        $map = [];
        foreach (self::all($includeInactive) as $key => $item) {
            $map[$key] = [
                'short_label' => $item['short_label'],
                'tag' => $item['tag'],
                'type' => $item['type'],
                'host' => $item['host'],
            ];
        }

        return $map;
    }
}
