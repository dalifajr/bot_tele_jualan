<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Username
    |--------------------------------------------------------------------------
    | The username of the Telegram bot (without @).
    | Used for generating deep-link URLs: https://t.me/{username}?start=...
    */
    'bot_username' => env('TELEGRAM_BOT_USERNAME', ''),

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Token
    |--------------------------------------------------------------------------
    | Used if the website needs to call Telegram Bot API directly.
    */
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Login Token TTL (minutes)
    |--------------------------------------------------------------------------
    | How long a login token is valid before it expires.
    */
    'login_token_ttl_minutes' => (int) env('WEB_LOGIN_TOKEN_TTL_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Remember Me Duration (days)
    |--------------------------------------------------------------------------
    | How long the "remember me" cookie lasts.
    */
    'remember_me_days' => (int) env('WEB_REMEMBER_ME_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Website Domain
    |--------------------------------------------------------------------------
    | The domain of this website.
    */
    'domain' => env('WEBSITE_DOMAIN', ''),

    /*
    |--------------------------------------------------------------------------
    | Telegram Authentication Driver
    |--------------------------------------------------------------------------
    | Supported: "auto", "oidc", "bot_deeplink", "both"
    | - "auto": uses official Sign in with Telegram OIDC when client_id &
    |   client_secret are configured; otherwise falls back to bot deep-link.
    | - "oidc": forces official Sign in with Telegram OIDC.
    | - "bot_deeplink": uses legacy Telegram Bot /start weblogin_ deep-link.
    | - "both": uses OIDC as primary button with optional bot deep-link fallback.
    */
    'auth_driver' => env('TELEGRAM_AUTH_DRIVER', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Official Sign in with Telegram (OAuth 2.0 / OpenID Connect)
    |--------------------------------------------------------------------------
    | Configure credentials obtained from @BotFather -> Bot Settings -> Web Login.
    */
    'oidc' => [
        'client_id' => env('TELEGRAM_OIDC_CLIENT_ID', ''),
        'client_secret' => env('TELEGRAM_OIDC_CLIENT_SECRET', ''),
        'redirect_uri' => env('TELEGRAM_OIDC_REDIRECT_URI', ''),
        'scopes' => env('TELEGRAM_OIDC_SCOPES', 'openid profile telegram:bot_access'),
        'issuer' => env('TELEGRAM_OIDC_ISSUER', 'https://oauth.telegram.org'),
        'authorize_url' => env('TELEGRAM_OIDC_AUTHORIZE_URL', 'https://oauth.telegram.org/auth'),
        'token_url' => env('TELEGRAM_OIDC_TOKEN_URL', 'https://oauth.telegram.org/token'),
        'jwks_url' => env('TELEGRAM_OIDC_JWKS_URL', 'https://oauth.telegram.org/.well-known/jwks.json'),
        'jwks_cache_ttl' => (int) env('TELEGRAM_OIDC_JWKS_CACHE_TTL', 21600),
        'token_auth_method' => env('TELEGRAM_OIDC_TOKEN_AUTH_METHOD', 'client_secret_basic'),
        'state_ttl_minutes' => (int) env('TELEGRAM_OIDC_STATE_TTL_MINUTES', 10),
        'http_timeout' => (int) env('TELEGRAM_OIDC_HTTP_TIMEOUT', 10),
        'allow_auto_register' => filter_var(env('TELEGRAM_OIDC_ALLOW_AUTO_REGISTER', true), FILTER_VALIDATE_BOOL),
        'require_totp_2fa' => filter_var(env('TELEGRAM_OIDC_REQUIRE_TOTP_2FA', true), FILTER_VALIDATE_BOOL),
    ],
];
