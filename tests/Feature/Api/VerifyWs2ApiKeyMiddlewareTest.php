<?php

use App\Http\Middleware\VerifyWs2ApiKey;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['app.ws2_api_key' => 'test-ws2-secret-key-123']);

    Route::middleware(VerifyWs2ApiKey::class)->get('/_test-ws2-auth', function () {
        return response()->json(['success' => true, 'message' => 'Authorized']);
    });
});

test('VerifyWs2ApiKey middleware rejects requests with missing X-API-Key header', function () {
    $response = $this->getJson('/_test-ws2-auth');

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
});

test('VerifyWs2ApiKey middleware rejects requests with invalid X-API-Key header', function () {
    $response = $this->getJson('/_test-ws2-auth', [
        'X-API-Key' => 'wrong-secret-key',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
});

test('VerifyWs2ApiKey middleware allows requests with valid matching X-API-Key header', function () {
    $response = $this->getJson('/_test-ws2-auth', [
        'X-API-Key' => 'test-ws2-secret-key-123',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Authorized',
        ]);
});
