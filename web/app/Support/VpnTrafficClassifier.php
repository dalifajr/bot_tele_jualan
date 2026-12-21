<?php

namespace App\Support;

class VpnTrafficClassifier
{
    public const CATEGORIES = [
        'streaming' => ['label' => 'Streaming & Video', 'icon' => 'fas fa-play-circle', 'tone' => 'danger'],
        'social' => ['label' => 'Sosial & Chat', 'icon' => 'fas fa-comments', 'tone' => 'primary'],
        'gaming' => ['label' => 'Gaming', 'icon' => 'fas fa-gamepad', 'tone' => 'purple'],
        'commerce' => ['label' => 'Belanja & Keuangan', 'icon' => 'fas fa-shopping-bag', 'tone' => 'warning'],
        'ai_work' => ['label' => 'AI & Kerja', 'icon' => 'fas fa-laptop-code', 'tone' => 'info'],
        'blocked' => ['label' => 'Diblokir (Ads/Torrent)', 'icon' => 'fas fa-ban', 'tone' => 'danger'],
        'system' => ['label' => 'DNS & Sistem', 'icon' => 'fas fa-microchip', 'tone' => 'secondary'],
        'web' => ['label' => 'Web Umum', 'icon' => 'fas fa-globe', 'tone' => 'secondary'],
    ];

