<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of trusted proxy IPs or CIDR blocks (or '*' only
    | behind an edge proxy such as Cloudflare/Render that strictly overwrites
    | X-Forwarded-For). Leave empty to trust no proxies on direct exposure.
    |
    */
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    /*
    |--------------------------------------------------------------------------
    | Privileged Account MFA Policy
    |--------------------------------------------------------------------------
    |
    | When enabled, Super Administrators must complete TOTP multi-factor
    | enrollment before accessing /admin/* management routes (except the
    | personal /account/security enrollment page).
    |
    */
    'require_super_admin_mfa' => filter_var(
        env('SECURITY_REQUIRE_SUPER_ADMIN_MFA', env('APP_ENV') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    /*
    |--------------------------------------------------------------------------
    | Session Idle & Absolute Timeout Controls
    |--------------------------------------------------------------------------
    */
    'admin_idle_timeout_minutes' => (int) env('SECURITY_ADMIN_IDLE_TIMEOUT_MINUTES', 30),
    'absolute_session_lifetime_minutes' => (int) env('SECURITY_ABSOLUTE_SESSION_MINUTES', 480),

    /*
    |--------------------------------------------------------------------------
    | Official NBC Bakong Open API Host Allowlist (SSRF Protection)
    |--------------------------------------------------------------------------
    */
    'allowed_bakong_hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('BAKONG_ALLOWED_HOSTS', 'api-bakong.nbc.gov.kh,sit-api-bakong.nbc.gov.kh'))
    ))),

];
