<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Yakobus WS-1 &mdash; Interactive API Reference</title>
    <meta name="description" content="Spesifikasi dan dokumentasi interaktif resmi API Yakobus Workspace 1 (WS-1) untuk integrasi WS-2, WS-4, dan SSO Portal.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.ico') }}">
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #0f172a;
            color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        noscript {
            display: block;
            padding: 24px;
            background-color: #ef4444;
            color: #ffffff;
            font-weight: 600;
            text-align: center;
        }
    </style>
</head>
<body>
    <noscript>
        Peramban Anda memerlukan JavaScript aktif untuk memuat antarmuka dokumentasi interaktif Scalar.
        Anda tetap dapat mengunduh spesifikasi OpenAPI YAML secara langsung di <a href="{{ route('api.docs.spec') }}" style="color: #fff; text-decoration: underline;">openapi.yaml</a>.
    </noscript>

    <script
        id="api-reference"
        data-url="{{ route('api.docs.spec') }}"
        data-configuration='{
            "theme": "purple",
            "layout": "modern",
            "darkMode": true,
            "showSidebar": true,
            "searchHotKey": "k",
            "defaultHttpClient": {
                "targetKey": "shell",
                "clientKey": "curl"
            },
            "metaData": {
                "title": "Yakobus WS-1 API Reference",
                "description": "Dokumentasi API Terpadu Yakobus Workspace 1"
            }
        }'
    ></script>
    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
</body>
</html>
