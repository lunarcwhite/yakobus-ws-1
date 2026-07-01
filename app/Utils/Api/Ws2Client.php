<?php

namespace App\Utils\Api;

use Illuminate\Support\Facades\Http;

class Ws2Client
{
    protected static function client()
    {
        return Http::timeout(30)
            ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
            ->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])
            ->baseUrl(config('app.ws2_url'));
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
