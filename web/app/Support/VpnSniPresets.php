<?php

namespace App\Support;

class VpnSniPresets
{
    public const DEFAULT_KEY = '3';

    /**
     * Canonical SNI preset definitions shared across web store UI, API requests, and Xray link builders.
     *
     * @return array<string, array{key: string, label: string, short_label: string, tag: string, type: string, host: ?string}>
     */
    public static function all(): array
    {
        return [
            '3' => [
                'key' => '3',
                'label' => __('Tanpa Konfigurasi (Default SNI)'),
                'short_label' => __('Default SNI'),
                'tag' => '',
                'type' => 'default',
                'host' => null,
            ],
            '1' => [
                'key' => '1',
                'label' => 'Zoom (support.zoom.us — Wildcard)',
                'short_label' => 'Zoom (support.zoom.us)',
                'tag' => 'Zoom',
                'type' => 'wildcard',
                'host' => 'support.zoom.us',
            ],
            '2' => [
                'key' => '2',
                'label' => 'Iflix (live.iflix.com)',
                'short_label' => 'Iflix (live.iflix.com)',
                'tag' => 'Iflix',
                'type' => 'sni_only',
                'host' => 'live.iflix.com',
            ],
            '4' => [
                'key' => '4',
                'label' => 'TikTok (api24-normal-alisg.tiktokv.com — Wildcard)',
                'short_label' => 'TikTok (api24-normal-alisg.tiktokv.com)',
                'tag' => 'TikTok',
                'type' => 'wildcard',
                'host' => 'api24-normal-alisg.tiktokv.com',
            ],
            '5' => [
                'key' => '5',
                'label' => 'Naver Ava (ava.game.naver.com — Wildcard)',
                'short_label' => 'Naver Ava (ava.game.naver.com)',
                'tag' => 'Naver Ava',
                'type' => 'wildcard',
                'host' => 'ava.game.naver.com',
            ],
            '6' => [
                'key' => '6',
                'label' => 'Naver DF (df.game.naver.com — Wildcard)',
                'short_label' => 'Naver DF (df.game.naver.com)',
                'tag' => 'Naver DF',
                'type' => 'wildcard',
                'host' => 'df.game.naver.com',
            ],
            '7' => [
                'key' => '7',
                'label' => 'Naver Plus Store (plus-store.game.naver.com — Wildcard)',
                'short_label' => 'Naver Plus Store (plus-store.game.naver.com)',
                'tag' => 'Naver Plus',
                'type' => 'wildcard',
                'host' => 'plus-store.game.naver.com',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function validationRule(): string
    {
        return 'nullable|in:' . implode(',', self::keys());
    }

    public static function normalize(?string $mode): string
    {
        $key = trim((string) ($mode ?? ''));

        return array_key_exists($key, self::all()) ? $key : self::DEFAULT_KEY;
    }

    public static function shortLabel(?string $mode): string
    {
        $all = self::all();
        $normalized = self::normalize($mode);

        return $all[$normalized]['short_label'] ?? __('Default SNI');
    }

    /**
     * Compact JSON-serializable map for frontend Xray link & text generators.
     *
     * @return array<string, array{short_label: string, tag: string, type: string, host: ?string}>
     */
    public static function jsMap(): array
    {
        $map = [];
        foreach (self::all() as $key => $item) {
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
