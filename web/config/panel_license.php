<?php

return [
    /*
    |--------------------------------------------------------------------------
    | PanelXray License & Encrypted Release Key Server Configuration (Opsi P2)
    |--------------------------------------------------------------------------
    */

    'public_repo' => env('PANEL_LICENSE_PUBLIC_REPO', 'dalifajr/panelxray'),
    'public_branch' => env('PANEL_LICENSE_PUBLIC_BRANCH', 'main'),

    // Optional PEM keys from .env (if omitted, keys stored encrypted in bot_settings are used)
    'private_key_pem' => env('PANEL_LICENSE_PRIVATE_KEY', ''),
    'public_key_pem' => env('PANEL_LICENSE_PUBLIC_KEY', ''),

    // Optional Auto-Publish CI/CD Release Token (if omitted, token stored encrypted in bot_settings is used)
    'publish_token' => env('PANEL_LICENSE_PUBLISH_TOKEN', ''),

    // Offline signed ECDSA P-256 lease duration (grace period when belajaridn.id is in maintenance)
    'lease_hours' => (int) env('PANEL_LICENSE_LEASE_HOURS', 72),

    // Default quotas for newly created licenses
    'default_max_ip_changes' => (int) env('PANEL_LICENSE_MAX_IP_CHANGES', 2),
    'default_max_installs' => (int) env('PANEL_LICENSE_MAX_INSTALLS', 5),
];