    /**
     * Domain suffix / keyword classification rules ordered from most specific to general.
     *
     * @var array<int, array{key: string, name: string, category: string, icon: string, tone: string, domains: array<int, string>}>
     */
    private const APP_RULES = [
        // Streaming & Video
        [
            'key' => 'youtube',
            'name' => 'YouTube',
            'category' => 'streaming',
            'icon' => 'fab fa-youtube',
            'tone' => 'danger',
            'domains' => ['youtube.com', 'youtu.be', 'googlevideo.com', 'ytimg.com', 'yt3.ggpht.com', 'youtubei.googleapis.com'],
        ],
        [
            'key' => 'tiktok',
            'name' => 'TikTok',
            'category' => 'streaming',
            'icon' => 'fab fa-tiktok',
            'tone' => 'dark',
            'domains' => ['tiktok.com', 'tiktokv.com', 'tiktokcdn.com', 'tiktokcdn-us.com', 'tiktokcdn-eu.com', 'tiktokw.us', 'byteoversea.com', 'ibytedtos.com', 'ibyteimg.com', 'muscdn.com', 'musical.ly', 'ttlivecdn.com', 'sgsnssdk.com'],
        ],
        [
            'key' => 'netflix',
            'name' => 'Netflix',
            'category' => 'streaming',
            'icon' => 'fas fa-film',
            'tone' => 'danger',
            'domains' => ['netflix.com', 'nflxvideo.net', 'nflximg.net', 'nflxext.com', 'nflxso.net'],
        ],
        [
            'key' => 'vidio',
            'name' => 'Vidio',
            'category' => 'streaming',
            'icon' => 'fas fa-tv',
            'tone' => 'danger',
            'domains' => ['vidio.com', 'vidio-static.com'],
        ],
        [
            'key' => 'bilibili',
            'name' => 'Bilibili / Bstation',
            'category' => 'streaming',
            'icon' => 'fas fa-tv',
            'tone' => 'info',
            'domains' => ['bilibili.tv', 'bilibili.com', 'biliapi.net', 'bilivideo.com', 'hdslb.com'],
        ],
        [
            'key' => 'spotify',
            'name' => 'Spotify',
            'category' => 'streaming',
            'icon' => 'fab fa-spotify',
            'tone' => 'success',
            'domains' => ['spotify.com', 'scdn.co', 'spotifycdn.com'],
        ],
        [
            'key' => 'twitch',
            'name' => 'Twitch',
            'category' => 'streaming',
            'icon' => 'fab fa-twitch',
            'tone' => 'purple',
            'domains' => ['twitch.tv', 'ttvnw.net', 'jtvnw.net'],
        ],
        [
            'key' => 'disney_prime',
            'name' => 'Disney+ / Prime Video',
            'category' => 'streaming',
            'icon' => 'fas fa-clapperboard',
            'tone' => 'info',
            'domains' => ['hotstar.com', 'disneyplus.com', 'bamgrid.com', 'primevideo.com', 'aiv-cdn.net'],
        ],

        // Sosial Media & Chat
        [
            'key' => 'whatsapp',
            'name' => 'WhatsApp',
            'category' => 'social',
            'icon' => 'fab fa-whatsapp',
            'tone' => 'success',
            'domains' => ['whatsapp.net', 'whatsapp.com', 'wa.me'],
        ],
        [
            'key' => 'instagram',
            'name' => 'Instagram',
            'category' => 'social',
            'icon' => 'fab fa-instagram',
            'tone' => 'danger',
            'domains' => ['instagram.com', 'cdninstagram.com', 'ig.me'],
        ],
        [
            'key' => 'threads',
            'name' => 'Threads',
            'category' => 'social',
            'icon' => 'fas fa-at',
            'tone' => 'dark',
            'domains' => ['threads.net', 'threads.com'],
        ],
        [
            'key' => 'facebook',
            'name' => 'Facebook / Meta',
            'category' => 'social',
            'icon' => 'fab fa-facebook',
            'tone' => 'primary',
            'domains' => ['facebook.com', 'fbcdn.net', 'fb.com', 'fbsbx.com', 'messenger.com', 'm.me', 'meta.com'],
        ],
        [
            'key' => 'telegram',
            'name' => 'Telegram',
            'category' => 'social',
            'icon' => 'fab fa-telegram',
            'tone' => 'info',
            'domains' => ['telegram.org', 't.me', 'tdesktop.com', 'telesco.pe', 'telegra.ph'],
        ],
        [
            'key' => 'twitter_x',
            'name' => 'X / Twitter',
            'category' => 'social',
            'icon' => 'fab fa-x-twitter',
            'tone' => 'dark',
            'domains' => ['x.com', 'twitter.com', 'twimg.com', 't.co'],
        ],
        [
            'key' => 'discord',
            'name' => 'Discord',
            'category' => 'social',
            'icon' => 'fab fa-discord',
            'tone' => 'primary',
            'domains' => ['discord.com', 'discord.gg', 'discordapp.com', 'discordapp.net', 'discord.media'],
        ],
        [
            'key' => 'reddit',
            'name' => 'Reddit',
            'category' => 'social',
            'icon' => 'fab fa-reddit',
            'tone' => 'warning',
            'domains' => ['reddit.com', 'redd.it', 'redditmedia.com', 'redditstatic.com'],
        ],
        [
            'key' => 'pinterest',
            'name' => 'Pinterest',
            'category' => 'social',
            'icon' => 'fab fa-pinterest',
            'tone' => 'danger',
            'domains' => ['pinterest.com', 'pinimg.com'],
        ],

        // Gaming
        [
            'key' => 'mobile_legends',
            'name' => 'Mobile Legends',
            'category' => 'gaming',
            'icon' => 'fas fa-gamepad',
            'tone' => 'purple',
            'domains' => ['moonton.com', 'mobilelegends.com', 'youngjoygame.com', 'mlbb.com'],
        ],
        [
            'key' => 'pubg_mobile',
            'name' => 'PUBG Mobile',
            'category' => 'gaming',
            'icon' => 'fas fa-crosshairs',
            'tone' => 'warning',
            'domains' => ['igamecj.com', 'proximabeta.com', 'pubgmobile.com', 'gcloudsdk.com'],
        ],
        [
            'key' => 'free_fire',
            'name' => 'Free Fire / Garena',
            'category' => 'gaming',
            'icon' => 'fas fa-fire',
            'tone' => 'danger',
            'domains' => ['garena.com', 'garena.co.id', 'freefiremobile.com', 'ff.garena.com'],
        ],
        [
            'key' => 'roblox',
            'name' => 'Roblox',
            'category' => 'gaming',
            'icon' => 'fas fa-cubes',
            'tone' => 'dark',
            'domains' => ['roblox.com', 'rbxcdn.com', 'rbx.com'],
        ],
        [
            'key' => 'hoyoverse',
            'name' => 'Genshin / HoYoverse',
            'category' => 'gaming',
            'icon' => 'fas fa-wand-magic-sparkles',
            'tone' => 'info',
            'domains' => ['hoyoverse.com', 'mihoyo.com', 'hoyolab.com', 'starrails.com'],
        ],
        [
            'key' => 'steam',
            'name' => 'Steam',
            'category' => 'gaming',
            'icon' => 'fab fa-steam',
            'tone' => 'dark',
            'domains' => ['steampowered.com', 'steamcommunity.com', 'steamstatic.com', 'steamcontent.com'],
        ],
        [
            'key' => 'riot',
            'name' => 'Valorant / Riot Games',
            'category' => 'gaming',
            'icon' => 'fas fa-shield-halved',
            'tone' => 'danger',
            'domains' => ['riotgames.com', 'riotcdn.net', 'pvp.net', 'playvalorant.com'],
        ],

        // E-Commerce & Keuangan (Indonesia)
        [
            'key' => 'shopee',
            'name' => 'Shopee',
            'category' => 'commerce',
            'icon' => 'fas fa-bag-shopping',
            'tone' => 'warning',
            'domains' => ['shopee.co.id', 'shopee.com', 'shopeemobile.com', 'susercontent.com'],
        ],
        [
            'key' => 'tokopedia',
            'name' => 'Tokopedia',
            'category' => 'commerce',
            'icon' => 'fas fa-store',
            'tone' => 'success',
            'domains' => ['tokopedia.com', 'tokopedia.net', 'ecs7.tokopedia.net'],
        ],
        [
            'key' => 'lazada',
            'name' => 'Lazada',
            'category' => 'commerce',
            'icon' => 'fas fa-shopping-cart',
            'tone' => 'primary',
            'domains' => ['lazada.co.id', 'lazada.com', 'lazcdn.com'],
        ],
        [
            'key' => 'gojek_grab',
            'name' => 'Gojek / Grab',
            'category' => 'commerce',
            'icon' => 'fas fa-motorcycle',
            'tone' => 'success',
            'domains' => ['gojek.com', 'gojekapi.com', 'gopay.co.id', 'grab.com', 'grabtaxi.com'],
        ],
        [
            'key' => 'fintech_id',
            'name' => 'Banking / E-Wallet ID',
            'category' => 'commerce',
            'icon' => 'fas fa-wallet',
            'tone' => 'primary',
            'domains' => ['dana.id', 'ovo.id', 'bca.co.id', 'klikbca.com', 'bri.co.id', 'bankmandiri.co.id', 'bni.co.id', 'seabank.co.id', 'jago.com', 'flip.id', 'qris.online'],
        ],

        // AI & Produktivitas
        [
            'key' => 'chatgpt',
            'name' => 'ChatGPT / OpenAI',
            'category' => 'ai_work',
            'icon' => 'fas fa-robot',
            'tone' => 'success',
            'domains' => ['openai.com', 'chatgpt.com', 'oaistatic.com', 'oaiusercontent.com'],
        ],
        [
            'key' => 'gemini',
            'name' => 'Google Gemini',
            'category' => 'ai_work',
            'icon' => 'fas fa-wand-magic-sparkles',
            'tone' => 'info',
            'domains' => ['gemini.google.com', 'aistudio.google.com', 'generativelanguage.googleapis.com'],
        ],
        [
            'key' => 'claude',
            'name' => 'Claude AI',
            'category' => 'ai_work',
            'icon' => 'fas fa-brain',
            'tone' => 'warning',
            'domains' => ['claude.ai', 'anthropic.com'],
        ],
        [
            'key' => 'github',
            'name' => 'GitHub',
            'category' => 'ai_work',
            'icon' => 'fab fa-github',
            'tone' => 'dark',
            'domains' => ['github.com', 'githubusercontent.com', 'githubassets.com', 'github.io'],
        ],
        [
            'key' => 'zoom_meet',
            'name' => 'Zoom / Google Meet',
            'category' => 'ai_work',
            'icon' => 'fas fa-video',
            'tone' => 'primary',
            'domains' => ['zoom.us', 'zoom.com', 'zoomgov.com', 'meet.google.com'],
        ],
        [
            'key' => 'google_services',
            'name' => 'Google / Gmail / Drive',
            'category' => 'ai_work',
            'icon' => 'fab fa-google',
            'tone' => 'primary',
            'domains' => ['google.com', 'google.co.id', 'gmail.com', 'googleusercontent.com', 'gstatic.com', 'googleapis.com', 'gvt1.com', 'gvt2.com'],
        ],
        [
            'key' => 'apple_icloud',
            'name' => 'Apple / iCloud',
            'category' => 'ai_work',
            'icon' => 'fab fa-apple',
            'tone' => 'secondary',
            'domains' => ['apple.com', 'icloud.com', 'mzstatic.com', 'cdn-apple.com'],
        ],
        [
            'key' => 'microsoft',
            'name' => 'Microsoft / Office',
            'category' => 'ai_work',
            'icon' => 'fab fa-microsoft',
            'tone' => 'info',
            'domains' => ['microsoft.com', 'live.com', 'office.com', 'office365.com', 'outlook.com', 'bing.com', 'msedge.net'],
        ],
        [
            'key' => 'cloudflare',
            'name' => 'Cloudflare',
            'category' => 'ai_work',
            'icon' => 'fas fa-cloud',
            'tone' => 'warning',
            'domains' => ['cloudflare.com', 'cloudflareinsights.com', 'pages.dev', 'workers.dev'],
        ],
    ];

