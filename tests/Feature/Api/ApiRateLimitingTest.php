<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    Cache::flush();
    RateLimiter::clear('api');
    RateLimiter::clear('api.public');
    RateLimiter::clear('api.auth');
    RateLimiter::clear('api.webhook');
    RateLimiter::clear('api.sso');
});

test('public api endpoint attaches rate limit headers with 60 requests limit', function () {
    $response = $this->getJson('/api/public/status-approvals');

    $response->assertStatus(200);
    $response->assertHeader('X-RateLimit-Limit', '60');
    $response->assertHeader('X-RateLimit-Remaining', '59');
});

test('public api endpoint returns 429 with standard json format when exceeding 60 requests', function () {
    // Send 60 requests to exhaust limit
    for ($i = 0; $i < 60; $i++) {
        $this->getJson('/api/public/status-approvals');
    }

    // 61st request must be throttled
    $throttled = $this->getJson('/api/public/status-approvals');

    $throttled->assertStatus(429);
    $throttled->assertHeader('Retry-After');
    $throttled->assertJson([
        'success' => false,
    ]);
    $throttled->assertJsonStructure([
        'success',
        'message',
        'retry_after',
    ]);
});

test('auth login endpoint attaches strict rate limit of 10 requests', function () {
    $response = $this->postJson('/api/login', [
        'username' => 'nonexistent_user',
        'password' => 'secret123',
    ]);

    $response->assertHeader('X-RateLimit-Limit', '10');
    $response->assertHeader('X-RateLimit-Remaining', '9');
});

test('auth login endpoint returns 429 when exceeding 10 attempts for the same username and ip', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/login', [
            'username' => 'attacker_probe',
            'password' => 'wrong_password',
        ]);
    }

    $throttled = $this->postJson('/api/login', [
        'username' => 'attacker_probe',
        'password' => 'wrong_password',
    ]);

    $throttled->assertStatus(429);
    $throttled->assertHeader('Retry-After');
    $throttled->assertJson([
        'success' => false,
    ]);
    $throttled->assertJsonStructure([
        'success',
        'message',
        'retry_after',
    ]);
});

test('sso endpoints attach rate limit of 120 requests per minute', function () {
    $response = $this->getJson('/api/sso/v1/manifest');

    $response->assertHeader('X-RateLimit-Limit', '120');
});

test('webhook endpoints attach rate limit of 60 requests per minute', function () {
    $response = $this->postJson('/api/webhooks/ws4/sync');

    $response->assertHeader('X-RateLimit-Limit', '60');
});

test('rate limit isolates different IP addresses on public endpoints', function () {
    // IP 1.1.1.1 exhausts its 60 requests
    for ($i = 0; $i < 60; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '1.1.1.1'])
            ->getJson('/api/public/status-approvals');
    }

    // IP 1.1.1.1 is throttled
    $this->withServerVariables(['REMOTE_ADDR' => '1.1.1.1'])
        ->getJson('/api/public/status-approvals')
        ->assertStatus(429);

    // IP 2.2.2.2 is NOT throttled and has full capacity
    $ip2Response = $this->withServerVariables(['REMOTE_ADDR' => '2.2.2.2'])
        ->getJson('/api/public/status-approvals');

    $ip2Response->assertStatus(200);
    $ip2Response->assertHeader('X-RateLimit-Remaining', '59');
});
