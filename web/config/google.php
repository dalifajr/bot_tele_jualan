<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Sign in with Google (OAuth 2.0 / OpenID Connect)
    |--------------------------------------------------------------------------
    | When enabled and client_id + client_secret are configured (via Admin DB
    | settings or web/.env), the Sign in with Google button appears on login
    | and profile account-linking pages.
    */
    'enabled' => filter_var(env('GOOGLE_OIDC_ENABLED', false), FILTER_VALIDATE_BOOL),

    'oidc' => [
        'client_id' => env('GOOGLE_OIDC_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_OIDC_CLIENT_SECRET', ''),
        'redirect_uri' => env('GOOGLE_OIDC_REDIRECT_URI', ''),
        'scopes' => env('GOOGLE_OIDC_SCOPES', 'openid email profile'),
        'issuer' => env('GOOGLE_OIDC_ISSUER', 'https://accounts.google.com'),
        'discovery_url' => env('GOOGLE_OIDC_DISCOVERY_URL', 'https://accounts.google.com/.well-known/openid-configuration'),
        'authorize_url' => env('GOOGLE_OIDC_AUTHORIZE_URL', 'https://accounts.google.com/o/oauth2/v2/auth'),
        'token_url' => env('GOOGLE_OIDC_TOKEN_URL', 'https://oauth2.googleapis.com/token'),
        'jwks_url' => env('GOOGLE_OIDC_JWKS_URL', 'https://www.googleapis.com/oauth2/v3/certs'),
        'jwks_cache_ttl' => (int) env('GOOGLE_OIDC_JWKS_CACHE_TTL', 21600),
        'state_ttl_minutes' => (int) env('GOOGLE_OIDC_STATE_TTL_MINUTES', 10),
        'http_timeout' => (int) env('GOOGLE_OIDC_HTTP_TIMEOUT', 10),
        'allow_auto_register' => filter_var(env('GOOGLE_OIDC_ALLOW_AUTO_REGISTER', true), FILTER_VALIDATE_BOOL),
        // 'require_manual_link' (safest default, prevents pre-account takeover) or 'auto_link_customer'
        'existing_email_policy' => env('GOOGLE_OIDC_EXISTING_EMAIL_POLICY', 'require_manual_link'),
        'require_totp_2fa' => filter_var(env('GOOGLE_OIDC_REQUIRE_TOTP_2FA', true), FILTER_VALIDATE_BOOL),
    ],
];
