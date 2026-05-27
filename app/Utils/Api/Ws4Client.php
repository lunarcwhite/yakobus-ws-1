<?php

namespace App\Utils\Api;

use Illuminate\Support\Facades\Http;

class Ws4Client
{
    protected static function client()
    {
        return Http::timeout(30)
            ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
            ->withHeaders([
                'X-YKBS-CLIENT-ID' => config('app.ws4_client_id'),
                'X-YKBS-CLIENT-SECRET' => config('app.ws4_client_secret'),
                'Accept' => 'application/json',
            ])
            ->baseUrl(config('app.ws4_url'));
    }

    public static function get($endpoint, $params = [])
    {
        return static::client()->get($endpoint, $params);
    }

    public static function post($endpoint, $data = [])
    {
        return static::client()->post($endpoint, $data);
    }

    public static function put($endpoint, $data = [])
    {
        return static::client()->put($endpoint, $data);
    }

    public static function delete($endpoint, $params = [])
    {
        return static::client()->delete($endpoint, $params);
    }
}
