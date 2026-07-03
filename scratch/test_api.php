<?php
require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$apiUrl = 'https://2686-2404-c0-a701-678a-70a8-a2e-6610-b41e.ngrok-free.app/api/master-ekskur';
$response = Illuminate\Support\Facades\Http::timeout(10)
    ->withHeaders([
        'Accept' => 'application/json',
        'X-API-Key' => 'ws1-a54daeb0-a2a8-4f9c-94a6-1c55efa72ce9',
    ])
    ->get($apiUrl);

$result = \App\Services\SyncEkstrakurikulerFromApi::execute();
print_r($result);