    /**
     * Classify a destination host/IP + port + route into a human-friendly app and category.
     *
     * @return array{
     *     app_key: string,
     *     app_name: string,
     *     category_key: string,
     *     category_label: string,
     *     icon: string,
     *     tone: string,
     *     root_domain: string,
     *     is_ip: bool,
     *     is_blocked: bool
     * }
     */
    public static function classify(string $host, int $port = 0, string $route = 'direct', bool $isNoise = false): array
    {
        $cleanHost = strtolower(trim(rtrim($host, '.')));
        $isBlocked = strtolower(trim($route)) === 'blocked';
        $isIp = filter_var($cleanHost, FILTER_VALIDATE_IP) !== false;
        $rootDomain = $isIp ? $cleanHost : self::extractRootDomain($cleanHost);

        if ($isBlocked) {
            return [
                'app_key' => 'blocked_' . ($isIp ? 'ip' : preg_replace('/[^a-z0-9]+/', '_', $rootDomain)),
                'app_name' => $isIp ? 'IP Diblokir' : ('Diblokir: ' . $rootDomain),
                'category_key' => 'blocked',
                'category_label' => self::CATEGORIES['blocked']['label'],
                'icon' => self::CATEGORIES['blocked']['icon'],
                'tone' => 'danger',
                'root_domain' => $rootDomain,
                'is_ip' => $isIp,
                'is_blocked' => true,
            ];
        }

        if ($isNoise || $port === 53) {
            return [
                'app_key' => 'system_dns',
                'app_name' => $port === 53 ? 'DNS Query' : 'Sistem / Telemetry',
                'category_key' => 'system',
                'category_label' => self::CATEGORIES['system']['label'],
                'icon' => self::CATEGORIES['system']['icon'],
                'tone' => 'secondary',
                'root_domain' => $rootDomain,
                'is_ip' => $isIp,
                'is_blocked' => false,
            ];
        }

        if (!$isIp && $cleanHost !== '') {
            foreach (self::APP_RULES as $rule) {
                foreach ($rule['domains'] as $domain) {
                    if ($cleanHost === $domain || str_ends_with($cleanHost, '.' . $domain)) {
                        $cat = self::CATEGORIES[$rule['category']] ?? self::CATEGORIES['web'];
                        return [
                            'app_key' => $rule['key'],
                            'app_name' => $rule['name'],
                            'category_key' => $rule['category'],
                            'category_label' => $cat['label'],
                            'icon' => $rule['icon'],
                            'tone' => $rule['tone'],
                            'root_domain' => $rootDomain,
                            'is_ip' => false,
                            'is_blocked' => false,
                        ];
                    }
                }
            }
        }

        if ($isIp) {
            return [
                'app_key' => 'direct_ip',
                'app_name' => 'Koneksi IP Langsung',
                'category_key' => 'web',
                'category_label' => self::CATEGORIES['web']['label'],
                'icon' => 'fas fa-network-wired',
                'tone' => 'secondary',
                'root_domain' => $cleanHost,
                'is_ip' => true,
                'is_blocked' => false,
            ];
        }

        $displayName = $rootDomain !== '' ? $rootDomain : 'Web Umum';
        return [
            'app_key' => 'web_' . preg_replace('/[^a-z0-9]+/', '_', $displayName),
            'app_name' => $displayName,
            'category_key' => 'web',
            'category_label' => self::CATEGORIES['web']['label'],
            'icon' => 'fas fa-globe',
            'tone' => 'secondary',
            'root_domain' => $rootDomain,
            'is_ip' => false,
            'is_blocked' => false,
        ];
    }

    public static function extractRootDomain(string $host): string
    {
        $parts = array_values(array_filter(explode('.', strtolower(trim($host)))));
        $count = count($parts);
        if ($count <= 2) {
            return implode('.', $parts);
        }

        // Common multi-part Indonesian / global public suffixes (co.id, go.id, ac.id, my.id, com.sg, co.uk, etc.)
        $secondLevel = $parts[$count - 2];
        $tld = $parts[$count - 1];
        $multiTlds = ['co', 'or', 'go', 'ac', 'sch', 'web', 'my', 'biz', 'net', 'com', 'org'];
        if (strlen($tld) === 2 && in_array($secondLevel, $multiTlds, true) && $count >= 3) {
            return $parts[$count - 3] . '.' . $secondLevel . '.' . $tld;
        }

        return $parts[$count - 2] . '.' . $tld;
    }

    /**
     * Category metadata list for UI filter dropdowns & chips.
     */
    public static function categoryOptions(): array
    {
        $out = [];
        foreach (self::CATEGORIES as $key => $meta) {
            $out[] = [
                'key' => $key,
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'tone' => $meta['tone'],
            ];
        }
        return $out;
    }
}
