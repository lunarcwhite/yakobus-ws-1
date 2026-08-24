<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

beforeEach(function () {
    config(['app.ws2_api_key' => 'test-ws2-key-xyz']);
    \Illuminate\Support\Facades\Cache::flush();

    if (!Schema::hasTable('fee_transports')) {
        Schema::create('fee_transports', function (Blueprint $table) {
            $table->id();
            $table->decimal('jumlah', 15, 2)->default(60000);
            $table->timestamps();
        });
    }
});

test('public status-approvals endpoint returns all status approval enums with 200', function () {
    $response = $this->getJson('/api/public/status-approvals');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Get status approvals successfully',
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data',
        ]);
});

test('public transport fee endpoint enforces X-API-Key and returns fee data', function () {
    // 1. Without API key -> 401 Unauthorized
    $responseNoKey = $this->getJson('/api/public/transport');
    $responseNoKey->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Unauthorized',
        ]);

    // 2. With valid API key -> 200 OK and default fee
    $responseWithKey = $this->getJson('/api/public/transport', [
        'X-API-Key' => 'test-ws2-key-xyz',
    ]);

    $responseWithKey->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'fee' => 60000.0,
            ],
        ]);
});
