<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Centralized SSO Portal Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi integrasi antara aplikasi WS1 (Yakobus Web App) dengan
    | Portal SSO Terpusat.
    |
    */

    'portal_url' => env('SSO_PORTAL_URL', 'https://portal.theprime.id'),

    'application_code' => env('SSO_APPLICATION_CODE', 'WS1'),

    'integration_client_id' => env('SSO_INTEGRATION_CLIENT_ID', 'ws1-client'),

    'integration_client_secret' => env('SSO_INTEGRATION_CLIENT_SECRET', ''),

    'client_token' => env('SSO_CLIENT_TOKEN', ''),

    'callback_secret' => env('SSO_CALLBACK_SECRET', ''),

    'callback_base_url' => env('SSO_CALLBACK_BASE_URL', ''),

    'launch_path' => env('SSO_LAUNCH_PATH', '/sso/launch'),

    'force_all_role_on_launch' => (bool) env('SSO_FORCE_ALL_ROLE_ON_LAUNCH', true),

    'http_timeout' => (int) env('SSO_HTTP_TIMEOUT', 10),

    'http_retry' => (int) env('SSO_HTTP_RETRY', 3),

    /*
    |--------------------------------------------------------------------------
    | Endpoint Notifikasi Terpusat (Pull) & Integrasi Push Portal SSO
    |--------------------------------------------------------------------------
    |
    | Kunci autentikasi opsional untuk melindungi endpoint notifikasi pull
    | saat di-scrape / di-poll oleh Portal SSO, serta konfigurasi push
    | notifikasi ke endpoint ingest Portal SSO.
    |
    */
    'notification_api_key' => env('SSO_NOTIFICATION_API_KEY', ''),

    'action_base_url' => env('SSO_ACTION_BASE_URL', ''),

    'allowed_redirect_hosts' => env('SSO_ALLOWED_REDIRECT_HOSTS', ''),

    'notification_push_enabled' => (bool) env('SSO_NOTIFICATION_PUSH_ENABLED', false),

    'notification_push_endpoint' => env('SSO_NOTIFICATION_PUSH_ENDPOINT', '/api/integration/v1/notifications'),

    'notification_client_id' => env('SSO_NOTIFICATION_CLIENT_ID', ''),

    'notification_push_auth_header' => env('SSO_NOTIFICATION_PUSH_AUTH_HEADER', 'X-API-Key'),
];
