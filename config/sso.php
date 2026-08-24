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

    'http_timeout' => (int) env('SSO_HTTP_TIMEOUT', 10),

    'http_retry' => (int) env('SSO_HTTP_RETRY', 3),

    /*
    |--------------------------------------------------------------------------
    | Endpoint Notifikasi Terpusat
    |--------------------------------------------------------------------------
    |
    | Kunci autentikasi opsional untuk melindungi endpoint notifikasi
    | saat di-scrape / di-poll oleh Portal SSO.
    |
    */
    'notification_api_key' => env('SSO_NOTIFICATION_API_KEY', ''),
];
